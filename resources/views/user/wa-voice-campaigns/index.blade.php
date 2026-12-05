<x-layouts.user :title="__('Voice Campaigns — WaDesk')" nav-key="wa-voice-campaigns">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-7 py-7 space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ url('/wa-campaigns') }}" class="w-8 h-8 rounded-full border border-paper-200 bg-paper-0 hover:border-wa-deep inline-flex items-center justify-center text-ink-600" aria-label="{{ __('Back') }}">
                    <x-lucide name="chevron-left" class="w-4 h-4" />
                </a>
                <div>
                    <div class="font-mono text-[10.5px] uppercase tracking-[0.16em] text-ink-500">
                        {{ __('WA CAMPAIGNS / VOICE') }}
                    </div>
                    <h1 class="font-serif text-[30px] leading-tight text-ink-900">
                        {{ __('AI Voice') }} <span class="italic text-wa-deep">{{ __('campaigns') }}</span>
                    </h1>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ url('/wa-campaigns') }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full border border-paper-200 bg-paper-0 hover:border-wa-deep text-[12.5px] font-medium text-ink-800">
                    <x-lucide name="megaphone" class="w-3.5 h-3.5 text-ink-600" />
                    <span>{{ __('Message Campaigns') }}</span>
                </a>
                <a href="{{ route('user.wa-voice-campaigns.create') }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12.5px] font-semibold">
                    <x-lucide name="plus" class="w-3.5 h-3.5" />
                    <span>{{ __('New Voice campaign') }}</span>
                </a>
            </div>
        </div>

        {{-- WABA Cloud API / Outbound Channel Banner --}}
        @if (!$hasCallers)
            <div class="rounded-2xl border border-accent-amber/45 bg-accent-amber/10 px-4 py-3 text-[12.5px] text-ink-900 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-start gap-2.5">
                    <x-lucide name="shield" class="w-4 h-4 text-accent-amber mt-0.5 shrink-0" />
                    <div>
                        <div class="font-semibold text-ink-900">{{ __('WABA Cloud API Required for Voice Campaigns') }}</div>
                        <div class="text-ink-700">{{ __('WhatsApp Voice Calling is supported exclusively via official WABA Cloud API numbers. Unofficial QR connections do not support voice calling.') }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('user.voice.numbers') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-wa-deep text-paper-0 text-[11.5px] font-semibold">
                        <x-lucide name="phone" class="w-3 h-3" />
                        <span>{{ __('Connect SIP Number') }}</span>
                    </a>
                    <a href="{{ url('/devices') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full border border-paper-300 bg-paper-0 text-[11.5px] font-medium">
                        <x-lucide name="plug" class="w-3 h-3" />
                        <span>{{ __('WABA Devices') }}</span>
                    </a>
                </div>
            </div>
        @endif

        {{-- Campaign Table --}}
        <div class="rounded-2xl border border-paper-200 bg-paper-0 shadow-card overflow-hidden">
            @if ($campaigns->isEmpty())
                <div class="p-12 text-center space-y-2">
                    <div class="font-serif text-[22px] text-ink-900">{{ __('No voice campaigns yet') }}</div>
                    <p class="text-[13px] text-ink-500 max-w-md mx-auto">
                        {{ __('Launch AI Voice Agent calls or Audio Broadcast Blasts with a permission-first funnel and live wallet cost control.') }}
                    </p>
                    <a href="{{ route('user.wa-voice-campaigns.create') }}"
                        class="inline-flex items-center gap-1.5 mt-2 px-5 py-2 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12.5px] font-semibold">
                        <x-lucide name="plus" class="w-3.5 h-3.5" />
                        <span>{{ __('Create 5-step voice campaign') }}</span>
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-[13px]">
                        <thead>
                            <tr class="border-b border-paper-200 bg-paper-50 text-[10.5px] font-mono uppercase tracking-[0.12em] text-ink-500">
                                <th class="py-3 px-4">{{ __('CAMPAIGN') }}</th>
                                <th class="py-3 px-4">{{ __('STRATEGY & ASSISTANT') }}</th>
                                <th class="py-3 px-4">{{ __('FUNNEL PROGRESS') }}</th>
                                <th class="py-3 px-4">{{ __('STATUS') }}</th>
                                <th class="py-3 px-4">{{ __('EST. COST') }}</th>
                                <th class="py-3 px-4 text-right">{{ __('ACTION') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-paper-200">
                            @foreach ($campaigns as $c)
                                @php
                                    $pct = $c->total_targets > 0 ? min(100, round(($c->called_count / $c->total_targets) * 100)) : 0;
                                    $cls = match ($c->status) {
                                        'running'   => 'bg-wa-mint/60 text-wa-deep',
                                        'paused'    => 'bg-accent-amber/20 text-ink-800',
                                        'completed' => 'bg-paper-100 text-ink-700',
                                        default     => 'bg-paper-100 text-ink-500',
                                    };
                                @endphp
                                <tr class="hover:bg-paper-50/60">
                                    <td class="py-3.5 px-4">
                                        <a href="{{ route('user.wa-voice-campaigns.show', $c->id) }}" class="font-semibold text-ink-900 hover:text-wa-deep">{{ $c->name }}</a>
                                        <div class="text-[11px] font-mono text-ink-400 mt-0.5">
                                            {{ $c->created_at?->format('M d, Y H:i') }} · {{ $c->timezone }}
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-paper-200 bg-paper-50 text-[11.5px] font-medium {{ $c->strategy === 'ai_agent' ? 'text-wa-deep' : 'text-ink-800' }}">
                                            <x-lucide name="{{ $c->strategy === 'ai_agent' ? 'bot' : 'volume-2' }}" class="w-3.5 h-3.5" />
                                            <span>{{ $c->strategy === 'ai_agent' ? __('AI Voice Agent') : __('Audio Broadcast') }}</span>
                                        </span>
                                        @if ($c->assistant)
                                            <div class="text-[11px] text-ink-500 mt-1">{{ $c->assistant->name }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-[12px] min-w-[150px]">
                                        <div><strong class="text-ink-900">{{ $c->called_count }}</strong> <span class="text-ink-500">/ {{ $c->total_targets }} {{ __('called') }}</span></div>
                                        <div class="w-full h-1.5 rounded-full bg-paper-100 overflow-hidden my-1">
                                            <div class="h-full bg-wa-deep rounded-full" style="width: {{ $pct }}%"></div>
                                        </div>
                                        <div class="text-[10.5px] text-ink-500">{{ $c->callable_count }} {{ __('callable') }} · {{ $c->failed_count }} {{ __('failed') }}</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $cls }}">
                                            {{ ucfirst($c->status) }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 font-mono tabular-nums text-[12.5px] text-ink-800">${{ number_format($c->estimated_cost_minor / 100, 2) }}</td>
                                    <td class="py-3.5 px-4 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <form method="POST" action="{{ route('user.wa-voice-campaigns.harvest', $c->id) }}">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded-full border border-paper-200 bg-paper-0 hover:border-wa-deep text-[11.5px] font-medium text-ink-700">
                                                    {{ __('Harvest') }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('user.wa-voice-campaigns.toggle', $c->id) }}">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded-full border border-accent-coral/35 bg-accent-coral/10 hover:bg-accent-coral/20 text-[11.5px] font-medium text-accent-coral">
                                                    {{ $c->status === 'running' ? __('Pause') : __('Resume') }}
                                                </button>
                                            </form>
                                            <a href="{{ route('user.wa-voice-campaigns.show', $c->id) }}" class="px-2.5 py-1 rounded-full border border-paper-200 bg-paper-0 hover:border-wa-deep text-ink-800 text-[11.5px] font-medium">
                                                {{ __('View Funnel') }}
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if (method_exists($campaigns, 'links'))
                    <div class="p-4 border-t border-paper-200">{{ $campaigns->links() }}</div>
                @endif
            @endif
        </div>
    </main>
</x-layouts.user>
