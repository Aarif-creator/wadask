<?php

namespace App\Support;

/**
 * Shared SSRF guard for outbound HTTP requests (webhooks, flow HTTP nodes, etc.).
 * Blocks loopback, private RFC1918, link-local (169.254.169.254), and reserved ranges.
 */
final class UrlSafety
{
    public static function isPublicHttpUrl(string $url): bool
    {
        $parts  = parse_url(trim($url));
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host   = (string) ($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        // Strip IPv6 brackets if present
        $hostClean = trim($host, '[]');
        $ips       = [];

        if (filter_var($hostClean, FILTER_VALIDATE_IP)) {
            $ips = [$hostClean];
        } else {
            $records = @dns_get_record($hostClean, DNS_A + DNS_AAAA) ?: [];
            foreach ($records as $r) {
                if (! empty($r['ip'])) {
                    $ips[] = $r['ip'];
                }
                if (! empty($r['ipv6'])) {
                    $ips[] = $r['ipv6'];
                }
            }
            if ($ips === []) {
                $resolved = @gethostbyname($hostClean);
                if ($resolved && $resolved !== $hostClean) {
                    $ips[] = $resolved;
                }
            }
        }

        if ($ips === []) {
            return false;
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }
}
