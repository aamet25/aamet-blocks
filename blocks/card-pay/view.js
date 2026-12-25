(function () {
  'use strict';

  function fmtInr(n) {
    return '₹' + Number(n || 0).toLocaleString('en-IN');
  }

  function initCard(root) {
    var amount = Math.max(1, parseInt(root.getAttribute('data-initial-amt'), 10) || 1000);
    var postUrl = root.getAttribute('data-post-url') || '/wp-admin/admin-post.php';
    var impacts = {};
    var str = {};
    try { impacts = JSON.parse(root.getAttribute('data-impacts') || '{}'); } catch (e) {}
    try { str = JSON.parse(root.getAttribute('data-strings') || '{}'); } catch (e) {}

    var amtIn = root.querySelector('[data-cd-amt-input]');
    var giftAmt = root.querySelector('[data-cd-gift-amt]');
    var impactEl = root.querySelector('[data-cd-impact]');
    var stickyAmt = root.querySelector('[data-cd-sticky-amt]');
    var stickyGo = root.querySelector('[data-cd-sticky-go]');
    var form = root.querySelector('[data-cd-form]');
    var submitBtn = root.querySelector('[data-cd-submit]');
    var formErr = root.querySelector('[data-cd-form-err]');
    var successBox = root.querySelector('[data-cd-success]');
    var successMsg = root.querySelector('[data-cd-success-msg]');
    var smtpNote = root.querySelector('[data-cd-smtp-note]');
    var panIn = root.querySelector('#cdPan');

    function render() {
      var fmt = fmtInr(amount).replace('₹', '');
      if (giftAmt) giftAmt.textContent = '₹' + fmt;
      if (stickyAmt) stickyAmt.textContent = '₹' + fmt;
      if (amtIn && parseInt(amtIn.value, 10) !== amount) amtIn.value = String(amount);
      if (impactEl) impactEl.textContent = impacts[String(amount)] || impacts.custom || '';
    }

    root.querySelectorAll('[data-cd-amt]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-cd-amt');
        root.querySelectorAll('[data-cd-amt]').forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        if (val === 'other') {
          if (amtIn) {
            amtIn.focus();
            amtIn.select();
          }
        } else {
          amount = Math.max(1, parseInt(val, 10) || 1000);
          render();
        }
      });
    });

    if (amtIn) {
      amtIn.addEventListener('input', function () {
        var v = parseInt(amtIn.value, 10);
        if (!isNaN(v) && v >= 1) {
          amount = v;
          root.querySelectorAll('[data-cd-amt]').forEach(function (b) {
            var bv = b.getAttribute('data-cd-amt');
            b.setAttribute('aria-pressed', bv === String(v) ? 'true' : 'false');
          });
          render();
        }
      });
    }

    if (stickyGo) {
      stickyGo.addEventListener('click', function (e) {
        var card = root.querySelector('#cdRequestCard');
        if (card) {
          e.preventDefault();
          card.scrollIntoView({ behavior: 'smooth', block: 'start' });
          var nameIn = root.querySelector('#cdName');
          if (nameIn) setTimeout(function () { nameIn.focus(); }, 300);
        }
      });
    }

    if (panIn) panIn.addEventListener('input', function () { panIn.value = panIn.value.toUpperCase(); });

    function setErr(id, msg) {
      var el = root.querySelector('#' + id);
      if (el) el.textContent = msg || '';
    }

    if (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (formErr) formErr.textContent = '';
        setErr('cdAmtErr', '');
        setErr('cdNameErr', '');
        setErr('cdEmailErr', '');
        setErr('cdMobileErr', '');
        setErr('cdPanErr', '');

        var amtVal = amtIn ? parseInt(amtIn.value, 10) : amount;
        var nameVal = (form.name.value || '').trim();
        var emailVal = (form.email.value || '').trim();
        var mobRaw = (form.mobile.value || '').replace(/\D+/g, '');
        if (mobRaw.length === 11 && mobRaw[0] === '0') mobRaw = mobRaw.slice(1);
        else if (mobRaw.length === 12 && mobRaw.indexOf('91') === 0) mobRaw = mobRaw.slice(2);
        var panVal = (form.pan.value || '').trim().toUpperCase();

        var firstBad = null;
        if (isNaN(amtVal) || amtVal < 1) { setErr('cdAmtErr', str.errAmt || 'Invalid amount'); firstBad = firstBad || amtIn; }
        if (!nameVal) { setErr('cdNameErr', str.errName || 'Required'); firstBad = firstBad || form.name; }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) { setErr('cdEmailErr', str.errEmail || 'Invalid email'); firstBad = firstBad || form.email; }
        if (!/^[6-9]\d{9}$/.test(mobRaw)) { setErr('cdMobileErr', str.errMobile || 'Invalid mobile'); firstBad = firstBad || form.mobile; }
        if (panVal && !/^[A-Z]{5}[0-9]{4}[A-Z]$/.test(panVal)) { setErr('cdPanErr', str.errPan || 'Invalid PAN'); firstBad = firstBad || form.pan; }

        if (firstBad) {
          firstBad.focus();
          return;
        }

        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.textContent = str.submitting || 'Submitting…';
        }

        var fd = new FormData(form);
        fd.set('method', 'card');
        fd.set('selected_amount', String(amtVal));
        fd.set('mobile', mobRaw);
        fd.set('pan', panVal);
        fd.set('aamet_ajax', '1');

        fetch(postUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, json: j }; }); })
          .then(function (res) {
            if (!res.ok || !res.json || !res.json.success) {
              var msg = (res.json && res.json.data && res.json.data.message) ? res.json.data.message : 'Submission failed.';
              if (formErr) formErr.textContent = msg;
              if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = str.reqBtn || 'Request payment link';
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
              submitBtn.textContent = str.reqBtn || 'Request payment link';
            }
          });
      });
    }

    render();
  }

  function boot() {
    document.querySelectorAll('[data-aamet-card]').forEach(initCard);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
