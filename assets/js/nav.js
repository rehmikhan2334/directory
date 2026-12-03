/* =========================================================
   Fast page navigation (AJAX)
   Links and search/filter forms load the next page in the background and swap only <main>,
   so the header, CSS, fonts and scripts are not downloaded and parsed again.
   Pages are also pre-loaded when you hover / touch a link, so most clicks feel instant.
   Anything unusual (dashboards, logout, files, other sites, errors) falls back to a normal page load.
   Add data-no-ajax to a link or form to always use a normal load.
   ========================================================= */
(function () {
  var d = document, w = window;
  if (!w.fetch || !w.history || !history.pushState || !w.DOMParser || !w.URL) return;
  var main = d.querySelector('main');
  if (!main || !d.getElementById('siteHeader')) return;

  var base = d.documentElement.getAttribute('data-base') || '';
  var SKIP = /^\/(admin|account|user)(\/|$)|^\/(logout|checkout|payment-success|payment-failed|stripe-webhook|sitemap|robots|chat|fav|suggest|subscribe|impersonate|stop_impersonate)(\.php|\.txt|\.xml)?$/i;
  var FILE = /\.(pdf|xml|txt|zip|csv|jpe?g|png|webp|gif|svg|mp4|docx?|xlsx?)$/i;
  var cache = {}, CACHE_MS = 20000, navId = 0, ctrl = null;

  /* ---------- helpers ---------- */
  function pathOf(u) { var p = u.pathname; if (base && p.indexOf(base) === 0) p = p.slice(base.length) || '/'; return p; }
  function eligibleUrl(href) {
    var u; try { u = new URL(href, location.href); } catch (e) { return null; }
    if (u.origin !== location.origin || !/^https?:$/.test(u.protocol)) return null;
    var p = pathOf(u);
    if (SKIP.test(p) || FILE.test(p)) return null;
    return u;
  }
  function eligibleLink(a) {
    if (!a || !a.href || a.hasAttribute('download') || a.hasAttribute('data-no-ajax')) return null;
    if (a.target && a.target !== '_self') return null;
    var raw = a.getAttribute('href') || '';
    if (raw.charAt(0) === '#' || /^(mailto|tel|sms|javascript):/i.test(raw)) return null;
    var u = eligibleUrl(a.href); if (!u) return null;
    // same page, only the #hash changes → let the browser scroll
    if (u.hash && u.pathname === location.pathname && u.search === location.search) return null;
    return u;
  }
  function formUrl(form, submitter) {
    if ((form.getAttribute('method') || 'get').toLowerCase() !== 'get' || form.hasAttribute('data-no-ajax')) return null;
    if (form.target && form.target !== '_self') return null;
    var u = eligibleUrl(form.getAttribute('action') || location.href); if (!u) return null;
    var fd; try { fd = new FormData(form, submitter || undefined); } catch (e) { fd = new FormData(form); if (submitter && submitter.name) fd.append(submitter.name, submitter.value); }
    var q = new URLSearchParams();
    fd.forEach(function (v, k) { if (typeof v === 'string') q.append(k, v); });
    u.search = q.toString(); u.hash = '';
    return u;
  }

  /* ---------- progress bar ---------- */
  var bar = d.createElement('div'); bar.className = 'page-loader'; d.body.appendChild(bar);
  var barT;
  function barStart() { clearTimeout(barT); barT = setTimeout(function () { bar.style.transition = 'none'; bar.style.opacity = '1'; bar.style.width = '0'; bar.offsetWidth; bar.style.transition = ''; bar.style.width = '70%'; }, 120); }
  function barDone() { clearTimeout(barT); if (bar.style.width && bar.style.width !== '0px' && bar.style.width !== '0') { bar.style.width = '100%'; setTimeout(function () { bar.style.opacity = '0'; bar.style.width = '0'; }, 250); } }

  /* ---------- fetch (with short-lived cache for prefetched pages) ---------- */
  function load(url, signal) {
    var key = url.split('#')[0], c = cache[key];
    if (c && Date.now() - c.t < CACHE_MS) { delete cache[key]; return c.p; }
    return fetchPage(key, signal);
  }
  function fetchPage(key, signal) {
    return fetch(key, { credentials: 'same-origin', headers: { 'X-Requested-With': 'ka-nav' }, signal: signal })
      .then(function (r) {
        var type = r.headers.get('content-type') || '';
        if (type.indexOf('text/html') < 0 || (r.status >= 500)) throw new Error('not-html');
        return r.text().then(function (html) { return { html: html, url: r.url || key, status: r.status }; });
      });
  }
  function prefetch(u) {
    var key = u.href.split('#')[0];
    if (key === location.href.split('#')[0] || (cache[key] && Date.now() - cache[key].t < CACHE_MS)) return;
    var keys = Object.keys(cache); if (keys.length > 15) delete cache[keys[0]];
    var p = fetchPage(key); p.catch(function () { delete cache[key]; });
    cache[key] = { t: Date.now(), p: p };
  }

  /* ---------- timers started by page scripts are stopped when leaving the page ---------- */
  function stopPageTimers() {
    (w.__kaTimers || []).forEach(function (id) { clearInterval(id); });
    if (w.__kaTimers) w.__kaTimers.length = 0;
  }

  /* ---------- run <script> tags inside the new content, in order ---------- */
  function runScripts(scope) {
    var list = Array.prototype.slice.call(scope.querySelectorAll('script'));
    return list.reduce(function (chain, old) {
      return chain.then(function () {
        if (old.type && !/javascript|module|^$/.test(old.type)) return; // e.g. application/ld+json
        return new Promise(function (res) {
          var s = d.createElement('script');
          for (var i = 0; i < old.attributes.length; i++) s.setAttribute(old.attributes[i].name, old.attributes[i].value);
          if (old.src) { s.onload = s.onerror = res; } else { s.textContent = old.textContent; }
          old.parentNode.replaceChild(s, old);
          if (!old.src) res();
        });
      });
    }, Promise.resolve());
  }

  function setMeta(sel, attr, val) { var el = d.head.querySelector(sel); if (el && val != null) el.setAttribute(attr, val); }

  /* ---------- navigate ---------- */
  function go(href, opt) {
    opt = opt || {};
    var u = (href instanceof URL) ? href : eligibleUrl(href);
    if (!u) { location.href = href; return; }
    var url = u.href, id = ++navId;
    if (ctrl) ctrl.abort();
    ctrl = w.AbortController ? new AbortController() : null;
    if (opt.push !== false) { try { history.replaceState(Object.assign({}, history.state, { ka: 1, y: w.scrollY }), ''); } catch (e) { } }
    barStart(); d.documentElement.classList.add('ka-loading');

    load(url, ctrl && ctrl.signal).then(function (res) {
      if (id !== navId) return;
      var finalU = eligibleUrl(res.url);
      if (!finalU) { location.href = res.url; return; }
      var doc = new DOMParser().parseFromString(res.html, 'text/html');
      var nm = doc.querySelector('main');
      if (!nm || !doc.getElementById('siteHeader')) { location.href = res.url; return; }

      stopPageTimers();
      if (w.KA && KA.closeNav) KA.closeNav();
      var samePath = finalU.pathname === location.pathname;
      if (!samePath) d.body.classList.remove('filters-open');

      d.title = doc.title;
      var desc = doc.head.querySelector('meta[name="description"]'); if (desc) setMeta('meta[name="description"]', 'content', desc.getAttribute('content'));
      var can = doc.head.querySelector('link[rel="canonical"]'); if (can) setMeta('link[rel="canonical"]', 'href', can.getAttribute('href'));
      // header: keep the same elements (their menus stay working), just update which link is active
      var nl = doc.querySelectorAll('#mainNav a'), cl = d.querySelectorAll('#mainNav a');
      if (nl.length === cl.length) for (var i = 0; i < cl.length; i++) cl[i].className = nl[i].className;

      main.innerHTML = nm.innerHTML;
      var target = finalU.hash ? finalU.hash : u.hash;
      if (opt.push !== false) history.pushState({ ka: 1, y: 0 }, '', finalU.pathname + finalU.search + target);

      runScripts(main).then(function () {
        if (w.KA && KA.init) KA.init(main);
        d.dispatchEvent(new CustomEvent('ka:load', { detail: { url: finalU.href } }));
      });

      if (opt.y != null) w.scrollTo(0, opt.y);
      else if (target && d.getElementById(target.slice(1))) d.getElementById(target.slice(1)).scrollIntoView();
      else if (!opt.keepScroll) w.scrollTo(0, 0);

      if (typeof w.gtag === 'function') w.gtag('event', 'page_view', { page_location: finalU.href, page_title: d.title });
    }).catch(function (e) {
      if (e && e.name === 'AbortError') return;
      location.href = url; // anything unexpected → normal page load
    }).then(function () { if (id === navId) { barDone(); d.documentElement.classList.remove('ka-loading'); } });
  }
  w.KA = w.KA || {}; KA.go = go;

  /* ---------- events ---------- */
  d.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest('a'); var u = eligibleLink(a);
    if (!u) return;
    e.preventDefault(); go(u);
  });
  d.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    var u = formUrl(e.target, e.submitter); if (!u) return;
    e.preventDefault(); go(u, { keepScroll: u.pathname === location.pathname });
  });
  // form.submit() (used by filter checkboxes / sort selects) skips the submit event, so route it too
  var nativeSubmit = HTMLFormElement.prototype.submit;
  HTMLFormElement.prototype.submit = function () {
    var u = formUrl(this);
    if (u) go(u, { keepScroll: u.pathname === location.pathname }); else nativeSubmit.call(this);
  };
  // pre-load on hover / touch
  var hoverT;
  d.addEventListener('mouseover', function (e) {
    var a = e.target.closest && e.target.closest('a'); var u = eligibleLink(a); if (!u) return;
    clearTimeout(hoverT); hoverT = setTimeout(function () { prefetch(u); }, 65);
  });
  d.addEventListener('mouseout', function () { clearTimeout(hoverT); });
  d.addEventListener('touchstart', function (e) { var a = e.target.closest && e.target.closest('a'); var u = eligibleLink(a); if (u) prefetch(u); }, { passive: true });
  // back / forward
  if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
  history.replaceState(Object.assign({}, history.state, { ka: 1 }), '');
  w.addEventListener('popstate', function (e) {
    if (!e.state || !e.state.ka) return;
    go(location.href, { push: false, y: e.state.y || 0 });
  });
  w.addEventListener('scroll', function () { clearTimeout(w.__kaSY); w.__kaSY = setTimeout(function () { try { history.replaceState(Object.assign({}, history.state, { y: w.scrollY }), ''); } catch (e) { } }, 150); }, { passive: true });
})();
