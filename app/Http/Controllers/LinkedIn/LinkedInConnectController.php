<?php

namespace App\Http\Controllers\LinkedIn;

use App\Http\Controllers\Controller;
use App\Models\LinkedInAccount;
use App\Models\SystemSetting;
use App\Models\Workspace;
use App\Services\LinkedIn\LinkedInService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * LinkedIn connect flow — OAuth authorize → callback → disconnect. App
 * credentials resolve workspace-first (BYO ownLinkedInApp) then admin
 * SystemSetting (linkedin_client_id / linkedin_client_secret), mirroring the
 * Threads connect resolution order.
 *
 * P1 connects the authenticated member's PROFILE (self-serve: Sign In with
 * LinkedIn + Share on LinkedIn). Company Pages are opt-in (admin sets
 * linkedin_org_enabled once the Community Management product is approved); only
 * then do we request the org scopes and offer the member's admin pages.
 */
class LinkedInConnectController extends Controller
{
    /** Landing → the composer/posts page (connect lives in its empty state + here). */
    public function index(Request $request)
    {
        return redirect()->route('user.linkedin.posts');
    }

    /** Step 1 — redirect to the LinkedIn authorization window. */
    public function start(Request $request)
    {
        $ws  = $this->workspace($request);
        $app = $this->resolveApp($ws);
        if (! $app) {
            return redirect()->route('user.linkedin.posts')
                ->with('error', __('LinkedIn is not configured yet. Add your LinkedIn app keys first.'));
        }

        $state = Str::random(40);
        $request->session()->put('linkedin_oauth_state', $state);

        return redirect()->away(
            LinkedInService::authorizeUrl($app['id'], $this->redirectUri(), $state, $this->orgEnabled())
        );
    }

    /** Step 2 — OAuth callback: exchange code → fetch profile → store account. */
    public function callback(Request $request)
    {
        $ws   = $this->workspace($request);
        $app  = $this->resolveApp($ws);
        $back = fn (string $type, string $msg) => redirect()->route('user.linkedin.posts')->with($type, $msg);

        if ($request->filled('error')) {
            return $back('error', __('LinkedIn connection was cancelled.'));
        }
        if (! $app) {
            return $back('error', __('LinkedIn is not configured yet.'));
        }
        if ($request->query('state') !== $request->session()->pull('linkedin_oauth_state')) {
            return $back('error', __('Connection expired — please try again.'));
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return $back('error', __('LinkedIn returned no authorization code.'));
        }

        // Account-limit guard (counts profile + page rows).
        $limit = (int) $ws->effectiveLimit('linkedin_accounts', 1);
        if ($limit > 0 && LinkedInAccount::forWorkspace($ws->id)->count() >= $limit) {
            return $back('error', __('You have reached your connected LinkedIn accounts limit.'));
        }

        $tok = LinkedInService::exchangeCode($app['id'], $app['secret'], $this->redirectUri(), $code);
        if (! $tok) {
            return $back('error', __('Could not complete the LinkedIn connection. Please try again.'));
        }

        $profile = LinkedInService::fetchProfile($tok['access_token']);
        $memberId = (string) ($profile['sub'] ?? '');
        if ($memberId === '') {
            return $back('error', __('Could not read your LinkedIn profile. Please try again.'));
        }

        $expiresIn = (int) ($tok['expires_in'] ?? 5184000);

        LinkedInAccount::updateOrCreate(
            ['workspace_id' => $ws->id, 'member_id' => $memberId, 'type' => 'person', 'org_urn' => null],
            [
                'user_id'          => $request->user()->id,
                'name'             => $profile['name'] ?? null,
                'profile_pic_url'  => $profile['picture'] ?? null,
                'access_token'     => $tok['access_token'],
                'refresh_token'    => $tok['refresh_token'] ?? null,
                'token_expires_at' => now()->addSeconds($expiresIn),
                'scopes'           => array_values(array_filter(explode(' ', (string) ($tok['scope'] ?? '')))),
                'status'           => 'connected',
                'last_error'       => null,
            ]
        );

        return $back('status', __('LinkedIn profile connected.'));
    }

    public function disconnect(Request $request, int $account)
    {
        $ws = $this->workspace($request);
        LinkedInAccount::forWorkspace($ws->id)->whereKey($account)->delete();

        return back()->with('status', __('LinkedIn account disconnected.'));
    }

    /**
     * Sync the member's admin Company Pages into connectable org accounts.
     * Uses a connected PROFILE account's token (it already carries the org
     * scopes when linkedin_org_enabled requested them). Only available when the
     * admin enabled Company Page posting.
     */
    public function syncPages(Request $request)
    {
        $ws = $this->workspace($request);
        if (! $this->orgEnabled()) {
            return back()->with('error', __('Company Page posting is not enabled on this platform.'));
        }

        $person = LinkedInAccount::forWorkspace($ws->id)->where('type', 'person')->connected()->orderByDesc('id')->first();
        if (! $person) {
            return back()->with('error', __('Connect your LinkedIn profile first, then sync Company Pages.'));
        }

        $orgs = (new LinkedInService($person))->organizations();
        if (empty($orgs)) {
            return back()->with('error', __('No Company Pages found that you administer — or the Community Management product is not approved for the app yet.'));
        }

        $limit = (int) $ws->effectiveLimit('linkedin_accounts', 1);
        $count = 0;
        foreach ($orgs as $org) {
            if ($limit > 0 && LinkedInAccount::forWorkspace($ws->id)->count() >= $limit
                && ! LinkedInAccount::forWorkspace($ws->id)->where('org_urn', $org['urn'])->exists()) {
                break;   // would exceed the account cap
            }
            LinkedInAccount::updateOrCreate(
                ['workspace_id' => $ws->id, 'member_id' => $person->member_id, 'type' => 'organization', 'org_urn' => $org['urn']],
                [
                    'user_id'          => $request->user()->id,
                    'org_name'         => $org['name'],
                    'name'             => $org['name'],
                    'access_token'     => $person->access_token,    // member token — carries org scopes
                    'refresh_token'    => $person->refresh_token,
                    'token_expires_at' => $person->token_expires_at,
                    'scopes'           => $person->scopes,
                    'status'           => 'connected',
                    'last_error'       => null,
                ]
            );
            $count++;
        }

        return back()->with('status', trans_choice(':count Company Page connected.|:count Company Pages connected.', $count, ['count' => $count]));
    }

    /** Save this workspace's OWN LinkedIn app keys (BYO — takes priority over admin). */
    public function saveKeys(Request $request)
    {
        $ws = $this->workspace($request);
        $data = $request->validate([
            'linkedin_client_id'     => 'nullable|string|max:128',
            'linkedin_client_secret' => 'nullable|string|max:191',
        ]);

        $id     = trim((string) ($data['linkedin_client_id'] ?? ''));
        $secret = trim((string) ($data['linkedin_client_secret'] ?? ''));

        $ws->linkedin_client_id = $id !== '' ? $id : null;
        if ($secret !== '') {
            $ws->linkedin_client_secret = $secret;   // encrypted cast
        } elseif ($id === '') {
            $ws->linkedin_client_secret = null;       // id cleared → drop the secret too
        }
        $ws->save();

        return back()->with('status', $id !== ''
            ? __('Your LinkedIn app keys were saved. Now click Connect.')
            : __('Reverted to the platform LinkedIn app.'));
    }

    // ── helpers ──────────────────────────────────────────────────────────────

    private function workspace(Request $request): Workspace
    {
        return Workspace::findOrFail((int) $request->user()->current_workspace_id);
    }

    private function redirectUri(): string
    {
        return url('/linkedin/callback');
    }

    /** Company-page posting is opt-in (needs the Community Management product). */
    private function orgEnabled(): bool
    {
        return (bool) SystemSetting::get('linkedin_org_enabled', false);
    }

    /** Workspace BYO app first, else admin SystemSetting. Returns ['id','secret'] or null. */
    private function resolveApp(Workspace $ws): ?array
    {
        if ($own = $ws->ownLinkedInApp()) {
            return $own;
        }
        $id     = trim((string) SystemSetting::get('linkedin_client_id', ''));
        $secret = trim((string) SystemSetting::get('linkedin_client_secret', ''));

        return ($id !== '' && $secret !== '') ? ['id' => $id, 'secret' => $secret] : null;
    }
}
