<x-layouts.admin :title="__('Shipping / Tracking')" admin-key="shipping" page="admin-shipping-index">

    <header class="h-16 bg-paper-0 hairline-b border-b border-paper-200 flex items-center px-4 sm:px-7 gap-4 sticky top-0 z-30">
        <div class="flex items-center gap-2 text-[12px] font-mono text-ink-500 shrink-0">
            <a href="{{ url('/admin') }}" class="uppercase tracking-[0.16em] hover:text-ink-900">{{ __('Admin') }}</a>
            <svg viewBox="0 0 12 12" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3l3 3-3 3" /></svg>
            <span class="text-ink-900 normal-case tracking-normal">{{ __('Shipping / Tracking') }}</span>
        </div>
        <div class="ml-auto flex items-center gap-2" data-admin-header-right></div>
    </header>

    <form method="POST" action="{{ route('admin.settings.shipping.save') }}">
        @csrf

        <main class="px-4 sm:px-6 lg:px-7 py-7 space-y-5">

            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                <div>
                    <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-ink-500 mb-2">{{ __('Admin · Store') }}</div>
                    <h1 class="font-serif font-normal tracking-[-0.01em] text-[28px] sm:text-[34px] lg:text-[40px] leading-[1.0]">{{ __('Courier') }}
                        <span class="italic text-wa-deep">{{ __('tracking') }}</span>.</h1>
                    <p class="text-[13px] text-ink-600 mt-2 max-w-2xl">
                        {{ __('Connect AfterShip so orders marked "shipped" get a live tracking link sent to the buyer, and delivery updates flip the order to completed automatically. Leave the key blank to keep manual tracking — the order still stores the number and a generic carrier link.') }}
                    </p>
                </div>
                <div class="flex items-center flex-wrap gap-2 shrink-0 pb-1">
                    <x-admin.flash inline />
                    <button type="submit"
                        class="px-4 py-2 rounded-full bg-wa-deep text-paper-0 text-[12px] font-semibold hover:bg-wa-teal">{{ __('Save changes') }}</button>
                </div>
            </div>

            <section class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_340px] gap-5 items-start">

                <div class="space-y-5 min-w-0">
                    <section class="bg-paper-0 border border-paper-200 rounded-2xl shadow-card p-5 space-y-4">
                        <div>
                            <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('AfterShip') }}</div>
                            <h2 class="font-serif text-[22px] leading-tight mt-1">{{ __('API credentials') }}</h2>
                        </div>

                        <label class="block">
                            <span class="text-[11.5px] font-semibold text-ink-700">{{ __('AfterShip API key') }}</span>
                            <input type="password" name="aftership_api_key" autocomplete="off"
                                placeholder="{{ $hasApiKey ? __('Set (:hint) — leave blank to keep', ['hint' => $apiKeyHint]) : __('Paste your AfterShip API key') }}"
                                class="mt-1 w-full px-3 py-2 border border-paper-200 rounded-lg text-[13px] font-mono focus:outline-none focus:border-wa-deep" />
                            <span class="text-[10.5px] text-ink-500 mt-1 block">{{ __('From AfterShip → Settings → API keys. Stored encrypted.') }}</span>
                        </label>

                        @if ($hasApiKey)
                            <label class="inline-flex items-center gap-2 text-[11.5px] text-ink-700">
                                <input type="hidden" name="clear_api_key" value="0">
                                <input type="checkbox" name="clear_api_key" value="1" class="rounded border-paper-300">
                                {{ __('Clear the stored API key') }}
                            </label>
                        @endif

                        <label class="block">
                            <span class="text-[11.5px] font-semibold text-ink-700">{{ __('Webhook signing secret') }}
                                <span class="text-ink-500 font-normal">({{ __('optional') }})</span></span>
                            <input type="password" name="aftership_webhook_secret" autocomplete="off"
                                placeholder="{{ $hasSecret ? __('Set — leave blank to keep') : __('AfterShip webhook secret') }}"
                                class="mt-1 w-full px-3 py-2 border border-paper-200 rounded-lg text-[13px] font-mono focus:outline-none focus:border-wa-deep" />
                            <span class="text-[10.5px] text-ink-500 mt-1 block">{{ __('When set, inbound webhooks must carry a valid HMAC signature.') }}</span>
                        </label>

                        <label class="block">
                            <span class="text-[11.5px] font-semibold text-ink-700">{{ __('Driver') }}</span>
                            <select name="driver"
                                class="mt-1 w-full px-3 py-2 border border-paper-200 rounded-lg text-[13px] bg-paper-0 focus:outline-none focus:border-wa-deep">
                                <option value="auto"      @selected($driver === 'auto')>{{ __('Auto (AfterShip when a key is set)') }}</option>
                                <option value="aftership" @selected($driver === 'aftership')>{{ __('AfterShip') }}</option>
                                <option value="null"      @selected($driver === 'null')>{{ __('Off (manual tracking only)') }}</option>
                            </select>
                        </label>
                    </section>
                </div>

                <aside class="space-y-4">
                    <section class="bg-paper-0 border border-paper-200 rounded-2xl shadow-card p-5 space-y-3">
                        <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Status') }}</div>
                        <div class="text-[13px]">
                            <div class="flex items-center justify-between py-1">
                                <span class="text-ink-600">{{ __('Active driver') }}</span>
                                <span class="font-mono font-semibold">{{ $activeDriver }}</span>
                            </div>
                            <div class="flex items-center justify-between py-1">
                                <span class="text-ink-600">{{ __('API key') }}</span>
                                <span class="font-semibold {{ $hasApiKey ? 'text-wa-deep' : 'text-ink-400' }}">{{ $hasApiKey ? __('Set') : __('Not set') }}</span>
                            </div>
                        </div>
                    </section>

                    <section class="bg-paper-0 border border-paper-200 rounded-2xl shadow-card p-5 space-y-2">
                        <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Webhook URL') }}</div>
                        <p class="text-[11.5px] text-ink-600">{{ __('Add this as an AfterShip webhook so delivery updates reach your orders.') }}</p>
                        <code class="block break-all text-[11.5px] font-mono bg-paper-50 border border-paper-200 rounded-lg px-3 py-2">{{ $webhookUrl }}</code>
                    </section>
                </aside>

            </section>
        </main>
    </form>
</x-layouts.admin>
