<?php

namespace App\Http\Controllers\Email;

use App\Http\Controllers\Controller;
use App\Models\EmailAccount;
use App\Services\Email\MailReader;
use App\Services\Email\MailSender;
use App\Services\Email\OAuth\AbstractOAuthProvider;
use App\Services\Email\OAuth\GoogleOAuth;
use App\Services\Email\OAuth\TokenResolver;
use App\Services\Email\Providers;
use App\Services\PlanLimitGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Connect / pause / remove a native email mailbox, and poll one on demand.
 *
 * The native email channel: a workspace signs in to its own mailbox over IMAP
 * (read) and SMTP (send), the way a desktop client does — no external MailTrixy
 * bridge. Everything here answers JSON so the connect sheet on the Channels page
 * stays on-page (no reload), matching how the WhatsApp device connect works.
 */
class EmailConnectController extends Controller
{
    /**
     * POST /email/connect — verify a mailbox's credentials and store it.
     *
     * Verifies BOTH halves before saving: a mailbox with valid IMAP but a wrong
     * SMTP host would otherwise report "Connected" and fail on the first reply.
     */
    public function store(Request $request): JsonResponse
    {
        PlanLimitGuard::feature(Auth::user()?->currentWorkspace, 'access_email');

        $wsId = (int) (Auth::user()->current_workspace_id ?? 0);
        if ($wsId <= 0) {
            return response()->json(['ok' => false, 'error' => 'Pick or create a workspace first.'], 422);
        }

        $data = $request->validate([
            'provider'      => 'nullable|string|max:32',
            'region'        => 'nullable|string|max:16',
            'email_address' => 'required|email|max:191',
            'display_name'  => 'nullable|string|max:191',
            'app_password'  => 'required|string|max:512',
            'imap_host'     => 'nullable|string|max:191',
            'imap_port'     => 'nullable|integer|min:1|max:65535',
            'smtp_host'     => 'nullable|string|max:191',
            'smtp_port'     => 'nullable|integer|min:1|max:65535',
            'imap_username' => 'nullable|string|max:191',
            'smtp_username' => 'nullable|string|max:191',
            'backfill_days' => 'nullable|integer|min:0|max:3650',
        ]);

        $providerKey = in_array($data['provider'] ?? '', Providers::keys(), true) ? $data['provider'] : 'other';
        $presets     = Providers::defaultsFor($providerKey, $data['region'] ?? null);

        // Form values win over presets; a preset fills only what was left blank.
        $imapHost = trim((string) ($data['imap_host'] ?? '')) ?: (string) ($presets['imap_host'] ?? '');
        $smtpHost = trim((string) ($data['smtp_host'] ?? '')) ?: (string) ($presets['smtp_host'] ?? '');
        $imapPort = (int) ($data['imap_port'] ?? 0) ?: (int) ($presets['imap_port'] ?? 993);
        $smtpPort = (int) ($data['smtp_port'] ?? 0) ?: (int) ($presets['smtp_port'] ?? 465);

        if ($smtpHost === '') {
            return response()->json([
                'ok' => false,
                'error' => 'Enter the SMTP server hostname for this mailbox.',
            ], 422);
        }

        // Build an unsaved account to verify against — nothing is stored until
        // both halves answer.
        $box = EmailAccount::firstOrNew([
            'workspace_id'  => $wsId,
            'email_address' => strtolower(trim($data['email_address'])),
        ]);

        $box->fill([
            'connected_by'    => Auth::id(),
            'provider'        => $providerKey,
            'auth_method'     => 'password',
            'display_name'    => trim((string) ($data['display_name'] ?? '')) ?: null,
            'app_password'    => $data['app_password'],
            'imap_host'       => $imapHost,
            'imap_port'       => $imapPort,
            'imap_encryption' => (string) ($presets['imap_encryption'] ?? 'ssl'),
            'smtp_host'       => $smtpHost,
            'smtp_port'       => $smtpPort,
            'smtp_encryption' => (string) ($presets['smtp_encryption'] ?? ($smtpPort === 587 ? 'starttls' : 'ssl')),
            'imap_username'   => trim((string) ($data['imap_username'] ?? '')) ?: null,
            'smtp_username'   => trim((string) ($data['smtp_username'] ?? '')) ?: null,
            'verify_tls'      => (bool) ($presets['verify_tls'] ?? true),
            'mailbox'         => 'INBOX',
            'backfill_days'   => (int) ($data['backfill_days'] ?? 0),
        ]);

        // Device cap — only on a brand-new mailbox.
        if (! $box->exists) {
            try {
                PlanLimitGuard::check(
                    Auth::user()->currentWorkspace,
                    'device_limit',
                    EmailAccount::query()->where('workspace_id', $wsId)->count(),
                );
            } catch (\App\Exceptions\PlanLimitReachedException $e) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
            }
        }

        // 1) IMAP — can we read? Skipped when imap_host is blank (send-only SMTP).
        if ($imapHost !== '') {
            $imap = (new MailReader($box))->verify();
            if (! $imap['ok']) {
                return response()->json(['ok' => false, 'error' => $imap['error'] ?? 'Could not sign in to the IMAP server.'], 422);
            }
        }

        // 2) SMTP — can we send? (Separate credentials path on many hosts.)
        $smtp = (new MailSender($box))->verify();
        if (! $smtp['ok']) {
            return response()->json(['ok' => false, 'error' => $smtp['error'] ?? 'Could not sign in to the SMTP server.'], 422);
        }

        $box->active       = true;
        $box->last_error   = null;
        $box->connected_at = now();
        $box->save();

        \App\Services\WorkspaceEngine::flush();

        return response()->json([
            'ok'      => true,
            'message' => $imapHost === ''
                ? 'Mailbox ' . $box->email_address . ' connected (send-only SMTP).'
                : 'Mailbox ' . $box->email_address . ' connected.',
            'account' => [
                'id'            => $box->id,
                'email_address' => $box->email_address,
                'label'         => $box->label(),
                'provider'      => $box->provider,
            ],
        ]);
    }

    /** POST /email/{id}/toggle — pause / resume a mailbox. */
    public function toggle(int $id): JsonResponse
    {
        $box = $this->owned($id);
        if (! $box) {
            return response()->json(['ok' => false, 'error' => 'Mailbox not found.'], 404);
        }
        if (trim((string) $box->imap_host) === '') {
            return response()->json([
                'ok'      => false,
                'error'   => 'This mailbox is configured for send-only (SMTP) and has no IMAP server.',
                'message' => 'Send-only (SMTP) mailbox — incoming mail polling is disabled.',
            ], 422);
        }

        $box->active = ! $box->active;
        $box->save();
        \App\Services\WorkspaceEngine::flush();

        return response()->json(['ok' => true, 'active' => $box->active]);
    }

    /** DELETE /email/{id} — remove a mailbox. */
    public function destroy(int $id): JsonResponse
    {
        $box = $this->owned($id);
        if (! $box) {
            return response()->json(['ok' => false, 'error' => 'Mailbox not found.'], 404);
        }
        if (trim((string) $box->imap_host) === '') {
            return response()->json([
                'ok'      => false,
                'error'   => 'This mailbox is configured for send-only (SMTP) and has no IMAP server.',
                'message' => 'Send-only (SMTP) mailbox — incoming mail polling is disabled.',
            ], 422);
        }

        // Best effort: Google can genuinely revoke, Microsoft cannot. Either way
        // our copy of the tokens goes when the row is deleted.
        $driver = TokenResolver::for($box);
        if ($driver instanceof GoogleOAuth && $box->oauth_refresh_token) {
            try {
                $driver->revoke((string) $box->oauth_refresh_token);
            } catch (\Throwable $e) {
                Log::warning('[EMAIL] revoke failed: ' . $e->getMessage());
            }
        }

        \App\Models\Conversation::purgeForAccount((int) $box->workspace_id, 'email', 'email:' . $box->id . ':');
        $box->delete();
        \App\Services\WorkspaceEngine::flush();

        return response()->json(['ok' => true]);
    }

    /** POST /email/{id}/fetch — poll this mailbox right now ("Check mail"). */
    public function fetch(int $id): JsonResponse
    {
        $box = $this->owned($id);
        if (! $box) {
            return response()->json(['ok' => false, 'error' => 'Mailbox not found.'], 404);
        }
        if (trim((string) $box->imap_host) === '') {
            return response()->json([
                'ok'      => false,
                'error'   => 'This mailbox is configured for send-only (SMTP) and has no IMAP server.',
                'message' => 'Send-only (SMTP) mailbox — incoming mail polling is disabled.',
            ], 422);
        }

        $res = app(\App\Services\Email\EmailPoller::class)->pollMailbox($box);

        return response()->json([
            'ok'       => $res['ok'],
            'imported' => $res['imported'],
            'error'    => $res['error'],
            'message'  => $res['ok']
                ? ($res['imported'] > 0 ? ($res['imported'] . ' new message(s) fetched.') : 'No new mail.')
                : ($res['error'] ?? 'Could not reach the mailbox.'),
        ]);
    }

    // ------------------------------------------------------------------ OAuth

    /**
     * Hand the browser an authorize URL to open in a POPUP (not a redirect).
     *
     * The Google and Microsoft authorize endpoints forbid framing, and the
     * connect modal can sit inside an iframed sheet — a full-page redirect from
     * there renders a blank frame. The popup posts back to the opener when done
     * (oauth-result view), exactly like the Instagram connect.
     */
    public function oauthStart(Request $request, string $provider): JsonResponse
    {
        PlanLimitGuard::feature(Auth::user()?->currentWorkspace, 'access_email');

        $driver = $this->oauthProvider($provider);
        if ($driver === null) {
            return response()->json(['ok' => false, 'error' => 'Unknown sign-in provider.'], 404);
        }

        if (! $driver->isConfigured()) {
            return response()->json([
                'ok'    => false,
                'error' => 'Sign-in with ' . ucfirst($provider) . ' is not set up on this install yet. An administrator needs to add the app credentials first.',
            ], 422);
        }

        // Single-use, session-bound state, matched on all three facts at callback
        // so it cannot be replayed or completed by a different member/workspace.
        $state = Str::random(40);
        $request->session()->put('email_oauth_state', [
            'state'    => $state,
            'provider' => $provider,
            'ws'       => (int) (Auth::user()->current_workspace_id ?? 0),
            'user'     => (int) Auth::id(),
        ]);

        return response()->json(['ok' => true, 'url' => $driver->authorizeUrl($state)]);
    }

    /** OAuth redirect lands here; renders a popup page that posts back to the opener. */
    public function oauthCallback(Request $request, string $provider): View
    {
        $fail = fn (string $why) => view('user.email.oauth-result', ['ok' => false, 'message' => $why]);

        $driver = $this->oauthProvider($provider);
        if ($driver === null) {
            return $fail('Unknown sign-in provider.');
        }

        if ($request->filled('error')) {
            return $fail((string) $request->query('error_description', $request->query('error')));
        }

        $saved = (array) $request->session()->pull('email_oauth_state', []);
        if (($saved['state'] ?? null) !== $request->query('state')
            || ($saved['provider'] ?? null) !== $provider
            || (int) ($saved['user'] ?? 0) !== (int) Auth::id()) {
            return $fail('That sign-in link has expired. Please start again.');
        }

        $wsId = (int) ($saved['ws'] ?? 0);
        $code = (string) $request->query('code', '');
        if ($code === '' || $wsId <= 0) {
            return $fail('The provider did not return a sign-in code.');
        }

        $tokens = $driver->exchangeCode($code);
        if (! $tokens['ok']) {
            return $fail($tokens['error'] ?? 'The sign-in could not be completed.');
        }

        // No refresh token → the mailbox dies in an hour. Refuse now, with a reason.
        if (empty($tokens['refresh'])) {
            return $fail('The provider did not return a refresh token, so this connection would stop working within the hour. Remove this app from your account\'s connected apps and try again.');
        }

        if (! $driver->grantIsSufficient($tokens['scope'] ?? null)) {
            return $fail('The sign-in did not grant permission to read and send mail. Approve every permission on the consent screen and try again.');
        }

        $address = $driver->addressFor((string) $tokens['access']);
        if ($address === null) {
            return $fail('Signed in, but the mailbox address could not be read. Try connecting with a password instead.');
        }

        // One row per (workspace, address) — reconnecting updates it.
        $box = EmailAccount::firstOrNew(['workspace_id' => $wsId, 'email_address' => strtolower($address)]);
        $box->fill(array_merge($driver->mailDefaults(), [
            'connected_by'        => (int) Auth::id(),
            'auth_method'         => 'xoauth2',
            'oauth_provider'      => $driver->key(),
            'oauth_access_token'  => $tokens['access'],
            'oauth_refresh_token' => $tokens['refresh'],
            'oauth_expires_at'    => Carbon::now()->addSeconds((int) ($tokens['expires'] ?? 3600)),
            'oauth_scopes'        => $tokens['scope'] ?? null,
            'mailbox'             => 'INBOX',
            'active'              => true,
            'last_error'          => null,
        ]));

        $imap = (new MailReader($box))->verify();
        if (! $imap['ok']) {
            return $fail('Signed in, but the mailbox could not be opened: ' . $imap['error']);
        }

        if (! $box->exists) {
            $box->connected_at = now();
        }
        $box->save();
        \App\Services\WorkspaceEngine::flush();

        return view('user.email.oauth-result', ['ok' => true, 'message' => 'Connected ' . $address . '.']);
    }

    /** Build an OAuth provider by key ('google'|'microsoft'), or null. */
    private function oauthProvider(string $key): ?AbstractOAuthProvider
    {
        $driver = TokenResolver::for(new EmailAccount(['auth_method' => 'xoauth2', 'oauth_provider' => $key]));

        return $driver instanceof AbstractOAuthProvider ? $driver : null;
    }

    // ---------------------------------------------------------------- helpers

    /** The mailbox at $id, scoped to the current workspace, or null. */
    private function owned(int $id): ?EmailAccount
    {
        $wsId = (int) (Auth::user()->current_workspace_id ?? 0);

        return EmailAccount::query()->whereKey($id)->where('workspace_id', $wsId)->first();
    }
}
