<x-layouts.user :title="__('X Posts')" nav-key="x-posts" page="user-x-posts">

    @php
        $connected = ! $accounts->isEmpty();
        $needsReconnect = $connected ? $accounts->first(fn ($a) => in_array($a->status, ['expiring', 'expired'], true)) : null;
        $pillMap = [
            'scheduled'  => ['bg-[#13478A]/10',   'text-[#13478A]',  'border-[#13478A]/30',  'bg-[#13478A]'],
            'processing' => ['bg-accent-amber/10', 'text-[#7B5A14]',  'border-accent-amber/30', 'bg-accent-amber'],
            'published'  => ['bg-wa-green/10',      'text-wa-deep',    'border-wa-green/30',    'bg-wa-green'],
            'failed'     => ['bg-accent-coral/10',  'text-[#A1431F]',  'border-accent-coral/30', 'bg-accent-coral'],
        ];
        $cPub  = $posts->where('status', 'published')->count();
        $cSch  = $posts->whereIn('status', ['scheduled', 'processing'])->count();
        $cFail = $posts->where('status', 'failed')->count();
        $tabs = [
            ['key' => 'all',       'label' => __('All'),       'count' => $posts->count()],
            ['key' => 'published', 'label' => __('Published'),  'count' => $cPub],
            ['key' => 'scheduled', 'label' => __('Scheduled'),  'count' => $cSch],
            ['key' => 'failed',    'label' => __('Failed'),     'count' => $cFail],
        ];
    @endphp

    <div class="max-w-none mx-auto px-4 sm:px-6 lg:px-7 py-7" data-social-list>

        {{-- Flash --}}
        @if (session('status'))
            <div class="mb-4 rounded-2xl border border-wa-green/40 bg-wa-bubble px-4 py-3 text-[12.5px] text-wa-deep flex items-center gap-2">
                <svg viewBox="0 0 16 16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="8" cy="8" r="6"/><path d="M5.5 8.5l1.8 1.8L10.5 6.5"/></svg>{{ session('status') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded-2xl border border-accent-coral/40 bg-accent-coral/10 px-4 py-3 text-[12.5px] text-[#A1431F] flex items-center gap-2">
                <svg viewBox="0 0 16 16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="8" cy="8" r="6"/><path d="M8 5v4M8 11h.01"/></svg>{{ session('error') }}
            </div>
        @endif

        {{-- ===== Header ===== --}}
        <div class="mb-4 flex items-end justify-between gap-4 flex-wrap">
            <div class="min-w-0">
                <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-ink-500 mb-2">{{ __('X / Publishing') }}</div>
                <h1 class="font-serif font-normal tracking-[-0.01em] text-[30px] sm:text-[36px] lg:text-[44px] leading-[1.0]">
                    {{ __('Publish to') }} <span class="italic text-wa-deep">X</span>.</h1>
                <p class="text-[13px] text-ink-600 mt-2 max-w-2xl">
                    {{ __('Compose, schedule and track posts to X — right from your social calendar. X uses its own pay-per-use API, so you connect your own X developer keys.') }}</p>
            </div>
            @if ($connected)
                <div class="flex flex-wrap items-center justify-end gap-2 pb-1">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-wa-mint text-wa-deep border border-wa-green/40 font-mono"><span class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>{{ $accounts->count() }} {{ __('connected') }}</span>
                    @if (\App\Services\PlanLimitGuard::hasFeature(auth()->user()?->currentWorkspace, 'x_insights'))
                        <a href="{{ route('user.x.insights') }}" class="px-4 py-2 rounded-full border border-paper-200 hover:border-wa-deep bg-paper-0 text-ink-800 text-[12px] font-semibold whitespace-nowrap">{{ __('Insights') }}</a>
                    @endif
                    @if (\App\Services\PlanLimitGuard::hasFeature(auth()->user()?->currentWorkspace, 'x_replies'))
                        <a href="{{ route('user.x.replies') }}" class="px-4 py-2 rounded-full border border-paper-200 hover:border-wa-deep bg-paper-0 text-ink-800 text-[12px] font-semibold whitespace-nowrap">{{ __('Reply automation') }}</a>
                    @endif
                    <a href="{{ route('user.x.connect') }}" class="px-4 py-2 rounded-full border border-paper-200 hover:border-wa-deep bg-paper-0 text-ink-800 text-[12px] font-semibold flex items-center gap-2 whitespace-nowrap">
                        <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 3v10M3 8h10"/></svg>{{ __('Add account') }}
                    </a>
                    <a href="{{ route('user.x.posts.create') }}" class="px-4 py-2 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12px] font-semibold flex items-center gap-2 whitespace-nowrap">
                        <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3v10M3 8h10"/></svg>{{ __('New post') }}
                    </a>
                </div>
            @endif
        </div>

        @php
            $ws = auth()->user()?->currentWorkspace;
            $ownX = $ws?->ownXApp();
            $xClientId = $ws?->x_client_id;
            $xSecretSet = ! empty($ws?->x_client_secret);
            $xRedirect = url('/x/callback');
            $xManual = (bool) \App\Models\SystemSetting::get('x_allow_manual_app', false);
        @endphp
        {{-- ===== Use your own app keys — shown when the admin allows it (or keys already set) ===== --}}
        @if ($xManual || $ownX)
        <details class="mb-4 bg-white border border-paper-200 rounded-[14px] shadow-card" @if(! $ownX) open @endif>
            <summary class="px-5 py-3.5 cursor-pointer list-none flex items-center justify-between gap-3">
                <span class="flex items-center gap-2 text-[13px] font-semibold text-ink-900">
                    <svg viewBox="0 0 16 16" class="w-4 h-4 text-wa-deep" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M10.5 6.5a3 3 0 1 0-3 3M7.5 9.5 11 13l1.5-.3.3-1.5-3.3-3.3"/></svg>
                    {{ __('Connect with your own X app keys') }}
                </span>
                <span class="text-[11px] font-mono {{ $ownX ? 'text-wa-deep' : 'text-[#7B5A14]' }}">{{ $ownX ? __('Using your app') : __('Required for X') }}</span>
            </summary>
            <div class="px-5 pb-5 border-t border-paper-200 pt-4">
                <p class="text-[12px] text-ink-500 mb-3 max-w-2xl leading-relaxed">{{ __('X uses a pay-per-use API, so you connect your OWN X developer app and X bills your account directly. Paste your OAuth 2.0 Client ID + Secret below, then Connect.') }}</p>
                <form method="POST" action="{{ route('user.x.keys') }}" class="space-y-3" autocomplete="off">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-3">
                        <label class="block">
                            <span class="text-[12px] font-semibold text-ink-700 inline-flex items-center gap-1">
                                {{ __('Client ID') }} <span class="text-ink-400 font-normal">{{ __('(OAuth 2.0)') }}</span>
                                <x-info-hint align="left" title="{{ __('How to get your X keys') }}">
                                    <span class="block mb-1">1. {{ __('Open') }} <a href="https://developer.x.com" target="_blank" rel="noopener" class="underline text-wa-mint">developer.x.com</a> → {{ __('create a Project + App') }} ({{ __('pay-per-use') }}).</span>
                                    <span class="block mb-1">2. "User authentication settings": {{ __('type') }} Web App, {{ __('permissions') }} Read and write; {{ __('add the callback URL shown below') }}.</span>
                                    <span class="block mb-1">3. "Keys and tokens": {{ __('copy the') }} OAuth 2.0 Client ID + Client Secret {{ __('here') }}.</span>
                                    <span class="block">{{ __('Scopes') }}: tweet.read, tweet.write, users.read, media.write, offline.access.</span>
                                </x-info-hint>
                            </span>
                            <input type="text" name="x_client_id" value="{{ $xClientId }}" placeholder="a1B2c3..."
                                class="w-full mt-1 px-3 py-2 border border-paper-200 rounded-lg bg-paper-0 text-[12.5px] font-mono focus:outline-none focus:border-wa-deep" />
                        </label>
                        <label class="block">
                            <span class="text-[12px] font-semibold text-ink-700">{{ __('Client Secret') }}</span>
                            <input type="password" name="x_client_secret" autocomplete="new-password"
                                placeholder="{{ $xSecretSet ? '•••••••• '.__('stored — leave blank to keep') : __('paste your client secret') }}"
                                class="w-full mt-1 px-3 py-2 border border-paper-200 rounded-lg bg-paper-0 text-[12.5px] font-mono focus:outline-none focus:border-wa-deep" />
                        </label>
                    </div>
                    <div class="rounded-lg bg-paper-50 border border-paper-200 px-3 py-2">
                        <div class="text-[11px] text-ink-600">{{ __('In your X app → User authentication settings (type: Web App, permissions: Read and write), add this callback URL:') }}</div>
                        <code class="block mt-1 font-mono text-[11px] text-wa-deep break-all select-all">{{ $xRedirect }}</code>
                        <div class="text-[11px] text-ink-500 mt-1.5">{{ __('Scopes: tweet.read, tweet.write, users.read, media.write, offline.access. Save, then click Connect.') }}</div>
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12px] font-semibold">{{ __('Save keys') }}</button>
                </form>
            </div>
        </details>
        @endif

        @if (! $connected)
            {{-- ===== Empty state ===== --}}
            <div class="card bg-white border border-paper-200 rounded-[14px] shadow-card px-6 py-10 text-center">
                <span class="w-14 h-14 rounded-2xl mx-auto flex items-center justify-center mb-4" style="background:#000000">
                    <svg viewBox="0 0 24 24" class="w-7 h-7" fill="#fff">{!! \App\Support\SvgIcon::inner('brands', 'x') !!}</svg>
                </span>
                <h2 class="font-serif text-[22px] mb-1">{{ __('Connect X') }}</h2>
                <p class="text-[12.5px] text-ink-600 mb-5 max-w-md mx-auto leading-relaxed">{{ __('Publish and schedule posts to X from here. Connect your own X developer app to post.') }}</p>
                <a href="{{ route('user.x.connect') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-paper-0 text-[13px] font-semibold" style="background:#000000">
                    <svg viewBox="0 0 24 24" class="w-4 h-4" fill="#fff">{!! \App\Support\SvgIcon::inner('brands', 'x') !!}</svg>{{ __('Connect X') }}
                </a>
            </div>
            <div class="mt-4 rounded-2xl border border-accent-amber/40 bg-accent-amber/10 px-4 py-3 text-[12px] text-[#7B5A14] flex items-start gap-2.5">
                <svg viewBox="0 0 16 16" class="w-4 h-4 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M8 1.5L1.5 13h13L8 1.5z"/><path d="M8 6.5v3M8 11h.01"/></svg>
                <span>{{ __('X uses its own paid API. You connect your own X developer keys, and X bills your account directly for posts. Publishing only — direct messages are not included.') }}</span>
            </div>
        @else
            @if ($needsReconnect)
                <div class="mb-4 rounded-2xl border border-accent-amber/40 bg-accent-amber/10 px-4 py-3 text-[12.5px] text-[#7B5A14] flex items-center justify-between gap-3">
                    <span class="flex items-center gap-2"><svg viewBox="0 0 16 16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="8" cy="8" r="6"/><path d="M8 5v4M8 11h.01"/></svg>{{ __('A connected X account needs to be reconnected to keep posting.') }}</span>
                    <a href="{{ route('user.x.connect') }}" class="shrink-0 font-semibold underline">{{ __('Reconnect') }}</a>
                </div>
            @endif

            {{-- ===== Status tabs ===== --}}
            <div class="mt-5 hairline-b border-b border-paper-200 flex items-center gap-x-6 gap-y-2 px-2 flex-wrap">
                @foreach ($tabs as $tab)
                    <button type="button" data-status-tab="{{ $tab['key'] }}"
                        class="inline-flex items-center gap-2 py-3.5 text-[14px] cursor-pointer bg-transparent border-0 border-b-2 transition whitespace-nowrap {{ $tab['key'] === 'all' ? 'text-wa-deep font-semibold border-wa-deep' : 'text-ink-600 border-transparent hover:text-ink-900' }}">
                        {{ $tab['label'] }}
                        <span class="text-[10px] px-1.5 py-px rounded-full bg-paper-100 text-ink-600 font-mono">{{ $tab['count'] }}</span>
                    </button>
                @endforeach
            </div>

            {{-- ===== Showing + legend ===== --}}
            <div class="mt-3 mb-3 flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5 text-[11px] font-mono text-ink-500">
                <span>{{ __('Showing') }} <b class="text-ink-900"><span data-shown-count>{{ $posts->count() }}</span></b> {{ __('posts') }}</span>
                <span class="flex items-center gap-3">
                    <span class="flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-wa-green"></span>{{ __('Published') }}</span>
                    <span class="flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-[#13478A]"></span>{{ __('Scheduled') }}</span>
                    <span class="flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-accent-coral"></span>{{ __('Failed') }}</span>
                </span>
            </div>

            @if ($posts->isEmpty())
                <div class="card bg-white border border-paper-200 rounded-[14px] shadow-card px-6 py-10 text-center">
                    <p class="text-[12.5px] text-ink-400 mb-4">{{ __('No posts yet.') }}</p>
                    <a href="{{ route('user.x.posts.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[13px] font-semibold">
                        <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3v10M3 8h10"/></svg>{{ __('Create your first post') }}
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4 items-stretch">
                    @foreach ($posts as $p)
                        @php
                            $st = strtolower($p->status);
                            $tabStatus = in_array($st, ['scheduled', 'processing'], true) ? 'scheduled' : $st;
                            $pill = $pillMap[$st] ?? $pillMap['scheduled'];
                            $thumb = $p->image_url ?: null;
                            $acc = $p->account;
                            $accName = $acc?->name ?: ($acc?->username ?: 'X');
                            $accHandle = $acc?->username;
                            $accAvatar = $acc?->profile_image_url;
                            $avStyle = $accAvatar ? "background-image:url('".e($accAvatar)."');background-size:cover;background-position:center" : 'background:#000';
                        @endphp
                        <div data-post-card data-post-status="{{ $tabStatus }}"
                            class="bg-white border border-paper-200 rounded-[14px] p-4 transition flex flex-col h-full hover:border-wa-deep hover:shadow-soft hover:-translate-y-px">
                            <div class="flex items-center justify-between gap-2 mb-2.5">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10.5px] font-medium font-mono {{ $pill[0] }} {{ $pill[1] }} border {{ $pill[2] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $pill[3] }}"></span>{{ ucfirst($st) }}
                                </span>
                                <span class="font-mono text-[10px] uppercase tracking-[0.12em] text-ink-400">{{ $p->media_type }}</span>
                            </div>

                            <div class="flex-1 rounded-xl border border-paper-200 bg-paper-100 p-3">
                                <div class="bg-white rounded-lg shadow-sm border border-paper-200/60 p-2.5">
                                    <div class="flex items-start gap-2">
                                        <span class="w-8 h-8 rounded-full border border-paper-200 shrink-0 grid place-items-center" style="{{ $avStyle }}">
                                            @if (! $accAvatar)<svg viewBox="0 0 24 24" class="w-3.5 h-3.5" fill="#fff">{!! \App\Support\SvgIcon::inner('brands', 'x') !!}</svg>@endif
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1 text-[11.5px] leading-tight">
                                                <span class="font-semibold text-ink-900 truncate">{{ $accName }}</span>
                                                @if($accHandle)<span class="text-ink-400 truncate">{{ '@'.$accHandle }}</span>@endif
                                            </div>
                                            <div class="text-[12px] text-ink-800 leading-[1.5] break-words line-clamp-4 mt-0.5">{{ $p->text ?: '('.$p->media_type.')' }}</div>
                                            @if ($thumb)
                                                <div class="mt-2 rounded-xl overflow-hidden border border-paper-200 aspect-video bg-paper-100"><img src="{{ $thumb }}" alt="" class="w-full h-full object-cover"></div>
                                            @endif
                                            <div class="flex items-center gap-5 mt-2 text-ink-300">
                                                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M14 10a2 2 0 0 1-2 2H5l-3 2V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2z"/></svg>
                                                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M4 9l-2 3h8a3 3 0 0 0 0-6H6M4 9V5"/></svg>
                                                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M8 13s-5-3-5-6.5A2.5 2.5 0 0 1 8 5a2.5 2.5 0 0 1 5 1.5C13 10 8 13 8 13z"/></svg>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @if ($p->last_error)
                                <div class="mt-2 rounded-lg bg-accent-coral/10 border border-accent-coral/25 px-2.5 py-1.5 text-[10.5px] text-[#A1431F] line-clamp-2" title="{{ $p->last_error }}">{{ \Illuminate\Support\Str::limit($p->last_error, 90) }}</div>
                            @endif

                            <div class="mt-3 flex items-center justify-between gap-2">
                                <span class="font-mono text-[10.5px] text-ink-400 flex items-center gap-1.5">
                                    <svg viewBox="0 0 16 16" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="3" width="12" height="11" rx="1.5"/><path d="M2 6h12M5 1.5v2M11 1.5v2"/></svg>
                                    @if ($p->published_at) {{ $p->published_at->format('M j, H:i') }}
                                    @elseif ($p->scheduled_at) {{ __('Sched') }} · {{ $p->scheduled_at->format('M j, H:i') }}
                                    @else {{ $p->created_at?->format('M j, H:i') }} @endif
                                </span>
                                @if ($p->status !== 'published')
                                    <form method="POST" action="{{ route('user.x.posts.destroy', $p->id) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="w-8 h-8 rounded-full border border-paper-200 bg-paper-0 hover:bg-accent-coral/10 hover:border-accent-coral hover:text-accent-coral grid place-items-center text-ink-400 transition" title="{{ __('Remove') }}">
                                            <x-act name="delete" class="w-3.5 h-3.5" />
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    </div>

    @push('scripts')
        <script src="{{ asset('js/user-social-posts-list.js') }}" defer></script>
    @endpush
</x-layouts.user>
