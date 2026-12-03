<section class="relative mx-[2vw] rounded-[40px] bg-accent text-onaccent overflow-hidden">
<div class="absolute inset-0 grid-bg opacity-40 pointer-events-none"></div>
<div class="relative px-[4vw] py-20 md:py-28 text-center">
<div class="font-mono text-[11px] tracking-[.26em] uppercase opacity-70">{{ __('Instant provisioning · 14-day free access') }}</div>
<h2 class="mt-6 font-display font-extrabold tracking-[-0.05em] leading-[.86] text-[clamp(56px,11vw,190px)]">{{ $ctaHeadline ?? __('Say hello') }}<span class="h-tk" style="color:rgb(var(--onaccent)/.35)"><svg viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path class="tk2" d="M10.5 11.5l1.5 1.5L24 3.5"/></svg></span></h2>
<p class="mt-6 max-w-xl mx-auto text-[16px] md:text-[18px] leading-relaxed opacity-80">{{ $ctaText ?? __('Join 4,200+ businesses automating customer journeys across 11 live channels. Setup takes under 3 minutes.') }}</p>
<div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-3">
<a href="{{ route('register') }}" class="mag inline-flex items-center gap-3 h-14 pl-7 pr-2 rounded-full bg-onaccent text-accent text-[15px] font-bold">{{ __('Launch free 14-day trial') }}<span class="w-10 h-10 rounded-full bg-accent text-onaccent grid place-items-center"><svg width="13" height="13" viewBox="0 0 12 12"><path d="M2 10L10 2M10 2H4M10 2V8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span></a>
<a href="{{ route('frontend.contact') }}" class="inline-flex items-center gap-2 h-14 px-7 rounded-full border border-onaccent/30 hover:bg-onaccent/10 text-[15px] font-semibold transition">{{ __('Talk to our team') }}</a>
</div>
<div class="mt-6 font-mono text-[11px] uppercase tracking-[.16em] opacity-60">{{ __('No credit card required') }}</div>
</div>
</section>
