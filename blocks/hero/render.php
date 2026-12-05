<?php
/**
 * Render callback for aamet/hero.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$masthead      = isset($attributes['masthead']) ? $attributes['masthead'] : 'overlay';
$autoplay      = !isset($attributes['autoplay']) || (bool) $attributes['autoplay'];
$autoplay_secs = isset($attributes['autoplaySeconds']) ? max(3, min(20, (int) $attributes['autoplaySeconds'])) : 5;
$show_dots     = !isset($attributes['showDots']) || (bool) $attributes['showDots'];
$show_arrows   = !isset($attributes['showArrows']) || (bool) $attributes['showArrows'];
$slides   = [];
if (!empty($attributes['slidesJson'])) {
    $decoded = json_decode((string) $attributes['slidesJson'], true);
    if (is_array($decoded)) {
        $slides = $decoded;
    }
}
if (empty($slides)) {
    $lang = aamet_current_lang();
    $slide_posts = get_posts([
        'post_type'      => 'aamet_slide',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => ['menu_order' => 'ASC', 'ID' => 'ASC'],
    ]);
    if (!empty($slide_posts)) {
        foreach ($slide_posts as $sp) {
            $pid = (int) $sp->ID;
            $pick_meta = function ($prefix) use ($pid, $lang) {
                $en = (string) get_post_meta($pid, "{$prefix}_en", true);
                if ($lang === 'ta' || $lang === 'hi') {
                    $loc = (string) get_post_meta($pid, "{$prefix}_{$lang}", true);
                    if ($loc !== '') return $loc;
                }
                return $en;
            };
            $tag_txt  = $pick_meta('_aamet_slide_tag') ?: $sp->post_title;
            $head_txt = $pick_meta('_aamet_slide_headline');
            $lead_txt = $pick_meta('_aamet_slide_lead');
            $img_url  = get_the_post_thumbnail_url($pid, 'full') ?: '';
            $slides[] = [
                'label' => trim($tag_txt . ($head_txt ? ' — ' . $head_txt : '') . ($lead_txt ? ' — ' . $lead_txt : '')),
                'image' => $img_url,
                'link'  => (string) get_post_meta($pid, '_aamet_slide_link', true),
                'bg1'   => (string) (get_post_meta($pid, '_aamet_slide_bg1', true) ?: '#0C1838'),
                'bg2'   => (string) (get_post_meta($pid, '_aamet_slide_bg2', true) ?: '#14265C'),
                'glyph' => (string) (get_post_meta($pid, '_aamet_slide_glyph', true) ?: 'music'),
            ];
        }
    }
}
if (empty($slides)) {
    $lang = aamet_current_lang();
    $slide_copy = [
        [
            'tag'  => ['en' => 'Guru Lineage', 'ta' => 'குரு பரம்பரை', 'hi' => 'गुरु परंपरा'],
            'h'    => ['en' => 'A living lineage of music, devotion and service', 'ta' => 'இசை, பக்தி, சேவையின் உயிருள்ள பரம்பரை', 'hi' => 'संगीत, भक्ति और सेवा की जीवित परंपरा'],
            'lead' => ['en' => 'Six Swamigals, one unbroken stream — from Arutguru Acchuthadasar to the present day.', 'ta' => 'ஆறு ஸ்வாமிகள், ஒரே தொடர்ச்சி — அருட்குரு அச்சுததாசர் முதல் இன்று வரை.', 'hi' => 'छह स्वामीगल, एक अखंड धारा — अरुत्गुरु अच्चुतदासर से आज तक।'],
            'bg1'  => '#0C1838', 'bg2' => '#14265C', 'glyph' => 'music',
        ],
        [
            'tag'  => ['en' => 'Music Education', 'ta' => 'இசைக் கல்வி', 'hi' => 'संगीत शिक्षा'],
            'h'    => ['en' => 'Learn Carnatic and Tamil music — freely, for everyone', 'ta' => 'தமிழ் இசையை இலவசமாகக் கற்றுக்கொள்ளுங்கள்', 'hi' => 'कर्नाटक एवं तमिल संगीत — सबके लिए निःशुल्क'],
            'lead' => ['en' => 'Open programmes, self-study modules, recordings and lectures through Learn-Swayam.', 'ta' => 'திறந்த பாடத்திட்டங்கள், சுய கற்றல் தொகுதிகள், பதிவுகள், விரிவுரைகள்.', 'hi' => 'खुले पाठ्यक्रम, स्व-अध्ययन मॉड्यूल, रिकॉर्डिंग एवं व्याख्यान।'],
            'bg1'  => '#3D0F16', 'bg2' => '#7A1F2B', 'glyph' => 'veena',
        ],
        [
            'tag'  => ['en' => 'Inclusion & Rehabilitation', 'ta' => 'உள்ளடக்கம் & மறுவாழ்வு', 'hi' => 'समावेशन एवं पुनर्वास'],
            'h'    => ['en' => 'Music as therapy, skill as dignity', 'ta' => 'இசை சிகிச்சையாக, திறன் மாண்பாக', 'hi' => 'संगीत चिकित्सा के रूप में, कौशल गरिमा के रूप में'],
            'lead' => ['en' => 'Braille notes, recordings, therapies and six vocational trades for VI / PWD learners.', 'ta' => 'பிரெயில் குறிப்புகள், பதிவுகள், சிகிச்சைகள், ஆறு தொழில் பயிற்சிகள்.', 'hi' => 'ब्रेल नोट्स, रिकॉर्डिंग, चिकित्सा और छह व्यावसायिक प्रशिक्षण।'],
            'bg1'  => '#062A33', 'bg2' => '#0E5561', 'glyph' => 'lotus',
        ],
    ];
    $hero_cfg = function_exists('aamet_get_content') ? (aamet_get_content()['hero'] ?? []) : [];
    foreach ($slide_copy as $idx => $sc) {
        $cfg_item = isset($hero_cfg[$idx]) && is_array($hero_cfg[$idx]) ? $hero_cfg[$idx] : [];
        $tag_txt  = !empty($cfg_item['tag']) ? aamet_pick_lang($cfg_item['tag'], $lang) : aamet_pick_lang($sc['tag'], $lang);
        $slides[] = [
            'label' => $tag_txt . ' — ' . aamet_pick_lang($sc['h'], $lang) . ' — ' . aamet_pick_lang($sc['lead'], $lang),
            'image' => $cfg_item['image'] ?? '',
            'bg1'   => $sc['bg1'],
            'bg2'   => $sc['bg2'],
            'glyph' => $sc['glyph'],
        ];
    }
}
$aamet_id      = aamet_get_identity();
$wrapper_attrs = get_block_wrapper_attributes(['class' => 'herowrap']);
$follow_label  = aamet_pick_lang(['en' => 'Trust social media', 'ta' => 'அறக்கட்டளை சமூக ஊடகங்கள்', 'hi' => 'ट्रस्ट सोशल मीडिया']);
?>
<section <?php echo $wrapper_attrs; ?> id="s1" data-aamet-hero data-autoplay="<?php echo $autoplay ? '1' : '0'; ?>" data-autoplay-seconds="<?php echo (int) $autoplay_secs; ?>">
  <?php if ($masthead === 'overlay') :
    $hero_home_url  = function_exists('pll_home_url') ? pll_home_url(aamet_current_lang()) : home_url('/');
    $hero_aria      = 'Home — ' . ($aamet_id['name_en'] ?: 'Arutguru Acchuthadasar Musical & Educational Trust');
  ?>
  <a class="hero-mast" href="<?php echo esc_url($hero_home_url); ?>" aria-label="<?php echo esc_attr($hero_aria); ?>">
    <span class="hm-logowrap">
      <img src="<?php echo esc_url($aamet_id['logo_ta']); ?>" alt="Arutguru Acchuthadasar Trust logo (Tamil)" width="92" height="92" decoding="async" fetchpriority="high" onerror="this.style.visibility='hidden'">
      <span class="hm-cap ta" lang="ta"><span class="reg-l">பதிவு எண்: </span><span class="reg-n">1751/2025</span></span>
    </span>
    <span class="hm-stack">
      <span class="hm-ta ta" lang="ta"><?php echo esc_html($aamet_id['name_ta']); ?></span>
      <h1 class="hm-en"><?php echo esc_html(strtoupper(preg_replace('/\s*&\s*/', ' AND ', $aamet_id['name_en']))); ?></h1>
      <span class="hm-hi hi" lang="hi"><?php echo esc_html($aamet_id['name_hi']); ?></span>
    </span>
    <span class="hm-logowrap">
      <img src="<?php echo esc_url($aamet_id['logo_en']); ?>" alt="Arutguru Acchuthadasar Trust logo (English)" width="92" height="92" decoding="async" fetchpriority="high" onerror="this.style.visibility='hidden'">
      <span class="hm-cap"><span class="reg-l">Reg. No. </span><span class="reg-n">1751/2025</span></span>
    </span>
  </a>
  <?php endif; ?>

  <div class="slider" id="slider" role="region" aria-roledescription="carousel" aria-label="Trust highlights" tabindex="0">
    <?php foreach ($slides as $i => $s) :
      $active = $i === 0 ? ' active' : '';
      $img    = $s['image'] ?? '';
      $label  = $s['label'] ?? ('Slide ' . ($i + 1));
      $bg1    = $s['bg1'] ?? '#0C1838';
      $bg2    = $s['bg2'] ?? '#14265C';
    ?>
      <div class="slide<?php echo $active; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr('Slide ' . ($i + 1)); ?>">
        <span class="sr-only"><?php echo esc_html($label); ?></span>
        <div class="scene">
          <?php if (!empty($s['link'])) : ?><a href="<?php echo esc_url($s['link']); ?>" style="display:block;width:100%;height:100%"><?php endif; ?>
          <?php if ($img) : ?>
            <img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($label); ?>">
          <?php else : ?>
            <svg viewBox="0 0 1920 720" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet">
              <defs><linearGradient id="hs<?php echo (int) $i; ?>" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="<?php echo esc_attr($bg1); ?>"/><stop offset="100%" stop-color="<?php echo esc_attr($bg2); ?>"/></linearGradient></defs>
              <rect width="1920" height="720" fill="url(#hs<?php echo (int) $i; ?>)"/>
              <circle cx="1600" cy="120" r="320" fill="#ffffff" fill-opacity="0.06"/>
              <circle cx="240" cy="610" r="240" fill="#F0B429" fill-opacity="0.08"/>
            </svg>
          <?php endif; ?>
          <?php if (!empty($s['link'])) : ?></a><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <?php if ($show_dots) : ?>
    <div class="dots" id="dots">
      <?php foreach ($slides as $i => $s) : ?>
        <button type="button" class="dot<?php echo $i === 0 ? ' active' : ''; ?>" data-slide="<?php echo (int) $i; ?>" aria-label="Go to slide <?php echo (int) ($i + 1); ?>"></button>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($show_arrows) : ?>
    <div class="slider-ctrl">
      <button type="button" class="sbtn" data-hero-act="prev" aria-label="Previous slide"><svg class="ic" aria-hidden="true"><use href="#i-prev"/></svg></button>
      <button type="button" class="sbtn" data-hero-act="next" aria-label="Next slide"><svg class="ic" aria-hidden="true"><use href="#i-next"/></svg></button>
    </div>
    <?php endif; ?>
  </div>

  <div class="rail-mobile" role="navigation" aria-label="<?php echo esc_attr($follow_label); ?>"></div>
</section>
