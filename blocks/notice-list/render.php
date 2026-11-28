<?php
/**
 * Render callback for aamet/notice-list (reads aamet_notice CPT directly via WP_Query).
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$layout = isset($attributes['layout']) ? $attributes['layout'] : 'band';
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

$wrapper_attrs = get_block_wrapper_attributes([
    'class' => $layout === 'band' ? 'notifband' : 'wrap',
]);
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-notices data-layout="<?php echo esc_attr($layout); ?>" data-items="<?php echo esc_attr(wp_json_encode($items)); ?>">
  <?php if ($layout === 'band') : ?>
    <div class="wrap">
      <div class="nb-grid">
        <?php
        $cols = [
            ['cat' => 'events',      'cls' => 'nb-pink', 'icon' => 'cal',        'label' => 'Programmes & Events'],
            ['cat' => 'recruitment', 'cls' => 'nb-blue', 'icon' => 'brief',      'label' => 'Recruitment'],
            ['cat' => 'releases',    'cls' => 'nb-teal', 'icon' => 'headphones', 'label' => 'Learn-Swayam Releases'],
        ];
        foreach ($cols as $col) :
          $col_items = array_values(array_filter($items, function ($it) use ($col) {
              return $it['cat'] === $col['cat'];
          }));
        ?>
          <div class="nb-col">
            <div class="nb-head <?php echo esc_attr($col['cls']); ?>">
              <svg class="ic" aria-hidden="true"><use href="#i-<?php echo esc_attr($col['icon']); ?>"/></svg>
              <span><?php echo esc_html($col['label']); ?></span>
            </div>
            <div class="nb-list nb-scroll">
              <div class="nb-track">
                <?php if ($col_items) : ?>
                  <?php foreach (array_slice($col_items, 0, 8) as $it) :
                    $href = $it['attachment'] ?: ($it['url'] ?: home_url('/notifications/'));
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
                  <div class="nb-item"><span class="nb-title">No notices in this category.</span></div>
                <?php endif; ?>
              </div>
            </div>
            <a class="nb-all" href="<?php echo esc_url(home_url('/notifications/#' . $col['cat'])); ?>">See all <svg class="ic" aria-hidden="true"><use href="#i-next"/></svg></a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php else : ?>
    <div class="aamet-notices-tabs"></div>
  <?php endif; ?>
</div>
