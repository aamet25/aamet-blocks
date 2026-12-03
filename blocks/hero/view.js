(function () {
  'use strict';
  function initHero(root) {
    var slides = Array.prototype.slice.call(root.querySelectorAll('.slide'));
    var dots = Array.prototype.slice.call(root.querySelectorAll('.dot'));
    if (!slides.length) return;

    var idx = 0;
    var timer = null;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function go(n) {
      idx = (n + slides.length) % slides.length;
      slides.forEach(function (s, i) { s.classList.toggle('active', i === idx); });
      dots.forEach(function (d, i) {
        d.classList.toggle('active', i === idx);
      });
    }

    var phoneMq = window.matchMedia ? window.matchMedia('(max-width: 700px)') : null;
    var allowAutoplay = root.getAttribute('data-autoplay') !== '0';
    function start() {
      stop();
      if (!allowAutoplay) return;
      if (phoneMq && phoneMq.matches) return;
      if (!reduce && slides.length > 1) {
        timer = setInterval(function () { go(idx + 1); }, 5000);
      }
    }
    if (phoneMq) {
      var onMqChange = function () {
        if (phoneMq.matches) stop();
        else start();
      };
      if (phoneMq.addEventListener) phoneMq.addEventListener('change', onMqChange);
      else if (phoneMq.addListener) phoneMq.addListener(onMqChange);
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
