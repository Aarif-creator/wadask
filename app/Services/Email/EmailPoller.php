<?php

namespace App\Services\Email;

use App\Models\EmailAccount;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Pulls new mail into the inbox.
 *
 * Email has no webhook, so something has to ask. What asks is not this class's
 * problem: it exposes pollWorkspace() and pollMailbox(), and the host (the
 * request sweep middleware today, a Node IDLE watcher later) decides when.
 */
class EmailPoller
{
    /** Minimum gap between automatic passes for one mailbox. */
    public const INTERVAL_SECONDS = 120;

    /** Pages drained in a single pass before yielding, so one backlog can't hold a worker. */
    public const MAX_PAGES_PER_PASS = 5;

    /** backfill_days at or above this means "the whole mailbox, no date cutoff". */
    public const LIFETIME_DAYS = 3650;

    /** Wall-clock budget for one automatic history pass, in seconds. */
    public const BACKFILL_SECONDS = 20;

    public function __construct(private ?Ingest $ingest = null)
    {
        $this->ingest = $ingest ?: new Ingest();
    }

    /**
     * Poll every mailbox in a workspace that is due.
     *
     * @return array{polled:int, imported:int, errors:int}
     */
    public function pollWorkspace(int $workspaceId): array
    {
        $totals = ['polled' => 0, 'imported' => 0, 'errors' => 0];

        $boxes = EmailAccount::query()
            ->where('workspace_id', $workspaceId)
            ->where('active', true)
            ->orderBy('id')
            ->get();

        foreach ($boxes as $box) {
            if (! $this->isDue($box)) {
                continue;
            }

            $result = $this->pollMailbox($box);

            $totals['polled']++;
            $totals['imported'] += $result['imported'];
            $totals['errors']   += $result['ok'] ? 0 : 1;

            // HISTORY IMPORTS ITSELF, ON THIS SAME TICK. The first poll only
            // plants a watermark, so a freshly connected mailbox would look
            // permanently empty. One bounded pass per tick (own page cap), so a
            // large mailbox drains over successive requests. Non-throwing: a
            // failure to read old mail must never stop new mail arriving.
            try {
                $back = $this->backfillMailbox($box);
                $totals['imported'] += $back['imported'];
            } catch (\Throwable $e) {
                Log::warning('[EMAIL] backfill pass failed', ['mailbox' => $box->id, 'error' => $e->getMessage()]);
            }
        }

        return $totals;
    }

    /**
     * One bounded history pass for a single mailbox — called on the live tick so
     * a connected mailbox fills in its own past without a command or a particular
     * page. New mail is fetched FIRST by the caller, so the live inbox never
     * waits behind an archive import.
     *
     * @return array{imported:int, done:bool}
     */
    public function backfillMailbox(EmailAccount $box): array
    {
        if (((int) $box->backfill_days) <= 0) {
            return ['imported' => 0, 'done' => true];
        }

        $imported = 0;
        $allDone  = true;
        $deadline = microtime(true) + self::BACKFILL_SECONDS;

        foreach ($box->pollFolders() as $folder) {
            if ($box->folderState($folder)['backfill_done']) {
                continue;
            }

            // This pass runs inside somebody's page load — stop on the clock and
            // resume next tick. The cursor is persisted, so stopping costs nothing.
            if (microtime(true) > $deadline) {
                $allDone = false;
                break;
            }

            try {
                $result = $this->backfillFolder($box, $folder);
            } catch (\Throwable $e) {
                Log::warning('[EMAIL] backfill failed', ['mailbox' => $box->id, 'folder' => $folder, 'error' => $e->getMessage()]);
                $allDone = false;
                continue;
            }

            $imported += $result['imported'];
            $allDone   = $allDone && $result['done'];
        }

        return ['imported' => $imported, 'done' => $allDone];
    }

    /**
     * Walk history backwards for every mailbox in a workspace that wants it.
     * Kept for explicit callers (the console command, a Team Inbox on-open nudge).
     *
     * @return array{imported:int, done:bool}
     */
    public function backfillWorkspace(int $workspaceId): array
    {
        $imported = 0;
        $allDone  = true;

        $boxes = EmailAccount::query()
            ->where('workspace_id', $workspaceId)
            ->where('active', true)
            ->where('backfill_days', '>', 0)
            ->orderBy('id')
            ->get();

        foreach ($boxes as $box) {
            foreach ($box->pollFolders() as $folder) {
                if ($box->folderState($folder)['backfill_done']) {
                    continue;
                }

                try {
                    $result = $this->backfillFolder($box, $folder);
                } catch (\Throwable $e) {
                    Log::warning('[EMAIL] backfill failed', ['mailbox' => $box->id, 'folder' => $folder, 'error' => $e->getMessage()]);
                    $allDone = false;
                    continue;
                }

                $imported += $result['imported'];
                $allDone   = $allDone && $result['done'];
            }
        }

        return ['imported' => $imported, 'done' => $allDone];
    }

    /** Has enough time passed since the last finished pass? */
    public function isDue(EmailAccount $box, ?int $intervalSeconds = null): bool
    {
        if (! $box->active || trim((string) $box->imap_host) === '') {
            return false;
        }
        if ($box->last_polled_at === null) {
            return true;
        }

        return $box->last_polled_at->lte(Carbon::now()->subSeconds($intervalSeconds ?? self::INTERVAL_SECONDS));
    }

    /**
     * One pass over one mailbox.
     *
     * @return array{ok:bool, imported:int, error:?string, has_more:bool}
     */
    public function pollMailbox(EmailAccount $box): array
    {
        if (trim((string) $box->imap_host) === '') {
            return ['ok' => false, 'imported' => 0, 'error' => 'Send-only (SMTP) mailbox has no IMAP server.', 'has_more' => false];
        }

        // Exactly one caller wins; everyone else returns rather than duplicating
        // the IMAP round trips and racing the inserts.
        if (! $box->claimForPoll()) {
            return ['ok' => true, 'imported' => 0, 'error' => null, 'has_more' => false];
        }

        $reader   = new MailReader($box);
        $imported = 0;
        $hasMore  = false;
        $error    = null;

        try {
            foreach ($box->pollFolders() as $folder) {
                $result = $this->pollFolder($box, $reader, $folder);
                $imported += $result['imported'];
                $hasMore   = $hasMore || $result['has_more'];
                if ($result['error'] !== null) {
                    $error = $result['error'];
                }
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
            Log::warning('[EMAIL] poll failed', ['mailbox' => $box->id, 'error' => $error]);
        } finally {
            $reader->disconnect();
            $box->releasePoll($error);
        }

        if ($imported > 0) {
            $box->forceFill(['last_inbound_at' => Carbon::now()])->save();
        }

        return ['ok' => $error === null, 'imported' => $imported, 'error' => $error, 'has_more' => $hasMore];
    }

    /**
     * Drain one folder, oldest mail first in arrival order.
     *
     * @return array{imported:int, error:?string, has_more:bool}
     */
    private function pollFolder(EmailAccount $box, MailReader $reader, string $folder): array
    {
        $state    = $box->folderState($folder);
        $imported = 0;

        try {
            $status = $reader->status($folder);
        } catch (\Throwable $e) {
            return ['imported' => 0, 'error' => $e->getMessage(), 'has_more' => false];
        }

        // UIDVALIDITY CHANGED — every UID we hold now refers to a different
        // message. Re-seed rather than fetch against it, and say so out loud.
        if ($state['validity'] !== null && $status['uid_validity'] !== null
            && (string) $state['validity'] !== (string) $status['uid_validity']) {
            Log::warning('[EMAIL] UIDVALIDITY changed — folder re-seeded, history before this point not imported', [
                'mailbox' => $box->id, 'folder' => $folder, 'was' => $state['validity'], 'now' => $status['uid_validity'],
            ]);

            $box->rememberFolder($folder, [
                'uid'      => $status['uid_next'] !== null ? max(0, $status['uid_next'] - 1) : null,
                'validity' => $status['uid_validity'],
            ]);

            return ['imported' => 0, 'error' => null, 'has_more' => false];
        }

        // FIRST SIGHT OF THIS FOLDER. Seed at the current end rather than
        // importing years of history unasked; plant the backfill cursor here too.
        if ($state['uid'] === null) {
            $box->rememberFolder($folder, [
                'uid'           => $status['uid_next'] !== null ? max(0, $status['uid_next'] - 1) : 0,
                'validity'      => $status['uid_validity'],
                'backfill_uid'  => $status['uid_next'] !== null ? max(0, $status['uid_next'] - 1) : 0,
                'backfill_done' => ((int) $box->backfill_days) <= 0,
            ]);

            return ['imported' => 0, 'error' => null, 'has_more' => false];
        }

        $cursor  = (int) $state['uid'];
        $hasMore = false;

        for ($page = 0; $page < self::MAX_PAGES_PER_PASS; $page++) {
            $batch = $reader->fetchSince($folder, $cursor);

            if (! $batch['ok']) {
                return ['imported' => $imported, 'error' => $batch['error'], 'has_more' => false];
            }
            if (! $batch['messages']) {
                $hasMore = false;
                break;
            }

            [$stored, $advancedTo, $stoppedEarly] = $this->storeRun($box, $batch['messages'], $folder);

            $imported += $stored;

            if ($advancedTo !== null) {
                $cursor = $advancedTo;
                $box->rememberFolder($folder, ['uid' => $cursor, 'validity' => $status['uid_validity']]);
            }

            // A message failed — stop rather than stepping over it. The watermark
            // sits just before it, so the next pass retries it.
            if ($stoppedEarly) {
                return ['imported' => $imported, 'error' => 'A message could not be stored; it will be retried.', 'has_more' => true];
            }

            $hasMore = $batch['has_more'];
            if (! $hasMore) {
                break;
            }
        }

        return ['imported' => $imported, 'error' => null, 'has_more' => $hasMore];
    }

    /**
     * Store a page, stopping at the first failure. THE WATERMARK MAY ONLY CROSS A
     * CONTIGUOUS RUN OF HANDLED MESSAGES, so the worst case is re-fetching one
     * page and nothing is ever skipped.
     *
     * @param  array<int, array>  $messages  ascending by UID
     * @return array{0:int, 1:?int, 2:bool}  [stored, watermark, stoppedEarly]
     */
    private function storeRun(EmailAccount $box, array $messages, string $folder): array
    {
        $stored    = 0;
        $watermark = null;

        foreach ($messages as $mail) {
            $uid = (int) ($mail['uid'] ?? 0);

            try {
                if ($this->ingest->store($box, $mail, $folder) !== null) {
                    $stored++;
                }
            } catch (\Throwable $e) {
                Log::error('[EMAIL] could not store message — stopping this folder pass', [
                    'mailbox' => $box->id, 'folder' => $folder, 'uid' => $uid, 'error' => $e->getMessage(),
                ]);

                return [$stored, $watermark, true];
            }

            // Only after a clean handling (stored OR deliberately skipped).
            $watermark = $uid > 0 ? $uid : $watermark;
        }

        return [$stored, $watermark, false];
    }

    /**
     * Walk backwards through history for one folder, on its own backfill_uid
     * cursor so it never contends with the live watermark. Resumable.
     *
     * @return array{imported:int, done:bool, error:?string}
     */
    public function backfillFolder(EmailAccount $box, string $folder): array
    {
        if (((int) $box->backfill_days) <= 0) {
            return ['imported' => 0, 'done' => true, 'error' => null];
        }

        $state = $box->folderState($folder);

        if ($state['backfill_done'] || $state['backfill_uid'] === null || $state['backfill_uid'] <= 1) {
            $box->rememberFolder($folder, ['backfill_done' => true]);

            return ['imported' => 0, 'done' => true, 'error' => null];
        }

        $reader = new MailReader($box);

        try {
            $batch = $reader->fetchBefore($folder, (int) $state['backfill_uid']);

            if (! $batch['ok']) {
                return ['imported' => 0, 'done' => false, 'error' => $batch['error']];
            }
            if (! $batch['messages']) {
                $box->rememberFolder($folder, ['backfill_done' => true]);

                return ['imported' => 0, 'done' => true, 'error' => null];
            }

            $cutoff   = ((int) $box->backfill_days) >= self::LIFETIME_DAYS
                ? null
                : Carbon::now()->subDays((int) $box->backfill_days);
            $imported = 0;
            $lowest   = (int) $state['backfill_uid'];
            $reached  = false;

            foreach ($batch['messages'] as $mail) {
                $uid    = (int) ($mail['uid'] ?? 0);
                $lowest = $uid > 0 ? min($lowest, $uid) : $lowest;

                $when = ($mail['date'] ?? null) instanceof Carbon ? $mail['date'] : null;
                if ($cutoff !== null && $when !== null && $when->lt($cutoff)) {
                    $reached = true;
                    continue;
                }

                try {
                    if ($this->ingest->store($box, $mail, $folder) !== null) {
                        $imported++;
                    }
                } catch (\Throwable $e) {
                    Log::warning('[EMAIL] backfill message skipped', ['mailbox' => $box->id, 'uid' => $uid, 'error' => $e->getMessage()]);
                }
            }

            $box->rememberFolder($folder, [
                'backfill_uid'  => $lowest,
                'backfill_done' => $reached || $lowest <= 1,
            ]);

            return ['imported' => $imported, 'done' => $reached || $lowest <= 1, 'error' => null];
        } finally {
            $reader->disconnect();
        }
    }
}
