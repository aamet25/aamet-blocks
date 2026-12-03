(function () {
  'use strict';
  function initNotices(root) {
    function getUI() { return window.AAMET_UI || {}; }
    function esc(s) { var fn = getUI().esc; return fn ? fn(s) : String(s || ''); }
    function ic(name) { var fn = getUI().ic; return fn ? fn(name) : ''; }
    function toast(html) { var fn = getUI().toast; if (fn) fn(html); }

    var layout = root.getAttribute('data-layout') || 'band';
    var items = [];
    var t = {};
    try { items = JSON.parse(root.getAttribute('data-items') || '[]'); } catch (e) {}
    try { t = JSON.parse(root.getAttribute('data-strings') || '{}'); } catch (e) {}

    if (layout === 'band' || layout === 'column') {
      var cleanups = [];
      function setupCols() {
        var cols = root.classList.contains('nb-col')
          ? [root]
          : Array.prototype.slice.call(root.querySelectorAll('.nb-col'));
        cols.forEach(function (col) {
          if (col.getAttribute('data-ticker-init') === '1') return;
          var box = col.querySelector('.nb-list');
          var track = col.querySelector('.nb-track');
          if (!box || !track) return;
          var origH = track.scrollHeight;
          var clientH = box.clientHeight;
          if (origH <= clientH + 2) return;

          col.setAttribute('data-ticker-init', '1');
          box.classList.add('nb-scroll');
          box.scrollTop = 0;
          var origChildren = Array.prototype.slice.call(track.children);
          origChildren.forEach(function (ch) {
            var clone = ch.cloneNode(true);
            clone.setAttribute('aria-hidden', 'true');
            clone.querySelectorAll('a,button').forEach(function (el) { el.setAttribute('tabindex', '-1'); });
            track.appendChild(clone);
          });

          var isPaused = false, rafId = null, pos = 0, speed = 25, lastTime = performance.now();
          function onScroll() {
            if (Math.abs(box.scrollTop - pos) > 2) pos = box.scrollTop;
          }
          function onEnter() { isPaused = true; }
          function onLeave() { isPaused = false; pos = box.scrollTop; lastTime = performance.now(); }

          col.addEventListener('mouseenter', onEnter);
          col.addEventListener('mouseleave', onLeave);
          col.addEventListener('focusin', onEnter);
          col.addEventListener('focusout', onLeave);
          col.addEventListener('touchstart', onEnter, { passive: true });
          col.addEventListener('touchend', onLeave, { passive: true });
          col.addEventListener('touchcancel', onLeave, { passive: true });
          col.addEventListener('pointercancel', onLeave, { passive: true });
          box.addEventListener('scroll', onScroll, { passive: true });

          function tick(now) {
            var dt = (now - lastTime) / 1000;
            lastTime = now;
            if (dt > 0.1) dt = 0.1;
            if (!isPaused && !document.hidden) {
              var wrap = (track.scrollHeight / 2) || origH;
              pos += speed * dt;
              while (pos >= wrap && wrap > 0) pos -= wrap;
              box.scrollTop = pos;
            }
            rafId = requestAnimationFrame(tick);
          }
          lastTime = performance.now();
          rafId = requestAnimationFrame(tick);
          cleanups.push(function () {
            if (rafId) cancelAnimationFrame(rafId);
          });
        });
      }
      setupCols();
      if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(setupCols);
      }
      window.addEventListener('load', setupCols, { once: true });
      window.addEventListener('pagehide', function () {
        cleanups.forEach(function (fn) { fn(); });
      }, { once: true });
      return;
    }

    var host = root.querySelector('.aamet-notices-tabs');
    if (!host) return;

    var baseUrl = root.getAttribute('data-base-url') || '/notifications/';
    var TABS = [
      { id: 'events',      label: t.events || 'Programmes & Events',       icon: 'cal' },
      { id: 'releases',    label: t.releases || 'Learn-Swayam Releases',   icon: 'headphones' },
      { id: 'recruitment', label: t.recruitment || 'Recruitment',          icon: 'brief' },
      { id: 'admissions',  label: t.admissions || 'Admissions',            icon: 'grad' },
      { id: 'tender',      label: t.tender || 'Tender',                    icon: 'file' },
      { id: 'circulars',   label: t.circulars || 'Circulars & News',       icon: 'news' }
    ];

    var urlParams = new URLSearchParams(window.location.search || '');
    var hashCat = (location.hash || '').replace(/^#/, '');
    var initCat = urlParams.get('cat') || root.getAttribute('data-cat') || hashCat || 'events';
    if (!TABS.some(function (tb) { return tb.id === initCat; })) initCat = 'events';

    var curCat = initCat;
    var recSub = 'teaching';
    var query = '';

    var EN_CATS = {
      recruitment: 'Recruitment', admissions: 'Admissions', tender: 'Tender', circulars: 'Circulars & News',
      teaching: 'Teaching', nonteaching: 'Non-Teaching'
    };

    function pdfEscape(s) {
      return String(s || '').replace(/[^\x20-\x7E]/g, '').replace(/\\/g, '\\\\').replace(/\(/g, '\\(').replace(/\)/g, '\\)');
    }

    function noticePdf(n) {
      if (!n || ['recruitment', 'admissions', 'tender', 'circulars'].indexOf(n.cat) === -1) return;
      var catHeading = (EN_CATS[n.cat] || n.cat).toUpperCase()
        + (n.cat === 'recruitment' && n.sub ? ' (' + (n.sub === 'teaching' ? EN_CATS.teaching : EN_CATS.nonteaching) + ')' : '');
      var asciiTitle = String(n.title || '').replace(/[^\x20-\x7E]/g, '').trim();
      var titleLine = (asciiTitle ? n.title : (EN_CATS[n.cat] || n.cat)).replace('Demo — ', 'DEMO: ');
      var lines = [
        'ARUTGURU ACCHUTHADASAR MUSICAL & EDUCATIONAL TRUST',
        'Reg. No. 1751/2025 - Lawspet, Puducherry 605 008', '',
        'NOTIFICATION - ' + catHeading, '',
        titleLine, '',
        'Published: ' + (n.date || '')
      ];
      if (n.last) lines.push('Last date: ' + n.last);
      lines.push('', 'This is a DEMO notice generated by the website preview.', 'The official signed notification will be published by the Trust.', 'Contact: aamet2025@gmail.com | +91 97894 40664');
      var content = 'BT /F1 11 Tf 50 790 Td 16 TL ' + lines.map(function (l) { return '(' + pdfEscape(l) + ') Tj T*'; }).join(' ') + ' ET';
      var objs = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
        '<< /Length ' + content.length + ' >>\nstream\n' + content + '\nendstream',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'
      ];
      var pdf = '%PDF-1.4\n', offsets = [];
      objs.forEach(function (o, i) { offsets.push(pdf.length); pdf += (i + 1) + ' 0 obj\n' + o + '\nendobj\n'; });
      var xref = pdf.length;
      pdf += 'xref\n0 ' + (objs.length + 1) + '\n0000000000 65535 f \n';
      offsets.forEach(function (o) { pdf += ('0000000000' + o).slice(-10) + ' 00000 n \n'; });
      pdf += 'trailer\n<< /Size ' + (objs.length + 1) + ' /Root 1 0 R >>\nstartxref\n' + xref + '\n%%EOF';
      var blob = new Blob([pdf], { type: 'application/pdf' });
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = 'AAMET-notice-' + n.cat + '-' + String(n.date || '2026').replace(/\s/g, '-') + '.pdf';
      document.body.appendChild(a); a.click(); a.remove();
      setTimeout(function () { URL.revokeObjectURL(a.href); }, 4000);
      toast('<b>' + esc(t.download || 'Download') + '.</b> ' + esc(t.demoNote || ''));
    }

    function catUrl(catId) {
      return baseUrl + (baseUrl.indexOf('?') > -1 ? '&' : '?') + 'cat=' + encodeURIComponent(catId);
    }

    function relTypeLabel(sub) {
      var map = { audio: t.relAudio || 'Audio', video: t.relVideo || 'Video', module: t.relModule || 'Module', notes: t.relNotes || 'Notes' };
      return map[sub] || sub;
    }

    function renderTabs() {
      var q = query.trim().toLowerCase();
      var list = items.filter(function (it) {
        if (it.cat !== curCat) return false;
        if (curCat === 'recruitment' && it.sub && it.sub !== recSub) return false;
        if (q && (it.title || '').toLowerCase().indexOf(q) === -1) return false;
        return true;
      });

      var html = '<nav class="tabs" aria-label="' + esc(t.notifications || 'Notifications') + '">';
      TABS.forEach(function (tb) {
        var sel = tb.id === curCat ? 'true' : 'false';
        var cur = tb.id === curCat ? ' aria-current="page"' : '';
        html += '<a class="tab" href="' + esc(catUrl(tb.id)) + '" data-ncat="' + esc(tb.id) + '" aria-selected="' + sel + '"' + cur + '>'
          + ic(tb.icon) + ' ' + esc(tb.label) + '</a>';
      });
      html += '</nav>';

      if (curCat === 'recruitment') {
        html += '<div class="tabs" style="border:none;padding:0;margin-bottom:.8rem" role="tablist">'
          + '<button type="button" class="tab" role="tab" data-recsub="teaching" aria-selected="' + (recSub === 'teaching' ? 'true' : 'false') + '">' + ic('grad') + ' ' + esc(t.teaching || 'Teaching') + '</button>'
          + '<button type="button" class="tab" role="tab" data-recsub="nonteaching" aria-selected="' + (recSub === 'nonteaching' ? 'true' : 'false') + '">' + ic('brief') + ' ' + esc(t.nonteaching || 'Non-Teaching') + '</button>'
          + '</div>';
      }

      html += '<div class="searchline" style="margin:1rem 0">'
        + '<input type="search" class="n-search" placeholder="' + esc(t.searchPh || 'Search notices…') + '" value="' + esc(query) + '" aria-label="' + esc(t.searchPh || 'Search notices') + '">'
        + '<span class="count">' + list.length + ' ' + esc(list.length === 1 ? (t.notice || 'notice') : (t.notices || 'notices')) + '</span>'
        + '</div>';

      if (list.length) {
        html += '<div class="tscroll"><table class="tbl"><thead><tr>'
          + '<th>' + esc(t.date || 'Date') + '</th>'
          + '<th>' + esc(t.title || 'Title') + '</th>'
          + '<th>' + esc(t.lastdate || 'Last date') + '</th>'
          + '<th>' + esc(t.action || 'Action') + '</th>'
          + '</tr></thead><tbody>';
        list.forEach(function (n) {
          var actionHtml = '';
          if (n.attachment) {
            actionHtml = '<a class="dl" href="' + esc(n.attachment) + '" download>' + ic('dl') + 'PDF</a>';
          } else if (curCat === 'events') {
            var evHref = n.url || (t.actsUrl || '/activities/');
            actionHtml = '<a class="dl" href="' + esc(evHref) + '">' + ic('next') + esc(t.details || 'Details') + '</a>';
          } else if (curCat === 'releases') {
            var relHref = n.url || (t.swUrl || '/learn-swayam/');
            actionHtml = '<a class="dl" href="' + esc(relHref) + '">' + ic('next') + esc(t.openBtn || 'Open') + '</a>';
          } else if (curCat === 'admissions') {
            actionHtml = '<div style="display:inline-flex;gap:.6rem;align-items:center;flex-wrap:wrap">'
              + '<button type="button" class="dl" data-npdf="' + esc(n.id) + '">' + ic('dl') + 'PDF</button>'
              + '<a class="dl" href="' + esc(t.admUrl || '/academics/admission/') + '">' + ic('next') + esc(t.enqShort || 'Enquire') + '</a></div>';
          } else {
            actionHtml = '<div style="display:inline-flex;gap:.6rem;align-items:center;flex-wrap:wrap">'
              + '<button type="button" class="dl" data-npdf="' + esc(n.id) + '">' + ic('dl') + 'PDF</button>'
              + (n.url ? '<a class="dl" href="' + esc(n.url) + '" target="_blank" rel="noopener">' + ic('next') + esc(t.openBtn || 'Open') + '</a>' : '')
              + '</div>';
          }

          var titleHtml = '<b>' + esc(n.title) + '</b>' + (n.demo ? ' <span class="chip" style="background:var(--warn)">DEMO</span>' : '');
          if (curCat === 'releases' && n.sub) {
            titleHtml = '<span class="nb-tag" style="border-radius:4px;margin-right:.4rem;display:inline-block">' + esc(relTypeLabel(n.sub)) + '</span>' + titleHtml;
          }
          html += '<tr><td style="white-space:nowrap">' + esc(n.date) + '</td><td>' + titleHtml + '</td><td>' + esc(n.last || '—') + '</td><td>' + actionHtml + '</td></tr>';
        });
        html += '</tbody></table></div>';
      } else {
        html += '<div class="noticebox">' + ic('info') + '<span>' + esc(t.noNotices || 'No notices in this category yet.') + '</span></div>';
      }

      html += '<div class="noticebox" style="margin-top:1rem">' + ic('info') + '<span>' + esc(t.demoNote || '') + '</span></div>';
      host.innerHTML = html;

      var sIn = host.querySelector('.n-search');
      if (sIn) {
        sIn.addEventListener('input', function () {
          var pos = sIn.selectionStart;
          query = sIn.value;
          renderTabs();
          var nIn = host.querySelector('.n-search');
          if (nIn) { nIn.focus(); try { nIn.setSelectionRange(pos, pos); } catch (e) {} }
        });
      }
    }

    host.addEventListener('click', function (e) {
      var tab = e.target.closest('[data-ncat]');
      if (tab) {
        e.preventDefault();
        curCat = tab.getAttribute('data-ncat');
        query = '';
        if (window.history && window.history.replaceState) {
          window.history.replaceState(null, '', catUrl(curCat));
        }
        renderTabs();
        return;
      }
      var subBtn = e.target.closest('[data-recsub]');
      if (subBtn) {
        recSub = subBtn.getAttribute('data-recsub');
        renderTabs();
        return;
      }
      var pdfBtn = e.target.closest('[data-npdf]');
      if (pdfBtn) {
        var nid = pdfBtn.getAttribute('data-npdf');
        var found = items.filter(function (x) { return x.id === nid; })[0];
        if (found) noticePdf(found);
      }
    });

    renderTabs();
  }

  function boot() {
    document.querySelectorAll('[data-aamet-notices]').forEach(initNotices);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
