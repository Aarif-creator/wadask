<?php

namespace App\Http\Controllers\LinkedIn;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\Request;

/**
 * Admin → Settings → LinkedIn. The platform LinkedIn app client id + secret
 * used for OAuth when a workspace hasn't set its own (ownLinkedInApp). The
 * secret is encrypted at rest (SystemSetting::ENCRYPTED_KEYS).
 */
class LinkedInSettingsController extends Controller
{
    public function settings()
    {
        return view('admin.settings.linkedin', [
            'linkedin_enabled'    => (bool) SystemSetting::get('linkedin_enabled', false),
            'linkedin_org_enabled' => (bool) SystemSetting::get('linkedin_org_enabled', false),
            'linkedin_allow_manual_app' => (bool) SystemSetting::get('linkedin_allow_manual_app', false),
            'linkedin_client_id'  => (string) SystemSetting::get('linkedin_client_id', ''),
            'linkedin_secret_set' => trim((string) SystemSetting::get('linkedin_client_secret', '')) !== '',
            'redirect_uri'        => url('/linkedin/callback'),
            'connected_count'     => \App\Models\LinkedInAccount::where('status', 'connected')->count(),
        ]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'linkedin_enabled'      => 'sometimes|boolean',
            'linkedin_org_enabled'  => 'sometimes|boolean',
            'linkedin_allow_manual_app' => 'sometimes|boolean',
            'linkedin_client_id'    => 'nullable|string|max:128',
            'linkedin_client_secret' => 'nullable|string|max:191',
        ]);

        SystemSetting::set('linkedin_enabled', $request->boolean('linkedin_enabled'), 'bool', 'LinkedIn channel enabled');
        SystemSetting::set('linkedin_org_enabled', $request->boolean('linkedin_org_enabled'), 'bool', 'LinkedIn Company Page posting enabled');
        SystemSetting::set('linkedin_allow_manual_app', $request->boolean('linkedin_allow_manual_app'), 'bool', 'Workspaces may use their own LinkedIn app keys');
        SystemSetting::set('linkedin_client_id', trim((string) ($data['linkedin_client_id'] ?? '')), 'string', 'LinkedIn client id');

        // Blank secret = keep the existing one (so the admin can re-save without retyping).
        $secret = trim((string) ($data['linkedin_client_secret'] ?? ''));
        if ($secret !== '') {
            SystemSetting::set('linkedin_client_secret', $secret, 'string', 'LinkedIn client secret');
        }

        return back()->with('status', __('LinkedIn settings saved.'));
    }
}
