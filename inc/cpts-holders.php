<?php
/**
 * Image Holder CPTs & Controllers:
 * - aamet_donate_photo (Donate page 10 holder slots)
 * - aamet_facility (Facilities page Library & Musical Lab cards)
 * - Trilingual meta boxes (EN/TA/HI with EN fallback), Featured Image support,
 *   AAMET Order drag-reorder tabs, and one-time guarded seeder.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 1. Register Holder CPTs (non-public on frontend; queried by blocks/templates).
 */
function aamet_register_holder_cpts() {
    register_post_type('aamet_donate_photo', [
        'labels' => [
            'name'          => __('Donate Photos', 'aamet-blocks'),
            'singular_name' => __('Donate Photo', 'aamet-blocks'),
            'add_new_item'  => __('Add New Donate Photo', 'aamet-blocks'),
            'edit_item'     => __('Edit Donate Photo', 'aamet-blocks'),
        ],
        'public'          => false,
        'show_ui'         => true,
        'show_in_menu'    => true,
        'menu_icon'       => 'dashicons-format-image',
        'menu_position'   => 26,
        'supports'        => ['title', 'thumbnail', 'page-attributes'],
        'capability_type' => 'post',
    ]);

    register_post_type('aamet_facility', [
        'labels' => [
            'name'          => __('Facilities', 'aamet-blocks'),
            'singular_name' => __('Facility', 'aamet-blocks'),
            'add_new_item'  => __('Add New Facility', 'aamet-blocks'),
            'edit_item'     => __('Edit Facility', 'aamet-blocks'),
        ],
        'public'          => false,
        'show_ui'         => true,
        'show_in_menu'    => true,
        'menu_icon'       => 'dashicons-building',
        'menu_position'   => 27,
        'supports'        => ['title', 'thumbnail', 'page-attributes'],
        'capability_type' => 'post',
    ]);
}
add_action('init', 'aamet_register_holder_cpts');

add_filter('enter_title_here', function ($title, $post) {
    if ($post->post_type === 'aamet_donate_photo') {
        return __('Enter Slot Label (English)', 'aamet-blocks');
    }
    if ($post->post_type === 'aamet_facility') {
        return __('Enter Facility Title (English)', 'aamet-blocks');
    }
    return $title;
}, 10, 2);

add_action('admin_enqueue_scripts', function () {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || !in_array($screen->post_type, ['aamet_donate_photo', 'aamet_facility'], true)) {
        return;
    }
    $dir = get_template_directory();
    $uri = get_template_directory_uri();
    wp_enqueue_style(
        'aamet-admin-content',
        $uri . '/assets/css/admin-content.css',
        [],
        file_exists($dir . '/assets/css/admin-content.css') ? filemtime($dir . '/assets/css/admin-content.css') : '1.0.0'
    );
});

/**
 * 2. Admin List Columns (Thumb, Title, Key, Order, Languages, Date).
 */
function aamet_holder_columns($cols) {
    $new = [];
    if (isset($cols['cb'])) {
        $new['cb'] = $cols['cb'];
    }
    $new['aamet_thumb'] = __('Thumb', 'aamet-blocks');
    $new['title']       = $cols['title'] ?? __('Title', 'aamet-blocks');
    $new['aamet_key']   = __('Slot / Key', 'aamet-blocks');
    $new['aamet_order'] = __('Order', 'aamet-blocks');
    $new['aamet_langs'] = __('Languages', 'aamet-blocks');
    $new['date']        = $cols['date'] ?? __('Date', 'aamet-blocks');
    return $new;
}
foreach (['aamet_donate_photo', 'aamet_facility'] as $_hcpt) {
    add_filter("manage_{$_hcpt}_posts_columns", 'aamet_holder_columns');
    add_filter("manage_edit-{$_hcpt}_sortable_columns", function ($cols) {
        $cols['aamet_order'] = 'menu_order';
        return $cols;
    });
}

function aamet_holder_column_content($col, $post_id) {
    if ($col === 'aamet_thumb') {
        if (has_post_thumbnail($post_id)) {
            echo get_the_post_thumbnail($post_id, [48, 48], ['style' => 'border-radius:4px;object-fit:cover;width:48px;height:48px']);
        } else {
            $def = (string) get_post_meta($post_id, '_aamet_default_photo', true);
            if ($def === 'assets/images/people/Founder-cum-President.jpg') {
                $def = 'assets/img/people/Founder-cum-President.jpg';
                update_post_meta($post_id, '_aamet_default_photo', $def);
            }
            if ($def !== '') {
                $src = (strpos($def, 'http') === 0) ? $def : (get_template_directory_uri() . '/' . ltrim($def, '/'));
                echo '<img src="' . esc_url($src) . '" alt="" width="48" height="48" style="border-radius:4px;object-fit:cover;width:48px;height:48px">';
            } else {
                echo '<span style="display:inline-block;padding:4px 6px;background:#fef3c7;border:1px dashed #d97706;border-radius:4px;font-size:10px;font-weight:700;color:#92400e">Photo [TBC]</span>';
            }
        }
        return;
    }
    if ($col === 'aamet_key') {
        $k = (string) get_post_meta($post_id, '_aamet_holder_key', true);
        echo '<code>' . esc_html($k ?: '—') . '</code>';
        return;
    }
    if ($col === 'aamet_order') {
        echo (int) get_post_field('menu_order', $post_id);
        return;
    }
    if ($col === 'aamet_langs') {
        $pt = get_post_type($post_id);
        $has_en = trim((string) get_the_title($post_id)) !== '';
        $has_ta = trim((string) get_post_meta($post_id, '_aamet_holder_desc_ta', true)) !== ''
            || ($pt === 'aamet_facility' && trim((string) get_post_meta($post_id, '_aamet_name_ta', true)) !== '');
        $has_hi = trim((string) get_post_meta($post_id, '_aamet_holder_desc_hi', true)) !== ''
            || ($pt === 'aamet_facility' && trim((string) get_post_meta($post_id, '_aamet_name_hi', true)) !== '');
        $badge = function ($lbl, $ok) {
            $bg = $ok ? '#dcfce7;color:#166534' : '#f1f5f9;color:#64748b';
            return '<span style="display:inline-block;padding:1px 6px;border-radius:4px;font-size:11px;font-weight:600;margin-right:3px;background:' . $bg . '">' . esc_html($lbl) . '</span>';
        };
        echo $badge('EN', $has_en) . $badge('TA', $has_ta) . $badge('HI', $has_hi);
    }
}
foreach (['aamet_donate_photo', 'aamet_facility'] as $_hcpt) {
    add_action("manage_{$_hcpt}_posts_custom_column", 'aamet_holder_column_content', 10, 2);
}

/**
 * 3. Meta Boxes for aamet_donate_photo & aamet_facility.
 */
add_action('add_meta_boxes', function () {
    add_meta_box('aamet_donate_photo_meta', __('Donate Image Holder Details (Featured Image replaces SVG + TBC chip)', 'aamet-blocks'), 'aamet_render_donate_photo_metabox', 'aamet_donate_photo', 'normal', 'high');
    add_meta_box('aamet_facility_meta', __('Facility Card Details (Featured Image replaces SVG + TBC chip)', 'aamet-blocks'), 'aamet_render_facility_metabox', 'aamet_facility', 'normal', 'high');
});

function aamet_render_donate_photo_metabox($post) {
    wp_nonce_field('aamet_holder_meta_save', 'aamet_holder_meta_nonce');
    $m = function ($k, $d = '') use ($post) {
        $v = get_post_meta($post->ID, $k, true);
        return ($v !== '' && $v !== false) ? (string) $v : $d;
    };
    $slots = [
        'heroInset' => 'heroInset (Hero Inset Figure)',
        'imp1'      => 'imp1 (Impact ₹500)',
        'imp2'      => 'imp2 (Impact ₹1,000)',
        'imp3'      => 'imp3 (Impact ₹2,500)',
        'imp4'      => 'imp4 (Impact ₹5,000)',
        'story1'    => 'story1 (Story Collage Large)',
        'story2'    => 'story2 (Story Collage Top-Right)',
        'story3'    => 'story3 (Story Collage Bottom-Right)',
        'portrait'  => 'portrait (Founder Avatar)',
        'faq'       => 'faq (FAQ Side Photo)',
        'hero'      => 'hero (Optional Hero Background)',
    ];
    $cur_key = $m('_aamet_holder_key');
    ?>
    <div class="aamet-meta-grid">
      <p class="description"><strong>Featured Image:</strong> Upload/set a Featured Image in the sidebar to replace the reference SVG placeholder and hide the <code>Photo [TBC]</code> chip. Clear the Featured Image to restore the placeholder.</p>
      <div class="aamet-field">
        <label for="aamet_holder_key"><strong><?php esc_html_e('Slot Key', 'aamet-blocks'); ?></strong></label>
        <select id="aamet_holder_key" name="_aamet_holder_key">
          <option value=""><?php esc_html_e('— Select slot —', 'aamet-blocks'); ?></option>
          <?php foreach ($slots as $sk => $sl) : ?>
            <option value="<?php echo esc_attr($sk); ?>"<?php selected($cur_key, $sk); ?>><?php echo esc_html($sl); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="aamet-lang-cols">
        <div class="aamet-field"><label><strong>Caption (EN)</strong></label><input type="text" class="widefat" name="_aamet_holder_desc_en" value="<?php echo esc_attr($m('_aamet_holder_desc_en')); ?>"></div>
        <div class="aamet-field"><label><strong>Caption (TA)</strong></label><input type="text" class="widefat" name="_aamet_holder_desc_ta" value="<?php echo esc_attr($m('_aamet_holder_desc_ta')); ?>"></div>
        <div class="aamet-field"><label><strong>Caption (HI)</strong></label><input type="text" class="widefat" name="_aamet_holder_desc_hi" value="<?php echo esc_attr($m('_aamet_holder_desc_hi')); ?>"></div>
      </div>
      <div class="aamet-lang-cols">
        <div class="aamet-field"><label><strong>Alt Text (EN)</strong></label><input type="text" class="widefat" name="_aamet_holder_alt_en" value="<?php echo esc_attr($m('_aamet_holder_alt_en')); ?>"></div>
        <div class="aamet-field"><label><strong>Alt Text (TA)</strong></label><input type="text" class="widefat" name="_aamet_holder_alt_ta" value="<?php echo esc_attr($m('_aamet_holder_alt_ta')); ?>"></div>
        <div class="aamet-field"><label><strong>Alt Text (HI)</strong></label><input type="text" class="widefat" name="_aamet_holder_alt_hi" value="<?php echo esc_attr($m('_aamet_holder_alt_hi')); ?>"></div>
      </div>
      <div class="aamet-lang-cols" style="grid-template-columns:repeat(4,1fr)">
        <div class="aamet-field"><label><strong>Art Gradient 1</strong></label><input type="text" class="widefat" name="_aamet_art_h1" value="<?php echo esc_attr($m('_aamet_art_h1', '#14265C')); ?>"></div>
        <div class="aamet-field"><label><strong>Art Gradient 2</strong></label><input type="text" class="widefat" name="_aamet_art_h2" value="<?php echo esc_attr($m('_aamet_art_h2', '#1E4FA3')); ?>"></div>
        <div class="aamet-field"><label><strong>Art Glyph</strong></label><input type="text" class="widefat" name="_aamet_art_glyph" value="<?php echo esc_attr($m('_aamet_art_glyph', 'lotus')); ?>"></div>
        <div class="aamet-field"><label><strong>Art Seed</strong></label><input type="number" class="widefat" name="_aamet_art_seed" value="<?php echo esc_attr($m('_aamet_art_seed', '700')); ?>"></div>
      </div>
    </div>
    <?php
}

function aamet_render_facility_metabox($post) {
    wp_nonce_field('aamet_holder_meta_save', 'aamet_holder_meta_nonce');
    $m = function ($k, $d = '') use ($post) {
        $v = get_post_meta($post->ID, $k, true);
        return ($v !== '' && $v !== false) ? (string) $v : $d;
    };
    ?>
    <div class="aamet-meta-grid">
      <p class="description"><strong>Featured Image:</strong> Set a Featured Image in the sidebar to replace the reference SVG cover and hide the <code>Photo [TBC]</code> chip. Clear it to restore the placeholder.</p>
      <div class="aamet-lang-cols" style="grid-template-columns:1fr 1fr">
        <div class="aamet-field"><label><strong><?php esc_html_e('Anchor / Key (e.g. library, lab)', 'aamet-blocks'); ?></strong></label><input type="text" class="widefat" name="_aamet_holder_key" value="<?php echo esc_attr($m('_aamet_holder_key')); ?>"></div>
        <div class="aamet-field"><label><strong><?php esc_html_e('CTA Link (e.g. /library/ or #equip)', 'aamet-blocks'); ?></strong></label><input type="text" class="widefat" name="_aamet_fac_url" value="<?php echo esc_attr($m('_aamet_fac_url')); ?>"></div>
      </div>
      <div class="aamet-lang-cols" style="grid-template-columns:1fr 1fr">
        <div class="aamet-field"><label><strong>Title (TA)</strong></label><input type="text" class="widefat" name="_aamet_name_ta" value="<?php echo esc_attr($m('_aamet_name_ta')); ?>"></div>
        <div class="aamet-field"><label><strong>Title (HI)</strong></label><input type="text" class="widefat" name="_aamet_name_hi" value="<?php echo esc_attr($m('_aamet_name_hi')); ?>"></div>
      </div>
      <div class="aamet-lang-cols">
        <div class="aamet-field"><label><strong>Description (EN)</strong></label><textarea class="widefat" rows="2" name="_aamet_holder_desc_en"><?php echo esc_textarea($m('_aamet_holder_desc_en')); ?></textarea></div>
        <div class="aamet-field"><label><strong>Description (TA)</strong></label><textarea class="widefat" rows="2" name="_aamet_holder_desc_ta"><?php echo esc_textarea($m('_aamet_holder_desc_ta')); ?></textarea></div>
        <div class="aamet-field"><label><strong>Description (HI)</strong></label><textarea class="widefat" rows="2" name="_aamet_holder_desc_hi"><?php echo esc_textarea($m('_aamet_holder_desc_hi')); ?></textarea></div>
      </div>
      <div class="aamet-lang-cols">
        <div class="aamet-field"><label><strong>CTA Label (EN)</strong></label><input type="text" class="widefat" name="_aamet_fac_cta_en" value="<?php echo esc_attr($m('_aamet_fac_cta_en')); ?>"></div>
        <div class="aamet-field"><label><strong>CTA Label (TA)</strong></label><input type="text" class="widefat" name="_aamet_fac_cta_ta" value="<?php echo esc_attr($m('_aamet_fac_cta_ta')); ?>"></div>
        <div class="aamet-field"><label><strong>CTA Label (HI)</strong></label><input type="text" class="widefat" name="_aamet_fac_cta_hi" value="<?php echo esc_attr($m('_aamet_fac_cta_hi')); ?>"></div>
      </div>
      <div class="aamet-lang-cols" style="grid-template-columns:repeat(4,1fr)">
        <div class="aamet-field"><label><strong>Art Gradient 1</strong></label><input type="text" class="widefat" name="_aamet_art_h1" value="<?php echo esc_attr($m('_aamet_art_h1', '#0E5548')); ?>"></div>
        <div class="aamet-field"><label><strong>Art Gradient 2</strong></label><input type="text" class="widefat" name="_aamet_art_h2" value="<?php echo esc_attr($m('_aamet_art_h2', '#1E8FA3')); ?>"></div>
        <div class="aamet-field"><label><strong>Art Glyph</strong></label><input type="text" class="widefat" name="_aamet_art_glyph" value="<?php echo esc_attr($m('_aamet_art_glyph', 'book')); ?>"></div>
        <div class="aamet-field"><label><strong>Art Seed</strong></label><input type="number" class="widefat" name="_aamet_art_seed" value="<?php echo esc_attr($m('_aamet_art_seed', '60')); ?>"></div>
      </div>
    </div>
    <?php
}

add_action('save_post', function ($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['aamet_holder_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['aamet_holder_meta_nonce'])), 'aamet_holder_meta_save')) return;
    $pt = get_post_type($post_id);
    if (!in_array($pt, ['aamet_donate_photo', 'aamet_facility'], true)) return;
    if (!current_user_can('edit_post', $post_id)) return;

    $text_fields = [
        '_aamet_holder_key', '_aamet_holder_desc_en', '_aamet_holder_desc_ta', '_aamet_holder_desc_hi',
        '_aamet_holder_alt_en', '_aamet_holder_alt_ta', '_aamet_holder_alt_hi',
        '_aamet_art_h1', '_aamet_art_h2', '_aamet_art_glyph', '_aamet_art_seed',
        '_aamet_name_ta', '_aamet_name_hi', '_aamet_fac_cta_en', '_aamet_fac_cta_ta', '_aamet_fac_cta_hi', '_aamet_fac_url',
    ];
    foreach ($text_fields as $fk) {
        if (isset($_POST[$fk])) {
            update_post_meta($post_id, $fk, sanitize_text_field(wp_unslash($_POST[$fk])));
        }
    }
});

/**
 * 4. Shared Reference artSVG + Holder Media Renderer.
 */
function aamet_holder_art_svg($h1 = '#14265C', $h2 = '#1E4FA3', $glyph = 'lotus', $seed = 700) {
    $s = (int) $seed ?: 700;
    return '<svg viewBox="0 0 400 250" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice" aria-hidden="true">'
        . '<defs><linearGradient id="gh' . $s . '" x1="0" y1="0" x2="1" y2="1">'
        . '<stop offset="0%" stop-color="' . esc_attr($h1) . '"/>'
        . '<stop offset="100%" stop-color="' . esc_attr($h2) . '"/>'
        . '</linearGradient></defs>'
        . '<rect width="400" height="250" fill="url(#gh' . $s . ')"/>'
        . '<circle cx="330" cy="45" r="70" fill="#F0B429" fill-opacity="0.14"/>'
        . '<circle cx="65" cy="215" r="85" fill="#ffffff" fill-opacity="0.08"/>'
        . '<use href="#i-' . esc_attr($glyph) . '" x="152" y="77" width="96" height="96" fill="#ffffff" fill-opacity="0.24"/>'
        . '</svg>';
}

function aamet_render_holder_media($post_id, $cls, $alt, $tbc_label, $fallback = []) {
    $src = '';
    if ($post_id > 0 && has_post_thumbnail($post_id)) {
        $src = (string) get_the_post_thumbnail_url($post_id, 'large');
    } elseif ($post_id > 0) {
        $def = (string) get_post_meta($post_id, '_aamet_default_photo', true);
        if ($def === 'assets/images/people/Founder-cum-President.jpg') {
            $def = 'assets/img/people/Founder-cum-President.jpg';
            update_post_meta($post_id, '_aamet_default_photo', $def);
        }
        if ($def !== '') {
            $src = (strpos($def, 'http') === 0) ? $def : (get_template_directory_uri() . '/' . ltrim($def, '/'));
        }
    }
    if ($src !== '') {
        return '<img class="' . esc_attr($cls) . '" src="' . esc_url($src) . '" alt="' . esc_attr($alt) . '" loading="lazy" decoding="async" style="object-position:50% 20%">';
    }
    $h1    = ($post_id > 0 ? (string) get_post_meta($post_id, '_aamet_art_h1', true) : '') ?: ($fallback['h1'] ?? '#14265C');
    $h2    = ($post_id > 0 ? (string) get_post_meta($post_id, '_aamet_art_h2', true) : '') ?: ($fallback['h2'] ?? '#1E4FA3');
    $glyph = ($post_id > 0 ? (string) get_post_meta($post_id, '_aamet_art_glyph', true) : '') ?: ($fallback['glyph'] ?? 'lotus');
    $seed  = ($post_id > 0 ? (int) get_post_meta($post_id, '_aamet_art_seed', true) : 0) ?: (int) ($fallback['seed'] ?? 700);
    return '<span class="' . esc_attr($cls) . ' dn-ph">'
        . aamet_holder_art_svg($h1, $h2, $glyph, $seed)
        . '<span class="pt">' . esc_html($tbc_label) . '</span>'
        . '</span>';
}

function aamet_pick_holder_meta($post_id, $prefix, $lang = null) {
    $lang = $lang ?: aamet_current_lang();
    $en   = (string) get_post_meta($post_id, "{$prefix}_en", true);
    if ($lang === 'ta' || $lang === 'hi') {
        $loc = (string) get_post_meta($post_id, "{$prefix}_{$lang}", true);
        if ($loc !== '') {
            return $loc;
        }
    }
    return $en;
}

/**
 * 5. One-Time Guarded Seeder for Donate Photos (10) & Facilities (2).
 */
function aamet_seed_holders_once() {
    if (get_option('aamet_holders_seeded_v1')) {
        return;
    }

    $dn_file = __DIR__ . '/donate-seed/dn_str.json';
    $dn_str  = file_exists($dn_file) ? json_decode((string) file_get_contents($dn_file), true) : [];
    $s_get   = function ($key, $lang) use ($dn_str) {
        return isset($dn_str[$lang][$key]) ? (string) $dn_str[$lang][$key] : '';
    };

    $existing_dn = get_posts([
        'post_type'      => 'aamet_donate_photo',
        'post_status'    => ['publish', 'draft'],
        'posts_per_page' => 1,
        'fields'         => 'ids',
    ]);
    if (empty($existing_dn)) {
        $dn_slots = [
            ['key' => 'heroInset', 'title' => 'Hero Inset — Braille music class', 'desc' => 'dnCapInset', 'alt' => 'dnAltInset', 'glyph' => 'mic', 'h1' => '#7A1F2B', 'h2' => '#D9A62E', 'seed' => 705, 'order' => 1],
            ['key' => 'imp1', 'title' => 'Impact Card ₹500 — Braille sheet', 'desc' => 'dnI1t', 'alt' => 'dnAltI1', 'glyph' => 'braille', 'h1' => '#0E5548', 'h2' => '#1E8FA3', 'seed' => 701, 'order' => 2],
            ['key' => 'imp2', 'title' => 'Impact Card ₹1,000 — Carnatic tuition', 'desc' => 'dnI2t', 'alt' => 'dnAltI2', 'glyph' => 'mic', 'h1' => '#7A1F2B', 'h2' => '#D9A62E', 'seed' => 702, 'order' => 3],
            ['key' => 'imp3', 'title' => 'Impact Card ₹2,500 — Instruments upkeep', 'desc' => 'dnI3t', 'alt' => 'dnAltI3', 'glyph' => 'veena', 'h1' => '#4A2A7A', 'h2' => '#8A5ABA', 'seed' => 703, 'order' => 4],
            ['key' => 'imp4', 'title' => 'Impact Card ₹5,000 — Learner sustenance', 'desc' => 'dnI4t', 'alt' => 'dnAltI4', 'glyph' => 'users', 'h1' => '#8A6D1F', 'h2' => '#D9A62E', 'seed' => 704, 'order' => 5],
            ['key' => 'story1', 'title' => 'Story Collage 1 — Vocal & instrumental', 'desc' => 'dnAltS1', 'alt' => 'dnAltS1', 'glyph' => 'lotus', 'h1' => '#14265C', 'h2' => '#1E4FA3', 'seed' => 706, 'order' => 6],
            ['key' => 'story2', 'title' => 'Story Collage 2 — Manuscript heritage', 'desc' => 'dnAltS2', 'alt' => 'dnAltS2', 'glyph' => 'scroll', 'h1' => '#7A1F2B', 'h2' => '#D9A62E', 'seed' => 707, 'order' => 7],
            ['key' => 'story3', 'title' => 'Story Collage 3 — Vocational training', 'desc' => 'dnAltS3', 'alt' => 'dnAltS3', 'glyph' => 'users', 'h1' => '#0E5548', 'h2' => '#1E8FA3', 'seed' => 708, 'order' => 8],
            ['key' => 'portrait', 'title' => 'Story Avatar — Founder portrait', 'desc' => 'dnAltPortrait', 'alt' => 'dnAltPortrait', 'glyph' => 'user', 'h1' => '#14265C', 'h2' => '#1E4FA3', 'seed' => 709, 'order' => 9, 'def' => 'assets/img/people/Founder-cum-President.jpg'],
            ['key' => 'faq', 'title' => 'FAQ Side Photo — Trust premises', 'desc' => 'dnCapFaq', 'alt' => 'dnAltFaq', 'glyph' => 'house', 'h1' => '#14265C', 'h2' => '#1E4FA3', 'seed' => 710, 'order' => 10],
        ];
        foreach ($dn_slots as $ds) {
            $pid = wp_insert_post([
                'post_type'   => 'aamet_donate_photo',
                'post_status' => 'publish',
                'post_title'  => $ds['title'],
                'menu_order'  => $ds['order'],
            ]);
            if ($pid && !is_wp_error($pid)) {
                update_post_meta($pid, '_aamet_holder_key', $ds['key']);
                update_post_meta($pid, '_aamet_holder_desc_en', $s_get($ds['desc'], 'en'));
                update_post_meta($pid, '_aamet_holder_desc_ta', $s_get($ds['desc'], 'ta'));
                update_post_meta($pid, '_aamet_holder_desc_hi', $s_get($ds['desc'], 'hi'));
                update_post_meta($pid, '_aamet_holder_alt_en', $s_get($ds['alt'], 'en'));
                update_post_meta($pid, '_aamet_holder_alt_ta', $s_get($ds['alt'], 'ta'));
                update_post_meta($pid, '_aamet_holder_alt_hi', $s_get($ds['alt'], 'hi'));
                update_post_meta($pid, '_aamet_art_h1', $ds['h1']);
                update_post_meta($pid, '_aamet_art_h2', $ds['h2']);
                update_post_meta($pid, '_aamet_art_glyph', $ds['glyph']);
                update_post_meta($pid, '_aamet_art_seed', $ds['seed']);
                if (!empty($ds['def'])) {
                    update_post_meta($pid, '_aamet_default_photo', $ds['def']);
                }
            }
        }
    }

    $existing_fac = get_posts([
        'post_type'      => 'aamet_facility',
        'post_status'    => ['publish', 'draft'],
        'posts_per_page' => 1,
        'fields'         => 'ids',
    ]);
    if (empty($existing_fac)) {
        $fac_items = [
            [
                'key'    => 'library',
                'title'  => 'Library',
                'ta'     => 'நூலகம்',
                'hi'     => 'पुस्तकालय',
                'desc_en'=> 'About the Music & Literature Library — [TBC]',
                'desc_ta'=> 'இசை & இலக்கிய நூலகம் பற்றி — [TBC]',
                'desc_hi'=> 'संगीत एवं साहित्य पुस्तकालय के बारे में — [TBC]',
                'cta_en' => 'Browse Collection',
                'cta_ta' => 'தொகுப்பைப் பார்க்க',
                'cta_hi' => 'संग्रह देखें',
                'url'    => '/library/',
                'h1'     => '#0E5548',
                'h2'     => '#1E8FA3',
                'glyph'  => 'book',
                'seed'   => 60,
                'order'  => 1,
            ],
            [
                'key'    => 'lab',
                'title'  => 'Musical Lab',
                'ta'     => 'இசை ஆய்வகம்',
                'hi'     => 'संगीत प्रयोगशाला',
                'desc_en'=> 'About the Musical Lab — [TBC]',
                'desc_ta'=> 'இசை ஆய்வகம் பற்றி — [TBC]',
                'desc_hi'=> 'संगीत प्रयोगशाला के बारे में — [TBC]',
                'cta_en' => 'View Equipment',
                'cta_ta' => 'கருவிகளைப் பார்க்க',
                'cta_hi' => 'उपकरण देखें',
                'url'    => '#equip',
                'h1'     => '#4A2A7A',
                'h2'     => '#6C5CE7',
                'glyph'  => 'harmonium',
                'seed'   => 61,
                'order'  => 2,
            ],
        ];
        foreach ($fac_items as $fi) {
            $pid = wp_insert_post([
                'post_type'   => 'aamet_facility',
                'post_status' => 'publish',
                'post_title'  => $fi['title'],
                'menu_order'  => $fi['order'],
            ]);
            if ($pid && !is_wp_error($pid)) {
                update_post_meta($pid, '_aamet_holder_key', $fi['key']);
                update_post_meta($pid, '_aamet_name_ta', $fi['ta']);
                update_post_meta($pid, '_aamet_name_hi', $fi['hi']);
                update_post_meta($pid, '_aamet_holder_desc_en', $fi['desc_en']);
                update_post_meta($pid, '_aamet_holder_desc_ta', $fi['desc_ta']);
                update_post_meta($pid, '_aamet_holder_desc_hi', $fi['desc_hi']);
                update_post_meta($pid, '_aamet_fac_cta_en', $fi['cta_en']);
                update_post_meta($pid, '_aamet_fac_cta_ta', $fi['cta_ta']);
                update_post_meta($pid, '_aamet_fac_cta_hi', $fi['cta_hi']);
                update_post_meta($pid, '_aamet_fac_url', $fi['url']);
                update_post_meta($pid, '_aamet_art_h1', $fi['h1']);
                update_post_meta($pid, '_aamet_art_h2', $fi['h2']);
                update_post_meta($pid, '_aamet_art_glyph', $fi['glyph']);
                update_post_meta($pid, '_aamet_art_seed', $fi['seed']);
            }
        }
    }

    update_option('aamet_holders_seeded_v1', 1);
}
add_action('admin_init', 'aamet_seed_holders_once', 25);

/**
 * 6. Dynamic render_block override for /facilities/ grid (.grid.g2) from aamet_facility CPT.
 */
add_filter('render_block', function ($block_content, $block) {
    if (($block['blockName'] ?? '') !== 'core/group') {
        return $block_content;
    }
    $cls = $block['attrs']['className'] ?? '';
    if (strpos($cls, 'grid') === false || strpos($cls, 'g2') === false) {
        return $block_content;
    }
    if (!is_page(['facilities', 'facilities-ta', 'facilities-hi'])) {
        return $block_content;
    }
    $facilities = get_posts([
        'post_type'      => 'aamet_facility',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => ['menu_order' => 'ASC', 'ID' => 'ASC'],
    ]);
    if (empty($facilities)) {
        return $block_content;
    }
    $lang = aamet_current_lang();
    $tbc_map = ['en' => 'Photo [TBC]', 'ta' => 'புகைப்படம் [TBC]', 'hi' => 'फ़ोटो [TBC]'];
    $tbc_lbl = $tbc_map[$lang] ?? 'Photo [TBC]';

    ob_start();
    echo '<div class="wp-block-group grid g2">';
    foreach ($facilities as $fac) {
        $pid   = (int) $fac->ID;
        $key   = (string) get_post_meta($pid, '_aamet_holder_key', true) ?: ('fac-' . $pid);
        $title = $fac->post_title;
        if ($lang === 'ta' || $lang === 'hi') {
            $loc_t = (string) get_post_meta($pid, "_aamet_name_{$lang}", true);
            if ($loc_t !== '') $title = $loc_t;
        }
        $desc = aamet_pick_holder_meta($pid, '_aamet_holder_desc', $lang);
        $cta  = aamet_pick_holder_meta($pid, '_aamet_fac_cta', $lang);
        $url  = (string) get_post_meta($pid, '_aamet_fac_url', true);

        echo '<div id="' . esc_attr($key) . '" class="wp-block-group card">';
        echo '<div class="art">' . aamet_render_holder_media($pid, 'fac-img', $title, $tbc_lbl) . '</div>';
        echo '<div class="wp-block-group body">';
        echo '<h3 class="wp-block-heading">' . esc_html($title) . '</h3>';
        echo '<p>' . str_replace('[TBC]', '<span class="tbc">[TBC]</span>', esc_html($desc)) . '</p>';
        if ($url === '#equip') {
            echo '<button type="button" class="btn btn-navy btn-sm" style="align-self:flex-start" data-open-equip data-equip-title="' . esc_attr($title) . '" data-equip-body="' . esc_attr('[TBC] — ' . $cta) . '">' . esc_html($cta) . '</button>';
        } elseif ($url !== '') {
            if (strpos($url, 'http') === 0) {
                $href = $url;
            } elseif (function_exists('aamet_page_url')) {
                $href = aamet_page_url(trim($url, '/'), $url);
            } else {
                $href = home_url($url);
            }
            echo '<a class="btn btn-navy btn-sm" style="align-self:flex-start" href="' . esc_url($href) . '">' . esc_html($cta) . '</a>';
        }
        echo '</div></div>';
    }
    echo '</div>';
    return ob_get_clean();
}, 10, 2);

/**
 * 7. Dynamic render_block slot hydration for Donate image holders inside native blocks.
 */
add_filter('render_block', function ($block_content, $block) {
    if (($block['blockName'] ?? '') !== 'core/html' || strpos($block_content, 'data-dn-holder=') === false) {
        return $block_content;
    }
    $dn_posts = get_posts([
        'post_type'      => 'aamet_donate_photo',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => ['menu_order' => 'ASC', 'ID' => 'ASC'],
    ]);
    $slots = [];
    foreach ($dn_posts as $dp) {
        $k = (string) get_post_meta($dp->ID, '_aamet_holder_key', true);
        if ($k !== '') $slots[$k] = $dp;
    }
    $lang    = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';
    $tbc_map = ['en' => 'Photo [TBC]', 'ta' => 'புகைப்படம் [TBC]', 'hi' => 'फ़ोटो [TBC]'];
    $tbc_lbl = $tbc_map[$lang] ?? 'Photo [TBC]';
    $defaults = [
        'heroInset' => ['dn-inset-img', 'mic', '#7A1F2B', '#D9A62E', 705],
        'imp1'      => ['dn-icard-img', 'braille', '#0E5548', '#1E8FA3', 701],
        'imp2'      => ['dn-icard-img', 'mic', '#7A1F2B', '#D9A62E', 702],
        'imp3'      => ['dn-icard-img', 'veena', '#4A2A7A', '#8A5ABA', 703],
        'imp4'      => ['dn-icard-img', 'users', '#8A6D1F', '#D9A62E', 704],
        'story1'    => ['dn-c1', 'lotus', '#14265C', '#1E4FA3', 706],
        'story2'    => ['dn-c2', 'scroll', '#7A1F2B', '#D9A62E', 707],
        'story3'    => ['dn-c3', 'users', '#0E5548', '#1E8FA3', 708],
        'portrait'  => ['dn-avatar-img', 'user', '#14265C', '#1E4FA3', 709],
        'faq'       => ['dn-faq-img', 'house', '#14265C', '#1E4FA3', 710],
    ];
    return preg_replace_callback('/<div[^>]*data-dn-holder="([^"]+)"[^>]*><\/div>/', function ($m) use ($slots, $lang, $tbc_lbl, $defaults) {
        $key = $m[1];
        if ($key === 'hero') {
            if (!empty($slots['hero']) && has_post_thumbnail($slots['hero']->ID)) {
                return '<img class="dn-hero-bg" src="' . esc_url(get_the_post_thumbnail_url($slots['hero']->ID, 'full')) . '" alt="" aria-hidden="true">';
            }
            return '';
        }
        $cfg = $defaults[$key] ?? ['dn-icard-img', 'lotus', '#14265C', '#1E4FA3', 700];
        $p   = $slots[$key] ?? null;
        $pid = $p ? (int) $p->ID : 0;
        $alt = $pid ? aamet_pick_holder_meta($pid, '_aamet_holder_alt', $lang) : '';
        return aamet_render_holder_media($pid, $cfg[0], $alt, $tbc_lbl, [
            'glyph' => $cfg[1], 'h1' => $cfg[2], 'h2' => $cfg[3], 'seed' => $cfg[4],
        ]);
    }, $block_content);
}, 10, 2);
