/* Classic frontend theme — scroll reveals, counters, live inbox demo, itinerary
 * progress, AI composer, savings calculator, FAQ accordion, mobile menu.
 * Every feature guards for its elements so the file is safe on every page
 * (home has the demos; features/pricing/etc. only use reveal + menu). */
(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const clamp = (v, a = 0, b = 1) => Math.min(Math.max(v, a), b);
  const TK = '<svg viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg>';
  setTimeout(() => document.documentElement.classList.add('ready'), 120);

  // reveal + counters
  const rvs = $$('.rv, .rule, .plate'), cnts = $$('.cnt');
  function countUp(el) {
    const to = parseFloat(el.dataset.to), dec = +(el.dataset.dec || 0), t0 = Date.now(), D = 1900;
    const iv = setInterval(() => {
      const k = clamp((Date.now() - t0) / D), e = 1 - Math.pow(1 - k, 3);
      el.textContent = (to * e).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec });
      if (k >= 1) clearInterval(iv);
    }, 30);
  }
  function reveal() {
    const h = innerHeight * .9;
    rvs.forEach(el => { if (!el.classList.contains('in') && el.getBoundingClientRect().top < h) el.classList.add('in'); });
    cnts.forEach(el => { if (!el.dataset.go && el.getBoundingClientRect().top < h) { el.dataset.go = 1; countUp(el); } });
  }
  addEventListener('scroll', reveal, { passive: true });
  addEventListener('resize', reveal);
  setInterval(reveal, 700);
  reveal();

  // inbox thread (home only)
  const th = $('#thread');
  if (th) {
    const now = () => { const d = new Date(); return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); };
    const add = (html, cls) => { const el = document.createElement('div'); el.className = cls; el.innerHTML = html; th.appendChild(el); while (th.children.length > 7) th.firstElementChild.remove(); return el; };
    const mi = t => add(`${t}<span class="t">${now()}</span>`, 'cb i');
    const mo = t => add(`${t}<span class="t">${now()}${TK}</span>`, 'cb o');
    const readAll = () => $$('.cb.o', th).forEach(b => b.classList.add('read'));
    let ty;
    const seq = [
      [700, () => mi('Good morning — is the linen shirt available in medium?')],
      [1100, () => { ty = add('<i></i><i></i><i></i>', 'cb o ty'); }],
      [1600, () => { ty.remove(); mo('Good morning, Maya. Three remain in medium. Shall I set one aside for you?'); }],
      [2000, () => { readAll(); mi('Please do — thank you.'); }],
      [1000, () => { ty = add('<i></i><i></i><i></i>', 'cb o ty'); }],
      [1300, () => { ty.remove(); mo('Reserved until 6 pm. Your checkout link is just below.'); }],
      [1800, () => { readAll(); add('Order 4821 · paid · $48.00', 'cs'); }],
      [3600, () => th.classList.add('fade')],
      [700, () => { th.innerHTML = ''; th.classList.remove('fade'); }]
    ];
    (function loop(i = 0) { const s = seq[i % seq.length]; setTimeout(() => { s[1](); loop(i + 1); }, s[0]); })();
  }

  // itinerary progress (home only)
  const it = $('#itin'), fill = $('#itinFill'), steps = $$('#itin .step');
  if (it && fill && steps.length) {
    function itin() {
      const col = steps[0].parentElement, r = col.getBoundingClientRect(), k = clamp((innerHeight * .62 - r.top) / r.height);
      fill.style.height = Math.max(0, (r.height - 20) * k) + 'px';
      steps.forEach(s => { const sr = s.getBoundingClientRect(); s.classList.toggle('on', sr.top + 24 < innerHeight * .62); });
    }
    addEventListener('scroll', itin, { passive: true });
    addEventListener('resize', itin);
    itin();
  }

  // AI composer (home only)
  const ai = $('#aiText'), ais = $('#aiState');
  if (ai && ais) {
    const P = 'Recover abandoned carts with a gentle reminder — and offer our VIPs twenty percent.';
    (function compose() {
      let i = 0; ai.textContent = ''; ais.textContent = 'Composing…'; ais.style.color = '';
      const iv = setInterval(() => {
        ai.textContent = P.slice(0, ++i);
        if (i >= P.length) { clearInterval(iv); setTimeout(() => { ais.textContent = 'Journey drafted in 22 seconds'; ais.style.color = '#25D366'; }, 500); setTimeout(compose, 6500); }
      }, 45);
    })();
  }

  // savings calculator (home only)
  const ag = $('#svAg'), ms = $('#svMs');
  if (ag && ms) {
    const sv = () => {
      const a = +ag.value, m = +ms.value;
      $('#svAgV').textContent = a;
      $('#svMsV').textContent = m.toLocaleString('en-US');
      $('#svY').textContent = '$' + Math.round((a * 25 + m * .01) * 12).toLocaleString('en-US');
    };
    ag.addEventListener('input', sv); ms.addEventListener('input', sv); sv();
  }

  // faq accordion
  $$('.acc').forEach(a => $('button', a).addEventListener('click', () => {
    const open = a.classList.contains('open');
    $$('.acc.open').forEach(x => x.classList.remove('open'));
    if (!open) a.classList.add('open');
  }));

  // mobile menu
  const mb = $('#menuBtn'), mm = $('#mobileMenu');
  if (mb && mm) {
    mb.addEventListener('click', () => mm.classList.toggle('hidden'));
    $$('#mobileMenu a').forEach(a => a.addEventListener('click', () => mm.classList.add('hidden')));
  }
})();
