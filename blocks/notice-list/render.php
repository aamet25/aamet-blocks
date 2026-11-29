<?php
/**
 * Render callback for aamet/notice-list (reads aamet_notice CPT directly via WP_Query).
 * Layouts: band (3-col PU band) | column (single category column) | tabs (6-tab board)
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$layout = isset($attributes['layout']) ? $attributes['layout'] : 'band';
$cat    = isset($attributes['cat']) ? $attributes['cat'] : 'events';
if ($cat === 'swayam') {
    $cat = 'releases';
}
$limit  = isset($attributes['limit']) ? max(1, (int) $attributes['limit']) : 4;
$lang   = aamet_current_lang();

$q = new WP_Query([
    'post_type'      => 'aamet_notice',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'meta_key'       => '_aamet_notice_date',
    'orderby'        => ['meta_value' => 'DESC', 'ID' => 'DESC'],
    'no_found_rows'  => true,
]);

$items = [];
if ($q->have_posts()) {
    while ($q->have_posts()) {
        $q->the_post();
        $pid   = get_the_ID();
        $title = get_the_title();
        if ($lang === 'ta') {
            $t_ta = get_post_meta($pid, '_aamet_title_ta', true);
            if ($t_ta) $title = $t_ta;
        } elseif ($lang === 'hi') {
            $t_hi = get_post_meta($pid, '_aamet_title_hi', true);
            if ($t_hi) $title = $t_hi;
        }
        $title = preg_replace('/^Demo\s*[—–-]\s*/u', '', $title);
        $att_id = (int) get_post_meta($pid, '_aamet_attachment_id', true);
        $items[] = [
            'id'         => 'notice-' . $pid,
            'cat'        => get_post_meta($pid, '_aamet_notice_cat', true) ?: 'events',
            'sub'        => get_post_meta($pid, '_aamet_notice_sub', true) ?: '',
            'title'      => $title,
            'date'       => get_post_meta($pid, '_aamet_notice_date', true) ?: get_the_date('Y-m-d'),
            'last'       => get_post_meta($pid, '_aamet_notice_last', true) ?: '',
            'attachment' => $att_id > 0 ? wp_get_attachment_url($att_id) : '',
            'url'        => get_post_meta($pid, '_aamet_external_url', true) ?: '',
        ];
    }
    wp_reset_postdata();
}

$col_defs = [
    'events'      => ['cat' => 'events',      'cls' => 'nb-pink', 'icon' => 'cal',        'label' => aamet_pick_lang(['en' => 'Programmes & Events', 'ta' => 'நிகழ்ச்சிகள் & விழாக்கள்', 'hi' => 'कार्यक्रम एवं आयोजन'], $lang)],
    'recruitment' => ['cat' => 'recruitment', 'cls' => 'nb-blue', 'icon' => 'brief',      'label' => aamet_pick_lang(['en' => 'Recruitment', 'ta' => 'பணியமர்த்தல்', 'hi' => 'भर्ती'], $lang)],
    'releases'    => ['cat' => 'releases',    'cls' => 'nb-teal', 'icon' => 'headphones', 'label' => aamet_pick_lang(['en' => 'Learn-Swayam Releases', 'ta' => 'லேர்ன்-ஸ்வயம் வெளியீடுகள்', 'hi' => 'लर्न-स्वयं रिलीज़'], $lang)],
];

$see_all_lbl = aamet_pick_lang(['en' => 'See all', 'ta' => 'அனைத்தும்', 'hi' => 'सभी देखें'], $lang);
$empty_lbl   = aamet_pick_lang(['en' => 'No notices in this category yet.', 'ta' => 'இப்பிரிவில் அறிவிப்புகள் இல்லை.', 'hi' => 'इस श्रेणी में अभी कोई सूचना नहीं।'], $lang);

$wrapper_cls = match ($layout) {
    'band'   => 'notifband',
    'column' => 'nb-col',
    default  => 'wrap',
};
$wrapper_attrs = get_block_wrapper_attributes(['class' => $wrapper_cls]);
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-notices data-layout="<?php echo esc_attr($layout); ?>" data-items="<?php echo esc_attr(wp_json_encode($items)); ?>">
  <?php if ($layout === 'band' || $layout === 'column') :
    $render_cols = ($layout === 'column') ? [$col_defs[$cat] ?? $col_defs['events']] : array_values($col_defs);
    if ($layout === 'band') : ?><div class="wrap"><div class="nb-grid"><?php endif;
    foreach ($render_cols as $col) :
      $col_items = array_values(array_filter($items, function ($it) use ($col) {
          return $it['cat'] === $col['cat'];
      }));
      if ($layout === 'band') : ?><div class="nb-col"><?php endif; ?>
        <div class="nb-head <?php echo esc_attr($col['cls']); ?>">
          <svg class="ic" aria-hidden="true"><use href="#i-<?php echo esc_attr($col['icon']); ?>"/></svg>
          <span><?php echo esc_html($col['label']); ?></span>
        </div>
        <div class="nb-list nb-scroll">
          <div class="nb-track">
            <?php if ($col_items) : ?>
              <?php foreach (array_slice($col_items, 0, $limit) as $it) :
                $href = $it['attachment'] ?: ($it['url'] ?: home_url('/notifications/#' . $col['cat']));
              ?>
                <div class="nb-item">
                  <?php if ($col['cat'] === 'events') : ?>
                    <a class="nb-title" href="<?php echo esc_url($href); ?>"><?php echo esc_html($it['title']); ?></a>
                    <div class="nb-date-r"><?php echo esc_html($it['date']); ?></div>
                  <?php else : ?>
                    <div class="nb-row">
                      <div class="nb-chip">
                        <b><?php echo esc_html($it['date']); ?></b>
                        <?php if ($it['sub']) : ?><span class="nb-tag"><?php echo esc_html($it['sub']); ?></span><?php endif; ?>
                      </div>
                      <a class="nb-title" href="<?php echo esc_url($href); ?>"><?php echo esc_html($it['title']); ?></a>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            <?php else : ?>
              <div class="nb-item"><span class="nb-title"><?php echo esc_html($empty_lbl); ?></span></div>
            <?php endif; ?>
          </div>
        </div>
        <a class="nb-all" href="<?php echo esc_url(home_url('/notifications/#' . $col['cat'])); ?>"><svg class="ic" aria-hidden="true"><use href="#i-next"/></svg> <?php echo esc_html($see_all_lbl); ?></a>
      <?php if ($layout === 'band') : ?></div><?php endif;
    endforeach;
    if ($layout === 'band') : ?></div></div><?php endif;
  else : ?>
    <div class="aamet-notices-tabs"></div>
  <?php endif; ?>
</div>
