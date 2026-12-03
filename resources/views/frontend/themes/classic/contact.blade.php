@extends('frontend.themes.classic.layout')
@section('title', __('Contact') . ' — ' . brand_name())
@section('content')
@php $topic = old('topic', 'sales'); @endphp

<section class="px-6 md:px-10 pt-16 md:pt-24 pb-16">
<div class="max-w-[1400px] mx-auto grid lg:grid-cols-12 gap-14">
<div class="lg:col-span-5 rv">
<div class="sc text-brassd">{{ __('Correspondence') }}</div>
<h1 class="mt-6 font-serif font-extrabold tracking-[-0.045em] leading-[.92] text-[clamp(40px,5.2vw,88px)]">{{ __('Let\'s') }} <em class="not-italic font-normal text-forest">{{ __('talk.') }}</em></h1>
<p class="mt-6 text-[17px] leading-[1.7] text-ink/70 max-w-md">{{ __('Questions on migration, pricing or self-hosting? Send a note and a human replies — usually within one business day.') }}</p>
<div class="mt-10 grid gap-5">
<div class="flex gap-4"><span class="font-serif text-brassd text-[20px] w-8">i.</span><div><div class="font-semibold text-[16px]">{{ __('Sales & migration') }}</div><div class="text-[14.5px] text-ink/60 mt-1">{{ __('Moving from another tool? We handle the WABA transfer for you.') }}</div></div></div>
<div class="flex gap-4"><span class="font-serif text-brassd text-[20px] w-8">ii.</span><div><div class="font-semibold text-[16px]">{{ __('Support') }}</div><div class="text-[14.5px] text-ink/60 mt-1">{{ __('Already on board? Reach the team from inside your workspace too.') }}</div></div></div>
<div class="flex gap-4"><span class="font-serif text-brassd text-[20px] w-8">iii.</span><div><div class="font-semibold text-[16px]">{{ __('Partnerships') }}</div><div class="text-[14.5px] text-ink/60 mt-1">{{ __('Agencies and resellers — let\'s build something together.') }}</div></div></div>
</div>
</div>
<div class="lg:col-span-7 rv">
<div class="rounded-[18px] bg-paper border border-ink/10 p-7 md:p-10">
@if (session('status') || session('success'))
<div class="mb-6 rounded-xl border border-leaf/50 bg-wa/10 px-5 py-4 text-[14px] text-forest">{{ session('status') ?? session('success') ?? __('Thank you — your message has been sent.') }}</div>
@endif
@if ($errors->any())
<div class="mb-6 rounded-xl border border-red-300 bg-red-50 px-5 py-4 text-[13.5px] text-red-700">{{ $errors->first() }}</div>
@endif
<form method="POST" action="{{ route('frontend.contact.submit') }}" class="grid gap-5">
@csrf
<input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
<div class="grid sm:grid-cols-2 gap-5">
<label class="block"><span class="sc !text-[9.5px] text-ink/55">{{ __('Your name') }}</span><input type="text" name="name" value="{{ old('name') }}" required maxlength="160" class="mt-2 w-full h-12 rounded-xl border border-ink/15 bg-white px-4 text-[14px] focus:outline-none focus:border-forest"></label>
<label class="block"><span class="sc !text-[9.5px] text-ink/55">{{ __('Email') }}</span><input type="email" name="email" value="{{ old('email') }}" required maxlength="190" class="mt-2 w-full h-12 rounded-xl border border-ink/15 bg-white px-4 text-[14px] focus:outline-none focus:border-forest"></label>
</div>
<label class="block"><span class="sc !text-[9.5px] text-ink/55">{{ __('Company') }} <span class="text-ink/35">{{ __('(optional)') }}</span></span><input type="text" name="company" value="{{ old('company') }}" maxlength="160" class="mt-2 w-full h-12 rounded-xl border border-ink/15 bg-white px-4 text-[14px] focus:outline-none focus:border-forest"></label>
<div>
<span class="sc !text-[9.5px] text-ink/55">{{ __('What\'s this about?') }}</span>
<div class="mt-3 flex flex-wrap gap-2.5">
@foreach (['sales' => __('Sales'), 'support' => __('Support'), 'partnership' => __('Partnership'), 'other' => __('Other')] as $val => $lbl)
<label class="cursor-pointer"><input type="radio" name="topic" value="{{ $val }}" @checked($topic === $val) class="sr-only peer"><span class="inline-flex items-center h-10 px-5 rounded-full border border-ink/15 text-[13px] font-semibold peer-checked:bg-ink peer-checked:text-ivory peer-checked:border-ink transition">{{ $lbl }}</span></label>
@endforeach
</div>
</div>
<label class="block"><span class="sc !text-[9.5px] text-ink/55">{{ __('Message') }}</span><textarea name="message" rows="5" required maxlength="5000" class="mt-2 w-full rounded-xl border border-ink/15 bg-white px-4 py-3 text-[14px] leading-relaxed focus:outline-none focus:border-forest">{{ old('message') }}</textarea></label>
<button type="submit" class="inline-flex items-center justify-center gap-3 h-14 px-8 rounded-full bg-wa text-onwa hover:bg-ink hover:text-ivory transition text-[15px] font-semibold">{{ __('Send message') }}<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
</form>
</div>
</div>
</div>
</section>

@include('frontend.themes.classic._faq', ['faqs' => [
    [__('How fast do you reply?'), __('Sales and support answer within a few hours on business days, usually much faster on WhatsApp.')],
    [__('Can you help us migrate?'), __('Yes. We move your WhatsApp number, templates and contacts over with you, with no downtime.')],
    [__('Do you offer a demo?'), __('Yes. Book a walkthrough and we will set it up around your channels and use cases.')],
    [__('Where is my data stored?'), __('On our cloud, or on your own servers if you self-host. Every workspace is isolated.')],
]])

@include('frontend.themes.classic._cta', ['ctaHeadline' => __('Say hello.')])
@endsection
