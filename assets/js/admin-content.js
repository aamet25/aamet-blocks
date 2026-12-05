(function () {
    'use strict';

    function activateTab(tabKey) {
        var tabs = document.querySelectorAll('.aamet-tabs .nav-tab');
        var panels = document.querySelectorAll('.aamet-tab-panel');
        var hiddenTab = document.getElementById('aametActiveTab');

        tabs.forEach(function (t) {
            var active = t.getAttribute('data-tab') === tabKey;
            t.classList.toggle('nav-tab-active', active);
            t.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach(function (p) {
            p.classList.toggle('is-active', p.getAttribute('data-panel') === tabKey);
        });
        if (hiddenTab) {
            hiddenTab.value = tabKey;
        }
        if (window.history && window.history.replaceState) {
            try {
                var url = new URL(window.location.href);
                url.searchParams.set('tab', tabKey);
                window.history.replaceState(null, '', url.toString());
            } catch (e) {}
        }
    }

    document.addEventListener('click', function (e) {
        var tabBtn = e.target.closest ? e.target.closest('.aamet-tabs .nav-tab') : null;
        if (tabBtn) {
            e.preventDefault();
            activateTab(tabBtn.getAttribute('data-tab'));
            return;
        }

        var pickBtn = e.target.closest ? e.target.closest('.aamet-media-pick') : null;
        if (pickBtn && typeof wp !== 'undefined' && wp.media) {
            e.preventDefault();
            var box = pickBtn.closest('.aamet-media-box');
            var input = box.querySelector('.aamet-media-id');
            var preview = box.querySelector('.aamet-media-preview');

            var frame = wp.media({
                title: 'Choose Image',
                button: { text: 'Use this image' },
                multiple: false,
                library: { type: 'image' }
            });

            frame.on('select', function () {
                var attachment = frame.state().get('selection').first().toJSON();
                input.value = attachment.id;
                var thumbUrl = (attachment.sizes && attachment.sizes.thumbnail)
                    ? attachment.sizes.thumbnail.url
                    : attachment.url;
                preview.innerHTML = '<img src="' + thumbUrl + '" alt="">';
            });

            frame.open();
            return;
        }

        var clearBtn = e.target.closest ? e.target.closest('.aamet-media-clear') : null;
        if (clearBtn) {
            e.preventDefault();
            var cbox = clearBtn.closest('.aamet-media-box');
            var cinput = cbox.querySelector('.aamet-media-id');
            var cpreview = cbox.querySelector('.aamet-media-preview');
            var defUrl = clearBtn.getAttribute('data-default-url') || '';

            cinput.value = '';
            if (defUrl) {
                cpreview.innerHTML = '<img src="' + defUrl + '" alt="">';
            } else {
                cpreview.innerHTML = '<span class="aamet-no-img">Default</span>';
            }
            return;
        }

        var resetContainer = null;
        var resetBtn = e.target.closest ? (e.target.closest('.aamet-pc-group-reset') || e.target.closest('.aamet-pc-reset')) : null;
        if (resetBtn) {
            e.preventDefault();
            resetContainer = resetBtn.closest('.aamet-ts-group') || resetBtn.closest('.aamet-pc-card');
            var card = resetBtn.closest('.aamet-pc-card');
            if (!resetContainer) {
                return;
            }
            resetContainer.querySelectorAll('.aamet-pc-range').forEach(function (rng) {
                var defVal = rng.getAttribute('data-default') || '100';
                var unit = rng.getAttribute('data-unit');
                if (unit === null) unit = '%';
                rng.value = defVal;
                var out = rng.parentElement ? rng.parentElement.querySelector('.aamet-pc-out') : null;
                if (out) {
                    out.textContent = defVal + unit;
                }
            });
            resetContainer.querySelectorAll('.aamet-pc-color').forEach(function (col) {
                var defCol = col.getAttribute('data-default');
                if (defCol) col.value = defCol;
            });
            resetContainer.querySelectorAll('.aamet-pc-weight,.aamet-pc-font').forEach(function (sel) {
                var defSel = sel.getAttribute('data-default');
                if (defSel !== null) sel.value = defSel;
            });
            resetContainer.querySelectorAll('.aamet-pc-hide-cb').forEach(function (cb) {
                cb.checked = false;
            });
            if (card && !resetBtn.classList.contains('aamet-pc-group-reset')) {
                var badge = card.querySelector('.aamet-pc-badge');
                if (badge) badge.remove();
            }
        }
    });

    document.addEventListener('input', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('aamet-pc-range')) {
            var unit = e.target.getAttribute('data-unit');
            if (unit === null) unit = '%';
            var out = e.target.parentElement ? e.target.parentElement.querySelector('.aamet-pc-out') : null;
            if (out) {
                out.textContent = e.target.value + unit;
            }
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('aamet-pc-tab-cb')) {
            var card = e.target.closest('.aamet-pc-card');
            if (!card) {
                return;
            }
            var tabCbs = card.querySelectorAll('.aamet-pc-tab-cb');
            var anyVisible = Array.prototype.some.call(tabCbs, function (cb) {
                return !cb.checked;
            });
            if (!anyVisible) {
                e.target.checked = false;
                window.alert('At least one tab must remain visible on this page.');
            }
        }
    });
})();
