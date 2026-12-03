{{-- Premium product picker — shared between server-render and client-render
 on shop change. Roomy cards: square image, name, price, sync-status badge.
 Preserves the selection contract (checkbox name="product_ids[]", .peer,
 .product-pick) and the filter hooks (data-product-card / data-name /
 data-sku / data-retailer-id) the page JS relies on. --}}
@php
    $statusMeta = [
        'synced'  => ['dot' => 'bg-wa-green',    'text' => 'text-wa-deep',   'bg' => 'bg-wa-mint',          'label' => 'Synced'],
        'pending' => ['dot' => 'bg-accent-amber','text' => 'text-ink-600',   'bg' => 'bg-accent-amber/15',  'label' => 'Pending'],
        'failed'  => ['dot' => 'bg-accent-coral','text' => 'text-[#A1431F]', 'bg' => 'bg-accent-coral/10',  'label' => 'Failed'],
    ];
@endphp
<div class="space-y-4" data-product-categories>
    @foreach ($productsByCategory as $catName => $catProducts)
        <details open class="group border border-paper-200 rounded-2xl bg-paper-0 shadow-card overflow-hidden">
            <summary
                class="cursor-pointer flex items-center justify-between px-4 py-3 list-none select-none hover:bg-paper-50/60 transition">
                <span class="flex items-center gap-2.5 min-w-0">
                    <span class="font-serif text-[15px] leading-none truncate">{{ $catName }}</span>
                    <span
                        class="inline-flex items-center justify-center min-w-[22px] h-[22px] px-1.5 rounded-full bg-paper-100 text-ink-600 font-mono text-[11px]">{{ $catProducts->count() }}</span>
                </span>
                <svg viewBox="0 0 16 16" class="w-4 h-4 text-ink-400 transition-transform group-open:rotate-180"
                    fill="none" stroke="currentColor" stroke-width="1.6">
                    <path d="M4 6l4 4 4-4" />
                </svg>
            </summary>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 p-4 border-t border-paper-200 bg-paper-50/30"
                data-product-grid>
                @foreach ($catProducts as $p)
                    @php
                        $rid = $p->meta_retailer_id ?: ($p->sku ?: 'wsn-' . $p->id);
                        $st = $statusMeta[$p->meta_sync_status] ?? null;
                    @endphp
                    <label data-product-card data-name="{{ strtolower($p->name) }}"
                        data-sku="{{ strtolower((string) $p->sku) }}" data-retailer-id="{{ $rid }}"
                        class="group/card relative block cursor-pointer">
                        <input type="checkbox" name="product_ids[]" value="{{ $p->id }}"
                            class="sr-only peer product-pick">
                        <div
                            class="h-full flex flex-col rounded-xl border border-paper-200 bg-paper-0 overflow-hidden transition shadow-sm hover:shadow-card hover:-translate-y-0.5 peer-checked:border-wa-deep peer-checked:ring-2 peer-checked:ring-wa-deep/25">
                            {{-- Image --}}
                            <div class="relative aspect-square bg-paper-50 overflow-hidden grid place-items-center">
                                @if ($p->image_url)
                                    <img src="{{ $p->image_url }}"
                                        class="w-full h-full object-cover transition-transform duration-300 group-hover/card:scale-[1.04]"
                                        loading="lazy"
                                        onerror="this.outerHTML='<svg viewBox=&quot;0 0 24 24&quot; class=&quot;w-9 h-9 text-paper-200&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;1.4&quot;><rect x=&quot;3&quot; y=&quot;3&quot; width=&quot;18&quot; height=&quot;18&quot; rx=&quot;2&quot;/><path d=&quot;M3 15l5-5 4 4 3-3 6 6&quot;/><circle cx=&quot;9&quot; cy=&quot;9&quot; r=&quot;1.6&quot;/></svg>'">
                                @else
                                    <svg viewBox="0 0 24 24" class="w-9 h-9 text-paper-200" fill="none"
                                        stroke="currentColor" stroke-width="1.4">
                                        <rect x="3" y="3" width="18" height="18" rx="2" />
                                        <path d="M3 15l5-5 4 4 3-3 6 6" />
                                        <circle cx="9" cy="9" r="1.6" />
                                    </svg>
                                @endif
                                {{-- Selected check --}}
                                <span
                                    class="absolute top-2 right-2 w-5 h-5 rounded-full bg-wa-deep text-paper-0 grid place-items-center opacity-0 scale-75 transition peer-checked:opacity-100 peer-checked:scale-100">
                                    <svg viewBox="0 0 16 16" class="w-3 h-3" fill="none" stroke="currentColor"
                                        stroke-width="2.2">
                                        <path d="M3 8.5l3.5 3.5L13 5" />
                                    </svg>
                                </span>
                                {{-- Sync status --}}
                                @if ($st)
                                    <span
                                        class="absolute bottom-2 left-2 inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full {{ $st['bg'] }} {{ $st['text'] }} text-[9.5px] font-mono">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $st['dot'] }}"></span>{{ $st['label'] }}
                                    </span>
                                @endif
                            </div>
                            {{-- Body --}}
                            <div class="flex-1 flex flex-col gap-0.5 px-3 py-2.5">
                                <div class="text-[12.5px] font-semibold leading-snug line-clamp-2">{{ $p->name }}</div>
                                <div class="mt-auto pt-1 text-[12.5px] font-mono text-wa-deep">{{ $p->price_display }}</div>
                            </div>
                        </div>
                    </label>
                @endforeach
            </div>
        </details>
    @endforeach
</div>
