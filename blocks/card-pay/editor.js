(function (wp) {
  if (!wp || !wp.blocks || !wp.element) return;
  var el = wp.element.createElement;
  var InspectorControls = wp.blockEditor && wp.blockEditor.InspectorControls;
  var PanelBody = wp.components && wp.components.PanelBody;
  var TextControl = wp.components && wp.components.TextControl;
  var ExternalLink = wp.components && wp.components.ExternalLink;

  wp.blocks.registerBlockType('aamet/card-pay', {
    edit: function (props) {
      var attrs = props.attributes || {};
      var info = window.AAMET_EDITOR_INFO || {};
      var settingsUrl = (info.urls && info.urls.settingsDonation) || '/wp-admin/admin.php?page=aamet-content&tab=donation';
      var controls = InspectorControls && PanelBody && TextControl
        ? el(InspectorControls, null,
            el(PanelBody, { title: 'Card / Net Banking Settings', initialOpen: true },
              el(TextControl, {
                label: 'Amount tiers (comma-separated)',
                value: attrs.tiers || '500,1000,2500,5000,10000',
                onChange: function (v) { props.setAttributes({ tiers: v }); }
              })
            )
          )
        : null;

      return el(wp.element.Fragment, null,
        controls,
        el('div', {
          style: {
            border: '2px dashed #369cbb',
            borderRadius: '10px',
            padding: '18px 20px',
            background: '#f5f7fa',
            color: '#14265C'
          }
        },
          el('strong', { style: { display: 'block', marginBottom: '6px', fontSize: '14px' } }, 'AAMET Card / Net Banking (locked interactive block)'),
          el('p', { style: { margin: '0 0 8px', fontSize: '13px', color: '#5A6B85' } },
            'Tiers: ' + (attrs.tiers || '500,1000,2500,5000,10000') + ' · Secure payment-link request workflow.'
          ),
          ExternalLink
            ? el(ExternalLink, { href: settingsUrl }, 'Manage Donation settings →')
            : el('a', { href: settingsUrl }, 'Manage Donation settings →')
        )
      );
    },
    save: function () {
      return null;
    }
  });
})(window.wp);
