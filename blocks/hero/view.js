(function () {
  'use strict';
  function initHero(root) {
    var slides = Array.prototype.slice.call(root.querySelectorAll('.slide'));
    var dots = Array.prototype.slice.call(root.querySelectorAll('.dot'));
    if (!slides.length) return;

    var idx = 0;
    var paused = false;
    var timer = null;

    function go(n) {
      idx = (n + slides.length) % slides.length;
      slides.forEach(function (s, i) { s.classList.toggle('active', i === idx); });
      dots.forEach(function (d, i) {
        d.classList.toggle('active', i === idx);
        d.setAttribute('aria-pressed', i === idx ? 'true' : 'false');
      });
    }

    function start() {
      stop();
      if (!paused && slides.length > 1) {
        timer = setInterval(function () { go(idx + 1); }, 5000);
      }
    }

    function stop() {
      if (timer) { clearInterval(timer); timer = null; }
    }

    dots.forEach(function (d) {
      d.addEventListener('click', function () {
        go(parseInt(d.getAttribute('data-slide'), 10) || 0);
        start();
      });
    });

    var prev = root.querySelector('[data-hero-act="prev"]');
    var next = root.querySelector('[data-hero-act="next"]');
    var toggle = root.querySelector('[data-hero-act="toggle"]');
    if (prev) prev.addEventListener('click', function () { go(idx - 1); start(); });
    if (next) next.addEventListener('click', function () { go(idx + 1); start(); });
    if (toggle) {
      toggle.addEventListener('click', function () {
        paused = !paused;
        toggle.setAttribute('aria-pressed', paused ? 'true' : 'false');
        toggle.setAttribute('aria-label', paused ? 'Play slideshow' : 'Pause slideshow');
        var use = toggle.querySelector('use');
        if (use) use.setAttribute('href', paused ? '#i-play' : '#i-pause');
        if (paused) stop(); else start();
      });
    }

    root.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { go(idx - 1); start(); }
      if (e.key === 'ArrowRight') { go(idx + 1); start(); }
    });

    start();
    if (typeof window.AAMET_FIT_TITLES === 'function') window.AAMET_FIT_TITLES();
  }

  function boot() {
    document.querySelectorAll('[data-aamet-hero]').forEach(initHero);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
