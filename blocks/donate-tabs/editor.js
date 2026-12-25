(function (wp) {
  if (!wp || !wp.blocks || !wp.element) return;
  var el = wp.element.createElement;
  var SSR = wp.serverSideRender;
  var InspectorControls = wp.blockEditor && wp.blockEditor.InspectorControls;
  var PanelBody = wp.components && wp.components.PanelBody;
  var SelectControl = wp.components && wp.components.SelectControl;

  wp.blocks.registerBlockType('aamet/donate-tabs', {
    edit: function (props) {
      var attrs = props.attributes || {};
      var controls = InspectorControls && PanelBody && SelectControl
        ? el(InspectorControls, null,
            el(PanelBody, { title: 'Donate Tabs', initialOpen: true },
              el(SelectControl, {
                label: 'Active tab',
                value: attrs.active || '',
                options: [
                  { label: 'Auto-detect from page', value: '' },
                  { label: 'Donate Money', value: 'money' },
                  { label: 'Donate Food', value: 'food' },
                  { label: 'Donate Pooja items', value: 'pooja' }
                ],
                onChange: function (v) { props.setAttributes({ active: v }); }
              })
            )
          )
        : null;

      var preview = SSR
        ? el(SSR, { block: 'aamet/donate-tabs', attributes: attrs })
        : el('div', { style: { padding: '10px', border: '1px dashed #369cbb', borderRadius: '6px' } }, 'AAMET Donate Tabs');

      return el(wp.element.Fragment, null, controls, preview);
    },
    save: function () {
      return null;
    }
  });
})(window.wp);
