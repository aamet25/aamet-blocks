(function () {
  'use strict';

  function initCoverflow(stage) {
    if (!stage || stage.getAttribute('data-cf-init') === '1') return;
    stage.setAttribute('data-cf-init', '1');

    var slides = [];
    try { slides = JSON.parse(stage.getAttribute('data-slides') || '[]'); } catch (e) {}
    var n = slides.length;
    if (n === 0) return;

    if (n === 1) {
      var singleCard = stage.querySelector('.aamet-cf-card');
      if (singleCard && slides[0] && slides[0].href && stage.getAttribute('data-link') !== '0') {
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
    var allowLink  = stage.getAttribute('data-link') !== '0';

    var arRatio    = aspect === '4:3' ? (4 / 3) : (aspect === '1:1' ? 1.0 : 0.75);
    var idx        = 0;
    var timer      = null;
    var dragging   = false;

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
      var reflHtml = showRefl
        ? '<div class="aamet-cf-refl" aria-hidden="true"><img src="' + esc(s.url) + '" alt="" loading="' + loadAttr + '" decoding="async" draggable="false"></div>'
        : '';
      slot.innerHTML = '<div class="aamet-cf-card" aria-label="' + esc(s.title || '') + '">'
        + '<img src="' + esc(s.url) + '" alt="' + esc(s.alt || '') + '" loading="' + loadAttr + '" decoding="async" draggable="false">'
        + '</div>'
        + reflHtml;
      return slot;
    }

    function styleSlot(slot, dFloat, cardW, sIdx) {
      var absD = Math.abs(dFloat);
      var sign = dFloat < 0 ? -1 : 1;
      var t1 = Math.min(absD, 1);
      var t2 = Math.max(0, Math.min(absD - 1, 1));
      var t3 = Math.max(0, absD - 2);

      var unitX = spacing * cardW;
      var tx = sign * (t1 * unitX + t2 * (spacing * 0.6935 * cardW) + t3 * (spacing * 0.55 * cardW));
      var sc = Math.max(0.50, 1.0 - 0.20 * t1 - 0.14 * t2 - 0.10 * t3);
      var op = Math.max(0.0, 1.0 - 0.08 * t1 - 0.14 * t2 - 0.40 * t3);
      var b1Delta = (sideDim / 100.0) * 0.84;
      var b2Delta = (sideDim / 100.0) * 0.38;
      var br = Math.max(0.15, 1.0 - b1Delta * t1 - b2Delta * t2);
      var ry = tilt > 0 ? (-sign * tilt * Math.min(absD, 1)) : 0;
      var z  = absD < 0.5 ? 30 : (absD < 1.5 ? 20 : 10);
      var isCenter = Math.round(dFloat) === 0;

      slot.setAttribute('data-cf-off', String(Math.round(dFloat)));
      slot.style.transform = 'translate3d(' + tx.toFixed(1) + 'px,0,0) scale(' + sc.toFixed(3) + ')'
        + (Math.abs(ry) > 0.1 ? ' perspective(1000px) rotateY(' + ry.toFixed(1) + 'deg)' : '');
      slot.style.zIndex = String(z);
      slot.style.opacity = op.toFixed(2);
      slot.style.filter = 'brightness(' + br.toFixed(2) + ')';

      var card = slot.querySelector('.aamet-cf-card');
      if (card) {
        var s = slides[sIdx];
        card.setAttribute('role', allowLink && s && s.href ? 'link' : 'button');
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

      pool.forEach(function (el, sIdx) {
        if (!needed.has(sIdx)) {
          if (el.parentNode) el.parentNode.removeChild(el);
          pool.delete(sIdx);
        }
      });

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
      if (dragging || document.hidden) return;
      timer = setInterval(function () {
        render(idx + 1);
      }, intervalMs);
    }

    // Drag-to-slide + click routing via Pointer Events
    var activePointerId = null;
    var startX = 0;
    var startTime = 0;
    var lastDx = 0;
    var moved = false;
    var rafId = null;
    var suppressClickUntil = 0;

    function applyDragOffset(dx) {
      var cardW = currentCardWidth();
      var unit = Math.max(40, cardW * spacing);
      var frac = dx / unit;
      var offsets = visibleOffsets();
      offsets.forEach(function (d) {
        var sIdx = ((idx + d) % n + n) % n;
        var el = pool.get(sIdx);
        if (el) styleSlot(el, d + frac, cardW, sIdx);
      });
    }

    stage.addEventListener('pointerdown', function (e) {
      if (e.button && e.button !== 0) return;
      if (e.target.closest('.aamet-cf-arrow, .aamet-cf-dot')) return;
      if (activePointerId !== null) return;
      activePointerId = e.pointerId;
      startX = e.clientX;
      startTime = performance.now();
      lastDx = 0;
      moved = false;
      dragging = true;
      stopTimer();
      stage.classList.add('is-dragging');
      try { stage.setPointerCapture(e.pointerId); } catch (err) {}
    });

    stage.addEventListener('pointermove', function (e) {
      if (e.pointerId !== activePointerId || !dragging) return;
      lastDx = e.clientX - startX;
      if (Math.abs(lastDx) >= 6) moved = true;
      if (rafId !== null) return;
      rafId = requestAnimationFrame(function () {
        rafId = null;
        if (dragging) applyDragOffset(lastDx);
      });
    });

    function finishPointer(e, isCancel) {
      if (e.pointerId !== activePointerId) return;
      activePointerId = null;
      dragging = false;
      stage.classList.remove('is-dragging');
      if (rafId !== null) {
        cancelAnimationFrame(rafId);
        rafId = null;
      }
      try {
        if (stage.hasPointerCapture && stage.hasPointerCapture(e.pointerId)) {
          stage.releasePointerCapture(e.pointerId);
        }
      } catch (err) {}

      if (isCancel) {
        render(idx);
        startTimer();
        return;
      }

      var dx = e.clientX - startX;
      var dt = performance.now() - startTime;
      var cardW = currentCardWidth();
      var unit = Math.max(40, cardW * spacing);

      if (!moved && Math.abs(dx) < 6 && dt < 400) {
        suppressClickUntil = performance.now() + 300;
        var hit = document.elementFromPoint(e.clientX, e.clientY);
        var slot = hit && hit.closest ? hit.closest('.aamet-cf-slot') : null;
        if (slot) {
          var sIdx = parseInt(slot.getAttribute('data-cf-idx'), 10);
          if (!isNaN(sIdx)) {
            if (allowLink && slides[sIdx] && slides[sIdx].href) {
              window.location.href = slides[sIdx].href;
              return;
            }
            render(sIdx);
            startTimer();
            return;
          }
        }
        render(idx);
        startTimer();
        return;
      }

      suppressClickUntil = performance.now() + 300;
      var stepDelta = Math.round(dx / unit);
      render(idx - stepDelta);
      startTimer();
    }

    stage.addEventListener('pointerup', function (e) { finishPointer(e, false); });
    stage.addEventListener('pointercancel', function (e) { finishPointer(e, true); });

    // Suppress synthetic click after pointerup handling / drag
    track.addEventListener('click', function (e) {
      if (performance.now() < suppressClickUntil) {
        e.preventDefault();
        e.stopPropagation();
        return;
      }
      var slot = e.target.closest('.aamet-cf-slot');
      if (!slot) return;
      var sIdx = parseInt(slot.getAttribute('data-cf-idx'), 10);
      if (isNaN(sIdx)) return;
      if (allowLink && slides[sIdx] && slides[sIdx].href) {
        window.location.href = slides[sIdx].href;
      } else {
        render(sIdx);
        startTimer();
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
      } else if (e.key === 'Enter') {
        var activeEl = document.activeElement;
        if (activeEl && activeEl.classList.contains('aamet-cf-card')) {
          var sEl = activeEl.closest('.aamet-cf-slot');
          var sIdx = sEl ? parseInt(sEl.getAttribute('data-cf-idx'), 10) : idx;
          if (allowLink && slides[sIdx] && slides[sIdx].href) {
            window.location.href = slides[sIdx].href;
          }
        }
      }
    });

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
      else if (!dragging) startTimer();
    });
    window.addEventListener('pagehide', stopTimer);

    render(0);
    startTimer();
  }

  function boot() {
    document.querySelectorAll('[data-aamet-cf]').forEach(initCoverflow);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
