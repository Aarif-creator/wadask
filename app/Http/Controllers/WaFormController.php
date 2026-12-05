<?php

namespace App\Http\Controllers;

use App\Models\WaForm;
use App\Models\WaProviderConfig;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * WhatsApp Forms — workspace-scoped reusable interactive form
 * definitions. Saved as a draft, then published to Meta's Flows API.
 * The flow-builder's `wa_form` node references a published row by id
 * and sends it as an interactive message at runtime.
 *
 * Meta endpoints used:
 *   POST graph.facebook.com/{v}/{waba_id}/flows
 *        body: { name, categories[], publish? }
 *        returns: { id (flow id) }
 *   POST graph.facebook.com/{v}/{flow_id}/assets
 *        multipart: file=flow.json, name=flow.json, asset_type=FLOW_JSON
 *   POST graph.facebook.com/{v}/{flow_id}/publish
 *        body: empty (after assets uploaded)
 */
class WaFormController extends Controller implements HasMiddleware
{
    /**
     * Engine guard — WhatsApp Flows are Meta Cloud API exclusive.
     * Without a WABA provider configured, every publish/send call
     * would 4xx. Block every entry point at controller construction
     * so a direct URL visit (bookmark, deep-link, copied URL from
     * a WABA workspace) doesn't 500 — instead redirect cleanly to
     * /more with a flash message explaining the requirement.
     */
    public static function middleware(): array
    {
        // Laravel 12 — controllers no longer have $this->middleware(); register
        // the engine guard via the HasMiddleware contract instead. (Calling
        // $this->middleware() in the constructor 500'd the whole /wa-forms page
        // with "Call to undefined method middleware()".)
        return [function ($request, $next) {
            $wsId   = (int) ($request->user()?->current_workspace_id ?? 0);
            // Multi-engine: allow WhatsApp Flows whenever WABA is among the
            // workspace's ENABLED engines, not only when it's the single
            // default — a workspace running Baileys + WABA can still use Forms.
            $wabaEnabled = $wsId && \App\Services\WorkspaceEngine::isEngineEnabled($wsId, 'waba');
            if (!$wabaEnabled) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'ok' => false,
                        'message' => 'WhatsApp Flows require a WABA Cloud API workspace. Switch engine or connect a WABA number to use Forms.',
                    ], 403);
                }
                return redirect()->to('/more')->with('warning',
                    'WhatsApp Forms are only available on WABA workspaces. Connect a Cloud API number to enable this feature.');
            }
            return $next($request);
        }];
    }

    public function index(): View
    {
        $wsId = (int) (Auth::user()?->current_workspace_id ?? 0);
        $forms = WaForm::query()
            ->where('workspace_id', $wsId)
            ->withCount('submissions')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'all'         => WaForm::where('workspace_id', $wsId)->count(),
            'published'   => WaForm::where('workspace_id', $wsId)->where('status', 'published')->count(),
            'draft'       => WaForm::where('workspace_id', $wsId)->where('status', 'draft')->count(),
            'submissions' => \App\Models\WaFormSubmission::where('workspace_id', $wsId)->count(),
        ];

        // Connected WABA numbers — when a workspace has MORE THAN ONE, the
        // Publish button offers a picker so the operator chooses WHICH number
        // to publish the form on (Meta Flows publish is per-WABA). Without this
        // publish silently used the newest row — which could be an unverified
        // number and then Meta blocks it ("complete Business Verification").
        $wabaConfigs = WaProviderConfig::where('workspace_id', $wsId)
            ->where('provider', 'waba')
            ->orderByDesc('id')
            ->get()
            ->filter(function ($c) {
                $creds = $c->creds();
                $meta  = is_array($c->meta_json) ? $c->meta_json : [];
                $token = (string) ($creds['access_token'] ?? '');
                $waba  = (string) ($creds['waba_id'] ?? $meta['waba_id'] ?? $creds['whatsapp_business_account_id'] ?? '');
                return $token !== '' && $waba !== '';
            })
            ->values();

        return view('user.wa-forms.index', compact('forms', 'stats', 'wabaConfigs'));
    }

    /**
     * POST /wa-forms/sync — fetches all Flows from Meta for the connected WABA(s)
     * and synchronizes them into wa_forms table.
     */
    public function sync(Request $request): RedirectResponse
    {
        $wsId = (int) (Auth::user()?->current_workspace_id ?? 0);
        if (!$wsId) return back()->with('error', 'No workspace selected.');

        $wabaConfigs = WaProviderConfig::where('workspace_id', $wsId)
            ->where('provider', 'waba')
            ->orderByDesc('id')
            ->get();

        if ($wabaConfigs->isEmpty()) {
            \Log::warning('[WA-FORM-SYNC] No WABA provider configs for workspace', ['workspace_id' => $wsId]);
            return back()->with('error', 'No WABA provider configured — connect Meta first.');
        }

        $version = \App\Support\MetaGraphVersion::get('waba_graph_api_version');
        $base = "https://graph.facebook.com/{$version}";

        $totalSynced = 0;
        $errors = [];

        foreach ($wabaConfigs as $cfg) {
            $c    = $cfg->creds();
            $meta = is_array($cfg->meta_json) ? $cfg->meta_json : [];
            $token = (string) ($c['access_token'] ?? ($meta['access_token'] ?? ''));
            $wabaId = (string) ($c['waba_id']
                ?? $c['whatsapp_business_account_id']
                ?? $meta['waba_id']
                ?? $meta['whatsapp_business_account_id']
                ?? '');

            if ($token === '' || $wabaId === '') {
                \Log::warning('[WA-FORM-SYNC] skipping config without token/waba_id', [
                    'config_id' => $cfg->id,
                    'has_token' => $token !== '',
                    'has_waba'  => $wabaId !== '',
                ]);
                continue;
            }

            \Log::info('[WA-FORM-SYNC] pulling flows from Meta', [
                'config_id' => $cfg->id,
                'waba_id'   => $wabaId,
                'token_len' => strlen($token),
            ]);

            try {
                $resp = Http::withToken($token)->acceptJson()->timeout(20)
                    ->get("{$base}/{$wabaId}/flows", [
                        'fields' => 'id,name,status,categories,validation_errors,preview,json_version',
                        'limit'  => 100,
                    ]);

                \Log::info('[WA-FORM-SYNC] Meta response', [
                    'status' => $resp->status(),
                    'body'   => $resp->json() ?: substr($resp->body(), 0, 500),
                ]);

                if (!$resp->successful()) {
                    $err = $resp->json('error.message') ?? substr($resp->body(), 0, 150);
                    $errors[] = "WABA {$wabaId}: {$err}";
                    continue;
                }

                $metaFlows = (array) ($resp->json('data') ?? []);
                \Log::info('[WA-FORM-SYNC] found Meta flows', ['count' => count($metaFlows), 'waba_id' => $wabaId]);

                foreach ($metaFlows as $mf) {
                    $mFlowId = (string) ($mf['id'] ?? '');
                    if ($mFlowId === '') continue;

                    $title     = (string) ($mf['name'] ?? ('Flow ' . $mFlowId));
                    $rawStatus = strtoupper((string) ($mf['status'] ?? 'DRAFT'));
                    $status    = match ($rawStatus) {
                        'PUBLISHED'  => 'published',
                        'DEPRECATED' => 'paused',
                        'BLOCKED'    => 'paused',
                        default      => 'draft',
                    };

                    $cats = (array) ($mf['categories'] ?? []);
                    $audienceType = 'lead_capture';
                    if (!empty($cats[0])) {
                        $audienceType = match (strtoupper($cats[0])) {
                            'SURVEY'              => 'survey',
                            'APPOINTMENT_BOOKING' => 'appointment',
                            'SIGN_UP'             => 'onboarding',
                            'CUSTOMER_SUPPORT'    => 'support',
                            default               => 'lead_capture',
                        };
                    }

                    $existing = WaForm::where('workspace_id', $wsId)
                        ->where(function ($q) use ($mFlowId, $title) {
                            $q->where('meta_flow_id', $mFlowId)
                              ->orWhere('title', $title);
                        })
                        ->first();

                    // Try fetching flow asset to build definition
                    $def = null;
                    try {
                        $assetResp = Http::withToken($token)->timeout(10)->get("{$base}/{$mFlowId}/assets");
                        $assets = (array) ($assetResp->json('data') ?? []);
                        foreach ($assets as $asset) {
                            if (($asset['asset_type'] ?? '') === 'FLOW_JSON' && !empty($asset['download_url'])) {
                                $jsonContent = Http::timeout(10)->get($asset['download_url'])->json();
                                if (!empty($jsonContent['screens'])) {
                                    $screens = [];
                                    foreach ($jsonContent['screens'] as $si => $sc) {
                                        $layoutChildren = (array) ($sc['layout']['children'] ?? []);
                                        $fields = $this->extractFieldsFromFlowLayout($layoutChildren);
                                        $screens[] = [
                                            'id'     => (string) ($sc['id'] ?? ('screen_' . ($si + 1))),
                                            'label'  => (string) ($sc['title'] ?? ('Step ' . ($si + 1))),
                                            'fields' => $fields,
                                        ];
                                    }
                                    if (!empty($screens)) {
                                        $def = ['screens' => $screens];
                                    }
                                }
                                break;
                            }
                        }
                    } catch (\Throwable $e) {
                        \Log::info('[WA-FORM-SYNC] asset pull skipped: ' . $e->getMessage());
                    }

                    if ($existing) {
                        $existing->title = $title;
                        $existing->meta_flow_id = $mFlowId;
                        $existing->status = $status;
                        $existing->provider_config_id = $cfg->id;
                        if ($status === 'published' && !$existing->published_at) {
                            $existing->published_at = now();
                        }
                        if ($def !== null) {
                            $existing->definition_json = $def;
                        }
                        $existing->publish_error = null;
                        $existing->save();
                        \Log::info('[WA-FORM-SYNC] updated existing form', ['id' => $existing->id, 'meta_flow_id' => $mFlowId, 'status' => $status]);
                    } else {
                        // Mint unique slug
                        $slug = Str::slug($title);
                        $baseSlug = $slug; $n = 1;
                        while (WaForm::where('workspace_id', $wsId)->where('slug', $slug)->exists()) {
                            $slug = $baseSlug . '-' . (++$n);
                        }

                        if ($def === null) {
                            $def = ['screens' => [['id' => 'screen_1', 'label' => 'Step 1', 'fields' => []]]];
                        }

                        $newForm = WaForm::create([
                            'workspace_id'        => $wsId,
                            'user_id'             => Auth::id(),
                            'title'               => $title,
                            'slug'                => $slug,
                            'audience_type'       => $audienceType,
                            'status'              => $status,
                            'meta_flow_id'        => $mFlowId,
                            'provider_config_id'  => $cfg->id,
                            'published_at'        => $status === 'published' ? now() : null,
                            'definition_json'     => $def,
                            'send_button_label'   => 'Send',
                        ]);
                        \Log::info('[WA-FORM-SYNC] created new form from Meta', ['id' => $newForm->id, 'meta_flow_id' => $mFlowId]);
                    }
                    $totalSynced++;
                }
            } catch (\Throwable $e) {
                \Log::error('[WA-FORM-SYNC] failed for config ' . $cfg->id . ': ' . $e->getMessage());
                $errors[] = $e->getMessage();
            }
        }

        if (!empty($errors) && $totalSynced === 0) {
            return back()->with('error', 'Sync failed: ' . implode('; ', array_slice($errors, 0, 2)));
        }

        return back()->with('success', "Successfully synced {$totalSynced} form(s) from Meta WhatsApp Manager.");
    }

    public function create(): View
    {
        return view('user.wa-forms.builder', ['form' => null, 'mode' => 'create']);
    }

    /**
     * GET /wa-forms/api/list — JSON list for the flow builder picker.
     * Returns id, title, is_published per form.
     */
    public function apiList(): JsonResponse
    {
        $wsId = (int) (Auth::user()?->current_workspace_id ?? 0);
        $forms = WaForm::query()
            ->where('workspace_id', $wsId)
            ->orderByDesc('id')
            ->get(['id', 'title', 'status', 'meta_flow_id'])
            ->map(fn ($f) => [
                'id'           => $f->id,
                'title'        => $f->title,
                'status'       => $f->status,
                'is_published' => $f->status === 'published' && $f->meta_flow_id,
            ]);
        return response()->json(['ok' => true, 'forms' => $forms]);
    }

    public function edit(int $id): View
    {
        $wsId = (int) (Auth::user()?->current_workspace_id ?? 0);
        $form = WaForm::where('workspace_id', $wsId)->findOrFail($id);
        return view('user.wa-forms.builder', ['form' => $form, 'mode' => 'edit']);
    }

    /**
     * POST /wa-forms/api/save — wizard sends the full state on every save.
     * Returns the persisted form id so the builder can switch URL to edit-mode.
     */
    public function apiSave(Request $request): JsonResponse
    {
        $user = Auth::user();
        $wsId = (int) ($user?->current_workspace_id ?? 0);
        if (!$wsId) return response()->json(['ok' => false, 'error' => 'no_workspace'], 400);

        $data = $request->validate([
            'id'                  => 'nullable|integer',
            'title'               => 'required|string|max:140',
            'purpose'             => 'nullable|string|max:2000',
            'audience_type'       => 'required|string|max:32',
            'submission_cap'      => 'nullable|integer|min:0|max:1000000',
            'cap_reached_note'    => 'nullable|string|max:500',
            'send_button_label'   => 'nullable|string|max:40',
            'thank_you_note'      => 'nullable|string|max:500',
            'definition'          => 'required|array',
            'definition.screens'  => 'required|array|min:1',
        ]);

        $form = !empty($data['id']) ? WaForm::where('workspace_id', $wsId)->find($data['id']) : null;
        if (!$form) {
            $form = new WaForm();
            $form->workspace_id = $wsId;
            $form->user_id      = $user->id;
        }

        // Generate a unique slug per workspace.
        $slug = $form->slug ?: Str::slug($data['title']);
        $base = $slug; $n = 1;
        while (WaForm::where('workspace_id', $wsId)
            ->where('slug', $slug)
            ->where('id', '!=', $form->id ?? 0)
            ->exists()) {
            $slug = $base . '-' . (++$n);
        }

        $form->fill([
            'title'             => $data['title'],
            'slug'              => $slug,
            'purpose'           => $data['purpose'] ?? null,
            'audience_type'     => $data['audience_type'],
            'submission_cap'    => (int) ($data['submission_cap'] ?? 0),
            'cap_reached_note'  => $data['cap_reached_note'] ?? null,
            'send_button_label' => $data['send_button_label'] ?? 'Send',
            'thank_you_note'    => $data['thank_you_note'] ?? null,
            'definition_json'   => $data['definition'],
        ]);
        // Editing a published form drops it back to draft until re-publish.
        if ($form->status === 'published') {
            $form->status = 'draft';
        }
        $form->save();

        return response()->json([
            'ok'           => true,
            'id'           => $form->id,
            'slug'         => $form->slug,
            'redirect_to'  => route('user.wa-forms.edit', $form->id),
        ]);
    }

    /**
     * POST /wa-forms/{id}/publish — pushes the form to Meta's Flows API.
     * 3-step Meta flow: create flow row → upload flow_json asset → publish.
     */
    public function publish(int $id): RedirectResponse
    {
        $wsId = (int) (Auth::user()?->current_workspace_id ?? 0);
        $form = WaForm::where('workspace_id', $wsId)->findOrFail($id);

        // A workspace can hold SEVERAL WABA rows (re-connects, coexistence,
        // stale rows). Blindly taking ->first() often grabbed an empty/old row
        // and reported "credentials missing" even though a properly-connected
        // WABA exists. Pick the row whose decrypted creds actually carry BOTH
        // an access_token AND a waba_id (newest first). Also tolerate the
        // alternate key some connect paths used for the WABA id.
        $wabaConfigs = WaProviderConfig::where('workspace_id', $wsId)
            ->where('provider', 'waba')
            ->orderByDesc('id')
            ->get();

        // #29 — let the operator choose WHICH WABA to publish on. A 2-WABA
        // workspace otherwise silently used the newest row. When a
        // provider_config_id is passed, try it FIRST; it still falls back to
        // the other rows if the chosen one lacks usable creds.
        $requestedCfgId = (int) request()->input('provider_config_id', 0);
        if ($requestedCfgId > 0) {
            $wabaConfigs = $wabaConfigs->sortByDesc(fn ($c) => $c->id === $requestedCfgId ? 1 : 0)->values();
        }

        \Log::info('[WA-FORM-PUBLISH] start', [
            'form_id'      => $id,
            'workspace_id' => $wsId,
            'waba_rows'    => $wabaConfigs->count(),
            'waba_ids'     => $wabaConfigs->pluck('id')->all(),
        ]);

        if ($wabaConfigs->isEmpty()) {
            \Log::warning('[WA-FORM-PUBLISH] no WABA config rows for workspace', ['workspace_id' => $wsId]);
            return back()->with('error', 'No WABA provider configured — connect Meta first.');
        }
        $token = '';
        $wabaId = '';
        $phoneId = '';
        $selectedCfg = null;
        foreach ($wabaConfigs as $candidate) {
            $c    = $candidate->creds();
            $meta = is_array($candidate->meta_json) ? $candidate->meta_json : [];

            // Try creds first, then meta_json (some connect paths stash the
            // waba_id / token there, exactly like phone_number_id lives in meta).
            $t = (string) ($c['access_token'] ?? ($meta['access_token'] ?? ''));
            $w = (string) ($c['waba_id']
                ?? $c['whatsapp_business_account_id']
                ?? $meta['waba_id']
                ?? $meta['whatsapp_business_account_id']
                ?? '');

            // Diagnostic — log the KEY NAMES + presence flags, NEVER the secret
            // values, so the log shows WHERE the waba_id/token actually are.
            \Log::info('[WA-FORM-PUBLISH] candidate config', [
                'config_id'         => $candidate->id,
                'creds_decoded'     => !empty($c),
                'creds_keys'        => array_keys($c),
                'meta_keys'         => array_keys($meta),
                'has_access_token'  => $t !== '',
                'has_waba_id'       => $w !== '',
                'waba_id_len'       => strlen($w),
                'access_token_len'  => strlen($t),
            ]);

            if ($t !== '' && $w !== '') {
                $token = $t;
                $wabaId = $w;
                $phoneId = (string) ($meta['phone_number_id'] ?? ($c['phone_number_id'] ?? ''));
                $selectedCfg = $candidate;
                break;
            }
        }
        if ($token === '' || $wabaId === '') {
            \Log::warning('[WA-FORM-PUBLISH] no usable WABA creds — publish blocked', [
                'workspace_id'   => $wsId,
                'checked_rows'   => $wabaConfigs->count(),
                'has_token'      => $token !== '',
                'has_waba_id'    => $wabaId !== '',
            ]);
            return back()->with('error', 'WABA credentials missing (access_token or waba_id). Reconnect the WhatsApp Business number under Devices so Meta Flows can publish.');
        }

        \Log::info('[WA-FORM-PUBLISH] creds resolved OK', [
            'workspace_id' => $wsId,
            'waba_id_len'  => strlen($wabaId),
            'config_id'    => $selectedCfg?->id,
        ]);

        // Record which WABA this form published on so the workspace can SEE it
        // (and a re-publish can default to it). Guarded so it's safe before the
        // migration adding the column has run.
        if ($selectedCfg && \Illuminate\Support\Facades\Schema::hasColumn('wa_forms', 'provider_config_id')) {
            $form->provider_config_id = $selectedCfg->id;
            $form->save();
        }
        $version = \App\Support\MetaGraphVersion::get('waba_graph_api_version');
        $base = "https://graph.facebook.com/{$version}";

        try {
            $flowId = $form->meta_flow_id;

            // If we have an existing flowId, verify it still exists on Meta
            if ($flowId) {
                \Log::info('[WA-FORM-PUBLISH] verifying existing flow on Meta', [
                    'flow_id' => $flowId,
                    'url'     => "{$base}/{$flowId}",
                ]);
                $checkResp = Http::withToken($token)->acceptJson()->timeout(10)->get("{$base}/{$flowId}", [
                    'fields' => 'id,status,validation_errors',
                ]);
                \Log::info('[WA-FORM-PUBLISH] check existing flow response', [
                    'status' => $checkResp->status(),
                    'body'   => $checkResp->json() ?: $checkResp->body(),
                ]);
                if ($checkResp->status() === 404 || ($checkResp->status() === 400 && str_contains($checkResp->body(), 'does not exist'))) {
                    \Log::warning('[WA-FORM-PUBLISH] existing flow id invalid or belongs to another WABA, will recreate', ['old_flow_id' => $flowId]);
                    $flowId = null;
                    $form->meta_flow_id = null;
                    $form->save();
                }
            }

            if (!$flowId) {
                $category = strtoupper($this->mapCategory($form->audience_type));
                \Log::info('[WA-FORM-PUBLISH] creating flow on Meta', [
                    'url'        => "{$base}/{$wabaId}/flows",
                    'name'       => $form->title,
                    'category'   => $category,
                ]);

                $resp = Http::withToken($token)->acceptJson()->timeout(15)
                    ->post("{$base}/{$wabaId}/flows", [
                        'name'       => $form->title,
                        'categories' => [$category],
                    ]);

                \Log::info('[WA-FORM-PUBLISH] create flow response', [
                    'status' => $resp->status(),
                    'body'   => $resp->json() ?: $resp->body(),
                ]);

                if (!$resp->successful()) {
                    $errObj = $resp->json('error') ?? [];
                    $errDetail = $errObj['message'] ?? $resp->body();
                    throw new \RuntimeException('Meta create flow failed (HTTP ' . $resp->status() . '): ' . substr($errDetail, 0, 300));
                }
                $flowId = (string) ($resp->json('id') ?? '');
                if ($flowId === '') {
                    throw new \RuntimeException('Meta did not return a flow ID');
                }
                $form->meta_flow_id = $flowId;
                $form->save();
            }

            $flowJson = $this->buildMetaFlowJson($form);
            \Log::info('[WA-FORM-PUBLISH] generated flow.json', [
                'flow_id'  => $flowId,
                'json_len' => strlen($flowJson),
                'snippet'  => substr($flowJson, 0, 1000),
            ]);

            \Log::info('[WA-FORM-PUBLISH] uploading flow.json asset to Meta', [
                'url'     => "{$base}/{$flowId}/assets",
                'flow_id' => $flowId,
            ]);

            $assetResp = Http::withToken($token)->timeout(25)
                ->attach('file', $flowJson, 'flow.json', ['Content-Type' => 'application/json'])
                ->post("{$base}/{$flowId}/assets", [
                    'name'       => 'flow.json',
                    'asset_type' => 'FLOW_JSON',
                ]);

            \Log::info('[WA-FORM-PUBLISH] asset upload response from Meta', [
                'status' => $assetResp->status(),
                'body'   => $assetResp->json() ?: $assetResp->body(),
            ]);

            if (!$assetResp->successful()) {
                $errObj = $assetResp->json('error') ?? [];
                $errDetail = $errObj['message'] ?? $assetResp->body();
                throw new \RuntimeException('Upload flow asset failed (HTTP ' . $assetResp->status() . '): ' . substr($errDetail, 0, 300));
            }

            $validationErrors = (array) $assetResp->json('validation_errors', []);
            if (!empty($validationErrors)) {
                \Log::warning('[WA-FORM-PUBLISH] flow JSON validation errors detected', [
                    'flow_id'    => $flowId,
                    'form_id'    => $form->id,
                    'errors'     => $validationErrors,
                ]);
                $first = $validationErrors[0] ?? [];
                $detail = (string) ($first['error_type'] ?? '') . ': '
                        . (string) ($first['message'] ?? $first['error'] ?? 'invalid')
                        . (isset($first['pointers'][0]['line_start']) ? ' (line ' . $first['pointers'][0]['line_start'] . ')' : '');
                throw new \RuntimeException('Flow JSON invalid — ' . trim($detail));
            }

            // Flows public key encryption
            try {
                if ($phoneId !== '') {
                    \Log::info('[WA-FORM-PUBLISH] ensuring Flows public key on phone ID', ['phone_id' => $phoneId]);
                    $this->ensureFlowsPublicKey($selectedCfg, $token, $phoneId, $version);
                } else {
                    \Log::info('[WA-FORM-PUBLISH] phoneId empty, skipping public key upload for no-endpoint flow');
                }
            } catch (\Throwable $keyEx) {
                \Log::warning('[WA-FORM-PUBLISH] public key setup notice (non-fatal for no-endpoint flow): ' . $keyEx->getMessage());
            }

            \Log::info('[WA-FORM-PUBLISH] sending publish request to Meta', [
                'url' => "{$base}/{$flowId}/publish",
            ]);

            $pubResp = Http::withToken($token)->acceptJson()->timeout(20)
                ->post("{$base}/{$flowId}/publish");

            \Log::info('[WA-FORM-PUBLISH] publish response from Meta', [
                'status' => $pubResp->status(),
                'body'   => $pubResp->json() ?: $pubResp->body(),
            ]);

            if (!$pubResp->successful()) {
                $err  = (array) $pubResp->json('error', []);
                $code = (int) ($err['code'] ?? 0);
                $sub  = (int) ($err['error_subcode'] ?? 0);
                $body = (string) $pubResp->body();

                if ($code === 139000 || $sub === 4233020 || stripos($body, 'Blocked by Integrity') !== false) {
                    \Log::warning('[WA-FORM-PUBLISH] integrity block detected', [
                        'flow_id' => $flowId, 'form_id' => $form->id, 'workspace_id' => $wsId,
                        'code' => $code, 'error_subcode' => $sub, 'meta' => substr($body, 0, 500),
                    ]);
                    throw new \RuntimeException(
                        'Meta blocked publishing — error 139000 "Blocked by Integrity". Meta has placed an integrity check on this WhatsApp Business account. Per Meta documentation, contact WhatsApp/Meta Support in WhatsApp Manager to review your WABA standing.'
                    );
                }

                $errMsg = $err['message'] ?? substr($body, 0, 300);
                throw new \RuntimeException('Meta publish error (' . ($code ?: $pubResp->status()) . '): ' . $errMsg);
            }

            $form->forceFill([
                'status'        => 'published',
                'published_at'  => now(),
                'publish_error' => null,
            ])->save();

            \Log::info('[WA-FORM-PUBLISH] form published successfully', ['form_id' => $form->id, 'meta_flow_id' => $flowId]);

            return back()->with('success', 'Form published to Meta — ready to send in WhatsApp.');
        } catch (\Throwable $e) {
            \Log::error('[WA-FORM-PUBLISH] publish failed', [
                'form_id' => $form->id,
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);
            $form->forceFill(['publish_error' => mb_substr($e->getMessage(), 0, 1000)])->save();
            return back()->with('error', 'Publish failed — ' . mb_substr($e->getMessage(), 0, 250));
        }
    }

    /**
     * GET /wa-forms/{id}/submissions — every response customers submitted to
     * this form, newest first, with contact + decoded answers. Closes the
     * end-to-end loop (build → publish → send-in-flow → submit → view here).
     */
    public function submissions(int $id): View
    {
        $wsId = (int) (Auth::user()?->current_workspace_id ?? 0);
        $form = WaForm::where('workspace_id', $wsId)->findOrFail($id);

        $rows = \App\Models\WaFormSubmission::where('workspace_id', $wsId)
            ->where('form_id', $form->id)
            ->with('contact:id,name,first_name,last_name,mobile')
            ->orderByDesc('submitted_at')
            ->paginate(25)
            ->withQueryString();

        return view('user.wa-forms.submissions', [
            'form'   => $form,
            'rows'   => $rows,
            'labels' => $this->fieldLabels($form),
        ]);
    }

    /** GET /wa-forms/{id}/submissions/export — CSV of all submissions. */
    public function exportSubmissions(int $id): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $wsId   = (int) (Auth::user()?->current_workspace_id ?? 0);
        $form   = WaForm::where('workspace_id', $wsId)->findOrFail($id);
        $labels = $this->fieldLabels($form);
        $filename = 'form-' . $form->id . '-submissions-' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($wsId, $form, $labels) {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_merge(['Submitted at', 'Contact', 'Phone'], array_values($labels)));
            $guard = fn ($c) => in_array(substr((string) $c, 0, 1), ['=', '+', '-', '@'], true) ? "'" . $c : (string) $c;
            \App\Models\WaFormSubmission::where('workspace_id', $wsId)
                ->where('form_id', $form->id)
                ->with('contact:id,name,first_name,last_name,mobile')
                ->orderByDesc('submitted_at')
                ->chunk(500, function ($chunk) use ($out, $labels, $guard) {
                    foreach ($chunk as $s) {
                        $ans  = is_array($s->answers_json) ? $s->answers_json : [];
                        $name = $s->contact?->name ?: trim(($s->contact?->first_name ?? '') . ' ' . ($s->contact?->last_name ?? ''));
                        $row  = [
                            optional($s->submitted_at)->toDateTimeString(),
                            $name ?: '—',
                            $s->caller_phone ?: (string) ($s->contact?->mobile ?? ''),
                        ];
                        foreach (array_keys($labels) as $fid) {
                            $v = $ans[$fid] ?? '';
                            $row[] = is_array($v) ? implode(', ', $v) : (string) $v;
                        }
                        fputcsv($out, array_map($guard, $row));
                    }
                });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /** field_id => label map from the form's screen definition (skips headings). */
    private function fieldLabels(WaForm $form): array
    {
        $labels = [];
        foreach ((array) ($form->definition_json['screens'] ?? []) as $screen) {
            foreach ((array) ($screen['fields'] ?? []) as $f) {
                if (strtolower((string) ($f['kind'] ?? '')) === 'heading') continue;
                $fid = (string) ($f['id'] ?? '');
                if ($fid !== '') $labels[$fid] = (string) ($f['label'] ?? $fid);
            }
        }
        return $labels;
    }

    /**
     * Ensure the phone number has our Flows business encryption public key.
     * WhatsApp Flows can't be published/sent until a public key is uploaded to
     * the number (Meta 139002 / "Missing flows signed public key"). We generate
     * an RSA-2048 pair ONCE per WABA config, persist the private key (encrypted,
     * for decrypting flow-response payloads later), and upload the public key
     * (idempotent — re-posting the same key just refreshes it).
     */
    private function ensureFlowsPublicKey(?WaProviderConfig $cfg, string $token, string $phoneId, string $version): void
    {
        if (!$cfg) {
            throw new \RuntimeException('No WABA config resolved for the Flows public key.');
        }
        if ($phoneId === '') {
            throw new \RuntimeException('No phone_number_id on the WABA config — cannot attach the Flows public key. Reconnect the WABA number.');
        }

        $creds        = $cfg->creds();
        $publicKeyPem  = (string) ($creds['flows_public_key'] ?? '');
        $privateKeyPem = (string) ($creds['flows_private_key'] ?? '');

        if ($publicKeyPem === '' || $privateKeyPem === '') {
            $res = openssl_pkey_new([
                'private_key_bits' => 2048,
                'private_key_type' => OPENSSL_KEYTYPE_RSA,
            ]);
            if ($res === false) {
                throw new \RuntimeException('Could not generate an RSA key pair (openssl).');
            }
            openssl_pkey_export($res, $privateKeyPem);
            $details = openssl_pkey_get_details($res);
            $publicKeyPem = (string) ($details['key'] ?? '');
            if ($publicKeyPem === '' || $privateKeyPem === '') {
                throw new \RuntimeException('RSA key generation returned an empty PEM.');
            }
            $creds['flows_private_key'] = $privateKeyPem;
            $creds['flows_public_key']  = $publicKeyPem;
            $cfg->setCreds($creds)->save();
            \Log::info('[WA-FORM-PUBLISH] generated Flows RSA key pair', ['config_id' => $cfg->id, 'phone_id' => $phoneId]);
        }

        // Upload (idempotent) the public key to the phone number.
        $up = Http::withToken($token)->asForm()->timeout(20)
            ->post("https://graph.facebook.com/{$version}/{$phoneId}/whatsapp_business_encryption", [
                'business_public_key' => $publicKeyPem,
            ]);
        if (!$up->successful()) {
            throw new \RuntimeException('upload flows public key ' . $up->status() . ': ' . substr($up->body(), 0, 300));
        }
        \Log::info('[WA-FORM-PUBLISH] Flows public key uploaded', ['config_id' => $cfg->id, 'phone_id' => $phoneId]);
    }

    public function destroy(int $id): RedirectResponse
    {
        $wsId = (int) (Auth::user()?->current_workspace_id ?? 0);
        $form = WaForm::where('workspace_id', $wsId)->findOrFail($id);
        $form->delete();
        return redirect('/wa-forms')->with('success', 'Form deleted.');
    }

    public function duplicate(int $id): RedirectResponse
    {
        $wsId = (int) (Auth::user()?->current_workspace_id ?? 0);
        $src = WaForm::where('workspace_id', $wsId)->findOrFail($id);
        $copy = $src->replicate(['slug', 'meta_flow_id', 'published_at', 'status', 'submission_count']);
        $copy->title = $src->title . ' (copy)';
        $copy->slug  = Str::slug($copy->title . '-' . substr((string) Str::uuid(), 0, 4));
        $copy->status = 'draft';
        $copy->save();
        return redirect()->route('user.wa-forms.edit', $copy->id)->with('success', 'Form duplicated.');
    }

    // ────────────────────────────────────────────────────────────

    private function mapCategory(string $audienceType): string
    {
        // Meta's enum: SIGN_UP | SIGN_IN | APPOINTMENT_BOOKING | LEAD_GENERATION
        //              | CONTACT_US | CUSTOMER_SUPPORT | SURVEY | OTHER
        return match (strtolower($audienceType)) {
            'lead_capture' => 'LEAD_GENERATION',
            'survey'       => 'SURVEY',
            'appointment'  => 'APPOINTMENT_BOOKING',
            'feedback'     => 'SURVEY',
            'onboarding'   => 'SIGN_UP',
            'support'      => 'CUSTOMER_SUPPORT',
            default        => 'OTHER',
        };
    }

    /**
     * Translates our internal definition_json into Meta's Flow JSON.
     *
     * Verified against the official WhatsApp/WhatsApp-Flows-Tools repo
     * (Meta's own examples) — three things matter:
     *   1. Form fields MUST be wrapped in a `Form` component (name="form")
     *      — bare children directly in SingleColumnLayout don't capture
     *      values for the complete-action payload.
     *   2. Property names are HYPHENATED in Flow JSON:
     *      `on-click-action`, `data-source`, `input-type`, `helper-text`,
     *      `min-chars`, `max-chars`.
     *   3. The `complete` action's payload must reference each field as
     *      `${form.<field_name>}` so submission carries the values back
     *      to our webhook.
     *
     * Version `5.1` is broadly supported (Meta's own examples use 3.1;
     * pywa uses 7.0). 5.1 supports navigate + complete + all our
     * components without version-gated quirks.
     */
    private function buildMetaFlowJson(WaForm $form): string
    {
        $kindToMeta = [
            'text'     => 'TextInput',
            'long_text'=> 'TextArea',
            'email'    => 'TextInput',
            'phone'    => 'TextInput',
            'number'   => 'TextInput',
            'dropdown' => 'Dropdown',
            'choice'   => 'RadioButtonsGroup',
            'multi'    => 'CheckboxGroup',
            'date'     => 'DatePicker',
            'heading'  => 'TextHeading',
        ];
        $inputType = [
            'text'   => 'text',
            'email'  => 'email',
            'phone'  => 'phone',
            'number' => 'number',
        ];

        $screens = [];
        // Meta Flow screen ids allow ONLY letters + underscores (no digits),
        // so index-based ids are spreadsheet-letter encoded: 0→A, 1→B, … 26→AA.
        $screenName = function (int $n): string {
            $s = '';
            do { $s = chr(65 + ($n % 26)) . $s; $n = intdiv($n, 26) - 1; } while ($n >= 0);
            return 'SCREEN_' . $s;
        };
        $screensDef = (array) ($form->definition_json['screens'] ?? []);
        foreach ($screensDef as $i => $screen) {
            $formChildren = [];   // goes inside the Form component
            $captureMap   = [];   // { field_id => "${form.field_id}" } for complete payload

            foreach ((array) ($screen['fields'] ?? []) as $field) {
                $kind = strtolower((string) ($field['kind'] ?? 'text'));
                $type = $kindToMeta[$kind] ?? 'TextInput';
                $fieldName = (string) ($field['id'] ?? ('fld_' . Str::random(6)));

                if ($type === 'TextHeading') {
                    // Display-only — TextHeading takes `text`, no name/required.
                    $formChildren[] = [
                        'type' => 'TextHeading',
                        'text' => (string) ($field['label'] ?? ''),
                    ];
                    continue;
                }

                $node = [
                    'type'     => $type,
                    'name'     => $fieldName,
                    'label'    => (string) ($field['label'] ?? 'Field'),
                    'required' => (bool) ($field['required'] ?? false),
                ];
                if (isset($inputType[$kind])) {
                    $node['input-type'] = $inputType[$kind];
                }
                if (in_array($type, ['Dropdown','RadioButtonsGroup','CheckboxGroup'], true)) {
                    $node['data-source'] = array_values(array_map(
                        fn ($o, $idx) => ['id' => 'opt_' . $idx, 'title' => is_string($o) ? $o : ($o['title'] ?? '')],
                        (array) ($field['options'] ?? []),
                        array_keys((array) ($field['options'] ?? []))
                    ));
                }
                if (!empty($field['hint'])) {
                    $node['helper-text'] = (string) $field['hint'];
                }
                $formChildren[] = $node;

                // Capture for the complete-action payload so each value
                // travels back to our nfm_reply webhook.
                $captureMap[$fieldName] = '${form.' . $fieldName . '}';
            }

            $isLast  = $i === count($screensDef) - 1;
            $btnText = (string) ($form->send_button_label ?: ($isLast ? 'Send' : 'Continue'));

            // Footer with the operator-configured Send button. On the
            // last screen the on-click-action is `complete` and carries
            // every captured field as a payload entry. Intermediate
            // screens navigate to the next screen.
            $footer = [
                'type'  => 'Footer',
                'label' => $btnText,
            ];
            if ($isLast) {
                // `complete` payload MUST be an object literal of
                // `${form.X}` references — otherwise the values don't
                // make it back to the submission webhook.
                $footer['on-click-action'] = [
                    'name'    => 'complete',
                    'payload' => $captureMap ?: (object) [],
                ];
            } else {
                $footer['on-click-action'] = [
                    'name' => 'navigate',
                    'next' => ['type' => 'screen', 'name' => $screenName($i + 1)],
                    // Forward the captured values to the next screen so
                    // multi-step forms can keep state without re-asking.
                    'payload' => $captureMap ?: (object) [],
                ];
            }
            $formChildren[] = $footer;

                $screens[] = [
                'id'       => $screenName($i),
                'title'    => (string) ($screen['label'] ?? ('Step ' . ($i + 1))),
                'terminal' => $isLast,
                'success'  => $isLast ? true : null,
                'data'     => (object) [],
                'layout'   => [
                    'type'     => 'SingleColumnLayout',
                    'children' => [[
                        'type'     => 'Form',
                        'name'     => 'form',
                        'children' => $formChildren,
                    ]],
                ],
            ];
            if (!$isLast) {
                unset($screens[count($screens) - 1]['success']);
            }
        }

        // Meta WhatsApp Flows JSON — this is a SELF-CONTAINED (no-endpoint) flow:
        // the final screen's Footer uses the `complete` action to return the
        // captured fields, so there is NO server data-exchange.
        //   - version:        "5.1" — Flow schema version.
        //   - routing_model:  {} — dict mapping each screen id → screens it can
        //                     navigate to; built from the linear screen order.
        //   - NO data_api_version: including it flags the flow as an ENDPOINT
        //     flow, which makes Meta demand an `endpoint_uri` and refuse to
        //     publish (139002 / 4233024). Omitting it keeps the flow no-endpoint.
        $routingModel = [];
        foreach ($screens as $i => $s) {
            $next = $i + 1 < count($screens) ? [$screenName($i + 1)] : [];
            $routingModel[$s['id']] = $next;
        }
        return json_encode([
            'version'          => '5.1',
            'routing_model'    => $routingModel ?: (object) [],
            'screens'          => $screens,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Recursively extract form inputs from Meta Flow screen layout.
     */
    private function extractFieldsFromFlowLayout(array $children): array
    {
        $fields = [];
        foreach ($children as $ch) {
            if (!is_array($ch)) continue;
            $type = (string) ($ch['type'] ?? '');
            if (!empty($ch['children']) && is_array($ch['children'])) {
                $fields = array_merge($fields, $this->extractFieldsFromFlowLayout($ch['children']));
            }
            if (in_array($type, ['Footer', 'Form', 'SingleColumnLayout', 'TextHeading', 'TextSubheading', 'TextBody', 'TextCaption', 'Image'], true)) {
                continue;
            }
            if (!empty($ch['name'])) {
                $fields[] = [
                    'id'       => (string) $ch['name'],
                    'kind'     => strtolower($type ?: 'text'),
                    'label'    => (string) ($ch['label'] ?? ($ch['text'] ?? $ch['name'])),
                    'required' => (bool) ($ch['required'] ?? false),
                ];
            }
        }
        return $fields;
    }
}

