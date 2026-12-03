<?php

namespace App\Services\Email;

use App\Models\EmailAccount;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Webklex\PHPIMAP\Attachment;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Message;

/**
 * Inbound mail for one mailbox, over IMAP (webklex/php-imap).
 *
 * Returns plain arrays rather than library objects, so ingest can be tested
 * without a mail server and the library stays replaceable. The disciplines that
 * matter: never mark mail read while polling, treat UIDs as per-folder, and
 * bound every fetch.
 */
class MailReader
{
    /**
     * Messages fetched per pass. A PAGE SIZE, NOT A CEILING: the fetch is ordered
     * oldest-first and bounded server-side, and `has_more` tells the caller to
     * come straight back for the next page — so a backlog drains fully instead of
     * the newest N winning and the rest being skipped past the watermark.
     */
    public const PAGE = 50;

    /** Page size for the HISTORY walk, smaller because bodies ride with headers. */
    public const BACKFILL_PAGE = 15;

    /** Attachments larger than this are recorded but not loaded into memory. */
    public const MAX_ATTACHMENT_BYTES = 8 * 1024 * 1024;

    private ?Client $client = null;

    public function __construct(private EmailAccount $box) {}

    // ------------------------------------------------------------ connection

    /** One connection for the whole pass (the library rate-limits otherwise). */
    private function client(): Client
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $config = [
            'host'           => (string) $this->box->imap_host,
            'port'           => (int) $this->box->imap_port,
            'protocol'       => 'imap',
            // webklex wants 'ssl' | 'tls' | false. Our column stores
            // 'ssl' (implicit) | 'starttls'.
            'encryption'     => ((string) $this->box->imap_encryption) === 'starttls' ? 'tls' : 'ssl',
            'validate_cert'  => ! $this->box->allowsInsecureTls((string) $this->box->imap_host),
            'username'       => $this->box->imapLogin(),
            'password'       => '',
            'authentication' => null,
            // FAIL FAST ON A WRONG PORT. A closed port (993 mistyped as 991) does
            // not refuse — it hangs until PHP's own time limit kills the request,
            // and then the redirect carrying the error flash is never written.
            // 15s is generous for a real handshake, short enough to surface a
            // real error.
            'timeout'        => 15,
        ];

        if ($this->box->usesOAuth()) {
            $token = \App\Services\Email\OAuth\TokenResolver::accessTokenFor($this->box);

            if (! $token) {
                throw new \RuntimeException(
                    'This mailbox signs in with ' . ($this->box->oauth_provider ?: 'OAuth')
                    . ' and the sign-in has expired. Reconnect it from the Channels page.'
                );
            }

            // XOAUTH2 puts the bearer token where the password goes.
            $config['password']       = $token;
            $config['authentication'] = 'oauth';
        } else {
            $config['password'] = (string) $this->box->app_password;
        }

        $client = (new ClientManager())->make($config);
        $client->connect();

        return $this->client = $client;
    }

    public function disconnect(): void
    {
        try {
            $this->client?->disconnect();
        } catch (\Throwable $e) {
            // Closing a socket that is already gone is not a failure.
        }
        $this->client = null;
    }

    // ---------------------------------------------------------------- verify

    /**
     * Prove the IMAP credentials work and report where the folder currently is.
     *
     * @return array{ok:bool, error:?string, uid_next:?int, uid_validity:?string}
     */
    public function verify(?string $folder = null): array
    {
        try {
            $status = $this->status($folder ?: ($this->box->mailbox ?: 'INBOX'));

            return ['ok' => true, 'error' => null] + $status;
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $this->readable($e), 'uid_next' => null, 'uid_validity' => null];
        } finally {
            $this->disconnect();
        }
    }

    /**
     * UIDNEXT and UIDVALIDITY for a folder. examine() opens it READ-ONLY, so
     * merely looking never clears \Recent flags on the user's real mail.
     *
     * @return array{uid_next:?int, uid_validity:?string}
     */
    public function status(string $folder): array
    {
        $f = $this->client()->getFolderByPath($folder);

        if ($f === null) {
            throw new \RuntimeException('The folder "' . $folder . '" does not exist on this mailbox.');
        }

        $info = $f->examine();

        return [
            'uid_next'     => isset($info['uidnext']) ? (int) $info['uidnext'] : null,
            'uid_validity' => isset($info['uidvalidity']) ? (string) $info['uidvalidity'] : null,
        ];
    }

    // ----------------------------------------------------------------- fetch

    /**
     * One page of messages arriving AFTER $sinceUid, oldest first. Oldest-first
     * plus a bounded page means the watermark only advances across a contiguous
     * run, so nothing is skipped however far behind the mailbox is.
     */
    public function fetchSince(string $folder, ?int $sinceUid): array
    {
        return $this->fetchPage($folder, function ($query) use ($sinceUid) {
            return $query->getByUidGreater($sinceUid === null ? 0 : $sinceUid);
        });
    }

    /**
     * One page of messages arriving BEFORE $beforeUid, newest first. The history
     * walk, on its own cursor so it never contends with the live watermark.
     */
    public function fetchBefore(string $folder, int $beforeUid): array
    {
        return $this->fetchPage($folder, function ($query) use ($beforeUid) {
            return $query->getByUidLowerThan($beforeUid);
        }, false, self::BACKFILL_PAGE);
    }

    private function fetchPage(string $folder, callable $run, bool $ascending = true, ?int $limit = null): array
    {
        try {
            $status = $this->status($folder);
            $f      = $this->client()->getFolderByPath($folder);

            $query = $f->query()
                ->leaveUnread()        // never mark the operator's mail read by polling
                ->setFetchBody(true)
                ->limit($limit ?? self::PAGE);

            $ascending ? $query->setFetchOrderAsc() : $query->setFetchOrderDesc();

            $collection = $run($query);

            $messages = [];
            foreach ($collection as $message) {
                try {
                    $messages[] = $this->normalise($message);
                } catch (\Throwable $e) {
                    // One unparseable message must not stop the page. Safe because
                    // the caller only advances the watermark across messages it saw.
                    Log::warning('[EMAIL] could not read message', [
                        'mailbox' => $this->box->id, 'folder' => $folder, 'error' => $e->getMessage(),
                    ]);
                }
            }

            return [
                'ok'       => true,
                'error'    => null,
                'messages' => $messages,
                'has_more' => count($collection) >= self::PAGE,
            ] + $status;
        } catch (\Throwable $e) {
            return [
                'ok' => false, 'error' => $this->readable($e),
                'messages' => [], 'has_more' => false, 'uid_next' => null, 'uid_validity' => null,
            ];
        }
    }

    // ------------------------------------------------------------- normalise

    /**
     * Normalise a RAW rfc822 message somebody else fetched (e.g. a Node IDLE
     * watcher, Phase 3). THE POINT IS THAT IT IS THE SAME PARSER — no second MIME
     * parser to drift. No connection is opened.
     *
     * @return array<string, mixed>|null null when the blob will not parse
     */
    public function normaliseRaw(string $raw, ?int $uid = null): ?array
    {
        try {
            $message = Message::fromString($raw);
        } catch (\Throwable $e) {
            Log::warning('[EMAIL] raw message would not parse', ['mailbox' => $this->box->id, 'uid' => $uid, 'error' => $e->getMessage()]);

            return null;
        }

        try {
            $out = $this->normalise($message);
        } catch (\Throwable $e) {
            Log::warning('[EMAIL] raw message would not normalise', ['mailbox' => $this->box->id, 'uid' => $uid, 'error' => $e->getMessage()]);

            return null;
        }

        if ($uid !== null) {
            $out['uid'] = $uid;
        }

        return $out;
    }

    private function normalise(Message $m): array
    {
        $from      = $m->getFrom()[0] ?? null;
        $fromEmail = $from ? strtolower(trim((string) $from->mail)) : '';
        $fromName  = $from ? trim((string) ($from->personal ?: '')) : '';

        $text = trim($m->getTextBody());
        $html = trim($m->getHTMLBody());

        // A message with only an HTML part still needs something to show in the
        // queue preview and to search over.
        if ($text === '' && $html !== '') {
            $text = trim(html_entity_decode(
                strip_tags(preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $html) ?? $html),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            ));
            $text = trim(preg_replace('/[ \t]*\R\s*/u', "\n", $text) ?? $text);
        }

        return [
            'uid'         => (int) $m->getUid(),
            'message_id'  => trim((string) $m->get('message_id')),
            'in_reply_to' => trim((string) $m->get('in_reply_to')),
            'references'  => trim((string) $m->get('references')),
            'subject'     => trim((string) $m->get('subject')),
            'from_email'  => $fromEmail,
            'from_name'   => $fromName,
            'date'        => $this->dateOf($m),
            'text'        => $text,
            'html'        => $html,
            'attachments' => $this->attachmentsOf($m),

            // Headers that say "nobody is waiting for a reply to this".
            'auto_submitted' => strtolower(trim((string) $m->get('auto_submitted'))),
            'precedence'     => strtolower(trim((string) $m->get('precedence'))),
            'list_id'        => trim((string) $m->get('list_id')),
            'list_unsub'     => trim((string) $m->get('list_unsubscribe')),
            'content_type'   => strtolower(trim((string) $m->get('content_type'))),
            'return_path'    => strtolower(trim((string) $m->get('return_path'))),
            'x_autoreply'    => trim((string) $m->get('x_autoreply')),
        ];
    }

    private function dateOf(Message $m): ?Carbon
    {
        try {
            $d = $m->getDate()?->first();

            return $d ? Carbon::parse($d) : null;
        } catch (\Throwable $e) {
            // A malformed Date: header is common in spam; ingest falls back to now.
            return null;
        }
    }

    /**
     * @return array<int, array{filename:string, mime:string, bytes:?string, size:int, inline:bool, too_large:bool}>
     */
    private function attachmentsOf(Message $m): array
    {
        $out = [];

        /** @var Attachment $a */
        foreach ($m->getAttachments() as $a) {
            try {
                $size = (int) ($a->size ?? 0);
                // SIZE CHECKED BEFORE THE CONTENT IS TOUCHED — decoding a 25MB PDF
                // first is an unrecoverable fatal no try/catch around ingest traps.
                $tooLarge = $size > self::MAX_ATTACHMENT_BYTES;

                $out[] = [
                    'filename'  => (string) ($a->name ?: 'attachment'),
                    'mime'      => (string) ($a->getMimeType() ?: 'application/octet-stream'),
                    'bytes'     => $tooLarge ? null : (string) $a->content,
                    'size'      => $size,
                    'inline'    => strtolower((string) ($a->disposition ?? '')) === 'inline',
                    'too_large' => $tooLarge,
                ];
            } catch (\Throwable $e) {
                Log::warning('[EMAIL] attachment skipped', ['mailbox' => $this->box->id, 'error' => $e->getMessage()]);
            }
        }

        return $out;
    }

    /** Turn a library exception into something an operator can act on. */
    private function readable(\Throwable $e): string
    {
        $low = strtolower($e->getMessage());

        return match (true) {
            str_contains($low, 'authfailed'),
            str_contains($low, 'authentication failed'),
            str_contains($low, 'invalid credentials') => 'The mail server rejected the sign-in. Gmail and Microsoft 365 '
                                                         . 'require an app password rather than the account password.',
            str_contains($low, 'connection failed'),
            str_contains($low, 'connection setup failed'),
            str_contains($low, 'connection refused'),
            str_contains($low, 'could not connect'),
            str_contains($low, 'timed out'),
            str_contains($low, 'timeout') => 'Could not reach ' . $this->box->imap_host . ':' . $this->box->imap_port
                                               . '. Check the host and port (Gmail IMAP is 993, not 991), and that IMAP '
                                               . 'is enabled on the account.',
            str_contains($low, 'certificate') => 'The mail server\'s TLS certificate was not accepted. If this is an '
                                                 . 'internal server or ProtonMail Bridge, turn off certificate '
                                                 . 'verification for this mailbox.',
            default => $e->getMessage(),
        };
    }
}
