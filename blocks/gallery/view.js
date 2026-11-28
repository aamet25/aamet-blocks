(function () {
  'use strict';
  function initGallery(root) {
    var UI = window.AAMET_UI || {};
    var esc = UI.esc || function (s) { return String(s || ''); };
    var ic = UI.ic || function () { return ''; };
    var artSVG = UI.artSVG || function () { return ''; };

    var albums = [];
    try { albums = JSON.parse(root.getAttribute('data-albums') || '[]'); } catch (e) {}

    var CATS = [
      { id: 'all',   label: 'All Categories' },
      { id: 'pooja', label: 'Guru / Swathi Pooja' },
      { id: 'govt',  label: 'Government & Outreach' },
      { id: 'local', label: 'Local & School' }
    ];
    var MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

    var state = { cat: 'all', year: null, month: null, eventId: null, query: '', shown: 12 };

    function filteredAlbums() {
      var q = state.query.trim().toLowerCase();
      return albums.filter(function (a) {
        if (state.cat !== 'all' && a.cat !== state.cat) return false;
        if (q && (a.title || '').toLowerCase().indexOf(q) === -1) return false;
        return true;
      });
    }

    function render() {
      var list = filteredAlbums();
      var html = '<div class="gl-wrap">';

      html += '<div class="tabs" role="tablist" aria-label="Gallery categories">';
      CATS.forEach(function (c) {
        html += '<button type="button" class="tab" role="tab" data-gcat="' + c.id + '" aria-selected="' + (state.cat === c.id ? 'true' : 'false') + '">'
          + ic('cam') + ' ' + esc(c.label) + '</button>';
      });
      html += '</div>';

      if (state.year !== null) {
        html += '<div class="ar-bar">'
          + '<button type="button" class="btn btn-sm btn-alt ar-back" data-gback>' + ic('prev') + ' Back</button>'
          + '<nav class="ar-crumbs" aria-label="Gallery breadcrumb">'
          + '<button type="button" class="ar-crumb" data-gjump="root">Gallery</button>';
        if (state.month === null) {
          html += '<span class="ar-sep">›</span><span class="ar-crumb-current">' + esc(state.year) + '</span>';
        } else if (state.eventId === null) {
          html += '<span class="ar-sep">›</span><button type="button" class="ar-crumb" data-gjump="year">' + esc(state.year) + '</button>'
            + '<span class="ar-sep">›</span><span class="ar-crumb-current">' + MONTHS[Number(state.month) - 1] + '</span>';
        } else {
          var ev = albums.filter(function (x) { return x.id === state.eventId; })[0];
          html += '<span class="ar-sep">›</span><button type="button" class="ar-crumb" data-gjump="year">' + esc(state.year) + '</button>'
            + '<span class="ar-sep">›</span><button type="button" class="ar-crumb" data-gjump="month">' + MONTHS[Number(state.month) - 1] + '</button>'
            + '<span class="ar-sep">›</span><span class="ar-crumb-current">' + esc(ev ? ev.title : 'Event') + '</span>';
        }
        html += '</nav></div>';
      }

      if (state.eventId !== null) {
        var evObj = albums.filter(function (x) { return x.id === state.eventId; })[0];
        if (evObj) {
          var pCount = evObj.photoUrls && evObj.photoUrls.length ? evObj.photoUrls.length : (evObj.photos || 0);
          var media = [];
          for (var i = 0; i < pCount; i++) {
            media.push({
              title: evObj.title,
              url: evObj.photoUrls && evObj.photoUrls[i] ? evObj.photoUrls[i] : '',
              caption: evObj.title + ' — Photo ' + (i + 1),
              seed: i + 1
            });
          }
          html += '<div class="gl-grid-media">';
          media.slice(0, state.shown).forEach(function (m, idx) {
            html += '<button type="button" class="gl-tile" data-lb-idx="' + idx + '">'
              + '<div class="gl-tile-art">'
              + (m.url ? '<img src="' + esc(m.url) + '" alt="' + esc(m.caption) + '" style="width:100%;height:100%;object-fit:cover">' : artSVG('#16384d', '#1E4FA3', 'cam', idx + 1))
              + '</div>'
              + '<div class="gl-tile-cap">' + esc(m.caption) + '</div>'
              + '</button>';
          });
          html += '</div>';
          if (media.length > state.shown) {
            html += '<div class="gl-more-wrap"><button type="button" class="btn btn-navy gl-loadmore" data-gl-more>Load more</button></div>';
          }
        }
      } else if (state.year === null) {
        var years = {};
        list.forEach(function (a) {
          var y = (a.date || '2026').slice(0, 4);
          if (!years[y]) years[y] = { events: 0, photos: 0 };
          years[y].events++;
          years[y].photos += Number(a.photos) || 0;
        });
        var yKeys = Object.keys(years).sort().reverse();
        html += '<div class="grid g3 ar-grid-folders">';
        yKeys.forEach(function (y, idx) {
          html += '<div class="card ar-card clickcard" role="button" tabindex="0" data-gyear="' + esc(y) + '">'
            + '<div class="art">' + artSVG('#16384d', '#1E4FA3', 'cam', idx + 1) + '</div>'
            + '<div class="body"><h3>' + esc(y) + '</h3>'
            + '<div class="ar-card-meta"><span class="ar-count">' + years[y].events + ' events · ' + years[y].photos + ' photos</span></div>'
            + '<span class="btn btn-navy btn-sm" style="align-self:flex-start" aria-hidden="true">' + ic('folder') + ' Open folder</span>'
            + '</div></div>';
        });
        html += '</div>';
      } else if (state.month === null) {
        var months = {};
        list.filter(function (a) { return (a.date || '').slice(0, 4) === state.year; }).forEach(function (a) {
          var m = (a.date || '2026-01').slice(5, 7);
          if (!months[m]) months[m] = { events: 0, photos: 0 };
          months[m].events++;
          months[m].photos += Number(a.photos) || 0;
        });
        var mKeys = Object.keys(months).sort().reverse();
        html += '<div class="grid g3 ar-grid-folders">';
        mKeys.forEach(function (m, idx) {
          var mName = MONTHS[Math.max(0, (parseInt(m, 10) || 1) - 1)] + ' ' + state.year;
          html += '<div class="card ar-card clickcard" role="button" tabindex="0" data-gmonth="' + esc(m) + '">'
            + '<div class="art">' + artSVG('#14265C', '#369cbb', 'cam', idx + 1) + '</div>'
            + '<div class="body"><h3>' + esc(mName) + '</h3>'
            + '<div class="ar-card-meta"><span class="ar-count">' + months[m].events + ' events · ' + months[m].photos + ' photos</span></div>'
            + '<span class="btn btn-navy btn-sm" style="align-self:flex-start" aria-hidden="true">' + ic('folder') + ' Open folder</span>'
            + '</div></div>';
        });
        html += '</div>';
      } else {
        var evs = list.filter(function (a) {
          return (a.date || '').slice(0, 4) === state.year && (a.date || '').slice(5, 7) === state.month;
        });
        html += '<div class="grid g3 ar-grid-folders">';
        evs.forEach(function (a, idx) {
          html += '<div class="card ar-card clickcard" role="button" tabindex="0" data-gevent="' + esc(a.id) + '">'
            + '<div class="art">' + (a.photoUrls && a.photoUrls[0] ? '<img src="' + esc(a.photoUrls[0]) + '" alt="' + esc(a.title) + '">' : artSVG('#7A1F2B', '#16384d', 'cam', idx + 1)) + '</div>'
            + '<div class="body"><h3>' + esc(a.title) + '</h3>'
            + '<div class="ar-card-meta"><span class="ar-count">' + esc(a.date) + ' · ' + (a.photos || 0) + ' photos</span>'
            + (a.demo ? '<span class="ar-demo-chip">[TBC demo]</span>' : '')
            + '</div>'
            + '<span class="btn btn-navy btn-sm" style="align-self:flex-start" aria-hidden="true">' + ic('folder') + ' Open album</span>'
            + '</div></div>';
        });
        html += '</div>';
      }

      html += '</div>';
      root.innerHTML = html;
    }

    root.addEventListener('click', function (e) {
      var t = e.target.closest('[data-gcat]');
      if (t) { state.cat = t.getAttribute('data-gcat'); state.year = null; state.month = null; state.eventId = null; render(); return; }
      var y = e.target.closest('[data-gyear]');
      if (y) { state.year = y.getAttribute('data-gyear'); state.month = null; state.eventId = null; render(); return; }
      var m = e.target.closest('[data-gmonth]');
      if (m) { state.month = m.getAttribute('data-gmonth'); state.eventId = null; render(); return; }
      var ev = e.target.closest('[data-gevent]');
      if (ev) { state.eventId = ev.getAttribute('data-gevent'); state.shown = 12; render(); return; }
      if (e.target.closest('[data-gback]')) {
        if (state.eventId !== null) state.eventId = null;
        else if (state.month !== null) state.month = null;
        else state.year = null;
        render(); return;
      }
      var jump = e.target.closest('[data-gjump]');
      if (jump) {
        var j = jump.getAttribute('data-gjump');
        if (j === 'root') { state.year = null; state.month = null; state.eventId = null; }
        else if (j === 'year') { state.month = null; state.eventId = null; }
        else if (j === 'month') { state.eventId = null; }
        render(); return;
      }
      if (e.target.closest('[data-gl-more]')) { state.shown += 12; render(); return; }
      var tile = e.target.closest('[data-lb-idx]');
      if (tile && typeof UI.openLightbox === 'function') {
        var evObj = albums.filter(function (x) { return x.id === state.eventId; })[0];
        if (!evObj) return;
        var pCount = evObj.photoUrls && evObj.photoUrls.length ? evObj.photoUrls.length : (evObj.photos || 0);
        var media = [];
        for (var i = 0; i < pCount; i++) {
          media.push({
            title: evObj.title,
            url: evObj.photoUrls && evObj.photoUrls[i] ? evObj.photoUrls[i] : '',
            caption: evObj.title + ' — Photo ' + (i + 1),
            seed: i + 1
          });
        }
        UI.openLightbox(media, parseInt(tile.getAttribute('data-lb-idx'), 10) || 0);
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
