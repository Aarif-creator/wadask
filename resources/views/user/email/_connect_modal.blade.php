{{--
 Native "Connect Email Account" modal, opened from the Channels hub (/devices).

 Two steps in one dialog. Step 1 lists any mailboxes already connected (with
 pause / remove / check-now), then a grid of IMAP providers. Step 2 is the
 credentials form for whichever tile was picked, pre-filled from the server-side
 catalogue (App\Services\Email\Providers) so nobody has to know Apple answers on
 587 or that Zoho refuses an .in account on the .com host.

 Everything is AJAX (public/js/user-email-connect.js posts to /email/connect and
 handles the JSON) so the hub never reloads mid-connect. Password auth only for
 now; Gmail/Outlook OAuth is a later phase.

 Self-sufficient: @include('user.email._connect_modal') works from any page.
--}}
@php
    // Distinct names so this never collides with the page's own $emailAccounts
    // (the MailTrixy mirror collection) or the legacy #email-connect-modal.
    $providers      = $providers      ?? \App\Services\Email\Providers::all();
    $nativeMailboxes = $nativeMailboxes ?? \App\Models\EmailAccount::allForWorkspace((int) (auth()->user()->current_workspace_id ?? 0));

    // One-click sign-in is available only when an admin has added the OAuth app
    // keys (Admin → Channels → Email). Otherwise the cards render disabled and
    // the IMAP/app-password path below is the way in.
    $googleReady    = (new \App\Services\Email\OAuth\GoogleOAuth())->isConfigured();
    $microsoftReady = (new \App\Services\Email\OAuth\MicrosoftOAuth())->isConfigured();
@endphp

<div id="native-email-connect-modal"
    class="fixed inset-0 z-[80] hidden items-center justify-center px-4 bg-[rgba(11,31,28,0.45)]"
    role="dialog" aria-modal="true" aria-labelledby="email-connect-title"
    data-connect-url="{{ route('user.email.connect') }}"
    data-oauth-url="{{ url('/email/oauth') }}">
    <div class="w-full max-w-[720px] max-h-[90vh] flex flex-col bg-paper-0 rounded-2xl border border-paper-200 shadow-[0_28px_80px_-35px_rgba(11,31,28,0.6)] overflow-hidden">

        {{-- Header --}}
        <div class="px-6 pt-5 pb-4 border-b border-paper-200 flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <h2 id="email-connect-title" class="font-serif text-[20px] leading-tight font-semibold">{{ __('Connect Email Account') }}</h2>
                <p class="text-[12.5px] text-ink-600 mt-1">{{ __('Sign in to your mailbox over IMAP + SMTP — mail lands in your Team Inbox.') }}</p>
            </div>
            <button type="button" data-email-modal-close class="w-8 h-8 rounded-full hover:bg-paper-50 grid place-items-center shrink-0" aria-label="{{ __('Close') }}">
                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 4l8 8M12 4l-8 8" /></svg>
            </button>
        </div>

        {{-- Inline result banner (filled by JS). --}}
        <div data-email-banner class="hidden mx-6 mt-5 rounded-xl border px-4 py-3 text-[12.5px] leading-relaxed"></div>

        {{-- ── Step 1 · connected mailboxes + choose a provider ── --}}
        <div data-email-step="choose" class="flex-1 min-h-0 overflow-y-auto px-6 py-5 space-y-5">

            {{-- One-click OAuth sign-in (Gmail / Outlook). Disabled until an admin
                 adds the app keys; the IMAP form below always works. --}}
            <div>
                <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500 mb-2.5">{{ __('Recommended — one-click sign in') }}</div>
                <div class="grid sm:grid-cols-2 gap-3">
                    @foreach ([
                        ['key' => 'google',    'title' => __('Sign in with Gmail'),   'blurb' => __('Google OAuth — no app password needed.'), 'ready' => $googleReady,    'mark' => 'G', 'cls' => 'bg-[#EA4335]/10 text-[#B23025]'],
                        ['key' => 'microsoft', 'title' => __('Sign in with Outlook'), 'blurb' => __('Microsoft 365 OAuth — instant & current.'), 'ready' => $microsoftReady, 'mark' => '⊞', 'cls' => 'bg-[#0078D4]/10 text-[#0A5A9C]'],
                    ] as $card)
                        <button type="button" data-email-oauth="{{ $card['key'] }}" @disabled(! $card['ready'])
                            class="text-start rounded-xl border border-paper-200 bg-paper-0 hover:bg-paper-50 hover:border-wa-deep/40 px-4 py-3.5 transition disabled:opacity-55 disabled:cursor-not-allowed disabled:hover:bg-paper-0 disabled:hover:border-paper-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-wa-deep/50">
                            <span class="flex items-start gap-3">
                                <span class="w-9 h-9 rounded-lg grid place-items-center font-semibold text-[15px] shrink-0 {{ $card['cls'] }}">{{ $card['mark'] }}</span>
                                <span class="min-w-0">
                                    <span class="flex items-center flex-wrap gap-1.5">
                                        <span class="text-[13.5px] font-semibold text-ink-900">{{ $card['title'] }}</span>
                                        <span class="font-mono text-[9px] uppercase tracking-[0.1em] px-1.5 py-0.5 rounded bg-wa-bubble text-wa-deep">{{ __('Fast') }}</span>
                                    </span>
                                    <span class="block text-[11.5px] text-ink-600 mt-1 leading-snug">
                                        {{ $card['ready'] ? $card['blurb'] : __('Not set up on this install yet — ask an administrator to add the app credentials.') }}
                                    </span>
                                </span>
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Connected mailboxes (manage inline). --}}
            <div data-email-connected-wrap class="{{ $nativeMailboxes->isEmpty() ? 'hidden' : '' }}">
                <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500 mb-2.5">{{ __('Connected mailboxes') }}</div>
                <div class="space-y-2" data-email-connected-list>
                    @foreach ($nativeMailboxes as $box)
                        <div class="flex items-center gap-3 rounded-xl border border-paper-200 bg-paper-0 px-3.5 py-2.5" data-email-row="{{ $box->id }}">
                            <span class="w-8 h-8 rounded-lg grid place-items-center bg-wa-deep text-paper-0 shrink-0">
                                <x-lucide name="mail" class="w-4 h-4" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="text-[12.5px] font-semibold text-ink-900 truncate">{{ $box->email_address }}</div>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span class="inline-flex items-center gap-1 text-[10.5px] {{ $box->active ? 'text-wa-deep' : 'text-ink-400' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $box->active ? 'bg-wa-green' : 'bg-ink-300' }}"></span>
                                        {{ $box->active ? __('Active') : __('Paused') }}
                                    </span>
                                    @if (trim((string) $box->last_error) !== '')
                                        <span class="text-[10.5px] text-accent-coral truncate" title="{{ $box->last_error }}">{{ __('Error') }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" data-email-fetch="{{ url('/email/' . $box->id . '/fetch') }}" title="{{ __('Check mail now') }}"
                                    class="w-8 h-8 grid place-items-center rounded-lg border border-paper-200 hover:bg-paper-50 text-ink-600"><x-lucide name="refresh-cw" class="w-3.5 h-3.5" /></button>
                                <button type="button" data-email-toggle="{{ url('/email/' . $box->id . '/toggle') }}" title="{{ $box->active ? __('Pause') : __('Resume') }}"
                                    class="w-8 h-8 grid place-items-center rounded-lg border border-paper-200 hover:bg-paper-50 text-ink-600"><x-lucide :name="$box->active ? 'pause' : 'play'" class="w-3.5 h-3.5" /></button>
                                <button type="button" data-email-delete="{{ url('/email/' . $box->id) }}" title="{{ __('Remove') }}"
                                    class="w-8 h-8 grid place-items-center rounded-lg border border-accent-coral/30 text-accent-coral hover:bg-accent-coral/10"><x-lucide name="trash-2" class="w-3.5 h-3.5" /></button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Provider grid. --}}
            <div>
                <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500 mb-2.5">{{ __('Choose your email provider') }}</div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                    @foreach ($providers as $p)
                        <button type="button"
                            data-email-provider="{{ $p['key'] }}"
                            data-imap="{{ $p['imap'] }}" data-imap-port="{{ $p['imap_port'] }}"
                            data-smtp="{{ $p['smtp'] }}" data-smtp-port="{{ $p['smtp_port'] }}"
                            data-label="{{ $p['label'] }}"
                            class="text-start rounded-xl border border-paper-200 bg-paper-0 hover:bg-paper-50 hover:border-wa-deep/40 px-3 py-3 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-wa-deep/50">
                            <span class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg grid place-items-center font-semibold text-[12px] shrink-0 bg-paper-100 text-ink-700">{{ $p['mark'] }}</span>
                                <span class="min-w-0 flex-1"><span class="block text-[12.5px] font-medium text-ink-900 truncate">{{ $p['label'] }}</span></span>
                                <span class="font-mono text-[8.5px] uppercase tracking-[0.1em] px-1 py-0.5 rounded bg-paper-100 text-ink-500 shrink-0">{{ __('IMAP') }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            <p class="flex items-start gap-2 text-[11.5px] text-ink-500 pt-1">
                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5 shrink-0 mt-px" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="8" cy="8" r="6" /><path d="M8 5v3.2l2 1.2" /></svg>
                {{ __('Most providers need an APP PASSWORD (not your normal login), and two-factor must be on before one can be created. IMAP sign-in may take 10-15 seconds.') }}
            </p>
        </div>

        {{-- ── Step 2 · credentials for the chosen provider ── --}}
        <form data-email-step="details" data-email-connect-form class="hidden flex-1 min-h-0 overflow-y-auto px-6 py-5 space-y-4">
            <input type="hidden" name="provider" data-field="provider" value="">

            <div class="flex items-center gap-2">
                <button type="button" data-email-back class="text-[12px] text-ink-600 hover:text-ink-900 inline-flex items-center gap-1">
                    <svg viewBox="0 0 12 12" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M7.5 2.5l-3 3.5 3 3.5" /></svg>
                    {{ __('All providers') }}
                </button>
                <span class="text-ink-300">/</span>
                <span class="text-[12.5px] font-semibold text-ink-900" data-field="chosen-label"></span>
            </div>

            <div class="rounded-xl border border-paper-200 bg-paper-50 px-4 py-3 text-[12px] text-ink-600" data-field="guide-wrap">
                <span data-field="guide"></span>
                <a href="#" target="_blank" rel="noopener" class="text-wa-deep underline hidden" data-field="guide-link">{{ __('Open settings') }}</a>
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-[12px] text-amber-900 hidden" data-field="note-wrap">
                <span data-field="note"></span>
            </div>

            <label class="block space-y-1.5 hidden" data-field="region-wrap">
                <span class="text-[11.5px] font-semibold">{{ __('Data centre') }}</span>
                <select name="region" data-field="region" class="w-full rounded-lg border border-paper-200 bg-paper-0 px-3 py-2 text-[13px]"></select>
            </label>

            <div class="grid sm:grid-cols-2 gap-3">
                <label class="block space-y-1.5">
                    <span class="text-[11.5px] font-semibold">{{ __('Email address') }} <span class="text-accent-coral">*</span></span>
                    <input name="email_address" type="email" required maxlength="191" placeholder="support@yourcompany.com" class="w-full rounded-lg border border-paper-200 bg-paper-0 px-3 py-2 text-[13px]">
                </label>
                <label class="block space-y-1.5">
                    <span class="text-[11.5px] font-semibold">{{ __('Display name') }}</span>
                    <input name="display_name" maxlength="191" placeholder="{{ __('Support') }}" class="w-full rounded-lg border border-paper-200 bg-paper-0 px-3 py-2 text-[13px]">
                </label>
            </div>

            <label class="block space-y-1.5">
                <span class="text-[11.5px] font-semibold" data-field="password-label">{{ __('App password') }} <span class="text-accent-coral">*</span></span>
                <input name="app_password" type="password" required maxlength="512" autocomplete="new-password" class="w-full rounded-lg border border-paper-200 bg-paper-0 px-3 py-2 text-[13px] font-mono">
            </label>

            <div class="grid sm:grid-cols-2 gap-3">
                <label class="block space-y-1.5">
                    <span class="text-[11.5px] font-semibold">{{ __('IMAP server') }} <span class="text-[10.5px] font-normal text-ink-300">({{ __('optional') }})</span></span>
                    <input name="imap_host" data-field="imap" maxlength="191" placeholder="{{ __('Blank for send-only SMTP') }}" class="w-full rounded-lg border border-paper-200 bg-paper-0 px-3 py-2 text-[13px] font-mono">
                </label>
                <label class="block space-y-1.5">
                    <span class="text-[11.5px] font-semibold">{{ __('IMAP port') }}</span>
                    <input name="imap_port" data-field="imap-port" type="number" min="1" max="65535" class="w-full rounded-lg border border-paper-200 bg-paper-0 px-3 py-2 text-[13px] font-mono tabular-nums">
                </label>
                <label class="block space-y-1.5">
                    <span class="text-[11.5px] font-semibold">{{ __('SMTP server') }} <span class="text-accent-coral">*</span></span>
                    <input name="smtp_host" data-field="smtp" required maxlength="191" class="w-full rounded-lg border border-paper-200 bg-paper-0 px-3 py-2 text-[13px] font-mono">
                </label>
                <label class="block space-y-1.5">
                    <span class="text-[11.5px] font-semibold">{{ __('SMTP port') }}</span>
                    <input name="smtp_port" data-field="smtp-port" type="number" min="1" max="65535" class="w-full rounded-lg border border-paper-200 bg-paper-0 px-3 py-2 text-[13px] font-mono tabular-nums">
                </label>
            </div>

            <details class="rounded-xl border border-paper-200 bg-paper-0 px-4 py-3">
                <summary class="text-[12px] font-semibold cursor-pointer select-none">{{ __('Advanced') }}</summary>
                <div class="mt-3 space-y-3">
                    <div class="grid sm:grid-cols-2 gap-3">
                        <label class="block space-y-1.5">
                            <span class="text-[11.5px] font-semibold">{{ __('IMAP username') }}</span>
                            <input name="imap_username" maxlength="191" placeholder="{{ __('same as the address') }}" class="w-full rounded-lg border border-paper-200 bg-paper-0 px-3 py-2 text-[13px] font-mono">
                        </label>
                        <label class="block space-y-1.5">
                            <span class="text-[11.5px] font-semibold">{{ __('SMTP username') }}</span>
                            <input name="smtp_username" maxlength="191" placeholder="{{ __('same as the address') }}" class="w-full rounded-lg border border-paper-200 bg-paper-0 px-3 py-2 text-[13px] font-mono">
                        </label>
                    </div>
                    <label class="block space-y-1.5">
                        <span class="text-[11.5px] font-semibold">{{ __('Import history') }}</span>
                        <select name="backfill_days" class="w-full rounded-lg border border-paper-200 bg-paper-0 px-3 py-2 text-[13px]">
                            <option value="0">{{ __('New mail only') }}</option>
                            <option value="7">{{ __('Last 7 days') }}</option>
                            <option value="30">{{ __('Last 30 days') }}</option>
                            <option value="90">{{ __('Last 90 days') }}</option>
                            <option value="365">{{ __('Last 12 months') }}</option>
                            <option value="3650">{{ __('Everything (whole mailbox)') }}</option>
                        </select>
                        <span class="block text-[11px] text-ink-500">{{ __('Brings existing mail into the inbox in the background, a batch at a time — no command to run.') }}</span>
                    </label>
                </div>
            </details>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" data-email-modal-close class="px-4 py-2 rounded-full border border-paper-200 bg-paper-0 hover:bg-paper-50 text-[12px] font-medium">{{ __('Cancel') }}</button>
                <button type="submit" data-email-submit class="px-4 py-2 rounded-full bg-wa-deep text-paper-0 text-[12px] font-semibold hover:bg-wa-teal disabled:opacity-60">
                    <span data-email-submit-label>{{ __('Connect mailbox') }}</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Provider catalogue as data, so step 2 fills itself with no round trip. --}}
<script type="application/json" id="email-provider-catalogue">@json(collect($providers)->keyBy('key'))</script>
<script src="{{ asset('js/user-email-connect.js') }}" defer></script>
