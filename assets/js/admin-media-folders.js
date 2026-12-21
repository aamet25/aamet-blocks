(function ($) {
  'use strict';
  if (typeof window.AAMET_MF === 'undefined') return;

  var MF = window.AAMET_MF;
  var state = {
    allCount: MF.allCount || 0,
    unsortedCount: MF.unsortedCount || 0,
    folders: Array.isArray(MF.folders) ? MF.folders : [],
    active: String(MF.activeFolder || 'all'),
    expanded: {}
  };

  try {
    state.expanded = JSON.parse(localStorage.getItem('aamet_mf_expanded') || '{}') || {};
  } catch (e) { state.expanded = {}; }

  function saveExpanded() {
    try { localStorage.setItem('aamet_mf_expanded', JSON.stringify(state.expanded)); } catch (e) {}
  }

  function esc(s) {
    return String(s || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function buildChildrenMap() {
    var map = {};
    state.folders.forEach(function (f) {
      var p = String(f.parent || 0);
      if (!map[p]) map[p] = [];
      map[p].push(f);
    });
    return map;
  }

  function folderById(id) {
    var nid = parseInt(id, 10);
    for (var i = 0; i < state.folders.length; i++) {
      if (state.folders[i].id === nid) return state.folders[i];
    }
    return null;
  }

  function breadcrumbText(val) {
    if (val === 'all') return 'All media (' + state.allCount + ')';
    if (val === 'unsorted') return 'Unsorted (' + state.unsortedCount + ')';
    var chain = [];
    var cur = folderById(val);
    var guard = 0;
    while (cur && guard++ < 20) {
      chain.unshift(cur.name);
      cur = cur.parent ? folderById(cur.parent) : null;
    }
    return chain.length ? chain.join(' › ') : 'All media';
  }

  function buildOptionsHtml(selectedVal, includeSpecial) {
    var map = buildChildrenMap();
    var html = '';
    if (includeSpecial) {
      html += '<option value="all"' + (selectedVal === 'all' ? ' selected' : '') + '>All media (' + state.allCount + ')</option>';
      html += '<option value="unsorted"' + (selectedVal === 'unsorted' ? ' selected' : '') + '>Unsorted (' + state.unsortedCount + ')</option>';
    } else {
      html += '<option value="0">Root (No parent)</option>';
    }
    function walk(parentKey, depth) {
      var kids = map[parentKey] || [];
      var pad = new Array(depth + 1).join('— ');
      kids.forEach(function (f) {
        var sel = String(f.id) === String(selectedVal) ? ' selected' : '';
        html += '<option value="' + f.id + '"' + sel + '>' + esc(pad + f.name) + ' (' + f.count + ')</option>';
        walk(String(f.id), depth + 1);
      });
    }
    walk('0', 0);
    return html;
  }

  function ajax(action, payload, cb) {
    var data = $.extend({ action: action, nonce: MF.nonce }, payload || {});
    $.post(MF.ajaxUrl, data).done(function (resp) {
      if (resp && resp.success && resp.data) {
        if (typeof resp.data.allCount === 'number') state.allCount = resp.data.allCount;
        if (typeof resp.data.unsortedCount === 'number') state.unsortedCount = resp.data.unsortedCount;
        if (Array.isArray(resp.data.folders)) state.folders = resp.data.folders;
        if (cb) cb(null, resp.data);
      } else {
        var msg = (resp && resp.data && resp.data.message) ? resp.data.message : 'Request failed';
        alert(msg);
        if (cb) cb(msg);
      }
    }).fail(function () {
      alert('Network error.');
      if (cb) cb('Network error');
    });
  }

  function setUploaderFolder(folderVal) {
    var v = (/^\d+$/.test(String(folderVal))) ? String(folderVal) : '';
    if (typeof wp !== 'undefined' && wp.Uploader && wp.Uploader.defaults && wp.Uploader.defaults.multipart_params) {
      if (v) wp.Uploader.defaults.multipart_params.aamet_mf = v;
      else delete wp.Uploader.defaults.multipart_params.aamet_mf;
    }
    if (typeof window.uploader !== 'undefined' && window.uploader && window.uploader.settings && window.uploader.settings.multipart_params) {
      if (v) window.uploader.settings.multipart_params.aamet_mf = v;
      else delete window.uploader.settings.multipart_params.aamet_mf;
    }
  }

  /* ---- wp.media modal toolbar filter (everywhere) ---- */
  function patchMediaBrowser() {
    if (typeof wp === 'undefined' || !wp.media || !wp.media.view || !wp.media.view.AttachmentsBrowser) return;
    if (wp.media.view.AttachmentsBrowser.prototype._aametMfPatched) return;
    wp.media.view.AttachmentsBrowser.prototype._aametMfPatched = true;

    var Orig = wp.media.view.AttachmentsBrowser;
    wp.media.view.AttachmentsBrowser = Orig.extend({
      createToolbar: function () {
        Orig.prototype.createToolbar.apply(this, arguments);
        if (!this.toolbar) return;

        var defaultF = String(MF.defaultFolder || 'all');
        if (MF.isUploadPage) {
          defaultF = state.active || 'all';
        }
        var currentProp = this.collection && this.collection.props ? this.collection.props.get('aamet_mf') : undefined;
        var initial = (typeof currentProp !== 'undefined' && currentProp !== '') ? String(currentProp) : defaultF;

        var FolderFilter = wp.media.View.extend({
          tagName: 'select',
          className: 'attachment-filters aamet-mf-modal-select',
          attributes: { 'aria-label': 'Filter by folder' },
          events: { change: 'onChange' },
          initialize: function () {
            this.render();
          },
          render: function () {
            this.$el.html(buildOptionsHtml(initial, true));
            return this;
          },
          onChange: function () {
            var val = this.$el.val();
            setUploaderFolder(val);
            if (this.model && this.model.props) {
              this.model.props.set({ aamet_mf: val });
            }
          }
        });

        this.toolbar.set('aametMfFilter', new FolderFilter({
          controller: this.controller,
          model: this.collection,
          priority: -75
        }).render());

        if (initial && initial !== 'all' && this.collection && this.collection.props) {
          this.collection.props.set({ aamet_mf: initial });
          setUploaderFolder(initial);
        }
      }
    });
  }

  /* ---- upload.php left 260px folder tree (grid AND list) ---- */
  function initUploadPage() {
    if (!MF.isUploadPage) return;
    var wrap = document.querySelector('.wrap');
    if (!wrap || wrap.querySelector('.aamet-mf-layout')) return;

    var isList = MF.mode === 'list' || !!document.getElementById('the-list');
    var layout = document.createElement('div');
    layout.className = 'aamet-mf-layout';
    var sidebar = document.createElement('aside');
    sidebar.className = 'aamet-mf-sidebar';
    sidebar.setAttribute('aria-label', 'Media Folders');
    var main = document.createElement('div');
    main.className = 'aamet-mf-main';

    var bar = document.createElement('div');
    bar.className = 'aamet-mf-bar';
    bar.innerHTML = '<div class="aamet-mf-crumb" id="aametMfCrumb"></div>'
      + '<div class="aamet-mf-bulk">'
      + '<select id="aametMfBulkSel" aria-label="Move selected to folder"></select>'
      + '<button type="button" class="button button-small" id="aametMfBulkBtn">Move selected</button>'
      + '</div>';

    var childrenToMove = [];
    Array.prototype.slice.call(wrap.children).forEach(function (ch) {
      if (ch.tagName === 'H1' || ch.classList.contains('page-title-action') || ch.classList.contains('wp-header-end') || ch.classList.contains('notice')) {
        return;
      }
      childrenToMove.push(ch);
    });
    main.appendChild(bar);
    childrenToMove.forEach(function (ch) { main.appendChild(ch); });
    layout.appendChild(sidebar);
    layout.appendChild(main);
    wrap.appendChild(layout);

    function applyFolderToGrid(folderVal) {
      if (typeof wp !== 'undefined' && wp.media && wp.media.frame && wp.media.frame.content) {
        var view = wp.media.frame.content.get();
        if (view && view.collection && view.collection.props) {
          view.collection.props.set({ aamet_mf: folderVal });
        }
      }
      var sel = document.querySelector('.aamet-mf-modal-select');
      if (sel) sel.value = folderVal;
    }

    function selectFolder(folderVal) {
      state.active = String(folderVal);
      setUploaderFolder(state.active);
      ajax('aamet_mf_set_last', { folder: state.active });
      if (isList) {
        var url = new URL(window.location.href);
        url.searchParams.set('mode', 'list');
        if (state.active === 'all') url.searchParams.delete('aamet_mf');
        else url.searchParams.set('aamet_mf', state.active);
        url.searchParams.delete('paged');
        window.location.href = url.toString();
        return;
      }
      applyFolderToGrid(state.active);
      renderTree();
    }

    function closeMenus() {
      sidebar.querySelectorAll('.aamet-mf-menu').forEach(function (m) { m.remove(); });
    }

    function renderTree() {
      var map = buildChildrenMap();
      var html = '<div class="aamet-mf-head">'
        + '<strong>Media Folders</strong>'
        + '<button type="button" class="button button-small" id="aametMfNewBtn">+ New folder</button>'
        + '</div>'
        + '<ul class="aamet-mf-tree" role="tree" aria-label="Media Folders">';

      function specialRow(val, label, count) {
        var act = state.active === val ? ' is-active' : '';
        return '<li role="treeitem" aria-selected="' + (state.active === val ? 'true' : 'false') + '">'
          + '<div class="aamet-mf-row' + act + '" tabindex="0" data-mf-id="' + val + '">'
          + '<span class="aamet-mf-toggle" aria-hidden="true"></span>'
          + '<span class="aamet-mf-label">' + esc(label) + '</span>'
          + '<span class="aamet-mf-count">' + count + '</span>'
          + '</div></li>';
      }

      html += specialRow('all', 'All media', state.allCount);
      html += specialRow('unsorted', 'Unsorted', state.unsortedCount);

      function walk(parentKey) {
        var kids = map[parentKey] || [];
        var out = '';
        kids.forEach(function (f) {
          var hasKids = !!(map[String(f.id)] && map[String(f.id)].length);
          var isExp = !!state.expanded[String(f.id)];
          var isAct = String(state.active) === String(f.id);
          out += '<li role="treeitem" aria-selected="' + (isAct ? 'true' : 'false') + '"' + (hasKids ? ' aria-expanded="' + (isExp ? 'true' : 'false') + '"' : '') + '>'
            + '<div class="aamet-mf-row' + (isAct ? ' is-active' : '') + '" tabindex="0" data-mf-id="' + f.id + '">'
            + '<button type="button" class="aamet-mf-toggle" data-mf-toggle="' + f.id + '" aria-label="Toggle folder">' + (hasKids ? (isExp ? '▾' : '▸') : '') + '</button>'
            + '<span class="aamet-mf-label" title="' + esc(f.name) + '">' + esc(f.name) + '</span>'
            + '<span class="aamet-mf-count">' + f.count + '</span>'
            + '<button type="button" class="aamet-mf-more" data-mf-more="' + f.id + '" aria-label="Folder actions">⋯</button>'
            + '</div>';
          if (hasKids && isExp) {
            out += '<ul role="group">' + walk(String(f.id)) + '</ul>';
          }
          out += '</li>';
        });
        return out;
      }
      html += walk('0') + '</ul>';
      sidebar.innerHTML = html;

      var crumb = document.getElementById('aametMfCrumb');
      if (crumb) crumb.textContent = breadcrumbText(state.active);
      var bulkSel = document.getElementById('aametMfBulkSel');
      if (bulkSel) bulkSel.innerHTML = '<option value="unsorted">Unsorted</option>' + buildOptionsHtml('', false).replace('<option value="0">Root (No parent)</option>', '');
    }

    sidebar.addEventListener('click', function (e) {
      if (e.target.id === 'aametMfNewBtn') {
        var name = prompt('New folder name:');
        if (!name || !name.trim()) return;
        var parentId = /^\d+$/.test(state.active) ? parseInt(state.active, 10) : 0;
        ajax('aamet_mf_create', { name: name.trim(), parent: parentId }, function (err) {
          if (!err) {
            if (parentId > 0) { state.expanded[String(parentId)] = true; saveExpanded(); }
            renderTree();
          }
        });
        return;
      }
      var tog = e.target.closest('[data-mf-toggle]');
      if (tog) {
        e.stopPropagation();
        var tid = tog.getAttribute('data-mf-toggle');
        state.expanded[tid] = !state.expanded[tid];
        saveExpanded();
        renderTree();
        return;
      }
      var more = e.target.closest('[data-mf-more]');
      if (more) {
        e.stopPropagation();
        closeMenus();
        var fid = parseInt(more.getAttribute('data-mf-more'), 10);
        var fObj = folderById(fid);
        if (!fObj) return;
        var menu = document.createElement('div');
        menu.className = 'aamet-mf-menu';
        menu.innerHTML = '<button type="button" data-act="rename">Rename</button>'
          + '<button type="button" data-act="move">Move under…</button>'
          + '<button type="button" data-act="delete" class="is-danger">Delete</button>';
        more.parentNode.appendChild(menu);
        menu.addEventListener('click', function (me) {
          me.stopPropagation();
          var act = me.target.getAttribute('data-act');
          closeMenus();
          if (act === 'rename') {
            var nn = prompt('Rename folder:', fObj.name);
            if (!nn || !nn.trim() || nn.trim() === fObj.name) return;
            ajax('aamet_mf_rename', { term_id: fid, name: nn.trim() }, function (err) {
              if (!err) renderTree();
            });
          } else if (act === 'move') {
            var choices = ['0 = Root (Top level)'];
            state.folders.forEach(function (f) {
              if (f.id !== fid) choices.push(f.id + ' = ' + f.name);
            });
            var inp = prompt('Enter target parent ID:\n' + choices.join('\n'), String(fObj.parent || 0));
            if (inp === null) return;
            var pid = parseInt(inp, 10);
            if (isNaN(pid)) return;
            ajax('aamet_mf_move_folder', { term_id: fid, parent: pid }, function (err) {
              if (!err) {
                if (pid > 0) { state.expanded[String(pid)] = true; saveExpanded(); }
                renderTree();
              }
            });
          } else if (act === 'delete') {
            if (!confirm('Delete folder "' + fObj.name + '"?\nSubfolders and attachments will be moved to its parent (or Unsorted). Attachment files are NEVER deleted.')) return;
            ajax('aamet_mf_delete', { term_id: fid }, function (err, data) {
              if (!err) {
                if (String(state.active) === String(fid)) selectFolder(data.fallback || 'all');
                else renderTree();
              }
            });
          }
        });
        return;
      }
      var row = e.target.closest('.aamet-mf-row');
      if (row) {
        closeMenus();
        selectFolder(row.getAttribute('data-mf-id'));
      }
    });

    sidebar.addEventListener('keydown', function (e) {
      var rows = Array.prototype.slice.call(sidebar.querySelectorAll('.aamet-mf-row'));
      var idx = rows.indexOf(document.activeElement);
      if (idx === -1) return;
      if (e.key === 'ArrowDown' && rows[idx + 1]) { e.preventDefault(); rows[idx + 1].focus(); }
      else if (e.key === 'ArrowUp' && rows[idx - 1]) { e.preventDefault(); rows[idx - 1].focus(); }
      else if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); selectFolder(rows[idx].getAttribute('data-mf-id')); }
      else if (e.key === 'ArrowRight') {
        var tidR = rows[idx].getAttribute('data-mf-id');
        if (/^\d+$/.test(tidR)) { state.expanded[tidR] = true; saveExpanded(); renderTree(); }
      } else if (e.key === 'ArrowLeft') {
        var tidL = rows[idx].getAttribute('data-mf-id');
        if (/^\d+$/.test(tidL)) { state.expanded[tidL] = false; saveExpanded(); renderTree(); }
      }
    });

    document.addEventListener('click', closeMenus);

    // Drag & drop (thumbnails in grid & rows in list) onto folder tree nodes
    function bindDraggables() {
      document.querySelectorAll('.attachments .attachment, #the-list tr').forEach(function (el) {
        if (el.getAttribute('data-mf-drag') === '1') return;
        el.setAttribute('data-mf-drag', '1');
        el.setAttribute('draggable', 'true');
        el.addEventListener('dragstart', function (e) {
          var id = el.getAttribute('data-id') || '';
          if (!id && el.id && el.id.indexOf('post-') === 0) id = el.id.replace('post-', '');
          if (id && e.dataTransfer) {
            e.dataTransfer.setData('text/plain', id);
            e.dataTransfer.effectAllowed = 'move';
          }
        });
      });
    }
    bindDraggables();
    var mo = new MutationObserver(bindDraggables);
    mo.observe(main, { childList: true, subtree: true });

    sidebar.addEventListener('dragover', function (e) {
      var row = e.target.closest('.aamet-mf-row');
      if (!row || row.getAttribute('data-mf-id') === 'all') return;
      e.preventDefault();
      row.classList.add('is-drag-over');
    });
    sidebar.addEventListener('dragleave', function (e) {
      var row = e.target.closest('.aamet-mf-row');
      if (row) row.classList.remove('is-drag-over');
    });
    sidebar.addEventListener('drop', function (e) {
      var row = e.target.closest('.aamet-mf-row');
      if (!row) return;
      row.classList.remove('is-drag-over');
      var target = row.getAttribute('data-mf-id');
      if (target === 'all') return;
      e.preventDefault();
      var aid = e.dataTransfer ? parseInt(e.dataTransfer.getData('text/plain'), 10) : 0;
      if (!aid) return;
      ajax('aamet_mf_assign', { attachment_ids: [aid], folder: target }, function (err) {
        if (!err) {
          if (isList) window.location.reload();
          else { applyFolderToGrid(state.active); renderTree(); }
        }
      });
    });

    // Bulk "Move selected"
    var bulkBtn = document.getElementById('aametMfBulkBtn');
    if (bulkBtn) {
      bulkBtn.addEventListener('click', function () {
        var target = document.getElementById('aametMfBulkSel').value;
        var ids = [];
        document.querySelectorAll('#the-list input[name="media[]"]:checked').forEach(function (cb) {
          ids.push(parseInt(cb.value, 10));
        });
        document.querySelectorAll('.attachments .attachment.selected').forEach(function (el) {
          var id = parseInt(el.getAttribute('data-id'), 10);
          if (id && ids.indexOf(id) === -1) ids.push(id);
        });
        if (!ids.length) {
          alert('Select one or more media items first.');
          return;
        }
        ajax('aamet_mf_assign', { attachment_ids: ids, folder: target }, function (err) {
          if (!err) {
            if (isList) window.location.reload();
            else { applyFolderToGrid(state.active); renderTree(); }
          }
        });
      });
    }

    renderTree();
    setUploaderFolder(state.active);
    if (!isList && state.active !== 'all') {
      setTimeout(function () { applyFolderToGrid(state.active); }, 400);
    }
  }

  patchMediaBrowser();
  $(function () {
    patchMediaBrowser();
    initUploadPage();
  });
})(jQuery);
