(function (wp) {
  'use strict';
  if (!wp || !wp.blocks || !wp.element || !wp.blockEditor) return;

  var el = wp.element.createElement;
  var registerBlockType = wp.blocks.registerBlockType;
  var useBlockProps = wp.blockEditor.useBlockProps;
  var InspectorControls = wp.blockEditor.InspectorControls;
  var PanelBody = wp.components && wp.components.PanelBody;
  var TextControl = wp.components && wp.components.TextControl;
  var TextareaControl = wp.components && wp.components.TextareaControl;
  var SelectControl = wp.components && wp.components.SelectControl;

  function makePlaceholder(title, desc, badge, extraControls) {
    return function (props) {
      var blockProps = useBlockProps({ className: 'aamet-editor-placeholder' });
      var children = [
        el('span', { className: 'aamet-ep-badge', key: 'b' }, badge || 'AAMET Block'),
        el('strong', { key: 't' }, title),
        el('small', { key: 'd' }, desc)
      ];
      if (extraControls && InspectorControls && PanelBody) {
        children.unshift(
          el(InspectorControls, { key: 'ic' },
            el(PanelBody, { title: title + ' Settings', initialOpen: true }, extraControls(props))
          )
        );
      }
      return el('div', blockProps, children);
    };
  }

  registerBlockType('aamet/site-header', {
    edit: makePlaceholder('AAMET Site Header', 'Utility strip, mirrored masthead, teal nav, and social rail.', 'Shell')
  });

  registerBlockType('aamet/site-footer', {
    edit: makePlaceholder('AAMET Site Footer', 'Donate band, 4-column mega footer, bottom bar, and shared modals.', 'Shell')
  });

  registerBlockType('aamet/hero', {
    edit: makePlaceholder(
      'Hero Slider & Overlay Masthead',
      '8:3 hero slider with 5s autoplay, dots, arrows, pause control, and optional overlay masthead.',
      'aamet/hero',
      function (props) {
        return [
          SelectControl && el(SelectControl, {
            key: 'm',
            label: 'Masthead Mode',
            value: props.attributes.masthead || 'overlay',
            options: [
              { label: 'Overlay (Home)', value: 'overlay' },
              { label: 'None (Use white masthead)', value: 'none' }
            ],
            onChange: function (v) { props.setAttributes({ masthead: v }); }
          }),
          TextareaControl && el(TextareaControl, {
            key: 's',
            label: 'Slides JSON',
            value: props.attributes.slidesJson || '',
            onChange: function (v) { props.setAttributes({ slidesJson: v }); }
          })
        ];
      }
    )
  });

  registerBlockType('aamet/ticker', {
    edit: makePlaceholder(
      'Flash News Ticker',
      'Continuous dual-copy marquee with pause button and See-all link.',
      'aamet/ticker',
      function (props) {
        return [
          TextControl && el(TextControl, {
            key: 'u',
            label: 'See All URL',
            value: props.attributes.seeAllUrl || '/notifications/',
            onChange: function (v) { props.setAttributes({ seeAllUrl: v }); }
          }),
          TextareaControl && el(TextareaControl, {
            key: 'i',
            label: 'Items JSON',
            value: props.attributes.itemsJson || '',
            onChange: function (v) { props.setAttributes({ itemsJson: v }); }
          })
        ];
      }
    )
  });

  registerBlockType('aamet/explorer', {
    edit: makePlaceholder(
      'Folder & Document Explorer',
      'Folders and documents are managed in the Folders and Documents admin menus. Renders interactive tree, search, and paginated reader on front-end.',
      'aamet/explorer',
      function (props) {
        return [
          TextControl && el(TextControl, {
            key: 'ti',
            label: 'Explorer Title',
            value: props.attributes.title || 'Explorer',
            onChange: function (v) { props.setAttributes({ title: v }); }
          }),
          SelectControl && el(SelectControl, {
            key: 'ex',
            label: 'Explorer Term (aamet_explorer)',
            value: props.attributes.explorer || props.attributes.panelKey || '',
            options: [
              { label: '(Auto from panelKey)', value: '' },
              { label: 'Library — Tamil Music', value: 'lib-tamil' },
              { label: 'Library — Elements', value: 'lib-elements' },
              { label: 'Library — Sanskrit', value: 'lib-sanskrit' },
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
          SelectControl && el(SelectControl, {
            key: 'sr',
            label: 'Data Source',
            value: props.attributes.source || 'cpt',
            options: [
              { label: 'WordPress Folders & Docs CPTs (default)', value: 'cpt' },
              { label: 'Legacy JSON attribute (emergency fallback)', value: 'json' }
            ],
            onChange: function (v) { props.setAttributes({ source: v }); }
          }),
          TextareaControl && el(TextareaControl, {
            key: 'da',
            label: 'Legacy Tree Data (JSON fallback)',
            value: props.attributes.data || '',
            onChange: function (v) { props.setAttributes({ data: v }); }
          })
        ];
      }
    )
  });

  registerBlockType('aamet/gallery', {
    edit: makePlaceholder(
      'Gallery Drill-Down',
      'Reads aamet_album CPTs directly: Category tabs, Year -> Month -> Event -> Photos/Videos + Lightbox.',
      'aamet/gallery'
    )
  });

  registerBlockType('aamet/donate-panel', {
    edit: makePlaceholder(
      'Donate Panel (12A / 80G / CSR-1)',
      'Gift tiers, validation, UPI/Bank/QR transfer box, impact cards, and statutory certificates.',
      'aamet/donate-panel'
    )
  });

  registerBlockType('aamet/notice-list', {
    edit: makePlaceholder(
      'Notice List (CPT)',
      'Reads aamet_notice CPTs directly via WP_Query. Supports 3-column PU band or 6-tab notice board.',
      'aamet/notice-list',
      function (props) {
        return [
          SelectControl && el(SelectControl, {
            key: 'ly',
            label: 'Layout',
            value: props.attributes.layout || 'band',
            options: [
              { label: '3-Column Home Band (PU)', value: 'band' },
              { label: '6-Tab Notice Board', value: 'tabs' }
            ],
            onChange: function (v) { props.setAttributes({ layout: v }); }
          })
        ];
      }
    )
  });

  registerBlockType('aamet/activity-list', {
    edit: makePlaceholder(
      'Activity List (CPT)',
      'Reads aamet_activity CPTs directly via WP_Query. Live Happening Now / Upcoming (3:4 poster + ICS) / Past tabs.',
      'aamet/activity-list'
    )
  });

  registerBlockType('aamet/stats-band', {
    edit: makePlaceholder(
      'Trust Stats Band',
      'Dark counters band displaying verified Trust sitemap facts (6 Gurus, 9 Works, 6 Trades, 4 Streams).',
      'aamet/stats-band'
    )
  });

  registerBlockType('aamet/enquiry-form', {
    edit: makePlaceholder(
      'Admission & Contact Enquiry Form',
      'Posts to admin-post.php (aamet_enquiry) with nonce, honeypot, signed time-trap, and client validation.',
      'aamet/enquiry-form',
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
      'Posts to admin-post.php (aamet_feedback) with nonce, honeypot, signed time-trap, and client validation.',
      'aamet/feedback-form'
    )
  });

  registerBlockType('aamet/people-grid', {
    edit: makePlaceholder(
      'People Grid (Gurus / Authorities / Faculty)',
      'Renders gurus, authorities, or faculty cards from JSON attributes with biography modal.',
      'aamet/people-grid',
      function (props) {
        return [
          SelectControl && el(SelectControl, {
            key: 'vr',
            label: 'Variant',
            value: props.attributes.variant || 'gurus',
            options: [
              { label: 'Gurus Strip', value: 'gurus' },
              { label: 'Trust Authorities', value: 'authorities' },
              { label: 'Faculty Grid', value: 'faculty' }
            ],
            onChange: function (v) { props.setAttributes({ variant: v }); }
          }),
          TextareaControl && el(TextareaControl, {
            key: 'it',
            label: 'People JSON',
            value: props.attributes.itemsJson || '',
            onChange: function (v) { props.setAttributes({ itemsJson: v }); }
          })
        ];
      }
    )
  });
})(window.wp);
