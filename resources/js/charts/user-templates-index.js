/*
 * /templates page — AJAX glue.
 *
 * Same pattern as /meta-ads, /devices, /wa-campaigns,
 * /broadcasts: category tabs + status sidebar + sort dropdown +
 * live search push state into the URL via history.pushState
 * and fetch /templates?...&partial=1 for a JSON snippet:
 *
 *   { ok, cards, categoryCounts, statusCounts, totalCount, shown }
 *
 * Per-card delete uses fetch + global toaster.
 */

const $ = (id) => document.getElementById(id);

function getCsrf() {
    return document.querySelector('meta[name=csrf-token]')?.content || '';
}

function debounce(fn, ms) {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
}

function readState() {
    const el = document.querySelector('[data-tpl-state]');
    return {
        category: el?.dataset.tplCategory || 'all',
        status:   el?.dataset.tplStatus   || 'all',
        channel:  el?.dataset.tplChannel  || 'all',
        q:        el?.dataset.tplSearch   || '',
        sort:     el?.dataset.tplSort     || 'newest',
        page:     el?.dataset.tplPage     || '1',
    };
}

function writeState(s) {
    const el = document.querySelector('[data-tpl-state]');
    if (!el) return;
    el.dataset.tplCategory = s.category;
    el.dataset.tplStatus   = s.status;
    el.dataset.tplChannel  = s.channel;
    el.dataset.tplSearch   = s.q;
    el.dataset.tplSort     = s.sort;
    el.dataset.tplPage     = s.page || '1';
}

function paintActive(state) {
    document.querySelectorAll('[data-tpl-filter]').forEach((el) => {
        const k = el.dataset.tplFilter;
        // A <select> filter (status) has no data-tpl-value — its options do.
        // Just reflect the current state as the chosen option; none of the pill
        // class toggling below applies to it.
        if (el.tagName === 'SELECT') {
            if (el.value !== state[k]) el.value = state[k] || 'all';
            return;
        }
        const v = el.dataset.tplValue;
        const active = state[k] === v;
        if (k === 'category') {
            el.classList.toggle('text-wa-deep',     active);
            el.classList.toggle('font-semibold',    active);
            el.classList.toggle('border-wa-deep',   active);
            el.classList.toggle('text-ink-600',     !active);
            el.classList.toggle('border-transparent', !active);
        } else if (k === 'status') {
            el.classList.toggle('bg-wa-deep',     active);
            el.classList.toggle('text-paper-0',   active);
            el.classList.toggle('font-semibold',  active);
            el.classList.toggle('text-ink-700',   !active);
            el.classList.toggle('hover:bg-paper-50', !active);
        } else if (k === 'channel') {
            // Channel pills carry their own colour when active (WhatsApp = green,
            // Instagram = pink). Repaint the whole class list since the partial
            // reload doesn't re-render the tab strip.
            const base = 'tpl-ch inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border text-[12.5px] font-medium transition';
            const activeCls = {
                all:       'border-ink-900 text-ink-900 bg-paper-0',
                whatsapp:  'border-wa-deep text-wa-deep bg-wa-mint',
                instagram: 'border-[#E1306C] text-[#C13584] bg-[#FDF2F8]',
            }[v] || 'border-ink-900 text-ink-900 bg-paper-0';
            const inactive = 'border-paper-200 text-ink-600 bg-paper-0 hover:border-ink-300';
            el.className = base + ' ' + (active ? activeCls : inactive);
        }
    });
    const sort = $('tpl-sort');
    if (sort) sort.value = state.sort;
    const search = $('tpl-search');
    if (search && document.activeElement !== search) search.value = state.q || '';
}

function applyCounts(catCounts, statusCounts, channelCounts) {
    Object.entries(catCounts || {}).forEach(([k, v]) => {
        const el = document.querySelector(`[data-tpl-cat-count="${k}"]`);
        if (el) el.textContent = Number(v).toLocaleString();
    });
    Object.entries(statusCounts || {}).forEach(([k, v]) => {
        const el = document.querySelector(`[data-tpl-status-count="${k}"]`);
        if (el) el.textContent = Number(v).toLocaleString();
        // Status dropdown: the count lives in the option label, e.g. "Approved (17)".
        const opt = document.querySelector(`[data-tpl-status-option="${k}"]`);
        if (opt) {
            const label = opt.dataset.tplLabel || opt.textContent;
            opt.textContent = k === 'all' ? label : `${label} (${Number(v).toLocaleString()})`;
        }
    });
    Object.entries(channelCounts || {}).forEach(([k, v]) => {
        const el = document.querySelector(`[data-tpl-ch-count="${k}"]`);
        if (el) el.textContent = Number(v).toLocaleString();
    });
}

async function fetchPartial(state, { silent = false } = {}) {
    const params = new URLSearchParams();
    if (state.category !== 'all')              params.append('category', state.category);
    if (state.status   !== 'all')              params.append('status',   state.status);
    if (state.channel  !== 'all')              params.append('channel',  state.channel);
    if (state.q)                               params.append('q',        state.q);
    if (state.sort && state.sort !== 'newest') params.append('sort',     state.sort);
    if (Number(state.page || 1) > 1)           params.append('page',     state.page);
    const visible = '/templates' + (params.toString() ? '?' + params.toString() : '');
    history.pushState({}, '', visible);

    params.append('partial', '1');
    const grid = $('tpl-grid');
    if (grid) grid.classList.add('opacity-60');
    try {
        const res = await fetch('/templates?' + params.toString(), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (grid) grid.innerHTML = data.cards;
        applyCounts(data.categoryCounts, data.statusCounts, data.channelCounts);
        const totalCount = Number(data.total ?? 0);
        $('tpl-results-footer')?.classList.toggle('hidden', totalCount <= 0);
        const shown = document.querySelector('[data-tpl-shown]');
        if (shown) shown.textContent = data.shown;
        const total = document.querySelector('[data-tpl-total]');
        if (total) total.textContent = totalCount.toLocaleString();
        const pager = $('tpl-pagination');
        if (pager) pager.innerHTML = data.pagination || '';
        if (data.page) {
            state.page = String(data.page);
            writeState(state);
        }
        wireRowActions();
        wirePagination();
        if (!silent) window.WaToaster?.info?.('Refreshed', { duration: 1200 });
    } catch (e) {
        window.WaToaster?.error?.('Could not refresh: ' + e.message);
    } finally {
        if (grid) grid.classList.remove('opacity-60');
    }
}

const debouncedFetch = debounce((s) => fetchPartial(s, { silent: true }), 220);

function deleteTemplate(id, name) {
    const run = async () => {
        try {
            const res = await fetch(`/templates/${id}`, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrf() },
            });
            const body = await res.json().catch(() => null);
            if (!res.ok) throw new Error((body && body.message) ? body.message : ('HTTP ' + res.status));
            await fetchPartial(readState(), { silent: true });
            window.WaToaster?.success?.('Template deleted');
        } catch (e) {
            window.WaToaster?.error?.('Delete failed: ' + e.message);
        }
    };
    const message = `Delete "${name}"? This can't be undone.`;
    if (typeof window.confirmDialog === 'function') {
        window.confirmDialog({
            title: 'Delete template?',
            message,
            confirmText: 'Delete',
            cancelText:  'Cancel',
            tone:        'danger',
            onConfirm:   run,
        });
    } else if (window.confirm(message)) {
        run();
    }
}

function wireRowActions() {
    document.querySelectorAll('[data-template-delete]').forEach((b) => {
        if (b.__wired) return;
        b.__wired = true;
        b.addEventListener('click', () => deleteTemplate(b.dataset.templateDelete, b.dataset.name || ''));
    });
}

function wirePagination() {
    document.querySelectorAll('a[data-tpl-page]').forEach((link) => {
        if (link.__wired) return;
        link.__wired = true;
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const state = readState();
            state.page = link.dataset.tplPage || '1';
            writeState(state);
            fetchPartial(state, { silent: true });
        });
    });
}

/**
 * Fire-and-forget WABA template status sweep.
 *
 * Runs on page load AND every time the tab returns to foreground.
 * The server-side endpoint is debounced (1 sweep / 10 min / workspace)
 * so opening this page on five tabs at once still results in a single
 * Meta GET batch. If the sweep updated anything, we silently refresh
 * the card grid so the user sees the new APPROVED / REJECTED pill.
 *
 * No console scheduler needed — this matches the team-inbox queue()
 * inline-escalation pattern.
 */
function wireStatusSweep() {
    const url = '/templates/sync-stale';

    const runSweep = async () => {
        try {
            const resp = await fetch(url, {
                method:  'POST',
                headers: {
                    'X-CSRF-TOKEN':     getCsrf(),
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept':           'application/json',
                },
            });
            if (!resp.ok) return;
            const j = await resp.json();
            if (j.ok && j.changed > 0) {
                // Silently refresh the visible cards to reflect new statuses.
                fetchPartial(readState(), { silent: true });
            }
        } catch (_) { /* network blip — ignore */ }
    };

    // Fire on initial load — non-blocking.
    runSweep();

    // Re-sweep when the tab returns to foreground after being hidden.
    // Cheap thanks to the server-side debounce; helps users who leave
    // the page open and return after a coffee break.
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') runSweep();
    });
}

// Pre-built templates modal — open/close, category + search filter, card
// selection with a live WhatsApp preview, and submit.
function wirePrebuilt() {
    const modal = document.getElementById('prebuilt-modal');
    if (!modal) return;

    const open  = () => { modal.classList.remove('hidden'); modal.classList.add('flex'); };
    const close = () => { modal.classList.add('hidden');    modal.classList.remove('flex'); };

    document.querySelectorAll('[data-prebuilt-open]').forEach((b) => b.addEventListener('click', open));
    modal.querySelectorAll('[data-prebuilt-close]').forEach((b) => b.addEventListener('click', close));
    modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) close(); });

    const cards   = Array.from(modal.querySelectorAll('.prebuilt-card'));
    const search  = modal.querySelector('#prebuilt-search');
    const empty   = modal.querySelector('#prebuilt-empty');
    let activeCat = 'all';

    const apply = () => {
        const q = (search && search.value || '').trim().toLowerCase();
        let shown = 0;
        cards.forEach((card) => {
            const catOk = activeCat === 'all' || card.dataset.category === activeCat;
            const qOk   = q === '' || (card.dataset.search || '').includes(q);
            const vis   = catOk && qOk;
            card.classList.toggle('hidden', !vis);
            if (vis) shown++;
        });
        if (empty) empty.classList.toggle('hidden', shown !== 0);
    };

    modal.querySelectorAll('.prebuilt-cat').forEach((btn) => {
        btn.addEventListener('click', () => {
            activeCat = btn.dataset.prebuiltCat || 'all';
            modal.querySelectorAll('.prebuilt-cat').forEach((b) => {
                const on = b === btn;
                b.classList.toggle('bg-wa-deep', on);
                b.classList.toggle('text-white', on);
                b.classList.toggle('font-semibold', on);
                b.classList.toggle('border-wa-deep', on);
                b.classList.toggle('border-paper-200', !on);
                b.classList.toggle('text-ink-700', !on);
            });
            apply();
        });
    });
    if (search) search.addEventListener('input', debounce(apply, 120));

    // ── Selection + live preview ──────────────────────────────────────
    const pvEmpty = modal.querySelector('#prebuilt-preview-empty');
    const pvWrap  = modal.querySelector('#prebuilt-preview');
    const pvMedia = modal.querySelector('#pv-media');
    const pvImg   = modal.querySelector('#pv-media-img');
    const pvPh    = modal.querySelector('#pv-media-ph');
    const pvLabel = modal.querySelector('#pv-media-label');
    const pvHead  = modal.querySelector('#pv-header');
    const pvBody  = modal.querySelector('#pv-body');
    const pvFoot  = modal.querySelector('#pv-footer');
    const pvBtns  = modal.querySelector('#pv-buttons');
    const bpIdIn  = modal.querySelector('#prebuilt-bp-id');

    const esc = (s) => (s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const hl  = (s) => esc(s).replace(/(\{\{\s*[^}]+\}\})/g, '<span style="background:#DCF8C6;color:#075E54;border-radius:3px;padding:0 2px">$1</span>');

    const renderPreview = (card) => {
        if (pvEmpty) pvEmpty.classList.add('hidden');
        if (pvWrap) pvWrap.classList.remove('hidden');
        const d = card.dataset;
        if (d.type === 'media') {
            pvMedia.classList.remove('hidden');
            pvLabel.textContent = d.attach || 'image';
            if (d.media) { pvImg.src = d.media; pvImg.classList.remove('hidden'); pvPh.classList.add('hidden'); }
            else { pvImg.classList.add('hidden'); pvPh.classList.remove('hidden'); }
            pvHead.classList.add('hidden');
        } else {
            pvMedia.classList.add('hidden');
            if (d.header) { pvHead.innerHTML = hl(d.header); pvHead.classList.remove('hidden'); } else pvHead.classList.add('hidden');
        }
        pvBody.innerHTML = hl(d.body || '');
        if (d.footer) { pvFoot.textContent = d.footer; pvFoot.classList.remove('hidden'); } else pvFoot.classList.add('hidden');
        pvBtns.innerHTML = '';
        let btns = [];
        try { btns = JSON.parse(d.buttons || '[]'); } catch (_) { btns = []; }
        btns.forEach((b) => {
            if (!b || !b.text) return;
            const icon = b.type === 'url' ? '\u{1F517} ' : (b.type === 'phone_number' ? '\u{1F4DE} ' : '');
            const el = document.createElement('div');
            el.className = 'bg-white rounded-lg text-center text-[12.5px] font-medium py-1.5 shadow-sm';
            el.style.color = '#0088cc';
            el.innerHTML = icon + esc(b.text);
            pvBtns.appendChild(el);
        });
    };

    // "Use this template" → open the create builder prefilled with the picked
    // blueprint (?from_prebuilt=…). The tenant edits + picks their number + submits
    // there — no direct submit from the modal.
    const useBtn  = modal.querySelector('#prebuilt-use');
    const hasWaba = useBtn && useBtn.dataset.hasWaba === '1';
    cards.forEach((card) => card.addEventListener('click', () => {
        cards.forEach((c) => c.classList.remove('border-wa-deep', 'ring-2', 'ring-wa-deep/20'));
        card.classList.add('border-wa-deep', 'ring-2', 'ring-wa-deep/20');
        if (bpIdIn) bpIdIn.value = card.dataset.bpId || '';
        if (useBtn && hasWaba) {
            const base = useBtn.dataset.createUrl || '';
            const sep  = base.indexOf('?') === -1 ? '?' : '&';
            useBtn.href = base + sep + 'from_prebuilt=' + encodeURIComponent(card.dataset.bpId || '');
            useBtn.classList.remove('pointer-events-none', 'opacity-40');
        }
        renderPreview(card);
    }));

    // ── Dropdown trigger (top-right) → menu of templates ──────────────
    const dd = document.querySelector('[data-prebuilt-dd]');
    if (dd) {
        const toggle = dd.querySelector('[data-prebuilt-dd-toggle]');
        const menu   = dd.querySelector('[data-prebuilt-dd-menu]');
        const closeDd = () => menu && menu.classList.add('hidden');
        if (toggle && menu) {
            toggle.addEventListener('click', (e) => { e.stopPropagation(); menu.classList.toggle('hidden'); });
            document.addEventListener('click', (e) => { if (!dd.contains(e.target)) closeDd(); });
        }
        // Clicking a template name → open the picker and preselect that card.
        dd.querySelectorAll('[data-prebuilt-item]').forEach((item) => {
            item.addEventListener('click', () => {
                closeDd();
                open();
                const id = item.getAttribute('data-prebuilt-item');
                const card = cards.find((c) => c.dataset.bpId === id);
                if (card) card.click();
            });
        });
    }
}

export default function init() {
    // Status is a <select>; every other filter is a pill button. Bind change
    // on the former, click on the latter — both feed the same state pipeline.
    document.querySelectorAll('select[data-tpl-filter]').forEach((sel) => {
        sel.addEventListener('change', () => {
            const state = readState();
            state[sel.dataset.tplFilter] = sel.value;
            state.page = '1';
            writeState(state);
            paintActive(state);
            fetchPartial(state, { silent: true });
        });
    });

    document.querySelectorAll('[data-tpl-filter]:not(select)').forEach((el) => {
        el.addEventListener('click', (e) => {
            e.preventDefault();
            const state = readState();
            state[el.dataset.tplFilter] = el.dataset.tplValue;
            state.page = '1';
            writeState(state);
            paintActive(state);
            fetchPartial(state, { silent: true });
            // close the More dropdown if a category was picked from inside it
            $('more-menu')?.classList.add('hidden');
        });
    });

    $('tpl-sort')?.addEventListener('change', (e) => {
        const state = readState();
        state.sort = e.target.value;
        state.page = '1';
        writeState(state);
        fetchPartial(state, { silent: true });
    });

    $('tpl-search')?.addEventListener('input', (e) => {
        const state = readState();
        state.q = e.target.value.trim();
        state.page = '1';
        writeState(state);
        debouncedFetch(state);
    });

    // "More" dropdown for the additional category tabs.
    const moreToggle = $('more-toggle');
    const moreMenu   = $('more-menu');
    moreToggle?.addEventListener('click', (e) => {
        e.stopPropagation();
        moreMenu?.classList.toggle('hidden');
    });
    document.addEventListener('click', (e) => {
        if (!e.target.closest('#more-menu') && !e.target.closest('#more-toggle')) {
            moreMenu?.classList.add('hidden');
        }
    });

    // "Template Messages" sidebar accordion — collapsed by default
    // (per the redesign request). Click toggles aria-expanded
    // and animates the sub-list via max-h/opacity so the page
    // doesn't show all sub-items the moment it loads.
    const tplToggle = $('tpl-msg-toggle');
    const tplSub    = $('tpl-msg-sub');
    const tplChev   = $('tpl-msg-chev');
    tplToggle?.addEventListener('click', () => {
        const open = tplToggle.getAttribute('aria-expanded') === 'true';
        const next = !open;
        tplToggle.setAttribute('aria-expanded', String(next));
        tplToggle.classList.toggle('bg-wa-deep',   next);
        tplToggle.classList.toggle('text-paper-0', next);
        tplToggle.classList.toggle('text-ink-700', !next);
        tplToggle.classList.toggle('hover:bg-paper-50', !next);
        if (tplSub) {
            tplSub.classList.toggle('max-h-0',     !next);
            tplSub.classList.toggle('opacity-0',   !next);
            tplSub.classList.toggle('max-h-[200px]', next);
            tplSub.classList.toggle('opacity-100',   next);
        }
        if (tplChev) tplChev.style.transform = next ? 'rotate(180deg)' : '';
    });

    wireRowActions();
    wirePagination();
    wireStatusSweep();
    wirePrebuilt();

    window.addEventListener('popstate', () => {
        const params = new URLSearchParams(window.location.search);
        const state = {
            category: params.get('category') || 'all',
            status:   params.get('status')   || 'all',
            q:        params.get('q')        || '',
            sort:     params.get('sort')     || 'newest',
            page:     params.get('page')     || '1',
        };
        writeState(state);
        paintActive(state);
        fetchPartial(state, { silent: true });
    });
}
