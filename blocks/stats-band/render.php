<?php
/**
 * Render callback for aamet/stats-band.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$stats = [];
if (!empty($attributes['itemsJson'])) {
    $decoded = json_decode((string) $attributes['itemsJson'], true);
    if (is_array($decoded)) {
        $stats = $decoded;
    }
}
if (empty($stats)) {
    $stats = [
        ['count' => '6', 'label' => 'Gurus in Lineage', 'icon' => 'users'],
        ['count' => '9', 'label' => 'Heritage Works', 'icon' => 'scroll'],
        ['count' => '6', 'label' => 'Vocational Trades', 'icon' => 'brief'],
        ['count' => '4', 'label' => 'Learn-Swayam Streams', 'icon' => 'headphones'],
    ];
}
$wrapper_attrs = get_block_wrapper_attributes(['class' => 'statsband']);
?>
<section <?php echo $wrapper_attrs; ?>>
  <div class="wrap">
    <div class="statsgrid">
      <?php foreach ($stats as $st) : ?>
        <div class="stat">
          <div class="sic"><svg class="ic" aria-hidden="true"><use href="#i-<?php echo esc_attr($st['icon'] ?? 'music'); ?>"/></svg></div>
          <div class="cnt"><?php echo esc_html($st['count'] ?? ''); ?></div>
          <span><?php echo esc_html($st['label'] ?? ''); ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
