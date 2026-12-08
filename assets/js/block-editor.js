(function (wp) {
  'use strict';
  if (!wp || !wp.blocks || !wp.element || !wp.blockEditor) return;

  var el = wp.element.createElement;
  var registerBlockType = wp.blocks.registerBlockType;
  var useBlockProps = wp.blockEditor.useBlockProps;
  var InspectorControls = wp.blockEditor.InspectorControls;
  var C = wp.components || {};
  var PanelBody = C.PanelBody;
  var TextControl = C.TextControl;
  var SelectControl = C.SelectControl;
  var ToggleControl = C.ToggleControl;
  var RangeControl = C.RangeControl;
  var ExternalLink = C.ExternalLink;

  var INFO = window.AAMET_EDITOR_INFO || { counts: {}, urls: {} };
  var CNT = INFO.counts || {};
  var URLS = INFO.urls || {};

  function num(n, fallback) {
    return typeof n === 'number' ? n : (fallback || 0);
  }

  function makePlaceholder(title, summaryFn, badge, manageFn, extraControls) {
    return function (props) {
      var blockProps = useBlockProps({ className: 'aamet-editor-placeholder' });
      var summary = typeof summaryFn === 'function' ? summaryFn(props) : String(summaryFn || '');
      var manage = typeof manageFn === 'function' ? manageFn(props) : manageFn;
      var children = [
        el('span', { className: 'aamet-ep-badge', key: 'b' }, badge || 'AAMET Block'),
        el('strong', { key: 't' }, title),
        el('small', { key: 'd' }, summary)
      ];
      if (manage && manage.href) {
        children.push(
          el('div', { key: 'lk', style: { marginTop: '6px' } },
            ExternalLink
              ? el(ExternalLink, { href: manage.href }, manage.label || 'Manage content')
              : el('a', { href: manage.href, target: '_blank', rel: 'noopener noreferrer' }, (manage.label || 'Manage content') + ' →')
          )
        );
      }
      if (extraControls && InspectorControls && PanelBody) {
        children.unshift(
          el(InspectorControls, { key: 'ic' },
            el(PanelBody, { title: title + ' Display Settings', initialOpen: true }, extraControls(props))
          )
        );
      }
      return el('div', blockProps, children);
    };
  }

  registerBlockType('aamet/site-header', {
    edit: makePlaceholder(
      'AAMET Site Header',
      function () { return 'Utility strip, mirrored masthead, primary navigation, and social rail.'; },
      'Shell',
      { href: URLS.settingsIdentity, label: 'Manage Identity & Social in Site Settings' }
    )
  });

  registerBlockType('aamet/site-footer', {
    edit: makePlaceholder(
      'AAMET Site Footer',
      function () { return 'Donate CTA band, 4-column mega footer, bottom bar, and shared modals.'; },
      'Shell',
      { href: URLS.settingsContact, label: 'Manage Contact & Identity in Site Settings' }
    )
  });

  registerBlockType('aamet/hero', {
    edit: makePlaceholder(
      'Hero Slider & Masthead',
      function (props) {
        var mode = (props.attributes.masthead || 'overlay') === 'overlay' ? 'Overlay masthead' : 'Slider only';
        var secs = Math.max(3, Math.min(20, parseInt(props.attributes.autoplaySeconds, 10) || 5));
        return num(CNT.slides) + ' slides · ' + mode + ' · ' + secs + 's autoplay · 8:3 no-crop';
      },
      'aamet/hero',
      { href: URLS.slides, label: 'Manage Hero Slides' },
      function (props) {
        var a = props.attributes;
        return [
          ToggleControl && el(ToggleControl, {
            key: 'm',
            label: 'Overlay Masthead (Home)',
            checked: (a.masthead || 'overlay') === 'overlay',
            onChange: function (v) { props.setAttributes({ masthead: v ? 'overlay' : 'none' }); }
          }),
          ToggleControl && el(ToggleControl, {
            key: 'ap',
            label: 'Autoplay (Always on)',
            checked: a.autoplay !== false,
            onChange: function (v) { props.setAttributes({ autoplay: !!v }); }
          }),
          TextControl && el(TextControl, {
            key: 'sec',
            type: 'number',
            min: 3,
            max: 20,
            label: 'Seconds per slide',
            value: String(typeof a.autoplaySeconds === 'number' ? a.autoplaySeconds : 5),
            onChange: function (v) {
              var n = parseInt(v, 10);
              if (!isNaN(n)) props.setAttributes({ autoplaySeconds: Math.max(3, Math.min(20, n)) });
            }
          }),
          ToggleControl && el(ToggleControl, {
            key: 'dt',
            label: 'Show Slide Dots',
            checked: a.showDots !== false,
            onChange: function (v) { props.setAttributes({ showDots: !!v }); }
          }),
          ToggleControl && el(ToggleControl, {
            key: 'ar',
            label: 'Show Prev/Next Arrows',
            checked: a.showArrows !== false,
            onChange: function (v) { props.setAttributes({ showArrows: !!v }); }
          })
        ];
      }
    )
  });

  registerBlockType('aamet/ticker', {
    edit: makePlaceholder(
      'Flash News Ticker',
      function () { return num(CNT.notices) + ' notices · Continuous always-on marquee'; },
      'aamet/ticker',
      { href: URLS.notices, label: 'Manage Notices' },
      function (props) {
        return [
          TextControl && el(TextControl, {
            key: 'u',
            label: 'See All URL',
            value: props.attributes.seeAllUrl || '/notifications/',
            onChange: function (v) { props.setAttributes({ seeAllUrl: v }); }
          })
        ];
      }
    )
  });

  registerBlockType('aamet/notice-list', {
    edit: makePlaceholder(
      'Notice List (CPT)',
      function (props) {
        var a = props.attributes;
        var ly = a.layout || 'band';
        if (ly === 'tabs') return num(CNT.notices) + ' notices · 6-tab board';
        var cat = (a.cat || 'events').toUpperCase();
        var lim = a.limit || 4;
        return lim + ' latest ' + cat + ' notices (' + num(CNT.notices) + ' total published)';
      },
      'aamet/notice-list',
      { href: URLS.notices, label: 'Manage Notices' },
      function (props) {
        var a = props.attributes;
        return [
          SelectControl && el(SelectControl, {
            key: 'ly',
            label: 'Layout',
            value: a.layout || 'band',
            options: [
              { label: '3-Column Home Band', value: 'band' },
              { label: 'Single Category Column', value: 'column' },
              { label: '6-Tab Notice Board', value: 'tabs' }
            ],
            onChange: function (v) { props.setAttributes({ layout: v }); }
          }),
          SelectControl && el(SelectControl, {
            key: 'ct',
            label: 'Category (Column mode)',
            value: a.cat || 'events',
            options: [
              { label: 'Programmes & Events', value: 'events' },
              { label: 'Recruitment', value: 'recruitment' },
              { label: 'Learn-Swayam Releases', value: 'releases' },
              { label: 'Admissions', value: 'admissions' }
            ],
            onChange: function (v) { props.setAttributes({ cat: v }); }
          }),
          RangeControl && el(RangeControl, {
            key: 'lm',
            label: 'Notices per column',
            value: a.limit || 4,
            min: 1,
            max: 20,
            onChange: function (v) { props.setAttributes({ limit: v }); }
          }),
          SelectControl && el(SelectControl, {
            key: 'or',
            label: 'Date Order',
            value: a.order || 'desc',
            options: [
              { label: 'Newest first', value: 'desc' },
              { label: 'Oldest first', value: 'asc' }
            ],
            onChange: function (v) { props.setAttributes({ order: v }); }
          }),
          ToggleControl && el(ToggleControl, {
            key: 'sa',
            label: 'Show "See all" link',
            checked: a.showSeeAll !== false,
            onChange: function (v) { props.setAttributes({ showSeeAll: !!v }); }
          })
        ];
      }
    )
  });

  registerBlockType('aamet/activity-list', {
    edit: makePlaceholder(
      'Activity List (CPT)',
      function (props) {
        var st = (props.attributes.status || 'now').toUpperCase();
        return num(CNT.activities) + ' activities · Bucket: ' + st;
      },
      'aamet/activity-list',
      { href: URLS.activities, label: 'Manage Activities' },
      function (props) {
        var a = props.attributes;
        return [
          SelectControl && el(SelectControl, {
            key: 'st',
            label: 'Status Bucket',
            value: a.status || 'now',
            options: [
              { label: 'Happening Now', value: 'now' },
              { label: 'Upcoming', value: 'upcoming' },
              { label: 'Past Activities', value: 'past' }
            ],
            onChange: function (v) { props.setAttributes({ status: v }); }
          }),
          ToggleControl && el(ToggleControl, {
            key: 'ss',
            label: 'Show Search Box (Past)',
            checked: a.showSearch !== false,
            onChange: function (v) { props.setAttributes({ showSearch: !!v }); }
          }),
          ToggleControl && el(ToggleControl, {
            key: 'sc',
            label: 'Show Category Filter (Past)',
            checked: a.showCatFilter !== false,
            onChange: function (v) { props.setAttributes({ showCatFilter: !!v }); }
          })
        ];
      }
    )
  });

  registerBlockType('aamet/explorer', {
    edit: makePlaceholder(
      'Folder & Document Explorer',
      function (props) {
        var key = props.attributes.explorer || props.attributes.panelKey || 'explorer';
        return 'Tree: ' + key + ' · ' + num(CNT.folders) + ' folders · ' + num(CNT.docs) + ' documents';
      },
      'aamet/explorer',
      { href: URLS.folders, label: 'Manage Folders & Docs' },
      function (props) {
        var a = props.attributes;
        return [
          SelectControl && el(SelectControl, {
            key: 'ex',
            label: 'Explorer Tree Key',
            value: a.explorer || a.panelKey || '',
            options: [
              { label: '(Auto from panelKey)', value: '' },
              { label: 'Library — Tamil Music', value: 'lib-tamil' },
              { label: 'Library — Musical Elements', value: 'lib-elements' },
              { label: 'Library — Sanskrit Works', value: 'lib-sanskrit' },
              { label: 'Learn-Swayam — Modules', value: 'sw-modules' },
              { label: 'Learn-Swayam — Recordings', value: 'sw-recordings' },
              { label: 'Learn-Swayam — Lectures', value: 'sw-lectures' },
              { label: 'Learn-Swayam — Collections', value: 'sw-collections' },
              { label: 'Archives', value: 'archives' },
              { label: 'Publications', value: 'publications' },
              { label: 'Inclusion — Services', value: 'inc-services' },
              { label: 'Inclusion — Vocational', value: 'inc-vocational' }
            ],
            onChange: function (v) { props.setAttributes({ explorer: v }); }
          }),
          TextControl && el(TextControl, {
            key: 'df',
            label: 'Default Folder Slug (optional)',
            value: a.defaultFolder || '',
            onChange: function (v) { props.setAttributes({ defaultFolder: v }); }
          }),
          ToggleControl && el(ToggleControl, {
            key: 'ss',
            label: 'Show Search Box',
            checked: a.showSearch !== false,
            onChange: function (v) { props.setAttributes({ showSearch: !!v }); }
          })
        ];
      }
    )
  });

  registerBlockType('aamet/gallery', {
    edit: makePlaceholder(
      'Gallery Drill-Down',
      function (props) {
        var a = props.attributes;
        var mode = (a.variant || 'drill') === 'home-albums' ? 'Home 3-album cards' : 'Full Year/Month/Event drill-down';
        return num(CNT.albums) + ' albums · ' + mode;
      },
      'aamet/gallery',
      { href: URLS.albums, label: 'Manage Gallery Albums' },
      function (props) {
        var a = props.attributes;
        return [
          SelectControl && el(SelectControl, {
            key: 'vr',
            label: 'Display Mode',
            value: a.variant || 'drill',
            options: [
              { label: 'Full Drill-Down (Gallery page)', value: 'drill' },
              { label: 'Home Album Cards', value: 'home-albums' }
            ],
            onChange: function (v) { props.setAttributes({ variant: v }); }
          }),
          SelectControl && el(SelectControl, {
            key: 'dc',
            label: 'Default Category (Drill-down)',
            value: a.defaultCategory || 'all',
            options: [
              { label: 'All Categories', value: 'all' },
              { label: 'Guru / Swathi Pooja', value: 'pooja' },
              { label: 'Government Functions', value: 'govt' },
              { label: 'Local Functions', value: 'local' }
            ],
            onChange: function (v) { props.setAttributes({ defaultCategory: v }); }
          }),
          RangeControl && el(RangeControl, {
            key: 'lm',
            label: 'Cards Limit (Home mode)',
            value: a.limit || 3,
            min: 1,
            max: 3,
            onChange: function (v) { props.setAttributes({ limit: v }); }
          })
        ];
      }
    )
  });

  registerBlockType('aamet/people-grid', {
    edit: makePlaceholder(
      'People Grid (Gurus / Faculty / Authorities)',
      function (props) {
        var v = props.attributes.variant || 'gurus';
        if (v.indexOf('faculty') !== -1) return num(CNT.faculty) + ' faculty members · Variant: ' + v;
        if (v === 'authorities') return '4 office cards · Variant: authorities';
        return num(CNT.gurus) + ' gurus · Variant: ' + v;
      },
      'aamet/people-grid',
      function (props) {
        var v = props.attributes.variant || 'gurus';
        if (v.indexOf('faculty') !== -1) return { href: URLS.faculty, label: 'Manage Faculty' };
        if (v === 'authorities') return { href: URLS.settingsIdentity, label: 'Manage Authorities' };
        return { href: URLS.gurus, label: 'Manage Gurus' };
      },
      function (props) {
        var a = props.attributes;
        return [
          SelectControl && el(SelectControl, {
            key: 'vr',
            label: 'Variant',
            value: a.variant || 'gurus',
            options: [
              { label: 'Gurus Grid (About)', value: 'gurus' },
              { label: 'Gurus Strip (Home)', value: 'gurus-strip' },
              { label: 'Trust Authorities (2x2)', value: 'authorities' },
              { label: 'Faculty Grid', value: 'faculty' },
              { label: 'Faculty Strip (Home)', value: 'faculty-strip' }
            ],
            onChange: function (v) { props.setAttributes({ variant: v }); }
          }),
          SelectControl && el(SelectControl, {
            key: 'or',
            label: 'Order',
            value: a.order || 'menu_order',
            options: [
              { label: 'AAMET Order (Drag & Drop)', value: 'menu_order' },
              { label: 'Alphabetical (Title)', value: 'title' }
            ],
            onChange: function (v) { props.setAttributes({ order: v }); }
          })
        ];
      }
    )
  });

  registerBlockType('aamet/stats-band', {
    edit: makePlaceholder(
      'Trust Stats Band',
      function (props) {
        var cols = props.attributes.columns || 4;
        return '4 Trust counters (6 / 9 / 6 / 4) · ' + cols + ' columns';
      },
      'aamet/stats-band',
      { href: URLS.settingsIdentity, label: 'Manage Identity in Site Settings' },
      function (props) {
        var a = props.attributes;
        return [
          SelectControl && el(SelectControl, {
            key: 'cl',
            label: 'Columns',
            value: String(a.columns || 4),
            options: [
              { label: '4 Columns (Desktop)', value: '4' },
              { label: '2 Columns', value: '2' }
            ],
            onChange: function (v) { props.setAttributes({ columns: parseInt(v, 10) || 4 }); }
          }),
          ToggleControl && el(ToggleControl, {
            key: 'ic',
            label: 'Show Icons',
            checked: a.showIcons !== false,
            onChange: function (v) { props.setAttributes({ showIcons: !!v }); }
          })
        ];
      }
    )
  });

  registerBlockType('aamet/donate-panel', {
    edit: makePlaceholder(
      'Donate Form & Transfer Card',
      function (props) {
        var a = props.attributes;
        var t = (a.tiers || '500,1000,2500,5000,10000').split(',').filter(Boolean).map(function (x) { return '₹' + x.trim(); }).join(', ');
        var custom = a.allowCustom !== false ? ' + Other' : '';
        return 'Tiers: ' + t + custom + ' · ' + num(CNT.donatePhotos) + ' photo slots';
      },
      'aamet/donate-panel',
      { href: URLS.settingsDonation, label: 'Manage Bank / UPI / QR in Site Settings' },
      function (props) {
        var a = props.attributes;
        return [
          TextControl && el(TextControl, {
            key: 'tr',
            label: 'Tier Amounts (comma-separated ₹)',
            value: a.tiers || '500,1000,2500,5000,10000',
            onChange: function (v) { props.setAttributes({ tiers: v }); }
          }),
          ToggleControl && el(ToggleControl, {
            key: 'ac',
            label: 'Allow Custom Amount ("Other")',
            checked: a.allowCustom !== false,
            onChange: function (v) { props.setAttributes({ allowCustom: !!v }); }
          }),
          ToggleControl && el(ToggleControl, {
            key: 'qr',
            label: 'Show QR Code',
            checked: a.showQr !== false,
            onChange: function (v) { props.setAttributes({ showQr: !!v }); }
          }),
          ToggleControl && el(ToggleControl, {
            key: 'bk',
            label: 'Show Bank & UPI Details',
            checked: a.showBankDetails !== false,
            onChange: function (v) { props.setAttributes({ showBankDetails: !!v }); }
          }),
          TextControl && el(TextControl, {
            key: 'rne',
            label: 'Receipt Line Override (EN)',
            value: a.receiptNoteEn || '',
            onChange: function (v) { props.setAttributes({ receiptNoteEn: v }); }
          }),
          TextControl && el(TextControl, {
            key: 'rnt',
            label: 'Receipt Line Override (TA)',
            value: a.receiptNoteTa || '',
            onChange: function (v) { props.setAttributes({ receiptNoteTa: v }); }
          }),
          TextControl && el(TextControl, {
            key: 'rnh',
            label: 'Receipt Line Override (HI)',
            value: a.receiptNoteHi || '',
            onChange: function (v) { props.setAttributes({ receiptNoteHi: v }); }
          }),
          TextControl && el(TextControl, {
            key: 'un',
            label: 'UPI Note Override',
            value: a.upiNote || '',
            onChange: function (v) { props.setAttributes({ upiNote: v }); }
          })
        ];
      }
    )
  });

  registerBlockType('aamet/enquiry-form', {
    edit: makePlaceholder(
      'Admission & Contact Enquiry Form',
      function (props) {
        return (props.attributes.kind || 'enq') === 'ct' ? 'Contact enquiry mode (nonce + honeypot)' : 'Admission enquiry mode (8 courses + nonce + honeypot)';
      },
      'aamet/enquiry-form',
      { href: URLS.settingsContact, label: 'Manage Contact in Site Settings' },
      function (props) {
        return [
          SelectControl && el(SelectControl, {
            key: 'kd',
            label: 'Form Kind',
            value: props.attributes.kind || 'enq',
            options: [
              { label: 'Admission Enquiry', value: 'enq' },
              { label: 'Contact Enquiry', value: 'ct' }
            ],
            onChange: function (v) { props.setAttributes({ kind: v }); }
          })
        ];
      }
    )
  });

  registerBlockType('aamet/feedback-form', {
    edit: makePlaceholder(
      'Website Feedback Form',
      function () { return 'Submissions saved to Feedback CPT & emailed to Trust.'; },
      'aamet/feedback-form',
      { href: URLS.settingsContact, label: 'Manage Contact in Site Settings' }
    )
  });

  registerBlockType('aamet/gallery-slider', {
    edit: function (props) {
      var a = props.attributes;
      var blockProps = useBlockProps();
      var SSR = wp.serverSideRender || (wp.components && wp.components.ServerSideRender);
      var CheckboxControl = C.CheckboxControl;
      var Button = C.Button;
      var albumList = Array.isArray(INFO.galleryAlbums) ? INFO.galleryAlbums : [];
      var source = a.source === 'manual' ? 'manual' : 'albums';
      var albumIds = Array.isArray(a.albumIds) ? a.albumIds : [];
      var imageIds = Array.isArray(a.imageIds) ? a.imageIds : [];
      var limit = typeof a.limit === 'number' ? a.limit : 12;
      var interval = typeof a.interval === 'number' ? a.interval : 4500;
      var aspect = a.aspect || '3:4';
      var cardHeight = typeof a.cardHeight === 'number' ? a.cardHeight : 440;
      var spacing = typeof a.spacing === 'number' ? a.spacing : 0.62;
      var sideDim = typeof a.sideDim === 'number' ? a.sideDim : 45;
      var tilt = typeof a.tilt === 'number' ? a.tilt : 0;
      var reflection = a.reflection !== false;
      var showCaptions = a.showCaptions !== false;
      var linkToAlbum = a.linkToAlbum !== false;

      var dragState = wp.element.useState({ dragIdx: null });
      var dragIdx = dragState[0].dragIdx;
      var setDragState = dragState[1];

      function toggleAlbum(id, checked) {
        var next = albumIds.slice();
        var pos = next.indexOf(id);
        if (checked && pos === -1) next.push(id);
        if (!checked && pos > -1) next.splice(pos, 1);
        props.setAttributes({ albumIds: next });
      }

      function openMediaPicker() {
        if (!wp.media) return;
        var frame = wp.media({
          title: 'Select Gallery Slider Images',
          button: { text: 'Use selected images' },
          multiple: true,
          library: { type: 'image' }
        });
        frame.on('select', function () {
          var sel = frame.state().get('selection').toJSON();
          var picked = sel.map(function (item) { return item.id; }).filter(Boolean);
          var merged = imageIds.slice();
          picked.forEach(function (id) {
            if (merged.indexOf(id) === -1) merged.push(id);
          });
          props.setAttributes({ imageIds: merged });
        });
        frame.open();
      }

      function removeImage(idx) {
        var next = imageIds.slice();
        next.splice(idx, 1);
        props.setAttributes({ imageIds: next });
      }

      function moveImage(fromIdx, toIdx) {
        if (fromIdx === null || fromIdx === toIdx || fromIdx < 0 || toIdx < 0) return;
        var next = imageIds.slice();
        var moved = next.splice(fromIdx, 1)[0];
        next.splice(toIdx, 0, moved);
        props.setAttributes({ imageIds: next });
      }

      var manualRows = imageIds.map(function (id, idx) {
        var thumbUrl = '';
        var att = wp.data && wp.data.select('core') ? wp.data.select('core').getMedia(id) : null;
        if (att && att.media_details && att.media_details.sizes && att.media_details.sizes.thumbnail) {
          thumbUrl = att.media_details.sizes.thumbnail.source_url;
        } else if (att && att.source_url) {
          thumbUrl = att.source_url;
        }
        return el('div', {
          key: 'img-' + id + '-' + idx,
          draggable: true,
          onDragStart: function () { setDragState({ dragIdx: idx }); },
          onDragOver: function (e) { e.preventDefault(); },
          onDrop: function (e) {
            e.preventDefault();
            moveImage(dragIdx, idx);
            setDragState({ dragIdx: null });
          },
          style: {
            display: 'flex',
            alignItems: 'center',
            gap: '8px',
            padding: '4px 6px',
            border: '1px solid #d0d7e2',
            borderRadius: '4px',
            marginBottom: '6px',
            background: '#fff',
            cursor: 'grab'
          }
        },
          el('span', { style: { color: '#64748b', fontSize: '12px' } }, '⋮⋮'),
          thumbUrl
            ? el('img', { src: thumbUrl, alt: '', style: { width: '36px', height: '36px', objectFit: 'cover', borderRadius: '3px' } })
            : el('span', { style: { width: '36px', height: '36px', background: '#eef2f7', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', fontSize: '10px', borderRadius: '3px' } }, '#' + id),
          el('span', { style: { flex: 1, fontSize: '12px', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' } }, (att && att.title && att.title.rendered) ? att.title.rendered : ('Image #' + id)),
          Button && el(Button, {
            isSmall: true,
            isDestructive: true,
            onClick: function () { removeImage(idx); },
            'aria-label': 'Remove image'
          }, '✕')
        );
      });

      var sidebar = InspectorControls && PanelBody && el(
        InspectorControls,
        { key: 'insp' },
        el(PanelBody, { title: 'Gallery Slider Settings', initialOpen: true },
          SelectControl && el(SelectControl, {
            label: 'Source',
            value: source,
            options: [
              { label: 'Auto from Gallery Albums', value: 'albums' },
              { label: 'Hand-picked images', value: 'manual' }
            ],
            onChange: function (v) { props.setAttributes({ source: v }); }
          }),
          source === 'albums' && el('div', { style: { marginBottom: '12px' } },
            el('div', { style: { fontWeight: 600, fontSize: '11px', textTransform: 'uppercase', marginBottom: '6px' } },
              'Albums (' + (albumIds.length ? albumIds.length + ' selected' : 'All published') + ')'
            ),
            albumList.length
              ? albumList.map(function (alb) {
                  var lbl = [alb.title_en, alb.title_ta, alb.title_hi].filter(Boolean).join(' / ') + (alb.date ? ' (' + alb.date + ')' : '');
                  return CheckboxControl && el(CheckboxControl, {
                    key: 'alb-' + alb.id,
                    label: lbl,
                    checked: albumIds.indexOf(alb.id) > -1,
                    onChange: function (chk) { toggleAlbum(alb.id, chk); }
                  });
                })
              : el('small', { style: { color: '#64748b' } }, 'No published Gallery Albums found.')
          ),
          source === 'manual' && el('div', { style: { marginBottom: '12px' } },
            Button && el(Button, {
              isSecondary: true,
              onClick: openMediaPicker,
              style: { marginBottom: '8px', width: '100%', justifyContent: 'center' }
            }, 'Pick Images (' + imageIds.length + ' selected)'),
            manualRows
          ),
          RangeControl && el(RangeControl, {
            label: 'Photo Limit',
            value: limit,
            min: 1,
            max: 24,
            onChange: function (v) { props.setAttributes({ limit: v || 12 }); }
          }),
          RangeControl && el(RangeControl, {
            label: 'Autoplay Interval (' + (interval / 1000).toFixed(1) + 's)',
            value: interval,
            min: 2500,
            max: 9000,
            step: 500,
            onChange: function (v) { props.setAttributes({ interval: v || 4500 }); }
          }),
          SelectControl && el(SelectControl, {
            label: 'Card Aspect Ratio',
            value: aspect,
            options: [
              { label: '3:4 (Portrait)', value: '3:4' },
              { label: '4:3 (Landscape)', value: '4:3' },
              { label: '1:1 (Square)', value: '1:1' }
            ],
            onChange: function (v) { props.setAttributes({ aspect: v }); }
          }),
          RangeControl && el(RangeControl, {
            label: 'Card Height (' + cardHeight + 'px)',
            value: cardHeight,
            min: 320,
            max: 560,
            step: 20,
            onChange: function (v) { props.setAttributes({ cardHeight: v || 440 }); }
          }),
          RangeControl && el(RangeControl, {
            label: 'Spacing (' + spacing.toFixed(2) + ')',
            value: spacing,
            min: 0.50,
            max: 0.95,
            step: 0.01,
            onChange: function (v) { props.setAttributes({ spacing: typeof v === 'number' ? v : 0.62 }); }
          }),
          RangeControl && el(RangeControl, {
            label: 'Side Dim (' + sideDim + '%)',
            value: sideDim,
            min: 0,
            max: 80,
            step: 5,
            onChange: function (v) { props.setAttributes({ sideDim: typeof v === 'number' ? v : 45 }); }
          }),
          RangeControl && el(RangeControl, {
            label: 'Side Tilt (' + tilt + '°)',
            value: tilt,
            min: 0,
            max: 30,
            step: 2,
            onChange: function (v) { props.setAttributes({ tilt: typeof v === 'number' ? v : 0 }); }
          }),
          ToggleControl && el(ToggleControl, {
            label: 'Show Reflections',
            checked: reflection,
            onChange: function (v) { props.setAttributes({ reflection: !!v }); }
          }),
          ToggleControl && el(ToggleControl, {
            label: 'Show Captions',
            checked: showCaptions,
            onChange: function (v) { props.setAttributes({ showCaptions: !!v }); }
          }),
          ToggleControl && el(ToggleControl, {
            label: 'Click-through to Gallery',
            checked: linkToAlbum,
            onChange: function (v) { props.setAttributes({ linkToAlbum: !!v }); }
          })
        )
      );

      var canvas = SSR
        ? el(SSR, { block: 'aamet/gallery-slider', attributes: a })
        : el('div', { className: 'aamet-editor-placeholder' },
            el('span', { className: 'aamet-ep-badge' }, 'aamet/gallery-slider'),
            el('strong', null, 'Gallery Slider'),
            el('small', null, 'Source: ' + source + ' · Limit: ' + limit + ' · ' + (interval / 1000).toFixed(1) + 's')
          );

      return el('div', blockProps, sidebar, canvas);
    },
    save: function () { return null; }
  });
})(window.wp);
