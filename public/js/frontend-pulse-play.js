(() => {
const S = window.PULSE, $ = S.$, $$ = S.$$;

// ---------- before / with wasnap: eleven apps → one queue ----------
(() => {
  const cx = $('#cx'), B = $('#cxB'), list = $('#uiList'), side = $('#uiSide'), openEl = $('#uiOpen'), doneEl = $('#uiDone');
  const bB = $('#cBefore'), bA = $('#cAfter'), apps = $('#cApps'), unr = $('#cUnread'), unl = $('#cUL'), rep = $('#cReply');
  const NM = ['Rahul M.', 'Maya P.', 'Leo F.', 'Ana S.', 'Kenji M.', 'Priya S.', 'Olga P.', 'Li W.', 'Sam C.', 'Jade K.', 'Omar H.', 'Dev P.', 'Rita W.', 'Arjun R.', 'Elena N.', 'Noor A.'];
  const dark = i => i === 7 || i === 9 || i === 10;
  const fmtW = s => { const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60); return h ? `${h}h ${String(m).padStart(2, '0')}m` : `${m}m`; };
  const cards = S.CH.map((c, i) => ({ c, i, unread: Math.round(8 + c.s * 260), rows: [0, 1, 2].map(k => ({ n: NM[(i * 3 + k) % NM.length], w: Math.round(900 + Math.random() * 12600) })).sort((a, b) => b.w - a.w) }));
  B.innerHTML = cards.map(o => `<div class="ac" style="--i:${o.i}"><div class="ac-h" style="background:${o.c.c};color:${dark(o.i) ? '#09110D' : '#fff'}"><span class="truncate">${o.c.n}</span><b class="ac-badge" id="acb${o.i}">${o.unread}</b></div>${o.rows.map((r, k) => `<div class="ac-r"><i>${r.n.split(' ').map(w => w[0]).join('')}</i><span>${r.n}</span><em id="acw${o.i}_${k}">${fmtW(r.w)}</em></div>`).join('')}<div class="ac-f">Oldest waiting <b id="aco${o.i}">${fmtW(o.rows[0].w)}</b></div></div>`).join('')
    + '<div class="ac ac-x" style="--i:11"><div class="ac-h" style="background:#09110D;color:#fff"><span>Your team today</span></div><div class="ac-s"><div><b id="acSw">312</b><span>Context switches</span></div><div><b>38</b><span>Missed after hours</span></div><div><b>4h 12m</b><span>Avg first reply</span></div></div></div>';
  const cardEls = $$('.ac', B).slice(0, 11);
  const opens = S.CH.map(c => Math.max(1, Math.round(c.s * 64)));
  side.innerHTML = '<div class="ml !text-[9px] text-pk/45 px-2 mb-2">Views</div>'
    + [['All conversations', 64], ['Assigned to me', 12], ['Unassigned', 0], ['VIP', 7]].map(([n, v], i) => `<div class="flex justify-between px-2 py-1.5 rounded-lg ${i ? '' : 'bg-pk text-paper'}"><span>${n}</span><span class="${i ? 'text-pk/50' : ''}">${v}</span></div>`).join('')
    + '<div class="ml !text-[9px] text-pk/45 px-2 mt-4 mb-2">Channels</div>'
    + S.CH.map((c, i) => `<div class="flex items-center justify-between px-2 py-1"><span class="flex items-center gap-2 min-w-0"><i class="w-2 h-2 rounded-full shrink-0" style="background:${c.c}"></i><span class="truncate">${c.n}</span></span><span class="text-pk/50 font-mono text-[11px]">${opens[i]}</span></div>`).join('');
  const POOL = [['IG', 'Maya Patel', 'Is the linen shirt still in M?', 'VIP', 'DK'], ['WA', 'Rahul Mehta', 'Can I change my delivery address?', 'AI drafted', 'AR'], ['TG', 'Leo Fischer', 'Invoice #2291 received, thanks!', '', 'DK'], ['FB', 'Ana Souza', 'Do you ship to Lisbon?', 'AI drafted', 'SM'], ['LN', 'Kenji Mori', 'Saturday fitting confirmed', '', 'AR'], ['QR', 'Priya Shah', 'Order #4821, where is it?', 'Urgent', 'DK'], ['VB', 'Olga Petrova', 'Do you offer gift wrapping?', 'AI drafted', 'SM'], ['WX', 'Li Wei', 'Bulk order for 40 units', 'B2B', 'AR'], ['TW', 'Sam Carter', 'Reschedule my delivery please', '', 'DK'], ['TT', 'Jade Kim', 'Saw your video, what is the price?', 'Lead', 'SM'], ['WA', 'Omar Haddad', 'Payment failed twice', 'Urgent', 'AR'], ['SM', '+1 415 ··· 0192', 'Yes, confirm my appointment', '', 'AI']];
  const AG = { DK: '#09110D', AR: '#087A42', SM: '#6D5BD0', AI: '#25D366' };
  let pi = 0, done = 1284;
  const fmtS = s => Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
  function rowEl(r, s, i) {
    const ci = S.CH.findIndex(c => c.k === r[0]), c = S.CH[ci], el = document.createElement('div');
    el.className = 'ui-r'; el.style.setProperty('--i', i); el._s = s;
    const tc = r[3] === 'Urgent' ? 'hot' : r[3] === 'AI drafted' ? 'ai' : '';
    el.innerHTML = `<span class="ui-ch" style="background:${c.c};color:${dark(ci) ? '#09110D' : '#fff'}">${c.k}</span><div class="min-w-0"><div class="text-[13.5px] font-semibold truncate">${r[1]}</div><div class="text-[12.5px] text-pk/55 truncate">${r[2]}</div></div><div class="flex items-center gap-2.5 shrink-0">${r[3] ? `<span class="ui-tag ${tc}">${r[3]}</span>` : ''}<span class="ui-ag" style="background:${AG[r[4]]}">${r[4]}</span><span class="ui-sla">${fmtS(s)}</span></div>`;
    return el;
  }
  [52, 46, 38, 31, 22, 14, 6].forEach((s, i) => list.appendChild(rowEl(POOL[pi++ % POOL.length], s, i)));
  let mode = 0, auto = true, lastSw = 0, seen = false, focusEl = null, sw = 312;
  const upd = () => { unr.textContent = mode ? '0' : S.fmt(cards.reduce((a, o) => a + o.unread, 0)); };
  function measure() {
    const W = cx.clientWidth, H = cx.clientHeight;
    $$('.ac', B).forEach(el => { el.style.setProperty('--dx', (W / 2 - (el.offsetLeft + el.offsetWidth / 2)) + 'px'); el.style.setProperty('--dy', (H / 2 - (el.offsetTop + el.offsetHeight / 2)) + 'px'); });
  }
  function setMode(v, user) {
    if (user) auto = false;
    measure(); mode = v; cx.dataset.m = v; lastSw = performance.now();
    bB.classList.toggle('on', !v); bA.classList.toggle('on', !!v);
    apps.textContent = v ? '1' : '11'; rep.textContent = v ? '41s' : '4h 12m';
    unl.textContent = v ? 'Missed' : 'Unread'; unr.style.color = v ? '#087A42' : '#C81E1E'; upd();
  }
  bB.addEventListener('click', () => setMode(0, true)); bA.addEventListener('click', () => setMode(1, true));
  upd();
  setInterval(() => {
    cards.forEach(o => o.rows.forEach((r, k) => { r.w++; const e = $('#acw' + o.i + '_' + k); if (e) e.textContent = fmtW(r.w); }));
    cards.forEach(o => { const e = $('#aco' + o.i); if (e) e.textContent = fmtW(o.rows[0].w); });
    $$('.ui-r', list).forEach(el => { if (el.classList.contains('done')) return; el._s++; const sl = el.querySelector('.ui-sla'); sl.textContent = fmtS(el._s); sl.classList.toggle('warn', el._s >= 60); });
  }, 1000);
  setInterval(() => {
    if (mode || !S.vis(cx)) return;
    const o = cards[S.pickCh()]; o.unread += 1 + (Math.random() * 3 | 0);
    const b = $('#acb' + o.i); b.textContent = o.unread; b.classList.remove('bump'); b.offsetWidth; b.classList.add('bump'); upd();
  }, 800);
  setInterval(() => {
    if (mode || !S.vis(cx)) return;
    if (focusEl) focusEl.classList.remove('focus');
    focusEl = cardEls[Math.random() * cardEls.length | 0]; focusEl.classList.add('focus');
    sw++; $('#acSw').textContent = S.fmt(sw);
  }, 1100);
  setInterval(() => {
    if (!mode || !S.vis(cx)) return;
    list.appendChild(Object.assign(rowEl(POOL[pi++ % POOL.length], 0, 0), {})).classList.add('new');
    const top = [...list.children].find(el => !el.classList.contains('done'));
    if (top) {
      const sl = top.querySelector('.ui-sla'); sl.textContent = '✓✓ replied'; sl.classList.remove('warn'); sl.classList.add('ok'); top.classList.add('hl');
      setTimeout(() => { top.classList.add('done'); setTimeout(() => top.remove(), 500); }, 700);
      done++; doneEl.textContent = S.fmt(done);
    }
  }, 2400);
  setInterval(() => {
    const v = S.vis(cx, -120);
    if (v && !seen) { seen = true; lastSw = performance.now(); }
    if (auto && v && performance.now() - lastSw > (mode ? 6500 : 6000)) setMode(mode ? 0 : 1);
  }, 250);
  let rt; addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(measure, 160); });
})();

// ---------- talk to the flow ----------
(() => {
  const th = $('#fbThread'), qb = $('#fbQ'), st = $('#fbS'), fgS = $('#fgS'), dots = $('#fgDots'), sec = $('#flows');
  let timers = [], started = false;
  const later = (ms, f) => timers.push(setTimeout(f, ms));
  function add(html, cls) { const el = document.createElement('div'); el.className = cls; el.innerHTML = html; th.appendChild(el); while (th.children.length > 8) th.firstElementChild.remove(); return el; }
  const bot = (txt, extra = '', label = S.BRAND + ' bot') => add(`<span class="lb">${label}</span>${txt}<span class="mt">${S.now()}</span>`, 'bb in ' + extra);
  const me = txt => { const el = add(`${txt}<span class="mt">${S.now()}<i class="tk">${S.TK2}</i></span>`, 'bb out'); setTimeout(() => el.classList.add('read'), 900); };
  const sys = txt => add(txt, 'bsys');
  const typing = () => add('<i></i><i></i><i></i>', 'bb typing in');
  function light(nodes = [], edges = []) {
    nodes.forEach(n => $('#' + n).classList.add('on'));
    edges.forEach(e => { $('#' + e).classList.add('on'); const c = document.createElementNS('http://www.w3.org/2000/svg', 'circle'); c.setAttribute('r', '5'); c.setAttribute('class', 'fdot'); c.innerHTML = `<animateMotion dur="1.1s" repeatCount="indefinite"><mpath href="#${e}"/></animateMotion>`; dots.appendChild(c); });
  }
  function q(opts) { qb.innerHTML = ''; opts.forEach(([label, fn]) => { const b = document.createElement('button'); b.className = 'qr'; b.textContent = label; b.addEventListener('click', () => { qb.innerHTML = '<span class="text-[13px] text-fg/40">…</span>'; fn(label); }); qb.appendChild(b); }); }
  function say(lines, done) { let t = 0; lines.forEach(([ms, f]) => { t += ms; later(t, f); }); later(t + 50, done || (() => {})); }
  function reset() {
    timers.forEach(clearTimeout); timers = []; th.innerHTML = ''; dots.innerHTML = '';
    $$('#fg .nd, #fg .ed').forEach(n => n.classList.remove('on'));
    qb.innerHTML = '<span class="text-[13px] text-fg/40">Waiting for the bot…</span>'; fgS.lastChild.textContent = 'Running'; st.textContent = 'WhatsApp Business · online';
    let ty;
    say([
      [300, () => light(['n0'])],
      [700, () => { light(['n1'], ['e01']); ty = typing(); st.textContent = 'typing…'; }],
      [1100, () => { ty.remove(); bot('Hi Maya, your linen shirt in size M is still waiting in your cart.'); }],
      [900, () => bot('<img src="https://images.unsplash.com/photo-1596755094514-f87e34085b2e?w=500&q=70" alt="Linen shirt"><div class="pt-2 px-1"><div class="font-semibold text-[13px]">Linen shirt · Sand · M</div><div class="text-[12px] text-fg/55">$48.00 · 3 left</div></div>', 'bcard')],
      [900, () => { bot('Want to finish checkout?'); st.textContent = 'WhatsApp Business · online'; }]
    ], () => q([['Yes, checkout', pay], ['Any discount?', disc], ['Talk to a human', human]]));
  }
  function end() { fgS.lastChild.textContent = 'Completed'; q([['Restart the flow', reset]]); }
  function pay(l) {
    me(l); let ty;
    say([[600, () => { light(['n2'], ['e12']); ty = typing(); }], [900, () => { ty.remove(); bot('Here is your secure checkout link.<span class="bpay">Pay $48.00</span>'); }], [1500, () => sys('Payment received · $48.00')], [500, () => light(['n5'], ['e25'])], [700, () => bot('Paid. It ships today and tracking will land right here.')]], end);
  }
  function disc(l) {
    me(l); let ty;
    say([[600, () => { light(['n3'], ['e13']); ty = typing(); st.textContent = 'AI is checking…'; }], [1500, () => { ty.remove(); st.textContent = 'WhatsApp Business · online'; light(['n6'], ['e36']); bot('You are one of our VIPs. Here is 10% off: <b>LINEN10</b>'); }]], () => q([['Use the code', l2 => { me(l2); say([[700, () => { light(['n2', 'n5'], ['e65']); sys('Payment received · $43.20'); }], [700, () => bot('Done. You saved $4.80. It ships today.')]], end); }]]));
  }
  function human(l) {
    me(l);
    say([[600, () => { light(['n4'], ['e14']); sys('Routing to the right agent…'); }], [1300, () => { light(['n7'], ['e47']); sys('Dana joined · 41s'); }], [900, () => bot('Hi Maya, Dana here. Happy to help with your order. What would you like to change?', 'agent', 'Dana · Agent')]], end);
  }
  $('#fbReset').addEventListener('click', reset);
  const chk = () => { if (!started && S.vis(sec, -200)) { started = true; reset(); } };
  addEventListener('scroll', chk, { passive: true }); setInterval(chk, 700); chk();
})();

// ---------- click-to-broadcast wave ----------
(() => {
  const cv = $('#wave'), sec = $('#broadcast'), note = $('#wvNote');
  const E = { s: $('#wvS'), d: $('#wvD'), r: $('#wvR'), b: $('#wvB'), v: $('#wvV') };
  const AUD = 50000, SPD = { safe: 12, bal: 28, turbo: 62 };
  let ctx, W, H, P, cols, rows, N, ox, oy, jd, jr, wr, wb, run = null, pace = 'bal', last = 0, auto = true, lastRun = 0;
  function build() {
    const f = S.fit(cv, 1.5); ctx = f.ctx; W = f.w; H = f.h; P = W < 640 ? 11 : 14;
    cols = Math.floor(W / P); rows = Math.floor(H / P); N = cols * rows; ox = (W - (cols - 1) * P) / 2; oy = (H - (rows - 1) * P) / 2;
    jd = new Float32Array(N); jr = new Float32Array(N); wr = new Uint8Array(N); wb = new Uint8Array(N);
    for (let i = 0; i < N; i++) { jd[i] = .3 + Math.random() * .5; jr[i] = .7 + Math.random() * 1.8; wr[i] = Math.random() < .862 ? 1 : 0; wb[i] = Math.random() < .006 ? 1 : 0; }
  }
  function launch(gx, gy) { run = { gx, gy, t0: performance.now(), sp: SPD[pace], turbo: pace === 'turbo', thrT: 0, thrR: 0, blocked: 0 }; auto = false; note.style.color = ''; note.textContent = `Sending at ${pace === 'safe' ? '10' : pace === 'bal' ? '25' : '60'} msg/s · quality rating HIGH`; }
  $$('#wvPace button').forEach(b => b.addEventListener('click', e => { e.stopPropagation(); $$('#wvPace button').forEach(x => x.classList.toggle('on', x === b)); pace = b.dataset.p; note.style.color = ''; note.textContent = pace === 'turbo' ? 'Turbo: fastest, with auto-throttle if the block rate passes 0.2%.' : pace === 'safe' ? 'Safe: ideal for new or recently warmed numbers.' : 'Balanced keeps your rating green at scale.'; }));
  sec.addEventListener('pointerdown', e => { if (e.target.closest('button,a,#wvPace')) return; if (!ctx) return; const r = cv.getBoundingClientRect(); launch((e.clientX - r.left - ox) / P, (e.clientY - r.top - oy) / P); });
  S.onFrame(t => {
    last = t;
    if (!S.vis(sec, 0)) return;
    if (!ctx) { build(); lastRun = t; }
    if (auto && !run && t - lastRun > 1400) { launch(cols * .5, rows * .62); auto = true; }
    const el = run ? (t - run.t0) / 1000 : 0;
    let rad = 0;
    if (run) {
      if (run.thrT && el > run.thrT) rad = run.thrR + (el - run.thrT) * SPD.bal; else rad = el * run.sp;
    }
    const sentAt = d => !run ? Infinity : (run.thrT && d > run.thrR) ? run.thrT + (d - run.thrR) / SPD.bal : d / run.sp;
    ctx.clearRect(0, 0, W, H);
    const groups = [[], [], [], [], []]; let cs = 0, cd = 0, cr = 0, cb = 0;
    for (let y = 0; y < rows; y++) for (let x = 0; x < cols; x++) {
      const i = y * cols + x;
      if (!run) { groups[0].push(i, 0); continue; }
      const d = Math.hypot(x - run.gx, y - run.gy), ts = sentAt(d);
      if (el < ts) { groups[0].push(i, 0); continue; }
      cs++;
      const age = el - ts;
      if (run.turbo && wb[i] && (!run.thrT || ts < run.thrT)) { cb++; groups[4].push(i, age); continue; }
      if (age < jd[i]) { groups[1].push(i, age); continue; }
      cd++;
      if (wr[i] && age > jd[i] + jr[i]) { cr++; groups[3].push(i, age); } else groups[2].push(i, age);
    }
    const col = ['rgba(232,245,236,.12)', 'rgba(232,245,236,.7)', '#25D366', '#53BDEB', '#FF4D4D'];
    for (let g = 0; g < 5; g++) {
      const a = groups[g]; ctx.fillStyle = col[g];
      for (let k = 0; k < a.length; k += 2) {
        const i = a[k], age = a[k + 1], x = ox + (i % cols) * P, y = oy + Math.floor(i / cols) * P;
        let s = g === 0 ? 2.4 : P * .42; if (g === 1 && age < .18) s = P * (.42 + (.18 - age) * 3);
        if (g === 4) s = P * .55;
        ctx.fillRect(x - s / 2, y - s / 2, s, s);
      }
    }
    if (run && rad > 0 && rad < Math.hypot(cols, rows)) {
      ctx.strokeStyle = 'rgba(37,211,102,.55)'; ctx.lineWidth = 2; ctx.shadowColor = '#25D366'; ctx.shadowBlur = 18;
      ctx.beginPath(); ctx.arc(ox + run.gx * P, oy + run.gy * P, rad * P, 0, 6.2832); ctx.stroke(); ctx.shadowBlur = 0;
    }
    if (run) {
      const k = AUD / N, br = cs ? cb / cs : 0;
      if (run.turbo && !run.thrT && cs > 60 && br > .002) { run.thrT = el; run.thrR = rad; note.style.color = '#FF4D4D'; note.textContent = `Block rate hit ${(br * 100).toFixed(2)}% · auto-throttled to 25 msg/s · quality rating protected`; }
      E.s.textContent = S.fmt(cs * k); E.d.textContent = S.fmt(cd * k); E.r.textContent = S.fmt(cr * k); E.b.textContent = (br * 100).toFixed(2) + '%'; E.v.textContent = '$' + S.fmt(cr * k * 2.32);
      E.b.style.color = br > .002 ? '#FF4D4D' : '';
      if (cs === N && cr + cb >= (cd - (cd - cr)) && el > sentAt(Math.hypot(cols, rows)) + 3.2) { if (!run.done) { run.done = true; lastRun = t; if (!note.textContent.startsWith('Block')) { note.style.color = '#25D366'; note.textContent = 'Wave complete · click anywhere to send again'; } } }
    }
  });
  let rt; addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(() => { if (ctx) { build(); run = null; } }, 180); });
})();

// ---------- money kept + calculator ----------
(() => {
  const kept = S.odo($('#kept'));
  const kTick = () => { const s = (Date.now() - S.t0) / 1000; kept((s * .9764).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })); }; setTimeout(kTick, 300); setInterval(kTick, 1000);
  const ag = $('#svAg'), ms = $('#svMs');
  const sv = () => { const a = +ag.value, m = +ms.value; $('#svAgV').textContent = a; $('#svMsV').textContent = S.fmt(m); $('#svY').textContent = '$' + S.fmt((a * 25 + m * .01) * 12); };
  ag.addEventListener('input', sv); ms.addEventListener('input', sv); sv();
})();

// ---------- FAQ as a chat ----------
(() => {
  const th = $('#faqThread'), st = $('#faqS');
  const ANS = [
    'Cloud API is Meta\'s official hosted business API, with the verified checkmark and high-volume template broadcasts. QR pairing links any physical phone in about 30 seconds by scanning a code, with no business verification and no per-conversation charges.',
    'Yes. Official Cloud API numbers and multi-device QR sessions run side by side in one workspace, and you choose which number sends each broadcast or reply.',
    'The admin key is reserved for design tools like "Build flow with AI". When a live customer message reaches an AI node, the workspace\'s own key is required. Without one, execution is blocked, so the admin balance is never drained.',
    'Yes. Your official WABA number, verified badge and approved templates move over with zero downtime through Meta\'s one-step Embedded Signup.'
  ];
  let busy = false;
  const add = (html, cls) => { const el = document.createElement('div'); el.className = cls; el.innerHTML = html; th.appendChild(el); while (th.children.length > 7) th.firstElementChild.remove(); return el; };
  add(`<span class="lb">${S.BRAND} support</span>Hi! Ask me anything about channels, keys or migration.<span class="mt">${S.now()}</span>`, 'bb in');
  $$('.fq').forEach(b => b.addEventListener('click', () => {
    if (busy) return; busy = true; b.classList.add('used');
    const o = add(`${b.textContent}<span class="mt">${S.now()}<i class="tk">${S.TK2}</i></span>`, 'bb out');
    let ty;
    setTimeout(() => { o.classList.add('read'); ty = add('<i></i><i></i><i></i>', 'bb typing in'); st.textContent = 'typing…'; }, 700);
    setTimeout(() => { ty.remove(); st.textContent = 'typically replies in 18 seconds'; add(`<span class="lb">${S.BRAND} support</span>${ANS[+b.dataset.a]}<span class="mt">${S.now()}</span>`, 'bb in'); busy = false; }, 1900);
  }));
})();

// ---------- gateway status ----------
(() => {
  const gw = $('#gw');
  gw.innerHTML = S.CH.map((c, i) => `<div class="flex items-center justify-between gap-2 rounded-xl border border-fg/10 px-3 py-2.5"><span class="flex items-center gap-2 text-[12px] font-semibold"><i class="w-2 h-2 rounded-full" style="background:${c.c}"></i>${c.k}</span><span class="font-mono text-[11px] text-fg/55" id="gw${i}">—</span></div>`).join('');
  const upd = () => S.CH.forEach((c, i) => { $('#gw' + i).textContent = (18 + Math.round(Math.random() * 40)) + 'ms'; });
  upd(); setInterval(upd, 1600);
})();
})();
