(function () {
  'use strict';
  function initActivities(root) {
    var UI = window.AAMET_UI || {};
    var esc = UI.esc || function (s) { return String(s || ''); };
    var ic = UI.ic || function () { return ''; };
    var artSVG = UI.artSVG || function () { return ''; };

    var items = [];
    try { items = JSON.parse(root.getAttribute('data-items') || '[]'); } catch (e) {}

    var today = new Date().toISOString().slice(0, 10);
    function statusOf(ev) {
      var s = ev.start || '';
      var e = ev.end || s;
      if (s && e && s <= today && today <= e) return 'now';
      if (s && s > today) return 'upcoming';
      return 'past';
    }

    function downloadIcs(ev) {
      var dt = (ev.start || '').replace(/-/g, '');
      var ics = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//AAMET Trust//Activities//EN',
        'BEGIN:VEVENT',
        'UID:' + (ev.id || 'act') + '@aametngopy.org.in',
        'DTSTART;VALUE=DATE:' + dt,
        'SUMMARY:' + (ev.title || 'AAMET Event'),
        'LOCATION:' + (ev.venue || 'Lawspet, Puducherry'),
        'DESCRIPTION:' + (ev.desc || ''),
        'END:VEVENT',
        'END:VCALENDAR'
      ].join('\r\n');
      var blob = new Blob([ics], { type: 'text/calendar;charset=utf-8' });
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = (ev.id || 'event') + '.ics';
      a.click();
    }

    var curTab = 'now';
    var query = '';

    function render() {
      var q = query.trim().toLowerCase();
      var list = items.filter(function (ev) {
        if (statusOf(ev) !== curTab) return false;
        if (!q) return true;
        return (ev.title || '').toLowerCase().indexOf(q) > -1;
      });

      var html = '<div class="tabs" role="tablist" aria-label="Activities">';
      [['now', 'Happening Now'], ['upcoming', 'Upcoming'], ['past', 'Past Activities']].forEach(function (t) {
        html += '<button type="button" class="tab" role="tab" data-atab="' + t[0] + '" aria-selected="' + (curTab === t[0] ? 'true' : 'false') + '">'
          + ic('cal') + ' ' + t[1] + '</button>';
      });
      html += '</div>';

      html += '<div class="searchline" style="margin:1rem 0">'
        + '<input type="search" class="act-search" placeholder="Search activities…" value="' + esc(query) + '" aria-label="Search activities">'
        + '<span class="count">' + list.length + ' ' + (list.length === 1 ? 'activity' : 'activities') + '</span>'
        + '</div>';

      if (!list.length) {
        html += '<div class="noticebox">' + ic('info') + '<div>No activities in this tab.</div></div>';
      } else if (curTab === 'upcoming') {
        html += '<div class="ap-list">';
        list.forEach(function (ev, i) {
          html += '<div class="ap-row">'
            + '<div class="ap-poster">' + (ev.poster ? '<img src="' + esc(ev.poster) + '" alt="' + esc(ev.title) + '">' : artSVG('#16384d', '#7A1F2B', 'cal', i + 1)) + '</div>'
            + '<div class="ap-main">'
            + '<h3 class="ap-title">' + esc(ev.title) + '</h3>'
            + '<div class="ap-meta"><span class="ap-date">' + esc(ev.start) + '</span><span class="ap-cat">' + esc(ev.cat) + '</span></div>'
            + (ev.venue ? '<div class="ap-date">' + esc(ev.venue) + '</div>' : '')
            + '</div>'
            + '<div class="ap-side"><div class="ap-actions">'
            + '<button type="button" class="btn btn-sm btn-alt" data-ics="' + esc(ev.id) + '">Add to calendar</button>'
            + '<button type="button" class="btn btn-sm btn-navy" data-act-open="' + esc(ev.id) + '">Details</button>'
            + '</div></div>'
            + '</div>';
        });
        html += '</div>';
      } else {
        html += '<div class="grid g3">';
        list.forEach(function (ev, i) {
          html += '<div class="card clickcard" role="button" tabindex="0" data-act-open="' + esc(ev.id) + '">'
            + '<div class="art">' + (ev.poster ? '<img src="' + esc(ev.poster) + '" alt="' + esc(ev.title) + '">' : artSVG('#16384d', '#1E4FA3', 'cal', i + 1)) + '</div>'
            + '<div class="body"><h3>' + esc(ev.title) + '</h3>'
            + '<p>' + esc(ev.start) + (ev.venue ? ' · ' + esc(ev.venue) : '') + '</p>'
            + '<span class="go">View details →</span></div></div>';
        });
        html += '</div>';
      }

      root.innerHTML = html;
      var sIn = root.querySelector('.act-search');
      if (sIn) {
        sIn.addEventListener('input', function () {
          var pos = sIn.selectionStart;
          query = sIn.value;
          render();
          var n = root.querySelector('.act-search');
          if (n) { n.focus(); try { n.setSelectionRange(pos, pos); } catch (e) {} }
        });
      }
    }

    root.addEventListener('click', function (e) {
      var tab = e.target.closest('[data-atab]');
      if (tab) { curTab = tab.getAttribute('data-atab'); render(); return; }
      var icsBtn = e.target.closest('[data-ics]');
      if (icsBtn) {
        var id = icsBtn.getAttribute('data-ics');
        var ev = items.filter(function (x) { return x.id === id; })[0];
        if (ev) downloadIcs(ev);
        return;
      }
      var openBtn = e.target.closest('[data-act-open]');
      if (openBtn && typeof UI.openModal === 'function') {
        var id2 = openBtn.getAttribute('data-act-open');
        var ev2 = items.filter(function (x) { return x.id === id2; })[0];
        if (ev2) {
          var body = '<div class="acd-facts">'
            + '<dt class="acd-fact-lbl">Date</dt><dd class="acd-fact-val">' + esc(ev2.start) + (ev2.end ? ' – ' + esc(ev2.end) : '') + '</dd>'
            + (ev2.venue ? '<dt class="acd-fact-lbl">Venue</dt><dd class="acd-fact-val">' + esc(ev2.venue) + '</dd>' : '')
            + '</div>'
            + '<p style="margin-top:.8rem">' + esc(ev2.desc || 'Details [TBC]') + '</p>';
          UI.openModal(esc(ev2.title), body, false);
        }
      }
    });

    render();
  }

  function boot() {
    document.querySelectorAll('[data-aamet-activities]').forEach(initActivities);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
