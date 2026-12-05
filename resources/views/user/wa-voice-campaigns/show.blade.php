<x-layouts.user :title="$campaign->name" nav-key="wa-voice-campaigns">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-7 py-7 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ route('user.wa-voice-campaigns.index') }}" class="inline-flex items-center gap-1 text-[12px] text-ink-500 hover:text-wa-deep">
                    <x-lucide name="chevron-left" class="w-3.5 h-3.5" />
                    <span>{{ __('Back to Voice Campaigns') }}</span>
                </a>
                <h1 class="font-serif text-[28px] leading-tight text-ink-900 mt-1">{{ $campaign->name }}</h1>
                <div class="text-[12px] font-mono text-ink-500 flex items-center gap-2 mt-0.5">
                    <span>{{ $campaign->caller_label }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-paper-100 text-[10.5px] text-ink-700">{{ ucfirst($campaign->status) }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <form method="POST" action="{{ route('user.wa-voice-campaigns.harvest', $campaign->id) }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full border border-paper-200 bg-paper-0 hover:border-wa-deep text-[12.5px] font-medium">
                        <x-lucide name="refresh-cw" class="w-3.5 h-3.5" />
                        <span>{{ __('Harvest Funnel') }}</span>
                    </button>
                </form>
                <form method="POST" action="{{ route('user.wa-voice-campaigns.toggle', $campaign->id) }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12.5px] font-semibold">
                        <x-lucide name="{{ $campaign->status === 'running' ? 'pause' : 'play' }}" class="w-3.5 h-3.5" />
                        <span>{{ $campaign->status === 'running' ? __('Pause') : __('Resume') }}</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-4">
            <div class="rounded-2xl border border-paper-200 bg-paper-0 p-4 shadow-card">
                <div class="text-[11px] font-mono uppercase tracking-[0.14em] text-ink-500">{{ __('Permission Requested') }}</div>
                <div class="font-serif text-[28px] mt-1 text-ink-900">{{ $funnel['requested'] }}</div>
            </div>
            <div class="rounded-2xl border border-paper-200 bg-paper-0 p-4 shadow-card">
                <div class="text-[11px] font-mono uppercase tracking-[0.14em] text-ink-500">{{ __('Allowed (Callable)') }}</div>
                <div class="font-serif text-[28px] mt-1 text-wa-deep">{{ $funnel['allowed'] }}</div>
            </div>
            <div class="rounded-2xl border border-paper-200 bg-paper-0 p-4 shadow-card">
                <div class="text-[11px] font-mono uppercase tracking-[0.14em] text-ink-500">{{ __('Declined') }}</div>
                <div class="font-serif text-[28px] mt-1 text-accent-coral">{{ $funnel['declined'] }}</div>
            </div>
        </div>

        <div class="rounded-2xl border border-paper-200 bg-paper-0 shadow-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-[13px]">
                    <thead>
                        <tr class="border-b border-paper-200 bg-paper-50 text-[11px] font-mono uppercase tracking-[0.12em] text-ink-500">
                            <th class="py-3 px-4">{{ __('Recipient') }}</th>
                            <th class="py-3 px-4">{{ __('Phone') }}</th>
                            <th class="py-3 px-4">{{ __('Permission') }}</th>
                            <th class="py-3 px-4">{{ __('Call Status') }}</th>
                            <th class="py-3 px-4">{{ __('Duration') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-paper-200">
                        @foreach ($recipients as $r)
                            <tr>
                                <td class="py-2.5 px-4 font-medium">{{ $r->name ?: '—' }}</td>
                                <td class="py-2.5 px-4 font-mono text-[12px]">{{ $r->phone }}</td>
                                <td class="py-2.5 px-4">
                                    @php
                                        $permIcon = $r->permission_status === 'allowed' ? 'check' : ($r->permission_status === 'declined' ? 'x' : 'clock');
                                    @endphp
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium {{ $r->permission_status === 'allowed' ? 'bg-wa-mint/60 text-wa-deep' : ($r->permission_status === 'declined' ? 'bg-accent-coral/15 text-accent-coral' : 'bg-paper-100 text-ink-700') }}">
                                        <x-lucide name="{{ $permIcon }}" class="w-3 h-3" />
                                        <span>{{ ucfirst($r->permission_status) }}</span>
                                    </span>
                                </td>
                                <td class="py-2.5 px-4">{{ ucfirst($r->call_status) }}</td>
                                <td class="py-2.5 px-4 font-mono">{{ gmdate('i:s', (int) $r->duration_seconds) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-paper-200">{{ $recipients->links() }}</div>
        </div>
    </main>
</x-layouts.user>
