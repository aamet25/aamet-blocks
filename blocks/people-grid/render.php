<?php
/**
 * Render callback for aamet/people-grid.
 * Variants: gurus | gurus-strip | authorities | faculty | faculty-strip
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$variant  = isset($attributes['variant']) ? $attributes['variant'] : 'gurus';
$order_by = (isset($attributes['order']) && $attributes['order'] === 'title') ? ['title' => 'ASC', 'ID' => 'ASC'] : ['menu_order' => 'ASC', 'ID' => 'ASC'];
$limit    = isset($attributes['limit']) && (int) $attributes['limit'] > 0 ? (int) $attributes['limit'] : -1;
$lang     = aamet_current_lang();
$items   = [];

if (!empty($attributes['itemsJson'])) {
    $decoded = json_decode((string) $attributes['itemsJson'], true);
    if (is_array($decoded)) {
        $items = $decoded;
    }
}

$img_uri = get_template_directory_uri() . '/assets/img';
if (empty($items) && ($variant === 'faculty' || $variant === 'faculty-strip')) {
    $fac_posts = get_posts([
        'post_type'      => 'aamet_faculty',
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'orderby'        => $order_by,
    ]);
    if (!empty($fac_posts)) {
        foreach ($fac_posts as $fp) {
            $pid     = (int) $fp->ID;
            $fn_en   = $fp->post_title === '[TBC]' ? '' : $fp->post_title;
            $fn_loc  = ($lang === 'ta' || $lang === 'hi') ? (string) get_post_meta($pid, "_aamet_name_{$lang}", true) : '';
            $fname   = $fn_loc !== '' ? $fn_loc : $fn_en;
            $qual_en = (string) get_post_meta($pid, '_aamet_fac_qual_en', true);
            $qual_lo = ($lang === 'ta' || $lang === 'hi') ? (string) get_post_meta($pid, "_aamet_fac_qual_{$lang}", true) : '';
            $qual    = $qual_lo !== '' ? $qual_lo : $qual_en;
            $photo   = get_the_post_thumbnail_url($pid, 'large') ?: '';
            $items[] = [
                'name'    => $fname,
                'subject' => (string) get_post_meta($pid, '_aamet_fac_subject', true),
                'meta'    => $qual,
                'photo'   => $photo,
            ];
        }
    }
} elseif (empty($items) && in_array($variant, ['gurus', 'gurus-grid', 'gurus-strip'], true)) {
    $guru_posts = get_posts([
        'post_type'      => 'aamet_guru',
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'orderby'        => $order_by,
    ]);
    if (!empty($guru_posts)) {
        $bio_of_lbl = aamet_pick_lang(['en' => 'Biography', 'ta' => 'வாழ்க்கை வரலாறு', 'hi' => 'जीवन परिचय'], $lang);
        $as_supplied_lbl = aamet_pick_lang([
            'en' => 'As supplied by the Trust (Tamil)',
            'ta' => 'அறக்கட்டளையால் வழங்கப்பட்ட விவரம் (தமிழ்)',
            'hi' => 'ट्रस्ट द्वारा प्रदत्त विवरण (तमिल)',
        ], $lang);
        foreach ($guru_posts as $gp) {
            $pid     = (int) $gp->ID;
            $gname   = $gp->post_title;
            if ($lang === 'ta' || $lang === 'hi') {
                $loc_n = (string) get_post_meta($pid, "_aamet_name_{$lang}", true);
                if ($loc_n !== '') $gname = $loc_n;
            }
            $bio_en = (string) get_post_meta($pid, '_aamet_bio_en', true);
            $bio    = ($lang === 'ta' || $lang === 'hi') ? ((string) get_post_meta($pid, "_aamet_bio_{$lang}", true) ?: $bio_en) : $bio_en;
            $photo  = get_the_post_thumbnail_url($pid, 'large') ?: '';
            if (!$photo) {
                $def = (string) get_post_meta($pid, '_aamet_default_photo', true);
                if ($def) $photo = (strpos($def, 'http') === 0) ? $def : (get_template_directory_uri() . '/' . ltrim($def, '/'));
            }
            $row = [
                'name'       => $gname,
                'photo'      => $photo,
                'bio'        => $bio,
                'bioOfLabel' => $bio_of_lbl,
            ];
            $facts_raw = (string) get_post_meta($pid, '_aamet_guru_facts_json', true);
            $facts_arr = $facts_raw ? json_decode($facts_raw, true) : null;
            if (is_array($facts_arr) && !empty($facts_arr)) {
                $mapped = [];
                foreach ($facts_arr as $fc) {
                    $lbl = ($lang === 'ta' || $lang === 'hi') ? ($fc["lbl_{$lang}"] ?? $fc['lbl_en'] ?? '') : ($fc['lbl_en'] ?? '');
                    $val = ($lang === 'ta' || $lang === 'hi') ? ($fc["val_{$lang}"] ?? $fc['val_en'] ?? '') : ($fc['val_en'] ?? '');
                    $mapped[] = ['lbl' => $lbl, 'val' => $val, 'warn' => !empty($fc['warn'])];
                }
                $row['facts']           = $mapped;
                $row['asSuppliedLabel'] = $as_supplied_lbl;
                $row['tamilVerbatim']   = (string) get_post_meta($pid, '_aamet_guru_tamil_verbatim', true);
            }
            $items[] = $row;
        }
    }
}
if (empty($items) && function_exists('aamet_get_content')) {
    $content = aamet_get_content();
    if ($variant === 'authorities' && !empty($content['authorities'])) {
        // OWNER LOCK: 4 office cards only (no Legal Advisor / ICC / Board / GB).
        $allowed_auth = ['auth1', 'auth2', 'adminOfficer', 'financeOfficer'];
        foreach ($content['authorities'] as $au) {
            $k = $au['key'] ?? '';
            if (!in_array($k, $allowed_auth, true)) {
                continue;
            }
            $items[] = [
                'name'  => $au['name'] ?? '',
                'role'  => isset($au['role']) ? aamet_pick_lang($au['role'], $lang) : '',
                'photo' => $au['photo'] ?? '',
            ];
        }
    } elseif (($variant === 'faculty' || $variant === 'faculty-strip') && !empty($content['faculty'])) {
        foreach ($content['faculty'] as $fa) {
            $items[] = [
                'name'    => !empty($fa['name']) ? $fa['name'] : '',
                'subject' => $fa['subject'] ?? '',
                'meta'    => $fa['qual'] ?? '',
                'photo'   => $fa['photo'] ?? '',
            ];
        }
    } elseif (!empty($content['gurus'])) {
        $bio_of_lbl = aamet_pick_lang(['en' => 'Biography', 'ta' => 'வாழ்க்கை வரலாறு', 'hi' => 'जीवन परिचय'], $lang);
        $as_supplied_lbl = aamet_pick_lang([
            'en' => 'As supplied by the Trust (Tamil)',
            'ta' => 'அறக்கட்டளையால் வழங்கப்பட்ட விவரம் (தமிழ்)',
            'hi' => 'ट्रस्ट द्वारा प्रदत्त विवरण (तमिल)',
        ], $lang);
        $ganesan_facts = [
            ['lbl' => aamet_pick_lang(['en' => 'Birth name', 'ta' => 'இயற்பெயர்', 'hi' => 'मूल नाम'], $lang), 'val' => aamet_pick_lang(['en' => 'Ganesan', 'ta' => 'கணேசன்', 'hi' => 'गणेशन'], $lang)],
            ['lbl' => aamet_pick_lang(['en' => 'Special name', 'ta' => 'சிறப்புப் பெயர்', 'hi' => 'विशेष नाम'], $lang), 'val' => aamet_pick_lang(['en' => 'Ganapathi', 'ta' => 'கணபதி', 'hi' => 'गणपति'], $lang)],
            ['lbl' => aamet_pick_lang(['en' => 'Parents', 'ta' => 'பெற்றோர்', 'hi' => 'माता-पिता'], $lang), 'val' => aamet_pick_lang(['en' => 'Raju & Santha Ammal', 'ta' => 'ராஜூ, சாந்தா அம்மாள்', 'hi' => 'राजू और शांता अम्माल'], $lang)],
            ['lbl' => aamet_pick_lang(['en' => 'Born', 'ta' => 'பிறந்த நாள்', 'hi' => 'जन्म तिथि'], $lang), 'val' => aamet_pick_lang(['en' => '13 Feb 1969', 'ta' => '13.2.1969', 'hi' => '13 फ़रवरी 1969'], $lang)],
            ['lbl' => aamet_pick_lang(['en' => 'Birthplace', 'ta' => 'பிறந்த ஊர்', 'hi' => 'जन्म स्थान'], $lang), 'val' => aamet_pick_lang(['en' => 'Nallatrur', 'ta' => 'நல்லாற்றுார்', 'hi' => 'नल्लात्रूर'], $lang), 'warn' => true],
            ['lbl' => aamet_pick_lang(['en' => 'Spouse', 'ta' => 'மனைவி', 'hi' => 'जीवनसाथी'], $lang), 'val' => aamet_pick_lang(['en' => 'Renuka Ammal', 'ta' => 'ரேணுகா அம்மா', 'hi' => 'रेणुका अम्माल'], $lang)],
            ['lbl' => aamet_pick_lang(['en' => 'Children', 'ta' => 'பிள்ளைகள்', 'hi' => 'संतान'], $lang), 'val' => aamet_pick_lang(['en' => 'Prasanna Kumar & Guru Prasad', 'ta' => 'பிரசன்ன குமார், குரு பிரசாத்', 'hi' => 'प्रसन्न कुमार और गुरु प्रसाद'], $lang)],
            ['lbl' => aamet_pick_lang(['en' => 'Profession', 'ta' => 'பணி', 'hi' => 'व्यवसाय'], $lang), 'val' => aamet_pick_lang(['en' => 'Teacher', 'ta' => 'ஆசிரியர்', 'hi' => 'शिक्षक'], $lang)],
            ['lbl' => aamet_pick_lang(['en' => 'Guru', 'ta' => 'குரு', 'hi' => 'गुरु'], $lang), 'val' => aamet_pick_lang(['en' => 'Sadhguru Mahan Sri Ganapathy Swamigal', 'ta' => 'சத்குரு மகான் ஸ்ரீ கணபதி சுவாமிகள்', 'hi' => 'सद्गुरु महान श्री गणपति स्वामीगल'], $lang)],
            ['lbl' => aamet_pick_lang(['en' => 'Initiation', 'ta' => 'தீட்சை பெற்ற நாள்', 'hi' => 'दीक्षा दिवस'], $lang), 'val' => aamet_pick_lang(['en' => '19 Jun 1997, Arumbathapuram, Puducherry', 'ta' => '19.6.1997, அரும்பார்த்தபுரம், புதுச்சேரி', 'hi' => '19 जून 1997, अरुम्बाथपुरम, पुदुचेरी'], $lang)],
            ['lbl' => aamet_pick_lang(['en' => 'Jeeva samadhi', 'ta' => 'ஜீவ சமாதி அடைந்த நாள்', 'hi' => 'जीव समाधि दिवस'], $lang), 'val' => aamet_pick_lang(['en' => '19 Jan 2016 (Thai month, Karthigai star)', 'ta' => '19.1.2016 (தை மாதம், கார்த்திகை நட்சத்திரம்)', 'hi' => '19 जनवरी 2016 (थाई मास, कार्तिगई नक्षत्र)'], $lang)],
            ['lbl' => aamet_pick_lang(['en' => 'Samadhi place', 'ta' => 'ஜீவ சமாதி அமைவிடம்', 'hi' => 'समाधि स्थल'], $lang), 'val' => aamet_pick_lang(['en' => 'Sri Saranam, Nallavur', 'ta' => 'ஸ்ரீ சரணம், நல்லாவூர்', 'hi' => 'श्री शरणम्, नल्लावूर'], $lang), 'warn' => true],
        ];
        $ganesan_tamil = "பெயர் : கணேசன்\nசிறப்புப் பெயர் : கணபதி\nபெற்றோர் : ராஜூ, சாந்தா அம்மாள்\nபிறந்த நாள் : 13.2.1969\nபிறந்த ஊர் : நல்லாற்றுார்\nமனைவி : ரேணுகா அம்மா\nபிள்ளைகள் : பிரசன்ன குமார், குரு பிரசாத்\nபணி : ஆசிரியர்\nகுரு : சத்குரு மகான் ஸ்ரீ கணபதி சுவாமிகள்\nதீட்சை பெற்ற நாள் : 19.6.1997, அரும்பார்த்தபுரம், புதுச்சேரி\nஜீவ சமாதி அடைந்த நாள் : 19.1.2016 (தை மாதம், கார்த்திகை நட்சத்திரம்)\nஜீவ சமாதி அமைவிடம் : ஸ்ரீ சரணம், நல்லாவூர்";

        foreach ($content['gurus'] as $gi => $gu) {
            $bio = !empty($gu['bio']) ? aamet_pick_lang($gu['bio'], $lang) : '';
            if ($bio === '' && !empty($gu['note'])) {
                $bio = (string) $gu['note'];
            }
            $row = [
                'name'       => $gu['name'] ?? '',
                'photo'      => $gu['photo'] ?? '',
                'bio'        => $bio,
                'bioOfLabel' => $bio_of_lbl,
            ];
            if ($gi === 5 || stripos((string) ($gu['name'] ?? ''), 'Ganesan') !== false) {
                $row['facts']           = $ganesan_facts;
                $row['asSuppliedLabel'] = $as_supplied_lbl;
                $row['tamilVerbatim']   = $ganesan_tamil;
            }
            $items[] = $row;
        }
    }
}

$open_bio_lbl  = aamet_pick_lang(['en' => 'open biography', 'ta' => 'வரலாறு திற', 'hi' => 'जीवन परिचय खोलें'], $lang);
$qual_lbl      = aamet_pick_lang(['en' => 'Qualification', 'ta' => 'கல்வித்தகுதி', 'hi' => 'योग्यता'], $lang);
$tbc_lbl       = '[TBC]';
$name_lbl      = aamet_pick_lang(['en' => 'name', 'ta' => 'பெயர்', 'hi' => 'नाम'], $lang);
$photo_tbc_lbl = aamet_pick_lang(['en' => 'Photo [TBC]', 'ta' => 'புகைப்படம் [TBC]', 'hi' => 'फ़ोटो [TBC]'], $lang);

$cls = match ($variant) {
    'gurus-strip'   => 'carousel-viewport appts-viewport',
    'faculty-strip' => 'carousel-viewport fac-viewport',
    'authorities'   => 'pr-grid two',
    'faculty'       => 'pr-grid',
    default         => 'gurus',
};
$wrapper_attrs = get_block_wrapper_attributes(['class' => $cls]);
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-people data-variant="<?php echo esc_attr($variant); ?>" data-items="<?php echo esc_attr(wp_json_encode($items)); ?>">
  <?php if ($variant === 'gurus-strip') : ?>
    <div class="carousel-track appts">
      <?php foreach ($items as $i => $p) : ?>
        <button type="button" class="appt" data-person-idx="<?php echo (int) $i; ?>">
          <span class="halo guru-photo">
            <?php if (!empty($p['photo'])) : ?>
              <img src="<?php echo esc_url($p['photo']); ?>" alt="<?php echo esc_attr(($p['name'] ?? '') . ' — portrait'); ?>" width="100" height="100" loading="lazy" decoding="async">
            <?php endif; ?>
          </span>
          <span>
            <b><?php echo esc_html($p['name'] ?? ''); ?></b>
            <span><?php echo esc_html($open_bio_lbl); ?></span>
          </span>
        </button>
      <?php endforeach; ?>
    </div>
  <?php elseif ($variant === 'gurus' || $variant === 'gurus-grid') : ?>
    <?php foreach ($items as $i => $p) : ?>
      <button type="button" class="guru" data-person-idx="<?php echo (int) $i; ?>">
        <span class="halo guru-photo">
          <?php if (!empty($p['photo'])) : ?>
            <img src="<?php echo esc_url($p['photo']); ?>" alt="<?php echo esc_attr(($p['name'] ?? '') . ' — portrait'); ?>" width="100" height="100" loading="lazy" decoding="async">
          <?php endif; ?>
        </span>
        <b><?php echo esc_html($p['name'] ?? ''); ?></b>
        <span><?php echo esc_html($open_bio_lbl); ?></span>
      </button>
    <?php endforeach; ?>
  <?php else : ?>
    <?php if ($variant === 'faculty-strip') : ?><div class="carousel-track factrack"><?php endif; ?>
    <?php foreach ($items as $p) :
      $is_auth = ($variant === 'authorities');
      $pname   = !empty($p['name']) ? $p['name'] : '';
    ?>
      <div class="pr-card">
        <span class="pr-photo<?php echo $is_auth ? ' lg' : ''; ?>">
          <?php if (!empty($p['photo'])) : ?>
            <img src="<?php echo esc_url($p['photo']); ?>" alt="<?php echo esc_attr($pname ?: ($p['subject'] ?? $p['role'] ?? '')); ?>" width="100" height="100" loading="lazy" decoding="async" style="object-position:50% 20%">
          <?php else : ?>
            <svg viewBox="0 0 70 90" aria-hidden="true" preserveAspectRatio="xMidYMid slice"><rect width="70" height="90" fill="var(--alt)"/><circle cx="35" cy="32" r="13" fill="var(--ink2)" opacity=".35"/><path d="M12 78c3-16 12-24 23-24s20 8 23 24z" fill="var(--ink2)" opacity=".35"/></svg>
            <span class="pt"><?php echo esc_html($photo_tbc_lbl); ?></span>
          <?php endif; ?>
        </span>
        <div class="pr-body">
          <?php if ($is_auth && !empty($p['role'])) : ?><span class="pr-role"><?php echo esc_html($p['role']); ?></span><?php endif; ?>
          <span class="pr-name"><?php echo $pname !== '' ? esc_html($pname) : '<span class="tbc">' . esc_html($tbc_lbl . ' ' . $name_lbl) . '</span>'; ?></span>
          <?php if (!empty($p['subject'])) : ?><span class="pr-subj"><?php echo esc_html($p['subject']); ?></span><?php endif; ?>
          <?php if (!$is_auth) : ?>
            <span class="pr-meta"><?php echo esc_html($qual_lbl); ?>: <?php echo !empty($p['meta']) ? esc_html($p['meta']) : '<span class="tbc">' . esc_html($tbc_lbl) . '</span>'; ?></span>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if ($variant === 'faculty-strip') : ?></div><?php endif; ?>
  <?php endif; ?>
</div>
