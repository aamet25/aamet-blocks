(function () {
  'use strict';
  function initExplorer(root) {
    var UI = window.AAMET_UI || {};
    var esc = UI.esc || function (s) { return String(s || ''); };
    var ic = UI.ic || function () { return ''; };
    var artSVG = UI.artSVG || function () { return ''; };

    var baseTitle = root.getAttribute('data-title') || 'Explorer';
    var tree = [];
    try {
      tree = JSON.parse(root.getAttribute('data-tree') || '[]');
    } catch (e) { tree = []; }

    var path = [];
    var query = '';
    var shown = 24;

    function countTree(nodes) {
      var folders = 0, docs = 0;
      (nodes || []).forEach(function (n) {
        if (n.type === 'folder') {
          folders++;
          var sub = countTree(n.children || []);
          folders += sub.folders;
          docs += sub.docs;
        } else {
          docs++;
        }
      });
      return { folders: folders, docs: docs };
    }

    function currentNodes() {
      var list = tree;
      for (var i = 0; i < path.length; i++) {
        var found = null;
        for (var j = 0; j < list.length; j++) {
          if (list[j].id === path[i]) { found = list[j]; break; }
        }
        list = (found && found.children) ? found.children : [];
      }
      return list;
    }

    function currentCrumbs() {
      var crumbs = [{ label: baseTitle, depth: 0 }];
      var list = tree;
      for (var i = 0; i < path.length; i++) {
        var found = null;
        for (var j = 0; j < list.length; j++) {
          if (list[j].id === path[i]) { found = list[j]; break; }
        }
        if (found) {
          crumbs.push({ label: found.title || found.id, depth: i + 1 });
          list = found.children || [];
        }
      }
      return crumbs;
    }

    function render() {
      var all = currentNodes();
      var q = query.trim().toLowerCase();
      var filtered = q ? all.filter(function (n) {
        return (n.title || '').toLowerCase().indexOf(q) > -1;
      }) : all;

      var folders = filtered.filter(function (n) { return n.type === 'folder'; });
      var docs = filtered.filter(function (n) { return n.type !== 'folder'; });

      var html = '';
      if (path.length > 0) {
        var crumbs = currentCrumbs();
        html += '<div class="ar-bar">';
        html += '<button type="button" class="btn btn-sm btn-alt ar-back">' + ic('prev') + ' Back</button>';
        html += '<nav class="ar-crumbs" aria-label="Explorer breadcrumb">';
        crumbs.forEach(function (c, idx) {
          if (idx > 0) html += '<span class="ar-sep">›</span>';
          if (idx === crumbs.length - 1) {
            html += '<span class="ar-crumb-current">' + esc(c.label) + '</span>';
          } else {
            html += '<button type="button" class="ar-crumb" data-depth="' + c.depth + '">' + esc(c.label) + '</button>';
          }
        });
        html += '</nav></div>';
      }

      html += '<div class="searchline" style="margin:.4rem 0">'
        + '<input type="search" class="ar-search" placeholder="Filter folders &amp; documents…" value="' + esc(query) + '" aria-label="Filter explorer items">'
        + '<span class="count">' + filtered.length + ' ' + (filtered.length === 1 ? 'item' : 'items') + '</span>'
        + '</div>';

      if (folders.length) {
        html += '<div class="grid g3 ar-grid-folders">';
        folders.slice(0, shown).forEach(function (f, idx) {
          var counts = countTree(f.children || []);
          var meta = counts.folders + ' ' + (counts.folders === 1 ? 'folder' : 'folders')
            + ' · ' + counts.docs + ' ' + (counts.docs === 1 ? 'document' : 'documents');
          html += '<div class="card ar-card clickcard" role="button" tabindex="0" data-open-folder="' + esc(f.id) + '">'
            + '<div class="art">' + artSVG('#16384d', '#1E4FA3', 'folder', idx + 1) + '</div>'
            + '<div class="body">'
            + '<h3>' + esc(f.title) + '</h3>'
            + '<div class="ar-card-meta"><span class="ar-count">' + esc(meta) + '</span>'
            + (f.demo ? '<span class="ar-demo-chip">[TBC demo]</span>' : '')
            + '</div>'
            + '<span class="btn btn-navy btn-sm" style="align-self:flex-start" aria-hidden="true">' + ic('folder') + ' Open folder</span>'
            + '</div></div>';
        });
        html += '</div>';
      }

      if (docs.length) {
        html += '<ul class="ar-file-list">';
        docs.slice(0, shown).forEach(function (d) {
          var pages = Number(d.pages) || (Array.isArray(d.pageTexts) ? d.pageTexts.length : 1);
          html += '<li class="ar-file-row">'
            + '<div class="ar-file-main"><span class="ar-file-icon">' + ic(d.type === 'audio' ? 'headphones' : 'file') + '</span>'
            + '<span class="ar-file-title">' + esc(d.title) + '</span></div>'
            + '<div class="ar-file-side"><span class="ar-file-pages">' + pages + ' pages</span>'
            + '<button type="button" class="btn btn-navy btn-sm ar-read-btn" data-open-doc="' + esc(d.id) + '">'
            + (d.type === 'audio' ? 'Listen' : 'Read') + '</button></div>'
            + '</li>';
        });
        html += '</ul>';
      }

      if (!folders.length && !docs.length) {
        html += '<div class="noticebox">' + ic('info') + '<div>No matching folders or documents at this level.</div></div>';
      }

      root.innerHTML = html;

      var sInput = root.querySelector('.ar-search');
      if (sInput) {
        sInput.addEventListener('input', function () {
          var pos = sInput.selectionStart;
          query = sInput.value;
          render();
          var nextIn = root.querySelector('.ar-search');
          if (nextIn) {
            nextIn.focus();
            try { nextIn.setSelectionRange(pos, pos); } catch (e) {}
          }
        });
      }
    }

    root.addEventListener('click', function (e) {
      var fCard = e.target.closest('[data-open-folder]');
      if (fCard) {
        path.push(fCard.getAttribute('data-open-folder'));
        query = '';
        render();
        return;
      }
      var back = e.target.closest('.ar-back');
      if (back && path.length > 0) {
        path.pop();
        query = '';
        render();
        return;
      }
      var crumb = e.target.closest('.ar-crumb[data-depth]');
      if (crumb) {
        var d = parseInt(crumb.getAttribute('data-depth'), 10) || 0;
        path = path.slice(0, d);
        query = '';
        render();
        return;
      }
      var docBtn = e.target.closest('[data-open-doc]');
      if (docBtn) {
        var id = docBtn.getAttribute('data-open-doc');
        var doc = currentNodes().filter(function (n) { return n.id === id; })[0];
        if (doc && typeof UI.openReader === 'function') {
          var pages = Array.isArray(doc.pageTexts) && doc.pageTexts.length
            ? doc.pageTexts
            : new Array(Math.max(1, Number(doc.pages) || 1)).fill({});
          UI.openReader(baseTitle, doc.title, pages);
        }
      }
    });

    root.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        var fCard = e.target.closest('[data-open-folder]');
        if (fCard) {
          e.preventDefault();
          fCard.click();
        }
      }
    });

    render();
  }

  function boot() {
    document.querySelectorAll('[data-aamet-explorer]').forEach(initExplorer);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
