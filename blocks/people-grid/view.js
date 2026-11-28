(function () {
  'use strict';
  function initPeople(root) {
    var UI = window.AAMET_UI || {};
    var esc = UI.esc || function (s) { return String(s || ''); };
    var items = [];
    try { items = JSON.parse(root.getAttribute('data-items') || '[]'); } catch (e) {}

    root.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-person-idx]');
      if (!btn || typeof UI.openModal !== 'function') return;
      var p = items[parseInt(btn.getAttribute('data-person-idx'), 10)];
      if (!p) return;
      var body = '<div class="gb-grid">'
        + '<div class="gb-photo">' + (p.photo ? '<img src="' + esc(p.photo) + '" alt="' + esc(p.name) + '">' : '') + '</div>'
        + '<div class="gb-body"><p>' + esc(p.bio || '[TBC]') + '</p></div>'
        + '</div>';
      UI.openModal(esc(p.name), body, true);
    });
  }
  function boot() {
    document.querySelectorAll('[data-aamet-people]').forEach(initPeople);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
