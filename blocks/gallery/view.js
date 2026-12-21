(function () {
  'use strict';
  function initGallery(root) {
    function getUI() { return window.AAMET_UI || {}; }
    function esc(s) { var fn = getUI().esc; return fn ? fn(s) : String(s || ''); }
    function ic(name) { var fn = getUI().ic; return fn ? fn(name) : ''; }
    function artSVG(c1, c2, g, s) {
      var fn = getUI().artSVG;
      if (fn) return fn(c1, c2, g, s);
      return '<svg viewBox="0 0 400 250" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice" aria-hidden="true">'
        + '<rect width="400" height="250" fill="' + esc(c1 || '#14265C') + '"/>'
        + '<circle cx="330" cy="45" r="70" fill="#F0B429" fill-opacity="0.16"/>'
        + '<circle cx="65" cy="215" r="85" fill="#ffffff" fill-opacity="0.08"/>'
        + '<use href="#i-' + esc(g || 'cam') + '" x="152" y="77" width="96" height="96" fill="#ffffff" fill-opacity="0.24"/>'
        + '</svg>';
    }

    var albums = [];
    var t = {};
    try { albums = JSON.parse(root.getAttribute('data-albums') || '[]'); } catch (e) {}
    try { t = JSON.parse(root.getAttribute('data-strings') || '{}'); } catch (e) {}

    var baseUrl = root.getAttribute('data-base-url') || '/gallery/';
    var MONTHS = Array.isArray(t.months) && t.months.length === 12
      ? t.months
      : ['January','February','March','April','May','June','July','August','September','October','November','December'];

    var CATS = [
      { id: 'all',   label: t.allCats || 'All categories', icon: 'cam' },
      { id: 'pooja', label: t.pooja || 'Guru Pooja / Swathi Pooja', icon: 'lotus' },
      { id: 'govt',  label: t.govt || 'Government Functions', icon: 'flag' },
      { id: 'local', label: t.local || 'Local Functions', icon: 'users' }
    ];

    var validCats = ['pooja', 'govt', 'local'];
    var urlParams = new URLSearchParams(window.location.search || '');
    var initCat = urlParams.get('cat') || root.getAttribute('data-cat') || 'all';
    if (validCats.indexOf(initCat) === -1) initCat = 'all';

    var state = { cat: initCat, year: null, month: null, eventId: null, query: '', shown: 12 };

    function getAlbum(id) {
      return albums.filter(function (a) { return a.id === id; })[0] || null;
    }

    function getChildren(parentId) {
      return albums.filter(function (a) { return a.parentId === parentId; });
    }

    function getAncestors(evObj) {
      var chain = [];
      var seen = {};
      var cur = evObj;
      while (cur && !seen[cur.id]) {
        seen[cur.id] = true;
        chain.unshift(cur);
        cur = cur.parentId ? getAlbum(cur.parentId) : null;
      }
      return chain;
    }

    // Deep-link ?album=<slug|id>
    var initAlbum = urlParams.get('album') || root.getAttribute('data-album') || '';
    if (initAlbum) {
      var matched = albums.filter(function (a) {
        return a.slug === initAlbum || a.id === initAlbum || a.id === 'album-' + initAlbum;
      })[0];
      if (matched) {
        var chain = getAncestors(matched);
        var rootAlb = chain[0] || matched;
        state.cat = validCats.indexOf(rootAlb.cat) > -1 ? rootAlb.cat : 'all';
        state.year = (rootAlb.date || '2026').slice(0, 4);
        state.month = (rootAlb.date || '2026-01').slice(5, 7);
        state.eventId = matched.id;
      }
    }

    function filteredAlbums() {
      return albums.filter(function (a) {
        return !a.parentId && (state.cat === 'all' || a.cat === state.cat);
      });
    }

    function formatCounts(evCount, pCount, vCount, cCount) {
      var parts = [];
      if (cCount && cCount > 0) {
        parts.push(cCount + ' ' + (cCount === 1 ? (t.child || 'folder') : (t.children || 'folders')));
      }
      if (evCount !== null && evCount !== undefined) {
        parts.push(evCount + ' ' + (evCount === 1 ? (t.event || 'event') : (t.eventsCount || t.events || 'events')));
      }
      if (pCount > 0 || (evCount === null && (!cCount || cCount === 0))) {
        parts.push(pCount + ' ' + (pCount === 1 ? (t.photo || 'photo') : (t.photos || 'photos')));
      }
      if (vCount > 0) {
        parts.push(vCount + ' ' + (vCount === 1 ? (t.video || 'video') : (t.videos || 'videos')));
      }
      return parts.join(' · ');
    }

    function catUrl(catId) {
      if (catId === 'all') return baseUrl;
      return baseUrl + (baseUrl.indexOf('?') > -1 ? '&' : '?') + 'cat=' + encodeURIComponent(catId);
    }

    function computeCountLabel(level, list) {
      var q = state.query.trim().toLowerCase();
      if (level === 'event') {
        var ev = getAlbum(state.eventId);
        if (!ev) return '';
        var ch = getChildren(ev.id).filter(function (c) {
          return !q || (c.title || '').toLowerCase().indexOf(q) > -1 || (c.date || '').indexOf(q) > -1;
        });
        return formatCounts(null, ev.photos || 0, ev.videos || 0, ch.length);
      }
      if (level === 'month') {
        var mEvs = list.filter(function (a) {
          return (a.date || '').slice(0, 4) === state.year && (a.date || '').slice(5, 7) === state.month
            && (!q || (a.title || '').toLowerCase().indexOf(q) > -1 || (a.date || '').indexOf(q) > -1);
        });
        var mp = 0, mv = 0;
        mEvs.forEach(function (a) { mp += Number(a.photos) || 0; mv += Number(a.videos) || 0; });
        return formatCounts(mEvs.length, mp, mv);
      }
      if (level === 'year') {
        var yEvs = list.filter(function (a) { return (a.date || '').slice(0, 4) === state.year; });
        var yp = 0, yv = 0;
        yEvs.forEach(function (a) { yp += Number(a.photos) || 0; yv += Number(a.videos) || 0; });
        return formatCounts(yEvs.length, yp, yv);
      }
      var ap = 0, av = 0;
      list.forEach(function (a) { ap += Number(a.photos) || 0; av += Number(a.videos) || 0; });
      return formatCounts(list.length, ap, av);
    }

    function renderContent(level, list) {
      var q = state.query.trim().toLowerCase();
      if (level === 'event') {
        var evObj = getAlbum(state.eventId);
        if (!evObj) {
          return '<div class="noticebox gl-empty">' + ic('info') + '<span>' + esc(t.noEvents || 'No events here yet') + ' ' + esc(t.tbc || '[TBC]') + '</span></div>';
        }
        var catCols = { pooja: ['#7A1F2B', '#D9A62E'], govt: ['#14265C', '#1E4FA3'], local: ['#0E5548', '#1E8FA3'] };
        var cols = catCols[evObj.cat] || ['#14265C', '#1E4FA3'];

        var allChildren = getChildren(evObj.id);
        var children = allChildren.filter(function (c) {
          return !q || (c.title || '').toLowerCase().indexOf(q) > -1 || (c.date || '').indexOf(q) > -1;
        });

        var pCount = evObj.photoUrls && evObj.photoUrls.length ? evObj.photoUrls.length : (Number(evObj.photos) || 0);
        var vCount = evObj.videoUrls && evObj.videoUrls.length ? evObj.videoUrls.length : (Number(evObj.videos) || 0);
        var total = pCount + vCount;
        var showMedia = total > 0 && (!q || (evObj.title || '').toLowerCase().indexOf(q) > -1);

        var h = '';
        if (children.length > 0) {
          h += '<div class="grid g3 ar-grid-folders">';
          children.forEach(function (c, idx) {
            var cCols = catCols[c.cat] || ['#14265C', '#1E4FA3'];
            var grandCh = getChildren(c.id);
            var coverHtml = c.cover
              ? '<img src="' + esc(c.cover) + '" alt="' + esc(c.title) + '">'
              : artSVG(cCols[0], cCols[1], 'cam', idx + 1);
            h += '<div class="card ar-card clickcard" role="button" tabindex="0" data-gevent="' + esc(c.id) + '">'
              + '<div class="art">' + coverHtml + '</div>'
              + '<div class="body"><h3>' + esc(c.title) + '</h3>'
              + '<div class="ar-card-meta"><span class="ar-count">' + esc(c.date) + ' · ' + esc(formatCounts(null, c.photos || 0, c.videos || 0, grandCh.length)) + '</span>'
              + (c.demo ? '<span class="ar-demo-chip">' + esc(t.demoFolder || 'Demo folder — contents from the Trust [TBC]') + '</span>' : '')
              + '</div><span class="btn btn-navy btn-sm" style="align-self:flex-start" aria-hidden="true">' + ic('folder') + ' ' + esc(t.openFolder || 'Open folder') + '</span>'
              + '</div></div>';
          });
          h += '</div>';
        }

        if (showMedia) {
          var showCount = Math.min(state.shown, total);
          h += '<div class="gl-grid-media' + (children.length > 0 ? ' ar-mixed-gap' : '') + '" id="glMediaGrid">';
          for (var i = 0; i < showCount; i++) {
            if (i < pCount) {
              var pUrl = evObj.photoUrls && evObj.photoUrls[i] ? evObj.photoUrls[i] : '';
              var pCap = (t.photoOf || 'photo {i} of {n}').replace('{i}', i + 1).replace('{n}', pCount);
              h += '<button type="button" class="gl-tile gl-tile-photo" data-lb-idx="' + i + '" aria-label="' + esc(evObj.title + ' · ' + pCap) + '">'
                + '<div class="gl-tile-art">'
                + (pUrl ? '<img src="' + esc(pUrl) + '" alt="' + esc(evObj.title + ' — ' + pCap) + '" style="width:100%;height:100%;object-fit:cover">' : artSVG(cols[0], cols[1], 'cam', i + 1))
                + '</div>'
                + '<span class="gl-tile-cap">' + esc(pCap) + '</span>'
                + '</button>';
            } else {
              var vIdx = i - pCount;
              h += '<button type="button" class="gl-tile gl-tile-video" data-gl-video="' + vIdx + '" aria-label="' + esc(evObj.title + ' · ' + (t.video || 'video') + ' ' + (vIdx + 1)) + '">'
                + '<div class="gl-tile-art gl-tile-art-video">'
                + artSVG(cols[0], cols[1], 'cam', 50 + vIdx)
                + '<span class="gl-video-badge" aria-hidden="true"><svg viewBox="0 0 24 24" class="ic"><polygon points="8,5 19,12 8,19" fill="currentColor"/></svg></span>'
                + '</div>'
                + '<span class="gl-tile-cap">' + esc((t.video || 'video') + ' ' + (vIdx + 1)) + '</span>'
                + '</button>';
            }
          }
          h += '</div>';
          if (total > 12) {
            var allDone = state.shown >= total;
            h += '<div class="gl-more-wrap"><button type="button" class="btn btn-navy gl-loadmore" data-gl-more' + (allDone ? ' disabled' : '') + '>'
              + esc(allDone ? (t.allShown || 'All photos shown') : (t.loadMore || 'Load more')) + '</button></div>';
          }
          h += '<div class="noticebox" style="margin-top:1rem">' + ic('info') + '<span>' + esc(t.photosNote || 'Real photographs will be supplied by the Trust.') + ' ' + esc(t.tbc || '[TBC]') + '</span></div>';
        }

        if (!children.length && !showMedia) {
          if (q) {
            return '<div class="noticebox" style="margin:1rem 0">' + ic('search') + '<span>' + esc(t.noMatches || 'No matches.') + '</span></div>';
          }
          return '<div class="noticebox gl-empty">' + ic('info') + '<span>' + esc(t.noEvents || 'No events here yet') + ' ' + esc(t.tbc || '[TBC]') + '</span></div>';
        }
        return h;
      }

      if (level === 'root') {
        var years = {};
        list.forEach(function (a) {
          var y = (a.date || '2026').slice(0, 4);
          if (!years[y]) years[y] = { events: 0, photos: 0, videos: 0, demo: false };
          years[y].events++;
          years[y].photos += Number(a.photos) || 0;
          years[y].videos += Number(a.videos) || 0;
          if (a.demo) years[y].demo = true;
        });
        var yKeys = Object.keys(years).sort().reverse().filter(function (y) {
          if (!q) return true;
          if (y.indexOf(q) > -1) return true;
          return list.some(function (a) {
            return (a.date || '').slice(0, 4) === y && ((a.title || '').toLowerCase().indexOf(q) > -1 || (a.date || '').indexOf(q) > -1);
          });
        });
        if (!Object.keys(years).length) return '<div class="noticebox gl-empty">' + ic('info') + '<span>' + esc(t.noEvents || 'No events here yet') + ' ' + esc(t.tbc || '[TBC]') + '</span></div>';
        if (!yKeys.length) return '<div class="noticebox" style="margin:1rem 0">' + ic('search') + '<span>' + esc(t.noMatches || 'No matches.') + '</span></div>';
        var h = '<div class="grid g3 ar-grid-folders">';
        yKeys.forEach(function (y) {
          h += '<div class="card ar-card clickcard" role="button" tabindex="0" data-gyear="' + esc(y) + '">'
            + '<div class="art">' + artSVG('#14265C', '#1E4FA3', 'cam', parseInt(y, 10) || 2026) + '</div>'
            + '<div class="body"><h3>' + esc(y) + '</h3>'
            + '<div class="ar-card-meta"><span class="ar-count">' + esc(formatCounts(years[y].events, years[y].photos, years[y].videos)) + '</span>'
            + (years[y].demo ? '<span class="ar-demo-chip">' + esc(t.demoFolder || 'Demo folder — contents from the Trust [TBC]') + '</span>' : '')
            + '</div><span class="btn btn-navy btn-sm" style="align-self:flex-start" aria-hidden="true">' + ic('folder') + ' ' + esc(t.openFolder || 'Open folder') + '</span>'
            + '</div></div>';
        });
        return h + '</div>';
      }

      if (level === 'year') {
        var yList = list.filter(function (a) { return (a.date || '').slice(0, 4) === state.year; });
        var months = {};
        yList.forEach(function (a) {
          var m = (a.date || '2026-01').slice(5, 7);
          if (!months[m]) months[m] = { events: 0, photos: 0, videos: 0, demo: false };
          months[m].events++;
          months[m].photos += Number(a.photos) || 0;
          months[m].videos += Number(a.videos) || 0;
          if (a.demo) months[m].demo = true;
        });
        var mKeys = Object.keys(months).sort().reverse().filter(function (m) {
          if (!q) return true;
          var mName = MONTHS[Math.max(0, (parseInt(m, 10) || 1) - 1)] || m;
          if (mName.toLowerCase().indexOf(q) > -1) return true;
          return yList.some(function (a) {
            return (a.date || '').slice(5, 7) === m && ((a.title || '').toLowerCase().indexOf(q) > -1 || (a.date || '').indexOf(q) > -1);
          });
        });
        if (!Object.keys(months).length) return '<div class="noticebox gl-empty">' + ic('info') + '<span>' + esc(t.noEvents || 'No events here yet') + ' ' + esc(t.tbc || '[TBC]') + '</span></div>';
        if (!mKeys.length) return '<div class="noticebox" style="margin:1rem 0">' + ic('search') + '<span>' + esc(t.noMatches || 'No matches.') + '</span></div>';
        var h = '<div class="grid g3 ar-grid-folders">';
        mKeys.forEach(function (m) {
          var mName = (MONTHS[Math.max(0, (parseInt(m, 10) || 1) - 1)] || m) + ' ' + state.year;
          h += '<div class="card ar-card clickcard" role="button" tabindex="0" data-gmonth="' + esc(m) + '">'
            + '<div class="art">' + artSVG('#14265C', '#1E4FA3', 'cam', parseInt(state.year + m, 10) || 202601) + '</div>'
            + '<div class="body"><h3>' + esc(mName) + '</h3>'
            + '<div class="ar-card-meta"><span class="ar-count">' + esc(formatCounts(months[m].events, months[m].photos, months[m].videos)) + '</span>'
            + (months[m].demo ? '<span class="ar-demo-chip">' + esc(t.demoFolder || 'Demo folder — contents from the Trust [TBC]') + '</span>' : '')
            + '</div><span class="btn btn-navy btn-sm" style="align-self:flex-start" aria-hidden="true">' + ic('folder') + ' ' + esc(t.openFolder || 'Open folder') + '</span>'
            + '</div></div>';
        });
        return h + '</div>';
      }

      var evs = list.filter(function (a) {
        return (a.date || '').slice(0, 4) === state.year && (a.date || '').slice(5, 7) === state.month
          && (!q || (a.title || '').toLowerCase().indexOf(q) > -1 || (a.date || '').indexOf(q) > -1);
      });
      if (!evs.length) return '<div class="noticebox" style="margin:1rem 0">' + ic('search') + '<span>' + esc(t.noMatches || 'No matches.') + '</span></div>';
      var catCols = { pooja: ['#7A1F2B', '#D9A62E'], govt: ['#14265C', '#1E4FA3'], local: ['#0E5548', '#1E8FA3'] };
      var h = '<div class="grid g3 ar-grid-folders">';
      evs.forEach(function (a, idx) {
        var cols = catCols[a.cat] || ['#14265C', '#1E4FA3'];
        var chCount = getChildren(a.id).length;
        var coverHtml = a.cover
          ? '<img src="' + esc(a.cover) + '" alt="' + esc(a.title) + '">'
          : artSVG(cols[0], cols[1], 'cam', idx + 1);
        var btnLbl = chCount > 0 ? (t.openFolder || 'Open folder') : (t.openAlbum || 'Open album');
        h += '<div class="card ar-card clickcard" role="button" tabindex="0" data-gevent="' + esc(a.id) + '">'
          + '<div class="art">' + coverHtml + '</div>'
          + '<div class="body"><h3>' + esc(a.title) + '</h3>'
          + '<div class="ar-card-meta"><span class="ar-count">' + esc(a.date) + ' · ' + esc(formatCounts(null, a.photos || 0, a.videos || 0, chCount)) + '</span>'
          + (a.demo ? '<span class="ar-demo-chip">' + esc(t.demoFolder || 'Demo folder — contents from the Trust [TBC]') + '</span>' : '')
          + '</div><span class="btn btn-navy btn-sm" style="align-self:flex-start" aria-hidden="true">' + ic('folder') + ' ' + esc(btnLbl) + '</span>'
          + '</div></div>';
      });
      return h + '</div>';
    }

    function render(focusHeading) {
      var list = filteredAlbums();
      var isRoot = !state.year && !state.month && !state.eventId;
      var level = isRoot ? 'root' : (!state.month && !state.eventId ? 'year' : (!state.eventId ? 'month' : 'event'));

      var html = '<div class="gl-wrap">';
      html += '<nav class="tabs" aria-label="' + esc(t.gallery || 'Gallery') + '">';
      CATS.forEach(function (c) {
        var sel = state.cat === c.id ? 'true' : 'false';
        var cur = state.cat === c.id ? ' aria-current="page"' : '';
        html += '<a class="tab" href="' + esc(catUrl(c.id)) + '" data-gcat="' + esc(c.id) + '" aria-selected="' + sel + '"' + cur + '>'
          + ic(c.icon) + ' ' + esc(c.label) + '</a>';
      });
      html += '</nav>';

      if (!isRoot) {
        html += '<div class="ar-bar">'
          + '<button type="button" class="btn btn-sm btn-alt ar-back" data-gback>' + esc(t.back || '← Back') + '</button>'
          + '<nav class="ar-crumbs" aria-label="Gallery breadcrumb">'
          + '<button type="button" class="ar-crumb" data-gjump="root">' + esc(t.gallery || 'Gallery') + '</button>';
        if (state.month === null) {
          html += '<span class="ar-sep">›</span><span class="ar-crumb-current" id="glHeading" tabindex="-1">' + esc(state.year) + '</span>';
        } else if (state.eventId === null) {
          var mLbl = MONTHS[Math.max(0, (parseInt(state.month, 10) || 1) - 1)] || state.month;
          html += '<span class="ar-sep">›</span><button type="button" class="ar-crumb" data-gjump="year">' + esc(state.year) + '</button>'
            + '<span class="ar-sep">›</span><span class="ar-crumb-current" id="glHeading" tabindex="-1">' + esc(mLbl) + '</span>';
        } else {
          var ev = getAlbum(state.eventId);
          var mLbl2 = MONTHS[Math.max(0, (parseInt(state.month, 10) || 1) - 1)] || state.month;
          html += '<span class="ar-sep">›</span><button type="button" class="ar-crumb" data-gjump="year">' + esc(state.year) + '</button>'
            + '<span class="ar-sep">›</span><button type="button" class="ar-crumb" data-gjump="month">' + esc(mLbl2) + '</button>';
          var chain = ev ? getAncestors(ev) : [];
          if (chain.length) {
            chain.forEach(function (anc, idx) {
              html += '<span class="ar-sep">›</span>';
              if (idx < chain.length - 1) {
                html += '<button type="button" class="ar-crumb" data-gjump="album" data-gjump-id="' + esc(anc.id) + '">' + esc(anc.title) + '</button>';
              } else {
                html += '<span class="ar-crumb-current" id="glHeading" tabindex="-1">' + esc(anc.title) + '</span>';
              }
            });
          } else {
            html += '<span class="ar-sep">›</span><span class="ar-crumb-current" id="glHeading" tabindex="-1">Event</span>';
          }
        }
        html += '</nav></div>';
      }

      html += '<div class="searchline">'
        + '<input id="glSearch" type="search" placeholder="' + esc(t.searchFolder || 'Search within folder') + '" aria-label="' + esc(t.searchFolder || 'Search within folder') + '" value="' + esc(state.query) + '">'
        + '<span class="count" id="glCount">' + esc(computeCountLabel(level, list)) + '</span>'
        + '</div>';
      html += '<div id="glContent">' + renderContent(level, list) + '</div></div>';
      root.innerHTML = html;

      var sInput = root.querySelector('#glSearch');
      if (sInput) {
        sInput.addEventListener('input', function () {
          var pos = sInput.selectionStart;
          state.query = sInput.value;
          var cnt = root.querySelector('#glCount');
          var wrap = root.querySelector('#glContent');
          if (cnt) cnt.textContent = computeCountLabel(level, list);
          if (wrap) wrap.innerHTML = renderContent(level, list);
          var nextIn = root.querySelector('#glSearch');
          if (nextIn) {
            nextIn.focus();
            try { nextIn.setSelectionRange(pos, pos); } catch (e) {}
          }
        });
      }
      if (focusHeading) {
        var hd = root.querySelector('#glHeading');
        if (hd && hd.focus) hd.focus();
      }
    }

    root.addEventListener('click', function (e) {
      var cLink = e.target.closest('[data-gcat]');
      if (cLink) {
        e.preventDefault();
        state.cat = cLink.getAttribute('data-gcat');
        state.year = null; state.month = null; state.eventId = null; state.query = '';
        if (window.history && window.history.replaceState) {
          window.history.replaceState(null, '', catUrl(state.cat));
        }
        render(); return;
      }
      var y = e.target.closest('[data-gyear]');
      if (y) { state.year = y.getAttribute('data-gyear'); state.month = null; state.eventId = null; state.query = ''; render(true); return; }
      var m = e.target.closest('[data-gmonth]');
      if (m) { state.month = m.getAttribute('data-gmonth'); state.eventId = null; state.query = ''; render(true); return; }
      var ev = e.target.closest('[data-gevent]');
      if (ev) { state.eventId = ev.getAttribute('data-gevent'); state.shown = 12; state.query = ''; render(true); return; }
      if (e.target.closest('[data-gback]')) {
        if (state.eventId !== null) {
          var curEv = getAlbum(state.eventId);
          state.eventId = (curEv && curEv.parentId) ? curEv.parentId : null;
          state.shown = 12;
        }
        else if (state.month !== null) state.month = null;
        else state.year = null;
        state.query = ''; render(true); return;
      }
      var jump = e.target.closest('[data-gjump]');
      if (jump) {
        var j = jump.getAttribute('data-gjump');
        if (j === 'root') { state.year = null; state.month = null; state.eventId = null; }
        else if (j === 'year') { state.month = null; state.eventId = null; }
        else if (j === 'month') { state.eventId = null; }
        else if (j === 'album') { state.eventId = jump.getAttribute('data-gjump-id') || null; state.shown = 12; }
        state.query = ''; render(true); return;
      }
      if (e.target.closest('[data-gl-more]')) { state.shown += 12; render(); return; }
      var vTile = e.target.closest('[data-gl-video]');
      var curUI = getUI();
      if (vTile) {
        var evV = albums.filter(function (x) { return x.id === state.eventId; })[0];
        var vIdx = parseInt(vTile.getAttribute('data-gl-video'), 10) || 0;
        var vUrl = evV && evV.videoUrls && evV.videoUrls[vIdx] ? evV.videoUrls[vIdx] : '';
        if (vUrl && typeof curUI.openLightbox === 'function') {
          var vpCount = evV.photoUrls && evV.photoUrls.length ? evV.photoUrls.length : (Number(evV.photos) || 0);
          var vCount = evV.videoUrls && evV.videoUrls.length ? evV.videoUrls.length : (Number(evV.videos) || 0);
          var allMedia = [];
          for (var pi = 0; pi < vpCount; pi++) {
            var pCapV = (t.photoOf || 'photo {i} of {n}').replace('{i}', pi + 1).replace('{n}', vpCount);
            allMedia.push({
              type: 'photo',
              title: evV.title,
              url: evV.photoUrls && evV.photoUrls[pi] ? evV.photoUrls[pi] : '',
              caption: evV.title + ' — ' + pCapV,
              seed: pi + 1
            });
          }
          for (var vi = 0; vi < vCount; vi++) {
            allMedia.push({
              type: 'video',
              title: evV.title,
              url: evV.videoUrls && evV.videoUrls[vi] ? evV.videoUrls[vi] : '',
              caption: evV.title + ' — ' + (t.video || 'video') + ' ' + (vi + 1),
              seed: 50 + vi
            });
          }
          curUI.openLightbox(allMedia, vpCount + vIdx);
          return;
        }
        if (typeof curUI.openModal === 'function') {
          var vTitle = (evV ? evV.title + ' — ' : '') + (t.video || 'video') + ' ' + (vIdx + 1);
          var vBody = '<div style="text-align:center;padding:1.4rem 1rem;display:flex;flex-direction:column;align-items:center;gap:1rem">'
            + '<div style="width:64px;height:64px;border-radius:50%;background:var(--alt);color:var(--text-accent);display:flex;align-items:center;justify-content:center;border:1px solid var(--line)">'
            + ic('video') + '</div>'
            + '<p class="tbc" style="margin:0;font-size:.92rem">' + esc(t.videoPending || 'Video will be published by the Trust') + ' <span class="tbc">' + esc(t.tbc || '[TBC]') + '</span></p></div>';
          curUI.openModal(esc(vTitle), vBody, false);
          return;
        }
      }
      var tile = e.target.closest('[data-lb-idx]');
      if (tile && typeof curUI.openLightbox === 'function') {
        var evObj = albums.filter(function (x) { return x.id === state.eventId; })[0];
        if (!evObj) return;
        var pCount = evObj.photoUrls && evObj.photoUrls.length ? evObj.photoUrls.length : (Number(evObj.photos) || 0);
        var media = [];
        for (var i = 0; i < pCount; i++) {
          var pCap = (t.photoOf || 'photo {i} of {n}').replace('{i}', i + 1).replace('{n}', pCount);
          media.push({
            title: evObj.title,
            url: evObj.photoUrls && evObj.photoUrls[i] ? evObj.photoUrls[i] : '',
            caption: evObj.title + ' — ' + pCap,
            seed: i + 1
          });
        }
        curUI.openLightbox(media, parseInt(tile.getAttribute('data-lb-idx'), 10) || 0);
      }
    });

    root.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        var card = e.target.closest('[data-gyear],[data-gmonth],[data-gevent]');
        if (card) { e.preventDefault(); card.click(); }
      }
    });

    render();
  }

  function boot() {
    document.querySelectorAll('[data-aamet-gallery]').forEach(initGallery);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
