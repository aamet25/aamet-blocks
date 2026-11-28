(function () {
  'use strict';
  function initTicker(root) {
    var ticker = root.querySelector('.ticker');
    var btn = root.querySelector('[data-ticker-toggle]');
    if (!ticker || !btn) return;
    btn.addEventListener('click', function () {
      var paused = ticker.classList.toggle('paused');
      btn.setAttribute('aria-pressed', paused ? 'true' : 'false');
      btn.setAttribute('aria-label', paused ? 'Resume ticker' : 'Pause ticker');
      var use = btn.querySelector('use');
      if (use) use.setAttribute('href', paused ? '#i-play' : '#i-pause');
    });
  }
  function boot() {
    document.querySelectorAll('[data-aamet-ticker]').forEach(initTicker);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
