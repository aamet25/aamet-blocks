(function (wp) {
  if (!wp || !wp.blocks || !wp.element) return;
  var el = wp.element.createElement;
  var ExternalLink = wp.components && wp.components.ExternalLink;

  wp.blocks.registerBlockType('aamet/food-pledge', {
    edit: function () {
      return el('div', {
        style: {
          border: '2px dashed #369cbb',
          borderRadius: '10px',
          padding: '18px 20px',
          background: '#f5f7fa',
          color: '#14265C'
        }
      },
        el('strong', { style: { display: 'block', marginBottom: '6px', fontSize: '14px' } }, 'AAMET Food Pledge Card (locked interactive block)'),
        el('p', { style: { margin: '0 0 8px', fontSize: '13px', color: '#5A6B85' } },
          'Item chips, quantity/unit, drop/pickup radio, contact validation, and Food Pledges CPT.'
        ),
        ExternalLink
          ? el(ExternalLink, { href: '/wp-admin/edit.php?post_type=aamet_food_pledge' }, 'Manage Food Pledges →')
          : el('a', { href: '/wp-admin/edit.php?post_type=aamet_food_pledge' }, 'Manage Food Pledges →')
      );
    },
    save: function () {
      return null;
    }
  });
})(window.wp);
