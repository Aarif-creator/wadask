<?php

namespace App\Services\Email\OAuth;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Google identity, for Gmail and Google Workspace mailboxes.
 *
 * THE SCOPE IS RESTRICTED. `https://mail.google.com/` is a Google RESTRICTED
 * scope: an app requesting it is capped at 100 test users until it passes a CASA
 * Tier-2 assessment. Until that clears the Gmail sign-in button degrades to the
 * app-password route rather than dead-ending — isConfigured() + the connect
 * screen's fallback handle that.
 */
class GoogleOAuth extends AbstractOAuthProvider
{
    public const IMAP_HOST = 'imap.gmail.com';
    public const IMAP_PORT = 993;
    public const SMTP_HOST = 'smtp.gmail.com';
    public const SMTP_PORT = 587;

    public function key(): string
    {
        return 'google';
    }

    /** Full mailbox access plus enough identity to learn the address. */
    public function scopes(): array
    {
        return ['https://mail.google.com/', 'openid', 'email'];
    }

    protected function authorizeEndpoint(): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth';
    }

    protected function tokenEndpoint(): string
    {
        return 'https://oauth2.googleapis.com/token';
    }

    protected function idSetting(): string
    {
        return 'email_google_client_id';
    }

    protected function secretSetting(): string
    {
        return 'email_google_client_secret';
    }

    protected function idEnv(): string
    {
        return 'GOOGLE_MAIL_CLIENT_ID';
    }

    protected function secretEnv(): string
    {
        return 'GOOGLE_MAIL_CLIENT_SECRET';
    }

    protected function authorizeExtras(): array
    {
        // WITHOUT BOTH OF THESE THERE IS NO REFRESH TOKEN. Google issues one only
        // with access_type=offline, and only on the FIRST consent — prompt=consent
        // forces the screen so a reconnect always yields a fresh one.
        return [
            'access_type'            => 'offline',
            'prompt'                 => 'consent select_account',
            'include_granted_scopes' => 'true',
        ];
    }

    /** Gmail speaks XOAUTH2 over STARTTLS on 587, not implicit TLS on 465. */
    public function mailDefaults(): array
    {
        return [
            'provider'        => 'gmail',
            'imap_host'       => self::IMAP_HOST,
            'imap_port'       => self::IMAP_PORT,
            'imap_encryption' => 'ssl',
            'smtp_host'       => self::SMTP_HOST,
            'smtp_port'       => self::SMTP_PORT,
            'smtp_encryption' => 'starttls',
            'verify_tls'      => true,
        ];
    }

    public function addressFor(string $accessToken): ?string
    {
        try {
            $res   = Http::withToken($accessToken)->timeout(15)->get('https://openidconnect.googleapis.com/v1/userinfo');
            $email = trim((string) ($res->json()['email'] ?? ''));

            return $email !== '' ? strtolower($email) : null;
        } catch (\Throwable $e) {
            Log::warning('[EMAIL] google userinfo failed: ' . $e->getMessage());

            return null;
        }
    }

    /** Google CAN revoke, unlike Microsoft — so disconnecting actually disconnects. */
    public function revoke(string $token): bool
    {
        try {
            return Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/revoke', ['token' => $token])->successful();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
