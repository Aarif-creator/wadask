<?php

namespace App\Support;

use App\Models\Workspace;
use Illuminate\Support\Facades\Crypt;

/**
 * Per-workspace real-time (BYO Pusher) resolution.
 *
 * A workspace MAY store its own Pusher/soketi/Reverb credentials (so it uses its
 * OWN event quota). When it hasn't, everything falls back to the platform-level
 * app (App\Support\RealtimeSettings) — identical behaviour to before BYO existed.
 *
 * The whole thing is one set of values {app_id,key,secret,host,scheme,port,cluster}.
 * That is ALL that separates Pusher Cloud, a self-hosted soketi, or Reverb — so the
 * same broadcaster + the same Echo client cover every mode; only these values change.
 *
 * Credentials are stored in workspaces.realtime_settings (encrypted:array cast).
 */
class WorkspaceRealtimeSettings
{
    /** Per-request memo so one page/broadcast doesn't decrypt the same workspace twice. */
    private static array $memo = [];

    /**
     * Fully-resolved sending credentials for a workspace, with platform fallback.
     * Returns: [app_id,key,secret,cluster,host,scheme,port,source].
     *   source = 'workspace' | 'platform' | 'none'
     */
    public static function creds(?int $wsId): array
    {
        $wsId = (int) $wsId;
        if ($wsId && array_key_exists($wsId, self::$memo)) return self::$memo[$wsId];

        $own = $wsId ? self::own($wsId) : null;
        if ($own && self::complete($own) && ($own['enabled'] ?? false)) {
            $cluster = (string) ($own['cluster'] ?: 'mt1');
            $host    = (string) ($own['host'] ?? '');
            $scheme  = (string) ($own['scheme'] ?? 'https') ?: 'https';
            $resolved = [
                'app_id'  => (string) $own['app_id'],
                'key'     => (string) $own['key'],
                'secret'  => (string) $own['secret'],
                'cluster' => $cluster,
                'host'    => $host !== '' ? $host : ('api-' . $cluster . '.pusher.com'),
                'scheme'  => $scheme,
                'port'    => (int) ($own['port'] ?: ($scheme === 'https' ? 443 : 80)),
                'source'  => 'workspace',
            ];
            return $wsId ? (self::$memo[$wsId] = $resolved) : $resolved;
        }

        // Platform fallback.
        $p = RealtimeSettings::raw();
        $cluster = (string) ($p['cluster'] ?: 'mt1');
        $hasPlatform = RealtimeSettings::enabled();
        $resolved = [
            'app_id'  => (string) $p['app_id'],
            'key'     => (string) $p['key'],
            'secret'  => (string) $p['secret'],
            'cluster' => $cluster,
            'host'    => 'api-' . $cluster . '.pusher.com',
            'scheme'  => 'https',
            'port'    => 443,
            'source'  => $hasPlatform ? 'platform' : 'none',
        ];
        return $wsId ? (self::$memo[$wsId] = $resolved) : $resolved;
    }

    /**
     * Public config for the browser (Echo). Never includes the secret.
     * A custom `host` is sent ONLY for a self-hosted server — for Pusher Cloud we
     * leave it blank so pusher-js resolves the host from the cluster as usual.
     */
    public static function publicConfig(?int $wsId): array
    {
        $c = self::creds($wsId);
        if ($c['source'] === 'none' || $c['key'] === '') return ['enabled' => false];

        $isCloud = str_ends_with($c['host'], '.pusher.com');
        return [
            'enabled'   => true,
            'key'       => $c['key'],
            'cluster'   => $c['cluster'],
            // Only a self-hosted host is forwarded; blank = default Pusher Cloud host.
            'host'      => $isCloud ? '' : $c['host'],
            'port'      => $isCloud ? 0 : $c['port'],
            'force_tls' => $c['scheme'] === 'https',
        ];
    }

    /** The workspace's OWN stored settings (decrypted), or null. Secret included (server-side only). */
    public static function own(int $wsId): ?array
    {
        $ws = Workspace::find($wsId);
        if (! $ws) return null;
        $v = $ws->realtime_settings;   // encrypted:array cast → array|null
        if (! is_array($v) || empty($v)) return null;

        $secret = (string) ($v['secret'] ?? '');
        return [
            'enabled' => (bool) ($v['enabled'] ?? false),
            'app_id'  => (string) ($v['app_id'] ?? ''),
            'key'     => (string) ($v['key'] ?? ''),
            'secret'  => $secret,
            'cluster' => (string) ($v['cluster'] ?? 'mt1'),
            'host'    => (string) ($v['host'] ?? ''),
            'scheme'  => (string) ($v['scheme'] ?? 'https'),
            'port'    => (int) ($v['port'] ?? 0),
        ];
    }

    /** Safe view for the settings form — presence of a secret, never its value. */
    public static function forForm(int $wsId): array
    {
        $o = self::own($wsId) ?? [];
        return [
            'enabled'    => (bool) ($o['enabled'] ?? false),
            'app_id'     => (string) ($o['app_id'] ?? ''),
            'key'        => (string) ($o['key'] ?? ''),
            'cluster'    => (string) ($o['cluster'] ?? 'mt1'),
            'host'       => (string) ($o['host'] ?? ''),
            'scheme'     => (string) ($o['scheme'] ?? 'https'),
            'port'       => (int) ($o['port'] ?? 0),
            'has_secret' => (string) ($o['secret'] ?? '') !== '',
        ];
    }

    /** Persist the workspace form. Secret only overwritten when a new one is typed. */
    public static function save(int $wsId, array $data): void
    {
        $ws = Workspace::find($wsId);
        if (! $ws) return;

        $existing = self::own($wsId) ?? [];
        $newSecret = trim((string) ($data['pusher_app_secret'] ?? ''));

        $value = [
            'enabled' => (bool) ($data['realtime_enabled'] ?? false),
            'app_id'  => trim((string) ($data['pusher_app_id'] ?? '')),
            'key'     => trim((string) ($data['pusher_app_key'] ?? '')),
            'secret'  => $newSecret !== '' ? $newSecret : (string) ($existing['secret'] ?? ''),
            'cluster' => trim((string) ($data['pusher_cluster'] ?? 'mt1')) ?: 'mt1',
            'host'    => trim((string) ($data['pusher_host'] ?? '')),
            'scheme'  => in_array(($data['pusher_scheme'] ?? 'https'), ['http', 'https'], true) ? ($data['pusher_scheme'] ?? 'https') : 'https',
            'port'    => (int) ($data['pusher_port'] ?? 0),
        ];

        // Everything blank → clear the override entirely (back to platform app).
        if ($value['app_id'] === '' && $value['key'] === '' && $value['secret'] === '' && $value['host'] === '') {
            $ws->realtime_settings = null;
        } else {
            $ws->realtime_settings = $value;
        }
        $ws->save();
        unset(self::$memo[$wsId]);
    }

    private static function complete(array $c): bool
    {
        return (string) ($c['app_id'] ?? '') !== ''
            && (string) ($c['key'] ?? '') !== ''
            && (string) ($c['secret'] ?? '') !== '';
    }

    /**
     * Resolve the workspace a Pusher channel belongs to, so a broadcast routes to
     * that workspace's app. Handles the 'private-'/'presence-' prefixes and both
     * `workspace.{id}.*` and `conversation.{id}` channels. Returns null for channels
     * with no workspace (fall back to platform).
     */
    public static function workspaceForChannel(string $channel): ?int
    {
        $name = preg_replace('/^(private-|presence-)/', '', $channel);

        if (preg_match('/^workspace\.(\d+)/', $name, $m)) {
            return (int) $m[1];
        }
        if (preg_match('/^conversation\.(\d+)/', $name, $m)) {
            $cid = (int) $m[1];
            if (array_key_exists('conv:' . $cid, self::$memo)) return self::$memo['conv:' . $cid];
            try {
                $wsId = (int) (\App\Models\Conversation::whereKey($cid)->value('workspace_id') ?? 0);
            } catch (\Throwable $e) {
                $wsId = 0;
            }
            return self::$memo['conv:' . $cid] = ($wsId ?: null);
        }
        return null;
    }
}
