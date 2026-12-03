@extends('frontend.themes.classic.layout')
@section('title', __('About') . ' — ' . brand_name())
@section('content')

<section class="px-6 md:px-10 pt-16 md:pt-24 pb-10">
<div class="max-w-[1400px] mx-auto">
<div class="sc text-brassd rv">{{ __('Our story') }}</div>
<h1 class="mt-6 font-serif font-extrabold tracking-[-0.045em] leading-[.92] text-[clamp(44px,7vw,116px)] rv">{{ __('Built for teams who') }} <em class="not-italic font-normal text-forest">{{ __('refuse the markup.') }}</em></h1>
<p class="mt-7 max-w-[680px] text-[17px] md:text-[19px] leading-[1.7] text-ink/70 rv">{{ __('We started :brand because messaging tools charged by the seat and by the message, then locked your numbers and your data inside their cloud. We built the opposite: unlimited agents, no surcharges, your keys, your infrastructure.', ['brand' => brand_name()]) }}</p>
</div>
</section>

<section class="px-6 md:px-10 pb-16">
<div class="max-w-[1400px] mx-auto">
<div class="h-px bg-ink/20 rule"></div>
<div class="grid grid-cols-2 lg:grid-cols-4">
@foreach ([['240','M+','Messages each month'],['4,218','','Active workspaces'],['99.4','%','Delivery rate'],['11','','Live channels']] as $i => $s)
<div class="py-8 pr-6 {{ $i ? 'lg:pl-8 lg:border-l border-ink/12' : '' }} rv"><div class="font-serif text-[46px] md:text-[56px] leading-none">{{ $s[0] }}<span class="text-brass">{{ $s[1] }}</span></div><div class="sc !text-[10px] text-ink/55 mt-3">{{ __($s[2]) }}</div></div>
@endforeach
</div>
<div class="h-px bg-ink/20 rule"></div>
</div>
</section>

<section class="px-6 md:px-10 py-16 md:py-24">
<div class="max-w-[1400px] mx-auto grid lg:grid-cols-12 gap-12">
<div class="lg:col-span-4 rv"><h2 class="font-serif font-extrabold tracking-[-0.04em] leading-[.95] text-[clamp(34px,4vw,60px)]">{{ __('What we') }} <em class="not-italic font-normal text-forest">{{ __('believe.') }}</em></h2></div>
<div class="lg:col-span-8 rv">
<div class="h-px bg-ink/25"></div>
@foreach ([
  ['Own your numbers','Cloud API or QR — your senders, your verified badge, portable at any time.'],
  ['No token leakage','Every workspace runs AI on its own key, isolated from the admin balance.'],
  ['Honest billing','Unlimited seats and zero per-message markup, on every plan.'],
  ['Self-host or cloud','Run it on your own infrastructure, or let us host it for you.'],
] as $v)
<div class="flex gap-6 py-7 border-b border-ink/15"><span class="font-serif text-brassd text-[22px] w-10">→</span><div><div class="font-serif text-[24px] md:text-[28px] leading-snug">{{ __($v[0]) }}</div><div class="text-[15px] text-ink/60 mt-2 max-w-xl">{{ __($v[1]) }}</div></div></div>
@endforeach
</div>
</div>
</section>

@include('frontend.themes.classic._about-more')

@include('frontend.themes.classic._cta', ['ctaHeadline' => __('Join the conversation.')])
@endsection
