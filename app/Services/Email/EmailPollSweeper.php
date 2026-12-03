<?php

namespace App\Services\Email;

use App\Jobs\PollEmailMailboxJob;
use App\Models\EmailAccount;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Finds the native mailboxes that are DUE for a poll and queues one
 * PollEmailMailboxJob each.
 *
 * This is the email channel's tick. It runs where every other WaDesk periodic
 * job runs — the Node heartbeat (default install) and the Advanced Scaling cron
 * (when the admin has enabled it) — NOT on every web request. The heavy IMAP
 * work itself is done by the queued job on the worker, so the sweep is only a
 * single bounded, indexed SELECT plus a handful of dispatches.
 */
class EmailPollSweeper
{
    /** Minimum gap between automatic passes for one mailbox (matches EmailPoller). */
    public const INTERVAL_SECONDS = 120;

    /** Most mailboxes dispatched in one sweep — a ceiling, the rest catch the next tick. */
    public const MAX_PER_SWEEP = 200;

    /**
     * @return int how many mailboxes were queued this sweep
     */
    public function sweep(): int
    {
        if (! Schema::hasTable('email_accounts')) {
            return 0;
        }

        $due        = Carbon::now()->subSeconds(self::INTERVAL_SECONDS);
        $staleClaim = Carbon::now()->subSeconds(EmailAccount::CLAIM_STALE_SECONDS);

        $ids = EmailAccount::query()
            ->where('active', true)
            // Not polled recently.
            ->where(function ($q) use ($due) {
                $q->whereNull('last_polled_at')->orWhere('last_polled_at', '<', $due);
            })
            // Not currently being polled (or the claim is stale → self-heal).
            ->where(function ($q) use ($staleClaim) {
                $q->whereNull('polling_at')->orWhere('polling_at', '<', $staleClaim);
            })
            ->orderByRaw('last_polled_at IS NULL DESC')  // never-polled first
            ->orderBy('last_polled_at')
            ->limit(self::MAX_PER_SWEEP)
            ->pluck('id');

        foreach ($ids as $id) {
            PollEmailMailboxJob::dispatch((int) $id);
        }

        return $ids->count();
    }
}
