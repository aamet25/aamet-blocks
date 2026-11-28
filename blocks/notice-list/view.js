(function () {
  'use strict';
  function initNotices(root) {
    var UI = window.AAMET_UI || {};
    var esc = UI.esc || function (s) { return String(s || ''); };
    var ic = UI.ic || function () { return ''; };
    var layout = root.getAttribute('data-layout') || 'band';
    var items = [];
    try { items = JSON.parse(root.getAttribute('data-items') || '[]'); } catch (e) {}

    if (layout === 'band') {
      root.querySelectorAll('.nb-list').forEach(function (box) {
        var timer = null;
        var paused = false;
        function step() {
          if (paused) return;
          if (box.scrollHeight <= box.clientHeight + 4) return;
          box.scrollTop += 1;
          if (box.scrollTop + box.clientHeight >= box.scrollHeight - 1) {
            box.scrollTop = 0;
          }
        }
        timer = setInterval(step, 55);
        box.addEventListener('mouseenter', function () { paused = true; });
        box.addEventListener('mouseleave', function () { paused = false; });
        box.addEventListener('focusin', function () { paused = true; });
        box.addEventListener('focusout', function () { paused = false; });
      });
      return;
    }

    var host = root.querySelector('.aamet-notices-tabs');
    if (!host) return;

    var TABS = [
      { id: 'events',      label: 'Programmes & Events',  icon: 'cal' },
      { id: 'releases',    label: 'Learn-Swayam Releases', icon: 'headphones' },
      { id: 'recruitment', label: 'Recruitment',           icon: 'brief' },
      { id: 'admissions',  label: 'Admissions',            icon: 'grad' },
      { id: 'tender',      label: 'Tender',                icon: 'file' },
      { id: 'circulars',   label: 'Circulars & News',      icon: 'news' }
    ];
    var hashCat = (location.hash || '').replace(/^#/, '');
    var curCat = TABS.some(function (t) { return t.id === hashCat; }) ? hashCat : 'events';
    var query = '';

    function renderTabs() {
      var q = query.trim().toLowerCase();
      var list = items.filter(function (it) {
        if (it.cat !== curCat) return false;
        if (!q) return true;
        return (it.title || '').toLowerCase().indexOf(q) > -1;
      });

      var html = '<div class="tabs" role="tablist" aria-label="Notification categories">';
      TABS.forEach(function (t) {
        html += '<button type="button" class="tab" role="tab" data-ncat="' + t.id + '" aria-selected="' + (t.id === curCat ? 'true' : 'false') + '">'
          + ic(t.icon) + ' ' + esc(t.label) + '</button>';
      });
      html += '</div>';

      html += '<div class="searchline" style="margin:1rem 0">'
        + '<input type="search" class="n-search" placeholder="Search notices…" value="' + esc(query) + '" aria-label="Search notices">'
        + '<span class="count">' + list.length + ' ' + (list.length === 1 ? 'notice' : 'notices') + '</span>'
        + '</div>';

      if (list.length) {
        html += '<ul class="ar-file-list">';
        list.forEach(function (it) {
          var href = it.attachment || it.url || '';
          html += '<li class="ar-file-row">'
            + '<div class="ar-file-main"><span class="ar-file-icon">' + ic('file') + '</span>'
            + '<span class="ar-file-title">' + esc(it.title) + (it.sub ? ' <small class="ar-demo-chip">' + esc(it.sub) + '</small>' : '') + '</span></div>'
            + '<div class="ar-file-side"><span class="ar-file-pages">' + esc(it.date) + '</span>'
            + (href ? '<a class="btn btn-navy btn-sm" href="' + esc(href) + '" target="_blank" rel="noopener">Open</a>' : '')
            + '</div></li>';
        });
        html += '</ul>';
      } else {
        html += '<div class="noticebox">' + ic('info') + '<div>No notices found in this category.</div></div>';
      }

      host.innerHTML = html;
      var sIn = host.querySelector('.n-search');
      if (sIn) {
        sIn.addEventListener('input', function () {
          var pos = sIn.selectionStart;
          query = sIn.value;
          renderTabs();
          var n = host.querySelector('.n-search');
          if (n) { n.focus(); try { n.setSelectionRange(pos, pos); } catch (e) {} }
        });
      }
    }

    host.addEventListener('click', function (e) {
      var tab = e.target.closest('[data-ncat]');
      if (tab) {
        curCat = tab.getAttribute('data-ncat');
        renderTabs();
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
