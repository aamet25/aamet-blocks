<?php
/**
 * Render callback for aamet/stats-band.
 * Verified Trust sitemap counters (6 / 9 / 6 / 4) with trilingual labels.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$lang  = aamet_current_lang();
$stats = [];
if (!empty($attributes['itemsJson'])) {
    $decoded = json_decode((string) $attributes['itemsJson'], true);
    if (is_array($decoded)) {
        $stats = $decoded;
    }
}
if (empty($stats)) {
    $stats = [
        [
            'count' => '6',
            'icon'  => 'users',
            'label' => aamet_pick_lang(['en' => 'Swamigals in the lineage', 'ta' => 'பரம்பரை ஸ்வாமிகள்', 'hi' => 'परंपरा के स्वामीगल'], $lang),
        ],
        [
            'count' => '9',
            'icon'  => 'scroll',
            'label' => aamet_pick_lang(['en' => 'Archived musical works', 'ta' => 'காப்பக இசைப் படைப்புகள்', 'hi' => 'अभिलेखित संगीत कृतियाँ'], $lang),
        ],
        [
            'count' => '6',
            'icon'  => 'hand',
            'label' => aamet_pick_lang(['en' => 'Vocational trades taught', 'ta' => 'தொழில் பயிற்சிகள்', 'hi' => 'व्यावसायिक प्रशिक्षण'], $lang),
        ],
        [
            'count' => '4',
            'icon'  => 'bookopen',
            'label' => aamet_pick_lang(['en' => 'Learn-Swayam streams', 'ta' => 'சுய கற்றல் பிரிவுகள்', 'hi' => 'लर्न-स्वयं धाराएँ'], $lang),
        ],
    ];
}
$columns    = (isset($attributes['columns']) && (int) $attributes['columns'] === 2) ? 2 : 4;
$show_icons = !isset($attributes['showIcons']) || (bool) $attributes['showIcons'];
$wrapper_attrs = get_block_wrapper_attributes(['class' => 'statsband']);
?>
<section <?php echo $wrapper_attrs; ?>>
  <div class="wrap statsgrid"<?php echo $columns === 2 ? ' style="grid-template-columns:repeat(2,1fr)"' : ''; ?>>
    <?php foreach ($stats as $st) : ?>
      <div class="stat">
        <?php if ($show_icons) : ?>
          <span class="sic"><svg class="ic" aria-hidden="true"><use href="#i-<?php echo esc_attr($st['icon'] ?? 'music'); ?>"/></svg></span>
        <?php endif; ?>
        <div class="cnt"><?php echo esc_html($st['count'] ?? ''); ?></div>
        <span><?php echo esc_html($st['label'] ?? ''); ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</section>
