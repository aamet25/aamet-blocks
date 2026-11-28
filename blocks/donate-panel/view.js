(function () {
  'use strict';
  function initDonate(root) {
    var UI = window.AAMET_UI || {};
    var esc = UI.esc || function (s) { return String(s || ''); };
    var toast = UI.toast || function () {};

    var amount = 1000;
    var method = 'upi';
    var card = root.querySelector('#dnCard');
    var form = root.querySelector('#dnForm');
    if (!form || !card) return;

    var otherWrap = root.querySelector('#dnOtherWrap');
    var customAmt = root.querySelector('#dnCustomAmt');
    var impactEl = root.querySelector('#dnImpact');
    var submitBtn = root.querySelector('#dnSubmitBtn');
    var payNote = root.querySelector('#dnPayNote');
    var bankBox = root.querySelector('#dnBankBox');
    var panEl = root.querySelector('#dnPan');

    function fmt(n) { return '₹' + Number(n || 0).toLocaleString('en-IN'); }

    function syncAmount() {
      if (impactEl) impactEl.textContent = 'Your ' + fmt(amount) + ' gift supports free music education & inclusion at AAMET.';
      if (submitBtn) submitBtn.textContent = 'Proceed to Give ' + fmt(amount) + ' →';
    }

    root.querySelectorAll('[data-amt]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var val = btn.getAttribute('data-amt');
        root.querySelectorAll('[data-amt]').forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        if (val === 'other') {
          if (otherWrap) otherWrap.classList.add('on');
          amount = Math.max(100, parseInt(customAmt && customAmt.value, 10) || 100);
          if (customAmt) customAmt.focus();
        } else {
          if (otherWrap) otherWrap.classList.remove('on');
          amount = parseInt(val, 10) || 1000;
        }
        syncAmount();
      });
    });

    if (customAmt) {
      customAmt.addEventListener('input', function () {
        amount = Math.max(100, parseInt(customAmt.value, 10) || 100);
        syncAmount();
      });
    }

    root.querySelectorAll('[data-pay]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        method = btn.getAttribute('data-pay');
        root.querySelectorAll('[data-pay]').forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        if (bankBox) bankBox.classList.toggle('on', method === 'bank' || method === 'upi');
        if (payNote) {
          payNote.textContent = method === 'bank'
            ? 'Transfer directly to the Trust bank account and share your UTR.'
            : (method === 'card'
              ? 'Online payment gateway integration pending; please use UPI or Bank Transfer.'
              : 'Scan the official Trust QR code or use UPI after generating your reference.');
        }
      });
    });

    root.querySelectorAll('[data-give]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var v = btn.getAttribute('data-give');
        var target = root.querySelector('[data-amt="' + v + '"]');
        if (target) target.click();
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        toast('Selected ' + fmt(v) + ' contribution.');
      });
    });

    if (panEl) {
      panEl.addEventListener('input', function () {
        panEl.value = panEl.value.toUpperCase();
      });
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var name = root.querySelector('#dnName');
      var email = root.querySelector('#dnEmail');
      var mobile = root.querySelector('#dnMobile');
      var bad = [];

      function check(el, ok) {
        var f = el.closest('.dn-field');
        if (f) f.classList.toggle('bad', !ok);
        if (!ok) bad.push(el);
      }

      check(name, name.value.trim().length > 1);
      check(email, /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim()));
      check(mobile, /^[6-9]\d{9}$/.test(mobile.value.trim()));
      if (panEl && panEl.value.trim()) {
        check(panEl, /^[A-Z]{5}[0-9]{4}[A-Z]$/.test(panEl.value.trim()));
      }

      if (bad.length) {
        bad[0].focus();
        return;
      }

      var now = new Date();
      var ref = 'AAMET-' + now.toISOString().slice(0, 10).replace(/-/g, '') + '-' + Math.floor(1000 + Math.random() * 9000);
      var anon = root.querySelector('#dnAnon') && root.querySelector('#dnAnon').checked;
      var donorLabel = anon ? 'Anonymous donor' : name.value.trim();

      var done = document.createElement('div');
      done.className = 'dn-done';
      done.innerHTML = '<h3>Reference Generated</h3>'
        + '<dl class="dn-sum">'
        + '<dt>Reference</dt><dd>' + esc(ref) + '</dd>'
        + '<dt>Amount</dt><dd>' + esc(fmt(amount)) + '</dd>'
        + '<dt>Method</dt><dd>' + esc(method.toUpperCase()) + '</dd>'
        + '<dt>Donor</dt><dd>' + esc(donorLabel) + '</dd>'
        + '</dl>'
        + '<p style="font-size:.78rem;color:var(--text-muted)">Complete your transfer using the QR / bank details and share reference <b>' + esc(ref) + '</b> with the Trust office.</p>'
        + '<button type="button" class="btn btn-navy" data-dn-reset style="margin-top:.8rem;width:100%;justify-content:center">← Make another donation</button>';

      form.style.display = 'none';
      card.appendChild(done);
      done.querySelector('[data-dn-reset]').addEventListener('click', function () {
        done.remove();
        form.style.display = '';
      });
    });
  }

  function boot() {
    document.querySelectorAll('[data-aamet-donate]').forEach(initDonate);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
