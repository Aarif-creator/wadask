@extends('frontend.themes.classic.layout')
@section('title', $post->title . ' — ' . brand_name())
@section('meta_description', $post->seoDescription())
@push('head')
<style>
.article{font-size:17px;line-height:1.8;color:#2a332e}
.article h2{font-family:"Bricolage Grotesque",sans-serif;font-weight:800;font-size:clamp(26px,3vw,38px);letter-spacing:-.02em;line-height:1.1;margin:2.2em 0 .6em}
.article h3{font-family:"Bricolage Grotesque",sans-serif;font-weight:700;font-size:24px;margin:1.8em 0 .5em}
.article p{margin:0 0 1.2em}
.article a{color:#087A42;text-decoration:underline;text-underline-offset:3px}
.article ul,.article ol{margin:0 0 1.3em 1.3em;display:grid;gap:.5em}.article ul{list-style:disc}.article ol{list-style:decimal}
.article img{border-radius:16px;margin:1.8em 0;max-width:100%}
.article blockquote{border-left:3px solid #25D366;padding:.2em 0 .2em 1.4em;margin:1.6em 0;font-family:"Bricolage Grotesque",sans-serif;font-size:22px;line-height:1.4;color:#09110D}
.article pre{background:#09110D;color:#eaf1ec;border-radius:14px;padding:18px;overflow:auto;font-family:"JetBrains Mono",monospace;font-size:13.5px;margin:1.6em 0}
.article code{font-family:"JetBrains Mono",monospace;font-size:.88em}
</style>
@endpush
@section('content')

<article class="px-6 md:px-10 pt-14 md:pt-20 pb-10">
<div class="max-w-[820px] mx-auto">
<a href="{{ route('frontend.blog') }}" class="sc !text-[10px] text-brassd inline-flex items-center gap-2 rv"><span>←</span>{{ __('Back to the journal') }}</a>
<div class="mt-7 sc !text-[9.5px] text-brassd rv">@if($post->category){{ $post->category->name }} · @endif{{ optional($post->published_at)->format('M j, Y') }} · {{ $post->readingTimeMinutes() }} {{ __('min read') }}</div>
<h1 class="mt-4 font-serif font-extrabold tracking-[-0.03em] leading-[1.02] text-[clamp(34px,5vw,68px)] rv">{{ $post->title }}</h1>
@if($post->excerpt)<p class="mt-6 text-[19px] leading-[1.6] text-ink/65 rv">{{ $post->excerpt }}</p>@endif
</div>
</article>

@if($post->image_url)
<div class="px-6 md:px-10 pb-12 rv"><div class="max-w-[1100px] mx-auto rounded-[18px] overflow-hidden border border-ink/10"><img src="{{ $post->image_url }}" alt="{{ $post->title }}" class="w-full"></div></div>
@endif

<div class="px-6 md:px-10 pb-16">
<div class="max-w-[820px] mx-auto article rv">{!! $post->body !!}</div>
@if(!empty($post->tags) && count($post->tags))
<div class="max-w-[820px] mx-auto mt-10 flex flex-wrap gap-2">
@foreach ($post->tags as $tag)<span class="text-[12px] px-3 py-1.5 rounded-full border border-ink/15 text-ink/60">#{{ is_string($tag) ? $tag : ($tag->name ?? '') }}</span>@endforeach
</div>
@endif
</div>

@if(($related ?? collect())->isNotEmpty())
<section class="px-6 md:px-10 pb-24">
<div class="max-w-[1400px] mx-auto">
<div class="h-px bg-ink/20 rule"></div>
<h2 class="pt-10 font-serif font-extrabold tracking-[-0.03em] text-[clamp(26px,3vw,42px)] rv">{{ __('Keep reading') }}</h2>
<div class="mt-8 grid md:grid-cols-3 gap-7">
@foreach ($related as $r)
<a href="{{ $r->url }}" class="lift group flex flex-col rounded-[18px] bg-paper border border-ink/10 overflow-hidden rv">
<div class="aspect-[16/10] bg-ink/5 overflow-hidden">@if($r->image_url)<img src="{{ $r->image_url }}" alt="{{ $r->title }}" class="w-full h-full object-cover group-hover:scale-[1.04] transition duration-700">@endif</div>
<div class="p-6"><div class="sc !text-[9px] text-brassd">@if($r->category){{ $r->category->name }}@else{{ __('Article') }}@endif</div><h3 class="mt-3 font-serif text-[20px] leading-tight">{{ $r->title }}</h3></div>
</a>
@endforeach
</div>
</div>
</section>
@endif

@include('frontend.themes.classic._cta', ['ctaHeadline' => __('Begin the conversation.')])
@endsection
