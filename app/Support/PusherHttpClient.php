<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * A tiny, dependency-free Pusher REST client.
 *
 * Pusher's server side is just a signed HTTP POST, so we reimplement exactly the
 * "trigger an event" call with the framework's HTTP client + hash_hmac — the same
 * approach as App\Broadcasting\PusherHttpBroadcaster, lifted here so BOTH the
 * broadcaster (per-workspace routing) and the workspace "Test" button can reuse
 * it. Needs NO pusher/pusher-php-server package, so it works on any shared host
 * where the updater never ran composer install.
 *
 * Because the protocol is identical, the SAME call works against Pusher Cloud,
 * a self-hosted soketi, or Laravel Reverb — only the host/scheme/port differ.
 *
 * $creds = ['app_id','key','secret','host','scheme','port'].
 */
class PusherHttpClient
{
    /**
     * Fire an event at one or more channels. Returns a result array:
     *   ['ok' => bool, 'status' => int, 'body' => string, 'error' => ?string]
     * Never throws — a failed real-time push must never break the caller.
     */
    public static function trigger(array $creds, array $channels, string $event, array $payload = [], ?string $socketId = null): array
    {
        $key    = (string) ($creds['key'] ?? '');
        $secret = (string) ($creds['secret'] ?? '');
        $appId  = (string) ($creds['app_id'] ?? '');
        $scheme = (string) ($creds['scheme'] ?? 'https');
        $host   = (string) ($creds['host'] ?? '');
        $port   = (int) ($creds['port'] ?? ($scheme === 'https' ? 443 : 80));

        if ($key === '' || $secret === '' || $appId === '' || $host === '') {
            return ['ok' => false, 'status' => 0, 'body' => '', 'error' => 'not_configured'];
        }

        $body = [
            'name'     => $event,
            'channels' => array_values($channels),
            'data'     => json_encode($payload),
        ];
        if ($socketId !== null && $socketId !== '') {
            $body['socket_id'] = $socketId;
        }

        $bodyJson = json_encode($body);
        $path     = '/apps/' . $appId . '/events';

        $params = [
            'auth_key'       => $key,
            'auth_timestamp' => (string) now()->timestamp,
            'auth_version'   => '1.0',
            'body_md5'       => md5($bodyJson),
        ];
        ksort($params);
        $query = http_build_query($params);

        $toSign    = 'POST' . "\n" . $path . "\n" . $query;
        $signature = hash_hmac('sha256', $toSign, $secret);

        $url = $scheme . '://' . $host . ':' . $port . $path
             . '?' . $query . '&auth_signature=' . $signature;

        try {
            $resp = Http::withHeaders(['Content-Type' => 'application/json'])
                ->timeout(8)
                ->withBody($bodyJson, 'application/json')
                ->post($url);

            return [
                'ok'     => $resp->successful(),
                'status' => $resp->status(),
                'body'   => mb_substr($resp->body(), 0, 300),
                'error'  => $resp->successful() ? null : ('http_' . $resp->status()),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'status' => 0, 'body' => '', 'error' => $e->getMessage()];
        }
    }
}
