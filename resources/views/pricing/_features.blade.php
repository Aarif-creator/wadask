{{-- Feature checklist inside a plan card. Driven by Package::featureCatalog()
 so it lists EVERYTHING the plan grants. The first few show by default; the
 rest collapse behind a pure-CSS "Show all" toggle (a hidden peer checkbox)
 so long plans don't make giant cards.
 @param $p Package
 @param $iconCls CSS class for the check ticks
 @param $textCls CSS class for the feature text (dark vs light card)
 @param $moreCls CSS class for the show-more link --}}
@php
    $catalog = \App\Models\Package::featureCatalog();
    $textCls = $textCls ?? 'text-ink-700';
    $moreCls = $moreCls ?? 'text-wa-deep';
    $fmt = function ($v) {
        if ($v === null || $v === '') {
            return null;
        }
        if ((int) $v === 0) {
            return 'Unlimited';
        }
        if ($v >= 1000) {
            return number_format($v / 1000, $v >= 100000 ? 0 : 1) . 'k';
        }
        return number_format($v);
    };

    // Build structured feature rows so <x-lucide> is compiled by Blade
    // rather than emitted as unclosed raw HTML tags inside PHP strings.
    $items = [];
    foreach ($catalog['limits'] as $key => $label) {
        $v = $p->{$key} ?? null;
        if ($v !== null && $v !== '') {
            $items[] = [
                'val'   => $fmt($v),
                'label' => $label,
            ];
        }
    }
    foreach ($catalog['capabilities'] as $key => $label) {
        if ((bool) ($p->{$key} ?? false)) {
            $items[] = [
                'val'   => null,
                'label' => $label,
            ];
        }
    }

    $visibleCount = 7;
    $first = array_slice($items, 0, $visibleCount);
    $rest = array_slice($items, $visibleCount);
@endphp

<ul class="space-y-2 text-[12px] leading-snug {{ $textCls }}">
    @foreach ($first as $item)
        <li class="flex items-start gap-2">
            <x-lucide name="check" class="w-3.5 h-3.5 mt-0.5 {{ $iconCls }} shrink-0" />
            <span>
                @if ($item['val'] !== null)
                    <span class="font-mono">{{ $item['val'] }}</span>
                @endif
                {{ $item['label'] }}
            </span>
        </li>
    @endforeach
</ul>

@if (!empty($rest))
    {{-- Hidden checkbox is the peer; the rest-list + both labels are its siblings. --}}
    <input type="checkbox" id="feat-more-{{ $p->id }}" class="peer sr-only" aria-hidden="true">
    <ul class="space-y-2 text-[12px] leading-snug {{ $textCls }} mt-2 hidden peer-checked:block" style="max-height:340px;overflow-y:auto">
        @foreach ($rest as $item)
            <li class="flex items-start gap-2">
                <x-lucide name="check" class="w-3.5 h-3.5 mt-0.5 {{ $iconCls }} shrink-0" />
                <span>
                    @if ($item['val'] !== null)
                        <span class="font-mono">{{ $item['val'] }}</span>
                    @endif
                    {{ $item['label'] }}
                </span>
            </li>
        @endforeach
    </ul>
    <label for="feat-more-{{ $p->id }}"
        class="peer-checked:hidden mt-3 inline-flex items-center gap-1 cursor-pointer text-[11.5px] font-semibold {{ $moreCls }} hover:underline">
        {{ __('Show all :n features', ['n' => count($items)]) }} <x-lucide name="chevron-down" class="w-3 h-3" />
    </label>
    <label for="feat-more-{{ $p->id }}"
        class="hidden peer-checked:inline-flex mt-3 items-center gap-1 cursor-pointer text-[11.5px] font-semibold {{ $moreCls }} hover:underline">
        {{ __('Show less') }} <x-lucide name="chevron-up" class="w-3 h-3" />
    </label>
@endif
