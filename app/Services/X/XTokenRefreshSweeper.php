<?php

namespace App\Services\X;

use App\Models\SystemSetting;
use App\Models\Workspace;
use App\Models\XAccount;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Keeps X (Twitter) access tokens fresh. X access tokens live only ~2h, so this
 * runs on a SHORT runway (unlike the Threads/LinkedIn 60-day tokens). Fires
 * INLINE, cache-gated, from the X pages — and the publish path calls
 * ensureFresh() just-in-time right before posting.
 *
 * X refresh tokens ROTATE (single-use): each refresh returns a new refresh_token
 * and invalidates the old, so the cache lock + just-in-time refresh keep a single
 * writer. offline.access must have been granted or there is no refresh token.
 */
class XTokenRefreshSweeper
{
    private const RUNWAY_MINUTES = 40;   // proactively refresh when <= this many minutes remain

    public function run(): void
    {
        // Short lock — 2h tokens need refreshing far more often than daily.
        if (! Cache::add('x_token_refresh_lock', 1, 300)) {
            return;
        }

        XAccount::query()
            ->where('status', 'connected')
            ->whereNotNull('access_token')
            ->whereNotNull('refresh_token')
            ->whereNotNull('token_expires_at')
            ->where('token_expires_at', '<=', now()->addMinutes(self::RUNWAY_MINUTES))
            ->orderBy('token_expires_at')
            ->limit(25)
            ->get()
            ->each(fn (XAccount $a) => $this->refreshOne($a));
    }

    /** Just-in-time: refresh only if the token is already within 5 min of expiry. */
    public function ensureFresh(XAccount $account): void
    {
        if ($account->token_expires_at && $account->token_expires_at->greaterThan(now()->addMinutes(5))) {
            return;
        }
        $this->refreshOne($account);
    }

    public function refreshOne(XAccount $account): void
    {
        $refresh = (string) ($account->refresh_token ?? '');

        // No refresh token (offline.access not granted) and already expired → retire.
        if ($refresh === '') {
            if ($account->token_expires_at && $account->token_expires_at->isPast()) {
                $account->update(['status' => 'expired', 'last_error' => 'X token expired — reconnect (grant offline.access)']);
            }
            return;
        }

        $app = $this->resolveApp($account);
        if (! $app) {
            return;
        }

        try {
            $res = XService::refreshToken($app['id'], $app['secret'], $refresh);
            if ($res) {
                $account->update([
                    'access_token'     => $res['access_token'],
                    // X rotates the refresh token — keep the new one (fall back to old if absent).
                    'refresh_token'    => $res['refresh_token'] !== '' ? $res['refresh_token'] : $refresh,
                    'token_expires_at' => now()->addSeconds((int) $res['expires_in']),
                    'status'           => 'connected',
                    'last_error'       => null,
                ]);
            } elseif ($account->token_expires_at && $account->token_expires_at->isPast()) {
                $account->update(['status' => 'expired', 'last_error' => 'X token refresh failed — reconnect']);
            }
        } catch (\Throwable $e) {
            Log::warning('[X] token refresh threw: ' . $e->getMessage(), ['account' => $account->id]);
        }
    }

    /** Workspace BYO app first, else admin SystemSetting. Returns ['id','secret'] or null. */
    private function resolveApp(XAccount $account): ?array
    {
        $ws = Workspace::find($account->workspace_id);
        if ($ws && ($own = $ws->ownXApp())) {
            return $own;
        }
        $id     = trim((string) SystemSetting::get('x_client_id', ''));
        $secret = trim((string) SystemSetting::get('x_client_secret', ''));

        return ($id !== '' && $secret !== '') ? ['id' => $id, 'secret' => $secret] : null;
    }
}
