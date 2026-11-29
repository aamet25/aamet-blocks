<?php
/**
 * Render callback for aamet/gallery (reads aamet_album CPT directly via WP_Query).
 * Variants: drill (full Year/Month/Event drill-down) | home-albums (3 whole-card links on Home S5/S9)
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$variant = isset($attributes['variant']) ? $attributes['variant'] : 'drill';
$lang    = aamet_current_lang();

if ($variant === 'home-albums') {
    $cats = [
        ['id' => 'pooja', 'title' => aamet_pick_lang(['en' => 'Guru Pooja / Swathi Pooja', 'ta' => 'குரு பூஜை / ஸ்வாதி பூஜை', 'hi' => 'गुरु पूजा / स्वाति पूजा'], $lang), 'h1' => '#7A1F2B', 'h2' => '#D9A62E'],
        ['id' => 'govt',  'title' => aamet_pick_lang(['en' => 'Government Functions', 'ta' => 'அரசு விழாக்கள்', 'hi' => 'सरकारी कार्यक्रम'], $lang), 'h1' => '#14265C', 'h2' => '#1E4FA3'],
        ['id' => 'local', 'title' => aamet_pick_lang(['en' => 'Local Functions', 'ta' => 'உள்ளூர் விழாக்கள்', 'hi' => 'स्थानीय कार्यक्रम'], $lang), 'h1' => '#0E5548', 'h2' => '#1E8FA3'],
    ];
    $pending_lbl   = aamet_pick_lang(['en' => 'Photo pending · [TBC]', 'ta' => 'புகைப்படம் வரவுள்ளது · [TBC]', 'hi' => 'फ़ोटो प्रतीक्षित · [TBC]'], $lang);
    $open_lbl      = aamet_pick_lang(['en' => 'Open album', 'ta' => 'ஆல்பத்தைத் திற', 'hi' => 'एल्बम खोलें'], $lang);
    $wrapper_attrs = get_block_wrapper_attributes(['class' => 'grid g3']);
    ?>
    <div <?php echo $wrapper_attrs; ?>>
      <?php foreach ($cats as $i => $c) :
        $href = add_query_arg('cat', $c['id'], home_url('/gallery/'));
      ?>
        <a class="card clickcard" href="<?php echo esc_url($href); ?>">
          <div class="art">
            <svg viewBox="0 0 400 250" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
              <defs><linearGradient id="ga<?php echo (int) $i; ?>" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="<?php echo esc_attr($c['h1']); ?>"/><stop offset="100%" stop-color="<?php echo esc_attr($c['h2']); ?>"/></linearGradient></defs>
              <rect width="400" height="250" fill="url(#ga<?php echo (int) $i; ?>)"/>
              <circle cx="330" cy="45" r="70" fill="#F0B429" fill-opacity="0.14"/>
              <circle cx="65" cy="215" r="85" fill="#ffffff" fill-opacity="0.08"/>
              <use href="#i-cam" x="152" y="77" width="96" height="96" fill="#ffffff" fill-opacity="0.24"/>
            </svg>
          </div>
          <div class="body">
            <h3><?php echo esc_html($c['title']); ?></h3>
            <p><?php echo esc_html($pending_lbl); ?></p>
            <span class="go"><?php echo esc_html($open_lbl); ?> →</span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
    <?php
    return;
}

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
        $pid   = get_the_ID();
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
