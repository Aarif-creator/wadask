{{-- Brand logo (vendored Simple Icons, CC0). Solid single-path mark that
     inherits currentColor. <x-brand-icon name="whatsapp" class="w-5 h-5" /> --}}
@props(['name'])
<svg {{ $attributes }} viewBox="0 0 24 24" fill="currentColor"
    aria-hidden="true">{!! \App\Support\SvgIcon::inner('brands', $name) !!}</svg>
