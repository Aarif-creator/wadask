@extends('frontend.themes.modern.layout')
@section('title', __('Pricing') . ' — ' . brand_name())
@section('content')
@php
    $cur = $selectedCurrency ?? strtoupper((string) \App\Models\SystemSetting::get('default_currency', 'USD'));
    $packages = \App\Models\Package::active()->where('type', 'plan')->where('currency', $cur)->orderBy('sort_order')->get();
    $fmt = function ($amount) use ($cur) {
        try { return \App\Support\FormatSettings::display((float) $amount, $cur); }
        catch (\Throwable $e) { return $cur . ' ' . number_format((float) $amount, 2); }
    };
@endphp

<section class="relative px-[4vw] pt-36 md:pt-44 pb-12 overflow-hidden text-center">
<div class="absolute inset-0 grid-bg pointer-events-none"></div>
<div class="relative rv">
<div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">// {{ __('Transparent pricing') }}</div>
<h1 class="mt-4 font-display font-extrabold tracking-[-0.045em] leading-[.9] text-[clamp(46px,7.4vw,120px)]">{{ __('No seat tax.') }}<br><span class="text-accentx">{{ __('No markup.') }}</span></h1>
<p class="mt-7 max-w-[560px] mx-auto text-[17px] md:text-[18.5px] leading-[1.6] text-fg/70">{{ __('Unlimited agents on every plan. Pay Meta\'s rates directly — we never surcharge messages.') }}</p>
@if (($availableCurrencies ?? collect())->count() > 1)
<form method="GET" class="mt-7 inline-flex items-center gap-2 rv">
<span class="font-mono text-[10px] uppercase tracking-[.14em] text-fg/50">{{ __('Currency') }}</span>
<select name="currency" onchange="this.form.submit()" class="bg-surface border border-fg/15 rounded-full px-4 py-2 text-[13px] font-semibold text-fg">
@foreach ($availableCurrencies as $c)<option value="{{ $c->code }}" @selected($c->code === $cur)>{{ $c->code }}</option>@endforeach
</select>
</form>
@endif
</div>
</section>

<section class="px-[4vw] pb-20">
@if ($packages->isEmpty())
<div class="text-center py-16 rv"><p class="font-display text-[22px] text-fg/60">{{ __('Pricing is being updated —') }} <a href="{{ route('frontend.contact') }}" class="text-accentx underline">{{ __('talk to us') }}</a>.</p></div>
@else
<div data-fc-skip class="grid md:grid-cols-2 lg:grid-cols-{{ min($packages->count(), 4) }} gap-4">
@foreach ($packages as $p)
@php $price = (float) ($p->offer_price ?: $p->plan_amount); $hasOffer = $p->offer_price && (float) $p->offer_price < (float) $p->plan_amount; @endphp
<div class="rv spot flex flex-col rounded-[28px] p-7 border {{ $p->is_highlighted ? 'border-accent/50 bg-accent/10' : 'border-fg/10 bg-surface' }}">
<div class="flex items-center justify-between">
<h3 class="font-display text-[24px] font-bold">{{ $p->pname }}</h3>
@if ($p->is_highlighted)<span class="font-mono text-[9px] uppercase tracking-[.14em] px-2.5 py-1 rounded-full bg-accent text-onaccent">{{ __('Popular') }}</span>@endif
</div>
@if ($p->subtitle)<p class="mt-2 text-[13px] text-fg/55">{{ $p->subtitle }}</p>@endif
<div class="mt-6">
@if ($p->free || $price <= 0)
<div class="font-display text-[46px] font-extrabold leading-none">{{ __('Free') }}</div>
@else
@if ($hasOffer)<div class="text-[13px] line-through text-fg/40">{{ $fmt($p->plan_amount) }}</div>@endif
<div class="font-display text-[46px] font-extrabold leading-none">{{ $fmt($price) }}</div>
<div class="font-mono text-[10px] uppercase tracking-[.12em] text-fg/50 mt-2">{{ $p->plan_duration ? '/ ' . $p->plan_duration : '' }}</div>
@endif
</div>
<ul class="mt-6 grid gap-2.5 text-[13.5px] flex-1 text-fg/75">
@foreach (collect([
    __('Unlimited agents'),
    $p->monthly_messages_limit ? number_format($p->monthly_messages_limit) . ' ' . __('messages / month') : __('Generous message volume'),
    $p->device_limit ? $p->device_limit . ' ' . __('connected numbers') : __('Connect your numbers'),
    $p->access_ai_agents ? __('AI agents & copilots') : null,
    $p->access_analytics ? __('Full analytics & reports') : null,
])->filter()->take(5) as $feat)
<li class="flex gap-2.5"><svg class="w-4 h-3 mt-1 shrink-0 text-accentx" viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg>{{ $feat }}</li>
@endforeach
</ul>
<a href="{{ $p->cta_url ?: route('register') }}" class="mt-7 inline-flex items-center justify-center h-12 rounded-full font-bold text-[14px] transition {{ $p->is_highlighted ? 'bg-accent text-onaccent' : 'bg-fg text-base hover:bg-accent hover:text-onaccent' }}">{{ $p->cta_label ?: __('Start free trial') }}</a>
</div>
@endforeach
</div>
@endif
</section>

@include('frontend.themes.modern._faq', ['faqs' => [
    [__('Are there per-seat fees?'), __('No. Every plan includes unlimited agents — you are never charged per team member.')],
    [__('Do you add per-message markup?'), __('No. You pay Meta\'s conversation rates directly; we never surcharge messages.')],
    [__('Can I change plans later?'), __('Yes, upgrade or downgrade any time. Changes apply from your next billing cycle.')],
    [__('Is self-hosting available?'), __('Yes. Run the whole platform on your own infrastructure with Docker Compose.')],
]])
@include('frontend.themes.modern._cta', ['ctaHeadline' => __('Start free.')])
@endsection
