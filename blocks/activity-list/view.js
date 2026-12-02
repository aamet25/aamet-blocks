(function () {
  'use strict';

  var CAT_COLS = {
    pooja: ['#7A1F2B', '#D9A62E'],
    concert: ['#14265C', '#7A1F2B'],
    workshop: ['#0E5548', '#1E8FA3'],
    training: ['#14265C', '#1E4FA3'],
    function: ['#16384D', '#369CBB']
  };
  var GLYPHS = { pooja: 'lotus', concert: 'music', workshop: 'mic', training: 'grad', function: 'cal' };

  function fmtDate(iso) {
    if (!iso) return '';
    var p = String(iso).split('-');
    if (p.length !== 3) return iso;
    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var m = parseInt(p[1], 10) - 1;
    var d = parseInt(p[2], 10);
    return (isNaN(d) ? p[2] : d) + ' ' + (months[m] || p[1]) + ' ' + p[0];
  }

  function initActivities(root) {
    var status = root.getAttribute('data-status') || 'now';
    var items = [];
    var t = {};
    try { items = JSON.parse(root.getAttribute('data-items') || '[]'); } catch (e) {}
    try { t = JSON.parse(root.getAttribute('data-i18n') || '{}'); } catch (e) {}

    var state = { q: '', cat: 'all', shown: 12 };

    function getUI() {
      var UI = window.AAMET_UI || {};
      var esc = UI.esc || function (s) {
        return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
      };
      var ic = UI.ic || function (name) {
        return '<svg class="ic" aria-hidden="true"><use href="#i-' + esc(name) + '"/></svg>';
      };
      var artSVG = UI.artSVG || function () { return ''; };
      return { UI: UI, esc: esc, ic: ic, artSVG: artSVG };
    }

    function posterSvgHtml(cat, seed, esc, artSVG) {
      var cols = CAT_COLS[cat] || ['#14265C', '#1E4FA3'];
      return artSVG(cols[0], cols[1], GLYPHS[cat] || 'cal', seed || 301);
    }

    function hydrateArtwork() {
      var h = getUI();
      if (!h.artSVG) return;
      root.querySelectorAll('[data-act-art]').forEach(function (el) {
        if (el.querySelector('img, svg')) return;
        var parts = (el.getAttribute('data-act-art') || 'pooja|301').split('|');
        el.innerHTML = posterSvgHtml(parts[0], parseInt(parts[1], 10) || 301, h.esc, h.artSVG);
      });
      root.querySelectorAll('[data-act-poster]').forEach(function (el) {
        if (el.querySelector('svg')) return;
        var parts = (el.getAttribute('data-act-poster') || 'pooja|301').split('|');
        el.innerHTML = posterSvgHtml(parts[0], parseInt(parts[1], 10) || 301, h.esc, h.artSVG);
      });
    }

    function computeDaysAhead(startIso) {
      var now = new Date();
      var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
      var p = String(startIso || '').split('-');
      if (p.length !== 3) return 0;
      var target = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
      return Math.ceil((target.getTime() - today.getTime()) / 86400000);
    }

    function updateCountdowns() {
      if (status !== 'upcoming') return;
      var nodes = root.querySelectorAll('.ap-count[data-start]');
      nodes.forEach(function (el) {
        var d = computeDaysAhead(el.getAttribute('data-start'));
        el.textContent = d <= 0 ? (t.today || 'Today') : (t.inNDays || 'in {n} days').replace('{n}', d);
      });
      var countEl = root.querySelector('#actCount-up');
      if (countEl && items.length) {
        var hits = filteredItems();
        if (!hits.length) {
          countEl.textContent = '0 ' + (t.actUpcomingWord || 'upcoming');
        } else {
          var nextDiff = computeDaysAhead(hits[0].start);
          var nextStr = nextDiff <= 0 ? (t.today || 'Today') : (t.nextInDays || 'next in {n} days').replace('{n}', nextDiff);
          countEl.textContent = hits.length + ' ' + (t.actUpcomingWord || 'upcoming') + ' · ' + nextStr;
        }
      }
    }

    function filteredItems() {
      var q = state.q.trim().toLowerCase();
      var c = state.cat;
      return items.filter(function (a) {
        var mq = !q || (a.title || '').toLowerCase().indexOf(q) > -1;
        var mc = c === 'all' || a.cat === c;
        return mq && mc;
      });
    }

    function renderFilteredList() {
      var h = getUI();
      var esc = h.esc, ic = h.ic;
      var hits = filteredItems();

      if (status === 'upcoming') {
        var wrap = root.querySelector('#actContent-up');
        var cnt = root.querySelector('#actCount-up');
        if (cnt) {
          if (!hits.length) {
            cnt.textContent = '0 ' + (t.actUpcomingWord || 'upcoming');
          } else {
            var nd = computeDaysAhead(hits[0].start);
            var ns = nd <= 0 ? (t.today || 'Today') : (t.nextInDays || 'next in {n} days').replace('{n}', nd);
            cnt.textContent = hits.length + ' ' + (t.actUpcomingWord || 'upcoming') + ' · ' + ns;
          }
        }
        if (!wrap) return;
        if (!hits.length) {
          wrap.innerHTML = '<div class="noticebox">' + ic('info') + '<span>' + esc(t.actNoUpcoming || 'No upcoming activities announced yet [TBC]') + '</span></div>';
          return;
        }
        var vis = hits.slice(0, state.shown);
        var out = '<div class="ap-list">';
        vis.forEach(function (act) {
          var d = computeDaysAhead(act.start);
          var daysText = d <= 0 ? (t.today || 'Today') : (t.inNDays || 'in {n} days').replace('{n}', d);
          var catLbl = String(t['cat_' + act.cat] || act.cat).toUpperCase();
          var posterHtml = act.poster
            ? '<img src="' + esc(act.poster) + '" alt="' + esc(act.title) + '" loading="lazy" decoding="async">'
            : posterSvgHtml(act.cat, act.seed, esc, h.artSVG) + '<span class="pt">' + esc(t.posterTbc || 'Poster [TBC]') + '</span>';
          out += '<div class="ap-row clickcard" data-act="act-open" data-id="' + esc(act.id) + '" role="button" tabindex="0" aria-label="' + esc((t.details || 'Details') + ' — ' + act.title) + '">'
            + '<button type="button" class="ap-poster" data-act="act-poster" data-id="' + esc(act.id) + '" aria-label="' + esc((t.viewPoster || 'View poster') + ': ' + act.title) + '">' + posterHtml + '</button>'
            + '<div class="ap-main">'
            + '<h4 class="ap-title">' + esc(act.title) + '</h4>'
            + '<div class="ap-meta"><span class="ap-date">' + esc(fmtDate(act.start)) + '</span><span class="ap-cat">' + esc(catLbl) + '</span>'
            + (act.demo ? '<span class="ar-demo-chip">' + esc(t.actDemoChip || '') + '</span>' : '')
            + '</div></div>'
            + '<div class="ap-side"><span class="ap-count" data-start="' + esc(act.start) + '">' + esc(daysText) + '</span>'
            + '<div class="ap-actions">'
            + '<a href="' + esc(act.icsUrl) + '" download="AAMET-activity-' + esc(act.id) + '.ics" class="btn btn-alt btn-sm" data-act="act-ics" data-id="' + esc(act.id) + '">' + ic('cal') + ' ' + esc(t.addToCal || 'Add to calendar') + '</a>'
            + '<button type="button" class="btn btn-navy btn-sm" data-act="act-open" data-id="' + esc(act.id) + '">' + esc(t.details || 'Details') + '</button>'
            + '</div></div></div>';
        });
        out += '</div>';
        if (hits.length > state.shown) {
          out += '<div style="text-align:center;margin:1.5rem 0"><button type="button" class="btn btn-alt btn-sm loadmore" data-act="act-more">' + esc(t.loadmore || 'Load more') + '</button></div>';
        }
        wrap.innerHTML = out;
      } else if (status === 'past') {
        var pWrap = root.querySelector('#actContent-past');
        var pCnt = root.querySelector('#actCount-past');
        if (pCnt) pCnt.textContent = hits.length + ' ' + (t.actRecordedWord || 'recorded');
        if (!pWrap) return;
        if (!hits.length) {
          pWrap.innerHTML = '<div class="noticebox">' + ic('info') + '<span>' + esc(t.actNoPast || 'No past activities recorded yet [TBC]') + '</span></div>';
          return;
        }
        var pVis = hits.slice(0, state.shown);
        var years = {};
        pVis.forEach(function (a) {
          var yr = String(a.start || '').slice(0, 4) || 'Other';
          if (!years[yr]) years[yr] = [];
          years[yr].push(a);
        });
        var sortedYears = Object.keys(years).sort(function (a, b) { return b.localeCompare(a); });
        var pOut = '<div class="act-years-wrap">';
        sortedYears.forEach(function (yr) {
          pOut += '<div class="act-year-group"><h3 class="act-year-title blk">' + esc(yr) + '</h3><div class="grid g3">';
          years[yr].forEach(function (act) {
            var catLbl = t['cat_' + act.cat] || act.cat;
            var imgSrc = act.cover || act.poster;
            var artHtml = imgSrc
              ? '<img src="' + esc(imgSrc) + '" alt="' + esc(act.title) + '" loading="lazy" decoding="async">'
              : posterSvgHtml(act.cat, act.seed, esc, h.artSVG);
            pOut += '<div class="card clickcard" data-act="act-open" data-id="' + esc(act.id) + '" role="button" tabindex="0" aria-label="' + esc((t.details || 'Details') + ' — ' + act.title) + '">'
              + '<div class="art">' + artHtml + '</div>'
              + '<div class="body"><h4 style="font:700 1rem var(--serif);color:var(--text-heading);margin:0 0 .3rem">' + esc(act.title) + '</h4>'
              + '<div class="ap-meta" style="margin-bottom:.4rem"><span class="ap-date">' + esc(fmtDate(act.start)) + '</span><span class="ap-cat">' + esc(catLbl) + '</span></div>';
            if (act.albumUrl) {
              var mTxt = (act.photos || 0) + ' ' + (t.photos || 'photos') + (act.videos ? ' · ' + act.videos + ' ' + (t.videos || 'videos') : '');
              pOut += '<div class="ap-meta" style="font:600 .76rem var(--sans);color:var(--text-link);margin-bottom:.4rem">' + esc(mTxt) + '</div>'
                + '<div class="ap-actions" style="margin-top:auto"><a href="' + esc(act.albumUrl) + '" class="btn btn-navy btn-sm">' + esc(t.viewPhotos || 'View photos') + ' →</a></div>';
            } else {
              pOut += '<div class="ap-actions" style="margin-top:auto"><button type="button" class="btn btn-alt btn-sm" data-act="act-open" data-id="' + esc(act.id) + '">' + esc(t.details || 'Details') + '</button></div>';
            }
            if (act.demo) pOut += '<div class="ap-meta" style="margin-top:.4rem"><span class="ar-demo-chip">' + esc(t.actDemoChip || '') + '</span></div>';
            pOut += '</div></div>';
          });
          pOut += '</div></div>';
        });
        pOut += '</div>';
        if (hits.length > state.shown) {
          pOut += '<div style="text-align:center;margin:1.5rem 0"><button type="button" class="btn btn-alt btn-sm loadmore" data-act="act-more">' + esc(t.loadmore || 'Load more') + '</button></div>';
        }
        pWrap.innerHTML = pOut;
      }
      hydrateArtwork();
    }

    function openActivityDetail(actId) {
      var h = getUI();
      if (!h.UI || typeof h.UI.openModal !== 'function') return;
      var act = items.filter(function (x) { return x.id === actId; })[0];
      if (!act) return;

      var esc = h.esc, ic = h.ic;
      var dateStr = fmtDate(act.start) + (act.end ? ' – ' + fmtDate(act.end) : '');
      var catLbl = t['cat_' + act.cat] || act.cat;
      var stLbl = act.status === 'now' ? (t.actStatusNow || 'Happening Now') : (act.status === 'upcoming' ? (t.actStatusUp || 'Upcoming') : (t.actStatusPast || 'Completed'));
      var isPosterModal = (act.status === 'upcoming' || !!act.poster);
      var timeHtml = act.time ? '<div class="acd-fact-val">' + esc(act.time) + '</div>' : '<div class="acd-fact-val tbc">' + esc(t.tbc || '[TBC]') + '</div>';
      var venueHtml = act.venue ? '<div class="acd-fact-val">' + esc(act.venue) + '</div>' : '<div class="acd-fact-val tbc">' + esc(t.tbc || '[TBC]') + '</div>';
      var descBox = act.desc
        ? '<p style="margin:1rem 0">' + esc(act.desc) + '</p>'
        : '<div class="noticebox" style="margin:1rem 0">' + ic('info') + '<span>' + esc(t.actModalNotice || '') + '</span></div>';

      var facts = '<dl class="acd-facts">'
        + '<div class="acd-fact-lbl">' + esc(t.date || 'Date') + '</div><div class="acd-fact-val">' + esc(dateStr) + '</div>'
        + '<div class="acd-fact-lbl">' + esc(t.time || 'Time') + '</div>' + timeHtml
        + '<div class="acd-fact-lbl">' + esc(t.venue || 'Venue') + '</div>' + venueHtml
        + '<div class="acd-fact-lbl">' + esc(t.category || 'Category') + '</div><div class="acd-fact-val">' + esc(catLbl) + '</div>'
        + '<div class="acd-fact-lbl">' + esc(t.status || 'Status') + '</div><div class="acd-fact-val">' + esc(stLbl) + '</div>'
        + '</dl>';

      var actions = '';
      if (act.status === 'upcoming') {
        var waText = 'Namaste. I would like details about ' + act.title + ' on ' + dateStr + '.';
        actions += '<a href="' + esc(act.icsUrl) + '" download="AAMET-activity-' + esc(act.id) + '.ics" class="btn btn-navy btn-sm" data-act="act-ics" data-id="' + esc(act.id) + '">' + ic('cal') + ' ' + esc(t.addToCal || 'Add to calendar') + '</a>'
          + '<a href="https://wa.me/917358697514?text=' + encodeURIComponent(waText) + '" target="_blank" rel="noopener" class="btn btn-sm" style="background:#25D366;color:#fff">' + ic('whatsapp') + ' ' + esc(t.enqWa || 'Enquire on WhatsApp') + '</a>'
          + '<a href="mailto:aamet2025@gmail.com?subject=' + encodeURIComponent('Enquiry: ' + act.title + ' — AAMET') + '" class="btn btn-alt btn-sm">' + ic('mail') + ' ' + esc(t.enqMail || 'Email enquiry') + '</a>';
      } else if (act.status === 'now' && act.link) {
        actions += '<a href="' + esc(act.link) + '" class="btn btn-navy btn-sm">' + esc(t.viewProg || 'View programme') + ' →</a>';
      } else if (act.status === 'past' && act.albumUrl) {
        actions += '<a href="' + esc(act.albumUrl) + '" class="btn btn-navy btn-sm">' + esc(t.viewPhotos || 'View photos') + ' →</a>';
      }

      var body = '';
      if (isPosterModal) {
        var posterInner = act.poster
          ? '<img src="' + esc(act.poster) + '" alt="' + esc(act.title) + '">'
          : posterSvgHtml(act.cat, act.seed, esc, h.artSVG) + '<span class="pt">' + esc(t.posterTbc || 'Poster [TBC]') + '</span>';
        body = '<div class="ap-detail">'
          + '<div style="flex-shrink:0;text-align:center"><div class="ap-poster">' + posterInner + '</div>'
          + '<p class="ap-hint">' + esc(t.posterHint || '') + '</p></div>'
          + '<div class="ap-dbody">' + facts + descBox
          + (actions ? '<div class="ap-actions" style="margin-top:auto">' + actions + '</div>' : '')
          + '</div></div>';
      } else {
        body = '<div class="art" style="height:140px;border-radius:8px;overflow:hidden;margin-bottom:1rem">' + posterSvgHtml(act.cat, act.seed, esc, h.artSVG) + '</div>'
          + facts + descBox
          + (actions ? '<div style="display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;margin-top:1rem">' + actions + '</div>' : '');
      }

      h.UI.openModal(esc(act.title), body, isPosterModal);
    }

    function openPosterModal(actId) {
      var h = getUI();
      if (!h.UI || typeof h.UI.openModal !== 'function') return;
      var act = items.filter(function (x) { return x.id === actId; })[0];
      if (!act) return;
      var esc = h.esc;
      var content = act.poster
        ? '<img src="' + esc(act.poster) + '" alt="' + esc(act.title) + ' poster" style="max-height:74vh;max-width:100%;object-fit:contain;margin:0 auto;display:block">'
        : '<div style="max-width:340px;margin:0 auto">' + posterSvgHtml(act.cat, act.seed, esc, h.artSVG) + '</div>';
      var cap = '<p style="text-align:center;font-size:.82rem;color:var(--ink2);margin-top:.7rem">' + esc(act.title) + (act.poster ? '' : ' · ' + esc(t.posterTbc || 'Poster [TBC]')) + '</p>';
      h.UI.openModal(esc(act.title), content + cap, false);
    }

    root.addEventListener('click', function (e) {
      var t0 = e.target;
      var el = t0.closest('[data-act]');
      if (!el) return;
      // Inner-button guard for whole-card clickcard (prevents double-fire)
      var inner = t0.closest('a,button,input,select,textarea,[data-act]');
      if (el.classList.contains('clickcard') && inner && inner !== el) return;

      var act = el.getAttribute('data-act');
      if (act === 'act-open') {
        openActivityDetail(el.getAttribute('data-id'));
      } else if (act === 'act-poster') {
        openPosterModal(el.getAttribute('data-id'));
      } else if (act === 'act-more') {
        state.shown += 12;
        renderFilteredList();
      } else if (act === 'act-ics') {
        var h = getUI();
        var ev = items.filter(function (x) { return x.id === el.getAttribute('data-id'); })[0];
        if (ev && h.UI.toast) h.UI.toast('<b>' + h.esc(ev.title) + '</b> — ' + h.esc(t.calDownloaded || 'calendar file downloaded'));
      }
    });

    root.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      var el = e.target.closest('.clickcard[data-act="act-open"]');
      if (!el || e.target !== el) return;
      e.preventDefault();
      openActivityDetail(el.getAttribute('data-id'));
    });

    root.addEventListener('input', function (e) {
      if (e.target && e.target.getAttribute('data-on') === 'act-q') {
        state.q = e.target.value;
        renderFilteredList();
      }
    });

    root.addEventListener('change', function (e) {
      if (e.target && e.target.getAttribute('data-on') === 'act-cat') {
        state.cat = e.target.value;
        renderFilteredList();
      }
    });

    hydrateArtwork();
    if (!window.AAMET_UI || typeof window.AAMET_UI.artSVG !== 'function') {
      window.addEventListener('load', hydrateArtwork);
      setTimeout(hydrateArtwork, 0);
      setTimeout(hydrateArtwork, 120);
    }
    if (status === 'upcoming') {
      updateCountdowns();
      setInterval(updateCountdowns, 60000);
    }
  }

  function boot() {
    document.querySelectorAll('[data-aamet-activities]').forEach(initActivities);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
