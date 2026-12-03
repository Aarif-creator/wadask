<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * Verifies a purchase code against the configured licence endpoint.
 */
final class Licence
{
    private const DEFAULT_VERIFY_URL = 'https://codemeonline.in/api/verify';

    /**
     * Verify a purchase code + site domain against the remote licence server.
     *
     * @return array{ok: bool, message: string, detail?: string}
     */
    public static function verify(string $code, ?string $domain = null): array
    {
        $code = trim($code);
        if ($code === '') {
            return ['ok' => false, 'message' => 'Please enter your purchase code.'];
        }

        $host = trim((string) ($domain ?? ''));
        if ($host === '' && app()->runningInConsole() === false) {
            $host = (string) request()->getHost();
        }
        if ($host === '') {
            $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        }

        $url = (string) config('license.verify_url', self::DEFAULT_VERIFY_URL);

        try {
            $res = Http::acceptJson()
                ->timeout(15)
                ->post($url, [
                    'code'   => $code,
                    'domain' => $host,
                ]);
        } catch (\Throwable $e) {
            return [
                'ok'      => false,
                'message' => 'Could not reach the licence server to verify the code. Check internet access and try again.',
                'detail'  => $e->getMessage(),
            ];
        }

        $json = $res->json();
        if (! is_array($json)) {
            return [
                'ok'      => false,
                'message' => 'Licence server returned an invalid response (HTTP ' . $res->status() . ').',
                'detail'  => mb_substr($res->body(), 0, 300),
            ];
        }

        $ok = (bool) ($json['ok'] ?? false);
        if (! $res->successful() || ! $ok) {
            return [
                'ok'      => false,
                'message' => (string) ($json['message'] ?? 'Invalid purchase code.'),
                'detail'  => 'http ' . $res->status(),
            ];
        }

        return [
            'ok'      => true,
            'message' => (string) ($json['message'] ?? 'Purchase verified.'),
        ];
    }
}
