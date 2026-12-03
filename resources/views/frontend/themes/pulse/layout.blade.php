{{-- Whole page is buffered so FrontendThemePalette can apply the admin's colour overrides. --}}
@php ob_start(); @endphp
@php
    $brandName = (string) brand_name();
    $brandLogo = \App\Support\Brand::logoUrl();
    // Home renders the Pulse design itself; every other page (features, pricing,
    // about, contact, blog, legal) reuses the Modern markup in the Pulse palette.
    $isHome = trim($__env->yieldContent('pulse-home')) === '1';
    $h = $isHome ? '' : route('frontend.home');
    // Same pages as the Classic and Modern headers.
    $nav = [
        ['label' => __('Features'), 'url' => route('frontend.features')],
        ['label' => __('Pricing'),  'url' => route('frontend.pricing')],
        ['label' => __('About'),    'url' => route('frontend.about')],
        ['label' => __('Blog'),     'url' => route('frontend.blog')],
        ['label' => __('Contact'),  'url' => route('frontend.contact')],
    ];
    $tick = '<svg class="%s text-tick" viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg>';
    $dotWord = mb_strtolower($brandName);
    $dotSize = min(23, round(150 / max(1, mb_strlen($dotWord)), 1));
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-brand="{{ $brandName }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', $brandName . ' — ' . __('Every dot is a message.'))</title>
<meta name="description" content="@yield('meta_description', __('The WhatsApp & omnichannel CRM with zero per-seat fees — Cloud API, QR, Instagram, Telegram and more, one inbox.'))">
<script>document.documentElement.classList.add('js')</script>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,600;12..96,700;12..96,800&family=Instrument+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
<script>
tailwind.config={theme:{extend:{colors:{ink:'#030604',panel:'#0A110D',fg:'#E8F5EC',wa:'#25D366',wad:'#087A42',onwa:'#04140B',tick:'#53BDEB',alert:'#FF4D4D',paper:'#ECEEE7',pk:'#09110D',base:'rgb(var(--base) / <alpha-value>)',surface:'rgb(var(--surface) / <alpha-value>)',accent:'rgb(var(--accent) / <alpha-value>)',accentx:'rgb(var(--accentx) / <alpha-value>)',onaccent:'rgb(var(--onaccent) / <alpha-value>)'},fontFamily:{display:['"Bricolage Grotesque"','sans-serif'],sans:['"Instrument Sans"','sans-serif'],mono:['"JetBrains Mono"','monospace']}}}}
</script>
@include('frontend.themes.pulse._pulse-css')
@unless ($isHome)
@include('frontend.themes.pulse._inner-css')
@endunless
@stack('head')
</head>
<body class="font-sans overflow-x-hidden">

<!--fc:global-->
<header class="fixed top-0 inset-x-0 z-50">
<div id="navBar" class="px-[4vw] h-[68px] flex items-center justify-between gap-6 border-b border-transparent">
<a href="{{ $isHome ? '#hero' : route('frontend.home') }}" class="flex items-center gap-2 shrink-0" aria-label="{{ $brandName }}">@if ($brandLogo)<img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="h-8 w-auto max-w-[170px] object-contain">@else<span class="font-display font-extrabold text-[22px] tracking-[-0.03em]">{{ $dotWord }}</span>{!! sprintf($tick, 'w-[22px] h-[14px]') !!}@endif</a>
<nav class="hidden lg:flex items-center gap-7 ml">
@foreach ($nav as $item)<a class="hover:text-wa transition" href="{{ $item['url'] }}">{{ $item['label'] }}</a>@endforeach
</nav>
<div class="flex items-center gap-2">
@if ($isHome)<span class="hidden md:inline-flex items-center gap-2 h-9 px-3 rounded-full border border-fg/12 font-mono text-[11px] text-fg/70"><i class="w-1.5 h-1.5 rounded-full bg-wa blink"></i>RX <b id="navRx" class="text-fg font-bold w-[34px]">92.6</b>/s</span>@endif
@auth
<a href="{{ url('/dashboard') }}" class="inline-flex items-center h-11 px-5 rounded-full bg-wa text-onwa text-[13.5px] font-bold hover:bg-fg transition">{{ __('Go to dashboard') }}</a>
@else
<a href="{{ route('login') }}" class="hidden sm:inline-flex h-11 px-4 items-center text-[13.5px] font-semibold text-fg/75 hover:text-fg transition">{{ __('Log in') }}</a>
<a href="{{ route('register') }}" class="inline-flex items-center h-11 px-5 rounded-full bg-wa text-onwa text-[13.5px] font-bold hover:bg-fg transition">{{ __('Start free') }}</a>
@endauth
<button id="menuBtn" class="lg:hidden w-11 h-11 grid place-items-center" aria-label="Menu"><svg width="22" height="22" viewBox="0 0 24 24"><path d="M4 8h16M4 16h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>
</div>
</div>
<div id="mobileMenu" class="hidden lg:hidden bg-ink/95 backdrop-blur-xl border-b border-fg/10 px-[4vw] py-5 grid gap-1 text-[16px] font-semibold">
@foreach ($nav as $item)<a class="py-2.5" href="{{ $item['url'] }}">{{ $item['label'] }}</a>@endforeach
@auth<a class="py-2.5 text-wa" href="{{ url('/dashboard') }}">{{ __('Go to dashboard') }}</a>@else<a class="py-2.5 text-wa" href="{{ route('login') }}">{{ __('Log in') }}</a>@endauth
</div>
</header>
<!--/fc:global-->

<!--fc:main-->
@yield('content')
<!--/fc:main-->

<!--fc:global-->
<footer class="px-[4vw] pt-20 pb-24 md:pb-10">
<div class="grid md:grid-cols-12 gap-10">
<div class="md:col-span-5"><div class="flex items-center gap-2">@if ($brandLogo)<img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="h-10 w-auto max-w-[180px] object-contain">@else<span class="font-display font-extrabold text-[28px] tracking-[-0.03em]">{{ $dotWord }}</span>{!! sprintf($tick, 'w-6 h-4') !!}@endif</div><p class="mt-4 max-w-sm text-[14px] leading-relaxed text-fg/55">{{ __('The sovereign multi-channel WhatsApp CRM for teams that refuse per-seat taxes and token leakage.') }}</p></div>
<div class="md:col-span-7 grid grid-cols-2 sm:grid-cols-3 gap-8 text-[14px]">
<div><div class="ml !text-[10px] text-fg/45 mb-4">{{ __('Product') }}</div><ul class="grid gap-2.5 text-fg/75"><li><a class="hover:text-wa" href="{{ $h }}#chaos">{{ __('Unified inbox') }}</a></li><li><a class="hover:text-wa" href="{{ $h }}#flows">{{ __('Flow studio') }}</a></li><li><a class="hover:text-wa" href="{{ $h }}#broadcast">{{ __('Broadcasting') }}</a></li><li><a class="hover:text-wa" href="{{ route('frontend.features') }}">{{ __('Features') }}</a></li><li><a class="hover:text-wa" href="{{ route('frontend.pricing') }}">{{ __('Pricing') }}</a></li></ul></div>
<div><div class="ml !text-[10px] text-fg/45 mb-4">{{ __('Engines') }}</div><ul class="grid gap-2.5 text-fg/75"><li><a class="hover:text-wa" href="{{ route('frontend.features') }}">{{ __('Meta Cloud API') }}</a></li><li><a class="hover:text-wa" href="{{ route('frontend.features') }}">{{ __('QR web') }}</a></li><li><a class="hover:text-wa" href="{{ route('frontend.features') }}">{{ __('Instagram DM') }}</a></li><li><a class="hover:text-wa" href="{{ route('frontend.features') }}">{{ __('Two-way SMS') }}</a></li></ul></div>
<div><div class="ml !text-[10px] text-fg/45 mb-4">{{ __('Trust') }}</div><ul class="grid gap-2.5 text-fg/75"><li><a class="hover:text-wa" href="{{ legal_url('privacy') }}">{{ __('Privacy') }}</a></li><li><a class="hover:text-wa" href="{{ legal_url('terms') }}">{{ __('Terms') }}</a></li><li><a class="hover:text-wa" href="{{ legal_url('refund') }}">{{ __('Refund policy') }}</a></li><li><a class="hover:text-wa" href="{{ route('frontend.about') }}">{{ __('About') }}</a></li><li><a class="hover:text-wa" href="{{ route('frontend.blog') }}">{{ __('Blog') }}</a></li><li><a class="hover:text-wa" href="{{ route('frontend.contact') }}">{{ __('Contact') }}</a></li></ul></div>
</div>
</div>
@if ($isHome)
<div class="mt-14 rounded-2xl border border-fg/10 p-5">
<div class="flex items-center justify-between gap-3 mb-4"><span class="ml !text-[10px] text-fg/50">{{ __('Gateway status') }}</span><span class="ml !text-[10px] text-wa flex items-center gap-2"><i class="w-1.5 h-1.5 rounded-full bg-wa blink"></i>{{ __('All operational') }}</span></div>
<div id="gw" class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 xl:grid-cols-11 gap-2"></div>
</div>
@endif
<div class="dotword mt-12 select-none" aria-hidden="true" style="font-size:clamp(90px,{{ $dotSize }}vw,400px)">{{ $dotWord }}</div>
<div class="mt-6 pt-6 border-t border-fg/10 flex flex-col md:flex-row justify-between gap-3 font-mono text-[11px] text-fg/45"><span>© {{ date('Y') }} {{ $brandName }}.</span><span>{{ __('Independent technology provider · Not affiliated with Meta Platforms Inc.') }}</span></div>
</footer>
<!--/fc:global-->

@if ($isHome)
<script src="{{ \App\Support\FrontendThemePalette::js('pulse', 'frontend-pulse-core.js') }}"></script>
<script src="{{ \App\Support\FrontendThemePalette::js('pulse', 'frontend-pulse-hero.js') }}"></script>
<script src="{{ \App\Support\FrontendThemePalette::js('pulse', 'frontend-pulse-data.js') }}"></script>
<script src="{{ \App\Support\FrontendThemePalette::js('pulse', 'frontend-pulse-play.js') }}"></script>
@else
<script src="{{ \App\Support\FrontendThemePalette::js('pulse', 'frontend-modern.js') }}" defer></script>
<script src="{{ \App\Support\FrontendThemePalette::js('pulse', 'frontend-pulse-inner.js') }}" defer></script>
@endif
{{-- Frontend editor bridge — only for an admin editing with ?fc_edit=1. --}}
@if (fc_editing())
<script src="{{ asset('js/frontend-editor-bridge.js') }}" data-save="{{ route('admin.frontend.draft') }}" data-csrf="{{ csrf_token() }}"></script>
@endif
@stack('scripts')
</body>
</html>
{!! \App\Support\FrontendThemePalette::apply(\App\Support\FrontendThemeEditable::process((string) ob_get_clean(), 'pulse'), 'pulse') !!}
