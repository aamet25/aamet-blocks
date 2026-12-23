<?php
/**
 * Custom Post Types for Notices, Activities, and Gallery Albums,
 * plus meta boxes, admin list columns, and frontend JS data builder.
 *
 * @package AAMET
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register aamet_notice, aamet_activity, and aamet_album CPTs.
 */
function aamet_register_list_cpts() {
    register_post_type('aamet_notice', [
        'labels' => [
            'name'          => __('Notices', 'aamet'),
            'singular_name' => __('Notice', 'aamet'),
            'add_new_item'  => __('Add New Notice', 'aamet'),
            'edit_item'     => __('Edit Notice', 'aamet'),
        ],
        'public'       => false,
        'show_ui'      => true,
        'show_in_menu' => true,
        'menu_icon'    => 'dashicons-megaphone',
        'menu_position'=> 26,
        'supports'     => ['title'],
        'capability_type' => 'post',
    ]);

    register_post_type('aamet_activity', [
        'labels' => [
            'name'          => __('Activities', 'aamet'),
            'singular_name' => __('Activity', 'aamet'),
            'add_new_item'  => __('Add New Activity', 'aamet'),
            'edit_item'     => __('Edit Activity', 'aamet'),
        ],
        'public'       => false,
        'show_ui'      => true,
        'show_in_menu' => true,
        'menu_icon'    => 'dashicons-calendar-alt',
        'menu_position'=> 27,
        'supports'     => ['title', 'thumbnail'],
        'capability_type' => 'post',
    ]);

    register_post_type('aamet_album', [
        'labels' => [
            'name'          => __('Gallery Albums', 'aamet'),
            'singular_name' => __('Gallery Album', 'aamet'),
            'add_new_item'  => __('Add New Album', 'aamet'),
            'edit_item'     => __('Edit Album', 'aamet'),
        ],
        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => true,
        'hierarchical'  => true,
        'menu_icon'     => 'dashicons-format-gallery',
        'menu_position' => 28,
        'supports'      => ['title', 'thumbnail', 'page-attributes'],
        'capability_type' => 'post',
    ]);
}
add_action('init', 'aamet_register_list_cpts');

/**
 * Enqueue admin CSS + media picker JS only on the 3 list CPT edit screens.
 */
function aamet_lists_admin_assets($hook) {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || !in_array($screen->post_type, ['aamet_notice', 'aamet_activity', 'aamet_album'], true)) {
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

    if (in_array($hook, ['post.php', 'post-new.php'], true)) {
        wp_enqueue_media();
        wp_enqueue_script(
            'aamet-admin-lists',
            $uri . '/assets/js/admin-lists.js',
            [],
            file_exists($dir . '/assets/js/admin-lists.js') ? filemtime($dir . '/assets/js/admin-lists.js') : '1.0.0',
            true
        );
    }
}
add_action('admin_enqueue_scripts', 'aamet_lists_admin_assets');

/**
 * Update Title placeholder to clarify EN title entry.
 */
function aamet_cpt_title_placeholder($title, $post) {
    if (in_array($post->post_type, ['aamet_notice', 'aamet_activity', 'aamet_album'], true)) {
        return __('Enter English (EN) title here', 'aamet');
    }
    return $title;
}
add_filter('enter_title_here', 'aamet_cpt_title_placeholder', 10, 2);

/**
 * Register meta boxes for the 3 list CPTs.
 */
function aamet_add_list_metaboxes() {
    add_meta_box('aamet_notice_meta', __('Notice Details (EN Title above · Multilingual fields below)', 'aamet'), 'aamet_render_notice_metabox', 'aamet_notice', 'normal', 'high');
    add_meta_box('aamet_activity_meta', __('Activity Details (EN Title above · Status computed automatically from dates)', 'aamet'), 'aamet_render_activity_metabox', 'aamet_activity', 'normal', 'high');
    add_meta_box('aamet_album_meta', __('Gallery Album Media & Details (EN Title above)', 'aamet'), 'aamet_render_album_metabox', 'aamet_album', 'normal', 'high');
}
add_action('add_meta_boxes', 'aamet_add_list_metaboxes');

/**
 * Helper: render side-by-side EN / TA / HI inputs (or TA/HI alongside EN title note).
 */
function aamet_meta_tri($vals, $names, $type = 'text', $rows = 4) {
    $langs = ['en' => 'EN', 'ta' => 'தமிழ் (blank = EN fallback)', 'hi' => 'हिन्दी (blank = EN fallback)'];
    echo '<div class="aamet-tri">';
    foreach ($langs as $code => $lbl) {
        if (!isset($names[$code])) {
            continue;
        }
        $val = isset($vals[$code]) ? (string) $vals[$code] : '';
        echo '<div class="aamet-lang-col">';
        echo '<label>' . esc_html($lbl) . '</label>';
        if ($type === 'textarea') {
            echo '<textarea name="' . esc_attr($names[$code]) . '" rows="' . (int) $rows . '">' . esc_textarea($val) . '</textarea>';
        } else {
            echo '<input type="text" name="' . esc_attr($names[$code]) . '" value="' . esc_attr($val) . '">';
        }
        echo '</div>';
    }
    echo '</div>';
}

/**
 * Render Notice meta box.
 */
function aamet_render_notice_metabox($post) {
    wp_nonce_field('aamet_save_list_meta', 'aamet_list_meta_nonce');

    $is_new   = ($post->post_status === 'auto-draft');
    $title_ta = get_post_meta($post->ID, '_aamet_title_ta', true);
    $title_hi = get_post_meta($post->ID, '_aamet_title_hi', true);
    $date     = get_post_meta($post->ID, '_aamet_notice_date', true) ?: gmdate('Y-m-d');
    $last     = get_post_meta($post->ID, '_aamet_notice_last', true);
    $cat      = get_post_meta($post->ID, '_aamet_notice_cat', true) ?: 'events';
    $sub      = get_post_meta($post->ID, '_aamet_notice_sub', true);
    $body_en  = get_post_meta($post->ID, '_aamet_body_en', true);
    $body_ta  = get_post_meta($post->ID, '_aamet_body_ta', true);
    $body_hi  = get_post_meta($post->ID, '_aamet_body_hi', true);
    $att_id   = (int) get_post_meta($post->ID, '_aamet_attachment_id', true);
    $ext_url  = get_post_meta($post->ID, '_aamet_external_url', true);
    $demo     = $is_new ? false : (get_post_meta($post->ID, '_aamet_demo', true) === '1');

    $cats = [
        'events'      => 'Programmes & Events (events)',
        'releases'    => 'Learn-Swayam Releases (releases)',
        'recruitment' => 'Recruitment (recruitment)',
        'admissions'  => 'Admissions (admissions)',
        'tender'      => 'Tender (tender)',
        'circulars'   => 'Circulars & News (circulars)',
    ];
    $subs = [
        ''            => '— None —',
        'teaching'    => 'Recruitment: Teaching (teaching)',
        'nonteaching' => 'Recruitment: Non-Teaching (nonteaching)',
        'audio'       => 'Releases: Audio (audio)',
        'video'       => 'Releases: Video (video)',
        'module'      => 'Releases: Module (module)',
        'notes'       => 'Releases: Notes (notes)',
    ];
    ?>
    <div class="aamet-field-group">
        <span class="aamet-field-label">Translated Titles (EN comes from the main title box above)</span>
        <div class="aamet-row-grid">
            <div class="aamet-lang-col">
                <label>தமிழ் Title</label>
                <input type="text" name="aamet_title_ta" value="<?php echo esc_attr($title_ta); ?>">
            </div>
            <div class="aamet-lang-col">
                <label>हिन्दी Title</label>
                <input type="text" name="aamet_title_hi" value="<?php echo esc_attr($title_hi); ?>">
            </div>
        </div>
    </div>

    <div class="aamet-field-group">
        <div class="aamet-row-grid">
            <div>
                <label class="aamet-field-label">Notice Date</label>
                <input type="date" name="aamet_notice_date" value="<?php echo esc_attr($date); ?>">
            </div>
            <div>
                <label class="aamet-field-label">Last Date (optional)</label>
                <input type="date" name="aamet_notice_last" value="<?php echo esc_attr($last); ?>">
            </div>
            <div>
                <label class="aamet-field-label">Category</label>
                <select name="aamet_notice_cat" style="width:100%">
                    <?php foreach ($cats as $k => $lbl) : ?>
                        <option value="<?php echo esc_attr($k); ?>" <?php selected($cat, $k); ?>><?php echo esc_html($lbl); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="aamet-field-label">Subcategory (for Recruitment or Releases only)</label>
                <select name="aamet_notice_sub" style="width:100%">
                    <?php foreach ($subs as $k => $lbl) : ?>
                        <option value="<?php echo esc_attr($k); ?>" <?php selected($sub, $k); ?>><?php echo esc_html($lbl); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <div class="aamet-field-group">
        <span class="aamet-field-label">Body / Details (optional)</span>
        <?php
        aamet_meta_tri(
            ['en' => $body_en, 'ta' => $body_ta, 'hi' => $body_hi],
            ['en' => 'aamet_body_en', 'ta' => 'aamet_body_ta', 'hi' => 'aamet_body_hi'],
            'textarea',
            4
        );
        ?>
    </div>

    <div class="aamet-field-group">
        <div class="aamet-row-grid">
            <div>
                <label class="aamet-field-label">Attachment PDF / Document (optional)</label>
                <div class="aamet-single-media" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                    <input type="hidden" class="aamet-single-id" name="aamet_attachment_id" value="<?php echo $att_id > 0 ? (int) $att_id : ''; ?>">
                    <span class="aamet-single-info">
                        <?php
                        $att_url = $att_id > 0 ? wp_get_attachment_url($att_id) : '';
                        if ($att_url) {
                            echo '<code>' . esc_html(basename($att_url)) . '</code>';
                        } else {
                            echo '<span style="color:#646970">None selected</span>';
                        }
                        ?>
                    </span>
                    <button type="button" class="button aamet-single-pick" data-type="any" data-title="Choose Notice PDF">Choose file</button>
                    <button type="button" class="button aamet-single-clear">Clear</button>
                </div>
            </div>
            <div>
                <label class="aamet-field-label">External URL (optional)</label>
                <input type="url" name="aamet_external_url" value="<?php echo esc_attr($ext_url); ?>" placeholder="https://...">
            </div>
        </div>
    </div>

    <div class="aamet-field-group">
        <label>
            <input type="checkbox" name="aamet_demo" value="1" <?php checked($demo); ?>>
            <strong>DEMO placeholder</strong> (check only for demo items; uncheck when publishing a real Trust notice)
        </label>
    </div>
    <?php
}

/**
 * Render Activity meta box.
 */
function aamet_render_activity_metabox($post) {
    wp_nonce_field('aamet_save_list_meta', 'aamet_list_meta_nonce');

    $is_new    = ($post->post_status === 'auto-draft');
    $title_ta  = get_post_meta($post->ID, '_aamet_title_ta', true);
    $title_hi  = get_post_meta($post->ID, '_aamet_title_hi', true);
    $start     = get_post_meta($post->ID, '_aamet_act_start', true) ?: gmdate('Y-m-d');
    $end       = get_post_meta($post->ID, '_aamet_act_end', true);
    $cat       = get_post_meta($post->ID, '_aamet_act_cat', true) ?: 'pooja';
    $time_en   = get_post_meta($post->ID, '_aamet_time_en', true);
    $time_ta   = get_post_meta($post->ID, '_aamet_time_ta', true);
    $time_hi   = get_post_meta($post->ID, '_aamet_time_hi', true);
    $venue_en  = get_post_meta($post->ID, '_aamet_venue_en', true);
    $venue_ta  = get_post_meta($post->ID, '_aamet_venue_ta', true);
    $venue_hi  = get_post_meta($post->ID, '_aamet_venue_hi', true);
    $desc_en   = get_post_meta($post->ID, '_aamet_desc_en', true);
    $desc_ta   = get_post_meta($post->ID, '_aamet_desc_ta', true);
    $desc_hi   = get_post_meta($post->ID, '_aamet_desc_hi', true);
    $poster_id = (int) get_post_meta($post->ID, '_aamet_poster_id', true);
    $album_id  = (int) get_post_meta($post->ID, '_aamet_album_id', true);
    $link      = get_post_meta($post->ID, '_aamet_link', true);
    $demo      = $is_new ? false : (get_post_meta($post->ID, '_aamet_demo', true) === '1');

    $cats = [
        'pooja'    => 'Pooja (pooja)',
        'concert'  => 'Concert (concert)',
        'workshop' => 'Workshop (workshop)',
        'training' => 'Training (training)',
        'function' => 'Function (function)',
    ];

    $albums = get_posts([
        'post_type'   => 'aamet_album',
        'post_status' => ['publish', 'draft'],
        'numberposts' => 200,
        'orderby'     => 'date',
        'order'       => 'DESC',
    ]);
    ?>
    <div class="aamet-field-group">
        <span class="aamet-field-label">Translated Titles (EN comes from the main title box above)</span>
        <div class="aamet-row-grid">
            <div class="aamet-lang-col">
                <label>தமிழ் Title</label>
                <input type="text" name="aamet_title_ta" value="<?php echo esc_attr($title_ta); ?>">
            </div>
            <div class="aamet-lang-col">
                <label>हिन्दी Title</label>
                <input type="text" name="aamet_title_hi" value="<?php echo esc_attr($title_hi); ?>">
            </div>
        </div>
    </div>

    <div class="aamet-field-group">
        <div class="aamet-row-grid">
            <div>
                <label class="aamet-field-label">Start Date</label>
                <input type="date" name="aamet_act_start" value="<?php echo esc_attr($start); ?>">
                <span class="aamet-field-hint">Future = Upcoming · Past = Past Activities · Start ≤ Today ≤ End = Happening Now</span>
            </div>
            <div>
                <label class="aamet-field-label">End Date (optional — set for multi-day / ongoing batches)</label>
                <input type="date" name="aamet_act_end" value="<?php echo esc_attr($end); ?>">
            </div>
            <div>
                <label class="aamet-field-label">Category</label>
                <select name="aamet_act_cat" style="width:100%">
                    <?php foreach ($cats as $k => $lbl) : ?>
                        <option value="<?php echo esc_attr($k); ?>" <?php selected($cat, $k); ?>><?php echo esc_html($lbl); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="aamet-field-label">Linked Gallery Album (optional — opens via "View photos")</label>
                <select name="aamet_album_id" style="width:100%">
                    <option value="">— None —</option>
                    <?php foreach ($albums as $al) : ?>
                        <?php $ad = get_post_meta($al->ID, '_aamet_album_date', true); ?>
                        <option value="<?php echo (int) $al->ID; ?>" <?php selected($album_id, $al->ID); ?>>
                            <?php echo esc_html($al->post_title . ($ad ? " ({$ad})" : '')); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <div class="aamet-field-group">
        <span class="aamet-field-label">Time (optional)</span>
        <?php aamet_meta_tri(['en' => $time_en, 'ta' => $time_ta, 'hi' => $time_hi], ['en' => 'aamet_time_en', 'ta' => 'aamet_time_ta', 'hi' => 'aamet_time_hi'], 'text'); ?>
    </div>

    <div class="aamet-field-group">
        <span class="aamet-field-label">Venue (optional)</span>
        <?php aamet_meta_tri(['en' => $venue_en, 'ta' => $venue_ta, 'hi' => $venue_hi], ['en' => 'aamet_venue_en', 'ta' => 'aamet_venue_ta', 'hi' => 'aamet_venue_hi'], 'text'); ?>
    </div>

    <div class="aamet-field-group">
        <span class="aamet-field-label">Description (optional)</span>
        <?php aamet_meta_tri(['en' => $desc_en, 'ta' => $desc_ta, 'hi' => $desc_hi], ['en' => 'aamet_desc_en', 'ta' => 'aamet_desc_ta', 'hi' => 'aamet_desc_hi'], 'textarea', 3); ?>
    </div>

    <div class="aamet-field-group">
        <div class="aamet-row-grid">
            <div>
                <label class="aamet-field-label">Poster Image (optional)</label>
                <div class="aamet-single-media" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                    <input type="hidden" class="aamet-single-id" name="aamet_poster_id" value="<?php echo $poster_id > 0 ? (int) $poster_id : ''; ?>">
                    <span class="aamet-single-info">
                        <?php
                        $p_url = $poster_id > 0 ? wp_get_attachment_image_url($poster_id, 'thumbnail') : '';
                        if ($p_url) {
                            echo '<img src="' . esc_url($p_url) . '" alt="" style="max-width:80px;max-height:80px;border:1px solid #c3c4c7;border-radius:4px;display:block">';
                        } else {
                            echo '<span style="color:#646970">None selected</span>';
                        }
                        ?>
                    </span>
                    <button type="button" class="button aamet-single-pick" data-type="image" data-title="Choose Activity Poster">Choose poster</button>
                    <button type="button" class="button aamet-single-clear">Clear</button>
                </div>
            </div>
            <div>
                <label class="aamet-field-label">Programme / Info Link (optional, e.g. #/academics#programmes)</label>
                <input type="text" name="aamet_link" value="<?php echo esc_attr($link); ?>">
            </div>
        </div>
    </div>

    <?php
}

/**
 * Render Gallery Album meta box.
 */
function aamet_render_album_metabox($post) {
    wp_nonce_field('aamet_save_list_meta', 'aamet_list_meta_nonce');

    $is_new    = ($post->post_status === 'auto-draft');
    $title_ta  = get_post_meta($post->ID, '_aamet_title_ta', true);
    $title_hi  = get_post_meta($post->ID, '_aamet_title_hi', true);
    $date      = get_post_meta($post->ID, '_aamet_album_date', true) ?: gmdate('Y-m-d');
    $cat       = get_post_meta($post->ID, '_aamet_album_cat', true) ?: 'pooja';
    $photo_raw = get_post_meta($post->ID, '_aamet_photo_ids', true);
    $photo_ids = array_values(array_filter(array_map('absint', explode(',', (string) $photo_raw))));
    $videos    = get_post_meta($post->ID, '_aamet_video_urls', true);
    if (!is_array($videos)) {
        $videos = [];
    }
    $demo = $is_new ? false : (get_post_meta($post->ID, '_aamet_demo', true) === '1');

    $cats = [
        'pooja' => 'Guru Pooja / Swathi Pooja (pooja)',
        'govt'  => 'Government Functions (govt)',
        'local' => 'Local Functions (local)',
    ];
    ?>
    <div class="aamet-field-group">
        <span class="aamet-field-label">Translated Titles (EN comes from the main title box above)</span>
        <div class="aamet-row-grid">
            <div class="aamet-lang-col">
                <label>தமிழ் Title</label>
                <input type="text" name="aamet_title_ta" value="<?php echo esc_attr($title_ta); ?>">
            </div>
            <div class="aamet-lang-col">
                <label>हिन्दी Title</label>
                <input type="text" name="aamet_title_hi" value="<?php echo esc_attr($title_hi); ?>">
            </div>
        </div>
    </div>

    <div class="aamet-field-group">
        <div class="aamet-row-grid">
            <div>
                <label class="aamet-field-label">Event Date (determines Year / Month folder)</label>
                <input type="date" name="aamet_album_date" value="<?php echo esc_attr($date); ?>">
            </div>
            <div>
                <label class="aamet-field-label">Category</label>
                <select name="aamet_album_cat" style="width:100%">
                    <?php foreach ($cats as $k => $lbl) : ?>
                        <option value="<?php echo esc_attr($k); ?>" <?php selected($cat, $k); ?>><?php echo esc_html($lbl); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <div class="aamet-field-group aamet-gallery-box">
        <span class="aamet-field-label">Photos (display order = lightbox order)</span>
        <input type="hidden" class="aamet-gallery-ids" name="aamet_photo_ids" value="<?php echo esc_attr(implode(',', $photo_ids)); ?>">
        <div class="aamet-gallery-list" style="margin:8px 0">
            <?php foreach ($photo_ids as $pid) : ?>
                <?php $thumb = wp_get_attachment_image_url($pid, 'thumbnail'); ?>
                <?php if ($thumb) : ?>
                    <div class="aamet-gallery-item" data-id="<?php echo (int) $pid; ?>" style="display:inline-flex;flex-direction:column;align-items:center;gap:4px;padding:6px;border:1px solid #c3c4c7;border-radius:4px;background:#fff;margin:0 8px 8px 0">
                        <img src="<?php echo esc_url($thumb); ?>" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:3px">
                        <div style="display:flex;gap:3px">
                            <button type="button" class="button button-small aamet-gal-left" title="Move left">◀</button>
                            <button type="button" class="button button-small aamet-gal-right" title="Move right">▶</button>
                            <button type="button" class="button button-small aamet-gal-del" title="Remove">✕</button>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <button type="button" class="button aamet-gallery-add">Add Photos from Media Library</button>
    </div>

    <div class="aamet-field-group aamet-videos-box">
        <span class="aamet-field-label">Video URLs (YouTube or direct video links)</span>
        <div class="aamet-videos-list" style="margin:6px 0">
            <?php foreach ($videos as $vurl) : ?>
                <div class="aamet-video-row" style="display:flex;gap:8px;align-items:center;margin-bottom:6px">
                    <input type="url" name="aamet_video_urls[]" value="<?php echo esc_attr($vurl); ?>" placeholder="https://www.youtube.com/watch?v=..." style="flex:1">
                    <button type="button" class="button button-small aamet-video-del">Remove</button>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="button aamet-video-add">+ Add Video URL</button>
    </div>

    <div class="aamet-field-group">
        <label>
            <input type="checkbox" name="aamet_demo" value="1" <?php checked($demo); ?>>
            <strong>DEMO placeholder</strong> (uncheck when publishing a real Trust album)
        </label>
    </div>
    <?php
}

/**
 * Save meta fields for Notices, Activities, and Albums.
 */
function aamet_save_list_metabox($post_id) {
    if (!isset($_POST['aamet_list_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['aamet_list_meta_nonce'])), 'aamet_save_list_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $ptype = get_post_type($post_id);
    if (!in_array($ptype, ['aamet_notice', 'aamet_activity', 'aamet_album'], true)) {
        return;
    }

    update_post_meta($post_id, '_aamet_title_ta', isset($_POST['aamet_title_ta']) ? sanitize_text_field(wp_unslash($_POST['aamet_title_ta'])) : '');
    update_post_meta($post_id, '_aamet_title_hi', isset($_POST['aamet_title_hi']) ? sanitize_text_field(wp_unslash($_POST['aamet_title_hi'])) : '');
    update_post_meta($post_id, '_aamet_demo', !empty($_POST['aamet_demo']) ? '1' : '0');

    if ($ptype === 'aamet_notice') {
        $allowed_cats = ['events', 'releases', 'recruitment', 'admissions', 'tender', 'circulars'];
        $cat = isset($_POST['aamet_notice_cat']) ? sanitize_key(wp_unslash($_POST['aamet_notice_cat'])) : 'events';
        if (!in_array($cat, $allowed_cats, true)) {
            $cat = 'events';
        }
        $sub = isset($_POST['aamet_notice_sub']) ? sanitize_key(wp_unslash($_POST['aamet_notice_sub'])) : '';
        update_post_meta($post_id, '_aamet_notice_date', isset($_POST['aamet_notice_date']) ? sanitize_text_field(wp_unslash($_POST['aamet_notice_date'])) : gmdate('Y-m-d'));
        update_post_meta($post_id, '_aamet_notice_last', isset($_POST['aamet_notice_last']) ? sanitize_text_field(wp_unslash($_POST['aamet_notice_last'])) : '');
        update_post_meta($post_id, '_aamet_notice_cat', $cat);
        update_post_meta($post_id, '_aamet_notice_sub', $sub);
        update_post_meta($post_id, '_aamet_body_en', isset($_POST['aamet_body_en']) ? wp_kses_post(wp_unslash($_POST['aamet_body_en'])) : '');
        update_post_meta($post_id, '_aamet_body_ta', isset($_POST['aamet_body_ta']) ? wp_kses_post(wp_unslash($_POST['aamet_body_ta'])) : '');
        update_post_meta($post_id, '_aamet_body_hi', isset($_POST['aamet_body_hi']) ? wp_kses_post(wp_unslash($_POST['aamet_body_hi'])) : '');
        update_post_meta($post_id, '_aamet_attachment_id', isset($_POST['aamet_attachment_id']) ? absint($_POST['aamet_attachment_id']) : 0);
        $ext = isset($_POST['aamet_external_url']) ? trim(wp_unslash($_POST['aamet_external_url'])) : '';
        update_post_meta($post_id, '_aamet_external_url', $ext ? esc_url_raw($ext) : '');
    } elseif ($ptype === 'aamet_activity') {
        $allowed_cats = ['pooja', 'concert', 'workshop', 'training', 'function'];
        $cat = isset($_POST['aamet_act_cat']) ? sanitize_key(wp_unslash($_POST['aamet_act_cat'])) : 'pooja';
        if (!in_array($cat, $allowed_cats, true)) {
            $cat = 'pooja';
        }
        update_post_meta($post_id, '_aamet_act_start', isset($_POST['aamet_act_start']) ? sanitize_text_field(wp_unslash($_POST['aamet_act_start'])) : gmdate('Y-m-d'));
        update_post_meta($post_id, '_aamet_act_end', isset($_POST['aamet_act_end']) ? sanitize_text_field(wp_unslash($_POST['aamet_act_end'])) : '');
        update_post_meta($post_id, '_aamet_act_cat', $cat);
        foreach (['time_en', 'time_ta', 'time_hi', 'venue_en', 'venue_ta', 'venue_hi'] as $k) {
            update_post_meta($post_id, '_aamet_' . $k, isset($_POST['aamet_' . $k]) ? sanitize_text_field(wp_unslash($_POST['aamet_' . $k])) : '');
        }
        foreach (['desc_en', 'desc_ta', 'desc_hi'] as $k) {
            update_post_meta($post_id, '_aamet_' . $k, isset($_POST['aamet_' . $k]) ? wp_kses_post(wp_unslash($_POST['aamet_' . $k])) : '');
        }
        update_post_meta($post_id, '_aamet_poster_id', isset($_POST['aamet_poster_id']) ? absint($_POST['aamet_poster_id']) : 0);
        update_post_meta($post_id, '_aamet_album_id', isset($_POST['aamet_album_id']) ? absint($_POST['aamet_album_id']) : 0);
        update_post_meta($post_id, '_aamet_link', isset($_POST['aamet_link']) ? sanitize_text_field(wp_unslash($_POST['aamet_link'])) : '');
    } elseif ($ptype === 'aamet_album') {
        $allowed_cats = ['pooja', 'govt', 'local'];
        $cat = isset($_POST['aamet_album_cat']) ? sanitize_key(wp_unslash($_POST['aamet_album_cat'])) : 'pooja';
        if (!in_array($cat, $allowed_cats, true)) {
            $cat = 'pooja';
        }
        update_post_meta($post_id, '_aamet_album_date', isset($_POST['aamet_album_date']) ? sanitize_text_field(wp_unslash($_POST['aamet_album_date'])) : gmdate('Y-m-d'));
        update_post_meta($post_id, '_aamet_album_cat', $cat);

        $raw_ids = isset($_POST['aamet_photo_ids']) ? sanitize_text_field(wp_unslash($_POST['aamet_photo_ids'])) : '';
        $ids = array_values(array_filter(array_map('absint', explode(',', $raw_ids))));
        update_post_meta($post_id, '_aamet_photo_ids', implode(',', $ids));

        $vurls = [];
        if (isset($_POST['aamet_video_urls']) && is_array($_POST['aamet_video_urls'])) {
            foreach ($_POST['aamet_video_urls'] as $u) {
                $u = esc_url_raw(trim(wp_unslash($u)));
                if ($u !== '') {
                    $vurls[] = $u;
                }
            }
        }
        update_post_meta($post_id, '_aamet_video_urls', $vurls);
    }
}
add_action('save_post', 'aamet_save_list_metabox');

/**
 * Purge LiteSpeed Cache immediately when Notices, Activities, or Albums are saved.
 */
function aamet_purge_litespeed_on_list_save($post_id) {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }
    $ptype = get_post_type($post_id);
    if (!in_array($ptype, ['aamet_activity', 'aamet_notice', 'aamet_album'], true)) {
        return;
    }
    if (has_action('litespeed_purge_all')) {
        do_action('litespeed_purge_all');
    } elseif (class_exists('LiteSpeed_Cache_API') && method_exists('LiteSpeed_Cache_API', 'purge_all')) {
        LiteSpeed_Cache_API::purge_all();
    }
}
add_action('save_post', 'aamet_purge_litespeed_on_list_save', 20);

/**
 * Custom admin list-table columns: Date, Category, DEMO, Langs.
 */
function aamet_list_columns($cols) {
    $new = [
        'cb'          => isset($cols['cb']) ? $cols['cb'] : '',
        'title'       => __('Title (EN)', 'aamet'),
        'aamet_date'  => __('Event / Notice Date', 'aamet'),
        'aamet_cat'   => __('Category', 'aamet'),
        'aamet_demo'  => __('DEMO', 'aamet'),
        'aamet_langs' => __('Langs', 'aamet'),
        'date'        => __('Published', 'aamet'),
    ];
    return $new;
}
add_filter('manage_aamet_notice_posts_columns', 'aamet_list_columns');
add_filter('manage_aamet_activity_posts_columns', 'aamet_list_columns');
add_filter('manage_aamet_album_posts_columns', 'aamet_list_columns');

function aamet_list_column_value($col, $post_id) {
    $ptype = get_post_type($post_id);
    if ($col === 'aamet_date') {
        if ($ptype === 'aamet_notice') {
            $d = get_post_meta($post_id, '_aamet_notice_date', true);
            $l = get_post_meta($post_id, '_aamet_notice_last', true);
            echo esc_html($d . ($l ? ' (Last: ' . $l . ')' : ''));
        } elseif ($ptype === 'aamet_activity') {
            $s = get_post_meta($post_id, '_aamet_act_start', true);
            $e = get_post_meta($post_id, '_aamet_act_end', true);
            echo esc_html($s . ($e ? ' → ' . $e : ''));
        } else {
            echo esc_html(get_post_meta($post_id, '_aamet_album_date', true));
        }
    } elseif ($col === 'aamet_cat') {
        if ($ptype === 'aamet_notice') {
            $c = get_post_meta($post_id, '_aamet_notice_cat', true) ?: 'events';
            $s = (string) get_post_meta($post_id, '_aamet_notice_sub', true);
            $demo = get_post_meta($post_id, '_aamet_demo', true) === '1';
            $cat_labels = [
                'events'      => 'Programmes & Events',
                'releases'    => 'Learn-Swayam Releases',
                'recruitment' => 'Recruitment',
                'admissions'  => 'Admissions',
                'tender'      => 'Tender',
                'circulars'   => 'Circulars & News',
            ];
            $sub_labels = [
                'teaching'    => 'Teaching',
                'nonteaching' => 'Non-Teaching',
                'audio'       => 'Audio',
                'video'       => 'Video',
                'module'      => 'Module',
                'notes'       => 'Notes',
            ];
            $c_lbl = $cat_labels[$c] ?? $c;
            echo '<span class="aamet-not-cat-val" data-cat="' . esc_attr($c) . '" data-sub="' . esc_attr($s) . '" data-demo="' . ($demo ? '1' : '0') . '" style="background:#eef2f7;padding:2px 7px;border-radius:4px;font-size:11px;font-weight:600">' . esc_html($c_lbl) . '</span>';
            if ($s !== '') {
                echo ' <span style="display:inline-block;padding:1px 5px;border-radius:4px;background:#f1f5f9;color:#475569;font-size:10px;font-weight:600">' . esc_html($sub_labels[$s] ?? $s) . '</span>';
            }
        } elseif ($ptype === 'aamet_activity') {
            echo esc_html(get_post_meta($post_id, '_aamet_act_cat', true));
        } else {
            echo esc_html(get_post_meta($post_id, '_aamet_album_cat', true));
        }
    } elseif ($col === 'aamet_demo') {
        $is_demo = get_post_meta($post_id, '_aamet_demo', true) === '1';
        echo $is_demo ? '<span style="display:inline-block;padding:2px 6px;border-radius:3px;background:#fef0c7;color:#92400e;font-weight:700;font-size:11px">DEMO</span>' : '—';
    } elseif ($col === 'aamet_langs') {
        $ta = trim((string) get_post_meta($post_id, '_aamet_title_ta', true)) !== '';
        $hi = trim((string) get_post_meta($post_id, '_aamet_title_hi', true)) !== '';
        echo '<code>EN</code>' . ($ta ? ' <code>TA</code>' : '') . ($hi ? ' <code>HI</code>' : '');
    }
}
add_action('manage_aamet_notice_posts_custom_column', 'aamet_list_column_value', 10, 2);
add_action('manage_aamet_activity_posts_custom_column', 'aamet_list_column_value', 10, 2);
add_action('manage_aamet_album_posts_custom_column', 'aamet_list_column_value', 10, 2);

/**
 * Helper to extract YouTube video ID from a URL if possible.
 */
function aamet_extract_youtube_id($url) {
    if (!$url) {
        return '';
    }
    if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $url, $m)) {
        return $m[1];
    }
    return '';
}

/**
 * Query published CPTs and return arrays matching the exact JS item shapes.
 *
 * @return array
 */
function aamet_get_lists_data() {
    // 1. Notices (sorted by _aamet_notice_date DESC, then ID DESC)
    $notice_posts = get_posts([
        'post_type'      => 'aamet_notice',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_key'       => '_aamet_notice_date',
        'orderby'        => ['meta_value' => 'DESC', 'ID' => 'DESC'],
    ]);
    $notices = [];
    foreach ($notice_posts as $p) {
        $sub    = get_post_meta($p->ID, '_aamet_notice_sub', true);
        $last   = get_post_meta($p->ID, '_aamet_notice_last', true);
        $att_id = (int) get_post_meta($p->ID, '_aamet_attachment_id', true);
        $att    = $att_id > 0 ? wp_get_attachment_url($att_id) : '';
        $ext    = get_post_meta($p->ID, '_aamet_external_url', true);
        $seed_id = get_post_meta($p->ID, '_aamet_seed_id', true);

        $notices[] = [
            'id'         => $seed_id ?: ('notice-' . $p->ID),
            'cat'        => get_post_meta($p->ID, '_aamet_notice_cat', true) ?: 'events',
            'sub'        => $sub !== '' ? $sub : null,
            'title'      => $p->post_title,
            'title_ta'   => get_post_meta($p->ID, '_aamet_title_ta', true),
            'title_hi'   => get_post_meta($p->ID, '_aamet_title_hi', true),
            'date'       => get_post_meta($p->ID, '_aamet_notice_date', true) ?: substr($p->post_date, 0, 10),
            'last'       => $last !== '' ? $last : null,
            'body'       => get_post_meta($p->ID, '_aamet_body_en', true),
            'body_ta'    => get_post_meta($p->ID, '_aamet_body_ta', true),
            'body_hi'    => get_post_meta($p->ID, '_aamet_body_hi', true),
            'attachment' => $att ?: '',
            'url'        => $ext ?: '',
            'demo'       => get_post_meta($p->ID, '_aamet_demo', true) === '1',
        ];
    }

    // 2. Gallery Albums (build map of post_id => album string id for activity linking)
    $album_posts = get_posts([
        'post_type'      => 'aamet_album',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_key'       => '_aamet_album_date',
        'orderby'        => ['meta_value' => 'DESC', 'ID' => 'DESC'],
    ]);
    $albums    = [];
    $album_map = [];
    foreach ($album_posts as $i => $p) {
        $seed_id   = get_post_meta($p->ID, '_aamet_seed_id', true);
        $album_str = $seed_id ?: ('album-' . $p->ID);
        $album_map[$p->ID] = $album_str;

        $photo_raw = get_post_meta($p->ID, '_aamet_photo_ids', true);
        $photo_ids = array_values(array_filter(array_map('absint', explode(',', (string) $photo_raw))));
        $photo_urls = [];
        foreach ($photo_ids as $pid) {
            $u = wp_get_attachment_url($pid);
            if ($u) {
                $photo_urls[] = $u;
            }
        }

        $video_urls = get_post_meta($p->ID, '_aamet_video_urls', true);
        if (!is_array($video_urls)) {
            $video_urls = [];
        }
        $video_urls = array_values(array_filter($video_urls));

        // Seeded demo albums without uploaded images yet retain their placeholder media counts
        $seed_photos = (int) get_post_meta($p->ID, '_aamet_seed_photos', true);
        $seed_videos = (int) get_post_meta($p->ID, '_aamet_seed_videos', true);
        $seed_num    = (int) get_post_meta($p->ID, '_aamet_seed_num', true);

        $first_yt = '';
        if (!empty($video_urls)) {
            $first_yt = aamet_extract_youtube_id($video_urls[0]);
        }

        $albums[] = [
            'id'        => $album_str,
            'title'     => $p->post_title,
            'title_ta'  => get_post_meta($p->ID, '_aamet_title_ta', true),
            'title_hi'  => get_post_meta($p->ID, '_aamet_title_hi', true),
            'date'      => get_post_meta($p->ID, '_aamet_album_date', true) ?: substr($p->post_date, 0, 10),
            'cat'       => get_post_meta($p->ID, '_aamet_album_cat', true) ?: 'pooja',
            'photos'    => !empty($photo_urls) ? count($photo_urls) : $seed_photos,
            'videos'    => !empty($video_urls) ? count($video_urls) : $seed_videos,
            'photoUrls' => $photo_urls,
            'videoUrls' => $video_urls,
            'cover'     => !empty($photo_urls) ? $photo_urls[0] : null,
            'seed'      => $seed_num > 0 ? $seed_num : (101 + $i),
            'youtubeId' => $first_yt ?: null,
            'demo'      => get_post_meta($p->ID, '_aamet_demo', true) === '1',
        ];
    }

    // 3. Activities (status computed in JS from start/end dates!)
    $act_posts = get_posts([
        'post_type'      => 'aamet_activity',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
    ]);
    $activities = [];
    foreach ($act_posts as $i => $p) {
        $seed_id   = get_post_meta($p->ID, '_aamet_seed_id', true);
        $poster_id = (int) get_post_meta($p->ID, '_aamet_poster_id', true);
        $poster    = $poster_id > 0 ? wp_get_attachment_url($poster_id) : '';
        $album_pid = (int) get_post_meta($p->ID, '_aamet_album_id', true);
        $gal_id    = ($album_pid > 0 && isset($album_map[$album_pid])) ? $album_map[$album_pid] : null;
        $end       = get_post_meta($p->ID, '_aamet_act_end', true);
        $link      = get_post_meta($p->ID, '_aamet_link', true);
        $seed_num  = (int) get_post_meta($p->ID, '_aamet_seed_num', true);

        $activities[] = [
            'id'        => $seed_id ?: ('act-' . $p->ID),
            'title'     => $p->post_title,
            'title_ta'  => get_post_meta($p->ID, '_aamet_title_ta', true),
            'title_hi'  => get_post_meta($p->ID, '_aamet_title_hi', true),
            'cat'       => get_post_meta($p->ID, '_aamet_act_cat', true) ?: 'pooja',
            'start'     => get_post_meta($p->ID, '_aamet_act_start', true) ?: substr($p->post_date, 0, 10),
            'end'       => $end !== '' ? $end : null,
            'ongoing'   => false,
            'time'      => get_post_meta($p->ID, '_aamet_time_en', true),
            'time_ta'   => get_post_meta($p->ID, '_aamet_time_ta', true),
            'time_hi'   => get_post_meta($p->ID, '_aamet_time_hi', true),
            'venue'     => get_post_meta($p->ID, '_aamet_venue_en', true),
            'venue_ta'  => get_post_meta($p->ID, '_aamet_venue_ta', true),
            'venue_hi'  => get_post_meta($p->ID, '_aamet_venue_hi', true),
            'desc'      => get_post_meta($p->ID, '_aamet_desc_en', true),
            'desc_ta'   => get_post_meta($p->ID, '_aamet_desc_ta', true),
            'desc_hi'   => get_post_meta($p->ID, '_aamet_desc_hi', true),
            'galleryId' => $gal_id,
            'link'      => $link !== '' ? $link : null,
            'seed'      => $seed_num > 0 ? $seed_num : (301 + $i),
            'poster'    => $poster ?: null,
            'demo'      => get_post_meta($p->ID, '_aamet_demo', true) === '1',
        ];
    }

    return [
        'notices'    => $notices,
        'activities' => $activities,
        'albums'     => $albums,
    ];
}

/**
 * Phase 19B: Gallery Albums Admin Parity with Folders
 * (Cover, Category, Event Date, Contents + Trash Guard, Order, Languages, Filters, Quick Edit).
 */
add_filter('manage_aamet_album_posts_columns', function ($cols) {
    $new = [];
    if (isset($cols['cb'])) $new['cb'] = $cols['cb'];
    $new['aamet_cover']      = __('Cover', 'aamet-blocks');
    $new['title']            = $cols['title'] ?? __('Title', 'aamet-blocks');
    $new['aamet_parent']     = __('Parent', 'aamet-blocks');
    $new['aamet_album_cat']  = __('Category', 'aamet-blocks');
    $new['aamet_album_date'] = __('Event Date', 'aamet-blocks');
    $new['aamet_contents']   = __('Contents', 'aamet-blocks');
    $new['aamet_order']      = __('Order', 'aamet-blocks');
    $new['aamet_langs']      = __('Languages', 'aamet-blocks');
    $new['date']             = $cols['date'] ?? __('Published', 'aamet-blocks');
    return $new;
});

add_filter('manage_edit-aamet_album_sortable_columns', function ($cols) {
    $cols['title']            = 'title';
    $cols['aamet_order']      = 'menu_order';
    $cols['aamet_album_date'] = 'aamet_album_date';
    $cols['date']             = 'date';
    return $cols;
});

add_action('manage_aamet_album_posts_custom_column', function ($col, $post_id) {
    $cat = get_post_meta($post_id, '_aamet_album_cat', true) ?: 'pooja';
    $cat_colors = [
        'pooja' => ['#7A1F2B', '#D9A62E', 'Pooja'],
        'govt'  => ['#14265C', '#1E4FA3', 'Govt'],
        'local' => ['#0E5548', '#1E8FA3', 'Local'],
    ];
    $cc = $cat_colors[$cat] ?? $cat_colors['pooja'];

    if ($col === 'aamet_cover') {
        $edit_url = get_edit_post_link($post_id);
        $thumb_html = '';
        if (has_post_thumbnail($post_id)) {
            $thumb_html = get_the_post_thumbnail($post_id, [40, 40], ['style' => 'border-radius:4px;object-fit:cover;width:40px;height:40px;display:block']);
        } else {
            $photo_raw = (string) get_post_meta($post_id, '_aamet_photo_ids', true);
            $photo_ids = array_values(array_filter(array_map('absint', explode(',', $photo_raw))));
            if (!empty($photo_ids)) {
                $thumb_html = wp_get_attachment_image($photo_ids[0], [40, 40], false, ['style' => 'border-radius:4px;object-fit:cover;width:40px;height:40px;display:block']);
            }
        }
        if ($thumb_html === '') {
            $thumb_html = '<span style="display:inline-block;width:40px;height:40px;border-radius:4px;background:linear-gradient(135deg,' . esc_attr($cc[0]) . ',' . esc_attr($cc[1]) . ');color:#fff;font-size:10px;font-weight:700;line-height:40px;text-align:center">SVG</span>';
        }
        echo '<a href="' . esc_url($edit_url) . '" title="' . esc_attr__('Edit Album', 'aamet-blocks') . '">' . $thumb_html . '</a>';
    } elseif ($col === 'aamet_parent') {
        $pid = (int) wp_get_post_parent_id($post_id);
        echo $pid > 0 ? '<a href="' . esc_url(get_edit_post_link($pid)) . '">' . esc_html(get_the_title($pid)) . '</a>' : '<em>' . esc_html__('Root', 'aamet-blocks') . '</em>';
    } elseif ($col === 'aamet_album_cat') {
        $demo = get_post_meta($post_id, '_aamet_demo', true) === '1';
        echo '<span class="aamet-alb-cat-val" data-cat="' . esc_attr($cat) . '" data-demo="' . ($demo ? '1' : '0') . '" style="background:#eef2f7;padding:2px 7px;border-radius:4px;font-size:11px;font-weight:600">' . esc_html($cc[2]) . '</span>';
        if ($demo) {
            echo ' <span style="background:#fef3c7;color:#92400e;padding:1px 5px;border-radius:4px;font-size:10px;font-weight:700">DEMO</span>';
        }
    } elseif ($col === 'aamet_album_date') {
        $d = get_post_meta($post_id, '_aamet_album_date', true) ?: substr((string) get_post_field('post_date', $post_id), 0, 10);
        echo esc_html($d);
    } elseif ($col === 'aamet_contents') {
        $c_children  = count(get_posts([
            'post_type'      => 'aamet_album',
            'post_parent'    => $post_id,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ]));
        $photo_raw   = (string) get_post_meta($post_id, '_aamet_photo_ids', true);
        $photo_ids   = array_values(array_filter(array_map('absint', explode(',', $photo_raw))));
        $video_urls  = get_post_meta($post_id, '_aamet_video_urls', true);
        $video_cnt   = is_array($video_urls) ? count(array_filter($video_urls)) : 0;
        $p_cnt       = !empty($photo_ids) ? count($photo_ids) : (int) get_post_meta($post_id, '_aamet_seed_photos', true);
        $v_cnt       = $video_cnt > 0 ? $video_cnt : (int) get_post_meta($post_id, '_aamet_seed_videos', true);
        echo esc_html("{$c_children} children · {$p_cnt} photos · {$v_cnt} videos");

        if ($c_children > 0) {
            echo '<br><small style="color:#b45309">' . esc_html__('reassign children before trashing', 'aamet-blocks') . '</small>';
        }

        $slug = (string) get_post_field('post_name', $post_id);
        $seed_id = (string) get_post_meta($post_id, '_aamet_seed_id', true);
        $mq = ['relation' => 'OR', ['key' => '_aamet_album_id', 'value' => $post_id]];
        if ($slug !== '') $mq[] = ['key' => '_aamet_album_slug', 'value' => $slug];
        if ($seed_id !== '') $mq[] = ['key' => '_aamet_album_slug', 'value' => $seed_id];
        $refs = get_posts([
            'post_type'      => 'aamet_activity',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => $mq,
        ]);
        if (!empty($refs)) {
            echo '<br><small style="color:#b45309">' . esc_html__('reassign before trashing', 'aamet-blocks') . '</small>';
        }
    } elseif ($col === 'aamet_order') {
        echo (int) get_post_field('menu_order', $post_id);
    } elseif ($col === 'aamet_langs') {
        $b = function ($l, $ok) {
            $bg = $ok ? '#dcfce7;color:#166534' : '#f1f5f9;color:#64748b';
            return '<span style="display:inline-block;padding:1px 6px;border-radius:4px;font-size:11px;font-weight:600;margin-right:3px;background:' . $bg . '">' . esc_html($l) . '</span>';
        };
        echo $b('EN', trim((string) get_the_title($post_id)) !== '')
           . $b('TA', trim((string) get_post_meta($post_id, '_aamet_title_ta', true)) !== '')
           . $b('HI', trim((string) get_post_meta($post_id, '_aamet_title_hi', true)) !== '');
    }
}, 10, 2);

add_action('restrict_manage_posts', function ($post_type) {
    if ($post_type !== 'aamet_album') return;
    $cat = isset($_GET['aamet_album_cat']) ? sanitize_key(wp_unslash($_GET['aamet_album_cat'])) : '';
    echo '<select name="aamet_album_cat"><option value="">' . esc_html__('All Categories', 'aamet-blocks') . '</option>';
    foreach (['pooja' => 'Guru / Swathi Pooja', 'govt' => 'Government Functions', 'local' => 'Local Functions'] as $k => $lbl) {
        echo '<option value="' . esc_attr($k) . '"' . selected($cat, $k, false) . '>' . esc_html($lbl) . '</option>';
    }
    echo '</select>';
    $demo = isset($_GET['aamet_album_demo']) ? sanitize_key(wp_unslash($_GET['aamet_album_demo'])) : '';
    echo '<select name="aamet_album_demo"><option value="">' . esc_html__('All Items', 'aamet-blocks') . '</option>';
    echo '<option value="1"' . selected($demo, '1', false) . '>' . esc_html__('DEMO only', 'aamet-blocks') . '</option></select>';
});

add_action('pre_get_posts', function ($query) {
    if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'aamet_album') return;
    $mq = (array) $query->get('meta_query');
    if (!empty($_GET['aamet_album_cat'])) {
        $mq[] = ['key' => '_aamet_album_cat', 'value' => sanitize_key(wp_unslash($_GET['aamet_album_cat']))];
    }
    if (!empty($_GET['aamet_album_demo']) && $_GET['aamet_album_demo'] === '1') {
        $mq[] = ['key' => '_aamet_demo', 'value' => '1'];
    }
    if (!empty($mq)) {
        $query->set('meta_query', $mq);
    }
    if ($query->get('orderby') === 'aamet_album_date') {
        $query->set('meta_key', '_aamet_album_date');
        $query->set('orderby', 'meta_value');
    }
});

/**
 * Notices Admin: Category & DEMO filters, sortable headers, Quick Edit parity
 * (mirrors the Gallery Albums list-screen pattern).
 */
add_filter('manage_edit-aamet_notice_sortable_columns', function ($cols) {
    $cols['title']      = 'title';
    $cols['aamet_date'] = 'aamet_date';
    $cols['date']       = 'date';
    return $cols;
});

add_action('restrict_manage_posts', function ($post_type) {
    if ($post_type !== 'aamet_notice') return;
    $cat = isset($_GET['aamet_notice_cat']) ? sanitize_key(wp_unslash($_GET['aamet_notice_cat'])) : '';
    $cats = [
        'events'      => 'Programmes & Events',
        'releases'    => 'Learn-Swayam Releases',
        'recruitment' => 'Recruitment',
        'admissions'  => 'Admissions',
        'tender'      => 'Tender',
        'circulars'   => 'Circulars & News',
    ];
    echo '<select name="aamet_notice_cat"><option value="">' . esc_html__('All Categories', 'aamet-blocks') . '</option>';
    foreach ($cats as $k => $lbl) {
        echo '<option value="' . esc_attr($k) . '"' . selected($cat, $k, false) . '>' . esc_html($lbl) . '</option>';
    }
    echo '</select>';
    $demo = isset($_GET['aamet_notice_demo']) ? sanitize_text_field(wp_unslash($_GET['aamet_notice_demo'])) : '';
    echo '<select name="aamet_notice_demo">';
    echo '<option value="">' . esc_html__('All Items', 'aamet-blocks') . '</option>';
    echo '<option value="1"' . selected($demo, '1', false) . '>' . esc_html__('DEMO only', 'aamet-blocks') . '</option>';
    echo '<option value="0"' . selected($demo, '0', false) . '>' . esc_html__('Real only', 'aamet-blocks') . '</option>';
    echo '</select>';
});

add_action('pre_get_posts', function ($query) {
    if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'aamet_notice') return;
    $mq = (array) $query->get('meta_query');
    if (!empty($_GET['aamet_notice_cat'])) {
        $cat = sanitize_key(wp_unslash($_GET['aamet_notice_cat']));
        $allowed = ['events', 'releases', 'recruitment', 'admissions', 'tender', 'circulars'];
        if (in_array($cat, $allowed, true)) {
            $mq[] = ['key' => '_aamet_notice_cat', 'value' => $cat];
        }
    }
    if (isset($_GET['aamet_notice_demo']) && $_GET['aamet_notice_demo'] !== '') {
        $demo = sanitize_text_field(wp_unslash($_GET['aamet_notice_demo']));
        if ($demo === '1') {
            $mq[] = ['key' => '_aamet_demo', 'value' => '1'];
        } elseif ($demo === '0') {
            $mq[] = [
                'relation' => 'OR',
                ['key' => '_aamet_demo', 'compare' => 'NOT EXISTS'],
                ['key' => '_aamet_demo', 'value' => '1', 'compare' => '!='],
            ];
        }
    }
    if (!empty($mq)) {
        $query->set('meta_query', $mq);
    }
    if ($query->get('orderby') === 'aamet_date') {
        $query->set('meta_key', '_aamet_notice_date');
        $query->set('orderby', 'meta_value');
    }
});

add_action('quick_edit_custom_box', function ($col, $post_type) {
    if ($post_type !== 'aamet_notice' || $col !== 'aamet_cat') return;
    wp_nonce_field('aamet_notice_qe_save', 'aamet_notice_qe_nonce');
    ?>
    <fieldset class="inline-edit-col-right">
      <div class="inline-edit-col">
        <label class="inline-edit-group">
          <span class="title"><?php esc_html_e('Category', 'aamet-blocks'); ?></span>
          <select name="_aamet_notice_cat">
            <option value="events">Programmes &amp; Events</option>
            <option value="releases">Learn-Swayam Releases</option>
            <option value="recruitment">Recruitment</option>
            <option value="admissions">Admissions</option>
            <option value="tender">Tender</option>
            <option value="circulars">Circulars &amp; News</option>
          </select>
        </label>
        <label class="inline-edit-group">
          <span class="title"><?php esc_html_e('Subcategory', 'aamet-blocks'); ?></span>
          <select name="_aamet_notice_sub">
            <option value="">— None —</option>
            <option value="teaching">Teaching</option>
            <option value="nonteaching">Non-Teaching</option>
            <option value="audio">Audio</option>
            <option value="video">Video</option>
            <option value="module">Module</option>
            <option value="notes">Notes</option>
          </select>
        </label>
        <label class="inline-edit-group">
          <input type="checkbox" name="_aamet_demo" value="1">
          <span class="checkbox-title"><?php esc_html_e('DEMO item', 'aamet-blocks'); ?></span>
        </label>
      </div>
    </fieldset>
    <?php
}, 10, 2);

add_action('save_post_aamet_notice', function ($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['aamet_notice_qe_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['aamet_notice_qe_nonce'])), 'aamet_notice_qe_save')) return;
    if (!current_user_can('edit_post', $post_id)) return;
    if (isset($_POST['_aamet_notice_cat'])) {
        $c = sanitize_key(wp_unslash($_POST['_aamet_notice_cat']));
        if (in_array($c, ['events', 'releases', 'recruitment', 'admissions', 'tender', 'circulars'], true)) {
            update_post_meta($post_id, '_aamet_notice_cat', $c);
        }
    }
    if (isset($_POST['_aamet_notice_sub'])) {
        $s = sanitize_key(wp_unslash($_POST['_aamet_notice_sub']));
        if (in_array($s, ['', 'teaching', 'nonteaching', 'audio', 'video', 'module', 'notes'], true)) {
            update_post_meta($post_id, '_aamet_notice_sub', $s);
        }
    }
    update_post_meta($post_id, '_aamet_demo', !empty($_POST['_aamet_demo']) ? '1' : '0');
});

add_action('admin_footer-edit.php', function () {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->post_type !== 'aamet_notice') return;
    ?>
    <script>
    jQuery(function($){
      var orig = inlineEditPost.edit;
      inlineEditPost.edit = function(id){
        orig.apply(this, arguments);
        var pid = typeof id === 'object' ? parseInt(this.getId(id), 10) : parseInt(id, 10);
        if (!pid) return;
        var row = $('#post-' + pid), editRow = $('#edit-' + pid);
        var meta = row.find('.aamet-not-cat-val');
        if (meta.length) {
          editRow.find('select[name="_aamet_notice_cat"]').val(meta.data('cat') || 'events');
          editRow.find('select[name="_aamet_notice_sub"]').val(meta.data('sub') || '');
          editRow.find('input[name="_aamet_demo"]').prop('checked', String(meta.data('demo')) === '1');
        }
      };
    });
    </script>
    <?php
});

add_action('quick_edit_custom_box', function ($col, $post_type) {
    if ($post_type !== 'aamet_album' || $col !== 'aamet_album_cat') return;
    wp_nonce_field('aamet_album_qe_save', 'aamet_album_qe_nonce');
    ?>
    <fieldset class="inline-edit-col-right">
      <div class="inline-edit-col">
        <label class="inline-edit-group">
          <span class="title"><?php esc_html_e('Category', 'aamet-blocks'); ?></span>
          <select name="_aamet_album_cat">
            <option value="pooja">Guru / Swathi Pooja</option>
            <option value="govt">Government Functions</option>
            <option value="local">Local Functions</option>
          </select>
        </label>
        <label class="inline-edit-group">
          <input type="checkbox" name="_aamet_demo" value="1">
          <span class="checkbox-title"><?php esc_html_e('DEMO item', 'aamet-blocks'); ?></span>
        </label>
      </div>
    </fieldset>
    <?php
}, 10, 2);

add_action('save_post_aamet_album', function ($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['aamet_album_qe_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['aamet_album_qe_nonce'])), 'aamet_album_qe_save')) return;
    if (!current_user_can('edit_post', $post_id)) return;
    if (isset($_POST['_aamet_album_cat'])) {
        $c = sanitize_key(wp_unslash($_POST['_aamet_album_cat']));
        if (in_array($c, ['pooja', 'govt', 'local'], true)) {
            update_post_meta($post_id, '_aamet_album_cat', $c);
        }
    }
    update_post_meta($post_id, '_aamet_demo', !empty($_POST['_aamet_demo']) ? '1' : '0');
});

add_action('admin_footer-edit.php', function () {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->post_type !== 'aamet_album') return;
    ?>
    <script>
    jQuery(function($){
      var orig = inlineEditPost.edit;
      inlineEditPost.edit = function(id){
        orig.apply(this, arguments);
        var pid = typeof id === 'object' ? parseInt(this.getId(id), 10) : parseInt(id, 10);
        if (!pid) return;
        var row = $('#post-' + pid), editRow = $('#edit-' + pid);
        var meta = row.find('.aamet-alb-cat-val');
        if (meta.length) {
          editRow.find('select[name="_aamet_album_cat"]').val(meta.data('cat') || 'pooja');
          editRow.find('input[name="_aamet_demo"]').prop('checked', String(meta.data('demo')) === '1');
        }
      };
    });
    </script>
    <?php
});
