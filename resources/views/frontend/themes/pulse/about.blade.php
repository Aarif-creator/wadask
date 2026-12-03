@extends('frontend.themes.pulse.layout')
@section('title', __('About') . ' — ' . brand_name())
@section('content')

<section class="relative px-[4vw] pt-36 md:pt-44 pb-16 overflow-hidden">
<div class="absolute inset-0 grid-bg pointer-events-none"></div>
<div class="relative rv">
<div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">// {{ __('Our story') }}</div>
<h1 class="mt-4 font-display font-extrabold tracking-[-0.045em] leading-[.9] text-[clamp(44px,7vw,116px)]">{{ __('Built for teams who') }}<br><span class="text-accentx">{{ __('refuse the markup.') }}</span></h1>
<p class="mt-7 max-w-[680px] text-[17px] md:text-[18.5px] leading-[1.6] text-fg/70">{{ __('We started :brand because messaging tools charged by the seat and by the message, then locked your numbers and data inside their cloud. We built the opposite: unlimited agents, no surcharges, your keys, your infrastructure.', ['brand' => brand_name()]) }}</p>
</div>
</section>

<section class="bg-fg text-base px-[4vw] py-20 md:py-24 overflow-hidden rv">
<div class="grid grid-cols-2 md:grid-cols-4 border-t border-base/20">
@foreach ([['240','M+','Messages each month'],['4,218','','Active workspaces'],['99.4','%','Delivery rate'],['11','','Live channels']] as $s)
<div class="pt-6 pr-6"><div class="font-display text-[44px] md:text-[60px] font-extrabold leading-none">{{ $s[0] }}<span class="text-accent">{{ $s[1] }}</span></div><div class="mt-2 font-mono text-[11px] uppercase tracking-[.14em] opacity-60">{{ __($s[2]) }}</div></div>
@endforeach
</div>
</section>

<section class="px-[4vw] py-20 md:py-28">
<div class="grid lg:grid-cols-12 gap-10">
<div class="lg:col-span-4 rv"><h2 class="font-display font-extrabold tracking-[-0.04em] leading-[.95] text-[clamp(34px,4.4vw,64px)]">{{ __('What we') }} <span class="text-accentx">{{ __('believe.') }}</span></h2></div>
<div class="lg:col-span-8 grid sm:grid-cols-2 gap-4 rv">
@foreach ([
  ['Own your numbers','Cloud API or QR — your senders, your verified badge, portable at any time.'],
  ['No token leakage','Every workspace runs AI on its own key, isolated from the admin balance.'],
  ['Honest billing','Unlimited seats and zero per-message markup, on every plan.'],
  ['Self-host or cloud','Run it on your own infrastructure, or let us host it for you.'],
] as $v)
<div class="spot rounded-[26px] border border-fg/10 bg-surface p-6"><div class="font-display text-[22px] font-bold">{{ __($v[0]) }}</div><div class="text-[14.5px] text-fg/60 mt-2 leading-relaxed">{{ __($v[1]) }}</div></div>
@endforeach
</div>
</div>
</section>

@include('frontend.themes.modern._about-more', ['ftVariant' => 'pulse'])

@include('frontend.themes.pulse._cta', ['ctaHeadline' => __('Join us.')])
@endsection
