@php
    $faqs = $faqs ?? [
        ["What's the difference between Cloud API and QR numbers?", "WhatsApp Cloud API is Meta's official hosted business API with the verified checkmark and high-volume template broadcasts. QR pairing links any physical phone number in about 30 seconds by scanning a code, with no Meta business verification or per-conversation charges."],
        ['Can I run both in the same workspace?', 'Yes. Official Cloud API numbers and multi-device QR sessions run side by side, and you choose which number sends each broadcast or reply.'],
        ["How does BYOK AI scoping protect the owner's balance?", 'The admin key is reserved for canvas design tools such as "Build flow with AI". When a customer message reaches an AI node in production, the resolver requires the workspace\'s own BYOK key. Without one, runtime execution is blocked, so the admin balance is never drained.'],
        ['Can I migrate without downtime?', "Yes. Your official WABA number, verified badge and approved templates move over with zero downtime through Meta's one-step Embedded Signup."],
    ];
@endphp
<section id="faq" class="px-[4vw] pb-28 md:pb-36">
<div class="grid lg:grid-cols-12 gap-10">
<div class="lg:col-span-4 rv"><div class="lg:sticky lg:top-28"><div class="font-mono text-[11px] tracking-[.26em] uppercase text-accentx">// {{ __('Common questions') }}</div><h2 class="mt-4 font-display font-extrabold tracking-[-0.04em] leading-[.92] text-[clamp(40px,4.6vw,72px)]">{{ __('Asked & answered.') }}</h2><p class="mt-5 text-[15px] text-fg/60 leading-relaxed">{{ __('Migration, keys and message volume. Still curious?') }} <a href="{{ route('frontend.contact') }}">{{ __('Get in touch') }}</a>.</p></div></div>
<div class="lg:col-span-8 grid gap-3 rv">
@foreach ($faqs as $i => $f)
<div class="acc {{ $i === 0 ? 'open' : '' }} rounded-3xl border border-fg/10 bg-surface"><button class="w-full flex items-center justify-between gap-6 text-left px-6 md:px-7 py-6 font-display text-[19px] md:text-[22px] font-bold">{{ __($f[0]) }}<span class="pl w-10 h-10 shrink-0 rounded-full border border-fg/15 grid place-items-center text-[20px] font-normal">+</span></button><div class="acc-b"><div><p class="px-6 md:px-7 pb-7 text-[15px] leading-relaxed text-fg/65">{{ __($f[1]) }}</p></div></div></div>
@endforeach
</div>
</div>
</section>
