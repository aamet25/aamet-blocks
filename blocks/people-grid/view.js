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

      // OWNER LOCK: bio modal = 4:5 portrait + name + real bio (or Ganesan facts + verbatim Tamil) + counter only (no role line, no [TBC] placeholder).
      var contentHtml = '<h3 style="font:700 1.25rem var(--serif);color:var(--text-heading);margin:0 0 .9rem">' + esc(p.name) + '</h3>';
      if (Array.isArray(p.facts) && p.facts.length) {
        var warnChip = ' <span class="tbc" style="font-size:.68rem;padding:.1rem .35rem;border-radius:4px;vertical-align:middle">[TBC spelling]</span>';
        contentHtml += '<div class="acd-facts">' + p.facts.map(function (f) {
          return '<div class="acd-fact-lbl">' + esc(f.lbl) + '</div>'
            + '<div class="acd-fact-val">' + esc(f.val) + (f.warn ? warnChip : '') + '</div>';
        }).join('') + '</div>';
        if (p.tamilVerbatim) {
          contentHtml += '<div style="margin-top:1.2rem;padding-top:1rem;border-top:1px dashed var(--line)">'
            + '<div style="font:700 .72rem var(--sans);text-transform:uppercase;color:var(--text-muted);letter-spacing:.04em;margin-bottom:.5rem">' + esc(p.asSuppliedLabel || 'As supplied by the Trust (Tamil)') + '</div>'
            + '<div lang="ta" style="font:500 .85rem/1.6 var(--tamil);color:var(--text-body);background:var(--alt);padding:.8rem 1rem;border-radius:8px;border-left:3px solid var(--gold);white-space:pre-line">' + esc(p.tamilVerbatim) + '</div>'
            + '</div>';
        }
      } else if (p.bio && String(p.bio).trim() !== '' && String(p.bio).trim() !== '[TBC]') {
        contentHtml += String(p.bio).split(/\r?\n\r?\n|\r?\n/).filter(Boolean).map(function (line) {
          return '<p>' + esc(line) + '</p>';
        }).join('');
      }
      var bioOf = esc(p.bioOfLabel || 'Biography');
      contentHtml += '<p style="font-size:.74rem;color:var(--ink2);margin-top:1.2rem">' + bioOf + ' ' + (curIdx + 1) + ' / ' + items.length + '</p>';
      var body = '<div class="gb-grid">'
        + '<div class="gb-photo">' + (p.photo ? '<img src="' + esc(p.photo) + '" alt="' + esc(p.name) + ' — portrait" width="1080" height="1350" loading="lazy" decoding="async">' : '') + '</div>'
        + '<div class="gb-body">' + contentHtml + '</div>'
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
