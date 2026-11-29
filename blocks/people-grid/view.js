(function () {
  'use strict';
  function initPeople(root) {
    var items = [];
    try { items = JSON.parse(root.getAttribute('data-items') || '[]'); } catch (e) {}

    var curIdx = 0;

    function showBio(idx) {
      var UI = window.AAMET_UI || {};
      var esc = UI.esc || function (s) { return String(s || ''); };
      if (!items.length || typeof UI.openModal !== 'function') return;
      curIdx = ((idx % items.length) + items.length) % items.length;
      var p = items[curIdx];
      if (!p) return;

      // OWNER LOCK: bio modal = 4:5 portrait + name + real bio + counter only (no role line, no [TBC] placeholder).
      var bioHtml = '';
      if (p.bio && String(p.bio).trim() !== '' && String(p.bio).trim() !== '[TBC]') {
        bioHtml = String(p.bio).split(/\r?\n\r?\n|\r?\n/).filter(Boolean).map(function (line) {
          return '<p>' + esc(line) + '</p>';
        }).join('');
      }
      var counter = '<div style="margin-top:.8rem;font:600 .74rem var(--sans);color:var(--text-muted)">' + (curIdx + 1) + ' / ' + items.length + '</div>';
      var body = '<div class="gb-grid">'
        + '<div class="gb-photo">' + (p.photo ? '<img src="' + esc(p.photo) + '" alt="' + esc(p.name) + '">' : '') + '</div>'
        + '<div class="gb-body">' + bioHtml + counter + '</div>'
        + '</div>';
      UI.openModal(esc(p.name), body, true);

      var prev = document.getElementById('mPrev');
      var next = document.getElementById('mNext');
      if (prev && next && items.length > 1) {
        prev.style.display = 'grid';
        next.style.display = 'grid';
        prev.onclick = function () { showBio(curIdx - 1); };
        next.onclick = function () { showBio(curIdx + 1); };
      }
    }

    root.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-person-idx]');
      if (!btn) return;
      showBio(parseInt(btn.getAttribute('data-person-idx'), 10) || 0);
    });

    // Drag/wheel horizontal scroll for strip variants
    var track = root.querySelector('.carousel-track');
    if (track) {
      var down = false, startX = 0, scrollLeft = 0;
      root.addEventListener('mousedown', function (e) {
        if (e.target.closest('button')) return;
        down = true;
        track.classList.add('grabbing');
        startX = e.pageX - root.offsetLeft;
        scrollLeft = root.scrollLeft;
      });
      window.addEventListener('mouseup', function () {
        down = false;
        track.classList.remove('grabbing');
      });
      root.addEventListener('mousemove', function (e) {
        if (!down) return;
        e.preventDefault();
        root.scrollLeft = scrollLeft - ((e.pageX - root.offsetLeft) - startX);
      });
    }
  }
  function boot() {
    document.querySelectorAll('[data-aamet-people]').forEach(initPeople);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
