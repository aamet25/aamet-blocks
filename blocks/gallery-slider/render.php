<?php
/**
 * Render callback for aamet/gallery-slider (Coverflow Stage).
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
$aspect        = isset($attributes['aspect']) && in_array($attributes['aspect'], ['3:4', '4:3', '1:1'], true) ? $attributes['aspect'] : '3:4';
$card_height   = isset($attributes['cardHeight']) ? max(320, min(560, (int) $attributes['cardHeight'])) : 440;
$spacing       = isset($attributes['spacing']) ? max(0.50, min(0.95, (float) $attributes['spacing'])) : 0.62;
$side_dim      = isset($attributes['sideDim']) ? max(0, min(80, (int) $attributes['sideDim'])) : 45;
$tilt          = isset($attributes['tilt']) ? max(0, min(30, (int) $attributes['tilt'])) : 0;
$reflection    = !isset($attributes['reflection']) || (bool) $attributes['reflection'];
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
        $img_title   = get_the_title($aid);
        $img_caption = wp_get_attachment_caption($aid);
        $alt         = get_post_meta($aid, '_wp_attachment_image_alt', true) ?: $img_title;
        $slides[]    = [
            'url'   => $url,
            'alt'   => $alt,
            'title' => $img_title,
            'sub'   => $img_caption ? (string) $img_caption : '',
            'href'  => $link_to_album ? $gallery_base : '',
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
            $href = $link_to_album ? ($slug ? add_query_arg('album', $slug, $gallery_base) : $gallery_base) : '';

            $photo_raw = (string) get_post_meta($pid, '_aamet_photo_ids', true);
            $pids      = array_values(array_filter(array_map('absint', explode(',', $photo_raw))));
            if (empty($pids) && has_post_thumbnail($pid)) {
                $pids = [(int) get_post_thumbnail_id($pid)];
            }
            $p_cnt      = count($pids);
            $photo_word = function_exists('aamet_pick_lang')
                ? ($p_cnt === 1
                    ? aamet_pick_lang(['en' => 'photo', 'ta' => 'புகைப்படம்', 'hi' => 'तस्वीर'], $lang)
                    : aamet_pick_lang(['en' => 'photos', 'ta' => 'புகைப்படங்கள்', 'hi' => 'तस्वीरें'], $lang))
                : ($p_cnt === 1 ? 'photo' : 'photos');
            $sub_line = trim(($date ? $date . ' · ' : '') . $p_cnt . ' ' . $photo_word);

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
                    'url'   => $url,
                    'alt'   => $alt,
                    'title' => $title,
                    'sub'   => $sub_line,
                    'href'  => $href,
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

$wrapper_attrs = get_block_wrapper_attributes(['class' => 'aamet-cf-sec']);
$carousel_lbl  = function_exists('aamet_pick_lang')
    ? aamet_pick_lang(['en' => 'Gallery highlights', 'ta' => 'படத்தொகுப்பு சிறப்பம்சங்கள்', 'hi' => 'गैलरी झलकियाँ'], $lang)
    : 'Gallery highlights';
$prev_lbl = function_exists('aamet_pick_lang')
    ? aamet_pick_lang(['en' => 'Previous photo', 'ta' => 'முந்தைய படம்', 'hi' => 'पिछली तस्वीर'], $lang)
    : 'Previous photo';
$next_lbl = function_exists('aamet_pick_lang')
    ? aamet_pick_lang(['en' => 'Next photo', 'ta' => 'அடுத்த படம்', 'hi' => 'अगली तस्वीर'], $lang)
    : 'Next photo';

$ar_css = $aspect === '4:3' ? '4/3' : ($aspect === '1:1' ? '1/1' : '3/4');
$ar_num = $aspect === '4:3' ? (4 / 3) : ($aspect === '1:1' ? 1.0 : 0.75);
$n      = count($slides);

if ($n === 1) {
    $init_offsets = [0];
} elseif ($n === 2) {
    $init_offsets = [0, 1];
} elseif ($n === 3) {
    $init_offsets = [-1, 0, 1];
} elseif ($n === 4) {
    $init_offsets = [-1, 0, 1, 2];
} else {
    $init_offsets = [-2, -1, 0, 1, 2];
}
$card_w_est = $card_height * $ar_num;
$b1         = max(0.2, 1.0 - ($side_dim / 100.0) * 0.84);
$b2         = max(0.15, 1.0 - ($side_dim / 100.0) * 1.22);
?>
<section <?php echo $wrapper_attrs; ?> style="--cf-h:<?php echo (int) $card_height; ?>px;--cf-ar:<?php echo esc_attr($ar_css); ?>;--cf-ar-n:<?php echo esc_attr(number_format($ar_num, 4, '.', '')); ?>">
  <div class="aamet-cf-glow" aria-hidden="true"></div>
  <svg class="aamet-cf-wm" aria-hidden="true"><use href="#i-music"/></svg>
  <div class="aamet-cf-stage"
       data-aamet-cf
       data-interval="<?php echo (int) $interval; ?>"
       data-aspect="<?php echo esc_attr($aspect); ?>"
       data-card-height="<?php echo (int) $card_height; ?>"
       data-spacing="<?php echo esc_attr(number_format($spacing, 2, '.', '')); ?>"
       data-side-dim="<?php echo (int) $side_dim; ?>"
       data-tilt="<?php echo (int) $tilt; ?>"
       data-reflection="<?php echo $reflection ? '1' : '0'; ?>"
       data-captions="<?php echo $show_captions ? '1' : '0'; ?>"
       data-link="<?php echo $link_to_album ? '1' : '0'; ?>"
       data-slides="<?php echo esc_attr(wp_json_encode($slides)); ?>"
       role="region"
       aria-roledescription="carousel"
       aria-label="<?php echo esc_attr($carousel_lbl); ?>"
       tabindex="0">
    <div class="aamet-cf-track">
      <?php foreach ($init_offsets as $d) :
        $s_idx     = (($d % $n) + $n) % $n;
        $s         = $slides[$s_idx];
        $abs_d     = abs($d);
        $is_center = ($d === 0);
        $tx        = $d === 0 ? 0 : (($d < 0 ? -1 : 1) * ($abs_d === 1 ? $spacing : $spacing * 1.6935) * $card_w_est);
        $sc        = $d === 0 ? 1.0 : ($abs_d === 1 ? 0.80 : 0.66);
        $ry        = ($d !== 0 && $tilt > 0) ? ($d < 0 ? $tilt : -$tilt) : 0;
        $z         = $d === 0 ? 30 : ($abs_d === 1 ? 20 : 10);
        $br        = $d === 0 ? 1.0 : ($abs_d === 1 ? $b1 : $b2);
        $op        = $d === 0 ? 1.0 : ($abs_d === 1 ? 0.92 : 0.78);
        $tf        = sprintf('translate3d(%.1Fpx,0,0) scale(%.2F)%s', $tx, $sc, $ry !== 0 ? " perspective(1000px) rotateY({$ry}deg)" : '');
        $loading   = $s_idx < 2 ? 'eager' : 'lazy';
      ?>
        <div class="aamet-cf-slot"
             data-cf-idx="<?php echo (int) $s_idx; ?>"
             data-cf-off="<?php echo (int) $d; ?>"
             style="transform:<?php echo esc_attr($tf); ?>;z-index:<?php echo (int) $z; ?>;opacity:<?php echo esc_attr(number_format($op, 2, '.', '')); ?>;filter:brightness(<?php echo esc_attr(number_format($br, 2, '.', '')); ?>)">
          <div class="aamet-cf-card"
               role="<?php echo $is_center && !empty($s['href']) ? 'link' : 'button'; ?>"
               tabindex="<?php echo $is_center ? '0' : '-1'; ?>"
               <?php if ($is_center) : ?>aria-current="true"<?php endif; ?>
               aria-label="<?php echo esc_attr($s['title']); ?>">
            <img src="<?php echo esc_url($s['url']); ?>" alt="<?php echo esc_attr($s['alt']); ?>" loading="<?php echo esc_attr($loading); ?>" decoding="async">
            <?php if ($show_captions && (!empty($s['title']) || !empty($s['sub']))) : ?>
              <div class="aamet-cf-cap">
                <?php if (!empty($s['title'])) : ?><div class="aamet-cf-title"><?php echo esc_html($s['title']); ?></div><?php endif; ?>
                <?php if (!empty($s['sub'])) : ?><div class="aamet-cf-sub"><?php echo esc_html($s['sub']); ?></div><?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
          <?php if ($reflection) : ?>
            <div class="aamet-cf-refl" aria-hidden="true">
              <img src="<?php echo esc_url($s['url']); ?>" alt="" loading="<?php echo esc_attr($loading); ?>" decoding="async">
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if ($n > 1) : ?>
      <button type="button" class="aamet-cf-arrow aamet-cf-prev" data-cf-prev aria-label="<?php echo esc_attr($prev_lbl); ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="15 18 9 12 15 6" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </button>
      <button type="button" class="aamet-cf-arrow aamet-cf-next" data-cf-next aria-label="<?php echo esc_attr($next_lbl); ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="9 18 15 12 9 6" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </button>
      <div class="aamet-cf-dots" role="tablist" aria-label="<?php echo esc_attr($carousel_lbl); ?>">
        <?php foreach ($slides as $i => $s) : ?>
          <button type="button" class="aamet-cf-dot<?php echo $i === 0 ? ' active' : ''; ?>" data-cf-dot="<?php echo (int) $i; ?>" aria-label="<?php echo esc_attr(($i + 1) . ' / ' . $n); ?>"<?php echo $i === 0 ? ' aria-current="true"' : ''; ?>></button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
