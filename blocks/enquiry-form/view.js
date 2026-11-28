(function () {
  'use strict';
  function initEnquiryForm(root) {
    var CFG = window.AAMET_CFG || {};
    var UI = window.AAMET_UI || {};
    var esc = UI.esc || function (s) { return String(s || ''); };
    var ic = UI.ic || function () { return ''; };

    var form = root.querySelector('form.fm');
    if (!form) return;
    var kind = root.getAttribute('data-kind') || 'enq';

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var name = form.querySelector('[name="name"]');
      var contact = form.querySelector('[name="contact"]');
      var msg = form.querySelector('[name="message"]');
      var bad = [];

      function setValid(el, ok) {
        var g = el.closest('.fgrp');
        if (g) g.classList.toggle('bad', !ok);
        if (!ok) bad.push(el);
      }

      setValid(name, name.value.trim().length > 1);
      var cv = contact.value.trim();
      var validContact = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(cv) || /^[+\d][\d\s-]{7,}$/.test(cv);
      setValid(contact, validContact);
      if (kind !== 'enq') {
        setValid(msg, msg.value.trim().length > 2);
      }

      if (bad.length) {
        bad[0].focus();
        return;
      }

      var btn = form.querySelector('button[type="submit"]');
      if (btn) { btn.disabled = true; btn.textContent = 'Submitting…'; }

      var fd = new FormData(form);
      fd.append('action', 'aamet_enquiry');
      fd.append('kind', kind);
      fd.append('lang', CFG.lang || 'en');
      fd.append('aamet_nonce', CFG.enqNonce || '');
      fd.append('aamet_ts', CFG.formTs || '');
      fd.append('aamet_sig', CFG.formSig || '');

      fetch(CFG.adminPostUrl || '/wp-admin/admin-post.php', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res && res.success) {
          root.innerHTML = '<div class="success">' + ic('check')
            + '<h4>Enquiry Received</h4>'
            + '<p>Thank you, ' + esc(name.value.trim()) + '. Our Trust office will respond shortly.</p>'
            + '</div>';
        } else {
          if (btn) { btn.disabled = false; btn.textContent = 'Submit Enquiry →'; }
          if (UI.toast) UI.toast(esc((res && res.data && res.data.message) || 'Submission failed. Please try again.'));
        }
      })
      .catch(function () {
        if (btn) { btn.disabled = false; btn.textContent = 'Submit Enquiry →'; }
        if (UI.toast) UI.toast('Network error. Please try again.');
      });
    });
  }

  function boot() {
    document.querySelectorAll('[data-aamet-form="enquiry"]').forEach(initEnquiryForm);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
