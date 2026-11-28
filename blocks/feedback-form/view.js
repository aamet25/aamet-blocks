(function () {
  'use strict';
  function initFeedbackForm(root) {
    var CFG = window.AAMET_CFG || {};
    var UI = window.AAMET_UI || {};
    var esc = UI.esc || function (s) { return String(s || ''); };
    var ic = UI.ic || function () { return ''; };

    var form = root.querySelector('form.fm');
    if (!form) return;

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
      setValid(msg, msg.value.trim().length > 2);

      if (bad.length) {
        bad[0].focus();
        return;
      }

      var btn = form.querySelector('button[type="submit"]');
      if (btn) { btn.disabled = true; btn.textContent = 'Sending…'; }

      var fd = new FormData(form);
      fd.append('action', 'aamet_feedback');
      fd.append('kind', 'fb');
      fd.append('lang', CFG.lang || 'en');
      fd.append('aamet_nonce', CFG.fbNonce || '');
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
            + '<h4>Feedback Sent</h4>'
            + '<p>Thank you, ' + esc(name.value.trim()) + '. Your feedback has been recorded.</p>'
            + '</div>';
        } else {
          if (btn) { btn.disabled = false; btn.textContent = 'Send Feedback →'; }
          if (UI.toast) UI.toast(esc((res && res.data && res.data.message) || 'Submission failed. Please try again.'));
        }
      })
      .catch(function () {
        if (btn) { btn.disabled = false; btn.textContent = 'Send Feedback →'; }
        if (UI.toast) UI.toast('Network error. Please try again.');
      });
    });
  }

  function boot() {
    document.querySelectorAll('[data-aamet-form="feedback"]').forEach(initFeedbackForm);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
