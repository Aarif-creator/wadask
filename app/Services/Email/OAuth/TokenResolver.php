<?php

namespace App\Services\Email\OAuth;

use App\Models\EmailAccount;
use Illuminate\Support\Facades\Log;

/**
 * Routes a mailbox to the identity provider that actually issued its tokens, by
 * the oauth_provider column — so a Gmail mailbox is never handed to Microsoft's
 * token refresh.
 */
class TokenResolver
{
    /** @var array<string, class-string<XOAuth2Provider>> */
    private const DEFAULTS = [
        'google'    => GoogleOAuth::class,
        'microsoft' => MicrosoftOAuth::class,
    ];

    /** @var array<string, class-string<XOAuth2Provider>> */
    private static array $providers = [];

    public static function register(string $key, string $class): void
    {
        self::$providers[strtolower(trim($key))] = $class;
    }

    /** @return array<string, class-string<XOAuth2Provider>> */
    public static function all(): array
    {
        return self::$providers + self::DEFAULTS;
    }

    /** @return array<int, string> */
    public static function registered(): array
    {
        return array_keys(self::all());
    }

    public static function forgetAll(): void
    {
        self::$providers = [];
    }

    /** Build the provider that owns this mailbox, or null if none is registered. */
    public static function for(EmailAccount $box): ?XOAuth2Provider
    {
        if (! $box->usesOAuth()) {
            return null;
        }

        $key   = strtolower(trim((string) $box->oauth_provider));
        $class = self::all()[$key] ?? null;

        if ($class === null || ! class_exists($class)) {
            Log::warning('[EMAIL] no XOAUTH2 provider registered for mailbox', ['mailbox' => $box->id, 'oauth_provider' => $key]);

            return null;
        }

        try {
            $provider = app($class);
        } catch (\Throwable $e) {
            Log::error('[EMAIL] XOAUTH2 provider could not be built', ['mailbox' => $box->id, 'class' => $class, 'error' => $e->getMessage()]);

            return null;
        }

        return $provider instanceof XOAuth2Provider ? $provider : null;
    }

    /** The bearer token for this mailbox, or null. Never throws. */
    public static function accessTokenFor(EmailAccount $box): ?string
    {
        $provider = self::for($box);
        if ($provider === null) {
            return null;
        }

        try {
            return $provider->accessTokenFor($box);
        } catch (\Throwable $e) {
            Log::error('[EMAIL] token refresh threw', ['mailbox' => $box->id, 'provider' => $provider->key(), 'error' => $e->getMessage()]);

            return null;
        }
    }
}
