<?php
/**
 * Render callback for aamet/hero.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$masthead = isset($attributes['masthead']) ? $attributes['masthead'] : 'overlay';
$slides   = [];
if (!empty($attributes['slidesJson'])) {
    $decoded = json_decode((string) $attributes['slidesJson'], true);
    if (is_array($decoded)) {
        $slides = $decoded;
    }
}
if (empty($slides)) {
    $palettes = [
        ['bg1' => '#16384d', 'bg2' => '#1E4FA3', 'glyph' => 'music'],
        ['bg1' => '#14265C', 'bg2' => '#369cbb', 'glyph' => 'lotus'],
        ['bg1' => '#7A1F2B', 'bg2' => '#16384d', 'glyph' => 'heart'],
    ];
    $hero_cfg = function_exists('aamet_get_content') ? (aamet_get_content()['hero'] ?? []) : [];
    if (!empty($hero_cfg) && is_array($hero_cfg)) {
        foreach ($hero_cfg as $idx => $hs) {
            $pal = $palettes[$idx % count($palettes)];
            $lbl = !empty($hs['tag']) ? aamet_pick_lang($hs['tag']) : '';
            $slides[] = [
                'label' => $lbl ?: ('Slide ' . ($idx + 1)),
                'image' => $hs['image'] ?? '',
                'bg1'   => $pal['bg1'],
                'bg2'   => $pal['bg2'],
                'glyph' => $pal['glyph'],
            ];
        }
    } else {
        $slides = [
            ['label' => 'Guru Lineage & Carnatic Music Education', 'bg1' => '#16384d', 'bg2' => '#1E4FA3', 'glyph' => 'music'],
            ['label' => 'Free Carnatic & Tamil Music School — Lawspet, Puducherry', 'bg1' => '#14265C', 'bg2' => '#369cbb', 'glyph' => 'lotus'],
            ['label' => 'VI / PWD Inclusion, Rehabilitation & Vocational Training', 'bg1' => '#7A1F2B', 'bg2' => '#16384d', 'glyph' => 'heart'],
        ];
    }
}
$aamet_id = aamet_get_identity();
$wrapper_attrs = get_block_wrapper_attributes(['class' => 'herowrap']);
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-hero>
  <?php if ($masthead === 'overlay') : ?>
  <div class="hero-mast">
    <div style="text-align:center">
      <img src="<?php echo esc_url($aamet_id['logo_ta']); ?>" alt="Arutguru Acchuthadasar Trust logo (Tamil)" width="92" height="92" onerror="this.remove()">
      <div class="hm-reg ta"><?php echo esc_html($aamet_id['reg_ta']); ?></div>
    </div>
    <div class="hm-stack">
      <span class="hm-ta ta"><?php echo esc_html($aamet_id['name_ta']); ?></span>
      <p class="hm-en"><?php echo esc_html($aamet_id['name_en']); ?></p>
      <span class="hm-hi hi"><?php echo esc_html($aamet_id['name_hi']); ?></span>
    </div>
    <div style="text-align:center">
      <img src="<?php echo esc_url($aamet_id['logo_en']); ?>" alt="Arutguru Acchuthadasar Trust logo (English)" width="92" height="92" onerror="this.remove()">
      <div class="hm-reg"><?php echo esc_html($aamet_id['reg_en']); ?></div>
    </div>
  </div>
  <?php endif; ?>

  <div class="slider" role="region" aria-roledescription="carousel" aria-label="Featured Trust highlights">
    <?php foreach ($slides as $i => $s) :
      $active = $i === 0 ? ' active' : '';
      $img    = $s['image'] ?? '';
      $label  = $s['label'] ?? ('Slide ' . ($i + 1));
      $bg1    = $s['bg1'] ?? '#16384d';
      $bg2    = $s['bg2'] ?? '#1E4FA3';
    ?>
      <div class="slide<?php echo $active; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr($label); ?>">
        <span class="sr-only"><?php echo esc_html($label); ?></span>
        <div class="scene">
          <?php if ($img) : ?>
            <img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($label); ?>">
          <?php else : ?>
            <svg viewBox="0 0 1920 720" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet">
              <defs><linearGradient id="hs<?php echo (int) $i; ?>" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="<?php echo esc_attr($bg1); ?>"/><stop offset="100%" stop-color="<?php echo esc_attr($bg2); ?>"/></linearGradient></defs>
              <rect width="1920" height="720" fill="url(#hs<?php echo (int) $i; ?>)"/>
              <circle cx="1600" cy="180" r="240" fill="#F0B429" fill-opacity="0.1"/>
              <circle cx="320" cy="580" r="280" fill="#ffffff" fill-opacity="0.06"/>
            </svg>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="dots" role="tablist" aria-label="Choose a slide">
      <?php foreach ($slides as $i => $s) : ?>
        <button type="button" class="dot<?php echo $i === 0 ? ' active' : ''; ?>" data-slide="<?php echo (int) $i; ?>" aria-label="Slide <?php echo (int) ($i + 1); ?>" aria-pressed="<?php echo $i === 0 ? 'true' : 'false'; ?>"></button>
      <?php endforeach; ?>
    </div>

    <div class="slider-ctrl">
      <button type="button" class="sbtn" data-hero-act="prev" aria-label="Previous slide"><svg class="ic" aria-hidden="true"><use href="#i-prev"/></svg></button>
      <button type="button" class="sbtn" data-hero-act="toggle" aria-label="Pause slideshow" aria-pressed="false"><svg class="ic" aria-hidden="true"><use href="#i-pause"/></svg></button>
      <button type="button" class="sbtn" data-hero-act="next" aria-label="Next slide"><svg class="ic" aria-hidden="true"><use href="#i-next"/></svg></button>
    </div>
  </div>
</div>
