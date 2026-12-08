(function () {
  'use strict';

  function initCoverflow(stage) {
    if (!stage || stage.getAttribute('data-cf-init') === '1') return;
    stage.setAttribute('data-cf-init', '1');

    var slides = [];
    try { slides = JSON.parse(stage.getAttribute('data-slides') || '[]'); } catch (e) {}
    var n = slides.length;
    if (n <= 1) {
      var singleCard = stage.querySelector('.aamet-cf-card');
      if (singleCard && slides[0] && slides[0].href && stage.getAttribute('data-link') === '1') {
        singleCard.addEventListener('click', function () {
          window.location.href = slides[0].href;
        });
      }
      return;
    }

    var track      = stage.querySelector('.aamet-cf-track');
    var dots       = Array.prototype.slice.call(stage.querySelectorAll('[data-cf-dot]'));
    var intervalMs = Math.max(2500, Math.min(9000, parseInt(stage.getAttribute('data-interval'), 10) || 4500));
    var aspect     = stage.getAttribute('data-aspect') || '3:4';
    var baseH      = Math.max(320, Math.min(560, parseInt(stage.getAttribute('data-card-height'), 10) || 440));
    var spacing    = Math.max(0.50, Math.min(0.95, parseFloat(stage.getAttribute('data-spacing')) || 0.62));
    var sideDim    = Math.max(0, Math.min(80, parseInt(stage.getAttribute('data-side-dim'), 10) || 45));
    var tilt       = Math.max(0, Math.min(30, parseInt(stage.getAttribute('data-tilt'), 10) || 0));
    var showRefl   = stage.getAttribute('data-reflection') !== '0';
    var showCaps   = stage.getAttribute('data-captions') !== '0';
    var allowLink  = stage.getAttribute('data-link') !== '0';

    var arRatio    = aspect === '4:3' ? (4 / 3) : (aspect === '1:1' ? 1.0 : 0.75);
    var idx        = 0;
    var timer      = null;
    var paused     = false;

    // Pool of up to 5 slot elements keyed by slide index so CSS transitions run smoothly.
    var pool = new Map();
    Array.prototype.slice.call(track.querySelectorAll('.aamet-cf-slot')).forEach(function (el) {
      var si = parseInt(el.getAttribute('data-cf-idx'), 10);
      if (!isNaN(si)) pool.set(si, el);
    });

    function esc(s) {
      return String(s || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    function currentCardWidth() {
      var w = window.innerWidth || 1280;
      var h = baseH;
      if (w <= 700) h = Math.min(baseH, 300);
      else if (w <= 900) h = Math.min(baseH, 360);
      return h * arRatio;
    }

    function visibleOffsets() {
      if (n === 2) return [0, 1];
      if (n === 3) return [-1, 0, 1];
      if (n === 4) return [-1, 0, 1, 2];
      return [-2, -1, 0, 1, 2];
    }

    function buildSlot(sIdx) {
      var s = slides[sIdx];
      var slot = document.createElement('div');
      slot.className = 'aamet-cf-slot';
      slot.setAttribute('data-cf-idx', String(sIdx));
      var loadAttr = sIdx < 2 ? 'eager' : 'lazy';
      var capHtml = showCaps && (s.title || s.sub)
        ? '<div class="aamet-cf-cap">'
          + (s.title ? '<div class="aamet-cf-title">' + esc(s.title) + '</div>' : '')
          + (s.sub ? '<div class="aamet-cf-sub">' + esc(s.sub) + '</div>' : '')
          + '</div>'
        : '';
      var reflHtml = showRefl
        ? '<div class="aamet-cf-refl" aria-hidden="true"><img src="' + esc(s.url) + '" alt="" loading="' + loadAttr + '" decoding="async"></div>'
        : '';
      slot.innerHTML = '<div class="aamet-cf-card" aria-label="' + esc(s.title || '') + '">'
        + '<img src="' + esc(s.url) + '" alt="' + esc(s.alt || '') + '" loading="' + loadAttr + '" decoding="async">'
        + capHtml
        + '</div>'
        + reflHtml;
      return slot;
    }

    function styleSlot(slot, d, cardW, sIdx) {
      var absD = Math.abs(d);
      var isCenter = d === 0;
      var tx = isCenter ? 0 : ((d < 0 ? -1 : 1) * (absD === 1 ? spacing : spacing * 1.6935) * cardW);
      var sc = isCenter ? 1.0 : (absD === 1 ? 0.80 : 0.66);
      var ry = (!isCenter && tilt > 0) ? (d < 0 ? tilt : -tilt) : 0;
      var z  = isCenter ? 30 : (absD === 1 ? 20 : 10);
      var b1 = Math.max(0.2, 1.0 - (sideDim / 100.0) * 0.84);
      var b2 = Math.max(0.15, 1.0 - (sideDim / 100.0) * 1.22);
      var br = isCenter ? 1.0 : (absD === 1 ? b1 : b2);
      var op = isCenter ? 1.0 : (absD === 1 ? 0.92 : 0.78);

      slot.setAttribute('data-cf-off', String(d));
      slot.style.transform = 'translate3d(' + tx.toFixed(1) + 'px,0,0) scale(' + sc.toFixed(2) + ')'
        + (ry !== 0 ? ' perspective(1000px) rotateY(' + ry + 'deg)' : '');
      slot.style.zIndex = String(z);
      slot.style.opacity = op.toFixed(2);
      slot.style.filter = 'brightness(' + br.toFixed(2) + ')';

      var card = slot.querySelector('.aamet-cf-card');
      if (card) {
        var s = slides[sIdx];
        card.setAttribute('role', isCenter && allowLink && s && s.href ? 'link' : 'button');
        card.setAttribute('tabindex', isCenter ? '0' : '-1');
        if (isCenter) card.setAttribute('aria-current', 'true');
        else card.removeAttribute('aria-current');
      }
    }

    function render(nextIdx) {
      idx = ((nextIdx % n) + n) % n;
      var offsets = visibleOffsets();
      var cardW = currentCardWidth();
      var needed = new Map();

      offsets.forEach(function (d) {
        var sIdx = ((idx + d) % n + n) % n;
        needed.set(sIdx, d);
      });

      // Remove slots no longer in the 5-card window
      pool.forEach(function (el, sIdx) {
        if (!needed.has(sIdx)) {
          if (el.parentNode) el.parentNode.removeChild(el);
          pool.delete(sIdx);
        }
      });

      // Create any newly entering slots at their pre-position, then transition to target
      var newlyAdded = [];
      needed.forEach(function (d, sIdx) {
        if (!pool.has(sIdx)) {
          var el = buildSlot(sIdx);
          var preD = d < 0 ? d - 1 : (d > 0 ? d + 1 : 0);
          styleSlot(el, preD, cardW, sIdx);
          el.style.opacity = '0';
          track.appendChild(el);
          pool.set(sIdx, el);
          newlyAdded.push({ el: el, d: d, sIdx: sIdx });
        } else {
          styleSlot(pool.get(sIdx), d, cardW, sIdx);
        }
      });

      if (newlyAdded.length) {
        void track.offsetWidth;
        newlyAdded.forEach(function (item) {
          styleSlot(item.el, item.d, cardW, item.sIdx);
        });
      }

      dots.forEach(function (dot, i) {
        var active = i === idx;
        dot.classList.toggle('active', active);
        if (active) dot.setAttribute('aria-current', 'true');
        else dot.removeAttribute('aria-current');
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
        render(idx + 1);
      }, intervalMs);
    }

    // Delegated click: side card -> center; center card -> navigate if linkToAlbum
    track.addEventListener('click', function (e) {
      var slot = e.target.closest('.aamet-cf-slot');
      if (!slot) return;
      var sIdx = parseInt(slot.getAttribute('data-cf-idx'), 10);
      var off  = parseInt(slot.getAttribute('data-cf-off'), 10);
      if (isNaN(sIdx)) return;
      if (off !== 0) {
        e.preventDefault();
        render(sIdx);
        startTimer();
      } else if (allowLink && slides[sIdx] && slides[sIdx].href) {
        window.location.href = slides[sIdx].href;
      }
    });

    var prevBtn = stage.querySelector('[data-cf-prev]');
    var nextBtn = stage.querySelector('[data-cf-next]');
    if (prevBtn) {
      prevBtn.addEventListener('click', function (e) {
        e.preventDefault();
        render(idx - 1);
        startTimer();
      });
    }
    if (nextBtn) {
      nextBtn.addEventListener('click', function (e) {
        e.preventDefault();
        render(idx + 1);
        startTimer();
      });
    }
    dots.forEach(function (d) {
      d.addEventListener('click', function (e) {
        e.preventDefault();
        var target = parseInt(d.getAttribute('data-cf-dot'), 10);
        if (!isNaN(target)) {
          render(target);
          startTimer();
        }
      });
    });

    stage.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') {
        e.preventDefault();
        render(idx - 1);
        startTimer();
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        render(idx + 1);
        startTimer();
      } else if (e.key === 'Enter' && allowLink && slides[idx] && slides[idx].href) {
        var activeEl = document.activeElement;
        if (activeEl && activeEl.classList.contains('aamet-cf-card')) {
          window.location.href = slides[idx].href;
        }
      }
    });

    stage.addEventListener('mouseenter', function () { paused = true; stopTimer(); });
    stage.addEventListener('mouseleave', function () { paused = false; startTimer(); });
    stage.addEventListener('focusin', function () { paused = true; stopTimer(); });
    stage.addEventListener('focusout', function (e) {
      if (!stage.contains(e.relatedTarget)) {
        paused = false;
        startTimer();
      }
    });

    var touchStartX = null;
    stage.addEventListener('touchstart', function (e) {
      paused = true;
      stopTimer();
      if (e.touches && e.touches.length === 1) {
        touchStartX = e.touches[0].clientX;
      }
    }, { passive: true });
    stage.addEventListener('touchend', function (e) {
      if (touchStartX !== null && e.changedTouches && e.changedTouches.length === 1) {
        var dx = e.changedTouches[0].clientX - touchStartX;
        if (Math.abs(dx) >= 40) {
          render(dx < 0 ? idx + 1 : idx - 1);
        }
      }
      touchStartX = null;
      paused = false;
      startTimer();
    }, { passive: true });

    var resizeTimer = null;
    window.addEventListener('resize', function () {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(function () {
        var cardW = currentCardWidth();
        pool.forEach(function (el, sIdx) {
          var off = parseInt(el.getAttribute('data-cf-off'), 10) || 0;
          styleSlot(el, off, cardW, sIdx);
        });
      }, 100);
    });

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) stopTimer();
      else if (!paused) startTimer();
    });
    window.addEventListener('pagehide', stopTimer);

    // Sync initial card positions to current viewport width + start autoplay
    render(0);
    startTimer();
  }

  function boot() {
    document.querySelectorAll('[data-aamet-cf]').forEach(initCoverflow);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
