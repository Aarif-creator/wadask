<x-layouts.admin :title="__('LinkedIn')" admin-key="linkedin" page="settings-linkedin">

    <header class="h-16 bg-paper-0 hairline-b border-b border-paper-200 flex items-center px-4 sm:px-7 gap-4 sticky top-0 z-30">
        <div class="flex items-center gap-2 text-[12px] font-mono text-ink-500 shrink-0">
            <a href="{{ url('/admin') }}" class="uppercase tracking-[0.16em] hover:text-ink-900">{{ __('Admin') }}</a>
            <svg viewBox="0 0 12 12" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3l3 3-3 3" /></svg>
            <a href="{{ url('/admin/settings') }}" class="hover:text-ink-900">{{ __('Settings') }}</a>
            <svg viewBox="0 0 12 12" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3l3 3-3 3" /></svg>
            <a href="{{ url('/admin/settings/channel-setting') }}" class="hover:text-ink-900">{{ __('Channels') }}</a>
            <svg viewBox="0 0 12 12" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3l3 3-3 3" /></svg>
            <span class="text-ink-900 normal-case tracking-normal">{{ __('LinkedIn') }}</span>
        </div>
        <div class="ml-auto flex items-center gap-2" data-admin-header-right></div>
    </header>

    <main class="px-4 sm:px-7 py-7 space-y-5">

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-ink-500 mb-2">{{ __('Admin - LinkedIn publishing') }}</div>
                <h1 class="font-serif font-normal tracking-[-0.01em] text-[28px] sm:text-[40px] leading-[1.0]">
                    {{ __('LinkedIn') }} <span class="italic text-wa-deep">{{ __('publishing') }}</span>.</h1>
                <p class="text-[13px] text-ink-600 mt-2 max-w-2xl">
                    {{ __('Fill your LinkedIn app credentials here once. Workspaces then connect their LinkedIn profile via OAuth and publish or schedule posts through the official LinkedIn API — right from the social calendar. LinkedIn has no messaging API, so this is a publishing channel only.') }}
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0 pb-1">
                <a href="{{ url('/admin/settings/channel-setting') }}" class="px-4 py-2 hairline border border-paper-200 rounded-full bg-paper-0 hover:bg-paper-50 text-[12px] font-medium">{{ __('All channels') }}</a>
                <button type="submit" form="linkedin-settings-form" class="px-4 py-2 rounded-full bg-wa-deep text-paper-0 text-[12px] font-semibold hover:bg-wa-teal">{{ __('Save changes') }}</button>
            </div>
        </div>

        <x-admin.flash />

        <form id="linkedin-settings-form" method="POST" action="{{ route('admin.settings.linkedin.save') }}" class="space-y-5">@csrf

            {{-- Enable + status --}}
            <div class="bg-paper-0 border border-paper-200 rounded-2xl p-5 space-y-3">
                <label class="inline-flex items-start gap-2.5 cursor-pointer">
                    <input type="checkbox" name="linkedin_enabled" value="1" @checked($linkedin_enabled)
                        class="mt-0.5 w-4 h-4 rounded border-paper-300 text-wa-deep focus:ring-wa-deep/20">
                    <span class="text-[12.5px] text-ink-700 leading-relaxed">
                        <span class="font-semibold text-ink-900">{{ __('Enable LinkedIn platform-wide') }}</span><br>
                        {{ __('When on, workspaces with the LinkedIn plan feature see the LinkedIn channel and can connect an account.') }}
                    </span>
                </label>

                <label class="inline-flex items-start gap-2.5 cursor-pointer">
                    <input type="checkbox" name="linkedin_org_enabled" value="1" @checked($linkedin_org_enabled)
                        class="mt-0.5 w-4 h-4 rounded border-paper-300 text-wa-deep focus:ring-wa-deep/20">
                    <span class="text-[12.5px] text-ink-700 leading-relaxed">
                        <span class="font-semibold text-ink-900">{{ __('Enable Company Page posting') }}</span><br>
                        {{ __('Only turn this on AFTER your LinkedIn app has the "Community Management" product approved — it requests the organization scopes. Leave it off and members connect their personal profile only (self-serve, no approval).') }}
                    </span>
                </label>

                <label class="inline-flex items-start gap-2.5 cursor-pointer">
                    <input type="checkbox" name="linkedin_allow_manual_app" value="1" @checked($linkedin_allow_manual_app)
                        class="mt-0.5 w-4 h-4 rounded border-paper-300 text-wa-deep focus:ring-wa-deep/20">
                    <span class="text-[12.5px] text-ink-700 leading-relaxed">
                        <span class="font-semibold text-ink-900">{{ __('Let workspaces use their OWN LinkedIn app') }}</span><br>
                        {{ __('When on, each workspace sees a "Connect with your own LinkedIn app keys" option on the LinkedIn page and can connect through their own app instead of this platform one.') }}
                    </span>
                </label>

                <div class="mt-1 text-[11.5px] text-ink-500 font-mono">{{ $connected_count }} {{ __('account(s) connected platform-wide') }}</div>
            </div>

            {{-- App credentials --}}
            <div class="bg-paper-0 border border-paper-200 rounded-2xl p-5 space-y-4">
                <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('LinkedIn app credentials') }}</div>
                <p class="text-[12px] leading-relaxed -mt-1 rounded-lg bg-wa-mint/60 border border-wa-green/30 px-3 py-2 text-wa-deep">
                    {{ __('Create an app at linkedin.com/developers. Add the "Sign In with LinkedIn using OpenID Connect" and "Share on LinkedIn" products (both self-serve). Paste the Client ID + Client Secret below. A workspace can also enter its OWN LinkedIn app keys in its settings — those take priority over these.') }}
                </p>
                <div class="grid sm:grid-cols-2 gap-4">
                    <label class="block">
                        <span class="text-[11.5px] text-ink-700">{{ __('Client ID') }}</span>
                        <input name="linkedin_client_id" value="{{ $linkedin_client_id }}" placeholder="86xxxxxxxxxxxx"
                            class="mt-1 w-full rounded-xl border border-paper-200 bg-paper-0 px-3 py-2.5 text-[13px] font-mono focus:outline-none focus:border-wa-deep">
                    </label>
                    <label class="block">
                        <span class="text-[11.5px] text-ink-700">{{ __('Client Secret') }}</span>
                        <input name="linkedin_client_secret" type="password" autocomplete="new-password"
                            placeholder="{{ $linkedin_secret_set ? '•••••••• ('.__('saved — leave blank to keep').')' : __('paste your LinkedIn client secret') }}"
                            class="mt-1 w-full rounded-xl border border-paper-200 bg-paper-0 px-3 py-2.5 text-[13px] font-mono focus:outline-none focus:border-wa-deep">
                    </label>
                </div>
            </div>

            {{-- Paste this into your LinkedIn app. --}}
            <div class="bg-paper-0 border border-paper-200 rounded-2xl p-5 space-y-4">
                <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Paste this into your LinkedIn app') }}</div>
                <div class="space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11.5px] font-semibold text-ink-700">{{ __('OAuth redirect URL') }}</span>
                        <span class="text-[10.5px] text-ink-400">{{ __('LinkedIn app → Auth → Authorized redirect URLs') }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <code class="flex-1 min-w-0 truncate rounded-lg bg-paper-50 border border-paper-200 px-3 py-2 text-[12px] text-ink-800">{{ $redirect_uri }}</code>
                        <button type="button" onclick="navigator.clipboard.writeText(@js($redirect_uri))"
                            class="shrink-0 text-[11.5px] font-semibold text-wa-deep hover:text-wa-teal px-2 py-1">{{ __('Copy') }}</button>
                    </div>
                </div>
            </div>

            {{-- Setup steps --}}
            <div class="bg-paper-0 border border-paper-200 rounded-2xl p-5">
                <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500 mb-3">{{ __('Setup steps') }}</div>
                <ol class="space-y-3">
                    @foreach ([
                        __('Go to linkedin.com/developers → Create app (you must link it to a Company Page you own).'),
                        __('On the Products tab, add "Sign In with LinkedIn using OpenID Connect" and "Share on LinkedIn" — both are granted instantly, no review.'),
                        __('On the Auth tab, add the OAuth redirect URL above to Authorized redirect URLs.'),
                        __('Copy the Client ID and Client Secret into the fields above and Save.'),
                        __('Turn on "Enable LinkedIn platform-wide", then grant the LinkedIn plan feature to the plans that should get it.'),
                        __('A workspace user opens LinkedIn, clicks Connect, authorizes, and can then publish or schedule posts to their profile.'),
                        __('Company Pages (optional): apply for the "Community Management API" product. Once approved, enable "Company Page posting" above.'),
                    ] as $i => $step)
                        <li class="flex gap-3">
                            <span class="shrink-0 w-6 h-6 rounded-full bg-wa-mint text-wa-deep text-[11px] font-mono grid place-items-center">{{ $i + 1 }}</span>
                            <span class="text-[12.5px] text-ink-700 leading-relaxed">{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </form>
    </main>
</x-layouts.admin>
