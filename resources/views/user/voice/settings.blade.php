<x-layouts.user :title="__('Voice Settings — WaDesk')" nav-key="voice-settings">
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-7 py-7 space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="font-mono text-[10.5px] uppercase tracking-[0.16em] text-ink-500">
                    {{ __('VOICE & TELEPHONY / SETTINGS') }}
                </div>
                <h1 class="font-serif text-[30px] leading-tight text-ink-900 mt-0.5">
                    {{ __('How voice runs on') }} <span class="italic text-wa-deep">{{ __('this server') }}</span>
                </h1>
            </div>
            <button type="button" id="btn-recheck-health"
                class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full border border-paper-200 bg-paper-0 hover:border-wa-deep text-[12.5px] font-medium text-ink-800 shadow-xs">
                <x-lucide name="refresh-cw" class="w-3.5 h-3.5 text-ink-600" />
                <span class="vc-recheck-label">{{ __('Re-check') }}</span>
            </button>
        </div>

        {{-- 4 Service Status Cards --}}
        <div id="health-cards-grid" class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            @foreach ($health['services'] as $svc)
                @php
                    $isOk = ($svc['status'] ?? '') === 'ok';
                    $isWarn = ($svc['status'] ?? '') === 'warn';
                    $dotCls = $isOk ? 'bg-wa-green' : ($isWarn ? 'bg-accent-coral' : 'bg-ink-300');
                    $valCls = $isOk ? 'text-wa-deep' : ($isWarn ? 'text-accent-coral' : 'text-ink-400');
                    $displayState = $isOk ? __('On') : ($svc['key'] === 'softphone' && !empty($health['wss_only']) ? __('WSS') : __('Off'));
                @endphp
                <div class="rounded-2xl border border-paper-200 bg-paper-0 px-4 py-3.5 shadow-card">
                    <div class="flex items-center gap-1.5 text-[11.5px] text-ink-600">
                        <span class="w-1.5 h-1.5 rounded-full {{ $dotCls }}"></span>
                        <span>{{ $svc['label'] }}</span>
                    </div>
                    <div class="font-serif text-[26px] leading-tight mt-1 {{ $valCls }}">
                        {{ $svc['badge'] ?? $displayState }}
                    </div>
                    <div class="text-[11px] text-ink-500 mt-0.5">{{ $svc['sub'] }}</div>
                </div>
            @endforeach
        </div>

        {{-- Diagnostics Box --}}
        @php
            $callingSvc = collect($health['services'])->firstWhere('key', 'calling');
            $nodeOnline = ($callingSvc['status'] ?? '') === 'ok';
        @endphp
        <div class="rounded-2xl border border-paper-200 bg-paper-0 p-5 shadow-card space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2 text-[14px] font-semibold text-ink-900">
                    <span class="w-2 h-2 rounded-full {{ $nodeOnline ? 'bg-wa-green' : 'bg-accent-coral' }}"></span>
                    <span>{{ $nodeOnline ? __('Background service online') : __('Background service not reachable') }}</span>
                </div>
                <span class="text-[11px] font-mono text-ink-400">
                    {{ __('Checked:') }} <span id="health-checked-at">{{ $health['checked_at'] }}</span>
                </span>
            </div>

            @if (!$nodeOnline)
                <div class="rounded-xl border border-accent-coral/35 bg-accent-coral/10 px-4 py-2.5 text-[12.5px] text-accent-coral">
                    {{ __('The background service is not reachable, so voice calling is unavailable. Check that it is running and that its address is correct.') }}
                </div>
            @else
                <div class="rounded-xl border border-wa-green/35 bg-wa-mint/25 px-4 py-2.5 text-[12.5px] text-wa-deep">
                    {{ __('Node calling background service is online and responding.') }}
                </div>
            @endif

            <div class="rounded-xl border border-paper-200 bg-paper-50 px-4 py-3 text-[12px] text-ink-600 leading-relaxed space-y-1">
                <p>{{ __('The features showing Off need a media server, which needs a VPS or dedicated server — shared hosting cannot run one. This is not a plan limit and no upgrade unlocks it.') }}</p>
                <p>{{ __('The background service also needs to be running before any voice feature works. Start it, then press Re-check.') }}</p>
            </div>
        </div>

        {{-- Your Numbers --}}
        @php
            $voiceNumbers = \Illuminate\Support\Facades\Schema::hasTable('voice_numbers')
                ? \App\Models\VoiceNumber::where('workspace_id', (int) (auth()->user()?->current_workspace_id ?? 0))->orderByDesc('id')->get()
                : collect();
        @endphp
        <div class="rounded-2xl border border-paper-200 bg-paper-0 p-5 shadow-card space-y-3">
            <div class="flex items-center justify-between">
                <div class="font-mono text-[10.5px] uppercase tracking-[0.16em] text-ink-500">{{ __('YOUR NUMBERS') }}</div>
                <a href="{{ route('user.voice.numbers') }}" class="inline-flex items-center gap-1 text-[12px] font-medium text-wa-deep hover:underline">
                    <x-lucide name="phone" class="w-3.5 h-3.5" />
                    <span>{{ __('Manage numbers') }}</span>
                </a>
            </div>

            @if ($voiceNumbers->isEmpty())
                <div class="rounded-xl border border-paper-200 bg-paper-50 px-4 py-3 text-[12.5px] text-ink-500">
                    {{ __('No voice numbers connected yet.') }}
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach ($voiceNumbers as $vn)
                        <div class="rounded-xl border border-paper-200 bg-paper-0 px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <x-lucide name="check" class="w-3.5 h-3.5 text-wa-deep" />
                                    <span class="font-semibold text-[13.5px] text-ink-900">{{ $vn->name }}</span>
                                    @if ($vn->transport === 'WSS')
                                        <span class="px-2 py-0.5 rounded-full border border-paper-300 bg-paper-50 text-[10px] font-mono uppercase text-ink-700">
                                            {{ __('NO SERVER') }}
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full border border-paper-200 bg-paper-50 text-[10px] font-mono uppercase text-ink-600">
                                            {{ $vn->transport }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[12px] text-ink-500 pl-5">
                                    {{ $vn->transport === 'WSS'
                                        ? __('Running without a media server — this trunk speaks SIP over secure WebSocket.')
                                        : __('Requires an Asterisk media server on a VPS for :tr transport.', ['tr' => $vn->transport]) }}
                                </div>
                            </div>
                            <span class="font-mono text-[11.5px] text-ink-500">{{ $vn->caller_id_number }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </main>

    <script>
        document.getElementById('btn-recheck-health').addEventListener('click', async function () {
            const btn = this;
            const lbl = btn.querySelector('.vc-recheck-label');
            btn.disabled = true;
            if (lbl) lbl.textContent = '{{ __("Checking...") }}';
            try {
                const res = await fetch('{{ route("user.voice.settings.check") }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                });
                const j = await res.json();
                if (j.ok && j.health) {
                    document.getElementById('health-checked-at').textContent = j.health.checked_at;
                    window.location.reload();
                }
            } finally {
                btn.disabled = false;
                if (lbl) lbl.textContent = '{{ __("Re-check") }}';
            }
        });
    </script>
</x-layouts.user>
