{{-- Lucide UI icon (vendored, ISC — free commercial). 24px grid, 2px
     stroke, inherits currentColor. <x-lucide name="bell" class="w-4 h-4" /> --}}
@props(['name'])
<svg {{ $attributes }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! \App\Support\SvgIcon::inner('lucide', $name) !!}</svg>
