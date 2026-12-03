<?php

namespace App\Http\Controllers\X;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\Request;

/**
 * Admin → Settings → X (Twitter). The platform X app client id + secret used
 * for OAuth when a workspace hasn't set its own (ownXApp). Because X is
 * pay-per-use, BYO-app (per workspace) is the recommended default — a shared
 * platform app bills every workspace's posts to this account. Secret encrypted
 * at rest (SystemSetting::ENCRYPTED_KEYS).
 */
class XSettingsController extends Controller
{
    public function settings()
    {
        return view('admin.settings.x', [
            'x_enabled'    => (bool) SystemSetting::get('x_enabled', false),
            'x_allow_manual_app' => (bool) SystemSetting::get('x_allow_manual_app', false),
            'x_client_id'  => (string) SystemSetting::get('x_client_id', ''),
            'x_secret_set' => trim((string) SystemSetting::get('x_client_secret', '')) !== '',
            'redirect_uri' => url('/x/callback'),
            'connected_count' => \App\Models\XAccount::where('status', 'connected')->count(),
        ]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'x_enabled'       => 'sometimes|boolean',
            'x_allow_manual_app' => 'sometimes|boolean',
            'x_client_id'     => 'nullable|string|max:128',
            'x_client_secret' => 'nullable|string|max:191',
        ]);

        SystemSetting::set('x_enabled', $request->boolean('x_enabled'), 'bool', 'X channel enabled');
        SystemSetting::set('x_allow_manual_app', $request->boolean('x_allow_manual_app'), 'bool', 'Workspaces may use their own X app keys');
        SystemSetting::set('x_client_id', trim((string) ($data['x_client_id'] ?? '')), 'string', 'X app client id');

        $secret = trim((string) ($data['x_client_secret'] ?? ''));
        if ($secret !== '') {
            SystemSetting::set('x_client_secret', $secret, 'string', 'X app client secret');
        }

        return back()->with('status', __('X settings saved.'));
    }
}
