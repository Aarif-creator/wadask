<?php

namespace App\Services\Billing;

use App\Mail\PlanExpiryReminderMail;
use App\Models\PlanExpiryReminder;
use App\Models\SystemSetting;
use App\Models\Workspace;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Automated "your plan expires soon — please renew" reminder emails, built on
 * the admin email system (reuses the admin-configured SMTP via MailConfig).
 *
 * Admin controls (SystemSetting, set on the Email Campaigns page):
 *   plan_expiry_mail_enabled  (bool)
 *   plan_expiry_mail_days     (csv thresholds, e.g. "7,3,1")
 *   plan_expiry_mail_subject  (tokenized subject)
 *   plan_expiry_mail_body     (tokenized HTML body)
 *
 * Tokens: {{name}} {{app}} {{plan}} {{days_left}} {{expiry_date}} {{renew_url}}
 *
 * Exactly-once per (workspace, threshold, billing period) via the
 * plan_expiry_reminders unique index. Transactional — ignores marketing opt-out.
 */
class PlanExpiryReminderService
{
    public const DEFAULT_DAYS    = '7,3,1';
    public const DEFAULT_TIME    = '09:00';
    public const DEFAULT_SUBJECT = 'Your {{app}} plan expires in {{days_left}} day(s)';
    public const DEFAULT_BODY    =
        "<p>Hi {{name}},</p>\n"
        . "<p>This is a reminder that your <strong>{{plan}}</strong> plan on {{app}} expires in <strong>{{days_left}} day(s)</strong>, on <strong>{{expiry_date}}</strong>.</p>\n"
        . "<p>To avoid any interruption to your messaging, campaigns and automations, please renew or subscribe before it expires.</p>\n"
        . "<p>Thank you for using {{app}}.</p>";

    public static function enabled(): bool
    {
        return (bool) SystemSetting::get('plan_expiry_mail_enabled', false);
    }

    /** Parsed, de-duped, in-range (1..60) reminder thresholds, largest first. */
    public static function thresholds(): array
    {
        $raw = (string) SystemSetting::get('plan_expiry_mail_days', self::DEFAULT_DAYS);
        $days = collect(preg_split('/[,\s]+/', $raw))
            ->map(fn ($d) => (int) trim((string) $d))
            ->filter(fn ($d) => $d >= 1 && $d <= 60)
            ->unique()->sortDesc()->values()->all();
        return $days;
    }

    /** Admin-chosen local send time, "HH:MM" (defaults to 09:00). */
    public static function sendTime(): string
    {
        $t = trim((string) SystemSetting::get('plan_expiry_mail_time', self::DEFAULT_TIME));
        return preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $t) ? $t : self::DEFAULT_TIME;
    }

    /** Timezone the send time is interpreted in (defaults to the app tz). */
    public static function timezone(): string
    {
        $tz = trim((string) SystemSetting::get('plan_expiry_mail_tz', (string) config('app.timezone', 'UTC')));
        return in_array($tz, timezone_identifiers_list(), true) ? $tz : (string) config('app.timezone', 'UTC');
    }

    /** True once today's configured send time has arrived (in the chosen tz). */
    public static function isDueNow(): bool
    {
        try {
            [$h, $m] = array_pad(explode(':', self::sendTime()), 2, '0');
            $now = Carbon::now(self::timezone());
            return $now->greaterThanOrEqualTo($now->copy()->setTime((int) $h, (int) $m, 0));
        } catch (\Throwable $e) {
            return true;
        }
    }

    /** Date-stamp (chosen tz) used to run the auto sweep at most once per day. */
    public static function todayKey(): string
    {
        try { return Carbon::now(self::timezone())->toDateString(); }
        catch (\Throwable $e) { return Carbon::now()->toDateString(); }
    }

    public function sweep(int $limit = 1000): int
    {
        if (! self::enabled()) {
            return 0;
        }
        if (class_exists(\App\Support\MailConfig::class)) {
            try { \App\Support\MailConfig::apply(); } catch (\Throwable $e) { /* booted config */ }
        }

        $days = self::thresholds();
        if (empty($days)) {
            return 0;
        }

        $subjectTpl = (string) SystemSetting::get('plan_expiry_mail_subject', self::DEFAULT_SUBJECT);
        $bodyTpl    = (string) SystemSetting::get('plan_expiry_mail_body', self::DEFAULT_BODY);
        $app        = (string) config('app.name');
        $renewUrl   = url('/account/plans');
        $sent = 0;

        foreach ($days as $d) {
            // Workspaces whose PAID plan ends on exactly the day that is $d days
            // away. (Sweep runs ~daily; a host wanting guaranteed daily cadence
            // can cron `plans:remind-expiry`.)
            $target = Carbon::today()->addDays($d)->toDateString();

            Workspace::query()
                ->whereNotNull('plan_ends_at')
                ->whereDate('plan_ends_at', $target)
                ->with('owner:id,name,email')
                ->limit($limit)
                ->get()
                ->each(function (Workspace $ws) use ($d, $app, $renewUrl, $subjectTpl, $bodyTpl, &$sent) {
                    // Guard: only paid plans have something to renew.
                    try { if ($ws->onFreePlan()) return; } catch (\Throwable $e) { /* ignore */ }

                    $owner = $ws->owner;
                    $email = $owner?->email;
                    if (! $owner || ! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        return;
                    }

                    $periodEndsOn = Carbon::parse($ws->plan_ends_at)->toDateString();

                    // Claim the (workspace, threshold, period) slot — the unique
                    // index makes a duplicate claim fail, so we never double-send.
                    try {
                        $rec = PlanExpiryReminder::create([
                            'workspace_id'   => $ws->id,
                            'days'           => $d,
                            'period_ends_on' => $periodEndsOn,
                            'email'          => $email,
                        ]);
                    } catch (\Throwable $e) {
                        return; // already sent for this period/threshold
                    }

                    $tokens = [
                        '{{name}}'        => $owner->name ?: __('there'),
                        '{{app}}'         => $app,
                        '{{plan}}'        => (function () use ($ws) {
                            try { return $ws->billingPackage()?->pname ?: __('your plan'); }
                            catch (\Throwable $e) { return __('your plan'); }
                        })(),
                        '{{days_left}}'   => (string) $d,
                        '{{expiry_date}}' => Carbon::parse($ws->plan_ends_at)->format('M j, Y'),
                        '{{renew_url}}'   => $renewUrl,
                    ];

                    try {
                        Mail::to($email)->send(new PlanExpiryReminderMail(
                            subjectLine: strtr($subjectTpl, $tokens),
                            bodyHtml: strtr($bodyTpl, $tokens),
                            renewUrl: $renewUrl,
                            appName: $app,
                        ));
                        $rec->forceFill(['sent_at' => now()])->save();
                        $sent++;
                    } catch (\Throwable $e) {
                        // Free the slot so a later sweep can retry this reminder.
                        try { $rec->delete(); } catch (\Throwable $e2) { /* ignore */ }
                        Log::warning('[PLAN-EXPIRY] send failed (ws=' . $ws->id . '): ' . $e->getMessage());
                    }
                });
        }

        return $sent;
    }
}
