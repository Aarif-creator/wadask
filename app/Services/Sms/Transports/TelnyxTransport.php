<?php

namespace App\Services\Sms\Transports;

use App\Services\Sms\Contracts\SmsTransport;
use App\Services\Sms\SmsSegments;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Telnyx SMS Transport.
 *
 * Official Endpoint: POST https://api.telnyx.com/v2/messages
 * Authentication: Authorization: Bearer <api_key>
 * Account verify: GET https://api.telnyx.com/v2/balance
 */
class TelnyxTransport implements SmsTransport
{
    private const BASE = 'https://api.telnyx.com/v2';
    private const TIMEOUT = 20;

    public function __construct(private SmsSender $sender)
    {
    }

    public function provider(): string
    {
        return 'telnyx';
    }

    public function send(string $to, string $body): array
    {
        $apiKey = trim($this->sender->auth_token ?: ($this->sender->account_sid ?: ($this->sender->config?->creds()['api_key'] ?? '')));

        if ($apiKey === '') {
            return ['ok' => false, 'error' => 'This Telnyx SMS sender has no API key configured.'];
        }

        $toE164 = TwilioTransport::e164($to);
        if ($toE164 === '') {
            return ['ok' => false, 'error' => 'Recipient phone number could not be resolved as E.164.'];
        }

        $body = trim($body);
        if ($body === '') {
            return ['ok' => false, 'error' => 'Cannot send an empty SMS message.'];
        }

        $from = $this->sender->isAlphanumeric()
            ? trim($this->sender->from_number)
            : TwilioTransport::e164($this->sender->from_number);

        $payload = [
            'from' => $from,
            'to'   => $toE164,
            'text' => $body,
        ];

        // Status Callback URL
        $base = rtrim((string) config('app.url'), '/');
        if ($base !== '') {
            $payload['webhook_url'] = preg_replace('#^http://#i', 'https://', $base) . '/api/sms/status';
        }

        try {
            $res = Http::withToken($apiKey)
                ->asJson()
                ->timeout(self::TIMEOUT)
                ->post(self::BASE . '/messages', $payload);
        } catch (\Throwable $e) {
            Log::warning('[SMS/Telnyx] send threw: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Could not connect to Telnyx API: ' . $e->getMessage()];
        }

        $json = (array) $res->json();

        if ($res->successful()) {
            $data = (array) ($json['data'] ?? []);
            return [
                'ok'         => true,
                'message_id' => (string) ($data['id'] ?? ''),
                'segments'   => (int) ($data['parts'] ?? SmsSegments::measure($body)['segments']),
            ];
        }

        $badCreds = in_array($res->status(), [401, 403], true);
        $errors = (array) ($json['errors'] ?? []);
        $errorMsg = ! empty($errors[0]['detail']) ? $errors[0]['detail'] : ($errors[0]['title'] ?? 'HTTP ' . $res->status());

        return [
            'ok'              => false,
            'code'            => $res->status(),
            'bad_credentials' => $badCreds,
            'error'           => 'Telnyx error: ' . $errorMsg,
        ];
    }

    /**
     * Verify Telnyx credentials via balance endpoint.
     *
     * @return array{ok:bool, error?:string}
     */
    public static function verify(string $apiKey): array
    {
        $apiKey = trim($apiKey);

        if ($apiKey === '') {
            return ['ok' => false, 'error' => 'Telnyx API Key is required.'];
        }

        try {
            $res = Http::withToken($apiKey)->timeout(10)->get(self::BASE . '/balance');

            if ($res->successful()) {
                return ['ok' => true];
            }

            if (in_array($res->status(), [401, 403], true)) {
                return ['ok' => false, 'error' => 'Invalid Telnyx API Key.'];
            }

            return ['ok' => false, 'error' => 'Telnyx verification failed (HTTP ' . $res->status() . ').'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Could not reach Telnyx: ' . $e->getMessage()];
        }
    }
}
