(function () {
    'use strict';

    function updatePhotoIdsInput(wrap) {
        var input = wrap.querySelector('.aamet-gallery-ids');
        var list = wrap.querySelector('.aamet-gallery-list');
        if (!input || !list) return;
        var ids = [];
        list.querySelectorAll('.aamet-gallery-item').forEach(function (el) {
            var id = el.getAttribute('data-id');
            if (id) ids.push(id);
        });
        input.value = ids.join(',');
    }

    document.addEventListener('click', function (e) {
        var t = e.target;

        // Single media picker (PDF attachment or Activity Poster)
        var pickBtn = t.closest ? t.closest('.aamet-single-pick') : null;
        if (pickBtn && typeof wp !== 'undefined' && wp.media) {
            e.preventDefault();
            var box = pickBtn.closest('.aamet-single-media');
            var input = box.querySelector('.aamet-single-id');
            var info = box.querySelector('.aamet-single-info');
            var typeFilter = pickBtn.getAttribute('data-type') || 'image';

            var frame = wp.media({
                title: pickBtn.getAttribute('data-title') || 'Select File',
                button: { text: 'Use selected' },
                multiple: false,
                library: typeFilter === 'any' ? {} : { type: typeFilter }
            });

            frame.on('select', function () {
                var att = frame.state().get('selection').first().toJSON();
                input.value = att.id;
                if (att.type === 'image') {
                    var thumb = (att.sizes && att.sizes.thumbnail) ? att.sizes.thumbnail.url : att.url;
                    info.innerHTML = '<img src="' + thumb + '" alt="" style="max-width:80px;max-height:80px;border:1px solid #c3c4c7;border-radius:4px;display:block">';
                } else {
                    info.innerHTML = '<code>' + (att.filename || att.url) + '</code>';
                }
            });
            frame.open();
            return;
        }

        // Clear single media
        var clearBtn = t.closest ? t.closest('.aamet-single-clear') : null;
        if (clearBtn) {
            e.preventDefault();
            var cbox = clearBtn.closest('.aamet-single-media');
            cbox.querySelector('.aamet-single-id').value = '';
            cbox.querySelector('.aamet-single-info').innerHTML = '<span style="color:#646970">None selected</span>';
            return;
        }

        // Multi-photo gallery picker (ordered)
        var galAdd = t.closest ? t.closest('.aamet-gallery-add') : null;
        if (galAdd && typeof wp !== 'undefined' && wp.media) {
            e.preventDefault();
            var wrap = galAdd.closest('.aamet-gallery-box');
            var list = wrap.querySelector('.aamet-gallery-list');

            var gFrame = wp.media({
                title: 'Add Album Photos (in display order)',
                button: { text: 'Add to album' },
                multiple: true,
                library: { type: 'image' }
            });

            gFrame.on('select', function () {
                var sel = gFrame.state().get('selection');
                sel.each(function (model) {
                    var att = model.toJSON();
                    var thumb = (att.sizes && att.sizes.thumbnail) ? att.sizes.thumbnail.url : att.url;
                    var item = document.createElement('div');
                    item.className = 'aamet-gallery-item';
                    item.setAttribute('data-id', att.id);
                    item.style.cssText = 'display:inline-flex;flex-direction:column;align-items:center;gap:4px;padding:6px;border:1px solid #c3c4c7;border-radius:4px;background:#fff;margin:0 8px 8px 0';
                    item.innerHTML = '<img src="' + thumb + '" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:3px">'
                        + '<div style="display:flex;gap:3px">'
                        + '<button type="button" class="button button-small aamet-gal-left" title="Move left">◀</button>'
                        + '<button type="button" class="button button-small aamet-gal-right" title="Move right">▶</button>'
                        + '<button type="button" class="button button-small aamet-gal-del" title="Remove">✕</button>'
                        + '</div>';
                    list.appendChild(item);
                });
                updatePhotoIdsInput(wrap);
            });
            gFrame.open();
            return;
        }

        // Gallery reorder & remove
        var galItem = t.closest ? t.closest('.aamet-gallery-item') : null;
        if (galItem) {
            var gWrap = galItem.closest('.aamet-gallery-box');
            if (t.classList.contains('aamet-gal-left') && galItem.previousElementSibling) {
                e.preventDefault();
                galItem.parentNode.insertBefore(galItem, galItem.previousElementSibling);
                updatePhotoIdsInput(gWrap);
                return;
            }
            if (t.classList.contains('aamet-gal-right') && galItem.nextElementSibling) {
                e.preventDefault();
                galItem.parentNode.insertBefore(galItem.nextElementSibling, galItem);
                updatePhotoIdsInput(gWrap);
                return;
            }
            if (t.classList.contains('aamet-gal-del')) {
                e.preventDefault();
                galItem.remove();
                updatePhotoIdsInput(gWrap);
                return;
            }
        }

        // Video URL repeatable rows
        var addVid = t.closest ? t.closest('.aamet-video-add') : null;
        if (addVid) {
            e.preventDefault();
            var vBox = addVid.closest('.aamet-videos-box');
            var vList = vBox.querySelector('.aamet-videos-list');
            var row = document.createElement('div');
            row.className = 'aamet-video-row';
            row.style.cssText = 'display:flex;gap:8px;align-items:center;margin-bottom:6px';
            row.innerHTML = '<input type="url" name="aamet_video_urls[]" value="" placeholder="https://www.youtube.com/watch?v=..." style="flex:1">'
                + '<button type="button" class="button button-small aamet-video-del">Remove</button>';
            vList.appendChild(row);
            return;
        }
        var delVid = t.closest ? t.closest('.aamet-video-del') : null;
        if (delVid) {
            e.preventDefault();
            var r = delVid.closest('.aamet-video-row');
            if (r) r.remove();
        }
    });
})();
