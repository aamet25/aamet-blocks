(function (wp) {
  if (!wp || !wp.blocks || !wp.element) return;
  var el = wp.element.createElement;
  var ExternalLink = wp.components && wp.components.ExternalLink;

  wp.blocks.registerBlockType('aamet/food-pledge', {
    edit: function (props) {
      var kind = (props.attributes && props.attributes.kind === 'pooja') ? 'pooja' : 'food';
      return el('div', {
        style: {
          border: '2px dashed #369cbb',
          borderRadius: '10px',
          padding: '18px 20px',
          background: '#f5f7fa',
          color: '#14265C'
        }
      },
        el('strong', { style: { display: 'block', marginBottom: '6px', fontSize: '14px' } },
          kind === 'pooja' ? 'AAMET Pooja Pledge Card (locked interactive block)' : 'AAMET Food Pledge Card (locked interactive block)'
        ),
        el('p', { style: { margin: '0 0 8px', fontSize: '13px', color: '#5A6B85' } },
          'Kind: ' + kind + ' · Item chips, quantity/unit, drop/pickup radio, contact validation.'
        ),
        ExternalLink
          ? el(ExternalLink, { href: '/wp-admin/edit.php?post_type=aamet_food_pledge' }, 'Manage Donation Pledges →')
          : el('a', { href: '/wp-admin/edit.php?post_type=aamet_food_pledge' }, 'Manage Donation Pledges →')
      );
    },
    save: function () {
      return null;
    }
  });
})(window.wp);
