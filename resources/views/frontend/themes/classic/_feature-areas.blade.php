{{-- Every feature area in detail (content: App\Support\FrontendThemeContent).
     Sticky jump bar + one chaptered section per area; the left column stays
     pinned while its features scroll past. --}}
@php
    $FTC = \App\Support\FrontendThemeContent::class;
    $areas = $FTC::features();
    $total = array_sum(array_map(fn ($a) => count($a['items']), $areas));
@endphp
@push('head')
<style>
.ft-bar{scrollbar-width:none}.ft-bar::-webkit-scrollbar{display:none}
.ft-tab{white-space:nowrap;padding:9px 14px;border-radius:99px;font-size:13px;font-weight:600;color:rgba(9,17,13,.6);transition:background .35s,color .35s}
.ft-tab:hover{color:#09110D}.ft-tab.on{background:#09110D;color:#F5F0E6}
.js [data-ft-item]{opacity:0;transform:translateY(18px);transition:opacity .8s cubic-bezier(.2,.7,.2,1),transform .8s cubic-bezier(.2,.7,.2,1)}
.js [data-ft-item].ft-in{opacity:1;transform:none}
</style>
@endpush

<section class="px-6 md:px-10 pt-6 pb-4">
<div class="max-w-[1400px] mx-auto flex flex-wrap items-end justify-between gap-6 rv">
<div><div class="sc text-brassd">{{ __('The complete index') }}</div>
<h2 class="mt-4 font-serif font-extrabold tracking-[-0.04em] leading-[.95] text-[clamp(34px,4.6vw,72px)]">{{ __(':n features.', ['n' => $total]) }} <em class="not-italic font-normal text-forest">{{ __(':a chapters.', ['a' => count($areas)]) }}</em></h2></div>
<p class="max-w-[440px] text-[15px] leading-relaxed text-ink/65">{{ __('Everything included on every plan. Jump to a chapter, or read it end to end.') }}</p>
</div>
</section>

<div class="sticky top-[84px] z-40 bg-ivory/90 backdrop-blur-md border-y border-ink/10">
<nav class="ft-bar max-w-[1400px] mx-auto px-6 md:px-10 py-2.5 flex gap-1 overflow-x-auto" aria-label="{{ __('Feature areas') }}">
@foreach ($areas as $a)<a href="#ft-{{ $a['key'] }}" data-ft-tab="{{ $a['key'] }}" class="ft-tab">{{ $a['label'] }}</a>@endforeach
</nav>
</div>

@foreach ($areas as $n => $a)
<section id="ft-{{ $a['key'] }}" data-ft-area="{{ $a['key'] }}" class="scroll-mt-[150px] px-6 md:px-10 py-16 md:py-24 {{ $n % 2 ? 'bg-paper' : '' }}">
<div class="max-w-[1400px] mx-auto grid lg:grid-cols-12 gap-10 lg:gap-16">
<div class="lg:col-span-4">
<div class="lg:sticky lg:top-[170px] rv">
<div class="flex items-center gap-4"><span class="font-serif font-extrabold text-brassd text-[64px] md:text-[84px] leading-[.8] tracking-[-0.05em]">{{ str_pad($n + 1, 2, '0', STR_PAD_LEFT) }}</span><span class="w-12 h-12 rounded-2xl bg-forest text-ivory grid place-items-center">{!! $FTC::icon($a['icon'], 'w-6 h-6') !!}</span></div>
<div class="sc text-brassd mt-6">{{ $a['label'] }}</div>
<h3 class="mt-3 font-serif font-extrabold tracking-[-0.035em] leading-[1] text-[clamp(28px,3vw,46px)]">{{ $a['title'] }}</h3>
<p class="mt-5 text-[15.5px] leading-[1.7] text-ink/65">{{ $a['intro'] }}</p>
<div class="mt-6 sc !text-[10px] text-ink/45">{{ trans_choice(':count feature|:count features', count($a['items'])) }}</div>
</div>
</div>
<div class="lg:col-span-8">
<div class="h-px bg-ink/20 rule"></div>
<div class="grid sm:grid-cols-2 gap-x-10">
@foreach ($a['items'] as $it)
<div data-ft-item class="idx-row py-6 border-b border-ink/12">
<div class="flex items-start gap-3"><span class="mt-1 w-6 h-6 rounded-full bg-forest/10 text-forest grid place-items-center shrink-0">{!! $FTC::icon('check', 'w-3.5 h-3.5') !!}</span><div><h4 class="font-serif text-[20px] md:text-[22px] leading-snug">{{ $it[0] }}</h4><p class="mt-2 text-[14.5px] leading-relaxed text-ink/65">{{ $it[1] }}</p></div></div>
</div>
@endforeach
</div>
</div>
</div>
</section>
@endforeach

@push('scripts')
<script src="{{ asset('js/frontend-theme-features.js') }}" defer></script>
@endpush
