<x-layouts.user :title="__('SMS')" nav-key="sms" page="user-sms">
    @php
        $inboundUrl = preg_replace('#^http://#i', 'https://', url('/api/sms/inbound'));
        $statusUrl  = preg_replace('#^http://#i', 'https://', url('/api/sms/status'));
        $activeCount = $senders->where('status', \App\Models\WaProviderConfig::STATUS_CONNECTED)->count();
        // Which tab to open first — follow the user's last action.
        $initTab = 'numbers';
        if (old('url') || session()->has('sms_test_msg')) $initTab = 'custom';
        elseif ($errors->any() || old('from_number') || old('account_sid')) $initTab = 'provider';
    @endphp

    <main class="max-w-none mx-auto px-4 sm:px-6 lg:px-7 py-7">

        {{-- Header --}}
        <div class="flex items-center justify-between gap-4 mb-5">
            <div class="flex items-center gap-3">
                <span class="w-11 h-11 rounded-xl grid place-items-center bg-wa-bubble shrink-0">
                    <svg viewBox="0 0 24 24" class="w-6 h-6 text-wa-deep" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16v10H10l-4 3.5V16H4z" /></svg>
                </span>
                <div>
                    <h1 class="font-serif text-[22px] leading-tight">{{ __('SMS') }}</h1>
                    <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500 mt-0.5">{{ __('Twilio · MSG91 · Custom API') }}</div>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10.5px] font-mono {{ $activeCount ? 'bg-wa-mint text-wa-deep border border-wa-green/40' : 'bg-paper-50 border border-paper-200 text-ink-700' }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $activeCount ? 'bg-wa-green' : 'bg-paper-200' }}"></span>
                {{ $activeCount ? trans_choice('{1}:count number active|[2,*]:count numbers active', $activeCount, ['count' => $activeCount]) : __('Not connected') }}
            </span>
        </div>

        {{-- Flash + errors --}}
        @if (session('status'))
            <div class="mb-4 px-4 py-2.5 rounded-xl bg-wa-bubble border border-wa-green/30 text-[12.5px] text-wa-deep flex items-center gap-2 break-all">
                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m4 8 3 3 5-6" /></svg>{{ session('status') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-4 px-4 py-2.5 rounded-xl bg-accent-coral/10 border border-accent-coral/30 text-[12.5px] text-accent-coral">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 px-4 py-3 rounded-xl bg-accent-coral/10 border border-accent-coral/30 text-[12.5px] text-accent-coral">
                <div class="font-semibold mb-1">{{ __('Couldn’t connect the SMS number:') }}</div>
                <ul class="list-disc pl-5 space-y-0.5">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- Tabbed card --}}
        <div class="bg-paper-0 border border-paper-200 rounded-2xl shadow-card overflow-hidden" data-sms-tabs data-init="{{ $initTab }}">
            {{-- Tab nav --}}
            <div class="flex items-center gap-1 px-3 sm:px-4 border-b border-paper-200 overflow-x-auto">
                @foreach ([
                    ['numbers',  __('Numbers'),      'list'],
                    ['provider', __('Add provider'), 'plus'],
                    ['custom',   __('Custom API'),   'plug'],
                    ['lookup',   __('Check number'), 'search'],
                    ['guide',    __('Setup guide'),  'book-open'],
                ] as [$key, $label, $icon])
                    <button type="button" data-tab="{{ $key }}"
                        class="sms-tab flex items-center gap-1.5 px-3.5 py-3 text-[12.5px] font-semibold whitespace-nowrap border-b-2 border-transparent text-ink-500 hover:text-ink-800 transition">
                        <x-lucide :name="$icon" class="w-4 h-4" />{{ $label }}
                        @if ($key === 'numbers' && $senders->count())
                            <span class="ml-0.5 text-[10px] font-mono px-1.5 py-px rounded-full bg-paper-100 text-ink-600">{{ $senders->count() }}</span>
                        @endif
                    </button>
                @endforeach
            </div>

            <div class="p-5">
                {{-- ============ NUMBERS ============ --}}
                <section data-pane="numbers" class="space-y-5">
                    {{-- Webhook URLs reminder --}}
                    <div class="rounded-xl border border-wa-green/40 bg-wa-bubble/30 p-4">
                        <div class="flex items-center gap-2 mb-3">
                            <svg viewBox="0 0 16 16" class="w-4 h-4 text-wa-deep" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M8 2v6M8 11v.5" /><circle cx="8" cy="8" r="6.5" /></svg>
                            <h2 class="font-serif text-[15px]">{{ __('Paste these into your provider') }}</h2>
                        </div>
                        <div class="grid md:grid-cols-2 gap-4">
                            @foreach ([[__('Inbound / Messaging webhook'), $inboundUrl, __('Twilio: number → Messaging → “A message comes in” (HTTP POST).')], [__('Delivery-status callback'), $statusUrl, __('Twilio: same number → “Status callback URL”.')]] as [$lbl, $url, $hint])
                                <div>
                                    <div class="text-[11.5px] font-semibold text-ink-700 mb-1">{{ $lbl }}</div>
                                    <div class="flex items-stretch gap-2">
                                        <code class="flex-1 px-3 py-2 rounded-lg bg-paper-0 border border-paper-200 text-[11.5px] font-mono text-ink-800 break-all">{{ $url }}</code>
                                        <button type="button" class="px-3 rounded-lg border border-paper-200 bg-paper-0 text-[11px] font-semibold hover:bg-paper-50 shrink-0" onclick="navigator.clipboard&&navigator.clipboard.writeText('{{ $url }}');this.textContent='{{ __('Copied') }}';">{{ __('Copy') }}</button>
                                    </div>
                                    <div class="text-[10.5px] text-ink-500 mt-1">{{ $hint }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Connected numbers --}}
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="font-serif text-[16px]">{{ __('Connected numbers') }}</h2>
                        <span class="text-[11px] font-mono text-ink-500">{{ $senders->count() }} {{ __('total') }}</span>
                    </div>
                    @if ($senders->isEmpty())
                        <div class="rounded-xl border border-dashed border-paper-300 px-5 py-10 text-center">
                            <div class="text-[13px] text-ink-600">{{ __('No SMS number connected yet.') }}</div>
                            <button type="button" data-goto-tab="provider" class="inline-block mt-3 px-4 py-2 rounded-full bg-wa-deep text-paper-0 text-[12px] font-semibold">{{ __('Connect your first number') }}</button>
                        </div>
                    @else
                        <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-3">
                            @foreach ($senders as $s)
                                @php
                                    $meta = is_array($s->meta_json) ? $s->meta_json : [];
                                    $prov = strtolower($meta['sms_provider'] ?? 'twilio');
                                    $connected = $s->status === \App\Models\WaProviderConfig::STATUS_CONNECTED;
                                    $provLabel = ['twilio'=>'Twilio','msg91'=>'MSG91','vonage'=>'Vonage','plivo'=>'Plivo','messagebird'=>'MessageBird','bird'=>'MessageBird','sinch'=>'Sinch','telnyx'=>'Telnyx','custom'=>'Custom API'][$prov] ?? ucfirst($prov);
                                    $accent = $prov === 'custom' ? 'bg-[#EEF2FF] text-[#4F46E5]' : ($prov === 'msg91' ? 'bg-accent-amber/15 text-accent-amber' : 'bg-wa-mint text-wa-deep');
                                @endphp
                                <div class="border border-paper-200 rounded-xl p-4 flex flex-col gap-3">
                                    <div class="flex items-start gap-3">
                                        <span class="w-9 h-9 rounded-xl grid place-items-center shrink-0 {{ $accent }}">
                                            <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 4.5h12v7H8l-3 2.5V11.5H2z" /></svg>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[14px] font-semibold text-ink-900 font-mono truncate">{{ $s->phone_number }}</div>
                                            <div class="flex items-center gap-1.5 mt-0.5">
                                                <span class="text-[10px] font-mono uppercase tracking-wide px-1.5 py-0.5 rounded {{ $accent }}">{{ $provLabel }}</span>
                                                <span class="inline-flex items-center gap-1 text-[10.5px] {{ $connected ? 'text-wa-deep' : 'text-ink-400' }}">
                                                    <span class="w-1.5 h-1.5 rounded-full {{ $connected ? 'bg-wa-green' : 'bg-ink-300' }}"></span>{{ $connected ? __('Active') : __('Inactive') }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <dl class="text-[11px] text-ink-600 space-y-1">
                                        <div class="flex justify-between gap-2"><dt class="text-ink-500">{{ __('Rate / segment') }}</dt><dd class="font-mono">{{ ($meta['rate_per_segment'] ?? null) !== null ? ($meta['rate_per_segment'] . ' ' . ($meta['currency'] ?? 'USD')) : __('—') }}</dd></div>
                                        @if ($prov === 'msg91')
                                            <div class="flex justify-between gap-2"><dt class="text-ink-500">{{ __('DLT sender') }}</dt><dd class="font-mono">{{ $meta['sender_id'] ?? '—' }}</dd></div>
                                        @endif
                                        @if ($prov === 'custom' && !empty($meta['custom_in']['token']))
                                            <div class="pt-1"><dt class="text-ink-500 mb-0.5">{{ __('Inbound URL') }}</dt>
                                                <dd class="font-mono text-[10px] bg-paper-50 border border-paper-200 rounded px-1.5 py-1 break-all select-all">{{ $inboundUrl }}/custom/{{ $meta['custom_in']['token'] }}</dd></div>
                                        @endif
                                    </dl>
                                    <div class="flex items-center gap-2 pt-2 border-t border-paper-100 mt-auto">
                                        <form method="POST" action="{{ url('/sms/' . $s->id . '/toggle') }}">@csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-full border border-paper-200 text-[11px] font-semibold hover:bg-paper-50">{{ $connected ? __('Deactivate') : __('Activate') }}</button>
                                        </form>
                                        <form method="POST" action="{{ url('/sms/' . $s->id) }}" onsubmit="return confirm('{{ __('Remove this SMS number?') }}');">@csrf @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 rounded-full border border-accent-coral/30 text-accent-coral text-[11px] font-semibold hover:bg-accent-coral/10">{{ __('Remove') }}</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- ============ ADD PROVIDER ============ --}}
                <section data-pane="provider" class="hidden">
                    <h2 class="font-serif text-[16px] mb-1">{{ __('Connect a provider number') }}</h2>
                    <p class="text-[11.5px] text-ink-600 mb-4">
                        {{ __('Twilio, Vonage, Plivo, MessageBird, Sinch, Telnyx or MSG91. Add as many as you need.') }}
                        @if ($hasTwilio) {{ __('You already have Twilio — leave the SID / token blank to reuse those keys.') }} @endif
                    </p>
                    @include('user.devices._sms_form', ['smsReturnTo' => '/sms'])
                </section>

                {{-- ============ CUSTOM API ============ --}}
                <section data-pane="custom" class="hidden">
                    <h2 class="font-serif text-[16px] mb-1">{{ __('Connect a custom SMS API') }}</h2>
                    <p class="text-[11.5px] text-ink-600 mb-4">{{ __('Any provider not listed — describe its send API, test it, and it works in campaigns and broadcasts like any other sender.') }}</p>
                    @include('user.devices._sms_custom_form')
                </section>

                {{-- ============ CHECK NUMBER ============ --}}
                <section data-pane="lookup" class="hidden">
                    <h2 class="font-serif text-[16px] mb-1">{{ __('Check a number before you text it') }}</h2>
                    <p class="text-[11.5px] text-ink-600 mb-4">{{ __('SMS is charged on submission — a landline or dead number costs the same. Twilio Lookup tells you which is which.') }}</p>
                    <div class="flex items-center gap-2 flex-wrap" data-sms-lookup data-lookup-url="{{ url('/sms/lookup') }}">
                        <input type="text" data-lookup-input placeholder="+1 555 123 4567" class="px-3 py-2 rounded-xl border border-paper-200 bg-white text-[13px] font-mono focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10 w-full sm:w-72">
                        <button type="button" data-lookup-btn class="px-4 py-2 rounded-full bg-wa-deep text-paper-0 text-[12px] font-semibold hover:bg-wa-teal">{{ __('Check number') }}</button>
                        <span data-lookup-result class="text-[12px] text-ink-600"></span>
                    </div>
                </section>

                {{-- ============ SETUP GUIDE ============ --}}
                <section data-pane="guide" class="hidden -mx-5 -mb-5">
                    <div class="divide-y divide-paper-200 border-t border-paper-200">
                        <details class="px-5 py-3.5" open>
                            <summary class="text-[13px] font-semibold text-ink-800 cursor-pointer">{{ __('How it works') }}</summary>
                            <ol class="list-decimal pl-5 mt-2 space-y-1.5 text-[12px] text-ink-600">
                                <li>{{ __('Connect a provider number (Twilio/MSG91/…) or a custom SMS API.') }}</li>
                                <li>{{ __('Paste the Inbound + Delivery-status URLs into your provider.') }}</li>
                                <li>{{ __('Inbound texts land in the same Team Inbox as WhatsApp.') }}</li>
                                <li>{{ __('Campaigns & broadcasts gain an SMS sender — billed to your plan’s SMS quota, never the WhatsApp wallet.') }}</li>
                            </ol>
                        </details>
                        <details class="px-5 py-3.5">
                            <summary class="text-[13px] font-semibold text-ink-800 cursor-pointer">{{ __('Twilio (global)') }}</summary>
                            <ol class="list-decimal pl-5 mt-2 space-y-1.5 text-[12px] text-ink-600">
                                <li>{{ __('Copy your Account SID (starts “AC”) + Auth Token from the Twilio Console. An API Key (“SK…”) will NOT work.') }}</li>
                                <li>{{ __('Buy an SMS-capable number (or use the trial number), then paste number + keys in “Add provider”.') }}</li>
                                <li>{{ __('Number → Messaging → “A message comes in”: HTTP POST to the Inbound webhook.') }}</li>
                                <li>{{ __('Set the “Status callback URL” to the Delivery-status URL.') }}</li>
                                <li>{{ __('Trial accounts only text verified numbers and refuse custom text — add billing to send freely.') }}</li>
                            </ol>
                        </details>
                        <details class="px-5 py-3.5">
                            <summary class="text-[13px] font-semibold text-ink-800 cursor-pointer">{{ __('MSG91 (India / DLT)') }}</summary>
                            <ol class="list-decimal pl-5 mt-2 space-y-1.5 text-[12px] text-ink-600">
                                <li>{{ __('Indian carriers filter foreign long-codes — use MSG91 with DLT for reliable India delivery.') }}</li>
                                <li>{{ __('Paste your MSG91 Auth Key in the Auth Token / Auth Key field.') }}</li>
                                <li>{{ __('Register a 6-letter DLT Sender ID (e.g. :example) + your DLT template on the DLT portal, then paste both in the MSG91 options.', ['example' => brand_token(6)]) }}</li>
                            </ol>
                        </details>
                        <details class="px-5 py-3.5">
                            <summary class="text-[13px] font-semibold text-ink-800 cursor-pointer">{{ __('Custom SMS API (any provider)') }}</summary>
                            <p class="text-[12px] text-ink-600 mt-2">{{ __('Open the “Custom API” tab and describe your provider’s HTTP API. It then works in campaigns and broadcasts like any other sender.') }}</p>
                            <ol class="list-decimal pl-5 mt-2 space-y-1.5 text-[12px] text-ink-600">
                                <li>{{ __('From your provider’s docs, note: the send URL, GET or POST, the body shape (JSON / form / query string), and which header carries the key.') }}</li>
                                <li>{{ __('Fill the Send request: URL, method, body type, headers (e.g. “Authorization: Bearer {api_key}”) and the body template (e.g. {"to":"{to}","message":"{text}"}).') }}</li>
                                <li>{{ __('Use placeholders — filled per message: {to} {to_e164} · {text} {text_url} · {from} {sender_id} · {api_key} {api_secret} · {segments}.') }}</li>
                                <li>{{ __('Put your real key in “API key” — encrypted and injected into {api_key} at send time, never stored in the template.') }}</li>
                                <li>{{ __('Optional: set “Success contains” and “Message-ID path” (e.g. data.id).') }}</li>
                                <li>{{ __('Click “Send test” with a test number to fire one real message BEFORE saving.') }}</li>
                                <li>{{ __('For replies & reports, open “Receive…”, paste the generated Inbound + DLR URLs into your provider, and map the from / text / status fields.') }}</li>
                                <li>{{ __('Save, then pick this gateway as the SMS sender in a campaign or broadcast.') }}</li>
                            </ol>
                        </details>
                        <details class="px-5 py-3.5">
                            <summary class="text-[13px] font-semibold text-ink-800 cursor-pointer">{{ __('Segments, cost & billing') }}</summary>
                            <ul class="list-disc pl-5 mt-2 space-y-1.5 text-[12px] text-ink-600">
                                <li>{{ __('One SMS = 160 characters (GSM-7). A single emoji / non-Latin character drops the limit to 70 (UCS-2) and can triple the cost.') }}</li>
                                <li>{{ __('The rate per segment is used for your SMS spend reporting only.') }}</li>
                                <li>{{ __('SMS is metered by your plan’s monthly SMS quota — NEVER billed to the WhatsApp wallet.') }}</li>
                                <li>{{ __('An alphanumeric sender ID is one-way: customers get no number to reply to, so inbound never arrives.') }}</li>
                            </ul>
                        </details>
                    </div>
                </section>
            </div>
        </div>
    </main>

    <script>
    (function () {
        const root = document.querySelector('[data-sms-tabs]');
        if (!root) return;
        const tabs  = root.querySelectorAll('.sms-tab');
        const panes = root.querySelectorAll('[data-pane]');
        const activeCls = ['text-wa-deep', 'border-wa-deep'];
        function show(key) {
            tabs.forEach(t => {
                const on = t.dataset.tab === key;
                t.classList.toggle('text-wa-deep', on);
                t.classList.toggle('border-wa-deep', on);
                t.classList.toggle('text-ink-500', !on);
            });
            panes.forEach(p => p.classList.toggle('hidden', p.dataset.pane !== key));
            try { history.replaceState(null, '', '#' + key); } catch (e) {}
        }
        tabs.forEach(t => t.addEventListener('click', () => show(t.dataset.tab)));
        root.querySelectorAll('[data-goto-tab]').forEach(b => b.addEventListener('click', () => show(b.dataset.gotoTab)));
        const hash = (location.hash || '').replace('#', '');
        const valid = [...panes].some(p => p.dataset.pane === hash);
        show(valid ? hash : (root.dataset.init || 'numbers'));
    })();
    </script>
</x-layouts.user>
