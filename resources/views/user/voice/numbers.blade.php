<x-layouts.user :title="__('Phone Numbers — WaDesk')" nav-key="voice-numbers">
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-7 py-7 space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="font-mono text-[10.5px] uppercase tracking-[0.16em] text-ink-500">
                    {{ __('VOICE & TELEPHONY / PHONE NUMBERS') }}
                </div>
                <h1 class="font-serif text-[30px] leading-tight text-ink-900 mt-0.5">
                    {{ __('Your') }} <span class="italic text-wa-deep">{{ __('phone numbers') }}</span>
                </h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('user.voice.calls') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-paper-200 bg-paper-0 hover:border-wa-deep text-[12.5px] font-medium text-ink-800">
                    <x-lucide name="phone" class="w-3.5 h-3.5 text-wa-deep" />
                    <span>{{ __('Call Logs') }}</span>
                </a>
                <button type="button" id="btn-open-connect-number"
                    class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12.5px] font-semibold">
                    <x-lucide name="plus" class="w-3.5 h-3.5" />
                    <span>{{ __('Connect number') }}</span>
                </button>
            </div>
        </div>

        {{-- 4 Summary Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="rounded-2xl border border-paper-200 bg-paper-0 px-4 py-3.5 shadow-card">
                <div class="text-[11.5px] text-ink-500">{{ __('Numbers') }}</div>
                <div class="font-serif text-[28px] leading-tight mt-1 text-ink-900">{{ $summary['numbers'] }}</div>
            </div>
            <div class="rounded-2xl border border-paper-200 bg-paper-0 px-4 py-3.5 shadow-card">
                <div class="text-[11.5px] text-ink-500">{{ __('Registered') }}</div>
                <div class="font-serif text-[28px] leading-tight mt-1 text-ink-900">{{ $summary['registered'] }}</div>
            </div>
            <div class="rounded-2xl border border-paper-200 bg-paper-0 px-4 py-3.5 shadow-card">
                <div class="text-[11.5px] text-ink-500">{{ __('Live calls') }}</div>
                <div class="font-serif text-[28px] leading-tight mt-1 text-ink-900">{{ $summary['live_calls'] }}</div>
            </div>
            <div class="rounded-2xl border border-paper-200 bg-paper-0 px-4 py-3.5 shadow-card">
                <div class="text-[11.5px] text-ink-500">{{ __('Assistants') }}</div>
                <div class="font-serif text-[28px] leading-tight mt-1 text-ink-900">{{ $summary['assistants'] }}</div>
            </div>
        </div>

        {{-- Number Cards --}}
        @if ($numbers->isEmpty())
            <div class="rounded-2xl border border-paper-200 bg-paper-0 p-10 text-center space-y-2 shadow-card">
                <div class="font-serif text-[20px] text-ink-900">{{ __('No voice numbers connected yet') }}</div>
                <p class="text-[13px] text-ink-500 max-w-md mx-auto">
                    {{ __('Connect a Telnyx WSS, Twilio Voice TLS, Plivo Zentrunk, Sinch, MessageBird, or Custom SIP / Asterisk number to enable outbound dialing and inbound routing.') }}
                </p>
                <button type="button" onclick="document.getElementById('btn-open-connect-number').click()"
                    class="inline-flex items-center gap-1.5 mt-2 px-4 py-2 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12.5px] font-semibold">
                    <x-lucide name="plus" class="w-3.5 h-3.5" />
                    <span>{{ __('Connect your first number') }}</span>
                </button>
            </div>
        @else
            <div class="space-y-3.5">
                @foreach ($numbers as $idx => $num)
                    @php
                        $isReg = in_array($num->registration_status, ['registered', 'wss_ready'], true) && $num->is_active;
                        $numPayload = [
                            'id'                   => $num->id,
                            'name'                 => $num->name,
                            'provider'             => $num->provider,
                            'sip_domain'           => $num->sip_domain,
                            'username'             => $num->username,
                            'caller_id_number'     => $num->caller_id_number,
                            'caller_id_name'       => $num->caller_id_name,
                            'inbound_dids'         => is_array($num->inbound_dids) ? implode("\n", $num->inbound_dids) : '',
                            'inbound_handler'      => $num->inbound_handler,
                            'inbound_assistant_id' => $num->inbound_assistant_id,
                            'inbound_flow_id'      => $num->inbound_flow_id,
                            'outbound_proxy'       => $num->outbound_proxy,
                            'port'                 => $num->port,
                            'transport'            => $num->transport,
                            'max_concurrent_calls' => $num->max_concurrent_calls,
                            'monthly_minutes_cap'  => $num->monthly_minutes_cap,
                            'codecs'               => $num->codecs ?? ['opus', 'PCMU', 'PCMA'],
                        ];
                    @endphp
                    <div class="rounded-2xl border border-paper-200 bg-paper-0 p-5 shadow-card space-y-3">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-[15px] text-ink-900">{{ $num->name }}</span>
                                    @if ($idx === 0)
                                        <span class="px-2 py-0.5 rounded-full border border-paper-300 bg-paper-50 text-[10px] font-mono uppercase text-ink-700">{{ __('DEFAULT') }}</span>
                                    @endif
                                    @if (!$num->is_active)
                                        <span class="px-2 py-0.5 rounded-full border border-paper-300 bg-paper-100 text-[10px] font-mono uppercase text-ink-500">{{ __('PAUSED') }}</span>
                                    @elseif ($isReg)
                                        <span class="px-2 py-0.5 rounded-full border border-wa-green/40 bg-wa-mint/45 text-[10px] font-mono uppercase text-wa-deep">
                                            {{ $num->registration_status === 'wss_ready' ? __('WSS READY') : __('REGISTERED') }}
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full border border-accent-amber/50 bg-accent-amber/15 text-[10px] font-mono uppercase text-ink-800">
                                            {{ __('NOT REGISTERED') }}
                                        </span>
                                    @endif
                                    @if ($num->transport === 'WSS')
                                        <span class="px-2 py-0.5 rounded-full border border-paper-300 bg-paper-50 text-[10px] font-mono uppercase text-ink-700">{{ __('NO SERVER') }}</span>
                                    @endif
                                </div>
                                <div class="text-[12px] font-mono text-ink-500">
                                    {{ $providers[$num->provider]['label'] ?? $num->provider }} · {{ $num->username }}&#64;{{ $num->sip_domain }} · {{ $num->transport }}
                                </div>
                                <p class="text-[12px] text-ink-500">
                                    {{ $num->transport === 'WSS'
                                        ? __('Running without a media server — this trunk speaks SIP over secure WebSocket.')
                                        : __('Connected via :tr SIP trunk (:domain::port).', ['tr' => $num->transport, 'domain' => $num->sip_domain, 'port' => $num->port]) }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="toggleVoiceNumber({{ $num->id }})"
                                    class="px-3 py-1 rounded-full border border-paper-200 bg-paper-0 hover:border-wa-deep text-[12px] font-medium text-ink-700">
                                    {{ $num->is_active ? __('Test connection') : __('Enable') }}
                                </button>
                                <button type="button" onclick='editVoiceNumber(@json($numPayload))'
                                    class="px-3 py-1 rounded-full border border-paper-200 bg-paper-0 hover:border-wa-deep text-[12px] font-medium text-ink-700">
                                    {{ __('Edit') }}
                                </button>
                            </div>
                        </div>

                        <div class="pt-2.5 border-t border-paper-200 flex items-center justify-between text-[11.5px]">
                            <span class="text-ink-500">{{ __('Max :count concurrent calls', ['count' => $num->max_concurrent_calls]) }}</span>
                            <button type="button" onclick="deleteVoiceNumber({{ $num->id }})" class="text-accent-coral hover:underline font-medium">
                                {{ __('Remove') }}
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </main>

    {{-- 2-Step Configure Voice Calling Modal --}}
    <div id="connect-number-modal" class="fixed inset-0 z-50 hidden bg-ink-950/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="w-full max-w-xl rounded-2xl bg-paper-0 border border-paper-200 shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-5 py-4 border-b border-paper-200 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-wa-mint/50 text-wa-deep inline-flex items-center justify-center">
                        <x-lucide name="phone" class="w-4 h-4" />
                    </span>
                    <div>
                        <h2 class="font-semibold text-[15px] text-ink-900">{{ __('Configure voice calling') }}</h2>
                        <div class="text-[12px] text-ink-500" id="wizard-step-label">{{ __('Connect a phone number to make and receive AI or team calls.') }}</div>
                    </div>
                </div>
                <button type="button" id="btn-close-connect-number" class="w-8 h-8 rounded-full hover:bg-paper-100 text-ink-600 inline-flex items-center justify-center" aria-label="{{ __('Close') }}">
                    <x-lucide name="x" class="w-4 h-4" />
                </button>
            </div>

            <form id="connect-number-form" class="p-5 overflow-y-auto space-y-4">
                <input type="hidden" name="id" value="">

                {{-- Step 1 --}}
                <div id="wizard-step-1" class="space-y-4">
                    <label class="block space-y-1">
                        <span class="font-mono text-[10.5px] uppercase tracking-[0.12em] text-ink-600">{{ __('CONNECTION NAME') }} <span class="text-accent-coral">*</span></span>
                        <input name="name" required maxlength="120" placeholder="{{ __('e.g. Support Line') }}" class="w-full rounded-xl border border-paper-200 bg-paper-0 px-3.5 py-2.5 text-[13px] focus:border-wa-deep focus:outline-none">
                        <span class="text-[11px] text-ink-400 block">{{ __('Only you see this — it labels the number across call logs and campaigns.') }}</span>
                    </label>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-[10.5px] uppercase tracking-[0.12em] text-ink-600">{{ __('VOICE PROVIDER') }} <span class="text-accent-coral">*</span></span>
                            <a href="https://portal.telnyx.com" target="_blank" rel="noopener" id="provider-portal-link" class="text-[11.5px] text-wa-deep font-medium hover:underline">
                                {{ __('Open Telnyx Portal') }} ↗
                            </a>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-2.5">
                            @foreach ($providers as $pkey => $pdef)
                                <label class="cursor-pointer rounded-xl border border-paper-200 p-3 hover:border-wa-deep has-[:checked]:border-ink-900 has-[:checked]:ring-1 has-[:checked]:ring-ink-900 block">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-[13px] text-ink-900">{{ $pdef['label'] }}</span>
                                        <input type="radio" name="provider" value="{{ $pkey }}" @checked($pkey === 'telnyx') class="accent-ink-900">
                                    </div>
                                    <div class="text-[11px] text-ink-500 mt-1 leading-snug">{{ $pdef['hint'] }}</div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Step 2 --}}
                <div id="wizard-step-2" class="hidden space-y-3.5">
                    <label class="block space-y-1">
                        <span class="font-mono text-[10.5px] uppercase tracking-[0.12em] text-ink-600">{{ __('SIP DOMAIN') }} <span class="text-accent-coral">*</span></span>
                        <input name="sip_domain" required maxlength="191" class="w-full rounded-xl border border-paper-200 px-3.5 py-2 text-[13px] font-mono">
                        <span class="text-[11px] text-ink-400 block">{{ __('The host your provider told you to register against.') }}</span>
                    </label>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <label class="block space-y-1">
                            <span class="font-mono text-[10.5px] uppercase tracking-[0.12em] text-ink-600">{{ __('USERNAME / AUTH ID') }} <span class="text-accent-coral">*</span></span>
                            <input name="username" required maxlength="191" class="w-full rounded-xl border border-paper-200 px-3.5 py-2 text-[13px] font-mono">
                        </label>
                        <label class="block space-y-1">
                            <span class="font-mono text-[10.5px] uppercase tracking-[0.12em] text-ink-600">{{ __('PASSWORD') }}</span>
                            <div class="relative">
                                <input name="password" id="sip-password-input" type="password" maxlength="512" autocomplete="new-password" class="w-full rounded-xl border border-paper-200 px-3.5 py-2 pr-9 text-[13px] font-mono">
                                <button type="button" id="btn-toggle-sip-pass" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-ink-400 hover:text-ink-700" aria-label="{{ __('Show password') }}">
                                    <x-lucide name="eye" class="w-4 h-4" />
                                </button>
                            </div>
                            <span class="text-[10.5px] text-ink-400 block">{{ __('Stored encrypted. Never shown again after saving.') }}</span>
                        </label>
                        <label class="block space-y-1">
                            <span class="font-mono text-[10.5px] uppercase tracking-[0.12em] text-ink-600">{{ __('CALLER ID NUMBER') }} <span class="text-accent-coral">*</span></span>
                            <input name="caller_id_number" required maxlength="64" placeholder="15551234567" class="w-full rounded-xl border border-paper-200 px-3.5 py-2 text-[13px] font-mono">
                            <span class="text-[10.5px] text-ink-400 block">{{ __('What the person you call sees. Digits only.') }}</span>
                        </label>
                        <label class="block space-y-1">
                            <span class="font-mono text-[10.5px] uppercase tracking-[0.12em] text-ink-600">{{ __('CALLER ID NAME') }}</span>
                            <input name="caller_id_name" maxlength="120" placeholder="{{ __('WaDesk Support') }}" class="w-full rounded-xl border border-paper-200 px-3.5 py-2 text-[13px]">
                        </label>
                    </div>

                    <label class="block space-y-1">
                        <span class="font-mono text-[10.5px] uppercase tracking-[0.12em] text-ink-600">{{ __('INBOUND NUMBERS (DIDS)') }}</span>
                        <textarea name="inbound_dids" rows="2" placeholder="15551234567&#10;15559876543" class="w-full rounded-xl border border-paper-200 px-3.5 py-2 text-[13px] font-mono"></textarea>
                        <span class="text-[10.5px] text-ink-400 block">{{ __('Numbers that ring into this trunk, one per line. Used to route an incoming call to the right workspace.') }}</span>
                    </label>

                    <label class="block space-y-1">
                        <span class="font-mono text-[10.5px] uppercase tracking-[0.12em] text-ink-600">{{ __('WHO ANSWERS INBOUND CALLS') }}</span>
                        <select name="inbound_handler" id="inbound-handler-select" class="w-full rounded-xl border border-paper-200 px-3.5 py-2 text-[13px]">
                            <option value="none">{{ __('— Nobody yet (ring only) —') }}</option>
                            <option value="assistant">{{ __('AI Call Assistant') }}</option>
                            <option value="flow">{{ __('Call Flow') }}</option>
                        </select>
                        <span class="text-[10.5px] text-ink-400 block">{{ __('An AI call assistant that picks up. You can point individual numbers at a call flow later.') }}</span>
                    </label>

                    <div id="inbound-assistant-wrap" class="hidden">
                        <label class="block space-y-1">
                            <span class="text-[12px] font-semibold">{{ __('AI Call Assistant') }}</span>
                            <select name="inbound_assistant_id" class="w-full rounded-xl border border-paper-200 px-3.5 py-2 text-[13px]">
                                <option value="">{{ __('Select assistant...') }}</option>
                                @foreach ($assistants as $a)
                                    <option value="{{ $a->id }}">{{ $a->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    <div id="inbound-flow-wrap" class="hidden">
                        <label class="block space-y-1">
                            <span class="text-[12px] font-semibold">{{ __('Call Flow') }}</span>
                            <select name="inbound_flow_id" class="w-full rounded-xl border border-paper-200 px-3.5 py-2 text-[13px]">
                                <option value="">{{ __('Select flow...') }}</option>
                                @foreach ($flows as $f)
                                    <option value="{{ $f->id }}">{{ $f->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <details class="rounded-xl border border-paper-200 bg-paper-50 px-4 py-3" open>
                        <summary class="text-[12px] font-semibold cursor-pointer text-ink-800">{{ __('Advanced') }}</summary>
                        <div class="mt-3 space-y-3">
                            <div class="grid sm:grid-cols-2 gap-3">
                                <label class="block space-y-1">
                                    <span class="font-mono text-[10px] uppercase tracking-[0.1em] text-ink-500">{{ __('OUTBOUND PROXY') }}</span>
                                    <input name="outbound_proxy" maxlength="191" class="w-full rounded-xl border border-paper-200 bg-paper-0 px-3 py-1.5 text-[12.5px] font-mono">
                                </label>
                                <label class="block space-y-1">
                                    <span class="font-mono text-[10px] uppercase tracking-[0.1em] text-ink-500">{{ __('PORT') }}</span>
                                    <input name="port" type="number" min="1" max="65535" value="7443" class="w-full rounded-xl border border-paper-200 bg-paper-0 px-3 py-1.5 text-[12.5px] font-mono">
                                </label>
                            </div>
                            <div class="grid sm:grid-cols-3 gap-3">
                                <label class="block space-y-1">
                                    <span class="font-mono text-[10px] uppercase tracking-[0.1em] text-ink-500">{{ __('TRANSPORT') }}</span>
                                    <select name="transport" class="w-full rounded-xl border border-paper-200 bg-paper-0 px-3 py-1.5 text-[12.5px] font-mono">
                                        @foreach (['WSS', 'TLS', 'UDP', 'TCP'] as $tr)
                                            <option value="{{ $tr }}">{{ $tr }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block space-y-1">
                                    <span class="font-mono text-[10px] uppercase tracking-[0.1em] text-ink-500">{{ __('MAX CONCURRENT CALLS') }}</span>
                                    <input name="max_concurrent_calls" type="number" min="1" max="500" value="5" class="w-full rounded-xl border border-paper-200 bg-paper-0 px-3 py-1.5 text-[12.5px] font-mono">
                                </label>
                                <label class="block space-y-1">
                                    <span class="font-mono text-[10px] uppercase tracking-[0.1em] text-ink-500">{{ __('MINUTES / MONTH') }}</span>
                                    <input name="monthly_minutes_cap" type="number" min="0" placeholder="{{ __('Unlimited') }}" class="w-full rounded-xl border border-paper-200 bg-paper-0 px-3 py-1.5 text-[12.5px] font-mono">
                                </label>
                            </div>
                            <div class="space-y-1.5">
                                <span class="font-mono text-[10px] uppercase tracking-[0.1em] text-ink-500 block">{{ __('CODECS') }}</span>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($codecs as $c)
                                        <label class="cursor-pointer inline-flex items-center px-3 py-1 rounded-full border border-paper-200 bg-paper-0 text-[11.5px] font-mono has-[:checked]:border-wa-deep has-[:checked]:bg-wa-mint/40 has-[:checked]:text-wa-deep">
                                            <input type="checkbox" name="codecs[]" value="{{ $c }}" @checked(in_array($c, ['opus', 'PCMU', 'PCMA'])) class="sr-only">
                                            <span>{{ $c }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </details>
                </div>

                <div id="connect-number-error" class="hidden rounded-lg bg-accent-coral/15 text-accent-coral px-3 py-2 text-[12.5px]"></div>

                <div class="pt-3 border-t border-paper-200 flex items-center justify-end gap-2">
                    <button type="button" id="btn-wizard-cancel" class="px-4 py-2 rounded-full border border-paper-200 text-[12.5px] font-medium text-ink-700">{{ __('Cancel') }}</button>
                    <button type="button" id="btn-wizard-back" class="hidden inline-flex items-center gap-1 px-4 py-2 rounded-full border border-paper-200 text-[12.5px] font-medium">
                        <x-lucide name="chevron-left" class="w-3.5 h-3.5" />
                        <span>{{ __('Back') }}</span>
                    </button>
                    <button type="button" id="btn-wizard-next" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-full bg-ink-900 hover:bg-ink-800 text-paper-0 text-[12.5px] font-semibold">
                        <span>{{ __('Continue') }}</span>
                        <x-lucide name="arrow-right" class="w-3.5 h-3.5" />
                    </button>
                    <button type="submit" id="btn-wizard-submit" class="hidden inline-flex items-center gap-1.5 px-5 py-2 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12.5px] font-semibold">
                        <x-lucide name="check" class="w-3.5 h-3.5" />
                        <span>{{ __('Save & Connect') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const providers = @json($providers);
            const modal = document.getElementById('connect-number-modal');
            const form = document.getElementById('connect-number-form');
            const step1 = document.getElementById('wizard-step-1');
            const step2 = document.getElementById('wizard-step-2');
            const btnCancel = document.getElementById('btn-wizard-cancel');
            const btnBack = document.getElementById('btn-wizard-back');
            const btnNext = document.getElementById('btn-wizard-next');
            const btnSubmit = document.getElementById('btn-wizard-submit');
            const errBox = document.getElementById('connect-number-error');
            const passInput = document.getElementById('sip-password-input');

            function applyPreset(key) {
                const p = providers[key] || providers.telnyx;
                if (!form.elements.id.value) {
                    form.elements.sip_domain.value = p.sip_domain || '';
                    form.elements.outbound_proxy.value = p.sip_domain || '';
                    form.elements.port.value = p.port || 5061;
                    form.elements.transport.value = p.transport || 'WSS';
                }
            }

            function goStep(n) {
                step1.classList.toggle('hidden', n !== 1);
                step2.classList.toggle('hidden', n !== 2);
                btnCancel.classList.toggle('hidden', n !== 1);
                btnBack.classList.toggle('hidden', n !== 2);
                btnNext.classList.toggle('hidden', n !== 1);
                btnSubmit.classList.toggle('hidden', n !== 2);
            }

            document.getElementById('btn-open-connect-number').addEventListener('click', () => {
                form.reset();
                form.elements.id.value = '';
                passInput.required = true;
                applyPreset('telnyx');
                document.getElementById('inbound-assistant-wrap').classList.add('hidden');
                document.getElementById('inbound-flow-wrap').classList.add('hidden');
                errBox.classList.add('hidden');
                goStep(1);
                modal.classList.remove('hidden');
            });

            window.editVoiceNumber = (data) => {
                form.reset();
                form.elements.id.value = data.id || '';
                form.elements.name.value = data.name || '';
                const rad = form.querySelector(`input[name="provider"][value="${data.provider}"]`);
                if (rad) rad.checked = true;
                form.elements.sip_domain.value = data.sip_domain || '';
                form.elements.username.value = data.username || '';
                passInput.value = '';
                passInput.required = false;
                form.elements.caller_id_number.value = data.caller_id_number || '';
                form.elements.caller_id_name.value = data.caller_id_name || '';
                form.elements.inbound_dids.value = data.inbound_dids || '';
                form.elements.inbound_handler.value = data.inbound_handler || 'none';
                form.elements.inbound_assistant_id.value = data.inbound_assistant_id || '';
                form.elements.inbound_flow_id.value = data.inbound_flow_id || '';
                form.elements.outbound_proxy.value = data.outbound_proxy || '';
                form.elements.port.value = data.port || 7443;
                form.elements.transport.value = data.transport || 'WSS';
                form.elements.max_concurrent_calls.value = data.max_concurrent_calls || 5;
                form.elements.monthly_minutes_cap.value = data.monthly_minutes_cap ?? '';
                const selectedCodecs = Array.isArray(data.codecs) ? data.codecs : [];
                form.querySelectorAll('input[name="codecs[]"]').forEach(cb => {
                    cb.checked = selectedCodecs.includes(cb.value);
                });
                document.getElementById('inbound-assistant-wrap').classList.toggle('hidden', data.inbound_handler !== 'assistant');
                document.getElementById('inbound-flow-wrap').classList.toggle('hidden', data.inbound_handler !== 'flow');
                errBox.classList.add('hidden');
                goStep(2);
                modal.classList.remove('hidden');
            };

            document.getElementById('btn-close-connect-number').addEventListener('click', () => modal.classList.add('hidden'));
            btnCancel.addEventListener('click', () => modal.classList.add('hidden'));

            document.getElementById('btn-toggle-sip-pass').addEventListener('click', () => {
                passInput.type = passInput.type === 'password' ? 'text' : 'password';
            });

            btnNext.addEventListener('click', () => {
                const chosen = form.querySelector('input[name="provider"]:checked')?.value || 'telnyx';
                applyPreset(chosen);
                goStep(2);
            });

            btnBack.addEventListener('click', () => goStep(1));

            document.getElementById('inbound-handler-select').addEventListener('change', (e) => {
                document.getElementById('inbound-assistant-wrap').classList.toggle('hidden', e.target.value !== 'assistant');
                document.getElementById('inbound-flow-wrap').classList.toggle('hidden', e.target.value !== 'flow');
            });

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                errBox.classList.add('hidden');
                const res = await fetch('{{ route("user.voice.numbers.store") }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: new FormData(form),
                });
                const j = await res.json().catch(() => ({}));
                if (!res.ok || !j.ok) {
                    errBox.textContent = j.message || '{{ __("Could not save voice number.") }}';
                    errBox.classList.remove('hidden');
                    return;
                }
                window.location.reload();
            });

            window.toggleVoiceNumber = async (id) => {
                await fetch('{{ url("/voice/numbers") }}/' + id + '/toggle', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                });
                window.location.reload();
            };

            window.deleteVoiceNumber = async (id) => {
                if (!confirm('{{ __("Remove this voice number?") }}')) return;
                await fetch('{{ url("/voice/numbers") }}/' + id, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                });
                window.location.reload();
            };
        })();
    </script>
</x-layouts.user>
