<?php

namespace App\Services\Email;

use App\Models\EmailAccount;
use App\Services\Email\Support\MessageId;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport\Smtp\Auth\XOAuth2Authenticator;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Outbound mail for one mailbox, over SMTP (Symfony Mailer directly).
 */
class MailSender
{
    /** A live SMTP session, when a caller has opened one for a batch. */
    private ?EsmtpTransport $open = null;

    public function __construct(private EmailAccount $box) {}

    /**
     * Open ONE SMTP session and keep it for a batch of sends. Without this a
     * fifty-message campaign tick performs fifty connects + handshakes + AUTHs,
     * which is slow and looks exactly like abuse to a provider. Optional — a
     * caller that never opens a session gets the one-message behaviour.
     *
     * @return array{ok:bool, error:?string}
     */
    public function openSession(): array
    {
        try {
            $transport = $this->transport();
            if (is_array($transport)) {
                return ['ok' => false, 'error' => $transport['error']];
            }
            $transport->start();
            $this->open = $transport;

            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            $this->open = null;

            return ['ok' => false, 'error' => $this->readable($e->getMessage())];
        }
    }

    /** Always call this in a finally — a leaked session holds a socket open. */
    public function closeSession(): void
    {
        try {
            $this->open?->stop();
        } catch (\Throwable $e) {
            // Already gone.
        }
        $this->open = null;
    }

    /**
     * Send a message and return the Message-ID that actually went on the wire.
     *
     * @param  array<string, string>  $headers  extra headers (In-Reply-To, References)
     * @param  array<int, array{bytes:string, filename?:string, mime?:string}>  $files
     * @param  ?string  $messageId  supply for anything that can retry, so the id (and
     *                              therefore the billing idempotency key) is stable.
     * @return array{ok:bool, message_id:?string, error:?string}
     */
    public function send(
        string $to,
        string $subject,
        string $text,
        ?string $html = null,
        array $headers = [],
        array $files = [],
        ?string $messageId = null
    ): array {
        try {
            $transport = $this->open ?? $this->transport();
        } catch (\Throwable $e) {
            return ['ok' => false, 'message_id' => null, 'error' => $e->getMessage()];
        }

        if (is_array($transport)) {
            return $transport;   // an error shape from transport()
        }

        $from = (string) $this->box->email_address;

        // MINT THE ID OURSELVES, BEFORE SENDING — Symfony's is unreadable after
        // send(), and the stored outbound id is what an inbound reply's
        // In-Reply-To is matched against. Message.php only generates one when the
        // header is absent, so stamping ours keeps it.
        $messageId = $messageId ?: MessageId::mint(MessageId::domainOf($from));

        try {
            $email = (new Email())
                ->from(new Address($from, (string) ($this->box->display_name ?: '')))
                ->to($to)
                ->subject($subject !== '' ? $subject : '(no subject)')
                ->text($text !== '' ? $text : ' ');

            if ($html !== null && trim($html) !== '') {
                $email->html($html);
            }

            $email->getHeaders()->addIdHeader('Message-ID', $messageId);

            foreach ($headers as $name => $value) {
                if ($value === '' || $value === null) {
                    continue;
                }
                // In-Reply-To / References are ID headers; adding them as text
                // emits them unbracketed, which strict clients (Outlook) ignore —
                // threading then silently stops working there while looking fine
                // in Gmail.
                if (in_array(strtolower($name), ['in-reply-to', 'references'], true)) {
                    $ids = MessageId::extract((string) $value);
                    if ($ids) {
                        $email->getHeaders()->addIdHeader($name, count($ids) === 1 ? $ids[0] : $ids);
                    }
                    continue;
                }
                $email->getHeaders()->addTextHeader($name, (string) $value);
            }

            foreach ($files as $file) {
                $bytes = (string) ($file['bytes'] ?? '');
                if ($bytes === '') {
                    continue;
                }
                $mime = (string) ($file['mime'] ?? '');
                if (! preg_match('#^[a-z0-9.+-]+/[a-z0-9.+-]+$#i', $mime)) {
                    $mime = 'application/octet-stream';
                }
                $email->attach($bytes, (string) ($file['filename'] ?? 'attachment'), $mime);
            }

            (new Mailer($transport))->send($email);

            return ['ok' => true, 'message_id' => $messageId, 'error' => null];
        } catch (\Throwable $e) {
            Log::warning('[EMAIL] smtp send failed', ['mailbox' => $this->box->id, 'error' => $e->getMessage()]);
            // Drop the batch session: continuing to write into a socket the
            // server gave up on turns one failed recipient into all of them.
            $this->open = null;

            return ['ok' => false, 'message_id' => null, 'error' => $this->readable($e->getMessage())];
        }
    }

    /**
     * Prove the SMTP half of the credentials works. Separate from IMAP verify
     * because a mailbox can read but not send (wrong SMTP host, blocked 587).
     *
     * @return array{ok:bool, error:?string}
     */
    public function verify(): array
    {
        try {
            $transport = $this->transport();
            if (is_array($transport)) {
                return ['ok' => false, 'error' => $transport['error']];
            }
            $transport->start();
            $transport->stop();

            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $this->readable($e->getMessage())];
        }
    }

    /**
     * @return EsmtpTransport|array{ok:bool, message_id:?string, error:string}
     */
    private function transport()
    {
        $port = (int) $this->box->smtp_port;

        // Port 465 is implicit TLS; 587 and Bridge's 1025 expect STARTTLS.
        $implicit = ($this->box->smtp_encryption ?? 'ssl') === 'ssl' && $port === 465;

        $transport = new EsmtpTransport((string) $this->box->smtp_host, $port, $implicit);

        $stream = $transport->getStream();
        if ($this->box->allowsInsecureTls((string) $this->box->smtp_host) && $stream instanceof SocketStream) {
            $stream->setStreamOptions(['ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ]]);
        }

        // The login is NOT always the address — cPanel mailboxes and relays differ.
        $transport->setUsername($this->box->smtpLogin());

        if ($this->box->usesOAuth()) {
            $token = \App\Services\Email\OAuth\TokenResolver::accessTokenFor($this->box);

            if (! $token) {
                return [
                    'ok'         => false,
                    'message_id' => null,
                    'error'      => 'This mailbox signs in with ' . ($this->box->oauth_provider ?: 'OAuth')
                                    . ' and the sign-in has expired. Reconnect it from the Channels page.',
                ];
            }

            // XOAUTH2 puts the token where the password goes; the authenticator
            // list is REPLACED so the transport cannot fall back to sending the
            // token as a plaintext password.
            $transport->setPassword($token);
            $transport->setAuthenticators([new XOAuth2Authenticator()]);
        } else {
            $transport->setPassword((string) $this->box->app_password);
        }

        return $transport;
    }

    /** Turn a transport exception into something an operator can act on. */
    private function readable(string $raw): string
    {
        $low = strtolower($raw);

        return match (true) {
            str_contains($low, 'authentication failed'),
            str_contains($low, '535'),
            str_contains($low, '534') => 'The mail server rejected the sign-in. If this mailbox uses an app password, '
                                         . 'generate a new one; Gmail and Microsoft 365 require an app password.',
            str_contains($low, 'connection could not be established'),
            str_contains($low, 'connection refused'),
            str_contains($low, 'timed out') => 'Could not reach ' . $this->box->smtp_host . ':' . $this->box->smtp_port
                                               . '. Check the host and port, and that outbound SMTP is not blocked.',
            str_contains($low, 'certificate') => 'The mail server\'s TLS certificate was not accepted. If this is an '
                                                 . 'internal server or ProtonMail Bridge, turn off certificate '
                                                 . 'verification for this mailbox.',
            default => $raw,
        };
    }
}
