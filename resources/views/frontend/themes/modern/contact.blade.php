@extends('frontend.themes.modern.layout')
@section('title', __('Contact') . ' — ' . brand_name())
@section('content')
@php $topic = old('topic', 'sales'); @endphp

<section class="relative px-[4vw] pt-36 md:pt-44 pb-20 overflow-hidden">
<div class="absolute inset-0 grid-bg pointer-events-none"></div>
<div class="relative grid lg:grid-cols-12 gap-12">
<div class="lg:col-span-5 rv">
<div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">// {{ __('Say hello') }}</div>
<h1 class="mt-4 font-display font-extrabold tracking-[-0.045em] leading-[.9] text-[clamp(44px,6vw,96px)]">{{ __("Let's talk.") }}</h1>
<p class="mt-6 text-[17px] leading-[1.6] text-fg/70 max-w-md">{{ __('Questions on migration, pricing or self-hosting? Send a note and a human replies — usually within one business day.') }}</p>
<div class="mt-9 grid gap-3">
@foreach ([['Sales & migration','Moving from another tool? We handle the WABA transfer for you.'],['Support','Already on board? Reach the team from inside your workspace too.'],['Partnerships','Agencies and resellers — let\'s build something together.']] as $i => $c)
<div class="flex gap-4 p-4 rounded-2xl border border-fg/10"><span class="font-mono text-[11px] text-accentx mt-1">{{ chr(65 + $i) }}</span><div><div class="font-semibold">{{ __($c[0]) }}</div><div class="text-[13.5px] text-fg/55 mt-0.5">{{ __($c[1]) }}</div></div></div>
@endforeach
</div>
</div>
<div class="lg:col-span-7 rv">
<div class="rounded-[30px] border border-fg/10 bg-surface p-7 md:p-10">
@if (session('status') || session('success'))
<div class="mb-6 rounded-2xl border border-accent/40 bg-accent/10 px-5 py-4 text-[14px] text-accentx">{{ session('status') ?? session('success') ?? __('Thank you — your message has been sent.') }}</div>
@endif
@if ($errors->any())
<div class="mb-6 rounded-2xl border border-red-500/40 bg-red-500/10 px-5 py-4 text-[13.5px] text-red-400">{{ $errors->first() }}</div>
@endif
<form method="POST" action="{{ route('frontend.contact.submit') }}" class="grid gap-5">
@csrf
<input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
<div class="grid sm:grid-cols-2 gap-5">
<label class="block"><span class="font-mono text-[10px] uppercase tracking-[.14em] text-fg/55">{{ __('Your name') }}</span><input type="text" name="name" value="{{ old('name') }}" required maxlength="160" class="mt-2 w-full h-12 rounded-2xl border border-fg/15 bg-base/60 px-4 text-[14px] text-fg focus:outline-none focus:border-accent"></label>
<label class="block"><span class="font-mono text-[10px] uppercase tracking-[.14em] text-fg/55">{{ __('Email') }}</span><input type="email" name="email" value="{{ old('email') }}" required maxlength="190" class="mt-2 w-full h-12 rounded-2xl border border-fg/15 bg-base/60 px-4 text-[14px] text-fg focus:outline-none focus:border-accent"></label>
</div>
<label class="block"><span class="font-mono text-[10px] uppercase tracking-[.14em] text-fg/55">{{ __('Company') }} <span class="text-fg/35">{{ __('(optional)') }}</span></span><input type="text" name="company" value="{{ old('company') }}" maxlength="160" class="mt-2 w-full h-12 rounded-2xl border border-fg/15 bg-base/60 px-4 text-[14px] text-fg focus:outline-none focus:border-accent"></label>
<div>
<span class="font-mono text-[10px] uppercase tracking-[.14em] text-fg/55">{{ __("What's this about?") }}</span>
<div class="mt-3 flex flex-wrap gap-2.5">
@foreach (['sales' => __('Sales'), 'support' => __('Support'), 'partnership' => __('Partnership'), 'other' => __('Other')] as $val => $lbl)
<label class="cursor-pointer"><input type="radio" name="topic" value="{{ $val }}" @checked($topic === $val) class="sr-only peer"><span class="inline-flex items-center h-10 px-5 rounded-full border border-fg/15 text-[13px] font-semibold peer-checked:bg-accent peer-checked:text-onaccent peer-checked:border-accent transition">{{ $lbl }}</span></label>
@endforeach
</div>
</div>
<label class="block"><span class="font-mono text-[10px] uppercase tracking-[.14em] text-fg/55">{{ __('Message') }}</span><textarea name="message" rows="5" required maxlength="5000" class="mt-2 w-full rounded-2xl border border-fg/15 bg-base/60 px-4 py-3 text-[14px] leading-relaxed text-fg focus:outline-none focus:border-accent">{{ old('message') }}</textarea></label>
<button type="submit" class="mag inline-flex items-center justify-center gap-3 h-14 px-8 rounded-full bg-accent text-onaccent text-[15px] font-bold">{{ __('Send message') }}<svg width="13" height="13" viewBox="0 0 12 12"><path d="M2 10L10 2M10 2H4M10 2V8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
</form>
</div>
</div>
</div>
</section>

@include('frontend.themes.modern._faq', ['faqs' => [
    [__('How fast do you reply?'), __('Sales and support answer within a few hours on business days, usually much faster on WhatsApp.')],
    [__('Can you help us migrate?'), __('Yes. We move your WhatsApp number, templates and contacts over with you, with no downtime.')],
    [__('Do you offer a demo?'), __('Yes. Book a walkthrough and we will set it up around your channels and use cases.')],
    [__('Where is my data stored?'), __('On our cloud, or on your own servers if you self-host. Every workspace is isolated.')],
]])

@include('frontend.themes.modern._cta', ['ctaHeadline' => __('Say hello.')])
@endsection
