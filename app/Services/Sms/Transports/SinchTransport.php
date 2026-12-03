<?php

namespace App\Services\Sms\Transports;

use App\Services\Sms\Contracts\SmsTransport;
use App\Services\Sms\SmsSegments;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sinch SMS Transport.
 *
 * Official Endpoint: POST https://{region}.sms.api.sinch.com/xms/v1/{service_plan_id}/batches
 * Authentication: Authorization: Bearer <api_token>
 * Account verify: GET https://{region}.sms.api.sinch.com/xms/v1/{service_plan_id}/batches?page_size=1
 */
class SinchTransport implements SmsTransport
{
    private const TIMEOUT = 20;

    public function __construct(private SmsSender $sender)
    {
    }

    public function provider(): string
    {
        return 'sinch';
    }

    public function send(string $to, string $body): array
    {
        $planId = trim($this->sender->account_sid ?: ($this->sender->config?->creds()['service_plan_id'] ?? ''));
        $token = trim($this->sender->auth_token ?: ($this->sender->config?->creds()['api_token'] ?? ''));
        $region = trim((string) data_get($this->sender->config?->meta_json, 'region', 'us')) ?: 'us';

        if ($planId === '' || $token === '') {
            return ['ok' => false, 'error' => 'This Sinch SMS sender has no Service Plan ID or API Token configured.'];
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
            'from'            => $from,
            'to'              => [$toE164],
            'body'            => $body,
            'delivery_report' => 'summary',
        ];

        // Status Callback URL
        $base = rtrim((string) config('app.url'), '/');
        if ($base !== '') {
            $payload['callback_url'] = preg_replace('#^http://#i', 'https://', $base) . '/api/sms/status';
        }

        $url = "https://{$region}.sms.api.sinch.com/xms/v1/{$planId}/batches";

        try {
            $res = Http::withToken($token)
                ->asJson()
                ->timeout(self::TIMEOUT)
                ->post($url, $payload);
        } catch (\Throwable $e) {
            Log::warning('[SMS/Sinch] send threw: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Could not connect to Sinch API: ' . $e->getMessage()];
        }

        $json = (array) $res->json();

        if ($res->successful()) {
            return [
                'ok'         => true,
                'message_id' => (string) ($json['id'] ?? ''),
                'segments'   => SmsSegments::measure($body)['segments'],
            ];
        }

        $badCreds = in_array($res->status(), [401, 403], true);
        $errorMsg = (string) ($json['text'] ?? ($json['message'] ?? 'HTTP ' . $res->status()));

        return [
            'ok'              => false,
            'code'            => $res->status(),
            'bad_credentials' => $badCreds,
            'error'           => 'Sinch error: ' . $errorMsg,
        ];
    }

    /**
     * Verify Sinch credentials via batches list probe.
     *
     * @return array{ok:bool, error?:string}
     */
    public static function verify(string $planId, string $token, string $region = 'us'): array
    {
        $planId = trim($planId);
        $token = trim($token);
        $region = trim($region) ?: 'us';

        if ($planId === '' || $token === '') {
            return ['ok' => false, 'error' => 'Sinch Service Plan ID and API Token are required.'];
        }

        $url = "https://{$region}.sms.api.sinch.com/xms/v1/{$planId}/batches?page_size=1";

        try {
            $res = Http::withToken($token)->timeout(10)->get($url);

            if ($res->successful()) {
                return ['ok' => true];
            }

            if (in_array($res->status(), [401, 403], true)) {
                return ['ok' => false, 'error' => 'Invalid Sinch Service Plan ID or API Token.'];
            }

            return ['ok' => false, 'error' => 'Sinch verification failed (HTTP ' . $res->status() . ').'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Could not reach Sinch: ' . $e->getMessage()];
        }
    }
}
