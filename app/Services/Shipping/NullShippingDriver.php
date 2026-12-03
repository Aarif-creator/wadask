<?php

namespace App\Services\Shipping;

/**
 * The no-API-key fallback. It makes NO external calls — it just stores the
 * tracking number the operator typed and hands back a generic carrier deep
 * link so the buyer still gets a working "track your parcel" link. Status is
 * whatever the operator sets manually (always reported 'pending' here since we
 * can't poll). Chosen by ShippingManager whenever no AfterShip key is set, so a
 * fresh install has courier capture the moment it ships — zero configuration.
 */
class NullShippingDriver extends AbstractShippingDriver
{
    public function slug(): string
    {
        return 'null';
    }

    public function createTracking(string $carrier, string $number): array
    {
        return [
            'ok'           => true,
            'tracking_url' => $this->trackingUrl($carrier, $number),
            'status'       => null,   // nothing to poll — operator drives status
            'reason'       => null,
        ];
    }

    public function getStatus(string $carrier, string $number): array
    {
        return ['ok' => false, 'status' => 'pending', 'raw' => null, 'reason' => 'no_tracking_provider'];
    }
}
