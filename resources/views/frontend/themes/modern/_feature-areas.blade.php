{{-- Every feature area in detail (content: App\Support\FrontendThemeContent).
     Used by Modern and, with $ftVariant = 'pulse', by the Pulse theme (whose
     inner pages share Modern's markup and colour variables).
     $ftTop = header height for the sticky jump bar. --}}
@php
    $FTC = \App\Support\FrontendThemeContent::class;
    $areas = $FTC::features();
    $total = array_sum(array_map(fn ($a) => count($a['items']), $areas));
    $ftTop = $ftTop ?? 88;
    $pulse = ($ftVariant ?? 'modern') === 'pulse';
    $tick2 = '<svg class="w-[18px] h-[12px]" viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg>';
@endphp
@push('head')
<style>
.ft-bar{scrollbar-width:none}.ft-bar::-webkit-scrollbar{display:none}
.ft-tab{white-space:nowrap;padding:9px 15px;border-radius:99px;font-size:13px;font-weight:600;color:rgb(var(--fg)/.6);transition:background .35s,color .35s}
.ft-tab:hover{color:rgb(var(--fg))}.ft-tab.on{background:rgb(var(--accent));color:rgb(var(--onaccent))}
.js [data-ft-item]{opacity:0;transform:translateY(20px) scale(.98);transition:opacity .7s cubic-bezier(.2,.8,.2,1),transform .7s cubic-bezier(.2,.8,.2,1),border-color .3s}
.js [data-ft-item].ft-in{opacity:1;transform:none}
.ft-ico{box-shadow:0 0 0 6px rgb(var(--accent)/.08),0 18px 40px -16px rgb(var(--accent)/.6)}
[data-ft-item]:hover{border-color:rgb(var(--accent)/.45)}
</style>
@endpush

<section class="px-[4vw] pt-4 pb-10">
<div class="flex flex-wrap items-end justify-between gap-6 rv">
<div><div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">{{ $pulse ? '' : '// ' }}{{ __('The complete index') }}</div>
<h2 class="mt-4 font-display font-extrabold tracking-[-0.045em] leading-[.92] text-[clamp(36px,5vw,84px)]">{{ __(':n features.', ['n' => $total]) }} <span class="text-fg/35">{{ __(':a areas. Every plan.', ['a' => count($areas)]) }}</span></h2></div>
<p class="max-w-[420px] text-[15.5px] leading-relaxed text-fg/60">{{ __('Everything below is included on every plan. Jump to an area or scroll through it all.') }}</p>
</div>
</section>

<div class="sticky z-40 px-[4vw] py-2" style="top:{{ $ftTop }}px">
<nav class="ft-bar flex gap-1 overflow-x-auto rounded-full border border-fg/10 bg-base/80 backdrop-blur-xl p-1.5" aria-label="{{ __('Feature areas') }}">
@foreach ($areas as $a)<a href="#ft-{{ $a['key'] }}" data-ft-tab="{{ $a['key'] }}" class="ft-tab">{{ $a['label'] }}</a>@endforeach
</nav>
</div>

<div class="px-[4vw] pb-20 md:pb-28 grid gap-6 mt-6">
@foreach ($areas as $n => $a)
<section id="ft-{{ $a['key'] }}" data-ft-area="{{ $a['key'] }}" class="rounded-[30px] border border-fg/10 bg-surface p-6 md:p-10" style="scroll-margin-top:{{ $ftTop + 80 }}px">
<div class="grid lg:grid-cols-12 gap-8 lg:gap-12">
<div class="lg:col-span-4 {{ $n % 2 ? 'lg:order-2' : '' }}">
<div class="lg:sticky rv" style="top:{{ $ftTop + 96 }}px">
<div class="flex items-center justify-between"><span class="ft-ico w-14 h-14 rounded-2xl bg-accent text-onaccent grid place-items-center">{!! $FTC::icon($a['icon'], 'w-7 h-7') !!}</span><span class="font-mono text-[11px] tracking-[.2em] text-fg/40">{{ str_pad($n + 1, 2, '0', STR_PAD_LEFT) }} / {{ str_pad(count($areas), 2, '0', STR_PAD_LEFT) }}</span></div>
<div class="mt-7 font-mono text-[11px] tracking-[.22em] uppercase text-accentx">{{ $a['label'] }}</div>
<h3 class="mt-3 font-display font-extrabold tracking-[-0.035em] leading-[1] text-[clamp(28px,2.9vw,44px)]">{{ $a['title'] }}</h3>
<p class="mt-5 text-[15.5px] leading-[1.65] text-fg/60">{{ $a['intro'] }}</p>
<div class="mt-6 inline-flex items-center gap-2 rounded-full border border-fg/12 px-3.5 py-1.5 font-mono text-[11px] text-fg/60"><i class="w-1.5 h-1.5 rounded-full bg-accent pulse"></i>{{ trans_choice(':count feature|:count features', count($a['items'])) }}</div>
</div>
</div>
<div class="lg:col-span-8 grid sm:grid-cols-2 gap-3 content-start">
@foreach ($a['items'] as $it)
<div data-ft-item class="spot rounded-[22px] border border-fg/10 bg-fg/[.03] p-5 md:p-6">
<div class="flex items-start gap-3.5">
@if ($pulse)<span class="mt-1 text-tick shrink-0">{!! $tick2 !!}</span>@else<span class="mt-0.5 w-7 h-7 rounded-full bg-accent/15 text-accentx grid place-items-center shrink-0">{!! $FTC::icon('check', 'w-3.5 h-3.5') !!}</span>@endif
<div><h4 class="font-display text-[18px] md:text-[19px] font-bold leading-snug">{{ $it[0] }}</h4><p class="mt-2 text-[14px] leading-relaxed text-fg/60">{{ $it[1] }}</p></div>
</div>
</div>
@endforeach
</div>
</div>
</section>
@endforeach
</div>

@push('scripts')
<script src="{{ asset('js/frontend-theme-features.js') }}" defer></script>
@endpush
