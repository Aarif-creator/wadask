@extends('frontend.themes.modern.layout')
@section('title', $page->title . ' — ' . brand_name())
@section('content')
@php $sections = method_exists($page, 'orderedSections') ? $page->orderedSections() : []; @endphp

<section class="relative px-[4vw] pt-36 md:pt-44 pb-12 overflow-hidden">
<div class="absolute inset-0 grid-bg pointer-events-none"></div>
<div class="relative max-w-[1100px] mx-auto rv">
<div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">// {{ __('Legal') }}</div>
<h1 class="mt-4 font-display font-extrabold tracking-[-0.04em] leading-[.92] text-[clamp(40px,5.5vw,92px)]">{{ $page->title }}</h1>
@if ($page->subtitle)<p class="mt-6 max-w-[640px] text-[17px] leading-[1.7] text-fg/70">{{ $page->subtitle }}</p>@endif
<div class="mt-6 flex flex-wrap gap-x-6 gap-y-1 font-mono text-[10px] uppercase tracking-[.14em] text-fg/50">
@if ($page->effective_label)<span>{{ __('Effective') }} · {{ $page->effective_label }}</span>@endif
@if ($page->updated_label)<span>{{ __('Updated') }} · {{ $page->updated_label }}</span>@endif
</div>
</div>
</section>

<section class="px-[4vw] pb-24">
<div class="max-w-[1100px] mx-auto grid lg:grid-cols-12 gap-12">
@if (!empty($sections))
<aside class="lg:col-span-4 rv">
<div class="lg:sticky lg:top-28">
<div class="font-mono text-[10px] uppercase tracking-[.16em] text-accentx mb-4">{{ __('Contents') }}</div>
<ol class="grid gap-2.5">
@foreach ($sections as $s)
<li><a href="#sec-{{ $s['n'] ?? $loop->iteration }}" class="flex gap-3 text-[13.5px] text-fg/70 hover:text-accentx transition"><span class="font-mono text-accentx w-6 shrink-0">{{ $s['n'] ?? sprintf('%02d', $loop->iteration) }}</span><span>{{ $s['title'] }}</span></a></li>
@endforeach
</ol>
<div class="rounded-2xl border border-fg/10 bg-surface p-4 mt-8">
<div class="font-mono text-[10px] uppercase tracking-[.14em] text-accentx mb-2">{{ __('Questions?') }}</div>
<p class="text-[12.5px] text-fg/60 leading-relaxed">{{ __('Reach us any time —') }} <a href="{{ route('frontend.contact') }}" class="text-accentx underline">{{ __('get in touch') }}</a>.</p>
</div>
</div>
</aside>
@endif
<article class="{{ !empty($sections) ? 'lg:col-span-8' : 'lg:col-span-12' }} article-m rv">
@forelse ($sections as $s)
<section id="sec-{{ $s['n'] ?? $loop->iteration }}" class="mb-14">
<div class="flex items-baseline gap-5 mb-5"><span class="font-display text-[40px] font-extrabold leading-none text-accentx">{{ $s['n'] ?? sprintf('%02d', $loop->iteration) }}</span><h2 class="font-display text-[28px] md:text-[32px] font-bold leading-none !mt-0">{{ $s['title'] }}</h2></div>
<div>{!! $s['body'] !!}</div>
</section>
@empty
<p class="text-fg/60">{{ __('This document is being prepared.') }}</p>
@endforelse
</article>
</div>
</section>
@endsection
