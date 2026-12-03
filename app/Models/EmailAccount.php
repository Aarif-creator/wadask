<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A workspace's connected mailbox — one row per address. The native email
 * channel (IMAP to read, SMTP to send), modelled on telegram_bots.
 *
 * Holds the credentials of a mail ACCOUNT rather than an app token, because
 * email has no send API and no webhook: the channel signs in over IMAP to read
 * and SMTP to send, the way a desktop client does. An app password grants full
 * read/write access to the mailbox until revoked, so it is encrypted at rest.
 *
 * THREAD BINDING. WaDesk has no channel_connection_id column on conversations,
 * so an email thread carries its mailbox in raw_jid as 'email:<accountId>:<addr>'
 * — the same shape SMS ('sms:<digits>') and Telegram ('tg:<botId>:<chatId>')
 * use. forConversation() parses it back, so a workspace with two addresses
 * answers each thread from the address it arrived on.
 */
class EmailAccount extends Model
{
    protected $table = 'email_accounts';

    /** Stale claim expiry — a worker killed mid-poll must not lock the mailbox forever. */
    public const CLAIM_STALE_SECONDS = 600;

    protected $fillable = [
        'workspace_id', 'connected_by', 'provider',
        'auth_method', 'oauth_provider',
        'oauth_access_token', 'oauth_refresh_token', 'oauth_expires_at', 'oauth_scopes',
        'email_address', 'display_name', 'app_password',
        'imap_host', 'imap_port', 'imap_encryption', 'imap_username',
        'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username',
        'verify_tls', 'mailbox', 'folders', 'folder_state',
        'active', 'backfill_days',
        'connected_at', 'last_polled_at', 'last_inbound_at', 'last_error', 'polling_at',
    ];

    protected $casts = [
        // SafeEncrypted, NOT the stock 'encrypted' cast. A cloned database or a
        // rotated APP_KEY makes the stock cast throw on READ, which would 500 the
        // devices page and the inbox rather than showing one mailbox as broken.
        'app_password'        => \App\Casts\SafeEncrypted::class,
        'oauth_access_token'  => \App\Casts\SafeEncrypted::class,
        'oauth_refresh_token' => \App\Casts\SafeEncrypted::class,

        'oauth_expires_at' => 'datetime',
        'folders'          => 'array',
        'folder_state'     => 'array',
        'active'           => 'boolean',
        'verify_tls'       => 'boolean',
        'imap_port'        => 'integer',
        'smtp_port'        => 'integer',
        'backfill_days'    => 'integer',
        'connected_at'     => 'datetime',
        'last_polled_at'   => 'datetime',
        'last_inbound_at'  => 'datetime',
        'polling_at'       => 'datetime',
    ];

    /** Never serialise a credential into a JSON response. */
    protected $hidden = ['app_password', 'oauth_access_token', 'oauth_refresh_token'];

    /**
     * Strip whitespace out of an app password on the way in.
     *
     * Google and Apple DISPLAY app passwords in four spaced groups purely for
     * readability — "afmf fiir orog torp" — and everyone copies them exactly as
     * shown, after which the mail server rejects the sign-in because the real
     * credential is the sixteen characters with no spaces. Fixed here (not in
     * the form) so it holds for every path in, and runs BEFORE the SafeEncrypted
     * cast — via setAttribute(), not a named mutator, because a named mutator
     * would REPLACE the cast and write the password in plaintext.
     */
    public function setAttribute($key, $value)
    {
        if ($key === 'app_password' && $value !== null) {
            $value = preg_replace('/\s+/u', '', (string) $value);
        }

        return parent::setAttribute($key, $value);
    }

    // ---------------------------------------------------------------- presence

    /** Does this workspace have a usable native mailbox right now? */
    public static function hasConnected(int $workspaceId): bool
    {
        if ($workspaceId <= 0) {
            return false;
        }

        return static::query()
            ->where('workspace_id', $workspaceId)
            ->where('active', true)
            ->exists();
    }

    /**
     * SOME active mailbox for a workspace — a presence check, not a routing
     * decision. Anything replying to a specific thread must resolve the mailbox
     * from the conversation, or it answers from whichever address sorts first.
     */
    public static function forWorkspace(int $workspaceId): ?self
    {
        return static::query()
            ->where('workspace_id', $workspaceId)
            ->where('active', true)
            ->orderBy('id')
            ->first();
    }

    /** Every mailbox a workspace has connected, active or paused, stable order. */
    public static function allForWorkspace(int $workspaceId)
    {
        return static::query()->where('workspace_id', $workspaceId)->orderBy('id')->get();
    }

    /**
     * The mailbox a given conversation belongs to.
     *
     * The account id is the middle segment of raw_jid ('email:<id>:<addr>'). The
     * fallback (some active mailbox) exists only for threads that predate the
     * stamp, and is scoped to the same workspace so a missing stamp can never
     * reply from another tenant's mailbox.
     */
    public static function forConversation($conversation): ?self
    {
        $wsId = (int) ($conversation->workspace_id ?? 0);
        $id   = self::accountIdFromJid((string) ($conversation->raw_jid ?? ''));

        if ($id > 0) {
            $box = static::query()->whereKey($id)->where('workspace_id', $wsId)->first();
            if ($box) {
                return $box;
            }
        }

        return static::forWorkspace($wsId);
    }

    /** The recipient address carried in a thread's raw_jid ('email:<id>:<addr>'). */
    public static function peerFromJid(string $rawJid): string
    {
        $parts = explode(':', $rawJid, 3);

        return $parts[0] === 'email' ? (string) ($parts[2] ?? '') : '';
    }

    /** The account id carried in a thread's raw_jid ('email:<id>:<addr>'). */
    public static function accountIdFromJid(string $rawJid): int
    {
        $parts = explode(':', $rawJid, 3);

        return ($parts[0] ?? '') === 'email' ? (int) ($parts[1] ?? 0) : 0;
    }

    /** The raw_jid an email thread with this sender uses. */
    public function jidFor(string $fromEmail): string
    {
        return 'email:' . $this->id . ':' . strtolower(trim($fromEmail));
    }

    // -------------------------------------------------------------- poll lock

    /**
     * Claim this mailbox for a poll. Returns false if someone else holds it.
     *
     * last_polled_at is written when a poll FINISHES, so two requests arriving
     * together both see the mailbox as due and both poll it. A claim stamped
     * BEFORE the work — one conditional UPDATE, so the database picks the single
     * winner — is the only thing that closes that window. A stale claim (a worker
     * killed mid-poll) expires, so a mailbox can never be locked permanently.
     */
    public function claimForPoll(): bool
    {
        $now = Carbon::now();

        $claimed = static::query()
            ->whereKey($this->getKey())
            ->where(function ($q) use ($now) {
                $q->whereNull('polling_at')
                  ->orWhere('polling_at', '<', $now->copy()->subSeconds(self::CLAIM_STALE_SECONDS));
            })
            ->update(['polling_at' => $now]);

        if ($claimed === 1) {
            $this->polling_at = $now;

            return true;
        }

        return false;
    }

    /** Release the claim and record the finish time. Always run this in a finally. */
    public function releasePoll(?string $error = null): void
    {
        $this->forceFill([
            'polling_at'     => null,
            'last_polled_at' => Carbon::now(),
            'last_error'     => $error,
        ])->save();
    }

    // ---------------------------------------------------------------- folders

    /**
     * Folders this mailbox polls. Always at least the primary one — an empty
     * list would silently stop importing anything.
     *
     * @return array<int, string>
     */
    public function pollFolders(): array
    {
        $list = array_values(array_filter((array) ($this->folders ?: [])));

        if (! $list) {
            $list = [$this->mailbox ?: 'INBOX'];
        }

        return array_values(array_unique($list));
    }

    /**
     * The stored watermark for one folder. `uid` walks FORWARD as new mail
     * arrives; `backfill_uid` walks BACKWARD through history on connect — two
     * separate cursors, because one cannot move in both directions.
     *
     * @return array{uid:?int, validity:?string, backfill_uid:?int, backfill_done:bool}
     */
    public function folderState(string $folder): array
    {
        $one = (array) (((array) ($this->folder_state ?: []))[$folder] ?? []);

        return [
            'uid'           => isset($one['uid']) && $one['uid'] !== null ? (int) $one['uid'] : null,
            'validity'      => $one['validity'] ?? null,
            'backfill_uid'  => isset($one['backfill_uid']) && $one['backfill_uid'] !== null ? (int) $one['backfill_uid'] : null,
            'backfill_done' => (bool) ($one['backfill_done'] ?? false),
        ];
    }

    /** Record where we got to in one folder, leaving the others untouched. */
    public function rememberFolder(string $folder, array $patch): void
    {
        $state = (array) ($this->folder_state ?: []);
        $state[$folder] = array_merge($this->folderState($folder), $patch);

        $this->forceFill(['folder_state' => $state])->save();
    }

    // ----------------------------------------------------------------- access

    /** Does this mailbox sign in with OAuth rather than a password? (Phase 3.) */
    public function usesOAuth(): bool
    {
        return $this->auth_method === 'xoauth2';
    }

    /**
     * The IMAP login name. Falls back to the address, which is right for every
     * hosted provider — but cPanel mailboxes, SES/SendGrid relays and ProtonMail
     * Bridge all use a different login, and those are precisely the hosts the
     * "Custom IMAP/SMTP" option exists to serve.
     */
    public function imapLogin(): string
    {
        return trim((string) $this->imap_username) ?: (string) $this->email_address;
    }

    public function smtpLogin(): string
    {
        return trim((string) $this->smtp_username) ?: (string) $this->email_address;
    }

    /**
     * May this mailbox skip certificate verification? ONLY for hosts that cannot
     * have a real certificate — Bridge on 127.0.0.1, an internal server on a
     * private address. Refused for a public host, so one careless tick cannot
     * turn off verification against Gmail.
     */
    public function allowsInsecureTls(?string $host = null): bool
    {
        if ($this->verify_tls !== false) {
            return false;
        }

        $host = strtolower(trim($host ?: (string) $this->imap_host));

        if ($host === '') {
            return false;
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }

        if (preg_match('/\.(local|internal|lan|home|test|localdomain)$/', $host)) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }

        return false;
    }

    /** How the operator should see this mailbox in a list. */
    public function label(): string
    {
        return trim((string) $this->display_name) ?: (string) $this->email_address;
    }
}
