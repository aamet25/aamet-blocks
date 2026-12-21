(function () {
  'use strict';
  function initDonate(root) {
    function getUI() { return window.AAMET_UI || {}; }
    function esc(s) { var fn = getUI().esc; return fn ? fn(s) : String(s || ''); }
    function toast(msg) { var fn = getUI().toast; if (fn) fn(msg); }

    var s = {};
    var bank = {};
    var methodUrls = { upi: '/donate/upi/', bank: '/donate/bank-transfer/', card: '/donate/card/' };
    try { s = JSON.parse(root.getAttribute('data-strings') || '{}'); } catch (e) {}
    try { bank = JSON.parse(root.getAttribute('data-bank') || '{}'); } catch (e) {}
    try {
      var mu = JSON.parse(root.getAttribute('data-method-urls') || '{}');
      if (mu && typeof mu === 'object') {
        if (mu.upi) methodUrls.upi = mu.upi;
        if (mu.bank) methodUrls.bank = mu.bank;
        if (mu.card) methodUrls.card = mu.card;
      }
    } catch (e) {}

    function methodHref(m) {
      var base = methodUrls[m] || methodUrls.upi || '/donate/upi/';
      var amt = parseInt(amount, 10);
      if (!isNaN(amt) && amt >= 1) {
        return base + (base.indexOf('?') > -1 ? '&' : '?') + 'amount=' + encodeURIComponent(String(amt));
      }
      return base;
    }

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
        method = btn.getAttribute('data-pay') || 'upi';
        root.querySelectorAll('[data-pay]').forEach(function (b) {
          b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        window.location.href = methodHref(method);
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
      window.location.href = methodHref(method);
    });
  }

  function boot() {
    document.querySelectorAll('[data-aamet-donate]').forEach(initDonate);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
