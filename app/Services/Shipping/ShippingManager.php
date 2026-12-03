<?php

namespace App\Services\Shipping;

use App\Models\SystemSetting;

/**
 * Picks the configured shipping-tracking driver, mirroring PaymentGatewayManager.
 *
 * Default = AfterShip when an API key is set in SystemSetting
 * (`shipping.aftership_api_key`); otherwise the NULL driver, which stores the
 * number + a generic tracking URL and makes no external calls. `shipping.driver`
 * can force a specific slug. Resolved through the container as a singleton.
 */
class ShippingManager
{
    public const DRIVER_MAP = [
        'aftership' => AfterShipDriver::class,
        'null'      => NullShippingDriver::class,
    ];

    public const SETTING_API_KEY        = 'shipping.aftership_api_key';
    public const SETTING_WEBHOOK_SECRET = 'shipping.aftership_webhook_secret';
    public const SETTING_DRIVER         = 'shipping.driver';

    /** The active driver instance. */
    public function driver(): ShippingTrackingDriver
    {
        $slug = strtolower((string) SystemSetting::get(self::SETTING_DRIVER, 'auto'));

        if ($slug === 'aftership' || ($slug === 'auto' && $this->afterShipConfigured())) {
            return $this->afterShip();
        }
        return new NullShippingDriver();
    }

    /** The AfterShip driver built from settings (may hold an empty key). */
    public function afterShip(): AfterShipDriver
    {
        return new AfterShipDriver(
            (string) SystemSetting::get(self::SETTING_API_KEY, ''),
            (string) SystemSetting::get(self::SETTING_WEBHOOK_SECRET, ''),
        );
    }

    public function afterShipConfigured(): bool
    {
        return trim((string) SystemSetting::get(self::SETTING_API_KEY, '')) !== '';
    }

    /** True when a real (non-null) tracking provider is active. */
    public function hasProvider(): bool
    {
        return $this->driver()->slug() !== 'null';
    }
}
