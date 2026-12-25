(function () {
  'use strict';

  function initFood(root) {
    var form = root.querySelector('[data-fp-form]');
    var submitBtn = root.querySelector('[data-fp-submit]');
    var formErr = root.querySelector('[data-fp-form-err]');
    var successBox = root.querySelector('[data-fp-success]');
    var successMsg = root.querySelector('[data-fp-success-msg]');
    var postUrl = root.getAttribute('data-post-url') || '/wp-admin/admin-post.php';
    var str = {};
    try { str = JSON.parse(root.getAttribute('data-strings') || '{}'); } catch (e) {}

    // "Give this" food impact buttons scroll to pledge card & preselect item
    document.querySelectorAll('[data-fp-give]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var key = btn.getAttribute('data-fp-give');
        var cb = root.querySelector('[data-fp-item="' + key + '"]');
        if (cb) cb.checked = true;
        root.scrollIntoView({ behavior: 'smooth', block: 'start' });
        var nameIn = root.querySelector('#fpName');
        if (nameIn) setTimeout(function () { nameIn.focus(); }, 300);
      });
    });

    function setErr(id, msg) {
      var el = root.querySelector('#' + id);
      if (el) el.textContent = msg || '';
    }

    if (!form) return;
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (formErr) formErr.textContent = '';
      setErr('fpItemsErr', '');
      setErr('fpNameErr', '');
      setErr('fpPhoneErr', '');

      var checked = form.querySelectorAll('input[name="items[]"]:checked');
      var nameVal = (form.name.value || '').trim();
      var phRaw = (form.phone.value || '').replace(/\D+/g, '');
      if (phRaw.length === 11 && phRaw[0] === '0') phRaw = phRaw.slice(1);
      else if (phRaw.length === 12 && phRaw.indexOf('91') === 0) phRaw = phRaw.slice(2);

      var firstBad = null;
      if (!checked.length) {
        setErr('fpItemsErr', str.errItems || 'Select at least one item.');
        firstBad = firstBad || form.querySelector('input[name="items[]"]');
      }
      if (!nameVal) {
        setErr('fpNameErr', str.errName || 'Required.');
        firstBad = firstBad || form.name;
      }
      if (!/^[6-9]\d{9}$/.test(phRaw)) {
        setErr('fpPhoneErr', str.errPhone || 'Invalid phone number.');
        firstBad = firstBad || form.phone;
      }
      if (firstBad) {
        firstBad.focus();
        return;
      }

      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = str.submitting || 'Sending…';
      }

      var fd = new FormData(form);
      fd.set('phone', phRaw);
      fd.set('aamet_ajax', '1');

      fetch(postUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, json: j }; }); })
        .then(function (res) {
          if (!res.ok || !res.json || !res.json.success) {
            var msg = (res.json && res.json.data && res.json.data.message) ? res.json.data.message : 'Submission failed.';
            if (formErr) formErr.textContent = msg;
            if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.textContent = str.submitBtn || 'Send pledge';
            }
            return;
          }
          form.hidden = true;
          if (successBox) successBox.hidden = false;
          if (successMsg && res.json.data && res.json.data.message) {
            successMsg.textContent = res.json.data.message;
          }
        })
        .catch(function () {
          if (formErr) formErr.textContent = 'Network error. Please try again.';
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = str.submitBtn || 'Send pledge';
          }
        });
    });
  }

  function boot() {
    document.querySelectorAll('[data-aamet-food-pledge]').forEach(initFood);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
