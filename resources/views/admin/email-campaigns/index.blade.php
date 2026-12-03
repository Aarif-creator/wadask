<x-layouts.admin :title="__('Email campaigns')" admin-key="email-campaigns">
    <header class="h-16 bg-paper-0 hairline-b border-b border-paper-200 flex items-center px-4 sm:px-7 gap-4 sticky top-0 z-30">
        <div class="flex items-center gap-2 text-[12px] font-mono text-ink-500 shrink-0">
            <a href="{{ url('/admin') }}" class="uppercase tracking-[0.16em] hover:text-ink-900">{{ __('Admin') }}</a>
            <svg viewBox="0 0 12 12" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3l3 3-3 3" /></svg>
            <span class="text-ink-900 normal-case tracking-normal">{{ __('Email campaigns') }}</span>
        </div>
        <div class="ml-auto flex items-center gap-2" data-admin-header-right></div>
    </header>

    <main class="px-4 sm:px-7 py-7 space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-ink-500 mb-2">{{ __('Admin · Marketing') }}</div>
                <h1 class="font-serif font-normal tracking-[-0.01em] text-[28px] sm:text-[40px] leading-[1.0]">{{ __('Email') }}
                    <span class="italic text-wa-deep">{{ __('campaigns') }}</span>.</h1>
                <p class="text-[13px] text-ink-600 mt-2 max-w-2xl">{{ __('Send an email to your registered users through your configured SMTP. Use it to announce pricing, terms, policy or feature changes.') }}</p>
            </div>
            <a href="{{ route('admin.email-campaigns.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-wa-deep text-paper-0 text-[13px] font-semibold hover:bg-wa-teal transition">
                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3v10M3 8h10" /></svg>
                {{ __('New campaign') }}
            </a>
        </div>

        @unless ($mailConfigured)
            <div class="rounded-xl border border-accent-amber/50 bg-accent-amber/10 px-4 py-3 text-[13px] text-[#7B5A14]">
                {{ __('SMTP is not configured — emails will not be delivered.') }}
                <a href="{{ url('/admin/settings/mail') }}" class="underline font-semibold">{{ __('Set it up in Settings → Mail') }}</a>.
            </div>
        @endunless

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach ([
                ['label' => __('Campaigns'), 'value' => $stats['total']],
                ['label' => __('Sent'), 'value' => $stats['sent']],
                ['label' => __('In progress'), 'value' => $stats['sending']],
                ['label' => __('Opted out'), 'value' => $stats['opted_out']],
            ] as $card)
                <div class="bg-paper-0 border border-paper-200 rounded-[14px] p-4 shadow-card">
                    <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ $card['label'] }}</div>
                    <div class="mt-2 font-serif text-[30px] leading-none">{{ number_format($card['value']) }}</div>
                </div>
            @endforeach
        </div>

        {{-- Automated plan-expiry reminder emails (sent to each workspace owner
             when their paid plan is about to expire). --}}
        <div class="bg-paper-0 border border-paper-200 rounded-[14px] shadow-card p-5">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Automated') }}</div>
                    <h3 class="font-serif text-[18px] leading-tight">{{ __('Plan expiry reminders') }}</h3>
                    <p class="text-[12px] text-ink-500 mt-0.5">{{ __('Emails the workspace owner a renew reminder as their paid plan nears expiry. Sent through the same SMTP.') }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.email-campaigns.reminders.save') }}" class="space-y-4">
                @csrf
                <label class="inline-flex items-center gap-2 text-[13px] font-semibold text-ink-800">
                    <input type="checkbox" name="plan_expiry_mail_enabled" value="1" @checked($reminders['enabled'])
                        class="rounded border-paper-300 text-wa-deep focus:ring-wa-deep">
                    {{ __('Send plan-expiry reminder emails') }}
                </label>
                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-[12px] font-semibold text-ink-800 mb-1.5">{{ __('Remind this many days before') }}</label>
                        <input type="text" name="plan_expiry_mail_days" value="{{ old('plan_expiry_mail_days', $reminders['days']) }}"
                            placeholder="7,3,1"
                            class="w-full px-3 py-2 border border-paper-200 rounded-lg text-[13px] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                        <p class="text-[11px] text-ink-500 mt-1">{{ __('Comma-separated days (1–60). One email per day listed.') }}</p>
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-ink-800 mb-1.5">{{ __('Send at') }}</label>
                        <input type="time" name="plan_expiry_mail_time" value="{{ old('plan_expiry_mail_time', $reminders['time']) }}"
                            class="w-full px-3 py-2 border border-paper-200 rounded-lg text-[13px] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                        <p class="text-[11px] text-ink-500 mt-1">{{ __('Time of day the batch goes out.') }}</p>
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-ink-800 mb-1.5">{{ __('Timezone') }}</label>
                        <select name="plan_expiry_mail_tz"
                            class="w-full px-3 py-2 border border-paper-200 rounded-lg text-[13px] bg-paper-0 focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                            @foreach ($timezones as $tz)
                                <option value="{{ $tz }}" @selected(old('plan_expiry_mail_tz', $reminders['tz']) === $tz)>{{ $tz }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-ink-800 mb-1.5">{{ __('Subject') }}</label>
                    <input type="text" name="plan_expiry_mail_subject" value="{{ old('plan_expiry_mail_subject', $reminders['subject']) }}" maxlength="255"
                        class="w-full px-3 py-2 border border-paper-200 rounded-lg text-[13px] focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                </div>
                <div>
                    <label class="block text-[12px] font-semibold text-ink-800 mb-1.5">{{ __('Email body (HTML allowed)') }}</label>
                    <textarea name="plan_expiry_mail_body" rows="7"
                        class="w-full px-3 py-2.5 border border-paper-200 rounded-lg text-[13px] font-mono leading-relaxed focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">{{ old('plan_expiry_mail_body', $reminders['body']) }}</textarea>
                    <p class="text-[11px] text-ink-500 mt-1.5">{{ __('Tokens:') }}
                        <code class="bg-paper-50 px-1 rounded">@{{name}}</code>
                        <code class="bg-paper-50 px-1 rounded">@{{plan}}</code>
                        <code class="bg-paper-50 px-1 rounded">@{{days_left}}</code>
                        <code class="bg-paper-50 px-1 rounded">@{{expiry_date}}</code>
                        <code class="bg-paper-50 px-1 rounded">@{{app}}</code>.
                        {{ __('A "Renew / Subscribe" button is added automatically.') }}
                    </p>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <p class="text-[11px] text-ink-500">{{ __('Goes out once a day at the time above (needs app activity around then). For an exact-clock guarantee, cron') }} <code class="bg-paper-50 px-1 rounded">php artisan plans:remind-expiry</code>.</p>
                    <button type="submit" class="px-4 py-2 rounded-full bg-wa-deep text-paper-0 text-[12.5px] font-semibold hover:bg-wa-teal">{{ __('Save reminders') }}</button>
                </div>
            </form>
        </div>

        <div class="bg-paper-0 border border-paper-200 rounded-[14px] shadow-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-[13px]">
                    <thead>
                        <tr class="text-left text-ink-500 font-mono text-[10.5px] uppercase tracking-[0.12em] border-b border-paper-200">
                            <th class="px-4 py-3 font-medium">{{ __('Subject') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Audience') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Sent / Total') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Created') }}</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($campaigns as $c)
                            <tr class="border-b border-paper-100 last:border-0 hover:bg-paper-50/60">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.email-campaigns.show', $c->id) }}" class="font-semibold text-ink-900 hover:text-wa-deep">{{ $c->subject }}</a>
                                    @if ($c->template_key)
                                        <span class="ml-1 text-[10px] font-mono uppercase tracking-wider text-ink-500">· {{ $c->template_key }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-ink-600">{{ ucfirst($c->segment) }}</td>
                                <td class="px-4 py-3">
                                    @php $tone = ['sent' => 'bg-wa-mint text-wa-deep', 'sending' => 'bg-accent-amber/15 text-[#7B5A14]', 'queued' => 'bg-accent-amber/15 text-[#7B5A14]', 'failed' => 'bg-accent-coral/15 text-accent-coral'][$c->status] ?? 'bg-paper-100 text-ink-600'; @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10.5px] font-mono {{ $tone }}">{{ ucfirst($c->status) }}</span>
                                </td>
                                <td class="px-4 py-3 text-ink-600 font-mono text-[12px]">{{ number_format($c->sent_count) }} / {{ number_format($c->total_recipients) }}@if ($c->failed_count) <span class="text-accent-coral">({{ $c->failed_count }} {{ __('failed') }})</span>@endif</td>
                                <td class="px-4 py-3 text-ink-500 font-mono text-[12px]">{{ $c->created_at?->diffForHumans() }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.email-campaigns.show', $c->id) }}" class="text-[12px] font-semibold text-wa-deep hover:underline">{{ __('View') }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-ink-500 text-[13px]">{{ __('No campaigns yet. Create your first one.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $campaigns->links() }}</div>
    </main>
</x-layouts.admin>
