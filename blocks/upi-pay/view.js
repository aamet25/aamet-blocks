(function () {
  'use strict';

  function fmtInr(n) {
    return '₹' + Number(n || 0).toLocaleString('en-IN');
  }

  function initUpi(root) {
    var vpa = (root.getAttribute('data-vpa') || '').trim();
    var payee = (root.getAttribute('data-payee') || 'Arutguru Acchuthadasar Trust').trim();
    var qrMode = root.getAttribute('data-qr-mode') || 'static';
    if (qrMode === 'dynamic') qrMode = 'smart';
    var qrImgUrl = (root.getAttribute('data-qr-img') || '').trim();
    var isDebug = root.getAttribute('data-qr-debug') === '1';
    var isAdmin = root.getAttribute('data-is-admin') === '1';
    var amount = Math.max(1, parseInt(root.getAttribute('data-initial-amt'), 10) || 1000);

    var bankPa = '';
    var bankPn = '';
    var paSource = vpa ? 'option' : 'none';
    var strippedParams = [];
    var decodeDone = !qrImgUrl || qrMode !== 'smart';
    var decodeFailed = false;
    var selfCheckFailed = false;
    var lastDebug = {};

    var str = {};
    var impacts = {};
    try { impacts = JSON.parse(root.getAttribute('data-impacts') || '{}'); } catch (e) {}
    try { str = JSON.parse(root.getAttribute('data-strings') || '{}'); } catch (e) {}

    var qrBox = root.querySelector('[data-upi-qr]');
    var capEl = root.querySelector('[data-upi-cap]');
    var amtLineEl = root.querySelector('[data-upi-amt-line]');
    var assuranceEl = root.querySelector('[data-upi-assurance]');
    var noticeEl = root.querySelector('[data-upi-notice]');
    var debugEl = root.querySelector('[data-upi-debug]');
    var otherWrap = root.querySelector('[data-upi-other-wrap]');
    var customIn = root.querySelector('[data-upi-custom]');
    var giftAmt = root.querySelector('[data-upi-gift-amt]');
    var impactEl = root.querySelector('[data-upi-impact]');
    var amtHidden = root.querySelector('[data-upi-amt-input]');
    var paidIn = root.querySelector('[data-upi-paid-input]');
    var mismatchEl = root.querySelector('[data-upi-mismatch]');
    var paidTouched = false;
    var stickyAmt = root.querySelector('[data-upi-sticky-amt]');
    var stickyLink = root.querySelector('[data-upi-sticky-link]');
    var copyBtn = root.querySelector('[data-upi-copy]');
    var form = root.querySelector('[data-upi-form]');
    var submitBtn = root.querySelector('[data-upi-submit]');
    var formErr = root.querySelector('[data-upi-form-err]');
    var successBox = root.querySelector('[data-upi-success]');
    var successMsg = root.querySelector('[data-upi-success-msg]');
    var smtpNote = root.querySelector('[data-upi-smtp-note]');
    var panIn = root.querySelector('#upiPan');
    var utrIn = root.querySelector('#upiUtr');
    var postUrl = root.getAttribute('data-post-url') || '/wp-admin/admin-post.php';

    function toast(msg) {
      if (window.AAMET_UI && typeof window.AAMET_UI.toast === 'function') {
        window.AAMET_UI.toast(msg);
        return;
      }
      var el = document.createElement('div');
      el.className = 'upi-toast';
      el.setAttribute('role', 'status');
      el.textContent = msg;
      document.body.appendChild(el);
      setTimeout(function () { el.remove(); }, 2600);
    }

    // Parse a decoded bank QR string ONLY if it is a upi:// URI; strip all merchant-only params.
    function parseBankQr(payload) {
      if (!payload || typeof payload !== 'string') return null;
      if (!/^upi:\/\//i.test(payload)) return null;
      var qIdx = payload.indexOf('?');
      if (qIdx === -1) return null;
      var pa = '';
      var pn = '';
      var stripped = [];
      payload.slice(qIdx + 1).split('&').forEach(function (pair) {
        if (!pair) return;
        var eq = pair.indexOf('=');
        var k = eq === -1 ? pair : pair.slice(0, eq);
        var v = eq === -1 ? '' : pair.slice(eq + 1);
        try { k = decodeURIComponent(k); } catch (e) {}
        try { v = decodeURIComponent(v.replace(/\+/g, ' ')); } catch (e) {}
        var kl = k.toLowerCase();
        if (kl === 'pa') pa = v.trim();
        else if (kl === 'pn') pn = v.trim();
        else if (kl !== 'am' && kl !== 'cu' && kl !== 'tn') stripped.push(k);
      });
      if (!pa) return null;
      return { pa: pa, pn: pn, stripped: stripped };
    }

    // ONE payload builder: scheme EXACTLY "upi://pay?", params ONLY pa, pn, am, cu, tn.
    function buildCleanPayload(schemeBase) {
      var pa = bankPa || vpa;
      var pn = bankPa ? (bankPn || payee) : payee;
      if (!pa) return '';
      var base = schemeBase || 'upi://pay';
      var intAmt = String(Math.max(1, Math.floor(Number(amount) || 1)));
      return base
        + '?pa=' + encodeURIComponent(pa)
        + '&pn=' + encodeURIComponent(pn)
        + '&am=' + encodeURIComponent(intAmt)
        + '&cu=INR'
        + '&tn=' + encodeURIComponent('Donation to AAMET');
    }

    // Rasterize QR matrix directly onto canvas at exact integer px-per-module and self-decode via jsQR.
    function selfValidateMatrix(grid, modPx, intended) {
      if (!window.jsQR || typeof window.jsQR !== 'function') return { ok: true, decoded: '(jsQR unavailable)' };
      var quiet = 4;
      var n = grid.length;
      var total = n + quiet * 2;
      var dim = total * modPx;
      var canvas = document.createElement('canvas');
      canvas.width = dim;
      canvas.height = dim;
      var ctx = canvas.getContext('2d');
      ctx.fillStyle = '#FFFFFF';
      ctx.fillRect(0, 0, dim, dim);
      ctx.fillStyle = '#000000';
      for (var r = 0; r < n; r++) {
        for (var c = 0; c < n; c++) {
          if (grid[r][c]) {
            ctx.fillRect((c + quiet) * modPx, (r + quiet) * modPx, modPx, modPx);
          }
        }
      }
      var imgData = ctx.getImageData(0, 0, dim, dim);
      var res = window.jsQR(imgData.data, dim, dim);
      var dec = (res && res.data) ? res.data : '';
      var intAmt = String(Math.max(1, Math.floor(Number(amount) || 1)));
      var ok = (dec === intended)
        && /^upi:\/\/pay\?/.test(dec)
        && /[?&]pa=[^&]+/.test(dec)
        && dec.indexOf('am=' + intAmt + '&') !== -1;
      return { ok: ok, decoded: dec };
    }

    function showStaticImg() {
      if (qrBox && qrImgUrl) {
        qrBox.style.width = '280px';
        qrBox.style.height = '280px';
        qrBox.innerHTML = '<img src="' + qrImgUrl.replace(/"/g, '&quot;') + '" alt="Trust UPI QR code" class="upi-qr-static">';
      }
    }

    function updateDebug() {
      if (!isDebug || !debugEl) return;
      debugEl.textContent = JSON.stringify(lastDebug, null, 2);
    }

    function isMobile() {
      return window.matchMedia && window.matchMedia('(pointer: coarse), (max-width: 900px)').matches;
    }

    function syncMismatch() {
      if (!mismatchEl || !paidIn) return;
      var pv = parseInt(paidIn.value, 10);
      if (!isNaN(pv) && pv >= 1 && pv !== amount) {
        var tpl = str.mismatchTpl || 'You selected ₹{sel} but declared ₹{paid} as paid — the receipt uses the paid amount after bank verification.';
        mismatchEl.textContent = tpl
          .replace('{sel}', Number(amount).toLocaleString('en-IN'))
          .replace('{paid}', Number(pv).toLocaleString('en-IN'));
        mismatchEl.hidden = false;
      } else {
        mismatchEl.hidden = true;
      }
    }

    function render() {
      var fmt = fmtInr(amount).replace('₹', '');
      var intended = buildCleanPayload('upi://pay');
      var canGenerate = (qrMode === 'smart' && !!intended && !selfCheckFailed);
      var modPx = 0;
      var ver = 0;

      if (giftAmt) giftAmt.textContent = '₹' + fmt;
      if (stickyAmt) stickyAmt.textContent = '₹' + fmt;
      if (amtHidden) amtHidden.value = String(amount);
      if (paidIn && !paidTouched) paidIn.value = String(amount);
      syncMismatch();
      if (impactEl) impactEl.textContent = impacts[String(amount)] || impacts.custom || '';

      // Deep links always carry clean params + live am=
      var schemes = {
        gpay: 'tez://upi/pay',
        phonepe: 'phonepe://pay',
        paytm: 'paytmmp://pay',
        bhim: 'upi://pay'
      };
      root.querySelectorAll('[data-upi-app]').forEach(function (a) {
        var key = a.getAttribute('data-upi-app');
        var href = buildCleanPayload(schemes[key] || 'upi://pay') || '#';
        a.setAttribute('href', href);
        a.setAttribute('data-upi-uri', href);
      });
      if (stickyLink) {
        stickyLink.setAttribute('href', intended || '#');
      }

      if (canGenerate && qrBox && window.AAMET_QR && typeof window.AAMET_QR.matrix === 'function') {
        var grid = window.AAMET_QR.matrix(intended);
        var n = grid.length;
        ver = (n - 17) / 4;
        var quiet = 4;
        var total = n + quiet * 2;
        modPx = Math.max(4, Math.ceil(300 / total));
        var displayPx = total * modPx;

        var check = selfValidateMatrix(grid, modPx, intended);
        lastDebug = {
          mode: qrMode,
          paSource: paSource,
          intended: intended,
          selfDecode: check.decoded,
          selfCheckOk: check.ok,
          strippedParams: strippedParams,
          qrVersion: ver,
          modules: n + 'x' + n,
          quietZoneModules: quiet,
          pxPerModule: modPx,
          displayPx: displayPx,
          ecLevel: 'M'
        };

        if (!check.ok) {
          selfCheckFailed = true;
          canGenerate = false;
          showStaticImg();
        } else {
          var d = '';
          for (var r = 0; r < n; r++) {
            for (var c = 0; c < n; c++) {
              if (grid[r][c]) d += 'M' + (c + quiet) + ',' + (r + quiet) + 'h1v1h-1z';
            }
          }
          qrBox.style.width = displayPx + 'px';
          qrBox.style.height = displayPx + 'px';
          qrBox.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="' + displayPx + '" height="' + displayPx + '" viewBox="0 0 ' + total + ' ' + total + '" shape-rendering="crispEdges" role="img" aria-label="UPI QR code">'
            + '<rect width="' + total + '" height="' + total + '" fill="#FFFFFF"/>'
            + '<path d="' + d + '" fill="#000000"/>'
            + '</svg>';
        }
      } else {
        showStaticImg();
        lastDebug = {
          mode: qrMode,
          paSource: paSource,
          intended: intended || '(none)',
          selfCheckOk: !selfCheckFailed,
          strippedParams: strippedParams,
          ecLevel: 'M'
        };
      }

      if (capEl) {
        var capTpl = canGenerate
          ? (str.caption || 'Scan with any UPI app · ₹{n} embedded')
          : (str.captionStatic || 'Scan with any UPI app · enter ₹{n} in the app');
        capEl.textContent = capTpl.replace('{n}', fmt);
      }
      if (amtLineEl) {
        amtLineEl.hidden = canGenerate;
        amtLineEl.textContent = (str.amountLine || 'Amount to enter: ₹{n}').replace('{n}', fmt);
      }
      if (assuranceEl) {
        assuranceEl.hidden = !canGenerate;
        assuranceEl.textContent = (str.assurance || '₹{n} is embedded — your app fills it automatically.').replace('{n}', fmt);
      }
      if (noticeEl) {
        if (selfCheckFailed) {
          var msg = str.selfCheckFail || 'Generated QR failed its self-check — showing the Trust bank QR; enter the amount in your app.';
          if (isAdmin && str.adminCheckTip) msg += ' ' + str.adminCheckTip;
          noticeEl.textContent = msg;
          noticeEl.hidden = false;
        } else if (qrMode === 'smart' && decodeDone && !intended && qrImgUrl) {
          noticeEl.textContent = str.noPayee || 'No UPI ID or readable QR — showing the static image; donors must type the amount.';
          noticeEl.hidden = false;
        } else if (qrMode === 'smart' && decodeDone && decodeFailed && vpa) {
          noticeEl.textContent = str.decodeFail || 'Could not read payee from the uploaded QR — using the saved UPI ID instead.';
          noticeEl.hidden = false;
        } else {
          noticeEl.hidden = true;
        }
      }

      updateDebug();
    }

    // Amount pills
    root.querySelectorAll('[data-upi-amt]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-upi-amt');
        root.querySelectorAll('[data-upi-amt]').forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        selfCheckFailed = false;
        if (val === 'other') {
          if (otherWrap) otherWrap.classList.add('is-open');
          amount = Math.max(1, parseInt(customIn && customIn.value, 10) || 1);
          if (customIn) customIn.focus();
        } else {
          if (otherWrap) otherWrap.classList.remove('is-open');
          amount = Math.max(1, parseInt(val, 10) || 1000);
        }
        render();
      });
    });

    if (customIn) {
      customIn.addEventListener('input', function () {
        var v = parseInt(customIn.value, 10);
        if (!isNaN(v) && v >= 1) {
          selfCheckFailed = false;
          amount = v;
          render();
        }
      });
    }

    // Copy UPI ID
    if (copyBtn && vpa) {
      copyBtn.addEventListener('click', function () {
        var done = function () {
          toast(str.copied || 'Copied');
          copyBtn.textContent = str.copied || 'Copied';
          setTimeout(function () { copyBtn.textContent = str.copy || 'Copy'; }, 1800);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(vpa).then(done).catch(done);
        } else {
          var ta = document.createElement('textarea');
          ta.value = vpa;
          document.body.appendChild(ta);
          ta.select();
          try { document.execCommand('copy'); } catch (e) {}
          ta.remove();
          done();
        }
      });
    }

    // App buttons
    root.querySelectorAll('[data-upi-app]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        if (!buildCleanPayload('upi://pay')) {
          e.preventDefault();
          toast(str.upiNotSet || 'UPI ID not set');
          return;
        }
        if (!isMobile()) {
          e.preventDefault();
          toast(str.desktopHint || 'Open on your phone — or scan the QR');
        }
      });
    });

    if (panIn) panIn.addEventListener('input', function () { panIn.value = panIn.value.toUpperCase(); });
    if (utrIn) utrIn.addEventListener('input', function () { utrIn.value = utrIn.value.toUpperCase().replace(/[^A-Z0-9]/g, ''); });
    if (paidIn) {
      paidIn.addEventListener('input', function () {
        paidTouched = true;
        syncMismatch();
      });
    }

    function setErr(id, msg) {
      var el = root.querySelector('#' + id);
      if (el) el.textContent = msg || '';
    }

    if (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (formErr) formErr.textContent = '';
        setErr('upiNameErr', '');
        setErr('upiEmailErr', '');
        setErr('upiMobileErr', '');
        setErr('upiPanErr', '');
        setErr('upiPaidErr', '');
        setErr('upiUtrErr', '');

        var nameVal = (form.name.value || '').trim();
        var emailVal = (form.email.value || '').trim();
        var mobRaw = (form.mobile.value || '').replace(/\D+/g, '');
        if (mobRaw.length === 11 && mobRaw[0] === '0') mobRaw = mobRaw.slice(1);
        else if (mobRaw.length === 12 && mobRaw.indexOf('91') === 0) mobRaw = mobRaw.slice(2);
        var panVal = (form.pan.value || '').trim().toUpperCase();
        var paidVal = paidIn ? parseInt(paidIn.value, 10) : amount;
        var utrVal = (form.utr.value || '').trim().toUpperCase();

        var firstBad = null;
        if (!nameVal) { setErr('upiNameErr', str.errName || 'Required'); firstBad = firstBad || form.name; }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) { setErr('upiEmailErr', str.errEmail || 'Invalid email'); firstBad = firstBad || form.email; }
        if (!/^[6-9]\d{9}$/.test(mobRaw)) { setErr('upiMobileErr', str.errMobile || 'Invalid mobile'); firstBad = firstBad || form.mobile; }
        if (panVal && !/^[A-Z]{5}[0-9]{4}[A-Z]$/.test(panVal)) { setErr('upiPanErr', str.errPan || 'Invalid PAN'); firstBad = firstBad || form.pan; }
        if (isNaN(paidVal) || paidVal < 1) { setErr('upiPaidErr', str.errAmt || 'Invalid amount'); firstBad = firstBad || paidIn; }
        if (!/^[A-Za-z0-9]{12,22}$/.test(utrVal)) { setErr('upiUtrErr', str.errUtr || 'Invalid UTR'); firstBad = firstBad || form.utr; }

        if (firstBad) {
          firstBad.focus();
          return;
        }

        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.textContent = str.submitting || 'Submitting…';
        }

        var fd = new FormData(form);
        fd.set('selected_amount', String(amount));
        fd.set('paid_amount', String(paidVal));
        fd.set('amount', String(paidVal));
        fd.set('mobile', mobRaw);
        fd.set('pan', panVal);
        fd.set('utr', utrVal);

        fetch(postUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, json: j }; }); })
          .then(function (res) {
            if (!res.ok || !res.json || !res.json.success) {
              var msg = (res.json && res.json.data && res.json.data.message) ? res.json.data.message : 'Submission failed.';
              if (formErr) formErr.textContent = msg;
              if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = str.confirmBtn || 'Confirm payment';
              }
              return;
            }
            form.hidden = true;
            if (successBox) successBox.hidden = false;
            if (successMsg && res.json.data && res.json.data.message) {
              successMsg.textContent = res.json.data.message;
            }
            if (smtpNote && res.json.data && res.json.data.smtp_note) {
              smtpNote.textContent = res.json.data.smtp_note;
              smtpNote.hidden = false;
            }
          })
          .catch(function () {
            if (formErr) formErr.textContent = 'Network error. Please try again.';
            if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.textContent = str.confirmBtn || 'Confirm payment';
            }
          });
      });
    }

    render();

    // Smart mode: decode uploaded Trust QR once on load to extract pa/pn (strip merchant-only params).
    if (qrMode === 'smart' && qrImgUrl && typeof window.jsQR === 'function') {
      var img = new Image();
      img.onload = function () {
        try {
          var maxDim = 900;
          var w = img.naturalWidth || img.width;
          var h = img.naturalHeight || img.height;
          if (w > maxDim || h > maxDim) {
            var scale = maxDim / Math.max(w, h);
            w = Math.round(w * scale);
            h = Math.round(h * scale);
          }
          var canvas = document.createElement('canvas');
          canvas.width = w;
          canvas.height = h;
          var ctx = canvas.getContext('2d');
          ctx.fillStyle = '#FFFFFF';
          ctx.fillRect(0, 0, w, h);
          ctx.drawImage(img, 0, 0, w, h);
          var imgData = ctx.getImageData(0, 0, w, h);
          var result = window.jsQR(imgData.data, w, h, { inversionAttempts: 'attemptBoth' });
          if (result && result.data) {
            var parsed = parseBankQr(result.data);
            if (parsed) {
              bankPa = parsed.pa;
              bankPn = parsed.pn;
              strippedParams = parsed.stripped;
              paSource = 'bank-QR';
              decodeFailed = false;
            } else {
              decodeFailed = true;
            }
          } else {
            decodeFailed = true;
          }
        } catch (err) {
          decodeFailed = true;
        }
        decodeDone = true;
        render();
      };
      img.onerror = function () {
        decodeFailed = true;
        decodeDone = true;
        render();
      };
      img.src = qrImgUrl;
    }
  }

  function boot() {
    document.querySelectorAll('[data-aamet-upi]').forEach(initUpi);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
