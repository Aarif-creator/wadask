<?php

namespace App\Services\Shipping;

/**
 * Courier / shipment-tracking driver contract (build 2.7).
 *
 * Mirrors the Payment driver subsystem's shape: a small strategy interface a
 * ShippingManager resolves by configured slug (AfterShip first; a NULL driver
 * when no API key is set). Adding another courier aggregator later is a matter
 * of one more class implementing this interface + a line in the manager's map.
 *
 * Every method is SOFT-FAIL: an external outage must never break the operator's
 * "mark shipped" save or the inbound webhook — implementations swallow HTTP
 * errors and return a best-effort result instead of throwing.
 */
interface ShippingTrackingDriver
{
    /**
     * The small NORMALIZED status vocabulary every driver maps its carrier's
     * native states into. The WaOrder + webhook only ever see these.
     */
    public const STATUSES = [
        'pending',          // created / info received, not yet moving
        'in_transit',       // picked up, on its way
        'out_for_delivery', // on the delivery vehicle / ready for pickup
        'delivered',        // handed to the recipient
        'exception',        // failed attempt / held / address issue — recoverable
        'failed',           // expired / undeliverable — terminal, not delivered
    ];

    /** Registry slug, e.g. 'aftership' or 'null'. */
    public function slug(): string;

    /**
     * Register the tracking with the aggregator so it starts polling the carrier
     * and will fire webhooks. Idempotent where the API allows it. Returns:
     *   ['ok' => bool, 'tracking_url' => string, 'status' => <normalized>|null, 'reason' => ?string]
     * The NULL driver simply echoes a generic tracking URL with ok=true.
     */
    public function createTracking(string $carrier, string $number): array;

    /**
     * Fetch the current tracking state. Returns:
     *   ['ok' => bool, 'status' => <normalized>, 'raw' => ?string, 'reason' => ?string]
     * `status` always one of self::STATUSES ('pending' when unknown/unavailable).
     */
    public function getStatus(string $carrier, string $number): array;

    /** Buyer-facing deep link for this shipment (driver page or carrier site). */
    public function trackingUrl(string $carrier, string $number): string;
}
