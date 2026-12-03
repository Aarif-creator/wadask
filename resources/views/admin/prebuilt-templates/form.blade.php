<x-layouts.admin :title="__('Admin · Pre-built Template')" admin-key="prebuilt-templates" page="admin-prebuilt-template">
    @php
        $blueprint = $blueprint ?? null;
        $mode      = $mode ?? 'create';
        $isEdit    = $mode === 'edit' && $blueprint;
        $action    = $isEdit ? route('admin.prebuilt-templates.update', $blueprint->id) : route('admin.prebuilt-templates.store');
        $btns      = old('buttons', $isEdit ? ($blueprint->buttons ?: []) : []);
        $btns      = array_values(array_filter($btns, fn ($b) => is_array($b) && ($b['type'] ?? '') !== ''));
        $cats      = ['marketing', 'utility', 'authentication'];
        $curType   = old('template_type', $blueprint->template_type ?? 'standard');
        $curType   = in_array($curType, ['standard', 'media'], true) ? $curType : 'standard';
        $curAttach = old('attachment_type', $blueprint->attachment_type ?? 'image');
        $curAttach = in_array($curAttach, ['image', 'video', 'document'], true) ? $curAttach : 'image';
        $mediaUrl  = ($isEdit && $blueprint->attachment_file) ? media_url($blueprint->attachment_file) : '';
        $btnTypes  = ['quick_reply' => __('Quick reply'), 'url' => __('URL'), 'phone_number' => __('Phone')];
        // Built in raw PHP (not inline in the Blade echo): a literal {{1}} inside a
        // {{ __() }} echo makes the Blade compiler choke ("Unclosed '(' ...").
        $bodyPlaceholder = 'Type your message. Use {{1}} {{2}} for variables the tenant fills when sending.';
    @endphp

    <header class="h-16 bg-paper-0 hairline-b border-b border-paper-200 flex items-center px-4 sm:px-7 gap-4 sticky top-0 z-30">
        <div class="flex items-center gap-2 text-[12px] font-mono text-ink-500 shrink-0">
            <a href="{{ url('/admin') }}" class="uppercase tracking-[0.16em] hover:text-ink-900">{{ __('Admin') }}</a>
            <svg viewBox="0 0 12 12" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3l3 3-3 3" /></svg>
            <a href="{{ route('admin.prebuilt-templates.index') }}" class="uppercase tracking-[0.16em] hover:text-ink-900">{{ __('Pre-built') }}</a>
            <svg viewBox="0 0 12 12" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3l3 3-3 3" /></svg>
            <span class="text-ink-900 normal-case tracking-normal">{{ $isEdit ? __('Edit') : __('New') }}</span>
        </div>
        <div class="ml-auto flex items-center gap-2" data-admin-header-right>
            <span id="apt-type-pill" class="pill inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-wa-mint text-wa-deep border border-wa-green/40 font-mono">{{ $curType === 'media' ? __('Media') : __('Standard') }}</span>
            <a href="{{ route('admin.prebuilt-templates.index') }}" class="px-3.5 py-1.5 hairline border border-paper-200 rounded-full bg-paper-0 hover:bg-paper-50 text-[12px] font-medium">{{ __('Cancel') }}</a>
            <button type="submit" form="apt-form" class="px-3.5 py-1.5 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12px] font-semibold flex items-center gap-2">
                <svg viewBox="0 0 16 16" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 8l5 5 7-9" /></svg>
                {{ $isEdit ? __('Save changes') : __('Create blueprint') }}
            </button>
        </div>
    </header>

    <main class="px-4 sm:px-7 py-6">
        <div class="mb-5">
            <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-ink-500 mb-2">{{ __('Admin · Templates · Pre-built library') }}</div>
            <h1 class="font-serif font-normal tracking-[-0.01em] text-[28px] sm:text-[36px] leading-[1.0]">{{ $isEdit ? __('Edit') : __('New') }}
                <span class="italic text-wa-deep">{{ __('blueprint') }}</span></h1>
            <p class="text-[12.5px] text-ink-600 mt-2 max-w-2xl">{{ __('A WhatsApp template blueprint. Tenants clone it into their own workspace and submit that copy to Meta — nothing here is sent to Meta.') }}</p>
        </div>

        <x-admin.flash />
        @if ($errors->any())
            <div class="mb-4 rounded-2xl border border-accent-coral/40 bg-accent-coral/10 px-4 py-3 text-[12px] text-[#A1431F]">
                <div class="font-semibold mb-1">{{ __('Could not save the blueprint:') }}</div>
                <ul class="list-disc pl-4 space-y-0.5">@foreach ($errors->all() as $msg)<li>{{ $msg }}</li>@endforeach</ul>
            </div>
        @endif

        <form id="apt-form" method="POST" action="{{ $action }}" enctype="multipart/form-data"
              class="grid grid-cols-1 xl:grid-cols-[1fr_342px] gap-5">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <div class="card bg-white border border-paper-200 rounded-[14px] shadow-card">

                {{-- 01 Identity --}}
                <div class="sec px-[18px] py-4 hairline-b border-b border-paper-200">
                    <div class="sec-head flex items-center gap-2.5 mb-3">
                        <span class="sec-num w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">01</span>
                        <span class="sec-title font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Identity') }}</span>
                        <span class="sec-meta font-mono text-[10px] text-ink-500">{{ __('required') }}</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        <div>
                            <label class="lbl text-[11.5px] font-semibold text-ink-700 flex items-center justify-between gap-2 mb-[5px]" for="apt-name">{{ __('Template name') }} <span class="req text-accent-coral">*</span></label>
                            <input id="apt-name" name="template_name" type="text" value="{{ old('template_name', $blueprint->template_name ?? '') }}" pattern="[a-z0-9_]+" maxlength="512" required
                                class="ctrl w-full px-[11px] py-[7px] border border-paper-200 rounded-lg bg-white text-[12.5px] text-ink-900 font-mono transition leading-[1.4] placeholder:text-[#8A9A95] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10"
                                placeholder="promo_offer_2026">
                            <div class="hint text-[10.5px] text-ink-500 mt-1 leading-[1.35]">{{ __('a-z, 0-9, _ only.') }}</div>
                        </div>
                        <div>
                            <label class="lbl text-[11.5px] font-semibold text-ink-700 flex items-center justify-between gap-2 mb-[5px]" for="apt-category">{{ __('Category') }} <span class="req text-accent-coral">*</span></label>
                            <select id="apt-category" name="category" class="ctrl w-full px-[11px] py-[7px] border border-paper-200 rounded-lg bg-white text-[12.5px] text-ink-900 transition leading-[1.4] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                                @foreach ($cats as $c)<option value="{{ $c }}" @selected(old('category', $blueprint->meta_category ?? 'marketing') === $c)>{{ ucfirst($c) }}</option>@endforeach
                            </select>
                            <div class="hint text-[10.5px] text-ink-500 mt-1 leading-[1.35]">{{ __('Determines Meta review path for the tenant.') }}</div>
                        </div>
                        <div>
                            <label class="lbl text-[11.5px] font-semibold text-ink-700 flex items-center justify-between gap-2 mb-[5px]" for="apt-language">{{ __('Language') }} <span class="req text-accent-coral">*</span></label>
                            <select id="apt-language" name="language" class="ctrl w-full px-[11px] py-[7px] border border-paper-200 rounded-lg bg-white text-[12.5px] text-ink-900 transition leading-[1.4] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                                @foreach (wa_template_languages() as $code => $label)
                                    <option value="{{ $code }}" @selected(old('language', $blueprint->language ?? 'en_US') === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="hint text-[10.5px] text-ink-500 mt-1 leading-[1.35]">{{ __('One locale per template.') }}</div>
                        </div>
                        <div class="sm:col-span-2 lg:col-span-3">
                            <label class="lbl text-[11.5px] font-semibold text-ink-700 flex items-center gap-2 mb-[5px]">{{ __('Type') }}</label>
                            <div class="seg inline-flex p-[3px] rounded-full bg-paper-50 border border-paper-200 gap-0.5" id="apt-type-seg">
                                <span class="seg-btn inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-[12px] font-medium text-ink-600 cursor-pointer transition whitespace-nowrap hover:text-ink-900 [&.active]:bg-ink-900 [&.active]:text-paper-0 {{ $curType === 'standard' ? 'active' : '' }}" data-type="standard">{{ __('Standard') }}</span>
                                <span class="seg-btn inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-[12px] font-medium text-ink-600 cursor-pointer transition whitespace-nowrap hover:text-ink-900 [&.active]:bg-ink-900 [&.active]:text-paper-0 {{ $curType === 'media' ? 'active' : '' }}" data-type="media">{{ __('Media header') }}</span>
                            </div>
                            <input type="hidden" name="template_type" id="apt-type" value="{{ $curType }}">
                            <div class="hint text-[10.5px] text-ink-500 mt-1 leading-[1.35]">{{ __('Standard = text header or none. Media = image / video / document header.') }}</div>
                        </div>
                    </div>
                </div>

                {{-- 02 Header --}}
                <div class="sec px-[18px] py-4 hairline-b border-b border-paper-200">
                    <div class="sec-head flex items-center gap-2.5 mb-3">
                        <span class="sec-num w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">02</span>
                        <span class="sec-title font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Header') }}</span>
                        <span class="sec-meta font-mono text-[10px] text-ink-500">{{ __('optional') }}</span>
                    </div>

                    {{-- Standard: text header --}}
                    <div id="apt-header-text" class="{{ $curType === 'media' ? 'hidden' : '' }}">
                        <label class="lbl text-[11.5px] font-semibold text-ink-700 flex items-center justify-between gap-2 mb-[5px]" for="apt-header">{{ __('Header text') }} <span class="sec-meta font-mono text-[10px] text-ink-500">{{ __('max 60') }}</span></label>
                        <input id="apt-header" name="header" type="text" value="{{ old('header', $blueprint->header ?? '') }}" maxlength="60"
                            class="ctrl w-full px-[11px] py-[7px] border border-paper-200 rounded-lg bg-white text-[12.5px] text-ink-900 transition leading-[1.4] placeholder:text-[#8A9A95] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10"
                            placeholder="{{ __('Welcome aboard!') }}">
                    </div>

                    {{-- Media: type + sample file --}}
                    <div id="apt-header-media" class="grid grid-cols-1 md:grid-cols-[160px_1fr] gap-3 {{ $curType === 'media' ? '' : 'hidden' }}">
                        <div>
                            <label class="lbl text-[11.5px] font-semibold text-ink-700 flex items-center justify-between gap-2 mb-[5px]" for="apt-attach">{{ __('Media type') }}</label>
                            <select id="apt-attach" name="attachment_type" class="ctrl w-full px-[11px] py-[7px] border border-paper-200 rounded-lg bg-white text-[12.5px] text-ink-900 transition leading-[1.4] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                                @foreach (['image' => __('Image'), 'video' => __('Video'), 'document' => __('Document')] as $a => $al)<option value="{{ $a }}" @selected($curAttach === $a)>{{ $al }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="lbl text-[11.5px] font-semibold text-ink-700 flex items-center justify-between gap-2 mb-[5px]">{{ __('Sample file') }} <span class="sec-meta font-mono text-[10px] text-ink-500">{{ __('max 20MB') }}</span></label>
                            <div class="file-tile flex items-center gap-2.5 px-[11px] py-2.5 border border-dashed border-wa-deep rounded-lg bg-paper-0 cursor-pointer transition hover:bg-wa-bubble hover:border-solid"
                                id="apt-file-tile">
                                <span class="file-icon w-[34px] h-[34px] rounded-lg bg-[#DFF1ED] text-wa-deep inline-flex items-center justify-center shrink-0 overflow-hidden" id="apt-file-icon">
                                    <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 1h6l3 3v10a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h2" /><path d="M11 1v3h3" /></svg>
                                </span>
                                <div class="file-meta flex-1 min-w-0">
                                    <div class="file-title text-[12px] font-semibold text-ink-900 whitespace-nowrap overflow-hidden text-ellipsis" id="apt-file-title">{{ $isEdit && $blueprint->attachment_file ? __('Sample stored — choose to replace') : __('Choose sample file') }}</div>
                                    <div class="file-sub text-[10.5px] text-ink-500 font-mono">{{ __('shown to tenants as the media example') }}</div>
                                </div>
                                <span class="file-action text-[10.5px] font-semibold text-wa-deep px-[9px] py-1 rounded-full bg-white border border-wa-deep cursor-pointer shrink-0">{{ __('Browse') }}</span>
                            </div>
                            <input type="file" name="header_media" id="apt-file" accept="image/*,video/*,application/pdf" class="hidden">
                        </div>
                    </div>
                </div>

                {{-- 03 Body --}}
                <div class="sec px-[18px] py-4 hairline-b border-b border-paper-200">
                    <div class="sec-head flex items-center gap-2.5 mb-3">
                        <span class="sec-num w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">03</span>
                        <span class="sec-title font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Body') }}</span>
                        <span class="sec-meta font-mono text-[10px] text-ink-500"><span class="req text-accent-coral">{{ __('required') }}</span> / <span id="apt-char-count">0</span>/1024</span>
                    </div>
                    <div class="ed border border-paper-200 rounded-lg bg-white transition overflow-hidden focus-within:border-wa-deep focus-within:ring-4 focus-within:ring-wa-deep/10">
                        <div class="ed-tb flex items-center gap-px px-1.5 py-[5px] border-b border-paper-100 bg-paper-0">
                            <span class="ed-btn w-6 h-6 rounded-[5px] inline-flex items-center justify-center cursor-pointer text-ink-600 text-[11.5px] font-semibold transition hover:bg-white hover:text-wa-deep" data-fmt="bold" title="{{ __('Bold') }}"><b>B</b></span>
                            <span class="ed-btn w-6 h-6 rounded-[5px] inline-flex items-center justify-center cursor-pointer text-ink-600 text-[11.5px] font-semibold transition hover:bg-white hover:text-wa-deep italic" data-fmt="italic" title="{{ __('Italic') }}"><i>I</i></span>
                            <span class="ed-btn w-6 h-6 rounded-[5px] inline-flex items-center justify-center cursor-pointer text-ink-600 text-[11.5px] font-semibold transition hover:bg-white hover:text-wa-deep line-through" data-fmt="strike" title="{{ __('Strikethrough') }}">S</span>
                            <span class="ed-btn w-6 h-6 rounded-[5px] inline-flex items-center justify-center cursor-pointer text-ink-600 text-[11.5px] font-semibold transition hover:bg-white hover:text-wa-deep font-mono" data-fmt="code" title="{{ __('Monospace') }}">‹›</span>
                            <span class="ed-sep w-px h-[14px] bg-paper-200 mx-[3px]"></span>
                            <span class="ed-pill inline-flex items-center gap-1 px-[7px] py-[3px] rounded-[5px] bg-wa-bubble text-wa-deep text-[10.5px] font-medium cursor-pointer transition hover:bg-wa-deep hover:text-paper-0" id="apt-var-pill" title="{{ __('Insert a variable') }}">
                                <svg viewBox="0 0 16 16" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 3.5v9M3.5 8h9" /></svg>
                                {{ __('Variable') }}</span>
                        </div>
                        <textarea id="apt-body" name="template_body" maxlength="1024" rows="5" required
                            class="ed-ta w-full border-0 px-[11px] py-[9px] text-[12.5px] text-ink-900 resize-y min-h-[110px] leading-[1.5] font-sans outline-none placeholder:text-[#9CA8A4]"
                            placeholder="{{ $bodyPlaceholder }}">{{ old('template_body', $blueprint->template_body ?? '') }}</textarea>
                    </div>
                    <div class="hint text-[10.5px] text-ink-500 mt-1.5 flex flex-wrap items-center gap-1.5">
                        <span>{{ __('Markdown:') }}</span>
                        <code class="font-mono px-1.5 py-0.5 bg-paper-50 rounded text-[10px]">*bold*</code>
                        <code class="font-mono px-1.5 py-0.5 bg-paper-50 rounded text-[10px]">_italic_</code>
                        <code class="font-mono px-1.5 py-0.5 bg-paper-50 rounded text-[10px]">~strike~</code>
                        <code class="font-mono px-1.5 py-0.5 bg-paper-50 rounded text-[10px]">```code```</code>
                        <span>· {{ __('variables') }} <code class="font-mono px-1.5 py-0.5 bg-paper-50 rounded text-[10px]">@{{ 1 }}</code> <code class="font-mono px-1.5 py-0.5 bg-paper-50 rounded text-[10px]">@{{ 2 }}</code></span>
                    </div>
                </div>

                {{-- 04 Footer --}}
                <div class="sec px-[18px] py-4 hairline-b border-b border-paper-200">
                    <div class="sec-head flex items-center gap-2.5 mb-3">
                        <span class="sec-num w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">04</span>
                        <span class="sec-title font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Footer') }}</span>
                        <span class="sec-meta font-mono text-[10px] text-ink-500">{{ __('optional / max 60') }}</span>
                    </div>
                    <input id="apt-footer" name="footer" type="text" value="{{ old('footer', $blueprint->footer ?? '') }}" maxlength="60"
                        class="ctrl w-full px-[11px] py-[7px] border border-paper-200 rounded-lg bg-white text-[12.5px] text-ink-900 transition leading-[1.4] placeholder:text-[#8A9A95] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10"
                        placeholder="{{ __('Reply STOP to unsubscribe') }}">
                    <div class="hint text-[10.5px] text-ink-500 mt-1 leading-[1.35]">{{ __('Plain text under the body. No variables.') }}</div>
                </div>

                {{-- 05 Buttons --}}
                <div class="sec px-[18px] py-4">
                    <div class="sec-head flex items-center gap-2.5 mb-3">
                        <span class="sec-num w-[23px] h-[23px] rounded-[7px] bg-paper-50 text-wa-deep inline-flex items-center justify-center text-[10px] font-semibold font-mono shrink-0">05</span>
                        <span class="sec-title font-serif text-[18px] leading-none text-ink-900 flex-1">{{ __('Buttons') }}</span>
                        <span class="sec-meta font-mono text-[10px] text-ink-500">{{ __('optional / up to 10') }}</span>
                    </div>
                    <div id="apt-btn-list" class="space-y-2">
                        @php $rows = count($btns) ? $btns : [['type' => '', 'text' => '', 'value' => '']]; @endphp
                        @foreach ($rows as $i => $b)
                            @php $bt = $b['type'] ?? ''; $showVal = in_array($bt, ['url', 'phone_number'], true); @endphp
                            <div class="btn-row grid grid-cols-[150px_1fr_1fr_28px] gap-1.5 items-center" data-row>
                                <select name="buttons[{{ $i }}][type]" data-btn-type class="ctrl w-full px-[11px] py-[7px] border border-paper-200 rounded-lg bg-white text-[12.5px] text-ink-900 transition leading-[1.4] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                                    <option value="">{{ __('— type —') }}</option>
                                    @foreach ($btnTypes as $k => $lbl)<option value="{{ $k }}" @selected($bt === $k)>{{ $lbl }}</option>@endforeach
                                </select>
                                <input type="text" name="buttons[{{ $i }}][text]" data-btn-text value="{{ $b['text'] ?? '' }}" maxlength="25" placeholder="{{ __('Button text') }}"
                                    class="ctrl w-full px-[11px] py-[7px] border border-paper-200 rounded-lg bg-white text-[12.5px] text-ink-900 transition leading-[1.4] placeholder:text-[#8A9A95] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                                <input type="text" name="buttons[{{ $i }}][value]" data-btn-value value="{{ $b['value'] ?? '' }}" maxlength="2000" placeholder="{{ __('URL or phone') }}"
                                    class="ctrl w-full px-[11px] py-[7px] border border-paper-200 rounded-lg bg-white text-[12.5px] text-ink-900 transition leading-[1.4] placeholder:text-[#8A9A95] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10 {{ $showVal ? '' : 'invisible' }}">
                                <span class="iconbtn w-7 h-7 rounded-[7px] inline-flex items-center justify-center text-ink-500 cursor-pointer transition hover:bg-[#FFEDE8] hover:text-accent-coral" data-btn-remove title="{{ __('Remove') }}">
                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4l8 8M12 4l-8 8" /></svg>
                                </span>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" id="apt-add-btn" class="mt-2.5 inline-flex items-center gap-1.5 text-[12px] font-medium text-wa-deep hover:underline">
                        <svg viewBox="0 0 16 16" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3v10M3 8h10" /></svg>
                        {{ __('Add button') }}
                    </button>
                    {{-- Clone source for new rows (index __IDX__ swapped by JS). --}}
                    <template id="apt-btn-template">
                        <div class="btn-row grid grid-cols-[150px_1fr_1fr_28px] gap-1.5 items-center" data-row>
                            <select name="buttons[__IDX__][type]" data-btn-type class="ctrl w-full px-[11px] py-[7px] border border-paper-200 rounded-lg bg-white text-[12.5px] text-ink-900 transition leading-[1.4] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                                <option value="">{{ __('— type —') }}</option>
                                @foreach ($btnTypes as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                            </select>
                            <input type="text" name="buttons[__IDX__][text]" data-btn-text maxlength="25" placeholder="{{ __('Button text') }}"
                                class="ctrl w-full px-[11px] py-[7px] border border-paper-200 rounded-lg bg-white text-[12.5px] text-ink-900 transition leading-[1.4] placeholder:text-[#8A9A95] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                            <input type="text" name="buttons[__IDX__][value]" data-btn-value maxlength="2000" placeholder="{{ __('URL or phone') }}"
                                class="ctrl w-full px-[11px] py-[7px] border border-paper-200 rounded-lg bg-white text-[12.5px] text-ink-900 transition leading-[1.4] placeholder:text-[#8A9A95] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10 invisible">
                            <span class="iconbtn w-7 h-7 rounded-[7px] inline-flex items-center justify-center text-ink-500 cursor-pointer transition hover:bg-[#FFEDE8] hover:text-accent-coral" data-btn-remove title="{{ __('Remove') }}">
                                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4l8 8M12 4l-8 8" /></svg>
                            </span>
                        </div>
                    </template>
                </div>
            </div>

            {{-- ===== PREVIEW ===== --}}
            <aside class="preview-col sticky top-[86px] self-start space-y-3">
                <div class="card bg-white border border-paper-200 rounded-[14px] shadow-card p-3">
                    <div class="flex items-center justify-between mb-2 px-1">
                        <div class="font-mono text-[9.5px] uppercase tracking-[0.16em] text-ink-500 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-wa-green animate-pulse"></span>{{ __('Live preview') }}
                        </div>
                        <span class="pill inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-paper-50 text-ink-700 font-mono" id="apt-lang-pill">{{ old('language', $blueprint->language ?? 'en_US') }}</span>
                    </div>
                    <div class="phone-frame bg-ink-900 rounded-[24px] p-[7px] shadow-[0_12px_36px_-16px_rgba(11,31,28,0.4)] max-w-[300px] mx-auto">
                        <div class="phone-screen bg-wa-chat rounded-[18px] min-h-[420px] flex flex-col overflow-hidden">
                            <div class="phone-bar bg-wa-deep text-paper-0 px-3 py-2 flex items-center gap-[7px] text-[11.5px]">
                                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="currentColor"><path d="M9 3l-4 5 4 5V9h5V7H9z" /></svg>
                                <div class="w-6 h-6 rounded-full bg-wa-mint text-wa-deep flex items-center justify-center text-[9px] font-semibold">B</div>
                                <div class="leading-tight">
                                    <div class="text-[11.5px] font-semibold">{{ __('Your business') }}</div>
                                    <div class="text-[9px] opacity-70">{{ __('online') }}</div>
                                </div>
                            </div>
                            <div class="phone-body flex-1 p-3 bg-wa-chat [background-image:radial-gradient(rgba(7,94,84,0.06)_1px,transparent_1px)] bg-[length:14px_14px]">
                                <div class="pp-bubble bg-paper-0 rounded-[7px] rounded-tl-[2px] shadow-[0_1px_1px_rgba(0,0,0,0.06)] px-[9px] py-2 max-w-[88%] mb-[5px] text-[12px] leading-[1.4] break-words" id="apt-pp-card">
                                    <div class="pp-attachment bg-[#DFF1ED] rounded-[5px] h-20 mb-[5px] overflow-hidden items-center justify-center text-wa-deep text-[10.5px] font-mono uppercase tracking-wide hidden" id="apt-pp-attach">
                                        <img id="apt-pp-attach-img" src="{{ $mediaUrl && $curType === 'media' && $curAttach === 'image' ? $mediaUrl : '' }}" class="w-full h-full object-cover hidden" alt="">
                                        <span id="apt-pp-attach-label">image</span>
                                    </div>
                                    <div class="pp-header font-semibold text-[12px] mb-[3px] hidden" id="apt-pp-header"></div>
                                    <div id="apt-pp-body" class="text-ink-400">{{ __('your message will appear here...') }}</div>
                                    <div class="pp-footer text-[10.5px] text-ink-500 mt-[5px] hidden" id="apt-pp-footer"></div>
                                    <div class="pp-time text-[9px] text-ink-500 text-right mt-1 font-mono">14:08</div>
                                </div>
                                <div class="pp-btns max-w-[88%] flex flex-col gap-[3px] mt-[3px] hidden" id="apt-pp-btns"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card bg-white border border-paper-200 rounded-[14px] shadow-card p-3 bg-wa-bubble/40">
                    <div class="text-[11px] text-ink-700 leading-snug"><b>{{ __('Tip:') }}</b> {{ __('Variables like') }} <code class="font-mono bg-white/60 rounded px-1">@{{ 1 }}</code> {{ __('show as-is — the tenant fills them when sending.') }}</div>
                </div>
            </aside>
        </form>
    </main>
</x-layouts.admin>
