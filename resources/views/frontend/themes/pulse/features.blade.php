@extends('frontend.themes.pulse.layout')
@section('title', __('Features') . ' — ' . brand_name())
@section('content')

<section class="relative px-[4vw] pt-36 md:pt-44 pb-16 overflow-hidden">
<div class="absolute inset-0 grid-bg pointer-events-none"></div>
<div class="relative rv">
<div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">// {{ __('The platform') }}</div>
<h1 class="mt-4 font-display font-extrabold tracking-[-0.045em] leading-[.9] text-[clamp(46px,7.4vw,120px)]">{{ __('Everything the') }}<br><span class="text-accentx">{{ __('conversation needs.') }}</span></h1>
<p class="mt-7 max-w-[600px] text-[17px] md:text-[18.5px] leading-[1.6] text-fg/70">{{ __('A unified inbox, a visual flow studio, paced broadcasting and eleven channels — each built to work together, reporting to a single ledger.') }}</p>
</div>
</section>

<section class="px-[4vw] pb-20">
<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
@php
$features = [
  ['01','Unified team inbox','Every channel in one queue with assignment, notes and SLA timers.'],
  ['02','Visual flow studio','Drag triggers, delays, conditions, AI and payments — zero code.'],
  ['03','AI flow generator','Describe a journey in plain words; a draft is built in seconds.'],
  ['04','Smart broadcasting','Paced to your Meta quality rating, with auto-pause protection.'],
  ['05','Approved templates','Build, submit and reuse pre-verified WhatsApp templates.'],
  ['06','BYOK AI copilots','Each workspace runs on its own key — isolated, never shared.'],
  ['07','Contact CRM','Order history, lifecycle tags and custom fields beside every chat.'],
  ['08','Campaign analytics','Delivery, read, click and revenue, attributed per campaign.'],
  ['09','Three WhatsApp engines','Cloud API, QR and Twilio — mix freely, per number.'],
];
@endphp
@foreach ($features as $f)
<div class="spot rv rounded-[26px] border border-fg/10 bg-surface p-7">
<div class="font-mono text-[11px] text-accentx">{{ $f[0] }}</div>
<h3 class="mt-4 font-display text-[23px] font-bold leading-tight">{{ __($f[1]) }}</h3>
<p class="mt-2.5 text-[14.5px] leading-relaxed text-fg/60">{{ __($f[2]) }}</p>
</div>
@endforeach
</div>
</section>

@include('frontend.themes.modern._feature-areas', ['ftTop' => 68, 'ftVariant' => 'pulse'])

<section class="px-[4vw] pb-24 rv">
<div class="rounded-[30px] border border-fg/10 bg-surface p-7 md:p-10">
<div class="flex items-end gap-5 mb-8"><span class="font-display font-extrabold text-accentx text-[70px] md:text-[96px] leading-[.8]">11</span><span class="font-mono text-[11px] uppercase tracking-[.2em] text-fg/55 pb-3">{{ __('Channels · one switchboard') }}</span></div>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
@foreach (['WhatsApp Cloud API','WhatsApp QR','Twilio WhatsApp','Instagram','Messenger','Telegram','LINE','WeChat','Viber','TikTok','SMS','Email'] as $ch)
<div class="flex items-center gap-3 p-3.5 rounded-2xl bg-fg/[.05]"><span class="w-2 h-2 rounded-full bg-accent"></span><span class="text-[14px] font-semibold">{{ $ch }}</span></div>
@endforeach
</div>
</div>
</section>

@include('frontend.themes.pulse._cta', ['ctaHeadline' => __('See it run.')])
@endsection
