<?php

namespace App\Services\Email\OAuth;

use App\Models\EmailAccount;
use App\Models\SystemSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The parts of an OAuth 2.0 authorization-code flow that Google and Microsoft do
 * identically: swap a code for tokens, refresh an expired access token, and keep
 * the mailbox row in step. Subclasses supply only what differs — endpoints,
 * scopes, and the setting keys their credentials live under.
 *
 * Keys are PLATFORM-LEVEL, from the database (SystemSettings an admin edits in
 * Admin → Channels → Email), matching every other integration here. An env
 * fallback remains for installs already configured that way.
 */
abstract class AbstractOAuthProvider implements XOAuth2Provider
{
    /** Refresh this many seconds BEFORE expiry, so a slow poll cannot straddle it. */
    protected const SKEW = 120;

    abstract public function key(): string;

    /** @return array<int, string> */
    abstract public function scopes(): array;

    abstract protected function authorizeEndpoint(): string;

    abstract protected function tokenEndpoint(): string;

    abstract protected function idSetting(): string;

    abstract protected function secretSetting(): string;

    abstract protected function idEnv(): string;

    abstract protected function secretEnv(): string;

    protected function authorizeExtras(): array
    {
        return [];
    }

    // ------------------------------------------------------------ credentials

    public function clientId(): string
    {
        return trim((string) SystemSetting::get($this->idSetting(), '')) ?: (string) env($this->idEnv(), '');
    }

    public function clientSecret(): string
    {
        return trim((string) SystemSetting::get($this->secretSetting(), '')) ?: (string) env($this->secretEnv(), '');
    }

    /** Can anyone actually sign in right now? */
    public function isConfigured(): bool
    {
        return $this->clientId() !== '' && $this->clientSecret() !== '';
    }

    public function redirectUri(): string
    {
        return url('/email/oauth/' . $this->key() . '/callback');
    }

    // ------------------------------------------------------------------ flow

    public function authorizeUrl(string $state): string
    {
        return $this->authorizeEndpoint() . '?' . http_build_query(array_merge([
            'client_id'     => $this->clientId(),
            'response_type' => 'code',
            'redirect_uri'  => $this->redirectUri(),
            'scope'         => implode(' ', $this->scopes()),
            'state'         => $state,
        ], $this->authorizeExtras()));
    }

    /**
     * @return array{ok:bool, access:?string, refresh:?string, expires:?int, scope:?string, error:?string}
     */
    public function exchangeCode(string $code): array
    {
        return $this->token([
            'client_id'     => $this->clientId(),
            'client_secret' => $this->clientSecret(),
            'code'          => $code,
            'redirect_uri'  => $this->redirectUri(),
            'grant_type'    => 'authorization_code',
        ]);
    }

    /** A fresh access token from a stored refresh token (may return a new refresh token). */
    public function refresh(string $refreshToken): array
    {
        return $this->token([
            'client_id'     => $this->clientId(),
            'client_secret' => $this->clientSecret(),
            'refresh_token' => $refreshToken,
            'grant_type'    => 'refresh_token',
        ]);
    }

    protected function token(array $form): array
    {
        $fail = fn (string $why) => [
            'ok' => false, 'access' => null, 'refresh' => null,
            'expires' => null, 'scope' => null, 'error' => $why,
        ];

        if (! $this->isConfigured()) {
            return $fail(ucfirst($this->key()) . ' sign-in is not configured. Add the client id and secret in '
                         . 'Admin → Channels → Email.');
        }

        try {
            $res  = Http::asForm()->timeout(20)->post($this->tokenEndpoint(), $form);
            $body = $res->json() ?: [];

            if (! $res->successful() || empty($body['access_token'])) {
                return $fail(trim(
                    ($body['error'] ?? 'oauth_error') . ': ' . ($body['error_description'] ?? $res->body())
                ));
            }

            return [
                'ok'      => true,
                'access'  => (string) $body['access_token'],
                'refresh' => isset($body['refresh_token']) ? (string) $body['refresh_token'] : null,
                'expires' => (int) ($body['expires_in'] ?? 3600),
                'scope'   => isset($body['scope']) ? (string) $body['scope'] : null,
                'error'   => null,
            ];
        } catch (\Throwable $e) {
            Log::warning('[EMAIL] ' . $this->key() . ' token request failed: ' . $e->getMessage());

            return $fail('Could not reach ' . ucfirst($this->key()) . ': ' . $e->getMessage());
        }
    }

    /**
     * A usable access token for this mailbox, refreshing if it is due. Returns
     * null when a human must reconnect.
     */
    public function accessTokenFor(EmailAccount $box): ?string
    {
        if (! $box->usesOAuth()) {
            return null;
        }

        $stillGood = $box->oauth_access_token
            && $box->oauth_expires_at
            && $box->oauth_expires_at->gt(Carbon::now()->addSeconds(static::SKEW));

        if ($stillGood) {
            return (string) $box->oauth_access_token;
        }

        if (! $box->oauth_refresh_token) {
            return null;
        }

        $res = $this->refresh((string) $box->oauth_refresh_token);

        if (! $res['ok']) {
            $box->forceFill(['last_error' => ucfirst($this->key()) . ' sign-in expired: ' . $res['error']])->save();

            return null;
        }

        $box->forceFill([
            'oauth_access_token'  => $res['access'],
            // Only overwrite when a new one was issued — writing null would throw
            // away the only way back in.
            'oauth_refresh_token' => $res['refresh'] ?: $box->oauth_refresh_token,
            'oauth_expires_at'    => Carbon::now()->addSeconds($res['expires'] ?? 3600),
            'last_error'          => null,
        ])->save();

        return $res['access'];
    }

    /**
     * Did the user actually grant what the mailbox needs? A misconfigured app
     * consents happily and then fails at first poll; checking the granted scope
     * lets the connect screen name the missing permission instead.
     */
    public function grantIsSufficient(?string $grantedScope): bool
    {
        if ($grantedScope === null || trim($grantedScope) === '') {
            return true;
        }

        $granted = preg_split('/\s+/', strtolower(trim($grantedScope))) ?: [];

        foreach ($this->scopes() as $needed) {
            $needed = strtolower($needed);
            if ($needed === 'offline_access') {
                continue;
            }
            if (! in_array($needed, $granted, true)) {
                return false;
            }
        }

        return true;
    }

    /** Which address did we just connect? Null is survivable (falls back to asking). */
    public function addressFor(string $accessToken): ?string
    {
        return null;
    }

    /**
     * IMAP/SMTP settings for a mailbox connected through this provider — fixed
     * per provider, so asking for them would be asking a question with one answer.
     *
     * @return array<string, mixed>
     */
    abstract public function mailDefaults(): array;

    /**
     * Store a client secret. A blank secret means "leave it alone" — the form
     * shows the stored one masked. The 'string' type is required: SystemSetting::set()
     * defaults to 'int' and would cast an OAuth id to 0.
     */
    public function storeCredentials(string $clientId, ?string $clientSecret): void
    {
        SystemSetting::set($this->idSetting(), trim($clientId), 'string');

        if ($clientSecret !== null && trim($clientSecret) !== '') {
            SystemSetting::set($this->secretSetting(), trim($clientSecret), 'string');
        }
    }
}
