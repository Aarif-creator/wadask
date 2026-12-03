<?php

namespace App\Services\Waba;

use App\Models\WaProviderConfig;
use App\Models\WaTemplate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Pulls the templates that already live in a workspace's WhatsApp
 * Business Account (created directly in Meta Business Manager, or
 * approved before the WABA was connected here) INTO our local
 * `wa_templates` table.
 *
 * This is the missing half of the template sync: TemplateSyncSweeper
 * only REFRESHES the status of rows we ourselves submitted (rows that
 * already carry a `meta_template_id`). It never discovers templates
 * that exist on Meta's side but not in our DB — which is exactly why a
 * freshly-connected WABA with 8 approved templates showed an empty
 * Template Library.
 *
 * Importer = inverse of TemplatePayloadBuilder: it walks Meta's
 * `components[]` array (HEADER / BODY / FOOTER / BUTTONS / CAROUSEL)
 * and reconstructs our local header / template_body / footer / buttons
 * / carousel_data / attachment_type columns, then upserts keyed on
 * `meta_template_id` so re-running is idempotent (no duplicates).
 *
 * Read-only against Meta (GET only) — safe to run on page load.
 */
class TemplateImporter
{
    /**
     * Import every template from the workspace's primary WABA.
     *
     * @return array{imported:int, updated:int, total:int}
     * @throws RuntimeException when the workspace has no WABA connected.
     */
    public function forWorkspace(int $workspaceId): array
    {
        // Sync EVERY connected WABA account (a workspace can have several), so a
        // 3-number workspace pulls all three accounts' templates — each stamped
        // with its own provider_config_id by upsert(). Was: primary account only,
        // which left the other accounts' templates missing/stuck.
        $configs = $this->wabaConfigs($workspaceId);
        if ($configs->isEmpty()) {
            throw new RuntimeException('No WhatsApp Business (Cloud API) account is connected for this workspace. Connect a WABA first, then sync.');
        }

        $imported = 0;
        $updated  = 0;
        $total    = 0;
        $orphaned = 0;        // local templates Meta no longer has → reset to pending
        $ok       = 0;        // accounts that synced without throwing
        $failures = [];       // per-account "<label>: <reason>" for the aggregate error

        foreach ($configs as $cfg) {
            // One broken WABA row must NOT abort the whole sync. A workspace can
            // hold several WABA configs (e.g. a coexistence connect left one with
            // NO access_token, or one whose token lacks whatsapp_business_management);
            // `new TemplateClient($cfg)` / list() throws for that one. Previously
            // the first bad config killed the entire loop, so the templates page
            // showed one account's "missing access_token" even when ANOTHER account
            // was fine. Isolate each account: skip a failure, keep the good ones,
            // and remember the reason so the user learns WHICH account failed WHY.
            try {
                $r = $this->importOne($cfg, $workspaceId);
                $imported += $r['imported'];
                $updated  += $r['updated'];
                $total    += $r['total'];
                $orphaned += $r['orphaned'] ?? 0;
                $ok++;
            } catch (\Throwable $e) {
                $label = $cfg->phone_number ?: ($cfg->display_label ?: ('WABA #' . $cfg->id));
                $failures[] = $label . ': ' . $e->getMessage();
                Log::warning('[WABA-template-import] account skipped', [
                    'workspace' => $workspaceId,
                    'config'    => $cfg->id,
                    'error'     => $e->getMessage(),
                ]);
            }
        }

        // If NOT ONE account synced, the sync genuinely failed — surface the
        // SPECIFIC reason(s) (naming each account) instead of the old misleading
        // single "missing access_token". One good account → we return its totals
        // and the bad ones are logged (best-effort; the good sync still lands).
        if ($ok === 0 && !empty($failures)) {
            throw new RuntimeException(
                count($failures) === 1
                    ? $failures[0]
                    : "Couldn't sync any connected WhatsApp Business account:\n• " . implode("\n• ", $failures)
            );
        }

        return ['imported' => $imported, 'updated' => $updated, 'total' => $total, 'orphaned' => $orphaned];
    }

    /** Import every template from ONE WABA account (paged). */
    private function importOne(WaProviderConfig $cfg, int $workspaceId): array
    {
        // Guard: the SAME WhatsApp Business Account can be connected in two
        // workspaces (e.g. a client re-connects it under a second login). But
        // `wa_templates.meta_template_id` is GLOBALLY unique, so importing the
        // same Meta template into a second workspace would blow up with a raw
        // `1062 Duplicate entry` SQLSTATE. Detect that up front and surface a
        // clear, human message instead — the first workspace that connected the
        // account owns its templates; the later one must disconnect it there
        // first (or manage templates from that workspace).
        $ownerWs = $this->conflictingOwnerWorkspace($cfg, $workspaceId);
        if ($ownerWs !== null) {
            $label = $cfg->phone_number
                ?: ('WABA ' . (string) ($cfg->creds()['waba_id'] ?? ''));
            Log::warning('[WABA-template-import] blocked — account already connected elsewhere', [
                'workspace'       => $workspaceId,
                'config'          => $cfg->id,
                'owner_workspace' => $ownerWs,
            ]);
            throw new RuntimeException(sprintf(
                'This WhatsApp Business account (%s) is already connected in another workspace, so its templates are managed there. A WhatsApp number can only sync templates in one workspace at a time — disconnect it from the other workspace first, then sync here.',
                $label
            ));
        }

        $client = new TemplateClient($cfg);

        $imported = 0;
        $updated  = 0;
        $total    = 0;
        $after    = null;
        $guard    = 0; // hard page cap so a pathological cursor can't loop forever
        $metaIds  = []; // every template id Meta returned — used to spot orphans

        do {
            $page = $client->list($after, 200);
            $rows = is_array($page['data'] ?? null) ? $page['data'] : [];

            foreach ($rows as $tpl) {
                if (!is_array($tpl) || empty($tpl['id'])) {
                    continue;
                }
                $total++;
                $metaIds[] = (string) $tpl['id'];
                [$isNew] = $this->upsert($cfg, $workspaceId, $tpl);
                $isNew ? $imported++ : $updated++;
            }

            $after = $page['paging']['cursors']['after'] ?? null;
            $hasNext = !empty($page['paging']['next']) && $after;
            $guard++;
        } while ($hasNext && $guard < 50);

        // ORPHAN RECONCILE — a local template linked to a Meta id that Meta no
        // longer returns (deleted/renamed on Meta, or a name that only ever
        // existed locally) lingers forever showing a false "Approved" and breaks
        // sends with 132001 "template does not exist". Unlink those and flip them
        // back to PENDING/unsubmitted so the operator can just re-submit them (the
        // "Submit to Meta" button reappears once meta_template_id is null), which
        // recreates the template on Meta. Only when the list fetch actually
        // returned templates ($total > 0) — an empty page (transient) must NEVER
        // orphan the whole library. Scoped to THIS WABA's rows.
        $orphaned = 0;
        if ($total > 0) {
            $orphans = WaTemplate::query()
                ->where('workspace_id', $workspaceId)
                ->where('provider_config_id', $cfg->id)
                ->where('channel', 'waba')
                ->whereNotNull('meta_template_id')
                ->whereNotIn('meta_template_id', $metaIds)
                ->get();
            foreach ($orphans as $o) {
                $o->update([
                    'meta_template_id' => null,       // unlink the dead Meta id → re-submittable
                    'meta_status'      => 'PENDING',
                    'status'           => 'pending',
                    'approved_at'      => null,
                    'last_synced_at'   => now(),
                ]);
                $orphaned++;
                Log::info('[WABA-template-import] orphan reset to pending (not on Meta)', [
                    'workspace' => $workspaceId, 'config' => $cfg->id,
                    'tpl' => $o->id, 'name' => $o->template_name,
                ]);
            }
        }

        Log::info('[WABA-template-import] done', [
            'workspace' => $workspaceId,
            'config'    => $cfg->id,
            'imported'  => $imported,
            'updated'   => $updated,
            'total'     => $total,
            'orphaned'  => $orphaned,
        ]);

        return ['imported' => $imported, 'updated' => $updated, 'total' => $total, 'orphaned' => $orphaned];
    }

    /** ALL WhatsApp Cloud (waba) provider configs for the workspace. */
    private function wabaConfigs(int $workspaceId)
    {
        return WaProviderConfig::query()
            ->where('workspace_id', $workspaceId)
            ->where('provider', 'waba')
            ->get();
    }

    /**
     * If this WABA account (same `waba_id`) is already connected in a
     * DIFFERENT workspace by an EARLIER-created config, return that
     * workspace's id — it owns the account's templates. `waba_id` lives in
     * the encrypted credentials blob, so we decrypt-compare in PHP rather
     * than filtering in SQL. First-connected (lowest config id) wins, so the
     * original workspace keeps syncing and only the later duplicate is
     * blocked. Returns null when there is no conflict.
     */
    private function conflictingOwnerWorkspace(WaProviderConfig $cfg, int $workspaceId): ?int
    {
        $wabaId = (string) ($cfg->creds()['waba_id'] ?? '');
        if ($wabaId === '') {
            return null; // no account id to compare — nothing we can assert
        }

        $earlierElsewhere = WaProviderConfig::query()
            ->where('provider', 'waba')
            ->where('workspace_id', '!=', $workspaceId)
            ->where('id', '<', $cfg->id)
            ->get();

        foreach ($earlierElsewhere as $other) {
            if ((string) ($other->creds()['waba_id'] ?? '') === $wabaId) {
                return (int) $other->workspace_id;
            }
        }

        return null;
    }

    /** The workspace's WhatsApp Cloud provider config (must be `waba`). */
    private function wabaConfig(int $workspaceId): ?WaProviderConfig
    {
        $primary = WaProviderConfig::primaryForWorkspace($workspaceId)->first();
        if ($primary && $primary->provider === 'waba') {
            return $primary;
        }
        // Primary might be another engine in a multi-engine workspace — fall
        // back to ANY waba config for the workspace.
        return WaProviderConfig::query()
            ->where('workspace_id', $workspaceId)
            ->where('provider', 'waba')
            ->first();
    }

    /**
     * Create or update the local row for one Meta template.
     *
     * @return array{0:bool}  [true] when a new row was created.
     */
    private function upsert(WaProviderConfig $cfg, int $workspaceId, array $tpl): array
    {
        $metaId = (string) $tpl['id'];

        $existing = WaTemplate::query()
            ->where('meta_template_id', $metaId)
            ->where('workspace_id', $workspaceId)
            ->first();

        // Fallback reconcile: an OLDER local row may have been submitted before
        // we tracked meta_template_id, so it's stuck "pending" while Meta shows
        // it approved. Match an un-linked WABA row by name + language (compared
        // in PHP so it works even though template_name is encrypted) and LINK it
        // — instead of creating a duplicate. This is the "approved-shows-pending"
        // sync fix.
        if (!$existing) {
            $wantName = strtolower(trim((string) ($tpl['name'] ?? '')));
            $wantLang = strtolower((string) ($tpl['language'] ?? 'en_US'));
            $wantBase = explode('_', $wantLang)[0];   // en_US -> en
            if ($wantName !== '') {
                $existing = WaTemplate::query()
                    ->where('workspace_id', $workspaceId)
                    ->where('channel', 'waba')
                    ->whereNull('meta_template_id')
                    ->get()
                    ->first(function ($row) use ($wantName, $wantLang, $wantBase) {
                        if (strtolower(trim((string) $row->template_name)) !== $wantName) return false;
                        // Tolerate region-code drift: our row may store `en`
                        // while Meta returns `en_US` (or vice-versa). Exact match
                        // first, then compare the BASE language so the "stuck in
                        // review" row still links + inherits the approved status.
                        $rowLang = strtolower((string) $row->language);
                        if ($rowLang === $wantLang) return true;
                        $rowBase = explode('_', $rowLang)[0];
                        return $rowBase !== '' && $rowBase === $wantBase;
                    });
            }
        }

        // Final reconcile: a row with THIS Meta template id may already exist
        // under a workspace/config that has since been removed (the client moved
        // the WABA account to another workspace, or reconnected it under a new
        // config). Because meta_template_id is GLOBALLY unique, a fresh insert
        // would blow up with 1062 "Duplicate entry … meta_template_id_unique".
        // An account that is STILL active elsewhere was already blocked up front
        // by conflictingOwnerWorkspace(), so any row we find here is orphaned —
        // adopt it into this workspace (the $data below re-homes workspace_id +
        // provider_config_id) instead of failing the whole sync.
        if (!$existing) {
            $existing = WaTemplate::query()->where('meta_template_id', $metaId)->first();
        }

        $parsed = $this->parseComponents((array) ($tpl['components'] ?? []));

        $metaStatus = strtoupper((string) ($tpl['status'] ?? 'APPROVED'));
        $localStatus = match ($metaStatus) {
            'APPROVED'             => 'approved',
            'REJECTED'             => 'rejected',
            'PENDING', 'IN_APPEAL' => 'pending',
            default                => 'pending',
        };

        // Meta category is UPPER (UTILITY/MARKETING/AUTHENTICATION); our
        // meta_category column stores it lower-cased to match the create form.
        $metaCategory = strtolower((string) ($tpl['category'] ?? '')) ?: null;

        $data = [
            'workspace_id'       => $workspaceId,
            'provider_config_id' => $cfg->id,
            'channel'            => 'waba',
            'meta_template_id'   => $metaId,
            'meta_status'        => $metaStatus,
            'meta_category'      => $metaCategory,
            'quality_score'      => TemplateSyncSweeper::normalizeQualityScore($tpl['quality_score'] ?? null, 'UNKNOWN'),
            'template_name'      => (string) ($tpl['name'] ?? 'imported_template'),
            'language'           => (string) ($tpl['language'] ?? 'en_US'),
            'parameter_format'   => strtoupper((string) ($tpl['parameter_format'] ?? 'POSITIONAL')) ?: 'POSITIONAL',
            'template_type'      => $parsed['template_type'],
            'header'             => $parsed['header'],
            'template_body'      => $parsed['template_body'],
            'footer'             => $parsed['footer'],
            'buttons'            => $parsed['buttons'] ?: null,
            // PRESERVE the operator's per-card images across re-syncs. Meta's
            // template API never returns carousel card media (only an upload
            // handle that is NOT a sendable media id), so parseCarousel sets
            // every card's `image` to NULL. A naive overwrite therefore wiped
            // the images the operator attached in the editor on EVERY sync —
            // leaving each card with no header, no body vars, and quick-reply-
            // only buttons, which sends as cards with empty `components` and
            // Meta rejects the whole broadcast with
            // "template.components.cards.components is required". Same hazard,
            // and same remedy, as header_sample_url below: keep the structure
            // Meta is authoritative for (body text, buttons, card count/order)
            // but carry the existing card media forward.
            // Localize card images to our own disk at sync so every send has a
            // PERMANENT, fetchable image — the same footing a normal media
            // template has from its operator-uploaded attachment. Without this,
            // carousel cards held only Meta's signed, EXPIRING sample-handle URL,
            // which fails the send with "Media upload error" once it lapses.
            'carousel_data'      => $this->localizeCarouselImages($this->mergeCarouselData(
                $existing?->carousel_data,
                $parsed['carousel_data']
            )),
            'attachment_type'    => $parsed['attachment_type'],
            // Meta's approved sample image for a media header (example.header_handle[0]).
            // parseComponents captured it, but $data never carried it across — so the
            // sync reported "updated" while silently dropping the URL, header_sample_url
            // stayed NULL, and every IMAGE-header send failed "no image could be
            // resolved" no matter how many times the operator re-synced.
            // Only overwrite when Meta actually sent one, so a re-sync that omits the
            // sample can't wipe a URL (or an uploaded image) we already hold.
            ...($parsed['header_sample_url'] ? ['header_sample_url' => $parsed['header_sample_url']] : []),
            // Tag each {{N}} placeholder so the broadcast/campaign composer
            // renders a mapping field for it (Meta only gives us the text, not
            // which contact attribute fills each slot — the operator maps that
            // when they send). Positional keys by default; remappable in the UI.
            //
            // PRESERVE the operator's slot→attribute mapping across re-syncs.
            // Meta returns only positional placeholders ({{1}}) with no
            // attribute identity, so a naive rebuild keys every slot to its own
            // number — wiping a mapping the operator set in the editor
            // ({{1}} → first_name). Meta approval (and the PENDING sweep) then
            // made the template render the literal "1" and the editor show
            // "— not mapped —". Layer the freshly-parsed structure (authoritative
            // for slot COUNT/positions) over the existing non-numeric keys so a
            // real attribute map survives every sync.
            'variable_map'       => $this->mergeVariableMap(
                $existing?->variable_map,
                $this->buildVariableMap($parsed['header'], $parsed['template_body'])
            ),
            'status'             => $localStatus,
            'last_synced_at'     => now(),
        ];

        if ($metaStatus === 'REJECTED') {
            $data['rejection_reason_code'] = (string) ($tpl['rejection_reason'] ?? '') ?: null;
        }

        if ($existing) {
            $existing->fill($data);
            if ($metaStatus === 'APPROVED' && !$existing->approved_at) {
                $existing->approved_at = now();
            }
            $existing->save();
            return [false];
        }

        // A category is required on our side (industry bucket) but Meta
        // doesn't carry one — default to 'utility' which is the safe bucket.
        $data['category']     = 'utility';
        $data['user_id']      = Auth::id();
        $data['submitted_at'] = now();
        if ($metaStatus === 'APPROVED') {
            $data['approved_at'] = now();
        }

        try {
            WaTemplate::create($data);
        } catch (\Illuminate\Database\QueryException $e) {
            // Safety net for a race: a row with this globally-unique
            // meta_template_id may have slipped in between our lookup and this
            // insert. Rather than 1062-ing the whole sync, adopt that row into
            // this workspace ($data re-homes workspace_id + provider_config_id).
            // The genuinely-active-elsewhere case is already blocked up front by
            // conflictingOwnerWorkspace(), so anything reaching here is the same
            // template and safe to re-home.
            if ((string) ($e->errorInfo[1] ?? '') === '1062'
                || str_contains($e->getMessage(), 'meta_template_id')) {
                $orphan = WaTemplate::query()->where('meta_template_id', $metaId)->first();
                if ($orphan) {
                    $orphan->fill($data);
                    if ($metaStatus === 'APPROVED' && !$orphan->approved_at) {
                        $orphan->approved_at = now();
                    }
                    $orphan->save();
                    return [false];
                }
            }
            throw $e;
        }
        return [true];
    }

    /**
     * Walk Meta's `components[]` and rebuild our local field shape.
     * Inverse of TemplatePayloadBuilder::buildComponents().
     *
     * @return array{header:?string, template_body:?string, footer:?string,
     *               buttons:array, attachment_type:string,
     *               template_type:string, carousel_data:?array}
     */
    private function parseComponents(array $components): array
    {
        $out = [
            'header'          => null,
            'template_body'   => null,
            'footer'          => null,
            'buttons'         => [],
            'attachment_type' => 'none',
            'template_type'   => 'standard',
            'carousel_data'   => null,
            'header_sample_url' => null,
        ];

        $isAuth = false;

        foreach ($components as $c) {
            if (!is_array($c)) continue;
            $type = strtoupper((string) ($c['type'] ?? ''));

            switch ($type) {
                case 'HEADER':
                    $fmt = strtoupper((string) ($c['format'] ?? 'TEXT'));
                    if ($fmt === 'TEXT') {
                        $out['header'] = (string) ($c['text'] ?? '') ?: null;
                    } elseif (in_array($fmt, ['IMAGE', 'VIDEO', 'DOCUMENT', 'LOCATION'], true)) {
                        $out['attachment_type'] = strtolower($fmt);
                        // Capture Meta's OWN approved sample media URL. On a GET,
                        // a media header carries it under example.header_handle[0]
                        // — a downloadable URL to the exact image the template was
                        // approved with. Without it, an imported IMAGE-header
                        // template has no image to send (Meta gives the format,
                        // never the bytes), so every send fails 132012. The sender
                        // fetches this + uploads it to Meta for a media id.
                        $handle = $c['example']['header_handle'][0] ?? null;
                        if (is_string($handle) && $handle !== '') {
                            $out['header_sample_url'] = $handle;
                        }
                        // TEMP DIAGNOSTIC — proves whether Meta actually returned the
                        // sample on THIS sync. `build` also proves the running code is
                        // this version (stale opcache would never emit the line).
                        // has_example=false → Meta withheld it; nothing to capture and
                        // no amount of re-syncing will help (upload a header image).
                        \Log::info('tplImport:header', [
                            'build'        => 'header-sample-v1',
                            'format'       => $fmt,
                            'has_example'  => isset($c['example']),
                            'has_handle'   => isset($c['example']['header_handle']),
                            'handle'       => is_string($handle) ? substr($handle, 0, 120) : null,
                            'example_keys' => isset($c['example']) && is_array($c['example']) ? array_keys($c['example']) : [],
                        ]);
                    }
                    break;

                case 'BODY':
                    $out['template_body'] = (string) ($c['text'] ?? '') ?: null;
                    // Auth templates carry no body text but DO set this flag.
                    if (!empty($c['add_security_recommendation'])) {
                        $isAuth = true;
                    }
                    break;

                case 'FOOTER':
                    $out['footer'] = (string) ($c['text'] ?? '') ?: null;
                    if (isset($c['code_expiration_minutes'])) {
                        $isAuth = true;
                        // Keep the real validity Meta approved, not our default 10.
                        $out['code_expiration_minutes'] = (int) $c['code_expiration_minutes'];
                    }
                    break;

                case 'BUTTONS':
                    $out['buttons'] = $this->parseButtons((array) ($c['buttons'] ?? []), $isAuth);
                    break;

                case 'CAROUSEL':
                    $out['template_type'] = 'carousel';
                    $out['carousel_data'] = $this->parseCarousel((array) ($c['cards'] ?? []));
                    break;
            }
        }

        // Detect auth either from the body/footer flags above or an OTP button.
        $hasOtpButton = collect($out['buttons'])
            ->contains(fn ($b) => in_array($b['type'] ?? '', ['otp_one_tap', 'otp_copy'], true));
        if (($isAuth || $hasOtpButton) && $out['template_type'] !== 'carousel') {
            $out['template_type'] = 'auth';
        }

        return $out;
    }

    /**
     * Build the positional `variable_map` from the {{N}} placeholders in the
     * header + body, so the broadcast/campaign composer knows how many merge
     * fields to render. Meta only hands us the placeholder text, not which
     * contact attribute fills each slot, so the key defaults to the slot number
     * (the operator maps it to a real attribute in the composer).
     *
     * Output: ['header' => [['num'=>1,'key'=>'1']], 'body' => [['num'=>1,'key'=>'1'],...]]
     */
    private function buildVariableMap(?string $header, ?string $body): ?array
    {
        $extract = function (?string $text): array {
            if (!$text) return [];
            $out = [];
            $seen = [];
            if (preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', $text, $m)) {
                $i = 1;
                foreach ($m[1] as $name) {
                    if (isset($seen[$name])) continue;
                    $seen[$name] = true;
                    $out[] = ['num' => $i++, 'key' => (string) $name];
                }
            }
            return $out;
        };
        $map = [];
        if ($h = $extract($header)) $map['header'] = $h;
        if ($b = $extract($body))   $map['body']   = $b;
        return $map ?: null;
    }

    /**
     * Merge a freshly-parsed positional `variable_map` with the one already
     * stored on the row, PRESERVING operator-assigned attribute keys.
     *
     * Meta only knows positional placeholders ({{1}}), so the rebuilt map keys
     * every slot to its own number. The operator, however, maps each slot to a
     * real contact attribute in the editor ({{1}} → first_name), stored as the
     * slot's `key`. Blindly taking the fresh map wiped that on every approval /
     * sync, so the template rendered the literal "1" and the editor showed
     * "— not mapped —".
     *
     * Rule: the FRESH map is authoritative for which slots EXIST (Meta may have
     * added/removed a placeholder). For each surviving slot we keep the stored
     * key when it is a real attribute (non-numeric); a stored literal number
     * carries no mapping, so the fresh positional default wins. Same slot `num`
     * links the two sides.
     */
    private function mergeVariableMap(?array $existing, ?array $fresh): ?array
    {
        if (!is_array($fresh) || !is_array($existing)) return $fresh;

        foreach (['header', 'body'] as $section) {
            if (empty($fresh[$section]) || !is_array($fresh[$section])) continue;

            // Index the operator's stored keys by slot number for this section.
            $priorByNum = [];
            foreach ((array) ($existing[$section] ?? []) as $entry) {
                if (!is_array($entry)) continue;
                $num = (string) ($entry['num'] ?? '');
                $key = (string) ($entry['key'] ?? '');
                if ($num !== '' && $key !== '') $priorByNum[$num] = $key;
            }
            if (!$priorByNum) continue;

            foreach ($fresh[$section] as $i => $entry) {
                if (!is_array($entry)) continue;
                $priorKey = $priorByNum[(string) ($entry['num'] ?? '')] ?? null;
                // Keep the operator's real attribute (non-numeric) key; a stored
                // literal number is an unmapped slot, so let the fresh default win.
                if ($priorKey !== null && $priorKey !== '' && !ctype_digit($priorKey)) {
                    $fresh[$section][$i]['key'] = $priorKey;
                }
            }
        }
        return $fresh;
    }

    /**
     * Map Meta's button shape back to our local `buttons[]` convention
     * (the same one the create form + TemplatePayloadBuilder use).
     */
    private function parseButtons(array $metaButtons, bool $authContext = false): array
    {
        $out = [];
        foreach ($metaButtons as $b) {
            if (!is_array($b)) continue;
            $btype = strtoupper((string) ($b['type'] ?? ''));
            $text  = (string) ($b['text'] ?? '');

            switch ($btype) {
                case 'URL':
                    $out[] = ['type' => 'visit_website', 'text' => $text, 'value' => (string) ($b['url'] ?? '')];
                    break;
                case 'PHONE_NUMBER':
                    $out[] = ['type' => 'call_phone', 'text' => $text, 'value' => (string) ($b['phone_number'] ?? '')];
                    break;
                case 'COPY_CODE':
                    $example = $b['example'] ?? [];
                    $code = is_array($example) ? (string) ($example[0] ?? '') : (string) $example;
                    $out[] = ['type' => 'copy_code', 'text' => $text ?: 'Copy code', 'value' => $code];
                    break;
                case 'OTP':
                    $otpType = strtoupper((string) ($b['otp_type'] ?? 'COPY_CODE'));
                    $out[] = [
                        'type' => $otpType === 'ONE_TAP' ? 'otp_one_tap' : 'otp_copy',
                        'text' => $text ?: 'Copy code',
                    ];
                    break;
                case 'QUICK_REPLY':
                    $out[] = ['type' => 'quick_reply', 'text' => $text];
                    break;
                default:
                    // FLOW / CATALOG / MPM / VOICE_CALL etc. — keep a generic
                    // quick-reply-ish row so the button still renders in the UI
                    // rather than vanishing on import.
                    $out[] = ['type' => 'quick_reply', 'text' => $text ?: $btype];
            }
        }
        return $out;
    }

    /**
     * Rebuild carousel cards from Meta's GET response. Each card's HEADER
     * carries Meta's OWN approved sample media under example.header_handle[0]
     * — the SAME structure as a top-level media header (see parseComponents)
     * — so we capture it as the card's `image`, exactly like header_sample_url.
     * That is why a synced carousel can now send with no manual re-upload: the
     * card header media comes down with the sync, just like a normal media
     * template's image. (mergeCarouselData still preserves an operator-uploaded
     * image when a later sync omits the handle, so nothing is wiped either way.)
     */
    private function parseCarousel(array $cards): array
    {
        $out = [];
        foreach ($cards as $card) {
            if (!is_array($card)) continue;
            $comps = (array) ($card['components'] ?? []);
            $row = ['title' => '', 'body' => '', 'image' => null, 'header_format' => 'image', 'buttons' => []];
            foreach ($comps as $c) {
                if (!is_array($c)) continue;
                $type = strtoupper((string) ($c['type'] ?? ''));
                if ($type === 'HEADER') {
                    $fmt = strtoupper((string) ($c['format'] ?? 'IMAGE'));
                    if (in_array($fmt, ['IMAGE', 'VIDEO'], true)) {
                        $row['header_format'] = strtolower($fmt);
                    }
                    // Meta's approved card sample — a downloadable URL to the
                    // exact media the card was approved with. This is what was
                    // being dropped, leaving the card with no header to send.
                    $handle = $c['example']['header_handle'][0] ?? null;
                    if (is_string($handle) && $handle !== '') {
                        $row['image'] = $handle;
                    }
                } elseif ($type === 'BODY') {
                    $row['body'] = (string) ($c['text'] ?? '');
                } elseif ($type === 'BUTTONS') {
                    $row['buttons'] = $this->parseButtons((array) ($c['buttons'] ?? []));
                }
            }
            $out[] = $row;
        }
        return $out;
    }

    /**
     * Layer freshly-parsed carousel cards over the ones we already hold so a
     * re-sync keeps the operator's per-card media. Meta is authoritative for
     * body text, buttons and card count/order; it never returns card media,
     * so parseCarousel always yields `image => null`. For each card position
     * we keep the parsed structure but restore the existing `image` (and any
     * stored `header_format`) whenever the parse produced none — exactly the
     * header_sample_url preservation pattern, applied per card.
     *
     * Matched positionally (by card_index), which is how Meta identifies
     * carousel cards. If Meta added a card the operator hadn't seen, it simply
     * arrives with image=null and the editor flags it for an upload.
     *
     * @param  array<int,array>|null  $existing
     * @param  array<int,array>|null  $parsed
     * @return array<int,array>|null
     */
    private function mergeCarouselData(?array $existing, ?array $parsed): ?array
    {
        // Non-carousel templates carry a NULL carousel_data — keep it null.
        if (empty($parsed) || !is_array($parsed)) {
            return $parsed;
        }
        if (empty($existing) || !is_array($existing)) {
            return $parsed;
        }
        $existing  = array_values($existing);
        $isRemote  = fn (string $v) => str_starts_with($v, 'http://') || str_starts_with($v, 'https://');
        foreach ($parsed as $idx => &$card) {
            if (!is_array($card)) continue;
            $prev = $existing[$idx] ?? null;
            if (!is_array($prev)) continue;
            $parsedImg = (string) ($card['image'] ?? '');
            $prevImg   = (string) ($prev['image'] ?? '');
            // Prefer a LOCAL image we already hold over (a) an empty parse, or
            // (b) a fresh Meta sample handle. Meta's handle is a SIGNED, EXPIRING
            // URL — once localized to our own disk it is permanent and always
            // fetchable at send, so keeping it avoids reverting to a handle that
            // will later fail the send with "Media upload error". A genuinely new
            // Meta handle only wins when we have no local copy yet.
            $prevIsLocal = $prevImg !== '' && !$isRemote($prevImg);
            if ($prevIsLocal && ($parsedImg === '' || $isRemote($parsedImg))) {
                $card['image'] = $prev['image'];
                if (!empty($prev['header_format'])) {
                    $card['header_format'] = $prev['header_format'];
                }
            } elseif ($parsedImg === '' && $prevImg !== '') {
                $card['image'] = $prev['image'];
                if (!empty($prev['header_format'])) {
                    $card['header_format'] = $prev['header_format'];
                }
            }
        }
        unset($card);
        return $parsed;
    }

    /**
     * Download any carousel card image that is still a remote Meta sample
     * handle (scontent.whatsapp.net) to our own disk, so the SEND has a
     * permanent, fetchable image. Meta's handle URLs are signed and EXPIRE
     * (the oe= timestamp); relying on them at send time fails with
     * "Media upload error" once they lapse, and carousel cards — unlike a
     * top-level media header — have no operator-uploaded fallback. Localizing
     * once at sync removes that dependency. mergeCarouselData then carries the
     * local path forward, so this downloads each image only once.
     *
     * Best-effort: on any failure the remote URL is left in place (the send
     * can still try it while the handle is fresh).
     *
     * @param  array<int,array>|null  $cards
     * @return array<int,array>|null
     */
    private function localizeCarouselImages(?array $cards): ?array
    {
        if (empty($cards) || !is_array($cards)) return $cards;
        foreach ($cards as $idx => &$card) {
            if (!is_array($card)) continue;
            $img = (string) ($card['image'] ?? '');
            // Only remote handles need localizing; a local path or empty is skipped.
            if ($img === '' || !(str_starts_with($img, 'http://') || str_starts_with($img, 'https://'))) {
                continue;
            }
            try {
                // Browser UA: scontent.whatsapp.net answers header-less server
                // requests with an HTML error page instead of the bytes.
                $resp = \Illuminate\Support\Facades\Http::timeout(30)
                    ->withOptions(['allow_redirects' => true])
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36',
                        'Accept'     => 'image/avif,image/webp,image/png,image/jpeg,video/mp4,*/*;q=0.8',
                    ])
                    ->get($img);
                if (!$resp->successful()) continue;
                $ctype = strtolower(trim(explode(';', (string) ($resp->header('Content-Type') ?: ''))[0]));
                // A CDN error page is HTML, not media — never store that.
                if ($ctype === '' || str_starts_with($ctype, 'text/')) continue;
                $bytes = $resp->body();
                if ($bytes === '') continue;
                $isVideo = str_contains($ctype, 'mp4') || str_contains($ctype, 'video');
                $ext = $isVideo ? 'mp4'
                    : (str_contains($ctype, 'png') ? 'png'
                        : (str_contains($ctype, 'webp') ? 'webp' : 'jpg'));
                $path = 'wa-templates/carousel/' . \Illuminate\Support\Str::random(40) . '.' . $ext;
                \Illuminate\Support\Facades\Storage::disk(media_disk())->put($path, $bytes);
                $card['image']         = $path;
                $card['header_format'] = $isVideo ? 'video' : 'image';
            } catch (\Throwable $e) {
                Log::warning('[tplImport] carousel image localize failed', [
                    'idx' => $idx, 'err' => $e->getMessage(),
                ]);
                // keep the remote URL as best-effort fallback
            }
        }
        unset($card);
        return $cards;
    }
}
