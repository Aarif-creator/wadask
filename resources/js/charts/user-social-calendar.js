/**
 * /social/calendar — interactive scheduler. Clicking a day "+" (or a day cell)
 * opens the right-side drawer pre-filled with that date; pick an account across
 * channels, compose caption + media, and Schedule (or Publish now). Submits to
 * /social/schedule via AJAX and reloads the grid on success. Mirrors the
 * Instaflow calendar drawer, generalized to Instagram / Facebook / TikTok.
 */
export default function init() {
    const csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    // New Post dropdown (toolbar).
    document.querySelectorAll('[data-newpost]').forEach((wrap) => {
        const btn = wrap.querySelector('button');
        const menu = wrap.querySelector('[data-newpost-menu]');
        if (btn && menu) btn.addEventListener('click', (e) => { e.stopPropagation(); menu.classList.toggle('hidden'); });
    });
    document.addEventListener('click', () => document.querySelectorAll('[data-newpost-menu]').forEach((m) => m.classList.add('hidden')));

    const drawer  = document.querySelector('[data-sched-drawer]');
    const overlay = document.querySelector('[data-sched-overlay]');
    if (!drawer) return;
    const form    = drawer.querySelector('[data-sched-form]');
    const dateEl  = drawer.querySelector('[data-sched-date]');
    const timeEl  = drawer.querySelector('[data-sched-time]');
    const nowEl   = drawer.querySelector('[data-sched-now]');
    const errEl   = drawer.querySelector('[data-sched-error]');
    const submit  = drawer.querySelector('[data-sched-submit]');

    const open = (date) => {
        if (date && dateEl) dateEl.value = date;
        drawer.classList.remove('hidden');
        overlay.classList.remove('hidden');
        if (errEl) errEl.classList.add('hidden');
    };
    let dirty = false; // some posts were created while the drawer stayed open
    const close = () => { drawer.classList.add('hidden'); overlay.classList.add('hidden'); if (dirty) window.location.reload(); };

    // Open triggers: the day "+" button, and the empty area of a day cell.
    document.querySelectorAll('[data-schedule-at]').forEach((b) => b.addEventListener('click', (e) => { e.stopPropagation(); open(b.dataset.scheduleAt); }));
    document.querySelectorAll('[data-day-cell]').forEach((cell) => cell.addEventListener('click', (e) => {
        if (e.target.closest('a') || e.target.closest('[data-schedule-at]')) return; // chips + the + button handle themselves
        open(cell.dataset.date);
    }));
    // "Post to several channels" (New Post menu) and ?compose=1 from All Posts.
    const today = () => new Date().toLocaleDateString('en-CA');
    document.querySelectorAll('[data-sched-open]').forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); open(today()); }));
    if (new URLSearchParams(window.location.search).get('compose') === '1') open(today());
    document.querySelectorAll('[data-sched-close]').forEach((b) => b.addEventListener('click', close));
    overlay.addEventListener('click', close);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });

    // Accounts are checkboxes: tick several to cross-post the same content.
    const boxes = Array.from(form.querySelectorAll('input[name="acct"]'));
    const countEl = drawer.querySelector('[data-sched-count]');
    const allBtn = drawer.querySelector('[data-sched-all]');
    const capEl = drawer.querySelector('[data-sched-caption]');
    const charsEl = drawer.querySelector('[data-sched-chars]');
    const LIMITS = { x: 280, threads: 500, instagram: 2200, tiktok: 2200, linkedin: 3000 };
    const NAMES = { x: 'X', threads: 'Threads', instagram: 'Instagram', tiktok: 'TikTok', linkedin: 'LinkedIn', facebook: 'Facebook' };
    const picked = () => boxes.filter((b) => b.checked);
    const refresh = () => {
        const sel = picked();
        if (countEl) countEl.textContent = sel.length ? `(${sel.length} selected)` : '';
        if (allBtn) allBtn.textContent = sel.length === boxes.length ? 'Clear' : 'Select all';
        if (!submit.disabled) submit.textContent = sel.length > 1 ? `Schedule to ${sel.length} accounts` : 'Schedule post';
        if (charsEl && capEl) {
            // Count against the tightest limit among the ticked channels.
            const len = capEl.value.length;
            const tight = [...new Set(sel.map((b) => b.dataset.channel))]
                .filter((c) => LIMITS[c]).sort((a, b) => LIMITS[a] - LIMITS[b])[0];
            charsEl.textContent = tight ? `${len} / ${LIMITS[tight]} (${NAMES[tight]})` : (len ? `${len}` : '');
            charsEl.classList.toggle('text-accent-coral', !!tight && len > LIMITS[tight]);
        }
    };
    boxes.forEach((b) => b.addEventListener('change', refresh));
    capEl?.addEventListener('input', refresh);
    allBtn?.addEventListener('click', () => {
        const on = picked().length !== boxes.length;
        boxes.forEach((b) => { b.checked = on; });
        refresh();
    });

    // Image preview.
    const prev = drawer.querySelector('[data-sched-preview]');
    const prevImg = drawer.querySelector('[data-sched-preview-img]');
    form.querySelector('input[name="media"]')?.addEventListener('change', (e) => {
        const f = e.target.files && e.target.files[0];
        if (f && prev && prevImg) { prevImg.src = URL.createObjectURL(f); prev.classList.remove('hidden'); }
    });
    // Publish-now disables the date/time.
    nowEl?.addEventListener('change', () => { const on = nowEl.checked; if (dateEl) dateEl.disabled = on; if (timeEl) timeEl.disabled = on; });

    // Submit.
    submit.addEventListener('click', async () => {
        const showErr = (m) => { if (errEl) { errEl.textContent = m; errEl.classList.remove('hidden'); } };
        const sel = picked();
        if (!sel.length) return showErr('Pick at least one account to post to.');
        if (!nowEl.checked && (!dateEl.value)) return showErr('Pick a date, or choose Publish now.');

        const fd = new FormData(form);
        fd.delete('acct'); fd.delete('channel'); fd.delete('account_id');
        sel.forEach((b) => fd.append('targets[]', `${b.dataset.channel}:${b.dataset.account}`));
        if (nowEl.checked) { fd.set('publish_now', '1'); }
        else { fd.set('scheduled_at', `${dateEl.value} ${timeEl.value || '10:00'}`); }

        submit.disabled = true; const lbl = submit.textContent; submit.textContent = 'Scheduling…';
        try {
            const r = await fetch('/social/schedule', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                body: fd, credentials: 'same-origin',
            });
            const data = await r.json().catch(() => ({}));
            if (r.ok && data.ok) {
                const n = data.scheduled || 1;
                const what = n > 1 ? `${n} posts` : 'Post';
                window.toast && window.toast(nowEl.checked ? `Publishing ${what.toLowerCase()}…` : `${what} scheduled for ${data.scheduled_at || ''}`, 'success');
                if (data.failed) {
                    // Some accounts were skipped: keep the drawer open, untick the
                    // ones that worked and say why the rest didn't.
                    dirty = true;
                    showErr(`Not posted to ${data.failed} account(s). ${data.failures || ''}`);
                    (data.results || []).forEach((res) => {
                        const b = res.ok && boxes.find((x) => `${x.dataset.channel}:${x.dataset.account}` === res.target);
                        if (b) b.checked = false;
                    });
                } else {
                    close();
                    setTimeout(() => window.location.reload(), 600);
                }
            } else {
                showErr(data.error || `Failed (HTTP ${r.status})`);
            }
        } catch (e) {
            showErr('Failed: ' + e.message);
        } finally {
            submit.disabled = false; submit.textContent = lbl; refresh();
        }
    });
}
