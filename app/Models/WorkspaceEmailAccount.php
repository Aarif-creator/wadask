<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A workspace's link to an email account that lives on the connected MailTrixy
 * install. This is a MIRROR only — the real account (mailbox credentials,
 * sync, SMTP) stays on MailTrixy. WaDesk keeps the MailTrixy account id plus a
 * cached snapshot so /devices can render it as a channel and inbound pushes
 * can resolve their WaDesk workspace (email threads key raw_jid
 * 'email:<mirrorRowId>:<mtxConversationId>').
 */
class WorkspaceEmailAccount extends Model
{
    protected $fillable = [
        'workspace_id',
        'mailtrixy_account_id',
        'mtx_workspace_id',
        // Pull cursor — highest MailTrixy message id already imported for this
        // mailbox, so a repeat sync fetches only what is new.
        'mtx_last_message_id',
        'email',
        'name',
        'provider',
        'status',
        'synced_at',
    ];

    protected $casts = [
        'mailtrixy_account_id' => 'integer',
        'mtx_workspace_id'     => 'integer',
        'mtx_last_message_id'  => 'integer',
        'synced_at'            => 'datetime',
    ];

    public function scopeForWorkspace($q, int $workspaceId)
    {
        return $q->where('workspace_id', $workspaceId);
    }

    /** Only rows still marked connected — the inbound resolver and the
     *  channel-visibility check both require an explicit 'connected'. */
    public function scopeConnected($q)
    {
        return $q->where('status', 'connected');
    }

    /**
     * The single source of truth for "does this workspace have a live email
     * channel?". Email disappears the moment EITHER the admin cuts the
     * MailTrixy connection at /admin/extensions (mailtrixy_connected off) OR
     * the workspace's last email account is unlinked on /devices. Called on
     * every inbox render, so the row check is memoised per request.
     */
    public static function hasConnected(?int $workspaceId): bool
    {
        if (!$workspaceId) return false;
        if (!\App\Services\Mailtrixy\MailtrixyClient::fromSettings()->isConnected()) {
            return false;
        }
        static $cache = [];
        if (! array_key_exists($workspaceId, $cache)) {
            $cache[$workspaceId] = static::query()->forWorkspace($workspaceId)->connected()->exists();
        }

        return $cache[$workspaceId];
    }

    /**
     * The mirror row that carried a thread — the mailbox whose MailTrixy
     * account must send the reply. Parses the mirror row id from the
     * conversation's raw_jid ('email:<mirrorRowId>:<mtxConversationId>');
     * returns null for non-email jids or when the row has been unlinked
     * (caller surfaces it).
     */
    public static function forConversation(object $conversation): ?self
    {
        $wsId = (int) ($conversation->workspace_id ?? 0);
        if ($wsId <= 0) {
            return null;
        }
        $parts = explode(':', (string) ($conversation->raw_jid ?? ''));
        if (count($parts) < 3 || $parts[0] !== 'email' || ! ctype_digit((string) $parts[1])) {
            return null;
        }

        return static::query()->where('workspace_id', $wsId)->where('id', (int) $parts[1])->first();
    }

    /** Case-insensitive match on the mirrored mailbox address. */
    public function scopeByEmail($q, string $email)
    {
        return $q->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))]);
    }

    /**
     * Resolve the mirror an inbound push / pull belongs to, SELF-HEALING a
     * stale binding.
     *
     * WaDesk binds a mailbox by MailTrixy account id, captured once at link
     * time. MailTrixy can re-register the SAME mailbox under a NEW id (an IMAP
     * re-add spawns a fresh row and leaves the old one 'disconnected'), which
     * silently orphans our link: the id lookup misses and the mail is dropped
     * as 'unlinked_account'. So when the id misses we fall back to the mailbox
     * EMAIL — scoped to the MailTrixy workspace when the payload carries one —
     * and re-point the live id onto the mirror. The link then follows the
     * mailbox instead of a brittle id, the way the other channels track their
     * account by a stable external identity.
     *
     * Returns the mirror to use (id-matched, or healed by email), or null when
     * nothing matches or the email is ambiguous across workspaces.
     */
    public static function resolveForMtxAccount(int $mtxAccountId, ?int $mtxWsId, string $email): ?self
    {
        // 1) Exact id — the happy path (prefer the MailTrixy-workspace match
        //    when more than one mirror shares the id).
        if ($mtxAccountId > 0) {
            $q   = static::query()->where('mailtrixy_account_id', $mtxAccountId)->connected();
            $row = $mtxWsId ? (clone $q)->where('mtx_workspace_id', $mtxWsId)->first() : null;
            $row = $row ?: $q->first();
            if ($row) {
                return $row;
            }
        }

        // 2) EMAIL fallback — the mailbox moved to a new id on MailTrixy.
        $email = trim($email);
        if ($email === '') {
            return null;
        }
        $base = static::query()->connected()->byEmail($email);
        if ($mtxWsId) {
            $scoped = (clone $base)->where('mtx_workspace_id', $mtxWsId)->get();
            if ($scoped->count() === 1) {
                return $scoped->first()->healTo($mtxAccountId, $mtxWsId);
            }
        }
        $all = $base->get();
        if ($all->count() === 1) {
            return $all->first()->healTo($mtxAccountId, $mtxWsId);
        }
        if ($all->count() > 1) {
            \Illuminate\Support\Facades\Log::warning('[MAILTRIXY] email-fallback ambiguous — not healing', [
                'mtx_account' => $mtxAccountId, 'email' => $email, 'candidates' => $all->pluck('id')->all(),
            ]);
        }

        return null;
    }

    /**
     * Re-point this mirror at the live MailTrixy account id (and mark it
     * connected). Honors the (workspace_id, mailtrixy_account_id) unique key:
     * if a sibling row in the SAME workspace already holds the live id, that
     * sibling wins and this stale row is retired. Returns the row callers
     * should use going forward.
     */
    public function healTo(int $liveId, ?int $mtxWsId = null): self
    {
        if ($liveId <= 0) {
            return $this;
        }
        if ($liveId === (int) $this->mailtrixy_account_id) {
            // Same id — just make sure the badge tells the truth.
            if ($this->status !== 'connected') {
                $this->forceFill(['status' => 'connected'])->save();
            }
            return $this;
        }

        $sibling = static::query()
            ->where('workspace_id', $this->workspace_id)
            ->where('mailtrixy_account_id', $liveId)
            ->where('id', '!=', $this->id)
            ->first();
        if ($sibling) {
            $sibling->forceFill(['status' => 'connected'])->save();
            $this->forceFill(['status' => 'disconnected'])->save();
            \Illuminate\Support\Facades\Log::info('[MAILTRIXY] binding healed to existing sibling', [
                'ws' => $this->workspace_id, 'from_id' => (int) $this->mailtrixy_account_id,
                'to_id' => $liveId, 'mirror' => $sibling->id,
            ]);
            return $sibling;
        }

        $from = (int) $this->mailtrixy_account_id;
        $this->mailtrixy_account_id = $liveId;
        if ($mtxWsId) {
            $this->mtx_workspace_id = $mtxWsId;
        }
        $this->status = 'connected';
        // The old cursor belonged to the old id — drop it so the next sync
        // re-walks this mailbox from the beginning and backfills its history
        // (ingest dedupes on the MailTrixy message id, so a re-pull is a no-op).
        $this->mtx_last_message_id = null;
        $this->save();
        \Illuminate\Support\Facades\Log::info('[MAILTRIXY] binding self-healed by email', [
            'ws' => $this->workspace_id, 'from_id' => $from, 'to_id' => $liveId, 'mirror' => $this->id,
        ]);

        return $this;
    }
}
