{{-- About page detail: origin story, timeline, numbers and what we build.
     Words come from the shared about.* frontend-editor keys
     (App\Support\FrontendThemeContent::about()). --}}
@php
    $FTC = \App\Support\FrontendThemeContent::class;
    $ab = $FTC::about();
    $areas = $FTC::features();
@endphp
@push('head')
<style>
.ab-hl span{color:#087A42;font-weight:400}
.js [data-ft-item]{opacity:0;transform:translateY(18px);transition:opacity .8s cubic-bezier(.2,.7,.2,1),transform .8s cubic-bezier(.2,.7,.2,1)}
.js [data-ft-item].ft-in{opacity:1;transform:none}
.tl-dot{width:14px;height:14px;border-radius:99px;border:2px solid #087A42;background:#F5F0E6}
.tl-dot.done{background:#087A42}
</style>
@endpush

{{-- Origin story --}}
<section class="px-6 md:px-10 py-16 md:py-24 bg-paper">
<div class="max-w-[1400px] mx-auto">
<div class="flex flex-wrap items-end justify-between gap-4 rv"><div class="sc text-brassd">{{ $ab['story']['eyebrow'] }}</div><div class="sc !text-[10px] text-ink/50">{{ $ab['story']['location'] }} · {{ $ab['story']['since'] }}</div></div>
<div class="h-px bg-ink/20 rule mt-5"></div>
<div class="grid lg:grid-cols-12 gap-12 mt-12">
<div class="lg:col-span-7 grid gap-7">
@foreach ($ab['story']['paras'] as $p)
<p data-ft-item class="ab-hl font-serif text-[24px] md:text-[32px] leading-[1.25] tracking-[-0.01em]">{!! $loop->last ? $p : e($p) !!}</p>
@endforeach
</div>
<div class="lg:col-span-5 rv">
<div class="rounded-[22px] border border-ink/12 bg-ivory p-7 lift">
<div class="sc !text-[10px] text-brassd">{{ __('At a glance') }}</div>
@foreach ($ab['story']['glance'] as $g)
<div class="flex items-baseline py-4 border-b border-ink/10 last:border-0"><span class="text-[14px] text-ink/70">{{ $g[0] }}</span><span class="leader"></span><span class="font-serif text-[20px] text-forest">{{ $g[1] }}</span></div>
@endforeach
</div>
</div>
</div>
</div>
</section>

{{-- Timeline --}}
<section class="px-6 md:px-10 py-16 md:py-24">
<div class="max-w-[1400px] mx-auto grid lg:grid-cols-12 gap-12">
<div class="lg:col-span-4 rv"><div class="sc text-brassd">{{ $ab['timeline']['eyebrow'] }}</div><h2 class="ab-hl mt-5 font-serif font-extrabold tracking-[-0.04em] leading-[.95] text-[clamp(34px,4vw,60px)]">{!! $ab['timeline']['headline'] !!}</h2></div>
<div class="lg:col-span-8 relative">
<div class="absolute left-[6px] top-2 bottom-2 w-px bg-ink/15"></div>
@foreach ($ab['timeline']['items'] as $t)
<div data-ft-item class="relative pl-10 pb-9 last:pb-0">
<span class="tl-dot absolute left-0 top-1.5 {{ $t[3] ? 'done' : '' }}"></span>
<div class="flex flex-wrap items-baseline gap-x-4 gap-y-1"><span class="sc !text-[10px] text-brassd">{{ $t[0] }}</span>@unless ($t[3])<span class="sc !text-[9px] px-2 py-1 rounded-full bg-forest/10 text-forest">{{ __('Up next') }}</span>@endunless</div>
<div class="font-serif text-[24px] md:text-[28px] leading-snug mt-1">{{ $t[1] }}</div>
<p class="text-[15px] text-ink/65 mt-2 max-w-2xl leading-relaxed">{{ $t[2] }}</p>
</div>
@endforeach
</div>
</div>
</section>

{{-- Numbers --}}
<section class="px-6 md:px-10 py-16 md:py-24 bg-ink text-ivory">
<div class="max-w-[1400px] mx-auto">
<div class="sc text-brass rv">{{ $ab['numbers']['eyebrow'] }}</div>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-ivory/10 mt-10 rounded-[18px] overflow-hidden">
@foreach ($ab['numbers']['items'] as $nm)
<div data-ft-item class="bg-ink p-7 md:p-8"><div data-ft-count class="font-serif font-extrabold text-[40px] md:text-[54px] leading-none text-brass">{{ $nm[0] }}</div><div class="sc !text-[10px] text-ivory/60 mt-4">{{ $nm[1] }}</div><div class="text-[13px] text-ivory/50 mt-1.5">{{ $nm[2] }}</div></div>
@endforeach
</div>
</div>
</section>

{{-- What we build --}}
<section class="px-6 md:px-10 py-16 md:py-24">
<div class="max-w-[1400px] mx-auto">
<div class="flex flex-wrap items-end justify-between gap-6 rv"><h2 class="font-serif font-extrabold tracking-[-0.04em] leading-[.95] text-[clamp(34px,4vw,60px)]">{{ __('What we') }} <em class="not-italic font-normal text-forest">{{ __('build.') }}</em></h2><a href="{{ route('frontend.features') }}" class="sc text-forest hover:underline">{{ __('See every feature') }} →</a></div>
<div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-px bg-ink/10 mt-10 rounded-[18px] overflow-hidden border border-ink/10">
@foreach ($areas as $a)
<a data-ft-item href="{{ route('frontend.features') }}#ft-{{ $a['key'] }}" class="bg-paper p-6 hover:bg-ivory transition group">
<span class="w-11 h-11 rounded-2xl bg-forest/10 text-forest grid place-items-center group-hover:bg-forest group-hover:text-ivory transition">{!! $FTC::icon($a['icon'], 'w-5 h-5') !!}</span>
<div class="font-serif text-[20px] mt-4">{{ $a['label'] }}</div>
<div class="text-[13px] text-ink/60 mt-1.5 leading-relaxed">{{ $a['title'] }}</div>
</a>
@endforeach
</div>
</div>
</section>

@push('scripts')
<script src="{{ asset('js/frontend-theme-features.js') }}" defer></script>
@endpush
