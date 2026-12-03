<x-layouts.user :title="__('Email template builder')" nav-key="wa-templates" page="user-email-template-builder" :hide-header="true">

    @php
        // Contact variables the runner fills per recipient at send.
        $vars = ['first_name', 'last_name', 'name', 'email', 'phone', 'company'];
    @endphp

    <div class="h-screen flex flex-col bg-paper-50"
        data-email-designer
        data-save-url="{{ $template ? route('user.email-templates.update', $template->id) : route('user.email-templates.store') }}"
        data-list-url="{{ route('user.email-templates.index') }}">

        {{-- Topbar --}}
        <div class="shrink-0 flex items-center gap-2 px-3 py-2 border-b border-paper-200 bg-paper-0">
            <a href="{{ route('user.email-templates.index') }}" title="{{ __('Back to templates') }}"
                class="w-9 h-9 rounded-lg border border-paper-200 grid place-items-center hover:bg-paper-50 shrink-0">
                <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M10 3.5 5.5 8l4.5 4.5" /></svg>
            </a>

            <input id="et-name" type="text" maxlength="191" value="{{ $template->name ?? '' }}"
                placeholder="{{ __('Template name') }}"
                class="px-3 py-2 rounded-lg border border-paper-200 bg-white text-[12.5px] w-44 focus:outline-none focus:border-wa-deep">
            <input id="et-subject" type="text" maxlength="255" value="{{ $template->subject ?? '' }}"
                placeholder="{{ __('Default subject (optional)') }}"
                class="px-3 py-2 rounded-lg border border-paper-200 bg-white text-[12.5px] w-56 focus:outline-none focus:border-wa-deep">

            <span id="et-state" class="text-[11.5px] text-ink-500 ml-1 whitespace-nowrap">{{ __('Ready') }}</span>

            <div class="flex-1"></div>

            {{-- Variables --}}
            <div class="relative" id="et-var-wrap">
                <button type="button" id="et-var-toggle"
                    class="px-3 h-9 rounded-lg border border-paper-200 text-[12px] font-semibold hover:bg-paper-50">{{ __('Variables') }} ▾</button>
                <div id="et-var-menu" class="hidden absolute right-0 mt-1 w-64 bg-paper-0 border border-paper-200 rounded-xl shadow-card p-3 z-20">
                    <p class="text-[11px] text-ink-500 mb-2 leading-snug">{{ __('Click a variable to copy it, then paste into any text, the subject, or a button link. Filled per recipient at send.') }}</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($vars as $v)
                            @php $token = chr(123).chr(123).$v.chr(125).chr(125); @endphp
                            <button type="button" data-et-var="{{ $token }}"
                                class="px-2 py-1 rounded-md bg-paper-50 border border-paper-200 text-[11px] font-mono hover:bg-wa-bubble">{{ $token }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Device --}}
            <div class="flex items-center rounded-lg border border-paper-200 overflow-hidden">
                <button type="button" data-et-device="Desktop" class="px-3 h-9 text-[12px] font-semibold bg-wa-deep text-paper-0">{{ __('Desktop') }}</button>
                <button type="button" data-et-device="Mobile portrait" class="px-3 h-9 text-[12px] font-semibold">{{ __('Mobile') }}</button>
            </div>

            <button type="button" id="et-save"
                class="px-4 h-9 rounded-full bg-wa-deep text-paper-0 text-[12px] font-semibold hover:bg-wa-teal disabled:opacity-60">{{ __('Save template') }}</button>
        </div>

        {{-- Editor — grapesjs mounts its own panels; this fills the rest. --}}
        <div id="gjs" class="flex-1 min-h-0"></div>

        {{-- MJML source for re-editing (empty for a new template). --}}
        <textarea id="et-mjml" hidden>{{ $template->mjml ?? '' }}</textarea>
    </div>

    @vite(['resources/js/email-template-editor.js'])
</x-layouts.user>
