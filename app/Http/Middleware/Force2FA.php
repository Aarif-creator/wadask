<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bounces an authenticated user to the 2FA setup screen when policy
 * requires it AND the user hasn't confirmed 2FA yet.
 *
 * Triggered policies (any TRUE bounces the user):
 *   security.require_2fa_for_all
 *   security.require_2fa_for_admins  (and user->role is admin/super-admin/support-admin)
 *   security.require_2fa_for_owners  (and user owns a workspace)
 *
 * Bypassed: /login, /logout, EXACT /settings (the 2FA tab), /register/*, and
 * any path containing /2fa or /two-factor. Sensitive /settings sub-routes
 * (export, workspace-delete, aikeys, sessions) are NOT bypassed. AJAX callers
 * get a 403 JSON instead of a redirect. Only enforces during web (session)
 * requests — APIs are token-auth and out of scope here.
 */
class Force2FA
{
    public function handle(Request $request, Closure $next): Response
    {
        // No DB before install — skip (resolving the user hits `users`).
        if (! is_file(storage_path('installed'))) return $next($request);

        $user = $request->user();
        if (! $user || $user->two_factor_confirmed_at) {
            return $next($request);
        }

        // Don't bounce while user is mid-setup or signing out.
        //
        // /settings MUST be here: this middleware redirects to
        // /settings?tab=security (below), and a guarded destination redirects
        // to itself forever — ERR_TOO_MANY_REDIRECTS the moment a 2FA policy
        // is switched on. The query string is invisible to $request->path()
        // (which returns just "settings"), so the /2fa check never caught it
        // either. The whole point of that page is to let the user enable 2FA,
        // so it cannot require 2FA to reach.
        $path = '/' . ltrim($request->path(), '/');
        // EXACT-match the pages an authenticated-but-unconfirmed user must still
        // reach. /settings is exact ON PURPOSE: the 2FA tab lives at
        // /settings?tab=security (the ?query is invisible to path()), but its
        // sub-routes — /settings/export/*, /settings/workspace (DELETE),
        // /settings/aikeys/*, /settings/sessions/* — are sensitive and MUST NOT
        // be reachable under a 2FA mandate. The old str_starts_with('/settings')
        // exempted ALL of them (the bypass bug). The dropped '/password' matched
        // no real route (resets live at /forgot-password, /reset-password) and
        // '/email' wrongly exempted the email-integration routes.
        $exactBypass = ['/login', '/logout', '/settings'];
        if (in_array($path, $exactBypass, true)) return $next($request);
        // Onboarding steps a just-registered user completes while logged in.
        // Boundary-safe: '/register' or '/register/...', never '/registerx'.
        if ($path === '/register' || str_starts_with($path, '/register/')) return $next($request);
        // The 2FA enable/disable/setup endpoints, wherever they are mounted
        // (/2fa/enable, /2fa/disable, /settings/2fa/*, /two-factor/*).
        if (str_contains($path, '/2fa') || str_contains($path, '/two-factor')) {
            return $next($request);
        }

        // Policy lookup.
        $forAll    = (bool) SystemSetting::get('security.require_2fa_for_all', false);
        $forAdmins = (bool) SystemSetting::get('security.require_2fa_for_admins', false);
        $forOwners = (bool) SystemSetting::get('security.require_2fa_for_owners', false);

        $role     = strtolower((string) ($user->role ?? ''));
        $isAdmin  = in_array($role, ['admin', 'super_admin', 'super-admin', 'support_admin', 'support-admin'], true);
        $isOwner  = false;
        if ($forOwners && method_exists($user, 'ownedWorkspaces')) {
            try { $isOwner = $user->ownedWorkspaces()->exists(); } catch (\Throwable) {}
        }

        $shouldEnforce = $forAll || ($forAdmins && $isAdmin) || ($forOwners && $isOwner);
        if (! $shouldEnforce) {
            return $next($request);
        }

        // AJAX/JSON callers get a clean 403 instead of a 302-to-HTML they can't
        // follow (the middleware always redirected before, so an XHR to any
        // now-guarded route would silently fail).
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'      => false,
                'code'    => 'two_factor_required',
                'message' => __('Two-factor authentication is required by your administrator. Please enable it in Settings → Security to continue.'),
            ], 403);
        }

        // Bounce to the existing user-side 2FA settings tab — that's where
        // the enableTwoFactor() flow already lives.
        return redirect()->to('/settings?tab=security')
            ->with('warning', __('Two-factor authentication is required by your administrator. Please enable it to continue.'));
    }
}
