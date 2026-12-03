@extends('frontend.themes.pulse.layout')
@section('title', brand_name() . ' — ' . __('Every dot is a message.'))
@section('pulse-home', '1')
@php
    $brandName = brand_name();
    $waDigits = preg_replace('/\D+/', '', (string) site_info('whatsapp', ''));
    $waLink = $waDigits !== '' ? 'https://wa.me/' . $waDigits : route('frontend.contact');
@endphp
@section('content')
<!-- HERO -->
<section id="hero" data-rc="Hello" class="relative h-[100svh] min-h-[640px] overflow-hidden">
<canvas id="mx" class="absolute inset-0 w-full h-full" aria-hidden="true"></canvas>
<div class="absolute inset-x-0 bottom-0 h-[60%] bg-gradient-to-t from-ink via-ink/85 to-transparent pointer-events-none"></div>
<h1 class="sr-only">{{ __('Every chat. One inbox. Zero markup. The omnichannel WhatsApp CRM.') }}</h1>
<div class="absolute top-[88px] left-[4vw] ml !text-[10px] text-fg/45 flex items-center gap-3 pointer-events-none"><span id="mxIdx">01 / 03</span><span class="w-8 h-px bg-fg/30"></span><span>{{ __('Every dot is a message') }}</span></div>
<div class="absolute top-[88px] right-[4vw] hidden md:block ml !text-[10px] text-fg/45 pointer-events-none">{{ __('Move to light the board · click to ping') }}</div>
<div class="absolute inset-x-0 bottom-0 px-[4vw] pb-9 md:pb-12">
<div class="grid lg:grid-cols-12 gap-8 items-end">
<div class="lg:col-span-7">
<div class="rc"></div>
<p class="mt-4 font-display font-bold text-[clamp(28px,3.3vw,52px)] leading-[1.02] tracking-[-0.035em] max-w-[20ch]">{{ __('The WhatsApp CRM that hears every channel at once.') }}</p>
<p class="mt-4 max-w-[560px] text-[16px] md:text-[17px] leading-[1.6] text-fg/65">{{ __('Official Cloud API, QR-linked phones, Instagram, Telegram and seven more channels in one inbox. BYOK AI copilots, unlimited agents, zero per-seat fees.') }}</p>
<div class="mt-7 flex flex-wrap gap-3">
<a href="{{ route('register') }}" class="inline-flex items-center gap-3 h-14 pl-7 pr-2 rounded-full bg-wa text-onwa text-[15px] font-bold hover:bg-fg transition">{{ __('Start 14 days free') }}<span class="w-10 h-10 rounded-full bg-onwa text-wa grid place-items-center"><svg width="13" height="13" viewBox="0 0 12 12"><path d="M2 10L10 2M10 2H4M10 2V8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span></a>
<a href="#observatory" class="inline-flex items-center h-14 px-6 rounded-full border border-fg/20 hover:border-fg/50 text-[15px] font-semibold transition">{{ __('See the live network') }}</a>
</div>
</div>
<div class="hidden lg:block lg:col-span-5 lg:justify-self-end w-full max-w-[420px]">
<div class="rounded-2xl border border-fg/12 bg-ink/70 backdrop-blur p-5">
<div class="flex items-center justify-between ml !text-[10px] text-fg/50"><span class="flex items-center gap-2"><i class="w-1.5 h-1.5 rounded-full bg-wa blink"></i>{{ __('Live intake') }}</span><span>{{ __('11 / 11 channels') }}</span></div>
<div class="mt-3 flex items-end justify-between gap-4"><div class="font-display font-extrabold text-[44px] leading-none"><span id="heroRx">92.6</span><span class="text-[17px] text-fg/50 font-semibold"> {{ __('msg/s') }}</span></div><canvas id="spark" class="w-[150px] h-[44px]"></canvas></div>
<div class="mt-4 pt-4 border-t border-fg/10 grid grid-cols-3 gap-3">
<div><div class="font-display font-bold text-[20px]">17.6s</div><div class="ml !text-[9px] text-fg/45 mt-1">{{ __('P50 reply') }}</div></div>
<div><div class="font-display font-bold text-[20px]">99.4%</div><div class="ml !text-[9px] text-fg/45 mt-1">{{ __('Delivered') }}</div></div>
<div><div class="font-display font-bold text-[20px] text-wa">$0</div><div class="ml !text-[9px] text-fg/45 mt-1">{{ __('Seat fees') }}</div></div>
</div>
</div>
</div>
</div>
</div>
</section>

<!-- CHAOS -->
<section id="chaos" data-rc="Monday" class="paper relative bg-paper text-pk">
<div class="px-[4vw] pt-24 md:pt-32">
<div class="grid lg:grid-cols-12 gap-8 items-end">
<div class="lg:col-span-8"><div class="rc"></div><h2 class="ph mt-5 font-display font-extrabold tracking-[-0.045em] leading-[.92] text-[clamp(40px,6vw,100px)]">{{ __('Monday, 9:04 AM.') }} <span class="text-[#C81E1E]">{{ __('Unread everywhere.') }}</span></h2></div>
<div class="lg:col-span-4"><p class="text-[16px] leading-relaxed text-pk/65 rv">{{ __('Eleven apps, eleven badge counts and one team switching tabs all morning. Flip the switch to run the same morning through one queue.') }}</p>
<div class="seg mt-6 rv"><button id="cBefore" class="on">{{ __('Before') }}</button><button id="cAfter">{{ __('With :brand', ['brand' => $brandName]) }}</button></div></div>
</div>
</div>
<div id="cx" data-m="0" class="cx relative mt-10 mx-[2vw] rounded-[28px] border border-pk/10 bg-[#F7F8F4] p-3 md:p-5 rv">
<div class="bf" id="cxB"></div>
<div class="af" id="cxA">
<div class="grid lg:grid-cols-[210px_minmax(0,1fr)_240px] gap-4">
<aside id="uiSide" class="hidden lg:flex flex-col gap-0.5 rounded-2xl bg-white border border-pk/10 p-4 text-[13px]"></aside>
<div class="rounded-2xl border border-pk/10 bg-white overflow-hidden">
<div class="flex items-center justify-between gap-3 px-4 md:px-5 py-4 border-b border-pk/10"><div><div class="font-display font-extrabold text-[20px] leading-none">{{ __('Unified inbox') }}</div><div class="ml !text-[9.5px] text-pk/50 mt-2">{{ __('All 11 channels · oldest first') }}</div></div><span class="ml !text-[10px] text-wad flex items-center gap-2"><i class="w-1.5 h-1.5 rounded-full bg-wa blink"></i><span id="uiOpen">64</span>&nbsp;open · 0 missed</span></div>
<div id="uiList" class="h-[436px] overflow-hidden"></div>
</div>
<div class="hidden lg:grid gap-3 content-start">
<div class="rounded-2xl bg-white border border-pk/10 p-4"><div class="ml !text-[9px] text-pk/50">{{ __('Within SLA') }}</div><div class="font-display font-extrabold text-[30px] leading-none mt-2 text-wad">100%</div></div>
<div class="rounded-2xl bg-white border border-pk/10 p-4"><div class="ml !text-[9px] text-pk/50">{{ __('Avg first reply') }}</div><div class="font-display font-extrabold text-[30px] leading-none mt-2">41s</div></div>
<div class="rounded-2xl bg-white border border-pk/10 p-4"><div class="ml !text-[9px] text-pk/50">{{ __('Agents online') }}</div><div class="font-display font-extrabold text-[30px] leading-none mt-2">6 / 6</div></div>
<div class="rounded-2xl bg-pk text-paper p-4"><div class="ml !text-[9px] text-paper/55">{{ __('Replied today') }}</div><div class="font-display font-extrabold text-[30px] leading-none mt-2" id="uiDone">1,284</div></div>
</div>
</div>
</div>
</div>
<div class="px-[4vw] pt-10 pb-24 md:pb-32 grid grid-cols-1 sm:grid-cols-3 gap-6">
<div class="border-t-2 border-pk pt-4 rv"><div class="ml !text-[10px] text-pk/55">{{ __('Apps open') }}</div><div class="font-display font-extrabold text-[clamp(44px,5vw,76px)] leading-none mt-3" id="cApps">11</div></div>
<div class="border-t-2 border-pk pt-4 rv"><div class="ml !text-[10px] text-pk/55" id="cUL">{{ __('Unread') }}</div><div class="font-display font-extrabold text-[clamp(44px,5vw,76px)] leading-none mt-3 text-[#C81E1E] transition-colors" id="cUnread">0</div></div>
<div class="border-t-2 border-pk pt-4 rv"><div class="ml !text-[10px] text-pk/55">{{ __('First reply') }}</div><div class="font-display font-extrabold text-[clamp(44px,5vw,76px)] leading-none mt-3" id="cReply">4h 12m</div></div>
</div>
</section>

<!-- OBSERVATORY -->
<section id="observatory" data-rc="Observatory" class="relative px-[4vw] py-24 md:py-32">
<div class="grid lg:grid-cols-12 gap-8 items-end">
<div class="lg:col-span-8"><div class="rc"></div><h2 class="ph mt-5 font-display font-extrabold tracking-[-0.045em] leading-[.92] text-[clamp(40px,6vw,100px)]">{{ __('240 million messages a month.') }} <span class="text-fg/35">{{ __('Watch them move.') }}</span></h2></div>
<p class="lg:col-span-4 text-[16px] leading-relaxed text-fg/60 rv">{{ __('The :brand network, rendered as it runs. Every bar, cell and falling dot below is message traffic, visualised from 30-day network averages.', ['brand' => $brandName]) }}</p>
</div>

<div class="mt-14 rounded-[28px] border border-fg/10 bg-panel p-6 md:p-10 rv">
<div class="grid lg:grid-cols-12 gap-8 lg:gap-12">
<div class="lg:col-span-5 flex flex-col justify-between">
<div class="font-display font-bold text-[clamp(22px,2.2vw,32px)] tracking-[-0.02em] leading-tight">{{ __('Since you arrived') }} <span id="since" class="font-mono text-wa">00:00</span> {{ __('ago, :brand routed', ['brand' => $brandName]) }}</div>
<div class="font-display font-extrabold tracking-[-0.05em] text-[clamp(56px,8vw,150px)] my-6"><span id="routed" class="odo">0</span></div>
<div class="font-display font-bold text-[clamp(22px,2.2vw,32px)] tracking-[-0.02em] text-fg/40">{{ __('messages across 11 channels.') }}</div>
</div>
<div class="lg:col-span-7 grid gap-6 content-start">
<div>
<div class="flex items-center justify-between gap-3 ml !text-[10px] text-fg/50"><span>{{ __('Split by channel · since you arrived') }}</span><span class="text-wa flex items-center gap-2"><i class="w-1.5 h-1.5 rounded-full bg-wa blink"></i>{{ __('Live') }}</span></div>
<div id="splitBar" class="mt-3 h-3.5 rounded-full overflow-hidden flex bg-fg/5"></div>
<div id="splitLeg" class="mt-4 grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-x-5 gap-y-2.5"></div>
</div>
<div class="rounded-2xl border border-fg/10 overflow-hidden">
<div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-fg/10 ml !text-[10px] text-fg/50"><span class="flex items-center gap-2"><i class="w-1.5 h-1.5 rounded-full bg-wa blink"></i>{{ __('Live routing log') }}</span><span>{{ __('p50 routing 41ms') }}</span></div>
<div id="rlog" class="h-[186px] overflow-hidden font-mono text-[11.5px]"></div>
</div>
</div>
</div>
<div class="mt-8 grid grid-cols-2 md:grid-cols-4 gap-px bg-fg/10 rounded-2xl overflow-hidden">
<div class="bg-panel p-5"><div class="font-display font-extrabold text-[30px]">99.4%</div><div class="ml !text-[9.5px] text-fg/45 mt-1">{{ __('Delivered') }}</div></div>
<div class="bg-panel p-5"><div class="font-display font-extrabold text-[30px] text-tick">86.2%</div><div class="ml !text-[9.5px] text-fg/45 mt-1">{{ __('Read') }}</div></div>
<div class="bg-panel p-5"><div class="font-display font-extrabold text-[30px]">17.6s</div><div class="ml !text-[9.5px] text-fg/45 mt-1">{{ __('Median first reply') }}</div></div>
<div class="bg-panel p-5"><div class="font-display font-extrabold text-[30px]" id="kLive">38,214</div><div class="ml !text-[9.5px] text-fg/45 mt-1">{{ __('Open conversations') }}</div></div>
</div>
</div>

<div class="mt-6 grid lg:grid-cols-12 gap-6">
<div class="lg:col-span-7 rounded-[28px] border border-fg/10 bg-panel p-5 md:p-8 rv">
<div class="flex flex-wrap items-center justify-between gap-3"><div><div class="ml text-wa">{{ __('Message sundial') }}</div><div class="mt-2 text-[14px] text-fg/55">{{ __('Today in 5-minute slices. Hover any slice.') }}</div></div><div class="flex gap-4 ml !text-[9.5px] text-fg/50"><span class="flex items-center gap-1.5"><i class="w-2 h-2 rounded-sm bg-wa"></i>{{ __('So far') }}</span><span class="flex items-center gap-1.5"><i class="w-2 h-2 rounded-sm bg-fg/20"></i>{{ __('Forecast') }}</span><span class="flex items-center gap-1.5"><i class="w-2 h-2 rounded-sm bg-fg"></i>{{ __('Now') }}</span></div></div>
<div class="relative mx-auto mt-4 w-full max-w-[600px] aspect-square">
<canvas id="sun" class="absolute inset-0 w-full h-full cursor-crosshair"></canvas>
<div class="absolute inset-0 grid place-items-center pointer-events-none text-center"><div><div id="sunL" class="ml !text-[9.5px] text-fg/45">{{ __('Now') }}</div><div id="sunT" class="mt-2 font-display font-extrabold text-[clamp(34px,4.4vw,60px)] leading-none">--:--</div><div id="sunV" class="mt-2 font-mono text-[12px] text-fg/60">{{ __('— msgs / 5 min') }}</div><div id="sunR" class="mt-1 font-mono text-[12px] text-tick">{{ __('— read') }}</div></div></div>
</div>
</div>
<div class="lg:col-span-5 rounded-[28px] border border-fg/10 bg-panel p-5 md:p-8 rv">
<div class="flex items-center justify-between gap-3"><div class="ml text-wa">{{ __('Channel spectrogram') }}</div><span class="ml !text-[9.5px] text-fg/45 flex items-center gap-2"><i class="w-1.5 h-1.5 rounded-full bg-wa blink"></i>{{ __('Last 30s') }}</span></div>
<p class="mt-2 text-[14px] text-fg/55">{{ __('Each row is a channel. Brighter cells mean heavier traffic.') }}</p>
<div class="mt-6 grid grid-cols-[92px_minmax(0,1fr)_48px] gap-x-3">
<div id="specL"></div>
<canvas id="spec" class="w-full h-[352px]"></canvas>
<div id="specR" class="text-right"></div>
</div>
</div>
</div>

<div class="mt-6 rounded-[28px] border border-fg/10 bg-panel p-5 md:p-8 rv">
<div class="grid lg:grid-cols-12 gap-8">
<div class="lg:col-span-4">
<div class="ml text-wa">{{ __('First-reply time') }}</div>
<h3 class="mt-3 font-display font-bold text-[clamp(28px,2.8vw,44px)] leading-[1] tracking-[-0.03em]">{{ __('Every dot is a conversation. Watch where they land.') }}</h3>
<p class="mt-4 text-[15px] leading-relaxed text-fg/60">{{ __('Each new chat drops through the board and lands in the bin of its first-reply time. Most never make it past twenty seconds.') }}</p>
<div class="mt-6 grid grid-cols-3 gap-3">
<div><div class="font-display font-extrabold text-[26px]">17.6s</div><div class="ml !text-[9px] text-fg/45 mt-1">P50</div></div>
<div><div class="font-display font-extrabold text-[26px]">31s</div><div class="ml !text-[9px] text-fg/45 mt-1">P90</div></div>
<div><div class="font-display font-extrabold text-[26px]" id="gN">0</div><div class="ml !text-[9px] text-fg/45 mt-1">{{ __('Sampled') }}</div></div>
</div>
<div class="mt-6 rounded-2xl border border-alert/35 bg-alert/[.07] p-4 text-[14px] leading-relaxed text-fg/75"><span class="ml !text-[9.5px] text-alert block mb-1.5">{{ __('Industry median · 4h 12m') }}</span>{{ __('On this scale it would land about') }} <b id="gM" class="text-fg">{{ __('46 metres') }}</b> {{ __('to the right of the chart.') }}</div>
</div>
<div class="lg:col-span-8">
<canvas id="galton" class="w-full h-[360px] md:h-[420px]"></canvas>
<div class="grid mt-2 px-[5%] font-mono text-[10px] text-fg/45 text-center" style="grid-template-columns:repeat(13,minmax(0,1fr))"><span>0s</span><span>5s</span><span>10s</span><span>15s</span><span>20s</span><span>25s</span><span>30s</span><span>35s</span><span>40s</span><span>45s</span><span>50s</span><span>55s</span><span>60+</span></div>
</div>
</div>
</div>
</section>

<!-- FLOWS -->
<section id="flows" data-rc="Flows" class="px-[4vw] py-24 md:py-32 border-t border-fg/10">
<div class="grid lg:grid-cols-12 gap-8 items-end">
<div class="lg:col-span-8"><div class="rc"></div><h2 class="ph mt-5 font-display font-extrabold tracking-[-0.045em] leading-[.92] text-[clamp(40px,6vw,100px)]">{{ __('Don\'t read about the bot.') }} <span class="text-wa">{{ __('Talk to it.') }}</span></h2></div>
<p class="lg:col-span-4 text-[16px] leading-relaxed text-fg/60 rv">{{ __('A real cart-recovery flow. Pick a reply as the customer and watch the journey light up on the canvas while it runs.') }}</p>
</div>
<div class="mt-12 grid lg:grid-cols-12 gap-6">
<div class="lg:col-span-5 rounded-[28px] border border-fg/10 bg-panel overflow-hidden flex flex-col rv">
<div class="flex items-center gap-3 px-5 py-4 border-b border-fg/10"><span class="w-10 h-10 rounded-full bg-fg text-ink grid place-items-center font-display font-extrabold text-[13px]">{{ __('ML') }}</span><div class="flex-1 min-w-0"><div class="text-[14.5px] font-semibold leading-none">{{ __('Maison Linen') }}</div><div id="fbS" class="text-[11.5px] text-fg/50 mt-1.5">{{ __('WhatsApp Business · online') }}</div></div><button id="fbReset" class="ml !text-[9.5px] px-3 py-2 rounded-full border border-fg/15 hover:border-wa hover:text-wa transition">{{ __('Restart') }}</button></div>
<div id="fbThread" class="chatdots h-[440px] p-4 flex flex-col justify-end gap-2 overflow-hidden"></div>
<div id="fbQ" class="px-4 py-3 border-t border-fg/10 flex flex-wrap gap-2 min-h-[68px] items-center"><span class="text-[13px] text-fg/40">{{ __('Waiting for the bot…') }}</span></div>
</div>
<div class="lg:col-span-7 rounded-[28px] border border-fg/10 bg-panel p-5 md:p-7 rv">
<div class="flex items-center justify-between gap-3"><span class="font-mono text-[13px] font-semibold">{{ __('cart_recovery_v3') }}</span><span id="fgS" class="ml !text-[9.5px] text-fg/50 flex items-center gap-2"><i class="w-1.5 h-1.5 rounded-full bg-wa blink"></i>{{ __('Listening') }}</span></div>
<div class="mt-4 overflow-x-auto">
<svg id="fg" viewBox="0 0 760 500" class="w-full min-w-[560px] h-auto" aria-label="Flow diagram">
<path id="e01" class="ed" d="M168 250H208"/>
<path id="e12" class="ed" d="M360 250C384 250 376 90 400 90"/>
<path id="e13" class="ed" d="M360 250H400"/>
<path id="e14" class="ed" d="M360 250C384 250 376 410 400 410"/>
<path id="e25" class="ed" d="M552 90H592"/>
<path id="e36" class="ed" d="M552 250H592"/>
<path id="e47" class="ed" d="M552 410H592"/>
<path id="e65" class="ed" d="M668 217V123"/>
<g class="nd" id="n0"><rect x="16" y="217" width="152" height="66" rx="14"/><text x="30" y="242" class="nk">{{ __('TRIGGER') }}</text><text x="30" y="266" class="nt">{{ __('Cart abandoned') }}</text></g>
<g class="nd" id="n1"><rect x="208" y="217" width="152" height="66" rx="14"/><text x="222" y="242" class="nk">{{ __('MESSAGE') }}</text><text x="222" y="266" class="nt">{{ __('Reminder + catalog') }}</text></g>
<g class="nd" id="n2"><rect x="400" y="57" width="152" height="66" rx="14"/><text x="414" y="82" class="nk">{{ __('ACTION') }}</text><text x="414" y="106" class="nt">{{ __('Secure pay link') }}</text></g>
<g class="nd" id="n3"><rect x="400" y="217" width="152" height="66" rx="14"/><text x="414" y="242" class="nk">{{ __('AI NODE · BYOK') }}</text><text x="414" y="266" class="nt">{{ __('VIP + sentiment') }}</text></g>
<g class="nd" id="n4"><rect x="400" y="377" width="152" height="66" rx="14"/><text x="414" y="402" class="nk">{{ __('ROUTE') }}</text><text x="414" y="426" class="nt">{{ __('Hand to an agent') }}</text></g>
<g class="nd end" id="n5"><rect x="592" y="57" width="152" height="66" rx="14"/><text x="606" y="82" class="nk">{{ __('RESULT') }}</text><text x="606" y="106" class="nt">{{ __('Paid ✓✓') }}</text></g>
<g class="nd" id="n6"><rect x="592" y="217" width="152" height="66" rx="14"/><text x="606" y="242" class="nk">{{ __('MESSAGE') }}</text><text x="606" y="266" class="nt">{{ __('10% VIP code') }}</text></g>
<g class="nd end" id="n7"><rect x="592" y="377" width="152" height="66" rx="14"/><text x="606" y="402" class="nk">{{ __('RESULT') }}</text><text x="606" y="426" class="nt">{{ __('Dana joined · 41s') }}</text></g>
<g id="fgDots"></g>
</svg>
</div>
<div class="mt-5 pt-5 border-t border-fg/10 grid grid-cols-3 gap-4">
<div><div class="font-display font-extrabold text-[26px]">3,118</div><div class="ml !text-[9px] text-fg/45 mt-1">{{ __('Carts recovered') }}</div></div>
<div><div class="font-display font-extrabold text-[26px]">2.8x</div><div class="ml !text-[9px] text-fg/45 mt-1">{{ __('Conversion lift') }}</div></div>
<div><div class="font-display font-extrabold text-[26px] text-wa">22s</div><div class="ml !text-[9px] text-fg/45 mt-1">{{ __('Prompt to flow') }}</div></div>
</div>
</div>
</div>
</section>

<!-- BROADCAST -->
<section id="broadcast" data-rc="Broadcast" class="relative h-[100svh] min-h-[700px] overflow-hidden border-t border-fg/10 cursor-crosshair">
<canvas id="wave" class="absolute inset-0 w-full h-full"></canvas>
<div class="absolute inset-x-0 top-0 h-[46%] bg-gradient-to-b from-ink via-ink/75 to-transparent pointer-events-none"></div>
<div class="absolute inset-x-0 bottom-0 h-[34%] bg-gradient-to-t from-ink via-ink/80 to-transparent pointer-events-none"></div>
<div class="relative px-[4vw] pt-24 md:pt-28 pointer-events-none">
<div class="grid lg:grid-cols-12 gap-6 items-end">
<div class="lg:col-span-7"><div class="rc"></div><h2 class="ph mt-5 font-display font-extrabold tracking-[-0.045em] leading-[.92] text-[clamp(40px,5.6vw,96px)]">{{ __('Click anywhere to send') }} <span class="text-wa">{{ __('50,000 messages.') }}</span></h2></div>
<div class="lg:col-span-5 pointer-events-auto"><p class="text-[15.5px] leading-relaxed text-fg/60">{{ __('Every dot is a recipient. Grey is sent, green delivered, blue read. Try Turbo and watch the dispatcher protect your quality rating on its own.') }}</p>
<div id="wvPace" class="seg mt-5"><button data-p="safe">{{ __('Safe · 10/s') }}</button><button data-p="bal" class="on">{{ __('Balanced · 25/s') }}</button><button data-p="turbo">{{ __('Turbo · 60/s') }}</button></div></div>
</div>
</div>
<div class="absolute inset-x-0 bottom-0 px-[4vw] pb-8 pointer-events-none">
<div id="wvNote" class="font-mono text-[12px] text-fg/60 mb-4 min-h-[18px]">{{ __('Pick a pace, then click the board.') }}</div>
<div class="grid grid-cols-2 md:grid-cols-5 gap-px rounded-2xl overflow-hidden border border-fg/10 bg-fg/10 pointer-events-auto">
<div class="bg-ink/90 p-4 md:p-5"><div class="ml !text-[9.5px] text-fg/50">{{ __('Sent') }}</div><div id="wvS" class="font-display font-extrabold text-[clamp(22px,2.4vw,34px)] mt-1">0</div></div>
<div class="bg-ink/90 p-4 md:p-5"><div class="ml !text-[9.5px] text-fg/50">{{ __('Delivered') }}</div><div id="wvD" class="font-display font-extrabold text-[clamp(22px,2.4vw,34px)] mt-1 text-wa">0</div></div>
<div class="bg-ink/90 p-4 md:p-5"><div class="ml !text-[9.5px] text-fg/50">{{ __('Read') }}</div><div id="wvR" class="font-display font-extrabold text-[clamp(22px,2.4vw,34px)] mt-1 text-tick">0</div></div>
<div class="bg-ink/90 p-4 md:p-5"><div class="ml !text-[9.5px] text-fg/50">{{ __('Blocked') }}</div><div id="wvB" class="font-display font-extrabold text-[clamp(22px,2.4vw,34px)] mt-1">0.00%</div></div>
<div class="bg-ink/90 p-4 md:p-5 col-span-2 md:col-span-1"><div class="ml !text-[9.5px] text-fg/50">{{ __('Revenue') }}</div><div id="wvV" class="font-display font-extrabold text-[clamp(22px,2.4vw,34px)] mt-1">$0</div></div>
</div>
</div>
</section>

<!-- PRICING -->
<section id="pricing" data-rc="Ledger" class="paper bg-paper text-pk px-[4vw] py-24 md:py-32">
<div class="rc"></div>
<h2 class="ph mt-5 font-display font-extrabold tracking-[-0.045em] leading-[.95] text-[clamp(36px,5vw,84px)] max-w-[18ch]">{{ __('Since you arrived, :brand customers kept', ['brand' => $brandName]) }}</h2>
<div class="mt-5 font-display font-extrabold tracking-[-0.05em] text-[clamp(72px,13vw,230px)] flex items-start"><span class="text-wad leading-none">$</span><span id="kept" class="odo">0.00</span></div>
<p class="mt-4 font-display font-bold text-[clamp(22px,2.6vw,40px)] tracking-[-0.02em] text-pk/45 max-w-[26ch] rv">{{ __('out of per-seat CRMs. No seat tax, no message markup.') }}</p>
<div class="mt-16 grid lg:grid-cols-12 gap-6">
<div class="lg:col-span-5 rounded-[28px] bg-pk text-paper p-7 md:p-9 rv">
<div class="ml !text-[10px] text-paper/55">{{ __('Your team') }}</div>
<div class="mt-6 grid gap-7">
<label class="block"><span class="flex justify-between text-[14px] font-semibold mb-3"><span>{{ __('Agents') }}</span><span id="svAgV">8</span></span><input id="svAg" type="range" min="1" max="50" value="8"></label>
<label class="block"><span class="flex justify-between text-[14px] font-semibold mb-3"><span>{{ __('Messages per month') }}</span><span id="svMsV">40,000</span></span><input id="svMs" type="range" min="1000" max="200000" step="1000" value="40000"></label>
</div>
<div class="mt-9 pt-6 border-t border-paper/15"><div class="ml !text-[10px] text-paper/55">{{ __('You keep every year') }}</div><div id="svY" class="font-display font-extrabold tracking-[-0.04em] leading-none text-[clamp(56px,6.5vw,96px)] mt-3 text-wa">$7,200</div><p class="mt-4 text-[12.5px] text-paper/50">{{ __('Estimated with typical competitor fees of $25 per agent each month and $0.01 per message.') }}</p></div>
</div>
<div class="lg:col-span-7 rounded-[28px] border border-pk/12 bg-white p-7 md:p-9 rv">
<div class="grid grid-cols-3 gap-3 pb-3 border-b-2 border-pk ml !text-[10px]"><span class="text-pk/55">{{ __('Capability') }}</span><span class="text-wad">{{ $brandName }}</span><span class="text-pk/55">{{ __('Doubletick / Wati') }}</span></div>
<div class="grid grid-cols-3 gap-3 py-4 border-b border-pk/10 text-[14.5px]"><span class="font-semibold">{{ __('Per-message markup') }}</span><span class="font-semibold text-wad">$0.00</span><span class="text-pk/60">+$0.005–0.02</span></div>
<div class="grid grid-cols-3 gap-3 py-4 border-b border-pk/10 text-[14.5px]"><span class="font-semibold">{{ __('Team seats') }}</span><span class="font-semibold text-wad">{{ __('Unlimited') }}</span><span class="text-pk/60">{{ __('$15–35 per agent') }}</span></div>
<div class="grid grid-cols-3 gap-3 py-4 border-b border-pk/10 text-[14.5px]"><span class="font-semibold">{{ __('QR web numbers') }}</span><span class="font-semibold text-wad">{{ __('Supported') }}</span><span class="text-pk/60">{{ __('Not supported') }}</span></div>
<div class="grid grid-cols-3 gap-3 py-4 border-b border-pk/10 text-[14.5px]"><span class="font-semibold">{{ __('BYOK AI scoping') }}</span><span class="font-semibold text-wad">{{ __('Workspace isolation') }}</span><span class="text-pk/60">{{ __('Shared pool markups') }}</span></div>
<div class="grid grid-cols-3 gap-3 py-4 border-b border-pk/10 text-[14.5px]"><span class="font-semibold">{{ __('Self-hosted') }}</span><span class="font-semibold text-wad">{{ __('Docker Compose') }}</span><span class="text-pk/60">{{ __('Cloud only') }}</span></div>
<div class="mt-7 flex flex-wrap items-center justify-between gap-4"><span class="text-[14px] text-pk/60">{{ __('Migrate your WABA number with zero downtime.') }}</span><a href="{{ route('register') }}" class="inline-flex items-center h-12 px-6 rounded-full bg-pk text-paper text-[14px] font-bold hover:bg-wad transition">{{ __('Start free') }}</a></div>
</div>
</div>
</section>

<!-- FAQ -->
<section id="faq" data-rc="Questions" class="px-[4vw] py-24 md:py-32">
<div class="grid lg:grid-cols-12 gap-10 items-start">
<div class="lg:col-span-5"><div class="rc"></div><h2 class="ph mt-5 font-display font-extrabold tracking-[-0.045em] leading-[.92] text-[clamp(40px,5vw,84px)]">{{ __('Ask anything.') }} <span class="text-fg/35">{{ __('Get it answered here.') }}</span></h2><p class="mt-6 text-[16px] leading-relaxed text-fg/60 max-w-md rv">{{ __('Tap a question and the answer arrives the way your customers\' answers will. Still curious?') }} <a href="{{ $waLink }}">{{ __('Message us on WhatsApp') }}</a>.</p></div>
<div class="lg:col-span-7 rounded-[28px] border border-fg/10 bg-panel overflow-hidden rv">
<div class="flex items-center gap-3 px-5 py-4 border-b border-fg/10"><span class="w-10 h-10 rounded-full bg-wa text-onwa grid place-items-center font-display font-extrabold text-[14px]">{{ mb_strtoupper(mb_substr($brandName, 0, 1)) }}</span><div><div class="text-[14.5px] font-semibold leading-none">{{ __(':brand support', ['brand' => $brandName]) }}</div><div id="faqS" class="text-[11.5px] text-fg/50 mt-1.5">{{ __('typically replies in 18 seconds') }}</div></div></div>
<div id="faqThread" class="chatdots h-[420px] p-5 flex flex-col justify-end gap-2 overflow-hidden"></div>
<div class="p-3 border-t border-fg/10 flex flex-wrap gap-2">
<button class="fq" data-a="0">{{ __('Cloud API vs QR numbers?') }}</button>
<button class="fq" data-a="1">{{ __('Can I run both together?') }}</button>
<button class="fq" data-a="2">{{ __('How does BYOK protect my balance?') }}</button>
<button class="fq" data-a="3">{{ __('Can I migrate from Wati?') }}</button>
</div>
</div>
</div>
</section>

<!-- CTA -->
<section id="cta" data-rc="Hello again" class="on-wa relative bg-wa text-onwa overflow-hidden">
<div class="absolute inset-0 opacity-20 pointer-events-none" style="background-image:radial-gradient(#04140B 1.2px,transparent 1.5px);background-size:14px 14px"></div>
<div class="relative px-[4vw] py-24 md:py-36 text-center">
<div class="rc"></div>
<h2 class="ph mt-6 font-display font-extrabold tracking-[-0.055em] leading-[.85] text-[clamp(72px,14vw,240px)]">{{ __('Say hello.') }}</h2>
<p class="mt-7 max-w-xl mx-auto text-[17px] md:text-[18px] leading-relaxed text-onwa/75 rv">{{ __('Join 4,200+ businesses running customer journeys across eleven live channels. Setup takes under three minutes, no card required.') }}</p>
<div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-3 rv">
<a href="{{ route('register') }}" class="inline-flex items-center gap-3 h-14 pl-7 pr-2 rounded-full bg-onwa text-wa text-[15px] font-bold hover:bg-ink transition">{{ __('Start 14 days free') }}<span class="w-10 h-10 rounded-full bg-wa text-onwa grid place-items-center"><svg width="13" height="13" viewBox="0 0 12 12"><path d="M2 10L10 2M10 2H4M10 2V8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span></a>
<a href="{{ $waLink }}" class="inline-flex items-center h-14 px-7 rounded-full border-2 border-onwa/30 hover:border-onwa text-[15px] font-bold transition">{{ __('Chat with us on WhatsApp') }}</a>
</div>
</div>
</section>

@endsection
