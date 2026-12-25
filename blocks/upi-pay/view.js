(function () {
  'use strict';

  function fmtInr(n) {
    return '₹' + Number(n || 0).toLocaleString('en-IN');
  }

  function initUpi(root) {
    var vpa = (root.getAttribute('data-vpa') || '').trim();
    var payee = (root.getAttribute('data-payee') || 'Arutguru Acchuthadasar Trust').trim();
    var qrMode = root.getAttribute('data-qr-mode') || 'smart';
    if (qrMode === 'dynamic') qrMode = 'smart';
    var qrImgUrl = (root.getAttribute('data-qr-img') || '').trim();
    var amount = Math.max(1, parseInt(root.getAttribute('data-initial-amt'), 10) || 1000);
    var decodedParams = null; // merged params from Trust QR image when decodable
    var decodeDone = !qrImgUrl || qrMode !== 'smart';
    var decodeFailed = false;
    var postUrl = root.getAttribute('data-post-url') || '/wp-admin/admin-post.php';
    var impacts = {};
    var str = {};
    try { impacts = JSON.parse(root.getAttribute('data-impacts') || '{}'); } catch (e) {}
    try { str = JSON.parse(root.getAttribute('data-strings') || '{}'); } catch (e) {}

    var qrBox = root.querySelector('[data-upi-qr]');
    var capEl = root.querySelector('[data-upi-cap]');
    var amtLineEl = root.querySelector('[data-upi-amt-line]');
    var assuranceEl = root.querySelector('[data-upi-assurance]');
    var noticeEl = root.querySelector('[data-upi-notice]');
    var otherWrap = root.querySelector('[data-upi-other-wrap]');
    var customIn = root.querySelector('[data-upi-custom]');
    var giftAmt = root.querySelector('[data-upi-gift-amt]');
    var impactEl = root.querySelector('[data-upi-impact]');
    var amtHidden = root.querySelector('[data-upi-amt-input]');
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

    function parseUpiParams(payload) {
      if (!payload || typeof payload !== 'string') return null;
      var qIdx = payload.indexOf('?');
      var raw = '';
      if (/^upi:\/\//i.test(payload) && qIdx !== -1) {
        raw = payload.slice(qIdx + 1);
      } else if (/pa=/i.test(payload)) {
        raw = qIdx !== -1 ? payload.slice(qIdx + 1) : payload;
      } else {
        return null;
      }
      var params = {};
      raw.split('&').forEach(function (pair) {
        if (!pair) return;
        var eq = pair.indexOf('=');
        var k = eq === -1 ? pair : pair.slice(0, eq);
        var v = eq === -1 ? '' : pair.slice(eq + 1);
        try { k = decodeURIComponent(k); } catch (e) {}
        try { v = decodeURIComponent(v.replace(/\+/g, ' ')); } catch (e) {}
        if (k) params[k] = v;
      });
      return params.pa ? params : null;
    }

    function activeParams() {
      var p = {};
      if (decodedParams && decodedParams.pa) {
        Object.keys(decodedParams).forEach(function (k) { p[k] = decodedParams[k]; });
      } else if (vpa) {
        p.pa = vpa;
        p.pn = payee;
      } else {
        return null;
      }
      p.am = String(amount);
      p.cu = 'INR';
      if (!p.tn) p.tn = 'Donation to AAMET';
      return p;
    }

    function buildQuery() {
      var p = activeParams();
      if (!p) return '';
      return Object.keys(p).map(function (k) {
        return encodeURIComponent(k) + '=' + encodeURIComponent(p[k]);
      }).join('&');
    }

    function upiUri(scheme) {
      var q = buildQuery();
      return q ? (scheme + '?' + q) : '#';
    }

    function isMobile() {
      return window.matchMedia && window.matchMedia('(pointer: coarse), (max-width: 900px)').matches;
    }

    function render() {
      var fmt = fmtInr(amount).replace('₹', '');
      var params = activeParams();
      var canGenerate = (qrMode === 'smart' && !!params);

      if (capEl) {
        var capTpl = canGenerate
          ? (str.caption || 'Scan with any UPI app · ₹{n} embedded')
          : (str.captionStatic || 'Scan with any UPI app · enter ₹{n} in the app');
        capEl.textContent = capTpl.replace('{n}', fmt);
      }
      if (amtLineEl) {
        amtLineEl.textContent = (str.amountLine || 'Amount to enter: ₹{n}').replace('{n}', fmt);
      }
      if (assuranceEl) {
        if (canGenerate) {
          assuranceEl.hidden = false;
          assuranceEl.textContent = (str.assurance || '₹{n} is embedded — your app fills it automatically.').replace('{n}', fmt);
        } else {
          assuranceEl.hidden = true;
        }
      }
      if (noticeEl) {
        if (qrMode === 'smart' && decodeDone && !params && qrImgUrl) {
          noticeEl.textContent = str.noPayee || 'No UPI ID or readable QR — showing the static image; donors must type the amount.';
          noticeEl.hidden = false;
        } else if (qrMode === 'smart' && decodeDone && decodeFailed && vpa) {
          noticeEl.textContent = str.decodeFail || 'Could not read payee from the uploaded QR — using the saved UPI ID instead.';
          noticeEl.hidden = false;
        } else {
          noticeEl.hidden = true;
        }
      }

      if (giftAmt) giftAmt.textContent = '₹' + fmt;
      if (stickyAmt) stickyAmt.textContent = '₹' + fmt;
      if (amtHidden) amtHidden.value = String(amount);
      if (impactEl) {
        impactEl.textContent = impacts[String(amount)] || impacts.custom || '';
      }

      if (canGenerate && qrBox && window.AAMET_QR && typeof window.AAMET_QR.svg === 'function') {
        qrBox.innerHTML = window.AAMET_QR.svg(upiUri('upi://pay'), { margin: 4, fg: '#000000', bg: '#FFFFFF' });
      } else if (qrBox && qrImgUrl && !qrBox.querySelector('img')) {
        qrBox.innerHTML = '<img src="' + qrImgUrl.replace(/"/g, '&quot;') + '" alt="Trust UPI QR code" class="upi-qr-static">';
      }

      var schemes = {
        gpay: 'tez://upi/pay',
        phonepe: 'phonepe://pay',
        paytm: 'paytmmp://pay',
        bhim: 'upi://pay'
      };
      root.querySelectorAll('[data-upi-app]').forEach(function (a) {
        var key = a.getAttribute('data-upi-app');
        var href = upiUri(schemes[key] || 'upi://pay');
        a.setAttribute('href', href);
        a.setAttribute('data-upi-uri', href);
      });
      if (stickyLink) {
        stickyLink.setAttribute('href', upiUri('upi://pay'));
      }
    }

    // Amount pills
    root.querySelectorAll('[data-upi-amt]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-upi-amt');
        root.querySelectorAll('[data-upi-amt]').forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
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

    // App buttons: desktop hint toast vs mobile scheme open
    root.querySelectorAll('[data-upi-app]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        if (!vpa) {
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
        setErr('upiUtrErr', '');

        var nameVal = (form.name.value || '').trim();
        var emailVal = (form.email.value || '').trim();
        var mobRaw = (form.mobile.value || '').replace(/\D+/g, '');
        if (mobRaw.length === 11 && mobRaw[0] === '0') mobRaw = mobRaw.slice(1);
        else if (mobRaw.length === 12 && mobRaw.indexOf('91') === 0) mobRaw = mobRaw.slice(2);
        var panVal = (form.pan.value || '').trim().toUpperCase();
        var utrVal = (form.utr.value || '').trim().toUpperCase();

        var firstBad = null;
        if (!nameVal) { setErr('upiNameErr', str.errName || 'Required'); firstBad = firstBad || form.name; }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) { setErr('upiEmailErr', str.errEmail || 'Invalid email'); firstBad = firstBad || form.email; }
        if (!/^[6-9]\d{9}$/.test(mobRaw)) { setErr('upiMobileErr', str.errMobile || 'Invalid mobile'); firstBad = firstBad || form.mobile; }
        if (panVal && !/^[A-Z]{5}[0-9]{4}[A-Z]$/.test(panVal)) { setErr('upiPanErr', str.errPan || 'Invalid PAN'); firstBad = firstBad || form.pan; }
        if (!/^[A-Za-z0-9]{12,22}$/.test(utrVal)) { setErr('upiUtrErr', str.errUtr || 'Invalid UTR'); firstBad = firstBad || form.utr; }
        if (amount < 1) { if (formErr) formErr.textContent = str.errAmt || 'Invalid amount'; return; }

        if (firstBad) {
          firstBad.focus();
          return;
        }

        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.textContent = str.submitting || 'Submitting…';
        }

        var fd = new FormData(form);
        fd.set('amount', String(amount));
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

    // Smart mode: decode uploaded same-origin Trust QR image via offscreen canvas + jsQR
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
            decodedParams = parseUpiParams(result.data);
            decodeFailed = !decodedParams;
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
