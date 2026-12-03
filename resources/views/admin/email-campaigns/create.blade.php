<x-layouts.admin :title="__('New email campaign')" admin-key="email-campaigns" page="admin-email-campaigns">
    <header class="h-16 bg-paper-0 hairline-b border-b border-paper-200 flex items-center px-4 sm:px-7 gap-4 sticky top-0 z-30">
        <div class="flex items-center gap-2 text-[12px] font-mono text-ink-500 shrink-0">
            <a href="{{ url('/admin') }}" class="uppercase tracking-[0.16em] hover:text-ink-900">{{ __('Admin') }}</a>
            <svg viewBox="0 0 12 12" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3l3 3-3 3" /></svg>
            <a href="{{ route('admin.email-campaigns.index') }}" class="hover:text-ink-900">{{ __('Email campaigns') }}</a>
            <svg viewBox="0 0 12 12" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3l3 3-3 3" /></svg>
            <span class="text-ink-900 normal-case tracking-normal">{{ __('New') }}</span>
        </div>
        <div class="ml-auto flex items-center gap-2" data-admin-header-right></div>
    </header>

    <main class="px-4 sm:px-7 py-7">
        @unless ($mailConfigured)
            <div class="mb-5 rounded-xl border border-accent-amber/50 bg-accent-amber/10 px-4 py-3 text-[13px] text-[#7B5A14]">
                {{ __('SMTP is not configured — set it up at') }}
                <a href="{{ url('/admin/settings/mail') }}" class="underline font-semibold">{{ __('Settings → Mail') }}</a>
                {{ __('before sending.') }}
            </div>
        @endunless

        <form method="POST" action="{{ route('admin.email-campaigns.store') }}"
              id="email-campaign-form"
              data-count-url="{{ route('admin.email-campaigns.count') }}"
              class="grid lg:grid-cols-[1fr_320px] gap-6 items-start">
            @csrf
            <input type="hidden" name="template_key" id="template_key" value="{{ $selected }}">

            {{-- Left: compose --}}
            <div class="space-y-5">
                <div class="bg-paper-0 border border-paper-200 rounded-[14px] p-5 shadow-card">
                    <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500 mb-3">{{ __('Start from a template') }}</div>
                    <div class="flex flex-wrap gap-2" id="template-picker">
                        @foreach ($templates as $key => $tpl)
                            <button type="button" data-template="{{ $key }}"
                                class="tpl-btn px-3 py-1.5 rounded-full border text-[12px] font-medium transition {{ $selected === $key ? 'border-wa-deep bg-wa-mint text-wa-deep' : 'border-paper-200 bg-paper-0 text-ink-700 hover:bg-paper-50' }}">
                                {{ $tpl['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="bg-paper-0 border border-paper-200 rounded-[14px] p-5 shadow-card space-y-4">
                    <div>
                        <label class="block text-[12px] font-semibold text-ink-800 mb-1.5">{{ __('Subject') }}</label>
                        <input type="text" name="subject" id="subject" value="{{ old('subject') }}" maxlength="255" required
                            class="w-full px-3 py-2.5 border border-paper-200 rounded-lg text-[13px] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                        @error('subject')<p class="text-[11.5px] text-accent-coral mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-ink-800 mb-1.5">{{ __('Email body (HTML allowed)') }}</label>
                        <textarea name="body_html" id="body_html" rows="14" required
                            class="w-full px-3 py-2.5 border border-paper-200 rounded-lg text-[13px] font-mono leading-relaxed focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">{{ old('body_html') }}</textarea>
                        <p class="text-[11px] text-ink-500 mt-1.5">
                            {{ __('Use the fields on the right to personalize the email — click one to insert it. An unsubscribe link is added automatically.') }}
                        </p>
                        @error('body_html')<p class="text-[11.5px] text-accent-coral mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="bg-paper-0 border border-paper-200 rounded-[14px] p-5 shadow-card">
                    <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500 mb-3">{{ __('Send a test to yourself first') }}</div>
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="email" name="test_email" value="{{ old('test_email', auth()->user()->email) }}" placeholder="{{ __('you@example.com') }}"
                            class="flex-1 min-w-[200px] px-3 py-2 border border-paper-200 rounded-lg text-[13px] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                        <button type="submit" formaction="{{ route('admin.email-campaigns.test') }}" formnovalidate
                            class="px-4 py-2 rounded-full border border-paper-200 bg-paper-0 text-[12.5px] font-semibold text-ink-700 hover:bg-paper-50">{{ __('Send test') }}</button>
                    </div>
                </div>
            </div>

            {{-- Right: fields + audience + send --}}
            <div class="space-y-5 lg:sticky lg:top-20">
                <div class="bg-paper-0 border border-paper-200 rounded-[14px] p-5 shadow-card">
                    <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500 mb-1">{{ __('Insert a field') }}</div>
                    <p class="text-[11px] text-ink-500 mb-3">{{ __('Click to add it where your cursor is in the body.') }}</p>
                    <div class="flex flex-wrap gap-1.5" id="merge-fields">
                        @foreach ($mergeFields as $mf)
                            <button type="button" data-token="{{ $mf['token'] }}"
                                class="mf-btn px-2.5 py-1 rounded-full border border-paper-200 bg-paper-0 text-[11.5px] font-medium text-ink-700 hover:bg-wa-mint hover:border-wa-deep hover:text-wa-deep transition"
                                title="{{ $mf['token'] }}">{{ $mf['label'] }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="bg-paper-0 border border-paper-200 rounded-[14px] p-5 shadow-card space-y-4">
                    <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Audience') }}</div>
                    <div>
                        <label class="block text-[12px] font-semibold text-ink-800 mb-1.5">{{ __('Registered users') }}</label>
                        <select name="segment" id="segment" class="w-full px-3 py-2.5 border border-paper-200 rounded-lg text-[13px] focus:outline-none focus:border-wa-deep">
                            <option value="all">{{ __('All registered users') }}</option>
                            <option value="verified">{{ __('Verified email only') }}</option>
                            <option value="unverified">{{ __('Unverified email only') }}</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-medium text-ink-600 mb-1">{{ __('Registered from') }}</label>
                            <input type="date" name="registered_from" id="registered_from" class="w-full px-2.5 py-2 border border-paper-200 rounded-lg text-[12.5px] focus:outline-none focus:border-wa-deep">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-ink-600 mb-1">{{ __('to') }}</label>
                            <input type="date" name="registered_to" id="registered_to" class="w-full px-2.5 py-2 border border-paper-200 rounded-lg text-[12.5px] focus:outline-none focus:border-wa-deep">
                        </div>
                    </div>
                    <div class="rounded-lg bg-paper-50 border border-paper-200 px-3 py-2.5 text-[12.5px] text-ink-700">
                        {{ __('Recipients:') }} <span id="recipient-count" class="font-semibold text-ink-900">{{ number_format($segmentCount) }}</span>
                        <span class="text-ink-500" id="recipient-count-spinner" hidden>…</span>
                        <div class="text-[11px] text-ink-500 mt-0.5">{{ __('Opted-out users are always excluded.') }}</div>
                    </div>
                </div>

                <div class="bg-paper-0 border border-paper-200 rounded-[14px] p-5 shadow-card">
                    <button type="submit" {{ $mailConfigured ? '' : 'disabled' }}
                        class="w-full px-4 py-3 rounded-full bg-wa-deep text-paper-0 text-[13px] font-semibold hover:bg-wa-teal transition disabled:opacity-50 disabled:cursor-not-allowed"
                        data-confirm="{{ __('Send this campaign to all matching registered users?') }}">
                        {{ __('Send campaign') }}
                    </button>
                    <p class="text-[11px] text-ink-500 mt-2 text-center">
                        @if ($scaling)
                            {{ __('Delivery runs on the background worker.') }}
                        @else
                            {{ __('Delivery runs in batches right after you send.') }}
                        @endif
                    </p>
                </div>
            </div>
        </form>
    </main>

    @push('scripts')
        <script>window.__EMAIL_TEMPLATES__ = @json(collect($templates)->map(fn($t) => ['subject' => $t['subject'], 'body' => $t['body']]));</script>
    @endpush
</x-layouts.admin>
