(function () {
  'use strict';
  function initDonate(root) {
    function getUI() { return window.AAMET_UI || {}; }
    function esc(s) { var fn = getUI().esc; return fn ? fn(s) : String(s || ''); }
    function toast(msg) { var fn = getUI().toast; if (fn) fn(msg); }

    var s = {};
    var bank = {};
    try { s = JSON.parse(root.getAttribute('data-strings') || '{}'); } catch (e) {}
    try { bank = JSON.parse(root.getAttribute('data-bank') || '{}'); } catch (e) {}

    var activeBtn = root.querySelector('[data-amt][aria-pressed="true"]') || root.querySelector('[data-amt]:not([data-amt="other"])');
    var amount = activeBtn ? (parseInt(activeBtn.getAttribute('data-amt'), 10) || 1000) : 1000;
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

    function impactFor(amt) {
      var map = { 500: s.dnL500, 1000: s.dnL1000, 2500: s.dnL2500, 5000: s.dnL5000, 10000: s.dnL10000 };
      return map[amt] || s.dnLCustom || ('Your ' + fmt(amt) + ' gift supports free music education & inclusion at AAMET.');
    }

    function syncAmount() {
      if (impactEl) impactEl.textContent = impactFor(amount);
      if (submitBtn) submitBtn.textContent = (s.dnDonate || 'Donate {amt} securely').replace('{amt}', fmt(amount));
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
            ? (s.dnNoteBank || 'Transfer directly to the Trust bank account and share your UTR.')
            : (method === 'card'
              ? (s.dnNoteCard || 'Online payment gateway integration pending; please use UPI or Bank Transfer.')
              : (s.dnNoteUpi || 'Scan the official Trust QR code or use UPI after generating your reference.'));
        }
      });
    });

    document.querySelectorAll('[data-give]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var v = btn.getAttribute('data-give');
        var target = root.querySelector('[data-amt="' + v + '"]');
        if (target) {
          target.click();
        } else {
          amount = parseInt(v, 10) || amount;
          syncAmount();
        }
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        toast('<b>' + fmt(v) + '</b> ' + esc((s.dnGiveToast || '{amt} selected — complete the gift form').replace('{amt}', '')));
      });
    });

    document.querySelectorAll('[data-dn-focus]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        var h = root.querySelector('#dnCardH');
        if (h && h.focus) h.focus();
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
      var donorLabel = anon ? (s.dnAnonymous || 'Anonymous donor') : name.value.trim();
      var mLabel = method === 'bank' ? (s.dnBank || 'Bank transfer') : (method === 'card' ? (s.dnCard || 'Card / NB') : (s.dnUpi || 'UPI'));
      var vpa = bank.vpa && bank.vpa !== '[TBC]' ? bank.vpa : '';
      var upiHref = vpa ? ('upi://pay?pa=' + encodeURIComponent(vpa) + '&pn=' + encodeURIComponent(bank.payee || 'AAMET') + '&am=' + encodeURIComponent(String(amount)) + '&cu=INR') : '';

      var done = document.createElement('div');
      done.className = 'dn-done';
      done.innerHTML = '<h3>' + esc(s.dnDoneH || 'Complete your donation') + '</h3>'
        + '<p class="dn-sub">' + esc(s.dnDoneSub || '') + '</p>'
        + '<dl class="dn-sum">'
        + '<dt>' + esc(s.dnRef || 'Reference code') + '</dt><dd><b>' + esc(ref) + '</b></dd>'
        + '<dt>' + esc(s.dnAmount || 'Amount') + '</dt><dd><b>' + fmt(amount) + '</b></dd>'
        + '<dt>' + esc(s.dnMethod || 'Method') + '</dt><dd>' + esc(mLabel) + '</dd>'
        + '<dt>' + esc(s.dnDonor || 'Donor') + '</dt><dd>' + esc(donorLabel) + '</dd>'
        + '<dt>' + esc(s.dnBankName || 'Account name') + '</dt><dd>' + esc(bank.payee || '') + '</dd>'
        + '<dt>' + esc(s.dnBranch || 'Bank & branch') + '</dt><dd>' + esc(bank.bankAc || '') + '</dd>'
        + '<dt>' + esc(s.dnUpiId || 'UPI ID') + '</dt><dd>' + esc(bank.vpa || '[TBC]') + '</dd>'
        + '</dl>'
        + '<div class="dn-actions" style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.8rem">'
        + (upiHref ? '<a class="btn btn-gold btn-sm" href="' + esc(upiHref) + '">' + esc((s.dnUpiPay || 'Pay {amt} with UPI app').replace('{amt}', fmt(amount))) + '</a>' : '')
        + '<button type="button" class="btn btn-navy btn-sm" data-dn-copy>' + esc(s.dnCopy || 'Copy all details') + '</button>'
        + '<a class="btn btn-alt btn-sm" href="https://wa.me/917358697514?text=' + encodeURIComponent('AAMET Donation ' + ref + ' (' + fmt(amount) + ')') + '" target="_blank" rel="noopener">' + esc(s.dnWa || 'Confirm on WhatsApp') + '</a>'
        + '<button type="button" class="btn btn-alt btn-sm" data-dn-reset>' + esc(s.dnAgain || '← Make another donation') + '</button>'
        + '</div>';

      var bodyWrap = root.querySelector('#dnCardBody') || card;
      var origChildren = Array.prototype.slice.call(bodyWrap.children);
      origChildren.forEach(function (ch) { ch.style.display = 'none'; });
      bodyWrap.appendChild(done);

      done.querySelector('[data-dn-copy]').addEventListener('click', function () {
        var txt = [
          'Ref: ' + ref,
          'Amount: ' + fmt(amount),
          'Payee: ' + (bank.payee || ''),
          'Bank: ' + (bank.bankAc || ''),
          'UPI: ' + (bank.vpa || '[TBC]')
        ].join('\n');
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(txt).catch(function () {});
        }
        toast(esc(s.dnCopied || 'Details copied'));
      });

      done.querySelector('[data-dn-reset]').addEventListener('click', function () {
        done.remove();
        origChildren.forEach(function (ch) { ch.style.display = ''; });
      });
    });
  }

  function boot() {
    document.querySelectorAll('[data-aamet-donate]').forEach(initDonate);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
