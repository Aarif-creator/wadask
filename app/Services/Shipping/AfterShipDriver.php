<?php

namespace App\Services\Shipping;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * AfterShip tracking driver (REST v4, SDK-free).
 *
 *   POST /v4/trackings                          → register a tracking
 *   GET  /v4/trackings/{slug}/{tracking_number} → poll current state
 *
 * Auth: the merchant/admin's AfterShip API key (SystemSetting
 * `shipping.aftership_api_key`), sent as the `aftership-api-key` header. All
 * calls are soft-fail — a network/API error returns ok=false, never throws.
 *
 * AfterShip reports a coarse "tag" per tracking; normalizeTag() maps AfterShip's
 * ~10 tags onto our 6-state vocabulary (see ShippingTrackingDriver::STATUSES).
 */
class AfterShipDriver extends AbstractShippingDriver
{
    private const BASE = 'https://api.aftership.com/v4';

    public function __construct(
        private readonly string $apiKey,
        private readonly string $webhookSecret = '',
    ) {}

    public function slug(): string
    {
        return 'aftership';
    }

    /**
     * AfterShip tag → our normalized status. AfterShip tags (v4):
     *   Pending, InfoReceived, InTransit, OutForDelivery, AttemptFail,
     *   Delivered, AvailableForPickup, Exception, Expired, FailedAttempt.
     * Pure function — no I/O — so it's unit-testable with sample tags.
     */
    public static function normalizeTag(?string $tag): string
    {
        $t = strtolower(trim((string) $tag));
        // Strip separators so 'OutForDelivery', 'out_for_delivery', 'Out For
        // Delivery' all collapse to the same key.
        $t = preg_replace('/[^a-z]+/', '', $t) ?? '';

        return match ($t) {
            'pending'            => 'pending',
            'inforeceived'       => 'pending',
            'intransit'          => 'in_transit',
            'outfordelivery'     => 'out_for_delivery',
            'availableforpickup' => 'out_for_delivery',
            'delivered'          => 'delivered',
            'attemptfail'        => 'exception',
            'failedattempt'      => 'exception',
            'exception'          => 'exception',
            'expired'            => 'failed',
            'undelivered'        => 'failed',
            default              => 'pending',   // unknown/empty → safe default
        };
    }

    public function createTracking(string $carrier, string $number): array
    {
        $slug   = self::carrierSlug($carrier);
        $number = trim($number);
        if ($this->apiKey === '' || $number === '') {
            return ['ok' => false, 'tracking_url' => $this->trackingUrl($carrier, $number), 'status' => null, 'reason' => 'not_configured'];
        }

        try {
            $r = Http::timeout(self::HTTP_TIMEOUT_SECONDS)
                ->withHeaders(['aftership-api-key' => $this->apiKey, 'Content-Type' => 'application/json'])
                ->post(self::BASE . '/trackings', [
                    'tracking' => array_filter([
                        'slug'            => $slug !== '' ? $slug : null,
                        'tracking_number' => $number,
                    ]),
                ]);

            // 201 created OR 4003/409 "already exists" both mean the tracking is
            // now registered — treat as success and keep the deep link.
            $body = $r->json() ?: [];
            $metaCode = (int) data_get($body, 'meta.code', $r->status());
            $ok = $r->successful() || in_array($metaCode, [4003, 4013], true);

            $tag = data_get($body, 'data.tracking.tag');
            return [
                'ok'           => $ok,
                'tracking_url' => $this->trackingUrl($carrier, $number),
                'status'       => $tag ? self::normalizeTag($tag) : null,
                'reason'       => $ok ? null : (string) data_get($body, 'meta.message', 'http_' . $r->status()),
            ];
        } catch (\Throwable $e) {
            Log::warning('[SHIP] aftership createTracking failed: ' . $e->getMessage());
            return ['ok' => false, 'tracking_url' => $this->trackingUrl($carrier, $number), 'status' => null, 'reason' => $e->getMessage()];
        }
    }

    public function getStatus(string $carrier, string $number): array
    {
        $slug   = self::carrierSlug($carrier);
        $number = trim($number);
        if ($this->apiKey === '' || $slug === '' || $number === '') {
            return ['ok' => false, 'status' => 'pending', 'raw' => null, 'reason' => 'not_configured'];
        }

        try {
            $r = Http::timeout(self::HTTP_TIMEOUT_SECONDS)
                ->withHeaders(['aftership-api-key' => $this->apiKey])
                ->get(self::BASE . '/trackings/' . rawurlencode($slug) . '/' . rawurlencode($number));

            $tag = data_get($r->json(), 'data.tracking.tag');
            return [
                'ok'     => $r->successful(),
                'status' => self::normalizeTag($tag),
                'raw'    => $tag ? (string) $tag : null,
                'reason' => $r->successful() ? null : 'http_' . $r->status(),
            ];
        } catch (\Throwable $e) {
            Log::warning('[SHIP] aftership getStatus failed: ' . $e->getMessage());
            return ['ok' => false, 'status' => 'pending', 'raw' => null, 'reason' => $e->getMessage()];
        }
    }

    /** AfterShip's public tracking page — works for any registered tracking. */
    public function trackingUrl(string $carrier, string $number): string
    {
        $slug   = self::carrierSlug($carrier);
        $number = trim($number);
        if ($slug !== '' && $number !== '') {
            return 'https://track.aftership.com/' . rawurlencode($slug) . '/' . rawurlencode($number);
        }
        // No carrier slug — fall back to a known carrier deep link / search.
        return parent::trackingUrl($carrier, $number);
    }

    /**
     * Verify an AfterShip webhook. AfterShip signs the raw request body with
     * HMAC-SHA256 (base64) using the webhook secret, in the
     * `aftership-hmac-sha256` header. When no secret is configured we accept
     * (dev/sandbox) — the tracking-number → order lookup is the second layer.
     */
    public function verifyWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        if ($this->webhookSecret === '') {
            return true; // no secret set — soft accept
        }
        if (!is_string($signatureHeader) || $signatureHeader === '') {
            return false;
        }
        $expected = base64_encode(hash_hmac('sha256', $rawBody, $this->webhookSecret, true));
        return hash_equals($expected, trim($signatureHeader));
    }

    /**
     * Pull the normalized status + tracking number out of an AfterShip webhook
     * payload. Shape: { msg: { tag, tracking_number, slug, ... } }.
     *   @return array{tracking_number:?string, slug:?string, status:string, raw:?string}
     */
    public function parseWebhook(array $payload): array
    {
        $msg = data_get($payload, 'msg', $payload);
        $tag = data_get($msg, 'tag');
        return [
            'tracking_number' => data_get($msg, 'tracking_number'),
            'slug'            => data_get($msg, 'slug'),
            'status'          => self::normalizeTag($tag),
            'raw'             => $tag ? (string) $tag : null,
        ];
    }
}
