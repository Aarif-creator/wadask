<?php

namespace App\Services\LinkedIn;

use App\Models\LinkedInAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * LinkedIn API client — OAuth 2.0 (authorization-code) token lifecycle + the
 * official share-publishing flow (/v2/ugcPosts, with the 3-step asset upload for
 * image / video). Posting is the ONLY action LinkedIn exposes to self-serve
 * apps; there is no messaging/DM API, so this is a publishing channel only.
 *
 * Verified against the official docs (learn.microsoft.com/linkedin):
 *   - OAuth:   https://www.linkedin.com/oauth/v2/authorization  +  /accessToken
 *   - Profile: GET  https://api.linkedin.com/v2/userinfo   (OpenID — openid+profile)
 *   - Share:   POST https://api.linkedin.com/v2/ugcPosts   (header X-Restli-Protocol-Version: 2.0.0)
 *   - Media:   POST https://api.linkedin.com/v2/assets?action=registerUpload → PUT binary
 */
class LinkedInService
{
    public const API       = 'https://api.linkedin.com';
    public const AUTHORIZE  = 'https://www.linkedin.com/oauth/v2/authorization';
    public const TOKEN      = 'https://www.linkedin.com/oauth/v2/accessToken';
    // Versioned Posts/Images API (LinkedIn-Version header, YYYYMM). Used only for
    // multi-image posts (/rest/posts + /rest/images); single posts stay on
    // /v2/ugcPosts which needs no version. Bump as LinkedIn deprecates versions.
    public const REST_VERSION = '202606';

    // Self-serve products: "Sign In with LinkedIn using OpenID Connect" (openid
    // profile email) + "Share on LinkedIn" (w_member_social). All grantable to
    // individual developers with no partner review. Company-page posting adds
    // w_organization_social / r_organization_social, which need the Community
    // Management product approved — so those are requested ONLY when enabled, or
    // LinkedIn rejects the whole authorization with "invalid scope".
    public const SCOPES     = 'openid profile email w_member_social';
    public const SCOPES_ORG = 'openid profile email w_member_social w_organization_social r_organization_social';

    public function __construct(private LinkedInAccount $account) {}

    private function token(): string
    {
        return (string) $this->account->access_token;
    }

    private function authorUrn(): string
    {
        return $this->account->authorUrn();
    }

    // ── OAuth (static — used by the connect controller + token sweeper) ───────

    /** Build the authorization-window URL the member is redirected to. */
    public static function authorizeUrl(string $clientId, string $redirectUri, string $state, bool $withOrg = false): string
    {
        return self::AUTHORIZE . '?' . http_build_query([
            'response_type' => 'code',
            'client_id'     => $clientId,
            'redirect_uri'  => $redirectUri,
            'state'         => $state,
            'scope'         => $withOrg ? self::SCOPES_ORG : self::SCOPES,
        ]);
    }

    /** Exchange an authorization code for an access token (~60d). Returns array or null. */
    public static function exchangeCode(string $clientId, string $clientSecret, string $redirectUri, string $code): ?array
    {
        try {
            $r = Http::asForm()->acceptJson()->timeout(20)->post(self::TOKEN, [
                'grant_type'    => 'authorization_code',
                'code'          => $code,
                'client_id'     => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri'  => $redirectUri,
            ]);
            $tok = (string) ($r->json('access_token') ?? '');

            return ($r->successful() && $tok !== '') ? [
                'access_token'       => $tok,
                'expires_in'         => (int) ($r->json('expires_in') ?? 5184000),      // ~60 days
                'refresh_token'      => (string) ($r->json('refresh_token') ?? ''),     // partners only
                'refresh_expires_in' => (int) ($r->json('refresh_token_expires_in') ?? 0),
                'scope'              => (string) ($r->json('scope') ?? ''),
            ] : null;
        } catch (\Throwable $e) {
            Log::warning('[LINKEDIN] exchangeCode failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Refresh an access token. Only works for apps granted PROGRAMMATIC refresh
     * tokens (a partner feature); self-serve apps get no refresh_token and must
     * re-authorize instead. Returns array or null.
     */
    public static function refreshToken(string $clientId, string $clientSecret, string $refreshToken): ?array
    {
        if ($refreshToken === '') {
            return null;
        }
        try {
            $r = Http::asForm()->acceptJson()->timeout(20)->post(self::TOKEN, [
                'grant_type'    => 'refresh_token',
                'refresh_token' => $refreshToken,
                'client_id'     => $clientId,
                'client_secret' => $clientSecret,
            ]);
            $tok = (string) ($r->json('access_token') ?? '');

            return ($r->successful() && $tok !== '') ? [
                'access_token'  => $tok,
                'expires_in'    => (int) ($r->json('expires_in') ?? 5184000),
                'refresh_token' => (string) ($r->json('refresh_token') ?? $refreshToken),
            ] : null;
        } catch (\Throwable $e) {
            Log::warning('[LINKEDIN] refreshToken failed: ' . $e->getMessage());
            return null;
        }
    }

    /** Fetch the member profile via OpenID userinfo. Returns [sub,name,picture,email] or null. */
    public static function fetchProfile(string $token): ?array
    {
        try {
            $r = Http::withToken($token)->acceptJson()->timeout(20)->get(self::API . '/v2/userinfo');
            return $r->successful() ? (array) $r->json() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * List the Company Pages this member can post for (role ADMINISTRATOR /
     * CONTENT_ADMIN / DIRECT_SPONSORED_CONTENT_POSTER). Needs the
     * r_organization_social scope (Community Management product). Returns
     * [['urn'=>'urn:li:organization:123','name'=>...], ...]. Best-effort.
     */
    public function organizations(): array
    {
        try {
            $r = Http::withHeaders($this->restHeaders())->acceptJson()->timeout(20)
                ->get(self::API . '/v2/organizationAcls', [
                    'q'     => 'roleAssignee',
                    'role'  => 'ADMINISTRATOR',
                    'state' => 'APPROVED',
                ]);
            if (! $r->successful()) {
                return [];
            }
            $out = [];
            foreach ((array) ($r->json('elements') ?? []) as $el) {
                $urn = (string) ($el['organization'] ?? '');
                if ($urn === '') {
                    continue;
                }
                $id   = preg_replace('/\D/', '', $urn);  // urn:li:organization:123 → 123
                $name = $this->orgName($id) ?: $urn;
                $out[] = ['urn' => $urn, 'id' => $id, 'name' => $name];
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Resolve a Company Page's display name. Needs r_organization_social. */
    private function orgName(string $id): ?string
    {
        try {
            $r = Http::withHeaders($this->restHeaders())->acceptJson()->timeout(15)
                ->get(self::API . '/v2/organizations/' . $id, ['projection' => '(id,localizedName)']);
            return $r->successful() ? ((string) ($r->json('localizedName') ?? '') ?: null) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    // ── Publishing (instance) ─────────────────────────────────────────────────

    private function restHeaders(): array
    {
        return [
            'X-Restli-Protocol-Version' => '2.0.0',
            'Authorization'             => 'Bearer ' . $this->token(),
        ];
    }

    /** POST a composed share body to /v2/ugcPosts. Returns ['ok'=>bool,'urn'=>..,'error'=>..]. */
    private function postUgc(array $body): array
    {
        try {
            $r = Http::withHeaders($this->restHeaders())->acceptJson()->timeout(60)
                ->post(self::API . '/v2/ugcPosts', $body);

            if ($r->successful()) {
                // The created post urn comes back in the X-RestLi-Id header.
                $urn = (string) ($r->header('X-RestLi-Id') ?: $r->header('x-restli-id') ?: $r->json('id') ?: '');
                return ['ok' => true, 'urn' => $urn];
            }
            return ['ok' => false, 'error' => (string) ($r->json('message') ?? ('LinkedIn HTTP ' . $r->status()))];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** Assemble a ShareContent body (shared by every post type). */
    private function shareBody(string $text, string $category, array $media, string $visibility): array
    {
        $content = [
            'shareCommentary'    => ['text' => mb_substr($text, 0, 3000)],
            'shareMediaCategory' => $category,
        ];
        if (! empty($media)) {
            $content['media'] = $media;
        }

        return [
            'author'          => $this->authorUrn(),
            'lifecycleState'  => 'PUBLISHED',
            'specificContent' => ['com.linkedin.ugc.ShareContent' => $content],
            'visibility'      => [
                'com.linkedin.ugc.MemberNetworkVisibility' => $visibility === 'CONNECTIONS' ? 'CONNECTIONS' : 'PUBLIC',
            ],
        ];
    }

    /** Text-only share. */
    public function publishText(string $text, string $visibility = 'PUBLIC'): array
    {
        if (trim($text) === '') {
            return ['ok' => false, 'error' => 'empty text'];
        }
        return $this->postUgc($this->shareBody($text, 'NONE', [], $visibility));
    }

    /** URL / article share. */
    public function publishArticle(string $text, string $url, string $title = '', string $desc = '', string $visibility = 'PUBLIC'): array
    {
        if (trim($url) === '') {
            return ['ok' => false, 'error' => 'missing article URL'];
        }
        $media = [array_filter([
            'status'      => 'READY',
            'originalUrl' => $url,
            'title'       => $title !== '' ? ['text' => $title] : null,
            'description' => $desc !== '' ? ['text' => $desc] : null,
        ], fn ($v) => $v !== null)];

        return $this->postUgc($this->shareBody($text, 'ARTICLE', $media, $visibility));
    }

    /** Image or video share. $kind ∈ image|video. $mediaPath = public-disk relative path. */
    public function publishMedia(string $mediaPath, string $kind, string $text = '', string $visibility = 'PUBLIC'): array
    {
        $asset = $this->registerAndUpload($mediaPath, $kind);
        if (! ($asset['ok'] ?? false)) {
            return $asset;
        }
        $media    = [['status' => 'READY', 'media' => $asset['urn']]];
        $category = $kind === 'video' ? 'VIDEO' : 'IMAGE';

        return $this->postUgc($this->shareBody($text, $category, $media, $visibility));
    }

    /**
     * 3-step asset flow: registerUpload → PUT binary → return the asset URN.
     * $kind ∈ image|video. Reads bytes from the public disk (falls back to an
     * absolute path). Returns ['ok'=>bool,'urn'=>..,'error'=>..].
     */
    private function registerAndUpload(string $mediaPath, string $kind): array
    {
        $recipe = $kind === 'video'
            ? 'urn:li:digitalmediaRecipe:feedshare-video'
            : 'urn:li:digitalmediaRecipe:feedshare-image';

        try {
            $reg = Http::withHeaders($this->restHeaders())->acceptJson()->timeout(30)
                ->post(self::API . '/v2/assets?action=registerUpload', [
                    'registerUploadRequest' => [
                        'recipes'              => [$recipe],
                        'owner'                => $this->authorUrn(),
                        'serviceRelationships' => [[
                            'relationshipType' => 'OWNER',
                            'identifier'       => 'urn:li:userGeneratedContent',
                        ]],
                    ],
                ]);

            if (! $reg->successful()) {
                return ['ok' => false, 'error' => (string) ($reg->json('message') ?? 'registerUpload failed')];
            }

            // The upload mechanism key contains dots, so walk the array manually
            // (dot-notation helpers would mis-split it).
            $value = (array) ($reg->json('value') ?? []);
            $mech  = (array) ($value['uploadMechanism'] ?? []);
            $http  = (array) ($mech['com.linkedin.digitalmedia.uploading.MediaUploadHttpRequest'] ?? []);
            $uploadUrl = (string) ($http['uploadUrl'] ?? '');
            $assetUrn  = (string) ($value['asset'] ?? '');

            if ($uploadUrl === '' || $assetUrn === '') {
                return ['ok' => false, 'error' => 'LinkedIn did not return an upload URL'];
            }

            $bytes = $this->readMediaBytes($mediaPath);
            if ($bytes === null) {
                return ['ok' => false, 'error' => 'could not read the media file'];
            }

            $up = Http::withToken($this->token())
                ->withBody($bytes, 'application/octet-stream')
                ->timeout(180)
                ->put($uploadUrl);

            if (! $up->successful()) {
                return ['ok' => false, 'error' => 'media upload failed (HTTP ' . $up->status() . ')'];
            }

            return ['ok' => true, 'urn' => $assetUrn];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    // ── Multi-image (carousel) — newer /rest/posts + /rest/images API ────────

    private function restVersionHeaders(): array
    {
        return [
            'X-Restli-Protocol-Version' => '2.0.0',
            'LinkedIn-Version'          => self::REST_VERSION,
            'Authorization'             => 'Bearer ' . $this->token(),
        ];
    }

    /** POST /rest/images?action=initializeUpload → ['ok','urn','uploadUrl','error']. */
    private function initImageUpload(): array
    {
        try {
            $r = Http::withHeaders($this->restVersionHeaders())->acceptJson()->timeout(30)
                ->post(self::API . '/rest/images?action=initializeUpload', [
                    'initializeUploadRequest' => ['owner' => $this->authorUrn()],
                ]);
            if (! $r->successful()) {
                return ['ok' => false, 'error' => (string) ($r->json('message') ?? 'image init failed')];
            }
            $v = (array) ($r->json('value') ?? []);
            return ['ok' => true, 'urn' => (string) ($v['image'] ?? ''), 'uploadUrl' => (string) ($v['uploadUrl'] ?? '')];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Publish a multi-image (carousel) post. $mediaRefs = 2–20 image paths/URLs.
     * Each image: initializeUpload → PUT binary → image URN; then one
     * POST /rest/posts with content.multiImage.images. Organic-supported.
     */
    public function publishMultiImage(array $mediaRefs, string $text = '', string $visibility = 'PUBLIC'): array
    {
        $mediaRefs = array_values(array_filter(array_map('strval', $mediaRefs)));
        if (count($mediaRefs) < 2) {
            return ['ok' => false, 'error' => 'a carousel needs at least 2 images'];
        }

        $imageUrns = [];
        foreach (array_slice($mediaRefs, 0, 20) as $ref) {
            $init = $this->initImageUpload();
            if (! ($init['ok'] ?? false)) {
                return $init;
            }
            $bytes = $this->readMediaBytes($ref);
            if ($bytes === null) {
                return ['ok' => false, 'error' => 'could not read a carousel image'];
            }
            try {
                $up = Http::withToken($this->token())->withBody($bytes, 'application/octet-stream')->timeout(120)->put($init['uploadUrl']);
            } catch (\Throwable $e) {
                return ['ok' => false, 'error' => $e->getMessage()];
            }
            if (! $up->successful()) {
                return ['ok' => false, 'error' => 'carousel image upload failed (HTTP ' . $up->status() . ')'];
            }
            if (($init['urn'] ?? '') !== '') {
                $imageUrns[] = $init['urn'];
            }
        }
        if (count($imageUrns) < 2) {
            return ['ok' => false, 'error' => 'carousel upload produced too few images'];
        }

        $body = [
            'author'       => $this->authorUrn(),
            'commentary'   => mb_substr($text, 0, 3000),
            'visibility'   => $visibility === 'CONNECTIONS' ? 'CONNECTIONS' : 'PUBLIC',
            'distribution' => ['feedDistribution' => 'MAIN_FEED', 'targetEntities' => [], 'thirdPartyDistributionChannels' => []],
            'content'      => ['multiImage' => ['images' => array_map(fn ($u) => ['id' => $u], $imageUrns)]],
            'lifecycleState'            => 'PUBLISHED',
            'isReshareDisabledByAuthor' => false,
        ];

        try {
            $r = Http::withHeaders($this->restVersionHeaders())->acceptJson()->timeout(60)
                ->post(self::API . '/rest/posts', $body);
            if ($r->successful()) {
                $urn = (string) ($r->header('x-restli-id') ?: $r->header('X-RestLi-Id') ?: '');
                return ['ok' => true, 'urn' => $urn];
            }
            return ['ok' => false, 'error' => (string) ($r->json('message') ?? ('LinkedIn HTTP ' . $r->status()))];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    // ── Comments (Social Actions API — Community Management) ──────────────────

    /** GET /v2/socialActions/{urn}/comments — top-level comments on one of our posts. */
    public function getComments(string $objectUrn): array
    {
        try {
            $r = Http::withHeaders($this->restHeaders())->acceptJson()->timeout(20)
                ->get(self::API . '/v2/socialActions/' . rawurlencode($objectUrn) . '/comments', ['count' => 50]);
            return $r->successful() ? (array) ($r->json('elements') ?? []) : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** POST /v2/socialActions/{urn}/comments — reply with a comment. Returns ['ok','urn','error']. */
    public function replyToComment(string $objectUrn, string $text): array
    {
        try {
            $r = Http::withHeaders($this->restHeaders())->acceptJson()->timeout(30)
                ->post(self::API . '/v2/socialActions/' . rawurlencode($objectUrn) . '/comments', [
                    'actor'   => $this->authorUrn(),
                    'message' => ['text' => mb_substr($text, 0, 1250)],
                ]);
            if ($r->successful()) {
                return ['ok' => true, 'urn' => (string) ($r->json('$URN') ?? $r->json('id') ?? '')];
            }
            return ['ok' => false, 'error' => (string) ($r->json('message') ?? ('LinkedIn HTTP ' . $r->status()))];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Read the composed media bytes. Accepts a public-disk relative path (the
     * channel composer), an absolute local path, or an http(s) URL (the unified
     * social calendar stores media_url).
     */
    private function readMediaBytes(string $mediaRef): ?string
    {
        if ($mediaRef === '') {
            return null;
        }
        try {
            if (str_starts_with($mediaRef, 'http://') || str_starts_with($mediaRef, 'https://')) {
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
