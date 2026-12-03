<?php

namespace App\Broadcasting;

use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Broadcasting\Broadcasters\UsePusherChannelConventions;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * A self-contained Pusher broadcaster that needs NO pusher/pusher-php-server
 * package.
 *
 * WHY: the WaDesk updater copies code but never runs `composer install`, so
 * self-hosted clients never get the Pusher SDK — every page then 500s with
 * "Class Pusher\Pusher not found" once real-time is switched on. Pusher's server
 * side is just a signed HTTP call, so we reimplement exactly the two things
 * Laravel needs — triggering events and authorizing private/presence channels —
 * using the framework's own HTTP client + hash_hmac. Nothing to install, works
 * on any shared host.
 *
 * The client side (Laravel Echo + pusher-js, loaded via the JS build) is
 * unchanged — it connects straight to Pusher's socket with the app key.
 */
class PusherHttpBroadcaster extends Broadcaster
{
    // Provides normalizeChannelName() + isGuardedChannel() — used by auth()
    // and validAuthenticationResponse(). The base Broadcaster does NOT define
    // these (only Laravel's own PusherBroadcaster pulls them in via this trait),
    // so without it every /broadcasting/auth call fatals with
    // "Call to undefined method ...::normalizeChannelName()".
    use UsePusherChannelConventions;

    private string $key;
    private string $secret;
    private string $appId;
    private string $host;
    private string $scheme;
    private int $port;

    public function __construct(array $config)
    {
        $opts = (array) ($config['options'] ?? []);
        $cluster = (string) ($opts['cluster'] ?? 'mt1');

        $this->key    = (string) ($config['key'] ?? '');
        $this->secret = (string) ($config['secret'] ?? '');
        $this->appId  = (string) ($config['app_id'] ?? '');
        $this->host   = (string) ($opts['host'] ?? ('api-' . $cluster . '.pusher.com'));
        $this->scheme = (string) ($opts['scheme'] ?? 'https');
        $this->port   = (int) ($opts['port'] ?? ($this->scheme === 'https' ? 443 : 80));
    }

    /** Authorize an incoming /broadcasting/auth request against the channel callbacks. */
    public function auth($request)
    {
        Log::info('[RT-TRACE] auth request', [
            'channel'   => $request->channel_name,
            'socket_id' => $request->socket_id,
            'user_id'   => optional($request->user())->id,
            'guarded'   => $this->isGuardedChannel($request->channel_name),
        ]);
        $channelName = $this->normalizeChannelName($request->channel_name);

        if (empty($request->channel_name) ||
            ($this->isGuardedChannel($request->channel_name) &&
             ! $this->retrieveUser($request, $channelName))) {
            throw new AccessDeniedHttpException;
        }

        return parent::verifyUserCanAccessChannel($request, $channelName);
    }

    /**
     * Build the signed auth payload pusher-js expects back.
     * Private:  { auth: "key:HMAC(socket_id:channel)" }
     * Presence: { auth: "key:HMAC(socket_id:channel:channel_data)", channel_data }
     */
    public function validAuthenticationResponse($request, $result)
    {
        $socketId = (string) $request->socket_id;
        $channel  = (string) $request->channel_name;

        // Sign with the VIEWER's workspace app (BYO Pusher), so the signature
        // matches the key Echo connected with. Falls back to the platform app
        // (the broadcaster's constructor creds) when the workspace has none.
        $wsId   = (int) (optional($request->user())->current_workspace_id ?? 0);
        $creds  = \App\Support\WorkspaceRealtimeSettings::creds($wsId);
        $key    = $creds['key']    !== '' ? $creds['key']    : $this->key;
        $secret = $creds['secret'] !== '' ? $creds['secret'] : $this->secret;

        if (str_starts_with($channel, 'private')) {
            $sig = hash_hmac('sha256', $socketId . ':' . $channel, $secret);
            return ['auth' => $key . ':' . $sig];
        }

        // Presence channel — sign socket_id:channel:channel_data.
        $channelName = $this->normalizeChannelName($channel);
        $user = $this->retrieveUser($request, $channelName);
        $channelData = json_encode([
            'user_id'   => (string) ($user?->getAuthIdentifier() ?? ''),
            'user_info' => $result,
        ]);
        $sig = hash_hmac('sha256', $socketId . ':' . $channel . ':' . $channelData, $secret);

        return ['auth' => $key . ':' . $sig, 'channel_data' => $channelData];
    }

    /**
     * Fire an event to one or more channels.
     *
     * Each channel is routed to the app of the WORKSPACE that owns it (BYO Pusher)
     * so a workspace spends its OWN quota; channels with no workspace, or a
     * workspace with no own creds, fall back to the platform app (this broadcaster's
     * constructor creds). Channels are grouped by target app so a single event
     * touching several workspaces still sends correctly, in one call per app.
     */
    public function broadcast(array $channels, $event, array $payload = [])
    {
        $names = $this->formatChannels($channels);

        // Pull the exclude-socket (set by toOthers()) out of the payload once.
        $socketId = null;
        if (! empty($payload['socket'])) {
            $socketId = (string) $payload['socket'];
            unset($payload['socket']);
        }

        // Platform fallback creds from the registered config.
        $platform = [
            'app_id' => $this->appId, 'key' => $this->key, 'secret' => $this->secret,
            'host' => $this->host, 'scheme' => $this->scheme, 'port' => $this->port, 'source' => 'platform',
        ];

        // Group channel names by the app they should go to.
        $groups = [];
        foreach ($names as $name) {
            $wsId  = \App\Support\WorkspaceRealtimeSettings::workspaceForChannel($name);
            $creds = \App\Support\WorkspaceRealtimeSettings::creds($wsId);
            if (($creds['source'] ?? 'none') === 'none' || $creds['key'] === '' || $creds['secret'] === '' || $creds['app_id'] === '') {
                $creds = $platform; // BYO not set / incomplete → platform app
            }
            $sig = $creds['app_id'] . '|' . $creds['host'];
            if (! isset($groups[$sig])) $groups[$sig] = ['creds' => $creds, 'channels' => []];
            $groups[$sig]['channels'][] = $name;
        }

        foreach ($groups as $g) {
            $creds = $g['creds'];
            if ($creds['key'] === '' || $creds['secret'] === '' || $creds['app_id'] === '') {
                Log::warning('[RT-TRACE] broadcast SKIPPED — real-time not configured', [
                    'event' => $event, 'channels' => $g['channels'], 'source' => $creds['source'] ?? '-',
                ]);
                continue;
            }

            Log::info('[RT-TRACE] broadcast → Pusher', [
                'event'          => $event,
                'channels'       => $g['channels'],
                'host'           => $creds['host'],
                'app_id'         => $creds['app_id'],
                'source'         => $creds['source'] ?? '-',   // 'workspace' (BYO) or 'platform'
                'exclude_socket' => $socketId,
                'data'           => $payload,
            ]);

            $res = \App\Support\PusherHttpClient::trigger($creds, $g['channels'], $event, $payload, $socketId);

            if ($res['ok']) {
                Log::info('[RT-TRACE] [PUSHER-HTTP] trigger OK', [
                    'status' => $res['status'], 'event' => $event, 'resp_body' => $res['body'], 'source' => $creds['source'] ?? '-',
                ]);
            } else {
                // A failed real-time push must NEVER break the underlying action
                // (a message send, a status update) — polling remains the fallback.
                Log::warning('[RT-TRACE] [PUSHER-HTTP] trigger FAILED', [
                    'status' => $res['status'], 'event' => $event, 'error' => $res['error'] ?? null,
                    'body' => $res['body'], 'app_id' => $creds['app_id'], 'source' => $creds['source'] ?? '-',
                ]);
            }
        }
    }
}
