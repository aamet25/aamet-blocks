(function () {
  'use strict';

  function initSlider(root) {
    if (!root || root.getAttribute('data-gs-init') === '1') return;
    root.setAttribute('data-gs-init', '1');

    var slides = Array.prototype.slice.call(root.querySelectorAll('.aamet-gs-slide'));
    var dots   = Array.prototype.slice.call(root.querySelectorAll('[data-gs-dot]'));
    if (slides.length <= 1) return;

    var intervalMs = Math.max(2500, Math.min(9000, parseInt(root.getAttribute('data-interval'), 10) || 4500));
    var idx        = 0;
    var timer      = null;
    var paused     = false;

    function go(nextIdx) {
      var n = slides.length;
      idx = ((nextIdx % n) + n) % n;
      slides.forEach(function (sl, i) {
        var active = i === idx;
        sl.classList.toggle('active', active);
        sl.setAttribute('aria-hidden', active ? 'false' : 'true');
      });
      dots.forEach(function (d, i) {
        var active = i === idx;
        d.classList.toggle('active', active);
        if (active) d.setAttribute('aria-current', 'true');
        else d.removeAttribute('aria-current');
      });
    }

    function stopTimer() {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    }

    function startTimer() {
      stopTimer();
      if (paused || document.hidden) return;
      timer = setInterval(function () {
        go(idx + 1);
      }, intervalMs);
    }

    var prevBtn = root.querySelector('[data-gs-prev]');
    var nextBtn = root.querySelector('[data-gs-next]');
    if (prevBtn) {
      prevBtn.addEventListener('click', function (e) {
        e.preventDefault();
        go(idx - 1);
        startTimer();
      });
    }
    if (nextBtn) {
      nextBtn.addEventListener('click', function (e) {
        e.preventDefault();
        go(idx + 1);
        startTimer();
      });
    }
    dots.forEach(function (d) {
      d.addEventListener('click', function (e) {
        e.preventDefault();
        var target = parseInt(d.getAttribute('data-gs-dot'), 10);
        if (!isNaN(target)) {
          go(target);
          startTimer();
        }
      });
    });

    root.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') {
        e.preventDefault();
        go(idx - 1);
        startTimer();
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        go(idx + 1);
        startTimer();
      }
    });

    root.addEventListener('mouseenter', function () { paused = true; stopTimer(); });
    root.addEventListener('mouseleave', function () { paused = false; startTimer(); });
    root.addEventListener('focusin', function () { paused = true; stopTimer(); });
    root.addEventListener('focusout', function (e) {
      if (!root.contains(e.relatedTarget)) {
        paused = false;
        startTimer();
      }
    });

    var touchStartX = null;
    root.addEventListener('touchstart', function (e) {
      paused = true;
      stopTimer();
      if (e.touches && e.touches.length === 1) {
        touchStartX = e.touches[0].clientX;
      }
    }, { passive: true });
    root.addEventListener('touchend', function (e) {
      if (touchStartX !== null && e.changedTouches && e.changedTouches.length === 1) {
        var dx = e.changedTouches[0].clientX - touchStartX;
        if (Math.abs(dx) >= 40) {
          go(dx < 0 ? idx + 1 : idx - 1);
        }
      }
      touchStartX = null;
      paused = false;
      startTimer();
    }, { passive: true });

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) stopTimer();
      else if (!paused) startTimer();
    });
    window.addEventListener('pagehide', stopTimer);

    startTimer();
  }

  function boot() {
    document.querySelectorAll('[data-aamet-gs]').forEach(initSlider);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
