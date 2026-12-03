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
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="dark" data-motion="full" data-cursor="on">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', $brandName . ' — Every chat. One inbox. Zero markup.')</title>
<meta name="description" content="@yield('meta_description', 'The WhatsApp & omnichannel CRM with zero per-seat fees — Cloud API, QR, Instagram, Telegram and more, one inbox.')">
<script>
window.TWEAKS={"accent":"green","theme":"dark","motion":"full","cursor":true};
(function(){var A={green:["37 211 102","4 20 11","8 122 66"],lime:["190 242 60","12 22 2","72 108 0"],violet:["139 92 246","255 255 255","109 40 217"],sky:["83 189 235","3 18 28","3 105 161"]},t=window.TWEAKS,a=A[t.accent]||A.green,r=document.documentElement;r.classList.add("js");r.dataset.theme=t.theme;r.dataset.motion=t.motion;r.dataset.cursor=t.cursor?"on":"off";r.style.setProperty("--accent",a[0]);r.style.setProperty("--onaccent",a[1]);r.style.setProperty("--accentx",t.theme==="light"?a[2]:a[0]);window.WS_ACCENTS=A;})();
</script>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,600;12..96,700;12..96,800&family=Instrument+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
<script>
tailwind.config={theme:{extend:{colors:{base:'rgb(var(--base) / <alpha-value>)',fg:'rgb(var(--fg) / <alpha-value>)',surface:'rgb(var(--surface) / <alpha-value>)',accent:'rgb(var(--accent) / <alpha-value>)',accentx:'rgb(var(--accentx) / <alpha-value>)',onaccent:'rgb(var(--onaccent) / <alpha-value>)',tick:'rgb(var(--tick) / <alpha-value>)'},fontFamily:{display:['"Bricolage Grotesque"','sans-serif'],sans:['"Instrument Sans"','sans-serif'],mono:['"JetBrains Mono"','monospace']}}}}
</script>
<style>
:root{--base:6 11 9;--fg:234 241 236;--surface:14 22 18;--tick:83 189 235}
[data-theme="light"]{--base:243 241 235;--fg:9 17 13;--surface:255 255 255}
html{scroll-behavior:smooth;background:rgb(var(--base))}
body{background:rgb(var(--base));color:rgb(var(--fg));-webkit-font-smoothing:antialiased;transition:background .5s,color .5s}
a{color:inherit;text-decoration:none}a:not([class]):hover{color:rgb(var(--accentx))}
::selection{background:rgb(var(--accent));color:rgb(var(--onaccent))}
h1,h2,h3{text-wrap:balance}p{text-wrap:pretty}
.grid-bg{background-image:linear-gradient(rgb(var(--fg)/.05) 1px,transparent 1px),linear-gradient(90deg,rgb(var(--fg)/.05) 1px,transparent 1px);background-size:72px 72px;-webkit-mask-image:radial-gradient(ellipse at 50% 35%,#000 25%,transparent 72%);mask-image:radial-gradient(ellipse at 50% 35%,#000 25%,transparent 72%)}
.hero-spot{background:radial-gradient(640px circle at var(--hx,72%) var(--hy,38%),rgb(var(--accent)/.16),transparent 62%)}
.glow-shadow{box-shadow:0 50px 120px -50px rgb(var(--accent)/.45),0 0 0 1px rgb(var(--fg)/.08)}
.chat-bg{background-image:radial-gradient(rgb(var(--fg)/.07) 1px,transparent 1px);background-size:16px 16px}
#loader{display:none}
.js #loader{display:grid;position:fixed;inset:0;z-index:200;place-items:center;background:rgb(var(--base));transition:transform 1s cubic-bezier(.76,0,.24,1)}
#loader.out{transform:translateY(-100%)}
.ld-bub{min-width:120px;height:52px;border-radius:22px 22px 22px 6px;background:rgb(var(--accent)/.16);border:1px solid rgb(var(--accent)/.35);display:flex;align-items:center;justify-content:center;gap:6px;padding:0 20px;font:800 22px "Bricolage Grotesque";transition:all .4s}
.ld-dots{display:flex;gap:5px}.ld-dots i{width:7px;height:7px;border-radius:9px;background:rgb(var(--fg)/.55);animation:ty 1s infinite}.ld-dots i:nth-child(2){animation-delay:.15s}.ld-dots i:nth-child(3){animation-delay:.3s}
.ld-txt{display:none}#loader.s1 .ld-dots{display:none}#loader.s1 .ld-txt{display:flex;align-items:center;gap:8px}
#loader .ld-tk{width:22px;height:14px;color:rgb(var(--fg)/.3);opacity:0;transition:.35s}#loader.s2 .ld-tk{opacity:1}#loader.s3 .ld-tk{color:rgb(var(--tick))}
.js .ln{display:block;overflow:hidden;padding-bottom:.07em}
.js .ln>span{display:inline-block;transform:translateY(112%);transition:transform 1.15s cubic-bezier(.16,.84,.24,1)}
.js.ready .ln>span{transform:none}
.h-tk{display:inline-block;width:.46em;height:.3em;margin-left:.1em;vertical-align:.14em;color:rgb(var(--fg)/.22);opacity:0;transform:scale(.4);transition:opacity .35s,transform .5s cubic-bezier(.2,1.5,.4,1),color .6s}
.h-tk.sent{opacity:1;transform:none}.h-tk.read{color:rgb(var(--tick))}
.h-tk svg{width:100%;height:100%;display:block}
.tk2{opacity:0;transition:opacity .3s}.sent .tk2,.dlv .tk2{opacity:1}
.js .rv{opacity:0;transform:translateY(30px);transition:opacity .9s cubic-bezier(.2,.8,.2,1),transform .9s cubic-bezier(.2,.8,.2,1)}
.js .rv.in{opacity:1;transform:none}
.bub{position:relative;max-width:84%;padding:8px 11px 7px;border-radius:16px;font-size:13.5px;line-height:1.42;animation:bIn .45s cubic-bezier(.2,.8,.2,1) both}
.bub.in{align-self:flex-start;background:rgb(var(--fg)/.08);border-bottom-left-radius:5px}
.bub.out{align-self:flex-end;background:rgb(var(--accent)/.15);border:1px solid rgb(var(--accent)/.3);border-bottom-right-radius:5px}
.bub .mt{display:inline-flex;align-items:center;gap:3px;float:right;margin:6px 0 -2px 10px;font-size:10px;color:rgb(var(--fg)/.5)}
.tks svg{width:16px;height:11px;color:rgb(var(--fg)/.38);transition:color .5s;display:block}
.read .tks svg{color:rgb(var(--tick))}
.bub.typing{display:flex;gap:4px;padding:12px 14px}
.bub.typing i{width:6px;height:6px;border-radius:9px;background:rgb(var(--fg)/.5);animation:ty 1.1s infinite}
.bub.typing i:nth-child(2){animation-delay:.15s}.bub.typing i:nth-child(3){animation-delay:.3s}
@keyframes ty{0%,60%,100%{transform:translateY(0);opacity:.4}30%{transform:translateY(-4px);opacity:1}}
@keyframes bIn{from{opacity:0;transform:translateY(12px) scale(.96)}to{opacity:1;transform:none}}
.sys{align-self:center;font:700 10px "JetBrains Mono";letter-spacing:.1em;text-transform:uppercase;padding:6px 11px;border-radius:99px;background:rgb(var(--accent)/.15);color:rgb(var(--accentx));animation:bIn .45s both}
#chatBody>*{transition:opacity .5s}#chatBody.fade>*{opacity:0}
#toast{opacity:0;transform:translateY(12px) scale(.94);transition:.55s cubic-bezier(.2,.8,.2,1)}#toast.on{opacity:1;transform:none}
@keyframes fl{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}
.fl1{animation:fl 6s ease-in-out infinite}.fl2{animation:fl 7s ease-in-out -2s infinite}.fl3{animation:fl 8s ease-in-out -4s infinite}
.mq{display:flex;width:max-content;animation:mq var(--d,40s) linear infinite}.mq.rev{animation-direction:reverse}
@keyframes mq{to{transform:translateX(-50%)}}
.pulse{animation:pu 1.6s ease-in-out infinite}@keyframes pu{50%{opacity:.3}}
.spot{position:relative;isolation:isolate}
.spot::before{content:"";position:absolute;inset:0;border-radius:inherit;background:radial-gradient(420px circle at var(--mx,50%) var(--my,50%),rgb(var(--accent)/.13),transparent 45%);opacity:0;transition:opacity .35s;z-index:-1;pointer-events:none}
.spot:hover::before{opacity:1}
.cv-tile{position:absolute;left:50%;top:60%;display:flex;align-items:center;gap:10px;padding:8px 16px 8px 8px;border-radius:16px;border:1px solid rgb(var(--fg)/.12);background:rgb(var(--surface));white-space:nowrap;font-weight:600;font-size:14px;box-shadow:0 24px 50px -26px rgb(0 0 0/.65);will-change:transform;transform:translate(-50%,-50%)}
.ch{width:34px;height:34px;border-radius:11px;display:grid;place-items:center;color:#fff;font:700 10.5px "JetBrains Mono";flex-shrink:0}
#cvHub{position:absolute;left:50%;top:60%;transform:translate(-50%,-50%)}
.cv-row{opacity:0;transform:translateY(8px);transition:.5s cubic-bezier(.2,.8,.2,1)}.cv-row.on{opacity:1;transform:none}
.eng-t{position:relative;text-align:left;padding:16px 4px 18px;color:rgb(var(--fg)/.5);transition:color .3s}
.eng-t.on,.eng-t:hover{color:rgb(var(--fg))}
.eng-t .bar{position:absolute;left:0;right:0;bottom:0;height:2px;background:rgb(var(--fg)/.12);overflow:hidden}
.eng-t .bar i{position:absolute;inset:0;background:rgb(var(--accent));transform:scaleX(0);transform-origin:left}
.eng-t.on .bar i{animation:fill 7s linear forwards}
@keyframes fill{to{transform:scaleX(1)}}
.eng-p{display:none}.eng-p.on{display:grid;animation:pIn .7s cubic-bezier(.2,.8,.2,1) both}
@keyframes pIn{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:none}}
.cable{fill:none;stroke:rgb(var(--accent)/.6);stroke-width:2.5;stroke-dasharray:7 9;animation:dash 1s linear infinite}
@keyframes dash{to{stroke-dashoffset:-16}}
.pkt{fill:rgb(var(--accent));filter:drop-shadow(0 0 6px rgb(var(--accent)))}
.fnode{transition:border-color .4s,box-shadow .4s,transform .4s}
.fnode.hot{border-color:rgb(var(--accent));box-shadow:0 0 0 4px rgb(var(--accent)/.15),0 20px 50px -20px rgb(var(--accent)/.5);transform:translate(-50%,-50%) scale(1.03)}
@media (max-width:1279px){.fnode.hot{transform:scale(1.02)}}
@media (min-width:1280px){.fnode{position:absolute;width:15%;transform:translate(-50%,-50%)}}
#bcDots{display:grid;grid-template-columns:repeat(20,1fr);gap:5px}
#bcDots i{aspect-ratio:1;border-radius:3px;background:rgb(var(--fg)/.1);transition:background .35s,transform .35s}
#bcDots i.s{background:rgb(var(--fg)/.4)}#bcDots i.d{background:rgb(var(--accent)/.75)}#bcDots i.r{background:rgb(var(--tick));transform:scale(.86)}
.seg{display:flex;padding:4px;border-radius:99px;background:rgb(var(--fg)/.07)}
.seg button{flex:1;padding:9px 12px;border-radius:99px;font-size:12.5px;font-weight:600;color:rgb(var(--fg)/.6);transition:.25s}
.seg button.on{background:rgb(var(--accent));color:rgb(var(--onaccent))}
input[type=range]{-webkit-appearance:none;appearance:none;width:100%;height:4px;border-radius:9px;background:rgb(var(--fg)/.15);outline:none}
input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:22px;height:22px;border-radius:99px;background:rgb(var(--accent));border:4px solid rgb(var(--surface));box-shadow:0 0 0 1px rgb(var(--accent));cursor:pointer}
input[type=range]::-moz-range-thumb{width:16px;height:16px;border-radius:99px;background:rgb(var(--accent));border:4px solid rgb(var(--surface));cursor:pointer}
.acc-b{display:grid;grid-template-rows:0fr;transition:grid-template-rows .5s cubic-bezier(.2,.8,.2,1)}
.acc.open .acc-b{grid-template-rows:1fr}.acc-b>div{overflow:hidden}
.acc .pl{transition:transform .4s}.acc.open .pl{transform:rotate(45deg)}
#cur{display:none}
@media (pointer:fine){[data-cursor="on"] #cur{display:block;position:fixed;left:-18px;top:-18px;width:36px;height:36px;border-radius:99px;border:1.5px solid rgb(var(--accent));pointer-events:none;z-index:150;transition:transform .16s cubic-bezier(.2,.8,.2,1),width .3s,height .3s,background .3s;mix-blend-mode:difference;transform:translate(var(--cx,0),var(--cy,0))}
[data-cursor="on"] #cur.big{width:70px;height:70px;left:-35px;top:-35px;background:rgb(var(--accent)/.25)}}
[data-motion="calm"] .mq,[data-motion="calm"] .fl1,[data-motion="calm"] .fl2,[data-motion="calm"] .fl3,[data-motion="calm"] .cable,[data-motion="calm"] .pulse{animation:none!important}
[data-motion="calm"] .pkt{display:none}
.article-m{font-size:16px;line-height:1.85;color:rgb(var(--fg)/.8)}
.article-m h2{font-family:"Bricolage Grotesque";font-weight:800;font-size:clamp(26px,3vw,38px);letter-spacing:-.02em;line-height:1.1;margin:2em 0 .5em;color:rgb(var(--fg))}
.article-m h3{font-family:"Bricolage Grotesque";font-weight:700;font-size:22px;margin:1.6em 0 .4em;color:rgb(var(--fg))}
.article-m a{color:rgb(var(--accentx));text-decoration:underline;text-underline-offset:3px}
.article-m ul,.article-m ol{margin:0 0 1.3em 1.3em;display:grid;gap:.5em}.article-m ul{list-style:disc}.article-m ol{list-style:decimal}
.article-m img{border-radius:16px;margin:1.6em 0;max-width:100%}
.article-m blockquote{border-left:3px solid rgb(var(--accent));padding:.2em 0 .2em 1.4em;margin:1.5em 0;font-family:"Bricolage Grotesque";font-size:22px;color:rgb(var(--fg))}
.article-m pre{background:rgb(var(--fg)/.08);border-radius:14px;padding:18px;overflow:auto;font-family:"JetBrains Mono";font-size:13.5px;margin:1.5em 0}
.article-m code{font-family:"JetBrains Mono";font-size:.88em}
</style>
@stack('head')
</head>
<body class="font-sans overflow-x-hidden">
<div id="cur"></div>
<div id="loader"><div class="flex flex-col items-center gap-6"><div class="ld-bub"><span class="ld-dots"><i></i><i></i><i></i></span><span class="ld-txt">hello<svg class="ld-tk" viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg></span></div><div class="font-mono text-[11px] tracking-[.3em] uppercase text-fg/50"><span id="ldPct">0</span>% · {{ __('connecting 11 channels') }}</div></div></div>

<!--fc:global-->
<header id="nav" class="fixed top-3 md:top-4 inset-x-0 z-50 px-[3vw]">
<div class="flex items-center justify-between gap-4 h-[62px] rounded-full border border-fg/10 bg-base/70 backdrop-blur-xl pl-3 pr-2">
<a href="{{ route('frontend.home') }}" class="flex items-center gap-2.5 shrink-0">
@if ($brandLogo)
<img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="h-9 w-auto max-w-[170px] object-contain">
@else
<span class="w-10 h-10 rounded-[13px] bg-accent text-onaccent grid place-items-center"><svg viewBox="0 0 24 24" class="w-5 h-5" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12c0 1.96.57 3.79 1.55 5.34L2 22l4.78-1.5A9.93 9.93 0 0012 22c5.52 0 10-4.48 10-10S17.52 2 12 2z"/></svg></span><span class="font-display font-extrabold text-[21px] tracking-tight">{{ $brandName }}</span><svg class="w-[22px] h-[14px] text-tick" viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg>
@endif
</a>
<nav class="hidden lg:flex items-center gap-1 text-[13.5px] font-medium text-fg/70">
@foreach ($nav as $item)<a class="px-3.5 py-2 rounded-full hover:bg-fg/[.07] hover:text-fg transition" href="{{ $item['url'] }}">{{ $item['label'] }}</a>@endforeach
</nav>
<div class="flex items-center gap-1.5">
<button id="themeBtn" class="w-11 h-11 rounded-full grid place-items-center hover:bg-fg/[.07] transition" aria-label="Toggle theme"><svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg></button>
@auth
<a href="{{ url('/dashboard') }}" class="mag inline-flex items-center gap-2 h-11 pl-5 pr-1.5 rounded-full bg-accent text-onaccent text-[13.5px] font-bold">{{ __('Go to dashboard') }}<span class="w-8 h-8 rounded-full bg-onaccent/15 grid place-items-center"><svg width="12" height="12" viewBox="0 0 12 12"><path d="M2 10L10 2M10 2H4M10 2V8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span></a>
@else
<a href="{{ route('login') }}" class="hidden sm:inline-flex px-4 h-11 items-center text-[13.5px] font-semibold text-fg/75 hover:text-fg transition">{{ __('Log in') }}</a>
<a href="{{ route('register') }}" class="mag inline-flex items-center gap-2 h-11 pl-5 pr-1.5 rounded-full bg-accent text-onaccent text-[13.5px] font-bold">{{ __('Start free') }}<span class="w-8 h-8 rounded-full bg-onaccent/15 grid place-items-center"><svg width="12" height="12" viewBox="0 0 12 12"><path d="M2 10L10 2M10 2H4M10 2V8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span></a>
@endauth
<button id="menuBtn" class="lg:hidden w-11 h-11 rounded-full grid place-items-center" aria-label="Menu"><svg width="22" height="22" viewBox="0 0 24 24"><path d="M4 8h16M4 16h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>
</div>
</div>
<div id="mobileMenu" class="hidden lg:hidden mt-2 rounded-3xl border border-fg/10 bg-base/95 backdrop-blur-xl p-5 grid gap-1 text-[15px] font-semibold">
@foreach ($nav as $item)<a class="py-2.5" href="{{ $item['url'] }}">{{ $item['label'] }}</a>@endforeach
@auth<a class="py-2.5 text-accentx" href="{{ url('/dashboard') }}">{{ __('Go to dashboard') }}</a>
@else<a class="py-2.5 text-accentx" href="{{ route('login') }}">{{ __('Log in') }}</a>@endauth
</div>
</header>
<!--/fc:global-->

<!--fc:main-->
@yield('content')
<!--/fc:main-->

<!--fc:global-->
<footer class="px-[4vw] pt-20 pb-8">
<div class="grid md:grid-cols-12 gap-10">
<div class="md:col-span-5"><div class="flex items-center gap-2.5">@if ($brandLogo)<img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="h-10 w-auto max-w-[180px] object-contain">@else<span class="w-10 h-10 rounded-[13px] bg-accent text-onaccent grid place-items-center font-display font-extrabold">{{ mb_substr($brandName, 0, 1) }}</span><span class="font-display font-extrabold text-[21px]">{{ $brandName }}</span>@endif</div><p class="mt-4 max-w-sm text-[14px] leading-relaxed text-fg/55">{{ __('The sovereign multi-channel WhatsApp CRM for teams that refuse per-seat taxes and token leakage.') }}</p><div class="mt-5 flex items-center gap-2 font-mono text-[11px] text-accentx"><i class="w-2 h-2 rounded-full bg-accent pulse"></i>{{ __('All gateway protocols operational') }}</div></div>
<div class="md:col-span-7 grid grid-cols-2 sm:grid-cols-3 gap-8 text-[14px]">
<div><div class="font-mono text-[10.5px] uppercase tracking-[.16em] text-fg/45 mb-4">{{ __('Product') }}</div><ul class="grid gap-2.5 text-fg/75"><li><a href="{{ route('frontend.features') }}">{{ __('Features') }}</a></li><li><a href="{{ route('frontend.pricing') }}">{{ __('Pricing') }}</a></li><li><a href="{{ route('frontend.blog') }}">{{ __('Blog') }}</a></li><li><a href="{{ route('frontend.about') }}">{{ __('About') }}</a></li><li><a href="{{ route('frontend.contact') }}">{{ __('Contact') }}</a></li></ul></div>
<div><div class="font-mono text-[10.5px] uppercase tracking-[.16em] text-fg/45 mb-4">{{ __('Account') }}</div><ul class="grid gap-2.5 text-fg/75"><li><a href="{{ route('login') }}">{{ __('Log in') }}</a></li><li><a href="{{ route('register') }}">{{ __('Start free trial') }}</a></li></ul></div>
<div><div class="font-mono text-[10.5px] uppercase tracking-[.16em] text-fg/45 mb-4">{{ __('Trust & legal') }}</div><ul class="grid gap-2.5 text-fg/75"><li><a href="{{ legal_url('privacy') }}">{{ __('Privacy policy') }}</a></li><li><a href="{{ legal_url('terms') }}">{{ __('Terms of service') }}</a></li><li><a href="{{ legal_url('refund') }}">{{ __('Refund policy') }}</a></li></ul></div>
</div>
</div>
<div class="mt-16 pt-6 border-t border-fg/10 flex flex-col md:flex-row justify-between gap-3 font-mono text-[11px] text-fg/45"><span>© {{ date('Y') }} {{ $brandName }}.</span><span>{{ __('Independent technology provider · Not affiliated with Meta Platforms Inc.') }}</span></div>
</footer>
<!--/fc:global-->

<script src="{{ \App\Support\FrontendThemePalette::js('modern', 'frontend-modern.js') }}" defer></script>
{{-- Frontend editor bridge — only for an admin editing with ?fc_edit=1. --}}
@if (fc_editing())
<script src="{{ asset('js/frontend-editor-bridge.js') }}" data-save="{{ route('admin.frontend.draft') }}" data-csrf="{{ csrf_token() }}"></script>
@endif
@stack('scripts')
</body>
</html>
{!! \App\Support\FrontendThemePalette::apply(\App\Support\FrontendThemeEditable::process((string) ob_get_clean(), 'modern'), 'modern') !!}
