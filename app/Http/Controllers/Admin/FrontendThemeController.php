<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Support\FrontendThemePalette;
use Illuminate\Http\Request;

/**
 * Admin > Settings > Frontend theme — pick the public marketing-site theme and
 * recolour it. The theme choice is SystemSetting `frontend.theme`
 * (FrontendController serves frontend.themes.<theme>.* pages); colours are
 * stored per theme by FrontendThemePalette and applied when pages render.
 * Default's colours live in the Frontend editor (Theme panel), so this page
 * links there instead of duplicating them.
 */
class FrontendThemeController extends Controller
{
    public function index(Request $request)
    {
        $active = (string) SystemSetting::get('frontend.theme', 'default');
        $themes = FrontendThemePalette::themes();
        $editing = $request->query('theme', $active);
        if (!isset($themes[$editing])) $editing = 'default';

        $palettes = [];
        foreach (FrontendThemePalette::THEMES as $t) {
            $palettes[$t] = [
                'tokens'  => FrontendThemePalette::tokens($t),
                'values'  => FrontendThemePalette::values($t),
                'changed' => count(FrontendThemePalette::overrides($t)),
            ];
        }

        return view('admin.settings.frontend-theme', compact('active', 'themes', 'editing', 'palettes'));
    }

    public function update(Request $request)
    {
        $theme = (string) $request->input('frontend_theme', 'default');
        if (!array_key_exists($theme, FrontendThemePalette::themes())) {
            $theme = 'default';
        }
        SystemSetting::set('frontend.theme', $theme, 'string', 'Active public marketing-site theme (default | classic | modern | pulse).');

        if (in_array($theme, FrontendThemePalette::THEMES, true)) {
            FrontendThemePalette::save($theme, (array) $request->input('colors.' . $theme, []));
        }

        \App\Support\Audit::log('admin.settings.frontend_theme_updated', ['theme' => $theme]);

        return redirect()->route('admin.settings.frontend-theme', ['theme' => $theme])
            ->with('status', __(':theme theme saved and live on your site.', ['theme' => ucfirst($theme)]));
    }

    public function reset(Request $request, string $theme)
    {
        abort_unless(in_array($theme, FrontendThemePalette::THEMES, true), 404);
        FrontendThemePalette::save($theme, []);
        \App\Support\Audit::log('admin.settings.frontend_theme_colours_reset', ['theme' => $theme]);

        return redirect()->route('admin.settings.frontend-theme', ['theme' => $theme])
            ->with('status', __(':theme colours reset to the original design.', ['theme' => ucfirst($theme)]));
    }
}
