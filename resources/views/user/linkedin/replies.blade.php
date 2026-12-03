<x-layouts.user :title="__('LinkedIn comment auto-reply')" nav-key="linkedin-posts" page="user-linkedin-replies">
    <div class="max-w-none mx-auto px-4 sm:px-6 lg:px-7 py-7">

        @if (session('status'))
            <div class="mb-4 rounded-2xl border border-wa-green/40 bg-wa-bubble px-4 py-3 text-[12.5px] text-wa-deep">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded-2xl border border-accent-coral/40 bg-accent-coral/10 px-4 py-3 text-[12.5px] text-[#A1431F]">{{ session('error') }}</div>
        @endif

        <div class="mb-4 flex items-end justify-between gap-4 flex-wrap">
            <div class="min-w-0">
                <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-ink-500 mb-2">{{ __('LinkedIn / Automation') }}</div>
                <h1 class="font-serif font-normal tracking-[-0.01em] text-[30px] sm:text-[36px] lg:text-[44px] leading-[1.0]">{{ __('Comment') }} <span class="italic text-wa-deep">{{ __('auto-reply') }}</span>.</h1>
                <p class="text-[13px] text-ink-600 mt-2 max-w-2xl">{{ __('Reply to comments on your published LinkedIn posts automatically when they match a keyword — with a fixed reply or AI.') }}</p>
            </div>
            <a href="{{ route('user.linkedin.posts') }}" class="px-4 py-2 rounded-full border border-paper-200 hover:border-wa-deep bg-paper-0 text-[12px] font-semibold">{{ __('Back to posts') }}</a>
        </div>

        <div class="mb-4 rounded-2xl border border-accent-amber/40 bg-accent-amber/10 px-4 py-3 text-[12px] text-[#7B5A14] flex items-start gap-2.5">
            <svg viewBox="0 0 16 16" class="w-4 h-4 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M8 1.5L1.5 13h13L8 1.5z"/><path d="M8 6.5v3M8 11h.01"/></svg>
            <span>{{ __('Reading & replying to comments uses LinkedIn\'s Community Management API — your LinkedIn app needs that product approved for this to run. Rules you add here start working automatically once it is.') }}</span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[380px_1fr] gap-5">
            {{-- Composer --}}
            <form method="POST" action="{{ route('user.linkedin.replies.store') }}" class="card bg-white border border-paper-200 rounded-[14px] shadow-card p-5 h-fit space-y-3">
                @csrf
                <h2 class="font-serif text-[18px]">{{ __('New rule') }}</h2>
                <div>
                    <label class="block text-[11px] font-mono uppercase tracking-[0.14em] text-ink-500 mb-1">{{ __('Account') }}</label>
                    <select name="linkedin_account_id" class="w-full px-3 py-2 border border-paper-200 rounded-xl text-[12.5px] bg-paper-50">
                        <option value="">{{ __('Any connected account') }}</option>
                        @foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->label() }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-mono uppercase tracking-[0.14em] text-ink-500 mb-1">{{ __('Match') }}</label>
                    <select name="match_type" class="w-full px-3 py-2 border border-paper-200 rounded-xl text-[12.5px] bg-paper-50">
                        <option value="contains">{{ __('Comment contains a keyword') }}</option>
                        <option value="exact">{{ __('Comment exactly equals') }}</option>
                        <option value="any">{{ __('Any comment') }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-mono uppercase tracking-[0.14em] text-ink-500 mb-1">{{ __('Keywords (comma-separated)') }}</label>
                    <input type="text" name="keywords" placeholder="price, demo, info" class="w-full px-3 py-2 border border-paper-200 rounded-xl text-[12.5px] bg-paper-50" />
                </div>
                <div>
                    <label class="block text-[11px] font-mono uppercase tracking-[0.14em] text-ink-500 mb-1">{{ __('Reply text') }}</label>
                    <textarea name="reply_text" rows="3" maxlength="1250" class="w-full px-3 py-2 border border-paper-200 rounded-xl text-[12.5px] bg-paper-50" placeholder="{{ __('Thanks for your comment! We\'ll DM you the details.') }}"></textarea>
                </div>
                <label class="flex items-center gap-2 text-[12.5px]"><input type="checkbox" name="use_ai" value="1"> <span>{{ __('Generate the reply with AI') }}</span></label>
                @include('user.social._ai-agent-select', ['selected' => null, 'class' => 'w-full px-3 py-2 border border-paper-200 rounded-xl text-[12.5px] bg-paper-50'])
                <div>
                    <label class="block text-[11px] font-mono uppercase tracking-[0.14em] text-ink-500 mb-1">{{ __('AI instruction (optional)') }}</label>
                    <input type="text" name="ai_prompt" placeholder="{{ __('Reply warmly and invite them to book a call') }}" class="w-full px-3 py-2 border border-paper-200 rounded-xl text-[12.5px] bg-paper-50" />
                </div>
                <button class="w-full px-5 py-2.5 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[13px] font-semibold">{{ __('Add rule') }}</button>
            </form>

            {{-- Rules + activity --}}
            <div class="space-y-4">
                <div class="card bg-white border border-paper-200 rounded-[14px] shadow-card p-5">
                    <h2 class="font-serif text-[18px] mb-3">{{ __('Rules') }}</h2>
                    @forelse ($rules as $r)
                        <div class="flex items-center justify-between gap-3 py-2.5 border-b border-paper-100 last:border-0">
                            <div class="min-w-0">
                                <div class="text-[12.5px] font-semibold text-ink-900 truncate">{{ $r->match_type === 'any' ? __('Any comment') : ($r->match_type.': '.$r->keywords) }}</div>
                                <div class="text-[11px] text-ink-500 truncate">{{ $r->use_ai ? __('AI reply') : \Illuminate\Support\Str::limit($r->reply_text, 70) }} · {{ $r->matched_count }} {{ __('matched') }}</div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <form method="POST" action="{{ route('user.linkedin.replies.toggle', $r->id) }}">@csrf
                                    <button class="px-2.5 py-1 rounded-full text-[10.5px] font-mono {{ $r->active ? 'bg-wa-mint text-wa-deep' : 'bg-paper-100 text-ink-500' }}">{{ $r->active ? __('Active') : __('Paused') }}</button>
                                </form>
                                <form method="POST" action="{{ route('user.linkedin.replies.destroy', $r->id) }}">@csrf @method('DELETE')
                                    <button class="w-7 h-7 rounded-full border border-paper-200 hover:bg-accent-coral/10 hover:border-accent-coral hover:text-accent-coral grid place-items-center text-ink-400"><x-act name="delete" class="w-3 h-3" /></button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-[12.5px] text-ink-400">{{ __('No rules yet. Add one on the left.') }}</p>
                    @endforelse
                </div>

                <div class="card bg-white border border-paper-200 rounded-[14px] shadow-card p-5">
                    <h2 class="font-serif text-[18px] mb-3">{{ __('Recent activity') }}</h2>
                    @forelse ($log as $l)
                        <div class="flex items-center justify-between gap-3 py-1.5 text-[11.5px] border-b border-paper-100 last:border-0">
                            <span class="font-mono text-ink-500 truncate">{{ \Illuminate\Support\Str::limit($l->comment_urn, 40) }}</span>
                            <span class="shrink-0 px-2 py-0.5 rounded-full font-mono text-[10px] {{ $l->action === 'replied' ? 'bg-wa-mint text-wa-deep' : ($l->action === 'error' ? 'bg-accent-coral/10 text-[#A1431F]' : 'bg-paper-100 text-ink-500') }}">{{ $l->action }}</span>
                        </div>
                    @empty
                        <p class="text-[12.5px] text-ink-400">{{ __('No activity yet.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layouts.user>
