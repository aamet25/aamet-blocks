<?php
/**
 * Render callback for aamet/ticker.
 * Always-on seamless dual-copy marquee (hover/focus pause only, no pause button).
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$lang  = aamet_current_lang();
$items = [];

$cat_labels = [
    'events'      => aamet_pick_lang(['en' => 'Programmes & Events', 'ta' => 'நிகழ்ச்சிகள் & விழாக்கள்', 'hi' => 'कार्यक्रम एवं आयोजन'], $lang),
    'releases'    => aamet_pick_lang(['en' => 'Learn-Swayam Releases', 'ta' => 'லேர்ன்-ஸ்வயம் வெளியீடுகள்', 'hi' => 'लर्न-स्वयं रिलीज़'], $lang),
    'recruitment' => aamet_pick_lang(['en' => 'Recruitment', 'ta' => 'பணியமர்த்தல்', 'hi' => 'भर्ती'], $lang),
    'admissions'  => aamet_pick_lang(['en' => 'Admissions', 'ta' => 'சேர்க்கைகள்', 'hi' => 'प्रवेश'], $lang),
    'tender'      => aamet_pick_lang(['en' => 'Tender', 'ta' => 'ஒப்பந்தப்புள்ளி', 'hi' => 'निविदा'], $lang),
    'circulars'   => aamet_pick_lang(['en' => 'Circulars & News', 'ta' => 'சுற்றறிக்கைகள் & செய்திகள்', 'hi' => 'परिपत्र एवं समाचार'], $lang),
];

$q = new WP_Query([
    'post_type'      => 'aamet_notice',
    'post_status'    => 'publish',
    'posts_per_page' => 6,
    'meta_key'       => '_aamet_notice_date',
    'orderby'        => ['meta_value' => 'DESC', 'ID' => 'DESC'],
    'no_found_rows'  => true,
]);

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
        $title = preg_replace('/^Demo\s*[—–-]\s*/u', '', $title);
        $cat   = get_post_meta($pid, '_aamet_notice_cat', true) ?: 'events';
        $date  = get_post_meta($pid, '_aamet_notice_date', true) ?: get_the_date('Y-m-d');
        $items[] = [
            'tag'  => ($cat_labels[$cat] ?? ucfirst($cat)) . ' (' . $date . ')',
            'text' => $title,
        ];
    }
    wp_reset_postdata();
}

if (empty($items) && !empty($attributes['itemsJson'])) {
    $decoded = json_decode((string) $attributes['itemsJson'], true);
    if (is_array($decoded)) {
        $items = $decoded;
    }
}

$flash_lbl     = aamet_pick_lang(['en' => 'Flash News', 'ta' => 'அண்மைய செய்தி', 'hi' => 'ताज़ा समाचार'], $lang);
$view_all_lbl  = aamet_pick_lang(['en' => 'View all notifications →', 'ta' => 'அனைத்து அறிவிப்புகள் →', 'hi' => 'सभी सूचनाएँ देखें →'], $lang);
$see_all       = !empty($attributes['seeAllUrl']) ? $attributes['seeAllUrl'] : home_url('/notifications/');
$wrapper_attrs = get_block_wrapper_attributes(['class' => 'flashwrap']);
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-ticker>
  <div class="flashbar" role="region" aria-label="<?php echo esc_attr($flash_lbl); ?>">
    <span class="flash-label"><?php echo esc_html($flash_lbl); ?></span>
    <div class="ticker" id="ticker">
      <div class="ticker-track" id="tickerTrack">
        <?php for ($copy = 0; $copy < 2; $copy++) : ?>
          <?php foreach ($items as $it) :
            $tag  = is_array($it) ? ($it['tag'] ?? '') : '';
            $text = is_array($it) ? ($it['text'] ?? '') : (string) $it;
          ?>
            <span<?php echo $copy === 1 ? ' aria-hidden="true"' : ''; ?>><?php if ($tag) : ?><b><?php echo esc_html($tag); ?>:</b> <?php endif; ?><?php echo esc_html($text); ?></span>
          <?php endforeach; ?>
        <?php endfor; ?>
      </div>
    </div>
    <span class="flash-ctrl">
      <a class="fbtn" href="<?php echo esc_url($see_all); ?>" aria-label="<?php echo esc_attr($view_all_lbl); ?>"><svg class="ic" aria-hidden="true"><use href="#i-arrow"/></svg></a>
    </span>
  </div>
</div>
