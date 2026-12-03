@extends('frontend.themes.classic.layout')
@section('title', __('Blog') . ' — ' . brand_name())
@section('content')

<section class="px-6 md:px-10 pt-16 md:pt-24 pb-10">
<div class="max-w-[1400px] mx-auto">
<div class="sc text-brassd rv">{{ __('Field notes') }}</div>
<h1 class="mt-6 font-serif font-extrabold tracking-[-0.045em] leading-[.92] text-[clamp(44px,7vw,116px)] rv">{{ __('The') }} <em class="not-italic font-normal text-forest">{{ __('journal.') }}</em></h1>
<p class="mt-7 max-w-[600px] text-[17px] md:text-[19px] leading-[1.7] text-ink/70 rv">{{ __('Playbooks, product notes and stories on messaging that converts.') }}</p>
@if (($categories ?? collect())->isNotEmpty())
<div class="mt-8 flex flex-wrap gap-2 rv">
<a href="{{ route('frontend.blog') }}" class="h-9 px-4 inline-flex items-center rounded-full border text-[13px] font-semibold {{ empty($activeCategory) ? 'bg-ink text-ivory border-ink' : 'border-ink/15 hover:border-ink/40' }}">{{ __('All') }}</a>
@foreach ($categories as $c)
<a href="{{ route('frontend.blog', ['category' => $c->slug]) }}" class="h-9 px-4 inline-flex items-center rounded-full border text-[13px] font-semibold {{ $activeCategory === $c->slug ? 'bg-ink text-ivory border-ink' : 'border-ink/15 hover:border-ink/40' }}">{{ $c->name }}</a>
@endforeach
</div>
@endif
</div>
</section>

@if (!empty($featured) && empty($activeCategory))
<section class="px-6 md:px-10 pb-12">
<div class="max-w-[1400px] mx-auto">
<a href="{{ $featured->url }}" class="lift group grid lg:grid-cols-2 gap-8 rounded-[18px] bg-paper border border-ink/10 overflow-hidden rv">
<div class="aspect-[16/10] lg:aspect-auto bg-ink/5 overflow-hidden">@if($featured->image_url)<img src="{{ $featured->image_url }}" alt="{{ $featured->title }}" class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-700">@endif</div>
<div class="p-8 lg:p-12 flex flex-col justify-center">
<div class="sc !text-[9.5px] text-brassd">{{ __('Featured') }}@if($featured->category) · {{ $featured->category->name }}@endif</div>
<h2 class="mt-4 font-serif font-extrabold tracking-[-0.03em] leading-[1.02] text-[clamp(28px,3vw,46px)]">{{ $featured->title }}</h2>
@if($featured->excerpt)<p class="mt-4 text-[15.5px] leading-relaxed text-ink/65 max-w-xl">{{ \Illuminate\Support\Str::limit($featured->excerpt, 180) }}</p>@endif
<div class="mt-6 sc !text-[9.5px] text-ink/50">{{ optional($featured->published_at)->format('M j, Y') }} · {{ $featured->readingTimeMinutes() }} {{ __('min read') }}</div>
</div>
</a>
</div>
</section>
@endif

<section class="px-6 md:px-10 pb-24">
<div class="max-w-[1400px] mx-auto">
@if (($posts ?? collect())->isEmpty())
<div class="text-center py-20 rv"><p class="font-serif text-[22px] text-ink/60">{{ __('No posts yet — check back soon.') }}</p></div>
@else
<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-7">
@foreach ($posts as $p)
<a href="{{ $p->url }}" class="lift group flex flex-col rounded-[18px] bg-paper border border-ink/10 overflow-hidden rv">
<div class="aspect-[16/10] bg-ink/5 overflow-hidden">@if($p->image_url)<img src="{{ $p->image_url }}" alt="{{ $p->title }}" class="w-full h-full object-cover group-hover:scale-[1.04] transition duration-700">@endif</div>
<div class="p-6 flex flex-col flex-1">
<div class="sc !text-[9px] text-brassd">@if($p->category){{ $p->category->name }}@else{{ __('Article') }}@endif</div>
<h3 class="mt-3 font-serif text-[22px] leading-tight">{{ $p->title }}</h3>
@if($p->excerpt)<p class="mt-2.5 text-[14px] leading-relaxed text-ink/60 flex-1">{{ \Illuminate\Support\Str::limit($p->excerpt, 120) }}</p>@endif
<div class="mt-5 sc !text-[9px] text-ink/45">{{ optional($p->published_at)->format('M j, Y') }} · {{ $p->readingTimeMinutes() }} {{ __('min') }}</div>
</div>
</a>
@endforeach
</div>
<div class="mt-12">{{ $posts->withQueryString()->links() }}</div>
@endif
</div>
</section>
@endsection
