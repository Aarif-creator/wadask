<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Public marketing surface.
 *
 * Renders the homepage / features / pricing pages that live at /, /features,
 * /pricing. Authed visitors hitting `/` get redirected to /home which fans
 * out to dashboard or team-inbox based on role — the marketing page is
 * strictly for guests.
 *
 * Auth-dashboard pricing (live $packages, yearly toggle, wallet credits)
 * lives at /account/plans and is served by PricingController, not this
 * controller.
 */
class FrontendController extends Controller
{
    /**
     * Resolve a frontend view through the ACTIVE public-site theme. The admin
     * picks the theme at /admin/settings (SystemSetting `frontend.theme`:
     * default | classic | modern). A themed override at
     * frontend.themes.<theme>.<name> wins when it exists; otherwise we fall back
     * to the default frontend.<name>, so a theme can ship page-by-page without
     * 500ing on the pages it hasn't styled yet.
     */
    public static function frontendView(string $name): string
    {
        $theme = (string) \App\Models\SystemSetting::get('frontend.theme', 'default');
        if ($theme !== '' && $theme !== 'default') {
            $candidate = 'frontend.themes.' . $theme . '.' . $name;
            if (view()->exists($candidate)) {
                return $candidate;
            }
        }

        return 'frontend.' . $name;
    }

    protected function fv(string $name): string
    {
        return self::frontendView($name);
    }

    /**
     * A theme's own JS file with the admin's colour overrides applied (see
     * FrontendThemePalette). Only that theme's frontend-*.js files are served.
     */
    public function themeJs(string $theme, string $file)
    {
        $path = public_path('js/' . $file);
        $ownFile = str_starts_with($file, 'frontend-' . $theme)
            || ($theme === 'pulse' && in_array($file, ['frontend-modern.js', 'frontend-theme-features.js'], true));
        abort_unless($ownFile && is_file($path), 404);

        return response(\App\Support\FrontendThemePalette::apply((string) file_get_contents($path), $theme), 200, [
            'Content-Type'  => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    public function home(Request $request)
    {
        // A verified storefront CUSTOM DOMAIN (or storefront subdomain) must serve
        // the SHOP at the root — not the platform's marketing homepage. Without
        // this, a client who CNAME'd shop.their-domain.com at us saw OUR landing
        // page instead of their store. Runs BEFORE the frontend kill-switch so
        // storefronts keep working even when the marketing site is turned off.
        $storefront = app(\App\Http\Controllers\StorefrontPublicController::class)->storefrontForHost($request);
        if ($storefront) {
            return app(\App\Http\Controllers\StorefrontPublicController::class)->index($request);
        }

        // White-label tenant domain (Phase 2): NEVER show the platform's marketing
        // homepage on a client's branded domain. With no shop to render at the
        // root, send guests to that domain's login and authed members to the app.
        if (\App\Http\Middleware\ResolveTenantDomain::isTenant()) {
            return \Illuminate\Support\Facades\Auth::check()
                ? redirect()->to('/dashboard')
                : redirect()->route('login');
        }

        // Frontend kill-switch (admin → /admin/frontend toggle). When OFF, the
        // public HOMEPAGE redirects straight to login (guests) / the app
        // (authed) — but every OTHER page (privacy, terms, legal, pricing…)
        // keeps working. An admin previewing in the live editor (?fc_edit=1)
        // is exempt so the homepage stays editable.
        $editing = $request->boolean('fc_edit') && \Illuminate\Support\Facades\Auth::check();
        if (! (bool) \App\Models\SystemSetting::get('frontend_enabled', true) && ! $editing) {
            return \Illuminate\Support\Facades\Auth::check()
                ? redirect()->route('home')
                : redirect()->route('login');
        }

        return view($this->fv('home'));
    }

    public function features(Request $request)
    {
        return view($this->fv('features'));
    }

    public function pricing(Request $request)
    {
        $availableCurrencies = \App\Models\Currency::active()->orderBy('name')->get();
        $defaultCurrency = strtoupper((string) \App\Models\SystemSetting::get('default_currency', 'INR'));
        $requestedCurrency = strtoupper(trim((string) $request->get('currency', session('pricing_currency', ''))));

        if ($requestedCurrency && $availableCurrencies->contains('code', $requestedCurrency)) {
            $selectedCurrency = $requestedCurrency;
            session(['pricing_currency' => $selectedCurrency]);
        } else {
            $selectedCurrency = optional(auth()->user()?->currentWorkspace)->currency ?: $defaultCurrency;
            if (!$availableCurrencies->contains('code', $selectedCurrency) && $availableCurrencies->isNotEmpty()) {
                $selectedCurrency = $availableCurrencies->first()->code;
            }
        }

        return view($this->fv('pricing'), [
            'selectedCurrency'    => $selectedCurrency,
            'availableCurrencies' => $availableCurrencies,
        ]);
    }

    public function about(Request $request)
    {
        return view($this->fv('about'));
    }

    public function contact(Request $request)
    {
        return view($this->fv('contact'));
    }

    /**
     * Public blog index — published posts, newest first, optional ?category=
     * and ?q= search. Paginated.
     */
    public function blogIndex(Request $request)
    {
        $query = \App\Models\BlogPost::published()->with('category')->latest('published_at');

        if ($slug = trim((string) $request->get('category', ''))) {
            $cat = \App\Models\BlogCategory::where('slug', $slug)->first();
            if ($cat) {
                $query->where('category_id', $cat->id);
            }
        }
        if ($s = trim((string) $request->get('q', ''))) {
            $esc = addcslashes($s, '%_\\');
            $query->where(fn ($w) => $w->where('title', 'like', "%{$esc}%")->orWhere('excerpt', 'like', "%{$esc}%"));
        }

        return view($this->fv('blog.index'), [
            'posts'      => $query->paginate(9)->withQueryString(),
            'categories' => \App\Models\BlogCategory::orderBy('name')->get(),
            'featured'   => \App\Models\BlogPost::published()->where('is_featured', true)->latest('published_at')->first(),
            'activeCategory' => $request->get('category', ''),
        ]);
    }

    /** Public blog post detail. Increments views; 404 on draft/missing. */
    public function blogShow(Request $request, string $slug)
    {
        $post = \App\Models\BlogPost::published()->with('category')->where('slug', $slug)->first();
        abort_unless($post, 404);

        // Cheap view counter (no model events / timestamps touched).
        \App\Models\BlogPost::whereKey($post->id)->update(['views' => $post->views + 1]);

        $related = \App\Models\BlogPost::published()
            ->where('id', '!=', $post->id)
            ->when($post->category_id, fn ($q) => $q->where('category_id', $post->category_id))
            ->latest('published_at')->limit(3)->get();

        return view($this->fv('blog.show'), compact('post', 'related'));
    }

    /*
     * Legal pages — SaaS-CRM standard set. Content is fully admin-editable
     * via /admin/legal-pages (legal_pages table); the shared
     * <x-frontend.legal-page> component supplies the hero + TOC + chrome.
     */
    public function terms(Request $request)          { return $this->legal('terms'); }
    public function privacy(Request $request)        { return $this->legal('privacy'); }
    public function dataDeletion(Request $request)   { return $this->legal('data-deletion'); }
    public function refund(Request $request)         { return $this->legal('refund'); }
    public function cookies(Request $request)        { return $this->legal('cookies'); }
    public function acceptableUse(Request $request)  { return $this->legal('acceptable-use'); }

    /**
     * Render a legal page from the DB. Hidden pages 404; if the row is
     * missing entirely (fresh install before the seeder ran) we fall back to
     * the original hardcoded blade so the page never breaks.
     */
    private function legal(string $slug)
    {
        $page = \App\Models\LegalPage::where('slug', $slug)->first();

        if ($page && ! $page->is_published) {
            abort(404);
        }
        if ($page) {
            return view($this->fv('legal.dynamic'), ['page' => $page]);
        }

        return view($this->fv('legal.' . $slug));
    }
}
