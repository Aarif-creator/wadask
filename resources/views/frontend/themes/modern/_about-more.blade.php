{{-- About page detail: origin story, timeline, numbers and what we build.
     Words come from the shared about.* frontend-editor keys
     (App\Support\FrontendThemeContent::about()). Also used by Pulse with
     $ftVariant = 'pulse'. --}}
@php
    $FTC = \App\Support\FrontendThemeContent::class;
    $ab = $FTC::about();
    $areas = $FTC::features();
    $pulse = ($ftVariant ?? 'modern') === 'pulse';
@endphp
@push('head')
<style>
.ab-hl span{color:rgb(var(--accentx))}
.js [data-ft-item]{opacity:0;transform:translateY(20px);transition:opacity .7s cubic-bezier(.2,.8,.2,1),transform .7s cubic-bezier(.2,.8,.2,1)}
.js [data-ft-item].ft-in{opacity:1;transform:none}
.tl-dot{width:14px;height:14px;border-radius:99px;border:2px solid rgb(var(--accent));background:rgb(var(--base))}
.tl-dot.done{background:rgb(var(--accent));box-shadow:0 0 0 5px rgb(var(--accent)/.15)}
</style>
@endpush

{{-- Origin story --}}
<section class="px-[4vw] py-20 md:py-28">
<div class="flex flex-wrap items-end justify-between gap-4 rv"><div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">{{ $ab['story']['eyebrow'] }}</div><div class="font-mono text-[11px] text-fg/45">{{ $ab['story']['location'] }} · {{ $ab['story']['since'] }}</div></div>
<div class="grid lg:grid-cols-12 gap-10 mt-10">
<div class="lg:col-span-7 grid gap-7">
@foreach ($ab['story']['paras'] as $p)
<p data-ft-item class="ab-hl font-display font-bold text-[24px] md:text-[32px] leading-[1.25] tracking-[-0.02em] {{ $loop->first ? '' : 'text-fg/75' }}">{!! $loop->last ? $p : e($p) !!}</p>
@endforeach
</div>
<div class="lg:col-span-5 rv">
<div class="rounded-[28px] border border-fg/10 bg-surface p-7 glow-shadow">
<div class="font-mono text-[11px] tracking-[.2em] uppercase text-accentx">{{ __('At a glance') }}</div>
@foreach ($ab['story']['glance'] as $g)
<div class="flex items-center justify-between gap-4 py-4 border-b border-fg/10 last:border-0"><span class="text-[14px] text-fg/60">{{ $g[0] }}</span><span class="font-display font-bold text-[19px]">{{ $g[1] }}</span></div>
@endforeach
</div>
</div>
</div>
</section>

{{-- Timeline --}}
<section class="px-[4vw] py-20 md:py-28 border-t border-fg/10">
<div class="grid lg:grid-cols-12 gap-12">
<div class="lg:col-span-4 rv"><div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">{{ $ab['timeline']['eyebrow'] }}</div><h2 class="ab-hl mt-5 font-display font-extrabold tracking-[-0.04em] leading-[.95] text-[clamp(34px,4.4vw,64px)]">{!! $ab['timeline']['headline'] !!}</h2></div>
<div class="lg:col-span-8 relative">
<div class="absolute left-[6px] top-2 bottom-2 w-px bg-gradient-to-b from-accent via-fg/15 to-transparent"></div>
@foreach ($ab['timeline']['items'] as $t)
<div data-ft-item class="relative pl-10 pb-8 last:pb-0">
<span class="tl-dot absolute left-0 top-1.5 {{ $t[3] ? 'done' : '' }}"></span>
<div class="flex flex-wrap items-center gap-3"><span class="font-mono text-[11px] tracking-[.16em] text-accentx">{{ $t[0] }}</span>@unless ($t[3])<span class="font-mono text-[10px] uppercase tracking-[.14em] px-2.5 py-1 rounded-full border border-accent/40 text-accentx">{{ __('Up next') }}</span>@endunless</div>
<div class="font-display font-bold text-[22px] md:text-[26px] leading-snug mt-1.5">{{ $t[1] }}</div>
<p class="text-[15px] text-fg/60 mt-2 max-w-2xl leading-relaxed">{{ $t[2] }}</p>
</div>
@endforeach
</div>
</div>
</section>

{{-- Numbers --}}
<section class="px-[4vw] py-20 md:py-24 border-t border-fg/10">
<div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx rv">{{ $ab['numbers']['eyebrow'] }}</div>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-10">
@foreach ($ab['numbers']['items'] as $nm)
<div data-ft-item class="spot rounded-[24px] border border-fg/10 bg-surface p-6 md:p-7"><div data-ft-count class="font-display font-extrabold text-[38px] md:text-[52px] leading-none {{ $loop->index % 3 === 0 ? 'text-accentx' : '' }}">{{ $nm[0] }}</div><div class="font-mono text-[10.5px] uppercase tracking-[.16em] text-fg/55 mt-4">{{ $nm[1] }}</div><div class="text-[13px] text-fg/45 mt-1.5">{{ $nm[2] }}</div></div>
@endforeach
</div>
</section>

{{-- What we build --}}
<section class="px-[4vw] py-20 md:py-28 border-t border-fg/10">
<div class="flex flex-wrap items-end justify-between gap-6 rv"><h2 class="font-display font-extrabold tracking-[-0.04em] leading-[.95] text-[clamp(34px,4.4vw,64px)]">{{ __('What we') }} <span class="text-accentx">{{ __('build.') }}</span></h2><a href="{{ route('frontend.features') }}" class="inline-flex items-center gap-2 h-11 px-5 rounded-full border border-fg/15 hover:border-accent text-[14px] font-semibold transition">{{ __('See every feature') }} <span class="text-accentx">→</span></a></div>
<div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 mt-10">
@foreach ($areas as $a)
<a data-ft-item href="{{ route('frontend.features') }}#ft-{{ $a['key'] }}" class="spot group rounded-[22px] border border-fg/10 bg-surface p-6 hover:border-accent/50 transition">
<span class="w-11 h-11 rounded-2xl bg-accent/15 text-accentx grid place-items-center group-hover:bg-accent group-hover:text-onaccent transition">{!! $FTC::icon($a['icon'], 'w-5 h-5') !!}</span>
<div class="font-display font-bold text-[19px] mt-4">{{ $a['label'] }}</div>
<div class="text-[13px] text-fg/55 mt-1.5 leading-relaxed">{{ $a['title'] }}</div>
</a>
@endforeach
</div>
</section>

@push('scripts')
<script src="{{ asset('js/frontend-theme-features.js') }}" defer></script>
@endpush
