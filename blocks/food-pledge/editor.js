(function (wp) {
  if (!wp || !wp.blocks || !wp.element) return;
  var el = wp.element.createElement;
  var SSR = wp.serverSideRender;
  var InspectorControls = wp.blockEditor && wp.blockEditor.InspectorControls;
  var PanelBody = wp.components && wp.components.PanelBody;
  var SelectControl = wp.components && wp.components.SelectControl;
  var ExternalLink = wp.components && wp.components.ExternalLink;

  wp.blocks.registerBlockType('aamet/food-pledge', {
    edit: function (props) {
      var attrs = props.attributes || {};
      var kind = attrs.kind === 'pooja' ? 'pooja' : 'food';
      var controls = InspectorControls && PanelBody && SelectControl
        ? el(InspectorControls, null,
            el(PanelBody, { title: 'Pledge Card Settings', initialOpen: true },
              el(SelectControl, {
                label: 'Pledge kind',
                value: kind,
                options: [
                  { label: 'Food', value: 'food' },
                  { label: 'Pooja items', value: 'pooja' }
                ],
                onChange: function (v) { props.setAttributes({ kind: v }); }
              }),
              ExternalLink
                ? el(ExternalLink, { href: '/wp-admin/edit.php?post_type=aamet_food_pledge' }, 'Manage Donation Pledges →')
                : null
            )
          )
        : null;

      var preview = SSR
        ? el(SSR, { block: 'aamet/food-pledge', attributes: { kind: kind } })
        : el('div', { style: { padding: '14px', border: '2px dashed #369cbb', borderRadius: '8px' } }, 'AAMET Donation Pledge Card (' + kind + ')');

      return el(wp.element.Fragment, null, controls, preview);
    },
    save: function () {
      return null;
    }
  });
})(window.wp);
