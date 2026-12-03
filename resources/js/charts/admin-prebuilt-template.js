/**
 * Admin → Pre-built template builder.
 *
 * Mirrors the user WhatsApp template builder's behaviour (type switch, body
 * markdown toolbar + variable insert + char counter, media sample preview,
 * add/remove buttons, and a live WhatsApp preview) — trimmed to what an admin
 * BLUEPRINT supports: WABA only, standard/media, buttons quick_reply/url/phone.
 * No channel/Meta/catalog/carousel code.
 */
export default function init() {
  const $ = (id) => document.getElementById(id);
  const form = $('apt-form');
  if (!form) return;

  const typeInput = $('apt-type');
  const headerText = $('apt-header-text');
  const headerMedia = $('apt-header-media');
  const typePill = $('apt-type-pill');
  const headerIn = $('apt-header');
  const bodyIn = $('apt-body');
  const footerIn = $('apt-footer');
  const attachSel = $('apt-attach');
  const fileIn = $('apt-file');
  const fileTile = $('apt-file-tile');
  const fileTitle = $('apt-file-title');
  const fileIcon = $('apt-file-icon');
  const langSel = $('apt-language');
  const langPill = $('apt-lang-pill');
  const charCount = $('apt-char-count');

  // Preview nodes
  const ppHeader = $('apt-pp-header');
  const ppBody = $('apt-pp-body');
  const ppFooter = $('apt-pp-footer');
  const ppAttach = $('apt-pp-attach');
  const ppAttachImg = $('apt-pp-attach-img');
  const ppAttachLabel = $('apt-pp-attach-label');
  const ppBtns = $('apt-pp-btns');

  const esc = (s) => (s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  // WhatsApp-ish markdown + variable highlight, on already-escaped text.
  function fmtPreview(s) {
    let h = esc(s);
    h = h.replace(/```([\s\S]+?)```/g, '<code style="font-family:monospace;background:#f0f0f0;border-radius:3px;padding:0 2px">$1</code>');
    h = h.replace(/(^|\s)\*(\S[^*]*?)\*(?=\s|$)/g, '$1<b>$2</b>');
    h = h.replace(/(^|\s)_(\S[^_]*?)_(?=\s|$)/g, '$1<i>$2</i>');
    h = h.replace(/(^|\s)~(\S[^~]*?)~(?=\s|$)/g, '$1<s>$2</s>');
    h = h.replace(/(\{\{\s*[^}]+\}\})/g, '<span style="background:#DCF8C6;color:#075E54;border-radius:3px;padding:0 2px">$1</span>');
    return h.replace(/\n/g, '<br>');
  }

  // ---- Type switch ---------------------------------------------------------
  function setType(t) {
    const isMedia = t === 'media';
    typeInput.value = isMedia ? 'media' : 'standard';
    if (headerText) headerText.classList.toggle('hidden', isMedia);
    if (headerMedia) headerMedia.classList.toggle('hidden', !isMedia);
    if (typePill) typePill.textContent = isMedia ? 'Media' : 'Standard';
    document.querySelectorAll('#apt-type-seg .seg-btn').forEach((b) => {
      b.classList.toggle('active', b.dataset.type === typeInput.value);
    });
    render();
  }
  document.querySelectorAll('#apt-type-seg .seg-btn').forEach((b) => {
    b.addEventListener('click', () => setType(b.dataset.type));
  });

  // ---- Body: markdown toolbar, variable insert, counter --------------------
  function wrap(before, after) {
    if (!bodyIn) return;
    bodyIn.focus();
    const s = bodyIn.selectionStart, e = bodyIn.selectionEnd, v = bodyIn.value;
    const sel = v.slice(s, e) || 'text';
    bodyIn.value = v.slice(0, s) + before + sel + after + v.slice(e);
    const caret = s + before.length + sel.length + after.length;
    bodyIn.setSelectionRange(caret, caret);
    bodyIn.dispatchEvent(new Event('input', { bubbles: true }));
  }
  const FMT = { bold: ['*', '*'], italic: ['_', '_'], strike: ['~', '~'], code: ['```', '```'] };
  document.querySelectorAll('.ed-tb [data-fmt]').forEach((btn) => {
    btn.addEventListener('click', () => { const f = FMT[btn.dataset.fmt]; if (f) wrap(f[0], f[1]); });
  });
  const varPill = $('apt-var-pill');
  if (varPill) varPill.addEventListener('click', () => {
    if (!bodyIn) return;
    // Next positional placeholder = (highest existing {{n}}) + 1.
    let max = 0;
    (bodyIn.value.match(/\{\{\s*(\d+)\s*\}\}/g) || []).forEach((m) => {
      const n = parseInt(m.replace(/\D/g, ''), 10); if (n > max) max = n;
    });
    const token = '{{' + (max + 1) + '}}';
    bodyIn.focus();
    const s = bodyIn.selectionStart, e = bodyIn.selectionEnd, v = bodyIn.value;
    bodyIn.value = v.slice(0, s) + token + v.slice(e);
    const caret = s + token.length;
    bodyIn.setSelectionRange(caret, caret);
    bodyIn.dispatchEvent(new Event('input', { bubbles: true }));
  });

  // ---- Media sample file ---------------------------------------------------
  if (fileTile && fileIn) {
    fileTile.addEventListener('click', () => fileIn.click());
    fileIn.addEventListener('change', () => {
      const f = fileIn.files && fileIn.files[0];
      if (fileTitle) fileTitle.textContent = f ? f.name : 'Choose sample file';
      if (fileTile) fileTile.classList.toggle('border-solid', !!f);
      if (fileIcon) {
        if (f && f.type.indexOf('image') === 0) {
          fileIcon.innerHTML = '<img src="' + URL.createObjectURL(f) + '" class="w-full h-full object-cover" alt="">';
        } else {
          fileIcon.innerHTML = '<svg viewBox="0 0 16 16" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 1h6l3 3v10a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h2"/><path d="M11 1v3h3"/></svg>';
        }
      }
      render();
    });
  }
  if (attachSel) attachSel.addEventListener('change', render);

  // ---- Buttons -------------------------------------------------------------
  const BTN_MAX = 10;
  const btnList = $('apt-btn-list');
  const btnTpl = $('apt-btn-template');
  let nextIdx = 0;
  // Seed nextIdx above the highest server-rendered index.
  document.querySelectorAll('#apt-btn-list [data-btn-type]').forEach((sel) => {
    const m = (sel.getAttribute('name') || '').match(/buttons\[(\d+)\]/);
    if (m) nextIdx = Math.max(nextIdx, parseInt(m[1], 10) + 1);
  });

  function toggleValue(row) {
    const type = row.querySelector('[data-btn-type]');
    const val = row.querySelector('[data-btn-value]');
    if (!type || !val) return;
    const show = type.value === 'url' || type.value === 'phone_number';
    val.classList.toggle('invisible', !show);
    val.placeholder = type.value === 'phone_number' ? 'e.g. +15551234567' : 'https://...';
  }
  function wireRow(row) {
    row.querySelectorAll('[data-btn-type]').forEach((s) => s.addEventListener('change', () => { toggleValue(row); render(); }));
    row.querySelectorAll('input, select').forEach((i) => i.addEventListener('input', render));
    const rm = row.querySelector('[data-btn-remove]');
    if (rm) rm.addEventListener('click', () => {
      if (document.querySelectorAll('#apt-btn-list [data-row]').length > 1) row.remove();
      else { row.querySelectorAll('input').forEach((i) => (i.value = '')); const t = row.querySelector('[data-btn-type]'); if (t) t.value = ''; toggleValue(row); }
      render();
    });
    toggleValue(row);
  }
  document.querySelectorAll('#apt-btn-list [data-row]').forEach(wireRow);

  const addBtn = $('apt-add-btn');
  if (addBtn && btnTpl && btnList) addBtn.addEventListener('click', () => {
    if (document.querySelectorAll('#apt-btn-list [data-row]').length >= BTN_MAX) return;
    const html = btnTpl.innerHTML.replace(/__IDX__/g, String(nextIdx++));
    const tmp = document.createElement('div');
    tmp.innerHTML = html.trim();
    const row = tmp.firstElementChild;
    btnList.appendChild(row);
    wireRow(row);
    render();
  });

  // ---- Live preview --------------------------------------------------------
  function render() {
    const isMedia = typeInput.value === 'media';
    // Header / media
    if (isMedia) {
      if (ppHeader) ppHeader.classList.add('hidden');
      if (ppAttach) {
        ppAttach.classList.remove('hidden');
        ppAttach.classList.add('flex');
        const kind = (attachSel && attachSel.value) || 'image';
        if (ppAttachLabel) ppAttachLabel.textContent = kind;
        const f = fileIn && fileIn.files && fileIn.files[0];
        let src = '';
        if (f && f.type.indexOf('image') === 0) src = URL.createObjectURL(f);
        else if (ppAttachImg && ppAttachImg.getAttribute('src') && kind === 'image') src = ppAttachImg.getAttribute('src');
        if (ppAttachImg) {
          if (src && kind === 'image') { ppAttachImg.src = src; ppAttachImg.classList.remove('hidden'); if (ppAttachLabel) ppAttachLabel.classList.add('hidden'); }
          else { ppAttachImg.classList.add('hidden'); if (ppAttachLabel) ppAttachLabel.classList.remove('hidden'); }
        }
      }
    } else {
      if (ppAttach) { ppAttach.classList.add('hidden'); ppAttach.classList.remove('flex'); }
      const h = headerIn ? headerIn.value.trim() : '';
      if (ppHeader) {
        if (h) { ppHeader.innerHTML = fmtPreview(h); ppHeader.classList.remove('hidden'); }
        else ppHeader.classList.add('hidden');
      }
    }
    // Body
    const body = bodyIn ? bodyIn.value : '';
    if (ppBody) {
      ppBody.innerHTML = body.trim() ? fmtPreview(body) : 'your message will appear here...';
      ppBody.classList.toggle('text-ink-400', !body.trim());
    }
    if (charCount && bodyIn) charCount.textContent = String(bodyIn.value.length);
    // Footer
    const ft = footerIn ? footerIn.value.trim() : '';
    if (ppFooter) { if (ft) { ppFooter.textContent = ft; ppFooter.classList.remove('hidden'); } else ppFooter.classList.add('hidden'); }
    // Buttons
    if (ppBtns) {
      ppBtns.innerHTML = '';
      let shown = 0;
      document.querySelectorAll('#apt-btn-list [data-row]').forEach((row) => {
        const type = row.querySelector('[data-btn-type]');
        const text = row.querySelector('[data-btn-text]');
        if (!type || !type.value || !text || !text.value.trim()) return;
        const icon = type.value === 'url' ? '🔗 ' : (type.value === 'phone_number' ? '📞 ' : '↩ ');
        const el = document.createElement('div');
        el.className = 'bg-paper-0 rounded-[6px] text-center text-[12px] font-medium py-1.5 shadow-[0_1px_1px_rgba(0,0,0,0.06)]';
        el.style.color = '#0088cc';
        el.innerHTML = icon + esc(text.value.trim());
        ppBtns.appendChild(el);
        shown++;
      });
      ppBtns.classList.toggle('hidden', shown === 0);
    }
  }

  // Live-update wiring
  [headerIn, bodyIn, footerIn].forEach((el) => { if (el) { el.addEventListener('input', render); el.addEventListener('change', render); } });
  if (langSel && langPill) langSel.addEventListener('change', () => { langPill.textContent = langSel.value; });

  setType(typeInput.value);
  render();
}
