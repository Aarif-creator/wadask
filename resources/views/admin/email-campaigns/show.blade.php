<x-layouts.admin :title="__('Campaign')" admin-key="email-campaigns">
    <header class="h-16 bg-paper-0 hairline-b border-b border-paper-200 flex items-center px-4 sm:px-7 gap-4 sticky top-0 z-30">
        <div class="flex items-center gap-2 text-[12px] font-mono text-ink-500 shrink-0 min-w-0">
            <a href="{{ url('/admin') }}" class="uppercase tracking-[0.16em] hover:text-ink-900">{{ __('Admin') }}</a>
            <svg viewBox="0 0 12 12" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3l3 3-3 3" /></svg>
            <a href="{{ route('admin.email-campaigns.index') }}" class="hover:text-ink-900">{{ __('Email campaigns') }}</a>
            <svg viewBox="0 0 12 12" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3l3 3-3 3" /></svg>
            <span class="text-ink-900 normal-case tracking-normal truncate">{{ \Illuminate\Support\Str::limit($campaign->subject, 40) }}</span>
        </div>
        <div class="ml-auto flex items-center gap-2" data-admin-header-right></div>
    </header>

    <main class="px-4 sm:px-7 py-7 space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-ink-500 mb-2">{{ __('Campaign') }}</div>
                <h1 class="font-serif font-normal tracking-[-0.01em] text-[26px] sm:text-[34px] leading-tight break-words">{{ $campaign->subject }}</h1>
                <div class="text-[12px] text-ink-500 mt-2 font-mono">
                    {{ ucfirst($campaign->segment) }} · {{ __('created') }} {{ $campaign->created_at?->diffForHumans() }}
                    @if ($campaign->admin) · {{ $campaign->admin->name }} @endif
                </div>
            </div>
            <form method="POST" action="{{ route('admin.email-campaigns.destroy', $campaign->id) }}"
                  data-confirm="{{ __('Delete this campaign and its send log? This does not recall any emails already sent.') }}">
                @csrf @method('DELETE')
                <button type="submit" class="px-3.5 py-2 rounded-full border border-accent-coral/40 text-accent-coral text-[12.5px] font-semibold hover:bg-accent-coral/10">{{ __('Delete') }}</button>
            </form>
        </div>

        @php
            $tone = ['sent' => 'bg-wa-mint text-wa-deep', 'sending' => 'bg-accent-amber/15 text-[#7B5A14]', 'queued' => 'bg-accent-amber/15 text-[#7B5A14]', 'failed' => 'bg-accent-coral/15 text-accent-coral'][$campaign->status] ?? 'bg-paper-100 text-ink-600';
            $pct = $campaign->progressPct();
        @endphp

        <div class="bg-paper-0 border border-paper-200 rounded-[14px] p-5 shadow-card space-y-4">
            <div class="flex items-center justify-between">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-mono {{ $tone }}">{{ ucfirst($campaign->status) }}</span>
                <span class="text-[12px] font-mono text-ink-500">{{ number_format($campaign->sent_count) }} / {{ number_format($campaign->total_recipients) }} {{ __('sent') }}</span>
            </div>
            <div class="h-2 rounded-full bg-paper-100 overflow-hidden">
                <div class="h-full bg-wa-deep transition-all" style="width: {{ $pct }}%"></div>
            </div>
            <div class="grid grid-cols-3 gap-3 pt-1">
                <div><div class="font-mono text-[10px] uppercase tracking-[0.14em] text-ink-500">{{ __('Sent') }}</div><div class="font-serif text-[22px] text-wa-deep">{{ number_format($breakdown['sent']) }}</div></div>
                <div><div class="font-mono text-[10px] uppercase tracking-[0.14em] text-ink-500">{{ __('Pending') }}</div><div class="font-serif text-[22px]">{{ number_format($breakdown['pending']) }}</div></div>
                <div><div class="font-mono text-[10px] uppercase tracking-[0.14em] text-ink-500">{{ __('Failed') }}</div><div class="font-serif text-[22px] {{ $breakdown['failed'] ? 'text-accent-coral' : '' }}">{{ number_format($breakdown['failed']) }}</div></div>
            </div>
        </div>

        <div class="bg-paper-0 border border-paper-200 rounded-[14px] shadow-card overflow-hidden">
            <div class="px-4 py-3 border-b border-paper-200 font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Recipients') }}</div>
            <div class="overflow-x-auto">
                <table class="w-full text-[13px]">
                    <thead>
                        <tr class="text-left text-ink-500 font-mono text-[10.5px] uppercase tracking-[0.12em] border-b border-paper-200">
                            <th class="px-4 py-3 font-medium">{{ __('Email') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Name') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Detail') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recipients as $r)
                            <tr class="border-b border-paper-100 last:border-0">
                                <td class="px-4 py-2.5 font-mono text-[12px] text-ink-700">{{ $r->email }}</td>
                                <td class="px-4 py-2.5 text-ink-600">{{ $r->name ?: '—' }}</td>
                                <td class="px-4 py-2.5">
                                    @php $rt = ['sent' => 'bg-wa-mint text-wa-deep', 'failed' => 'bg-accent-coral/15 text-accent-coral'][$r->status] ?? 'bg-paper-100 text-ink-600'; @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10.5px] font-mono {{ $rt }}">{{ ucfirst($r->status) }}</span>
                                </td>
                                <td class="px-4 py-2.5 text-[11.5px] text-ink-500">{{ $r->status === 'sent' ? $r->sent_at?->diffForHumans() : ($r->error ?: '—') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $recipients->links() }}</div>
    </main>

    @if (in_array($campaign->status, ['queued', 'sending'], true))
        @push('scripts')
            <script>setTimeout(function () { window.location.reload(); }, 5000);</script>
        @endpush
    @endif
</x-layouts.admin>
