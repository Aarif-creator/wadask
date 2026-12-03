<?php

namespace App\Services\X;

use App\Models\XAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * X (Twitter) API v2 client — OAuth 2.0 (Authorization Code + PKCE) token
 * lifecycle, the chunked media-upload flow, and tweet creation. Publishing only
 * (no DMs). Access tokens are SHORT (~2h), so a refresh token (offline.access)
 * is required to keep posting without re-auth.
 *
 * Verified against the official docs (docs.x.com):
 *   - Authorize: GET  https://x.com/i/oauth2/authorize   (PKCE: code_challenge/S256)
 *   - Token:     POST https://api.x.com/2/oauth2/token    (Basic auth for confidential apps)
 *   - Profile:   GET  https://api.x.com/2/users/me
 *   - Media:     POST /2/media/upload/initialize → /{id}/append → /{id}/finalize (+ STATUS)
 *   - Tweet:     POST https://api.x.com/2/tweets  { text, media:{media_ids}, reply }
 */
class XService
{
    public const API       = 'https://api.x.com';
    public const AUTHORIZE  = 'https://x.com/i/oauth2/authorize';
    public const TOKEN      = 'https://api.x.com/2/oauth2/token';

    // tweet.read/write + users.read (profile) + media.write (uploads) +
    // offline.access (refresh token — mandatory or the ~2h token can't renew).
    public const SCOPES = 'tweet.read tweet.write users.read media.write offline.access';

    public function __construct(private XAccount $account) {}

    private function token(): string
    {
        return (string) $this->account->access_token;
    }

    // ── PKCE helpers (static) ─────────────────────────────────────────────────

    /** A fresh PKCE code_verifier (stored in session during connect). */
    public static function newCodeVerifier(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    }

    /** S256 challenge for a verifier. */
    public static function codeChallenge(string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }

    // ── OAuth (static) ────────────────────────────────────────────────────────

    public static function authorizeUrl(string $clientId, string $redirectUri, string $state, string $codeVerifier): string
    {
        return self::AUTHORIZE . '?' . http_build_query([
            'response_type'         => 'code',
            'client_id'             => $clientId,
            'redirect_uri'          => $redirectUri,
            'scope'                 => self::SCOPES,
            'state'                 => $state,
            'code_challenge'        => self::codeChallenge($codeVerifier),
            'code_challenge_method' => 'S256',
        ]);
    }

    /** Exchange an authorization code for tokens. Confidential apps (secret set) use HTTP Basic auth. */
    public static function exchangeCode(string $clientId, string $clientSecret, string $redirectUri, string $code, string $codeVerifier): ?array
    {
        $body = [
            'grant_type'    => 'authorization_code',
            'code'          => $code,
            'redirect_uri'  => $redirectUri,
            'code_verifier' => $codeVerifier,
        ];
        return self::tokenRequest($clientId, $clientSecret, $body);
    }

    /** Refresh an access token (needs the offline.access scope). */
    public static function refreshToken(string $clientId, string $clientSecret, string $refreshToken): ?array
    {
        if ($refreshToken === '') {
            return null;
        }
        return self::tokenRequest($clientId, $clientSecret, [
            'grant_type'    => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);
    }

    /** Shared token-endpoint call. Confidential = Basic auth; public = client_id in body. */
    private static function tokenRequest(string $clientId, string $clientSecret, array $body): ?array
    {
        try {
            $req = Http::asForm()->acceptJson()->timeout(20);
            if ($clientSecret !== '') {
                $req = $req->withBasicAuth($clientId, $clientSecret);   // confidential client
            } else {
                $body['client_id'] = $clientId;                         // public client
            }
            $r   = $req->post(self::TOKEN, $body);
            $tok = (string) ($r->json('access_token') ?? '');

            return ($r->successful() && $tok !== '') ? [
                'access_token'  => $tok,
                'expires_in'    => (int) ($r->json('expires_in') ?? 7200),
                'refresh_token' => (string) ($r->json('refresh_token') ?? ''),
                'scope'         => (string) ($r->json('scope') ?? ''),
            ] : null;
        } catch (\Throwable $e) {
            Log::warning('[X] tokenRequest failed: ' . $e->getMessage());
            return null;
        }
    }

    /** Fetch the authenticated user's profile. Returns array (data.*) or null. */
    public static function fetchProfile(string $token): ?array
    {
        try {
            $r = Http::withToken($token)->acceptJson()->timeout(20)->get(self::API . '/2/users/me', [
                'user.fields' => 'profile_image_url,username,name',
            ]);
            return $r->successful() ? (array) ($r->json('data') ?? []) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    // ── Publishing (instance) ─────────────────────────────────────────────────

    private function trimText(string $t): string
    {
        return mb_substr($t, 0, 280);
    }

    /** POST /2/tweets. $opts: media_ids (array), reply_to (tweet id). */
    private function createTweet(string $text, array $opts = []): array
    {
        try {
            $payload = [];
            if (trim($text) !== '') {
                $payload['text'] = $this->trimText($text);
            }
            if (! empty($opts['media_ids'])) {
                $payload['media'] = ['media_ids' => array_values($opts['media_ids'])];
            }
            if (! empty($opts['reply_to'])) {
                $payload['reply'] = ['in_reply_to_tweet_id' => (string) $opts['reply_to']];
            }

            $r  = Http::withToken($this->token())->acceptJson()->timeout(60)->post(self::API . '/2/tweets', $payload);
            $id = (string) ($r->json('data.id') ?? '');

            return ($r->successful() && $id !== '')
                ? ['ok' => true, 'tweet_id' => $id]
                : ['ok' => false, 'error' => (string) ($r->json('detail') ?? $r->json('title') ?? ('X HTTP ' . $r->status()))];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** Text-only tweet. */
    public function publishText(string $text, array $opts = []): array
    {
        if (trim($text) === '') {
            return ['ok' => false, 'error' => 'empty tweet'];
        }
        return $this->createTweet($text, $opts);
    }

    /** Tweet with a single image or video. $kind ∈ image|video. */
    public function publishWithMedia(string $mediaRef, string $kind, string $text = '', array $opts = []): array
    {
        $mediaId = $this->uploadMedia($mediaRef, $kind);
        if (! ($mediaId['ok'] ?? false)) {
            return $mediaId;
        }
        return $this->createTweet($text, $opts + ['media_ids' => [$mediaId['id']]]);
    }

    // ── Mentions + insights (METERED reads — callers must throttle) ───────────

    /**
     * GET /2/users/:id/mentions — tweets mentioning this account. $sinceId bounds
     * the read to new tweets only (cheaper). Returns ['data'=>[...], 'newest_id'=>..].
     * This is a METERED read on X's pay-per-use API.
     */
    public function mentions(string $userId, ?string $sinceId = null, int $max = 10): array
    {
        try {
            $params = [
                'max_results'  => max(5, min(100, $max)),
                'tweet.fields' => 'author_id,created_at,text',
            ];
            if ($sinceId) {
                $params['since_id'] = $sinceId;
            }
            $r = Http::withToken($this->token())->acceptJson()->timeout(20)
                ->get(self::API . '/2/users/' . $userId . '/mentions', $params);
            if (! $r->successful()) {
                return ['data' => [], 'newest_id' => null, 'error' => (string) ($r->json('detail') ?? ('HTTP ' . $r->status()))];
            }
            return [
                'data'      => (array) ($r->json('data') ?? []),
                'newest_id' => (string) ($r->json('meta.newest_id') ?? '') ?: null,
            ];
        } catch (\Throwable $e) {
            return ['data' => [], 'newest_id' => null, 'error' => $e->getMessage()];
        }
    }

    /** GET /2/tweets?ids=... public_metrics for our published tweets. METERED read. */
    public function tweetMetrics(array $tweetIds): array
    {
        $ids = array_values(array_filter(array_map('strval', $tweetIds)));
        if (empty($ids)) {
            return [];
        }
        try {
            $r = Http::withToken($this->token())->acceptJson()->timeout(20)
                ->get(self::API . '/2/tweets', [
                    'ids'          => implode(',', array_slice($ids, 0, 100)),
                    'tweet.fields' => 'public_metrics',
                ]);
            if (! $r->successful()) {
                return [];
            }
            $out = [];
            foreach ((array) ($r->json('data') ?? []) as $t) {
                $out[(string) ($t['id'] ?? '')] = (array) ($t['public_metrics'] ?? []);
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }

    // ── Media (chunked upload: initialize → append → finalize → STATUS) ────────

    /** Upload one media file and return ['ok'=>bool,'id'=>media_id,'error'=>..]. */
    private function uploadMedia(string $mediaRef, string $kind): array
    {
        $bytes = $this->readMediaBytes($mediaRef);
        if ($bytes === null) {
            return ['ok' => false, 'error' => 'could not read the media file'];
        }

        [$mime, $category] = $this->mimeAndCategory($mediaRef, $kind);
        $total = strlen($bytes);

        try {
            // INIT
            $init = Http::withToken($this->token())->acceptJson()->timeout(30)
                ->post(self::API . '/2/media/upload/initialize', [
                    'media_type'     => $mime,
                    'total_bytes'    => $total,
                    'media_category' => $category,
                ]);
            $mediaId = (string) ($init->json('data.id') ?? $init->json('data.media_id_string') ?? '');
            if (! $init->successful() || $mediaId === '') {
                return ['ok' => false, 'error' => (string) ($init->json('detail') ?? 'media initialize failed')];
            }

            // APPEND — 5MB segments.
            $chunkSize = 5 * 1024 * 1024;
            $segments  = (int) ceil($total / $chunkSize);
            for ($i = 0; $i < max(1, $segments); $i++) {
                $chunk = substr($bytes, $i * $chunkSize, $chunkSize);
                $app = Http::withToken($this->token())->acceptJson()->timeout(120)
                    ->attach('media', $chunk, 'blob')
                    ->post(self::API . '/2/media/upload/' . $mediaId . '/append', [
                        'segment_index' => $i,
                    ]);
                if (! $app->successful()) {
                    return ['ok' => false, 'error' => 'media append failed (HTTP ' . $app->status() . ')'];
                }
            }

            // FINALIZE
            $fin = Http::withToken($this->token())->acceptJson()->timeout(60)
                ->post(self::API . '/2/media/upload/' . $mediaId . '/finalize');
            if (! $fin->successful()) {
                return ['ok' => false, 'error' => 'media finalize failed (HTTP ' . $fin->status() . ')'];
            }

            // Poll STATUS while processing (video).
            if ($fin->json('data.processing_info')) {
                if (! $this->pollMediaStatus($mediaId)) {
                    return ['ok' => false, 'error' => 'media processing failed'];
                }
            }

            return ['ok' => true, 'id' => $mediaId];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** Poll GET /2/media/upload?command=STATUS until succeeded/failed. */
    private function pollMediaStatus(string $mediaId, int $maxSeconds = 90): bool
    {
        $deadline = time() + max(5, $maxSeconds);
        while (true) {
            try {
                $r = Http::withToken($this->token())->acceptJson()->timeout(15)
                    ->get(self::API . '/2/media/upload', ['command' => 'STATUS', 'media_id' => $mediaId]);
                $state = (string) ($r->json('data.processing_info.state') ?? '');
                if ($state === 'succeeded') return true;
                if ($state === 'failed' || $state === '') return false;
            } catch (\Throwable $e) {
                return false;
            }
            if (time() >= $deadline) return false;
            sleep(3);
        }
    }

    /** Guess [mimeType, media_category] from the reference + kind. */
    private function mimeAndCategory(string $ref, string $kind): array
    {
        $ext = strtolower(pathinfo(parse_url($ref, PHP_URL_PATH) ?: $ref, PATHINFO_EXTENSION));
        if ($kind === 'video') {
            return ['video/mp4', 'tweet_video'];
        }
        if ($ext === 'gif') {
            return ['image/gif', 'tweet_gif'];
        }
        if ($ext === 'png') {
            return ['image/png', 'tweet_image'];
        }
        return ['image/jpeg', 'tweet_image'];
    }

    /** Read media bytes from a public-disk path, an absolute path, or an http(s) URL. */
    private function readMediaBytes(string $mediaRef): ?string
    {
        if ($mediaRef === '') {
            return null;
        }
        try {
            if (Str::startsWith($mediaRef, ['http://', 'https://'])) {
                $r = Http::timeout(60)->get($mediaRef);
                return $r->successful() ? $r->body() : null;
            }
            if (Storage::disk('public')->exists($mediaRef)) {
                return Storage::disk('public')->get($mediaRef);
            }
            if (is_file($mediaRef)) {
                $b = @file_get_contents($mediaRef);
                return $b === false ? null : $b;
            }
        } catch (\Throwable $e) {
            // fall through
        }
        return null;
    }
}
