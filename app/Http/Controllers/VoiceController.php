<?php

namespace App\Http\Controllers;

use App\Models\AiCallAssistant;
use App\Models\AiCallLog;
use App\Models\Flow;
use App\Models\SystemSetting;
use App\Models\VoiceCall;
use App\Models\VoiceNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Voice & Telephony controller — SIP/WebRTC numbers, server health,
 * browser softphone, live call monitoring (listen/whisper/barge/join),
 * and unified call logs.
 */
class VoiceController extends Controller
{
    private function workspaceId(): int
    {
        return (int) (Auth::user()?->current_workspace_id ?? 0);
    }

    /**
     * GET /voice/numbers — Summary cards + 2-step Connect Number wizard.
     */
    public function numbers(Request $request): View
    {
        $wsId = $this->workspaceId();

        $numbers = Schema::hasTable('voice_numbers')
            ? VoiceNumber::where('workspace_id', $wsId)->orderByDesc('id')->get()
            : collect();

        $liveCallsCount = Schema::hasTable('voice_calls')
            ? VoiceCall::where('workspace_id', $wsId)->whereIn('status', ['initiated', 'ringing', 'in_progress'])->count()
            : 0;

        $assistants = Schema::hasTable('ai_call_assistants')
            ? AiCallAssistant::where('workspace_id', $wsId)->orderBy('name')->get(['id', 'name'])
            : collect();

        $flows = Schema::hasTable('flows')
            ? Flow::where('workspace_id', $wsId)
                ->get(['id', 'flow_name'])
                ->sortBy('flow_name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
            : collect();

        $summary = [
            'numbers'    => $numbers->count(),
            'registered' => $numbers->whereIn('registration_status', ['registered', 'wss_ready'])->where('is_active', true)->count(),
            'live_calls' => $liveCallsCount,
            'assistants' => $assistants->count(),
        ];

        $health = $this->computeHealth($wsId);

        return view('user.voice.numbers', [
            'numbers'   => $numbers,
            'summary'   => $summary,
            'providers' => VoiceNumber::PROVIDERS,
            'codecs'    => VoiceNumber::CODECS,
            'assistants'=> $assistants,
            'flows'     => $flows,
            'health'    => $health,
        ]);
    }

    /**
     * POST /voice/numbers — Create or update a SIP/WSS voice number.
     */
    public function storeNumber(Request $request): JsonResponse
    {
        $wsId = $this->workspaceId();
        if ($wsId <= 0) {
            return response()->json(['ok' => false, 'message' => __('Select a workspace first.')], 422);
        }

        $id = $request->integer('id') ?: null;
        $existing = $id ? VoiceNumber::where('workspace_id', $wsId)->findOrFail($id) : null;

        $providerKeys = array_keys(VoiceNumber::PROVIDERS);
        $data = $request->validate([
            'name'                 => ['required', 'string', 'max:120'],
            'provider'             => ['required', 'in:' . implode(',', $providerKeys)],
            'sip_domain'           => ['required', 'string', 'max:191'],
            'username'             => ['required', 'string', 'max:191'],
            'password'             => [$existing ? 'nullable' : 'required', 'string', 'max:512'],
            'caller_id_number'     => ['required', 'string', 'max:64'],
            'caller_id_name'       => ['nullable', 'string', 'max:120'],
            'inbound_dids'         => ['nullable', 'string', 'max:4000'],
            'inbound_handler'      => ['required', 'in:none,assistant,flow'],
            'inbound_assistant_id' => ['nullable', 'integer'],
            'inbound_flow_id'      => ['nullable', 'integer'],
            'outbound_proxy'       => ['nullable', 'string', 'max:191'],
            'port'                 => ['nullable', 'integer', 'min:1', 'max:65535'],
            'transport'            => ['required', 'in:WSS,TLS,UDP,TCP'],
            'max_concurrent_calls' => ['nullable', 'integer', 'min:1', 'max:500'],
            'monthly_minutes_cap'  => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'codecs'               => ['nullable', 'array'],
            'codecs.*'             => ['in:' . implode(',', VoiceNumber::CODECS)],
        ]);

        $dids = collect(preg_split('/\r\n|\r|\n/', (string) ($data['inbound_dids'] ?? '')))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();

        $codecs = !empty($data['codecs']) ? array_values($data['codecs']) : ['opus', 'PCMU', 'PCMA'];
        $transport = strtoupper($data['transport']);
        $preset = VoiceNumber::PROVIDERS[$data['provider']] ?? [];
        $port = (int) ($data['port'] ?? ($preset['port'] ?? ($transport === 'WSS' ? 7443 : 5061)));

        $payload = [
            'workspace_id'         => $wsId,
            'user_id'              => Auth::id(),
            'name'                 => $data['name'],
            'provider'             => $data['provider'],
            'sip_domain'           => trim($data['sip_domain']),
            'username'             => trim($data['username']),
            'caller_id_number'     => trim($data['caller_id_number']),
            'caller_id_name'       => trim((string) ($data['caller_id_name'] ?? '')) ?: null,
            'inbound_dids'         => $dids,
            'inbound_handler'      => $data['inbound_handler'],
            'inbound_assistant_id' => $data['inbound_handler'] === 'assistant' ? ($data['inbound_assistant_id'] ?? null) : null,
            'inbound_flow_id'      => $data['inbound_handler'] === 'flow' ? ($data['inbound_flow_id'] ?? null) : null,
            'outbound_proxy'       => trim((string) ($data['outbound_proxy'] ?? '')) ?: null,
            'port'                 => $port,
            'transport'            => $transport,
            'max_concurrent_calls' => (int) ($data['max_concurrent_calls'] ?? 5),
            'monthly_minutes_cap'  => $data['monthly_minutes_cap'] !== null && $data['monthly_minutes_cap'] !== '' ? (int) $data['monthly_minutes_cap'] : null,
            'codecs'               => $codecs,
            'registration_status'  => $transport === 'WSS' ? 'wss_ready' : 'pending',
            'last_error'           => null,
            'last_checked_at'      => now(),
            'is_active'            => true,
        ];

        if (!empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        if ($existing) {
            $existing->update($payload);
            $record = $existing->fresh();
        } else {
            $record = VoiceNumber::create($payload);
        }

        return response()->json([
            'ok'      => true,
            'message' => $existing ? __('Voice number updated.') : __('Voice number connected.'),
            'number'  => $record,
        ]);
    }

    /**
     * POST /voice/numbers/{id}/toggle — Enable or pause a voice number.
     */
    public function toggleNumber(int $id): JsonResponse
    {
        $num = VoiceNumber::where('workspace_id', $this->workspaceId())->findOrFail($id);
        $num->is_active = !$num->is_active;
        $num->save();

        return response()->json(['ok' => true, 'is_active' => $num->is_active]);
    }

    /**
     * DELETE /voice/numbers/{id} — Remove a voice number.
     */
    public function destroyNumber(int $id): JsonResponse
    {
        $num = VoiceNumber::where('workspace_id', $this->workspaceId())->findOrFail($id);
        $num->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * GET /voice/settings — Server health dashboard & WSS-only / Asterisk diagnostics.
     */
    public function settings(): View
    {
        $wsId = $this->workspaceId();
        $health = $this->computeHealth($wsId);

        return view('user.voice.settings', [
            'health' => $health,
        ]);
    }

    /**
     * POST /voice/settings/check — Re-check live Node calling & Asterisk status.
     */
    public function checkHealth(): JsonResponse
    {
        return response()->json([
            'ok'     => true,
            'health' => $this->computeHealth($this->workspaceId()),
        ]);
    }

    /**
     * GET /voice/calls — Softphone dialer, live calls, monitoring, and call logs.
     */
    public function calls(Request $request): View
    {
        $wsId = $this->workspaceId();

        $numbers = Schema::hasTable('voice_numbers')
            ? VoiceNumber::where('workspace_id', $wsId)->where('is_active', true)->orderBy('name')->get()
            : collect();

        $calls = Schema::hasTable('voice_calls')
            ? VoiceCall::where('workspace_id', $wsId)->with('voiceNumber')->orderByDesc('id')->limit(50)->get()
            : collect();

        $aiLogs = Schema::hasTable('ai_call_logs')
            ? AiCallLog::where('workspace_id', $wsId)->orderByDesc('started_at')->limit(30)->get()
            : collect();

        $health = $this->computeHealth($wsId);

        return view('user.voice.calls', [
            'numbers'        => $numbers,
            'calls'          => $calls,
            'aiLogs'         => $aiLogs,
            'health'         => $health,
            'prefillTo'      => trim((string) $request->query('to', '')),
            'prefillContact' => $request->integer('contact_id') ?: null,
            'prefillDeal'    => $request->integer('deal_id') ?: null,
        ]);
    }

    /**
     * POST /voice/calls/dial — Initiate an outbound call via WebRTC WSS or Asterisk.
     */
    public function dial(Request $request): JsonResponse
    {
        $wsId = $this->workspaceId();
        $data = $request->validate([
            'voice_number_id' => ['required', 'integer'],
            'to_number'       => ['required', 'string', 'max:64'],
            'contact_id'      => ['nullable', 'integer'],
            'deal_id'         => ['nullable', 'integer'],
        ]);

        $num = VoiceNumber::where('workspace_id', $wsId)->where('is_active', true)->findOrFail($data['voice_number_id']);

        $call = VoiceCall::create([
            'workspace_id'    => $wsId,
            'voice_number_id' => $num->id,
            'user_id'         => Auth::id(),
            'contact_id'      => $data['contact_id'] ?? null,
            'deal_id'         => $data['deal_id'] ?? null,
            'direction'       => 'outbound',
            'from_number'     => $num->caller_id_number,
            'to_number'       => trim($data['to_number']),
            'status'          => 'ringing',
            'started_at'      => now(),
            'meta'            => [
                'transport' => $num->transport,
                'provider'  => $num->provider,
            ],
        ]);

        return response()->json([
            'ok'   => true,
            'call' => $call,
            'mode' => $num->isWssCapable() ? 'wss' : 'sip_trunk',
            'sip'  => [
                'domain'     => $num->sip_domain,
                'port'       => $num->port,
                'transport'  => $num->transport,
                'username'   => $num->username,
                'caller_id'  => $num->caller_id_number,
                'wss_url'    => $num->isWssCapable() ? "wss://{$num->sip_domain}:{$num->port}" : null,
            ],
        ]);
    }

    /**
     * POST /voice/calls/{id}/monitor — Switch live call monitoring mode.
     */
    public function monitor(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:listen,whisper,barge,join'],
        ]);

        $call = VoiceCall::where('workspace_id', $this->workspaceId())->findOrFail($id);
        $call->update(['monitor_mode' => $data['mode']]);

        return response()->json([
            'ok'           => true,
            'monitor_mode' => $call->monitor_mode,
        ]);
    }

    /**
     * POST /voice/calls/{id}/hangup — End an active softphone/SIP call.
     */
    public function hangup(int $id): JsonResponse
    {
        $call = VoiceCall::where('workspace_id', $this->workspaceId())->findOrFail($id);
        $ended = now();
        $dur = $call->started_at ? max(0, $ended->diffInSeconds($call->started_at)) : 0;

        $call->update([
            'status'           => 'completed',
            'ended_at'         => $ended,
            'duration_seconds' => $dur,
        ]);

        return response()->json(['ok' => true, 'call' => $call->fresh()]);
    }

    /**
     * Probe Node calling service, Asterisk media server, WebRTC softphone, and monitoring state.
     */
    private function computeHealth(int $wsId): array
    {
        $nodeUrl = rtrim((string) (config('services.node.url') ?: env('NODE_SERVER_URL', 'http://127.0.0.1:3000')), '/');
        $nodeUp = false;
        $nodeDetail = 'Node background service unreachable';

        try {
            $resp = Http::timeout(2)->get($nodeUrl . '/health');
            if ($resp->successful()) {
                $nodeUp = true;
                $nodeDetail = 'Node background service online';
            }
        } catch (\Throwable $e) {
            $nodeDetail = 'Node service offline or not running on ' . $nodeUrl;
        }

        $asteriskHost = trim((string) (SystemSetting::get('asterisk_host', '') ?: env('ASTERISK_HOST', '')));
        $asteriskUp = false;
        if ($asteriskHost !== '') {
            $asteriskPort = (int) (SystemSetting::get('asterisk_ari_port', '') ?: env('ASTERISK_ARI_PORT', 8088));
            $fp = @fsockopen($asteriskHost, $asteriskPort, $errno, $errstr, 1.5);
            if ($fp) {
                fclose($fp);
                $asteriskUp = true;
            }
        }

        $wssNumbers = Schema::hasTable('voice_numbers')
            ? VoiceNumber::where('workspace_id', $wsId)->where('is_active', true)->where('transport', 'WSS')->count()
            : 0;

        $wssOnlyMode = !$asteriskUp && ($wssNumbers > 0 || $asteriskHost === '');

        return [
            'checked_at'  => now()->toDateTimeString(),
            'wss_only'    => $wssOnlyMode,
            'asterisk_host_configured' => $asteriskHost !== '',
            'services'    => [
                [
                    'key'    => 'calling',
                    'label'  => __('Calling'),
                    'sub'    => __('Node background service'),
                    'status' => $nodeUp ? 'ok' : 'warn',
                    'badge'  => $nodeUp ? __('Online') : __('Offline'),
                    'detail' => $nodeDetail,
                ],
                [
                    'key'    => 'carrier',
                    'label'  => __('Any carrier'),
                    'sub'    => __('Asterisk media server'),
                    'status' => $asteriskUp ? 'ok' : ($wssOnlyMode ? 'info' : 'warn'),
                    'badge'  => $asteriskUp ? __('Connected') : ($wssOnlyMode ? __('WSS-only mode') : __('Not attached')),
                    'detail' => $asteriskUp
                        ? __('Asterisk ARI/SIP media server reachable.')
                        : __('No Asterisk media server attached. WSS-capable providers (e.g. Telnyx WSS) still work directly from the browser; TLS/UDP/TCP trunks require a VPS with Asterisk.'),
                ],
                [
                    'key'    => 'softphone',
                    'label'  => __('Softphone'),
                    'sub'    => __('Browser WebRTC handset'),
                    'status' => ($wssNumbers > 0 || $asteriskUp) ? 'ok' : 'info',
                    'badge'  => ($wssNumbers > 0 || $asteriskUp) ? __('Ready') : __('Needs WSS/SIP number'),
                    'detail' => $wssNumbers > 0
                        ? __(':count WSS-ready number(s) available for browser WebRTC calling.', ['count' => $wssNumbers])
                        : __('Connect a Telnyx WSS or Custom SIP WSS number to enable the browser WebRTC handset.'),
                ],
                [
                    'key'    => 'monitoring',
                    'label'  => __('Call monitoring'),
                    'sub'    => __('Listen / whisper / barge-in / join'),
                    'status' => $asteriskUp ? 'ok' : 'info',
                    'badge'  => $asteriskUp ? __('Available') : __('Requires Asterisk'),
                    'detail' => $asteriskUp
                        ? __('Live listen, whisper, barge-in, and join controls are active.')
                        : __('Live listen/whisper/barge-in/join requires an Asterisk media server on a VPS (not available on shared hosting or WSS-only mode).'),
                ],
            ],
        ];
    }
}
