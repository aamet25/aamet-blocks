<?php
/**
 * Render callback for aamet/gallery (reads aamet_album CPT directly via WP_Query).
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$lang = aamet_current_lang();
$q = new WP_Query([
    'post_type'      => 'aamet_album',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'meta_key'       => '_aamet_album_date',
    'orderby'        => ['meta_value' => 'DESC', 'ID' => 'DESC'],
    'no_found_rows'  => true,
]);

$albums = [];
if ($q->have_posts()) {
    while ($q->have_posts()) {
        $q->the_post();
        $pid = get_the_ID();
        $title = get_the_title();
        if ($lang === 'ta') {
            $title = get_post_meta($pid, '_aamet_title_ta', true) ?: $title;
        } elseif ($lang === 'hi') {
            $title = get_post_meta($pid, '_aamet_title_hi', true) ?: $title;
        }
        $photo_raw  = get_post_meta($pid, '_aamet_photo_ids', true);
        $photo_ids  = array_values(array_filter(array_map('absint', explode(',', (string) $photo_raw))));
        $photo_urls = [];
        foreach ($photo_ids as $aid) {
            $u = wp_get_attachment_url($aid);
            if ($u) $photo_urls[] = $u;
        }
        $video_urls = get_post_meta($pid, '_aamet_video_urls', true);
        if (!is_array($video_urls)) $video_urls = [];
        $seed_photos = (int) get_post_meta($pid, '_aamet_seed_photos', true);
        $seed_videos = (int) get_post_meta($pid, '_aamet_seed_videos', true);

        $albums[] = [
            'id'        => 'album-' . $pid,
            'title'     => $title,
            'date'      => get_post_meta($pid, '_aamet_album_date', true) ?: get_the_date('Y-m-d'),
            'cat'       => get_post_meta($pid, '_aamet_album_cat', true) ?: 'pooja',
            'photos'    => !empty($photo_urls) ? count($photo_urls) : $seed_photos,
            'videos'    => !empty($video_urls) ? count($video_urls) : $seed_videos,
            'photoUrls' => $photo_urls,
            'videoUrls' => array_values(array_filter($video_urls)),
            'demo'      => get_post_meta($pid, '_aamet_demo', true) === '1',
        ];
    }
    wp_reset_postdata();
}

$wrapper_attrs = get_block_wrapper_attributes(['class' => 'wrap']);
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-gallery data-albums="<?php echo esc_attr(wp_json_encode($albums)); ?>"></div>
