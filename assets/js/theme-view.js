(function () {
  'use strict';

  var CFG = window.AAMET_CFG || {};
  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function ic(name) {
    return '<svg class="ic" aria-hidden="true"><use href="#i-' + esc(name) + '"/></svg>';
  }

  function artSVG(h1, h2, glyph, seed) {
    var s = Number(seed) || 1;
    return '<svg viewBox="0 0 400 250" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">'
      + '<defs><linearGradient id="g' + s + '" x1="0" y1="0" x2="1" y2="1">'
      + '<stop offset="0%" stop-color="' + esc(h1 || '#16384d') + '"/>'
      + '<stop offset="100%" stop-color="' + esc(h2 || '#1E4FA3') + '"/>'
      + '</linearGradient></defs>'
      + '<rect width="400" height="250" fill="url(#g' + s + ')"/>'
      + '<circle cx="330" cy="45" r="70" fill="#F0B429" fill-opacity="0.14"/>'
      + '<circle cx="65" cy="215" r="85" fill="#ffffff" fill-opacity="0.08"/>'
      + '<use href="#i-' + esc(glyph || 'music') + '" x="152" y="77" width="96" height="96" fill="#ffffff" fill-opacity="0.24"/>'
      + '</svg>';
  }

  /* ---- Single-line auto-fit titles (reference fitLine/fitAllTitles) ---- */
  function fitLine(el) {
    if (!el || !el.clientWidth) return;
    el.style.fontSize = '';
    var guard = 0;
    while (el.scrollWidth > el.clientWidth && guard++ < 10) {
      var s = parseFloat(getComputedStyle(el).fontSize);
      el.style.fontSize = Math.max(4, s * el.clientWidth / el.scrollWidth * 0.975) + 'px';
    }
    el.classList.toggle('fit-small', parseFloat(getComputedStyle(el).fontSize) < 12);
  }

  function applyScriptLang(root) {
    var r = root || document;
    $$('.ta,.hm-ta,.tn-ta,.reg.ta', r).forEach(function (el) {
      if (el.getAttribute('lang') !== 'ta') el.setAttribute('lang', 'ta');
    });
    $$('.hi,.hm-hi,.tn-hi', r).forEach(function (el) {
      if (el.getAttribute('lang') !== 'hi') el.setAttribute('lang', 'hi');
    });
  }

  function fitHeroGroup() {
    var els = [
      $('.hero-mast .hm-ta'),
      $('.hero-mast .hm-en'),
      $('.hero-mast .hm-hi')
    ].filter(function (el) { return el && el.clientWidth > 0; });
    if (!els.length) return;
    var size = 28;
    els.forEach(function (el) {
      el.style.fontSize = size + 'px';
      el.classList.remove('fit-small');
    });
    var guard = 0;
    while (guard++ < 12) {
      var maxRatio = 1;
      els.forEach(function (el) {
        if (el.scrollWidth > el.clientWidth) {
          var r = el.scrollWidth / el.clientWidth;
          if (r > maxRatio) maxRatio = r;
        }
      });
      if (maxRatio <= 1.001) break;
      size = Math.max(4, (size / maxRatio) * 0.975);
      els.forEach(function (el) { el.style.fontSize = size + 'px'; });
    }
  }

  function fitAllTitles() {
    applyScriptLang(document);
    requestAnimationFrame(function () {
      fitHeroGroup();
      [
        $('header.brand .tn-ta'),
        $('header.brand .tn-hi'),
        $('header.brand h1'),
        $('header.brand .mottos')
      ].forEach(fitLine);
    });
  }
  window.AAMET_FIT_TITLES = fitAllTitles;

  /* ---- Toast ---- */
  var toastTimer = null;
  function toast(html) {
    var el = $('#toast');
    if (!el) return;
    el.innerHTML = html;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.classList.remove('show'); }, 3200);
  }

  /* ---- Social Rail ---- */
  function renderSocialRail() {
    var socials = CFG.socials || [];
    var railHtml = socials.map(function (s) {
      var pending = s.pending ? ' data-pending="1"' : '';
      var href = s.pending ? '#' : esc(s.url);
      var tgt = s.pending ? '' : ' target="_blank" rel="noopener"';
      return '<a class="rail-btn" style="--brand:' + esc(s.brand) + '" href="' + href + '"' + tgt + pending + ' aria-label="' + esc(s.label) + '">'
        + ic(s.id)
        + '<span class="tip">' + esc(s.label) + (s.pending ? ' (coming soon)' : '') + '</span>'
        + '</a>';
    }).join('');
    var rail = $('#railFixed');
    if (rail && !rail.children.length) {
      rail.innerHTML = railHtml;
    }
    $$('.rail-mobile').forEach(function (m) {
      if (!m.children.length) m.innerHTML = railHtml;
    });
    var foot = $('#footSocial');
    if (foot && !foot.children.length) {
      foot.innerHTML = socials.map(function (s) {
        var pending = s.pending ? ' data-pending="1"' : '';
        var href = s.pending ? '#' : esc(s.url);
        var tgt = s.pending ? '' : ' target="_blank" rel="noopener"';
        return '<a class="fs-btn" style="--brand:' + esc(s.brand) + '" href="' + href + '"' + tgt + pending + ' aria-label="' + esc(s.label) + '">'
          + ic(s.id)
          + '</a>';
      }).join('');
    }
  }

  /* ---- Shared Modal / Lightbox / Reader ---- */
  var lastFocus = null;
  function lockBody(on) {
    document.body.classList.toggle('lock', !!on);
  }

  function openModal(title, bodyHtml, wide) {
    var ov = $('#modal');
    if (!ov) return;
    lastFocus = document.activeElement;
    var dlg = $('.modal', ov);
    if (dlg) dlg.classList.toggle('wide', !!wide);
    var tEl = $('#mTitle');
    var bEl = $('#mBody');
    if (tEl) tEl.innerHTML = title;
    if (bEl) bEl.innerHTML = bodyHtml;
    var prev = $('#mPrev');
    var next = $('#mNext');
    if (prev) prev.style.display = 'none';
    if (next) next.style.display = 'none';
    ov.hidden = false;
    lockBody(true);
    var closeBtn = $('[data-act="m-close"]', ov);
    if (closeBtn) closeBtn.focus();
  }

  function closeModal() {
    var ov = $('#modal');
    if (!ov || ov.hidden) return;
    ov.hidden = true;
    lockBody(false);
    if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
  }

  /* ---- Immersive Lightbox Viewer ---- */
  var lbItems = [], lbIdx = 0, lbPreloads = [], lbListeners = null, lbAnimating = false;
  var lbPointer = { id: null, x: 0, y: 0, t: 0 };

  function lbCancelPreloads() {
    lbPreloads.forEach(function (img) {
      try { img.onload = null; img.onerror = null; img.src = ''; } catch (e) {}
    });
    lbPreloads = [];
  }

  function lbPreloadAdjacent() {
    lbCancelPreloads();
    var n = lbItems.length;
    if (n <= 1) return;
    [(lbIdx - 1 + n) % n, (lbIdx + 1) % n].forEach(function (ti) {
      var it = lbItems[ti];
      if (!it || !it.url || it.type === 'video') return;
      var img = new Image();
      img.src = it.url;
      lbPreloads.push(img);
    });
  }

  function lbStopVideo(ov) {
    var v = ov ? ov.querySelector('video') : null;
    if (v) {
      try { v.pause(); v.removeAttribute('src'); v.load(); } catch (e) {}
    }
  }

  function lbBuildStrip(ov) {
    var strip = $('#lbStrip', ov);
    if (!strip) return;
    strip.innerHTML = '';
    if (lbItems.length <= 1) return;
    lbItems.forEach(function (it, i) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'lb-thumb' + (i === lbIdx ? ' active' : '');
      btn.setAttribute('data-lb-thumb', String(i));
      btn.setAttribute('aria-label', (it.caption || it.title || ('Item ' + (i + 1))));
      if (i === lbIdx) btn.setAttribute('aria-current', 'true');
      var mediaHtml = '';
      if (it.type === 'video') {
        mediaHtml = (it.poster ? '<img src="' + esc(it.poster) + '" alt="">' : artSVG('#16384d', '#1E4FA3', 'cam', it.seed || (i + 1)))
          + '<span class="lb-thumb-play" aria-hidden="true"><svg viewBox="0 0 24 24"><polygon points="8,5 19,12 8,19"/></svg></span>';
      } else if (it.url) {
        mediaHtml = '<img src="' + esc(it.url) + '" alt="" loading="lazy" decoding="async">';
      } else {
        mediaHtml = artSVG('#16384d', '#1E4FA3', 'cam', it.seed || (i + 1));
      }
      btn.innerHTML = mediaHtml;
      strip.appendChild(btn);
    });
  }

  function lbSyncStrip(ov) {
    var strip = $('#lbStrip', ov);
    if (!strip) return;
    var activeBtn = null;
    $$('.lb-thumb', strip).forEach(function (btn, i) {
      var on = i === lbIdx;
      btn.classList.toggle('active', on);
      if (on) {
        btn.setAttribute('aria-current', 'true');
        activeBtn = btn;
      } else {
        btn.removeAttribute('aria-current');
      }
    });
    if (activeBtn && typeof activeBtn.scrollIntoView === 'function') {
      try { activeBtn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' }); } catch (e) {}
    }
  }

  function renderLb() {
    var ov = $('#lightbox');
    if (!ov || !lbItems.length) return;
    var item = lbItems[lbIdx];
    var art = $('#lbArt', ov);
    var cap = $('#lbCap', ov);
    var idx = $('#lbIdx', ov);
    var single = lbItems.length <= 1;

    lbStopVideo(ov);
    ov.classList.toggle('is-single', single);
    ov.setAttribute('aria-label', item.caption || item.title || 'Photo viewer');

    if (art) {
      if (item.type === 'video' && item.url) {
        art.innerHTML = '<video controls playsinline src="' + esc(item.url) + '"' + (item.poster ? ' poster="' + esc(item.poster) + '"' : '') + '></video>';
      } else if (item.url) {
        art.innerHTML = '<img src="' + esc(item.url) + '" alt="' + esc(item.caption || item.title || '') + '" draggable="false">';
      } else {
        art.innerHTML = artSVG('#16384d', '#1E4FA3', 'cam', item.seed || (lbIdx + 1));
      }
    }
    if (cap) cap.textContent = item.caption || item.title || '';
    if (idx) {
      idx.textContent = (lbIdx + 1) + ' / ' + lbItems.length;
      idx.style.display = single ? 'none' : '';
    }
    lbSyncStrip(ov);
    lbPreloadAdjacent();
  }

  function lbGoTo(nextIdx, dir) {
    var ov = $('#lightbox');
    if (!ov || !lbItems.length) return;
    var n = lbItems.length;
    var target = ((nextIdx % n) + n) % n;
    if (target === lbIdx && !dir) return;
    var art = $('#lbArt', ov);
    if (dir && art && !lbAnimating) {
      lbAnimating = true;
      var shift = dir > 0 ? '-28px' : '28px';
      art.style.opacity = '0';
      art.style.transform = 'translateX(' + shift + ')';
      setTimeout(function () {
        lbIdx = target;
        renderLb();
        art.style.transition = 'none';
        art.style.transform = 'translateX(' + (dir > 0 ? '28px' : '-28px') + ')';
        void art.offsetWidth;
        art.style.transition = '';
        art.style.opacity = '1';
        art.style.transform = 'translateX(0)';
        setTimeout(function () { lbAnimating = false; }, 190);
      }, 100);
    } else {
      lbIdx = target;
      renderLb();
    }
  }

  function lbDetachListeners() {
    if (!lbListeners) return;
    document.removeEventListener('keydown', lbListeners.keydown, true);
    if (lbListeners.stage) {
      lbListeners.stage.removeEventListener('pointerdown', lbListeners.pdown);
      lbListeners.stage.removeEventListener('pointerup', lbListeners.pup);
      lbListeners.stage.removeEventListener('pointercancel', lbListeners.pcancel);
      lbListeners.stage.removeEventListener('click', lbListeners.stageClick);
    }
    if (lbListeners.strip) {
      lbListeners.strip.removeEventListener('click', lbListeners.stripClick);
      lbListeners.strip.removeEventListener('pointerdown', lbListeners.stopProp);
      lbListeners.strip.removeEventListener('touchstart', lbListeners.stopProp);
    }
    if (lbListeners.ov) {
      lbListeners.ov.removeEventListener('click', lbListeners.ovClick);
    }
    lbListeners = null;
  }

  function openLightbox(items, startIdx) {
    var ov = $('#lightbox');
    if (!ov || !items || !items.length) return;
    lbDetachListeners();
    lastFocus = document.activeElement;
    lbItems = items.slice();
    lbIdx = Math.max(0, Math.min(lbItems.length - 1, startIdx || 0));
    ov.classList.remove('chrome-hidden');
    lbBuildStrip(ov);
    renderLb();
    ov.hidden = false;
    lockBody(true);

    var stage = $('#lbStage', ov);
    var strip = $('#lbStrip', ov);
    var coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;

    function onKeydown(e) {
      if (ov.hidden) return;
      if (e.key === 'Escape') {
        e.preventDefault();
        e.stopPropagation();
        closeLightbox();
        return;
      }
      if (e.key === 'ArrowLeft') { e.preventDefault(); lbGoTo(lbIdx - 1, -1); return; }
      if (e.key === 'ArrowRight') { e.preventDefault(); lbGoTo(lbIdx + 1, 1); return; }
      if (e.key === 'Home') { e.preventDefault(); lbGoTo(0, -1); return; }
      if (e.key === 'End') { e.preventDefault(); lbGoTo(lbItems.length - 1, 1); return; }
      if (e.key === 'Tab') {
        var focusables = $$('button:not([disabled]), video[controls], [tabindex="0"]', ov).filter(function (el) {
          return el.offsetParent !== null;
        });
        if (!focusables.length) return;
        var first = focusables[0];
        var last = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    }

    function onPdown(e) {
      if (lbPointer.id !== null) return;
      if (e.target.closest('video')) return;
      lbPointer.id = e.pointerId;
      lbPointer.x = e.clientX;
      lbPointer.y = e.clientY;
      lbPointer.t = performance.now();
    }

    function onPup(e) {
      if (lbPointer.id !== e.pointerId) return;
      var dx = e.clientX - lbPointer.x;
      var dy = e.clientY - lbPointer.y;
      var dt = performance.now() - lbPointer.t;
      lbPointer.id = null;

      var curItem = lbItems[lbIdx];
      var canSwipe = lbItems.length > 1 && (!curItem || curItem.type !== 'video');
      if (canSwipe && Math.abs(dx) >= 40 && Math.abs(dx) > Math.abs(dy) * 1.2) {
        lbGoTo(dx < 0 ? lbIdx + 1 : lbIdx - 1, dx < 0 ? 1 : -1);
        return;
      }
      if (coarse && Math.abs(dx) < 6 && Math.abs(dy) < 6 && dt < 400 && !e.target.closest('video')) {
        ov.classList.toggle('chrome-hidden');
      }
    }

    function onPcancel(e) {
      if (lbPointer.id === e.pointerId) lbPointer.id = null;
    }

    function onStageClick(e) {
      if (e.target === stage && !coarse) closeLightbox();
    }

    function onOvClick(e) {
      if (e.target === ov) { closeLightbox(); return; }
      var actBtn = e.target.closest('[data-act]');
      if (!actBtn) return;
      var act = actBtn.getAttribute('data-act');
      if (act === 'lb-close') { e.preventDefault(); closeLightbox(); }
      else if (act === 'lb-prev') { e.preventDefault(); lbGoTo(lbIdx - 1, -1); }
      else if (act === 'lb-next') { e.preventDefault(); lbGoTo(lbIdx + 1, 1); }
    }

    function onStripClick(e) {
      var tb = e.target.closest('[data-lb-thumb]');
      if (!tb) return;
      e.stopPropagation();
      var ti = parseInt(tb.getAttribute('data-lb-thumb'), 10);
      if (!isNaN(ti)) lbGoTo(ti, ti > lbIdx ? 1 : (ti < lbIdx ? -1 : 0));
    }

    function stopProp(e) { e.stopPropagation(); }

    lbListeners = {
      ov: ov,
      stage: stage,
      strip: strip,
      keydown: onKeydown,
      pdown: onPdown,
      pup: onPup,
      pcancel: onPcancel,
      stageClick: onStageClick,
      ovClick: onOvClick,
      stripClick: onStripClick,
      stopProp: stopProp
    };

    document.addEventListener('keydown', onKeydown, true);
    if (stage) {
      stage.addEventListener('pointerdown', onPdown);
      stage.addEventListener('pointerup', onPup);
      stage.addEventListener('pointercancel', onPcancel);
      stage.addEventListener('click', onStageClick);
    }
    if (strip) {
      strip.addEventListener('click', onStripClick);
      strip.addEventListener('pointerdown', stopProp);
      strip.addEventListener('touchstart', stopProp, { passive: true });
    }
    ov.addEventListener('click', onOvClick);

    var closeBtn = $('[data-act="lb-close"]', ov);
    if (closeBtn) closeBtn.focus();
  }

  function closeLightbox() {
    var ov = $('#lightbox');
    if (!ov || ov.hidden) return;
    lbDetachListeners();
    lbCancelPreloads();
    lbStopVideo(ov);
    var strip = $('#lbStrip', ov);
    if (strip) strip.innerHTML = '';
    ov.classList.remove('chrome-hidden', 'is-single');
    ov.hidden = true;
    lbItems = [];
    lbPointer.id = null;
    lbAnimating = false;
    lockBody(false);
    if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
  }

  var readerState = { title: '', doc: '', pages: [], page: 0 };
  function renderReaderPage() {
    var ov = $('#reader');
    if (!ov) return;
    var total = readerState.pages.length || 1;
    var p = readerState.page;
    var sheet = $('#arSheet');
    var hCnt = $('#arHeadCounter');
    var fCnt = $('#arFootCounter');
    var prev = $('#arPrevBtn');
    var next = $('#arNextBtn');
    if (hCnt) hCnt.textContent = (p + 1) + ' / ' + total;
    if (fCnt) fCnt.textContent = 'Page ' + (p + 1) + ' of ' + total;
    if (prev) prev.disabled = p <= 0;
    if (next) next.disabled = p >= total - 1;
    if (sheet) {
      var pageData = readerState.pages[p] || {};
      var text = typeof pageData === 'string' ? pageData : (pageData.text || '');
      var body = text
        ? '<div style="white-space:pre-line;font-size:.95rem;line-height:1.75">' + esc(text) + '</div>'
        : '<div class="ar-stanza"><span class="ar-line" style="width:92%"></span><span class="ar-line" style="width:86%"></span><span class="ar-line" style="width:78%"></span></div>'
          + '<div class="ar-sheet-tbc">[TBC — original text will be published by the Trust]</div>'
          + '<div class="ar-stanza"><span class="ar-line" style="width:88%"></span><span class="ar-line" style="width:94%"></span><span class="ar-line" style="width:68%"></span></div>';
      sheet.innerHTML = '<span class="ar-sheet-chip">DEMO</span>'
        + '<div class="ar-running-head">' + esc(readerState.title + ' — ' + readerState.doc) + '</div>'
        + body
        + '<div class="ar-folio">— ' + (p + 1) + ' —</div>';
    }
  }

  function openReader(contextTitle, docTitle, pages) {
    var ov = $('#reader');
    if (!ov) return;
    lastFocus = document.activeElement;
    readerState.title = contextTitle || 'Reader';
    readerState.doc = docTitle || 'Document';
    readerState.pages = (Array.isArray(pages) && pages.length) ? pages : [{}];
    readerState.page = 0;
    var tEl = $('#arReaderTitle');
    if (tEl) tEl.textContent = readerState.doc;
    renderReaderPage();
    ov.hidden = false;
    lockBody(true);
    var closeBtn = $('[data-act="ar-close"]', ov);
    if (closeBtn) closeBtn.focus();
  }

  function closeReader() {
    var ov = $('#reader');
    if (!ov || ov.hidden) return;
    ov.hidden = true;
    lockBody(false);
    if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
  }

  window.AAMET_UI = {
    esc: esc,
    ic: ic,
    artSVG: artSVG,
    toast: toast,
    openModal: openModal,
    closeModal: closeModal,
    openLightbox: openLightbox,
    closeLightbox: closeLightbox,
    openReader: openReader,
    closeReader: closeReader
  };

  /* ---- Nav, Search, Overlays, ToTop ---- */
  function initShell() {
    renderSocialRail();

    var menuBtn = $('#menuBtn');
    var navLinks = $('#navLinks');
    if (menuBtn && navLinks) {
      menuBtn.addEventListener('click', function () {
        var open = navLinks.classList.toggle('open');
        menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }

    document.addEventListener('click', function (e) {
      var courseCard = e.target.closest('.is-style-course-card');
      if (courseCard && !e.target.closest('a,button,input,select,textarea')) {
        var cardLink = courseCard.querySelector('a[href]');
        if (cardLink) {
          location.href = cardLink.getAttribute('href');
          return;
        }
      }

      var pending = e.target.closest('[data-pending]');
      if (pending) {
        e.preventDefault();
        toast('<b>Coming soon</b> — Official channel link will be published by the Trust.');
        return;
      }

      var actEl = e.target.closest('[data-act]');
      if (actEl) {
        var act = actEl.getAttribute('data-act');
        if (act === 'dd') {
          e.preventDefault();
          var li = actEl.closest('li');
          var isOpen = li.classList.toggle('open');
          actEl.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
          $$('#navLinks > li.open').forEach(function (other) {
            if (other !== li) {
              other.classList.remove('open');
              var c = $('.caret', other);
              if (c) c.setAttribute('aria-expanded', 'false');
            }
          });
          return;
        }
        if (act === 'sr') {
          toast('<b>Screen Reader Access</b> — Semantic landmarks, skip link, keyboard navigation and ARIA labels are active.');
          return;
        }
        if (act === 'top') {
          window.scrollTo({ top: 0, behavior: 'smooth' });
          return;
        }
        if (act === 'share') {
          if (navigator.share) {
            navigator.share({ title: document.title, url: location.href }).catch(function () {});
          } else if (navigator.clipboard) {
            navigator.clipboard.writeText(location.href).then(function () {
              toast('Link copied to clipboard.');
            });
          }
          return;
        }
        if (act === 'copy') {
          if (navigator.clipboard) {
            navigator.clipboard.writeText(location.href).then(function () {
              toast('Link copied to clipboard.');
            });
          }
          return;
        }
        if (act === 'm-close') { closeModal(); return; }
        if (act === 'ar-close') { closeReader(); return; }
        if (act === 'ar-prev') {
          if (readerState.page > 0) { readerState.page--; renderReaderPage(); }
          return;
        }
        if (act === 'ar-next') {
          if (readerState.page < readerState.pages.length - 1) { readerState.page++; renderReaderPage(); }
          return;
        }
      }

      if (!e.target.closest('#navLinks')) {
        $$('#navLinks > li.open').forEach(function (li) {
          li.classList.remove('open');
          var c = $('.caret', li);
          if (c) c.setAttribute('aria-expanded', 'false');
        });
      }
      if (e.target === $('#modal')) closeModal();
      if (e.target === $('#reader')) closeReader();
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeModal();
        closeLightbox();
        closeReader();
        $$('#navLinks > li.open').forEach(function (li) {
          li.classList.remove('open');
          var c = $('.caret', li);
          if (c) c.setAttribute('aria-expanded', 'false');
        });
      } else if ($('#reader') && !$('#reader').hidden) {
        if (e.key === 'ArrowLeft' && readerState.page > 0) { readerState.page--; renderReaderPage(); }
        if (e.key === 'ArrowRight' && readerState.page < readerState.pages.length - 1) { readerState.page++; renderReaderPage(); }
      }
    });

    /* Search box */
    var sIn = $('#searchIn');
    var sRes = $('#searchRes');
    if (sIn && sRes) {
      var idx = CFG.searchIndex || [];
      sIn.addEventListener('input', function () {
        var q = sIn.value.trim().toLowerCase();
        if (!q) { sRes.classList.remove('open'); sRes.innerHTML = ''; return; }
        var hits = idx.filter(function (item) {
          return item.title.toLowerCase().indexOf(q) > -1;
        });
        if (!hits.length) {
          sRes.innerHTML = '<div class="none">No matching pages found.</div>';
        } else {
          sRes.innerHTML = hits.slice(0, 8).map(function (h) {
            return '<button type="button" data-url="' + esc(h.url) + '"><b>' + esc(h.title) + '</b><span>' + esc(h.cat) + '</span></button>';
          }).join('');
        }
        sRes.classList.add('open');
      });
      sRes.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-url]');
        if (b) location.href = b.getAttribute('data-url');
      });
      document.addEventListener('click', function (e) {
        if (!e.target.closest('.searchwrap')) sRes.classList.remove('open');
      });
    }

    /* ToTop */
    var toTop = $('#toTop');
    if (toTop) {
      window.addEventListener('scroll', function () {
        toTop.classList.toggle('show', window.scrollY > 360);
      }, { passive: true });
    }
  }

  /* ---- Fit titles on load, resize, hashchange, fonts.ready ---- */
  var fitTimer = null;
  window.addEventListener('resize', function () {
    clearTimeout(fitTimer);
    fitTimer = setTimeout(fitAllTitles, 120);
  });
  window.addEventListener('hashchange', fitAllTitles);
  window.addEventListener('load', fitAllTitles);
  if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(fitAllTitles);
  }
  if (document.fonts && typeof document.fonts.addEventListener === 'function') {
    document.fonts.addEventListener('loadingdone', fitAllTitles);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      initShell();
      fitAllTitles();
    });
  } else {
    initShell();
    fitAllTitles();
  }
})();

document.addEventListener('click', function (e) {
  var btn = e.target.closest('[data-open-equip]');
  if (btn && window.AAMET_UI && typeof window.AAMET_UI.openModal === 'function') {
    var title = btn.getAttribute('data-equip-title') || '';
    var body = btn.getAttribute('data-equip-body') || '';
    window.AAMET_UI.openModal(title, '<p class="tbc">' + body + '</p>', false);
  }
});
