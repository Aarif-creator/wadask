<?php

namespace App\Services\Email\OAuth;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Microsoft identity, for mailboxes that cannot use a password.
 *
 * Microsoft turned off Basic Authentication for Microsoft 365 business mailboxes
 * in 2022 and for personal outlook.com / hotmail.com / live.com after it. The
 * IMAP server still advertises AUTH=PLAIN and then refuses one, so OAuth is the
 * only way in. Needs an Azure app registration (client id + secret) pasted into
 * Admin → Channels → Email.
 */
class MicrosoftOAuth extends AbstractOAuthProvider
{
    public function key(): string
    {
        return 'microsoft';
    }

    /**
     * NOTE the host: the mail scopes live under outlook.office.com, NOT Graph.
     * Registering them against the Graph API is the most common Azure
     * misconfiguration — it consents cleanly then fails at first poll.
     */
    public function scopes(): array
    {
        return [
            'offline_access',
            'https://outlook.office.com/IMAP.AccessAsUser.All',
            'https://outlook.office.com/SMTP.Send',
            'User.Read',
        ];
    }

    /** 'common' accepts work + personal accounts; an org can pin its own tenant id. */
    public function tenant(): string
    {
        return trim((string) SystemSetting::get('email_microsoft_tenant', '')) ?: (string) env('MS_OAUTH_TENANT', 'common');
    }

    protected function authorizeEndpoint(): string
    {
        return 'https://login.microsoftonline.com/' . $this->tenant() . '/oauth2/v2.0/authorize';
    }

    protected function tokenEndpoint(): string
    {
        return 'https://login.microsoftonline.com/' . $this->tenant() . '/oauth2/v2.0/token';
    }

    protected function idSetting(): string
    {
        return 'email_microsoft_client_id';
    }

    protected function secretSetting(): string
    {
        return 'email_microsoft_client_secret';
    }

    protected function idEnv(): string
    {
        return 'MS_OAUTH_CLIENT_ID';
    }

    protected function secretEnv(): string
    {
        return 'MS_OAUTH_CLIENT_SECRET';
    }

    protected function authorizeExtras(): array
    {
        return ['response_mode' => 'query', 'prompt' => 'select_account'];
    }

    /** Exchange Online. XOAUTH2 goes over STARTTLS on 587; 465 is not offered. */
    public function mailDefaults(): array
    {
        return [
            'provider'        => 'outlook',
            'imap_host'       => 'outlook.office365.com',
            'imap_port'       => 993,
            'imap_encryption' => 'ssl',
            'smtp_host'       => 'smtp.office365.com',
            'smtp_port'       => 587,
            'smtp_encryption' => 'starttls',
            'verify_tls'      => true,
        ];
    }

    public function addressFor(string $accessToken): ?string
    {
        try {
            $res   = Http::withToken($accessToken)->timeout(15)->get('https://graph.microsoft.com/v1.0/me?$select=mail,userPrincipalName');
            $body  = $res->json() ?: [];
            $email = trim((string) ($body['mail'] ?? '')) ?: trim((string) ($body['userPrincipalName'] ?? ''));

            return $email !== '' ? strtolower($email) : null;
        } catch (\Throwable $e) {
            Log::warning('[EMAIL] microsoft /me failed: ' . $e->getMessage());

            return null;
        }
    }

    /** Microsoft has no token-revocation endpoint; clearing our copy is all we can do. */
    public function revokeHint(): string
    {
        return 'Microsoft cannot revoke the connection from here. To fully remove it, '
               . 'sign in at myaccount.microsoft.com and remove this app.';
    }
}
