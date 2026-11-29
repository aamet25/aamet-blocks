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

$variant = isset($attributes['variant']) ? $attributes['variant'] : 'gurus';
$lang    = aamet_current_lang();
$items   = [];

if (!empty($attributes['itemsJson'])) {
    $decoded = json_decode((string) $attributes['itemsJson'], true);
    if (is_array($decoded)) {
        $items = $decoded;
    }
}

$img_uri = get_template_directory_uri() . '/assets/img';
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
        foreach ($content['gurus'] as $gu) {
            $bio = !empty($gu['bio']) ? aamet_pick_lang($gu['bio'], $lang) : '';
            if ($bio === '' && !empty($gu['note'])) {
                $bio = (string) $gu['note'];
            }
            $items[] = [
                'name'  => $gu['name'] ?? '',
                'photo' => $gu['photo'] ?? '',
                'bio'   => $bio,
            ];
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
  <?php elseif ($variant === 'gurus') : ?>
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
