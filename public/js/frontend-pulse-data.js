(() => {
const S = window.PULSE, $ = S.$;
const GS = S.sprite('#25D366'), TS = S.sprite('#53BDEB');

// ---------- since you arrived: total, channel split, routing log ----------
const since = $('#since'), routed = S.odo($('#routed')), kLive = $('#kLive'), bar = $('#splitBar'), leg = $('#splitLeg'), log = $('#rlog');
const cnt = S.CH.map(() => 0); let lastT = Date.now();
bar.innerHTML = S.CH.map((c, i) => `<i id="sb${i}" style="background:${c.c};width:${c.s * 100}%"></i>`).join('');
leg.innerHTML = S.CH.map((c, i) => `<div class="flex items-center gap-2 text-[12px] min-w-0"><i class="w-2 h-2 rounded-full shrink-0" style="background:${c.c}"></i><span class="truncate text-fg/65">${c.n}</span><b id="sl${i}" class="ml-auto font-mono text-[11px] text-fg font-semibold">0</b></div>`).join('');
function tickRouted() {
  const now = Date.now(), dt = (now - lastT) / 1000; lastT = now;
  S.CH.forEach((c, i) => cnt[i] += S.RATE * c.s * dt * (.8 + Math.random() * .4));
  const tot = cnt.reduce((a, b) => a + b, 0) || 1;
  routed(S.fmt(tot));
  S.CH.forEach((c, i) => { $('#sb' + i).style.width = (cnt[i] / tot * 100) + '%'; $('#sl' + i).textContent = S.fmt(cnt[i]); });
}
setTimeout(tickRouted, 300); setInterval(tickRouted, 1000);
setInterval(() => { const s = (Date.now() - S.t0) / 1000; since.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(Math.floor(s % 60)).padStart(2, '0'); }, 250);
setInterval(() => { kLive.textContent = S.fmt(38214 + (Math.random() - .5) * 600); }, 1300);
const EV = [['IN', 'Inbound message', '→ AI copilot', 1], ['OUT', 'Template delivered', 'order_shipped', 0], ['ROUTE', 'Assigned to Dana K.', 'SLA 0:41', 0], ['READ', 'Read receipt', 'bf_vip_wave', 0], ['FLOW', 'cart_recovery_v3', 'step 3 of 5', 0], ['IN', 'Inbound message', '→ queue: Sales', 1], ['OUT', 'Broadcast batch', '25 msg/s · rating HIGH', 0], ['AI', 'Reply drafted', 'workspace BYOK key', 0]];
const EVC = { IN: '#53BDEB', OUT: '#25D366', ROUTE: '#E8F5EC', READ: '#53BDEB', FLOW: '#25D366', AI: '#9AD23C' };
const NM = ['Maya P.', 'Rahul M.', 'Leo F.', 'Ana S.', 'Kenji M.', 'Priya S.', 'Omar H.', 'Jade K.'];
function addLog() {
  const c = S.CH[S.pickCh()], e = EV[Math.random() * EV.length | 0], dd = new Date();
  const ts = dd.toTimeString().slice(0, 8) + '.' + String(dd.getMilliseconds()).padStart(3, '0');
  const row = document.createElement('div'); row.className = 'lg-r';
  row.innerHTML = `<span class="text-fg/40 hidden sm:block">${ts}</span><span class="lg-ch" style="background:${S.rgba(c.c, .16)};color:${c.c}">${c.k}</span><span class="lg-t" style="color:${EVC[e[0]]}">${e[0]}</span><span class="truncate text-fg/80">${e[1]}${e[3] ? ' · ' + NM[Math.random() * NM.length | 0] : ''} <span class="text-fg/40">${e[2]}</span></span><span class="text-right text-fg/50 hidden sm:block">${12 + Math.random() * 60 | 0}ms</span>`;
  log.prepend(row); while (log.children.length > 6) log.lastElementChild.remove();
}
for (let i = 0; i < 6; i++) addLog();
setInterval(() => { if (S.vis(log)) addLog(); }, 650);

// ---------- message sundial ----------
const sun = $('#sun'), sunL = $('#sunL'), sunT = $('#sunT'), sunV = $('#sunV'), sunR = $('#sunR');
const N = 288, vol = [], rd = [];
let seed = 11; const rnd = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
const gs = (h, m, s) => Math.exp(-((h - m) ** 2) / (2 * s * s));
for (let i = 0; i < N; i++) { const h = i / 12; vol.push(.1 + .62 * gs(h, 11.2, 2.4) + .8 * gs(h, 19.6, 2.1) + .22 * gs(h, 14.6, 1.3) + rnd() * .1); rd.push(.8 + rnd() * .11); }
const vmax = Math.max(...vol), vmean = vol.reduce((a, b) => a + b) / N;
const msgs = i => Math.round(vol[i] / vmean * S.RATE * 300);
const hm = i => { const m = i * 5; return String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0'); };
const nowB = () => { const d = new Date(); return Math.floor((d.getHours() * 60 + d.getMinutes()) / 5); };
let hov = -1, sunT0 = 0, lastHov = -2;
sun.addEventListener('pointermove', e => {
  const r = sun.getBoundingClientRect(), x = e.clientX - r.left - r.width / 2, y = e.clientY - r.top - r.height / 2, d = Math.hypot(x, y) / (r.width / 2);
  if (d < .45 || d > 1) { hov = -1; return; }
  let a = Math.atan2(y, x) + Math.PI / 2; if (a < 0) a += Math.PI * 2;
  hov = Math.floor(a / (Math.PI * 2) * N) % N;
});
sun.addEventListener('pointerleave', () => hov = -1);
S.onFrame(t => {
  if (!S.vis(sun)) return;
  if (!sunT0) sunT0 = t;
  const { ctx, w, h } = S.fit(sun, 2), cx = w / 2, cy = h / 2, R = Math.min(w, h) / 2, R0 = R * .5, R1 = R * .88, nb = nowB();
  ctx.clearRect(0, 0, w, h);
  ctx.lineWidth = 1; ctx.strokeStyle = 'rgba(232,245,236,.07)';
  [R0 - 6, (R0 + R1) / 2, R1 + 4].forEach(r => { ctx.beginPath(); ctx.arc(cx, cy, r, 0, 6.2832); ctx.stroke(); });
  const sw = (t / 7000 % 1) * 6.2832 - Math.PI / 2;
  if (ctx.createConicGradient) {
    const g = ctx.createConicGradient(sw - 1.2, cx, cy);
    g.addColorStop(0, 'rgba(37,211,102,0)'); g.addColorStop(1.2 / 6.2832, 'rgba(37,211,102,.16)'); g.addColorStop(1.2 / 6.2832 + .001, 'rgba(37,211,102,0)'); g.addColorStop(1, 'rgba(37,211,102,0)');
    ctx.fillStyle = g; ctx.beginPath(); ctx.arc(cx, cy, R1 + 4, 0, 6.2832); ctx.arc(cx, cy, R0 - 6, 0, 6.2832, true); ctx.fill();
  }
  const bw = Math.max(1, (2 * Math.PI * R0 / N) * .62); ctx.lineCap = 'round'; ctx.lineWidth = bw;
  for (let i = 0; i < N; i++) {
    const an = i / N * 6.2832 - Math.PI / 2;
    const grow = S.ease(S.clamp((t - sunT0 - i / N * 700) / 900));
    const len = (R1 - R0) * (vol[i] / vmax) * grow;
    let da = (sw - an) % 6.2832; if (da < 0) da += 6.2832;
    const boost = da < 1.2 ? 1 - da / 1.2 : 0;
    let col;
    if (i === hov) col = '#FFFFFF';
    else if (i === nb) col = `rgba(232,245,236,${.75 + .25 * Math.sin(t / 220)})`;
    else if (i > nb) col = `rgba(232,245,236,${.1 + boost * .12})`;
    else col = `rgba(37,211,102,${.3 + .45 * vol[i] / vmax + boost * .35})`;
    ctx.strokeStyle = col; ctx.beginPath();
    ctx.moveTo(cx + Math.cos(an) * R0, cy + Math.sin(an) * R0); ctx.lineTo(cx + Math.cos(an) * (R0 + Math.max(1, len)), cy + Math.sin(an) * (R0 + Math.max(1, len))); ctx.stroke();
  }
  ctx.lineCap = 'butt';
  ctx.fillStyle = 'rgba(232,245,236,.45)'; ctx.font = '600 10px "JetBrains Mono", monospace'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
  for (let hr = 0; hr < 24; hr += 3) { const an = hr / 24 * 6.2832 - Math.PI / 2; ctx.fillText(String(hr).padStart(2, '0'), cx + Math.cos(an) * (R1 + 18), cy + Math.sin(an) * (R1 + 18)); }
  const sel = hov >= 0 ? hov : nb;
  if (sel !== lastHov) {
    lastHov = sel;
    sunL.textContent = hov >= 0 ? (hov > nb ? 'Forecast' : 'Slice') : 'Now';
    sunT.textContent = hm(sel);
    sunV.textContent = S.fmt(msgs(sel)) + ' msgs / 5 min';
    sunR.textContent = hov > nb ? 'expected' : Math.round(rd[sel] * 100) + '% read';
  }
});

// ---------- channel spectrogram ----------
const sp = $('#spec'), spL = $('#specL'), spR = $('#specR'), COLS = 60, STEP = 500;
spL.innerHTML = S.CH.map(c => `<div class="h-[32px] flex items-center gap-2 text-[12px] font-semibold"><i class="w-2 h-2 rounded-full shrink-0" style="background:${c.c}"></i><span class="truncate">${c.n}</span></div>`).join('');
spR.innerHTML = S.CH.map((c, i) => `<div class="h-[32px] flex items-center justify-end font-mono text-[11px] text-fg/60" id="spr${i}">0</div>`).join('');
const hist = S.CH.map(c => Array.from({ length: COLS + 1 }, () => S.RATE * c.s * (.6 + Math.random() * .8)));
const spRs = S.CH.map((c, i) => $('#spr' + i));
const vMaxS = S.RATE * S.CH[0].s * 2.4;
let lastPush = performance.now();
function push() {
  S.CH.forEach((c, i) => {
    let v = S.RATE * c.s * (.55 + Math.random() * .9); if (Math.random() < .04) v *= 2.2;
    hist[i].push(v); hist[i].shift(); spRs[i].textContent = v < 10 ? v.toFixed(1) : Math.round(v);
  });
  lastPush = performance.now();
}
setInterval(push, STEP);
S.onFrame(t => {
  if (!S.vis(sp)) return;
  const { ctx, w, h } = S.fit(sp, 2), rh = h / S.CH.length, cw = w / COLS, off = S.clamp((t - lastPush) / STEP) * cw;
  ctx.clearRect(0, 0, w, h);
  S.CH.forEach((c, i) => {
    const row = hist[i], y = i * rh + 4, hh = rh - 8;
    for (let j = 0; j <= COLS; j++) {
      const x = j * cw - off; if (x + cw < 0 || x > w) continue;
      const k = S.clamp(Math.log1p(row[j]) / Math.log1p(vMaxS));
      ctx.fillStyle = S.rgba(c.c, .06 + .94 * k * k);
      ctx.fillRect(x + 1, y, Math.max(1, cw - 2), hh);
    }
  });
  const g = ctx.createLinearGradient(0, 0, 36, 0); g.addColorStop(0, '#0A110D'); g.addColorStop(1, 'rgba(10,17,13,0)');
  ctx.fillStyle = g; ctx.fillRect(0, 0, 36, h);
});

// ---------- galton board: first-reply times ----------
const gc = $('#galton'), gN = $('#gN'), gM = $('#gM'), ROWS = 12, BINS = 13, PB = .29;
const bins = new Array(BINS).fill(0), balls = [];
let gT = 0, sampled = 0, lastSpawn = 0, geo = null;
function layout(w, h) {
  const sx = w * .9 / BINS, top = 26, sy = Math.min(18, (h * .46) / ROWS), cx = w / 2, binTop = top + ROWS * sy + 26;
  return { sx, sy, top, cx, binTop, bottom: h - 4, left: cx - BINS / 2 * sx };
}
S.onFrame(t => {
  if (!S.vis(gc)) return;
  const { ctx, w, h } = S.fit(gc, 2), L = geo = layout(w, h);
  if (!gT) { gT = t; gM.textContent = Math.round(15120 / 65 * BINS * L.sx * .0002646) + ' metres'; }
  ctx.clearRect(0, 0, w, h);
  ctx.fillStyle = 'rgba(232,245,236,.28)';
  for (let r = 0; r < ROWS; r++) for (let k = 0; k <= r; k++) { ctx.beginPath(); ctx.arc(L.cx + (k - r / 2) * L.sx * .5, L.top + r * L.sy, 1.6, 0, 6.2832); ctx.fill(); }
  ctx.strokeStyle = 'rgba(232,245,236,.1)'; ctx.lineWidth = 1;
  for (let b = 0; b <= BINS; b++) { const x = L.left + b * L.sx; ctx.beginPath(); ctx.moveTo(x, L.binTop); ctx.lineTo(x, L.bottom); ctx.stroke(); }
  ctx.beginPath(); ctx.moveTo(L.left, L.bottom); ctx.lineTo(L.left + BINS * L.sx, L.bottom); ctx.stroke();
  if (!S.reduce && t - lastSpawn > 240) {
    lastSpawn = t; const path = [0]; for (let r = 0; r < ROWS; r++) path.push(path[r] + (Math.random() < PB ? 1 : 0));
    balls.push({ path, t0: t });
  }
  const pitch = Math.max(4, Math.min(8, L.sx / 9)), perRow = Math.max(1, Math.floor((L.sx - 6) / pitch)), maxH = L.bottom - L.binTop - 8;
  ctx.globalCompositeOperation = 'lighter';
  for (let i = balls.length - 1; i >= 0; i--) {
    const b = balls[i], hop = 95, el = t - b.t0, step = el / hop, r = Math.floor(step), u = step - r;
    const px = rr => L.cx + (b.path[Math.min(rr, ROWS)] - Math.min(rr, ROWS) / 2) * L.sx * .5;
    if (r < ROWS) {
      const x0 = px(r), x1 = px(r + 1), y0 = L.top + r * L.sy - 6, y1 = L.top + (r + 1) * L.sy - 6;
      const x = x0 + (x1 - x0) * u, y = y0 + (y1 - y0) * u - Math.sin(u * Math.PI) * 5;
      ctx.globalAlpha = 1; ctx.drawImage(GS, x - 9, y - 9, 18, 18);
    } else {
      const bin = b.path[ROWS], n = bins[bin], x = L.left + bin * L.sx + 3 + (n % perRow) * pitch + pitch / 2, ty = L.bottom - 4 - Math.floor(n / perRow) * pitch;
      const fy0 = L.top + ROWS * L.sy - 6, fk = S.clamp((el - ROWS * hop) / 380), y = fy0 + (ty - fy0) * fk * fk;
      const xs = px(ROWS) + (x - px(ROWS)) * fk;
      ctx.globalAlpha = 1; ctx.drawImage(GS, xs - 9, y - 9, 18, 18);
      if (fk >= 1) { bins[bin]++; sampled++; balls.splice(i, 1); gN.textContent = S.fmt(sampled); }
    }
  }
  const tallest = Math.max(...bins.map(n => Math.ceil(n / perRow))) * pitch;
  if (tallest > maxH) for (let k = 0; k < BINS; k++) bins[k] = Math.floor(bins[k] / 2);
  for (let k = 0; k < BINS; k++) {
    for (let n = 0; n < bins[k]; n++) {
      const x = L.left + k * L.sx + 3 + (n % perRow) * pitch + pitch / 2, y = L.bottom - 4 - Math.floor(n / perRow) * pitch;
      ctx.globalAlpha = k <= 3 ? .9 : k <= 6 ? .6 : .4; const s = pitch * 1.9;
      ctx.drawImage(k <= 3 ? GS : TS, x - s / 2, y - s / 2, s, s);
    }
  }
  ctx.globalAlpha = 1; ctx.globalCompositeOperation = 'source-over';
  const mx = L.left + (17.6 / 5) * L.sx;
  ctx.setLineDash([4, 5]); ctx.strokeStyle = 'rgba(232,245,236,.55)'; ctx.beginPath(); ctx.moveTo(mx, L.binTop - 14); ctx.lineTo(mx, L.bottom); ctx.stroke(); ctx.setLineDash([]);
  ctx.fillStyle = '#E8F5EC'; ctx.font = '700 10px "JetBrains Mono", monospace'; ctx.textAlign = 'left'; ctx.fillText('P50 · 17.6s', mx + 6, L.binTop - 10);
});
})();
