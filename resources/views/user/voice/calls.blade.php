<x-layouts.user :title="__('Call Logs — WaDesk')" nav-key="voice-calls">
    @php $totalCallsCount = $calls->count() + $aiLogs->count(); @endphp
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-7 py-7 space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="font-mono text-[10.5px] uppercase tracking-[0.16em] text-ink-500">
                    {{ __('VOICE & TELEPHONY / CALL LOGS') }}
                </div>
                <h1 class="font-serif text-[30px] leading-tight text-ink-900 mt-0.5">
                    {{ __('Every') }} <span class="italic text-wa-deep">{{ __('call') }}</span>, {{ __('one timeline') }}
                </h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('user.voice.numbers') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-paper-200 bg-paper-0 hover:border-wa-deep text-[12px] font-medium text-ink-700">
                    <x-lucide name="phone" class="w-3.5 h-3.5 text-wa-deep" />
                    <span>{{ __('Phone Numbers') }}</span>
                </a>
                <a href="{{ route('user.voice.settings') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-paper-200 bg-paper-0 hover:border-wa-deep text-[12px] font-medium text-ink-700">
                    <x-lucide name="settings" class="w-3.5 h-3.5 text-ink-600" />
                    <span>{{ __('Voice Settings') }}</span>
                </a>
                <span class="px-3 py-1 rounded-full border border-paper-300 bg-paper-0 text-[11px] font-mono uppercase tracking-[0.08em] text-ink-700">
                    {{ $totalCallsCount }} {{ __('CALLS') }}
                </span>
            </div>
        </div>

        @if ($totalCallsCount === 0 && $numbers->isEmpty())
            {{-- Clean Empty State matching reference --}}
            <div class="rounded-2xl border border-paper-200 bg-paper-0 py-12 px-6 text-center shadow-card">
                <div class="font-semibold text-[14.5px] text-ink-900">{{ __('No calls yet') }}</div>
                <p class="text-[12.5px] text-ink-500 max-w-md mx-auto mt-1">
                    {{ __('Calls placed or received on any connected number appear here with their recording and transcript.') }}
                </p>
            </div>
        @else
            <div class="grid {{ $numbers->isNotEmpty() ? 'lg:grid-cols-[320px_1fr]' : 'grid-cols-1' }} gap-5 items-start">
                @if ($numbers->isNotEmpty())
                    {{-- Softphone Dialer --}}
                    <section class="rounded-2xl border border-paper-200 bg-paper-0 p-5 shadow-card space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="font-serif text-[20px] text-ink-900 inline-flex items-center gap-2">
                                <x-lucide name="phone" class="w-4 h-4 text-wa-deep" />
                                <span>{{ __('WebRTC Softphone') }}</span>
                            </h2>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-mono bg-wa-mint/60 text-wa-deep">
                                <span class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>
                                {{ __('Ready') }}
                            </span>
                        </div>

                        <form id="softphone-dial-form" class="space-y-3">
                            <input type="hidden" name="contact_id" value="{{ $prefillContact }}">
                            <input type="hidden" name="deal_id" value="{{ $prefillDeal }}">
                            <label class="block space-y-1">
                                <span class="text-[11.5px] font-semibold text-ink-700">{{ __('Caller ID') }}</span>
                                <select name="voice_number_id" class="w-full rounded-lg border border-paper-200 bg-paper-0 px-3 py-2 text-[13px]">
                                    @foreach ($numbers as $n)
                                        <option value="{{ $n->id }}">{{ $n->name }} ({{ $n->caller_id_number }} · {{ $n->transport }})</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[11.5px] font-semibold text-ink-700">{{ __('Destination number') }}</span>
                                <input name="to_number" value="{{ $prefillTo }}" required placeholder="+15559876543" class="w-full rounded-lg border border-paper-200 bg-paper-0 px-3 py-2 text-[14px] font-mono">
                            </label>
                            <button type="submit" id="btn-softphone-call"
                                class="w-full py-2.5 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[13px] font-semibold inline-flex items-center justify-center gap-2">
                                <x-lucide name="phone" class="w-4 h-4" />
                                <span>{{ __('Start Call') }}</span>
                                <span class="px-1.5 py-0.5 rounded-full bg-paper-0/15 text-[10px] font-mono">WebRTC</span>
                            </button>
                        </form>
                        <div id="active-call-banner" class="hidden rounded-xl border border-wa-green/40 bg-wa-mint/25 p-3 space-y-2 text-[12.5px]">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-ink-900" id="active-call-target"></span>
                                <span class="font-mono text-[11px] text-wa-deep" id="active-call-status">{{ __('Ringing') }}</span>
                            </div>
                            <button type="button" id="btn-softphone-hangup" class="w-full py-1.5 rounded-full bg-accent-coral text-paper-0 text-[12px] font-semibold inline-flex items-center justify-center gap-1.5">
                                <x-lucide name="x" class="w-3.5 h-3.5" />
                                <span>{{ __('Hang Up') }}</span>
                            </button>
                        </div>
                    </section>
                @endif

                {{-- Call Timeline --}}
                <section class="rounded-2xl border border-paper-200 bg-paper-0 shadow-card overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-paper-200 flex items-center justify-between">
                        <div class="font-semibold text-[14px] text-ink-900 inline-flex items-center gap-2">
                            <x-lucide name="activity" class="w-4 h-4 text-wa-deep" />
                            <span>{{ __('Call Timeline') }}</span>
                        </div>
                        <a href="{{ url('/call-logs') }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border border-paper-200 bg-paper-50 hover:border-wa-deep text-[11.5px] text-wa-deep font-semibold">
                            <x-lucide name="bot" class="w-3.5 h-3.5" />
                            <span>{{ __('AI Call Logs') }}</span>
                        </a>
                    </div>

                    @if ($totalCallsCount === 0)
                        <div class="py-12 px-6 text-center">
                            <div class="font-semibold text-[14px] text-ink-900">{{ __('No calls yet') }}</div>
                            <p class="text-[12.5px] text-ink-500 max-w-md mx-auto mt-1">
                                {{ __('Calls placed or received on any connected number appear here with their recording and transcript.') }}
                            </p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-paper-200 bg-paper-50 text-[10.5px] font-mono uppercase tracking-[0.12em] text-ink-500">
                                        <th class="py-2.5 px-4">{{ __('Direction / Parties') }}</th>
                                        <th class="py-2.5 px-4">{{ __('Status') }}</th>
                                        <th class="py-2.5 px-4">{{ __('Duration') }}</th>
                                        <th class="py-2.5 px-4">{{ __('Recording / Monitor') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-paper-200">
                                    @foreach ($calls as $c)
                                        @php $isLive = in_array($c->status, ['initiated', 'ringing', 'in_progress'], true); @endphp
                                        <tr>
                                            <td class="py-3 px-4">
                                                <div class="font-mono font-semibold text-ink-900">{{ ucfirst($c->direction) }}: {{ $c->from_number }} → {{ $c->to_number }}</div>
                                                <div class="text-[11px] text-ink-500">{{ $c->started_at?->diffForHumans() ?? $c->created_at?->diffForHumans() }}</div>
                                            </td>
                                            <td class="py-3 px-4">
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-medium {{ $isLive ? 'bg-wa-mint/60 text-wa-deep' : 'bg-paper-100 text-ink-700' }}">
                                                    {{ ucfirst(str_replace('_', ' ', $c->status)) }}
                                                </span>
                                            </td>
                                            <td class="py-3 px-4 font-mono tabular-nums">{{ gmdate('i:s', (int) $c->duration_seconds) }}</td>
                                            <td class="py-3 px-4">
                                                @if ($isLive)
                                                    <div class="flex flex-wrap gap-1">
                                                        @php $monIcons = ['listen' => 'volume-2', 'whisper' => 'mic', 'barge' => 'users', 'join' => 'plus']; @endphp
                                                        @foreach (['listen' => 'Listen', 'whisper' => 'Whisper', 'barge' => 'Barge', 'join' => 'Join'] as $mKey => $mLbl)
                                                            <button type="button" onclick="setMonitorMode({{ $c->id }}, '{{ $mKey }}')"
                                                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full border text-[11px] font-medium {{ $c->monitor_mode === $mKey ? 'bg-wa-deep text-paper-0 border-wa-deep' : 'border-paper-200 hover:border-wa-deep text-ink-700' }}">
                                                                <x-lucide name="{{ $monIcons[$mKey] }}" class="w-3 h-3" />
                                                                <span>{{ __($mLbl) }}</span>
                                                            </button>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-paper-100 text-ink-500 text-[11px]">
                                                        <x-lucide name="check" class="w-3 h-3" />
                                                        <span>{{ __('Ended') }}</span>
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    @foreach ($aiLogs as $al)
                                        <tr>
                                            <td class="py-3 px-4">
                                                <div class="font-mono text-ink-900 flex items-center gap-1.5">
                                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-wa-mint/50 text-wa-deep text-[10px] font-semibold">
                                                        <x-lucide name="bot" class="w-3 h-3" />
                                                        AI
                                                    </span>
                                                    <span>{{ $al->caller_phone }} → {{ $al->callee_phone }}</span>
                                                </div>
                                                <div class="text-[11px] text-ink-500">{{ $al->started_at?->diffForHumans() }}</div>
                                            </td>
                                            <td class="py-3 px-4">
                                                <span class="px-2 py-0.5 rounded-full bg-paper-100 text-ink-700 text-[11px]">{{ ucfirst((string) $al->status) }}</span>
                                            </td>
                                            <td class="py-3 px-4 font-mono tabular-nums">{{ gmdate('i:s', (int) $al->duration_seconds) }}</td>
                                            <td class="py-3 px-4">
                                                <a href="{{ url('/call-logs/' . $al->id) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full border border-paper-200 hover:border-wa-deep text-wa-deep text-[11.5px] font-medium">
                                                    <x-lucide name="file-text" class="w-3 h-3" />
                                                    <span>{{ __('View transcript & audio') }}</span>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </div>
        @endif
    </main>

    <script>
        (function () {
            const dialForm = document.getElementById('softphone-dial-form');
            let activeCallId = null;
            if (dialForm) {
                dialForm.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const res = await fetch('{{ route("user.voice.calls.dial") }}', {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: new FormData(dialForm),
                    });
                    const j = await res.json().catch(() => ({}));
                    if (!res.ok || !j.ok) {
                        alert(j.message || '{{ __("Could not initiate call.") }}');
                        return;
                    }
                    activeCallId = j.call.id;
                    document.getElementById('active-call-target').textContent = j.call.to_number;
                    document.getElementById('active-call-status').textContent = j.mode === 'wss' ? '{{ __("WSS Ready") }}' : '{{ __("SIP Trunk") }}';
                    document.getElementById('active-call-banner').classList.remove('hidden');
                });
            }

            const hangupBtn = document.getElementById('btn-softphone-hangup');
            if (hangupBtn) {
                hangupBtn.addEventListener('click', async () => {
                    if (!activeCallId) return;
                    await fetch('{{ url("/voice/calls") }}/' + activeCallId + '/hangup', {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    });
                    window.location.reload();
                });
            }

            window.setMonitorMode = async (callId, mode) => {
                await fetch('{{ url("/voice/calls") }}/' + callId + '/monitor', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({ mode }),
                });
                window.location.reload();
            };
        })();
    </script>
</x-layouts.user>
