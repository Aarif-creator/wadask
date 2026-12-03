@php
    $prebuiltBlueprints = $prebuiltBlueprints ?? collect();
    $prebuiltWaba       = $prebuiltWaba ?? collect();
    $multiWaba          = $prebuiltWaba->count() > 1;
    $prebuiltCats = $prebuiltBlueprints
        ->map(fn ($b) => strtolower((string) ($b->meta_category ?: $b->category ?: 'marketing')))
        ->filter()->unique()->sort()->values();
@endphp

<div id="prebuilt-modal" class="hidden fixed inset-0 z-[60] items-center justify-center p-5 bg-[rgba(11,31,28,0.46)]">
    <div class="w-full max-w-6xl max-h-[86vh] overflow-hidden flex flex-col bg-paper-0 border border-paper-200 rounded-2xl shadow-[0_28px_80px_-35px_rgba(11,31,28,0.55)]">
        {{-- Header --}}
        <div class="px-5 py-4 border-b border-paper-200 flex items-start justify-between gap-4">
            <div>
                <div class="font-serif text-[18px] italic text-wa-deep leading-tight">{{ __('pre-built templates') }}</div>
                <h3 class="font-serif text-[24px] leading-tight tracking-[-0.01em]">{{ __('Choose a template') }}</h3>
                <p class="mt-1 text-[12px] text-ink-500">{{ __('Pick a template, then edit and submit it in the builder.') }}</p>
            </div>
            <button type="button" data-prebuilt-close class="w-9 h-9 rounded-full border border-paper-200 bg-white hover:bg-paper-50 grid place-items-center" title="{{ __('Close') }}">
                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 4l8 8M12 4l-8 8" /></svg>
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_380px] min-h-0 flex-1">
            {{-- LEFT: search + categories + cards --}}
            <div class="p-4 min-h-0 overflow-y-auto">
                <div class="flex items-center gap-2 mb-3 flex-wrap">
                    <input type="text" id="prebuilt-search" placeholder="{{ __('Search templates…') }}"
                           class="flex-1 min-w-[160px] px-3 py-2 border border-paper-200 rounded-lg bg-white text-[12.5px] focus:outline-none focus:border-wa-deep">
                </div>
                <div class="flex items-center gap-1.5 mb-3 flex-wrap">
                    <button type="button" data-prebuilt-cat="all" class="prebuilt-cat px-3 py-1.5 rounded-full text-[12px] font-semibold border border-wa-deep bg-wa-deep text-white">{{ __('All') }}</button>
                    @foreach ($prebuiltCats as $cat)
                        <button type="button" data-prebuilt-cat="{{ $cat }}" class="prebuilt-cat px-3 py-1.5 rounded-full text-[12px] border border-paper-200 text-ink-700 hover:bg-paper-50">{{ ucfirst($cat) }}</button>
                    @endforeach
                </div>

                @if ($prebuiltBlueprints->isEmpty())
                    <div class="text-center text-ink-500 text-[13px] py-16">{{ __('No pre-built templates yet.') }}</div>
                @else
                    <div id="prebuilt-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($prebuiltBlueprints as $bp)
                            @php $cat = strtolower((string) ($bp->meta_category ?: $bp->category ?: 'marketing')); @endphp
                            <button type="button" class="prebuilt-card text-left hairline border border-paper-200 rounded-xl bg-paper-0 p-3 hover:border-wa-deep hover:shadow-card transition"
                                    data-bp-id="{{ $bp->id }}"
                                    data-category="{{ $cat }}"
                                    data-search="{{ strtolower(trim(($bp->template_name ?? '') . ' ' . \Illuminate\Support\Str::limit((string) $bp->template_body, 200))) }}"
                                    data-type="{{ $bp->template_type ?: 'standard' }}"
                                    data-attach="{{ $bp->attachment_type ?: '' }}"
                                    data-media="{{ ($bp->attachment_file && str_contains((string)$bp->attachment_type,'image')) ? media_url($bp->attachment_file) : '' }}"
                                    data-header="{{ e($bp->header ?? '') }}"
                                    data-body="{{ e($bp->template_body ?? '') }}"
                                    data-footer="{{ e($bp->footer ?? '') }}"
                                    data-buttons='@json($bp->buttons ?: [])'>
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-[12.5px] font-semibold text-ink-900 truncate">{{ $bp->template_name }}</span>
                                    <span class="text-[9.5px] uppercase tracking-wide text-ink-500 bg-paper-100 rounded px-1.5 py-0.5 shrink-0 ml-2">{{ ucfirst($cat) }}</span>
                                </div>
                                <div class="text-[11.5px] text-ink-600 whitespace-pre-line line-clamp-3">{{ \Illuminate\Support\Str::limit((string) $bp->template_body, 160) }}</div>
                            </button>
                        @endforeach
                    </div>
                    <div id="prebuilt-empty" class="hidden text-center text-ink-500 text-[13px] py-16">{{ __('No templates match your search.') }}</div>
                @endif
            </div>

            {{-- RIGHT: preview + submit --}}
            <aside class="border-l border-paper-200 bg-paper-50 p-4 flex flex-col min-h-0">
                <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500 shrink-0">{{ __('Preview') }}</div>
                <div class="mt-3 flex-1 min-h-0 overflow-y-auto pr-1">
                    <div id="prebuilt-preview-empty" class="rounded-[14px] border border-paper-200 bg-white p-4 text-[13px] text-ink-500">
                        {{ __('Select a template to preview it here.') }}
                    </div>
                    <div id="prebuilt-preview" class="hidden">
                        <div class="rounded-[16px] p-3" style="background:#E5DDD5">
                            <div class="bg-white rounded-xl rounded-tl-sm shadow-sm overflow-hidden">
                                <div id="pv-media" class="hidden">
                                    <img id="pv-media-img" src="" class="w-full max-h-[150px] object-cover hidden" alt="">
                                    <div id="pv-media-ph" class="w-full h-[110px] bg-paper-100 flex items-center justify-center text-ink-400 text-[11px] font-mono uppercase tracking-wide"><span id="pv-media-label">image</span></div>
                                </div>
                                <div class="px-3 py-2.5">
                                    <div id="pv-header" class="text-[13px] font-semibold text-ink-900 mb-1 hidden"></div>
                                    <div id="pv-body" class="text-[12.5px] text-ink-800 whitespace-pre-wrap leading-snug"></div>
                                    <div id="pv-footer" class="text-[11px] text-ink-400 mt-1.5 hidden"></div>
                                    <div class="text-[9.5px] text-ink-300 text-right mt-1">10:30</div>
                                </div>
                            </div>
                            <div id="pv-buttons" class="mt-1.5 space-y-1"></div>
                        </div>
                        <div class="text-[10.5px] text-ink-400 mt-2">{{ __('Variables like') }} <code class="bg-paper-100 rounded px-1">&#123;&#123;1&#125;&#125;</code> {{ __('are filled when you send a campaign.') }}</div>
                    </div>
                </div>

                <div class="mt-4 shrink-0">
                    @if ($prebuiltWaba->isEmpty())
                        <div class="rounded-xl border border-accent-amber/40 bg-accent-amber/10 px-3 py-2 text-[11.5px] text-ink-600 mb-3">{{ __('Connect a WhatsApp Business number to use a template.') }}</div>
                    @else
                        <div class="text-[11px] text-ink-500 mb-3 leading-snug">{{ __("You'll choose the number, edit the content, and submit for review in the next step.") }}</div>
                    @endif

                    {{-- Opens the create builder prefilled with this blueprint — the
                         tenant edits, picks their WABA number, and submits there. --}}
                    <a id="prebuilt-use" href="#"
                       data-create-url="{{ route('user.templates.create') }}"
                       data-has-waba="{{ $prebuiltWaba->isEmpty() ? '0' : '1' }}"
                       class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-ink-900 text-paper-0 text-[12px] font-semibold hover:bg-wa-deep pointer-events-none opacity-40">
                        <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M11 2.5l2.5 2.5L5 13.5H2.5V11z" /><path d="M9.5 4l2.5 2.5" /></svg>
                        {{ __('Use this template') }}
                    </a>
                </div>
            </aside>
        </div>
    </div>
</div>
