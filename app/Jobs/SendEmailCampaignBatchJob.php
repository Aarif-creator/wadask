<?php

namespace App\Jobs;

use App\Mail\EmailCampaignMail;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Support\Scaling;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * Sends ONE batch of an email campaign's recipients through the admin SMTP.
 *
 * The controller chunks the campaign's recipient rows and dispatches one of
 * these per chunk — on the queue when Advanced Scaling is ON, else inline via
 * afterResponse() (same pattern as WA campaigns). Idempotent: it only touches
 * rows still `pending`, so a re-run (or an accidental double dispatch) never
 * double-sends. Counters + completion are maintained as batches finish.
 */
class SendEmailCampaignBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $timeout = 3600; // a large list can take a while; workers have no FPM cap

    /**
     * @param int[] $recipientIds email_campaign_recipients ids in this batch
     */
    public function __construct(
        public int $campaignId,
        public array $recipientIds,
    ) {}

    public function handle(): void
    {
        try { Scaling::markWorkerAlive(); } catch (\Throwable $e) { /* best-effort */ }

        // On a queue WORKER (or any console context) there is no HTTP request, so
        // URL::signedRoute would build the unsubscribe link from whatever base the
        // CLI exposes — which can be wrong (even the running script's path). Pin it
        // to the configured public app URL so every link in the email is correct.
        if (app()->runningInConsole()) {
            $root = rtrim((string) config('app.url'), '/');
            if ($root !== '' && str_starts_with($root, 'http')) {
                URL::forceRootUrl($root);
            }
        }

        // Re-apply the admin SMTP so this batch uses the current settings even on
        // a long-lived worker that booted before the admin last changed them.
        if (class_exists(\App\Support\MailConfig::class)) {
            try { \App\Support\MailConfig::apply(); } catch (\Throwable $e) { /* fall back to booted config */ }
        }

        $campaign = EmailCampaign::find($this->campaignId);
        if (! $campaign || in_array($campaign->status, ['cancelled', 'sent'], true)) {
            return;
        }

        // First batch to run flips the campaign into "sending".
        if ($campaign->status !== 'sending') {
            $campaign->forceFill(['status' => 'sending', 'started_at' => $campaign->started_at ?: now()])->save();
        }

        $rows = EmailCampaignRecipient::where('email_campaign_id', $this->campaignId)
            ->whereIn('id', $this->recipientIds)
            ->where('status', 'pending')
            ->get();

        // Load each recipient's user once for this batch so merge tokens like
        // {{phone}} / {{city}} resolve without an N+1 query per email.
        $users = \App\Models\User::whereIn('id', $rows->pluck('user_id')->filter()->all())
            ->get()->keyBy('id');

        $sent = 0;
        $failed = 0;

        foreach ($rows as $row) {
            $unsubUrl = $row->user_id
                ? URL::signedRoute('email.unsubscribe', ['user' => $row->user_id])
                : url('/');

            $map     = $this->tokenMap($row, $users->get($row->user_id), $unsubUrl);
            $subject = strtr($campaign->subject, $map);
            $body    = strtr($campaign->body_html, $map);

            try {
                Mail::to($row->email)->send(new EmailCampaignMail(
                    subjectLine: $subject,
                    bodyHtml: $body,
                    unsubscribeUrl: $unsubUrl,
                    recipientName: $row->name,
                ));
                $row->forceFill(['status' => 'sent', 'error' => null, 'sent_at' => now()])->save();
                $sent++;
            } catch (\Throwable $e) {
                $row->forceFill([
                    'status' => 'failed',
                    'error'  => mb_substr($e->getMessage(), 0, 250),
                ])->save();
                $failed++;
                Log::warning('[EMAIL-CAMPAIGN] send failed', [
                    'campaign' => $this->campaignId, 'recipient' => $row->id, 'error' => $e->getMessage(),
                ]);
            }
        }

        if ($sent)   $campaign->increment('sent_count', $sent);
        if ($failed) $campaign->increment('failed_count', $failed);

        // Mark complete once no pending rows remain anywhere in the campaign.
        $remaining = EmailCampaignRecipient::where('email_campaign_id', $this->campaignId)
            ->where('status', 'pending')->count();
        if ($remaining === 0) {
            $fresh = $campaign->fresh();
            $fresh->forceFill([
                'status'       => $fresh->failed_count > 0 && $fresh->sent_count === 0 ? 'failed' : 'sent',
                'completed_at' => now(),
            ])->save();
        }
    }

    /**
     * Build the token => value map for one recipient. Values come from the user
     * record (the fields the admin captures on the Users screen); a missing user
     * or empty field resolves to an empty string so no raw {{token}} ever ships.
     */
    private function tokenMap(EmailCampaignRecipient $row, ?\App\Models\User $u, string $unsubUrl): array
    {
        $name  = $row->name ?: ($u ? ($u->display_name ?: $u->name) : '');
        $first = $name !== '' ? (preg_split('/\s+/', trim($name))[0] ?? '') : '';
        $phone = $u ? trim((($u->country_code ? $u->country_code . ' ' : '')) . (string) ($u->mobile ?? '')) : '';

        return [
            '{{name}}'            => $name !== '' ? $name : __('there'),
            '{{first_name}}'      => $first !== '' ? $first : __('there'),
            '{{email}}'           => $row->email,
            '{{phone}}'           => $phone,
            '{{city}}'            => (string) ($u->city ?? ''),
            '{{state}}'           => (string) ($u->state ?? ''),
            '{{country}}'         => (string) ($u->country ?? ''),
            '{{zip}}'             => (string) ($u->zip ?? ''),
            '{{unsubscribe_url}}' => $unsubUrl,
        ];
    }
}
