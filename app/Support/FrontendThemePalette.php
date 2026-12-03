<?php

namespace App\Support;

use App\Models\SystemSetting;

/**
 * Recolouring for the Classic, Modern and Pulse public-site themes.
 *
 * Each theme declares the palette its design is built from (one token per base
 * colour). The admin picks replacements at Admin > Settings > Frontend theme;
 * they are stored per theme in SystemSetting `frontend.palette.<theme>` (JSON
 * token => hex). When a themed page renders, apply() swaps every occurrence of
 * a changed base colour — as #hex, as "r,g,b" inside rgb()/rgba(), and as the
 * "r g b" triplets the CSS variables use — so the design files stay untouched
 * and channel brand colours (Instagram pink, Telegram blue ...) are left alone.
 * The theme's own JS files get the same treatment through js().
 */
class FrontendThemePalette
{
    public const THEMES = ['classic', 'modern', 'pulse'];

    /** Theme cards shown on the picker (Default included; it is recoloured in the Frontend editor). */
    public static function themes(): array
    {
        return [
            'default' => [
                'name' => 'Default', 'desc' => 'The clean, light marketing site WaDesk ships with — WhatsApp-green accent, sans-serif.',
                'font' => 'ui-sans-serif, system-ui, sans-serif', 'serif' => false,
                'eyebrow' => 'OMNICHANNEL WHATSAPP CRM', 'headline' => 'One inbox for every channel.',
                'mock' => ['bg' => '#ffffff', 'text' => '#09130d', 'accent' => '#128c4a', 'onaccent' => '#ffffff', 'cards' => ['#128c4a', '#25D366', '#0b7a3e'], 'swatches' => ['#ffffff', '#128c4a', '#25D366', '#09130d']],
            ],
            'classic' => [
                'name' => 'Classic', 'desc' => 'Warm editorial — ivory & ink, serif headlines, a chaptered story.',
                'font' => '"Bricolage Grotesque", Georgia, serif', 'serif' => true,
                'eyebrow' => 'THE OMNICHANNEL WHATSAPP CRM', 'headline' => 'Conversations, conducted beautifully.',
                'mock' => ['bg' => 'ivory', 'text' => 'ink', 'accent' => 'forest', 'onaccent' => 'onwa', 'cards' => ['forest', 'wa', 'ink'], 'swatches' => ['ivory', 'forest', 'wa', 'ink']],
            ],
            'modern' => [
                'name' => 'Modern', 'desc' => 'Dark, animated, interactive — accent glow, live demos, motion.',
                'font' => '"Bricolage Grotesque", system-ui, sans-serif', 'serif' => true,
                'eyebrow' => 'LIVE · 11 CHANNELS', 'headline' => 'Every chat. One inbox. Zero markup.',
                'mock' => ['bg' => 'base', 'text' => 'fg', 'accent' => 'accent', 'onaccent' => 'onaccent', 'cards' => ['accent', 'surface', 'accent'], 'swatches' => ['base', 'accent', 'tick', 'fg']],
            ],
            'pulse' => [
                'name' => 'Pulse', 'desc' => 'Live data art — every dot is a message. Canvas visuals, playable inbox, flow and broadcast demos.',
                'font' => '"Bricolage Grotesque", system-ui, sans-serif', 'serif' => true,
                'eyebrow' => 'EVERY DOT IS A MESSAGE', 'headline' => 'The WhatsApp CRM that hears every channel at once.',
                'mock' => ['bg' => 'ink', 'text' => 'fg', 'accent' => 'wa', 'onaccent' => 'onwa', 'cards' => ['wa', 'paper', 'tick'], 'swatches' => ['ink', 'wa', 'paper', 'tick']],
            ],
        ];
    }

    /** @return array<string,array{0:string,1:string,2:string}> token => [label, default hex, group] */
    public static function tokens(string $theme): array
    {
        return match ($theme) {
            'classic' => [
                'ivory'  => ['Page background', '#F5F0E6', 'Surfaces'],
                'paper'  => ['Cards & alternate sections', '#FBF8F2', 'Surfaces'],
                'ink'    => ['Text & dark sections', '#09110D', 'Text'],
                'line'   => ['Hairlines & dotted leaders', '#0F231C', 'Text'],
                'forest' => ['Primary (deep green)', '#087A42', 'Brand'],
                'wa'     => ['Accent (bright)', '#25D366', 'Brand'],
                'onwa'   => ['Text on accent', '#04140B', 'Brand'],
                'tick'   => ['Read ticks', '#53BDEB', 'Brand'],
            ],
            'modern' => [
                'base'     => ['Page background', '#060B09', 'Dark mode'],
                'surface'  => ['Cards & panels', '#0E1612', 'Dark mode'],
                'fg'       => ['Text', '#EAF1EC', 'Dark mode'],
                'lbase'    => ['Page background', '#F3F1EB', 'Light mode'],
                'lfg'      => ['Text', '#09110D', 'Light mode'],
                'accent'   => ['Accent', '#25D366', 'Brand'],
                'onaccent' => ['Text on accent', '#04140B', 'Brand'],
                'accentx'  => ['Accent on light backgrounds', '#087A42', 'Brand'],
                'tick'     => ['Read ticks & highlights', '#53BDEB', 'Brand'],
            ],
            'pulse' => [
                'ink'    => ['Page background', '#030604', 'Dark sections'],
                'panel'  => ['Panels & cards', '#0A110D', 'Dark sections'],
                'fg'     => ['Text', '#E8F5EC', 'Dark sections'],
                'paper'  => ['Background', '#ECEEE7', 'Light sections'],
                'pk'     => ['Text', '#09110D', 'Light sections'],
                'wa'     => ['Accent', '#25D366', 'Brand'],
                'wad'    => ['Accent (deep)', '#087A42', 'Brand'],
                'onwa'   => ['Text on accent', '#04140B', 'Brand'],
                'tick'   => ['Read ticks', '#53BDEB', 'Brand'],
                'alert'  => ['Alerts', '#FF4D4D', 'Signals'],
                'unread' => ['Unread & warnings', '#C81E1E', 'Signals'],
            ],
            default => [],
        };
    }

    /** Saved overrides for a theme (only valid hexes that differ from the default). */
    public static function overrides(string $theme): array
    {
        $tokens = self::tokens($theme);
        if (!$tokens) return [];
        $raw = SystemSetting::get('frontend.palette.' . $theme, '');
        $saved = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
        $out = [];
        foreach ($tokens as $k => $t) {
            $v = strtoupper(trim((string) ($saved[$k] ?? '')));
            if (preg_match('/^#[0-9A-F]{6}$/', $v) && $v !== strtoupper($t[1])) $out[$k] = $v;
        }
        return $out;
    }

    /** token => current hex (override or default). */
    public static function values(string $theme): array
    {
        $o = self::overrides($theme);
        $vals = [];
        foreach (self::tokens($theme) as $k => $t) $vals[$k] = $o[$k] ?? strtoupper($t[1]);
        return $vals;
    }

    public static function save(string $theme, array $colors): void
    {
        $clean = [];
        foreach (self::tokens($theme) as $k => $t) {
            $v = strtoupper(trim((string) ($colors[$k] ?? '')));
            if (preg_match('/^#[0-9A-F]{6}$/', $v) && $v !== strtoupper($t[1])) $clean[$k] = $v;
        }
        SystemSetting::set('frontend.palette.' . $theme, json_encode($clean), 'string', 'Frontend theme colour overrides (' . $theme . ')');
    }

    /** Short hash of the overrides, used to version recoloured JS URLs. */
    public static function version(string $theme): string
    {
        return substr(md5(json_encode(self::overrides($theme))), 0, 10);
    }

    /** default "r,g,b" => new [r,g,b] for every changed token. */
    private static function rgbMap(string $theme): array
    {
        $map = [];
        $tokens = self::tokens($theme);
        foreach (self::overrides($theme) as $k => $hex) {
            $map[implode(',', self::rgb($tokens[$k][1]))] = self::rgb($hex);
        }
        return $map;
    }

    private static function rgb(string $hex): array
    {
        $n = hexdec(ltrim($hex, '#'));
        return [($n >> 16) & 255, ($n >> 8) & 255, $n & 255];
    }

    /** Recolour themed output: #hex, r,g,b and "r g b" forms, one pass (no chained swaps). */
    public static function apply(string $content, string $theme): string
    {
        $map = self::rgbMap($theme);
        if (!$map) return $content;

        return preg_replace_callback(
            '/#([0-9a-f]{6})(?![0-9a-f])|(?<![\d.])(\d{1,3})(\s*,\s*|\s+)(\d{1,3})(\s*,\s*|\s+)(\d{1,3})(?![\d.])/i',
            function ($m) use ($map) {
                if (($m[1] ?? '') !== '') {
                    $key = implode(',', self::rgb('#' . $m[1]));
                    if (!isset($map[$key])) return $m[0];
                    return sprintf('#%02X%02X%02X', ...$map[$key]);
                }
                $key = (int) $m[2] . ',' . (int) $m[4] . ',' . (int) $m[6];
                if (!isset($map[$key])) return $m[0];
                [$r, $g, $b] = $map[$key];
                return $r . $m[3] . $g . $m[5] . $b;
            },
            $content
        ) ?? $content;
    }

    /** URL for one of a theme's JS files — the static file, or a recoloured copy when the palette changed. */
    public static function js(string $theme, string $file): string
    {
        if (!self::overrides($theme)) return asset('js/' . $file);
        return route('frontend.theme-js', ['theme' => $theme, 'file' => $file, 'v' => self::version($theme)]);
    }
}
