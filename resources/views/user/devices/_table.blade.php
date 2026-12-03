@php
    /** @var \Illuminate\Support\Collection $devices */
    $statusPill = [
        'connected' => [
            'bg' => 'bg-wa-mint',
            'text' => 'text-wa-deep',
            'border' => '',
            'dot' => 'bg-wa-green',
            'label' => 'Connected',
        ],
        'disconnected' => [
            'bg' => 'bg-paper-50',
            'text' => 'text-ink-500',
            'border' => '',
            'dot' => 'bg-paper-200',
            'label' => 'Disconnected',
        ],
        'needs_pair' => [
            'bg' => 'bg-accent-amber/15',
            'text' => 'text-[#7B5A14]',
            'border' => 'border border-accent-amber/40',
            'dot' => 'bg-accent-amber',
            'label' => 'Needs re-pair',
        ],
        'failed' => [
            'bg' => 'bg-accent-coral/15',
            'text' => 'text-[#A1431F]',
            'border' => 'border border-accent-coral/40',
            'dot' => 'bg-accent-coral',
            'label' => 'Failed',
        ],
    ];

    // Rotating accent palette for the device icon avatar — picks a
    // colour per device id so the same row paints the same swatch
    // across reloads. Mirrors the four swatches in the mockup
    // (mint / blue / purple / paper).
    $accentPalette = [
        ['bg' => 'bg-wa-mint', 'text' => 'text-wa-deep'],
        ['bg' => 'bg-[#D9E5F2]', 'text' => 'text-[#13478A]'],
        ['bg' => 'bg-[#F3E9FF]', 'text' => 'text-[#5B3D8A]'],
        ['bg' => 'bg-paper-100', 'text' => 'text-ink-700'],
    ];
@endphp

@forelse ($devices as $d)
    @php
        $pill = $statusPill[$d->status] ?? $statusPill['disconnected'];
        $active = (bool) $d->active;
        $accent =
            $d->status === 'connected'
                ? $accentPalette[$d->id % 3] // connected rows: rotate among the three colourful swatches
                : $accentPalette[3]; // disconnected/failed/needs_pair: neutral paper swatch

        // Resolve the assigned user — eager-loaded by the controller
        // when possible, falls back to a per-row Find for legacy rows
        // that don't have assigned_user_id set.
$assignee = null;
$assignedId = $d->assigned_user_id ?? ($d->user_id ?? null);
if ($assignedId) {
    $assignee = $d->relationLoaded('assignedUser') ? $d->assignedUser : \App\Models\User::find($assignedId);
}
$assigneeName = $assignee?->name ?: 'Unassigned';
$assigneeInitials =
    mb_strtoupper(
        mb_substr(
            collect(preg_split('/\s+/', $assigneeName))
                ->map(fn($p) => mb_substr($p, 0, 1))
                ->take(2)
                ->implode(''),
            0,
            2,
        ),
    ) ?:
    '?';

// Last-active label — relative ("just now" / "2 min ago") and
// an absolute clock time underneath ("14:42 IST"). Falls back
// to "—" when the device has never been seen.
$lastSeen = $d->last_seen_at;
$lastRelative = $lastSeen ? $lastSeen->diffForHumans(short: true) : '—';
$lastAbsolute = $lastSeen
    ? $lastSeen->copy()->setTimezone(config('app.timezone'))->format('H:i') . ' ' . now()->format('T')
    : ($active
        ? 'live'
        : 'disconnected');

// Device meta line (under the name) — Region · model / "Test number"-style
// hint. We don't have a model field yet, so just show region + a
        // role hint based on active state.
        $metaLine = trim(($d->region ?: '') . ($active ? ' · active' : ''), ' ·') ?: 'Spare line';
    @endphp
    <div class="device-row min-w-[1160px] grid grid-cols-[40px_minmax(200px,1.4fr)_150px_140px_120px_90px_140px_220px] items-center gap-3 px-4 py-3 border-b border-paper-200 last:border-0 hover:bg-paper-50/60"
        data-device-id="{{ $d->id }}">
        {{-- ☑️ row checkbox (for the future bulk-action bar) --}}
        <div class="px-1">
            <input type="checkbox" data-device-select="{{ $d->id }}"
                class="rounded border-paper-200 text-wa-deep focus:ring-wa-deep">
        </div>

        {{-- Device: channel icon avatar + name + meta line. The icon+name live in
             an INNER flex wrapper so they stay side-by-side in the card/grid view
             too — the grid builder (list-grid-toggle.js) re-wraps each cell in a
             plain div and would otherwise drop the flex, stacking the name under
             the icon. Keeping the flex on an inner node that survives the clone
             keeps the name beside the icon in both views. --}}
        <div class="min-w-0 flex items-center gap-2.5">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-lg grid place-items-center shrink-0 {{ $accent['bg'] }} {{ $accent['text'] }}">
                    <x-brand-icon name="whatsapp" class="w-5 h-5" />
                </span>
                <div class="min-w-0">
                    <div class="font-semibold text-ink-900 text-[12.5px] truncate">{{ $d->device_name }}</div>
                    <div class="text-[10.5px] text-ink-500 font-mono truncate">@if (!empty($channelTag))<span
                                class="text-wa-deep">{{ __('Unofficial API') }}</span> · @endif{{ $metaLine }}</div>
                </div>
            </div>
        </div>

        {{-- Mobile number (masked — last 4 digits only) --}}
        <div class="font-mono text-[11.5px] text-ink-700 truncate">{{ mask_phone($d->display_phone) }}</div>

        {{-- User (avatar + name) --}}
        <div class="flex items-center gap-2 min-w-0">
            <span
                class="w-6 h-6 rounded-full bg-gradient-to-br from-wa-teal to-wa-deep text-paper-0 grid place-items-center text-[9px] font-semibold shrink-0">{{ $assigneeInitials }}</span>
            <span class="text-[12px] text-ink-700 truncate">{{ $assigneeName }}</span>
        </div>

        {{-- Last active — relative on top, absolute clock under --}}
        <div class="min-w-0">
            <div class="font-mono text-[11.5px] {{ $lastSeen ? 'text-ink-900' : 'text-ink-500' }} truncate">
                {{ $lastRelative }}</div>
            <div class="text-[10px] text-ink-500 font-mono truncate">{{ $lastAbsolute }}</div>
        </div>

        {{-- Sent (24h) --}}
        <div class="font-mono text-[11.5px] {{ $d->sent_24h > 0 ? 'text-ink-900' : 'text-ink-500' }}">
            {{ $d->sent_24h > 0 ? number_format($d->sent_24h) : '—' }}
        </div>

        {{-- Status pill --}}
        <div>
            <span
                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-mono {{ $pill['bg'] }} {{ $pill['text'] }} {{ $pill['border'] }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $pill['dot'] }}"></span>{{ $pill['label'] }}
            </span>
        </div>

        {{-- Actions: Analytics · QR · Edit · Refresh · (Connect / Disconnect) · Delete --}}
        <div class="flex items-center gap-0.5 justify-end whitespace-nowrap">
            <a href="{{ route('user.devices.detail', $d->id) }}"
                class="w-7 h-7 rounded-full hover:bg-wa-mint text-wa-deep inline-flex items-center justify-center"
                title="{{ __('View analytics') }}">
<x-act name="view" class="w-3.5 h-3.5" />
            </a>

            @if ($active)
                {{-- Connected: refresh QR / edit / disconnect / delete --}}
                <button data-device-connect="{{ $d->id }}" data-name="{{ $d->device_name }}" type="button"
                    class="w-7 h-7 rounded-full hover:bg-paper-100 inline-flex items-center justify-center"
                    title="{{ __('Show QR / re-pair') }}">
<x-act name="qr" class="w-3.5 h-3.5" />
                </button>
                <a href="{{ route('user.devices.detail', $d->id) }}"
                    class="w-7 h-7 rounded-full hover:bg-paper-100 inline-flex items-center justify-center"
                    title="{{ __('Edit') }}">
<x-act name="edit" class="w-3.5 h-3.5" />
                </a>
                <button data-device-toggle="{{ $d->id }}" type="button"
                    class="w-7 h-7 rounded-full hover:bg-paper-100 inline-flex items-center justify-center"
                    title="{{ __('Toggle active') }}">
<x-act name="refresh" class="w-3.5 h-3.5" />
                </button>
                <button data-device-disconnect="{{ $d->id }}" type="button"
                    class="w-7 h-7 rounded-full hover:bg-accent-amber/15 text-[#7B5A14] inline-flex items-center justify-center"
                    title="{{ __('Disconnect') }}">
<x-act name="disconnect" class="w-3.5 h-3.5" />
                </button>
            @else
                {{-- Disconnected: QR connect / edit / delete --}}
                <button data-device-connect="{{ $d->id }}" data-name="{{ $d->device_name }}" type="button"
                    class="w-7 h-7 rounded-full hover:bg-wa-mint text-wa-deep inline-flex items-center justify-center"
                    title="{{ __('Connect') }}">
<x-act name="qr" class="w-3.5 h-3.5" />
                </button>
                <a href="{{ route('user.devices.detail', $d->id) }}"
                    class="w-7 h-7 rounded-full hover:bg-paper-100 inline-flex items-center justify-center"
                    title="{{ __('Edit') }}">
<x-act name="edit" class="w-3.5 h-3.5" />
                </a>
            @endif

            <button data-device-delete="{{ $d->id }}" data-name="{{ $d->device_name }}" type="button"
                class="w-7 h-7 rounded-full hover:bg-accent-coral/15 text-accent-coral inline-flex items-center justify-center"
                title="{{ __('Delete') }}">
<x-act name="delete" class="w-3.5 h-3.5" />
            </button>
        </div>
    </div>
@empty
    {{-- Suppress the "no devices" empty-state when the caller is appending
         connected WABA/Twilio channel rows after this table (multi-engine) —
         otherwise the empty-state shows ABOVE the connected channels. --}}
    @unless (!empty($hideEmpty))
        @include('user.partials.empty-state', [
            'class' => 'm-4',
            'message' => 'No devices match the current filters. Try clearing filters or pair a new device.',
            'resetHref' => url('/devices'),
            'actionButtonAttrs' => 'onclick="document.getElementById(\'devices-add-btn\')?.click()"',
            'actionLabel' => 'Add device',
        ])
    @endunless
@endforelse
