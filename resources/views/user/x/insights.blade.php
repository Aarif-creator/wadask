<x-layouts.user :title="__('X insights')" nav-key="x-posts" page="user-x-insights">
    <div class="max-w-none mx-auto px-4 sm:px-6 lg:px-7 py-7">

        @php
            $totals = ['like_count'=>0,'retweet_count'=>0,'reply_count'=>0,'quote_count'=>0,'impression_count'=>0];
            foreach ($metrics as $m) { foreach ($totals as $k=>$v) { $totals[$k] += (int)($m[$k] ?? 0); } }
            $labels = ['impression_count'=>__('Impressions'),'like_count'=>__('Likes'),'retweet_count'=>__('Reposts'),'reply_count'=>__('Replies'),'quote_count'=>__('Quotes')];
        @endphp

        <div class="mb-4 flex items-end justify-between gap-4 flex-wrap">
            <div class="min-w-0">
                <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-ink-500 mb-2">{{ __('X / Insights') }}</div>
                <h1 class="font-serif font-normal tracking-[-0.01em] text-[30px] sm:text-[36px] lg:text-[44px] leading-[1.0]">{{ __('Post') }} <span class="italic text-wa-deep">{{ __('insights') }}</span>.</h1>
                <p class="text-[13px] text-ink-600 mt-2 max-w-2xl">{{ __('Engagement on your published tweets. These are metered X API reads, cached for 15 minutes.') }}</p>
            </div>
            <div class="flex items-center gap-2 pb-1">
                <a href="{{ route('user.x.posts') }}" class="px-4 py-2 rounded-full border border-paper-200 hover:border-wa-deep bg-paper-0 text-[12px] font-semibold">{{ __('Back to posts') }}</a>
                <a href="{{ route('user.x.insights', ['refresh' => 1]) }}" class="px-4 py-2 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12px] font-semibold">{{ __('Refresh (billable)') }}</a>
            </div>
        </div>

        {{-- Totals --}}
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-5">
            @foreach ($labels as $k => $lbl)
                <div class="bg-paper-0 border border-paper-200 rounded-2xl p-4 shadow-card">
                    <div class="font-mono text-[10px] uppercase tracking-[0.14em] text-ink-500">{{ $lbl }}</div>
                    <div class="text-[26px] font-serif mt-1">{{ number_format($totals[$k]) }}</div>
                </div>
            @endforeach
        </div>

        {{-- Per-post --}}
        <div class="card bg-white border border-paper-200 rounded-[14px] shadow-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-[12.5px] min-w-[700px]">
                    <thead class="bg-paper-50 text-ink-500 font-mono text-[10px] uppercase tracking-[0.12em]">
                        <tr>
                            <th class="text-left px-4 py-3">{{ __('Tweet') }}</th>
                            <th class="text-right px-3 py-3">{{ __('Impr.') }}</th>
                            <th class="text-right px-3 py-3">{{ __('Likes') }}</th>
                            <th class="text-right px-3 py-3">{{ __('Reposts') }}</th>
                            <th class="text-right px-3 py-3">{{ __('Replies') }}</th>
                            <th class="text-right px-4 py-3">{{ __('Quotes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($posts as $p)
                            @php $m = $metrics[$p->provider_tweet_id] ?? []; @endphp
                            <tr class="border-t border-paper-100">
                                <td class="px-4 py-3 max-w-[340px]">
                                    <div class="truncate text-ink-800">{{ $p->text ?: '('.$p->media_type.')' }}</div>
                                    <div class="text-[10.5px] text-ink-400 font-mono">{{ $p->account?->label() }} · {{ $p->published_at?->format('M j, H:i') }}</div>
                                </td>
                                <td class="text-right px-3 py-3 font-mono">{{ number_format((int)($m['impression_count'] ?? 0)) }}</td>
                                <td class="text-right px-3 py-3 font-mono">{{ number_format((int)($m['like_count'] ?? 0)) }}</td>
                                <td class="text-right px-3 py-3 font-mono">{{ number_format((int)($m['retweet_count'] ?? 0)) }}</td>
                                <td class="text-right px-3 py-3 font-mono">{{ number_format((int)($m['reply_count'] ?? 0)) }}</td>
                                <td class="text-right px-4 py-3 font-mono">{{ number_format((int)($m['quote_count'] ?? 0)) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-ink-400">{{ __('No published tweets yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.user>
