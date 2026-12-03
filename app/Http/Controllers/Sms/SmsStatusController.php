<?php

namespace App\Http\Controllers\Sms;

use App\Http\Controllers\Controller;
use App\Models\InboxMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * SMS delivery-status callback (Twilio).
 *
 * WHY NOT REUSE /api/twilio/status. That receiver resolves the workspace from
 * wa_provider_configs provider='twilio' and only knows about WhatsApp-over-Twilio
 * sends, so it can't update an SMS row. This one matches the outbound InboxMessage
 * by the provider id core stored in meta.wa_message_id when the reply was sent.
 *
 * Never 500s — Twilio retries hard and disables a repeatedly-failing webhook.
 */
class SmsStatusController extends Controller
{
    /** Standard delivery vocabulary mapping across providers. */
    private const MAP = [
        'sent'            => 'sent',
        'dispatched'      => 'sent',
        'delivered'       => 'delivered',
        'delivrd'         => 'delivered',
        '0'               => 'delivered', // Vonage DLR status 0 = delivered
        'delivery_failed' => 'failed',
        'undelivered'     => 'failed',
        'failed'          => 'failed',
        'rejected'        => 'failed',
        'expired'         => 'failed',
        'aborted'         => 'failed',
    ];

    /**
     * Normalise text statuses or numeric report codes across all providers
     * to our vocabulary (delivered | failed | sent), or null for "nothing to record yet".
     */
    private function mapStatus(string $status): ?string
    {
        $s = strtolower(trim($status));
        if ($s === '') return null;
        if (isset(self::MAP[$s])) return self::MAP[$s];

        // Failed FIRST — so 'undelivered' (contains 'deliv') doesn't match delivered.
        // MSG91 'failed'/'ndnd'/'rejected'/'expired'/'blocked'/codes 2/5/6/9/13/17/25…
        if (in_array($s, ['2', '5', '6', '9', '13', '17', '25'], true)
            || str_contains($s, 'fail') || str_contains($s, 'undeliv')
            || str_contains($s, 'reject') || str_contains($s, 'expire')
            || str_contains($s, 'block') || str_contains($s, 'ndnd')
            || str_contains($s, 'abort')) {
            return 'failed';
        }
        // Delivered: Twilio/Plivo/Vonage/MessageBird/Sinch/Telnyx 'delivered'; MSG91 'delivrd'/code 1
        if ($s === '1' || str_contains($s, 'deliv')) return 'delivered';
        if ($s === 'sent' || str_contains($s, 'sent') || str_contains($s, 'dispatch')) return 'sent';

        return null; // queued / sending / submitted / buffered — no state change yet.
    }

    /**
     * Extract [sid, status, errorMsg] from DLR webhooks across all providers.
     *
     * @return array{0:string, 1:string, 2:string}
     */
    private function extractDlr(Request $request): array
    {
        $all = $request->all();

        // 1. Telnyx: data.event_type = message.delivered, message.failed, etc.
        if (isset($all['data']) && is_array($all['data']) && isset($all['data']['event_type'])) {
            $eventType = (string) $all['data']['event_type'];
            $payload = (array) ($all['data']['payload'] ?? []);
            $sid = (string) ($payload['id'] ?? '');
            $status = match ($eventType) {
                'message.delivered'   => 'delivered',
                'message.failed',
                'message.undelivered' => 'failed',
                'message.sent'        => 'sent',
                default               => $eventType,
            };
            $err = '';
            if (! empty($payload['errors']) && is_array($payload['errors'])) {
                $err = (string) ($payload['errors'][0]['detail'] ?? ($payload['errors'][0]['title'] ?? 'Telnyx delivery failed'));
            }
            return [$sid, $status, $err];
        }

        // 2. Sinch: batch_id or type contains 'delivery_report'
        if (isset($all['batch_id']) || (isset($all['type']) && str_contains((string) $all['type'], 'delivery_report'))) {
            $sid = (string) ($all['batch_id'] ?? ($all['id'] ?? ''));
            $status = (string) ($all['status'] ?? '');
            $err = (string) ($all['reason'] ?? ($all['code'] ?? ''));
            return [$sid, $status, $err];
        }

        // 3. Plivo: MessageUUID + Status
        if ($request->has('MessageUUID') || isset($all['MessageUUID'])) {
            $sid = (string) $request->input('MessageUUID', $all['MessageUUID'] ?? '');
            $status = (string) $request->input('Status', $all['Status'] ?? '');
            $err = (string) $request->input('ErrorCode', $all['ErrorCode'] ?? '');
            return [$sid, $status, $err];
        }

        // 4. Vonage: messageId + status / err-code
        if ($request->has('messageId') || isset($all['messageId']) || isset($all['message_id'])) {
            $sid = (string) $request->input('messageId', $all['messageId'] ?? ($all['message_id'] ?? ''));
            $status = (string) $request->input('status', $all['status'] ?? '');
            $errCode = (string) $request->input('err-code', $all['err-code'] ?? '');
            $err = ($errCode !== '' && $errCode !== '0') ? 'Vonage error code ' . $errCode : '';
            return [$sid, $status, $err];
        }

        // 5. MessageBird: id + status
        if ($request->has('statusDatetime') || (isset($all['id']) && isset($all['status']) && ! isset($all['Body']))) {
            $sid = (string) $request->input('id', $all['id'] ?? '');
            $status = (string) $request->input('status', $all['status'] ?? '');
            $err = (string) $request->input('statusErrorCode', $all['statusErrorCode'] ?? '');
            return [$sid, $status, $err];
        }

        // 6. Twilio: MessageSid + MessageStatus
        if ($request->has('MessageSid') || $request->has('SmsSid')) {
            $sid    = (string) $request->input('MessageSid', $request->input('SmsSid', ''));
            $status = (string) $request->input('MessageStatus', $request->input('SmsStatus', ''));
            $err    = trim((string) $request->input('ErrorCode', '') . ' ' . $request->input('ErrorMessage', ''));
            return [$sid, $status, $err];
        }

        // 7. MSG91: requestId + status / report
        [$sid, $status] = $this->msg91Dlr($request);
        return [$sid, $status, ''];
    }

    /**
     * Extract [requestId, status] from an MSG91 delivery-report webhook. MSG91
     * DLRs post either flat ({requestId, status/report/deliveryStatus, number}) or
     * as {requestId, report:[{number,status,…}]}. The requestId matches the id we
     * stored at send time. Operator points MSG91's DLR webhook at /api/sms/status.
     */
    private function msg91Dlr(Request $request): array
    {
        $all = $request->all();
        if (isset($all['data']) && is_array($all['data'])) {
            $all = array_merge($all, $all['data']);
        }
        $sid = (string) ($request->input('requestId', $request->input('request_id', $all['requestId'] ?? $all['request_id'] ?? '')));
        $status = (string) ($request->input('status', $request->input('deliveryStatus', $all['status'] ?? $all['deliveryStatus'] ?? '')));

        // report can be a nested array of per-number reports.
        if ($status === '' && isset($all['report'])) {
            $rep = $all['report'];
            if (is_array($rep)) {
                $first = is_array(reset($rep)) ? reset($rep) : $rep;
                if (is_array($first)) {
                    $status = (string) ($first['status'] ?? $first['deliveryStatus'] ?? $first['desc'] ?? '');
                    if ($sid === '') $sid = (string) ($first['requestId'] ?? $first['request_id'] ?? '');
                }
            } else {
                $status = (string) $rep;
            }
        }

        return [$sid, $status];
    }

    public function handle(Request $request): Response
    {
        [$sid, $status, $errorMsg] = $this->extractDlr($request);

        if ($sid === '' || $status === '') {
            return response('', 204);
        }

        $mapped = $this->mapStatus($status);
        if ($mapped === null) {
            // queued / sending / accepted / buffered — nothing to record yet.
            return response('', 204);
        }

        $err = $errorMsg !== '' ? $errorMsg : trim((string) $request->input('ErrorCode', '') . ' ' . $request->input('ErrorMessage', ''));
        $this->recordStatus($sid, $mapped, $err);

        return response('', 204);
    }

    /**
     * Delivery report for a CUSTOM gateway. The provider posts to the per-gateway
     * URL /api/sms/status/custom/{token}; we resolve the config by token, read the
     * message-id + status by the configured mapping, map the status via the
     * gateway's own delivered/failed value lists, then record it the same way.
     */
    public function handleCustom(Request $request, string $token): Response
    {
        $cfg = \App\Models\WaProviderConfig::query()
            ->where('provider', 'sms')
            ->get()
            ->first(fn ($c) => (string) data_get($c->meta_json, 'custom_in.token') === $token);
        if (! $cfg) {
            return response('', 204);
        }

        $dlr = (array) (($cfg->meta_json['custom_dlr'] ?? []));
        $idField     = (string) ($dlr['message_id_field'] ?? '');
        $statusField = (string) ($dlr['status_field'] ?? '');
        if ($idField === '' || $statusField === '') {
            return response('', 204);   // DLR not configured for this gateway
        }

        $sid    = trim((string) $request->input($idField, ''));
        $status = trim((string) $request->input($statusField, ''));
        if ($sid === '' || $status === '') {
            return response('', 204);
        }

        $delivered = array_map('strval', (array) ($dlr['delivered_values'] ?? []));
        $failed    = array_map('strval', (array) ($dlr['failed_values'] ?? []));
        $mapped = in_array($status, $delivered, true) ? 'delivered'
            : (in_array($status, $failed, true) ? 'failed' : null);
        if ($mapped === null) {
            return response('', 204);   // an intermediate status — nothing to record
        }

        $this->recordStatus($sid, $mapped, $mapped === 'failed' ? ('Status: ' . $status) : '');

        return response('', 204);
    }

    /** Apply a mapped (delivered|failed) status to the inbox message + campaign row by provider SID. */
    private function recordStatus(string $sid, string $mapped, string $err): void
    {
        try {
            $msg = InboxMessage::query()
                ->where('provider', 'sms')
                ->where('meta->wa_message_id', $sid)
                ->latest('id')
                ->first();

            if ($msg) {
                $fields = ['status' => $mapped];
                if ($mapped === 'delivered' && empty($msg->delivered_at)) {
                    $fields['delivered_at'] = now();
                }
                if ($mapped === 'failed') {
                    $meta = is_array($msg->meta) ? $msg->meta : [];
                    $meta['sms'] = array_merge($meta['sms'] ?? [], array_filter(['error' => $err]));
                    $fields['meta'] = $meta;
                }
                $msg->forceFill($fields)->save();
            }
        } catch (\Throwable $e) {
            Log::warning('[SMS] status update failed: ' . $e->getMessage());
        }

        // Roll the receipt into SMS-campaign analytics — the per-recipient row
        // carries this SID in whatsapp_message_id (set by SmsCampaignRunner).
        try {
            $cc = \App\Models\WpCampaignContact::query()->where('whatsapp_message_id', $sid)->first();
            if ($cc) {
                $ccFields = ['status' => $mapped];
                if ($mapped === 'delivered' && empty($cc->delivered_at)) {
                    $ccFields['delivered_at'] = now();
                }
                if ($mapped === 'failed') {
                    $ccFields['error_message'] = $err ?: 'SMS undelivered';
                }
                $cc->forceFill($ccFields)->save();
                optional($cc->campaign)->recomputeAggregates();
            }
        } catch (\Throwable $e) {
            Log::warning('[SMS] campaign status roll-up failed: ' . $e->getMessage());
        }
    }
}
