<?php

namespace App\Http\Controllers;

use App\Models\AiCallAssistant;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\SystemSetting;
use App\Models\Tag;
use App\Models\VoiceNumber;
use App\Models\WaCallPermission;
use App\Models\WaProviderConfig;
use App\Models\WaVoiceCampaign;
use App\Models\WaVoiceCampaignRecipient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Voice Campaigns (/wa-voice-campaigns) — 5-step wizard, permission-first funnel,
 * and wallet pre-check/billing for WABA Cloud API & SIP outbound campaigns.
 */
class WaVoiceCampaignsController extends Controller
{
    private function workspaceId(): int
    {
        return (int) (Auth::user()?->current_workspace_id ?? 0);
    }

    private function ratePerMinMinor(): int
    {
        $configured = (int) SystemSetting::get('voice_rate_per_min_minor', WaVoiceCampaign::RATE_PER_MIN_MINOR);
        return max(1, $configured);
    }

    private function outboundCallers(int $wsId): array
    {
        $callers = [];

        if (Schema::hasTable('wa_provider_configs')) {
            $wabas = WaProviderConfig::where('workspace_id', $wsId)
                ->where('provider', 'waba')
                ->get();
            foreach ($wabas as $w) {
                $meta = (array) ($w->meta_json ?? []);
                $phone = (string) ($meta['display_phone_number'] ?? $meta['phone_number_id'] ?? ('WABA #' . $w->id));
                $callers[] = [
                    'key'   => 'waba:' . $w->id,
                    'type'  => 'waba',
                    'id'    => $w->id,
                    'label' => $phone . ' (WABA Cloud API)',
                ];
            }
        }

        if (Schema::hasTable('voice_numbers')) {
            $sips = VoiceNumber::where('workspace_id', $wsId)->where('is_active', true)->get();
            foreach ($sips as $s) {
                $callers[] = [
                    'key'   => 'sip:' . $s->id,
                    'type'  => 'sip',
                    'id'    => $s->id,
                    'label' => $s->caller_id_number . ' (' . $s->name . ' · ' . $s->transport . ')',
                ];
            }
        }

        return $callers;
    }

    /**
     * GET /wa-voice-campaigns — Campaign list with funnel progress & caller banner.
     */
    public function index(): View
    {
        $wsId = $this->workspaceId();

        $campaigns = Schema::hasTable('wa_voice_campaigns')
            ? WaVoiceCampaign::where('workspace_id', $wsId)->with('assistant')->orderByDesc('id')->paginate(20)
            : collect();

        $callers = $this->outboundCallers($wsId);

        return view('user.wa-voice-campaigns.index', [
            'campaigns'  => $campaigns,
            'hasCallers' => count($callers) > 0,
            'callers'    => $callers,
        ]);
    }

    /**
     * GET /wa-voice-campaigns/create — 5-step Voice Campaign Creation Wizard.
     */
    public function create(): View
    {
        $wsId = $this->workspaceId();
        $user = Auth::user();

        $callers = $this->outboundCallers($wsId);

        $assistants = Schema::hasTable('ai_call_assistants')
            ? AiCallAssistant::where('workspace_id', $wsId)->orderBy('name')->get(['id', 'name'])
            : collect();

        $groups = Schema::hasTable('contact_groups')
            ? ContactGroup::where('workspace_id', $wsId)
                ->get(['id', 'user_group'])
                ->sortBy('user_group', SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
            : collect();

        $tags = Schema::hasTable('tags')
            ? Tag::where('workspace_id', $wsId)->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('user.wa-voice-campaigns.create', [
            'callers'          => $callers,
            'assistants'       => $assistants,
            'groups'           => $groups,
            'tags'             => $tags,
            'ratePerMinMinor'  => $this->ratePerMinMinor(),
            'walletMinor'      => (int) ($user?->wallet_currency_minor ?? 0),
            'walletCredits'    => (int) ($user?->wallet_credits ?? 0),
        ]);
    }

    /**
     * POST /wa-voice-campaigns — Validate 5-step wizard, build permission-first funnel, check wallet & launch.
     */
    public function store(Request $request): JsonResponse
    {
        $wsId = $this->workspaceId();
        $user = Auth::user();
        if ($wsId <= 0 || !$user) {
            return response()->json(['ok' => false, 'message' => __('Select a workspace first.')], 422);
        }

        $data = $request->validate([
            'name'              => ['required', 'string', 'max:160'],
            'caller_key'        => ['required', 'string', 'max:64'],
            'strategy'          => ['required', 'in:ai_agent,audio_blast'],
            'assistant_id'      => ['nullable', 'integer'],
            'audio_file'        => ['nullable', 'file', 'mimes:mp3,wav,ogg', 'max:20480'],
            'greeting_text'     => ['nullable', 'string', 'max:2000'],
            'amd_policy'        => ['required', 'in:hangup,voicemail,retry'],
            'group_ids'         => ['nullable', 'array'],
            'group_ids.*'       => ['integer'],
            'tag_ids'           => ['nullable', 'array'],
            'tag_ids.*'         => ['integer'],
            'csv_file'          => ['nullable', 'file', 'mimes:csv,txt', 'max:5120'],
            'manual_numbers'    => ['nullable', 'string', 'max:20000'],
            'window_start'      => ['required', 'string', 'max:8'],
            'window_end'        => ['required', 'string', 'max:8'],
            'timezone'          => ['required', 'string', 'max:64'],
            'concurrency_limit' => ['required', 'integer', 'min:1', 'max:50'],
            'allow_outside_24h' => ['nullable', 'boolean'],
            'launch'            => ['nullable', 'boolean'],
        ]);

        // Resolve caller type + id
        [$callerType, $callerRefStr] = array_pad(explode(':', $data['caller_key'], 2), 2, '');
        if (!in_array($callerType, ['waba', 'sip'], true) || !ctype_digit($callerRefStr)) {
            return response()->json(['ok' => false, 'message' => __('Select a valid outbound caller ID.')], 422);
        }
        $callerIdRef = (int) $callerRefStr;
        $callerLabel = collect($this->outboundCallers($wsId))->firstWhere('key', $data['caller_key'])['label'] ?? $data['caller_key'];

        // Upload audio drop if audio_blast
        $audioPath = null;
        if ($request->hasFile('audio_file')) {
            $audioPath = $request->file('audio_file')->store('voice-campaigns/' . $wsId, 'public');
        }

        // Collect recipients from Groups, Tags, CSV, Manual numbers
        $targets = [];
        $addTarget = function (?int $contactId, ?string $name, string $rawPhone) use (&$targets) {
            $digits = preg_replace('/\D+/', '', $rawPhone);
            if (strlen($digits) < 7) {
                return;
            }
            $normalized = '+' . $digits;
            if (!isset($targets[$normalized])) {
                $targets[$normalized] = [
                    'contact_id' => $contactId,
                    'name'       => $name ? trim($name) : null,
                    'phone'      => $normalized,
                ];
            }
        };

        if (!empty($data['group_ids'])) {
            $wantedGroupIds = array_map('intval', $data['group_ids']);
            $groupContacts = Contact::where('workspace_id', $wsId)
                ->get(['id', 'name', 'country_code', 'mobile', 'contact_group'])
                ->filter(function ($c) use ($wantedGroupIds) {
                    $cGroups = is_array($c->contact_group) ? array_map('intval', $c->contact_group) : [];
                    return !empty(array_intersect($cGroups, $wantedGroupIds));
                });
            foreach ($groupContacts as $c) {
                $addTarget($c->id, $c->name, (string) ($c->country_code . $c->mobile));
            }
        }

        if (!empty($data['tag_ids'])) {
            $tagContacts = Contact::where('workspace_id', $wsId)
                ->whereHas('tags', fn ($q) => $q->whereIn('tags.id', $data['tag_ids']))
                ->get(['id', 'name', 'country_code', 'mobile']);
            foreach ($tagContacts as $c) {
                $addTarget($c->id, $c->name, (string) ($c->country_code . $c->mobile));
            }
        }

        if ($request->hasFile('csv_file')) {
            $lines = file($request->file('csv_file')->getRealPath(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $idx => $line) {
                $cols = str_getcsv($line);
                if ($idx === 0 && isset($cols[0]) && preg_match('/phone|mobile|number/i', $cols[0])) {
                    continue;
                }
                $p = (string) ($cols[0] ?? '');
                $n = (string) ($cols[1] ?? '');
                $addTarget(null, $n !== '' ? $n : null, $p);
            }
        }

        if (!empty($data['manual_numbers'])) {
            $lines = preg_split('/[\r\n,;]+/', $data['manual_numbers']) ?: [];
            foreach ($lines as $line) {
                $addTarget(null, null, trim($line));
            }
        }

        $totalTargets = count($targets);
        if ($totalTargets === 0) {
            return response()->json(['ok' => false, 'message' => __('Add at least one valid recipient phone number.')], 422);
        }

        $ratePerMin = $this->ratePerMinMinor();
        $estimatedCostMinor = $totalTargets * $ratePerMin;
        $wantsLaunch = (bool) ($data['launch'] ?? false);

        if ($wantsLaunch && (int) $user->wallet_currency_minor < $estimatedCostMinor && (int) $user->wallet_credits <= 0) {
            return response()->json([
                'ok'      => false,
                'message' => __('Insufficient wallet balance. Top up your wallet at /account?tab=wallet before launching.'),
            ], 422);
        }

        // Check existing WABA call permissions for permission-first funnel
        $allowedLookup = [];
        if ($callerType === 'waba' && Schema::hasTable('wa_call_permissions')) {
            $perms = WaCallPermission::where('wa_provider_config_id', $callerIdRef)
                ->where('status', 'allowed')
                ->pluck('contact_wa_id')
                ->all();
            foreach ($perms as $p) {
                $allowedLookup[preg_replace('/\D+/', '', (string) $p)] = true;
            }
        }

        $campaign = DB::transaction(function () use (
            $wsId, $user, $data, $callerType, $callerIdRef, $callerLabel,
            $audioPath, $targets, $totalTargets, $estimatedCostMinor, $wantsLaunch, $allowedLookup
        ) {
            $callableCount = 0;
            $rows = [];
            $now = now();

            foreach ($targets as $t) {
                $digits = preg_replace('/\D+/', '', $t['phone']);
                $isAllowed = $callerType === 'sip' || isset($allowedLookup[$digits]);
                if ($isAllowed) {
                    $callableCount++;
                }
                $rows[] = [
                    'workspace_id'      => $wsId,
                    'contact_id'        => $t['contact_id'],
                    'name'              => $t['name'],
                    'phone'             => $t['phone'],
                    'permission_status' => $isAllowed ? 'allowed' : 'requested',
                    'call_status'       => 'pending',
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];
            }

            $camp = WaVoiceCampaign::create([
                'workspace_id'         => $wsId,
                'user_id'              => $user->id,
                'name'                 => $data['name'],
                'caller_type'          => $callerType,
                'caller_id_ref'        => $callerIdRef,
                'caller_label'         => $callerLabel,
                'strategy'             => $data['strategy'],
                'assistant_id'         => $data['strategy'] === 'ai_agent' ? ($data['assistant_id'] ?? null) : null,
                'audio_path'           => $audioPath,
                'greeting_text'        => $data['greeting_text'] ?? null,
                'amd_policy'           => $data['amd_policy'],
                'window_start'         => $data['window_start'],
                'window_end'           => $data['window_end'],
                'timezone'             => $data['timezone'],
                'concurrency_limit'    => (int) $data['concurrency_limit'],
                'allow_outside_24h'    => (bool) ($data['allow_outside_24h'] ?? false),
                'status'               => $wantsLaunch ? 'running' : 'draft',
                'total_targets'        => $totalTargets,
                'callable_count'       => $callableCount,
                'estimated_cost_minor' => $estimatedCostMinor,
                'started_at'           => $wantsLaunch ? $now : null,
            ]);

            foreach ($rows as &$r) {
                $r['campaign_id'] = $camp->id;
            }
            WaVoiceCampaignRecipient::insert($rows);

            return $camp;
        });

        return response()->json([
            'ok'       => true,
            'message'  => $wantsLaunch ? __('Voice campaign launched.') : __('Voice campaign saved as draft.'),
            'redirect' => route('user.wa-voice-campaigns.show', $campaign->id),
        ]);
    }

    /**
     * GET /wa-voice-campaigns/{id} — View permission-first funnel & recipient status.
     */
    public function show(int $id): View
    {
        $wsId = $this->workspaceId();
        $campaign = WaVoiceCampaign::where('workspace_id', $wsId)->with('assistant')->findOrFail($id);
        $recipients = WaVoiceCampaignRecipient::where('campaign_id', $campaign->id)
            ->orderBy('id')
            ->paginate(50);

        $funnel = [
            'requested' => WaVoiceCampaignRecipient::where('campaign_id', $campaign->id)->where('permission_status', 'requested')->count(),
            'allowed'   => WaVoiceCampaignRecipient::where('campaign_id', $campaign->id)->where('permission_status', 'allowed')->count(),
            'declined'  => WaVoiceCampaignRecipient::where('campaign_id', $campaign->id)->where('permission_status', 'declined')->count(),
        ];

        return view('user.wa-voice-campaigns.show', compact('campaign', 'recipients', 'funnel'));
    }

    /**
     * POST /wa-voice-campaigns/{id}/toggle — Pause or resume a voice campaign.
     */
    public function toggle(int $id): RedirectResponse
    {
        $campaign = WaVoiceCampaign::where('workspace_id', $this->workspaceId())->findOrFail($id);
        $campaign->status = $campaign->status === 'running' ? 'paused' : 'running';
        if ($campaign->status === 'running' && !$campaign->started_at) {
            $campaign->started_at = now();
        }
        $campaign->save();

        return back()->with('status', __('Campaign status updated to :status.', ['status' => $campaign->status]));
    }

    /**
     * POST /wa-voice-campaigns/{id}/harvest — Refresh permission-first funnel counts.
     */
    public function harvest(int $id): RedirectResponse
    {
        $wsId = $this->workspaceId();
        $campaign = WaVoiceCampaign::where('workspace_id', $wsId)->findOrFail($id);

        if ($campaign->caller_type === 'waba' && $campaign->caller_id_ref && Schema::hasTable('wa_call_permissions')) {
            $perms = WaCallPermission::where('wa_provider_config_id', $campaign->caller_id_ref)->get();
            $statusByDigits = [];
            foreach ($perms as $p) {
                $statusByDigits[preg_replace('/\D+/', '', (string) $p->contact_wa_id)] = (string) $p->status;
            }

            WaVoiceCampaignRecipient::where('campaign_id', $campaign->id)
                ->where('permission_status', 'requested')
                ->chunkById(200, function ($chunk) use ($statusByDigits) {
                    foreach ($chunk as $rec) {
                        $d = preg_replace('/\D+/', '', (string) $rec->phone);
                        if (isset($statusByDigits[$d]) && in_array($statusByDigits[$d], ['allowed', 'declined'], true)) {
                            $rec->update(['permission_status' => $statusByDigits[$d]]);
                        }
                    }
                });
        }

        $campaign->callable_count = WaVoiceCampaignRecipient::where('campaign_id', $campaign->id)
            ->where('permission_status', 'allowed')
            ->count();
        $campaign->save();

        return back()->with('status', __('Funnel harvested: :count callable recipients.', ['count' => $campaign->callable_count]));
    }
}
