/* Shared by the Classic, Modern and Pulse Features + About pages.
 *  - Jump bar: highlights the feature area in view ([data-ft-tab] <-> [data-ft-area])
 *    and keeps the active tab scrolled into view on narrow screens.
 *  - Stagger: items inside an area slide in one after another ([data-ft-item]).
 *  - Count-up: numbers marked [data-ft-count] roll up from 0 when they appear,
 *    keeping any prefix/suffix ($, M, %, s, commas).
 * Every block guards for its elements, so it is safe on any page. */
(() => {
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ---- jump bar ----
  const tabs = $$('[data-ft-tab]');
  const areas = $$('[data-ft-area]');
  if (tabs.length && areas.length) {
    const setOn = (key) => tabs.forEach((t) => {
      const on = t.dataset.ftTab === key;
      t.classList.toggle('on', on);
      if (on && t.parentElement && t.parentElement.scrollWidth > t.parentElement.clientWidth) {
        t.parentElement.scrollTo({ left: t.offsetLeft - 24, behavior: reduce ? 'auto' : 'smooth' });
      }
    });
    const io = new IntersectionObserver((entries) => {
      entries.forEach((e) => { if (e.isIntersecting) setOn(e.target.dataset.ftArea); });
    }, { rootMargin: '-45% 0px -50% 0px' });
    areas.forEach((a) => io.observe(a));
  }

  // ---- staggered items ----
  const items = $$('[data-ft-item]');
  if (items.length) {
    items.forEach((el) => {
      const i = [...el.parentElement.children].indexOf(el);
      el.style.transitionDelay = reduce ? '0ms' : (Math.min(i, 10) * 70) + 'ms';
    });
    const io2 = new IntersectionObserver((entries, obs) => {
      entries.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('ft-in'); obs.unobserve(e.target); } });
    }, { rootMargin: '0px 0px -8% 0px' });
    items.forEach((el) => io2.observe(el));
  }

  // ---- count-up ----
  const counts = $$('[data-ft-count]');
  if (counts.length) {
    const run = (el) => {
      const raw = el.textContent.trim();
      const m = raw.match(/^([^\d]*)([\d,]+(?:\.\d+)?)(.*)$/);
      if (!m || reduce) return;
      const [, pre, num, post] = m;
      const to = parseFloat(num.replace(/,/g, ''));
      const dec = (num.split('.')[1] || '').length;
      const comma = num.includes(',');
      const t0 = performance.now(), D = 1400;
      const step = (t) => {
        const k = Math.min(1, (t - t0) / D), v = to * (1 - Math.pow(1 - k, 3));
        let s = v.toFixed(dec);
        if (comma) s = Number(s).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec });
        el.textContent = pre + s + post;
        if (k < 1) requestAnimationFrame(step); else el.textContent = raw;
      };
      requestAnimationFrame(step);
    };
    const io3 = new IntersectionObserver((entries, obs) => {
      entries.forEach((e) => { if (e.isIntersecting) { run(e.target); obs.unobserve(e.target); } });
    }, { threshold: 0.6 });
    counts.forEach((el) => io3.observe(el));
  }
})();
