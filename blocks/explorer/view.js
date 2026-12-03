(function () {
  'use strict';

  var FOLDER_ALIASES = {
    s1: 'inc-rec',
    s2: 'inc-notes',
    s3: 'inc-ot',
    s4: 'inc-mh',
    s5: 'inc-mt',
    voc1: 'inc-voc-mridangam',
    voc2: 'inc-voc-veena',
    voc3: 'inc-voc-computer',
    voc4: 'inc-voc-tailoring',
    voc5: 'inc-voc-chair',
    voc6: 'inc-voc-recording'
  };

  function initExplorer(root) {
    var baseTitle = root.getAttribute('data-title') || 'Explorer';
    var rootLabel = root.getAttribute('data-root-label') || '';
    var panelKey = root.getAttribute('data-panel-key') || 'explorer';
    var openBtnClass = root.getAttribute('data-open-btn-class') || 'btn-navy';
    var tree = [];
    var t = {};
    try { tree = JSON.parse(root.getAttribute('data-tree') || '[]'); } catch (e) { tree = []; }
    try { t = JSON.parse(root.getAttribute('data-i18n') || '{}'); } catch (e) { t = {}; }

    var path = [];
    var query = '';
    var shown = 24;

    function getUI() {
      var UI = window.AAMET_UI || {};
      var esc = UI.esc || function (s) {
        return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
      };
      var ic = UI.ic || function (name) {
        return '<svg class="ic" aria-hidden="true"><use href="#i-' + esc(name) + '"/></svg>';
      };
      var artSVG = UI.artSVG || null;
      return { UI: UI, esc: esc, ic: ic, artSVG: artSVG };
    }

    function findFolderPath(nodes, targetId, acc) {
      for (var i = 0; i < (nodes || []).length; i++) {
        var n = nodes[i];
        if (n.type === 'folder') {
          var nextAcc = acc.concat([n.id]);
          if (n.id === targetId) return nextAcc;
          if (n.children && n.children.length) {
            var sub = findFolderPath(n.children, targetId, nextAcc);
            if (sub) return sub;
          }
        }
      }
      return null;
    }

    function findNodeById(nodes, id, pathTitles) {
      for (var i = 0; i < (nodes || []).length; i++) {
        var n = nodes[i];
        if (n.id === id) return { node: n, pathTitles: pathTitles };
        if (n.type === 'folder' && n.children) {
          var sub = findNodeById(n.children, id, pathTitles.concat([n.title || n.id]));
          if (sub) return sub;
        }
      }
      return null;
    }

    // Apply deep-link ?folder=<key> if valid
    var qFolder = '';
    try { qFolder = (new URLSearchParams(window.location.search).get('folder') || '').trim(); } catch (e) {}
    if (!qFolder) qFolder = (root.getAttribute('data-initial-folder') || '').trim();
    if (qFolder) {
      var resolved = FOLDER_ALIASES[qFolder] || qFolder;
      var foundPath = findFolderPath(tree, resolved, []);
      if (foundPath) path = foundPath;
    }

    function countTree(nodes) {
      var folders = 0, docs = 0, audios = 0, videos = 0;
      (nodes || []).forEach(function (n) {
        if (n.type === 'folder') {
          folders++;
          var sub = countTree(n.children || []);
          folders += sub.folders;
          docs += sub.docs;
          audios += sub.audios;
          videos += sub.videos;
        } else if (n.type === 'audio') {
          audios++;
        } else if (n.type === 'video') {
          videos++;
        } else {
          docs++;
        }
      });
      return { folders: folders, docs: docs, audios: audios, videos: videos };
    }

    function formatCountLabel(fCount, dCount, aCount, vCount) {
      var parts = [];
      if (fCount > 0) parts.push(fCount + ' ' + (fCount === 1 ? (t.folder || 'folder') : (t.folders || 'folders')));
      if (dCount > 0) parts.push(dCount + ' ' + (dCount === 1 ? (t.document || 'document') : (t.documents || 'documents')));
      if (aCount > 0) parts.push(aCount + ' ' + (t.audio || 'audio'));
      if (vCount > 0) parts.push(vCount + ' ' + (vCount === 1 ? (t.video || 'video') : (t.videos || 'videos')));
      if (parts.length > 0) return parts.join(' · ');
      return '0 ' + (t.items || 'items');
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
      var crumbs = [];
      if (rootLabel) crumbs.push({ label: rootLabel, depth: -1 });
      crumbs.push({ label: baseTitle, depth: 0 });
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

    function hydrateArt() {
      var h = getUI();
      if (!h.artSVG) return;
      root.querySelectorAll('[data-exp-art]').forEach(function (el) {
        if (el.querySelector('svg')) return;
        var parts = (el.getAttribute('data-exp-art') || '').split('|');
        el.innerHTML = h.artSVG(parts[0] || '#14265C', parts[1] || '#1E4FA3', parts[2] || 'folder', parseInt(parts[3], 10) || 300);
      });
    }

    function renderNodes(folders, docs, audios, videos, esc, ic, artSVG) {
      var h = '';
      if (folders.length) {
        h += '<div class="grid g3 ar-grid-folders">';
        folders.forEach(function (f, idx) {
          var counts = countTree(f.children || []);
          var meta = formatCountLabel(counts.folders, counts.docs, counts.audios, counts.videos);
          var h1 = f.h1 || '#14265C', h2 = f.h2 || '#1E4FA3', gl = f.glyph || 'folder', sd = f.seed || (300 + idx);
          var artHtml = f.cover
            ? '<div class="art"><img src="' + esc(f.cover) + '" alt="' + esc(f.title) + '"/></div>'
            : '<div class="art" data-exp-art="' + esc(h1 + '|' + h2 + '|' + gl + '|' + sd) + '">' + (artSVG ? artSVG(h1, h2, gl, sd) : '') + '</div>';
          h += '<div class="card ar-card clickcard" role="button" tabindex="0" data-open-folder="' + esc(f.id) + '" aria-label="' + esc((t.arOpenFolder || 'Open folder') + ': ' + f.title) + '">'
            + artHtml
            + '<div class="body">'
            + '<h3>' + esc(f.title) + '</h3>'
            + '<div class="ar-card-meta"><span class="ar-count">' + esc(meta) + '</span>'
            + (f.demo ? '<span class="ar-demo-chip">' + esc(t.arDemoFolder || 'Demo folder — contents from the Trust [TBC]') + '</span>' : '')
            + '</div>'
            + '<span class="btn ' + esc(openBtnClass) + ' btn-sm" style="align-self:flex-start" aria-hidden="true">' + ic('folder') + ' ' + esc(t.arOpenFolder || 'Open folder') + '</span>'
            + '</div></div>';
        });
        h += '</div>';
      }

      var files = docs.concat(audios).concat(videos || []);
      if (files.length) {
        var visible = files.slice(0, shown);
        h += '<ul class="ar-file-list"' + (folders.length ? ' style="margin-top:.8rem"' : '') + '>';
        visible.forEach(function (item) {
          if (item.type === 'audio') {
            h += '<li class="ar-file-row">'
              + '<div class="ar-file-main"><span class="ar-file-icon" style="color:var(--icon)">' + ic('headphones') + '</span>'
              + '<span class="ar-file-title">' + esc(item.title) + '</span></div>'
              + '<div class="ar-file-side"><span class="ar-file-pages">' + esc(t.audio || 'audio') + ' · <span class="tbc">' + esc(t.tbc || '[TBC]') + '</span></span>'
              + '<button type="button" class="btn btn-navy btn-sm ar-read-btn" data-open-media="' + esc(item.id) + '" data-media-type="audio" aria-label="' + esc((t.listen || 'Listen') + ' ' + item.title) + '">'
              + ic('play') + ' ' + esc(t.listen || 'Listen') + '</button></div>'
              + '</li>';
          } else if (item.type === 'video') {
            h += '<li class="ar-file-row">'
              + '<div class="ar-file-main"><span class="ar-file-icon" style="color:var(--icon)">' + ic('video') + '</span>'
              + '<span class="ar-file-title">' + esc(item.title) + '</span></div>'
              + '<div class="ar-file-side"><span class="ar-file-pages">' + esc(t.video || 'video') + ' · <span class="tbc">' + esc(t.tbc || '[TBC]') + '</span></span>'
              + '<button type="button" class="btn btn-navy btn-sm ar-read-btn" data-open-media="' + esc(item.id) + '" data-media-type="video" aria-label="' + esc((t.watchBtn || 'Watch') + ' ' + item.title) + '">'
              + ic('play') + ' ' + esc(t.watchBtn || 'Watch') + '</button></div>'
              + '</li>';
          } else {
            var pages = Number(item.pages) || (Array.isArray(item.pageTexts) ? item.pageTexts.length : 1);
            h += '<li class="ar-file-row">'
              + '<div class="ar-file-main"><span class="ar-file-icon">' + ic('file') + '</span>'
              + '<span class="ar-file-title">' + esc(item.title) + '</span></div>'
              + '<div class="ar-file-side"><span class="ar-file-pages">' + pages + ' ' + esc(t.pages || 'pages') + '</span>'
              + '<button type="button" class="btn btn-navy btn-sm ar-read-btn" data-open-doc="' + esc(item.id) + '" aria-label="' + esc((t.arRead || 'Read') + ' ' + item.title) + '">'
              + ic('bookopen') + ' ' + esc(t.arRead || 'Read') + '</button></div>'
              + '</li>';
          }
        });
        h += '</ul>';
        if (files.length > shown) {
          h += '<div style="text-align:center;margin-top:1.2rem"><button type="button" class="btn btn-alt loadmore" data-exp-more>' + esc(t.loadmore || 'Load more') + '</button></div>';
        }
      }
      return h;
    }

    function render(focusHeading) {
      var h = getUI();
      var esc = h.esc, ic = h.ic, artSVG = h.artSVG;
      var all = currentNodes();
      var q = query.trim().toLowerCase();
      var hits = q ? all.filter(function (n) {
        return (n.title || '').toLowerCase().indexOf(q) > -1;
      }) : all;

      var folders = hits.filter(function (n) { return n.type === 'folder'; });
      var docs = hits.filter(function (n) { return n.type === 'doc'; });
      var audios = hits.filter(function (n) { return n.type === 'audio'; });
      var videos = hits.filter(function (n) { return n.type === 'video'; });

      var crumbs = currentCrumbs();
      var html = '<div class="ar-bar" style="margin-bottom:1rem">';
      if (path.length > 0) {
        html += '<button type="button" class="btn btn-sm btn-alt ar-back">' + esc(t.back || '← Back') + '</button>';
      }
      html += '<nav class="ar-crumbs" aria-label="Explorer breadcrumb">';
      crumbs.forEach(function (c, idx) {
        if (idx > 0) html += '<span class="ar-sep">›</span>';
        if (idx === crumbs.length - 1) {
          html += '<span class="ar-crumb-current" id="incHeading-' + esc(panelKey) + '" tabindex="-1" aria-current="page">' + esc(c.label) + '</span>';
        } else if (c.depth < 0) {
          html += '<button type="button" class="ar-crumb" data-depth="0">' + esc(c.label) + '</button>';
        } else {
          html += '<button type="button" class="ar-crumb" data-depth="' + c.depth + '">' + esc(c.label) + '</button>';
        }
      });
      html += '</nav></div>';

      if (root.getAttribute('data-show-search') !== '0') {
        html += '<div class="searchline" style="margin:1rem 0">'
          + '<input id="incSearch-' + esc(panelKey) + '" type="search" class="ar-search" placeholder="' + esc(t.arSearchFolder || 'Search within folder') + '" value="' + esc(query) + '" aria-label="' + esc(t.arSearchFolder || 'Search within folder') + '">'
          + '<span class="count" id="incCount-' + esc(panelKey) + '">' + esc(formatCountLabel(folders.length, docs.length, audios.length, videos.length)) + '</span>'
          + '</div>';
      }

      html += '<div id="incContent-' + esc(panelKey) + '">';
      if (!all.length) {
        html += '<div class="noticebox" style="margin:1rem 0">' + ic('info') + '<span>' + esc(t.libEmptyFolder || 'This folder is empty — contents from the Trust [TBC]') + '</span></div>';
      } else if (!hits.length) {
        html += '<div class="noticebox" style="margin:1rem 0">' + ic('search') + '<span>' + esc(t.noMatches || 'No matches — try another spelling.') + '</span></div>';
      } else {
        html += renderNodes(folders, docs, audios, videos, esc, ic, artSVG);
      }
      html += '</div>';

      root.innerHTML = html;

      var sInput = root.querySelector('#incSearch-' + panelKey);
      if (sInput) {
        sInput.addEventListener('input', function () {
          var pos = sInput.selectionStart;
          query = sInput.value;
          updateContentOnly();
          var nextIn = root.querySelector('#incSearch-' + panelKey);
          if (nextIn) {
            nextIn.focus();
            try { nextIn.setSelectionRange(pos, pos); } catch (e) {}
          }
        });
      }

      if (focusHeading) {
        var hd = root.querySelector('#incHeading-' + panelKey);
        if (hd && hd.focus) hd.focus();
      }
    }

    function updateContentOnly() {
      var h = getUI();
      var esc = h.esc, ic = h.ic, artSVG = h.artSVG;
      var wrap = root.querySelector('#incContent-' + panelKey);
      var cnt = root.querySelector('#incCount-' + panelKey);
      var all = currentNodes();
      var q = query.trim().toLowerCase();
      var hits = q ? all.filter(function (n) {
        return (n.title || '').toLowerCase().indexOf(q) > -1;
      }) : all;
      var folders = hits.filter(function (n) { return n.type === 'folder'; });
      var docs = hits.filter(function (n) { return n.type === 'doc'; });
      var audios = hits.filter(function (n) { return n.type === 'audio'; });
      var videos = hits.filter(function (n) { return n.type === 'video'; });
      if (cnt) cnt.textContent = formatCountLabel(folders.length, docs.length, audios.length, videos.length);
      if (!wrap) return;
      if (!all.length) {
        wrap.innerHTML = '<div class="noticebox" style="margin:1rem 0">' + ic('info') + '<span>' + esc(t.libEmptyFolder || '') + '</span></div>';
      } else if (!hits.length) {
        wrap.innerHTML = '<div class="noticebox" style="margin:1rem 0">' + ic('search') + '<span>' + esc(t.noMatches || '') + '</span></div>';
      } else {
        wrap.innerHTML = renderNodes(folders, docs, audios, videos, esc, ic, artSVG);
      }
    }

    root.addEventListener('click', function (e) {
      var fCard = e.target.closest('[data-open-folder]');
      if (fCard) {
        path.push(fCard.getAttribute('data-open-folder'));
        query = '';
        shown = 24;
        render(true);
        return;
      }
      var back = e.target.closest('.ar-back');
      if (back && path.length > 0) {
        path.pop();
        query = '';
        shown = 24;
        render(true);
        return;
      }
      var crumb = e.target.closest('.ar-crumb[data-depth]');
      if (crumb) {
        var d = parseInt(crumb.getAttribute('data-depth'), 10) || 0;
        path = d <= 0 ? [] : path.slice(0, d);
        query = '';
        shown = 24;
        render(true);
        return;
      }
      var moreBtn = e.target.closest('[data-exp-more]');
      if (moreBtn) {
        shown += 24;
        updateContentOnly();
        return;
      }
      var docBtn = e.target.closest('[data-open-doc]');
      if (docBtn) {
        var h = getUI();
        var id = docBtn.getAttribute('data-open-doc');
        var found = findNodeById(tree, id, [baseTitle]);
        if (found && h.UI && typeof h.UI.openReader === 'function') {
          var doc = found.node;
          var pages = Array.isArray(doc.pageTexts) && doc.pageTexts.length
            ? doc.pageTexts
            : new Array(Math.max(1, Number(doc.pages) || 1)).fill({ tbc: t.arTbcText || '[TBC]' });
          h.UI.openReader(found.pathTitles.join(' › '), doc.title, pages);
        }
        return;
      }
      var mediaBtn = e.target.closest('[data-open-media]');
      if (mediaBtn) {
        var hm = getUI();
        var mid = mediaBtn.getAttribute('data-open-media');
        var mType = mediaBtn.getAttribute('data-media-type') || 'audio';
        var mf = findNodeById(tree, mid, [baseTitle]);
        if (mf && hm.UI && typeof hm.UI.openModal === 'function') {
          var pendingMsg = mType === 'video'
            ? (t.videoPending || 'Video will be published by the Trust')
            : (t.audioPending || 'Audio will be published by the Trust.');
          var aBody = '<div style="text-align:center;padding:1.4rem 1rem;display:flex;flex-direction:column;align-items:center;gap:1rem">'
            + '<div style="width:64px;height:64px;border-radius:50%;background:var(--alt);color:var(--text-accent);display:flex;align-items:center;justify-content:center;border:1px solid var(--line)">'
            + hm.ic(mType === 'video' ? 'video' : 'headphones')
            + '</div>'
            + '<p class="tbc" style="margin:0;font-size:.92rem">' + hm.esc(pendingMsg) + ' <span class="tbc">' + hm.esc(t.tbc || '[TBC]') + '</span></p>'
            + '</div>';
          hm.UI.openModal(hm.esc(mf.node.title), aBody, false);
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

    render(false);
    if (!window.AAMET_UI || typeof window.AAMET_UI.artSVG !== 'function') {
      window.addEventListener('load', hydrateArt);
      setTimeout(hydrateArt, 0);
      setTimeout(hydrateArt, 120);
    }
  }

  function boot() {
    document.querySelectorAll('[data-aamet-explorer]').forEach(initExplorer);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
