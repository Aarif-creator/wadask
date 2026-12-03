@extends('frontend.themes.modern.layout')
@section('title', $post->title . ' — ' . brand_name())
@section('meta_description', $post->seoDescription())
@section('content')

<article class="relative px-[4vw] pt-36 md:pt-44 pb-10 overflow-hidden">
<div class="absolute inset-0 grid-bg pointer-events-none"></div>
<div class="relative max-w-[820px] mx-auto">
<a href="{{ route('frontend.blog') }}" class="font-mono text-[10px] uppercase tracking-[.14em] text-accentx inline-flex items-center gap-2 rv"><span>←</span>{{ __('Back to the journal') }}</a>
<div class="mt-7 font-mono text-[10px] uppercase tracking-[.14em] text-fg/50 rv">@if($post->category){{ $post->category->name }} · @endif{{ optional($post->published_at)->format('M j, Y') }} · {{ $post->readingTimeMinutes() }} {{ __('min read') }}</div>
<h1 class="mt-4 font-display font-extrabold tracking-[-0.035em] leading-[1.02] text-[clamp(34px,5vw,68px)] rv">{{ $post->title }}</h1>
@if($post->excerpt)<p class="mt-6 text-[19px] leading-[1.6] text-fg/65 rv">{{ $post->excerpt }}</p>@endif
</div>
</article>

@if($post->image_url)
<div class="px-[4vw] pb-12 rv"><div class="max-w-[1100px] mx-auto rounded-[26px] overflow-hidden border border-fg/10"><img src="{{ $post->image_url }}" alt="{{ $post->title }}" class="w-full"></div></div>
@endif

<div class="px-[4vw] pb-16">
<div class="max-w-[820px] mx-auto article-m rv">{!! $post->body !!}</div>
@if(!empty($post->tags) && count($post->tags))
<div class="max-w-[820px] mx-auto mt-10 flex flex-wrap gap-2">
@foreach ($post->tags as $tag)<span class="text-[12px] px-3 py-1.5 rounded-full border border-fg/15 text-fg/60">#{{ is_string($tag) ? $tag : ($tag->name ?? '') }}</span>@endforeach
</div>
@endif
</div>

@if(($related ?? collect())->isNotEmpty())
<section class="px-[4vw] pb-24">
<h2 class="font-display font-extrabold tracking-[-0.03em] text-[clamp(26px,3vw,42px)] rv mb-8">{{ __('Keep reading') }}</h2>
<div class="grid md:grid-cols-3 gap-5">
@foreach ($related as $r)
<a href="{{ $r->url }}" class="spot group flex flex-col rounded-[26px] border border-fg/10 bg-surface overflow-hidden rv">
<div class="aspect-[16/10] bg-fg/[.06] overflow-hidden">@if($r->image_url)<img src="{{ $r->image_url }}" alt="{{ $r->title }}" class="w-full h-full object-cover group-hover:scale-[1.04] transition duration-700">@endif</div>
<div class="p-6"><div class="font-mono text-[10px] uppercase tracking-[.14em] text-accentx">@if($r->category){{ $r->category->name }}@else{{ __('Article') }}@endif</div><h3 class="mt-3 font-display text-[19px] font-bold leading-tight">{{ $r->title }}</h3></div>
</a>
@endforeach
</div>
</section>
@endif

@include('frontend.themes.modern._cta', ['ctaHeadline' => __('Say hello')])
@endsection
