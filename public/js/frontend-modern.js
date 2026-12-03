/* Modern frontend theme interactions. Every block guards for its elements so
 * the file is safe on every page (home has the demos; inner pages use loader,
 * theme toggle, cursor, reveal, counters, FAQ, menu). */
(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const clamp = (v, a = 0, b = 1) => Math.min(Math.max(v, a), b);
  const root = document.documentElement;

  // ---- loader ----
  const loader = $('#loader');
  if (loader) {
    let pct = 0; const pctEl = $('#ldPct');
    const iv = setInterval(() => { pct = Math.min(100, pct + Math.random() * 18); if (pctEl) pctEl.textContent = Math.round(pct); if (pct >= 100) { clearInterval(iv); loader.classList.add('s1'); setTimeout(() => loader.classList.add('s2'), 250); setTimeout(() => loader.classList.add('s3'), 600); setTimeout(() => { loader.classList.add('out'); root.classList.add('ready'); }, 950); setTimeout(() => loader.remove(), 2000); } }, 140);
  } else { root.classList.add('ready'); }
  setTimeout(() => root.classList.add('ready'), 1600);

  // ---- theme toggle (persisted) ----
  try { const saved = localStorage.getItem('wsnp-theme'); if (saved) root.dataset.theme = saved; } catch (e) {}
  const themeBtn = $('#themeBtn');
  if (themeBtn) themeBtn.addEventListener('click', () => {
    const next = root.dataset.theme === 'light' ? 'dark' : 'light';
    root.dataset.theme = next;
    const A = window.WS_ACCENTS; if (A && window.TWEAKS) { const a = A[window.TWEAKS.accent] || A.green; root.style.setProperty('--accentx', next === 'light' ? a[2] : a[0]); }
    try { localStorage.setItem('wsnp-theme', next); } catch (e) {}
  });

  // ---- custom cursor + magnetic ----
  const cur = $('#cur');
  if (cur && matchMedia('(pointer:fine)').matches) {
    addEventListener('mousemove', e => { cur.style.left = e.clientX + 'px'; cur.style.top = e.clientY + 'px'; });
    $$('.mag, a, button').forEach(el => { el.addEventListener('mouseenter', () => cur.classList.add('big')); el.addEventListener('mouseleave', () => cur.classList.remove('big')); });
  }

  // ---- reveal + counters ----
  const rvs = $$('.rv'), cnts = $$('.cnt');
  const countUp = el => { const to = parseFloat(el.dataset.to), dec = +(el.dataset.dec || 0), t0 = Date.now(), D = 1800; const iv = setInterval(() => { const k = clamp((Date.now() - t0) / D), e = 1 - Math.pow(1 - k, 3); el.textContent = (to * e).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }); if (k >= 1) clearInterval(iv); }, 30); };
  const reveal = () => { const h = innerHeight * .9; rvs.forEach(el => { if (!el.classList.contains('in') && el.getBoundingClientRect().top < h) el.classList.add('in'); }); cnts.forEach(el => { if (!el.dataset.go && el.getBoundingClientRect().top < h) { el.dataset.go = 1; countUp(el); } }); };
  addEventListener('scroll', reveal, { passive: true }); addEventListener('resize', reveal); setInterval(reveal, 700); reveal();

  // ---- hero ticks ----
  const htks = $$('#hero .h-tk');
  if (htks.length) { let i = 0; const run = () => { htks.forEach(t => t.classList.remove('sent', 'read')); i = 0; const step = () => { if (i < htks.length) { htks[i].classList.add('sent'); setTimeout(() => htks[i].classList.add('read'), 500); i++; setTimeout(step, 650); } else setTimeout(run, 4000); }; setTimeout(step, 900); }; run(); }

  // ---- hero chat demo ----
  const cb = $('#chatBody');
  if (cb) {
    const TK = '<span class="tks"><svg viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg></span>';
    const now = () => { const d = new Date(); return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); };
    const add = (html, cls) => { const el = document.createElement('div'); el.className = cls; el.innerHTML = html; cb.appendChild(el); while (cb.children.length > 7) cb.firstElementChild.remove(); return el; };
    const inb = t => add(`${t}<span class="mt">${now()}</span>`, 'bub in');
    const out = t => add(`${t}<span class="mt">${now()}${TK}</span>`, 'bub out');
    const readAll = () => $$('.bub.out', cb).forEach(b => b.classList.add('read'));
    const status = $('#chatStatus'); let ty;
    const seq = [
      [700, () => inb('Is the essential tee still in medium?')],
      [1000, () => { if (status) status.textContent = 'AI copilot typing…'; ty = add('<i></i><i></i><i></i>', 'bub out typing'); }],
      [1500, () => { ty.remove(); if (status) status.textContent = 'via Instagram DM · online'; out('Yes — three left in M. Want me to reserve one?'); }],
      [1600, () => { readAll(); inb('Please do!'); }],
      [1000, () => { ty = add('<i></i><i></i><i></i>', 'bub out typing'); }],
      [1300, () => { ty.remove(); out('Reserved until 6pm. Checkout link below.'); }],
      [1500, () => { readAll(); add('Order 4821 · paid · $48.00', 'sys'); const t = $('#toast'); if (t) { t.classList.add('on'); setTimeout(() => t.classList.remove('on'), 2600); } }],
      [3400, () => cb.classList.add('fade')],
      [700, () => { cb.innerHTML = ''; cb.classList.remove('fade'); }]
    ];
    (function loop(i = 0) { const s = seq[i % seq.length]; setTimeout(() => { s[1](); loop(i + 1); }, s[0]); })();
  }

  // ---- converge (scroll-driven) ----
  const cvSection = $('#converge');
  if (cvSection) {
    const tiles = $$('.cv-tile', cvSection), rows = $$('.cv-row', cvSection), nEl = $('#cvN');
    const onScroll = () => {
      const r = cvSection.getBoundingClientRect();
      const k = clamp(-r.top / (r.height - innerHeight));
      tiles.forEach(t => { const x = +t.dataset.x, y = +t.dataset.y; const f = 1 - clamp((k - 0.1) / 0.55); t.style.transform = `translate(calc(-50% + ${x * f}vw), calc(-50% + ${y * f}vh)) scale(${0.8 + 0.2 * (1 - f)})`; t.style.opacity = k > 0.72 ? clamp((0.9 - k) / 0.18) : 1; });
      rows.forEach((row, i) => row.classList.toggle('on', k > 0.5 + i * 0.06));
      if (nEl) nEl.textContent = k > 0.6 ? '1' : '11';
    };
    addEventListener('scroll', onScroll, { passive: true }); addEventListener('resize', onScroll); onScroll();
  }

  // ---- engines tabs (auto-advance) ----
  const tabs = $$('.eng-t'), panes = $$('.eng-p');
  if (tabs.length && panes.length) {
    let cur2 = 0, timer;
    const show = i => { cur2 = i; tabs.forEach((t, j) => t.classList.toggle('on', j === i)); panes.forEach((p, j) => p.classList.toggle('on', j === i)); };
    const schedule = () => { clearTimeout(timer); timer = setTimeout(() => show((cur2 + 1) % panes.length), 7000); };
    tabs.forEach((t, i) => t.addEventListener('click', () => { show(i); schedule(); }));
    const engSec = $('#engines'); let started = false;
    const watch = () => { if (!started && engSec && engSec.getBoundingClientRect().top < innerHeight * 0.6) { started = true; show(0); } };
    addEventListener('scroll', () => { watch(); }, { passive: true }); watch();
    const barLoop = () => { schedule(); };
    tabs.forEach(t => t.addEventListener('animationend', () => {}, true));
    setInterval(() => { if (started) schedule(); }, 7200);
    show(0); schedule();
  }

  // ---- flow studio ----
  const flowCanvas = $('#flowCanvas');
  if (flowCanvas) {
    const nodes = $$('.fnode', flowCanvas), fp = $('#flowPrompt'), fs = $('#flowStatus');
    const PROMPT = 'Recover abandoned carts — wait 45 min, give VIPs 20% off, everyone else free shipping.';
    const typePrompt = () => { if (!fp) return; let i = 0; fp.textContent = ''; if (fs) { fs.textContent = 'Generating…'; } const iv = setInterval(() => { fp.textContent = PROMPT.slice(0, ++i); if (i >= PROMPT.length) { clearInterval(iv); if (fs) { fs.textContent = 'Flow ready · 22s'; fs.style.color = 'rgb(var(--accentx))'; } } }, 38); };
    const maxStep = Math.max(...nodes.map(n => +n.dataset.step || 0));
    const hot = () => { let s = 0; const iv = setInterval(() => { nodes.forEach(n => n.classList.toggle('hot', (+n.dataset.step) === s)); s++; if (s > maxStep) { setTimeout(() => nodes.forEach(n => n.classList.remove('hot')), 600); clearInterval(iv); setTimeout(cycle, 2500); } }, 900); };
    const cycle = () => { typePrompt(); setTimeout(hot, 2200); };
    let started = false;
    const watch = () => { if (!started && flowCanvas.getBoundingClientRect().top < innerHeight * 0.7) { started = true; cycle(); } };
    addEventListener('scroll', watch, { passive: true }); watch();
  }

  // ---- broadcast simulator ----
  const bcDots = $('#bcDots');
  if (bcDots) {
    for (let i = 0; i < 100; i++) bcDots.appendChild(document.createElement('i'));
    const dots = $$('i', bcDots);
    const aud = $('#bcAud'), audV = $('#bcAudV'), eta = $('#bcEta'), go = $('#bcGo'), state = $('#bcState'), bar = $('#bcBar'), note = $('#bcNote');
    const S = $('#bcS'), D = $('#bcD'), R = $('#bcR'), Rev = $('#bcRev');
    let pace = 25;
    const paceNotes = { 10: 'Safe pacing — slowest, safest for new numbers.', 25: 'Balanced pacing keeps your rating green at scale.', 60: 'Turbo pacing — fastest; best for warmed, high-quality numbers.' };
    const recalc = () => { const a = +(aud?.value || 42100); if (audV) audV.textContent = a.toLocaleString('en-US'); if (eta) eta.textContent = Math.max(1, Math.round(a / pace / 60)) + ' min'; };
    aud?.addEventListener('input', recalc);
    $$('.seg button', document).forEach(b => b.addEventListener('click', () => { $$('.seg button').forEach(x => x.classList.remove('on')); b.classList.add('on'); pace = +b.dataset.pace; if (note) note.textContent = paceNotes[pace] || ''; recalc(); }));
    let running = false;
    go?.addEventListener('click', () => {
      if (running) return; running = true; if (state) state.textContent = 'Sending…';
      dots.forEach(d => d.className = ''); let s = 0, d = 0, r = 0; const total = dots.length;
      const a = +(aud?.value || 42100);
      const iv = setInterval(() => {
        if (s < total) { dots[s].classList.add('s'); s++; }
        if (s - d > 6 && d < total) { dots[d].classList.add('d'); d++; }
        if (d - r > 8 && r < total) { dots[r].classList.add('r'); r++; }
        const p = s / total;
        if (bar) bar.style.width = (p * 100) + '%';
        if (S) S.textContent = Math.round(a * p).toLocaleString('en-US');
        if (D) D.textContent = Math.round(a * (d / total) * .984).toLocaleString('en-US');
        if (R) R.textContent = Math.round(a * (r / total) * .862).toLocaleString('en-US');
        if (Rev) Rev.textContent = '$' + Math.round(a * p * 2).toLocaleString('en-US');
        if (s >= total && r >= total) { clearInterval(iv); running = false; if (state) state.textContent = 'Completed'; }
      }, 40);
    });
    recalc();
  }

  // ---- savings calculator ----
  const svAg = $('#svAg'), svMs = $('#svMs');
  if (svAg && svMs) {
    const sv = () => { const a = +svAg.value, m = +svMs.value; const comp = a * 25 + m * .01; if ($('#svAgV')) $('#svAgV').textContent = a; if ($('#svMsV')) $('#svMsV').textContent = m.toLocaleString('en-US'); if ($('#svY')) $('#svY').textContent = '$' + Math.round(comp * 12).toLocaleString('en-US'); if ($('#svC')) $('#svC').textContent = '$' + Math.round(comp).toLocaleString('en-US') + '/mo'; if ($('#svCBar')) $('#svCBar').style.width = clamp(comp / 4000) * 100 + '%'; };
    svAg.addEventListener('input', sv); svMs.addEventListener('input', sv); sv();
  }

  // ---- faq ----
  $$('.acc').forEach(a => $('button', a)?.addEventListener('click', () => { const open = a.classList.contains('open'); $$('.acc.open').forEach(x => x.classList.remove('open')); if (!open) a.classList.add('open'); }));

  // ---- mobile menu + nav shadow ----
  const mb = $('#menuBtn'), mm = $('#mobileMenu');
  if (mb && mm) { mb.addEventListener('click', () => mm.classList.toggle('hidden')); $$('a', mm).forEach(a => a.addEventListener('click', () => mm.classList.add('hidden'))); }
})();
