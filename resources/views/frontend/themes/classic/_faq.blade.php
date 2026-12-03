@php
    $faqs = $faqs ?? [
        ['What distinguishes Cloud API numbers from QR numbers?', "Cloud API is Meta's official hosted business API, with the verified checkmark and high-volume template broadcasts. QR pairing links any physical phone number in about thirty seconds by scanning a code — no Meta business verification and no per-conversation charges."],
        ['Can both run in the same workspace?', 'Yes. Official Cloud API numbers and multi-device QR sessions run side by side, and you choose which number sends each broadcast or reply.'],
        ["How does BYOK scoping protect the owner's AI balance?", 'The admin key is reserved for design tools such as "Build flow with AI". When a customer message reaches an AI step in production, the workspace\'s own key is required; without one, execution is blocked, so the admin balance is never drawn down.'],
        ['Can we migrate without downtime?', "Yes. Your official WABA number, verified badge and approved templates move across with zero downtime through Meta's one-step Embedded Signup."],
    ];
@endphp
<section id="faq" class="px-6 md:px-10 pb-24 md:pb-32">
<div class="max-w-[1400px] mx-auto grid lg:grid-cols-12 gap-12">
<div class="lg:col-span-4 rv"><div class="lg:sticky lg:top-32"><div class="sc text-brassd">{{ __('Correspondence') }}</div><h2 class="mt-5 font-serif font-extrabold tracking-[-0.04em] leading-[.95] text-[clamp(40px,4.4vw,68px)]">{{ __('Questions,') }} <em class="not-italic font-normal text-forest">{{ __('answered.') }}</em></h2><p class="mt-5 text-[15.5px] text-ink/65 leading-relaxed">{{ __('On migration, keys and message volume. For anything else,') }} <a href="{{ route('frontend.contact') }}">{{ __('get in touch') }}</a>.</p></div></div>
<div class="lg:col-span-8 rv">
<div class="h-px bg-ink/25"></div>
@foreach ($faqs as $i => $f)
<div class="acc {{ $i === 0 ? 'open' : '' }} border-b border-ink/15"><button class="w-full flex items-start gap-6 text-left py-7"><span class="sc !text-[10px] text-brassd pt-2.5 w-10 shrink-0">Nº{{ str_pad($i+1,2,'0',STR_PAD_LEFT) }}</span><span class="flex-1 font-serif text-[22px] md:text-[27px] leading-snug">{{ __($f[0]) }}</span><span class="pl w-10 h-10 shrink-0 rounded-full border border-ink/20 grid place-items-center text-[20px]">+</span></button><div class="acc-b"><div><p class="pl-16 pr-14 pb-8 text-[15.5px] leading-[1.75] text-ink/70">{{ __($f[1]) }}</p></div></div></div>
@endforeach
</div>
</div>
</section>
