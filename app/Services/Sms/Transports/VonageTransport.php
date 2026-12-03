<?php

namespace App\Services\Sms\Transports;

use App\Services\Sms\Contracts\SmsTransport;
use App\Services\Sms\SmsSegments;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Vonage (formerly Nexmo) SMS Transport.
 *
 * Official Endpoint: POST https://rest.nexmo.com/sms/json
 * Authentication: api_key + api_secret
 * Account verify: GET https://rest.nexmo.com/account/get-balance
 */
class VonageTransport implements SmsTransport
{
    private const BASE = 'https://rest.nexmo.com';
    private const TIMEOUT = 20;

    public function __construct(private SmsSender $sender)
    {
    }

    public function provider(): string
    {
        return 'vonage';
    }

    public function send(string $to, string $body): array
    {
        $apiKey = trim($this->sender->account_sid ?: ($this->sender->config?->creds()['api_key'] ?? ''));
        $apiSecret = trim($this->sender->auth_token ?: ($this->sender->config?->creds()['api_secret'] ?? ''));

        if ($apiKey === '' || $apiSecret === '') {
            return ['ok' => false, 'error' => 'This Vonage SMS number has no credentials configured.'];
        }

        $toDigits = preg_replace('/\D+/', '', $to);
        if ($toDigits === '') {
            return ['ok' => false, 'error' => 'Recipient phone number could not be resolved.'];
        }

        $body = trim($body);
        if ($body === '') {
            return ['ok' => false, 'error' => 'Cannot send an empty SMS message.'];
        }

        // From: Alphanumeric sender ID or E.164 digits without '+'
        $from = $this->sender->isAlphanumeric()
            ? trim($this->sender->from_number)
            : preg_replace('/\D+/', '', $this->sender->from_number);

        $payload = [
            'api_key'    => $apiKey,
            'api_secret' => $apiSecret,
            'from'       => $from,
            'to'         => $toDigits,
            'text'       => $body,
        ];

        // Delivery Receipt Webhook URL callback
        $base = rtrim((string) config('app.url'), '/');
        if ($base !== '') {
            $payload['callback'] = preg_replace('#^http://#i', 'https://', $base) . '/api/sms/status';
        }

        try {
            $res = Http::asJson()->timeout(self::TIMEOUT)->post(self::BASE . '/sms/json', $payload);
        } catch (\Throwable $e) {
            Log::warning('[SMS/Vonage] send threw: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Could not connect to Vonage API: ' . $e->getMessage()];
        }

        $json = (array) $res->json();
        $firstMsg = $json['messages'][0] ?? null;

        if ($res->successful() && is_array($firstMsg)) {
            $status = (string) ($firstMsg['status'] ?? '-1');
            if ($status === '0') {
                return [
                    'ok'         => true,
                    'message_id' => (string) ($firstMsg['message-id'] ?? ''),
                    'segments'   => SmsSegments::measure($body)['segments'],
                ];
            }

            $errorText = (string) ($firstMsg['error-text'] ?? 'Vonage status code ' . $status);
            $badCreds = in_array($status, ['4', '7'], true); // 4 = Bad Credentials, 7 = Number Barred

            return [
                'ok'              => false,
                'code'            => $status,
                'bad_credentials' => $badCreds,
                'error'           => 'Vonage error: ' . $errorText,
            ];
        }

        return [
            'ok'              => false,
            'bad_credentials' => in_array($res->status(), [401, 403], true),
            'error'           => 'Vonage HTTP ' . $res->status() . ': ' . ($json['error-text'] ?? $res->body()),
        ];
    }

    /**
     * Verify credentials by fetching balance.
     *
     * @return array{ok:bool, error?:string}
     */
    public static function verify(string $apiKey, string $apiSecret): array
    {
        $apiKey = trim($apiKey);
        $apiSecret = trim($apiSecret);

        if ($apiKey === '' || $apiSecret === '') {
            return ['ok' => false, 'error' => 'Vonage API Key and API Secret are required.'];
        }

        try {
            $res = Http::timeout(10)->get(self::BASE . '/account/get-balance', [
                'api_key'    => $apiKey,
                'api_secret' => $apiSecret,
            ]);

            if ($res->successful()) {
                return ['ok' => true];
            }

            if (in_array($res->status(), [401, 403], true)) {
                return ['ok' => false, 'error' => 'Invalid Vonage API Key or API Secret.'];
            }

            return ['ok' => false, 'error' => 'Vonage verification failed (HTTP ' . $res->status() . ').'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Could not reach Vonage: ' . $e->getMessage()];
        }
    }
}
