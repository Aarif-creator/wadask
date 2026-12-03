<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\Shipping\ShippingManager;
use Illuminate\Http\Request;

/**
 * Admin /admin/settings/shipping — courier / shipment tracking.
 *
 * Stores the AfterShip API key (+ optional webhook secret) that powers the
 * order courier-tracking driver. With a key set, orders marked 'shipped' get a
 * live AfterShip tracking link and delivery webhooks flip them to completed.
 * With no key, the NULL driver still stores the tracking number + a generic
 * carrier link — nothing breaks. Minimal, mirrors ScalingSettingsController.
 */
class ShippingSettingsController extends Controller
{
    public function index()
    {
        $key = (string) SystemSetting::get(ShippingManager::SETTING_API_KEY, '');

        return view('admin.shipping-settings.index', [
            // Never echo the secret back — just report whether one is set, and
            // show a short masked hint so the admin knows it's configured.
            'hasApiKey'     => $key !== '',
            'apiKeyHint'    => $key !== '' ? ('••••' . substr($key, -4)) : '',
            'hasSecret'     => (string) SystemSetting::get(ShippingManager::SETTING_WEBHOOK_SECRET, '') !== '',
            'driver'        => (string) SystemSetting::get(ShippingManager::SETTING_DRIVER, 'auto'),
            'webhookUrl'    => url('/shipping/webhook/aftership'),
            'activeDriver'  => app(ShippingManager::class)->driver()->slug(),
        ]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'aftership_api_key'        => ['nullable', 'string', 'max:255'],
            'aftership_webhook_secret' => ['nullable', 'string', 'max:255'],
            'driver'                   => ['nullable', 'in:auto,aftership,null'],
            'clear_api_key'            => ['nullable', 'in:0,1,on'],
        ]);

        // A blank key field LEAVES the stored key untouched (so the admin can
        // save other fields without re-typing the secret); ticking "clear"
        // removes it. A non-blank value replaces it.
        if (!empty($data['clear_api_key'])) {
            SystemSetting::set(ShippingManager::SETTING_API_KEY, '', 'string', 'AfterShip REST API key');
        } elseif (trim((string) ($data['aftership_api_key'] ?? '')) !== '') {
            SystemSetting::set(ShippingManager::SETTING_API_KEY, trim($data['aftership_api_key']), 'string', 'AfterShip REST API key');
        }

        if (trim((string) ($data['aftership_webhook_secret'] ?? '')) !== '') {
            SystemSetting::set(ShippingManager::SETTING_WEBHOOK_SECRET, trim($data['aftership_webhook_secret']), 'string', 'AfterShip webhook HMAC secret');
        }

        SystemSetting::set(ShippingManager::SETTING_DRIVER, $data['driver'] ?? 'auto', 'string', 'Shipping driver: auto | aftership | null');

        try {
            \App\Services\Inbox\AuditLogger::platform(
                'settings.shipping.save', auth()->id(), null, 'setting', null,
                ['driver' => $data['driver'] ?? 'auto']
            );
        } catch (\Throwable $e) { /* audit is best-effort */ }

        return back()->with('success', __('Shipping / tracking settings saved.'));
    }
}
