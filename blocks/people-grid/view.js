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
      if (root.__aametMoved) {
        e.preventDefault();
        e.stopPropagation();
        return;
      }
      var btn = e.target.closest('[data-person-idx]');
      if (!btn) return;
      showBio(parseInt(btn.getAttribute('data-person-idx'), 10) || 0);
    }, true);

    // Ported reference createCarousel() for strip variants (gurus-strip, faculty-strip)
    var track = root.querySelector('.carousel-track');
    if (track) {
      var origItems = Array.prototype.slice.call(track.children);
      var origCount = origItems.length;
      if (origCount > 0) {
        var firstCard = origItems[0];
        var lastCard = origItems[origCount - 1];
        var totalWidth = (lastCard.offsetLeft + lastCard.offsetWidth) - firstCard.offsetLeft;
        if (totalWidth > root.clientWidth + 2) {
          var beforeFrag = document.createDocumentFragment();
          var afterFrag = document.createDocumentFragment();
          origItems.forEach(function (ch) {
            var c1 = ch.cloneNode(true);
            c1.setAttribute('aria-hidden', 'true');
            c1.querySelectorAll('a,button').forEach(function (el) { el.setAttribute('tabindex', '-1'); });
            beforeFrag.appendChild(c1);
            var c2 = ch.cloneNode(true);
            c2.setAttribute('aria-hidden', 'true');
            c2.querySelectorAll('a,button').forEach(function (el) { el.setAttribute('tabindex', '-1'); });
            afterFrag.appendChild(c2);
          });
          track.insertBefore(beforeFrag, track.firstChild);
          track.appendChild(afterFrag);

          var currentIndex = origCount;
          var isAnimating = false, isPaused = false, isDown = false;
          var startX = 0, currentTranslateX = 0, timer = null;

          function getCardOffset(k) {
            var cards = track.children;
            if (!cards[k] || !cards[0]) return 0;
            return cards[k].offsetLeft - cards[0].offsetLeft;
          }
          function setTransform(x) {
            track.style.transform = 'translate3d(' + x + 'px,0,0)';
          }
          function stopAuto() {
            if (timer) { clearTimeout(timer); timer = null; }
          }
          function startAuto() {
            stopAuto();
            if (!isPaused && !isDown) {
              timer = setTimeout(autoTick, 2200);
            }
          }
          function stepNext() {
            if (isAnimating || isDown) return;
            stopAuto();
            isAnimating = true;
            currentIndex++;
            track.style.transition = 'transform 0.6s cubic-bezier(0.25, 1, 0.5, 1)';
            setTransform(-getCardOffset(currentIndex));
          }
          function autoTick() {
            if (isPaused || isDown || isAnimating) return;
            stepNext();
          }

          track.style.transition = 'none';
          setTransform(-getCardOffset(currentIndex));
          void track.offsetWidth;
          track.style.transition = 'transform 0.6s cubic-bezier(0.25, 1, 0.5, 1)';

          track.addEventListener('transitionend', function (e) {
            if (e.target !== track || e.propertyName !== 'transform') return;
            isAnimating = false;
            if (currentIndex >= 2 * origCount) {
              currentIndex -= origCount;
              track.style.transition = 'none';
              setTransform(-getCardOffset(currentIndex));
              void track.offsetWidth;
              track.style.transition = 'transform 0.6s cubic-bezier(0.25, 1, 0.5, 1)';
            } else if (currentIndex < origCount) {
              currentIndex += origCount;
              track.style.transition = 'none';
              setTransform(-getCardOffset(currentIndex));
              void track.offsetWidth;
              track.style.transition = 'transform 0.6s cubic-bezier(0.25, 1, 0.5, 1)';
            }
            if (!isPaused && !isDown) startAuto();
          });

          function onDragStart(pageX) {
            if (isAnimating) {
              var st = window.getComputedStyle(track);
              var m = new DOMMatrixReadOnly(st.transform);
              currentTranslateX = m.m41;
              isAnimating = false;
            } else {
              currentTranslateX = -getCardOffset(currentIndex);
            }
            isDown = true;
            root.__aametMoved = false;
            startX = pageX;
            stopAuto();
            track.style.transition = 'none';
            track.classList.add('grabbing');
            setTransform(currentTranslateX);
          }
          function onDragMove(pageX) {
            if (!isDown) return;
            var dx = pageX - startX;
            if (Math.abs(dx) > 5) root.__aametMoved = true;
            setTransform(currentTranslateX + dx);
          }
          function onDragEnd(pageX) {
            if (!isDown) return;
            isDown = false;
            track.classList.remove('grabbing');
            var dx = pageX !== undefined ? (pageX - startX) : 0;
            var finalX = currentTranslateX + dx;
            var nearest = currentIndex, minDiff = Infinity, cards = track.children;
            for (var j = 0; j < cards.length; j++) {
              var diff = Math.abs(-getCardOffset(j) - finalX);
              if (diff < minDiff) { minDiff = diff; nearest = j; }
            }
            currentIndex = nearest;
            isAnimating = true;
            track.style.transition = 'transform 0.5s cubic-bezier(0.25, 1, 0.5, 1)';
            setTransform(-getCardOffset(currentIndex));
            setTimeout(function () { root.__aametMoved = false; }, 50);
          }

          root.addEventListener('mouseenter', function () { isPaused = true; stopAuto(); });
          root.addEventListener('mouseleave', function () { isPaused = false; startAuto(); });
          root.addEventListener('focusin', function () { isPaused = true; stopAuto(); });
          root.addEventListener('focusout', function () { isPaused = false; startAuto(); });
          track.addEventListener('mousedown', function (e) { if (e.button === 0) onDragStart(e.pageX); });
          window.addEventListener('mousemove', function (e) { if (isDown) { e.preventDefault(); onDragMove(e.pageX); } });
          window.addEventListener('mouseup', function (e) { if (isDown) onDragEnd(e.pageX); });
          track.addEventListener('touchstart', function (e) { isPaused = true; if (e.touches.length === 1) onDragStart(e.touches[0].pageX); }, { passive: true });
          track.addEventListener('touchmove', function (e) { if (isDown && e.touches.length === 1) onDragMove(e.touches[0].pageX); }, { passive: true });
          track.addEventListener('touchend', function (e) { isPaused = false; onDragEnd(e.changedTouches && e.changedTouches[0] ? e.changedTouches[0].pageX : undefined); startAuto(); });
          track.addEventListener('touchcancel', function () { isPaused = false; onDragEnd(undefined); startAuto(); });

          window.addEventListener('pagehide', stopAuto, { once: true });
          startAuto();
        }
      }
    }
  }
  function boot() {
    document.querySelectorAll('[data-aamet-people]').forEach(initPeople);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
