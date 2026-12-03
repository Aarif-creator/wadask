/**
 * Admin → Email campaigns, compose page.
 *
 * Two behaviours:
 *   1. Template picker — clicking a starter fills the subject + body and records
 *      which template_key was used.
 *   2. Live recipient count — re-counts matching registered users whenever the
 *      audience segment or date range changes (POST to the count endpoint), so
 *      the admin knows how many people a send will reach before confirming.
 */
export default function init() {
  const form = document.getElementById('email-campaign-form');
  if (!form) return;

  const subject = document.getElementById('subject');
  const body = document.getElementById('body_html');
  const templateKey = document.getElementById('template_key');
  const templates = window.__EMAIL_TEMPLATES__ || {};

  // --- 1. Template picker ---------------------------------------------------
  const picker = document.getElementById('template-picker');
  if (picker) {
    picker.addEventListener('click', (e) => {
      const btn = e.target.closest('.tpl-btn');
      if (!btn) return;
      const key = btn.dataset.template;
      const tpl = templates[key];
      if (!tpl) return;

      // Only overwrite non-empty starter fields; never silently wipe the admin's
      // own text with a blank "general" template.
      if (tpl.subject) subject.value = tpl.subject;
      if (tpl.body) body.value = tpl.body;
      if (templateKey) templateKey.value = key;

      picker.querySelectorAll('.tpl-btn').forEach((b) => {
        const on = b === btn;
        b.classList.toggle('border-wa-deep', on);
        b.classList.toggle('bg-wa-mint', on);
        b.classList.toggle('text-wa-deep', on);
        b.classList.toggle('border-paper-200', !on);
        b.classList.toggle('bg-paper-0', !on);
        b.classList.toggle('text-ink-700', !on);
      });
    });
  }

  // --- 1b. Insert a merge field at the cursor in the body ------------------
  const mergeFields = document.getElementById('merge-fields');
  if (mergeFields && body) {
    mergeFields.addEventListener('click', (e) => {
      const btn = e.target.closest('.mf-btn');
      if (!btn) return;
      const token = btn.dataset.token || '';
      const start = body.selectionStart ?? body.value.length;
      const end = body.selectionEnd ?? body.value.length;
      body.value = body.value.slice(0, start) + token + body.value.slice(end);
      // Put the cursor right after the inserted token and keep focus.
      const pos = start + token.length;
      body.focus();
      try { body.setSelectionRange(pos, pos); } catch (_) {}
    });
  }

  // --- 2. Live recipient count ---------------------------------------------
  const countEl = document.getElementById('recipient-count');
  const spinner = document.getElementById('recipient-count-spinner');
  const segment = document.getElementById('segment');
  const from = document.getElementById('registered_from');
  const to = document.getElementById('registered_to');
  const url = form.dataset.countUrl;
  const token = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

  let timer = null;
  const refreshCount = () => {
    if (!url || !countEl) return;
    if (spinner) spinner.hidden = false;
    const payload = new URLSearchParams();
    payload.set('segment', segment ? segment.value : 'all');
    if (from && from.value) payload.set('registered_from', from.value);
    if (to && to.value) payload.set('registered_to', to.value);

    fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-CSRF-TOKEN': token,
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
      body: payload.toString(),
    })
      .then((r) => (r.ok ? r.json() : null))
      .then((j) => {
        if (j && typeof j.count === 'number') {
          countEl.textContent = j.count.toLocaleString();
        }
      })
      .catch(() => {})
      .finally(() => { if (spinner) spinner.hidden = true; });
  };

  const schedule = () => { clearTimeout(timer); timer = setTimeout(refreshCount, 250); };
  [segment, from, to].forEach((el) => {
    if (el) el.addEventListener('change', schedule);
  });
}
