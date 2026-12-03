<?php

namespace App\Http\Controllers\X;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\Workspace;
use App\Models\XAccount;
use App\Services\X\XService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * X (Twitter) connect flow — OAuth 2.0 Authorization Code + PKCE → callback →
 * disconnect. App credentials resolve workspace-first (BYO ownXApp) then admin
 * SystemSetting (x_client_id / x_client_secret).
 *
 * X is pay-per-use (since Feb 2026): whoever owns the connected X app is billed
 * by X directly, so BYO-app is the norm — the connect empty-state spells this out.
 */
class XConnectController extends Controller
{
    public function index(Request $request)
    {
        return redirect()->route('user.x.posts');
    }

    /** Step 1 — PKCE: stash a code_verifier + state, redirect to X. */
    public function start(Request $request)
    {
        $ws  = $this->workspace($request);
        $app = $this->resolveApp($ws);
        if (! $app) {
            return redirect()->route('user.x.posts')
                ->with('error', __('X is not configured yet. Add your X app keys first.'));
        }

        $state    = Str::random(40);
        $verifier = XService::newCodeVerifier();
        $request->session()->put('x_oauth_state', $state);
        $request->session()->put('x_oauth_verifier', $verifier);

        return redirect()->away(XService::authorizeUrl($app['id'], $this->redirectUri(), $state, $verifier));
    }

    /** Step 2 — callback: exchange code (+ code_verifier) → fetch profile → store. */
    public function callback(Request $request)
    {
        $ws   = $this->workspace($request);
        $app  = $this->resolveApp($ws);
        $back = fn (string $type, string $msg) => redirect()->route('user.x.posts')->with($type, $msg);

        if ($request->filled('error')) {
            return $back('error', __('X connection was cancelled.'));
        }
        if (! $app) {
            return $back('error', __('X is not configured yet.'));
        }
        if ($request->query('state') !== $request->session()->pull('x_oauth_state')) {
            return $back('error', __('Connection expired — please try again.'));
        }

        $verifier = (string) $request->session()->pull('x_oauth_verifier', '');
        $code     = (string) $request->query('code', '');
        if ($code === '' || $verifier === '') {
            return $back('error', __('X returned no authorization code.'));
        }

        $limit = (int) $ws->effectiveLimit('x_accounts', 1);
        if ($limit > 0 && XAccount::forWorkspace($ws->id)->count() >= $limit) {
            return $back('error', __('You have reached your connected X accounts limit.'));
        }

        $tok = XService::exchangeCode($app['id'], $app['secret'], $this->redirectUri(), $code, $verifier);
        if (! $tok) {
            return $back('error', __('Could not complete the X connection. Please try again.'));
        }

        $profile = XService::fetchProfile($tok['access_token']);
        $xUserId = (string) ($profile['id'] ?? '');
        if ($xUserId === '') {
            return $back('error', __('Could not read your X profile. Please try again.'));
        }

        XAccount::updateOrCreate(
            ['workspace_id' => $ws->id, 'x_user_id' => $xUserId],
            [
                'user_id'           => $request->user()->id,
                'username'          => $profile['username'] ?? null,
                'name'              => $profile['name'] ?? null,
                'profile_image_url' => $profile['profile_image_url'] ?? null,
                'access_token'      => $tok['access_token'],
                'refresh_token'     => $tok['refresh_token'] ?: null,
                'token_expires_at'  => now()->addSeconds((int) ($tok['expires_in'] ?? 7200)),
                'scopes'            => array_values(array_filter(explode(' ', (string) ($tok['scope'] ?? '')))),
                'status'            => 'connected',
                'last_error'        => null,
            ]
        );

        return $back('status', __('X account connected.'));
    }

    public function disconnect(Request $request, int $account)
    {
        $ws = $this->workspace($request);
        XAccount::forWorkspace($ws->id)->whereKey($account)->delete();

        return back()->with('status', __('X account disconnected.'));
    }

    /** Save this workspace's OWN X app keys (BYO — X is pay-per-use, so this is the norm). */
    public function saveKeys(Request $request)
    {
        $ws = $this->workspace($request);
        $data = $request->validate([
            'x_client_id'     => 'nullable|string|max:128',
            'x_client_secret' => 'nullable|string|max:191',
        ]);

        $id     = trim((string) ($data['x_client_id'] ?? ''));
        $secret = trim((string) ($data['x_client_secret'] ?? ''));

        $ws->x_client_id = $id !== '' ? $id : null;
        if ($secret !== '') {
            $ws->x_client_secret = $secret;   // encrypted cast
        } elseif ($id === '') {
            $ws->x_client_secret = null;
        }
        $ws->save();

        return back()->with('status', $id !== ''
            ? __('Your X app keys were saved. Now click Connect.')
            : __('Reverted to the platform X app.'));
    }

    // ── helpers ──────────────────────────────────────────────────────────────

    private function workspace(Request $request): Workspace
    {
        return Workspace::findOrFail((int) $request->user()->current_workspace_id);
    }

    private function redirectUri(): string
    {
        return url('/x/callback');
    }

    private function resolveApp(Workspace $ws): ?array
    {
        if ($own = $ws->ownXApp()) {
            return $own;
        }
        $id     = trim((string) SystemSetting::get('x_client_id', ''));
        $secret = trim((string) SystemSetting::get('x_client_secret', ''));

        return ($id !== '' && $secret !== '') ? ['id' => $id, 'secret' => $secret] : null;
    }
}
