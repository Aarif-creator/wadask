<x-layouts.user :title="__('AI Call Assistants')" nav-key="more" page="user-ai-assistants-index">

    <main class="max-w-none mx-auto px-4 sm:px-6 lg:px-7 py-7">

        @if (session('success'))
            <div
                class="mb-4 bg-wa-mint border border-wa-green/30 rounded-lg px-4 py-2 text-[12.5px] text-wa-deep font-mono">
                {{ session('success') }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-[260px_1fr] gap-6">

            <aside class="space-y-3">
                <x-side-tip>
                    Each assistant handles one phone-line role — sales triage, after-hours support, order-status
                    callbacks. Different system prompts, different voices, different tools. Live ones answer calls;
                    drafts stay parked.
                </x-side-tip>

                <div class="border border-paper-200 rounded-2xl bg-paper-0 p-2 shadow-card">
                    <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500 px-3 pt-2 pb-1.5">
                        {{ __('Status') }}</div>
                    <div class="w-full flex items-center justify-between px-3 py-2 text-[13px]">
                        <span>{{ __('All') }}</span><span
                            class="font-mono text-[11px] text-ink-500">{{ $counts['all'] }}</span></div>
                    <div class="w-full flex items-center justify-between px-3 py-2 text-[13px]"><span
                            class="flex items-center gap-2"><span
                                class="w-2 h-2 rounded-full bg-wa-green"></span>Live</span><span
                            class="font-mono text-[11px] text-ink-500">{{ $counts['live'] }}</span></div>
                    <div class="w-full flex items-center justify-between px-3 py-2 text-[13px]"><span
                            class="flex items-center gap-2"><span
                                class="w-2 h-2 rounded-full bg-paper-200"></span>Draft</span><span
                            class="font-mono text-[11px] text-ink-500">{{ $counts['draft'] }}</span></div>
                    <div class="w-full flex items-center justify-between px-3 py-2 text-[13px]"><span
                            class="flex items-center gap-2"><span
                                class="w-2 h-2 rounded-full bg-accent-amber"></span>Paused</span><span
                            class="font-mono text-[11px] text-ink-500">{{ $counts['paused'] }}</span></div>
                </div>

                <div
                    class="border border-wa-green/30 rounded-2xl bg-wa-bubble/50 p-4 text-[12px] text-ink-700 leading-relaxed">
                    <div class="font-semibold text-ink-900 mb-1 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-wa-green"></span>Setup tip
                    </div>
                    {{ __('Phone calls need THREE admin keys at /admin/api-keys: Deepgram (speech-to-text, so the AI can hear the caller), an LLM (OpenAI or Gemini, to think), and ElevenLabs (voice, to speak). If the Deepgram key is missing the assistant cannot hear callers, so it declines the call instead of answering. Leave the BYOK fields blank unless this assistant needs its own voice/quota.') }}
                </div>
            </aside>

            <section class="space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div class="min-w-0">
                        <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-ink-500 mb-2">
                            {{ __('Workspace') }}</div>
                        <h1 class="font-serif font-normal tracking-tight text-[32px] sm:text-[38px] lg:text-[44px] leading-none">{{ __('AI Call') }}
                            <span class="italic text-wa-deep">{{ __('Assistants') }}</span></h1>
                        <p class="text-[13px] text-ink-600 mt-2">
                            {{ __('Voice agents that answer phone calls — configure once, log every call.') }}</p>
                    </div>
                    <div class="flex items-center flex-wrap gap-2">
                        <a href="{{ url('/call-logs') }}"
                            class="px-4 py-2 border border-paper-200 rounded-full bg-paper-0 hover:bg-paper-50 text-[12px] font-medium flex items-center gap-2">
                            <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                stroke-width="1.6">
                                <circle cx="8" cy="8" r="5.5" />
                                <path d="M8 5v3l2 2" />
                            </svg>
                            Call logs
                        </a>
                        <a href="{{ url('/ai-assistants/create') }}"
                            class="px-4 py-2 rounded-full bg-wa-deep text-paper-0 text-[12px] font-semibold hover:bg-wa-teal flex items-center gap-2">
                            <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <path d="M8 3v10M3 8h10" />
                            </svg>
                            New assistant
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="bg-paper-0 border border-paper-200 rounded-[14px] p-4 shadow-card">
                        <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Total') }}
                        </div>
                        <div class="mt-2 font-serif text-[30px] leading-none">{{ $counts['all'] }}</div>
                    </div>
                    <div class="bg-paper-0 border border-paper-200 rounded-[14px] p-4 shadow-card">
                        <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Live') }}
                        </div>
                        <div class="mt-2 font-serif text-[30px] leading-none text-wa-deep">{{ $counts['live'] }}</div>
                    </div>
                    <div class="bg-paper-0 border border-paper-200 rounded-[14px] p-4 shadow-card">
                        <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Drafts') }}
                        </div>
                        <div class="mt-2 font-serif text-[30px] leading-none">{{ $counts['draft'] }}</div>
                    </div>
                    <div class="bg-paper-0 border border-paper-200 rounded-[14px] p-4 shadow-card">
                        <div class="font-mono text-[10px] uppercase tracking-[0.16em] text-ink-500">{{ __('Paused') }}
                        </div>
                        <div class="mt-2 font-serif text-[30px] leading-none">{{ $counts['paused'] }}</div>
                    </div>
                </div>

                <div class="bg-paper-0 border border-paper-200 rounded-[14px] shadow-card overflow-hidden">
                    <div class="px-4 py-3 border-b border-paper-200 flex items-center justify-between gap-4 flex-wrap">
                        <div class="flex items-center gap-1 bg-paper-50 rounded-full p-1" id="aica-status-tabs">
                            <button type="button" data-status-filter="all"
                                class="status-tab px-3 py-1.5 rounded-full text-[12px] font-semibold bg-wa-deep text-paper-0">{{ __('All') }}
                                <span class="ml-1 font-mono text-[10px] opacity-80" id="stat-tab-all">{{ $counts['all'] }}</span></button>
                            <button type="button" data-status-filter="live"
                                class="status-tab px-3 py-1.5 rounded-full text-[12px] font-semibold text-ink-600 hover:bg-paper-100">{{ __('Live') }}
                                <span class="ml-1 font-mono text-[10px] opacity-80" id="stat-tab-live">{{ $counts['live'] }}</span></button>
                            <button type="button" data-status-filter="paused"
                                class="status-tab px-3 py-1.5 rounded-full text-[12px] font-semibold text-ink-600 hover:bg-paper-100">{{ __('Paused') }}
                                <span class="ml-1 font-mono text-[10px] opacity-80" id="stat-tab-paused">{{ $counts['paused'] }}</span></button>
                            <button type="button" data-status-filter="draft"
                                class="status-tab px-3 py-1.5 rounded-full text-[12px] font-semibold text-ink-600 hover:bg-paper-100">{{ __('Draft') }}
                                <span class="ml-1 font-mono text-[10px] opacity-80" id="stat-tab-draft">{{ $counts['draft'] }}</span></button>
                        </div>
                        <div class="flex items-center gap-2 w-full sm:w-auto">
                            <div class="relative w-full sm:w-auto">
                                <svg viewBox="0 0 16 16"
                                    class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-ink-500"
                                    fill="none" stroke="currentColor" stroke-width="1.5">
                                    <circle cx="7" cy="7" r="5" />
                                    <path d="m11 11 3 3" />
                                </svg>
                                <input id="aica-search" type="search" placeholder="{{ __('Search by assistant name or slug…') }}"
                                    class="hairline border border-paper-200 rounded-lg pl-9 pr-3 py-2 text-[12.5px] bg-white w-full sm:w-72 focus:outline-none focus:border-wa-deep focus:ring-4 focus:ring-wa-deep/10">
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse min-w-[780px]">
                            <thead>
                                <tr class="border-b border-paper-200 bg-paper-50 font-mono text-[10px] uppercase tracking-[0.14em] text-ink-500">
                                    <th class="px-5 py-3 font-semibold">{{ __('Assistant') }}</th>
                                    <th class="px-4 py-3 font-semibold">{{ __('Model & Voice') }}</th>
                                    <th class="px-4 py-3 font-semibold text-center">{{ __('Tools') }}</th>
                                    <th class="px-4 py-3 font-semibold text-center">{{ __('Calls 24h') }}</th>
                                    <th class="px-5 py-3 font-semibold text-right">{{ __('Status & Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-paper-200" id="aica-list">
                                @forelse ($assistants as $a)
                                    @php
                                        $isLive = ($a->status === 'live');
                                        $isPaused = ($a->status === 'paused');
                                        $badgeBg = $isLive ? 'bg-wa-mint text-wa-deep' : ($isPaused ? 'bg-accent-amber/15 text-[#7B5A14]' : 'bg-paper-100 text-ink-500');
                                        $badgeDot = $isLive ? 'bg-wa-green' : ($isPaused ? 'bg-accent-amber' : 'bg-paper-300');
                                    @endphp
                                    <tr class="aica-row hover:bg-paper-50/70 transition-colors"
                                        data-search-haystack="{{ Str::lower($a->name . ' ' . $a->slug) }}"
                                        data-status="{{ $a->status }}">
                                        
                                        {{-- Assistant Name & Slug --}}
                                        <td class="px-5 py-3.5">
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-8 h-8 rounded-lg bg-[#F3E9FF] text-[#5B3D8A] flex items-center justify-center shrink-0">
                                                    <svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6">
                                                        <path d="M8 1a3 3 0 0 0-3 3v4a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z" />
                                                        <path d="M3 8a5 5 0 0 0 10 0M8 13v2" />
                                                    </svg>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <a href="{{ route('user.ai-assistants.edit', $a->id) }}"
                                                            class="font-semibold text-[13.5px] leading-tight text-ink-900 hover:text-wa-deep transition-colors truncate">
                                                            {{ $a->name }}
                                                        </a>
                                                        <span data-status-badge="{{ $a->id }}"
                                                            class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded font-mono text-[9px] uppercase tracking-[0.14em] {{ $badgeBg }}">
                                                            <span class="w-1.5 h-1.5 rounded-full {{ $badgeDot }}"></span>
                                                            <span class="aica-status-label">{{ $a->status }}</span>
                                                        </span>
                                                    </div>
                                                    <div class="font-mono text-[10.5px] text-ink-500 mt-0.5 truncate">/{{ $a->slug }}</div>
                                                </div>
                                            </div>
                                        </td>

                                        {{-- Model & Voice --}}
                                        <td class="px-4 py-3.5">
                                            <div class="font-mono text-[11.5px] text-ink-900 font-medium leading-tight">{{ $a->ai_model }}</div>
                                            <div class="font-mono text-[10.5px] text-ink-500 mt-0.5 leading-tight truncate">
                                                {{ $a->voice_provider }}{{ $a->voice_id ? ' · ' . Str::limit($a->voice_id, 16) : '' }}
                                            </div>
                                        </td>

                                        {{-- Tools --}}
                                        <td class="px-4 py-3.5 text-center">
                                            <span class="inline-flex items-center justify-center font-mono text-[11px] px-2 py-0.5 rounded-full {{ $a->tools_count > 0 ? 'bg-paper-100 text-ink-800 font-medium' : 'text-ink-400' }}">
                                                {{ $a->tools_count }}
                                            </span>
                                        </td>

                                        {{-- Calls 24h --}}
                                        <td class="px-4 py-3.5 text-center">
                                            <span class="font-mono text-[11.5px] text-ink-700">
                                                {{ \App\Models\AiCallLog::where('assistant_id', $a->id)->where('started_at', '>=', now()->subDay())->count() }}
                                            </span>
                                        </td>

                                        {{-- Status Toggle & Actions --}}
                                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-2 justify-end">
                                                {{-- On / Off Switch --}}
                                                <label class="relative inline-flex items-center cursor-pointer shrink-0"
                                                    title="{{ $a->status === 'live' ? __('Live (click to pause)') : __('Click to toggle live / paused') }}">
                                                    <span class="relative inline-block w-[36px] h-5 shrink-0">
                                                        <input type="checkbox"
                                                            class="peer opacity-0 w-0 h-0 aica-status-toggle"
                                                            data-id="{{ $a->id }}"
                                                            data-name="{{ $a->name }}"
                                                            {{ $a->status === 'live' ? 'checked' : '' }}>
                                                        <span
                                                            class="absolute cursor-pointer inset-0 bg-paper-200 rounded-full transition-colors before:content-[''] before:absolute before:h-4 before:w-4 before:left-0.5 before:bottom-0.5 before:bg-paper-0 before:rounded-full before:transition-transform peer-checked:bg-wa-deep peer-checked:before:translate-x-[16px]"></span>
                                                    </span>
                                                </label>

                                                {{-- Edit Button --}}
                                                <a href="{{ route('user.ai-assistants.edit', $a->id) }}"
                                                    class="w-7 h-7 rounded-full hover:bg-wa-mint text-wa-deep inline-flex items-center justify-center transition-colors"
                                                    title="{{ __('Edit assistant') }}">
                                                    <x-act name="edit" class="w-3.5 h-3.5" />
                                                </a>

                                                {{-- Duplicate Button --}}
                                                <form action="{{ route('user.ai-assistants.duplicate', $a->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="submit"
                                                        class="w-7 h-7 rounded-full hover:bg-paper-100 text-ink-600 inline-flex items-center justify-center transition-colors"
                                                        title="{{ __('Duplicate assistant') }}">
                                                        <x-act name="copy" class="w-3.5 h-3.5" />
                                                    </button>
                                                </form>

                                                {{-- Delete Button --}}
                                                <form action="{{ route('user.ai-assistants.destroy', $a->id) }}" method="POST"
                                                    class="inline"
                                                    onsubmit="return confirm('{{ __('Delete this assistant? Active calls in progress will continue but new calls go unanswered.') }}');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit"
                                                        class="w-7 h-7 rounded-full hover:bg-accent-coral/15 text-accent-coral inline-flex items-center justify-center transition-colors"
                                                        title="{{ __('Delete assistant') }}">
                                                        <x-act name="delete" class="w-3.5 h-3.5" />
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-12 text-center">
                                            <span class="inline-flex w-12 h-12 rounded-2xl bg-[#F3E9FF] text-[#5B3D8A] items-center justify-center mb-3">
                                                <svg viewBox="0 0 16 16" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6">
                                                    <path d="M8 1a3 3 0 0 0-3 3v4a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z" />
                                                    <path d="M3 8a5 5 0 0 0 10 0M8 13v2" />
                                                </svg>
                                            </span>
                                            <div class="font-serif text-[18px] leading-tight mb-1">{{ __('No call assistants yet') }}</div>
                                            <p class="text-[12.5px] text-ink-500 max-w-[420px] mx-auto mb-4">
                                                {{ __('Configure your first voice AI. The 5-step wizard covers identity, intelligence, tools, voice, and recording in about 3 minutes.') }}
                                            </p>
                                            <a href="{{ url('/ai-assistants/create') }}"
                                                class="px-4 py-2 rounded-full bg-wa-deep text-paper-0 text-[12.5px] font-semibold hover:bg-wa-teal inline-flex items-center gap-2">
                                                <svg viewBox="0 0 16 16" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M8 3v10M3 8h10" />
                                                </svg>
                                                {{ __('Create assistant') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="px-4 py-3 border-t border-paper-200 flex items-center justify-between text-[12px] text-ink-500">
                        <div>{{ __('Showing') }} <span
                                class="font-mono text-ink-900">{{ $assistants->count() }}</span> of <span
                                class="font-mono text-ink-900">{{ $assistants->total() }}</span></div>
                        @if ($assistants->hasPages())
                            <div>{{ $assistants->links() }}</div>
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script>
        (function() {
            if (window.__aicaIndexScriptLoaded) return;
            window.__aicaIndexScriptLoaded = true;

            const getCsrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
            const showToast = (msg, tone = 'success') => {
                if (window.toast) return window.toast(msg, tone);
                console.log(`[Toast ${tone}] ${msg}`);
            };

            const BADGE_CONFIG = {
                live: {
                    container: ['bg-wa-mint', 'text-wa-deep'],
                    dot: 'bg-wa-green',
                    label: 'live',
                    title: @json(__('Live (click to pause)'))
                },
                paused: {
                    container: ['bg-accent-amber/15', 'text-[#7B5A14]'],
                    dot: 'bg-accent-amber',
                    label: 'paused',
                    title: @json(__('Paused (click to activate)'))
                },
                draft: {
                    container: ['bg-paper-100', 'text-ink-500'],
                    dot: 'bg-paper-300',
                    label: 'draft',
                    title: @json(__('Draft (click to activate)'))
                }
            };

            function updateBadge(id, status) {
                const badge = document.querySelector(`[data-status-badge="${id}"]`);
                if (!badge) return;
                const conf = BADGE_CONFIG[status] || BADGE_CONFIG.paused;
                const dot = badge.querySelector('.rounded-full');
                const label = badge.querySelector('.aica-status-label');

                badge.className = `inline-flex items-center gap-1 px-1.5 py-0.5 rounded font-mono text-[9px] uppercase tracking-[0.14em] ${conf.container.join(' ')}`;
                if (dot) {
                    dot.className = `w-1.5 h-1.5 rounded-full ${conf.dot}`;
                }
                if (label) {
                    label.textContent = conf.label;
                }
            }

            function updateCounts(counts) {
                if (!counts) {
                    const allRows = document.querySelectorAll('.aica-row');
                    let liveCount = 0, pausedCount = 0, draftCount = 0;
                    allRows.forEach(r => {
                        const st = r.dataset.status;
                        if (st === 'live') liveCount++;
                        else if (st === 'paused') pausedCount++;
                        else if (st === 'draft') draftCount++;
                    });
                    counts = { all: allRows.length, live: liveCount, paused: pausedCount, draft: draftCount };
                }

                ['all', 'live', 'paused', 'draft'].forEach(k => {
                    const el = document.getElementById(`stat-tab-${k}`);
                    if (el && typeof counts[k] !== 'undefined') {
                        el.textContent = counts[k];
                    }
                });
            }

            let currentFilter = 'all';
            function applyFilter() {
                const searchQ = (document.getElementById('aica-search')?.value || '').trim().toLowerCase();
                document.querySelectorAll('.aica-row').forEach(row => {
                    const status = row.dataset.status || 'draft';
                    const hay = (row.dataset.searchHaystack || '').toLowerCase();
                    const matchesSearch = !searchQ || hay.includes(searchQ);
                    const matchesStatus = (currentFilter === 'all') || (status === currentFilter);
                    row.classList.toggle('hidden', !(matchesSearch && matchesStatus));
                });
            }

            document.querySelectorAll('#aica-status-tabs .status-tab').forEach(tab => {
                tab.addEventListener('click', () => {
                    document.querySelectorAll('#aica-status-tabs .status-tab').forEach(t => {
                        t.classList.remove('bg-wa-deep', 'text-paper-0');
                        t.classList.add('text-ink-600', 'hover:bg-paper-100');
                    });
                    tab.classList.add('bg-wa-deep', 'text-paper-0');
                    tab.classList.remove('text-ink-600', 'hover:bg-paper-100');
                    currentFilter = tab.dataset.statusFilter || 'all';
                    applyFilter();
                });
            });

            document.querySelectorAll('.aica-status-toggle').forEach(chk => {
                chk.addEventListener('change', async function() {
                    const id = this.dataset.id;
                    const name = this.dataset.name || 'Assistant';
                    const targetLive = this.checked;
                    const prevChecked = !targetLive;
                    this.disabled = true;

                    try {
                        const res = await fetch(`{{ url('/ai-assistants') }}/${id}/toggle`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': getCsrf(),
                            },
                        });
                        const data = await res.json();
                        if (!res.ok || !data.ok) {
                            throw new Error(data.message || 'Server error ' + res.status);
                        }

                        const newStatus = data.status || (targetLive ? 'live' : 'paused');
                        this.checked = (newStatus === 'live');

                        const row = this.closest('.aica-row');
                        if (row) {
                            row.dataset.status = newStatus;
                        }

                        const labelParent = this.closest('label');
                        if (labelParent) {
                            labelParent.title = BADGE_CONFIG[newStatus]?.title || '';
                        }

                        updateBadge(id, newStatus);
                        if (data.counts) updateCounts(data.counts);
                        else updateCounts();
                        applyFilter();

                        showToast(data.message || (newStatus === 'live' ? `"${name}" is now live.` : `"${name}" paused.`), 'success');
                    } catch (err) {
                        this.checked = prevChecked;
                        showToast(err.message || 'Failed to update assistant status.', 'error');
                    } finally {
                        this.disabled = false;
                    }
                });
            });

            const search = document.getElementById('aica-search');
            if (search) {
                search.addEventListener('input', applyFilter);
            }
        })();
    </script>

</x-layouts.user>
