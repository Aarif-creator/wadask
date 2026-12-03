@extends('frontend.themes.classic.layout')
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

<section class="px-6 md:px-10 pt-16 md:pt-24 pb-10">
<div class="max-w-[1400px] mx-auto text-center">
<div class="sc text-brassd rv">{{ __('The ledger') }}</div>
<h1 class="mt-6 font-serif font-extrabold tracking-[-0.045em] leading-[.92] text-[clamp(44px,7vw,116px)] rv">{{ __('Honest pricing,') }} <em class="not-italic font-normal text-forest">{{ __('no surprises.') }}</em></h1>
<p class="mt-7 max-w-[600px] mx-auto text-[17px] md:text-[19px] leading-[1.7] text-ink/70 rv">{{ __('No per-seat fees. No per-message surcharges. Unlimited agents on every plan.') }}</p>
@if (($availableCurrencies ?? collect())->count() > 1)
<form method="GET" class="mt-7 inline-flex items-center gap-2 rv">
<span class="sc !text-[10px] text-ink/50">{{ __('Currency') }}</span>
<select name="currency" onchange="this.form.submit()" class="bg-paper border border-ink/15 rounded-full px-4 py-2 text-[13px] font-semibold">
@foreach ($availableCurrencies as $c)<option value="{{ $c->code }}" @selected($c->code === $cur)>{{ $c->code }}</option>@endforeach
</select>
</form>
@endif
</div>
</section>

<section class="px-6 md:px-10 pb-16">
<div class="max-w-[1400px] mx-auto">
@if ($packages->isEmpty())
<div class="text-center py-20 rv"><p class="font-serif text-[22px] text-ink/60">{{ __('Pricing is being updated. Please check back shortly or') }} <a href="{{ route('frontend.contact') }}">{{ __('talk to us') }}</a>.</p></div>
@else
<div data-fc-skip class="grid md:grid-cols-2 lg:grid-cols-{{ min($packages->count(), 4) }} gap-5">
@foreach ($packages as $p)
@php $price = (float) ($p->offer_price ?: $p->plan_amount); $hasOffer = $p->offer_price && (float) $p->offer_price < (float) $p->plan_amount; @endphp
<div class="rv lift rounded-[18px] border p-7 flex flex-col {{ $p->is_highlighted ? 'bg-ink text-ivory border-ink' : 'bg-paper border-ink/10' }}">
<div class="flex items-center justify-between">
<h3 class="font-serif text-[26px] leading-none">{{ $p->pname }}</h3>
@if ($p->is_highlighted)<span class="sc !text-[9px] px-2.5 py-1 rounded-full border border-brass/60 text-brass">{{ __('Popular') }}</span>@endif
</div>
@if ($p->subtitle)<p class="mt-2 text-[13.5px] {{ $p->is_highlighted ? 'text-ivory/60' : 'text-ink/55' }}">{{ $p->subtitle }}</p>@endif
<div class="mt-6">
@if ($p->free || $price <= 0)
<div class="font-serif text-[48px] leading-none">{{ __('Free') }}</div>
@else
@if ($hasOffer)<div class="text-[14px] line-through {{ $p->is_highlighted ? 'text-ivory/45' : 'text-ink/40' }}">{{ $fmt($p->plan_amount) }}</div>@endif
<div class="font-serif text-[48px] leading-none">{{ $fmt($price) }}</div>
<div class="sc !text-[9.5px] {{ $p->is_highlighted ? 'text-ivory/55' : 'text-ink/50' }} mt-2">{{ $p->plan_duration ? '/ ' . $p->plan_duration : '' }}{{ $p->lifetime ? ' · ' . __('lifetime') : '' }}</div>
@endif
</div>
<ul class="mt-6 grid gap-2.5 text-[13.5px] flex-1 {{ $p->is_highlighted ? 'text-ivory/80' : 'text-ink/70' }}">
@foreach (collect([
    $p->user_seat_limit ? __('Unlimited agents') : __('Unlimited agents'),
    $p->monthly_messages_limit ? number_format($p->monthly_messages_limit) . ' ' . __('messages / month') : __('Generous message volume'),
    $p->device_limit ? $p->device_limit . ' ' . __('connected numbers') : __('Connect your numbers'),
    $p->access_ai_agents ? __('AI agents & copilots') : null,
    $p->access_analytics ? __('Full analytics & reports') : null,
])->filter()->take(5) as $feat)
<li class="flex gap-2.5"><svg class="w-4 h-3 mt-1 shrink-0 {{ $p->is_highlighted ? 'text-brass' : 'text-forest' }}" viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg>{{ $feat }}</li>
@endforeach
</ul>
<a href="{{ $p->cta_url ?: route('register') }}" class="mt-7 inline-flex items-center justify-center h-12 rounded-full font-semibold text-[14px] transition {{ $p->is_highlighted ? 'bg-wa text-onwa hover:bg-ivory hover:text-ink' : 'bg-ink text-ivory hover:bg-wa hover:text-onwa' }}">{{ $p->cta_label ?: __('Start free trial') }}</a>
</div>
@endforeach
</div>
@endif
</div>
</section>

@include('frontend.themes.classic._faq', ['faqs' => [
    [__('Are there per-seat fees?'), __('No. Every plan includes unlimited agents — you are never charged per team member.')],
    [__('Do you add per-message markup?'), __('No. You pay Meta\'s conversation rates directly; we never surcharge messages.')],
    [__('Can I change plans later?'), __('Yes, upgrade or downgrade any time. Changes apply from your next billing cycle.')],
    [__('Is self-hosting available?'), __('Yes. Run the whole platform on your own infrastructure with Docker Compose.')],
]])

@include('frontend.themes.classic._cta', ['ctaHeadline' => __('Start free. Upgrade when ready.')])
@endsection
