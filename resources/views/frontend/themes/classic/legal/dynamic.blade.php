@extends('frontend.themes.classic.layout')
@section('title', $page->title . ' — ' . brand_name())
@push('head')
<style>
.legal-prose{font-size:15px;line-height:1.8;color:#2a332e}
.legal-prose p{margin:0 0 1.1em}
.legal-prose a{color:#087A42;text-decoration:underline;text-underline-offset:3px}
.legal-prose ul,.legal-prose ol{margin:0 0 1.2em 1.3em;display:grid;gap:.45em}.legal-prose ul{list-style:disc}.legal-prose ol{list-style:decimal}
.legal-prose h3{font-family:"Bricolage Grotesque",sans-serif;font-weight:700;font-size:20px;margin:1.6em 0 .5em;color:#09110D}
.legal-prose strong{color:#09110D}
.legal-prose table{width:100%;border-collapse:collapse;margin:1.3em 0;font-size:14px}
.legal-prose th,.legal-prose td{border:1px solid rgba(15,35,28,.12);padding:9px 12px;text-align:left}
</style>
@endpush
@section('content')
@php $sections = method_exists($page, 'orderedSections') ? $page->orderedSections() : []; @endphp

<section class="px-6 md:px-10 pt-16 md:pt-24 pb-10">
<div class="max-w-[1100px] mx-auto">
<div class="sc text-brassd rv">{{ __('Legal') }}</div>
<h1 class="mt-6 font-serif font-extrabold tracking-[-0.04em] leading-[.95] text-[clamp(40px,5.5vw,92px)] rv">{{ $page->title }}</h1>
@if ($page->subtitle)<p class="mt-6 max-w-[640px] text-[17px] leading-[1.7] text-ink/70 rv">{{ $page->subtitle }}</p>@endif
<div class="mt-6 flex flex-wrap gap-x-6 gap-y-1 sc !text-[9.5px] text-ink/50 rv">
@if ($page->effective_label)<span>{{ __('Effective') }} · {{ $page->effective_label }}</span>@endif
@if ($page->updated_label)<span>{{ __('Updated') }} · {{ $page->updated_label }}</span>@endif
</div>
</div>
</section>

<section class="px-6 md:px-10 pb-24">
<div class="max-w-[1100px] mx-auto grid lg:grid-cols-12 gap-12">
@if (!empty($sections))
<aside class="lg:col-span-4 rv">
<div class="lg:sticky lg:top-28">
<div class="sc !text-[10px] text-brassd mb-4">{{ __('Contents') }}</div>
<ol class="grid gap-2.5">
@foreach ($sections as $s)
<li><a href="#sec-{{ $s['n'] ?? $loop->iteration }}" class="idx-row flex gap-3 text-[13.5px] text-ink/75"><span class="font-serif text-brassd w-6 shrink-0">{{ $s['n'] ?? sprintf('%02d', $loop->iteration) }}</span><span>{{ $s['title'] }}</span></a></li>
@endforeach
</ol>
<div class="rounded-[14px] bg-paper border border-ink/10 p-4 mt-8">
<div class="sc !text-[9.5px] text-brassd mb-2">{{ __('Questions?') }}</div>
@php $legalEmail = function_exists('brand_email') ? brand_email('legal') : null; @endphp
<p class="text-[12.5px] text-ink/65 leading-relaxed">{{ __('Reach us any time —') }} <a href="{{ route('frontend.contact') }}">{{ __('get in touch') }}</a>@if($legalEmail) {{ __('or email') }} <a href="mailto:{{ $legalEmail }}">{{ $legalEmail }}</a>@endif.</p>
</div>
</div>
</aside>
@endif
<article class="{{ !empty($sections) ? 'lg:col-span-8' : 'lg:col-span-12' }} legal-prose rv">
@forelse ($sections as $s)
<section id="sec-{{ $s['n'] ?? $loop->iteration }}" class="mb-14">
<div class="flex items-baseline gap-5 mb-5"><span class="font-serif text-[40px] leading-none text-brassd">{{ $s['n'] ?? sprintf('%02d', $loop->iteration) }}</span><h2 class="font-serif text-[30px] md:text-[34px] leading-none">{{ $s['title'] }}</h2></div>
<div>{!! $s['body'] !!}</div>
</section>
@empty
<p class="text-ink/60">{{ __('This document is being prepared.') }}</p>
@endforelse
</article>
</div>
</section>
@endsection
