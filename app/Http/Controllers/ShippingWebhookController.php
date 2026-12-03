<?php

namespace App\Http\Controllers;

use App\Models\WaOrder;
use App\Services\Shipping\ShippingManager;
use App\Services\WhatsAppDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Courier tracking webhook — one endpoint per aggregator slug:
 *   POST /shipping/webhook/aftership
 *
 * Machine-to-machine call from AfterShip when a tracking's state changes. No
 * session — authed by AfterShip's HMAC signature (verified by the driver when a
 * webhook secret is configured; CSRF-exempt in bootstrap/app.php). Maps the
 * tracking number → the WaOrder, advances status (delivered → order 'completed')
 * and DMs the buyer on delivery. Always returns 200 (even on a miss) so the
 * aggregator doesn't retry-storm — the body carries the real outcome.
 *
 * Mirrors CustomerPaymentWebhookController's shape.
 */
class ShippingWebhookController extends Controller
{
    public function __construct(
        private ShippingManager $shipping,
        private WhatsAppDispatcher $dispatcher,
    ) {}

    public function aftership(Request $request): JsonResponse
    {
        $rawBody = (string) $request->getContent();
        $driver  = $this->shipping->afterShip();

        // Fail-closed only when a webhook secret is configured; otherwise the
        // tracking-number → order lookup below is the access control.
        $sig = $request->header('aftership-hmac-sha256');
        if (!$driver->verifyWebhookSignature($rawBody, $sig)) {
            Log::info('[SHIP-WEBHOOK] signature mismatch');
            return response()->json(['ok' => false, 'reason' => 'signature_mismatch'], 200);
        }

        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];
        $parsed  = $driver->parseWebhook($payload);

        $number = trim((string) ($parsed['tracking_number'] ?? ''));
        if ($number === '') {
            return response()->json(['ok' => false, 'reason' => 'no_tracking_number'], 200);
        }

        $order = WaOrder::where('tracking_number', $number)->latest('id')->first();
        if (!$order) {
            Log::info('[SHIP-WEBHOOK] tracking not mapped', ['number' => $number]);
            return response()->json(['ok' => false, 'reason' => 'order_not_resolved'], 200);
        }

        $status = (string) $parsed['status'];
        $res    = $this->apply($order, $status);

        Log::info('[SHIP-WEBHOOK] result', ['order' => $order->id, 'norm' => $status] + $res);
        return response()->json($res, 200);
    }

    /**
     * Apply a normalized courier status to the order. Delivered flips the order
     * to 'completed' (idempotent) and DMs the buyer once. Other states are
     * recorded in meta_json for the timeline without forcing a status change.
     *
     * @return array{ok:bool, action:string}
     */
    private function apply(WaOrder $order, string $status): array
    {
        // Record the latest courier state on the order's meta timeline.
        $meta = is_array($order->meta_json) ? $order->meta_json : [];
        $meta['shipping_status']    = $status;
        $meta['shipping_status_at'] = now()->toDateTimeString();
        $order->meta_json = $meta;

        if ($status === 'delivered' && $order->status !== 'completed') {
            $order->status = 'completed';
            $order->save();
            $this->notifyDelivered($order);
            return ['ok' => true, 'action' => 'delivered_completed'];
        }

        $order->save();
        return ['ok' => true, 'action' => 'recorded'];
    }

    /**
     * DM the buyer that their parcel was delivered. Best-effort — a send failure
     * never fails the webhook. No auth session here, so the message carries no
     * user_id; it is pinned to the ORDER's workspace + shop sender.
     */
    private function notifyDelivered(WaOrder $order): void
    {
        $phone = trim((string) $order->customer_phone);
        if ($phone === '') return;

        try {
            $lang = is_array($order->meta_json) ? ($order->meta_json['customer_lang'] ?? null) : null;
            $svc  = app(\App\Services\Ordering\OrderingService::class);
            $body = $svc->localizeTo("Your order #{$order->id} has been delivered. Thank you!", $lang);

            $msg = \App\Models\Message::create(array_merge([
                'user_id'      => null,
                'workspace_id' => $order->workspace_id,
                'direction'    => 'out',
                'to_number'    => $phone,
                'body'         => $body,
                'status'       => 'pending',
            ], $order->shopSenderFields()));
            $result = $this->dispatcher->send($msg);
            $msg->status         = ($result['ok'] ?? false) ? 'sent' : 'failed';
            $msg->failure_reason = $result['error'] ?? null;
            $msg->sent_at        = $msg->status === 'sent' ? now() : null;
            $msg->save();
        } catch (\Throwable $e) {
            Log::warning('[SHIP-WEBHOOK] delivered DM failed: ' . $e->getMessage());
        }
    }
}
