<?php
/**
 * Render callback for aamet/gallery-slider.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$source        = isset($attributes['source']) && $attributes['source'] === 'manual' ? 'manual' : 'albums';
$album_ids     = isset($attributes['albumIds']) && is_array($attributes['albumIds']) ? array_values(array_filter(array_map('absint', $attributes['albumIds']))) : [];
$image_ids     = isset($attributes['imageIds']) && is_array($attributes['imageIds']) ? array_values(array_filter(array_map('absint', $attributes['imageIds']))) : [];
$limit         = isset($attributes['limit']) ? max(1, min(24, (int) $attributes['limit'])) : 12;
$interval      = isset($attributes['interval']) ? max(2500, min(9000, (int) $attributes['interval'])) : 4500;
$aspect        = isset($attributes['aspect']) && in_array($attributes['aspect'], ['21:9', '16:9', '4:3'], true) ? $attributes['aspect'] : '21:9';
$show_captions = !isset($attributes['showCaptions']) || (bool) $attributes['showCaptions'];
$link_to_album = !isset($attributes['linkToAlbum']) || (bool) $attributes['linkToAlbum'];

$lang         = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';
$gallery_base = home_url($lang === 'en' ? '/gallery/' : "/{$lang}/gallery-{$lang}/");
$slides       = [];

if ($source === 'manual') {
    foreach ($image_ids as $aid) {
        if (count($slides) >= $limit) {
            break;
        }
        $url = wp_get_attachment_image_url($aid, 'large') ?: wp_get_attachment_url($aid);
        if (!$url) {
            continue;
        }
        $img_title = get_the_title($aid);
        $alt       = get_post_meta($aid, '_wp_attachment_image_alt', true) ?: $img_title;
        $slides[]  = [
            'url'     => $url,
            'alt'     => $alt,
            'caption' => $img_title,
            'href'    => $link_to_album ? $gallery_base : '',
        ];
    }
} else {
    $q_args = [
        'post_type'      => 'aamet_album',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_key'       => '_aamet_album_date',
        'orderby'        => ['meta_value' => 'DESC', 'ID' => 'DESC'],
        'no_found_rows'  => true,
    ];
    if (!empty($album_ids)) {
        $q_args['post__in'] = $album_ids;
    }
    $q = new WP_Query($q_args);
    if ($q->have_posts()) {
        while ($q->have_posts()) {
            $q->the_post();
            if (count($slides) >= $limit) {
                break;
            }
            $pid   = get_the_ID();
            $title = get_the_title($pid);
            if ($lang === 'ta') {
                $title = get_post_meta($pid, '_aamet_title_ta', true) ?: $title;
            } elseif ($lang === 'hi') {
                $title = get_post_meta($pid, '_aamet_title_hi', true) ?: $title;
            }
            $date = get_post_meta($pid, '_aamet_album_date', true) ?: get_the_date('Y-m-d', $pid);
            $slug = get_post_field('post_name', $pid);
            $href = $link_to_album ? ($slug ? add_query_arg('album', $slug, $gallery_base) : $gallery_base) : $gallery_base;

            $photo_raw = (string) get_post_meta($pid, '_aamet_photo_ids', true);
            $pids      = array_values(array_filter(array_map('absint', explode(',', $photo_raw))));
            if (empty($pids) && has_post_thumbnail($pid)) {
                $pids = [(int) get_post_thumbnail_id($pid)];
            }
            foreach ($pids as $aid) {
                if (count($slides) >= $limit) {
                    break;
                }
                $url = wp_get_attachment_image_url($aid, 'large') ?: wp_get_attachment_url($aid);
                if (!$url) {
                    continue;
                }
                $alt      = get_post_meta($aid, '_wp_attachment_image_alt', true) ?: $title;
                $slides[] = [
                    'url'     => $url,
                    'alt'     => $alt,
                    'caption' => trim($title . ($date ? ' · ' . $date : '')),
                    'href'    => $href,
                ];
            }
        }
        wp_reset_postdata();
    }
}

$is_editor = (defined('REST_REQUEST') && REST_REQUEST) || is_admin();
if (empty($slides)) {
    if ($is_editor) {
        return '<div class="wrap"><div class="noticebox"><span>' . esc_html__('No photos yet — add photos to Gallery Albums or hand-pick images.', 'aamet-blocks') . '</span></div></div>';
    }
    return '';
}

$wrapper_attrs = get_block_wrapper_attributes(['class' => 'aamet-gs-sec']);
$carousel_lbl  = function_exists('aamet_pick_lang')
    ? aamet_pick_lang(['en' => 'Gallery highlights', 'ta' => 'படத்தொகுப்பு சிறப்பம்சங்கள்', 'hi' => 'गैलरी झलकियाँ'], $lang)
    : 'Gallery highlights';
$prev_lbl = function_exists('aamet_pick_lang')
    ? aamet_pick_lang(['en' => 'Previous photo', 'ta' => 'முந்தைய படம்', 'hi' => 'पिछली तस्वीर'], $lang)
    : 'Previous photo';
$next_lbl = function_exists('aamet_pick_lang')
    ? aamet_pick_lang(['en' => 'Next photo', 'ta' => 'அடுத்த படம்', 'hi' => 'अगली तस्वीर'], $lang)
    : 'Next photo';
?>
<section <?php echo $wrapper_attrs; ?>>
  <div class="wrap">
    <div class="aamet-gs" data-aamet-gs data-interval="<?php echo (int) $interval; ?>" data-aspect="<?php echo esc_attr($aspect); ?>" role="region" aria-roledescription="carousel" aria-label="<?php echo esc_attr($carousel_lbl); ?>" tabindex="0">
      <div class="aamet-gs-track">
        <?php foreach ($slides as $i => $s) :
          $is_active = $i === 0;
          $loading   = $i < 2 ? 'eager' : 'lazy';
        ?>
          <div class="aamet-gs-slide<?php echo $is_active ? ' active' : ''; ?>" aria-hidden="<?php echo $is_active ? 'false' : 'true'; ?>">
            <?php if (!empty($s['href'])) : ?><a href="<?php echo esc_url($s['href']); ?>"><?php endif; ?>
            <img src="<?php echo esc_url($s['url']); ?>" alt="<?php echo esc_attr($s['alt']); ?>" loading="<?php echo esc_attr($loading); ?>" decoding="async">
            <?php if ($show_captions && !empty($s['caption'])) : ?>
              <div class="aamet-gs-cap"><?php echo esc_html($s['caption']); ?></div>
            <?php endif; ?>
            <?php if (!empty($s['href'])) : ?></a><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if (count($slides) > 1) : ?>
        <button type="button" class="sbtn aamet-gs-prev" data-gs-prev aria-label="<?php echo esc_attr($prev_lbl); ?>"><svg class="ic" aria-hidden="true"><use href="#i-prev"/></svg></button>
        <button type="button" class="sbtn aamet-gs-next" data-gs-next aria-label="<?php echo esc_attr($next_lbl); ?>"><svg class="ic" aria-hidden="true"><use href="#i-next"/></svg></button>
        <div class="dots" role="tablist" aria-label="<?php echo esc_attr($carousel_lbl); ?>">
          <?php foreach ($slides as $i => $s) : ?>
            <button type="button" class="dot<?php echo $i === 0 ? ' active' : ''; ?>" data-gs-dot="<?php echo (int) $i; ?>" aria-label="<?php echo esc_attr(($i + 1) . ' / ' . count($slides)); ?>"<?php echo $i === 0 ? ' aria-current="true"' : ''; ?>></button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
