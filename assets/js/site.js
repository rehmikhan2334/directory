/* CareCompass site interactions: sticky header, menus, mobile nav, reveals, counters, page loader */
(function () {
  var d = document, root = d.documentElement, body = d.body;
  root.classList.add('js');
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Sticky header shadow
  var hdr = d.getElementById('siteHeader');
  var onScroll = function () { if (hdr) hdr.classList.toggle('scrolled', window.scrollY > 8); };
  onScroll(); window.addEventListener('scroll', onScroll, { passive: true });

  // Mobile nav
  var tgl = d.querySelector('.nav-toggle');
  function setNav(open) { body.classList.toggle('nav-open', open); if (tgl) tgl.setAttribute('aria-expanded', open ? 'true' : 'false'); }
  if (tgl) tgl.addEventListener('click', function () { setNav(!body.classList.contains('nav-open')); });
  var bd = d.querySelector('.nav-backdrop'); if (bd) bd.addEventListener('click', function () { setNav(false); });
  var mobile = function () { return window.matchMedia('(max-width: 1080px)').matches; };

  // Dropdowns: hover on desktop, tap on mobile
  d.querySelectorAll('.nav-dd > .dd-trigger').forEach(function (a) {
    a.addEventListener('click', function (e) { if (mobile()) { e.preventDefault(); a.parentNode.classList.toggle('open'); } });
  });
  // User menu
  var um = d.querySelector('.user-menu'), umBtn = um && um.querySelector('.um-trigger');
  if (umBtn) {
    umBtn.addEventListener('click', function (e) { e.stopPropagation(); var o = !um.classList.contains('open'); um.classList.toggle('open', o); umBtn.setAttribute('aria-expanded', o); });
    d.addEventListener('click', function (e) { if (!um.contains(e.target)) { um.classList.remove('open'); umBtn.setAttribute('aria-expanded', 'false'); } });
  }
  d.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    setNav(false); if (um) um.classList.remove('open');
    d.querySelectorAll('.nav-dd.open').forEach(function (x) { x.classList.remove('open'); });
  });

  // Auto-reveal common blocks + stagger grids
  d.querySelectorAll('.section-head, .trust-bar, .cta, .newsletter, .home-faq, .article, .auth-box').forEach(function (el) { el.classList.add('reveal'); });
  d.querySelectorAll('main .grid, .city-chips, .state-grid').forEach(function (el) { if (!el.closest('.hero-studio')) el.classList.add('reveal-stagger'); });
  var els = d.querySelectorAll('.reveal, .reveal-stagger');
  if (reduce || !('IntersectionObserver' in window)) { els.forEach(function (el) { el.classList.add('in'); }); }
  else {
    var io = new IntersectionObserver(function (ents) { ents.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } }); }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    els.forEach(function (el) { io.observe(el); });
    // Safety: never leave content hidden
    setTimeout(function () { els.forEach(function (el) { if (el.getBoundingClientRect().top < window.innerHeight) el.classList.add('in'); }); }, 1200);
  }

  // Animated counters
  var counters = d.querySelectorAll('[data-count]');
  if (counters.length && !reduce && 'IntersectionObserver' in window) {
    var cio = new IntersectionObserver(function (ents) {
      ents.forEach(function (en) {
        if (!en.isIntersecting) return; cio.unobserve(en.target);
        var el = en.target, to = +el.dataset.count, t0 = performance.now();
        (function step(t) { var p = Math.min(1, (t - t0) / 1100); el.textContent = Math.round(to * (1 - Math.pow(1 - p, 3))).toLocaleString(); if (p < 1) requestAnimationFrame(step); })(t0);
      });
    }); counters.forEach(function (c) { cio.observe(c); });
  }

  // Thin page-load bar on navigation
  var bar = d.createElement('div'); bar.className = 'page-loader'; body.appendChild(bar);
  d.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]'); if (!a || a.target === '_blank' || e.metaKey || e.ctrlKey || a.hasAttribute('download')) return;
    var h = a.getAttribute('href'); if (!h || h.charAt(0) === '#' || /^(mailto|tel|javascript):/.test(h) || a.host !== location.host) return;
    bar.style.width = '70%';
  });
  window.addEventListener('pageshow', function () { bar.style.width = '0'; });
  d.addEventListener('submit', function () { bar.style.width = '70%'; });
})();
/* Newsletter: AJAX submit with success animation */
document.querySelectorAll('[data-nl] form').forEach(function (f) {
  f.addEventListener('submit', function (e) {
    e.preventDefault(); var b = f.querySelector('button'); b.disabled = true; b.textContent = '…';
    fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).then(function (d) {
        if (d.ok) { var box = f.parentNode; box.innerHTML = '<div class="nl-ok form-done"><i class="fa-solid fa-circle-check"></i> ' + d.msg.replace(/</g, '&lt;') + '</div>'; }
        else { b.disabled = false; b.textContent = 'Subscribe'; var n = f.parentNode.querySelector('.nl-note'); if (n) n.textContent = d.msg; }
      }).catch(function () { f.submit(); });
  });
});
