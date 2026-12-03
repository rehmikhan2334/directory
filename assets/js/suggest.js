/* Autocomplete for inputs with data-suggest="q|loc" (KA.suggest re-runs after AJAX page loads) */
window.KA = window.KA || {};
(function () {
  var base = document.documentElement.getAttribute('data-base') || '';
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
  KA.suggest = function (scope) { (scope || document).querySelectorAll('input[data-suggest]').forEach(function (inp) {
    if (inp.dataset.acInit) return; inp.dataset.acInit = '1';
    var wrap = inp.parentNode, box = document.createElement('div'), timer, items = [], idx = -1, ctrl;
    box.className = 'ac-box'; box.setAttribute('role', 'listbox'); box.hidden = true; wrap.style.position = 'relative'; wrap.appendChild(box);
    inp.setAttribute('aria-autocomplete', 'list');
    function close() { box.hidden = true; idx = -1; }
    function render() {
      if (!items.length) return close();
      box.innerHTML = items.map(function (it, i) {
        return '<a href="' + esc(it.url || '#') + '" data-i="' + i + '" class="' + (i === idx ? 'on' : '') + '"><i class="' + esc(it.icon) + '"></i><span>' + esc(it.label) +
          (it.sub ? '<small>' + esc(it.sub) + '</small>' : '') + '</span>' + (it.group ? '<em>' + esc(it.group) + '</em>' : '') + '</a>';
      }).join('');
      box.hidden = false;
    }
    function pick(i) {
      var it = items[i]; if (!it) return;
      if (it.url) { if (KA.go) KA.go(it.url); else location.href = it.url; return; }
      inp.value = it.value; close();
      if (inp.form && inp.dataset.suggest === 'loc' && inp.form.id === 'filterForm') inp.form.submit();
    }
    inp.addEventListener('input', function () {
      clearTimeout(timer); var t = inp.value.trim();
      if (t.length < 2) { items = []; return close(); }
      timer = setTimeout(function () {
        if (ctrl) ctrl.abort(); ctrl = window.AbortController ? new AbortController() : null;
        fetch(base + '/suggest.php?type=' + inp.dataset.suggest + '&term=' + encodeURIComponent(t), ctrl ? {signal: ctrl.signal} : {})
          .then(function (r) { return r.json(); }).then(function (d) { items = d; idx = -1; render(); }).catch(function () {});
      }, 180);
    });
    inp.addEventListener('keydown', function (e) {
      if (box.hidden) return;
      if (e.key === 'ArrowDown') { idx = Math.min(items.length - 1, idx + 1); render(); e.preventDefault(); }
      else if (e.key === 'ArrowUp') { idx = Math.max(0, idx - 1); render(); e.preventDefault(); }
      else if (e.key === 'Enter' && idx > -1) { e.preventDefault(); pick(idx); }
      else if (e.key === 'Escape') close();
    });
    box.addEventListener('mousedown', function (e) { var a = e.target.closest('a'); if (!a) return; e.preventDefault(); pick(+a.dataset.i); });
    inp.addEventListener('blur', function () { setTimeout(close, 150); });
  }); };
  KA.suggest(document);
})();
