<?php
/**
 * Phase 18 Block-Native Content Controller:
 * - CPTs: aamet_slide, aamet_guru, aamet_faculty (meta boxes, list columns, 3-lang meta + EN fallback)
 * - "AAMET Order" drag-and-drop reorder screen + AJAX menu_order saver
 * - One-time guarded reference seeder (3 slides, 6 gurus, 6 faculty, academics menu_order)
 * - Dynamic render_block filter for .is-style-course-grid querying /academics/ child pages
 *
 * Polylang rule: aamet_slide, aamet_guru, aamet_faculty (like aamet_notice, aamet_activity, aamet_album)
 * intentionally do NOT use Polylang translations; multilingual text lives in post meta (_ta / _hi) with EN fallback.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 1. Register CPTs (non-public on frontend; feed blocks via WP_Query).
 */
function aamet_register_controller_cpts() {
    register_post_type('aamet_slide', [
        'labels' => [
            'name'          => __('Hero Slides', 'aamet-blocks'),
            'singular_name' => __('Hero Slide', 'aamet-blocks'),
            'add_new_item'  => __('Add New Slide', 'aamet-blocks'),
            'edit_item'     => __('Edit Slide', 'aamet-blocks'),
        ],
        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => true,
        'menu_icon'     => 'dashicons-images-alt2',
        'menu_position' => 22,
        'supports'      => ['title', 'thumbnail', 'page-attributes'],
        'capability_type' => 'post',
    ]);

    register_post_type('aamet_guru', [
        'labels' => [
            'name'          => __('Gurus', 'aamet-blocks'),
            'singular_name' => __('Guru', 'aamet-blocks'),
            'add_new_item'  => __('Add New Guru', 'aamet-blocks'),
            'edit_item'     => __('Edit Guru', 'aamet-blocks'),
        ],
        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => true,
        'menu_icon'     => 'dashicons-businessperson',
        'menu_position' => 23,
        'supports'      => ['title', 'thumbnail', 'page-attributes'],
        'capability_type' => 'post',
    ]);

    register_post_type('aamet_faculty', [
        'labels' => [
            'name'          => __('Faculty', 'aamet-blocks'),
            'singular_name' => __('Faculty Member', 'aamet-blocks'),
            'add_new_item'  => __('Add New Faculty Member', 'aamet-blocks'),
            'edit_item'     => __('Edit Faculty Member', 'aamet-blocks'),
        ],
        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => true,
        'menu_icon'     => 'dashicons-groups',
        'menu_position' => 24,
        'supports'      => ['title', 'thumbnail', 'page-attributes'],
        'capability_type' => 'post',
    ]);
}
add_action('init', 'aamet_register_controller_cpts');

/**
 * Title placeholder clarification for EN primary title.
 */
add_filter('enter_title_here', function ($title, $post) {
    if ($post->post_type === 'aamet_slide') {
        return __('Enter Slide Name / EN Admin Label', 'aamet-blocks');
    }
    if ($post->post_type === 'aamet_guru') {
        return __('Enter Guru Name (English)', 'aamet-blocks');
    }
    if ($post->post_type === 'aamet_faculty') {
        return __('Enter Faculty Name (English, or [TBC])', 'aamet-blocks');
    }
    return $title;
}, 10, 2);

/**
 * Enqueue admin CSS on controller CPT edit/list screens.
 */
add_action('admin_enqueue_scripts', function () {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || !in_array($screen->post_type, ['aamet_slide', 'aamet_guru', 'aamet_faculty'], true)) {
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
 * 2. Admin List Columns (Thumbnail, Title, Order, Languages).
 */
function aamet_controller_columns($cols) {
    $new = [];
    if (isset($cols['cb'])) {
        $new['cb'] = $cols['cb'];
    }
    $new['aamet_thumb'] = __('Thumb', 'aamet-blocks');
    $new['title']       = $cols['title'] ?? __('Title', 'aamet-blocks');
    $new['aamet_order'] = __('Order', 'aamet-blocks');
    $new['aamet_langs'] = __('Languages', 'aamet-blocks');
    $new['date']        = $cols['date'] ?? __('Date', 'aamet-blocks');
    return $new;
}
foreach (['aamet_slide', 'aamet_guru', 'aamet_faculty'] as $_cpt) {
    add_filter("manage_{$_cpt}_posts_columns", 'aamet_controller_columns');
    add_filter("manage_edit-{$_cpt}_sortable_columns", function ($cols) {
        $cols['aamet_order'] = 'menu_order';
        return $cols;
    });
}

function aamet_controller_column_content($col, $post_id) {
    $pt = get_post_type($post_id);
    if ($col === 'aamet_thumb') {
        if (has_post_thumbnail($post_id)) {
            echo get_the_post_thumbnail($post_id, [48, 48], ['style' => 'border-radius:4px;object-fit:cover;width:48px;height:48px']);
        } else {
            $def = get_post_meta($post_id, '_aamet_default_photo', true);
            if ($def) {
                $src = (strpos($def, 'http') === 0) ? $def : (get_template_directory_uri() . '/' . ltrim($def, '/'));
                echo '<img src="' . esc_url($src) . '" alt="" width="48" height="48" style="border-radius:4px;object-fit:cover;width:48px;height:48px">';
            } else {
                echo '<span style="display:inline-block;width:48px;height:36px;background:#eef2f7;border:1px solid #d0d7e2;border-radius:4px;text-align:center;line-height:36px;font-size:10px;color:#64748b">—</span>';
            }
        }
        return;
    }
    if ($col === 'aamet_order') {
        echo (int) get_post_field('menu_order', $post_id);
        return;
    }
    if ($col === 'aamet_langs') {
        $has_en = trim((string) get_the_title($post_id)) !== '';
        $ta_key = $pt === 'aamet_slide' ? '_aamet_slide_tag_ta' : '_aamet_name_ta';
        $hi_key = $pt === 'aamet_slide' ? '_aamet_slide_tag_hi' : '_aamet_name_hi';
        if ($pt === 'aamet_faculty') {
            $has_ta = trim((string) get_post_meta($post_id, $ta_key, true)) !== '' || trim((string) get_post_meta($post_id, '_aamet_fac_qual_ta', true)) !== '';
            $has_hi = trim((string) get_post_meta($post_id, $hi_key, true)) !== '' || trim((string) get_post_meta($post_id, '_aamet_fac_qual_hi', true)) !== '';
        } else {
            $has_ta = trim((string) get_post_meta($post_id, $ta_key, true)) !== '';
            $has_hi = trim((string) get_post_meta($post_id, $hi_key, true)) !== '';
        }
        $badge = function ($lbl, $ok) {
            $bg = $ok ? '#dcfce7;color:#166534' : '#f1f5f9;color:#64748b';
            return '<span style="display:inline-block;padding:1px 6px;border-radius:4px;font-size:11px;font-weight:600;margin-right:3px;background:' . $bg . '">' . esc_html($lbl) . '</span>';
        };
        echo $badge('EN', $has_en) . $badge('TA', $has_ta) . $badge('HI', $has_hi);
    }
}
foreach (['aamet_slide', 'aamet_guru', 'aamet_faculty'] as $_cpt) {
    add_action("manage_{$_cpt}_posts_custom_column", 'aamet_controller_column_content', 10, 2);
}

/**
 * 3. Meta Boxes for aamet_slide, aamet_guru, aamet_faculty.
 */
add_action('add_meta_boxes', function () {
    add_meta_box('aamet_slide_meta', __('Slide Details (Featured Image = Slide Photo)', 'aamet-blocks'), 'aamet_render_slide_metabox', 'aamet_slide', 'normal', 'high');
    add_meta_box('aamet_guru_meta', __('Guru Lineage Details (Featured Image = 4:5 Portrait)', 'aamet-blocks'), 'aamet_render_guru_metabox', 'aamet_guru', 'normal', 'high');
    add_meta_box('aamet_faculty_meta', __('Faculty Member Details (Featured Image = Portrait)', 'aamet-blocks'), 'aamet_render_faculty_metabox', 'aamet_faculty', 'normal', 'high');
});

function aamet_render_slide_metabox($post) {
    wp_nonce_field('aamet_save_slide_meta', 'aamet_slide_nonce');
    $m = function ($k, $d = '') use ($post) {
        $v = get_post_meta($post->ID, $k, true);
        return $v !== '' ? $v : $d;
    };
    echo '<p><strong>' . esc_html__('Category / Chip Label', 'aamet-blocks') . '</strong></p>';
    aamet_meta_tri(
        ['en' => $m('_aamet_slide_tag_en'), 'ta' => $m('_aamet_slide_tag_ta'), 'hi' => $m('_aamet_slide_tag_hi')],
        ['en' => 'aamet_slide_tag_en', 'ta' => 'aamet_slide_tag_ta', 'hi' => 'aamet_slide_tag_hi']
    );
    echo '<p style="margin-top:12px"><strong>' . esc_html__('Headline (Screen-Reader / Slide Caption)', 'aamet-blocks') . '</strong></p>';
    aamet_meta_tri(
        ['en' => $m('_aamet_slide_headline_en'), 'ta' => $m('_aamet_slide_headline_ta'), 'hi' => $m('_aamet_slide_headline_hi')],
        ['en' => 'aamet_slide_headline_en', 'ta' => 'aamet_slide_headline_ta', 'hi' => 'aamet_slide_headline_hi']
    );
    echo '<p style="margin-top:12px"><strong>' . esc_html__('Lead Summary (Screen-Reader / Caption)', 'aamet-blocks') . '</strong></p>';
    aamet_meta_tri(
        ['en' => $m('_aamet_slide_lead_en'), 'ta' => $m('_aamet_slide_lead_ta'), 'hi' => $m('_aamet_slide_lead_hi')],
        ['en' => 'aamet_slide_lead_en', 'ta' => 'aamet_slide_lead_ta', 'hi' => 'aamet_slide_lead_hi'],
        'textarea', 2
    );
    echo '<div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:10px;margin-top:12px">';
    echo '<div><label><strong>' . esc_html__('Optional Slide Link URL', 'aamet-blocks') . '</strong></label><input type="url" name="aamet_slide_link" value="' . esc_attr($m('_aamet_slide_link')) . '" placeholder="https://..." style="width:100%"></div>';
    echo '<div><label><strong>' . esc_html__('Fallback Bg 1', 'aamet-blocks') . '</strong></label><input type="text" name="aamet_slide_bg1" value="' . esc_attr($m('_aamet_slide_bg1', '#0C1838')) . '" style="width:100%"></div>';
    echo '<div><label><strong>' . esc_html__('Fallback Bg 2', 'aamet-blocks') . '</strong></label><input type="text" name="aamet_slide_bg2" value="' . esc_attr($m('_aamet_slide_bg2', '#14265C')) . '" style="width:100%"></div>';
    echo '<div><label><strong>' . esc_html__('Glyph', 'aamet-blocks') . '</strong></label><input type="text" name="aamet_slide_glyph" value="' . esc_attr($m('_aamet_slide_glyph', 'music')) . '" style="width:100%"></div>';
    echo '</div>';
}

function aamet_render_guru_metabox($post) {
    wp_nonce_field('aamet_save_guru_meta', 'aamet_guru_nonce');
    $m = function ($k, $d = '') use ($post) {
        $v = get_post_meta($post->ID, $k, true);
        return $v !== '' ? $v : $d;
    };
    echo '<p><strong>' . esc_html__('Localized Guru Name (EN Name in Title box above)', 'aamet-blocks') . '</strong></p>';
    aamet_meta_tri(
        ['ta' => $m('_aamet_name_ta'), 'hi' => $m('_aamet_name_hi')],
        ['ta' => 'aamet_name_ta', 'hi' => 'aamet_name_hi']
    );
    $role = $m('_aamet_guru_role', 'successor');
    echo '<p style="margin-top:12px"><label><strong>' . esc_html__('Lineage Role Key:', 'aamet-blocks') . '</strong> </label>';
    echo '<select name="aamet_guru_role"><option value="founder"' . selected($role, 'founder', false) . '>founder</option><option value="successor"' . selected($role, 'successor', false) . '>successor</option></select></p>';
    echo '<p style="margin-top:12px"><strong>' . esc_html__('Biography (leave blank if TBC — no invented text)', 'aamet-blocks') . '</strong></p>';
    aamet_meta_tri(
        ['en' => $m('_aamet_bio_en'), 'ta' => $m('_aamet_bio_ta'), 'hi' => $m('_aamet_bio_hi')],
        ['en' => 'aamet_bio_en', 'ta' => 'aamet_bio_ta', 'hi' => 'aamet_bio_hi'],
        'textarea', 4
    );
    echo '<p style="margin-top:12px"><label><strong>' . esc_html__('Structured Facts JSON (optional — used for Ganesan modal table)', 'aamet-blocks') . '</strong></label><br>';
    echo '<textarea name="aamet_guru_facts_json" rows="4" style="width:100%;font-family:monospace;font-size:12px">' . esc_textarea($m('_aamet_guru_facts_json')) . '</textarea></p>';
    echo '<p style="margin-top:8px"><label><strong>' . esc_html__('As Supplied Verbatim (Tamil narrative block, optional)', 'aamet-blocks') . '</strong></label><br>';
    echo '<textarea name="aamet_guru_tamil_verbatim" rows="4" style="width:100%">' . esc_textarea($m('_aamet_guru_tamil_verbatim')) . '</textarea></p>';
    echo '<p style="margin-top:8px"><label><strong>' . esc_html__('Fallback Theme Photo Path (used when Featured Image is unset)', 'aamet-blocks') . '</strong></label><br>';
    echo '<input type="text" name="aamet_default_photo" value="' . esc_attr($m('_aamet_default_photo')) . '" style="width:100%"></p>';
}

function aamet_render_faculty_metabox($post) {
    wp_nonce_field('aamet_save_faculty_meta', 'aamet_faculty_nonce');
    $m = function ($k, $d = '') use ($post) {
        $v = get_post_meta($post->ID, $k, true);
        return $v !== '' ? $v : $d;
    };
    echo '<p><strong>' . esc_html__('Localized Name (EN Name in Title box above; leave [TBC] if pending)', 'aamet-blocks') . '</strong></p>';
    aamet_meta_tri(
        ['ta' => $m('_aamet_name_ta'), 'hi' => $m('_aamet_name_hi')],
        ['ta' => 'aamet_name_ta', 'hi' => 'aamet_name_hi']
    );
    echo '<p style="margin-top:12px"><label><strong>' . esc_html__('Subject Chip (e.g. Vocal, Veena, Flute, Violin, Mridangam, Bharatanatyam)', 'aamet-blocks') . '</strong></label><br>';
    echo '<input type="text" name="aamet_fac_subject" value="' . esc_attr($m('_aamet_fac_subject')) . '" style="width:100%;max-width:340px"></p>';
    echo '<p style="margin-top:12px"><strong>' . esc_html__('Qualification (leave blank if [TBC])', 'aamet-blocks') . '</strong></p>';
    aamet_meta_tri(
        ['en' => $m('_aamet_fac_qual_en'), 'ta' => $m('_aamet_fac_qual_ta'), 'hi' => $m('_aamet_fac_qual_hi')],
        ['en' => 'aamet_fac_qual_en', 'ta' => 'aamet_fac_qual_ta', 'hi' => 'aamet_fac_qual_hi']
    );
}

add_action('save_post', function ($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    $pt = get_post_type($post_id);
    if ($pt === 'aamet_slide' && isset($_POST['aamet_slide_nonce']) && wp_verify_nonce(wp_unslash($_POST['aamet_slide_nonce']), 'aamet_save_slide_meta')) {
        foreach (['tag_en', 'tag_ta', 'tag_hi', 'headline_en', 'headline_ta', 'headline_hi', 'bg1', 'bg2', 'glyph'] as $f) {
            if (isset($_POST['aamet_slide_' . $f])) {
                update_post_meta($post_id, '_aamet_slide_' . $f, sanitize_text_field(wp_unslash($_POST['aamet_slide_' . $f])));
            }
        }
        foreach (['lead_en', 'lead_ta', 'lead_hi'] as $f) {
            if (isset($_POST['aamet_slide_' . $f])) {
                update_post_meta($post_id, '_aamet_slide_' . $f, sanitize_textarea_field(wp_unslash($_POST['aamet_slide_' . $f])));
            }
        }
        if (isset($_POST['aamet_slide_link'])) {
            update_post_meta($post_id, '_aamet_slide_link', esc_url_raw(wp_unslash($_POST['aamet_slide_link'])));
        }
    } elseif ($pt === 'aamet_guru' && isset($_POST['aamet_guru_nonce']) && wp_verify_nonce(wp_unslash($_POST['aamet_guru_nonce']), 'aamet_save_guru_meta')) {
        foreach (['name_ta', 'name_hi', 'default_photo'] as $f) {
            if (isset($_POST['aamet_' . $f])) {
                update_post_meta($post_id, '_aamet_' . $f, sanitize_text_field(wp_unslash($_POST['aamet_' . $f])));
            }
        }
        if (isset($_POST['aamet_guru_role'])) {
            $role = sanitize_key(wp_unslash($_POST['aamet_guru_role']));
            update_post_meta($post_id, '_aamet_guru_role', in_array($role, ['founder', 'successor'], true) ? $role : 'successor');
        }
        foreach (['bio_en', 'bio_ta', 'bio_hi'] as $f) {
            if (isset($_POST['aamet_' . $f])) {
                update_post_meta($post_id, '_aamet_' . $f, sanitize_textarea_field(wp_unslash($_POST['aamet_' . $f])));
            }
        }
        if (isset($_POST['aamet_guru_facts_json'])) {
            update_post_meta($post_id, '_aamet_guru_facts_json', wp_unslash($_POST['aamet_guru_facts_json']));
        }
        if (isset($_POST['aamet_guru_tamil_verbatim'])) {
            update_post_meta($post_id, '_aamet_guru_tamil_verbatim', sanitize_textarea_field(wp_unslash($_POST['aamet_guru_tamil_verbatim'])));
        }
    } elseif ($pt === 'aamet_faculty' && isset($_POST['aamet_faculty_nonce']) && wp_verify_nonce(wp_unslash($_POST['aamet_faculty_nonce']), 'aamet_save_faculty_meta')) {
        foreach (['name_ta', 'name_hi', 'fac_subject', 'fac_qual_en', 'fac_qual_ta', 'fac_qual_hi'] as $f) {
            if (isset($_POST['aamet_' . $f])) {
                update_post_meta($post_id, '_aamet_' . $f, sanitize_text_field(wp_unslash($_POST['aamet_' . $f])));
            }
        }
    }
});

/**
 * 4. "AAMET Order" Drag-and-Drop Reorder Screen + AJAX Handler.
 */
add_action('admin_menu', function () {
    add_submenu_page(
        'aamet-content',
        __('AAMET Order', 'aamet-blocks'),
        __('AAMET Order', 'aamet-blocks'),
        'manage_options',
        'aamet-order',
        'aamet_render_order_page'
    );
}, 20);

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'site-settings_page_aamet-order' && strpos((string) $hook, 'aamet-order') === false) {
        return;
    }
    wp_enqueue_script('jquery-ui-sortable');
});

add_action('wp_ajax_aamet_save_order', function () {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Permission denied'], 403);
    }
    check_ajax_referer('aamet_order_nonce', 'nonce');
    $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? array_map('absint', $_POST['ids']) : [];
    foreach ($ids as $pos => $pid) {
        if ($pid > 0 && current_user_can('edit_post', $pid)) {
            wp_update_post([
                'ID'         => $pid,
                'menu_order' => (int) $pos,
            ]);
        }
    }
    wp_send_json_success(['count' => count($ids)]);
});

function aamet_render_order_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $tabs = [
        'slides'        => __('Slides', 'aamet-blocks'),
        'gurus'         => __('Gurus', 'aamet-blocks'),
        'faculty'       => __('Faculty', 'aamet-blocks'),
        'academics'     => __('Academics Courses', 'aamet-blocks'),
        'folders'       => __('Folders & Docs', 'aamet-blocks'),
        'donate_photos' => __('Donate Photos', 'aamet-blocks'),
        'facilities'    => __('Facilities', 'aamet-blocks'),
    ];
    $tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'slides';
    if (!array_key_exists($tab, $tabs)) {
        $tab = 'slides';
    }
    $nonce = wp_create_nonce('aamet_order_nonce');
    ?>
    <div class="wrap">
      <h1><?php esc_html_e('AAMET Order — Drag & Drop Reorder', 'aamet-blocks'); ?></h1>
      <h2 class="nav-tab-wrapper">
        <?php foreach ($tabs as $tk => $tl) : ?>
          <a href="<?php echo esc_url(admin_url('admin.php?page=aamet-order&tab=' . $tk)); ?>" class="nav-tab <?php echo $tk === $tab ? 'nav-tab-active' : ''; ?>"><?php echo esc_html($tl); ?></a>
        <?php endforeach; ?>
      </h2>
      <?php if ($tab === 'folders') :
        $ex_terms = function_exists('aamet_explorer_terms_map') ? aamet_explorer_terms_map() : [];
        $cur_ex   = isset($_GET['ex']) ? sanitize_key(wp_unslash($_GET['ex'])) : 'lib-tamil';
        if (!array_key_exists($cur_ex, $ex_terms)) $cur_ex = 'lib-tamil';
        $ex_folders = get_posts([
            'post_type'      => 'aamet_folder',
            'post_status'    => ['publish', 'draft'],
            'posts_per_page' => -1,
            'orderby'        => ['menu_order' => 'ASC', 'ID' => 'ASC'],
            'tax_query'      => [['taxonomy' => 'aamet_explorer', 'field' => 'slug', 'terms' => $cur_ex]],
        ]);
        $by_parent = [];
        foreach ($ex_folders as $ef) { $by_parent[(int) $ef->post_parent][] = $ef; }
      ?>
        <div style="margin:14px 0">
          <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" style="display:flex;gap:8px;align-items:center">
            <input type="hidden" name="page" value="aamet-order"><input type="hidden" name="tab" value="folders">
            <label><strong><?php esc_html_e('Explorer Term:', 'aamet-blocks'); ?></strong></label>
            <select name="ex" onchange="this.form.submit()">
              <?php foreach ($ex_terms as $slug => $lbl) : ?>
                <option value="<?php echo esc_attr($slug); ?>"<?php selected($cur_ex, $slug); ?>><?php echo esc_html($lbl); ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>
        <div id="aametOrderStatus" style="margin:8px 0;font-weight:600;color:#0E5548"></div>
        <?php foreach ($by_parent as $pid => $group) :
          $p_lbl = $pid === 0 ? __('Root Level Folders', 'aamet-blocks') : ('Inside: ' . get_the_title($pid));
        ?>
          <h3 style="margin-top:16px"><?php echo esc_html($p_lbl); ?></h3>
          <ul class="aamet-sortable-list" style="max-width:680px;margin-top:8px">
            <?php foreach ($group as $gf) : ?>
              <li data-id="<?php echo (int) $gf->ID; ?>" style="display:flex;align-items:center;gap:12px;padding:10px 14px;background:#fff;border:1px solid #d0d7e2;border-radius:6px;margin-bottom:8px;cursor:grab">
                <span class="dashicons dashicons-menu" style="color:#64748b"></span>
                <strong style="flex:1"><?php echo esc_html($gf->post_title); ?></strong>
                <span style="font-size:12px;color:#64748b"><?php echo esc_html($gf->post_name . ' · #' . (int) $gf->menu_order); ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endforeach; ?>
        <script>
        jQuery(function($){
          $('.aamet-sortable-list').sortable({
            update: function(){
              var ids = $(this).find('li').map(function(){ return $(this).data('id'); }).get();
              $('#aametOrderStatus').text('Saving order...');
              $.post(ajaxurl, { action: 'aamet_save_order', nonce: '<?php echo esc_js($nonce); ?>', ids: ids }, function(res){
                if (res && res.success) $('#aametOrderStatus').text('Order saved (' + ids.length + ' items).');
              });
            }
          });
        });
        </script>
      <?php else :
        $items = [];
        if ($tab === 'slides' || $tab === 'gurus' || $tab === 'faculty' || $tab === 'donate_photos' || $tab === 'facilities') {
            $pt_map = [
                'slides'        => 'aamet_slide',
                'gurus'         => 'aamet_guru',
                'faculty'       => 'aamet_faculty',
                'donate_photos' => 'aamet_donate_photo',
                'facilities'    => 'aamet_facility',
            ];
            $items  = get_posts([
                'post_type'      => $pt_map[$tab],
                'post_status'    => ['publish', 'draft'],
                'posts_per_page' => -1,
                'orderby'        => ['menu_order' => 'ASC', 'ID' => 'ASC'],
            ]);
        } elseif ($tab === 'academics') {
            $acad = get_page_by_path('academics');
            $acad_id = $acad ? (int) $acad->ID : 0;
            if ($acad_id > 0) {
                $course_slugs = ['bharatanatyam', 'vocal', 'veena', 'flute', 'violin', 'harmonium', 'mridangam', 'tabla'];
                $children = get_posts([
                    'post_type'      => 'page',
                    'post_parent'    => $acad_id,
                    'post_status'    => ['publish', 'draft'],
                    'posts_per_page' => -1,
                    'orderby'        => ['menu_order' => 'ASC', 'ID' => 'ASC'],
                ]);
                foreach ($children as $ch) {
                    if (in_array($ch->post_name, $course_slugs, true)) {
                        $items[] = $ch;
                    }
                }
            }
        }
      ?>
        <p style="margin-top:12px"><?php esc_html_e('Drag rows to reorder. Changes save automatically via AJAX and update the front-end immediately.', 'aamet-blocks'); ?></p>
        <div id="aametOrderStatus" style="margin:8px 0;font-weight:600;color:#0E5548"></div>
        <ul id="aametSortable" style="max-width:680px;margin-top:12px">
          <?php foreach ($items as $it) :
            $thumb = get_the_post_thumbnail_url($it->ID, 'thumbnail');
            if (!$thumb) {
                $def = get_post_meta($it->ID, '_aamet_default_photo', true);
                if ($def) $thumb = (strpos($def, 'http') === 0) ? $def : (get_template_directory_uri() . '/' . ltrim($def, '/'));
            }
          ?>
            <li data-id="<?php echo (int) $it->ID; ?>" style="display:flex;align-items:center;gap:12px;padding:10px 14px;background:#fff;border:1px solid #d0d7e2;border-radius:6px;margin-bottom:8px;cursor:grab">
              <span class="dashicons dashicons-menu" style="color:#64748b"></span>
              <?php if ($thumb) : ?>
                <img src="<?php echo esc_url($thumb); ?>" alt="" width="40" height="40" style="width:40px;height:40px;object-fit:cover;border-radius:4px">
              <?php else : ?>
                <span style="width:40px;height:40px;background:#f1f5f9;border-radius:4px;display:inline-flex;align-items:center;justify-content:center;color:#64748b;font-size:11px">—</span>
              <?php endif; ?>
              <strong style="flex:1"><?php echo esc_html($it->post_title ?: '[' . $it->post_name . ']'); ?></strong>
              <span style="font-size:12px;color:#64748b"><?php echo esc_html(ucfirst($it->post_status) . ' · #' . (int) $it->menu_order); ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
        <script>
        jQuery(function($){
          $('#aametSortable').sortable({
            update: function(){
              var ids = $('#aametSortable li').map(function(){ return $(this).data('id'); }).get();
              $('#aametOrderStatus').text('Saving order...');
              $.post(ajaxurl, { action: 'aamet_save_order', nonce: '<?php echo esc_js($nonce); ?>', ids: ids }, function(res){
                if (res && res.success) {
                  $('#aametOrderStatus').text('Order saved (' + ids.length + ' items).');
                } else {
                  $('#aametOrderStatus').text('Save error.');
                }
              });
            }
          });
        });
        </script>
      <?php endif; ?>
    </div>
    <?php
}

/**
 * 5. One-Time Guarded Reference Seeder for Phase 18 CPTs + Academics Courses menu_order.
 */
function aamet_p18_maybe_seed($force = false) {
    if (!$force && get_option('aamet_p18_seeded_v1') === '1') {
        return;
    }

    // Seed 3 Hero Slides if 0 exist
    $existing_slides = wp_count_posts('aamet_slide');
    if (($existing_slides->publish ?? 0) + ($existing_slides->draft ?? 0) === 0) {
        $slides_seed = [
            [
                'title'   => 'Guru Lineage',
                'tag'     => ['en' => 'Guru Lineage', 'ta' => 'குரு பரம்பரை', 'hi' => 'गुरु परंपरा'],
                'h'       => ['en' => 'A living lineage of music, devotion and service', 'ta' => 'இசை, பக்தி, சேவையின் உயிருள்ள பரம்பரை', 'hi' => 'संगीत, भक्ति और सेवा की जीवित परंपरा'],
                'lead'    => ['en' => 'Six Swamigals, one unbroken stream — from Arutguru Acchuthadasar to the present day.', 'ta' => 'ஆறு ஸ்வாமிகள், ஒரே தொடர்ச்சி — அருட்குரு அச்சுததாசர் முதல் இன்று வரை.', 'hi' => 'छह स्वामीगल, एक अखंड धारा — अरुत्गुरु अच्चुतदासर से आज तक।'],
                'bg1'     => '#0C1838', 'bg2' => '#14265C', 'glyph' => 'music',
            ],
            [
                'title'   => 'Music Education',
                'tag'     => ['en' => 'Music Education', 'ta' => 'இசைக் கல்வி', 'hi' => 'संगीत शिक्षा'],
                'h'       => ['en' => 'Learn Carnatic and Tamil music — freely, for everyone', 'ta' => 'தமிழ் இசையை இலவசமாகக் கற்றுக்கொள்ளுங்கள்', 'hi' => 'कर्नाटक एवं तमिल संगीत — सबके लिए निःशुल्क'],
                'lead'    => ['en' => 'Open programmes, self-study modules, recordings and lectures through Learn-Swayam.', 'ta' => 'திறந்த பாடத்திட்டங்கள், சுய கற்றல் தொகுதிகள், பதிவுகள், விரிவுரைகள்.', 'hi' => 'खुले पाठ्यक्रम, स्व-अध्ययन मॉड्यूल, रिकॉर्डिंग एवं व्याख्यान।'],
                'bg1'     => '#3D0F16', 'bg2' => '#7A1F2B', 'glyph' => 'veena',
            ],
            [
                'title'   => 'Inclusion & Rehabilitation',
                'tag'     => ['en' => 'Inclusion & Rehabilitation', 'ta' => 'உள்ளடக்கம் & மறுவாழ்வு', 'hi' => 'समावेशन एवं पुनर्वास'],
                'h'       => ['en' => 'Music as therapy, skill as dignity', 'ta' => 'இசை சிகிச்சையாக, திறன் மாண்பாக', 'hi' => 'संगीत चिकित्सा के रूप में, कौशल गरिमा के रूप में'],
                'lead'    => ['en' => 'Braille notes, recordings, therapies and six vocational trades for VI / PWD learners.', 'ta' => 'பிரெயில் குறிப்புகள், பதிவுகள், சிகிச்சைகள், ஆறு தொழில் பயிற்சிகள்.', 'hi' => 'ब्रेल नोट्स, रिकॉर्डिंग, चिकित्सा और छह व्यावसायिक प्रशिक्षण।'],
                'bg1'     => '#062A33', 'bg2' => '#0E5561', 'glyph' => 'lotus',
            ],
        ];
        foreach ($slides_seed as $idx => $sd) {
            $pid = wp_insert_post([
                'post_type'   => 'aamet_slide',
                'post_status' => 'publish',
                'post_title'  => $sd['title'],
                'menu_order'  => $idx,
            ]);
            if ($pid && !is_wp_error($pid)) {
                foreach (['en', 'ta', 'hi'] as $lc) {
                    update_post_meta($pid, "_aamet_slide_tag_{$lc}", $sd['tag'][$lc]);
                    update_post_meta($pid, "_aamet_slide_headline_{$lc}", $sd['h'][$lc]);
                    update_post_meta($pid, "_aamet_slide_lead_{$lc}", $sd['lead'][$lc]);
                }
                update_post_meta($pid, '_aamet_slide_bg1', $sd['bg1']);
                update_post_meta($pid, '_aamet_slide_bg2', $sd['bg2']);
                update_post_meta($pid, '_aamet_slide_glyph', $sd['glyph']);
            }
        }
    }

    // Seed 6 Gurus if 0 exist
    $existing_gurus = wp_count_posts('aamet_guru');
    if (($existing_gurus->publish ?? 0) + ($existing_gurus->draft ?? 0) === 0 && function_exists('aamet_content_defaults')) {
        $defaults = aamet_content_defaults();
        $ganesan_facts = [
            ['lbl_en'=>'Birth name','lbl_ta'=>'இயற்பெயர்','lbl_hi'=>'मूल नाम','val_en'=>'Ganesan','val_ta'=>'கணேசன்','val_hi'=>'गणेशन'],
            ['lbl_en'=>'Special name','lbl_ta'=>'சிறப்புப் பெயர்','lbl_hi'=>'विशेष नाम','val_en'=>'Ganapathi','val_ta'=>'கணபதி','val_hi'=>'गणपति'],
            ['lbl_en'=>'Parents','lbl_ta'=>'பெற்றோர்','lbl_hi'=>'माता-पिता','val_en'=>'Raju & Santha Ammal','val_ta'=>'ராஜூ, சாந்தா அம்மாள்','val_hi'=>'राजू और शांता अम्माल'],
            ['lbl_en'=>'Born','lbl_ta'=>'பிறந்த நாள்','lbl_hi'=>'जन्म तिथि','val_en'=>'13 Feb 1969','val_ta'=>'13.2.1969','val_hi'=>'13 फ़रवरी 1969'],
            ['lbl_en'=>'Birthplace','lbl_ta'=>'பிறந்த ஊர்','lbl_hi'=>'जन्म स्थान','val_en'=>'Nallatrur','val_ta'=>'நல்லாற்றுார்','val_hi'=>'नल्लात्रूर','warn'=>true],
            ['lbl_en'=>'Spouse','lbl_ta'=>'மனைவி','lbl_hi'=>'जीवनसाथी','val_en'=>'Renuka Ammal','val_ta'=>'ரேணுகா அம்மா','val_hi'=>'रेणुका अम्माल'],
            ['lbl_en'=>'Children','lbl_ta'=>'பிள்ளைகள்','lbl_hi'=>'संतान','val_en'=>'Prasanna Kumar & Guru Prasad','val_ta'=>'பிரசன்ன குமார், குரு பிரசாத்','val_hi'=>'प्रसन्न कुमार और गुरु प्रसाद'],
            ['lbl_en'=>'Profession','lbl_ta'=>'பணி','lbl_hi'=>'व्यवसाय','val_en'=>'Teacher','val_ta'=>'ஆசிரியர்','val_hi'=>'शिक्षक'],
            ['lbl_en'=>'Guru','lbl_ta'=>'குரு','lbl_hi'=>'गुरु','val_en'=>'Sadhguru Mahan Sri Ganapathy Swamigal','val_ta'=>'சத்குரு மகான் ஸ்ரீ கணபதி சுவாமிகள்','val_hi'=>'सद्गुरु महान श्री गणपति स्वामीगल'],
            ['lbl_en'=>'Initiation','lbl_ta'=>'தீட்சை பெற்ற நாள்','lbl_hi'=>'दीक्षा दिवस','val_en'=>'19 Jun 1997, Arumbathapuram, Puducherry','val_ta'=>'19.6.1997, அரும்பார்த்தபுரம், புதுச்சேரி','val_hi'=>'19 जून 1997, अरुम्बाथपुरम, पुदुचेरी'],
            ['lbl_en'=>'Jeeva samadhi','lbl_ta'=>'ஜீவ சமாதி அடைந்த நாள்','lbl_hi'=>'जीव समाधि दिवस','val_en'=>'19 Jan 2016 (Thai month, Karthigai star)','val_ta'=>'19.1.2016 (தை மாதம், கார்த்திகை நட்சத்திரம்)','val_hi'=>'19 जनवरी 2016 (थाई मास, कार्तिगई नक्षत्र)'],
            ['lbl_en'=>'Samadhi place','lbl_ta'=>'ஜீவ சமாதி அமைவிடம்','lbl_hi'=>'समाधि स्थल','val_en'=>'Sri Saranam, Nallavur','val_ta'=>'ஸ்ரீ சரணம், நல்லாவூர்','val_hi'=>'श्री शरणम्, नल्लावूर','warn'=>true],
        ];
        $ganesan_tamil = "பெயர் : கணேசன்\nசிறப்புப் பெயர் : கணபதி\nபெற்றோர் : ராஜூ, சாந்தா அம்மாள்\nபிறந்த நாள் : 13.2.1969\nபிறந்த ஊர் : நல்லாற்றுார்\nமனைவி : ரேணுகா அம்மா\nபிள்ளைகள் : பிரசன்ன குமார், குரு பிரசாத்\nபணி : ஆசிரியர்\nகுரு : சத்குரு மகான் ஸ்ரீ கணபதி சுவாமிகள்\nதீட்சை பெற்ற நாள் : 19.6.1997, அரும்பார்த்தபுரம், புதுச்சேரி\nஜீவ சமாதி அடைந்த நாள் : 19.1.2016 (தை மாதம், கார்த்திகை நட்சத்திரம்)\nஜீவ சமாதி அமைவிடம் : ஸ்ரீ சரணம், நல்லாவூர்";

        foreach (($defaults['gurus'] ?? []) as $gi => $gu) {
            $pid = wp_insert_post([
                'post_type'   => 'aamet_guru',
                'post_status' => 'publish',
                'post_title'  => $gu['name'],
                'menu_order'  => $gi,
            ]);
            if ($pid && !is_wp_error($pid)) {
                $rk = ($gu['role_key'] ?? '') === 'founderLineage' ? 'founder' : 'successor';
                update_post_meta($pid, '_aamet_guru_role', $rk);
                $bio_en = $gu['bio']['en'] ?? ($gu['note'] ?? '');
                update_post_meta($pid, '_aamet_bio_en', $bio_en);
                update_post_meta($pid, '_aamet_bio_ta', $gu['bio']['ta'] ?? '');
                update_post_meta($pid, '_aamet_bio_hi', $gu['bio']['hi'] ?? '');
                if (!empty($gu['photo'])) {
                    update_post_meta($pid, '_aamet_default_photo', $gu['photo']);
                }
                if ($gi === 5 || stripos((string) $gu['name'], 'Ganesan') !== false) {
                    update_post_meta($pid, '_aamet_guru_facts_json', wp_json_encode($ganesan_facts, JSON_UNESCAPED_UNICODE));
                    update_post_meta($pid, '_aamet_guru_tamil_verbatim', $ganesan_tamil);
                }
            }
        }
    }

    // Seed 6 Faculty members if 0 exist
    $existing_fac = wp_count_posts('aamet_faculty');
    if (($existing_fac->publish ?? 0) + ($existing_fac->draft ?? 0) === 0 && function_exists('aamet_content_defaults')) {
        $defaults = aamet_content_defaults();
        foreach (($defaults['faculty'] ?? []) as $fi => $fa) {
            $pid = wp_insert_post([
                'post_type'   => 'aamet_faculty',
                'post_status' => 'publish',
                'post_title'  => !empty($fa['name']) ? $fa['name'] : '[TBC]',
                'menu_order'  => $fi,
            ]);
            if ($pid && !is_wp_error($pid)) {
                update_post_meta($pid, '_aamet_fac_subject', $fa['subject'] ?? '');
                update_post_meta($pid, '_aamet_fac_qual_en', $fa['qual'] ?? '');
            }
        }
    }

    // Set initial menu_order for Academics child course pages
    $course_order = ['bharatanatyam', 'vocal', 'veena', 'flute', 'violin', 'harmonium', 'mridangam', 'tabla'];
    foreach (['', 'ta', 'hi'] as $lc) {
        $acad_slug = $lc ? "academics-{$lc}" : 'academics';
        $acad = get_page_by_path($acad_slug);
        if (!$acad) continue;
        $children = get_posts([
            'post_type'      => 'page',
            'post_parent'    => (int) $acad->ID,
            'post_status'    => ['publish', 'draft'],
            'posts_per_page' => -1,
        ]);
        foreach ($children as $ch) {
            $base_slug = $lc ? preg_replace('/-' . $lc . '$/', '', $ch->post_name) : $ch->post_name;
            $pos = array_search($base_slug, $course_order, true);
            if ($pos !== false && (int) $ch->menu_order !== $pos) {
                wp_update_post(['ID' => $ch->ID, 'menu_order' => $pos]);
            }
        }
    }

    update_option('aamet_p18_seeded_v1', '1', false);
}
add_action('admin_init', function () {
    if (is_admin() && current_user_can('manage_options')) {
        aamet_p18_maybe_seed(false);
    }
});

/**
 * 6. Dynamic Block Filters:
 *    - .is-style-course-grid -> /academics/ children ordered by menu_order ASC
 *    - .pr-grid with .pr-subj -> live aamet_faculty CPTs ordered by menu_order ASC
 */
add_filter('render_block', function ($block_content, $block) {
    if (($block['blockName'] ?? '') !== 'core/group') {
        return $block_content;
    }
    $cls = $block['attrs']['className'] ?? '';

    if (strpos($cls, 'pr-grid') !== false && strpos($block_content, 'pr-subj') !== false) {
        $rendered = render_block([
            'blockName' => 'aamet/people-grid',
            'attrs'     => ['variant' => 'faculty'],
        ]);
        if (trim($rendered) !== '') {
            return str_replace('class="wp-block-aamet-people-grid pr-grid"', 'class="wp-block-group pr-grid two"', $rendered);
        }
        return $block_content;
    }

    if (strpos($cls, 'is-style-course-grid') === false) {
        return $block_content;
    }
    $lang = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';
    $acad_path = $lang === 'en' ? 'academics' : "academics-{$lang}";
    $acad_page = get_page_by_path($acad_path);
    if (!$acad_page && $lang !== 'en') {
        $acad_page = get_page_by_path('academics');
    }
    if (!$acad_page) {
        return $block_content;
    }
    $children = get_posts([
        'post_type'      => 'page',
        'post_parent'    => (int) $acad_page->ID,
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => ['menu_order' => 'ASC', 'ID' => 'ASC'],
    ]);
    if (empty($children)) {
        return $block_content;
    }

    $slug_art = [
        'bharatanatyam' => '1.Bharatham.jpg',
        'vocal'         => '2.Vocal.jpg',
        'veena'         => '3.Veenai.jpg',
        'flute'         => '4.Flute.jpg',
        'violin'        => '5.Violin.jpg',
        'harmonium'     => '6.Harmonium.jpg',
        'mridangam'     => '7.Mridangam.jpg',
        'tabla'         => '8.Tabla.jpg',
    ];
    $slug_loc = [
        'bharatanatyam' => ['en' => 'Bharatanatyam', 'ta' => 'பரதநாட்டியம்', 'hi' => 'भरतनाट्यम'],
        'vocal'         => ['en' => 'Vocal (Carnatic & Tamil)', 'ta' => 'குரலிசை (கர்நாடகம் & தமிழ்)', 'hi' => 'गायन (कर्नाटक एवं तमिल)'],
        'veena'         => ['en' => 'Veena', 'ta' => 'வீணை', 'hi' => 'वीणा'],
        'flute'         => ['en' => 'Flute', 'ta' => 'புல்லாங்குழல்', 'hi' => 'बाँसुरी'],
        'violin'        => ['en' => 'Violin', 'ta' => 'வயலின்', 'hi' => 'वायलिन'],
        'harmonium'     => ['en' => 'Harmonium', 'ta' => 'ஹார்மோனியம்', 'hi' => 'हारमोनियम'],
        'mridangam'     => ['en' => 'Mridangam', 'ta' => 'மிருதங்கம்', 'hi' => 'मृदंगम'],
        'tabla'         => ['en' => 'Tabla', 'ta' => 'தபேலா', 'hi' => 'तबला'],
    ];
    $valid_bases = array_keys($slug_art);
    $cta_lbl = function_exists('aamet_pick_lang')
        ? aamet_pick_lang(['en' => 'Programmes Offered', 'ta' => 'வழங்கப்படும் பாடத்திட்டங்கள்', 'hi' => 'उपलब्ध पाठ्यक्रम'], $lang)
        : 'Programmes Offered';
    $theme_img = get_template_directory_uri() . '/assets/img/photos/programmes_offered/';

    $cards = '';
    foreach ($children as $ch) {
        $base = preg_replace('/-(ta|hi)$/', '', $ch->post_name);
        if (!in_array($base, $valid_bases, true)) {
            continue;
        }
        $cover = get_the_post_thumbnail_url($ch->ID, 'large');
        if (!$cover && isset($slug_art[$base])) {
            $cover = $theme_img . $slug_art[$base];
        }
        $en_title  = $slug_loc[$base]['en'] ?? $ch->post_title;
        $loc_title = ($lang === 'hi') ? ($slug_loc[$base]['hi'] ?? $en_title) : ($slug_loc[$base]['ta'] ?? $en_title);
        $loc_cls   = ($lang === 'hi') ? 'hi' : 'ta';
        $href      = get_permalink($ch->ID);

        $cards .= '<div class="wp-block-group card course clickcard is-style-course-card">'
            . '<figure class="wp-block-image size-full art"><img src="' . esc_url($cover) . '" alt="' . esc_attr($en_title . ' — course illustration') . '"/></figure>'
            . '<div class="wp-block-group body course-card-body">'
            . '<h3 class="wp-block-heading">' . esc_html($en_title) . ' · <span class="' . esc_attr($loc_cls) . '">' . esc_html($loc_title) . '</span></h3>'
            . '<p><a class="go course-go" href="' . esc_url($href) . '">' . esc_html($cta_lbl) . ' →</a></p>'
            . '</div></div>';
    }
    if ($cards === '') {
        return $block_content;
    }
    return '<div class="wp-block-group grid g4 is-style-course-grid">' . $cards . '</div>';
}, 10, 2);
