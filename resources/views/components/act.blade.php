{{-- Global action icon — ONE place for every row/card action glyph (view, edit,
     delete, create, …). Change an action's icon here and it updates EVERYWHERE
     that uses <x-act>. Vendored Lucide (ISC, free commercial).
     Usage: <x-act name="edit" class="w-3.5 h-3.5" /> --}}
@props(['name'])
@php
    $map = [
        'view' => 'eye', 'preview' => 'eye', 'show' => 'eye',
        'edit' => 'square-pen', 'rename' => 'square-pen', 'pencil' => 'square-pen',
        'delete' => 'trash-2', 'remove' => 'trash-2', 'trash' => 'trash-2',
        'create' => 'plus', 'add' => 'plus', 'new' => 'plus', 'plus' => 'plus',
        'qr' => 'qr-code', 'connect' => 'qr-code',
        'refresh' => 'refresh-cw', 'sync' => 'refresh-cw', 'toggle' => 'refresh-cw', 'reload' => 'refresh-cw',
        'disconnect' => 'unplug', 'power' => 'power',
        'health' => 'activity', 'analytics' => 'activity', 'activity' => 'activity',
        'settings' => 'settings', 'config' => 'settings', 'gear' => 'settings',
        'download' => 'download', 'export' => 'download',
        'upload' => 'upload', 'import' => 'upload',
        'copy' => 'copy', 'duplicate' => 'copy',
        'external' => 'external-link', 'open' => 'external-link', 'launch' => 'external-link',
        'close' => 'x', 'cancel' => 'x',
        'search' => 'search', 'filter' => 'filter', 'send' => 'send',
        'more' => 'ellipsis', 'menu' => 'ellipsis',
        'lock' => 'lock', 'unlock' => 'lock-open',
    ];
    $icon = $map[$name] ?? $name;            // unknown name → treat as a direct Lucide name
    $cls = $attributes->get('class') ?: 'w-3.5 h-3.5';
@endphp
<x-lucide :name="$icon" :class="$cls" {{ $attributes->except('class') }} />
