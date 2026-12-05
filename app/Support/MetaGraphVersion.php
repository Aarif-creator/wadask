<?php

namespace App\Support;

use App\Models\SystemSetting;

class MetaGraphVersion
{
    /**
     * Resolve the active Meta Graph API version (e.g. "v26.0").
     *
     * Checks an optional per-channel SystemSetting override first
     * (e.g. waba_graph_api_version, meta_ads_graph_api_version, fb_graph_version),
     * then falls back to config('meta.graph_version', 'v26.0').
     */
    public static function get(?string $settingKey = null): string
    {
        if ($settingKey !== null && $settingKey !== '') {
            try {
                $override = trim((string) SystemSetting::get($settingKey, ''));
                if ($override !== '') {
                    return 'v' . ltrim($override, 'v');
                }
            } catch (\Throwable $e) {
                // Fall back to config during install / CLI boot before DB is ready.
            }
        }

        $version = trim((string) config('meta.graph_version', 'v26.0'));
        return $version !== '' ? ('v' . ltrim($version, 'v')) : 'v26.0';
    }

    /**
     * Convenience helper returning "https://graph.facebook.com/{version}".
     */
    public static function base(?string $settingKey = null): string
    {
        return 'https://graph.facebook.com/' . self::get($settingKey);
    }
}
