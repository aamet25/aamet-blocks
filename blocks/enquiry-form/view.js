(function () {
  'use strict';

  var GEO = {
    "Puducherry": {
      "Puducherry region": {
        cities: ["Puducherry","Oulgaret (Uzhavarkarai)","Lawspet","Muthialpet","Mudaliarpet","Ariyankuppam","Villianur","Bahour","Mannadipet","Nettapakkam","Kalapet","Reddiarpalayam","Thavalakuppam"],
        constituencies: ["Mannadipet","Thirubuvanai","Ossudu","Mangalam","Villianur","Ozhukarai","Kadirkamam","Indira Nagar","Thattanchavady","Kamaraj Nagar","Lawspet","Kalapet","Muthialpet","Raj Bhavan","Oupalam","Orleampeth","Nellithope","Mudaliarpet","Ariyankuppam","Manavely","Embalam","Nettapakkam","Bahour"]
      },
      "Karaikal": {
        cities: ["Karaikal","Thirunallar","Neravy","Kottucherry","Nedungadu","Thirumalairayanpattinam"],
        constituencies: ["Nedungadu","Thirunallar","Karaikal North","Karaikal South","Neravy T.R. Pattinam"]
      },
      "Mahe": {
        cities: ["Mahe","Palloor","Pandakkal","Chalakkara"],
        constituencies: ["Mahe"]
      },
      "Yanam": {
        cities: ["Yanam","Farampeta","Mettakur","Kanakalapeta"],
        constituencies: ["Yanam"]
      }
    },
    "Tamil Nadu": {
      "Ariyalur":{cities:["Ariyalur","Jayankondam","Sendurai","Andimadam"],constituencies:[]},
      "Chengalpattu":{cities:["Chengalpattu","Tambaram","Pallavaram","Mahabalipuram","Madurantakam","Guduvancheri"],constituencies:[]},
      "Chennai":{cities:["Chennai","Adyar","Anna Nagar","Mylapore","T. Nagar","Velachery","Guindy","Perambur","Ambattur"],constituencies:[]},
      "Coimbatore":{cities:["Coimbatore","Pollachi","Mettupalayam","Valparai","Sulur"],constituencies:[]},
      "Cuddalore":{cities:["Cuddalore","Chidambaram","Neyveli","Panruti","Vriddhachalam","Kurinjipadi"],constituencies:[]},
      "Dharmapuri":{cities:["Dharmapuri","Harur","Palacode","Pennagaram"],constituencies:[]},
      "Dindigul":{cities:["Dindigul","Palani","Kodaikanal","Oddanchatram","Batlagundu"],constituencies:[]},
      "Erode":{cities:["Erode","Gobichettipalayam","Sathyamangalam","Bhavani","Perundurai"],constituencies:[]},
      "Kallakurichi":{cities:["Kallakurichi","Tirukoilur","Ulundurpet","Sankarapuram","Chinnasalem"],constituencies:[]},
      "Kancheepuram":{cities:["Kancheepuram","Sriperumbudur","Walajabad","Uthiramerur"],constituencies:[]},
      "Kanniyakumari":{cities:["Nagercoil","Marthandam","Colachel","Padmanabhapuram","Kanyakumari"],constituencies:[]},
      "Karur":{cities:["Karur","Kulithalai","Aravakurichi","Krishnarayapuram"],constituencies:[]},
      "Krishnagiri":{cities:["Krishnagiri","Hosur","Denkanikottai","Pochampalli","Uthangarai"],constituencies:[]},
      "Madurai":{cities:["Madurai","Melur","Thirumangalam","Usilampatti","Vadipatti"],constituencies:[]},
      "Mayiladuthurai":{cities:["Mayiladuthurai","Sirkazhi","Kuthalam","Tharangambadi"],constituencies:[]},
      "Nagapattinam":{cities:["Nagapattinam","Vedaranyam","Kilvelur","Thirukkuvalai"],constituencies:[]},
      "Namakkal":{cities:["Namakkal","Rasipuram","Tiruchengode","Paramathi Velur"],constituencies:[]},
      "Nilgiris":{cities:["Udhagamandalam (Ooty)","Coonoor","Gudalur","Kotagiri"],constituencies:[]},
      "Perambalur":{cities:["Perambalur","Kunnam","Veppanthattai","Alathur"],constituencies:[]},
      "Pudukkottai":{cities:["Pudukkottai","Aranthangi","Alangudi","Iluppur","Ponnamaravathi"],constituencies:[]},
      "Ramanathapuram":{cities:["Ramanathapuram","Rameswaram","Paramakudi","Mudukulathur","Kamuthi"],constituencies:[]},
      "Ranipet":{cities:["Ranipet","Arcot","Walajapet","Arakkonam","Sholinghur"],constituencies:[]},
      "Salem":{cities:["Salem","Mettur","Attur","Omalur","Sankari","Edappadi"],constituencies:[]},
      "Sivaganga":{cities:["Sivaganga","Karaikudi","Devakottai","Manamadurai","Tiruppuvanam"],constituencies:[]},
      "Tenkasi":{cities:["Tenkasi","Sankarankovil","Shenkottai","Kadayanallur","Alangulam"],constituencies:[]},
      "Thanjavur":{cities:["Thanjavur","Kumbakonam","Pattukkottai","Papanasam","Orathanadu"],constituencies:[]},
      "Theni":{cities:["Theni","Periyakulam","Bodinayakanur","Cumbum","Uthamapalayam"],constituencies:[]},
      "Thoothukudi":{cities:["Thoothukudi","Kovilpatti","Tiruchendur","Srivaikuntam","Sattankulam"],constituencies:[]},
      "Tiruchirappalli":{cities:["Tiruchirappalli","Srirangam","Lalgudi","Manapparai","Musiri","Thuraiyur"],constituencies:[]},
      "Tirunelveli":{cities:["Tirunelveli","Ambasamudram","Cheranmahadevi","Nanguneri","Valliyoor"],constituencies:[]},
      "Tirupathur":{cities:["Tirupathur","Ambur","Vaniyambadi","Natrampalli"],constituencies:[]},
      "Tiruppur":{cities:["Tiruppur","Avinashi","Udumalaipettai","Dharapuram","Palladam","Kangeyam"],constituencies:[]},
      "Tiruvallur":{cities:["Tiruvallur","Avadi","Poonamallee","Ponneri","Gummidipoondi","Tiruttani"],constituencies:[]},
      "Tiruvannamalai":{cities:["Tiruvannamalai","Arni","Cheyyar","Polur","Vandavasi"],constituencies:[]},
      "Tiruvarur":{cities:["Tiruvarur","Mannargudi","Thiruthuraipoondi","Nannilam","Needamangalam"],constituencies:[]},
      "Vellore":{cities:["Vellore","Katpadi","Gudiyatham","Pernambut","Anaicut"],constituencies:[]},
      "Viluppuram":{cities:["Viluppuram","Tindivanam","Gingee","Vikravandi","Vanur"],constituencies:[]},
      "Virudhunagar":{cities:["Virudhunagar","Sivakasi","Rajapalayam","Srivilliputhur","Aruppukottai","Sattur"],constituencies:[]}
    }
  };

  function validIndianPhone(v) {
    var d = String(v || '').replace(/\D+/g, '');
    if (d.length === 11 && d.indexOf('0') === 0) d = d.slice(1);
    else if (d.length === 12 && d.indexOf('91') === 0) d = d.slice(2);
    return /^[6-9]\d{9}$/.test(d);
  }

  function validContact(v) {
    v = String(v || '').trim();
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || /^[+\d][\d\s-]{7,}$/.test(v);
  }

  function fillDatalist(dl, arr, esc) {
    if (!dl) return;
    dl.innerHTML = (arr || []).map(function (v) {
      return '<option value="' + esc(v) + '">';
    }).join('');
  }

  function initEnquiryForm(root) {
    var CFG = window.AAMET_CFG || {};
    var i18n = {};
    var courses = [];
    try { i18n = JSON.parse(root.getAttribute('data-i18n') || '{}'); } catch (e) {}
    try { courses = JSON.parse(root.getAttribute('data-courses') || '[]'); } catch (e) {}
    var kind = root.getAttribute('data-kind') || 'enq';
    var initialHtml = root.innerHTML;

    function getUI() {
      var UI = window.AAMET_UI || {};
      var esc = UI.esc || function (s) {
        return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
      };
      var ic = UI.ic || function (name) {
        return '<svg class="ic" aria-hidden="true"><use href="#i-' + esc(name) + '"/></svg>';
      };
      return { UI: UI, esc: esc, ic: ic };
    }

    function enqCascade(form, changed) {
      if (!form || form.getAttribute('data-form') !== 'enq') return;
      var stEl = form.elements.state;
      var cityEl = form.elements.city;
      var constEl = form.elements.constituency;
      if (!stEl || !cityEl || !constEl) return;

      var esc = getUI().esc;
      var fid = form.id || 'enqForm';
      var cityDl = document.getElementById(fid + '-city-list');
      var constDl = document.getElementById(fid + '-const-list');
      var st = stEl.value;
      var geo = GEO[st] || null;
      var regMap = geo ? (geo.regions || geo) : null;
      var dedup = function (arr) {
        var seen = {}, out = [];
        (arr || []).forEach(function (v) {
          if (v && !seen[v]) { seen[v] = 1; out.push(v); }
        });
        return out;
      };

      if (changed === 'state') {
        cityEl.value = '';
        constEl.value = '';
        fillDatalist(constDl, [], esc);
        if (!st) {
          fillDatalist(cityDl, [], esc);
          cityEl.placeholder = i18n.phCitySel || 'Select state first';
          constEl.placeholder = i18n.phConstSel || 'Select city first';
        } else if (regMap) {
          var allCities = [];
          Object.keys(regMap).forEach(function (rk) {
            allCities = allCities.concat(regMap[rk].cities || []);
          });
          fillDatalist(cityDl, dedup(allCities).sort(), esc);
          cityEl.placeholder = i18n.phTypeCity || 'Type your city / town';
          constEl.placeholder = i18n.phConstSel || 'Select city first';
        } else {
          fillDatalist(cityDl, [], esc);
          cityEl.placeholder = i18n.phTypeCity || 'Type your city / town';
          constEl.placeholder = i18n.phTypeConst || 'Type your constituency';
        }
        return;
      }

      if (changed === 'city') {
        var cVal = cityEl.value.trim();
        var cLow = cVal.toLowerCase();
        if (!cVal) {
          fillDatalist(constDl, [], esc);
          constEl.placeholder = (st && !regMap) ? (i18n.phTypeConst || 'Type your constituency') : (i18n.phConstSel || 'Select city first');
          return;
        }
        if (!regMap) {
          fillDatalist(constDl, [], esc);
          constEl.placeholder = i18n.phTypeConst || 'Type your constituency';
          return;
        }
        var matchedConst = [], allConst = [];
        Object.keys(regMap).forEach(function (rk) {
          var ro = regMap[rk], cs = ro.constituencies || [];
          allConst = allConst.concat(cs);
          if ((ro.cities || []).some(function (ct) { return ct.toLowerCase() === cLow; })) {
            matchedConst = matchedConst.concat(cs);
          }
        });
        var pool = dedup(matchedConst.length ? matchedConst : allConst);
        var hits = pool.filter(function (c) { return c.toLowerCase().indexOf(cLow) > -1; });
        fillDatalist(constDl, hits.length ? hits : pool, esc);
        constEl.placeholder = i18n.phTypeConst || 'Type your constituency';
      }
    }

    function applyCoursePrefill(form, showToast) {
      var sel = form.elements.course;
      if (!sel) return;
      var q = '';
      try { q = (new URLSearchParams(window.location.search).get('course') || '').trim(); } catch (e) {}
      if (!q) q = (root.getAttribute('data-preselect') || '').trim();
      if (!q) return;

      var qLow = q.toLowerCase();
      var matchedVal = '';
      for (var i = 0; i < courses.length; i++) {
        if ((courses[i].id && courses[i].id.toLowerCase() === qLow) || (courses[i].en && courses[i].en.toLowerCase() === qLow)) {
          matchedVal = courses[i].en;
          break;
        }
      }
      if (!matchedVal) {
        Array.prototype.slice.call(sel.options).forEach(function (opt) {
          if (opt.value.toLowerCase() === qLow || (opt.getAttribute('data-slug') || '').toLowerCase() === qLow) {
            matchedVal = opt.value;
          }
        });
      }
      if (matchedVal) {
        sel.value = matchedVal;
        if (showToast) {
          var helpers = getUI();
          if (helpers.UI.toast) {
            helpers.UI.toast('<b>' + helpers.esc(matchedVal) + '</b> — ' + helpers.esc(i18n.courseSelected || 'selected — complete the enquiry form'));
          }
        }
      }
    }

    function wireForm(isReset) {
      var form = root.querySelector('form.fm');
      if (!form) return;

      applyCoursePrefill(form, !isReset);

      form.addEventListener('change', function (e) {
        if (e.target && e.target.name === 'state') {
          enqCascade(form, 'state');
        } else if (e.target && e.target.name === 'city') {
          enqCascade(form, 'city');
        }
      });

      form.addEventListener('input', function (e) {
        if (e.target && e.target.name === 'city') {
          enqCascade(form, 'city');
        }
      });

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var helpers = getUI();
        var esc = helpers.esc;
        var ic = helpers.ic;
        var UI = helpers.UI;

        var ok = true;
        var firstBad = null;
        var todayISO = new Date().toISOString().slice(0, 10);

        form.querySelectorAll('input,textarea,select').forEach(function (el) {
          if (el.name === 'aamet_hp') return;
          var wrap = el.closest('div');
          var req = el.hasAttribute('required');
          var v = el.value.trim();
          var bad = false;
          if (req && !v) bad = true;
          if (kind === 'enq') {
            if (el.name === 'phone' && v && !validIndianPhone(v)) bad = true;
            if (el.name === 'email' && v && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) bad = true;
            if (el.name === 'dob' && v && (v > todayISO || v < '1900-01-01')) bad = true;
          } else if (el.name === 'contact' && v && !validContact(v)) {
            bad = true;
          }
          if (bad) el.setAttribute('aria-invalid', 'true');
          else el.removeAttribute('aria-invalid');
          if (wrap) {
            wrap.classList.toggle('bad', bad);
            if (bad) {
              ok = false;
              if (!firstBad) firstBad = el;
            }
          }
        });

        if (!ok) {
          if (firstBad && firstBad.focus) firstBad.focus();
          if (UI.toast) UI.toast('<b>' + esc(i18n.checkForm || 'Please check the form.') + '</b>');
          return;
        }

        var btn = form.querySelector('button[type="submit"]');
        var origBtnHtml = btn ? btn.innerHTML : '';
        if (btn) {
          btn.disabled = true;
          btn.textContent = 'Submitting…';
        }

        var g = function (n) { return form.elements[n] ? form.elements[n].value.trim() : ''; };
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
            var nameVal = g('name');
            var courseVal = g('course');
            var subj = 'Admission Enquiry — ' + nameVal + (courseVal ? ' (' + courseVal + ')' : '');
            var summaryPairs = [
              [i18n.courseInterest || 'Course of interest', courseVal],
              [i18n.name || 'Name', nameVal],
              [i18n.gender || 'Gender', g('gender')],
              [i18n.dob || 'Date of birth', g('dob')],
              [i18n.state || 'State / UT', g('state')],
              [i18n.city || 'City / Town', g('city')],
              [i18n.phoneLabel || 'Phone number', g('phone') || g('contact')],
              [i18n.email || 'Email', g('email')],
              [i18n.message || 'Your message', g('message')]
            ].filter(function (p) { return p[1] !== ''; });
            var bodyTxt = summaryPairs.map(function (p) { return p[0] + ': ' + p[1]; }).join('\n');
            var mailtoHref = 'mailto:aamet2025@gmail.com?subject=' + encodeURIComponent(subj) + '&body=' + encodeURIComponent(bodyTxt);
            var waHref = 'https://wa.me/917358697514?text=' + encodeURIComponent(subj + '\n' + bodyTxt);
            var shareRow = '<div style="display:flex;gap:.5rem;justify-content:center;flex-wrap:wrap;margin-bottom:.7rem">'
              + '<a class="btn btn-navy btn-sm" href="' + esc(mailtoHref) + '">' + ic('mail') + ' ' + esc(i18n.email || 'Email') + '</a>'
              + '<a class="btn btn-sm" style="background:#25D366;color:#fff" href="' + esc(waHref) + '" target="_blank" rel="noopener">' + ic('whatsapp') + ' WhatsApp</a>'
              + '</div>';

            root.innerHTML = '<div class="success">' + ic('check')
              + '<h4>' + esc(i18n.successT || 'Thank you — received.') + '</h4>'
              + '<p>' + esc(i18n.successP || 'Your enquiry has been recorded by the Trust office.') + '</p>'
              + shareRow
              + '<button type="button" class="btn btn-navy btn-sm" data-aamet-again>' + esc(i18n.another || 'Submit another') + '</button>'
              + '</div>';

            var againBtn = root.querySelector('[data-aamet-again]');
            if (againBtn) {
              againBtn.addEventListener('click', function () {
                root.innerHTML = initialHtml;
                wireForm(true);
                var firstInput = root.querySelector('[name="name"]');
                if (firstInput) firstInput.focus();
              });
            }
            if (UI.toast) UI.toast('<b>' + esc(i18n.successT || 'Thank you — received.') + '</b>');
          } else {
            if (btn) { btn.disabled = false; btn.innerHTML = origBtnHtml; }
            if (UI.toast) UI.toast(esc((res && res.data && res.data.message) || 'Submission failed. Please try again.'));
          }
        })
        .catch(function () {
          if (btn) { btn.disabled = false; btn.innerHTML = origBtnHtml; }
          if (UI.toast) UI.toast('Network error. Please try again.');
        });
      });
    }

    wireForm(false);
  }

  function boot() {
    document.querySelectorAll('[data-aamet-form="enquiry"]').forEach(initEnquiryForm);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
