<?php

namespace App\Services\LinkedIn;

use App\Models\LinkedInAccount;
use App\Models\SystemSetting;
use App\Models\Workspace;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Keeps LinkedIn access tokens (~60d) usable. Fires INLINE, cache-gated, from
 * the LinkedIn pages — same pattern as the Threads token sweeper.
 *
 * IMPORTANT: LinkedIn only issues PROGRAMMATIC refresh tokens to approved
 * partners. A self-serve app gets no refresh_token, so there is nothing to
 * refresh — we just flag the account as `expiring` once it enters the runway so
 * the UI can prompt the member to reconnect (a silent re-auth if they are still
 * signed in to LinkedIn). When a refresh_token DOES exist, we use it.
 */
class LinkedInTokenRefreshSweeper
{
    private const RUNWAY_DAYS = 7;   // start prompting / refreshing when <= this many days remain

    public function run(): void
    {
        if (! Cache::add('linkedin_token_refresh_lock', 1, 3600)) {
            return;
        }

        LinkedInAccount::query()
            ->whereIn('status', ['connected', 'expiring'])
            ->whereNotNull('access_token')
            ->whereNotNull('token_expires_at')
            ->where('token_expires_at', '<=', now()->addDays(self::RUNWAY_DAYS))
            ->orderBy('token_expires_at')
            ->limit(25)
            ->get()
            ->each(fn (LinkedInAccount $a) => $this->handleOne($a));
    }

    public function handleOne(LinkedInAccount $account): void
    {
        // Already expired → retire (cannot post until reconnected).
        if ($account->token_expires_at && $account->token_expires_at->isPast()) {
            $account->update(['status' => 'expired', 'last_error' => 'LinkedIn token expired — reconnect']);
            return;
        }

        // Partner programmatic-refresh path.
        $refresh = (string) ($account->refresh_token ?? '');
        if ($refresh !== '') {
            $app = $this->resolveApp($account);
            if ($app) {
                try {
                    $res = LinkedInService::refreshToken($app['id'], $app['secret'], $refresh);
                    if ($res) {
                        $account->update([
                            'access_token'     => $res['access_token'],
                            'refresh_token'    => $res['refresh_token'] ?? $refresh,
                            'token_expires_at' => now()->addSeconds((int) $res['expires_in']),
                            'status'           => 'connected',
                            'last_error'       => null,
                        ]);
                        return;
                    }
                } catch (\Throwable $e) {
                    Log::warning('[LINKEDIN] token refresh threw: ' . $e->getMessage(), ['account' => $account->id]);
                }
            }
        }

        // No refresh token (self-serve) or refresh failed → flag for reconnect.
        $account->update([
            'status'     => 'expiring',
            'last_error' => 'LinkedIn access expires soon — reconnect to keep posting',
        ]);
    }

    /** Workspace BYO app first, else admin SystemSetting. Returns ['id','secret'] or null. */
    private function resolveApp(LinkedInAccount $account): ?array
    {
        $ws = Workspace::find($account->workspace_id);
        if ($ws && ($own = $ws->ownLinkedInApp())) {
            return $own;
        }
        $id     = trim((string) SystemSetting::get('linkedin_client_id', ''));
        $secret = trim((string) SystemSetting::get('linkedin_client_secret', ''));

        return ($id !== '' && $secret !== '') ? ['id' => $id, 'secret' => $secret] : null;
    }
}
