<?php

namespace App\Services\Sms;

use App\Services\Sms\Contracts\SmsTransport;
use App\Services\Sms\Transports\CustomHttpTransport;
use App\Services\Sms\Transports\MessageBirdTransport;
use App\Services\Sms\Transports\Msg91Transport;
use App\Services\Sms\Transports\PlivoTransport;
use App\Services\Sms\Transports\SinchTransport;
use App\Services\Sms\Transports\TelnyxTransport;
use App\Services\Sms\Transports\TwilioTransport;
use App\Services\Sms\Transports\VonageTransport;

/**
 * Picks the transport for a sending number and forwards to it.
 *
 * Supported providers:
 *   - twilio      (Twilio Global)
 *   - vonage      (Vonage / Nexmo Global)
 *   - plivo       (Plivo Global)
 *   - messagebird (Bird / MessageBird Global)
 *   - sinch       (Sinch Global)
 *   - telnyx      (Telnyx Global)
 *   - msg91       (MSG91 India / DLT)
 *
 * None of the callers (dispatchSms, campaign send) need to know which
 * provider a number belongs to.
 */
class SmsClient implements SmsTransport
{
    private SmsTransport $transport;

    public function __construct(private SmsSender $sender)
    {
        $this->transport = self::transportFor($sender);
    }

    public static function transportFor(SmsSender $sender): SmsTransport
    {
        return match (strtolower(trim($sender->provider))) {
            'vonage', 'nexmo'     => new VonageTransport($sender),
            'plivo'               => new PlivoTransport($sender),
            'messagebird', 'bird' => new MessageBirdTransport($sender),
            'sinch'               => new SinchTransport($sender),
            'telnyx'              => new TelnyxTransport($sender),
            'msg91'               => new Msg91Transport($sender),
            'custom'              => new CustomHttpTransport($sender),
            default               => new TwilioTransport($sender),
        };
    }

    public function provider(): string
    {
        return $this->transport->provider();
    }

    public function send(string $to, string $body): array
    {
        if (! $this->sender->isSendable()) {
            return ['ok' => false, 'error' => 'This SMS number has no credentials — reconnect it on the devices page.'];
        }

        return $this->transport->send($to, $body);
    }

    /**
     * Confirm credentials before storing them, for whichever provider.
     *
     * @return array{ok:bool, error?:string}
     */
    public static function verify(string $accountSid, string $authToken, string $provider = 'twilio', array $extra = []): array
    {
        return match (strtolower(trim($provider))) {
            'vonage', 'nexmo'     => VonageTransport::verify($accountSid, $authToken),
            'plivo'               => PlivoTransport::verify($accountSid, $authToken),
            'messagebird', 'bird' => MessageBirdTransport::verify($authToken !== '' ? $authToken : $accountSid),
            'sinch'               => SinchTransport::verify($accountSid, $authToken, (string) ($extra['region'] ?? 'us')),
            'telnyx'              => TelnyxTransport::verify($authToken !== '' ? $authToken : $accountSid),
            'msg91'               => Msg91Transport::verify($authToken !== '' ? $authToken : $accountSid),
            // Custom gateway: there are no vendor credentials to ping — we only
            // confirm the send definition is complete (a valid URL). The optional
            // 'Test send' on the connect form exercises the live endpoint.
            'custom'              => CustomHttpTransport::verify((array) ($extra['custom_send'] ?? [])),
            default               => TwilioTransport::verify($accountSid, $authToken),
        };
    }

    /** Digits to +E164. Kept here because callers outside the transports use it. */
    public static function e164(string $number): string
    {
        return TwilioTransport::e164($number);
    }
}
