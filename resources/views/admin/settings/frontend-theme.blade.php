<x-layouts.admin :title="__('Frontend theme')" admin-key="settings" page="admin-settings-frontend-theme">

    <header class="h-16 bg-paper-0 hairline-b border-b border-paper-200 flex items-center px-4 sm:px-6 lg:px-7 gap-4 sticky top-0 z-30">
        <div class="flex items-center gap-2 text-[12px] font-mono text-ink-500 shrink-0">
            <a href="{{ url('/admin') }}" class="uppercase tracking-[0.16em] hover:text-ink-900">{{ __('Admin') }}</a>
            <svg viewBox="0 0 12 12" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3l3 3-3 3" /></svg>
            <a href="{{ route('admin.settings.index') }}" class="hover:text-ink-900">{{ __('Settings') }}</a>
            <svg viewBox="0 0 12 12" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3l3 3-3 3" /></svg>
            <span class="text-ink-900 normal-case tracking-normal">{{ __('Frontend theme') }}</span>
        </div>
        <div class="ml-auto flex items-center gap-2" data-admin-header-right></div>
    </header>

    @php
        $brandName = (string) brand_name();
        // Resolve each theme's preview roles (bg/text/accent/...) to hex: Default
        // ships literal colours; the others point at palette tokens.
        $resolve = function (string $id, $role) use ($palettes) {
            if (is_array($role)) return array_map(fn ($r) => $palettes[$id]['values'][$r] ?? $r, $role);
            return $palettes[$id]['values'][$role] ?? $role;
        };
        $mocks = [];
        foreach ($themes as $id => $t) {
            $m = $t['mock'];
            $mocks[$id] = [
                'bg' => $resolve($id, $m['bg']), 'text' => $resolve($id, $m['text']),
                'accent' => $resolve($id, $m['accent']), 'onaccent' => $resolve($id, $m['onaccent']),
                'cards' => $resolve($id, $m['cards']), 'swatches' => $resolve($id, $m['swatches']),
            ];
        }
        $pvVars = function (array $mk) {
            return "--pv-bg:{$mk['bg']};--pv-text:{$mk['text']};--pv-accent:{$mk['accent']};--pv-onaccent:{$mk['onaccent']};"
                . "--pv-c1:{$mk['cards'][0]};--pv-c2:{$mk['cards'][1]};--pv-c3:{$mk['cards'][2]};"
                . "--pv-s1:{$mk['swatches'][0]};--pv-s2:{$mk['swatches'][1]};--pv-s3:{$mk['swatches'][2]};--pv-s4:{$mk['swatches'][3]}";
        };
        $roleMap = [];
        foreach ($themes as $id => $t) $roleMap[$id] = $t['mock'];
    @endphp

    {{-- One reset form per recolourable theme; forms can't nest inside the main form. --}}
    @foreach (array_keys($palettes) as $pid)
        <form id="ft-reset-{{ $pid }}" method="POST" action="{{ route('admin.settings.frontend-theme.reset', $pid) }}" class="hidden"
            onsubmit="return confirm('{{ __('Reset every :theme colour back to the original design?', ['theme' => ucfirst($pid)]) }}')">
            @csrf
        </form>
    @endforeach

    <script type="application/json" id="ft-roles">@json($roleMap)</script>

    <form method="POST" action="{{ route('admin.settings.frontend-theme.update') }}" id="ft-form">
        @csrf

        <main class="px-4 sm:px-6 lg:px-7 py-7 space-y-5">

            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                <div>
                    <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-ink-500 mb-2">{{ __('Admin · Frontend theme') }}</div>
                    <h1 class="font-serif font-normal tracking-[-0.01em] text-[28px] sm:text-[34px] lg:text-[40px] leading-[1.0]">{{ __('Website') }}
                        <span class="italic text-wa-deep">{{ __('theme') }}</span>.</h1>
                    <p class="text-[13px] text-ink-600 mt-2 max-w-2xl">
                        {{ __('Pick the design of your public website — homepage, features, pricing, about, contact, blog — then recolour it to match your brand. Saving makes the selected theme live with these colours.') }}
                    </p>
                </div>
                <div class="flex items-center flex-wrap gap-2 shrink-0 pb-1">
                    <a href="{{ url('/admin/settings') }}"
                        class="px-4 py-2 hairline border border-paper-200 rounded-full bg-paper-0 hover:bg-paper-50 text-[12px] font-medium">{{ __('All settings') }}</a>
                    <a href="{{ url('/') }}" target="_blank" rel="noopener"
                        class="px-4 py-2 hairline border border-paper-200 rounded-full bg-paper-0 hover:bg-paper-50 text-[12px] font-medium">{{ __('Open the site') }}</a>
                    @if (session('status'))
                        <span class="px-3 py-1.5 rounded-full bg-wa-mint text-wa-deep border border-wa-green/40 text-[11.5px] font-mono">{{ session('status') }}</span>
                    @endif
                    <button type="submit"
                        class="px-4 py-2 rounded-full bg-wa-deep text-paper-0 text-[12px] font-semibold hover:bg-wa-teal">{{ __('Save theme') }}</button>
                </div>
            </div>

            {{-- Theme picker --}}
            <section class="bg-paper-0 border border-paper-200 rounded-2xl p-5 shadow-card">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div>
                        <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Step 1') }}</div>
                        <h2 class="font-serif text-[22px] leading-tight mt-1">{{ __('Choose a theme') }}</h2>
                    </div>
                    <span class="rounded-full bg-paper-50 text-ink-500 border border-paper-200 px-2.5 py-1 text-[11px] font-mono">{{ __('Live now:') }} {{ __($themes[$active]['name'] ?? 'Default') }}</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    @foreach ($themes as $id => $t)
                        @php $isSel = $editing === $id; $isLive = $active === $id; @endphp
                        <label data-ft-card="{{ $id }}" style="{{ $pvVars($mocks[$id]) }}"
                            class="group relative block cursor-pointer rounded-2xl border-2 p-3 transition {{ $isSel ? 'border-wa-deep ring-2 ring-wa-deep/15 bg-wa-mint/20' : 'border-paper-200 hover:border-wa-deep/50' }}">
                            <input type="radio" name="frontend_theme" value="{{ $id }}" class="sr-only" @checked($isSel)>
                            <div class="relative rounded-xl overflow-hidden shadow-[0_14px_34px_-20px_rgba(0,0,0,.5)]" style="background:var(--pv-bg)">
                                <div class="flex items-center gap-2 px-3 py-2" style="background:rgba(0,0,0,.04)">
                                    <span class="flex gap-1.5"><i class="w-2 h-2 rounded-full" style="background:#ff5f57"></i><i class="w-2 h-2 rounded-full" style="background:#febc2e"></i><i class="w-2 h-2 rounded-full" style="background:#28c840"></i></span>
                                    <span class="flex-1 h-3.5 rounded-full" style="background:var(--pv-text);opacity:.08"></span>
                                    @if ($isLive)
                                        <span class="inline-flex items-center gap-1 text-[8.5px] font-bold px-2 py-0.5 rounded-full" style="background:#16a34a;color:#fff"><i class="w-1 h-1 rounded-full bg-white"></i>LIVE</span>
                                    @else
                                        <span class="text-[8.5px] font-bold px-2 py-0.5 rounded-full" style="background:var(--pv-accent);color:var(--pv-onaccent)">Free trial</span>
                                    @endif
                                </div>
                                <div class="px-4 pt-4 pb-5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-extrabold tracking-tight" style="color:var(--pv-text);font-family:{{ $t['font'] }}">{{ \Illuminate\Support\Str::limit($brandName, 14, '') }}</span>
                                        <span class="flex gap-1">@for ($i = 0; $i < 3; $i++)<i class="w-3 h-1 rounded-full" style="background:var(--pv-text);opacity:.25"></i>@endfor</span>
                                    </div>
                                    <div class="mt-3 text-[7px] font-bold tracking-[.16em]" style="color:var(--pv-accent)">{{ $t['eyebrow'] }}</div>
                                    <div class="mt-1.5 text-[16px] leading-[1.04] {{ $t['serif'] ? '' : 'tracking-tight' }}" style="color:var(--pv-text);font-family:{{ $t['font'] }};font-weight:800">{{ $t['headline'] }}</div>
                                    <div class="mt-3.5 grid grid-cols-3 gap-2">
                                        <span class="h-8 rounded-md" style="background:var(--pv-c1)"></span><span class="h-8 rounded-md" style="background:var(--pv-c2)"></span><span class="h-8 rounded-md" style="background:var(--pv-c3)"></span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between mt-3">
                                <span class="font-serif text-[16px] text-ink-900">{{ __($t['name']) }}</span>
                                <span class="flex items-center gap-1">@for ($i = 1; $i <= 4; $i++)<i class="w-3.5 h-3.5 rounded-full border border-paper-200" style="background:var(--pv-s{{ $i }})"></i>@endfor</span>
                            </div>
                            <p class="text-[11px] text-ink-500 mt-1 leading-snug">{{ __($t['desc']) }}</p>
                            <div class="mt-2.5 flex items-center gap-2 text-[12px] font-semibold">
                                <span data-ft-dot class="w-4 h-4 rounded-full border grid place-items-center {{ $isSel ? 'border-wa-deep' : 'border-paper-300' }}"><i class="w-2 h-2 rounded-full {{ $isSel ? 'bg-wa-deep' : 'bg-transparent' }}"></i></span>
                                <span class="{{ $isLive ? 'text-wa-deep' : 'text-ink-600' }}">{{ $isLive ? __('Live on your site') : __('Choose this theme') }}</span>
                                @if (isset($palettes[$id]) && $palettes[$id]['changed'])
                                    <span class="ml-auto px-1.5 py-0.5 rounded-full bg-wa-mint text-wa-deep text-[10px] font-mono">{{ trans_choice(':count colour changed|:count colours changed', $palettes[$id]['changed']) }}</span>
                                @endif
                            </div>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_360px] gap-5 items-start">

                {{-- LEFT — colours of the selected theme --}}
                <div class="space-y-5 min-w-0">
                    {{-- Default theme — coloured in the Frontend editor --}}
                    <section data-ft-panel="default" class="{{ $editing === 'default' ? '' : 'hidden' }} bg-paper-0 border border-paper-200 rounded-2xl shadow-card p-5">
                        <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Step 2') }}</div>
                        <h2 class="font-serif text-[22px] leading-tight mt-1">{{ __('Default theme colours') }}</h2>
                        <p class="text-[12.5px] text-ink-600 mt-2 max-w-xl">{{ __('The Default theme is recoloured in the Frontend editor, where you can also edit its text and sections with a live preview.') }}</p>
                        <a href="{{ route('admin.frontend.index') }}" class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-full bg-wa-deep text-paper-0 text-[12px] font-semibold hover:bg-wa-teal">{{ __('Open the Frontend editor') }} →</a>
                    </section>

                    @foreach ($palettes as $pid => $pal)
                        @php $groups = collect($pal['tokens'])->groupBy(fn ($m) => $m[2], true); @endphp
                        <div data-ft-panel="{{ $pid }}" class="{{ $editing === $pid ? '' : 'hidden' }} space-y-5">
                            @foreach ($groups as $groupName => $tokens)
                                <section class="bg-paper-0 border border-paper-200 rounded-2xl shadow-card overflow-hidden">
                                    <div class="px-5 py-4 border-b border-paper-200 flex items-center justify-between gap-3">
                                        <div>
                                            <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Step 2') }} · {{ __($themes[$pid]['name']) }}</div>
                                            <h2 class="font-serif text-[22px] leading-tight mt-1">{{ __($groupName) }}</h2>
                                        </div>
                                        <span class="rounded-full bg-paper-50 text-ink-500 border border-paper-200 px-2.5 py-1 text-[11px] font-mono">{{ count($tokens) }} {{ __('colours') }}</span>
                                    </div>
                                    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        @foreach ($tokens as $key => $m)
                                            @php $hex = $pal['values'][$key]; $isDefault = strtoupper($hex) === strtoupper($m[1]); @endphp
                                            <label class="flex items-center gap-3 border border-paper-200 rounded-xl p-3 hover:bg-paper-50 cursor-pointer">
                                                <input type="color" name="colors[{{ $pid }}][{{ $key }}]" value="{{ $hex }}" data-ft-color="{{ $pid }}:{{ $key }}" data-default="{{ $m[1] }}"
                                                    class="w-10 h-10 rounded-lg cursor-pointer border border-paper-200 bg-transparent shrink-0 p-0">
                                                <span class="min-w-0 flex-1">
                                                    <span class="block text-[12.5px] font-semibold text-ink-900 truncate">{{ __($m[0]) }}</span>
                                                    <span class="block text-[10.5px] font-mono text-ink-500"><span data-ft-hex>{{ strtoupper($hex) }}</span> · {{ __('default') }} {{ $m[1] }}</span>
                                                </span>
                                                <button type="button" data-ft-undo title="{{ __('Back to default') }}"
                                                    class="{{ $isDefault ? 'invisible' : '' }} w-7 h-7 rounded-full border border-paper-200 grid place-items-center text-ink-500 hover:text-ink-900 hover:bg-paper-0 shrink-0">
                                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M3 8a5 5 0 1 0 1.5-3.5M3 3v2.5h2.5" /></svg>
                                                </button>
                                            </label>
                                        @endforeach
                                    </div>
                                </section>
                            @endforeach
                        </div>
                    @endforeach
                </div>

                {{-- RIGHT — live preview, guide, reset --}}
                <aside class="space-y-4 lg:sticky lg:top-[88px]">
                    <div class="bg-paper-0 border border-paper-200 rounded-2xl shadow-card overflow-hidden">
                        <div class="px-4 py-3 border-b border-paper-200 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Live preview') }}</div>
                                <h3 class="font-serif text-[18px] leading-tight mt-0.5" data-ft-pv-name>{{ __($themes[$editing]['name']) }}</h3>
                            </div>
                            <span class="w-2 h-2 rounded-full bg-wa-green shrink-0" title="{{ __('Updates as you pick') }}"></span>
                        </div>
                        <div class="p-3 bg-paper-50">
                            <div id="ft-preview" class="rounded-xl overflow-hidden border border-paper-200" style="{{ $pvVars($mocks[$editing]) }}">
                                <div style="background:var(--pv-bg);color:var(--pv-text)" class="p-4">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[12px] font-extrabold">{{ \Illuminate\Support\Str::limit($brandName, 16, '') }}</span>
                                        <span class="text-[9px] font-bold px-2.5 py-1 rounded-full" style="background:var(--pv-accent);color:var(--pv-onaccent)">{{ __('Start free') }}</span>
                                    </div>
                                    <div class="mt-5 text-[8px] font-bold tracking-[.18em]" style="color:var(--pv-accent)" data-ft-pv-eyebrow>{{ $themes[$editing]['eyebrow'] }}</div>
                                    <div class="mt-1.5 text-[19px] leading-[1.05] font-extrabold" data-ft-pv-headline>{{ $themes[$editing]['headline'] }}</div>
                                    <p class="mt-2 text-[9.5px] leading-relaxed" style="opacity:.65">{{ __('Every chat, every channel, one inbox your team will actually use.') }}</p>
                                    <div class="mt-3 flex gap-1.5">
                                        <span class="text-[9px] font-bold px-3 py-1.5 rounded-full" style="background:var(--pv-accent);color:var(--pv-onaccent)">{{ __('Get started') }}</span>
                                        <span class="text-[9px] font-semibold px-3 py-1.5 rounded-full border" style="border-color:color-mix(in srgb,var(--pv-text) 25%,transparent)">{{ __('See it run') }}</span>
                                    </div>
                                    <div class="mt-4 grid grid-cols-3 gap-1.5">
                                        <span class="h-12 rounded-lg" style="background:var(--pv-c1)"></span><span class="h-12 rounded-lg" style="background:var(--pv-c2)"></span><span class="h-12 rounded-lg" style="background:var(--pv-c3)"></span>
                                    </div>
                                    <div class="mt-4 flex flex-col gap-1.5">
                                        <span class="self-start text-[9px] px-2.5 py-1.5 rounded-xl rounded-bl-sm" style="background:color-mix(in srgb,var(--pv-text) 10%,transparent)">{{ __('Is the tee still in medium?') }}</span>
                                        <span class="self-end text-[9px] px-2.5 py-1.5 rounded-xl rounded-br-sm" style="background:color-mix(in srgb,var(--pv-accent) 22%,transparent)">{{ __('Yes, three left. Reserve one?') }}</span>
                                    </div>
                                </div>
                            </div>
                            <p class="text-[10.5px] text-ink-500 mt-2 px-0.5">{{ __('Updates as you pick. Nothing changes on your site until you save.') }}</p>
                        </div>
                    </div>

                    <div class="bg-paper-0 border border-paper-200 rounded-2xl shadow-card overflow-hidden">
                        <div class="px-4 py-3 border-b border-paper-200">
                            <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Quick guide') }}</div>
                            <h3 class="font-serif text-[18px] leading-tight mt-0.5">{{ __('How it works') }}</h3>
                        </div>
                        <div class="p-4 space-y-3 text-[12px] text-ink-700">
                            <div><div class="font-semibold text-[12.5px] text-ink-900">{{ __('Each theme keeps its own colours') }}</div><p class="text-ink-600 mt-0.5">{{ __('Recolour Classic, Modern and Pulse separately. Switching themes later keeps what you set for each.') }}</p></div>
                            <div><div class="font-semibold text-[12.5px] text-ink-900">{{ __('Everything follows') }}</div><p class="text-ink-600 mt-0.5">{{ __('Each colour changes every place the design uses it — buttons, glows, charts and animations. Channel logos keep their own brand colours.') }}</p></div>
                            <div><div class="font-semibold text-[12.5px] text-ink-900">{{ __('Undo any time') }}</div><p class="text-ink-600 mt-0.5">{{ __('The arrow next to a colour puts it back to the original. Reset clears the whole theme.') }}</p></div>
                        </div>
                    </div>

                    @foreach (array_keys($palettes) as $pid)
                        <div data-ft-reset="{{ $pid }}" class="{{ $editing === $pid ? '' : 'hidden' }} bg-paper-0 border border-accent-coral/30 rounded-2xl shadow-card p-4">
                            <div class="text-[12.5px] font-semibold text-ink-900">{{ __('Reset :theme colours', ['theme' => __($themes[$pid]['name'])]) }}</div>
                            <p class="text-[11.5px] text-ink-600 mt-1">{{ __('Restores the original design colours for this theme.') }}</p>
                            <button type="submit" form="ft-reset-{{ $pid }}"
                                class="mt-3 w-full px-4 py-2 rounded-full border border-accent-coral/40 text-accent-coral hover:bg-accent-coral/10 text-[12.5px] font-semibold">{{ __('Reset colours') }}</button>
                        </div>
                    @endforeach
                </aside>
            </section>

            <div class="admin-save-bar flex items-center justify-between gap-3 mt-2 px-4 py-2.5 bg-paper-0 border border-paper-200 rounded-full shadow-card">
                <span class="text-[11.5px] text-ink-500">{{ __('Saving makes the selected theme live with these colours.') }}</span>
                <div class="flex items-center gap-2">
                    <a href="{{ url('/admin/settings') }}" class="px-4 py-2 border border-paper-200 rounded-full bg-paper-0 hover:bg-paper-50 text-[12px] font-medium">{{ __('Cancel') }}</a>
                    <button type="submit" class="px-5 py-2 rounded-full bg-wa-deep text-paper-0 text-[12px] font-semibold hover:bg-wa-teal">{{ __('Save theme') }}</button>
                </div>
            </div>
        </main>
    </form>

    {{-- Per-theme preview texts for the JS (name / eyebrow / headline). --}}
    @php
        $ftMeta = [];
        foreach ($themes as $id => $t) {
            $ftMeta[$id] = ['name' => __($t['name']), 'eyebrow' => $t['eyebrow'], 'headline' => $t['headline'], 'mock' => $mocks[$id]];
        }
    @endphp
    <script type="application/json" id="ft-meta">@json($ftMeta)</script>

</x-layouts.admin>
