@extends('frontend.themes.modern.layout')
@section('title', __('Blog') . ' — ' . brand_name())
@section('content')

<section class="relative px-[4vw] pt-36 md:pt-44 pb-12 overflow-hidden">
<div class="absolute inset-0 grid-bg pointer-events-none"></div>
<div class="relative rv">
<div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">// {{ __('Field notes') }}</div>
<h1 class="mt-4 font-display font-extrabold tracking-[-0.045em] leading-[.9] text-[clamp(46px,7.4vw,120px)]">{{ __('The journal.') }}</h1>
<p class="mt-7 max-w-[560px] text-[17px] md:text-[18.5px] leading-[1.6] text-fg/70">{{ __('Playbooks, product notes and stories on messaging that converts.') }}</p>
@if (($categories ?? collect())->isNotEmpty())
<div class="mt-8 flex flex-wrap gap-2 rv">
<a href="{{ route('frontend.blog') }}" class="h-9 px-4 inline-flex items-center rounded-full border text-[13px] font-semibold {{ empty($activeCategory) ? 'bg-accent text-onaccent border-accent' : 'border-fg/15 text-fg/70 hover:border-fg/40' }}">{{ __('All') }}</a>
@foreach ($categories as $c)
<a href="{{ route('frontend.blog', ['category' => $c->slug]) }}" class="h-9 px-4 inline-flex items-center rounded-full border text-[13px] font-semibold {{ $activeCategory === $c->slug ? 'bg-accent text-onaccent border-accent' : 'border-fg/15 text-fg/70 hover:border-fg/40' }}">{{ $c->name }}</a>
@endforeach
</div>
@endif
</div>
</section>

<section class="px-[4vw] pb-24">
@if (($posts ?? collect())->isEmpty())
<div class="text-center py-20 rv"><p class="font-display text-[22px] text-fg/60">{{ __('No posts yet — check back soon.') }}</p></div>
@else
<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
@foreach ($posts as $p)
<a href="{{ $p->url }}" class="spot group flex flex-col rounded-[26px] border border-fg/10 bg-surface overflow-hidden rv">
<div class="aspect-[16/10] bg-fg/[.06] overflow-hidden">@if($p->image_url)<img src="{{ $p->image_url }}" alt="{{ $p->title }}" class="w-full h-full object-cover group-hover:scale-[1.04] transition duration-700">@endif</div>
<div class="p-6 flex flex-col flex-1">
<div class="font-mono text-[10px] uppercase tracking-[.14em] text-accentx">@if($p->category){{ $p->category->name }}@else{{ __('Article') }}@endif</div>
<h3 class="mt-3 font-display text-[21px] font-bold leading-tight">{{ $p->title }}</h3>
@if($p->excerpt)<p class="mt-2.5 text-[14px] leading-relaxed text-fg/55 flex-1">{{ \Illuminate\Support\Str::limit($p->excerpt, 120) }}</p>@endif
<div class="mt-5 font-mono text-[10px] uppercase tracking-[.1em] text-fg/40">{{ optional($p->published_at)->format('M j, Y') }} · {{ $p->readingTimeMinutes() }} {{ __('min') }}</div>
</div>
</a>
@endforeach
</div>
<div class="mt-12">{{ $posts->withQueryString()->links() }}</div>
@endif
</section>
@endsection
