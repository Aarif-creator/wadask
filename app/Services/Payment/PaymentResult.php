<?php

namespace App\Services\Payment;

/**
 * DTO returned by gateway drivers' initiate() / handleCallback() /
 * handleWebhook(). Tells the CheckoutController what to do next:
 *
 *   - redirect_url → send the user there (Stripe Checkout, PayPal
 *                    consent screen, Razorpay redirect, etc.)
 *   - html         → render inline (gateways that POST a form to
 *                    their domain — typical of 3DS-enabled flows)
 *   - status       → 'pending' | 'paid' | 'failed' (terminal state
 *                    when called from handleCallback)
 */
class PaymentResult
{
    public function __construct(
        public readonly string $status = 'pending',
        public readonly ?string $redirectUrl = null,
        public readonly ?string $html = null,
        public readonly ?string $gatewayOrderId = null,
        public readonly ?string $gatewayPaymentId = null,
        public readonly ?array $payload = null,
        public readonly ?string $error = null,
        // Normalized paid amount (MAJOR units, e.g. 249.00) + ISO-4217 currency
        // as reported by the gateway. Populated by drivers on a 'paid' result so
        // the checkout service can verify the customer actually paid the order
        // total in the right currency before marking it paid. Null when the
        // gateway's callback does not carry the amount (verification is skipped
        // for that gateway, and logged).
        public readonly ?float $amount = null,
        public readonly ?string $currency = null,
    ) {}

    public static function redirect(string $url, ?string $gatewayOrderId = null, ?array $payload = null): self
    {
        return new self(
            status:         'pending',
            redirectUrl:    $url,
            gatewayOrderId: $gatewayOrderId,
            payload:        $payload,
        );
    }

    public static function form(string $html, ?string $gatewayOrderId = null, ?array $payload = null): self
    {
        return new self(
            status:         'pending',
            html:           $html,
            gatewayOrderId: $gatewayOrderId,
            payload:        $payload,
        );
    }

    public static function paid(?string $gatewayPaymentId = null, ?string $gatewayOrderId = null, ?array $payload = null, ?float $amount = null, ?string $currency = null): self
    {
        return new self(
            status:           'paid',
            gatewayPaymentId: $gatewayPaymentId,
            gatewayOrderId:   $gatewayOrderId,
            payload:          $payload,
            amount:           $amount,
            currency:         $currency !== null ? strtoupper($currency) : null,
        );
    }

    public static function failed(string $reason, ?array $payload = null): self
    {
        return new self(
            status:  'failed',
            error:   $reason,
            payload: $payload,
        );
    }
}
