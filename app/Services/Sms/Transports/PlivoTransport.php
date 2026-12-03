<?php

namespace App\Services\Sms\Transports;

use App\Services\Sms\Contracts\SmsTransport;
use App\Services\Sms\SmsSegments;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Plivo SMS Transport.
 *
 * Official Endpoint: POST https://api.plivo.com/v1/Account/{auth_id}/Message/
 * Authentication: HTTP Basic Auth (auth_id:auth_token)
 * Account verify: GET https://api.plivo.com/v1/Account/{auth_id}/
 */
class PlivoTransport implements SmsTransport
{
    private const BASE = 'https://api.plivo.com/v1/Account';
    private const TIMEOUT = 20;

    public function __construct(private SmsSender $sender)
    {
    }

    public function provider(): string
    {
        return 'plivo';
    }

    public function send(string $to, string $body): array
    {
        $authId = trim($this->sender->account_sid ?: ($this->sender->config?->creds()['auth_id'] ?? ''));
        $authToken = trim($this->sender->auth_token ?: ($this->sender->config?->creds()['auth_token'] ?? ''));

        if ($authId === '' || $authToken === '') {
            return ['ok' => false, 'error' => 'This Plivo SMS number has no credentials configured.'];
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
            'src'  => $from,
            'dst'  => $toE164,
            'text' => $body,
        ];

        // Status Callback URL
        $base = rtrim((string) config('app.url'), '/');
        if ($base !== '') {
            $payload['url'] = preg_replace('#^http://#i', 'https://', $base) . '/api/sms/status';
        }

        try {
            $res = Http::withBasicAuth($authId, $authToken)
                ->asJson()
                ->timeout(self::TIMEOUT)
                ->post(self::BASE . "/{$authId}/Message/", $payload);
        } catch (\Throwable $e) {
            Log::warning('[SMS/Plivo] send threw: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Could not connect to Plivo API: ' . $e->getMessage()];
        }

        $json = (array) $res->json();

        if ($res->successful()) {
            $messageUuids = (array) ($json['message_uuid'] ?? []);
            $messageId = (string) ($messageUuids[0] ?? ($json['message_uuid'] ?? ''));

            return [
                'ok'         => true,
                'message_id' => $messageId,
                'segments'   => SmsSegments::measure($body)['segments'],
            ];
        }

        $badCreds = in_array($res->status(), [401, 403], true);
        $errorMsg = (string) ($json['error'] ?? ($json['message'] ?? 'HTTP ' . $res->status()));

        return [
            'ok'              => false,
            'code'            => $res->status(),
            'bad_credentials' => $badCreds,
            'error'           => 'Plivo error: ' . $errorMsg,
        ];
    }

    /**
     * Verify Plivo credentials via Account detail API.
     *
     * @return array{ok:bool, error?:string}
     */
    public static function verify(string $authId, string $authToken): array
    {
        $authId = trim($authId);
        $authToken = trim($authToken);

        if ($authId === '' || $authToken === '') {
            return ['ok' => false, 'error' => 'Plivo Auth ID and Auth Token are required.'];
        }

        try {
            $res = Http::withBasicAuth($authId, $authToken)
                ->timeout(10)
                ->get(self::BASE . "/{$authId}/");

            if ($res->successful()) {
                return ['ok' => true];
            }

            if (in_array($res->status(), [401, 403], true)) {
                return ['ok' => false, 'error' => 'Invalid Plivo Auth ID or Auth Token.'];
            }

            return ['ok' => false, 'error' => 'Plivo verification failed (HTTP ' . $res->status() . ').'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Could not reach Plivo: ' . $e->getMessage()];
        }
    }
}
