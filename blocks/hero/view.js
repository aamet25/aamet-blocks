(function () {
  'use strict';
  function initHero(root) {
    var slides = Array.prototype.slice.call(root.querySelectorAll('.slide'));
    var dots = Array.prototype.slice.call(root.querySelectorAll('.dot'));
    if (!slides.length) return;

    var idx = 0;
    var timer = null;
    var hovering = false;
    var focused = false;

    function go(n) {
      idx = (n + slides.length) % slides.length;
      slides.forEach(function (s, i) { s.classList.toggle('active', i === idx); });
      dots.forEach(function (d, i) {
        d.classList.toggle('active', i === idx);
      });
    }

    var allowAutoplay = root.getAttribute('data-autoplay') !== '0';
    var secs = parseInt(root.getAttribute('data-autoplay-seconds'), 10);
    if (isNaN(secs)) secs = 5;
    secs = Math.max(3, Math.min(20, secs));
    var intervalMs = secs * 1000;

    function isPaused() {
      return hovering || focused;
    }

    function stop() {
      if (timer) { clearInterval(timer); timer = null; }
    }

    function start() {
      stop();
      if (!allowAutoplay || isPaused() || slides.length <= 1) return;
      timer = setInterval(function () { go(idx + 1); }, intervalMs);
    }

    root.addEventListener('mouseenter', function () {
      hovering = true;
      stop();
    });
    root.addEventListener('mouseleave', function () {
      hovering = false;
      start();
    });
    root.addEventListener('focusin', function () {
      focused = true;
      stop();
    });
    root.addEventListener('focusout', function (e) {
      if (e.relatedTarget && root.contains(e.relatedTarget)) return;
      setTimeout(function () {
        focused = root.contains(document.activeElement);
        if (!isPaused()) start();
      }, 0);
    });

    dots.forEach(function (d) {
      d.addEventListener('click', function () {
        go(parseInt(d.getAttribute('data-slide'), 10) || 0);
        start();
      });
    });

    var prev = root.querySelector('[data-hero-act="prev"]');
    var next = root.querySelector('[data-hero-act="next"]');
    if (prev) prev.addEventListener('click', function () { go(idx - 1); start(); });
    if (next) next.addEventListener('click', function () { go(idx + 1); start(); });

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
