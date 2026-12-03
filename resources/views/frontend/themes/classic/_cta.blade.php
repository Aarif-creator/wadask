<section class="px-6 md:px-10 pb-24">
<div class="max-w-[1400px] mx-auto">
<div class="frame rounded-[18px] bg-wa text-onwa text-center px-6 py-20 md:py-28 rv">
<div class="sc text-onwa/70">{{ __('Fourteen days, complimentary') }}</div>
<h2 class="mt-6 font-serif font-extrabold tracking-[-0.045em] leading-[.92] text-[clamp(44px,7vw,120px)]">{{ $ctaHeadline ?? __('Begin the conversation.') }}</h2>
<p class="mt-7 max-w-xl mx-auto text-[17px] leading-relaxed text-onwa/75">{{ $ctaText ?? __('Join thousands of businesses running customer journeys across eleven live channels. Self-host on your own infrastructure or launch on our managed cloud.') }}</p>
<div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-5">
<a href="{{ route('register') }}" class="inline-flex items-center gap-3 h-14 px-8 rounded-full bg-onwa text-wa hover:bg-ink transition text-[15px] font-semibold">{{ __('Begin your 14-day trial') }}<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
<a href="{{ route('frontend.contact') }}" class="ul text-[15px] font-semibold pb-1">{{ __('Talk to our team') }}</a>
</div>
<div class="mt-6 text-[13px] text-onwa/60">{{ __('Setup in under three minutes · No card required') }}</div>
</div>
</div>
</section>
