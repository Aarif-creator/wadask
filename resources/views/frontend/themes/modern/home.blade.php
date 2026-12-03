@extends('frontend.themes.modern.layout')
@section('title', brand_name() . ' — Every chat. One inbox. Zero markup.')
@section('content')

<!-- HERO -->
<section id="hero" class="relative min-h-screen pt-32 md:pt-36 pb-14 px-[4vw] overflow-hidden">
<div class="absolute inset-0 grid-bg pointer-events-none"></div>
<div class="absolute inset-0 hero-spot pointer-events-none"></div>
<div class="relative grid lg:grid-cols-12 gap-14 lg:gap-8 items-center">
<div class="lg:col-span-7">
<div class="inline-flex items-center gap-2.5 rounded-full border border-fg/12 bg-surface/70 pl-2 pr-4 py-1.5 text-[12px] font-semibold">
<span class="px-2 py-0.5 rounded-full bg-accent text-onaccent font-mono text-[10px] tracking-[.12em] uppercase">{{ __('Live') }}</span>
<span class="text-fg/75">{{ __('Official Meta Cloud API · QR · Twilio — one workspace') }}</span>
</div>
<h1 class="mt-7 font-display font-extrabold tracking-[-0.045em] leading-[.9] text-[clamp(52px,7.6vw,128px)]">
@foreach (['Every chat.', 'One inbox.', 'Zero markup.'] as $i => $line)
<span class="ln"><span style="transition-delay:{{ .05 + $i*.12 }}s" class="{{ $i === 2 ? 'text-accentx' : '' }}">{{ __($line) }}<span class="h-tk"><svg viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path class="tk2" d="M10.5 11.5l1.5 1.5L24 3.5"/></svg></span></span></span>
@endforeach
</h1>
<p class="mt-8 max-w-[560px] text-[17px] md:text-[18.5px] leading-[1.6] text-fg/70">{{ __('The WhatsApp & omnichannel CRM with zero per-seat fees. Run official Cloud API numbers, QR-linked phones, Instagram, Telegram and 7 more channels from one inbox — with BYOK AI copilots and strict workspace isolation.') }}</p>
<div class="mt-9 flex flex-wrap items-center gap-3">
<a href="{{ route('register') }}" class="mag inline-flex items-center gap-3 h-14 pl-7 pr-2 rounded-full bg-accent text-onaccent text-[15px] font-bold">{{ __('Launch 14-day free access') }}<span class="w-10 h-10 rounded-full bg-onaccent text-accent grid place-items-center"><svg width="13" height="13" viewBox="0 0 12 12"><path d="M2 10L10 2M10 2H4M10 2V8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span></a>
<a href="#flow" class="inline-flex items-center gap-3 h-14 px-6 rounded-full border border-fg/15 hover:border-fg/40 text-[15px] font-semibold transition"><span class="w-7 h-7 rounded-full bg-fg text-base grid place-items-center"><svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><path d="M7 4v16l13-8z"/></svg></span>{{ __('See it run') }}</a>
</div>
<div class="mt-9 flex flex-wrap gap-x-6 gap-y-2 font-mono text-[11.5px] text-fg/55">
@foreach (['No credit card','Unlimited agents','Self-hosted or cloud','Meta Tech Provider'] as $chip)<span class="flex items-center gap-2"><i class="w-1.5 h-1.5 rounded-full bg-accent"></i>{{ __($chip) }}</span>@endforeach
</div>
</div>
<div class="lg:col-span-5 relative">
<div class="relative mx-auto w-full max-w-[440px]">
<div class="rounded-[30px] border border-fg/10 bg-surface glow-shadow overflow-hidden">
<div class="flex items-center gap-3 px-5 py-4 border-b border-fg/10">
<span class="relative w-10 h-10 rounded-full grid place-items-center text-white text-[12px] font-bold" style="background:linear-gradient(45deg,#F58529,#DD2A7B,#8134AF)">MP<span class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 rounded-full bg-accent ring-2 ring-surface"></span></span>
<div class="min-w-0 flex-1"><div class="text-[14.5px] font-semibold leading-none">Maya Patel</div><div id="chatStatus" class="text-[11.5px] text-fg/55 mt-1.5">{{ __('via Instagram DM · online') }}</div></div>
<span class="font-mono text-[10px] tracking-[.14em] uppercase px-2.5 py-1 rounded-full border border-accent/40 text-accentx">AI on</span>
</div>
<div id="chatBody" class="chat-bg h-[400px] md:h-[440px] px-4 py-4 flex flex-col justify-end gap-2 overflow-hidden"></div>
<div class="flex items-center gap-2 px-3 py-3 border-t border-fg/10">
<div class="flex-1 h-11 rounded-full bg-fg/[.06] px-4 flex items-center text-[13px] text-fg/45">{{ __('Type a message…') }}</div>
<span class="w-11 h-11 rounded-full bg-accent text-onaccent grid place-items-center"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M3 20l18-8L3 4v6l12 2-12 2z"/></svg></span>
</div>
</div>
<div class="fl1 hidden lg:flex absolute -left-24 top-14 items-center gap-3 rounded-2xl border border-fg/12 bg-surface/90 backdrop-blur px-4 py-3 shadow-2xl">
<span class="w-9 h-9 rounded-xl bg-accent/15 text-accentx grid place-items-center"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 11l18-7-7 18-2.5-8.5z"/></svg></span>
<div><div class="text-[12.5px] font-semibold flex items-center gap-1.5">42,100 {{ __('delivered') }}<svg class="w-4 h-[11px] text-tick" viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg></div><div class="font-mono text-[10px] text-fg/50 uppercase tracking-[.1em]">Black Friday VIP wave</div></div>
</div>
<div class="fl2 hidden lg:flex absolute -right-10 top-[42%] items-center gap-3 rounded-2xl border border-fg/12 bg-surface/90 backdrop-blur px-4 py-3 shadow-2xl">
<span class="w-9 h-9 rounded-full bg-fg text-base grid place-items-center text-[11px] font-bold">DK</span>
<div><div class="text-[12.5px] font-semibold">{{ __('Dana K. joined') }}</div><div class="font-mono text-[10px] text-fg/50 uppercase tracking-[.1em]">{{ __('avg reply 41s') }}</div></div>
</div>
<div class="fl3 hidden lg:flex absolute -left-14 -bottom-6 items-center gap-2.5 rounded-full border border-fg/12 bg-surface/90 backdrop-blur pl-3 pr-4 py-2.5 shadow-2xl">
<span class="w-2 h-2 rounded-full bg-accent pulse"></span><span class="font-mono text-[11px] tracking-[.06em]">cart_recovery_v2 · running</span>
</div>
<div id="toast" class="absolute -right-4 md:-right-8 -bottom-8 flex items-center gap-3 rounded-2xl bg-accent text-onaccent px-4 py-3 shadow-2xl">
<span class="font-display text-[22px] font-extrabold leading-none">+$28</span><span class="text-[11.5px] font-semibold leading-tight">{{ __('recovered') }}<br>{{ __('by flow') }}</span>
</div>
</div>
</div>
</div>
<div class="relative mt-20 flex flex-wrap items-end justify-between gap-6 border-t border-fg/10 pt-6">
<div class="font-mono text-[11px] tracking-[.18em] uppercase text-fg/50">{{ __('Trusted by 4,200+ businesses · 240M+ messages a month') }}</div>
<a href="#converge" class="group flex items-center gap-3 font-mono text-[11px] tracking-[.18em] uppercase text-fg/60 hover:text-fg">{{ __('Scroll') }}<span class="w-10 h-10 rounded-full border border-fg/20 grid place-items-center group-hover:bg-fg group-hover:text-base transition"><svg width="12" height="12" viewBox="0 0 12 12"><path d="M6 1v10M6 11L1.5 6.5M6 11l4.5-4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span></a>
</div>
</section>

<!-- TAPES -->
<section class="relative py-14 overflow-hidden" aria-label="Channels">
<div class="w-[112vw] -ml-[6vw] -rotate-[2.5deg] bg-accent text-onaccent py-4 overflow-hidden">
<div class="mq font-display font-extrabold uppercase text-[24px] md:text-[30px] tracking-[-0.01em]" style="--d:44s">
@for ($i = 0; $i < 2; $i++)<div class="flex items-center gap-8 pr-8 whitespace-nowrap" @if($i)aria-hidden="true"@endif>@foreach(['WhatsApp Cloud API','WhatsApp QR','Twilio WhatsApp','Instagram','Messenger','Telegram','LINE','WeChat','Viber','TikTok','SMS'] as $c)<span>{{ $c }}</span><span>✦</span>@endforeach</div>@endfor
</div>
</div>
<div class="w-[112vw] -ml-[6vw] rotate-[1.8deg] -mt-8 bg-fg text-base py-4 overflow-hidden">
<div class="mq rev font-mono font-bold uppercase text-[13px] md:text-[14px] tracking-[.22em]" style="--d:52s">
@for ($i = 0; $i < 2; $i++)<div class="flex items-center gap-10 pr-10 whitespace-nowrap" @if($i)aria-hidden="true"@endif>@foreach(['Zero per-seat fees','BYOK AI copilots','Anti-ban pacing','Self-hosted or cloud','Unlimited agents','Workspace isolation'] as $c)<span>{{ __($c) }}</span><span class="text-tick">✓✓</span>@endforeach</div>@endfor
</div>
</div>
</section>

<!-- CONVERGE -->
<section id="converge" class="relative" style="height:260vh">
<div class="sticky top-0 h-screen overflow-hidden">
<div class="absolute inset-0 grid-bg pointer-events-none"></div>
<div class="absolute inset-x-0 top-[11vh] text-center px-[4vw] z-10 pointer-events-none">
<div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">// {{ __('11 channels · 3 WhatsApp engines') }}</div>
<h2 class="mt-4 font-display font-extrabold tracking-[-0.04em] leading-[.92] text-[clamp(38px,5.6vw,88px)]">{{ __('Eleven apps.') }} <span class="text-fg/35">{{ __('One switchboard.') }}</span></h2>
</div>
@foreach ([['WA','#25D366','Cloud API',-38,-20],['QR','#128C7E','WhatsApp QR',-31,6],['TW','#F22F46','Twilio WhatsApp',-40,27],['IG','linear-gradient(45deg,#F58529,#DD2A7B,#8134AF)','Instagram',-17,31],['VB','#7360F2','Viber',-22,-24],['FB','#0084FF','Messenger',33,-21],['TG','#229ED9','Telegram',40,3],['LN','#06C755','LINE',31,27],['WX','#07C160','WeChat',14,32],['TT','#111','TikTok',21,-25],['SMS','#3E5C4E','SMS fallback',-1,35]] as $t)
<div class="cv-tile" data-x="{{ $t[3] }}" data-y="{{ $t[4] }}"><span class="ch" style="background:{{ $t[1] }}">{{ $t[0] }}</span>{{ $t[2] }}</div>
@endforeach
<div id="cvHub" class="w-[min(440px,88vw)] rounded-[26px] border border-fg/12 bg-surface p-5 glow-shadow">
<div class="flex items-center justify-between pb-4 border-b border-fg/10">
<div><div class="font-display text-[21px] font-bold leading-none">{{ __('Unified inbox') }}</div><div class="font-mono text-[10px] tracking-[.14em] uppercase text-fg/50 mt-2">{{ __('Same queue · same flows · same ledger') }}</div></div>
<div class="text-right"><div class="font-display text-[36px] font-extrabold leading-none"><span id="cvN">11</span><span class="text-accentx">→1</span></div><div class="font-mono text-[9.5px] tracking-[.14em] uppercase text-fg/50 mt-1">{{ __('apps to open') }}</div></div>
</div>
@foreach ([['IG','linear-gradient(45deg,#F58529,#DD2A7B,#8134AF)','Maya Patel','Is the essential tee still in M?','now'],['WA','#25D366','Rahul Mehta','Can I change my delivery address?','1m'],['TG','#229ED9','Leo Fischer','Invoice #2291 received, thanks!','4m'],['FB','#0084FF','Ana Souza','Do you ship to Lisbon?','9m'],['LN','#06C755','Kenji Mori','Booking for Saturday confirmed','12m']] as $i => $r)
<div class="cv-row flex items-center gap-3 py-3 {{ $loop->last ? 'pt-3' : 'border-b border-fg/[.07]' }}"><span class="ch" style="background:{{ $r[1] }}">{{ $r[0] }}</span><div class="min-w-0 flex-1"><div class="text-[13.5px] font-semibold">{{ $r[2] }}</div><div class="text-[12px] text-fg/55 truncate">{{ $r[3] }}</div></div><span class="font-mono text-[10px] text-fg/45">{{ $r[4] }}</span></div>
@endforeach
</div>
</div>
</section>

<!-- ENGINES -->
<section id="engines" class="relative px-[4vw] py-28 md:py-36">
<div class="grid lg:grid-cols-12 gap-8 items-end rv">
<div class="lg:col-span-8">
<div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">// {{ __('Architecture · 5 core engines') }}</div>
<h2 class="mt-4 font-display font-extrabold tracking-[-0.04em] leading-[.92] text-[clamp(40px,6vw,96px)]">{{ __('Everything you need.') }}<br><span class="text-fg/35">{{ __("Nothing you don't.") }}</span></h2>
</div>
<p class="lg:col-span-4 text-[16px] leading-relaxed text-fg/65">{{ __('Designed from the ground up for high-transaction, messaging-first businesses. Each engine auto-plays below — tap any to jump.') }}</p>
</div>
<div class="mt-12 grid grid-cols-5 gap-3 md:gap-6 overflow-x-auto rv">
@foreach (['Chat management','Automation','Broadcasting','Analytics','Team'] as $i => $tab)
<button class="eng-t {{ $i === 0 ? 'on' : '' }}" data-i="{{ $i }}"><span class="font-mono text-[11px] text-accentx">0{{ $i+1 }}</span><span class="block mt-1 text-[13px] md:text-[16px] font-semibold">{{ __($tab) }}</span><span class="bar"><i></i></span></button>
@endforeach
</div>
<div class="mt-10 rv">
@include('frontend.themes.modern._engine-panes')
</div>
</section>

<!-- FLOW STUDIO -->
<section id="flow" class="relative mx-[2vw] rounded-[40px] border border-fg/10 bg-surface overflow-hidden">
<div class="absolute inset-0 chat-bg opacity-60 pointer-events-none"></div>
<div class="relative px-[3vw] py-20 md:py-24">
<div class="grid lg:grid-cols-12 gap-8 items-end rv">
<div class="lg:col-span-7"><div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">// {{ __('Visual flow studio') }}</div><h2 class="mt-4 font-display font-extrabold tracking-[-0.04em] leading-[.92] text-[clamp(40px,5.6vw,88px)]">{{ __('Describe it.') }}<br><span class="text-accentx">{{ __('Watch it build.') }}</span></h2></div>
<p class="lg:col-span-5 text-[16px] leading-relaxed text-fg/65">{{ __('Sales funnels, support triage and abandoned-cart journeys in minutes without code. Type a prompt and the AI drafts the flow — then simulate live executions before you publish.') }}</p>
</div>
<div class="mt-10 flex flex-col md:flex-row md:items-center gap-3 rounded-2xl border border-fg/12 bg-base/60 p-2 pl-5 rv">
<span class="font-mono text-[11px] uppercase tracking-[.14em] text-accentx shrink-0">AI ›</span>
<span class="flex-1 min-h-[24px] text-[15px] md:text-[16px] font-medium"><span id="flowPrompt"></span><span class="pulse">|</span></span>
<span id="flowStatus" class="shrink-0 font-mono text-[11px] uppercase tracking-[.12em] px-4 py-3 rounded-xl bg-fg/[.07] text-fg/60">{{ __('Waiting…') }}</span>
</div>
<div id="flowCanvas" class="relative mt-6 flex flex-col gap-3 xl:block xl:aspect-[2/1] rv">
<svg class="hidden xl:block absolute inset-0 w-full h-full" viewBox="0 0 1600 800" aria-hidden="true">
<path id="fc1" class="cable" d="M285 400H355"/><path id="fc2" class="cable" d="M605 400H675"/><path id="fc3" class="cable" d="M925 400C995 400 990 200 1060 200"/><path id="fc4" class="cable" d="M925 400C995 400 990 600 1060 600"/><path id="fc5" class="cable" d="M1300 200C1335 200 1330 400 1365 400"/><path id="fc6" class="cable" d="M1300 600C1335 600 1330 400 1365 400"/>
@foreach (['fc1'=>'1.3s;0s','fc2'=>'1.3s;.3s','fc3'=>'1.8s;.6s','fc4'=>'1.8s;.9s','fc5'=>'1.5s;1.2s','fc6'=>'1.5s;1.5s'] as $p => $dur)@php [$d,$b]=explode(';',$dur);@endphp<circle r="7" class="pkt"><animateMotion dur="{{ $d }}" begin="{{ $b }}" repeatCount="indefinite"><mpath href="#{{ $p }}"/></animateMotion></circle>@endforeach
</svg>
@foreach ([['Trigger','01','Shopify cart abandoned','Webhook · 1,420 today',0,'10%','50%',''],['Delay','02','Wait 45 minutes','Filter cart total > $50',1,'30%','50%',''],['AI node','03','Sentiment & VIP check','Tenant BYOK · no admin burn',2,'50%','50%',''],['Branch A','04','VIP · 20% off code','Interactive catalog',3,'73.75%','25%',''],['Branch B','05','Standard · free shipping','1-click "Complete order"',3,'73.75%','75%','']] as $n)
<div class="fnode rounded-2xl border border-fg/12 bg-base p-4" data-step="{{ $n[4] }}" style="left:{{ $n[5] }};top:{{ $n[6] }}"><div class="flex items-center justify-between"><span class="font-mono text-[10px] uppercase tracking-[.14em] text-accentx">{{ __($n[0]) }}</span><span class="font-mono text-[10px] text-fg/45">{{ $n[1] }}</span></div><div class="mt-2 text-[14px] font-semibold leading-snug">{{ __($n[2]) }}</div><div class="mt-1 text-[12px] text-fg/55">{{ __($n[3]) }}</div></div>
@endforeach
<div class="fnode rounded-2xl border border-accent/50 bg-accent/10 p-4" data-step="4" style="left:93%;top:50%;width:12.5%"><div class="font-mono text-[10px] uppercase tracking-[.14em] text-accentx">{{ __('Result') }}</div><div class="mt-2 text-[14px] font-semibold leading-snug flex items-center gap-1.5">{{ __('Delivered') }}<svg class="w-4 h-[11px] text-tick" viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg></div><div class="mt-1 text-[12px] text-accentx">$18,400 / 30d</div></div>
</div>
<div class="mt-8 grid grid-cols-2 md:grid-cols-4 gap-px rounded-2xl overflow-hidden border border-fg/10 bg-fg/10 rv">
@foreach ([['24/sec','Live executions'],['3,118','Carts recovered'],['2.8x','Conversion lift'],['22s','Prompt to flow']] as $i => $s)
<div class="bg-surface p-5"><div class="font-display text-[30px] font-extrabold {{ $loop->last ? 'text-accentx' : '' }}" @if($loop->first)id="execN"@endif>{{ $s[0] }}</div><div class="font-mono text-[10px] uppercase tracking-[.14em] text-fg/50">{{ __($s[1]) }}</div></div>
@endforeach
</div>
</div>
</section>

<!-- BROADCAST -->
<section id="broadcast" class="px-[4vw] py-28 md:py-36">
<div class="grid lg:grid-cols-12 gap-12 items-center">
<div class="lg:col-span-5 rv">
<div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">// {{ __('Enterprise campaigns') }}</div>
<h2 class="mt-4 font-display font-extrabold tracking-[-0.04em] leading-[.92] text-[clamp(40px,5vw,80px)]">{{ __('50,000 messages.') }}<br><span class="text-fg/35">{{ __('Zero rating burn.') }}</span></h2>
<p class="mt-6 text-[16px] leading-relaxed text-fg/65">{{ __('The multi-tier dispatcher adjusts send rates to your Meta phone quality rating. Dynamic variables, spintax and automatic unsubscribe handling keep your numbers green.') }}</p>
<ul class="mt-7 grid gap-3 text-[14.5px]">
@foreach (['Per-recipient timezone delivery — 9:00 AM local, everywhere','Auto-pause if recipient block rate exceeds 0.2%','CSV import with 30+ custom fields and audience filters'] as $li)
<li class="flex gap-3"><span class="w-6 h-6 shrink-0 rounded-full bg-accent text-onaccent grid place-items-center text-[12px] font-bold">✓</span>{{ __($li) }}</li>
@endforeach
</ul>
</div>
<div class="lg:col-span-7 rv">
<div class="spot rounded-[30px] border border-fg/10 bg-surface p-6 md:p-8">
<div class="flex flex-wrap items-start justify-between gap-3 pb-5 border-b border-fg/10">
<div><div class="font-display text-[22px] font-bold">Black Friday VIP wave</div><div class="font-mono text-[11px] text-fg/50 mt-1">{{ __('Meta WABA official channel · simulator') }}</div></div>
<span id="bcState" class="font-mono text-[10.5px] uppercase tracking-[.14em] px-3 py-1.5 rounded-full border border-fg/15 text-fg/60">{{ __('Ready') }}</span>
</div>
<div class="mt-6 grid md:grid-cols-2 gap-6">
<div><div class="flex justify-between text-[13px] mb-3"><span class="text-fg/60">{{ __('Audience') }}</span><span class="font-semibold" id="bcAudV">42,100</span></div><input id="bcAud" type="range" min="1000" max="100000" step="100" value="42100" aria-label="Audience size"></div>
<div><div class="text-[13px] text-fg/60 mb-2">{{ __('Pacing') }}</div><div class="seg"><button data-pace="10">{{ __('Safe · 10/s') }}</button><button data-pace="25" class="on">{{ __('Balanced · 25/s') }}</button><button data-pace="60">{{ __('Turbo · 60/s') }}</button></div></div>
</div>
<div class="mt-6 grid grid-cols-3 gap-3">
<div class="rounded-2xl bg-fg/[.05] p-4"><div class="font-mono text-[10px] uppercase tracking-[.12em] text-fg/50">ETA</div><div class="font-display text-[24px] font-extrabold mt-1" id="bcEta">28 min</div></div>
<div class="rounded-2xl bg-fg/[.05] p-4"><div class="font-mono text-[10px] uppercase tracking-[.12em] text-fg/50">{{ __('Quality') }}</div><div class="font-display text-[24px] font-extrabold mt-1 text-accentx">HIGH</div></div>
<div class="rounded-2xl bg-fg/[.05] p-4"><div class="font-mono text-[10px] uppercase tracking-[.12em] text-fg/50">{{ __('Block rate') }}</div><div class="font-display text-[24px] font-extrabold mt-1">0.04%</div></div>
</div>
<div id="bcDots" class="mt-6" aria-hidden="true"></div>
<div class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-3">
@foreach ([['Sent','bcS','0',''],['Delivered','bcD','0','text-accentx'],['Read','bcR','0','text-tick'],['Revenue','bcRev','$0','']] as $m)
<div><div class="font-mono text-[10px] uppercase tracking-[.12em] text-fg/50">{{ __($m[0]) }}</div><div class="font-display text-[26px] font-extrabold {{ $m[3] }}" id="{{ $m[1] }}">{{ $m[2] }}</div></div>
@endforeach
</div>
<div class="mt-5 h-2 rounded-full bg-fg/10 overflow-hidden"><div id="bcBar" class="h-full w-0 rounded-full bg-accent transition-[width] duration-100"></div></div>
<div class="mt-6 flex flex-wrap items-center justify-between gap-4">
<span id="bcNote" class="text-[12.5px] text-fg/55 max-w-sm">{{ __('Balanced pacing keeps your rating green at scale.') }}</span>
<button id="bcGo" class="mag inline-flex items-center gap-2 h-12 px-6 rounded-full bg-fg text-base text-[14px] font-bold">{{ __('Launch wave') }}<svg width="12" height="12" viewBox="0 0 12 12"><path d="M2 10L10 2M10 2H4M10 2V8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
</div>
</div>
</div>
</div>
</section>

<!-- NUMBERS -->
<section class="bg-fg text-base px-[4vw] py-24 md:py-32 overflow-hidden">
<div class="grid lg:grid-cols-12 gap-10 items-end">
<div class="lg:col-span-6 rv"><div class="font-mono text-[11px] tracking-[.26em] uppercase opacity-60">// {{ __('Numbers that compound') }}</div><h2 class="mt-4 font-display font-extrabold tracking-[-0.04em] leading-[.92] text-[clamp(40px,5.4vw,84px)]">{{ __('Growth you can set a watch to.') }}</h2></div>
<div class="lg:col-span-6 lg:text-right rv"><div class="font-mono text-[11px] tracking-[.2em] uppercase opacity-60">{{ __('Messages processed monthly') }}</div><div class="font-display font-extrabold tracking-[-0.05em] leading-none text-[clamp(80px,12vw,200px)]"><span class="cnt" data-to="240">240</span>M<span class="text-accent">+</span></div></div>
</div>
<div class="mt-14 grid grid-cols-2 md:grid-cols-4 border-t border-base/20">
@foreach ([['4,218','','Active workspaces'],['99.4','%','Delivery rate','1'],['18','s','Median first reply','', '&lt;'],['34','%','Revenue lift · 90 days','','+']] as $s)
<div class="pt-6 pr-6 rv"><div class="font-display text-[44px] md:text-[56px] font-extrabold leading-none">{!! $s[4] ?? '' !!}<span class="cnt" data-to="{{ $s[0] }}" @if(!empty($s[3]))data-dec="1"@endif>{{ $s[0] }}</span>{{ $s[1] }}</div><div class="mt-2 font-mono text-[11px] uppercase tracking-[.14em] opacity-60">{{ __($s[2]) }}</div></div>
@endforeach
</div>
</section>

<!-- COMPARE -->
<section id="compare" class="px-[4vw] py-28 md:py-36">
<div class="grid lg:grid-cols-12 gap-8 items-end rv">
<div class="lg:col-span-8"><div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">// {{ __('Transparent comparison') }}</div><h2 class="mt-4 font-display font-extrabold tracking-[-0.04em] leading-[.92] text-[clamp(40px,6vw,96px)]">{{ __('Stop paying') }}<br><span class="text-fg/35">{{ __('the seat tax.') }}</span></h2></div>
<p class="lg:col-span-4 text-[16px] leading-relaxed text-fg/65">{{ __('Why teams switch: no per-seat fees and no per-message surcharges. Drag the sliders to see what you keep.') }}</p>
</div>
<div class="mt-12 grid lg:grid-cols-12 gap-5">
<div class="lg:col-span-5 rounded-[30px] bg-accent text-onaccent p-7 md:p-9 flex flex-col rv">
<div class="grid gap-7">
<div><div class="flex justify-between text-[14px] font-semibold mb-3"><span>{{ __('Agents on your team') }}</span><span id="svAgV">8</span></div><input id="svAg" type="range" min="1" max="50" value="8" aria-label="Agents"></div>
<div><div class="flex justify-between text-[14px] font-semibold mb-3"><span>{{ __('Messages per month') }}</span><span id="svMsV">40,000</span></div><input id="svMs" type="range" min="1000" max="200000" step="1000" value="40000" aria-label="Messages per month"></div>
</div>
<div class="mt-10 pt-6 border-t border-onaccent/20">
<div class="font-mono text-[11px] uppercase tracking-[.16em] opacity-70">{{ __('You keep, every year') }}</div>
<div class="font-display font-extrabold tracking-[-0.04em] leading-none text-[clamp(56px,7vw,104px)] mt-2" id="svY">$7,200</div>
<div class="text-[12.5px] opacity-70 mt-3">{{ __('Estimate uses typical competitor fees of $25/agent/month and $0.01/message.') }}</div>
</div>
</div>
<div class="lg:col-span-7 rounded-[30px] border border-fg/10 bg-surface p-7 md:p-9 rv">
<div class="grid gap-5">
<div><div class="flex justify-between text-[13.5px] mb-2"><span class="font-semibold">{{ __('Typical SaaS · seats + markup') }}</span><span class="font-mono" id="svC">$600/mo</span></div><div class="h-4 rounded-full bg-fg/[.07] overflow-hidden"><div id="svCBar" class="h-full rounded-full bg-fg/70 transition-[width] duration-500" style="width:30%"></div></div></div>
<div><div class="flex justify-between text-[13.5px] mb-2"><span class="font-semibold text-accentx">{{ brand_name() }} · seats + markup</span><span class="font-mono text-accentx">$0/mo</span></div><div class="h-4 rounded-full bg-fg/[.07] overflow-hidden"><div class="h-full w-[1.5%] rounded-full bg-accent"></div></div></div>
</div>
<div class="mt-8 divide-y divide-fg/10 text-[14px]">
<div class="grid grid-cols-3 gap-3 pb-3 font-mono text-[10.5px] uppercase tracking-[.12em] text-fg/50"><span>{{ __('Capability') }}</span><span class="text-accentx">{{ brand_name() }}</span><span>{{ __('Typical SaaS') }}</span></div>
@foreach ([['Per-message markup','$0.00','+$0.005–0.02 / msg'],['Team seats','Unlimited','$15–35 / agent / mo'],['QR web numbers','Supported','Not supported'],['BYOK AI scoping','Workspace isolation','Shared pool markups'],['Self-hosted','Docker Compose','Cloud only']] as $row)
<div class="grid grid-cols-3 gap-3 py-3.5"><span class="font-semibold">{{ __($row[0]) }}</span><span class="text-accentx font-semibold">{{ __($row[1]) }}</span><span class="text-fg/60">{{ __($row[2]) }}</span></div>
@endforeach
</div>
</div>
</div>
</section>

@include('frontend.themes.modern._faq')
@include('frontend.themes.modern._cta')
@endsection
