{{--
 SMS connect form — connects an SMS number as a WaProviderConfig provider='sms'
 row (the same device/provider store WhatsApp uses). Posts to /connect/wa-store/sms.
 Supports 7 providers: Twilio, Vonage (Nexmo), Plivo, MessageBird, Sinch, Telnyx, MSG91.
--}}
@php $__smsBase = preg_replace('#^http://#i', 'https://', url('/')); @endphp

<form method="POST" action="{{ url('/connect/wa-store/sms') }}" class="space-y-4" id="smsConnectForm">
    @csrf
    <input type="hidden" name="return_to" value="{{ $smsReturnTo ?? '/sms' }}">

    <div class="grid md:grid-cols-2 gap-4">
        <label class="block">
            <span class="text-[11.5px] font-semibold text-ink-700 mb-1.5 block">{{ __('SMS provider') }}
                <span class="text-accent-coral">*</span></span>
            <select name="sms_provider" id="sms_provider_select"
                class="w-full px-3 py-2 rounded-xl border border-paper-200 bg-white text-[13px] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                <option value="twilio" @selected(old('sms_provider', 'twilio') === 'twilio')>{{ __('Twilio (Global)') }}</option>
                <option value="vonage" @selected(old('sms_provider') === 'vonage')>{{ __('Vonage / Nexmo (Global)') }}</option>
                <option value="plivo" @selected(old('sms_provider') === 'plivo')>{{ __('Plivo (Global)') }}</option>
                <option value="messagebird" @selected(old('sms_provider') === 'messagebird')>{{ __('MessageBird / Bird (Global)') }}</option>
                <option value="sinch" @selected(old('sms_provider') === 'sinch')>{{ __('Sinch (Global)') }}</option>
                <option value="telnyx" @selected(old('sms_provider') === 'telnyx')>{{ __('Telnyx (Global)') }}</option>
                <option value="msg91" @selected(old('sms_provider') === 'msg91')>{{ __('MSG91 (India / DLT)') }}</option>
            </select>
            <span class="text-[10.5px] text-ink-500 mt-1 block" id="sms_provider_hint">
                {{ __('Twilio for worldwide reach, Vonage/Plivo/Bird/Sinch/Telnyx for global SMS, MSG91 for India DLT.') }}
            </span>
        </label>
        <label class="block">
            <span class="text-[11.5px] font-semibold text-ink-700 mb-1.5 block" id="from_number_label">{{ __('From number / Sender ID') }}
                <span class="text-accent-coral">*</span></span>
            <input name="from_number" id="from_number_input" maxlength="32" placeholder="+17372508034"
                value="{{ old('from_number') }}" required
                class="w-full px-3 py-2 rounded-xl border border-paper-200 bg-white text-[13px] font-mono focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10" />
            <span class="text-[10.5px] text-ink-500 mt-1 block" id="from_number_hint">
                {{ __('A +E.164 SMS phone number or registered sender. An alphanumeric sender is one-way (no replies).') }}
            </span>
        </label>
    </div>

    {{-- Provider Credentials --}}
    <div class="rounded-xl border border-paper-200 p-4 space-y-4">
        <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500 flex items-center justify-between">
            <span>{{ __('Credentials') }}</span>
            <span id="credentials_badge" class="font-sans normal-case text-[11px] text-ink-500 font-medium"></span>
        </div>
        <div class="grid md:grid-cols-2 gap-4">
            <label class="block" id="account_sid_wrapper">
                <span class="text-[11.5px] font-semibold text-ink-700 mb-1.5 block" id="account_sid_label">{{ __('Twilio Account SID') }}</span>
                <input name="account_sid" id="account_sid_input" maxlength="128" placeholder="ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
                    value="{{ old('account_sid') }}"
                    class="w-full px-3 py-2 rounded-xl border border-paper-200 bg-white text-[13px] font-mono focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10" />
                <span class="text-[10.5px] text-ink-500 mt-1 block" id="account_sid_hint">
                    {{ __('Twilio only. Leave blank to reuse the Twilio keys you already connected for WhatsApp.') }}
                </span>
            </label>
            <label class="block" id="auth_token_wrapper">
                <span class="text-[11.5px] font-semibold text-ink-700 mb-1.5 block" id="auth_token_label">{{ __('Auth Token') }}</span>
                <input name="auth_token" id="auth_token_input" type="password" maxlength="255"
                    placeholder="{{ __('paste token or secret key') }}"
                    class="w-full px-3 py-2 rounded-xl border border-paper-200 bg-white text-[13px] font-mono focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10" />
                <span class="text-[10.5px] text-ink-500 mt-1 block" id="auth_token_hint">
                    {{ __('Encrypted at rest. Leave blank (Twilio) to reuse existing WhatsApp keys.') }}
                </span>
            </label>
        </div>

        {{-- Region for Sinch --}}
        <div id="sinch_region_wrapper" class="hidden pt-2 border-t border-paper-100">
            <label class="block max-w-xs">
                <span class="text-[11.5px] font-semibold text-ink-700 mb-1.5 block">{{ __('Sinch SMS Region') }}</span>
                <select name="region" class="w-full px-3 py-2 rounded-xl border border-paper-200 bg-white text-[13px] focus:outline-none focus:border-wa-deep">
                    <option value="us" @selected(old('region', 'us') === 'us')>US (us.sms.api.sinch.com)</option>
                    <option value="eu" @selected(old('region') === 'eu')>EU (eu.sms.api.sinch.com)</option>
                </select>
                <span class="text-[10.5px] text-ink-500 mt-1 block">{{ __('Select the region matching your Sinch SMS service account.') }}</span>
            </label>
        </div>
    </div>

    {{-- MSG91 / India DLT options --}}
    <details id="msg91_details" class="rounded-xl border border-paper-200 px-4 py-3" @if(old('sms_provider') === 'msg91') open @endif>
        <summary class="text-[12px] font-semibold text-ink-700 cursor-pointer">{{ __('MSG91 / India (DLT) options') }}</summary>
        <div class="grid md:grid-cols-2 gap-4 mt-3">
            <label class="block">
                <span class="text-[11.5px] font-semibold text-ink-700 mb-1.5 block">{{ __('DLT Sender ID') }}</span>
                <input name="sender_id" maxlength="16" placeholder="{{ brand_token(6) }}" value="{{ old('sender_id') }}"
                    class="w-full px-3 py-2 rounded-xl border border-paper-200 bg-white text-[13px] font-mono focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10" />
                <span class="text-[10.5px] text-ink-500 mt-1 block">{{ __('MSG91 only. Your 6-letter DLT-registered sender.') }}</span>
            </label>
            <label class="block">
                <span class="text-[11.5px] font-semibold text-ink-700 mb-1.5 block">{{ __('DLT Template ID') }}</span>
                <input name="dlt_template_id" maxlength="64" value="{{ old('dlt_template_id') }}"
                    class="w-full px-3 py-2 rounded-xl border border-paper-200 bg-white text-[13px] font-mono focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10" />
                <span class="text-[10.5px] text-ink-500 mt-1 block">{{ __('MSG91 only. The approved DLT template id used for Indian delivery.') }}</span>
            </label>
        </div>
    </details>

    {{-- Webhooks instruction box --}}
    <div class="rounded-xl bg-paper-50 border border-paper-200 p-4 text-[11px] text-ink-600 space-y-2">
        <div class="font-semibold text-ink-700 flex items-center justify-between">
            <span id="webhook_title">{{ __('Webhook Configuration') }}</span>
            <span class="text-[10px] text-ink-400 font-mono uppercase">{{ __('Auto-threads into Team Inbox') }}</span>
        </div>
        <div class="flex items-center gap-2">
            <span class="font-mono text-[10px] text-ink-500 w-16 shrink-0">{{ __('Inbound') }}</span>
            <code class="font-mono text-[10.5px] bg-white border border-paper-200 rounded px-2 py-1 flex-1 truncate select-all">{{ $__smsBase }}/api/sms/inbound</code>
        </div>
        <div class="flex items-center gap-2" id="dlr_row">
            <span class="font-mono text-[10px] text-ink-500 w-16 shrink-0">{{ __('DLR / Status') }}</span>
            <code class="font-mono text-[10.5px] bg-white border border-paper-200 rounded px-2 py-1 flex-1 truncate select-all">{{ $__smsBase }}/api/sms/status</code>
        </div>
        <div class="text-[10.5px] text-ink-500 mt-1" id="webhook_notes">
            {{ __('Twilio wires delivery reports automatically per message. For other providers, set the Inbound and DLR URLs in their console.') }}
        </div>
    </div>

    {{-- Cost per segment & currency --}}
    <div class="grid md:grid-cols-2 gap-4">
        <label class="block">
            <span class="text-[11.5px] font-semibold text-ink-700 mb-1.5 block">{{ __('Rate per segment') }}
                <span class="font-mono text-[10px] text-ink-500">{{ __('optional') }}</span></span>
            <input name="rate_per_segment" type="number" step="0.0001" min="0" placeholder="0.0075"
                value="{{ old('rate_per_segment') }}"
                class="w-full px-3 py-2 rounded-xl border border-paper-200 bg-white text-[13px] font-mono focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10" />
            <span class="text-[10.5px] text-ink-500 mt-1 block">{{ __('For your SMS spend reporting only — never billed to the WhatsApp wallet.') }}</span>
        </label>
        <label class="block">
            <span class="text-[11.5px] font-semibold text-ink-700 mb-1.5 block">{{ __('Currency') }}</span>
            <input name="currency" maxlength="8" placeholder="USD" value="{{ old('currency', 'USD') }}"
                class="w-full px-3 py-2 rounded-xl border border-paper-200 bg-white text-[13px] font-mono focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10" />
        </label>
    </div>

    @error('account_sid')
        <div class="px-3 py-2 rounded-lg bg-accent-coral/10 border border-accent-coral/25 text-[12px] text-accent-coral">{{ $message }}</div>
    @enderror
    @error('from_number')
        <div class="px-3 py-2 rounded-lg bg-accent-coral/10 border border-accent-coral/25 text-[12px] text-accent-coral">{{ $message }}</div>
    @enderror

    <div class="flex items-center justify-end gap-2 pt-2 border-t border-paper-100">
        <button type="submit"
            class="px-5 py-2 rounded-full bg-wa-deep text-paper-0 text-[12px] font-semibold hover:bg-wa-teal transition">
            {{ __('Verify + connect SMS') }}
        </button>
    </div>
</form>

<script>
(function() {
    const providerSelect = document.getElementById('sms_provider_select');
    if (!providerSelect) return;

    const accountSidWrap = document.getElementById('account_sid_wrapper');
    const accountSidLabel = document.getElementById('account_sid_label');
    const accountSidInput = document.getElementById('account_sid_input');
    const accountSidHint = document.getElementById('account_sid_hint');

    const authTokenWrap = document.getElementById('auth_token_wrapper');
    const authTokenLabel = document.getElementById('auth_token_label');
    const authTokenInput = document.getElementById('auth_token_input');
    const authTokenHint = document.getElementById('auth_token_hint');

    const fromNumberLabel = document.getElementById('from_number_label');
    const fromNumberInput = document.getElementById('from_number_input');
    const fromNumberHint = document.getElementById('from_number_hint');

    const sinchRegionWrap = document.getElementById('sinch_region_wrapper');
    const msg91Details = document.getElementById('msg91_details');
    const webhookNotes = document.getElementById('webhook_notes');
    const credentialsBadge = document.getElementById('credentials_badge');

    const config = {
        twilio: {
            fromLabel: '{{ __("From number / Sender ID") }} *',
            fromPlaceholder: '+17372508034',
            fromHint: '{{ __("A +E.164 SMS number or alphanumeric Sender ID.") }}',
            sidVisible: true,
            sidLabel: '{{ __("Twilio Account SID") }}',
            sidPlaceholder: 'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
            sidHint: '{{ __("Twilio Account SID. Leave blank to reuse WhatsApp Twilio keys.") }}',
            tokenLabel: '{{ __("Twilio Auth Token") }}',
            tokenPlaceholder: '{{ __("paste auth token") }}',
            tokenHint: '{{ __("Twilio Auth Token. Leave blank to reuse WhatsApp Twilio keys.") }}',
            badge: 'Twilio REST API',
            sinchRegion: false,
            msg91: false,
            webhook: '{{ __("Twilio: In Twilio Console > Phone Numbers > Configure, paste the Inbound URL. Delivery reports are wired automatically.") }}'
        },
        vonage: {
            fromLabel: '{{ __("Vonage Virtual Number / Brand") }} *',
            fromPlaceholder: '+12015550123',
            fromHint: '{{ __("Your Vonage virtual number (+E.164) or approved Sender ID.") }}',
            sidVisible: true,
            sidLabel: '{{ __("Vonage API Key") }} *',
            sidPlaceholder: 'e.g. 8a3f12bc',
            sidHint: '{{ __("Found in Vonage API Dashboard under API Key.") }}',
            tokenLabel: '{{ __("Vonage API Secret") }} *',
            tokenPlaceholder: '{{ __("paste API secret") }}',
            tokenHint: '{{ __("Found in Vonage API Dashboard under API Secret.") }}',
            badge: 'Vonage SMS API',
            sinchRegion: false,
            msg91: false,
            webhook: '{{ __("Vonage: In Dashboard > Settings, set Inbound SMS to Inbound URL and Delivery Receipts to DLR URL.") }}'
        },
        plivo: {
            fromLabel: '{{ __("Plivo Source Number / Sender ID") }} *',
            fromPlaceholder: '+14155550100',
            fromHint: '{{ __("A Plivo SMS-enabled phone number or Sender ID.") }}',
            sidVisible: true,
            sidLabel: '{{ __("Plivo Auth ID") }} *',
            sidPlaceholder: 'e.g. MAMZNZ...',
            sidHint: '{{ __("Found on your Plivo Dashboard overview.") }}',
            tokenLabel: '{{ __("Plivo Auth Token") }} *',
            tokenPlaceholder: '{{ __("paste auth token") }}',
            tokenHint: '{{ __("Your primary Plivo Auth Token.") }}',
            badge: 'Plivo SMS API v1',
            sinchRegion: false,
            msg91: false,
            webhook: '{{ __("Plivo: In Plivo Console > Numbers, set Message URL to the Inbound webhook URL.") }}'
        },
        messagebird: {
            fromLabel: '{{ __("MessageBird Originator / Number") }} *',
            fromPlaceholder: '+3197010240001 or Brand',
            fromHint: '{{ __("Your dedicated number or alphanumeric originator.") }}',
            sidVisible: false,
            tokenLabel: '{{ __("Live Access Key") }} *',
            tokenPlaceholder: 'e.g. live_xxxxxxxxxxxxxxxxxxxxxx',
            tokenHint: '{{ __("Found in Bird / MessageBird Developers > API Access (REST API key).") }}',
            badge: 'Bird / MessageBird REST API',
            sinchRegion: false,
            msg91: false,
            webhook: '{{ __("MessageBird: In Bird Dashboard > Channels > SMS, set incoming webhook to Inbound URL.") }}'
        },
        sinch: {
            fromLabel: '{{ __("Sinch Virtual Number") }} *',
            fromPlaceholder: '+12065550100',
            fromHint: '{{ __("Your Sinch virtual phone number (+E.164) or short code.") }}',
            sidVisible: true,
            sidLabel: '{{ __("Service Plan ID") }} *',
            sidPlaceholder: 'e.g. 01E0...',
            sidHint: '{{ __("Found under Sinch SMS > Service Plans.") }}',
            tokenLabel: '{{ __("API Token") }} *',
            tokenPlaceholder: '{{ __("paste API token") }}',
            tokenHint: '{{ __("Found under Sinch SMS > API Tokens.") }}',
            badge: 'Sinch Batch SMS API',
            sinchRegion: true,
            msg91: false,
            webhook: '{{ __("Sinch: In Sinch SMS Dashboard > Inbound, set Callback URL to Inbound URL.") }}'
        },
        telnyx: {
            fromLabel: '{{ __("Telnyx Phone Number") }} *',
            fromPlaceholder: '+18005550199',
            fromHint: '{{ __("Your Telnyx SMS number in +E.164 format.") }}',
            sidVisible: false,
            tokenLabel: '{{ __("Telnyx V2 API Key") }} *',
            tokenPlaceholder: 'KEY01...',
            tokenHint: '{{ __("Found under Telnyx Mission Control Portal > API Keys.") }}',
            badge: 'Telnyx V2 Messaging API',
            sinchRegion: false,
            msg91: false,
            webhook: '{{ __("Telnyx: In Messaging Profiles > Inbound Settings, set Webhook URL to Inbound URL.") }}'
        },
        msg91: {
            fromLabel: '{{ __("MSG91 Sender ID / Mobile") }} *',
            fromPlaceholder: 'WADESK',
            fromHint: '{{ __("Your 6-character registered DLT Sender ID or virtual mobile number.") }}',
            sidVisible: false,
            tokenLabel: '{{ __("MSG91 Auth Key") }} *',
            tokenPlaceholder: '{{ __("paste auth key") }}',
            tokenHint: '{{ __("Found under MSG91 Dashboard > Authkey.") }}',
            badge: 'MSG91 Flow API (DLT)',
            sinchRegion: false,
            msg91: true,
            webhook: '{{ __("MSG91: In MSG91 panel, set Inbound webhook to Inbound URL and DLR webhook to DLR URL.") }}'
        }
    };

    function updateForm() {
        const prov = providerSelect.value || 'twilio';
        const p = config[prov] || config.twilio;

        fromNumberLabel.innerHTML = p.fromLabel;
        fromNumberInput.placeholder = p.fromPlaceholder;
        fromNumberHint.textContent = p.fromHint;

        if (p.sidVisible) {
            accountSidWrap.classList.remove('hidden');
            accountSidLabel.textContent = p.sidLabel;
            accountSidInput.placeholder = p.sidPlaceholder;
            accountSidHint.textContent = p.sidHint;
        } else {
            accountSidWrap.classList.add('hidden');
        }

        authTokenLabel.textContent = p.tokenLabel;
        authTokenInput.placeholder = p.tokenPlaceholder;
        authTokenHint.textContent = p.tokenHint;

        credentialsBadge.textContent = p.badge;

        if (p.sinchRegion) {
            sinchRegionWrap.classList.remove('hidden');
        } else {
            sinchRegionWrap.classList.add('hidden');
        }

        if (p.msg91) {
            msg91Details.classList.remove('hidden');
            msg91Details.open = true;
        } else {
            msg91Details.open = false;
        }

        webhookNotes.textContent = p.webhook;
    }

    providerSelect.addEventListener('change', updateForm);
    updateForm();
})();
</script>
