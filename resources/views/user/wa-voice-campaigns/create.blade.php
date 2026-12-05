<x-layouts.user :title="__('New Voice Campaign — WaDesk')" nav-key="wa-voice-campaigns">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-7 py-6 space-y-5">
        {{-- Top Header --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('user.wa-voice-campaigns.index') }}" class="w-8 h-8 rounded-full border border-paper-200 bg-paper-0 hover:border-wa-deep inline-flex items-center justify-center text-ink-600" aria-label="{{ __('Back') }}">
                    <x-lucide name="chevron-left" class="w-4 h-4" />
                </a>
                <div>
                    <div class="font-mono text-[10.5px] uppercase tracking-[0.16em] text-ink-500">{{ __('WA CAMPAIGNS / VOICE') }}</div>
                    <h1 class="font-serif text-[28px] leading-tight text-ink-900">
                        {{ __('Create new Voice') }} <span class="italic text-wa-deep">{{ __('campaign') }}</span>
                    </h1>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border border-paper-200 bg-paper-0 text-[11.5px] text-ink-600">
                    <span class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>
                    <span>{{ __('Draft / unsaved') }}</span>
                </span>
                <a href="{{ route('user.wa-voice-campaigns.index') }}" class="px-3.5 py-1.5 rounded-full border border-paper-200 bg-paper-0 hover:border-ink-400 text-[12px] font-medium text-ink-700">
                    {{ __('Cancel') }}
                </a>
            </div>
        </div>

        {{-- Outbound Channel Warning --}}
        @if (empty($callers))
            <div class="rounded-2xl border border-accent-amber/45 bg-accent-amber/10 px-4 py-3 text-[12.5px] text-ink-900 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-start gap-2.5">
                    <x-lucide name="shield" class="w-4 h-4 text-accent-amber mt-0.5 shrink-0" />
                    <div>
                        <div class="font-semibold">{{ __('No Connected Outbound Telephony Channel') }}</div>
                        <div class="text-ink-700">{{ __('Voice calling requires an active WABA Cloud API or telephony caller number. Connect a number under Channels before launching outbound voice campaigns.') }}</div>
                    </div>
                </div>
                <a href="{{ route('user.voice.numbers') }}" class="px-3.5 py-1.5 rounded-full bg-accent-amber/20 border border-accent-amber/40 text-ink-900 text-[12px] font-semibold hover:bg-accent-amber/30">
                    {{ __('Manage Channels') }} →
                </a>
            </div>
        @endif

        <form id="vc-wizard-form" class="grid lg:grid-cols-[1fr_300px] gap-6 items-start">
            <div class="space-y-4">
                {{-- Horizontal 5-Step Stepper --}}
                <div class="rounded-2xl border border-paper-200 bg-paper-0 px-5 py-3.5 shadow-card">
                    <div class="flex items-center justify-between gap-2 overflow-x-auto">
                        @foreach ([1 => 'Setup', 2 => 'Voice & AMD', 3 => 'Recipients', 4 => 'Schedule', 5 => 'Review'] as $idx => $lbl)
                            <button type="button" data-vc-tab="{{ $idx }}" class="vc-step-pill flex items-center gap-2 shrink-0 text-[12.5px] font-medium {{ $idx === 1 ? 'text-wa-deep font-semibold' : 'text-ink-500' }}">
                                <span class="vc-step-circle w-6 h-6 rounded-full inline-flex items-center justify-center text-[11px] font-mono border {{ $idx === 1 ? 'border-wa-deep bg-wa-mint/30 text-wa-deep font-semibold' : 'border-paper-300 bg-paper-0 text-ink-500' }}">
                                    {{ $idx }}
                                </span>
                                <span>{{ __($lbl) }}</span>
                            </button>
                            @if ($idx < 5)
                                <div class="vc-step-line flex-1 h-px bg-paper-200 min-w-[18px]" data-vc-line="{{ $idx }}"></div>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Step Content Card --}}
                <div class="rounded-2xl border border-paper-200 bg-paper-0 p-6 shadow-card space-y-5">

                    {{-- Step 1: Setup --}}
                    <div class="vc-panel space-y-5" data-vc-panel="1">
                        <div class="flex items-center justify-between">
                            <h2 class="font-serif text-[20px] text-ink-900 flex items-center gap-2">
                                <span class="px-1.5 py-0.5 rounded bg-paper-100 font-mono text-[11px] text-ink-500">01</span>
                                <span>{{ __('Campaign setup & execution strategy') }}</span>
                            </h2>
                            <span class="font-mono text-[11px] text-ink-400">{{ __('required') }}</span>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <label class="block space-y-1.5">
                                <span class="text-[12px] font-semibold text-ink-800">{{ __('Campaign name') }} <span class="text-accent-coral">*</span></span>
                                <input name="name" required maxlength="160" placeholder="{{ __('e.g. VIP Appointment Follow-up Blast') }}" class="w-full rounded-xl border border-paper-200 px-3.5 py-2 text-[13px]">
                                <span class="text-[11px] text-ink-400 block">{{ __('Internal label for reports, AMD breakdowns, and call logs.') }}</span>
                            </label>
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[12px] font-semibold text-ink-800">{{ __('Outbound Caller ID (Sender)') }} <span class="text-accent-coral">*</span></span>
                                    <a href="{{ route('user.voice.numbers') }}" class="text-[11.5px] font-semibold text-wa-deep hover:underline">{{ __('Connect Channels') }} ↗</a>
                                </div>
                                <select name="caller_key" required class="w-full rounded-xl border border-paper-200 px-3.5 py-2 text-[13px]">
                                    @forelse ($callers as $c)
                                        <option value="{{ $c['key'] }}">{{ $c['label'] }}</option>
                                    @empty
                                        <option value="">{{ __('No provisioned numbers found') }}</option>
                                    @endforelse
                                </select>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <span class="text-[12px] font-semibold text-ink-800 block">{{ __('Voice execution strategy') }} <span class="text-accent-coral">*</span></span>
                            <div class="grid sm:grid-cols-2 gap-3.5">
                                <label class="cursor-pointer rounded-2xl border border-paper-200 p-4 has-[:checked]:border-wa-deep has-[:checked]:ring-1 has-[:checked]:ring-wa-deep block space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="w-8 h-8 rounded-lg bg-wa-mint/50 text-wa-deep inline-flex items-center justify-center">
                                            <x-lucide name="bot" class="w-4 h-4" />
                                        </span>
                                        <input type="radio" name="strategy" value="ai_agent" checked class="accent-wa-deep">
                                    </div>
                                    <div class="font-semibold text-[14px] text-ink-900">{{ __('AI Voice Agent') }}</div>
                                    <p class="text-[12px] text-ink-500 leading-snug">{{ __('Connect each answered recipient directly to a conversational Voice Bot with live transcription and CRM notes.') }}</p>
                                    <div class="flex items-center gap-1.5 text-[11px] text-ink-600 pt-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>
                                        <span>{{ __('Two-way real-time voice conversations') }}</span>
                                    </div>
                                </label>

                                <label class="cursor-pointer rounded-2xl border border-paper-200 p-4 has-[:checked]:border-wa-deep has-[:checked]:ring-1 has-[:checked]:ring-wa-deep block space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="w-8 h-8 rounded-lg bg-paper-100 text-ink-700 inline-flex items-center justify-center">
                                            <x-lucide name="volume-2" class="w-4 h-4" />
                                        </span>
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded bg-paper-100 text-[10px] font-mono uppercase text-ink-600">{{ __('RECORDED DROP') }}</span>
                                            <input type="radio" name="strategy" value="audio_blast" class="accent-wa-deep">
                                        </div>
                                    </div>
                                    <div class="font-semibold text-[14px] text-ink-900">{{ __('Audio Broadcast Blast') }}</div>
                                    <p class="text-[12px] text-ink-500 leading-snug">{{ __('Play an uploaded MP3/WAV studio announcement upon human pickup with configurable Answering Machine Detection.') }}</p>
                                    <div class="flex items-center gap-1.5 text-[11px] text-ink-600 pt-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-wa-deep"></span>
                                        <span>{{ __('High-throughput recorded announcements') }}</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- Step 2: Voice & AMD --}}
                    <div class="vc-panel hidden space-y-5" data-vc-panel="2">
                        <div class="flex items-center justify-between">
                            <h2 class="font-serif text-[20px] text-ink-900 flex items-center gap-2">
                                <span class="px-1.5 py-0.5 rounded bg-paper-100 font-mono text-[11px] text-ink-500">02</span>
                                <span>{{ __('Voice content & smart answering machine detection') }}</span>
                            </h2>
                            <span class="font-mono text-[11px] text-ink-400">{{ __('required') }}</span>
                        </div>

                        <div id="vc-ai-wrap" class="grid sm:grid-cols-2 gap-4">
                            <label class="block space-y-1.5">
                                <span class="text-[12px] font-semibold text-ink-800">{{ __('AI Voice Assistant') }} <span class="text-accent-coral">*</span></span>
                                <select name="assistant_id" class="w-full rounded-xl border border-paper-200 px-3.5 py-2 text-[13px]">
                                    <option value="">{{ __('Select assistant...') }}</option>
                                    @foreach ($assistants as $a)
                                        <option value="{{ $a->id }}">{{ $a->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <div class="space-y-1.5">
                                <span class="text-[12px] font-semibold text-ink-800 block">{{ __('Voice pipeline architecture') }}</span>
                                <div class="rounded-xl border border-paper-200 bg-paper-50 px-3.5 py-2 text-[12.5px] font-mono text-ink-700">
                                    Deepgram Nova-2 ASR + LLM Core + ElevenLabs TTS
                                </div>
                            </div>
                        </div>

                        <div id="vc-audio-wrap" class="hidden">
                            <label class="block space-y-1.5">
                                <span class="text-[12px] font-semibold">{{ __('Upload audio drop (MP3 / WAV)') }}</span>
                                <input type="file" name="audio_file" accept=".mp3,.wav,.ogg" class="w-full rounded-xl border border-paper-200 px-3.5 py-2 text-[13px]">
                            </label>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span class="text-[12px] font-semibold text-ink-800">{{ __('Opening greeting (spoken immediately upon answer)') }}</span>
                                <span class="font-mono text-[10.5px] text-ink-400">{{ __('tag variables supported') }}</span>
                            </div>
                            <textarea name="greeting_text" id="vc-greeting-input" rows="3" placeholder="{{ __('Hi :name, this is Sarah from customer support. I noticed your recent inquiry—do you have a quick minute to chat?', ['name' => '{'.'{name}'.'}']) }}" class="w-full rounded-xl border border-paper-200 px-3.5 py-2.5 text-[13px]"></textarea>
                            <div class="flex items-center gap-2 text-[11px] text-ink-500">
                                <span>{{ __('Dynamic Tags:') }}</span>
                                <button type="button" onclick="insertGreetingTag('{{ '{'.'{name}'.'}' }}')" class="px-2 py-0.5 rounded bg-paper-100 hover:bg-paper-200 font-mono text-ink-700">{{ '{'.'{name}'.'}' }}</button>
                                <button type="button" onclick="insertGreetingTag('{{ '{'.'{phone}'.'}' }}')" class="px-2 py-0.5 rounded bg-paper-100 hover:bg-paper-200 font-mono text-ink-700">{{ '{'.'{phone}'.'}' }}</button>
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <label class="inline-flex items-center gap-2 text-[12.5px] font-semibold text-ink-900">
                                    <input type="checkbox" checked class="accent-wa-deep rounded">
                                    <span>{{ __('Enable Smart Answering Machine Detection (AMD)') }}</span>
                                </label>
                                <span class="font-mono text-[10.5px] text-ink-400">{{ __('Accurately classifies human vs voicemail') }}</span>
                            </div>
                            <div class="grid sm:grid-cols-3 gap-3">
                                <label class="cursor-pointer rounded-xl border border-paper-200 p-3.5 has-[:checked]:border-wa-deep has-[:checked]:ring-1 has-[:checked]:ring-wa-deep block space-y-1">
                                    <input type="radio" name="amd_policy" value="hangup" checked class="sr-only">
                                    <div class="font-semibold text-[13px] text-ink-900">{{ __('Hang Up Immediately') }}</div>
                                    <div class="text-[11.5px] text-ink-500">{{ __('Terminates call instantly to save minutes & credits') }}</div>
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded bg-wa-mint/60 text-wa-deep text-[10px] font-semibold">{{ __('Recommended') }}</span>
                                </label>
                                <label class="cursor-pointer rounded-xl border border-paper-200 p-3.5 has-[:checked]:border-wa-deep has-[:checked]:ring-1 has-[:checked]:ring-wa-deep block space-y-1">
                                    <input type="radio" name="amd_policy" value="voicemail" class="sr-only">
                                    <div class="font-semibold text-[13px] text-ink-900">{{ __('Leave Voicemail Drop') }}</div>
                                    <div class="text-[11.5px] text-ink-500">{{ __('Waits for tone and plays announcement onto voicemail') }}</div>
                                </label>
                                <label class="cursor-pointer rounded-xl border border-paper-200 p-3.5 has-[:checked]:border-wa-deep has-[:checked]:ring-1 has-[:checked]:ring-wa-deep block space-y-1">
                                    <input type="radio" name="amd_policy" value="retry" class="sr-only">
                                    <div class="font-semibold text-[13px] text-ink-900">{{ __('Retry Call Later') }}</div>
                                    <div class="text-[11.5px] text-ink-500">{{ __('Marks as machine and reschedules in next window') }}</div>
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- Step 3: Recipients --}}
                    <div class="vc-panel hidden space-y-4" data-vc-panel="3">
                        <div class="flex items-center justify-between">
                            <h2 class="font-serif text-[20px] text-ink-900 flex items-center gap-2">
                                <span class="px-1.5 py-0.5 rounded bg-paper-100 font-mono text-[11px] text-ink-500">03</span>
                                <span>{{ __('Target audience cohort & recipients') }}</span>
                            </h2>
                            <span class="font-mono text-[11px] text-ink-400">{{ __('required') }}</span>
                        </div>

                        <div class="rounded-xl border border-paper-200 bg-paper-50 px-4 py-2.5 flex items-center justify-between text-[12px]">
                            <div>
                                <div class="font-semibold text-ink-900" id="vc-selected-count">{{ __('0 recipients selected') }}</div>
                                <div class="text-[11px] text-ink-500">{{ __('Each number is checked for calling permission and the 24-hour window before it is queued.') }}</div>
                            </div>
                            <span class="font-mono text-[11px] text-ink-400" id="vc-picked-status">{{ __('nothing picked yet') }}</span>
                        </div>

                        <div class="grid sm:grid-cols-3 gap-3">
                            <button type="button" data-recip-tab="groups" class="recip-tab-btn text-left rounded-xl border border-wa-deep bg-paper-0 p-3.5 ring-1 ring-wa-deep">
                                <div class="font-semibold text-[13.5px] text-ink-900">{{ __('Contact groups') }}</div>
                                <div class="text-[11px] text-ink-500 mt-0.5">{{ __('Use saved groups and tags.') }}</div>
                            </button>
                            <button type="button" data-recip-tab="csv" class="recip-tab-btn text-left rounded-xl border border-paper-200 bg-paper-0 p-3.5 hover:border-wa-deep">
                                <div class="font-semibold text-[13.5px] text-ink-900">{{ __('Upload CSV') }}</div>
                                <div class="text-[11px] text-ink-500 mt-0.5">{{ __('Import numbers for this dial queue.') }}</div>
                            </button>
                            <button type="button" data-recip-tab="manual" class="recip-tab-btn text-left rounded-xl border border-paper-200 bg-paper-0 p-3.5 hover:border-wa-deep">
                                <div class="font-semibold text-[13.5px] text-ink-900">{{ __('Manual numbers') }}</div>
                                <div class="text-[11px] text-ink-500 mt-0.5">{{ __('Paste one number per line.') }}</div>
                            </button>
                        </div>

                        {{-- Groups & Tags --}}
                        <div class="recip-panel space-y-4" data-recip-panel="groups">
                            <div class="space-y-2">
                                <span class="text-[12px] font-semibold text-ink-800 block">{{ __('Call everyone with a tag') }} <span class="font-normal text-ink-400">{{ __('(resolved when the campaign launches)') }}</span></span>
                                <div class="flex flex-wrap gap-2">
                                    @forelse ($tags as $t)
                                        <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-paper-200 bg-paper-0 text-[12px] has-[:checked]:border-wa-deep has-[:checked]:bg-wa-mint/30">
                                            <input type="checkbox" name="tag_ids[]" value="{{ $t->id }}" class="accent-wa-deep">
                                            <span>{{ $t->name }}</span>
                                        </label>
                                    @empty
                                        <span class="text-[12px] text-ink-400">{{ __('No tags yet.') }}</span>
                                    @endforelse
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <span class="text-[12px] font-semibold text-ink-800 block">{{ __('Contact groups') }}</span>
                                @if ($groups->isEmpty())
                                    <div class="rounded-xl border border-paper-200 bg-paper-50 px-4 py-3 text-[12px] text-ink-500 text-center">
                                        {{ __('No contact groups yet. Create one from the Contacts page first.') }}
                                    </div>
                                @else
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($groups as $g)
                                            <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-paper-200 bg-paper-0 text-[12px] has-[:checked]:border-wa-deep has-[:checked]:bg-wa-mint/30">
                                                <input type="checkbox" name="group_ids[]" value="{{ $g->id }}" class="accent-wa-deep">
                                                <span>{{ $g->name }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- CSV --}}
                        <div class="recip-panel hidden space-y-2" data-recip-panel="csv">
                            <label class="block space-y-1.5">
                                <span class="text-[12px] font-semibold text-ink-800">{{ __('CSV upload (phone, name)') }}</span>
                                <input type="file" name="csv_file" accept=".csv,.txt" class="w-full rounded-xl border border-paper-200 px-3.5 py-2 text-[13px]">
                            </label>
                        </div>

                        {{-- Manual Numbers --}}
                        <div class="recip-panel hidden space-y-2" data-recip-panel="manual">
                            <label class="block space-y-1.5">
                                <span class="text-[12px] font-semibold text-ink-800">{{ __('Manual phone numbers (one per line or comma-separated)') }}</span>
                                <textarea name="manual_numbers" rows="4" placeholder="+15551234567&#10;+15559876543" class="w-full rounded-xl border border-paper-200 px-3.5 py-2 text-[13px] font-mono"></textarea>
                            </label>
                        </div>
                    </div>

                    {{-- Step 4: Schedule --}}
                    <div class="vc-panel hidden space-y-4" data-vc-panel="4">
                        <div class="flex items-center justify-between">
                            <h2 class="font-serif text-[20px] text-ink-900 flex items-center gap-2">
                                <span class="px-1.5 py-0.5 rounded bg-paper-100 font-mono text-[11px] text-ink-500">04</span>
                                <span>{{ __('Schedule window & pacing safeguards') }}</span>
                            </h2>
                            <span class="font-mono text-[11px] text-ink-400">{{ __('required') }}</span>
                        </div>

                        <div class="grid sm:grid-cols-4 gap-3">
                            <label class="block space-y-1">
                                <span class="text-[12px] font-semibold text-ink-800">{{ __('Window start') }}</span>
                                <input type="time" name="window_start" value="09:00" class="w-full rounded-xl border border-paper-200 px-3 py-2 text-[13px]">
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[12px] font-semibold text-ink-800">{{ __('Window end') }}</span>
                                <input type="time" name="window_end" value="18:00" class="w-full rounded-xl border border-paper-200 px-3 py-2 text-[13px]">
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[12px] font-semibold text-ink-800">{{ __('Timezone') }}</span>
                                <input name="timezone" value="{{ config('app.timezone', 'UTC') }}" class="w-full rounded-xl border border-paper-200 px-3 py-2 text-[13px] font-mono">
                            </label>
                            <label class="block space-y-1">
                                <span class="text-[12px] font-semibold text-ink-800">{{ __('Concurrency limit') }}</span>
                                <input type="number" name="concurrency_limit" min="1" max="50" value="2" class="w-full rounded-xl border border-paper-200 px-3 py-2 text-[13px] font-mono">
                            </label>
                        </div>

                        <label class="flex items-start gap-2.5 cursor-pointer rounded-xl border border-paper-200 bg-paper-50 px-4 py-3">
                            <input type="checkbox" name="allow_outside_24h" value="1" class="mt-0.5 accent-wa-deep">
                            <span class="text-[12.5px] text-ink-800">
                                <strong class="font-semibold">{{ __('Allow dialing outside recent 24h conversation window') }}</strong>
                                <span class="block text-[11px] text-ink-500">{{ __('When unchecked, calls are only placed to contacts who permitted voice calling or engaged recently, protecting your phone number quality.') }}</span>
                            </span>
                        </label>
                    </div>

                    {{-- Step 5: Review --}}
                    <div class="vc-panel hidden space-y-4" data-vc-panel="5">
                        <div class="flex items-center justify-between">
                            <h2 class="font-serif text-[20px] text-ink-900 flex items-center gap-2">
                                <span class="px-1.5 py-0.5 rounded bg-paper-100 font-mono text-[11px] text-ink-500">05</span>
                                <span>{{ __('Review voice campaign before launch') }}</span>
                            </h2>
                            <span class="font-mono text-[11px] text-ink-400">{{ __('final step') }}</span>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-4" id="vc-review-summary"></div>

                        <div class="rounded-xl border border-paper-200 p-4 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="text-[11px] font-mono uppercase tracking-[0.12em] text-ink-500">{{ __('Wallet Balance') }}</div>
                                <div class="font-serif text-[22px] text-ink-900">${{ number_format($walletMinor / 100, 2) }} <span class="text-[12px] font-mono text-ink-500">({{ number_format($walletCredits) }} {{ __('credits') }})</span></div>
                            </div>
                            <a href="{{ url('/account?tab=wallet') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-paper-200 bg-paper-0 hover:border-wa-deep text-[12px] text-wa-deep font-semibold">
                                <x-lucide name="wallet" class="w-3.5 h-3.5" />
                                <span>{{ __('Top up wallet') }}</span>
                            </a>
                        </div>
                        <div id="vc-error-box" class="hidden rounded-lg bg-accent-coral/15 text-accent-coral px-3 py-2 text-[12.5px]"></div>
                    </div>

                    {{-- Error Banner for Step Validation --}}
                    <div id="vc-step-error" class="hidden rounded-xl border border-accent-coral/35 bg-accent-coral/10 px-3.5 py-2.5 text-[12.5px] text-accent-coral flex items-center gap-2">
                        <x-lucide name="shield" class="w-4 h-4 shrink-0" />
                        <span id="vc-step-error-text"></span>
                    </div>

                    {{-- Footer Navigation --}}
                    <div class="pt-4 border-t border-paper-200 flex items-center justify-between">
                        <button type="button" id="vc-prev" class="hidden inline-flex items-center gap-1 px-4 py-2 rounded-full border border-paper-200 text-[12.5px] font-medium text-ink-700">
                            <x-lucide name="chevron-left" class="w-3.5 h-3.5" />
                            <span>{{ __('Previous') }}</span>
                        </button>
                        <div class="font-mono text-[11px] text-ink-400" id="vc-step-indicator">{{ __('Step 1 of 5') }}</div>
                        <div class="flex items-center gap-2">
                            <button type="button" id="vc-next" class="inline-flex items-center gap-1 px-5 py-2 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12.5px] font-semibold">
                                <span>{{ __('Next') }}</span>
                                <x-lucide name="chevron-right" class="w-3.5 h-3.5" />
                            </button>
                            <button type="button" id="vc-save-draft" class="hidden inline-flex items-center gap-1.5 px-4 py-2 rounded-full border border-paper-200 text-[12.5px] font-medium">
                                <x-lucide name="file-text" class="w-3.5 h-3.5" />
                                <span>{{ __('Save Draft') }}</span>
                            </button>
                            <button type="button" id="vc-launch" class="hidden inline-flex items-center gap-1.5 px-5 py-2 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12.5px] font-semibold">
                                <x-lucide name="check" class="w-3.5 h-3.5" />
                                <span>{{ __('Launch Voice Campaign') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Live Preview Phone Mockup --}}
            <aside class="rounded-2xl border border-paper-200 bg-paper-0 p-4 shadow-card space-y-3.5 lg:sticky lg:top-6">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-[10px] uppercase tracking-[0.14em] text-ink-500 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-wa-green animate-pulse"></span>
                        {{ __('LIVE PREVIEW') }}
                    </span>
                    <span class="px-2 py-0.5 rounded-full bg-wa-mint/50 text-wa-deep text-[10.5px] font-semibold" id="preview-strategy-pill">{{ __('AI Voice Bot') }}</span>
                </div>

                <div class="rounded-2xl bg-gradient-to-b from-[#0b1f1a] to-[#112d25] text-paper-0 p-4 space-y-4 border border-wa-deep/30 shadow-lg">
                    <div class="flex items-center justify-between text-[10px] font-mono text-paper-0/60">
                        <span id="preview-caller-badge">{{ __('No caller selected') }}</span>
                        <span class="px-1.5 py-0.5 rounded bg-paper-0/10 text-wa-green" id="preview-amd-pill">AMD: Hang Up</span>
                    </div>

                    <div class="text-center space-y-1">
                        <div class="w-11 h-11 rounded-full border border-wa-green/40 bg-wa-deep/50 mx-auto flex items-center justify-center">
                            <x-lucide name="phone" class="w-4 h-4 text-wa-green" />
                        </div>
                        <div class="font-semibold text-[14.5px] truncate" id="preview-name">{{ __('Untitled Voice Campaign') }}</div>
                        <div class="text-[11px] text-paper-0/65" id="preview-sub">{{ __('Select an AI Voice Assistant') }}</div>
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-paper-0/10 text-[10px] font-mono text-wa-green mt-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>
                            {{ __('Live Call · 00:04') }}
                        </div>
                    </div>

                    <div class="rounded-xl bg-paper-0/10 border border-paper-0/10 p-3 text-left space-y-1.5">
                        <div class="flex items-center justify-between font-mono text-[9.5px] uppercase tracking-[0.1em] text-paper-0/55">
                            <span id="preview-bubble-label">{{ __('SPOKEN GREETING') }}</span>
                            <span id="preview-window-pill">09:00–18:00</span>
                        </div>
                        <p class="text-[11.5px] text-paper-0/95 leading-snug" id="preview-greeting">
                            {{ __('"Hi Alex, this is Sarah from customer support. I noticed your recent inquiry—do you have a quick minute to chat?"') }}
                        </p>
                    </div>

                    <div class="flex items-center justify-center gap-3">
                        <span class="w-8 h-8 rounded-full bg-paper-0/10 inline-flex items-center justify-center"><x-lucide name="mic" class="w-3.5 h-3.5" /></span>
                        <span class="w-9 h-9 rounded-full bg-accent-coral inline-flex items-center justify-center"><x-lucide name="phone" class="w-4 h-4" /></span>
                        <span class="w-8 h-8 rounded-full bg-paper-0/10 inline-flex items-center justify-center"><x-lucide name="volume-2" class="w-3.5 h-3.5" /></span>
                    </div>
                </div>

                <div class="rounded-xl border border-paper-200 bg-paper-50 px-3 py-2.5 space-y-1">
                    <div class="flex items-center justify-between text-[12px]">
                        <span class="text-ink-500">{{ __('Estimated Spend') }}</span>
                        <span class="font-mono font-semibold text-ink-900" id="preview-cost">$0.00</span>
                    </div>
                    <div class="text-[11px] font-mono text-ink-400 flex items-center justify-between">
                        <span id="preview-contacts-rate">0 {{ __('recipients') }}</span>
                        <span>${{ number_format($ratePerMinMinor / 100, 2) }}/min</span>
                    </div>
                </div>
            </aside>
        </form>
    </main>

    <script>
        (function () {
            const form = document.getElementById('vc-wizard-form');
            const panels = Array.from(document.querySelectorAll('.vc-panel'));
            const pills = Array.from(document.querySelectorAll('.vc-step-pill'));
            const btnPrev = document.getElementById('vc-prev');
            const btnNext = document.getElementById('vc-next');
            const btnDraft = document.getElementById('vc-save-draft');
            const btnLaunch = document.getElementById('vc-launch');
            const indicator = document.getElementById('vc-step-indicator');
            const errBox = document.getElementById('vc-error-box');
            const stepErr = document.getElementById('vc-step-error');
            const stepErrText = document.getElementById('vc-step-error-text');
            const ratePerMin = {{ (int) $ratePerMinMinor }};
            let step = 1;

            function showStepError(msg, focusEl) {
                if (!stepErr || !stepErrText) return;
                stepErrText.textContent = msg;
                stepErr.classList.remove('hidden');
                if (focusEl && typeof focusEl.focus === 'function') focusEl.focus();
            }

            function clearStepError() {
                if (stepErr) stepErr.classList.add('hidden');
            }

            function validateStep(n) {
                clearStepError();
                if (n === 1) {
                    const nameEl = form.elements.name;
                    const callerEl = form.elements.caller_key;
                    if (!nameEl.value.trim()) {
                        showStepError('{{ __("Please enter a campaign name before continuing.") }}', nameEl);
                        return false;
                    }
                    if (!callerEl.value) {
                        showStepError('{{ __("Please select an Outbound Caller ID (connect a WABA or SIP number first).") }}', callerEl);
                        return false;
                    }
                } else if (n === 2) {
                    const strat = form.querySelector('input[name="strategy"]:checked')?.value || 'ai_agent';
                    if (strat === 'ai_agent' && !form.elements.assistant_id.value) {
                        showStepError('{{ __("Please select an AI Voice Assistant before continuing.") }}', form.elements.assistant_id);
                        return false;
                    }
                    if (strat === 'audio_blast' && !form.elements.audio_file.files?.length) {
                        showStepError('{{ __("Please upload an MP3/WAV audio file before continuing.") }}', form.elements.audio_file);
                        return false;
                    }
                } else if (n === 3) {
                    const { manual, tagsChecked, groupsChecked } = countManualAndSelections();
                    const hasCsv = !!form.elements.csv_file?.files?.length;
                    if (manual + tagsChecked + groupsChecked === 0 && !hasCsv) {
                        showStepError('{{ __("Please select at least one Contact Group, Tag, CSV file, or enter a valid phone number.") }}', form.elements.manual_numbers);
                        return false;
                    }
                } else if (n === 4) {
                    if (!form.elements.window_start.value || !form.elements.window_end.value || !form.elements.timezone.value.trim()) {
                        showStepError('{{ __("Please fill in calling window start, end, and timezone.") }}', form.elements.window_start);
                        return false;
                    }
                }
                return true;
            }

            function showStep(n) {
                clearStepError();
                step = n;
                panels.forEach(p => p.classList.toggle('hidden', Number(p.dataset.vcPanel) !== step));
                pills.forEach(b => {
                    const idx = Number(b.dataset.vcTab);
                    const circle = b.querySelector('.vc-step-circle');
                    const isDone = idx < step;
                    const isActive = idx === step;
                    b.classList.toggle('text-wa-deep', isActive || isDone);
                    b.classList.toggle('font-semibold', isActive);
                    b.classList.toggle('text-ink-500', !isActive && !isDone);
                    if (circle) {
                        circle.classList.toggle('bg-wa-deep', isDone);
                        circle.classList.toggle('text-paper-0', isDone);
                        circle.classList.toggle('border-wa-deep', isDone || isActive);
                        circle.classList.toggle('bg-wa-mint/30', isActive);
                        circle.classList.toggle('text-wa-deep', isActive);
                        circle.textContent = isDone ? '✓' : String(idx);
                    }
                });
                btnPrev.classList.toggle('hidden', step === 1);
                btnNext.classList.toggle('hidden', step === 5);
                btnDraft.classList.toggle('hidden', step !== 5);
                btnLaunch.classList.toggle('hidden', step !== 5);
                indicator.textContent = `Step ${step} of 5`;
                if (step === 5) renderReview();
            }

            window.insertGreetingTag = (tag) => {
                const ta = document.getElementById('vc-greeting-input');
                if (!ta) return;
                const start = ta.selectionStart ?? ta.value.length;
                const end = ta.selectionEnd ?? ta.value.length;
                ta.value = ta.value.slice(0, start) + tag + ta.value.slice(end);
                ta.dispatchEvent(new Event('input', { bubbles: true }));
                ta.focus();
            };

            document.querySelectorAll('.recip-tab-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const target = btn.dataset.recipTab;
                    document.querySelectorAll('.recip-tab-btn').forEach(b => {
                        const active = b.dataset.recipTab === target;
                        b.classList.toggle('border-wa-deep', active);
                        b.classList.toggle('ring-1', active);
                        b.classList.toggle('ring-wa-deep', active);
                        b.classList.toggle('border-paper-200', !active);
                    });
                    document.querySelectorAll('.recip-panel').forEach(p => {
                        p.classList.toggle('hidden', p.dataset.recipPanel !== target);
                    });
                });
            });

            function countManualAndSelections() {
                const manual = (form.elements.manual_numbers?.value || '').split(/[\r\n,;]+/).filter(x => x.trim().length >= 7).length;
                const tagsChecked = form.querySelectorAll('input[name="tag_ids[]"]:checked').length;
                const groupsChecked = form.querySelectorAll('input[name="group_ids[]"]:checked').length;
                return { manual, tagsChecked, groupsChecked };
            }

            function renderReview() {
                const { manual, tagsChecked, groupsChecked } = countManualAndSelections();
                const strat = form.querySelector('input[name="strategy"]:checked')?.value === 'audio_blast' ? 'Audio Broadcast Blast' : 'AI Voice Agent';
                const amdMap = { hangup: 'Hang Up', voicemail: 'Leave Voicemail', retry: 'Retry Later' };
                const amd = amdMap[form.querySelector('input[name="amd_policy"]:checked')?.value || 'hangup'] || 'Hang Up';
                const est = ((manual * ratePerMin) / 100).toFixed(2);
                document.getElementById('vc-review-summary').innerHTML = `
                    <div class="rounded-xl border border-paper-200 bg-paper-50 p-4 space-y-2 text-[12.5px]">
                        <div class="font-mono text-[10px] uppercase tracking-[0.14em] text-ink-500">CAMPAIGN SUMMARY</div>
                        <div class="flex justify-between"><span class="text-ink-500">Campaign Name:</span><strong>${form.elements.name.value || '(untitled)'}</strong></div>
                        <div class="flex justify-between"><span class="text-ink-500">Strategy:</span><strong class="text-wa-deep">${strat}</strong></div>
                        <div class="flex justify-between"><span class="text-ink-500">AMD Policy:</span><strong>${amd}</strong></div>
                    </div>
                    <div class="rounded-xl border border-paper-200 bg-paper-50 p-4 space-y-2 text-[12.5px]">
                        <div class="font-mono text-[10px] uppercase tracking-[0.14em] text-ink-500">AUDIENCE &amp; BUDGET</div>
                        <div class="flex justify-between"><span class="text-ink-500">Manual Numbers:</span><strong>${manual}</strong></div>
                        <div class="flex justify-between"><span class="text-ink-500">Groups / Tags:</span><strong>${groupsChecked} groups · ${tagsChecked} tags</strong></div>
                        <div class="flex justify-between"><span class="text-ink-500">Calling Window:</span><strong class="font-mono">${form.elements.window_start.value} – ${form.elements.window_end.value}</strong></div>
                        <div class="flex justify-between"><span class="text-ink-500">Estimated Cost:</span><strong class="font-mono">$${est}</strong></div>
                    </div>
                `;
            }

            function updateLivePreview() {
                document.getElementById('preview-name').textContent = form.elements.name.value.trim() || '{{ __("Untitled Voice Campaign") }}';
                const callerOpt = form.elements.caller_key?.selectedOptions?.[0];
                document.getElementById('preview-caller-badge').textContent = (callerOpt && callerOpt.value) ? callerOpt.textContent.slice(0, 26) : '{{ __("No caller selected") }}';

                const strat = form.querySelector('input[name="strategy"]:checked')?.value || 'ai_agent';
                document.getElementById('preview-strategy-pill').textContent = strat === 'ai_agent' ? '{{ __("AI Voice Bot") }}' : '{{ __("Audio Blast") }}';
                document.getElementById('vc-ai-wrap').classList.toggle('hidden', strat !== 'ai_agent');
                document.getElementById('vc-audio-wrap').classList.toggle('hidden', strat !== 'audio_blast');

                if (strat === 'ai_agent') {
                    const asstOpt = form.elements.assistant_id?.selectedOptions?.[0];
                    document.getElementById('preview-sub').textContent = (asstOpt && asstOpt.value) ? asstOpt.textContent : '{{ __("Select an AI Voice Assistant") }}';
                    document.getElementById('preview-bubble-label').textContent = '{{ __("SPOKEN GREETING") }}';
                } else {
                    const audioName = form.elements.audio_file?.files?.[0]?.name;
                    document.getElementById('preview-sub').textContent = audioName ? ('MP3/WAV: ' + audioName) : '{{ __("Upload MP3/WAV audio drop") }}';
                    document.getElementById('preview-bubble-label').textContent = '{{ __("AUDIO DROP") }}';
                }

                const amdMap = { hangup: 'AMD: Hang Up', voicemail: 'AMD: Voicemail', retry: 'AMD: Retry' };
                const amdVal = form.querySelector('input[name="amd_policy"]:checked')?.value || 'hangup';
                document.getElementById('preview-amd-pill').textContent = amdMap[amdVal] || 'AMD: Hang Up';
                document.getElementById('preview-window-pill').textContent = `${form.elements.window_start.value || '09:00'}–${form.elements.window_end.value || '18:00'}`;

                const rawGreeting = form.elements.greeting_text.value.trim();
                const renderedGreeting = rawGreeting
                    ? rawGreeting.replace(/\{\{\s*name\s*\}\}/gi, 'Alex').replace(/\{\{\s*phone\s*\}\}/gi, '+15550142890')
                    : '{{ __("\"Hi Alex, this is Sarah from customer support. I noticed your recent inquiry—do you have a quick minute to chat?\"") }}';
                document.getElementById('preview-greeting').textContent = renderedGreeting;

                const { manual, tagsChecked, groupsChecked } = countManualAndSelections();
                const estTotal = manual + tagsChecked + groupsChecked;
                document.getElementById('preview-cost').textContent = '$' + ((manual * ratePerMin) / 100).toFixed(2);
                document.getElementById('preview-contacts-rate').textContent = `${estTotal} {{ __("selected") }}`;
                document.getElementById('vc-selected-count').textContent = `${manual} {{ __("manual") }} · ${groupsChecked} {{ __("groups") }} · ${tagsChecked} {{ __("tags") }}`;
                document.getElementById('vc-picked-status').textContent = (estTotal > 0 || form.elements.csv_file?.files?.length) ? '{{ __("ready") }}' : '{{ __("nothing picked yet") }}';
            }

            form.addEventListener('input', updateLivePreview);
            form.addEventListener('change', updateLivePreview);
            updateLivePreview();

            pills.forEach(p => p.addEventListener('click', () => {
                const target = Number(p.dataset.vcTab);
                if (target > step && !validateStep(step)) return;
                showStep(target);
            }));
            btnNext.addEventListener('click', () => {
                if (!validateStep(step)) return;
                showStep(Math.min(5, step + 1));
            });
            btnPrev.addEventListener('click', () => showStep(Math.max(1, step - 1)));

            async function submitCampaign(launch) {
                errBox.classList.add('hidden');
                const fd = new FormData(form);
                if (launch) fd.set('launch', '1');
                const res = await fetch('{{ route("user.wa-voice-campaigns.store") }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: fd,
                });
                const j = await res.json().catch(() => ({}));
                if (!res.ok || !j.ok) {
                    errBox.textContent = j.message || '{{ __("Could not save voice campaign.") }}';
                    errBox.classList.remove('hidden');
                    return;
                }
                window.location.href = j.redirect;
            }

            btnDraft.addEventListener('click', () => submitCampaign(false));
            btnLaunch.addEventListener('click', () => submitCampaign(true));
        })();
    </script>
</x-layouts.user>
