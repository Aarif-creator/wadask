<?php

namespace App\Support;

/**
 * Inline SVG icons from the two vendored, commercial-free sets:
 *
 *   resources/svg/lucide/  — Lucide (ISC) — UI glyphs, 24px grid, 2px stroke
 *   resources/svg/brands/  — Simple Icons (CC0) — brand logos, solid fill
 *
 * Files are copied out of node_modules (scripts in the session scratchpad)
 * so production needs no node_modules and no CDN. Icons are memoized per
 * request; a missing name renders nothing rather than breaking the page.
 *
 * Usage: <x-lucide name="bell" class="w-4 h-4" />
 *        <x-brand-icon name="whatsapp" class="w-5 h-5" />
 */
class SvgIcon
{
    /** @var array<string,string> */
    private static array $cache = [];

    /** Inner markup (no <svg> wrapper) of a vendored icon, '' if unknown. */
    public static function inner(string $set, string $name): string
    {
        $key = "$set/$name";
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }
        // names come from code, but never trust a path segment
        if (!preg_match('/^[a-z0-9-]+$/', $name)) {
            return self::$cache[$key] = '';
        }
        $file = resource_path("svg/$set/$name.svg");
        if (!is_file($file)) {
            return self::$cache[$key] = '';
        }
        $svg = (string) file_get_contents($file);
        $svg = preg_replace('/^.*?<svg[^>]*>/s', '', $svg);
        $svg = str_replace('</svg>', '', $svg);
        // Simple Icons ship a <title> — the component adds its own labelling
        $svg = preg_replace('/<title>.*?<\/title>/s', '', $svg);
        return self::$cache[$key] = trim(preg_replace('/\s+/', ' ', $svg));
    }
}
