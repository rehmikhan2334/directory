/* Ketamine Advisor rich text editor
   Turns <textarea data-rte> into a word-processor style editor. The textarea stays the
   form field (kept in sync), so the form posts HTML. The server sanitises it (clean_html). */
(function () {
  'use strict';
  var COLORS = ['#0d3a3d', '#0f5e62', '#2f8a73', '#1d4ed8', '#7c3aed', '#be185d', '#dc2626', '#ea580c', '#ca8a04', '#64748b', '#000000', '#ffffff'];
  var MARKS = ['#fef08a', '#bbf7d0', '#bfdbfe', '#fbcfe8', '#fed7aa', '#e9d5ff', '#e2e8f0', 'transparent'];

  function el(tag, cls, html) { var e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; }
  function ic(name) { return '<i class="fa-solid fa-' + name + '"></i>'; }

  function Editor(ta) {
    var self = this;
    this.ta = ta;
    var wrap = el('div', 'rte');
    var bar = el('div', 'rte-bar');
    bar.setAttribute('role', 'toolbar'); bar.setAttribute('aria-label', 'Formatting');
    var area = el('div', 'rte-area');
    area.contentEditable = 'true';
    area.setAttribute('role', 'textbox'); area.setAttribute('aria-multiline', 'true');
    area.setAttribute('aria-label', ta.getAttribute('aria-label') || 'Description');
    area.dataset.placeholder = ta.getAttribute('placeholder') || '';
    area.style.minHeight = (parseInt(ta.getAttribute('rows') || '10', 10) * 26) + 'px';
    area.innerHTML = this.toHtml(ta.value);
    var code = el('textarea', 'rte-code'); code.hidden = true; code.spellcheck = false;
    var foot = el('div', 'rte-foot', '<span class="rte-count"></span><span class="rte-hint">Tip: Ctrl+B bold · Ctrl+I italic · Ctrl+K link</span>');
    this.wrap = wrap; this.bar = bar; this.area = area; this.code = code; this.foot = foot;

    var groups = [
      [['undo', 'rotate-left', 'Undo'], ['redo', 'rotate-right', 'Redo']],
      [['bold', 'bold', 'Bold (Ctrl+B)'], ['italic', 'italic', 'Italic (Ctrl+I)'], ['underline', 'underline', 'Underline (Ctrl+U)'], ['strikeThrough', 'strikethrough', 'Strikethrough']],
      [['@block', null, 'Paragraph style'], ['@size', null, 'Text size']],
      [['@color', 'font', 'Text colour'], ['@mark', 'highlighter', 'Highlight'], ['removeFormat', 'text-slash', 'Clear formatting']],
      [['@align', 'align-left', 'Alignment'], ['insertOrderedList', 'list-ol', 'Numbered list'], ['insertUnorderedList', 'list-ul', 'Bulleted list'], ['outdent', 'outdent', 'Decrease indent'], ['indent', 'indent', 'Increase indent']],
      [['@table', 'table', 'Insert table'], ['insertHorizontalRule', 'minus', 'Horizontal line'], ['@link', 'link', 'Insert link (Ctrl+K)'], ['@image', 'image', 'Insert image'], ['@video', 'video', 'Embed video (YouTube / Vimeo)']],
      [['@code', 'code', 'HTML view'], ['@full', 'expand', 'Full screen']]
    ];
    groups.forEach(function (g) {
      var grp = el('div', 'rte-grp');
      g.forEach(function (b) { grp.appendChild(self.button(b[0], b[1], b[2])); });
      bar.appendChild(grp);
    });

    ta.hidden = true;
    ta.parentNode.insertBefore(wrap, ta);
    wrap.appendChild(bar); wrap.appendChild(area); wrap.appendChild(code); wrap.appendChild(foot);
    wrap.appendChild(ta);

    try { document.execCommand('styleWithCSS', false, true); document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}
    area.addEventListener('input', function () { self.sync(); });
    area.addEventListener('keyup', function () { self.state(); });
    area.addEventListener('mouseup', function () { self.state(); });
    area.addEventListener('focus', function () { wrap.classList.add('focus'); });
    area.addEventListener('blur', function () { wrap.classList.remove('focus'); self.saveSel(); });
    area.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); self.link(); }
      if (e.key === 'Tab' && self.inList()) { e.preventDefault(); self.exec(e.shiftKey ? 'outdent' : 'indent'); }
    });
    area.addEventListener('paste', function (e) {
      // Paste as clean text (keeps line breaks) so Word / web styles do not leak in
      var t = (e.clipboardData || window.clipboardData).getData('text/plain');
      if (t == null) return;
      e.preventDefault();
      var html = t.split(/\n{2,}/).map(function (p) { return '<p>' + self.esc(p).replace(/\n/g, '<br>') + '</p>'; }).join('');
      document.execCommand('insertHTML', false, html);
    });
    code.addEventListener('input', function () { ta.value = code.value; self.count(); });
    var form = ta.form;
    if (form) form.addEventListener('submit', function () { if (!code.hidden) area.innerHTML = code.value; self.sync(); });
    document.addEventListener('click', function (e) { if (!wrap.contains(e.target)) self.closePops(); });
    this.sync();
  }

  Editor.prototype.esc = function (s) { return s.replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  Editor.prototype.toHtml = function (v) {
    v = (v || '').trim();
    if (!v) return '<p><br></p>';
    if (/<[a-z][\s\S]*>/i.test(v)) return v;
    var self = this;
    return v.split(/\n\s*\n/).map(function (p) { return '<p>' + self.esc(p).replace(/\n/g, '<br>') + '</p>'; }).join('');
  };
  Editor.prototype.sync = function () {
    var html = this.area.innerHTML.trim();
    if (html === '<p><br></p>' || html === '<br>') html = '';
    this.ta.value = html;
    this.area.classList.toggle('empty', !this.area.textContent.trim() && !this.area.querySelector('img,iframe,table,hr'));
    this.count();
  };
  Editor.prototype.count = function () {
    var t = (this.code.hidden ? this.area.textContent : this.code.value.replace(/<[^>]+>/g, ' ')).replace(/\s+/g, ' ').trim();
    var words = t ? t.split(' ').length : 0;
    var min = parseInt(this.ta.dataset.min || '0', 10);
    var c = this.foot.querySelector('.rte-count');
    c.textContent = words + ' words · ' + t.length + ' characters' + (min ? (t.length < min ? ' · at least ' + min + ' needed' : ' ✓') : '');
    c.classList.toggle('short', min > 0 && t.length < min);
  };
  Editor.prototype.saveSel = function () {
    var s = window.getSelection();
    if (s.rangeCount && this.area.contains(s.getRangeAt(0).commonAncestorContainer)) this.range = s.getRangeAt(0).cloneRange();
  };
  Editor.prototype.restoreSel = function () {
    this.area.focus();
    if (this.range) { var s = window.getSelection(); s.removeAllRanges(); s.addRange(this.range); }
  };
  Editor.prototype.exec = function (cmd, val) {
    this.restoreSel();
    document.execCommand(cmd, false, val == null ? null : val);
    this.saveSel(); this.sync(); this.state();
  };
  Editor.prototype.insert = function (html) { this.exec('insertHTML', html); };
  Editor.prototype.inList = function () { var n = window.getSelection().anchorNode; while (n && n !== this.area) { if (n.nodeName === 'LI') return true; n = n.parentNode; } return false; };
  Editor.prototype.state = function () {
    var self = this;
    this.bar.querySelectorAll('[data-cmd]').forEach(function (b) {
      var c = b.dataset.cmd, on = false;
      try { on = ['bold', 'italic', 'underline', 'strikeThrough', 'insertOrderedList', 'insertUnorderedList'].indexOf(c) > -1 && document.queryCommandState(c); } catch (e) {}
      b.classList.toggle('on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    var blk = this.bar.querySelector('.rte-block-label');
    if (blk) {
      var v = ''; try { v = (document.queryCommandValue('formatBlock') || '').toLowerCase(); } catch (e) {}
      blk.textContent = { h2: 'Heading 1', h3: 'Heading 2', h4: 'Heading 3', blockquote: 'Quote' }[v] || 'Paragraph';
    }
    self.saveSel();
  };
  Editor.prototype.closePops = function (except) {
    this.bar.querySelectorAll('.rte-pop').forEach(function (p) { if (p !== except) p.hidden = true; });
    this.bar.querySelectorAll('.rte-btn[aria-expanded]').forEach(function (b) { if (!except || b.nextSibling !== except) b.setAttribute('aria-expanded', 'false'); });
  };
  Editor.prototype.pop = function (btn, build) {
    var self = this, holder = el('span', 'rte-dd'), pop = el('div', 'rte-pop');
    pop.hidden = true;
    btn.setAttribute('aria-haspopup', 'true'); btn.setAttribute('aria-expanded', 'false');
    btn.addEventListener('click', function (e) {
      e.preventDefault(); e.stopPropagation(); self.saveSel();
      var open = pop.hidden; self.closePops(pop); pop.hidden = !open; btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    build(pop, function () { pop.hidden = true; btn.setAttribute('aria-expanded', 'false'); });
    holder.appendChild(btn); holder.appendChild(pop);
    return holder;
  };
  Editor.prototype.button = function (cmd, icon, title) {
    var self = this, b = el('button', 'rte-btn');
    b.type = 'button'; b.title = title; b.setAttribute('aria-label', title);
    b.addEventListener('mousedown', function (e) { e.preventDefault(); });
    if (cmd.charAt(0) !== '@') {
      b.innerHTML = ic(icon); b.dataset.cmd = cmd;
      b.addEventListener('click', function () { self.exec(cmd); });
      return b;
    }
    switch (cmd) {
      case '@block':
        b.className += ' rte-wide'; b.innerHTML = '<span class="rte-block-label">Paragraph</span>' + ic('caret-down');
        return this.pop(b, function (pop, close) {
          [['p', 'Paragraph', ''], ['h2', 'Heading 1', 'h2'], ['h3', 'Heading 2', 'h3'], ['h4', 'Heading 3', 'h4'], ['blockquote', 'Quote', 'q']].forEach(function (o) {
            var it = el('button', 'rte-item rte-fmt-' + (o[2] || 'p'), o[1]); it.type = 'button';
            it.addEventListener('mousedown', function (e) { e.preventDefault(); });
            it.addEventListener('click', function () { self.exec('formatBlock', '<' + o[0] + '>'); close(); });
            pop.appendChild(it);
          });
        });
      case '@size':
        b.className += ' rte-wide'; b.innerHTML = ic('text-height') + ic('caret-down');
        return this.pop(b, function (pop, close) {
          [['Small', '14px'], ['Normal', '16px'], ['Large', '20px'], ['Extra large', '26px']].forEach(function (o) {
            var it = el('button', 'rte-item', '<span style="font-size:' + o[1] + '">' + o[0] + '</span>'); it.type = 'button';
            it.addEventListener('mousedown', function (e) { e.preventDefault(); });
            it.addEventListener('click', function () {
              self.restoreSel();
              var sel = window.getSelection();
              if (sel.rangeCount && !sel.isCollapsed) {
                document.execCommand('fontSize', false, '7');
                self.area.querySelectorAll('font[size="7"], span[style*="xxx-large"]').forEach(function (f) {
                  var s = document.createElement('span'); s.style.fontSize = o[1];
                  while (f.firstChild) s.appendChild(f.firstChild);
                  f.parentNode.replaceChild(s, f);
                });
                self.sync();
              }
              close();
            });
            pop.appendChild(it);
          });
        });
      case '@color':
      case '@mark':
        b.innerHTML = ic(icon) + '<span class="rte-swatch"></span>';
        var mark = cmd === '@mark';
        b.querySelector('.rte-swatch').style.background = mark ? '#fef08a' : '#dc2626';
        return this.pop(b, function (pop, close) {
          pop.className += ' rte-palette';
          (mark ? MARKS : COLORS).forEach(function (c) {
            var sw = el('button', 'rte-sw' + (c === 'transparent' ? ' none' : '')); sw.type = 'button';
            sw.style.background = c; sw.title = c === 'transparent' ? 'No highlight' : c;
            sw.addEventListener('mousedown', function (e) { e.preventDefault(); });
            sw.addEventListener('click', function () {
              self.exec(mark ? 'hiliteColor' : 'foreColor', c);
              if (c !== 'transparent') b.querySelector('.rte-swatch').style.background = c;
              close();
            });
            pop.appendChild(sw);
          });
        });
      case '@align':
        b.className += ' rte-wide'; b.innerHTML = ic('align-left') + ic('caret-down');
        return this.pop(b, function (pop, close) {
          [['justifyLeft', 'align-left', 'Left'], ['justifyCenter', 'align-center', 'Centre'], ['justifyRight', 'align-right', 'Right'], ['justifyFull', 'align-justify', 'Justify']].forEach(function (o) {
            var it = el('button', 'rte-item', ic(o[1]) + ' ' + o[2]); it.type = 'button';
            it.addEventListener('mousedown', function (e) { e.preventDefault(); });
            it.addEventListener('click', function () { self.exec(o[0]); b.innerHTML = ic(o[1]) + ic('caret-down'); close(); });
            pop.appendChild(it);
          });
        });
      case '@table':
        b.innerHTML = ic('table');
        return this.pop(b, function (pop, close) {
          pop.className += ' rte-grid';
          var label = el('div', 'rte-grid-label', 'Insert table'), cells = el('div', 'rte-cells');
          for (var r = 1; r <= 6; r++) for (var c = 1; c <= 6; c++) {
            (function (r, c) {
              var cell = el('span'); cell.dataset.r = r; cell.dataset.c = c;
              cell.addEventListener('mouseenter', function () {
                cells.querySelectorAll('span').forEach(function (x) { x.classList.toggle('on', x.dataset.r <= r && x.dataset.c <= c); });
                label.textContent = r + ' × ' + c + ' table';
              });
              cell.addEventListener('mousedown', function (e) { e.preventDefault(); });
              cell.addEventListener('click', function () {
                var h = '<table><tbody>';
                for (var i = 0; i < r; i++) { h += '<tr>'; for (var j = 0; j < c; j++) h += '<td><br></td>'; h += '</tr>'; }
                self.insert(h + '</tbody></table><p><br></p>'); close();
              });
              cells.appendChild(cell);
            })(r, c);
          }
          pop.appendChild(label); pop.appendChild(cells);
        });
      case '@link':
        b.innerHTML = ic(icon); b.addEventListener('click', function () { self.link(); }); return b;
      case '@image':
        b.innerHTML = ic(icon);
        b.addEventListener('click', function () {
          self.saveSel();
          var u = prompt('Image address (https://…)');
          if (u && /^https?:\/\//i.test(u.trim())) self.insert('<img src="' + self.esc(u.trim()) + '" alt="">');
        });
        return b;
      case '@video':
        b.innerHTML = ic(icon);
        b.addEventListener('click', function () {
          self.saveSel();
          var u = prompt('YouTube or Vimeo link');
          if (!u) return;
          var m = u.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/))([\w-]{6,})/i), v = u.match(/vimeo\.com\/(?:video\/)?(\d+)/i);
          var src = m ? 'https://www.youtube.com/embed/' + m[1] : (v ? 'https://player.vimeo.com/video/' + v[1] : '');
          if (!src) { alert('Please paste a YouTube or Vimeo link.'); return; }
          self.insert('<div class="rte-video"><iframe src="' + src + '" allowfullscreen></iframe></div><p><br></p>');
        });
        return b;
      case '@code':
        b.innerHTML = ic(icon);
        b.addEventListener('click', function () {
          var show = self.code.hidden;
          if (show) { self.sync(); self.code.value = self.ta.value; self.code.style.minHeight = self.area.offsetHeight + 'px'; }
          else { self.area.innerHTML = self.code.value || '<p><br></p>'; self.sync(); }
          self.code.hidden = !show; self.area.hidden = show;
          b.classList.toggle('on', show);
          self.bar.querySelectorAll('.rte-btn').forEach(function (x) { if (x !== b && !x.closest('.rte-grp:last-child')) x.disabled = show; });
        });
        return b;
      case '@full':
        b.innerHTML = ic(icon);
        b.addEventListener('click', function () {
          var on = !self.wrap.classList.contains('full');
          self.wrap.classList.toggle('full', on); document.body.classList.toggle('rte-lock', on);
          b.innerHTML = ic(on ? 'compress' : 'expand'); b.classList.toggle('on', on);
        });
        return b;
    }
    return b;
  };
  Editor.prototype.link = function () {
    this.saveSel();
    var u = prompt('Link address (https://… or mailto:…)', 'https://');
    if (!u || u === 'https://') return;
    u = u.trim();
    if (!/^(https?:\/\/|mailto:)/i.test(u)) u = 'https://' + u;
    var sel = window.getSelection();
    if (this.range && !this.range.collapsed) this.exec('createLink', u);
    else this.insert('<a href="' + this.esc(u) + '">' + this.esc(u.replace(/^mailto:/, '')) + '</a>');
    if (sel && sel.anchorNode && /^https?:/i.test(u)) {
      var a = sel.anchorNode.parentNode; if (a && a.tagName === 'A') a.target = '_blank';
    }
    this.sync();
  };

  function init() { document.querySelectorAll('textarea[data-rte]').forEach(function (t) { if (!t._rte) t._rte = new Editor(t); }); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
  window.KARte = { init: init };
})();
