{{-- Connected WABA + Twilio channel rows.
     Lives in its own partial because #devices-list is REPLACED wholesale by the
     AJAX refresh (user-devices-index.js: list.innerHTML = data.cards). Rendering
     these rows only in index.blade meant every refresh wiped them — the page
     showed 3 channels, then dropped to 1. DevicesController appends this partial
     to `cards` so a refresh rebuilds all three, and card view (which clones
     source.children) keeps seeing them.
     Needs: $multiEngine, $connectedChannels. --}}
                            @if ($multiEngine)
                                {{-- Connected WABA + Twilio accounts appended as rows in the SAME table
 (same columns as the Baileys device rows above). --}}
                                @foreach ($connectedChannels->where('engine', '!=', 'baileys') as $ch)
                                    @php $b = $chBadge[$ch['engine']] ?? ['label' => $ch['engine'], 'cls' => 'bg-paper-100 text-ink-700']; @endphp
                                    <div
                                        class="min-w-[1160px] grid grid-cols-[40px_minmax(200px,1.4fr)_150px_140px_120px_90px_140px_220px] items-center gap-3 px-4 py-3 border-b border-paper-200 last:border-0 hover:bg-paper-50/60">
                                        <div class="px-1"></div>
                                        <div class="min-w-0 flex items-center gap-2.5">
                                            <span
                                                class="w-9 h-9 rounded-lg grid place-items-center shrink-0 {{ $b['cls'] }}">
                                                <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none"
                                                    stroke="currentColor" stroke-width="1.5">
                                                    <path d="M2.6 11.2 2 14l2.9-.6A6 6 0 1 0 2.6 11.2Z" />
                                                </svg>
                                            </span>
                                            <div class="min-w-0">
                                                <div class="font-semibold text-ink-900 text-[12.5px] truncate">
                                                    {{ $ch['label'] }}</div>
                                                <div class="text-[10.5px] text-ink-500 font-mono truncate">
                                                    {{ $b['label'] }}</div>
                                            </div>
                                        </div>
                                        <div class="font-mono text-[11.5px] text-ink-700 truncate">
                                            {{ $ch['phone'] ? mask_phone('+' . $ch['phone']) : '—' }}</div>
                                        <div class="text-[12px] text-ink-500 truncate">—</div>
                                        <div class="min-w-0">
                                            <div class="font-mono text-[11.5px] text-ink-500 truncate">{{ __('live') }}
                                            </div>
                                        </div>
                                        <div class="font-mono text-[11.5px] text-ink-500">—</div>
                                        @php
                                            // A row can hold valid credentials while Meta has the number on the
                                            // RETIRED On-Premises API — every send then dies with 133010 while
                                            // this badge says "Connected". Trust Meta's platform_type over our
                                            // own row state. COEXISTENCE / SMB_APP are supported, so only the
                                            // one Meta can no longer deliver for is called out.
                                            $chPlatform = $ch['engine'] === 'waba' ? ($wabaPlatform[$ch['id']] ?? '') : '';
                                            $chDead     = $chPlatform === 'ON_PREMISE';
                                        @endphp
                                        <div>
                                            @if ($chDead)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-accent-coral/15 text-accent-coral border border-accent-coral/40"
                                                    title="{{ __('Meta has this number on the On-Premises API, retired 23 Oct 2025. It cannot send until you verify it and register it on the Cloud API in WhatsApp Manager.') }}"><span
                                                        class="w-1.5 h-1.5 rounded-full bg-accent-coral"></span>{{ __('Not on Cloud API') }}</span>
                                                <span class="block mt-1 text-[10px] text-ink-500 leading-snug max-w-[130px]">{{ __('On-Premises (retired) — cannot send. Migrate in WhatsApp Manager.') }}</span>
                                            @else
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-wa-mint text-wa-deep"><span
                                                        class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>{{ __('Connected') }}</span>
                                                @if ($ch['engine'] === 'waba')
                                                    <span class="block mt-1">@include('user.devices._inbound_badge', ['wired' => ($wabaInbound[$ch['id']] ?? null)])</span>
                                                @endif
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-0.5 justify-end whitespace-nowrap">
                                            @if ($ch['engine'] === 'waba')
                                                {{-- Icon actions (match the device-row icon style):
                                                     Health · Manage · Disconnect · Remove.
                                                     $ch['id'] is the WaProviderConfig id. --}}
                                                <a href="{{ route('user.devices.waba.health', $ch['id']) }}"
                                                    class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                    title="{{ __('Account health — live Meta diagnostics') }}">
                                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8h3l1.5-4 3 9 1.5-5H14.5" /></svg>
                                                </a>
                                                {{-- Fix inbound = re-apply the webhook override + verify incoming messages route here. --}}
                                                <form method="POST" action="{{ url('/devices/waba/' . $ch['id'] . '/resubscribe') }}"
                                                    class="inline" data-confirm="{{ __('Re-check & fix inbound for this number? No re-login needed.') }}">
                                                    @csrf
                                                    <button type="submit"
                                                        class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                        title="{{ __('Fix inbound — re-subscribe & verify incoming messages') }}">
                                                        <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M13.5 3.5v3h-3M2.5 12.5v-3h3" /><path d="M12.4 6a4.5 4.5 0 0 0-8.2-.8M3.6 10a4.5 4.5 0 0 0 8.2.8" /></svg>
                                                    </button>
                                                </form>
                                                {{-- Register button — HIDDEN.
                                                     POST /{phone_number_id}/register is rejected for SMB numbers:
                                                     Meta answers "(#100) Register endpoint is not available for SMB
                                                     businesses". So for those the button can only ever fail, and it
                                                     surfaced a red "WhatsApp connection could not be completed"
                                                     banner that reads like OUR bug when it is Meta's account state.
                                                     The route + WabaNumberRegistrar are left intact — un-comment
                                                     this block if Meta ever opens /register to SMB numbers.
                                                <form method="POST" action="{{ url('/devices/waba/' . $ch['id'] . '/register') }}"
                                                    class="inline" data-confirm="{{ __('Register this number on the WhatsApp Cloud API? Use this if sending fails with “Account not registered”. If this number is still live on the WhatsApp Business app (coexistence), registering will migrate it off that app.') }}">
                                                    @csrf
                                                    <button type="submit"
                                                        class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                        title="{{ __('Register on Cloud API — fixes “Account not registered” (133010)') }}">
                                                        <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 8.5l3 3 6-7" /></svg>
                                                    </button>
                                                </form>
                                                --}}
                                                <button type="button" data-waba-connect="{{ $embeddedSignupReady ? 'embedded' : 'manual' }}"
                                                    class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                    title="{{ __('Manage / reconnect') }}">
                                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="8" r="1.8"/><path d="M8 1.8v1.6M8 12.6v1.6M14.2 8h-1.6M3.4 8H1.8M12.4 3.6l-1.2 1.2M4.8 11.2l-1.2 1.2M12.4 12.4l-1.2-1.2M4.8 4.8 3.6 3.6"/></svg>
                                                </button>
                                                {{-- Disconnect = wipe credentials, keep the row. --}}
                                                <form method="POST" action="{{ url('/devices/waba/' . $ch['id'] . '/disconnect') }}"
                                                    class="inline" data-confirm="{{ __('Disconnect this WhatsApp number? It stops sending until you re-authorize it.') }}">
                                                    @csrf @method('DELETE')
                                                    <button type="submit"
                                                        class="w-8 h-8 rounded-lg grid place-items-center text-ink-500 hover:bg-accent-coral/10 hover:text-accent-coral transition"
                                                        title="{{ __('Disconnect') }}">
                                                        <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M8 1.5v5.5M4.7 4.3a4.6 4.6 0 1 0 6.6 0"/></svg>
                                                    </button>
                                                </form>
                                                {{-- Remove = permanently delete this WABA number from the workspace. --}}
                                                <form method="POST" action="{{ url('/devices/waba/' . $ch['id'] . '/remove') }}"
                                                    class="inline" data-confirm="{{ __('Remove this WhatsApp number from the workspace? This permanently deletes it — you can re-add it later.') }}">
                                                    @csrf @method('DELETE')
                                                    <button type="submit"
                                                        class="w-8 h-8 rounded-lg grid place-items-center text-accent-coral hover:bg-accent-coral/10 transition"
                                                        title="{{ __('Remove') }}">
                                                        <x-act name="delete" class="w-3.5 h-3.5" />
                                                    </button>
                                                </form>
                                            @elseif ($ch['engine'] === 'twilio')
                                                <button type="button" data-twilio-connect
                                                    class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                    title="{{ __('Manage') }}">
                                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="8" r="1.8"/><path d="M8 1.8v1.6M8 12.6v1.6M14.2 8h-1.6M3.4 8H1.8M12.4 3.6l-1.2 1.2M4.8 11.2l-1.2 1.2M12.4 12.4l-1.2-1.2M4.8 4.8 3.6 3.6"/></svg>
                                                </button>
                                                {{-- Remove = permanently delete this Twilio account from the workspace. --}}
                                                <form method="POST" action="{{ url('/devices/twilio/' . $ch['id'] . '/remove') }}"
                                                    class="inline" data-confirm="{{ __('Remove this Twilio account from the workspace? This permanently deletes it — you can re-add it later.') }}">
                                                    @csrf @method('DELETE')
                                                    <button type="submit"
                                                        class="w-8 h-8 rounded-lg grid place-items-center text-accent-coral hover:bg-accent-coral/10 transition"
                                                        title="{{ __('Remove') }}">
                                                        <x-act name="delete" class="w-3.5 h-3.5" />
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            @endif

                            {{-- Instagram accounts linked from the Instaflow install. Rendered
 whenever this workspace has linked IG accounts (independent of the WA
 engine count) — the account itself lives on Instaflow; this row is its
 mirror. Needs: $instagramAccounts, $instaflowUrl. --}}
                            @foreach (($instagramAccounts ?? collect()) as $ig)
                                @php
                                    $igHandle = '@' . ltrim((string) ($ig->username ?: $ig->name), '@');
                                    $igLive   = ($ig->status ?? 'connected') === 'connected';
                                    // Instagram tokens live 60 days and CANNOT be
                                    // refreshed once lapsed — a silent expiry means
                                    // sends fail with no visible cause. Warn while
                                    // there is still time to act. Null expiry (legacy
                                    // rows, remote Instaflow) shows nothing.
                                    // Whole CALENDAR days, not a fractional diff. floor() on
                                    // a fraction got both edges wrong: a token 8.0 days out
                                    // read as 7 (warned a day early), and one expiring TODAY
                                    // came out -1 and showed nothing at all — the single case
                                    // the warning exists for.
                                    $igExpiresAt = $ig->token_expires_at ?? null;
                                    $igDaysLeft  = $igExpiresAt
                                        ? (int) now()->startOfDay()->diffInDays($igExpiresAt->copy()->startOfDay(), false)
                                        : null;
                                    $igExpiring  = $igDaysLeft !== null && $igDaysLeft >= 0 && $igDaysLeft <= 7;
                                @endphp
                                <div data-channel-row="instagram"
                                    class="min-w-[1160px] grid grid-cols-[40px_minmax(200px,1.4fr)_150px_140px_120px_90px_140px_220px] items-center gap-3 px-4 py-3 border-b border-paper-200 last:border-0 hover:bg-paper-50/60">
                                    <div class="px-1"></div>
                                    <div class="min-w-0 flex items-center gap-2.5">
                                        @if (!empty($ig->avatar))
                                            {{-- Instagram profile-pic URLs are signed and expire (403 "URL signature
                                                 expired"). When that happens, hide the broken image and reveal an
                                                 initials chip instead of a broken-image icon. --}}
                                            <img src="{{ $ig->avatar }}" alt="" referrerpolicy="no-referrer"
                                                onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='grid';}"
                                                class="w-9 h-9 rounded-lg object-cover shrink-0 bg-paper-100">
                                            <span style="display:none"
                                                class="w-9 h-9 rounded-lg place-items-center shrink-0 bg-paper-100 text-ink-700 text-[12px] font-semibold">{{ strtoupper(mb_substr(ltrim((string) ($ig->name ?: $ig->username), '@'), 0, 2)) }}</span>
                                        @else
                                            <span class="w-9 h-9 rounded-lg grid place-items-center shrink-0 bg-paper-100" style="color:#DD2A7B">
                                                <x-brand-icon name="instagram" class="w-5 h-5" />
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="font-semibold text-ink-900 text-[12.5px] truncate">
                                                {{ $ig->name ?: $igHandle }}</div>
                                            <div class="text-[10.5px] text-ink-500 font-mono truncate">{{ __('Instagram') }}</div>
                                        </div>
                                    </div>
                                    <div class="font-mono text-[11.5px] text-ink-700 truncate">{{ $igHandle }}</div>
                                    <div class="text-[12px] text-ink-500 truncate">—</div>
                                    <div class="min-w-0">
                                        <div class="font-mono text-[11.5px] text-ink-500 truncate">
                                            {{ $ig->synced_at ? $ig->synced_at->diffForHumans() : __('live') }}</div>
                                    </div>
                                    <div class="font-mono text-[11.5px] text-ink-500">—</div>
                                    <div>
                                        @if ($igLive)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-wa-mint text-wa-deep"><span
                                                    class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>{{ __('Connected') }}</span>
                                            {{-- Countdown only inside the last week. Earlier than that it is
                                                 noise; later than that the account is already retired above. --}}
                                            @if ($igExpiring)
                                                <div class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-mono bg-accent-amber/15 text-accent-amber"
                                                    title="{{ __('Instagram access tokens last 60 days. This one renews automatically — reconnect only if it lapses.') }}">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-accent-amber"></span>
                                                    {{ $igDaysLeft <= 0 ? __('expires today') : trans_choice('expires in :count day|expires in :count days', $igDaysLeft, ['count' => $igDaysLeft]) }}
                                                </div>
                                            @endif
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-paper-100 text-ink-600"><span
                                                    class="w-1.5 h-1.5 rounded-full bg-paper-300"></span>{{ __('Needs re-auth') }}</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-0.5 justify-end whitespace-nowrap">
                                        @if (!empty($ig->native))
                                            {{-- Native add-on account — actions hit the local /instagram/* routes. --}}
                                            {{-- Health — webhook diagnostics + inbound status + Fix inbound. --}}
                                            <a href="{{ url('/instagram/' . $ig->id . '/health') }}"
                                                class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                title="{{ __('Health & webhook status') }}">
                                                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8h3l1.5-4 3 8 1.5-4h3" /></svg>
                                            </a>
                                            {{-- Refresh — re-pull the account profile from the Graph API. --}}
                                            <form method="POST" action="{{ url('/instagram/' . $ig->id . '/refresh') }}" class="inline">
                                                @csrf
                                                <button type="submit"
                                                    class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                    title="{{ __('Refresh profile') }}">
                                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M13.5 3.5v3h-3M2.5 12.5v-3h3" /><path d="M12.4 6a4.5 4.5 0 0 0-8.2-.8M3.6 10a4.5 4.5 0 0 0 8.2.8" /></svg>
                                                </button>
                                            </form>
                                            {{-- Disconnect — remove the local account. Routes through the
                                                 core unlink so BOTH the native row AND the dashboard mirror
                                                 (workspace_ig_accounts) are cleared — otherwise the account
                                                 kept showing on the dashboard with an empty @handle. --}}
                                            <form method="POST" action="{{ url('/devices/instagram/' . $ig->id . '/unlink') }}"
                                                class="inline" data-confirm="{{ __('Disconnect this Instagram account?') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="w-8 h-8 rounded-lg grid place-items-center text-accent-coral hover:bg-accent-coral/10 transition"
                                                    title="{{ __('Disconnect') }}">
                                                    <x-act name="delete" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                        @else
                                            {{-- Manage — open the account on the Instaflow app (new tab). --}}
                                            @if (!empty($instaflowUrl))
                                                <a href="{{ rtrim($instaflowUrl, '/') . '/instagram' }}" target="_blank" rel="noopener"
                                                    class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                    title="{{ __('Manage on :igbrand', ['igbrand' => ig_brand_name()]) }}">
                                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 3.5H4A1.5 1.5 0 0 0 2.5 5v7A1.5 1.5 0 0 0 4 13.5h7A1.5 1.5 0 0 0 12.5 12V9.5M9 3.5h4v4M13 3.5 7 9.5" /></svg>
                                                </a>
                                            @endif
                                            {{-- Refresh — re-sync the mirror's profile from Instaflow. --}}
                                            <form method="POST" action="{{ url('/devices/instagram/link') }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="instaflow_account_id" value="{{ $ig->instaflow_account_id }}">
                                                <button type="submit"
                                                    class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                    title="{{ __('Refresh profile from :igbrand', ['igbrand' => ig_brand_name()]) }}">
                                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M13.5 3.5v3h-3M2.5 12.5v-3h3" /><path d="M12.4 6a4.5 4.5 0 0 0-8.2-.8M3.6 10a4.5 4.5 0 0 0 8.2.8" /></svg>
                                                </button>
                                            </form>
                                            {{-- Disconnect — drop this workspace's link AND, when it's the last
                                                 account, purge the mirrored inbox so no Instagram data lingers. --}}
                                            <form method="POST" action="{{ url('/devices/instagram/' . $ig->id . '/unlink') }}"
                                                class="inline" data-confirm="{{ __('Disconnect this Instagram account? Its conversations and inbox data will be removed, and Instagram will disappear from your dashboard, inbox, flows, templates and auto-replies until you connect an account again. The account itself stays on :igbrand — you can re-link it later.', ['igbrand' => ig_brand_name()]) }}">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="w-8 h-8 rounded-lg grid place-items-center text-accent-coral hover:bg-accent-coral/10 transition"
                                                    title="{{ __('Unlink') }}">
                                                    <x-act name="delete" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach

                            {{-- Facebook Pages (core channel). Woven into the SAME table as
 rows — exactly like the Instagram accounts above — instead of a separate
 card. Rendered whenever the workspace has connected Pages, independent of the
 WA engine count. Actions hit the local /facebook/* routes. The device cell
 uses the Facebook-blue glyph; the "Mobile number" column shows @username or
 the Page category. Needs: $hasFacebook, $facebookPages. --}}
                            @if (! empty($hasFacebook))
                                @foreach (($facebookPages ?? collect()) as $fp)
                                    @php
                                        $fbLive = $fp->isLive();
                                        $fbSub  = $fp->username
                                            ? '@' . ltrim((string) $fp->username, '@')
                                            : ($fp->category ?: __('Facebook Page'));
                                    @endphp
                                    <div
                                        class="min-w-[1160px] grid grid-cols-[40px_minmax(200px,1.4fr)_150px_140px_120px_90px_140px_220px] items-center gap-3 px-4 py-3 border-b border-paper-200 last:border-0 hover:bg-paper-50/60">
                                        <div class="px-1"></div>
                                        <div class="min-w-0 flex items-center gap-2.5">
                                            @if ($fp->picture_url)
                                                {{-- Page picture URLs are signed and can expire; on error hide the
                                                     broken image and reveal the Facebook glyph chip instead. --}}
                                                <img src="{{ $fp->picture_url }}" alt="" referrerpolicy="no-referrer"
                                                    onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='grid';}"
                                                    class="w-9 h-9 rounded-lg object-cover shrink-0 bg-paper-100">
                                                <span style="display:none;background:#1877F2"
                                                    class="w-9 h-9 rounded-lg place-items-center shrink-0">
                                                    <x-brand-icon name="facebook" class="w-5 h-5 text-white" />
                                                </span>
                                            @else
                                                <span class="w-9 h-9 rounded-lg grid place-items-center shrink-0" style="background:#1877F2">
                                                    <x-brand-icon name="facebook" class="w-5 h-5 text-white" />
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="font-semibold text-ink-900 text-[12.5px] truncate">
                                                    {{ $fp->name ?: $fp->page_id }}</div>
                                                <div class="text-[10.5px] text-ink-500 font-mono truncate">{{ __('Facebook') }}</div>
                                            </div>
                                        </div>
                                        <div class="font-mono text-[11.5px] text-ink-700 truncate">{{ $fbSub }}</div>
                                        <div class="text-[12px] text-ink-500 truncate">—</div>
                                        <div class="min-w-0">
                                            <div class="font-mono text-[11.5px] text-ink-500 truncate">
                                                {{ $fp->fan_count ? number_format($fp->fan_count) . ' ' . __('followers') : __('live') }}</div>
                                        </div>
                                        <div class="font-mono text-[11.5px] text-ink-500">—</div>
                                        <div>
                                            @if ($fbLive)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-wa-mint text-wa-deep"><span
                                                        class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>{{ __('Live') }}</span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-accent-amber/15 text-[#7B5A14] border border-accent-amber/40"><span
                                                        class="w-1.5 h-1.5 rounded-full bg-accent-amber"></span>{{ __('Reconnect') }}</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-0.5 justify-end whitespace-nowrap">
                                            {{-- Reconnect — only when the Page token has expired / disconnected. --}}
                                            @unless ($fbLive)
                                                <a href="{{ route('facebook.connect') }}"
                                                    class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                    title="{{ __('Reconnect') }}">
                                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M13.5 3.5v3h-3M2.5 12.5v-3h3" /><path d="M12.4 6a4.5 4.5 0 0 0-8.2-.8M3.6 10a4.5 4.5 0 0 0 8.2.8" /></svg>
                                                </a>
                                            @endunless
                                            {{-- Check integration — asks Meta whether this Page is subscribed to the
                                                 `messages` webhook field (the usual reason DMs never arrive). Read-only. --}}
                                            <form method="POST" action="{{ route('facebook.check', $fp->id) }}" class="inline">
                                                @csrf
                                                <button type="submit"
                                                    class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                    title="{{ __('Check integration — webhook & messages subscription') }}">
                                                    <x-lucide name="activity" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                            {{-- Re-subscribe — re-apply the Page webhook fields (adds `messages`). --}}
                                            <form method="POST" action="{{ route('facebook.resubscribe', $fp->id) }}" class="inline">
                                                @csrf
                                                <button type="submit"
                                                    class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                    title="{{ __('Re-subscribe webhooks') }}">
                                                    <x-lucide name="webhook" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                            {{-- Refresh — re-pull the Page profile from the Graph API. --}}
                                            <form method="POST" action="{{ route('facebook.refresh', $fp->id) }}" class="inline">
                                                @csrf
                                                <button type="submit"
                                                    class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                    title="{{ __('Refresh profile') }}">
                                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M13.5 3.5v3h-3M2.5 12.5v-3h3" /><path d="M12.4 6a4.5 4.5 0 0 0-8.2-.8M3.6 10a4.5 4.5 0 0 0 8.2.8" /></svg>
                                                </button>
                                            </form>
                                            {{-- Remove — disconnect this Page (its inbox threads stay). --}}
                                            <form method="POST" action="{{ route('facebook.disconnect', $fp->id) }}"
                                                class="inline" data-confirm="{{ __('Disconnect this Facebook Page? Its inbox threads stay, but sending stops until you reconnect.') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="w-8 h-8 rounded-lg grid place-items-center text-accent-coral hover:bg-accent-coral/10 transition"
                                                    title="{{ __('Remove') }}">
                                                    <x-act name="delete" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            @endif

                            {{-- SMS numbers (Twilio / MSG91) — same table, own rows, like
 Facebook/Instagram/TikTok. Actions go to /sms. Needs: $smsSenders. --}}
                            @foreach (($smsSenders ?? collect()) as $sm)
                                @php
                                    $smMeta = is_array($sm->meta_json) ? $sm->meta_json : [];
                                    $smProv = strtolower($smMeta['sms_provider'] ?? 'twilio');
                                    $smLive = $sm->status === \App\Models\WaProviderConfig::STATUS_CONNECTED;
                                @endphp
                                <div
                                    class="min-w-[1160px] grid grid-cols-[40px_minmax(200px,1.4fr)_150px_140px_120px_90px_140px_220px] items-center gap-3 px-4 py-3 border-b border-paper-200 last:border-0 hover:bg-paper-50/60">
                                    <div class="px-1"></div>
                                    <div class="min-w-0 flex items-center gap-2.5">
                                        <span class="w-9 h-9 rounded-lg grid place-items-center shrink-0 bg-wa-deep text-paper-0">
                                            <x-lucide name="message-square-text" class="w-5 h-5" />
                                        </span>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-ink-900 text-[12.5px] truncate">{{ $sm->display_label ?: $sm->phone_number }}</div>
                                            <div class="text-[10.5px] text-ink-500 font-mono truncate">{{ $smProv === 'msg91' ? 'SMS · MSG91' : 'SMS · Twilio' }}</div>
                                        </div>
                                    </div>
                                    <div class="font-mono text-[11.5px] text-ink-700 truncate">{{ $sm->phone_number }}</div>
                                    <div class="text-[12px] text-ink-500 truncate">—</div>
                                    <div class="min-w-0"><div class="font-mono text-[11.5px] text-ink-500 truncate">{{ __('live') }}</div></div>
                                    <div class="font-mono text-[11.5px] text-ink-500">—</div>
                                    <div>
                                        @if ($smLive)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-wa-mint text-wa-deep"><span class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>{{ __('Connected') }}</span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-paper-100 text-ink-600"><span class="w-1.5 h-1.5 rounded-full bg-paper-300"></span>{{ __('Inactive') }}</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-0.5 justify-end whitespace-nowrap">
                                        <a href="{{ url('/sms') }}" class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition" title="{{ __('Manage SMS') }}">
                                            <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M2 4.5h12v7H8l-3 2.5V11.5H2z" /></svg>
                                        </a>
                                        <form method="POST" action="{{ url('/sms/' . $sm->id) }}" class="inline" data-confirm="{{ __('Remove this SMS number?') }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="w-8 h-8 rounded-lg grid place-items-center hover:bg-accent-coral/10 text-accent-coral transition" title="{{ __('Remove') }}">
                                                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 4h10M6.5 4V2.5h3V4M5 4l.5 9h5l.5-9" /></svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach

                            {{-- Linked email mailboxes (via the connected MailTrixy install).
 Same table, own rows, like SMS/Facebook/Instagram/TikTok — the mailbox lives on
 MailTrixy and this is the workspace's mirror row, so "Refresh" re-pulls its
 details and "Unlink" only drops the mirror (the mailbox itself is untouched).
 Needs: $emailAccounts (computed in index.blade.php). --}}
                            @foreach (($emailAccounts ?? collect()) as $ea)
                                @php
                                    $eaLive  = strtolower((string) $ea->status) === 'connected';
                                    $eaProv  = strtolower((string) $ea->provider);
                                    $eaLabel = $eaProv === '' ? __('Email') : __('Email') . ' · ' . ucfirst($eaProv);
                                @endphp
                                <div
                                    class="min-w-[1160px] grid grid-cols-[40px_minmax(200px,1.4fr)_150px_140px_120px_90px_140px_220px] items-center gap-3 px-4 py-3 border-b border-paper-200 last:border-0 hover:bg-paper-50/60">
                                    <div class="px-1"></div>
                                    <div class="min-w-0 flex items-center gap-2.5">
                                        <span class="w-9 h-9 rounded-lg grid place-items-center shrink-0 bg-wa-deep text-paper-0">
                                            <x-lucide name="mail" class="w-5 h-5" />
                                        </span>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-ink-900 text-[12.5px] truncate">{{ $ea->name ?: $ea->email }}</div>
                                            <div class="text-[10.5px] text-ink-500 font-mono truncate">{{ $eaLabel }}</div>
                                        </div>
                                    </div>
                                    <div class="font-mono text-[11.5px] text-ink-700 truncate" title="{{ $ea->email }}">{{ $ea->email }}</div>
                                    <div class="text-[12px] text-ink-500 truncate">—</div>
                                    <div class="min-w-0"><div class="font-mono text-[11.5px] text-ink-500 truncate">{{ $ea->synced_at ? $ea->synced_at->diffForHumans() : __('live') }}</div></div>
                                    <div class="font-mono text-[11.5px] text-ink-500">—</div>
                                    <div>
                                        @if ($eaLive)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-wa-mint text-wa-deep"><span class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>{{ __('Connected') }}</span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-paper-100 text-ink-600"><span class="w-1.5 h-1.5 rounded-full bg-paper-300"></span>{{ __('Inactive') }}</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-0.5 justify-end whitespace-nowrap">
                                        {{-- Sync pulls this mailbox's mail from the email server. The
                                             live push only announces NEW messages and gives up after 8s
                                             with no retry, so this is how history arrives and how a
                                             dropped message is recovered. Safe to press twice — import
                                             dedupes on the remote message id. --}}
                                        <form method="POST" action="{{ url('/devices/email/' . $ea->id . '/sync') }}" class="inline">
                                            @csrf
                                            <button type="submit" class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                title="{{ __('Sync — fetch mail for this account') }}">
                                                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M13.5 8a5.5 5.5 0 1 1-1.6-3.9" /><path d="M13.5 2.5V5H11" /></svg>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ url('/devices/email/' . $ea->id . '/unlink') }}" class="inline"
                                            data-confirm="{{ __('Unlink this email account from the workspace? Its messages stop arriving here. The mailbox itself is not deleted.') }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="w-8 h-8 rounded-lg grid place-items-center hover:bg-accent-coral/10 text-accent-coral transition" title="{{ __('Unlink') }}">
                                                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 4h10M6.5 4V2.5h3V4M5 4l.5 9h5l.5-9" /></svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach

                            {{-- Native email mailboxes (own IMAP/SMTP — email_accounts).
 Own rows in the same table. Check / pause / remove happen in the connect modal,
 opened by Manage (data-email-connect-open). Needs: $nativeEmailAccounts. --}}
                            @foreach (($nativeEmailAccounts ?? collect()) as $nea)
                                @php
                                    $neaStatus = ! $nea->active ? 'paused' : (trim((string) $nea->last_error) !== '' ? 'error' : 'connected');
                                    $neaProv   = strtolower((string) $nea->provider);
                                    $neaLabel  = __('Email') . ($neaProv && $neaProv !== 'other' ? ' · ' . ucfirst($neaProv) : ' · IMAP');
                                @endphp
                                <div class="min-w-[1160px] grid grid-cols-[40px_minmax(200px,1.4fr)_150px_140px_120px_90px_140px_220px] items-center gap-3 px-4 py-3 border-b border-paper-200 last:border-0 hover:bg-paper-50/60">
                                    <div class="px-1"></div>
                                    <div class="min-w-0 flex items-center gap-2.5">
                                        <span class="w-9 h-9 rounded-lg grid place-items-center shrink-0 bg-wa-deep text-paper-0"><x-lucide name="mail" class="w-5 h-5" /></span>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-ink-900 text-[12.5px] truncate">{{ $nea->display_name ?: $nea->email_address }}</div>
                                            <div class="text-[10.5px] text-ink-500 font-mono truncate">{{ $neaLabel }}</div>
                                        </div>
                                    </div>
                                    <div class="font-mono text-[11.5px] text-ink-700 truncate" title="{{ $nea->email_address }}">{{ $nea->email_address }}</div>
                                    <div class="text-[12px] text-ink-500 truncate">—</div>
                                    <div class="min-w-0"><div class="font-mono text-[11.5px] text-ink-500 truncate">{{ $nea->last_inbound_at ? $nea->last_inbound_at->diffForHumans() : __('—') }}</div></div>
                                    <div class="font-mono text-[11.5px] text-ink-500">—</div>
                                    <div>
                                        @if ($neaStatus === 'connected')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-wa-mint text-wa-deep"><span class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>{{ __('Connected') }}</span>
                                        @elseif ($neaStatus === 'error')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-accent-coral/10 text-accent-coral" title="{{ $nea->last_error }}"><span class="w-1.5 h-1.5 rounded-full bg-accent-coral"></span>{{ __('Error') }}</span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-paper-100 text-ink-600"><span class="w-1.5 h-1.5 rounded-full bg-paper-300"></span>{{ __('Paused') }}</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-0.5 justify-end whitespace-nowrap">
                                        <button type="button" data-email-connect-open class="px-3 h-8 rounded-lg border border-paper-200 hover:bg-paper-50 text-[11.5px] font-semibold text-ink-700 transition" title="{{ __('Manage mailbox') }}">{{ __('Manage') }}</button>
                                    </div>
                                </div>
                            @endforeach

                            {{-- TikTok accounts (core channel). Woven into the SAME table as
 rows — exactly like Facebook/Instagram — when the workspace has connected
 accounts. Actions hit the local /tiktok/* routes. Needs: $hasTiktok, $tiktokAccounts. --}}
                            @if (! empty($hasTiktok))
                                @foreach (($tiktokAccounts ?? collect()) as $ta)
                                    @php
                                        $ttLive = $ta->isLive();
                                        $ttSub  = $ta->username ? '@' . ltrim((string) $ta->username, '@') : __('TikTok account');
                                    @endphp
                                    <div
                                        class="min-w-[1160px] grid grid-cols-[40px_minmax(200px,1.4fr)_150px_140px_120px_90px_140px_220px] items-center gap-3 px-4 py-3 border-b border-paper-200 last:border-0 hover:bg-paper-50/60">
                                        <div class="px-1"></div>
                                        <div class="min-w-0 flex items-center gap-2.5">
                                            @if ($ta->avatar_url)
                                                <img src="{{ $ta->avatar_url }}" alt="" referrerpolicy="no-referrer"
                                                    onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='grid';}"
                                                    class="w-9 h-9 rounded-lg object-cover shrink-0 bg-paper-100">
                                                <span style="display:none;background:#010101"
                                                    class="w-9 h-9 rounded-lg place-items-center shrink-0">
                                                    <x-brand-icon name="tiktok" class="w-5 h-5 text-white" />
                                                </span>
                                            @else
                                                <span class="w-9 h-9 rounded-lg grid place-items-center shrink-0" style="background:#010101">
                                                    <x-brand-icon name="tiktok" class="w-5 h-5 text-white" />
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="font-semibold text-ink-900 text-[12.5px] truncate">
                                                    {{ $ta->display_name ?: $ttSub }}</div>
                                                <div class="text-[10.5px] text-ink-500 font-mono truncate">{{ __('TikTok') }}</div>
                                            </div>
                                        </div>
                                        <div class="font-mono text-[11.5px] text-ink-700 truncate">{{ $ttSub }}</div>
                                        <div class="text-[12px] text-ink-500 truncate">—</div>
                                        <div class="min-w-0">
                                            <div class="font-mono text-[11.5px] text-ink-500 truncate">
                                                {{ $ta->follower_count ? number_format($ta->follower_count) . ' ' . __('followers') : __('live') }}</div>
                                        </div>
                                        <div class="font-mono text-[11.5px] text-ink-500">—</div>
                                        <div>
                                            @if ($ttLive)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-wa-mint text-wa-deep"><span
                                                        class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>{{ __('Live') }}</span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-accent-amber/15 text-[#7B5A14] border border-accent-amber/40"><span
                                                        class="w-1.5 h-1.5 rounded-full bg-accent-amber"></span>{{ __('Reconnect') }}</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-0.5 justify-end whitespace-nowrap">
                                            <a href="{{ url('/tiktok/accounts') }}"
                                                class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                title="{{ __('Manage TikTok') }}">
                                                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 3.5H4A1.5 1.5 0 0 0 2.5 5v7A1.5 1.5 0 0 0 4 13.5h7A1.5 1.5 0 0 0 12.5 12V9.5M9 3.5h4v4M13 3.5 7 9.5" /></svg>
                                            </a>
                                            @unless ($ttLive)
                                                <a href="{{ route('user.tiktok.connect') }}"
                                                    class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                    title="{{ __('Reconnect') }}">
                                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M13.5 3.5v3h-3M2.5 12.5v-3h3" /><path d="M12.4 6a4.5 4.5 0 0 0-8.2-.8M3.6 10a4.5 4.5 0 0 0 8.2.8" /></svg>
                                                </a>
                                            @endunless
                                            <form method="POST" action="{{ route('user.tiktok.refresh', $ta->id) }}" class="inline">
                                                @csrf
                                                <button type="submit"
                                                    class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                    title="{{ __('Refresh profile') }}">
                                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M13.5 3.5v3h-3M2.5 12.5v-3h3" /><path d="M12.4 6a4.5 4.5 0 0 0-8.2-.8M3.6 10a4.5 4.5 0 0 0 8.2.8" /></svg>
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('user.tiktok.disconnect', $ta->id) }}"
                                                class="inline" data-confirm="{{ __('Disconnect this TikTok account? Its inbox threads stay, but sending stops until you reconnect.') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="w-8 h-8 rounded-lg grid place-items-center text-accent-coral hover:bg-accent-coral/10 transition"
                                                    title="{{ __('Disconnect') }}">
                                                    <x-act name="delete" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            @endif

                            {{-- Threads (Meta) accounts (core channel). Woven into the SAME table as
 rows — exactly like TikTok/Facebook/Instagram — when the workspace has connected
 accounts. Actions hit the /threads routes. Needs: $hasThreads, $threadsAccounts. --}}
                            @if (! empty($hasThreads))
                                @foreach (($threadsAccounts ?? collect()) as $tha)
                                    @php
                                        $thLive   = method_exists($tha, 'isLive') ? $tha->isLive() : (($tha->status ?? '') === 'connected');
                                        $thHandle = $tha->username ? '@' . ltrim((string) $tha->username, '@') : __('Threads account');
                                        $thIcon   = 'M12.19 2c5.52 0 9.3 3.6 9.55 9.02.01.26.01.52.01.98s0 .72-.01.98C21.49 18.4 17.71 22 12.19 22h-.01C6.6 22 2.75 18.3 2.5 12.76 2.49 12.5 2.49 12.25 2.49 12s0-.26.01-.52C2.75 5.6 6.6 2 12.18 2h.01Zm.02 3.45h-.03c-1.9 0-3.49.8-4.47 2.26l1.37.95c.73-1.09 1.88-1.32 2.72-1.32h.03c1.05.01 1.84.3 2.36.89.37.42.62 1.01.75 1.75a13.7 13.7 0 0 0-3.02-.14c-1.46.08-2.7.53-3.58 1.29-.93.8-1.4 1.9-1.33 3.08.07 1.23.69 2.28 1.75 2.97.9.58 2.06.86 3.26.8 1.59-.09 2.84-.69 3.73-1.79.66-.83 1.09-1.92 1.28-3.27.76.45 1.32 1.04 1.63 1.75.53 1.2.56 3.18-1.09 4.8-1.44 1.41-3.17 2.02-5.8 2.04-2.9-.02-5.1-.93-6.54-2.72C4.31 17.5 3.62 15.08 3.6 12c.03-3.09.72-5.5 2.06-7.16 1.43-1.78 3.63-2.7 6.54-2.72h.01Zm.46 6.86-.4-.01c-1.37 0-2.3.63-2.3 1.57 0 .62.5 1.3 1.72 1.3h.07c1.3-.07 2.2-.95 2.33-2.66a6.2 6.2 0 0 0-1.42-.19Z';
                                    @endphp
                                    <div data-channel-row="threads"
                                        class="min-w-[1160px] grid grid-cols-[40px_minmax(200px,1.4fr)_150px_140px_120px_90px_140px_220px] items-center gap-3 px-4 py-3 border-b border-paper-200 last:border-0 hover:bg-paper-50/60">
                                        <div class="px-1"></div>
                                        <div class="min-w-0 flex items-center gap-2.5">
                                            @if ($tha->profile_pic_url)
                                                <img src="{{ $tha->profile_pic_url }}" alt="" referrerpolicy="no-referrer"
                                                    onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='grid';}"
                                                    class="w-9 h-9 rounded-lg object-cover shrink-0 bg-paper-100">
                                                <span style="display:none;background:#000000"
                                                    class="w-9 h-9 rounded-lg place-items-center shrink-0">
                                                    <x-brand-icon name="threads" class="w-5 h-5 text-white" />
                                                </span>
                                            @else
                                                <span class="w-9 h-9 rounded-lg grid place-items-center shrink-0" style="background:#000000">
                                                    <x-brand-icon name="threads" class="w-5 h-5 text-white" />
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="font-semibold text-ink-900 text-[12.5px] truncate">
                                                    {{ $tha->name ?: $thHandle }}</div>
                                                <div class="text-[10.5px] text-ink-500 font-mono truncate">{{ __('Threads') }}</div>
                                            </div>
                                        </div>
                                        <div class="font-mono text-[11.5px] text-ink-700 truncate">{{ $thHandle }}</div>
                                        <div class="text-[12px] text-ink-500 truncate">—</div>
                                        <div class="min-w-0">
                                            <div class="font-mono text-[11.5px] text-ink-500 truncate">{{ __('live') }}</div>
                                        </div>
                                        <div class="font-mono text-[11.5px] text-ink-500">—</div>
                                        <div>
                                            @if ($thLive)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-wa-mint text-wa-deep"><span
                                                        class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>{{ __('Connected') }}</span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-accent-amber/15 text-[#7B5A14] border border-accent-amber/40"><span
                                                        class="w-1.5 h-1.5 rounded-full bg-accent-amber"></span>{{ __('Reconnect') }}</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-0.5 justify-end whitespace-nowrap">
                                            <a href="{{ url('/threads') }}"
                                                class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                title="{{ __('Manage Threads') }}">
                                                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 3.5H4A1.5 1.5 0 0 0 2.5 5v7A1.5 1.5 0 0 0 4 13.5h7A1.5 1.5 0 0 0 12.5 12V9.5M9 3.5h4v4M13 3.5 7 9.5" /></svg>
                                            </a>
                                            @unless ($thLive)
                                                <a href="{{ url('/threads/connect') }}"
                                                    class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition"
                                                    title="{{ __('Reconnect') }}">
                                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M13.5 3.5v3h-3M2.5 12.5v-3h3" /><path d="M12.4 6a4.5 4.5 0 0 0-8.2-.8M3.6 10a4.5 4.5 0 0 0 8.2.8" /></svg>
                                                </a>
                                            @endunless
                                            <form method="POST" action="{{ url('/threads/' . $tha->id) }}"
                                                class="inline" data-confirm="{{ __('Disconnect this Threads account? Its inbox threads stay, but sending stops until you reconnect.') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="w-8 h-8 rounded-lg grid place-items-center text-accent-coral hover:bg-accent-coral/10 transition"
                                                    title="{{ __('Disconnect') }}">
                                                    <x-act name="delete" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            @endif

                            {{-- LinkedIn accounts (core publishing channel). Same rows as Threads.
 Actions hit the /linkedin routes. Needs: $hasLinkedin, $linkedinAccounts. --}}
                            @if (! empty($hasLinkedin))
                                @foreach (($linkedinAccounts ?? collect()) as $lia)
                                    @php
                                        $liLive  = method_exists($lia, 'isLive') ? $lia->isLive() : (($lia->status ?? '') === 'connected');
                                        $liLabel = method_exists($lia, 'label') ? $lia->label() : ($lia->name ?: 'LinkedIn');
                                        $liKind  = ($lia->type ?? 'person') === 'organization' ? __('Company Page') : __('Profile');
                                    @endphp
                                    <div data-channel-row="linkedin"
                                        class="min-w-[1160px] grid grid-cols-[40px_minmax(200px,1.4fr)_150px_140px_120px_90px_140px_220px] items-center gap-3 px-4 py-3 border-b border-paper-200 last:border-0 hover:bg-paper-50/60">
                                        <div class="px-1"></div>
                                        <div class="min-w-0 flex items-center gap-2.5">
                                            @if ($lia->profile_pic_url)
                                                <img src="{{ $lia->profile_pic_url }}" alt="" referrerpolicy="no-referrer"
                                                    onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='grid';}"
                                                    class="w-9 h-9 rounded-lg object-cover shrink-0 bg-paper-100">
                                                <span style="display:none;background:#0A66C2" class="w-9 h-9 rounded-lg place-items-center shrink-0">
                                                    <x-brand-icon name="linkedin" class="w-5 h-5 text-white" />
                                                </span>
                                            @else
                                                <span class="w-9 h-9 rounded-lg grid place-items-center shrink-0" style="background:#0A66C2">
                                                    <x-brand-icon name="linkedin" class="w-5 h-5 text-white" />
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="font-semibold text-ink-900 text-[12.5px] truncate">{{ $liLabel }}</div>
                                                <div class="text-[10.5px] text-ink-500 font-mono truncate">{{ __('LinkedIn') }}</div>
                                            </div>
                                        </div>
                                        <div class="font-mono text-[11.5px] text-ink-700 truncate">{{ $liKind }}</div>
                                        <div class="text-[12px] text-ink-500 truncate">—</div>
                                        <div class="min-w-0"><div class="font-mono text-[11.5px] text-ink-500 truncate">{{ __('publishing') }}</div></div>
                                        <div class="font-mono text-[11.5px] text-ink-500">—</div>
                                        <div>
                                            @if ($liLive)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-wa-mint text-wa-deep"><span class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>{{ __('Connected') }}</span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-accent-amber/15 text-[#7B5A14] border border-accent-amber/40"><span class="w-1.5 h-1.5 rounded-full bg-accent-amber"></span>{{ __('Reconnect') }}</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-0.5 justify-end whitespace-nowrap">
                                            <a href="{{ url('/linkedin/posts') }}" class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition" title="{{ __('Manage LinkedIn') }}">
                                                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 3.5H4A1.5 1.5 0 0 0 2.5 5v7A1.5 1.5 0 0 0 4 13.5h7A1.5 1.5 0 0 0 12.5 12V9.5M9 3.5h4v4M13 3.5 7 9.5" /></svg>
                                            </a>
                                            @unless ($liLive)
                                                <a href="{{ url('/linkedin/connect') }}" class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition" title="{{ __('Reconnect') }}">
                                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M13.5 3.5v3h-3M2.5 12.5v-3h3" /><path d="M12.4 6a4.5 4.5 0 0 0-8.2-.8M3.6 10a4.5 4.5 0 0 0 8.2.8" /></svg>
                                                </a>
                                            @endunless
                                            <form method="POST" action="{{ url('/linkedin/' . $lia->id) }}" class="inline" data-confirm="{{ __('Disconnect this LinkedIn account? Scheduled posts stop until you reconnect.') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="w-8 h-8 rounded-lg grid place-items-center text-accent-coral hover:bg-accent-coral/10 transition" title="{{ __('Disconnect') }}">
                                                    <x-act name="delete" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            @endif

                            {{-- X (Twitter) accounts (core publishing channel). Needs: $hasX, $xAccounts. --}}
                            @if (! empty($hasX))
                                @foreach (($xAccounts ?? collect()) as $xa)
                                    @php
                                        $xLive   = method_exists($xa, 'isLive') ? $xa->isLive() : (($xa->status ?? '') === 'connected');
                                        $xHandle = $xa->username ? '@' . ltrim((string) $xa->username, '@') : __('X account');
                                    @endphp
                                    <div data-channel-row="x"
                                        class="min-w-[1160px] grid grid-cols-[40px_minmax(200px,1.4fr)_150px_140px_120px_90px_140px_220px] items-center gap-3 px-4 py-3 border-b border-paper-200 last:border-0 hover:bg-paper-50/60">
                                        <div class="px-1"></div>
                                        <div class="min-w-0 flex items-center gap-2.5">
                                            @if ($xa->profile_image_url)
                                                <img src="{{ $xa->profile_image_url }}" alt="" referrerpolicy="no-referrer"
                                                    onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='grid';}"
                                                    class="w-9 h-9 rounded-lg object-cover shrink-0 bg-paper-100">
                                                <span style="display:none;background:#000000" class="w-9 h-9 rounded-lg place-items-center shrink-0">
                                                    <x-brand-icon name="x" class="w-5 h-5 text-white" />
                                                </span>
                                            @else
                                                <span class="w-9 h-9 rounded-lg grid place-items-center shrink-0" style="background:#000000">
                                                    <x-brand-icon name="x" class="w-5 h-5 text-white" />
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="font-semibold text-ink-900 text-[12.5px] truncate">{{ $xa->name ?: $xHandle }}</div>
                                                <div class="text-[10.5px] text-ink-500 font-mono truncate">{{ __('X (Twitter)') }}</div>
                                            </div>
                                        </div>
                                        <div class="font-mono text-[11.5px] text-ink-700 truncate">{{ $xHandle }}</div>
                                        <div class="text-[12px] text-ink-500 truncate">—</div>
                                        <div class="min-w-0"><div class="font-mono text-[11.5px] text-ink-500 truncate">{{ __('publishing') }}</div></div>
                                        <div class="font-mono text-[11.5px] text-ink-500">—</div>
                                        <div>
                                            @if ($xLive)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-wa-mint text-wa-deep"><span class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>{{ __('Connected') }}</span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono bg-accent-amber/15 text-[#7B5A14] border border-accent-amber/40"><span class="w-1.5 h-1.5 rounded-full bg-accent-amber"></span>{{ __('Reconnect') }}</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-0.5 justify-end whitespace-nowrap">
                                            <a href="{{ url('/x/posts') }}" class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition" title="{{ __('Manage X') }}">
                                                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 3.5H4A1.5 1.5 0 0 0 2.5 5v7A1.5 1.5 0 0 0 4 13.5h7A1.5 1.5 0 0 0 12.5 12V9.5M9 3.5h4v4M13 3.5 7 9.5" /></svg>
                                            </a>
                                            @unless ($xLive)
                                                <a href="{{ url('/x/connect') }}" class="w-8 h-8 rounded-lg grid place-items-center hover:bg-paper-100 text-ink-500 transition" title="{{ __('Reconnect') }}">
                                                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M13.5 3.5v3h-3M2.5 12.5v-3h3" /><path d="M12.4 6a4.5 4.5 0 0 0-8.2-.8M3.6 10a4.5 4.5 0 0 0 8.2.8" /></svg>
                                                </a>
                                            @endunless
                                            <form method="POST" action="{{ url('/x/' . $xa->id) }}" class="inline" data-confirm="{{ __('Disconnect this X account? Scheduled posts stop until you reconnect.') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="w-8 h-8 rounded-lg grid place-items-center text-accent-coral hover:bg-accent-coral/10 transition" title="{{ __('Disconnect') }}">
                                                    <x-act name="delete" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            @endif
