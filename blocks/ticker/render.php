<?php
/**
 * Render callback for aamet/ticker.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$items = [];
if (!empty($attributes['itemsJson'])) {
    $decoded = json_decode((string) $attributes['itemsJson'], true);
    if (is_array($decoded)) {
        $items = $decoded;
    }
}
if (empty($items)) {
    $items = [
        ['tag' => 'Admissions', 'text' => 'Free Carnatic & Tamil Music Classes — In-person registration open at Lawspet Trust office.'],
        ['tag' => 'Learn-Swayam', 'text' => 'Public audio lessons & Tamil-Sanskrit heritage archives available without login.'],
        ['tag' => 'Inclusion', 'text' => 'VI / PWD rehabilitation & vocational training programmes ongoing.'],
    ];
}
$see_all = !empty($attributes['seeAllUrl']) ? $attributes['seeAllUrl'] : home_url('/notifications/');
$wrapper_attrs = get_block_wrapper_attributes(['class' => 'flashwrap']);
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-ticker>
  <div class="flashbar" role="region" aria-label="Flash News">
    <div class="flash-label">Flash News</div>
    <div class="ticker">
      <div class="ticker-track">
        <?php for ($copy = 0; $copy < 2; $copy++) : ?>
          <?php foreach ($items as $it) :
            $tag  = is_array($it) ? ($it['tag'] ?? '') : '';
            $text = is_array($it) ? ($it['text'] ?? '') : (string) $it;
          ?>
            <span><?php if ($tag) : ?><b><?php echo esc_html($tag); ?>:</b> <?php endif; ?><?php echo esc_html($text); ?></span>
          <?php endforeach; ?>
        <?php endfor; ?>
      </div>
    </div>
    <div class="flash-ctrl">
      <button type="button" class="fbtn" data-ticker-toggle aria-label="Pause ticker" aria-pressed="false"><svg class="ic" aria-hidden="true"><use href="#i-pause"/></svg></button>
      <a class="fbtn" href="<?php echo esc_url($see_all); ?>" aria-label="See all notifications"><svg class="ic" aria-hidden="true"><use href="#i-next"/></svg></a>
    </div>
  </div>
</div>
