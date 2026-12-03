@php
    /** @var \Illuminate\Support\Collection $accounts */
    $first = $accounts->first();
    $xInner = \App\Support\SvgIcon::inner('brands', 'x');
@endphp

<x-layouts.user :title="__('New X post')" nav-key="x-posts" page="user-x-posts-create">

    {{-- ===== Sticky header bar ===== --}}
    <div class="hairline-b border-b border-paper-200 bg-paper-0 sticky top-0 z-20">
        <div class="max-w-none mx-auto px-4 sm:px-6 lg:px-7 py-3 flex items-center justify-between gap-4 flex-wrap">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('user.x.posts') }}"
                    class="w-8 h-8 rounded-full hairline border border-paper-200 bg-paper-0 hover:bg-paper-50 flex items-center justify-center" title="{{ __('Back to posts') }}">
                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M10 4l-4 4 4 4"/></svg>
                </a>
                <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0" style="background:#000"><svg viewBox="0 0 24 24" class="w-4 h-4" fill="#fff">{!! $xInner !!}</svg></span>
                <div class="min-w-0">
                    <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('X / New') }}</div>
                    <div class="font-serif font-normal tracking-[-0.01em] text-[20px] leading-tight truncate">
                        {{ __('Create') }} <span class="italic text-wa-deep">X {{ __('post') }}</span></div>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-paper-50 text-ink-700 font-mono">{{ __('Draft / unsaved') }}</span>
                <a href="{{ route('user.x.posts') }}" class="px-3.5 py-1.5 hairline border border-paper-200 rounded-full bg-paper-0 hover:bg-paper-50 text-[12px] font-medium">{{ __('Cancel') }}</a>
                <button type="submit" form="xPostForm" class="px-3.5 py-1.5 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12px] font-semibold flex items-center gap-2">
                    <svg viewBox="0 0 16 16" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 8l5 5 7-9"/></svg>
                    <span data-x-submit-label>{{ __('Publish now') }}</span>
                </button>
            </div>
        </div>
    </div>

    <section class="max-w-none mx-auto px-4 sm:px-6 lg:px-7 py-6">
        @if ($errors->any())
            <div class="mb-4 rounded-2xl border border-accent-coral/40 bg-accent-coral/10 px-4 py-3 text-[12px] text-[#A1431F]">
                <div class="font-semibold mb-1">{{ __('Could not save the post:') }}</div>
                <ul class="list-disc pl-4 space-y-0.5">@foreach ($errors->all() as $msg)<li>{{ $msg }}</li>@endforeach</ul>
            </div>
        @endif

        <form id="xPostForm" method="POST" action="{{ route('user.x.posts.store') }}" enctype="multipart/form-data"
            class="grid grid-cols-1 xl:grid-cols-[1fr_342px] gap-5" data-x-composer>
            @csrf

            {{-- ===== Left: sectioned card ===== --}}
            <div class="card bg-white border border-paper-200 rounded-[14px] shadow-card">

                {{-- 01 Account --}}
                <div class="px-[18px] py-4 hairline-b border-b border-paper-200">
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">01</span>
                        <span class="font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Account') }}</span>
                        <span class="font-mono text-[10px] text-ink-500">{{ __('required') }}</span>
                    </div>
                    <select name="x_account_id" data-x-account
                        class="w-full h-11 rounded-xl border border-paper-200 bg-paper-0 px-3 text-sm font-semibold appearance-none focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                        @foreach ($accounts as $a)
                            <option value="{{ $a->id }}" data-name="{{ $a->name ?: $a->username }}" data-handle="{{ $a->username }}" data-avatar="{{ $a->profile_image_url }}">{{ $a->label() }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- 02 Post type --}}
                <div class="px-[18px] py-4 hairline-b border-b border-paper-200">
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">02</span>
                        <span class="font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Post type') }}</span>
                    </div>
                    <input type="hidden" name="media_type" value="text" data-x-type-input>
                    <div class="grid grid-cols-3 gap-2" data-x-type-tabs>
                        @php
                            $types = [
                                'text'  => ['Text',  '<path d="M3 4h10M3 8h10M3 12h6"/>'],
                                'image' => ['Image', '<rect x="2.5" y="2.5" width="11" height="11" rx="2"/><circle cx="6" cy="6" r="1.3"/><path d="M3.5 11l3-3 2.5 2.5L11 8l1.5 1.5"/>'],
                                'video' => ['Video', '<rect x="2.5" y="3.5" width="11" height="9" rx="2"/><path d="M6.5 6l3 2-3 2z"/>'],
                            ];
                        @endphp
                        @foreach ($types as $key => $t)
                            <button type="button" data-x-type="{{ $key }}"
                                class="flex flex-col items-center gap-1.5 py-2.5 rounded-xl border text-[11.5px] font-semibold transition {{ $key === 'text' ? 'border-wa-deep bg-wa-deep/5 text-wa-deep' : 'border-paper-200 text-ink-600 hover:bg-paper-50' }}">
                                <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" stroke-linecap="round">{!! $t[1] !!}</svg>
                                {{ __($t[0]) }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- 03 Media --}}
                <div class="px-[18px] py-4 hairline-b border-b border-paper-200" data-x-field="media" hidden>
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">03</span>
                        <span class="font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Media') }}</span>
                    </div>
                    <label data-x-drop
                        class="flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-paper-300 bg-paper-50/50 px-4 py-7 text-center cursor-pointer hover:border-wa-deep hover:bg-wa-deep/5 transition">
                        <span class="w-10 h-10 rounded-full bg-paper-0 border border-paper-200 grid place-items-center text-ink-500">
                            <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M8 10.5V3.5M5 6l3-3 3 3"/><path d="M2.5 10v2a1.5 1.5 0 0 0 1.5 1.5h8A1.5 1.5 0 0 0 13.5 12v-2"/></svg>
                        </span>
                        <span class="text-[12.5px] font-semibold text-ink-800">{{ __('Click to upload or drag & drop') }}</span>
                        <span class="text-[11px] text-ink-400">{{ __('JPG / PNG / GIF for images · MP4 / MOV for video') }}</span>
                        <input type="file" name="media" accept="image/*,video/*" class="hidden" data-x-file>
                    </label>
                    <div data-x-thumbs class="hidden mt-3 flex flex-wrap gap-2"></div>
                </div>

                {{-- 04 Text --}}
                <div class="px-[18px] py-4 hairline-b border-b border-paper-200">
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">04</span>
                        <span class="font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Text') }}</span>
                        <span class="font-mono text-[10px] text-ink-500" data-x-count>0 / 280</span>
                    </div>
                    <textarea name="text" rows="5" maxlength="280" data-x-text
                        class="w-full rounded-xl border border-paper-200 bg-paper-0 px-3 py-2.5 text-sm resize-y focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10"
                        placeholder="{{ __('What\'s happening?') }}">{{ old('text') }}</textarea>
                    <div class="mt-2">@include('user.social._ai-assist', ['target' => '[data-x-text]', 'channel' => 'x'])</div>
                </div>

                {{-- 05 When to post --}}
                <div class="px-[18px] py-4">
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">05</span>
                        <span class="font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('When to post') }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 mb-2" data-x-when-tabs>
                        <button type="button" data-x-when="now" class="py-2.5 rounded-xl border text-[12.5px] font-semibold border-wa-deep bg-wa-deep/5 text-wa-deep transition">{{ __('Publish now') }}</button>
                        <button type="button" data-x-when="later" class="py-2.5 rounded-xl border text-[12.5px] font-semibold border-paper-200 text-ink-600 hover:bg-paper-50 transition">{{ __('Schedule for later') }}</button>
                    </div>
                    <div data-x-when-later hidden>
                        @php
                            $userTz = optional(auth()->user()?->currentWorkspace)->timezone ?: (config('app.timezone') ?: 'UTC');
                            try { $tzList = \DateTimeZone::listIdentifiers(); } catch (\Throwable $e) { $tzList = ['UTC','Asia/Kolkata','Asia/Dubai','Europe/London','America/New_York']; }
                        @endphp
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div>
                                <label class="font-mono text-[10px] uppercase tracking-[0.14em] text-ink-500">{{ __('Send date') }}</label>
                                <input type="date" name="send_date" class="w-full h-11 mt-1 rounded-xl border border-paper-200 bg-paper-0 px-3 text-sm focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                            </div>
                            <div>
                                <label class="font-mono text-[10px] uppercase tracking-[0.14em] text-ink-500">{{ __('Send time') }}</label>
                                <input type="time" name="send_time" class="w-full h-11 mt-1 rounded-xl border border-paper-200 bg-paper-0 px-3 text-sm focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                            </div>
                            <div>
                                <label class="font-mono text-[10px] uppercase tracking-[0.14em] text-ink-500">{{ __('Timezone') }}</label>
                                <select name="timezone" class="w-full h-11 mt-1 rounded-xl border border-paper-200 bg-paper-0 px-3 text-sm focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                                    @foreach ($tzList as $tz)<option value="{{ $tz }}" {{ $tz === $userTz ? 'selected' : '' }}>{{ $tz }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                        <p class="mt-2 text-[11px] text-ink-500">{{ __('Your post publishes automatically at the selected date & time.') }}</p>
                    </div>
                </div>
            </div>

            {{-- ===== Right: live preview ===== --}}
            <aside class="xl:sticky xl:top-[78px] self-start space-y-3">
                <div class="card bg-white border border-paper-200 rounded-[14px] shadow-card p-3">
                    <div class="flex items-center justify-between mb-2 px-1">
                        <div class="font-mono text-[9.5px] uppercase tracking-[0.16em] text-ink-500 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-wa-green animate-pulse"></span>{{ __('Live preview') }}
                        </div>
                    </div>
                    <div class="rounded-[14px] border border-paper-200 overflow-hidden bg-white max-w-[320px] mx-auto p-3">
                        <div class="flex items-start gap-2.5">
                            <span data-x-pv-avatar class="w-10 h-10 rounded-full bg-cover bg-center border border-paper-200 shrink-0 grid place-items-center" style="background:#000"
                                @if($first && $first->profile_image_url) data-has-avatar @endif>
                                @if(!($first && $first->profile_image_url))<svg viewBox="0 0 24 24" class="w-4 h-4" fill="#fff">{!! $xInner !!}</svg>@endif
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1 text-[13px]">
                                    <span data-x-pv-name class="font-semibold truncate">{{ $first->name ?? ($first->username ?? 'Your name') }}</span>
                                    <span data-x-pv-handle class="text-ink-400 truncate">{{ '@'.($first->username ?? 'handle') }}</span>
                                </div>
                                <div data-x-pv-text class="text-[13px] text-ink-800 whitespace-pre-line break-words leading-snug mt-0.5">{{ __('Your post preview will show here...') }}</div>
                                <div data-x-pv-media class="hidden mt-2 rounded-xl overflow-hidden border border-paper-200 aspect-video bg-paper-100">
                                    <img data-x-pv-img class="w-full h-full object-cover" alt="">
                                </div>
                                <div class="flex items-center gap-6 mt-2.5 text-ink-400">
                                    <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M14 10a2 2 0 0 1-2 2H5l-3 2V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2z"/></svg>
                                    <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M4 9l-2 3h8a3 3 0 0 0 0-6H6M4 9V5"/></svg>
                                    <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M8 13s-5-3-5-6.5A2.5 2.5 0 0 1 8 5a2.5 2.5 0 0 1 5 1.5C13 10 8 13 8 13z"/></svg>
                                    <svg viewBox="0 0 16 16" class="w-4 h-4 ml-auto" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M4 10v3h8v-3M8 2v8M5 5l3-3 3 3"/></svg>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="rounded-2xl border border-accent-amber/40 bg-accent-amber/10 px-3 py-2.5 text-[11px] text-[#7B5A14] flex items-start gap-2">
                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M8 1.5L1.5 13h13L8 1.5z"/><path d="M8 6.5v3M8 11h.01"/></svg>
                    <span>{{ __('X bills your connected app per post (pay-per-use API).') }}</span>
                </div>
            </aside>
        </form>
    </section>

    @push('scripts')
        <script src="{{ asset('js/user-x-posts.js') }}" defer></script>
    @endpush
</x-layouts.user>
