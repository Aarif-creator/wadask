<?php

namespace App\Support;

use App\Services\Frontend\FrontendContentStore;
use Illuminate\Support\Facades\Cache;

/**
 * Makes every visible text and every section of the Classic, Modern and Pulse
 * themes editable from Admin > Frontend editor, without hand-tagging the
 * templates.
 *
 * Runs over a themed page's rendered HTML (the layout buffers it) on the five
 * editor pages (home, features, pricing, about, contact):
 *  - Text: each text node gets a key from its words — "<page>.tt.<theme>.<hash>"
 *    for page content, "tt.<theme>.g.<hash>" for the header/footer (shared by
 *    every page). A saved value replaces the text. In edit mode the element is
 *    tagged data-fc="<key>" (or the text wrapped in a span) so the editor's
 *    inline bridge can edit it like any Default-theme field.
 *  - Sections: the top-level blocks of the page content are the sections
 *    ("<theme>-<n>", labelled by their first heading; the first is the fixed
 *    hero). "<page>.__hidden" / "<page>.__order" hide and reorder them, and the
 *    discovered list is cached for the editor's Sections panel.
 * Skipped: <script>/<style>/<title>/<textarea>, SVG, form selects, anything
 * inside data-fc-skip (live data such as plan prices) and existing data-fc.
 */
class FrontendThemeEditable
{
    private const VOID = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];
    private const RAW = ['script', 'style', 'textarea', 'title', 'template', 'noscript'];
    private const SKIP = ['svg', 'select', 'option', 'math', 'canvas', 'iframe'];
    private const HEADINGS = ['h1', 'h2', 'h3'];

    public static function cacheKey(string $theme, string $page): string
    {
        return "fts:{$theme}:{$page}";
    }

    /** Sections last discovered for a theme page: slug => ['label'=>, 'removable'=>]. */
    public static function sections(string $theme, string $page): array
    {
        return (array) Cache::get(self::cacheKey($theme, $page), []);
    }

    public static function process(string $html, string $theme): string
    {
        $page = function_exists('fc_page') ? fc_page() : null;
        if (!$page || !in_array($theme, FrontendThemePalette::THEMES, true)) return $html;

        $store = app(FrontendContentStore::class);
        $editing = $store->editing();
        $tokens = self::tokenize($html);
        $n = count($tokens);

        $region = null;         // 'global' | 'main' | null
        $stack = [];            // open elements: ['name'=>, 'skip'=>bool]
        $skip = 0;              // open skipping ancestors
        $mainBase = null;       // stack depth at <!--fc:main-->
        $mainStart = $mainEnd = null;
        $blocks = [];           // ['start'=>i, 'end'=>i, 'label'=>, 'heading'=>]
        $cur = null;            // index into $blocks of the open top-level block
        $headingDepth = 0;

        for ($i = 0; $i < $n; $i++) {
            $t = $tokens[$i];

            if ($t['type'] === 'comment') {
                $c = trim(substr($t['s'], 4, -3));
                if ($c === 'fc:global') $region = 'global';
                elseif ($c === 'fc:main') { $region = 'main'; $mainBase = count($stack); $mainStart = $i; }
                elseif ($c === '/fc:global' || $c === '/fc:main') {
                    if ($c === '/fc:main') $mainEnd = $i;
                    $region = null;
                }
                continue;
            }

            if ($t['type'] === 'tag') {
                $name = $t['name'];
                if ($t['close']) {
                    // pop to the matching element (tolerates unclosed <p>/<li>)
                    for ($k = count($stack) - 1; $k >= 0; $k--) {
                        if ($stack[$k]['name'] === $name) {
                            while (count($stack) > $k) {
                                $el = array_pop($stack);
                                if ($el['skip']) $skip--;
                                if (in_array($el['name'], self::HEADINGS, true)) $headingDepth--;
                            }
                            break;
                        }
                    }
                    if ($region === 'main' && $cur !== null && count($stack) === $mainBase) {
                        $blocks[$cur]['end'] = $i;
                        $cur = null;
                    }
                    continue;
                }
                $isVoid = in_array($name, self::VOID, true) || str_ends_with(rtrim($t['s'], '>'), '/');
                if ($region === 'main' && $cur === null && count($stack) === $mainBase && !in_array($name, self::RAW, true)) {
                    $blocks[] = ['start' => $i, 'end' => $isVoid ? $i : null, 'label' => '', 'heading' => ''];
                    if (!$isVoid) $cur = count($blocks) - 1;
                }
                if ($isVoid) continue;
                $skipHere = in_array($name, self::SKIP, true)
                    || preg_match('/\sdata-fc(?:-skip)?(?:\s|=|>|$)/', $t['s']);
                $stack[] = ['name' => $name, 'skip' => (bool) $skipHere];
                if ($skipHere) $skip++;
                if (in_array($name, self::HEADINGS, true)) $headingDepth++;
                continue;
            }

            if ($t['type'] !== 'text' || $region === null || $skip > 0) continue;

            $norm = trim(preg_replace('/\s+/u', ' ', html_entity_decode($t['s'], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            if ($norm === '' || !preg_match('/[\p{L}\p{N}]/u', $norm)) continue;

            if ($region === 'main' && $cur !== null) {
                if ($headingDepth > 0 && $blocks[$cur]['heading'] === '') $blocks[$cur]['heading'] = $norm;
                if ($blocks[$cur]['label'] === '') $blocks[$cur]['label'] = $norm;
            }

            $hash = substr(md5($norm), 0, 10);
            $key = $region === 'global' ? "tt.{$theme}.g.{$hash}" : "{$page}.tt.{$theme}.{$hash}";
            $val = $store->get($key, null);
            $text = $t['s'];
            if (is_string($val) && trim($val) !== '') {
                preg_match('/^\s*/u', $text, $lead);
                preg_match('/\s*$/u', $text, $trail);
                $text = ($lead[0] ?? '') . e($val) . ($trail[0] ?? '');
            }

            if ($editing) {
                $prev = $tokens[$i - 1] ?? null;
                $next = $tokens[$i + 1] ?? null;
                $leaf = $prev && $next && $prev['type'] === 'tag' && !$prev['close'] && $next['type'] === 'tag'
                    && $next['close'] && $next['name'] === $prev['name']
                    && !in_array($prev['name'], self::VOID, true);
                if ($leaf) {
                    $tokens[$i - 1]['s'] = preg_replace('/\s*(\/?)>$/', ' data-fc="' . $key . '"$1>', $prev['s'], 1);
                } else {
                    $text = '<span data-fc="' . $key . '">' . $text . '</span>';
                }
            }
            $tokens[$i]['s'] = $text;
        }

        // ---- sections ----
        if ($mainStart !== null && $mainEnd !== null && $blocks) {
            $list = [];
            $real = [];
            foreach ($blocks as $bi => $b) {
                if ($b['end'] === null) $b['end'] = $mainEnd - 1;
                $blocks[$bi] = $b;
                $real[] = $bi;
            }
            foreach ($real as $pos => $bi) {
                $slug = $theme . '-' . ($pos + 1);
                $label = $blocks[$bi]['heading'] ?: $blocks[$bi]['label'] ?: ('Section ' . ($pos + 1));
                $label = mb_strimwidth($label, 0, 48, '…');
                $removable = $pos > 0;
                $blocks[$bi]['slug'] = $slug;
                $blocks[$bi]['removable'] = $removable;
                $list[$slug] = ['label' => $label, 'removable' => $removable];
                if ($editing) {
                    $s = $tokens[$blocks[$bi]['start']]['s'];
                    $attr = ' data-fc-section="' . $slug . '" data-fc-section-label="' . e($label) . '"' . ($removable ? '' : ' data-fc-section-fixed="1"');
                    $tokens[$blocks[$bi]['start']]['s'] = preg_replace('/\s*(\/?)>$/', $attr . '$1>', $s, 1);
                }
            }
            if (Cache::get(self::cacheKey($theme, $page)) !== $list) {
                Cache::forever(self::cacheKey($theme, $page), $list);
            }

            $hidden = $store->get("{$page}.__hidden", []);
            $hidden = is_array($hidden) ? $hidden : [];
            $order = $store->get("{$page}.__order", []);
            $order = is_array($order) ? $order : [];

            // Each block owns the loose tokens (whitespace, comments) before it.
            $chunks = [];
            $from = $mainStart + 1;
            foreach ($real as $bi) {
                $b = $blocks[$bi];
                $chunks[$b['slug']] = ['s' => self::join($tokens, $from, $b['end']), 'removable' => $b['removable']];
                $from = $b['end'] + 1;
            }
            $tail = self::join($tokens, $from, $mainEnd - 1);

            $fixed = array_filter($chunks, fn ($c) => !$c['removable']);
            $movable = array_filter($chunks, fn ($c) => $c['removable']);
            $sorted = [];
            foreach ($order as $slug) if (isset($movable[$slug])) $sorted[$slug] = $movable[$slug];
            $sorted += $movable;

            $body = '';
            foreach ($fixed + $sorted as $slug => $c) {
                if ($c['removable'] && in_array($slug, $hidden, true)) continue;
                $body .= $c['s'];
            }
            if ($editing) {
                // Full list (hidden ones too) for the editor's Sections panel.
                $rows = [];
                foreach (array_keys($fixed + $sorted) as $slug) {
                    $rows[] = ['slug' => $slug, 'label' => $list[$slug]['label'], 'removable' => $list[$slug]['removable']];
                }
                $body .= '<script type="application/json" id="fc-theme-sections">'
                    . json_encode($rows, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . '</script>';
            }
            return self::join($tokens, 0, $mainStart) . $body . $tail . self::join($tokens, $mainEnd, count($tokens) - 1);
        }

        return self::join($tokens, 0, count($tokens) - 1);
    }

    private static function join(array $tokens, int $from, int $to): string
    {
        $s = '';
        for ($i = $from; $i <= $to; $i++) $s .= $tokens[$i]['s'] ?? '';
        return $s;
    }

    /** Split HTML into tag / text / comment / raw tokens (raw = script/style/... bodies). */
    private static function tokenize(string $html): array
    {
        $out = [];
        $len = strlen($html);
        $pos = 0;
        while ($pos < $len) {
            $lt = strpos($html, '<', $pos);
            if ($lt === false) { $out[] = ['type' => 'text', 's' => substr($html, $pos)]; break; }
            if ($lt > $pos) $out[] = ['type' => 'text', 's' => substr($html, $pos, $lt - $pos)];

            if (substr($html, $lt, 4) === '<!--') {
                $end = strpos($html, '-->', $lt + 4);
                $end = $end === false ? $len : $end + 3;
                $out[] = ['type' => 'comment', 's' => substr($html, $lt, $end - $lt)];
                $pos = $end;
                continue;
            }
            if (!preg_match('/\G<(\/?)([a-zA-Z][\w:-]*)((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/A', $html, $m, 0, $lt)) {
                $out[] = ['type' => 'text', 's' => '<'];
                $pos = $lt + 1;
                continue;
            }
            $name = strtolower($m[2]);
            $close = $m[1] === '/';
            $out[] = ['type' => 'tag', 's' => $m[0], 'name' => $name, 'close' => $close];
            $pos = $lt + strlen($m[0]);

            if (!$close && in_array($name, self::RAW, true)) {
                $endTag = stripos($html, '</' . $name, $pos);
                if ($endTag === false) $endTag = $len;
                if ($endTag > $pos) $out[] = ['type' => 'raw', 's' => substr($html, $pos, $endTag - $pos)];
                $pos = $endTag;
            }
        }
        return $out;
    }
}
