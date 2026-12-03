@php
    /** @var \Illuminate\Support\Collection $accounts */
    $first = $accounts->first();
    $liInner = \App\Support\SvgIcon::inner('brands', 'linkedin');
@endphp

<x-layouts.user :title="__('New LinkedIn post')" nav-key="linkedin-posts" page="user-linkedin-posts-create">

    {{-- ===== Sticky header bar ===== --}}
    <div class="hairline-b border-b border-paper-200 bg-paper-0 sticky top-0 z-20">
        <div class="max-w-none mx-auto px-4 sm:px-6 lg:px-7 py-3 flex items-center justify-between gap-4 flex-wrap">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('user.linkedin.posts') }}"
                    class="w-8 h-8 rounded-full hairline border border-paper-200 bg-paper-0 hover:bg-paper-50 flex items-center justify-center" title="{{ __('Back to posts') }}">
                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M10 4l-4 4 4 4"/></svg>
                </a>
                <span class="w-8 h-8 rounded-full flex items-center justify-center shrink-0" style="background:#0A66C2"><svg viewBox="0 0 24 24" class="w-4 h-4" fill="#fff">{!! $liInner !!}</svg></span>
                <div class="min-w-0">
                    <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('LinkedIn / New') }}</div>
                    <div class="font-serif font-normal tracking-[-0.01em] text-[20px] leading-tight truncate">
                        {{ __('Create LinkedIn') }} <span class="italic text-wa-deep">{{ __('post') }}</span></div>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-paper-50 text-ink-700 font-mono">{{ __('Draft / unsaved') }}</span>
                <a href="{{ route('user.linkedin.posts') }}" class="px-3.5 py-1.5 hairline border border-paper-200 rounded-full bg-paper-0 hover:bg-paper-50 text-[12px] font-medium">{{ __('Cancel') }}</a>
                <button type="submit" form="liPostForm" class="px-3.5 py-1.5 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12px] font-semibold flex items-center gap-2">
                    <svg viewBox="0 0 16 16" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 8l5 5 7-9"/></svg>
                    <span data-li-submit-label>{{ __('Publish now') }}</span>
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

        <form id="liPostForm" method="POST" action="{{ route('user.linkedin.posts.store') }}" enctype="multipart/form-data"
            class="grid grid-cols-1 xl:grid-cols-[1fr_342px] gap-5" data-li-composer>
            @csrf

            {{-- ===== Left: sectioned card ===== --}}
            <div class="card bg-white border border-paper-200 rounded-[14px] shadow-card">

                {{-- 01 Account --}}
                <div class="px-[18px] py-4 hairline-b border-b border-paper-200">
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">01</span>
                        <span class="font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Post as') }}</span>
                        <span class="font-mono text-[10px] text-ink-500">{{ __('required') }}</span>
                    </div>
                    <select name="linkedin_account_id" data-li-account
                        class="w-full h-11 rounded-xl border border-paper-200 bg-paper-0 px-3 text-sm font-semibold appearance-none focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                        @foreach ($accounts as $a)
                            <option value="{{ $a->id }}" data-name="{{ $a->label() }}" data-avatar="{{ $a->profile_pic_url }}">{{ $a->label() }}{{ $a->type === 'organization' ? ' ('.__('Page').')' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- 02 Post type --}}
                <div class="px-[18px] py-4 hairline-b border-b border-paper-200">
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">02</span>
                        <span class="font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Post type') }}</span>
                    </div>
                    <input type="hidden" name="media_type" value="text" data-li-type-input>
                    <div class="grid grid-cols-5 gap-2" data-li-type-tabs>
                        @php
                            $types = [
                                'text'     => ['Text',     '<path d="M3 4h10M3 8h10M3 12h6"/>'],
                                'image'    => ['Image',    '<rect x="2.5" y="2.5" width="11" height="11" rx="2"/><circle cx="6" cy="6" r="1.3"/><path d="M3.5 11l3-3 2.5 2.5L11 8l1.5 1.5"/>'],
                                'video'    => ['Video',    '<rect x="2.5" y="3.5" width="11" height="9" rx="2"/><path d="M6.5 6l3 2-3 2z"/>'],
                                'carousel' => ['Carousel', '<rect x="4" y="3.5" width="8" height="9" rx="1.5"/><path d="M2 5.5v5M14 5.5v5"/>'],
                                'article'  => ['Link',     '<path d="M6.5 9.5a3 3 0 0 0 4 0l2-2a3 3 0 0 0-4-4l-1 1"/><path d="M9.5 6.5a3 3 0 0 0-4 0l-2 2a3 3 0 0 0 4 4l1-1"/>'],
                            ];
                        @endphp
                        @foreach ($types as $key => $t)
                            <button type="button" data-li-type="{{ $key }}"
                                class="flex flex-col items-center gap-1.5 py-2.5 rounded-xl border text-[11.5px] font-semibold transition {{ $key === 'text' ? 'border-wa-deep bg-wa-deep/5 text-wa-deep' : 'border-paper-200 text-ink-600 hover:bg-paper-50' }}">
                                <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" stroke-linecap="round">{!! $t[1] !!}</svg>
                                {{ __($t[0]) }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- 03 Media (image/video) --}}
                <div class="px-[18px] py-4 hairline-b border-b border-paper-200" data-li-field="media" hidden>
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">03</span>
                        <span class="font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Media') }}</span>
                    </div>
                    <label data-li-drop
                        class="flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-paper-300 bg-paper-50/50 px-4 py-7 text-center cursor-pointer hover:border-wa-deep hover:bg-wa-deep/5 transition">
                        <span class="w-10 h-10 rounded-full bg-paper-0 border border-paper-200 grid place-items-center text-ink-500">
                            <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M8 10.5V3.5M5 6l3-3 3 3"/><path d="M2.5 10v2a1.5 1.5 0 0 0 1.5 1.5h8A1.5 1.5 0 0 0 13.5 12v-2"/></svg>
                        </span>
                        <span class="text-[12.5px] font-semibold text-ink-800">{{ __('Click to upload or drag & drop') }}</span>
                        <span class="text-[11px] text-ink-400">{{ __('JPG / PNG / GIF for images · MP4 / MOV for video') }}</span>
                        <input type="file" name="media" accept="image/*,video/*" class="hidden" data-li-file>
                    </label>
                    <div data-li-thumbs class="hidden mt-3 flex flex-wrap gap-2"></div>
                </div>

                {{-- 03 Carousel (2–20 images) --}}
                <div class="px-[18px] py-4 hairline-b border-b border-paper-200" data-li-field="carousel" hidden>
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">03</span>
                        <span class="font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Carousel') }}</span>
                        <span class="font-mono text-[10px] text-ink-500">{{ __('2–20 images') }}</span>
                    </div>
                    <label data-li-cdrop
                        class="flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-paper-300 bg-paper-50/50 px-4 py-7 text-center cursor-pointer hover:border-wa-deep hover:bg-wa-deep/5 transition">
                        <span class="w-10 h-10 rounded-full bg-paper-0 border border-paper-200 grid place-items-center text-ink-500">
                            <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="4" y="3.5" width="8" height="9" rx="1.5"/><path d="M2 5.5v5M14 5.5v5"/></svg>
                        </span>
                        <span class="text-[12.5px] font-semibold text-ink-800">{{ __('Add 2 to 20 images') }}</span>
                        <span class="text-[11px] text-ink-400">{{ __('JPG / PNG / GIF — the order you pick is the order shown') }}</span>
                        <input type="file" name="carousel[]" accept="image/*" multiple class="hidden" data-li-cfile>
                    </label>
                    <div data-li-cthumbs class="hidden mt-3 flex flex-wrap gap-2"></div>
                </div>

                {{-- 03 Link (article) --}}
                <div class="px-[18px] py-4 hairline-b border-b border-paper-200" data-li-field="article" hidden>
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">03</span>
                        <span class="font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Link') }}</span>
                    </div>
                    <input type="url" name="link_url" placeholder="https://..." data-li-link
                        class="w-full h-11 rounded-xl border border-paper-200 bg-paper-0 px-3 text-sm focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                    <p class="text-[11px] text-ink-400 mt-2">{{ __('LinkedIn builds a preview card from this link.') }}</p>
                </div>

                {{-- 04 Text --}}
                <div class="px-[18px] py-4 hairline-b border-b border-paper-200">
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">04</span>
                        <span class="font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Text') }}</span>
                        <span class="font-mono text-[10px] text-ink-500" data-li-count>0 / 3000</span>
                    </div>
                    <textarea name="text" rows="5" maxlength="3000" data-li-text
                        class="w-full rounded-xl border border-paper-200 bg-paper-0 px-3 py-2.5 text-sm resize-y focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10"
                        placeholder="{{ __('Share an update, a win, or a link...') }}">{{ old('text') }}</textarea>
                    <div class="mt-2">@include('user.social._ai-assist', ['target' => '[data-li-text]', 'channel' => 'linkedin'])</div>
                </div>

                {{-- 05 Visibility --}}
                <div class="px-[18px] py-4 hairline-b border-b border-paper-200">
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">05</span>
                        <span class="font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Visibility') }}</span>
                    </div>
                    <input type="hidden" name="visibility" value="PUBLIC" data-li-vis-input>
                    <div class="grid grid-cols-2 gap-2" data-li-vis-tabs>
                        <button type="button" data-li-vis="PUBLIC" class="py-2.5 rounded-xl border text-[12.5px] font-semibold border-wa-deep bg-wa-deep/5 text-wa-deep transition">{{ __('Anyone (public)') }}</button>
                        <button type="button" data-li-vis="CONNECTIONS" class="py-2.5 rounded-xl border text-[12.5px] font-semibold border-paper-200 text-ink-600 hover:bg-paper-50 transition">{{ __('Connections only') }}</button>
                    </div>
                </div>

                {{-- 06 When to post --}}
                <div class="px-[18px] py-4">
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">06</span>
                        <span class="font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('When to post') }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 mb-2" data-li-when-tabs>
                        <button type="button" data-li-when="now" class="py-2.5 rounded-xl border text-[12.5px] font-semibold border-wa-deep bg-wa-deep/5 text-wa-deep transition">{{ __('Publish now') }}</button>
                        <button type="button" data-li-when="later" class="py-2.5 rounded-xl border text-[12.5px] font-semibold border-paper-200 text-ink-600 hover:bg-paper-50 transition">{{ __('Schedule for later') }}</button>
                    </div>
                    <div data-li-when-later hidden>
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
                    <div class="rounded-[14px] border border-paper-200 overflow-hidden bg-white max-w-[320px] mx-auto">
                        <div class="flex items-center gap-2.5 px-3 py-2.5">
                            <span data-li-pv-avatar class="w-9 h-9 rounded-full bg-cover bg-center border border-paper-200 shrink-0 grid place-items-center text-white" style="background:#0A66C2"
                                @if($first && $first->profile_pic_url) data-has-avatar @endif>
                                @if(!($first && $first->profile_pic_url))<svg viewBox="0 0 24 24" class="w-4 h-4" fill="#fff">{!! $liInner !!}</svg>@endif
                            </span>
                            <div class="min-w-0 flex-1">
                                <div data-li-pv-name class="text-[13px] font-semibold truncate">{{ $first->label() ?? 'Your profile' }}</div>
                                <div class="text-[10.5px] text-ink-400 flex items-center gap-1">
                                    {{ __('Now') }} ·
                                    <svg data-li-pv-globe viewBox="0 0 16 16" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="1.4"><circle cx="8" cy="8" r="6"/><path d="M2 8h12M8 2c2 2 2 10 0 12M8 2c-2 2-2 10 0 12"/></svg>
                                    <svg data-li-pv-people viewBox="0 0 16 16" class="w-3 h-3 hidden" fill="none" stroke="currentColor" stroke-width="1.4"><circle cx="6" cy="6" r="2.2"/><path d="M2 13c0-2.2 2-3.2 4-3.2s4 1 4 3.2"/><path d="M11 6.2a2 2 0 0 1 0 3.6M14 13c0-1.6-1-2.6-2.4-3"/></svg>
                                </div>
                            </div>
                        </div>
                        <div class="px-3 pb-2">
                            <div data-li-pv-text class="text-[12.5px] text-ink-800 whitespace-pre-line break-words leading-snug">{{ __('Your text preview will show here...') }}</div>
                        </div>
                        <div data-li-pv-media class="hidden aspect-video bg-paper-100 border-t border-paper-200">
                            <img data-li-pv-img class="w-full h-full object-cover" alt="">
                        </div>
                        <div data-li-pv-link class="hidden border-t border-paper-200 px-3 py-2 bg-paper-50">
                            <div class="text-[11px] text-ink-400 truncate" data-li-pv-linkurl></div>
                            <div class="text-[12px] font-semibold text-ink-800">{{ __('Shared link') }}</div>
                        </div>
                        <div class="flex items-center gap-5 px-3 py-2.5 border-t border-paper-100 text-ink-500">
                            <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M4 7v6H2V7zM6 13V7l2-5c1 0 1.5.8 1.3 1.6L8.7 6H13c.7 0 1.2.6 1 1.3l-1.2 4.4c-.1.5-.6.9-1.1.9H6z"/></svg>
                            <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M14 10a2 2 0 0 1-2 2H5l-3 2V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2z"/></svg>
                            <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M13 7.5 8.5 3v2.5C4 5.5 2 8.5 2 12c1.2-2 3-3 6.5-3V11.5z"/></svg>
                            <svg viewBox="0 0 16 16" class="w-4 h-4 ml-auto" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M13 3 7 9M13 3l-4 10-2-4-4-2z"/></svg>
                        </div>
                    </div>
                </div>
            </aside>
        </form>
    </section>

    @push('scripts')
        <script src="{{ asset('js/user-linkedin-posts.js') }}" defer></script>
    @endpush
</x-layouts.user>
