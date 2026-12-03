<?php

namespace App\Services\Shipping;

/**
 * Shared base for shipping drivers — carrier-slug normalisation and a
 * best-effort carrier deep-link resolver used as the generic fallback URL.
 * Kept SDK-free (built-in Http only), same convention as the payment drivers.
 */
abstract class AbstractShippingDriver implements ShippingTrackingDriver
{
    protected const HTTP_TIMEOUT_SECONDS = 20;

    /**
     * Known carrier tracking deep links. `{n}` is replaced with the (URL-safe)
     * tracking number. Keyed by the normalised carrier slug. Anything not here
     * falls back to a search URL so the buyer still gets a working link.
     */
    protected const CARRIER_LINKS = [
        'fedex'      => 'https://www.fedex.com/fedextrack/?trknbr={n}',
        'ups'        => 'https://www.ups.com/track?tracknum={n}',
        'usps'       => 'https://tools.usps.com/go/TrackConfirmAction?tLabels={n}',
        'dhl'        => 'https://www.dhl.com/en/express/tracking.html?AWB={n}',
        'aramex'     => 'https://www.aramex.com/track/results?ShipmentNumber={n}',
        'bluedart'   => 'https://www.bluedart.com/tracking?trackFor=0&trackNo={n}',
        'delhivery'  => 'https://www.delhivery.com/track/package/{n}',
        'dtdc'       => 'https://www.dtdc.in/tracking/tracking_results.asp?strCnno={n}',
        'indiapost'  => 'https://www.indiapost.gov.in/_layouts/15/dop.portal.tracking/trackconsignment.aspx',
        'royalmail'  => 'https://www.royalmail.com/track-your-item#/tracking-results/{n}',
        'canadapost' => 'https://www.canadapost-postescanada.ca/track-reperage/en#/search?searchFor={n}',
    ];

    /** Lower-case, strip anything but a-z0-9 and dashes/underscores → a stable slug. */
    public static function carrierSlug(string $carrier): string
    {
        $slug = strtolower(trim($carrier));
        $slug = preg_replace('/[^a-z0-9]+/', '', $slug) ?? '';
        return $slug;
    }

    /**
     * A working buyer-facing link for a carrier we know, else a search URL.
     * Never returns an empty string — the buyer always gets something clickable.
     */
    public static function carrierDeepLink(string $carrier, string $number): string
    {
        $slug = self::carrierSlug($carrier);
        $num  = rawurlencode(trim($number));
        if ($num !== '' && isset(self::CARRIER_LINKS[$slug])) {
            return str_replace('{n}', $num, self::CARRIER_LINKS[$slug]);
        }
        $q = trim($carrier . ' tracking ' . $number);
        return 'https://www.google.com/search?q=' . rawurlencode($q);
    }

    public function trackingUrl(string $carrier, string $number): string
    {
        return self::carrierDeepLink($carrier, $number);
    }
}
