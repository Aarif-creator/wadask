(() => {
const S = window.PULSE, cv = S.$('#mx'), hero = S.$('#hero'), idx = S.$('#mxIdx');
const PH = [['EVERY', 'CHAT'], ['ONE', 'INBOX'], ['ZERO', 'MARKUP']];
const HOLD = 3200;
const SPR = { g: S.sprite('#25D366'), w: S.sprite('#E8F5EC'), b: S.sprite('#53BDEB') };
const CSP = S.CH.map(c => S.sprite(c.c));
let ctx, W, H, D, P, cols, rows, ox, oy, grid, sets = [], bbox = [], cyF = .37, ready = false;
let cur = 0, prev = -1, tSwitch = 0, last = 0, acc = 0;
const parts = [], flashes = [], rips = [], twk = [];
let mx = -1e4, my = -1e4, mIn = false;
const hash = (x, y) => { let h = (x * 374761393 + y * 668265263) | 0; h = Math.imul(h ^ (h >>> 13), 1274126177); return ((h ^ (h >>> 16)) >>> 0) / 4294967296; };

function build() {
  const f = S.fit(cv); ctx = f.ctx; W = f.w; H = f.h; D = f.d;
  P = W < 640 ? 7 : W < 1100 ? 9 : 11;
  cols = Math.floor(W / P); rows = Math.floor(H / P);
  ox = (W - (cols - 1) * P) / 2; oy = (H - (rows - 1) * P) / 2;
  cyF = W < 768 ? .3 : .37;
  grid = document.createElement('canvas'); grid.width = cv.width; grid.height = cv.height;
  const g = grid.getContext('2d'); g.setTransform(D, 0, 0, D, 0, 0); g.fillStyle = 'rgba(232,245,236,.08)'; g.beginPath();
  const r = Math.max(.8, P * .12);
  for (let y = 0; y < rows; y++) for (let x = 0; x < cols; x++) { const cx = ox + x * P, cy = oy + y * P; g.moveTo(cx + r, cy); g.arc(cx, cy, r, 0, 6.2832); }
  g.fill();
  sample(); ready = true;
}
function sample() {
  const oc = document.createElement('canvas'); oc.width = cols; oc.height = rows;
  const o = oc.getContext('2d', { willReadFrequently: true });
  const font = s => `800 ${s}px "Bricolage Grotesque", sans-serif`;
  o.font = font(100);
  const wOne = Math.max(...PH.map(p => o.measureText(p.join(' ')).width)) / 100;
  const wTwo = Math.max(...PH.flat().map(p => o.measureText(p).width)) / 100;
  const maxW = cols * .9;
  let fs = Math.min(rows * .3, maxW / wOne), two = false;
  if (fs < 13 && cols < 100) { two = true; fs = Math.min(rows * .17, maxW / wTwo); }
  fs = Math.max(8, Math.floor(fs));
  const cy = rows * cyF;
  sets = PH.map(p => {
    o.clearRect(0, 0, cols, rows); o.font = font(fs); o.fillStyle = '#fff'; o.textAlign = 'center'; o.textBaseline = 'middle';
    if (two) { o.fillText(p[0], cols / 2, cy - fs * .5); o.fillText(p[1], cols / 2, cy + fs * .5); } else o.fillText(p.join(' '), cols / 2, cy);
    const d = o.getImageData(0, 0, cols, rows).data, out = [];
    for (let y = 0; y < rows; y++) for (let x = 0; x < cols; x++) if (d[(y * cols + x) * 4 + 3] > 120) out.push({ x, y, r: hash(x, y), c: S.pickCh(hash(x * 7 + 3, y * 13 + 1)) });
    return out;
  });
  bbox = sets.map(s => { let a = 1e9, b = -1e9, c = 1e9, e = -1e9; s.forEach(p => { if (p.x < a) a = p.x; if (p.x > b) b = p.x; if (p.y < c) c = p.y; if (p.y > e) e = p.y; }); return s.length ? { x0: a, x1: b, y0: c, y1: e } : { x0: cols * .3, x1: cols * .7, y0: rows * .3, y1: rows * .4 }; });
}
function dot(spr, gx, gy, s, a) { if (a <= .01) return; ctx.globalAlpha = a; ctx.drawImage(spr, ox + gx * P - s / 2, oy + gy * P - s / 2, s, s); }
function drawSet(k, af, fall, fade) {
  const set = sets[k], base = P * 1.55, LR = P * 7;
  for (let i = 0; i < set.length; i++) {
    const p = set[i], a = af(p.x / cols * .85 + p.r * .15);
    if (a <= .01) continue;
    const x = ox + p.x * P, y = oy + p.y * P + fall * P * (.35 + p.r);
    let s = base * (1 + (1 - a) * .8);
    const dx = x - mx, dy = y - my, d2 = dx * dx + dy * dy;
    if (d2 < LR * LR) s *= 1 + (1 - Math.sqrt(d2) / LR) * .9;
    ctx.globalAlpha = a * fade;
    ctx.drawImage(k === 0 ? CSP[p.c] : k === 1 ? SPR.g : SPR.w, x - s / 2, y - s / 2, s, s);
  }
}
function spawn() {
  const bb = bbox[cur], side = Math.random() * 4 | 0;
  let x, y;
  if (side === 0) { x = -2; y = Math.random() * rows; } else if (side === 1) { x = cols + 2; y = Math.random() * rows; } else if (side === 2) { x = Math.random() * cols; y = -2; } else { x = Math.random() * cols; y = rows + 2; }
  const tx = bb.x0 + Math.random() * (bb.x1 - bb.x0), ty = bb.y0 + Math.random() * (bb.y1 - bb.y0);
  const dx = tx - x, dy = ty - y, d = Math.hypot(dx, dy) || 1, v = 16 + Math.random() * 22;
  parts.push({ x, y, vx: dx / d * v, vy: dy / d * v, tx, ty, c: S.pickCh(), tr: [], lx: 1e9, ly: 1e9 });
  if (parts.length > 170) parts.shift();
}

S.onFrame(t => {
  if (!ready) return;
  const dt = Math.min(.05, (t - (last || t)) / 1000); last = t;
  if (!S.vis(hero, 0)) return;
  const sp = S.clamp(scrollY / (H * .85)), fall = sp * sp * rows * .9, fade = 1 - sp;
  if (!tSwitch) tSwitch = t;
  if (t - tSwitch > HOLD) {
    prev = cur; cur = (cur + 1) % sets.length; tSwitch = t;
    rips.push({ x: cols / 2, y: rows * cyF, t });
    if (idx) idx.textContent = `0${cur + 1} / 03`;
  }
  const el = t - tSwitch;
  ctx.setTransform(1, 0, 0, 1, 0, 0); ctx.globalCompositeOperation = 'source-over'; ctx.globalAlpha = 1;
  ctx.fillStyle = '#030604'; ctx.fillRect(0, 0, cv.width, cv.height); ctx.drawImage(grid, 0, 0);
  ctx.setTransform(D, 0, 0, D, 0, 0); ctx.globalCompositeOperation = 'lighter';

  // twinkles
  if (Math.random() < .7) twk.push({ x: Math.random() * cols | 0, y: Math.random() * rows | 0, t });
  for (let i = twk.length - 1; i >= 0; i--) { const w = twk[i], k = (t - w.t) / 900; if (k >= 1) { twk.splice(i, 1); continue; } dot(SPR.w, w.x, w.y, P * 1.1, Math.sin(k * Math.PI) * .3 * fade); }

  // phrases
  if (prev >= 0 && el < 1500) drawSet(prev, k => 1 - S.ease(S.clamp((el - k * 700) / 260)), fall, fade);
  drawSet(cur, k => S.ease(S.clamp((el - 240 - k * 700) / 320)), fall, fade);

  // scan bar during wipe
  if (prev >= 0 && el < 1200) {
    const fx = Math.round((el - 120) / 700 / .85 * cols), bb = bbox[cur], my0 = (bb.y0 + bb.y1) / 2, hh = (bb.y1 - bb.y0) / 2 + 7;
    if (fx >= 0 && fx < cols) for (let y = Math.max(0, bb.y0 - 7); y <= Math.min(rows - 1, bb.y1 + 7); y++) { const a = .7 * (1 - Math.abs(y - my0) / hh) * fade; dot(SPR.w, fx, y, P * 1.6, a); dot(SPR.g, fx - 1, y, P * 1.4, a * .5); dot(SPR.g, fx - 2, y, P * 1.2, a * .25); }
  }

  // incoming messages
  if (!S.reduce) { acc += dt * (W < 640 ? 9 : 22) * fade; while (acc > 1) { acc--; spawn(); } }
  for (let i = parts.length - 1; i >= 0; i--) {
    const p = parts[i]; p.x += p.vx * dt; p.y += p.vy * dt;
    const gx = Math.round(p.x), gy = Math.round(p.y);
    if (gx !== p.lx || gy !== p.ly) { p.tr.unshift([gx, gy]); if (p.tr.length > 7) p.tr.pop(); p.lx = gx; p.ly = gy; }
    if ((p.tx - p.x) * p.vx + (p.ty - p.y) * p.vy <= 0) { flashes.push({ x: Math.round(p.tx), y: Math.round(p.ty), t, c: p.c }); parts.splice(i, 1); continue; }
    for (let k = 0; k < p.tr.length; k++) { const q = p.tr[k]; if (q[0] < 0 || q[1] < 0 || q[0] >= cols || q[1] >= rows) continue; dot(CSP[p.c], q[0], q[1], P * (1.8 - k * .13), (1 - k / p.tr.length) * .95 * fade); }
  }
  for (let i = flashes.length - 1; i >= 0; i--) { const f = flashes[i], k = (t - f.t) / 520; if (k >= 1) { flashes.splice(i, 1); continue; } dot(CSP[f.c], f.x, f.y, P * (2.4 + k * 2.4), (1 - k) * .85 * fade); }

  // ripples
  const maxR = Math.hypot(cols, rows) * .75;
  for (let i = rips.length - 1; i >= 0; i--) {
    const r = rips[i], rad = (t - r.t) / 1000 * 48;
    if (rad > maxR) { rips.splice(i, 1); continue; }
    const a0 = (1 - rad / maxR) * .75 * fade, n = Math.max(12, Math.ceil(rad * 6.3));
    for (let j = 0; j < n; j++) { const an = j / n * 6.2832, gx = Math.round(r.x + Math.cos(an) * rad), gy = Math.round(r.y + Math.sin(an) * rad); if (gx < 0 || gy < 0 || gx >= cols || gy >= rows) continue; dot(SPR.g, gx, gy, P * 1.5, a0); }
  }

  // cursor lens
  if (mIn) {
    const gx = (mx - ox) / P, gy = (my - oy) / P, R = 6.5;
    for (let y = Math.max(0, Math.floor(gy - R)); y <= Math.min(rows - 1, Math.ceil(gy + R)); y++)
      for (let x = Math.max(0, Math.floor(gx - R)); x <= Math.min(cols - 1, Math.ceil(gx + R)); x++) {
        const d = Math.hypot(x - gx, y - gy); if (d > R) continue; const q = 1 - d / R;
        dot(SPR.g, x, y, P * (1 + q * .9), q * q * .55 * fade);
      }
  }
  ctx.globalAlpha = 1; ctx.globalCompositeOperation = 'source-over';
});

hero.addEventListener('pointermove', e => { const r = cv.getBoundingClientRect(); mx = e.clientX - r.left; my = e.clientY - r.top; mIn = true; });
hero.addEventListener('pointerleave', () => { mIn = false; mx = my = -1e4; });
hero.addEventListener('pointerdown', e => { if (!ready || e.target.closest('a,button')) return; const r = cv.getBoundingClientRect(); rips.push({ x: (e.clientX - r.left - ox) / P, y: (e.clientY - r.top - oy) / P, t: performance.now() }); });

let started = false, lw = 0, lh = 0;
const go = () => { if (started) return; started = true; const r = cv.getBoundingClientRect(); lw = r.width; lh = r.height; build(); if (document.fonts && document.fonts.ready) document.fonts.ready.then(() => { if (ready) sample(); }); };
if (document.fonts && document.fonts.load) document.fonts.load('800 50px "Bricolage Grotesque"').then(go, go); else go();
setTimeout(go, 1800);
let rt;
addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(() => { const r = cv.getBoundingClientRect(); if (started && (Math.abs(r.width - lw) > 2 || Math.abs(r.height - lh) > 100)) { lw = r.width; lh = r.height; build(); } }, 160); });
})();
