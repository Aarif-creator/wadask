(() => {
const S = window.PULSE = {};
const $ = (s, el = document) => el.querySelector(s), $$ = (s, el = document) => [...el.querySelectorAll(s)];
Object.assign(S, { $, $$ });
S.clamp = (v, a = 0, b = 1) => Math.min(Math.max(v, a), b);
S.ease = k => 1 - Math.pow(1 - k, 3);
S.reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
S.t0 = Date.now();
S.BRAND = document.documentElement.dataset.brand || 'WaDesk';
S.RATE = 92.6;
S.CH = [
  { k: 'WA', n: 'WhatsApp API', c: '#25D366', w: 34 },
  { k: 'QR', n: 'WhatsApp QR', c: '#12A58C', w: 16 },
  { k: 'TW', n: 'Twilio', c: '#F22F46', w: 6 },
  { k: 'IG', n: 'Instagram', c: '#E1306C', w: 13 },
  { k: 'FB', n: 'Messenger', c: '#0084FF', w: 9 },
  { k: 'TG', n: 'Telegram', c: '#2AABEE', w: 8 },
  { k: 'LN', n: 'LINE', c: '#06C755', w: 5 },
  { k: 'WX', n: 'WeChat', c: '#9AD23C', w: 4 },
  { k: 'VB', n: 'Viber', c: '#7360F2', w: 3 },
  { k: 'TT', n: 'TikTok', c: '#25F4EE', w: 1.5 },
  { k: 'SM', n: 'SMS', c: '#A9B4AE', w: .5 }
];
const tot = S.CH.reduce((a, c) => a + c.w, 0);
S.CH.forEach(c => c.s = c.w / tot);
S.pickCh = (r = Math.random()) => { for (let i = 0; i < S.CH.length; i++) { r -= S.CH[i].s; if (r <= 0) return i; } return 0; };
S.rgba = (hex, a) => { const n = parseInt(hex.slice(1), 16); return `rgba(${n >> 16 & 255},${n >> 8 & 255},${n & 255},${a})`; };
S.sprite = (hex, size = 32, core = .28) => {
  const c = document.createElement('canvas'); c.width = c.height = size;
  const g = c.getContext('2d'), m = size / 2, gr = g.createRadialGradient(m, m, 0, m, m, m);
  gr.addColorStop(0, S.rgba(hex, 1)); gr.addColorStop(core, S.rgba(hex, 1)); gr.addColorStop(core + .05, S.rgba(hex, .3)); gr.addColorStop(1, S.rgba(hex, 0));
  g.fillStyle = gr; g.fillRect(0, 0, size, size); return c;
};
S.fit = (cv, max = 1.75) => {
  const r = cv.getBoundingClientRect(), d = Math.min(window.devicePixelRatio || 1, max);
  const w = Math.max(1, Math.round(r.width)), h = Math.max(1, Math.round(r.height));
  const W = Math.round(w * d), H = Math.round(h * d);
  if (cv.width !== W || cv.height !== H) { cv.width = W; cv.height = H; }
  const ctx = cv.getContext('2d'); ctx.setTransform(d, 0, 0, d, 0, 0);
  return { ctx, w, h, d };
};
S.vis = (el, m = 60) => { const r = el.getBoundingClientRect(); return r.bottom > -m && r.top < innerHeight + m; };
S.fmt = n => Math.round(n).toLocaleString('en-US');
S.TK1 = '<svg viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/></svg>';
S.TK2 = '<svg viewBox="0 0 26 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 8.5l4.5 4.5L14.5 3.5"/><path d="M10.5 11.5l1.5 1.5L24 3.5"/></svg>';
const CLK = '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><circle cx="8" cy="8" r="6.2"/><path d="M8 4.6V8l2.2 1.4"/></svg>';
S.now = () => { const d = new Date(); return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); };

// frame loop — rAF with interval fallback
const subs = []; let lastRaf = 0;
const run = t => { for (const f of subs) { try { f(t); } catch (e) { console.error(e); } } };
const raf = () => { lastRaf = performance.now(); run(lastRaf); requestAnimationFrame(raf); };
requestAnimationFrame(raf);
setInterval(() => { const n = performance.now(); if (n - lastRaf > 160) run(n); }, 33);
S.onFrame = f => subs.push(f);

// odometer
S.odo = el => {
  let sig = '';
  const strip = '<span class="od"><span class="od-s">' + '0123456789'.split('').map(n => `<i>${n}</i>`).join('') + '</span></span>';
  return str => {
    const s = str.replace(/\d/g, '0');
    if (s !== sig) { sig = s; el.innerHTML = [...str].map(ch => /\d/.test(ch) ? strip : `<span class="od-c">${ch}</span>`).join(''); el.offsetWidth; }
    const kids = el.children;
    for (let i = 0; i < str.length; i++) if (/\d/.test(str[i])) kids[i].firstChild.style.transform = `translateY(${-str[i] * 10}%)`;
  };
};

// phosphor headlines: split into chars
$$('.ph').forEach(h => {
  let i = 0;
  const walk = node => {
    [...node.childNodes].forEach(n => {
      if (n.nodeType === 3) {
        const f = document.createDocumentFragment();
        [...n.textContent].forEach(ch => {
          if (/\s/.test(ch)) f.appendChild(document.createTextNode(ch));
          else { const s = document.createElement('span'); s.className = 'pc'; s.style.setProperty('--i', i++); s.textContent = ch; f.appendChild(s); }
        });
        n.replaceWith(f);
      } else if (n.nodeType === 1) walk(n);
    });
  };
  walk(h);
});
const rvs = $$('.rv, .ph');
function reveal() { const h = innerHeight * .88; for (const el of rvs) if (!el.classList.contains('in') && el.getBoundingClientRect().top < h) el.classList.add('in'); }
addEventListener('scroll', reveal, { passive: true }); addEventListener('resize', reveal); setInterval(reveal, 600); reveal();

// read receipts on the page itself
const secs = $$('[data-rc]');
secs.forEach((s, i) => {
  const lab = $('.rc', s);
  s._r = { st: 0, acc: 0, lab };
  if (lab) { lab.dataset.s = 0; lab.innerHTML = `<span>MSG ${String(i + 1).padStart(2, '0')} · ${s.dataset.rc}</span><span class="rc-t">--:--</span><span class="rc-i">${CLK}</span>`; }
});
const hud = document.createElement('div'); hud.id = 'hud';
hud.innerHTML = `<span class="hud-i">${S.TK2}</span><span id="hudT">Read 0 of ${secs.length}</span><span class="hud-d">${secs.map((s, i) => `<button data-i="${i}" title="${s.dataset.rc}" aria-label="Jump to ${s.dataset.rc}"></button>`).join('')}</span>`;
document.body.appendChild(hud);
const hudT = $('#hudT'), hudB = $$('#hud .hud-d button');
setTimeout(() => hud.classList.add('on'), 1600);
hud.addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; const s = secs[+b.dataset.i]; window.scrollTo({ top: s.getBoundingClientRect().top + scrollY - 40, behavior: 'smooth' }); });
function setSt(s, st) {
  const R = s._r; R.st = st; const i = secs.indexOf(s);
  hudB[i].className = 's' + st;
  if (!R.lab) return;
  R.lab.dataset.s = st;
  if (st === 1) $('.rc-t', R.lab).textContent = S.now();
  $('.rc-i', R.lab).innerHTML = st === 1 ? S.TK1 : S.TK2;
}
let lastC = Date.now();
setInterval(() => {
  const now = Date.now(), dt = now - lastC; lastC = now; let read = 0;
  secs.forEach(s => {
    const r = s.getBoundingClientRect(), R = s._r;
    if (r.top < innerHeight * .7 && r.bottom > innerHeight * .3) {
      R.acc += dt;
      if (R.st === 0) setSt(s, 1);
      if (R.st === 1 && R.acc > 450) setSt(s, 2);
      if (R.st === 2 && R.acc > 1500) setSt(s, 3);
    }
    if (R.st === 3) read++;
  });
  const all = read === secs.length;
  hudT.textContent = all ? 'All caught up' : `Read ${read} of ${secs.length}`;
  hud.classList.toggle('done', all);
}, 200);

// nav
const nav = $('#navBar');
const onS = () => nav.classList.toggle('scrolled', scrollY > 30);
addEventListener('scroll', onS, { passive: true }); onS();
$('#menuBtn').addEventListener('click', () => $('#mobileMenu').classList.toggle('hidden'));
$$('#mobileMenu a').forEach(a => a.addEventListener('click', () => $('#mobileMenu').classList.add('hidden')));

// live intake rate + sparkline
S.rx = S.RATE; S.rxHist = Array.from({ length: 40 }, () => S.RATE * (.88 + Math.random() * .24));
const spark = $('#spark');
function drawSpark() {
  if (!spark || !S.vis(spark)) return;
  const { ctx, w, h } = S.fit(spark, 2), a = S.rxHist, lo = Math.min(...a) * .97, hi = Math.max(...a) * 1.02;
  ctx.clearRect(0, 0, w, h); ctx.beginPath();
  a.forEach((v, i) => { const x = i / (a.length - 1) * w, y = h - (v - lo) / (hi - lo) * (h - 6) - 3; i ? ctx.lineTo(x, y) : ctx.moveTo(x, y); });
  ctx.strokeStyle = '#25D366'; ctx.lineWidth = 1.6; ctx.stroke();
  ctx.lineTo(w, h); ctx.lineTo(0, h); ctx.closePath();
  const g = ctx.createLinearGradient(0, 0, 0, h); g.addColorStop(0, 'rgba(37,211,102,.3)'); g.addColorStop(1, 'rgba(37,211,102,0)'); ctx.fillStyle = g; ctx.fill();
}
setInterval(() => {
  S.rx = S.RATE * (.88 + Math.random() * .24); S.rxHist.push(S.rx); S.rxHist.shift();
  const a = $('#navRx'), b = $('#heroRx'); if (a) a.textContent = S.rx.toFixed(1); if (b) b.textContent = S.rx.toFixed(1);
  drawSpark();
}, 700);
drawSpark();
})();
