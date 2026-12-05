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

  var lbItems = [], lbIdx = 0;
  function renderLb() {
    var ov = $('#lightbox');
    if (!ov || !lbItems.length) return;
    var item = lbItems[lbIdx];
    var art = $('#lbArt');
    var cap = $('#lbCap');
    var idx = $('#lbIdx');
    var title = $('#lbTitle');
    if (title) title.textContent = item.title || 'Photo Viewer';
    if (art) {
      if (item.url) {
        art.innerHTML = '<img src="' + esc(item.url) + '" alt="' + esc(item.caption || item.title || '') + '" style="width:100%;height:100%;object-fit:contain;background:#0C1838">';
      } else {
        art.innerHTML = artSVG('#16384d', '#1E4FA3', 'cam', item.seed || (lbIdx + 1));
      }
    }
    var single = lbItems.length <= 1;
    var prevBtn = $('[data-act="lb-prev"]', ov);
    var nextBtn = $('[data-act="lb-next"]', ov);
    if (prevBtn) prevBtn.style.display = single ? 'none' : '';
    if (nextBtn) nextBtn.style.display = single ? 'none' : '';
    if (cap) cap.textContent = item.caption || '';
    if (idx) {
      idx.textContent = (lbIdx + 1) + ' / ' + lbItems.length;
      idx.style.display = single ? 'none' : '';
    }
  }

  function openLightbox(items, startIdx) {
    var ov = $('#lightbox');
    if (!ov || !items || !items.length) return;
    lastFocus = document.activeElement;
    lbItems = items;
    lbIdx = Math.max(0, Math.min(items.length - 1, startIdx || 0));
    renderLb();
    ov.hidden = false;
    lockBody(true);
    var closeBtn = $('[data-act="lb-close"]', ov);
    if (closeBtn) closeBtn.focus();
  }

  function closeLightbox() {
    var ov = $('#lightbox');
    if (!ov || ov.hidden) return;
    ov.hidden = true;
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
        if (act === 'lb-close') { closeLightbox(); return; }
        if (act === 'lb-prev') {
          if (lbItems.length) { lbIdx = (lbIdx - 1 + lbItems.length) % lbItems.length; renderLb(); }
          return;
        }
        if (act === 'lb-next') {
          if (lbItems.length) { lbIdx = (lbIdx + 1) % lbItems.length; renderLb(); }
          return;
        }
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
      if (e.target === $('#lightbox')) closeLightbox();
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
      } else if ($('#lightbox') && !$('#lightbox').hidden) {
        if (e.key === 'ArrowLeft' && lbItems.length) { lbIdx = (lbIdx - 1 + lbItems.length) % lbItems.length; renderLb(); }
        if (e.key === 'ArrowRight' && lbItems.length) { lbIdx = (lbIdx + 1) % lbItems.length; renderLb(); }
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
