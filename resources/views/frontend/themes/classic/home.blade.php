@extends('frontend.themes.classic.layout')
@section('title', brand_name() . ' — Conversations, conducted beautifully.')
@section('content')

<!-- HERO -->
<section class="relative px-6 md:px-10 pt-16 md:pt-24 pb-20">
<div class="max-w-[1400px] mx-auto text-center">
<div class="sc text-brassd rv">{{ __('The omnichannel WhatsApp CRM') }}</div>
<h1 class="mt-7 font-serif font-extrabold tracking-[-0.045em] leading-[.92] text-[clamp(54px,8.6vw,154px)]">
<span class="ln"><span>{{ __('Conversations,') }}</span></span>
<span class="ln"><span style="transition-delay:.15s">{{ __('conducted') }} <em class="not-italic font-normal text-forest">{{ __('beautifully.') }}</em></span></span>
</h1>
<div class="mt-9 flex items-center justify-center gap-4 rv"><span class="h-px w-16 bg-brass"></span><svg class="w-5 h-3 text-brass" viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg><span class="h-px w-16 bg-brass"></span></div>
<p class="mt-8 max-w-[640px] mx-auto text-[17px] md:text-[19px] leading-[1.7] text-ink/70 rv">{{ __('One composed inbox for WhatsApp, Instagram, Telegram and eight further channels. Official Cloud API and QR-linked numbers side by side, BYOK AI copilots, and not a single per-seat fee.') }}</p>
<div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-5 rv">
<a href="{{ route('register') }}" class="inline-flex items-center gap-3 h-14 px-8 rounded-full bg-wa text-onwa hover:bg-ink hover:text-ivory transition text-[15px] font-semibold">{{ __('Begin your 14-day trial') }}<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
<a href="{{ route('frontend.contact') }}" class="ul text-[15px] font-semibold pb-1">{{ __('Talk to our team') }}</a>
</div>
<div class="mt-5 text-[13px] text-ink/55 rv">{{ __('No credit card · Setup in under three minutes') }}</div>
</div>

<div class="max-w-[1240px] mx-auto mt-20">
<div class="plate frame rounded-[18px] bg-paper border border-ink/10 shadow-[0_50px_110px_-60px_rgba(15,35,28,.55)]">
<div class="grid md:grid-cols-[210px_280px_1fr] lg:grid-cols-[230px_300px_1fr] rounded-[18px] overflow-hidden min-h-[480px] text-left">
<aside class="hidden md:block border-r border-ink/10 p-5 bg-ivory/70">
<div class="font-serif text-[21px] leading-none">Maison Linen</div><div class="sc !text-[9.5px] text-ink/50 mt-2">{{ __('Workspace') }}</div>
<ul class="mt-6 grid gap-0.5 text-[13.5px]">
<li class="flex justify-between px-3 py-2 rounded-lg bg-ink text-ivory"><span>{{ __('All conversations') }}</span><span>128</span></li>
<li class="flex justify-between px-3 py-2"><span class="flex items-center gap-2.5"><i class="w-1.5 h-1.5 rounded-full bg-leaf"></i>WhatsApp</span><span class="text-ink/50">64</span></li>
<li class="flex justify-between px-3 py-2"><span class="flex items-center gap-2.5"><i class="w-1.5 h-1.5 rounded-full" style="background:#DD2A7B"></i>Instagram</span><span class="text-ink/50">31</span></li>
<li class="flex justify-between px-3 py-2"><span class="flex items-center gap-2.5"><i class="w-1.5 h-1.5 rounded-full" style="background:#0084FF"></i>Messenger</span><span class="text-ink/50">12</span></li>
<li class="flex justify-between px-3 py-2"><span class="flex items-center gap-2.5"><i class="w-1.5 h-1.5 rounded-full" style="background:#229ED9"></i>Telegram</span><span class="text-ink/50">9</span></li>
<li class="flex justify-between px-3 py-2"><span class="flex items-center gap-2.5"><i class="w-1.5 h-1.5 rounded-full" style="background:#06C755"></i>LINE</span><span class="text-ink/50">8</span></li>
<li class="flex justify-between px-3 py-2"><span class="flex items-center gap-2.5"><i class="w-1.5 h-1.5 rounded-full bg-ink/40"></i>SMS</span><span class="text-ink/50">4</span></li>
</ul>
<div class="sc !text-[9.5px] text-ink/50 mt-7">{{ __('Team') }}</div>
<ul class="mt-3 grid gap-2.5 text-[13px]"><li class="flex items-center gap-2.5"><span class="w-7 h-7 rounded-full bg-wa text-onwa grid place-items-center text-[10px] font-bold">DK</span>Dana K.<i class="ml-auto w-1.5 h-1.5 rounded-full bg-leaf"></i></li><li class="flex items-center gap-2.5"><span class="w-7 h-7 rounded-full bg-brass text-ink grid place-items-center text-[10px] font-bold">AR</span>Arjun R.<i class="ml-auto w-1.5 h-1.5 rounded-full bg-leaf"></i></li></ul>
</aside>
<div class="hidden md:block border-r border-ink/10">
<div class="px-5 h-[62px] flex items-center justify-between border-b border-ink/10"><span class="font-serif text-[19px]">{{ __('Inbox') }}</span><span class="sc !text-[9.5px] text-ink/50">{{ __('Unassigned · 6') }}</span></div>
<div class="divide-y divide-ink/[.07] text-[13px]">
<div class="px-5 py-3.5 bg-ivory border-l-2 border-brass"><div class="flex justify-between"><span class="font-semibold">Maya Patel</span><span class="text-[11px] text-ink/45">now</span></div><div class="text-ink/55 truncate mt-0.5">Is the linen shirt available in medium?</div></div>
<div class="px-5 py-3.5"><div class="flex justify-between"><span class="font-semibold">Rahul Mehta</span><span class="text-[11px] text-ink/45">2m</span></div><div class="text-ink/55 truncate mt-0.5">Can I change my delivery address?</div></div>
<div class="px-5 py-3.5"><div class="flex justify-between"><span class="font-semibold">Leo Fischer</span><span class="text-[11px] text-ink/45">9m</span></div><div class="text-ink/55 truncate mt-0.5">Invoice #2291 received, thank you.</div></div>
<div class="px-5 py-3.5"><div class="flex justify-between"><span class="font-semibold">Ana Souza</span><span class="text-[11px] text-ink/45">14m</span></div><div class="text-ink/55 truncate mt-0.5">Do you ship to Lisbon?</div></div>
<div class="px-5 py-3.5"><div class="flex justify-between"><span class="font-semibold">Kenji Mori</span><span class="text-[11px] text-ink/45">21m</span></div><div class="text-ink/55 truncate mt-0.5">Saturday fitting confirmed.</div></div>
</div>
</div>
<div class="flex flex-col min-h-[480px]">
<div class="px-5 h-[62px] flex items-center gap-3 border-b border-ink/10"><span class="w-9 h-9 rounded-full grid place-items-center text-white text-[11px] font-bold" style="background:linear-gradient(45deg,#F58529,#DD2A7B,#8134AF)">MP</span><div class="min-w-0 flex-1"><div class="text-[14px] font-semibold leading-none">Maya Patel</div><div class="text-[11.5px] text-ink/55 mt-1">via Instagram · VIP · assigned to Dana</div></div><span class="sc !text-[9px] px-2.5 py-1.5 rounded-full border border-brass/60 text-brassd hidden sm:inline">AI copilot</span></div>
<div id="thread" class="flex-1 flex flex-col justify-end gap-2 p-5 bg-[radial-gradient(rgba(15,35,28,.06)_1px,transparent_1px)] [background-size:16px_16px]"></div>
<div class="p-4 border-t border-ink/10"><div class="text-[11px] text-brassd mb-2 font-semibold tracking-[.06em]">{{ __('Suggested by AI · workspace key') }}</div><div class="flex items-center gap-2"><div class="flex-1 h-11 rounded-full border border-ink/15 px-4 flex items-center text-[13px] text-ink/45 bg-white">{{ __('Reply to Maya…') }}</div><span class="h-11 px-5 rounded-full bg-wa text-onwa grid place-items-center text-[13px] font-semibold">{{ __('Send') }}</span></div></div>
</div>
</div>
</div>
<p class="mt-8 text-center font-serif text-[15px] text-ink/60 rv">{{ __('Plate I. — The unified inbox, as your team sees it.') }}</p>
</div>
</section>

<!-- FIGURES ROW -->
<section class="px-6 md:px-10">
<div class="max-w-[1400px] mx-auto">
<div class="h-px bg-ink/20 rule"></div>
<div class="grid grid-cols-2 lg:grid-cols-4">
<div class="py-8 pr-6 rv"><div class="font-serif text-[46px] md:text-[56px] leading-none"><span class="cnt" data-to="240">240</span>M<span class="text-brass">+</span></div><div class="sc !text-[10px] text-ink/55 mt-3">{{ __('Messages each month') }}</div></div>
<div class="py-8 pr-6 lg:pl-8 lg:border-l border-ink/12 rv"><div class="font-serif text-[46px] md:text-[56px] leading-none"><span class="cnt" data-to="4218">4,218</span></div><div class="sc !text-[10px] text-ink/55 mt-3">{{ __('Active workspaces') }}</div></div>
<div class="py-8 pr-6 lg:pl-8 lg:border-l border-ink/12 rv"><div class="font-serif text-[46px] md:text-[56px] leading-none"><span class="cnt" data-to="99.4" data-dec="1">99.4</span>%</div><div class="sc !text-[10px] text-ink/55 mt-3">{{ __('Delivery rate') }}</div></div>
<div class="py-8 lg:pl-8 lg:border-l border-ink/12 rv"><div class="font-serif text-[46px] md:text-[56px] leading-none">+<span class="cnt" data-to="34">34</span>%</div><div class="sc !text-[10px] text-ink/55 mt-3">{{ __('Revenue lift in 90 days') }}</div></div>
</div>
<div class="h-px bg-ink/20 rule"></div>
</div>
</section>

<!-- CHANNEL MARQUEE -->
<section class="py-14 overflow-hidden" aria-label="Channels">
<div class="mq font-serif text-[34px] md:text-[48px] text-ink/85">
@for ($i = 0; $i < 2; $i++)
<div class="flex items-center gap-10 pr-10 whitespace-nowrap" @if($i)aria-hidden="true"@endif>@foreach(['WhatsApp Cloud API','WhatsApp QR','Twilio','Instagram','Messenger','Telegram','LINE','WeChat','Viber','TikTok','SMS'] as $ch)<span>{{ $ch }}</span><span class="text-brass not-italic text-[20px]">✦</span>@endforeach</div>
@endfor
</div>
</section>

<!-- CHAPTER I · INBOX -->
<section id="inbox" class="px-6 md:px-10 py-24 md:py-32">
<div class="max-w-[1400px] mx-auto grid lg:grid-cols-12 gap-14 items-center">
<div class="lg:col-span-5">
<div class="flex items-end gap-5 rv"><span class="font-serif font-extrabold tracking-[-0.05em] text-brassd text-[110px] md:text-[140px] leading-[.75]">I.</span><span class="sc text-brassd pb-2">{{ __('Chapter one') }}<br>{{ __('The inbox') }}</span></div>
<h2 class="mt-8 font-serif font-extrabold tracking-[-0.04em] leading-[.95] text-[clamp(40px,4.8vw,76px)] rv">{{ __('Every conversation,') }} <em class="not-italic font-normal text-forest">{{ __('in one room.') }}</em></h2>
<p class="mt-6 text-[17px] leading-[1.75] text-ink/70 max-w-lg rv">{{ __('Manage every incoming inquiry from one dashboard. Never miss a message, never lose a history, never ask a customer to repeat themselves.') }}</p>
<div class="mt-10 rv">
<div class="h-px bg-ink/15 rule"></div>
<div class="flex gap-6 py-5"><span class="font-serif text-brassd text-[20px] w-8">i.</span><div><div class="font-semibold text-[16px]">{{ __('Smart contact cards') }}</div><div class="text-[14.5px] text-ink/60 mt-1">{{ __('Order history, notes and lifecycle tags beside every chat.') }}</div></div></div>
<div class="h-px bg-ink/15 rule"></div>
<div class="flex gap-6 py-5"><span class="font-serif text-brassd text-[20px] w-8">ii.</span><div><div class="font-semibold text-[16px]">{{ __('Quick replies & canned templates') }}</div><div class="text-[14.5px] text-ink/60 mt-1">{{ __('Respond faster with pre-verified WhatsApp templates.') }}</div></div></div>
<div class="h-px bg-ink/15 rule"></div>
<div class="flex gap-6 py-5"><span class="font-serif text-brassd text-[20px] w-8">iii.</span><div><div class="font-semibold text-[16px]">{{ __('Shared media library') }}</div><div class="text-[14.5px] text-ink/60 mt-1">{{ __('Catalogs, brochures and videos, sent in a single tap.') }}</div></div></div>
<div class="h-px bg-ink/15 rule"></div>
</div>
</div>
<div class="lg:col-span-7 grid sm:grid-cols-[1.2fr_1fr] gap-5 items-start">
<div class="lift rounded-[18px] bg-paper border border-ink/10 p-6 rv">
<div class="flex items-center justify-between pb-4 border-b border-ink/10"><span class="font-serif text-[20px]">{{ __('Canned templates') }}</span><span class="sc !text-[9.5px] text-brassd">63 approved</span></div>
<div class="divide-y divide-ink/[.08]">
<div class="py-4"><div class="flex justify-between items-center"><span class="font-semibold text-[14px]">{{ __('Welcome greeting') }}</span><span class="sc !text-[9px] text-ink/50">{{ __('First contact') }}</span></div><p class="mt-1.5 font-serif text-[15px] text-ink/70 leading-snug">"Hi @{{name}}, thank you for reaching out to @{{business}}. How may we help today?"</p></div>
<div class="py-4"><div class="flex justify-between items-center"><span class="font-semibold text-[14px]">{{ __('After-hours reply') }}</span><span class="sc !text-[9px] text-ink/50">{{ __('Outside hours') }}</span></div><p class="mt-1.5 font-serif text-[15px] text-ink/70 leading-snug">"Our team is away for the evening. We'll reply first thing at 9:00 AM."</p></div>
<div class="pt-4"><div class="flex justify-between items-center"><span class="font-semibold text-[14px]">{{ __('Order shipped') }}</span><span class="sc !text-[9px] text-ink/50">{{ __('Utility') }}</span></div><p class="mt-1.5 font-serif text-[15px] text-ink/70 leading-snug">"Good news, @{{name}} — order @{{id}} is on its way."</p></div>
</div>
</div>
<div class="grid gap-5 sm:mt-16">
<div class="lift rounded-[18px] bg-ink text-ivory p-6 rv">
<div class="flex items-center gap-3"><span class="w-11 h-11 rounded-full grid place-items-center text-white text-[12px] font-bold" style="background:linear-gradient(45deg,#F58529,#DD2A7B,#8134AF)">MP</span><div><div class="font-serif text-[19px] leading-none">Maya Patel</div><div class="text-[12px] text-ivory/60 mt-1.5">{{ __('Customer since 2024') }}</div></div></div>
<div class="mt-6 grid grid-cols-2 gap-4"><div><div class="font-serif text-[30px] leading-none">4</div><div class="sc !text-[9px] text-ivory/55 mt-2">{{ __('Orders') }}</div></div><div><div class="font-serif text-[30px] leading-none">$312</div><div class="sc !text-[9px] text-ivory/55 mt-2">{{ __('Lifetime value') }}</div></div></div>
<div class="mt-6 flex flex-wrap gap-2"><span class="text-[11px] px-2.5 py-1 rounded-full border border-brass/60 text-brass">VIP</span><span class="text-[11px] px-2.5 py-1 rounded-full border border-ivory/25">Linen</span><span class="text-[11px] px-2.5 py-1 rounded-full border border-ivory/25">Size M</span></div>
</div>
<div class="lift rounded-[18px] bg-paper border border-ink/10 p-5 rv"><div class="sc !text-[9.5px] text-brassd">{{ __('Internal note · Dana') }}</div><p class="mt-2 font-serif text-[16px] leading-snug">"Courier delayed — comp her shipping."</p></div>
</div>
</div>
</div>
</section>

<!-- CHAPTER II · AUTOMATION -->
<section id="automation" class="bg-ink text-ivory px-6 md:px-10 py-24 md:py-32 relative overflow-hidden">
<div class="max-w-[1400px] mx-auto">
<div class="grid lg:grid-cols-12 gap-10 items-end">
<div class="lg:col-span-7"><div class="flex items-end gap-5 rv"><span class="font-serif font-extrabold tracking-[-0.05em] text-brass text-[110px] md:text-[140px] leading-[.75]">II.</span><span class="sc text-brass pb-2">{{ __('Chapter two') }}<br>{{ __('The automations') }}</span></div>
<h2 class="mt-8 font-serif font-extrabold tracking-[-0.04em] leading-[.95] text-[clamp(40px,4.8vw,76px)] rv">{{ __('Journeys that') }} <em class="not-italic font-normal text-brass">{{ __('sell while you sleep.') }}</em></h2></div>
<p class="lg:col-span-5 text-[17px] leading-[1.75] text-ivory/70 rv">{{ __('Sales funnels, support triage and cart recovery, composed visually without a line of code. Describe the journey in plain words and the AI drafts it for you to refine.') }}</p>
</div>
<div id="itin" class="mt-16 grid lg:grid-cols-12 gap-12">
<div class="lg:col-span-7 relative">
<div class="absolute left-[23px] top-[10px] bottom-[10px] w-px bg-ivory/15"></div>
<div id="itinFill" class="itin-fill"></div>
<div class="grid gap-9">
<div class="step relative flex gap-7"><span class="dotc relative z-10 w-12 h-12 shrink-0 rounded-full border border-ivory/30 bg-ink grid place-items-center font-serif text-[17px]">i</span><div class="pt-1"><div class="sc !text-[10px] text-brass">{{ __('Trigger') }}</div><div class="font-serif text-[26px] md:text-[30px] leading-tight mt-1">{{ __('A cart is abandoned on Shopify') }}</div><div class="text-[14.5px] text-ivory/60 mt-1.5">{{ __('Webhook received · 1,420 sessions today') }}</div></div></div>
<div class="step relative flex gap-7"><span class="dotc relative z-10 w-12 h-12 shrink-0 rounded-full border border-ivory/30 bg-ink grid place-items-center font-serif text-[17px]">ii</span><div class="pt-1"><div class="sc !text-[10px] text-brass">{{ __('Delay') }}</div><div class="font-serif text-[26px] md:text-[30px] leading-tight mt-1">{{ __('Wait forty-five minutes') }}</div><div class="text-[14.5px] text-ivory/60 mt-1.5">{{ __('Only carts above $50 continue') }}</div></div></div>
<div class="step relative flex gap-7"><span class="dotc relative z-10 w-12 h-12 shrink-0 rounded-full border border-ivory/30 bg-ink grid place-items-center font-serif text-[17px]">iii</span><div class="pt-1"><div class="sc !text-[10px] text-brass">{{ __('AI judgement') }}</div><div class="font-serif text-[26px] md:text-[30px] leading-tight mt-1">{{ __('Sentiment & VIP check') }}</div><div class="text-[14.5px] text-ivory/60 mt-1.5">{{ __("Runs on the workspace's own key — never the admin balance") }}</div></div></div>
<div class="step relative flex gap-7"><span class="dotc relative z-10 w-12 h-12 shrink-0 rounded-full border border-ivory/30 bg-ink grid place-items-center font-serif text-[17px]">iv</span><div class="pt-1"><div class="sc !text-[10px] text-brass">{{ __('Branch') }}</div><div class="font-serif text-[26px] md:text-[30px] leading-tight mt-1">{{ __('VIPs receive 20% off; others, free shipping') }}</div><div class="text-[14.5px] text-ivory/60 mt-1.5">{{ __('Interactive catalog with a one-tap "Complete order"') }}</div></div></div>
<div class="step relative flex gap-7"><span class="dotc relative z-10 w-12 h-12 shrink-0 rounded-full border border-ivory/30 bg-ink grid place-items-center font-serif text-[17px]">v</span><div class="pt-1"><div class="sc !text-[10px] text-brass">{{ __('Result') }}</div><div class="font-serif text-[26px] md:text-[30px] leading-tight mt-1 flex items-center gap-2">{{ __('Delivered, read, paid') }}<svg class="w-6 h-4 text-tick" viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg></div><div class="text-[14.5px] text-ivory/60 mt-1.5">{{ __('$18,400 recovered in the last thirty days') }}</div></div></div>
</div>
</div>
<div class="lg:col-span-5">
<div class="lg:sticky lg:top-32 grid gap-5">
<div class="rounded-[18px] border border-ivory/15 bg-ivory/[.04] p-7 rv">
<div class="sc !text-[10px] text-brass">{{ __('Describe the journey') }}</div>
<p class="mt-4 font-serif text-[24px] md:text-[27px] leading-snug min-h-[120px]"><span id="aiText"></span><span class="caret text-brass">|</span></p>
<div class="mt-5 pt-5 border-t border-ivory/15 flex items-center justify-between text-[13px]"><span id="aiState" class="text-ivory/55">{{ __('Composing…') }}</span><span class="sc !text-[9.5px] text-ivory/50">{{ __('AI flow generator') }}</span></div>
</div>
<div class="grid grid-cols-3 rounded-[18px] border border-ivory/15 divide-x divide-ivory/15 rv">
<div class="p-5"><div class="font-serif text-[34px] leading-none">3,118</div><div class="sc !text-[9px] text-ivory/55 mt-2">{{ __('Carts recovered') }}</div></div>
<div class="p-5"><div class="font-serif text-[34px] leading-none">2.8×</div><div class="sc !text-[9px] text-ivory/55 mt-2">{{ __('Conversion') }}</div></div>
<div class="p-5"><div class="font-serif text-[34px] leading-none text-brass">22s</div><div class="sc !text-[9px] text-ivory/55 mt-2">{{ __('Prompt to flow') }}</div></div>
</div>
</div>
</div>
</div>
</div>
</section>

<!-- CHAPTER III · BROADCASTS -->
<section id="broadcasts" class="px-6 md:px-10 py-24 md:py-32">
<div class="max-w-[1400px] mx-auto grid lg:grid-cols-12 gap-14 items-center">
<div class="lg:col-span-6 lg:order-2">
<div class="flex items-end gap-5 rv"><span class="font-serif font-extrabold tracking-[-0.05em] text-brassd text-[110px] md:text-[140px] leading-[.75]">III.</span><span class="sc text-brassd pb-2">{{ __('Chapter three') }}<br>{{ __('The broadcasts') }}</span></div>
<h2 class="mt-8 font-serif font-extrabold tracking-[-0.04em] leading-[.95] text-[clamp(40px,4.8vw,76px)] rv">{{ __('Fifty thousand messages,') }} <em class="not-italic font-normal text-forest">{{ __('not one burnt rating.') }}</em></h2>
<p class="mt-6 text-[17px] leading-[1.75] text-ink/70 max-w-xl rv">{{ __('A multi-tier dispatcher paces every send to your Meta phone quality rating. Dynamic variables, spintax and automatic unsubscribe handling keep your numbers in good standing.') }}</p>
<ul class="mt-9 grid gap-4 text-[15.5px] rv">
<li class="flex gap-4"><span class="font-serif text-brassd w-6">i.</span>{{ __('Per-recipient timezones — arrives at 9:00 AM, wherever they are') }}</li>
<li class="flex gap-4"><span class="font-serif text-brassd w-6">ii.</span>{{ __('Pauses itself if the block rate exceeds 0.2%') }}</li>
<li class="flex gap-4"><span class="font-serif text-brassd w-6">iii.</span>{{ __('CSV import with 30+ custom fields and audience filters') }}</li>
</ul>
</div>
<div class="lg:col-span-6 lg:order-1 rv">
<div id="report" class="lift rounded-[18px] bg-paper border border-ink/10 p-7 md:p-10 shadow-[0_40px_90px_-60px_rgba(15,35,28,.5)]">
<div class="flex items-start justify-between gap-4"><div><div class="sc !text-[10px] text-brassd">{{ __('Campaign report') }}</div><div class="font-serif text-[30px] md:text-[36px] leading-tight mt-2">Black Friday <em class="not-italic">VIP wave</em></div></div><span class="sc !text-[9.5px] px-3 py-1.5 rounded-full border border-leaf/50 text-forest whitespace-nowrap">{{ __('Completed') }}</span></div>
<div class="mt-6 h-px bg-ink/25"></div><div class="h-px bg-ink/10 mt-[3px]"></div>
<div class="mt-2 text-[15px]">
<div class="flex items-baseline py-3.5"><span>{{ __('Audience') }}</span><span class="leader"></span><span class="font-serif text-[20px]"><span class="cnt" data-to="42100">42,100</span></span></div>
<div class="flex items-baseline py-3.5"><span>{{ __('Delivered') }}</span><span class="leader"></span><span class="font-serif text-[20px]"><span class="cnt" data-to="98.4" data-dec="1">98.4</span>%</span></div>
<div class="flex items-baseline py-3.5"><span>{{ __('Read') }}</span><span class="leader"></span><span class="font-serif text-[20px]"><span class="cnt" data-to="86.2" data-dec="1">86.2</span>%</span></div>
<div class="flex items-baseline py-3.5"><span>{{ __('Pacing') }}</span><span class="leader"></span><span class="font-serif text-[20px]">{{ __('25 per second') }}</span></div>
<div class="flex items-baseline py-3.5"><span>{{ __('Quality rating') }}</span><span class="leader"></span><span class="font-serif text-[20px] text-forest">{{ __('High') }}</span></div>
</div>
<div class="mt-3 h-px bg-ink/25"></div>
<div class="mt-6 flex items-end justify-between"><span class="sc !text-[10px] text-ink/55">{{ __('Attributed revenue') }}</span><span class="font-serif text-[46px] md:text-[56px] leading-none">$<span class="cnt" data-to="84200">84,200</span></span></div>
<div class="mt-5 h-[3px] bg-ink/10 overflow-hidden rounded-full"><div class="h-full bg-wa rule" style="width:86.2%"></div></div>
</div>
</div>
</div>
</section>

<!-- CHAPTER IV · CHANNELS -->
<section id="channels" class="px-6 md:px-10 pb-24 md:pb-32">
<div class="max-w-[1400px] mx-auto">
<div class="h-px bg-ink/20 rule"></div>
<div class="pt-16 grid lg:grid-cols-12 gap-10 items-end">
<div class="lg:col-span-7"><div class="flex items-end gap-5 rv"><span class="font-serif font-extrabold tracking-[-0.05em] text-brassd text-[110px] md:text-[140px] leading-[.75]">IV.</span><span class="sc text-brassd pb-2">{{ __('Chapter four') }}<br>{{ __('The channels') }}</span></div>
<h2 class="mt-8 font-serif font-extrabold tracking-[-0.04em] leading-[.95] text-[clamp(40px,4.8vw,76px)] rv">{{ __('Eleven channels,') }} <em class="not-italic font-normal text-forest">{{ __('one switchboard.') }}</em></h2></div>
<p class="lg:col-span-5 text-[17px] leading-[1.75] text-ink/70 rv">{{ __('Every message lands in the same queue, runs the same journeys and reports to the same ledger. Three WhatsApp engines — pick one per number, mix freely, change anytime.') }}</p>
</div>
<div class="mt-14 grid lg:grid-cols-2 gap-x-16 rv">
@php
$chansA = [['WhatsApp Cloud API','Official · verified badge'],['WhatsApp QR','Pair in 30 seconds'],['Twilio WhatsApp','Bring your senders'],['Instagram','DMs · story mentions'],['Messenger','Page inbox · ad attribution'],['Telegram','Bots · channels']];
$chansB = [['LINE','Official account'],['WeChat','Official accounts'],['Viber','Business messages'],['TikTok','DM automation'],['SMS','Carrier fallback · OTP']];
@endphp
<div>
@foreach ($chansA as $i => $c)<a href="{{ route('frontend.features') }}" class="idx-row flex items-baseline py-5 border-b border-ink/12 {{ $loop->last ? 'lg:border-b-0' : '' }}"><span class="sc !text-[10px] text-brassd w-12">Nº{{ str_pad($i+1,2,'0',STR_PAD_LEFT) }}</span><span class="font-serif text-[22px] md:text-[26px]">{{ $c[0] }}</span><span class="leader"></span><span class="text-[13px] text-ink/60 text-right">{{ $c[1] }}</span><span class="arr ml-3 text-brassd">→</span></a>@endforeach
</div>
<div>
@foreach ($chansB as $i => $c)<a href="{{ route('frontend.features') }}" class="idx-row flex items-baseline py-5 border-b border-ink/12"><span class="sc !text-[10px] text-brassd w-12">Nº{{ str_pad($i+7,2,'0',STR_PAD_LEFT) }}</span><span class="font-serif text-[22px] md:text-[26px]">{{ $c[0] }}</span><span class="leader"></span><span class="text-[13px] text-ink/60 text-right">{{ $c[1] }}</span><span class="arr ml-3 text-brassd">→</span></a>@endforeach
<div class="py-6"><p class="font-serif text-[18px] leading-snug text-ink/70">"{{ __('Run verified numbers for broadcasts while your agents\' own phones stay linked by QR — in the same workspace.') }}"</p></div>
</div>
</div>
</div>
</section>

<!-- CHAPTER V · LEDGER -->
<section id="ledger" class="px-6 md:px-10 pb-24 md:pb-32">
<div class="max-w-[1400px] mx-auto rounded-[22px] bg-paper border border-ink/10 p-7 md:p-14">
<div class="grid lg:grid-cols-12 gap-10 items-end">
<div class="lg:col-span-7"><div class="flex items-end gap-5 rv"><span class="font-serif font-extrabold tracking-[-0.05em] text-brassd text-[110px] md:text-[140px] leading-[.75]">V.</span><span class="sc text-brassd pb-2">{{ __('Chapter five') }}<br>{{ __('The ledger') }}</span></div>
<h2 class="mt-8 font-serif font-extrabold tracking-[-0.04em] leading-[.95] text-[clamp(40px,4.8vw,76px)] rv">{{ __('An honest account') }} <em class="not-italic font-normal text-forest">{{ __('of what you keep.') }}</em></h2></div>
<p class="lg:col-span-5 text-[17px] leading-[1.75] text-ink/70 rv">{{ __('Why teams switch to us: no per-seat fees and no per-message surcharges, ever.') }}</p>
</div>
<div class="mt-12 grid lg:grid-cols-12 gap-12">
<div class="lg:col-span-7 rv">
<div class="grid grid-cols-[1.2fr_1fr_1fr] gap-4 pb-4 border-b-2 border-ink/80"><span class="sc !text-[10px] text-ink/50">{{ __('Capability') }}</span><span class="font-serif text-[20px] text-forest">{{ $brandName ?? brand_name() }}</span><span class="font-serif text-[20px] text-ink/50">{{ __('Typical SaaS') }}</span></div>
@foreach ([['Per-message markup','$0.00','+$0.005–0.02'],['Team seats','Unlimited','$15–35 per agent'],['QR web numbers','Supported','Not supported'],['BYOK AI scoping','Workspace isolation','Shared pool markups'],['Self-hosted','Docker Compose','Cloud only']] as $row)
<div class="grid grid-cols-[1.2fr_1fr_1fr] gap-4 py-4 {{ $loop->last ? '' : 'border-b border-ink/12' }} text-[14.5px]"><span class="font-semibold">{{ __($row[0]) }}</span><span class="text-forest font-semibold">{{ __($row[1]) }}</span><span class="text-ink/60">{{ __($row[2]) }}</span></div>
@endforeach
</div>
<div class="lg:col-span-5 rv">
<div class="rounded-[18px] bg-ink text-ivory p-7 md:p-9">
<p class="font-serif text-[24px] md:text-[28px] leading-[1.35]">{{ __('A team of') }} <em class="not-italic text-brass" id="svAgV">8</em> {{ __('agents sending') }} <em class="not-italic text-brass" id="svMsV">40,000</em> {{ __('messages a month keeps') }}</p>
<div class="font-serif text-[64px] md:text-[84px] leading-none mt-4" id="svY">$7,200</div>
<div class="sc !text-[10px] text-ivory/55 mt-3">{{ __('every year') }}</div>
<div class="mt-8 grid gap-6">
<label class="block"><span class="sc !text-[9.5px] text-ivory/55">{{ __('Agents') }}</span><input id="svAg" class="mt-3 !bg-ivory/30" type="range" min="1" max="50" value="8"></label>
<label class="block"><span class="sc !text-[9.5px] text-ivory/55">{{ __('Messages per month') }}</span><input id="svMs" class="mt-3 !bg-ivory/30" type="range" min="1000" max="200000" step="1000" value="40000"></label>
</div>
<p class="mt-6 text-[12.5px] text-ivory/50 leading-relaxed">{{ __('Estimated with typical competitor fees of $25 per agent each month and $0.01 per message.') }}</p>
</div>
</div>
</div>
</div>
</section>

<!-- FAQ -->
@include('frontend.themes.classic._faq')

<!-- CTA -->
<section class="px-6 md:px-10 pb-24">
<div class="max-w-[1400px] mx-auto">
<div class="frame rounded-[18px] bg-wa text-onwa text-center px-6 py-20 md:py-28 rv">
<div class="sc text-onwa/70">{{ __('Fourteen days, complimentary') }}</div>
<h2 class="mt-6 font-serif font-extrabold tracking-[-0.045em] leading-[.92] text-[clamp(52px,8vw,136px)]">{{ __('Begin the') }} <em class="not-italic font-normal">{{ __('conversation.') }}</em></h2>
<p class="mt-7 max-w-xl mx-auto text-[17px] leading-relaxed text-onwa/75">{{ __('Join 4,200+ businesses running customer journeys across eleven live channels. Self-host on your own infrastructure or launch on our managed cloud.') }}</p>
<div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-5">
<a href="{{ route('register') }}" class="inline-flex items-center gap-3 h-14 px-8 rounded-full bg-onwa text-wa hover:bg-ink transition text-[15px] font-semibold">{{ __('Begin your 14-day trial') }}<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
<a href="{{ route('frontend.contact') }}" class="ul text-[15px] font-semibold pb-1">{{ __('Talk to our team') }}</a>
</div>
<div class="mt-6 text-[13px] text-onwa/60">{{ __('Setup in under three minutes · No card required') }}</div>
</div>
</div>
</section>

@endsection
