<?php

namespace App\Services\Sms\Transports;

use App\Services\Sms\Contracts\SmsTransport;
use App\Services\Sms\SmsSegments;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * MessageBird (Bird) SMS Transport.
 *
 * Official Endpoint: POST https://rest.messagebird.com/messages
 * Authentication: Authorization: AccessKey <api_key>
 * Account verify: GET https://rest.messagebird.com/balance
 */
class MessageBirdTransport implements SmsTransport
{
    private const BASE = 'https://rest.messagebird.com';
    private const TIMEOUT = 20;

    public function __construct(private SmsSender $sender)
    {
    }

    public function provider(): string
    {
        return 'messagebird';
    }

    public function send(string $to, string $body): array
    {
        $apiKey = trim($this->sender->auth_token ?: ($this->sender->account_sid ?: ($this->sender->config?->creds()['api_key'] ?? '')));

        if ($apiKey === '') {
            return ['ok' => false, 'error' => 'This MessageBird SMS sender has no API key configured.'];
        }

        $toDigits = preg_replace('/\D+/', '', $to);
        if ($toDigits === '') {
            return ['ok' => false, 'error' => 'Recipient phone number could not be resolved.'];
        }

        $body = trim($body);
        if ($body === '') {
            return ['ok' => false, 'error' => 'Cannot send an empty SMS message.'];
        }

        $originator = $this->sender->isAlphanumeric()
            ? trim($this->sender->from_number)
            : preg_replace('/\D+/', '', $this->sender->from_number);

        $payload = [
            'originator' => $originator,
            'recipients' => [$toDigits],
            'body'       => $body,
        ];

        // Delivery Status Report Callback URL
        $base = rtrim((string) config('app.url'), '/');
        if ($base !== '') {
            $payload['reportUrl'] = preg_replace('#^http://#i', 'https://', $base) . '/api/sms/status';
        }

        try {
            $res = Http::withHeaders([
                'Authorization' => 'AccessKey ' . $apiKey,
                'Accept'        => 'application/json',
            ])->asJson()->timeout(self::TIMEOUT)->post(self::BASE . '/messages', $payload);
        } catch (\Throwable $e) {
            Log::warning('[SMS/MessageBird] send threw: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Could not connect to MessageBird API: ' . $e->getMessage()];
        }

        $json = (array) $res->json();

        if ($res->successful()) {
            return [
                'ok'         => true,
                'message_id' => (string) ($json['id'] ?? ''),
                'segments'   => (int) ($json['totalCount'] ?? SmsSegments::measure($body)['segments']),
            ];
        }

        $badCreds = in_array($res->status(), [401, 403], true);
        $errors = (array) ($json['errors'] ?? []);
        $errorMsg = ! empty($errors[0]['description']) ? $errors[0]['description'] : 'HTTP ' . $res->status();

        return [
            'ok'              => false,
            'code'            => $res->status(),
            'bad_credentials' => $badCreds,
            'error'           => 'MessageBird error: ' . $errorMsg,
        ];
    }

    /**
     * Verify MessageBird credentials via Balance endpoint.
     *
     * @return array{ok:bool, error?:string}
     */
    public static function verify(string $apiKey): array
    {
        $apiKey = trim($apiKey);

        if ($apiKey === '') {
            return ['ok' => false, 'error' => 'MessageBird Access Key is required.'];
        }

        try {
            $res = Http::withHeaders([
                'Authorization' => 'AccessKey ' . $apiKey,
                'Accept'        => 'application/json',
            ])->timeout(10)->get(self::BASE . '/balance');

            if ($res->successful()) {
                return ['ok' => true];
            }

            if (in_array($res->status(), [401, 403], true)) {
                return ['ok' => false, 'error' => 'Invalid MessageBird Access Key.'];
            }

            return ['ok' => false, 'error' => 'MessageBird verification failed (HTTP ' . $res->status() . ').'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Could not reach MessageBird: ' . $e->getMessage()];
        }
    }
}
