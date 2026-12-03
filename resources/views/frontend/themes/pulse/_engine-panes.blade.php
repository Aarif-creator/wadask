{{-- Pane 1 · Chat management --}}
<div class="eng-p on md:grid-cols-2 gap-10 items-center">
<div><h3 class="font-display font-bold text-[clamp(30px,3.4vw,48px)] leading-[1.02] tracking-[-0.03em]">{{ __('Unified inbox for') }} <span class="text-accentx">{{ __('every conversation.') }}</span></h3><p class="mt-4 max-w-md text-[15.5px] leading-relaxed text-fg/65">{{ __('Manage every incoming inquiry from one dashboard. Never miss a message or lose conversation history again.') }}</p>
<div class="mt-7 grid gap-3">
@foreach ([['A','Smart contact cards','Order history, notes and lifecycle tags beside every chat.'],['B','Quick replies & canned templates','Respond faster with pre-verified WhatsApp templates.'],['C','Shared media library','Send PDF catalogs, brochures and videos in a tap.']] as $f)
<div class="flex gap-4 p-4 rounded-2xl border border-fg/10"><span class="font-mono text-[11px] text-accentx mt-1">{{ $f[0] }}</span><div><div class="font-semibold">{{ __($f[1]) }}</div><div class="text-[13.5px] text-fg/55 mt-0.5">{{ __($f[2]) }}</div></div></div>
@endforeach
</div></div>
<div class="spot rounded-[28px] border border-fg/10 bg-surface p-5 md:p-6">
<div class="flex items-center justify-between pb-4 border-b border-fg/10"><span class="font-semibold">{{ __('Inbox · 128 open') }}</span><div class="flex gap-1.5 text-[11.5px] font-semibold"><span class="px-3 py-1 rounded-full bg-fg text-base">{{ __('All') }}</span><span class="px-3 py-1 rounded-full border border-fg/15 text-fg/60">{{ __('Unassigned') }}</span><span class="px-3 py-1 rounded-full border border-fg/15 text-fg/60">{{ __('Mine') }}</span></div></div>
<div class="divide-y divide-fg/[.07]">
<div class="flex items-center gap-3 py-3.5"><span class="ch" style="background:#25D366">WA</span><div class="min-w-0 flex-1"><div class="text-[14px] font-semibold">Rahul Mehta</div><div class="text-[12.5px] text-fg/55 truncate">Can I change my delivery address?</div></div><div class="text-right"><div class="font-mono text-[10px] text-fg/45">2m</div><span class="inline-grid place-items-center mt-1 w-5 h-5 rounded-full bg-accent text-onaccent text-[10px] font-bold">2</span></div></div>
<div class="flex items-center gap-3 py-3.5"><span class="ch" style="background:linear-gradient(45deg,#F58529,#DD2A7B,#8134AF)">IG</span><div class="min-w-0 flex-1"><div class="text-[14px] font-semibold">Maya Patel <span class="ml-1 text-[10px] font-mono uppercase tracking-[.1em] px-1.5 py-0.5 rounded bg-accent/15 text-accentx">VIP</span></div><div class="text-[12.5px] text-fg/55 truncate">Is the essential tee still in M?</div></div><div class="text-right"><div class="font-mono text-[10px] text-fg/45">now</div><span class="inline-grid place-items-center mt-1 w-5 h-5 rounded-full bg-accent text-onaccent text-[10px] font-bold">1</span></div></div>
<div class="flex items-center gap-3 py-3.5"><span class="ch" style="background:#229ED9">TG</span><div class="min-w-0 flex-1"><div class="text-[14px] font-semibold">Leo Fischer</div><div class="text-[12.5px] text-fg/55 truncate">Invoice #2291 received, thanks!</div></div><div class="font-mono text-[10px] text-fg/45">9m</div></div>
<div class="flex items-center gap-3 py-3.5"><span class="ch" style="background:#0084FF">FB</span><div class="min-w-0 flex-1"><div class="text-[14px] font-semibold">Ana Souza</div><div class="text-[12.5px] text-fg/55 truncate">Do you ship to Lisbon?</div></div><span class="text-[11px] font-semibold px-2.5 py-1 rounded-full border border-fg/15">Dana</span></div>
</div>
<div class="mt-3 rounded-2xl bg-fg/[.05] p-4 flex items-center justify-between gap-3"><div><div class="text-[13px] font-semibold">Maya Patel · 4 orders</div><div class="text-[12px] text-fg/55">LTV $312 · last order 12 days ago</div></div><span class="font-mono text-[10px] uppercase tracking-[.12em] text-accentx">{{ __('Contact card') }}</span></div>
</div>
</div>

{{-- Pane 2 · Automation --}}
<div class="eng-p md:grid-cols-2 gap-10 items-center">
<div><h3 class="font-display font-bold text-[clamp(30px,3.4vw,48px)] leading-[1.02] tracking-[-0.03em]">{{ __('Flows that') }} <span class="text-accentx">{{ __('sell while you sleep.') }}</span></h3><p class="mt-4 max-w-md text-[15.5px] leading-relaxed text-fg/65">{{ __('Visual drag-and-drop conversational funnels across every channel, with a built-in simulator and AI generator.') }}</p>
<div class="mt-7 grid gap-3">
@foreach ([['A','Visual flow builder','Triggers, timers, conditional branches, payments — zero code.'],['B','AI flow generation','"Recover carts with a 10% coupon" → generated in 22 seconds.']] as $f)
<div class="flex gap-4 p-4 rounded-2xl border border-fg/10"><span class="font-mono text-[11px] text-accentx mt-1">{{ $f[0] }}</span><div><div class="font-semibold">{{ __($f[1]) }}</div><div class="text-[13.5px] text-fg/55 mt-0.5">{{ __($f[2]) }}</div></div></div>
@endforeach
</div></div>
<div class="spot rounded-[28px] border border-fg/10 bg-surface p-5 md:p-6">
<div class="flex items-center justify-between pb-4 border-b border-fg/10 text-[13px]"><span class="font-mono font-semibold">cart_recovery_v2</span><span class="flex items-center gap-2 font-mono text-[10.5px] uppercase tracking-[.14em] text-accentx"><i class="w-2 h-2 rounded-full bg-accent pulse"></i>{{ __('Running') }}</span></div>
<div class="mt-4 grid gap-3 text-[13px]">
<div class="p-4 rounded-2xl bg-fg/[.05]"><span class="block font-semibold text-accentx">{{ __('Step 1 · Inbound webhook') }}</span><span class="text-fg/60">{{ __('Cart abandoned > $50 · wait 45 minutes') }}</span></div>
<div class="p-4 rounded-2xl bg-fg/[.05]"><span class="block font-semibold text-accentx">{{ __('Step 2 · AI sentiment & VIP check') }}</span><span class="text-fg/60">{{ __('BYOK key · workspace-scoped') }}</span></div>
<div class="p-4 rounded-2xl border border-accent/40 bg-accent/10"><span class="block font-semibold">{{ __('Step 3 · WhatsApp interactive catalog') }}</span><span class="text-accentx">{{ __('Converts 2.8x · 3,118 carts recovered') }}</span></div>
</div>
</div>
</div>

{{-- Pane 3 · Broadcasting --}}
<div class="eng-p md:grid-cols-2 gap-10 items-center">
<div><h3 class="font-display font-bold text-[clamp(30px,3.4vw,48px)] leading-[1.02] tracking-[-0.03em]">{{ __('High-volume,') }} <span class="text-accentx">{{ __('paced campaigns.') }}</span></h3><p class="mt-4 max-w-md text-[15.5px] leading-relaxed text-fg/65">{{ __('Broadcast to 50,000+ contacts without burning your WhatsApp quality rating, with multi-tier anti-ban pacing.') }}</p>
<div class="mt-7 grid gap-3">
@foreach ([['A','Per-recipient timezones','Lands at 9:00 AM local time, everywhere.'],['B','Auto-pause protection','Stops if recipient block rate exceeds 0.2%.']] as $f)
<div class="flex gap-4 p-4 rounded-2xl border border-fg/10"><span class="font-mono text-[11px] text-accentx mt-1">{{ $f[0] }}</span><div><div class="font-semibold">{{ __($f[1]) }}</div><div class="text-[13.5px] text-fg/55 mt-0.5">{{ __($f[2]) }}</div></div></div>
@endforeach
</div></div>
<div class="spot rounded-[28px] border border-fg/10 bg-surface p-5 md:p-6">
<div class="grid grid-cols-3 gap-3 text-center">
<div class="p-4 rounded-2xl bg-fg/[.05]"><div class="font-display text-[26px] font-extrabold">42,100</div><div class="font-mono text-[10px] uppercase tracking-[.12em] text-fg/50">{{ __('Sent') }}</div></div>
<div class="p-4 rounded-2xl bg-accent/15 border border-accent/35"><div class="font-display text-[26px] font-extrabold text-accentx">98.4%</div><div class="font-mono text-[10px] uppercase tracking-[.12em] text-accentx">{{ __('Delivered') }}</div></div>
<div class="p-4 rounded-2xl bg-fg/[.05]"><div class="font-display text-[26px] font-extrabold">$84.2k</div><div class="font-mono text-[10px] uppercase tracking-[.12em] text-fg/50">{{ __('Revenue') }}</div></div>
</div>
<div class="mt-5 flex justify-between font-mono text-[11px] text-fg/60"><span>{{ __('Pacing · 25 msg/sec') }}</span><span class="text-accentx">{{ __('Rating · HIGH') }}</span></div>
<div class="mt-2 h-2 rounded-full bg-fg/10 overflow-hidden"><div class="h-full w-[86%] rounded-full bg-accent"></div></div>
<div class="mt-2 font-mono text-[11px] text-fg/50">{{ __('Read rate 86.2%') }}</div>
</div>
</div>

{{-- Pane 4 · Analytics --}}
<div class="eng-p md:grid-cols-2 gap-10 items-center">
<div><h3 class="font-display font-bold text-[clamp(30px,3.4vw,48px)] leading-[1.02] tracking-[-0.03em]">{{ __('Attributed revenue &') }} <span class="text-accentx">{{ __('channel ROI.') }}</span></h3><p class="mt-4 max-w-md text-[15.5px] leading-relaxed text-fg/65">{{ __('Measure the exact sales driven by each WhatsApp template, broadcast campaign and support agent.') }}</p></div>
<div class="spot rounded-[28px] border border-fg/10 bg-surface p-5 md:p-6 grid gap-4">
@foreach ([['WhatsApp','$84,200','100%','#25D366','text-accentx'],['Instagram DM','$31,700','38%','#DD2A7B','text-fg/60'],['Messenger','$12,300','15%','#0084FF','text-fg/60'],['Telegram','$8,200','10%','#229ED9','text-fg/60']] as $b)
<div><div class="flex justify-between text-[13px] mb-1.5"><span class="font-semibold">{{ $b[0] }}</span><span class="font-mono {{ $b[4] }}">{{ $b[1] }}</span></div><div class="h-2.5 rounded-full bg-fg/10"><div class="h-full rounded-full" style="width:{{ $b[2] }};background:{{ $b[3] }}"></div></div></div>
@endforeach
<div class="mt-1 rounded-2xl bg-fg/[.05] p-4 flex items-center justify-between"><span class="font-mono text-[10.5px] uppercase tracking-[.12em] text-fg/55">{{ __('Total attributed') }}</span><span class="font-display text-[22px] font-extrabold text-accentx">$136,400 · 11.2x</span></div>
</div>
</div>

{{-- Pane 5 · Team --}}
<div class="eng-p md:grid-cols-2 gap-10 items-center">
<div><h3 class="font-display font-bold text-[clamp(30px,3.4vw,48px)] leading-[1.02] tracking-[-0.03em]">{{ __('One shared team,') }} <span class="text-accentx">{{ __('zero chaos.') }}</span></h3><p class="mt-4 max-w-md text-[15.5px] leading-relaxed text-fg/65">{{ __('Unlimited agents on every plan. Collision locks, private internal notes and SLA timers.') }}</p></div>
<div class="spot rounded-[28px] border border-fg/10 bg-surface p-5 md:p-6 grid gap-3 text-[13px]">
<div class="flex items-center justify-between p-4 rounded-2xl bg-fg/[.05]"><span class="flex items-center gap-3 font-semibold"><span class="w-8 h-8 rounded-full bg-fg text-base grid place-items-center text-[10px] font-bold">DK</span>Dana K. · Senior rep</span><span class="font-mono text-accentx">41s · 18 resolved</span></div>
<div class="flex items-center justify-between p-4 rounded-2xl bg-fg/[.05]"><span class="flex items-center gap-3 font-semibold"><span class="w-8 h-8 rounded-full bg-accent text-onaccent grid place-items-center text-[10px] font-bold">AR</span>Arjun R. · {{ __('Typing…') }}</span><span class="font-mono text-fg/55">{{ __('Collision lock on') }}</span></div>
<div class="p-4 rounded-2xl border border-amber-400/40 bg-amber-400/10"><span class="block font-mono text-[10px] uppercase tracking-[.12em] text-amber-300 mb-1">{{ __('Internal note') }}</span>"Courier delayed — comp her shipping."</div>
<div class="flex items-center justify-between p-4 rounded-2xl bg-accent/15 border border-accent/35"><span class="font-semibold text-accentx">{{ __('Team satisfaction') }}</span><span class="font-display text-[22px] font-extrabold text-accentx">4.9 ★</span></div>
</div>
</div>
