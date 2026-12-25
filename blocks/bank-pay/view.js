(function () {
  'use strict';

  function fmtInr(n) {
    return '₹' + Number(n || 0).toLocaleString('en-IN');
  }

  function initBank(root) {
    var amount = Math.max(1, parseInt(root.getAttribute('data-initial-amt'), 10) || 1000);
    var postUrl = root.getAttribute('data-post-url') || '/wp-admin/admin-post.php';
    var copyAllText = root.getAttribute('data-copy-all') || '';
    var impacts = {};
    var str = {};
    try { impacts = JSON.parse(root.getAttribute('data-impacts') || '{}'); } catch (e) {}
    try { str = JSON.parse(root.getAttribute('data-strings') || '{}'); } catch (e) {}

    var otherWrap = root.querySelector('[data-bk-other-wrap]');
    var customIn = root.querySelector('[data-bk-custom]');
    var giftAmt = root.querySelector('[data-bk-gift-amt]');
    var impactEl = root.querySelector('[data-bk-impact]');
    var amtHidden = root.querySelector('[data-bk-amt-input]');
    var paidIn = root.querySelector('[data-bk-paid-input]');
    var mismatchEl = root.querySelector('[data-bk-mismatch]');
    var stickyAmt = root.querySelector('[data-bk-sticky-amt]');
    var stickyCopy = root.querySelector('[data-bk-sticky-copy]');
    var copyAllBtn = root.querySelector('[data-bk-copy-all]');
    var form = root.querySelector('[data-bk-form]');
    var submitBtn = root.querySelector('[data-bk-submit]');
    var formErr = root.querySelector('[data-bk-form-err]');
    var successBox = root.querySelector('[data-bk-success]');
    var successMsg = root.querySelector('[data-bk-success-msg]');
    var smtpNote = root.querySelector('[data-bk-smtp-note]');
    var panIn = root.querySelector('#bkPan');
    var utrIn = root.querySelector('#bkUtr');
    var paidTouched = false;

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

    function doCopy(text, okMsg) {
      if (!text) return;
      var done = function () { toast(okMsg); };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done).catch(done);
      } else {
        var ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        ta.remove();
        done();
      }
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
      if (giftAmt) giftAmt.textContent = '₹' + fmt;
      if (stickyAmt) stickyAmt.textContent = '₹' + fmt;
      if (amtHidden) amtHidden.value = String(amount);
      if (paidIn && !paidTouched) paidIn.value = String(amount);
      if (impactEl) impactEl.textContent = impacts[String(amount)] || impacts.custom || '';
      syncMismatch();
    }

    root.querySelectorAll('[data-bk-amt]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-bk-amt');
        root.querySelectorAll('[data-bk-amt]').forEach(function (b) {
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

    root.querySelectorAll('[data-bk-copy]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var txt = btn.getAttribute('data-bk-copy') || '';
        doCopy(txt, str.copied || 'Copied');
        btn.textContent = str.copied || 'Copied';
        setTimeout(function () { btn.textContent = str.copy || 'Copy'; }, 1800);
      });
    });

    if (copyAllBtn) {
      copyAllBtn.addEventListener('click', function () {
        doCopy(copyAllText, str.allCopied || 'All details copied');
      });
    }
    if (stickyCopy) {
      stickyCopy.addEventListener('click', function () {
        doCopy(copyAllText, str.allCopied || 'All details copied');
      });
    }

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
        setErr('bkNameErr', '');
        setErr('bkEmailErr', '');
        setErr('bkMobileErr', '');
        setErr('bkPanErr', '');
        setErr('bkPaidErr', '');
        setErr('bkUtrErr', '');

        var nameVal = (form.name.value || '').trim();
        var emailVal = (form.email.value || '').trim();
        var mobRaw = (form.mobile.value || '').replace(/\D+/g, '');
        if (mobRaw.length === 11 && mobRaw[0] === '0') mobRaw = mobRaw.slice(1);
        else if (mobRaw.length === 12 && mobRaw.indexOf('91') === 0) mobRaw = mobRaw.slice(2);
        var panVal = (form.pan.value || '').trim().toUpperCase();
        var paidVal = paidIn ? parseInt(paidIn.value, 10) : amount;
        var utrVal = (form.utr.value || '').trim().toUpperCase();

        var firstBad = null;
        if (!nameVal) { setErr('bkNameErr', str.errName || 'Required'); firstBad = firstBad || form.name; }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) { setErr('bkEmailErr', str.errEmail || 'Invalid email'); firstBad = firstBad || form.email; }
        if (!/^[6-9]\d{9}$/.test(mobRaw)) { setErr('bkMobileErr', str.errMobile || 'Invalid mobile'); firstBad = firstBad || form.mobile; }
        if (panVal && !/^[A-Z]{5}[0-9]{4}[A-Z]$/.test(panVal)) { setErr('bkPanErr', str.errPan || 'Invalid PAN'); firstBad = firstBad || form.pan; }
        if (isNaN(paidVal) || paidVal < 1) { setErr('bkPaidErr', str.errAmt || 'Invalid amount'); firstBad = firstBad || paidIn; }
        if (!/^[A-Za-z0-9]{8,35}$/.test(utrVal)) { setErr('bkUtrErr', str.errBankUtr || 'Enter a valid UTR / reference (8–35 alphanumeric characters).'); firstBad = firstBad || form.utr; }

        if (firstBad) {
          firstBad.focus();
          return;
        }

        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.textContent = str.submitting || 'Submitting…';
        }

        var fd = new FormData(form);
        fd.set('method', 'bank');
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
  }

  function boot() {
    document.querySelectorAll('[data-aamet-bank]').forEach(initBank);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
