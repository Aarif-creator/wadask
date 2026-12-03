<x-layouts.admin :title="__('Admin · Pre-built Templates')" admin-key="prebuilt-templates" page="prebuilt-templates-index">

    <header class="h-16 bg-paper-0 hairline-b border-b border-paper-200 flex items-center px-4 sm:px-7 gap-4 sticky top-0 z-30">
        <div class="flex items-center gap-2 text-[12px] font-mono text-ink-500 shrink-0">
            <a href="{{ url('/admin') }}" class="uppercase tracking-[0.16em] hover:text-ink-900">{{ __('Admin') }}</a>
            <svg viewBox="0 0 12 12" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 3l3 3-3 3" /></svg>
            <span class="text-ink-900 normal-case tracking-normal">{{ __('Pre-built templates') }}</span>
        </div>
        <div class="ml-auto flex items-center gap-2" data-admin-header-right></div>
    </header>

    <main class="px-4 sm:px-7 py-7 space-y-5">

        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-ink-500 mb-2">{{ __('Admin · Templates · Pre-built library') }}</div>
                <h1 class="font-serif font-normal tracking-[-0.01em] text-[30px] sm:text-[40px] leading-[1.0]">{{ __('Pre-built') }}
                    <span class="italic text-wa-deep">{{ __('templates') }}</span></h1>
                <p class="text-[13px] text-ink-600 mt-2 max-w-2xl">
                    {{ __('Author WhatsApp template blueprints here. They are NOT submitted to Meta — tenants pick one from the Pre-built Templates button on their Templates page, choose a number, and submit it to their own WABA for review.') }}</p>
            </div>
            <div class="flex items-center gap-2 shrink-0 pb-1">
                <a href="{{ route('admin.prebuilt-templates.create') }}"
                    class="px-4 py-2 rounded-full bg-wa-deep hover:bg-wa-teal text-paper-0 text-[12px] font-semibold inline-flex items-center gap-2">
                    <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3v10M3 8h10" /></svg>
                    {{ __('New blueprint') }}
                </a>
            </div>
        </div>

        <x-admin.flash />

        <div class="bg-paper-0 border border-paper-200 rounded-2xl shadow-card overflow-hidden">
            @if ($blueprints->isEmpty())
                <div class="p-12 text-center">
                    <div class="text-[13px] text-ink-500">{{ __('No blueprints yet. Create your first pre-built template.') }}</div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] text-[12.5px]">
                        <thead class="bg-paper-50 border-b border-paper-200 text-ink-500">
                            <tr>
                                <th class="text-left font-mono text-[10px] uppercase tracking-[0.14em] px-4 py-2.5">{{ __('Name') }}</th>
                                <th class="text-left font-mono text-[10px] uppercase tracking-[0.14em] px-2 py-2.5">{{ __('Type') }}</th>
                                <th class="text-left font-mono text-[10px] uppercase tracking-[0.14em] px-2 py-2.5">{{ __('Category') }}</th>
                                <th class="text-left font-mono text-[10px] uppercase tracking-[0.14em] px-2 py-2.5">{{ __('Language') }}</th>
                                <th class="text-right font-mono text-[10px] uppercase tracking-[0.14em] px-4 py-2.5 w-[160px]">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-paper-100">
                            @foreach ($blueprints as $bp)
                                <tr class="hover:bg-paper-50/60">
                                    <td class="px-4 py-3 font-medium text-ink-900">{{ $bp->template_name }}</td>
                                    <td class="px-2 py-3 text-ink-600">
                                        <span class="inline-block text-[10px] font-mono uppercase tracking-[0.1em] bg-paper-100 text-ink-600 rounded px-1.5 py-0.5">{{ $bp->template_type ?: 'standard' }}</span>
                                    </td>
                                    <td class="px-2 py-3 text-ink-600">{{ ucfirst($bp->meta_category ?: $bp->category ?: 'marketing') }}</td>
                                    <td class="px-2 py-3 text-ink-600 font-mono text-[11.5px]">{{ $bp->language ?: 'en_US' }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.prebuilt-templates.edit', $bp->id) }}" class="text-wa-deep font-semibold hover:underline mr-3">{{ __('Edit') }}</a>
                                        <form method="POST" action="{{ route('admin.prebuilt-templates.destroy', $bp->id) }}" class="inline"
                                              onsubmit="return confirm('{{ __('Delete this blueprint?') }}');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-accent-coral font-semibold hover:underline">{{ __('Delete') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </main>
</x-layouts.admin>
