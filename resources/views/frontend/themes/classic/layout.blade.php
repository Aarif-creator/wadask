{{-- Whole page is buffered so FrontendThemePalette can apply the admin's colour overrides. --}}
@php ob_start(); @endphp
@php
    $brandName = (string) brand_name();
    $brandLogo = \App\Support\Brand::logoUrl();
    $nav = [
        ['label' => __('Features'), 'url' => route('frontend.features')],
        ['label' => __('Pricing'),  'url' => route('frontend.pricing')],
        ['label' => __('About'),    'url' => route('frontend.about')],
        ['label' => __('Blog'),     'url' => route('frontend.blog')],
        ['label' => __('Contact'),  'url' => route('frontend.contact')],
    ];
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', $brandName . ' — Conversations, conducted beautifully.')</title>
<meta name="description" content="@yield('meta_description', 'One composed inbox for WhatsApp, Instagram, Telegram and eight further channels. No per-seat fees.')">
@if ($brandLogo)<link rel="icon" href="{{ \App\Support\Brand::faviconUrl() ?? $brandLogo }}">@endif
<script>document.documentElement.classList.add('js')</script>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600;12..96,700;12..96,800&family=Instrument+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
<script>
tailwind.config={theme:{extend:{colors:{ivory:'#F5F0E6',paper:'#FBF8F2',ink:'#09110D',forest:'#087A42',wa:'#25D366',onwa:'#04140B',brass:'#25D366',brassd:'#087A42',tick:'#53BDEB',leaf:'#25D366'},fontFamily:{serif:['"Bricolage Grotesque"','sans-serif'],sans:['"Instrument Sans"','sans-serif'],mono:['"JetBrains Mono"','monospace']}}}}
</script>
<style>
html{scroll-behavior:smooth;background:#F5F0E6}
body{background:#F5F0E6;color:#09110D;-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}
a:not([class]){color:#087A42;text-decoration:underline;text-underline-offset:3px;text-decoration-color:rgba(8,122,66,.35)}a:not([class]):hover{color:#09110D}
::selection{background:#25D366;color:#04140B}
h1,h2,h3{text-wrap:balance}p{text-wrap:pretty}
.sc{font-family:"JetBrains Mono",monospace;font-size:11px;letter-spacing:.2em;text-transform:uppercase;font-weight:600}
.js .rv{opacity:0;transform:translateY(26px);transition:opacity 1.1s cubic-bezier(.2,.7,.2,1),transform 1.1s cubic-bezier(.2,.7,.2,1)}.js .rv.in{opacity:1;transform:none}
.js .rule{transform:scaleX(0);transform-origin:left;transition:transform 1.5s cubic-bezier(.65,0,.35,1)}.js .rule.in{transform:none}
.js .ln{display:block;overflow:hidden;padding-bottom:.1em}.js .ln>span{display:inline-block;transform:translateY(110%);transition:transform 1.5s cubic-bezier(.16,.84,.24,1)}.js.ready .ln>span{transform:none}
.js .plate{clip-path:inset(0 0 100% 0 round 18px);transition:clip-path 1.8s cubic-bezier(.65,0,.35,1)}.js .plate.in{clip-path:inset(0 0 0 0 round 18px)}
.frame{position:relative}.frame::before{content:"";position:absolute;inset:-11px;border:1px solid rgba(37,211,102,.55);border-radius:26px;pointer-events:none}
.ul{background-image:linear-gradient(currentColor,currentColor);background-size:0 1px;background-repeat:no-repeat;background-position:0 100%;transition:background-size .5s cubic-bezier(.2,.7,.2,1)}.ul:hover{background-size:100% 1px}
.mq{display:flex;width:max-content;animation:mq 80s linear infinite}@keyframes mq{to{transform:translateX(-50%)}}
.leader{flex:1;min-width:24px;border-bottom:1px dotted rgba(15,35,28,.35);margin:0 14px;transform:translateY(-6px)}
.idx-row{transition:padding .45s cubic-bezier(.2,.7,.2,1),color .3s}.idx-row:hover{padding-left:14px;color:#087A42}
.idx-row .arr{opacity:0;transform:translateX(-8px);transition:.45s}.idx-row:hover .arr{opacity:1;transform:none}
.acc-b{display:grid;grid-template-rows:0fr;transition:grid-template-rows .6s cubic-bezier(.2,.7,.2,1)}.acc.open .acc-b{grid-template-rows:1fr}.acc-b>div{overflow:hidden}.acc .pl{transition:transform .5s}.acc.open .pl{transform:rotate(45deg)}
.cb{max-width:80%;padding:9px 13px;border-radius:14px;font-size:13.5px;line-height:1.45;animation:cIn .7s cubic-bezier(.2,.7,.2,1) both}
.cb.i{align-self:flex-start;background:#fff;border:1px solid rgba(15,35,28,.12);border-bottom-left-radius:4px}
.cb.o{align-self:flex-end;background:rgba(37,211,102,.16);border:1px solid rgba(37,211,102,.35);color:#09110D;border-bottom-right-radius:4px}
.cb .t{display:inline-flex;gap:3px;align-items:center;float:right;margin:6px 0 -2px 10px;font-size:10px;opacity:.65}
.cb .t svg{width:15px;height:10px;transition:color .5s}.cb.o.read .t svg{color:#53BDEB}
.cs{align-self:center;font-size:10px;letter-spacing:.22em;text-transform:uppercase;font-weight:600;color:#087A42;padding:6px 0;animation:cIn .7s both}
@keyframes cIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
.ty{display:flex;gap:4px;padding:12px 14px}.ty i{width:5px;height:5px;border-radius:9px;background:rgba(9,17,13,.45);animation:tyb 1.2s infinite}.ty i:nth-child(2){animation-delay:.15s}.ty i:nth-child(3){animation-delay:.3s}
@keyframes tyb{0%,60%,100%{opacity:.35;transform:none}30%{opacity:1;transform:translateY(-3px)}}
#thread>*{transition:opacity .6s}#thread.fade>*{opacity:0}
input[type=range]{-webkit-appearance:none;appearance:none;width:100%;height:1px;background:rgba(15,35,28,.35);outline:none}
input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:22px;height:22px;border-radius:99px;background:#F5F0E6;border:1.5px solid #087A42;cursor:pointer}
input[type=range]::-moz-range-thumb{width:18px;height:18px;border-radius:99px;background:#F5F0E6;border:1.5px solid #087A42;cursor:pointer}
.itin-fill{position:absolute;left:23px;top:10px;width:1px;background:#25D366;height:0;transition:height .25s linear}
.step{opacity:.38;transition:opacity .7s}.step.on{opacity:1}
.step .dotc{transition:background .6s,border-color .6s,color .6s}.step.on .dotc{background:#25D366;border-color:#25D366;color:#04140B}
.caret{animation:bl 1s steps(1) infinite}@keyframes bl{50%{opacity:0}}
.lift{transition:transform .6s cubic-bezier(.2,.7,.2,1),box-shadow .6s}.lift:hover{transform:translateY(-4px);box-shadow:0 30px 60px -40px rgba(15,35,28,.45)}
</style>
@stack('head')
</head>
<body class="font-sans overflow-x-hidden">

<div class="bg-ink text-ivory text-center py-2.5 px-4"><span class="sc !text-[10px] !tracking-[.3em] opacity-90">{{ __('Official Meta Tech Provider · Self-hosted or cloud · Fourteen days, on us') }}</span></div>

<!--fc:global-->
<header id="mast" class="sticky top-0 z-50 bg-ivory/90 backdrop-blur-md">
<div class="max-w-[1400px] mx-auto px-6 md:px-10 h-[84px] grid grid-cols-[1fr_auto_1fr] items-center gap-6">
<nav class="hidden lg:flex items-center gap-8 text-[14px] font-medium">
@foreach ($nav as $item)<a class="ul" href="{{ $item['url'] }}">{{ $item['label'] }}</a>@endforeach
</nav>
<span class="lg:hidden"></span>
<a href="{{ route('frontend.home') }}" class="flex items-start gap-1.5 justify-self-center">
@if ($brandLogo)<img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="h-8 w-auto max-w-[160px] object-contain">
@else<span class="font-serif font-extrabold text-[28px] leading-none tracking-[-0.03em]">{{ $brandName }}</span><svg class="w-[18px] h-[11px] mt-1 text-tick" viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg>@endif
</a>
<div class="flex items-center justify-end gap-6 text-[14px] font-medium">
@auth
<a href="{{ url('/dashboard') }}" class="hidden sm:inline-flex items-center gap-2 h-11 px-6 rounded-full bg-wa text-onwa hover:bg-ink hover:text-ivory transition text-[13.5px] font-semibold">{{ __('Go to dashboard') }}<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
@else
<a class="ul hidden lg:inline" href="{{ route('login') }}">{{ __('Sign in') }}</a>
<a href="{{ route('register') }}" class="hidden sm:inline-flex items-center h-11 px-6 rounded-full bg-wa text-onwa hover:bg-ink hover:text-ivory transition text-[13.5px] font-semibold">{{ __('Begin free trial') }}</a>
@endauth
<button id="menuBtn" class="lg:hidden w-11 h-11 grid place-items-center" aria-label="Menu"><svg width="24" height="24" viewBox="0 0 24 24"><path d="M4 9h16M4 15h16" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></button>
</div>
</div>
<div class="max-w-[1400px] mx-auto px-6 md:px-10"><div class="h-px bg-ink/20"></div><div class="h-px bg-ink/10 mt-[3px]"></div></div>
<div id="mobileMenu" class="hidden lg:hidden max-w-[1400px] mx-auto px-6 py-6 grid gap-1 font-serif text-[24px]">
@foreach ($nav as $item)<a class="py-1.5" href="{{ $item['url'] }}">{{ $item['label'] }}</a>@endforeach
@auth<a class="py-1.5 italic text-brassd" href="{{ url('/dashboard') }}">{{ __('Go to dashboard') }}</a>
@else<a class="py-1.5 italic text-brassd" href="{{ route('login') }}">{{ __('Sign in') }}</a>@endauth
</div>
</header>
<!--/fc:global-->

<!--fc:main-->
@yield('content')
<!--/fc:main-->

<!--fc:global-->
<footer class="px-6 md:px-10 pb-10">
<div class="max-w-[1400px] mx-auto">
<div class="h-px bg-ink/20"></div><div class="h-px bg-ink/10 mt-[3px]"></div>
<div class="pt-14 grid md:grid-cols-12 gap-10">
<div class="md:col-span-5"><div class="flex items-start gap-1.5"><span class="font-serif font-extrabold text-[40px] leading-none tracking-[-0.03em]">{{ $brandName }}</span><svg class="w-5 h-3 mt-1 text-tick" viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg></div><p class="mt-4 max-w-sm text-[14.5px] leading-relaxed text-ink/60">{{ __('The sovereign multi-channel WhatsApp CRM, for teams who refuse per-seat taxes and token leakage.') }}</p><div class="mt-5 flex items-center gap-2 text-[12.5px] text-forest font-semibold"><i class="w-2 h-2 rounded-full bg-leaf"></i>{{ __('All gateway protocols operational') }}</div></div>
<div class="md:col-span-7 grid grid-cols-2 sm:grid-cols-3 gap-8 text-[14px]">
<div><div class="sc !text-[10px] text-brassd mb-4">{{ __('Product') }}</div><ul class="grid gap-2.5 text-ink/75"><li><a class="ul" href="{{ route('frontend.features') }}">{{ __('Features') }}</a></li><li><a class="ul" href="{{ route('frontend.pricing') }}">{{ __('Pricing') }}</a></li><li><a class="ul" href="{{ route('frontend.blog') }}">{{ __('Blog') }}</a></li><li><a class="ul" href="{{ route('frontend.about') }}">{{ __('About') }}</a></li><li><a class="ul" href="{{ route('frontend.contact') }}">{{ __('Contact') }}</a></li></ul></div>
<div><div class="sc !text-[10px] text-brassd mb-4">{{ __('Account') }}</div><ul class="grid gap-2.5 text-ink/75"><li><a class="ul" href="{{ route('login') }}">{{ __('Sign in') }}</a></li><li><a class="ul" href="{{ route('register') }}">{{ __('Start free trial') }}</a></li></ul></div>
<div><div class="sc !text-[10px] text-brassd mb-4">{{ __('Trust & legal') }}</div><ul class="grid gap-2.5 text-ink/75"><li><a class="ul" href="{{ legal_url('privacy') }}">{{ __('Privacy policy') }}</a></li><li><a class="ul" href="{{ legal_url('terms') }}">{{ __('Terms of service') }}</a></li><li><a class="ul" href="{{ legal_url('refund') }}">{{ __('Refund policy') }}</a></li></ul></div>
</div>
</div>
<div class="mt-14 pt-6 border-t border-ink/12 flex flex-col md:flex-row justify-between gap-3 text-[12px] text-ink/50"><span>© {{ date('Y') }} {{ $brandName }}.</span><span>{{ __('Independent technology provider · Not affiliated with Meta Platforms Inc.') }}</span></div>
</div>
</footer>
<!--/fc:global-->

<script src="{{ \App\Support\FrontendThemePalette::js('classic', 'frontend-classic.js') }}" defer></script>
{{-- Frontend editor bridge — only for an admin editing with ?fc_edit=1. --}}
@if (fc_editing())
<script src="{{ asset('js/frontend-editor-bridge.js') }}" data-save="{{ route('admin.frontend.draft') }}" data-csrf="{{ csrf_token() }}"></script>
@endif
@stack('scripts')
</body>
</html>
{!! \App\Support\FrontendThemePalette::apply(\App\Support\FrontendThemeEditable::process((string) ob_get_clean(), 'classic'), 'classic') !!}
