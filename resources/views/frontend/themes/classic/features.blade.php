@extends('frontend.themes.classic.layout')
@section('title', __('Features') . ' — ' . brand_name())
@section('content')

<section class="px-6 md:px-10 pt-16 md:pt-24 pb-10">
<div class="max-w-[1400px] mx-auto">
<div class="sc text-brassd rv">{{ __('The platform') }}</div>
<h1 class="mt-6 font-serif font-extrabold tracking-[-0.045em] leading-[.92] text-[clamp(44px,7vw,116px)] rv">{{ __('Everything the') }} <em class="not-italic font-normal text-forest">{{ __('conversation needs.') }}</em></h1>
<p class="mt-7 max-w-[640px] text-[17px] md:text-[19px] leading-[1.7] text-ink/70 rv">{{ __('A unified inbox, a visual flow studio, paced broadcasting and eleven channels — each built to work together, reporting to a single ledger.') }}</p>
</div>
</section>

<section class="px-6 md:px-10 pb-16">
<div class="max-w-[1400px] mx-auto">
<div class="h-px bg-ink/20 rule"></div>
<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-px bg-ink/10 mt-0 rounded-[18px] overflow-hidden border border-ink/10">
@php
$features = [
  ['Unified team inbox','Every channel in one queue with assignment, notes and SLA timers.'],
  ['Visual flow studio','Drag triggers, delays, conditions, AI and payments — zero code.'],
  ['AI flow generator','Describe a journey in plain words; a draft is built in seconds.'],
  ['Smart broadcasting','Paced to your Meta quality rating, with auto-pause protection.'],
  ['Approved templates','Build, submit and reuse pre-verified WhatsApp templates.'],
  ['BYOK AI copilots','Each workspace runs on its own key — isolated, never shared.'],
  ['Contact CRM','Order history, lifecycle tags and custom fields beside every chat.'],
  ['Campaign analytics','Delivery, read, click and revenue, attributed per campaign.'],
  ['Three WhatsApp engines','Cloud API, QR and Twilio — mix freely, per number.'],
];
@endphp
@foreach ($features as $i => $f)
<div class="bg-paper p-7 lg:p-9 rv lift">
<div class="flex items-start gap-4"><span class="font-serif font-extrabold text-brassd text-[34px] leading-none">{{ str_pad($i+1,2,'0',STR_PAD_LEFT) }}</span><div><h3 class="font-serif text-[23px] leading-tight">{{ __($f[0]) }}</h3><p class="mt-2 text-[14.5px] leading-relaxed text-ink/65">{{ __($f[1]) }}</p></div></div>
</div>
@endforeach
</div>
</div>
</section>

@include('frontend.themes.classic._feature-areas')

<!-- Channels index -->
<section class="px-6 md:px-10 pb-24 md:pb-28">
<div class="max-w-[1400px] mx-auto">
<div class="flex items-end gap-5 rv mb-10"><span class="font-serif font-extrabold tracking-[-0.05em] text-brassd text-[80px] md:text-[110px] leading-[.75]">11</span><span class="sc text-brassd pb-3">{{ __('Channels, one switchboard') }}</span></div>
<div class="grid lg:grid-cols-2 gap-x-16 rv">
@php
$chans = [['WhatsApp Cloud API','Official · verified badge'],['WhatsApp QR','Pair in 30 seconds'],['Twilio WhatsApp','Bring your senders'],['Instagram','DMs · story mentions'],['Messenger','Page inbox · ads'],['Telegram','Bots · channels'],['LINE','Official account'],['WeChat','Official accounts'],['Viber','Business messages'],['TikTok','DM automation'],['SMS','Carrier fallback · OTP'],['Email','Native IMAP / SMTP']];
$half = ceil(count($chans)/2);
@endphp
@foreach ([array_slice($chans,0,$half), array_slice($chans,$half)] as $col => $group)
<div>
@foreach ($group as $i => $c)<div class="idx-row flex items-baseline py-5 border-b border-ink/12"><span class="sc !text-[10px] text-brassd w-12">Nº{{ str_pad($col*$half+$i+1,2,'0',STR_PAD_LEFT) }}</span><span class="font-serif text-[22px] md:text-[26px]">{{ $c[0] }}</span><span class="leader"></span><span class="text-[13px] text-ink/60 text-right">{{ $c[1] }}</span></div>@endforeach
</div>
@endforeach
</div>
</div>
</section>

@include('frontend.themes.classic._cta')
@endsection
