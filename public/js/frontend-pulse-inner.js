/* Pulse theme — inner pages (features, pricing, about, contact, blog, legal).
 * frontend-modern.js handles reveal, counters, FAQ and the mobile menu for the
 * Modern markup these pages reuse; this only adds the Pulse header's
 * scrolled state, which on the home page comes from frontend-pulse-core.js. */
(() => {
  const nav = document.getElementById('navBar');
  if (!nav) return;
  const onS = () => nav.classList.toggle('scrolled', scrollY > 30);
  addEventListener('scroll', onS, { passive: true });
  onS();
})();
