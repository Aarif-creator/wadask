<?php

namespace App\Jobs;

use App\Models\EmailAccount;
use App\Services\Email\EmailPoller;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Poll one native email mailbox over IMAP, on the QUEUE.
 *
 * WHY A JOB, NOT A PER-REQUEST SWEEP. An IMAP round trip is ~2s, and doing it
 * inline on every authenticated request (the first cut) ties that latency — and
 * a live socket — to ordinary page loads, which does not scale: many workspaces
 * × many users = a flood of mail connections off the web tier. WaDesk already
 * runs a database queue worker, so the heavy work goes there instead. The sweeper
 * (EmailPollSweeper) finds DUE mailboxes on the heartbeat / scaling cron and
 * dispatches one of these per mailbox; the worker does the actual IMAP.
 *
 * Single attempt: the mailbox is re-swept on the next tick anyway, so retrying a
 * transient IMAP failure here would only pile duplicate connections onto a host
 * that is already struggling. claimForPoll() inside pollMailbox() makes a double
 * dispatch harmless — the second caller returns immediately.
 */
class PollEmailMailboxJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    /** An IMAP pass is bounded (page caps + backfill deadline); 150s is ample. */
    public int $timeout = 150;

    public function __construct(public int $mailboxId) {}

    public function handle(): void
    {
        $box = EmailAccount::query()->whereKey($this->mailboxId)->where('active', true)->first();
        if (! $box) {
            return;
        }

        $poller = app(EmailPoller::class);

        // New mail first, then one bounded history pass — same order the inline
        // poller used, so the live inbox is never waiting behind an archive import.
        $poller->pollMailbox($box);

        try {
            $poller->backfillMailbox($box);
        } catch (\Throwable $e) {
            Log::warning('[EMAIL] backfill in job failed', ['mailbox' => $box->id, 'error' => $e->getMessage()]);
        }
    }
}
