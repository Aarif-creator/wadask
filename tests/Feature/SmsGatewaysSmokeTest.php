<?php

namespace Tests\Feature;

use App\Http\Controllers\Sms\SmsStatusController;
use App\Http\Controllers\Sms\SmsWebhookController;
use App\Models\Conversation;
use App\Models\InboxMessage;
use App\Models\WaProviderConfig;
use App\Services\Sms\SmsClient;
use App\Services\Sms\SmsSender;
use App\Services\Sms\Transports\MessageBirdTransport;
use App\Services\Sms\Transports\PlivoTransport;
use App\Services\Sms\Transports\SinchTransport;
use App\Services\Sms\Transports\TelnyxTransport;
use App\Services\Sms\Transports\VonageTransport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsGatewaysSmokeTest extends TestCase
{
    public function test_verify_credentials_for_all_five_providers(): void
    {
        // 1. Vonage
        Http::fake([
            'https://rest.nexmo.com/account/get-balance*' => Http::response(['value' => 12.34], 200),
        ]);
        $vonageRes = SmsClient::verify('vonage_key', 'vonage_secret', 'vonage');
        $this->assertTrue($vonageRes['ok']);

        // 2. Plivo
        Http::fake([
            'https://api.plivo.com/v1/Account/MAMZNZ1234567890/*' => Http::response(['account_type' => 'standard'], 200),
        ]);
        $plivoRes = SmsClient::verify('MAMZNZ1234567890', 'plivo_token', 'plivo');
        $this->assertTrue($plivoRes['ok']);

        // 3. MessageBird
        Http::fake([
            'https://rest.messagebird.com/balance' => Http::response(['amount' => 50.00, 'type' => 'credits'], 200),
        ]);
        $birdRes = SmsClient::verify('', 'live_test_access_key', 'messagebird');
        $this->assertTrue($birdRes['ok']);

        // 4. Sinch
        Http::fake([
            'https://us.sms.api.sinch.com/xms/v1/test_plan_id/batches*' => Http::response(['count' => 0, 'batches' => []], 200),
        ]);
        $sinchRes = SmsClient::verify('test_plan_id', 'test_token', 'sinch', ['region' => 'us']);
        $this->assertTrue($sinchRes['ok']);

        // 5. Telnyx
        Http::fake([
            'https://api.telnyx.com/v2/balance' => Http::response(['data' => ['balance' => '100.00', 'currency' => 'USD']], 200),
        ]);
        $telnyxRes = SmsClient::verify('', 'KEY01_test_token', 'telnyx');
        $this->assertTrue($telnyxRes['ok']);
    }

    public function test_transport_sends_for_all_five_providers(): void
    {
        // 1. Vonage Send
        Http::fake([
            'https://rest.nexmo.com/sms/json' => Http::response([
                'messages' => [
                    ['status' => '0', 'message-id' => 'vonage-msg-12345'],
                ],
            ], 200),
        ]);
        $vonageSender = new SmsSender(
            provider: 'vonage',
            from_number: '+12015550123',
            account_sid: 'vonage_key',
            auth_token: 'vonage_secret'
        );
        $client = new SmsClient($vonageSender);
        $res = $client->send('+14155550199', 'Hello via Vonage');
        $this->assertTrue($res['ok']);
        $this->assertSame('vonage-msg-12345', $res['message_id']);

        // 2. Plivo Send
        Http::fake([
            'https://api.plivo.com/v1/Account/MAMZNZ1234567890/Message/' => Http::response([
                'message' => 'message(s) queued',
                'message_uuid' => ['plivo-uuid-99999'],
            ], 202),
        ]);
        $plivoSender = new SmsSender(
            provider: 'plivo',
            from_number: '+14155550100',
            account_sid: 'MAMZNZ1234567890',
            auth_token: 'plivo_token'
        );
        $res = (new SmsClient($plivoSender))->send('+14155550199', 'Hello via Plivo');
        $this->assertTrue($res['ok']);
        $this->assertSame('plivo-uuid-99999', $res['message_id']);

        // 3. MessageBird Send
        Http::fake([
            'https://rest.messagebird.com/messages' => Http::response([
                'id' => 'bird-msg-77777',
                'totalCount' => 1,
            ], 201),
        ]);
        $birdSender = new SmsSender(
            provider: 'messagebird',
            from_number: '+3197010240001',
            account_sid: '',
            auth_token: 'live_test_access_key'
        );
        $res = (new SmsClient($birdSender))->send('+14155550199', 'Hello via MessageBird');
        $this->assertTrue($res['ok']);
        $this->assertSame('bird-msg-77777', $res['message_id']);

        // 4. Sinch Send
        Http::fake([
            'https://us.sms.api.sinch.com/xms/v1/test_plan_id/batches' => Http::response([
                'id' => 'sinch-batch-88888',
                'from' => '12065550100',
            ], 201),
        ]);
        $sinchSender = new SmsSender(
            provider: 'sinch',
            from_number: '+12065550100',
            account_sid: 'test_plan_id',
            auth_token: 'test_token',
            region: 'us'
        );
        $res = (new SmsClient($sinchSender))->send('+14155550199', 'Hello via Sinch');
        $this->assertTrue($res['ok']);
        $this->assertSame('sinch-batch-88888', $res['message_id']);

        // 5. Telnyx Send
        Http::fake([
            'https://api.telnyx.com/v2/messages' => Http::response([
                'data' => [
                    'id' => 'telnyx-uuid-55555',
                    'parts' => 1,
                ],
            ], 200),
        ]);
        $telnyxSender = new SmsSender(
            provider: 'telnyx',
            from_number: '+18005550199',
            account_sid: '',
            auth_token: 'KEY01_test_token'
        );
        $res = (new SmsClient($telnyxSender))->send('+14155550199', 'Hello via Telnyx');
        $this->assertTrue($res['ok']);
        $this->assertSame('telnyx-uuid-55555', $res['message_id']);
    }

    public function test_inbound_webhook_payload_extraction(): void
    {
        $controller = new SmsWebhookController();
        $ref = new \ReflectionClass($controller);
        $method = $ref->getMethod('extractInbound');
        $method->setAccessible(true);

        // 1. Telnyx
        $telnyxReq = Request::create('/api/sms/inbound', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'data' => [
                'event_type' => 'message.received',
                'payload' => [
                    'id' => 'telnyx-in-1',
                    'from' => ['phone_number' => '+15551234567'],
                    'to' => [['phone_number' => '+18005550199']],
                    'text' => 'Inbound from Telnyx',
                    'parts' => 1,
                ],
            ],
        ]));
        [$to, $from, $body, $sid] = $method->invoke($controller, $telnyxReq);
        $this->assertSame('+18005550199', $to);
        $this->assertSame('+15551234567', $from);
        $this->assertSame('Inbound from Telnyx', $body);
        $this->assertSame('telnyx-in-1', $sid);

        // 2. Sinch
        $sinchReq = Request::create('/api/sms/inbound', 'POST', [
            'id' => 'sinch-in-2',
            'from' => '+15551234567',
            'to' => '+12065550100',
            'body' => 'Inbound from Sinch',
            'type' => 'mo_text',
        ]);
        [$to, $from, $body, $sid] = $method->invoke($controller, $sinchReq);
        $this->assertSame('+12065550100', $to);
        $this->assertSame('+15551234567', $from);
        $this->assertSame('Inbound from Sinch', $body);
        $this->assertSame('sinch-in-2', $sid);

        // 3. Vonage
        $vonageReq = Request::create('/api/sms/inbound', 'POST', [
            'msisdn' => '15551234567',
            'to' => '12015550123',
            'text' => 'Inbound from Vonage',
            'messageId' => 'vonage-in-3',
        ]);
        [$to, $from, $body, $sid] = $method->invoke($controller, $vonageReq);
        $this->assertSame('12015550123', $to);
        $this->assertSame('15551234567', $from);
        $this->assertSame('Inbound from Vonage', $body);
        $this->assertSame('vonage-in-3', $sid);

        // 4. MessageBird
        $birdReq = Request::create('/api/sms/inbound', 'POST', [
            'originator' => '+15551234567',
            'recipient' => '+3197010240001',
            'body' => 'Inbound from MessageBird',
            'id' => 'bird-in-4',
        ]);
        [$to, $from, $body, $sid] = $method->invoke($controller, $birdReq);
        $this->assertSame('+3197010240001', $to);
        $this->assertSame('+15551234567', $from);
        $this->assertSame('Inbound from MessageBird', $body);
        $this->assertSame('bird-in-4', $sid);

        // 5. Plivo
        $plivoReq = Request::create('/api/sms/inbound', 'POST', [
            'From' => '+15551234567',
            'To' => '+14155550100',
            'Text' => 'Inbound from Plivo',
            'MessageUUID' => 'plivo-in-5',
        ]);
        [$to, $from, $body, $sid] = $method->invoke($controller, $plivoReq);
        $this->assertSame('+14155550100', $to);
        $this->assertSame('+15551234567', $from);
        $this->assertSame('Inbound from Plivo', $body);
        $this->assertSame('plivo-in-5', $sid);
    }

    public function test_dlr_status_extraction_and_mapping(): void
    {
        $controller = new SmsStatusController();
        $ref = new \ReflectionClass($controller);

        $extractMethod = $ref->getMethod('extractDlr');
        $extractMethod->setAccessible(true);

        $mapMethod = $ref->getMethod('mapStatus');
        $mapMethod->setAccessible(true);

        // 1. Telnyx DLR
        $telnyxReq = Request::create('/api/sms/status', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'data' => [
                'event_type' => 'message.delivered',
                'payload' => [
                    'id' => 'telnyx-dlr-1',
                ],
            ],
        ]));
        [$sid, $status, $err] = $extractMethod->invoke($controller, $telnyxReq);
        $this->assertSame('telnyx-dlr-1', $sid);
        $this->assertSame('delivered', $status);
        $this->assertSame('delivered', $mapMethod->invoke($controller, $status));

        // 2. Sinch DLR
        $sinchReq = Request::create('/api/sms/status', 'POST', [
            'batch_id' => 'sinch-dlr-2',
            'status' => 'Delivered',
        ]);
        [$sid, $status, $err] = $extractMethod->invoke($controller, $sinchReq);
        $this->assertSame('sinch-dlr-2', $sid);
        $this->assertSame('delivered', $mapMethod->invoke($controller, $status));

        // 3. Vonage DLR
        $vonageReq = Request::create('/api/sms/status', 'POST', [
            'messageId' => 'vonage-dlr-3',
            'status' => 'delivered',
            'err-code' => '0',
        ]);
        [$sid, $status, $err] = $extractMethod->invoke($controller, $vonageReq);
        $this->assertSame('vonage-dlr-3', $sid);
        $this->assertSame('delivered', $mapMethod->invoke($controller, $status));

        // 4. Plivo DLR
        $plivoReq = Request::create('/api/sms/status', 'POST', [
            'MessageUUID' => 'plivo-dlr-4',
            'Status' => 'delivered',
        ]);
        [$sid, $status, $err] = $extractMethod->invoke($controller, $plivoReq);
        $this->assertSame('plivo-dlr-4', $sid);
        $this->assertSame('delivered', $mapMethod->invoke($controller, $status));

        // 5. MessageBird DLR
        $birdReq = Request::create('/api/sms/status', 'POST', [
            'id' => 'bird-dlr-5',
            'status' => 'delivered',
            'statusDatetime' => '2026-10-15T12:00:00Z',
        ]);
        [$sid, $status, $err] = $extractMethod->invoke($controller, $birdReq);
        $this->assertSame('bird-dlr-5', $sid);
        $this->assertSame('delivered', $mapMethod->invoke($controller, $status));
    }
}
