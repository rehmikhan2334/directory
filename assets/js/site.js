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

/* Custom category dropdown for the hero search (enhances the native <select>) */
(function () {
  document.querySelectorAll('[data-ks-select]').forEach(function (field) {
    var sel = field.querySelector('select'), label = field.querySelector('b');
    if (!sel) return;
    var allText = label.textContent;
    var btn = document.createElement('button');
    btn.type = 'button'; btn.className = 'ks-btn';
    btn.setAttribute('aria-haspopup', 'listbox'); btn.setAttribute('aria-expanded', 'false');
    btn.innerHTML = '<em></em><i class="fa-solid fa-chevron-down" aria-hidden="true"></i>';
    var menu = document.createElement('ul');
    menu.className = 'ks-menu'; menu.setAttribute('role', 'listbox'); menu.tabIndex = -1;
    var items = [];
    Array.prototype.forEach.call(sel.options, function (o, i) {
      var li = document.createElement('li');
      li.setAttribute('role', 'option'); li.dataset.value = o.value; li.id = 'ksopt-' + i;
      var ic = o.value === '' ? 'fa-solid fa-border-all' : (o.dataset.icon || 'fa-solid fa-stethoscope');
      li.innerHTML = '<span class="ks-ic"><i class="' + ic + '"></i></span><span class="ks-txt"></span><i class="fa-solid fa-check ks-tick" aria-hidden="true"></i>';
      li.querySelector('.ks-txt').textContent = o.value === '' ? 'All categories' : o.text;
      li.addEventListener('click', function () { choose(i); close(); btn.focus(); });
      li.addEventListener('mousemove', function () { hl(i); });
      menu.appendChild(li); items.push(li);
    });
    sel.hidden = true; sel.tabIndex = -1;
    sel.parentNode.appendChild(btn); field.appendChild(menu);
    field.classList.add('enhanced');
    var cur = 0;
    function hl(i) { items.forEach(function (li, k) { li.classList.toggle('hl', k === i); }); cur = i; menu.setAttribute('aria-activedescendant', items[i].id); }
    function choose(i) {
      sel.selectedIndex = i;
      items.forEach(function (li, k) { li.classList.toggle('sel', k === i); li.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
      var o = sel.options[i];
      label.textContent = o.value === '' ? allText : o.text;
      btn.querySelector('em').textContent = o.value === '' ? o.text : 'Category selected';
      field.classList.toggle('has-val', o.value !== '');
    }
    function open() { field.classList.add('open'); btn.setAttribute('aria-expanded', 'true'); hl(sel.selectedIndex); var a = items[sel.selectedIndex]; if (a) menu.scrollTop = a.offsetTop - 60; }
    function close() { field.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
    choose(sel.selectedIndex);
    btn.addEventListener('click', function (e) { e.stopPropagation(); field.classList.contains('open') ? close() : open(); });
    field.addEventListener('click', function (e) { if (e.target === field || e.target.tagName === 'B' || e.target.classList.contains('fa-table-cells-large')) { e.stopPropagation(); open(); btn.focus(); } });
    btn.addEventListener('keydown', function (e) {
      var isOpen = field.classList.contains('open');
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault(); if (!isOpen) return open();
        hl((cur + (e.key === 'ArrowDown' ? 1 : items.length - 1)) % items.length);
        items[cur].scrollIntoView({ block: 'nearest' });
      } else if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault(); if (isOpen) { choose(cur); close(); } else open();
      } else if (e.key === 'Escape' || e.key === 'Tab') close();
    });
    document.addEventListener('click', function (e) { if (!field.contains(e.target)) close(); });
  });

  document.querySelectorAll('.ks-loc').forEach(function (f) {
    var inp = f.querySelector('input'), x = f.querySelector('.ks-clear');
    if (!inp || !x) return;
    function upd() { x.hidden = !inp.value; }
    inp.addEventListener('input', upd); upd();
    x.addEventListener('click', function () { inp.value = ''; upd(); inp.focus(); });
  });
})();

/* Smart sticky sidebars: short sidebars stick below the header; tall ones scroll with the page
   and stick when their top or bottom edge is reached. They stop at the end of their column. */
(function () {
  var SEL = '.layout-sidebar > aside, .results-layout > .filters, .acct-side, .order-summary, .state-panel, .faq-nav';
  var items = [], last = window.scrollY, GAP = 20;
  function headerH() {
    var h = document.querySelector('.site-header');
    if (!h) return 0;
    var cs = getComputedStyle(h);
    return (cs.position === 'sticky' || cs.position === 'fixed') ? h.getBoundingClientRect().height : 0;
  }
  function setup() {
    items = [];
    var wide = window.innerWidth > 992;
    document.querySelectorAll(SEL).forEach(function (el) {
      el.classList.toggle('ka-sticky', wide);
      el.style.top = '';
      if (wide) items.push({ el: el, top: null });
    });
    update(true);
  }
  function update(reset) {
    var y = window.scrollY, d = y - last, hh = headerH(), vh = window.innerHeight;
    last = y;
    items.forEach(function (it) {
      var h = it.el.offsetHeight, maxTop = hh + GAP, minTop = Math.min(maxTop, vh - h - GAP);
      if (reset || it.top === null) it.top = maxTop;
      if (minTop >= maxTop) it.top = maxTop;                       // fits on screen: simple sticky
      else it.top = Math.max(minTop, Math.min(maxTop, it.top - d)); // taller than screen: follow scroll
      it.el.style.top = Math.round(it.top) + 'px';
    });
  }
  var ticking = false;
  window.addEventListener('scroll', function () {
    if (!ticking) { ticking = true; requestAnimationFrame(function () { update(false); ticking = false; }); }
  }, { passive: true });
  var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(setup, 120); });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setup); else setup();
  window.addEventListener('load', function () { update(true); });
})();
