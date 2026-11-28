<?php
/**
 * Render callback for aamet/people-grid.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$variant = isset($attributes['variant']) ? $attributes['variant'] : 'gurus';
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
        foreach ($content['authorities'] as $au) {
            if (empty($au['name']) && empty($au['photo'])) {
                continue;
            }
            $items[] = [
                'name'  => $au['name'] ?? '',
                'role'  => isset($au['role']) ? aamet_pick_lang($au['role']) : '',
                'photo' => $au['photo'] ?? '',
            ];
        }
    } elseif ($variant === 'faculty' && !empty($content['faculty'])) {
        foreach ($content['faculty'] as $fa) {
            $items[] = [
                'name'    => !empty($fa['name']) ? $fa['name'] : '[TBC]',
                'subject' => $fa['subject'] ?? '',
                'meta'    => $fa['qual'] ?? '',
                'photo'   => $fa['photo'] ?? '',
            ];
        }
    } elseif (!empty($content['gurus'])) {
        foreach ($content['gurus'] as $gu) {
            $bio = !empty($gu['bio']) ? aamet_pick_lang($gu['bio']) : ($gu['note'] ?? '');
            $items[] = [
                'name'  => $gu['name'] ?? '',
                'photo' => $gu['photo'] ?? '',
                'bio'   => $bio ?: '[TBC]',
            ];
        }
    }
}
if (empty($items)) {
    if ($variant === 'authorities') {
        $items = [
            ['name' => 'Founder-cum-President', 'role' => 'President', 'photo' => $img_uri . '/people/Founder-cum-President.jpg'],
            ['name' => 'Managing Trustee', 'role' => 'Managing Trustee', 'photo' => $img_uri . '/people/Managing_Trustee.jpg'],
        ];
    } else {
        $items = [
            ['name' => 'Sri Nijanandha Swami', 'photo' => $img_uri . '/people/guru_photos/4. Nijanandha Swami.jpg', 'bio' => '[TBC]'],
            ['name' => 'Sri Achudhadhasra Swami', 'photo' => $img_uri . '/people/guru_photos/5. Achudhadhasra Swami.jpg', 'bio' => '[TBC]'],
            ['name' => 'Sri Sidhanandha Swami', 'photo' => $img_uri . '/people/guru_photos/6. Sidhanandha Swami.jpg', 'bio' => '[TBC]'],
            ['name' => 'Sri Arul Aanandha Swami', 'photo' => $img_uri . '/people/guru_photos/7. Arul Aanadha Swami.jpg', 'bio' => '[TBC]'],
            ['name' => 'Sri Ganapathi Swami', 'photo' => $img_uri . '/people/guru_photos/8. Ganpathi Swami.jpg', 'bio' => '[TBC]'],
            ['name' => 'Sri Ganesan Swami', 'photo' => $img_uri . '/people/guru_photos/9. Ganesen Swami.jpg', 'bio' => '[TBC]'],
        ];
    }
}

$cls = $variant === 'gurus' ? 'gurus' : 'pr-grid';
$wrapper_attrs = get_block_wrapper_attributes(['class' => $cls]);
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-people data-items="<?php echo esc_attr(wp_json_encode($items)); ?>">
  <?php if ($variant === 'gurus') : ?>
    <?php foreach ($items as $i => $p) : ?>
      <button type="button" class="guru" data-person-idx="<?php echo (int) $i; ?>">
        <span class="halo guru-photo">
          <?php if (!empty($p['photo'])) : ?>
            <img src="<?php echo esc_url($p['photo']); ?>" alt="<?php echo esc_attr($p['name'] ?? ''); ?>" loading="lazy">
          <?php endif; ?>
        </span>
        <b><?php echo esc_html($p['name'] ?? ''); ?></b>
        <span>Open biography</span>
      </button>
    <?php endforeach; ?>
  <?php else : ?>
    <?php foreach ($items as $i => $p) : ?>
      <div class="pr-card">
        <div class="pr-photo">
          <?php if (!empty($p['photo'])) : ?>
            <img src="<?php echo esc_url($p['photo']); ?>" alt="<?php echo esc_attr($p['name'] ?? ''); ?>" loading="lazy">
          <?php endif; ?>
        </div>
        <div class="pr-body">
          <?php if (!empty($p['role'])) : ?><span class="pr-role"><?php echo esc_html($p['role']); ?></span><?php endif; ?>
          <div class="pr-name"><?php echo esc_html($p['name'] ?? ''); ?></div>
          <?php if (!empty($p['subject'])) : ?><span class="pr-subj"><?php echo esc_html($p['subject']); ?></span><?php endif; ?>
          <?php if (!empty($p['meta'])) : ?><div class="pr-meta"><?php echo esc_html($p['meta']); ?></div><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
