<?php
/**
 * Render callback for aamet/activity-list (reads aamet_activity CPT directly via WP_Query).
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$lang = aamet_current_lang();
$q = new WP_Query([
    'post_type'      => 'aamet_activity',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'no_found_rows'  => true,
]);

$items = [];
if ($q->have_posts()) {
    while ($q->have_posts()) {
        $q->the_post();
        $pid = get_the_ID();
        $title = get_the_title();
        $desc  = get_post_meta($pid, '_aamet_desc_en', true);
        if ($lang === 'ta') {
            $title = get_post_meta($pid, '_aamet_title_ta', true) ?: $title;
            $desc  = get_post_meta($pid, '_aamet_desc_ta', true) ?: $desc;
        } elseif ($lang === 'hi') {
            $title = get_post_meta($pid, '_aamet_title_hi', true) ?: $title;
            $desc  = get_post_meta($pid, '_aamet_desc_hi', true) ?: $desc;
        }
        $poster_id = (int) get_post_meta($pid, '_aamet_poster_id', true);
        $items[] = [
            'id'     => 'act-' . $pid,
            'title'  => $title,
            'cat'    => get_post_meta($pid, '_aamet_act_cat', true) ?: 'pooja',
            'start'  => get_post_meta($pid, '_aamet_act_start', true) ?: get_the_date('Y-m-d'),
            'end'    => get_post_meta($pid, '_aamet_act_end', true) ?: '',
            'time'   => get_post_meta($pid, '_aamet_time_en', true) ?: '',
            'venue'  => get_post_meta($pid, '_aamet_venue_en', true) ?: '',
            'desc'   => $desc ?: '',
            'poster' => $poster_id > 0 ? wp_get_attachment_url($poster_id) : '',
        ];
    }
    wp_reset_postdata();
}

$wrapper_attrs = get_block_wrapper_attributes(['class' => 'wrap']);
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-activities data-items="<?php echo esc_attr(wp_json_encode($items)); ?>"></div>
