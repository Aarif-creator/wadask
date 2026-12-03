<?php

namespace App\Services\Email;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\EmailAccount;
use App\Models\InboxMessage;
use App\Models\WaTemplate;
use App\Models\Workspace;
use App\Models\WpCampaign;
use App\Models\WpCampaignContact;
use App\Services\TemplateOverrideResolver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Sends an email campaign from PHP over the NATIVE SMTP transport — the native
 * twin of App\Services\Mailtrixy\EmailCampaignRunner (same campaign builder,
 * audience, scheduling, pacing, analytics; only the transport differs).
 *
 * Picked at WaCampaignsController::runCampaignNowPaced when the campaign's email
 * sender (device_id) is a real email_accounts row. It REUSES the whole campaign
 * runtime: per-recipient status lands in wp_campaign_contacts (so
 * recomputeAggregates() + the detail/analytics pages light up), each send is
 * mirrored into the unified inbox, and email volume has its own plan cap
 * (email_monthly_limit) — never the WhatsApp wallet.
 *
 * SENDER: campaigns.device_id = the email_accounts id (sender key 'email:<id>').
 * SUBJECT: the builder's Header field (wp_campaigns.custom_header), else the
 * campaign name. THREADING: a campaign thread keys raw_jid as
 * 'email:<accountId>:<recipientAddress>', so every campaign to one address
 * collapses onto one replyable thread (InboxDispatcher routes a reply on it
 * natively).
 */
class EmailCampaignRunner
{
    /** @param array<int,int> $contactIds */
    public function run(WpCampaign $campaign, array $contactIds): array
    {
        // ONE RUNNER PER CAMPAIGN — the stall sweep would otherwise re-arm a
        // still-sending campaign and mail everyone twice.
        $lock = Cache::lock('email-campaign-' . $campaign->id, 180);
        if (! $lock->get()) {
            Log::warning('[EMAIL-CAMPAIGN-NATIVE] duplicate run skipped — already sending', ['campaign_id' => $campaign->id]);

            return ['ok' => false, 'error' => __('This campaign is already sending.')];
        }

        try {
            return $this->runLocked($campaign, $contactIds);
        } finally {
            optional($lock)->release();
        }
    }

    private function runLocked(WpCampaign $campaign, array $contactIds): array
    {
        $wsId = (int) $campaign->workspace_id;
        $ws   = Workspace::find($wsId);

        $campaign->forceFill(['last_run_at' => now()])->save();

        if (! \App\Services\PlanLimitGuard::hasFeature($ws, 'access_email')) {
            $campaign->forceFill(['status' => 'failed'])->save();

            return ['ok' => false, 'error' => __('Your plan does not include Email.')];
        }

        // Native mailbox — must belong to THIS workspace and be active.
        $box = $campaign->device_id
            ? EmailAccount::query()->whereKey((int) $campaign->device_id)->where('workspace_id', $wsId)->first()
            : EmailAccount::forWorkspace($wsId);

        if (! $box || ! $box->active) {
            $campaign->forceFill(['status' => 'failed'])->save();
            Log::warning('[EMAIL-CAMPAIGN-NATIVE] no sendable mailbox', ['campaign_id' => $campaign->id, 'device_id' => $campaign->device_id]);

            return ['ok' => false, 'error' => __('This campaign has no connected mailbox. Connect one on the Channels page, then pick it as the campaign sender.')];
        }

        // Email-only plan cap — never the WhatsApp wallet.
        try {
            \App\Services\PlanLimitGuard::check($ws, 'email_monthly_limit', $this->monthlyOutbound($wsId));
        } catch (\App\Exceptions\PlanLimitReachedException $e) {
            $campaign->forceFill(['status' => 'failed'])->save();

            return ['ok' => false, 'error' => $e->getMessage()];
        }

        $bodyRaw = $campaign->template_id
            ? (string) (optional(WaTemplate::find($campaign->template_id))->template_body ?? '')
            : (string) ($campaign->custom_message ?? '');

        $subjectRaw = trim((string) ($campaign->custom_header ?? '')) ?: trim((string) ($campaign->campaign_name ?? ''));

        $recipients = $this->recipients($wsId, $contactIds);

        // Mail each address ONCE per run (two contact rows can hold one address).
        $seen = []; $dupIds = [];
        $recipients = array_values(array_filter($recipients, function ($c) use (&$seen, &$dupIds) {
            $addr = strtolower(trim((string) $c['email']));
            if (isset($seen[$addr])) { $dupIds[] = (int) $c['id']; return false; }
            $seen[$addr] = true;
            return true;
        }));
        if (! empty($dupIds)) {
            WpCampaignContact::query()->where('campaign_id', $campaign->id)->whereIn('contact_id', $dupIds)
                ->whereNotIn('status', ['sent', 'delivered', 'read', 'responded', 'unsubscribed'])
                ->update(['status' => 'skipped', 'error_message' => __('Duplicate email address — already sent on this run')]);
        }

        if (empty($recipients)) {
            $campaign->forceFill(['status' => 'failed'])->save();
            $this->markDropped($campaign, $contactIds, []);

            return ['ok' => false, 'error' => __('No recipients with an email address')];
        }

        $this->markDropped($campaign, $contactIds, array_column($recipients, 'id'));

        $resolver = app(TemplateOverrideResolver::class);
        $hasOutboundCol = Schema::hasColumn('conversations', 'last_outbound_at');

        $deadlineAt = null;
        if (! empty($campaign->expires_at)) {
            try { $deadlineAt = \Illuminate\Support\Carbon::parse($campaign->expires_at); } catch (\Throwable $e) { $deadlineAt = null; }
        }
        if ($deadlineAt && $deadlineAt->isPast()) {
            return $this->endExpired($campaign);
        }

        // One SMTP session for the whole batch — fifty logins a minute looks like
        // abuse to a provider. Falls back to per-message if the session can't open.
        $sender  = new MailSender($box);
        $session = $sender->openSession();
        if (empty($session['ok'])) {
            Log::info('[EMAIL-CAMPAIGN-NATIVE] batch session not opened, sending per-message', ['campaign_id' => $campaign->id, 'error' => $session['error'] ?? null]);
        }

        $runStart = time(); $maxRunSec = 20; $beat = $runStart;
        $stoppedForTime = false; $operatorHalted = false;
        $sent = 0; $failed = 0;

        try {
            foreach ($recipients as $cr) {
                if (in_array(WpCampaign::where('id', $campaign->id)->value('status'), ['cancelled', 'paused'], true)) {
                    $operatorHalted = true;
                    break;
                }
                if ($deadlineAt && $deadlineAt->isPast()) {
                    $this->endExpired($campaign);

                    return ['ok' => true, 'sent' => $sent, 'failed' => $failed, 'expired' => true];
                }
                if (time() - $runStart >= $maxRunSec) {
                    $stoppedForTime = true;
                    break;
                }
                if (time() - $beat >= 10) {
                    $beat = time();
                    WpCampaign::where('id', $campaign->id)->update(['last_run_at' => now()]);
                }

                $prior = (string) WpCampaignContact::query()
                    ->where('campaign_id', $campaign->id)->where('contact_id', (int) $cr['id'])->value('status');
                if (in_array($prior, ['sent', 'delivered', 'read', 'responded', 'unsubscribed', 'skipped'], true)) {
                    continue;
                }

                $address = strtolower(trim((string) $cr['email']));
                $body    = $this->personalize($bodyRaw, $cr, $wsId, $resolver);
                $subject = $this->personalize($subjectRaw, $cr, $wsId, $resolver);

                // Header-injection guard — a CR/LF in the subject opens a second header.
                $subject = trim((string) preg_replace('/[\r\n]+/', ' ', $subject));
                if (mb_strlen($subject) > 255) {
                    $subject = mb_substr($subject, 0, 255);
                }

                if ($address === '' || ! filter_var($address, FILTER_VALIDATE_EMAIL) || trim($body) === '') {
                    $failed++;
                    $this->markRecipient($campaign, (int) $cr['id'], 'failed', '', __('Invalid email address or empty message'));
                    continue;
                }
                if (trim($subject) === '') {
                    $subject = __('Message');
                }

                // The email body is the operator's own content — it may be HTML
                // ("their code") or plain text. Send it AS HTML: if it already
                // contains markup, use it verbatim; if it's plain text, nl2br so
                // line breaks render. The plain-text part is a tag-stripped copy
                // so non-HTML clients still get something readable.
                $looksHtml = $body !== strip_tags($body);
                $html = $looksHtml ? $body : nl2br(e($body), false);
                // Open-pixel + click-redirect so the campaign's read / clicked
                // stats actually move (there are no provider delivery webhooks on
                // a plain IMAP/SMTP mailbox).
                if (! empty($campaign->tracking_enabled)) {
                    $html = $this->injectTracking($html, (int) $campaign->id, (int) $cr['id']);
                }
                $text = $looksHtml
                    ? trim(html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
                    : $body;
                $res = $sender->send($address, $subject, $text, $html);

                if (! empty($res['ok'])) {
                    $sent++;
                    $mid = (string) ($res['message_id'] ?? '');
                    $this->markRecipient($campaign, (int) $cr['id'], 'sent', $mid);
                    $this->mirrorToInbox($box, $wsId, $address, $subject, $body, $mid, $hasOutboundCol);
                } else {
                    $failed++;
                    $this->markRecipient($campaign, (int) $cr['id'], 'failed', '', (string) ($res['error'] ?? __('Email send failed')));
                }
            }
        } finally {
            $sender->closeSession();
        }

        if ($operatorHalted) {
            try { $campaign->recomputeAggregates(); } catch (\Throwable $e) {}

            return ['ok' => true, 'sent' => $sent, 'failed' => $failed, 'halted' => true];
        }

        if ($stoppedForTime && $campaign->schedule_type !== 'recurring') {
            try { $next = \Illuminate\Support\Carbon::now($campaign->timezone ?: config('app.timezone', 'UTC')); }
            catch (\Throwable $e) { $next = \Illuminate\Support\Carbon::now('UTC'); }
            $campaign->forceFill([
                'status' => 'scheduled', 'schedule_type' => 'scheduled',
                'send_date' => $next->toDateString(), 'send_time' => $next->format('H:i:s'), 'last_run_at' => now(),
            ])->save();
            try { $campaign->recomputeAggregates(); } catch (\Throwable $e) {}

            return ['ok' => true, 'sent' => $sent, 'failed' => $failed, 'rearmed' => true];
        }

        $campaign->forceFill([
            'status'       => $failed > 0 ? ($sent > 0 ? 'completed_with_errors' : 'failed') : 'completed',
            'completed_at' => now(),
        ])->save();
        try { $campaign->recomputeAggregates(); } catch (\Throwable $e) {}

        Log::info('[EMAIL-CAMPAIGN-NATIVE] done', ['campaign_id' => $campaign->id, 'sent' => $sent, 'failed' => $failed, 'mailbox_id' => $box->id]);

        return ['ok' => true, 'sent' => $sent, 'failed' => $failed];
    }

    /** Recipients as { id, email, phone, name, ...attrs }. contacts.email is encrypted → filter in PHP. */
    private function recipients(int $wsId, array $contactIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $contactIds)));
        if (empty($ids)) return [];

        return Contact::query()->where('workspace_id', $wsId)
            ->whereIn('id', $ids)
            ->where(fn ($q) => $q->whereNull('is_unsubscribed')->orWhere('is_unsubscribed', false))
            ->get(['id', 'country_code', 'mobile', 'name', 'first_name', 'last_name', 'email', 'custom_attributes'])
            ->map(function ($c) {
                $cc    = preg_replace('/\D+/', '', (string) ($c->country_code ?? ''));
                $local = preg_replace('/\D+/', '', (string) ($c->mobile ?? ''));
                $phone = $cc && $local && strpos($local, $cc) !== 0 ? $cc . $local : $local;
                return [
                    'id' => $c->id, 'phone' => $phone, 'name' => (string) ($c->name ?? ''),
                    'first_name' => (string) ($c->first_name ?? ''), 'last_name' => (string) ($c->last_name ?? ''),
                    'email' => trim((string) ($c->email ?? '')),
                    'custom_attributes' => is_array($c->custom_attributes) ? $c->custom_attributes : [],
                ];
            })->filter(fn ($c) => $c['email'] !== '')->values()->all();
    }

    /**
     * Add open + click tracking to one recipient's HTML: rewrite every http(s)
     * link through the click redirect and append a 1x1 open pixel. The signed
     * token ties the hit to (campaign, contact); EmailTrackingController flips
     * the recipient to read/clicked and recomputes the campaign aggregates.
     */
    private function injectTracking(string $html, int $campaignId, int $contactId): string
    {
        $token = \App\Http\Controllers\Email\EmailTrackingController::token($campaignId, $contactId);
        $base  = rtrim((string) (config('app.url') ?: url('/')), '/');

        $html = (string) preg_replace_callback(
            '/(<a\b[^>]*\bhref=")(https?:\/\/[^"]+)(")/i',
            function ($m) use ($base, $campaignId, $contactId, $token) {
                // Never wrap our own tracking links.
                if (stripos($m[2], $base . '/e/') === 0) {
                    return $m[0];
                }
                $enc = strtr(base64_encode($m[2]), '+/', '-_');

                return $m[1] . $base . '/e/c/' . $campaignId . '/' . $contactId . '/' . $token . '?u=' . $enc . $m[3];
            },
            $html
        );

        $pixel = '<img src="' . $base . '/e/o/' . $campaignId . '/' . $contactId . '/' . $token
            . '" width="1" height="1" alt="" style="display:none;max-width:1px;max-height:1px;border:0;overflow:hidden" />';

        if (stripos($html, '</body>') !== false) {
            return (string) preg_replace('/<\/body>/i', $pixel . '</body>', $html, 1);
        }

        return $html . $pixel;
    }

    private function personalize(string $raw, array $cr, int $wsId, TemplateOverrideResolver $resolver): string
    {
        if ($raw === '' || ! str_contains($raw, '{{')) return $raw;
        return (string) preg_replace_callback(
            TemplateOverrideResolver::TOKEN_RE,
            fn ($m) => $resolver->lookup(trim((string) $m[1]), $cr, $wsId),
            $raw
        );
    }

    private function markRecipient(WpCampaign $campaign, int $contactId, string $status, string $mid = '', string $error = ''): void
    {
        try {
            $row = WpCampaignContact::query()->where('campaign_id', $campaign->id)->where('contact_id', $contactId)->first();
            $data = ['status' => $status];
            if ($mid !== '')   $data['whatsapp_message_id'] = $mid;
            // SMTP accepted the message → treat as sent AND delivered (handed to
            // the recipient's mail server). Real bounce handling can downgrade it
            // later; until then "delivered" would otherwise sit at 0 forever.
            if ($status === 'sent') { $data['sent_at'] = now(); $data['delivered_at'] = now(); }
            if ($error !== '') $data['error_message'] = mb_substr($error, 0, 191);
            if ($row) { $row->forceFill($data)->save(); }
            else { WpCampaignContact::create($data + ['campaign_id' => $campaign->id, 'contact_id' => $contactId]); }
        } catch (\Throwable $e) {
            Log::warning('[EMAIL-CAMPAIGN-NATIVE] recipient update failed: ' . $e->getMessage());
        }
    }

    /** Terminally stamp the audience members recipients() dropped (opt-out / no address). */
    private function markDropped(WpCampaign $campaign, array $contactIds, array $keptIds): void
    {
        try {
            $kept    = array_map('intval', $keptIds);
            $dropped = array_values(array_diff(array_unique(array_map('intval', $contactIds)), $kept));
            if (empty($dropped)) return;

            $terminal = ['sent', 'delivered', 'read', 'responded', 'unsubscribed', 'skipped'];
            $optedOut = Contact::query()->where('workspace_id', (int) $campaign->workspace_id)
                ->whereIn('id', $dropped)->where('is_unsubscribed', true)->pluck('id')->all();

            if (! empty($optedOut)) {
                WpCampaignContact::query()->where('campaign_id', $campaign->id)->whereIn('contact_id', $optedOut)
                    ->whereNotIn('status', $terminal)->update(['status' => 'unsubscribed', 'is_unsubscribed' => true]);
            }
            $noAddress = array_values(array_diff($dropped, array_map('intval', $optedOut)));
            if (! empty($noAddress)) {
                WpCampaignContact::query()->where('campaign_id', $campaign->id)->whereIn('contact_id', $noAddress)
                    ->whereNotIn('status', $terminal)->update(['status' => 'skipped', 'error_message' => __('No email address on this contact')]);
            }
        } catch (\Throwable $e) {
            Log::warning('[EMAIL-CAMPAIGN-NATIVE] drop stamp failed: ' . $e->getMessage());
        }
    }

    private function endExpired(WpCampaign $campaign): array
    {
        try {
            WpCampaignContact::query()->where('campaign_id', $campaign->id)
                ->whereNotIn('status', ['sent', 'delivered', 'read', 'responded', 'unsubscribed', 'skipped'])
                ->update(['status' => 'failed', 'error_message' => __('Not sent — the campaign passed its auto-end date'), 'updated_at' => now()]);
            $campaign->recomputeAggregates();
        } catch (\Throwable $e) {
            Log::warning('[EMAIL-CAMPAIGN-NATIVE] expiry stamp failed: ' . $e->getMessage());
        }

        $failedCount = (int) WpCampaignContact::query()->where('campaign_id', $campaign->id)->where('status', 'failed')->count();
        $campaign->forceFill([
            'status' => (int) $campaign->sent_count > 0 ? 'completed' : 'failed',
            'failed_count' => $failedCount, 'completed_at' => now(),
        ])->save();

        return ['ok' => true, 'sent' => (int) $campaign->sent_count, 'failed' => $failedCount, 'expired' => true];
    }

    /** Mirror a sent campaign email into the unified inbox thread (native thread key). */
    private function mirrorToInbox(EmailAccount $box, int $wsId, string $address, string $subject, string $body, string $mid, bool $hasOutboundCol): void
    {
        try {
            $convo = Conversation::firstOrCreate(
                ['workspace_id' => $wsId, 'channel' => 'email', 'raw_jid' => $box->jidFor($address)],
                ['title' => $address, 'provider' => 'email', 'origin' => 'email', 'status' => 'pending',
                 'inbox_status' => 'open', 'last_message_at' => now(), 'contact_digits' => null],
            );
            // An HTML body must land in meta.email.html so the team inbox renders
            // it as a real email (iframe) instead of printing the raw markup; the
            // `body` column then holds a readable text version for the list preview
            // and any non-HTML fallback. Mirrors the flow-send mirror.
            $looksHtml = $body !== strip_tags($body);
            $text = $looksHtml
                ? trim(html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
                : $body;
            $create = [
                'conversation_id' => $convo->id, 'direction' => 'out', 'body' => $text, 'status' => 'sent',
                'meta' => ['wa_message_id' => $mid, 'email' => array_filter([
                    'subject' => $subject, 'to' => $address, 'message_id' => $mid,
                    'mailbox_id' => $box->id, 'source' => 'campaign',
                    'html' => $looksHtml ? $body : null,
                ], fn ($v) => $v !== null && $v !== '')],
                'sent_at' => now(),
            ];
            if (Schema::hasColumn('inbox_messages', 'provider')) {
                $create['provider'] = 'email';
            }
            $inbox = InboxMessage::create($create);

            // Record our outbound Message-ID so the recipient's reply threads back.
            if ($mid !== '') {
                try { \App\Models\EmailMessageId::claim($wsId, $mid, $box->id, $convo->id, 'out'); } catch (\Throwable $e) {}
            }

            $update = ['last_message_at' => now(), 'preview' => Str::limit($subject . ' — ' . $text, 120)];
            if ($hasOutboundCol) { $update['last_outbound_at'] = now(); }
            $convo->forceFill($update)->save();
        } catch (\Throwable $e) {
            Log::warning('[EMAIL-CAMPAIGN-NATIVE] inbox mirror failed: ' . $e->getMessage());
        }
    }

    private function monthlyOutbound(int $wsId): int
    {
        return (int) InboxMessage::query()
            ->where('inbox_messages.provider', 'email')->where('inbox_messages.direction', 'out')
            ->join('conversations', 'conversations.id', '=', 'inbox_messages.conversation_id')
            ->where('conversations.workspace_id', $wsId)
            ->where('inbox_messages.created_at', '>=', now()->startOfMonth())
            ->count();
    }
}
