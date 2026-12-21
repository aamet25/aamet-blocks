<?php
/**
 * Media Library Folder System (admin-only).
 * Taxonomy: aamet_media_folder (hierarchical, private, attached to attachment).
 * Virtual views: "all" (All media), "unsorted" (no aamet_media_folder term).
 * Zero attachment files are ever deleted by this module.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

define('AAMET_MF_TAX', 'aamet_media_folder');
define('AAMET_MF_SEEDED_OPT', 'aamet_media_folders_seeded');
define('AAMET_MF_UNDO_OPT', 'aamet_media_folder_undo');
define('AAMET_MF_LAST_META', 'aamet_mf_last_folder');

/**
 * A. Register private hierarchical taxonomy on attachments.
 */
function aamet_mf_register_taxonomy() {
    register_taxonomy(AAMET_MF_TAX, ['attachment'], [
        'labels' => [
            'name'          => __('Media Folders', 'aamet-blocks'),
            'singular_name' => __('Media Folder', 'aamet-blocks'),
            'menu_name'     => __('Folders', 'aamet-blocks'),
            'all_items'     => __('All Folders', 'aamet-blocks'),
            'add_new_item'  => __('Add New Folder', 'aamet-blocks'),
            'edit_item'     => __('Edit Folder', 'aamet-blocks'),
        ],
        'hierarchical'      => true,
        'public'            => false,
        'publicly_queryable'=> false,
        'show_ui'           => true,
        'show_in_menu'      => false,
        'show_admin_column' => false,
        'show_in_rest'      => true,
        'show_in_quick_edit'=> false,
        'rewrite'           => false,
        'query_var'         => false,
        'capabilities'      => [
            'manage_terms' => 'upload_files',
            'edit_terms'   => 'upload_files',
            'delete_terms' => 'upload_files',
            'assign_terms' => 'upload_files',
        ],
    ]);
}
add_action('init', 'aamet_mf_register_taxonomy', 9);

/**
 * Resolve or create a root folder by exact name.
 */
function aamet_mf_ensure_root_folder($name) {
    $name = trim((string) $name);
    if ($name === '') {
        return 0;
    }
    $existing = get_terms([
        'taxonomy'   => AAMET_MF_TAX,
        'hide_empty' => false,
        'parent'     => 0,
        'name'       => $name,
        'number'     => 1,
    ]);
    if (!is_wp_error($existing) && !empty($existing)) {
        return (int) $existing[0]->term_id;
    }
    $created = wp_insert_term($name, AAMET_MF_TAX, ['parent' => 0]);
    if (is_wp_error($created)) {
        $err_data = $created->get_error_data();
        return is_numeric($err_data) ? (int) $err_data : 0;
    }
    return (int) $created['term_id'];
}

/**
 * Resolve or create the Events/<album> child folder for a given aamet_album ID.
 */
function aamet_mf_ensure_album_folder($album_id) {
    $album_id = absint($album_id);
    if ($album_id <= 0 || get_post_type($album_id) !== 'aamet_album') {
        return 0;
    }
    $events_id = aamet_mf_ensure_root_folder('Events');
    if ($events_id <= 0) {
        return 0;
    }
    $by_meta = get_terms([
        'taxonomy'   => AAMET_MF_TAX,
        'hide_empty' => false,
        'meta_key'   => '_aamet_album_id',
        'meta_value' => $album_id,
        'number'     => 1,
    ]);
    $title = get_the_title($album_id) ?: ('Album ' . $album_id);
    $date  = get_post_meta($album_id, '_aamet_album_date', true) ?: substr((string) get_post_field('post_date', $album_id), 0, 10);
    $label = $date ? sprintf('%s (%s)', $title, $date) : $title;

    if (!is_wp_error($by_meta) && !empty($by_meta)) {
        $tid = (int) $by_meta[0]->term_id;
        return $tid;
    }
    $slug = sanitize_title('event-' . $album_id . '-' . $title);
    $created = wp_insert_term($label, AAMET_MF_TAX, [
        'parent' => $events_id,
        'slug'   => $slug,
    ]);
    if (is_wp_error($created)) {
        $err_data = $created->get_error_data();
        $tid = is_numeric($err_data) ? (int) $err_data : 0;
    } else {
        $tid = (int) $created['term_id'];
    }
    if ($tid > 0) {
        update_term_meta($tid, '_aamet_album_id', $album_id);
    }
    return $tid;
}

/**
 * B. One-time guarded seed tree.
 */
function aamet_mf_seed_tree($force = false) {
    if (!$force && get_option(AAMET_MF_SEEDED_OPT) === '1') {
        return [];
    }
    $roots = [
        'Events',
        'Gurus',
        'Faculty',
        'Courses',
        'Posters',
        'Brand',
        'Videos',
        'Notes & Documents',
    ];
    $report = [];
    foreach ($roots as $rname) {
        $tid = aamet_mf_ensure_root_folder($rname);
        $report[$rname] = $tid;
    }
    $albums = get_posts([
        'post_type'      => 'aamet_album',
        'post_status'    => ['publish', 'draft', 'private'],
        'posts_per_page' => -1,
        'orderby'        => ['menu_order' => 'ASC', 'ID' => 'ASC'],
    ]);
    foreach ($albums as $alb) {
        $tid = aamet_mf_ensure_album_folder($alb->ID);
        $report['album_' . $alb->ID] = $tid;
    }
    update_option(AAMET_MF_SEEDED_OPT, '1', false);
    return $report;
}

add_action('admin_init', function () {
    if (!current_user_can('upload_files') || wp_doing_ajax()) {
        return;
    }
    if (get_option(AAMET_MF_SEEDED_OPT) !== '1') {
        aamet_mf_seed_tree(false);
    }
}, 20);

/**
 * Return folder tree with exact attachment counts + All + Unsorted totals.
 */
function aamet_mf_get_tree_data() {
    global $wpdb;

    $total_all = (int) $wpdb->get_var(
        "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status = 'inherit'"
    );

    $sorted_count = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(DISTINCT p.ID)
         FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
         INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
         WHERE p.post_type = 'attachment' AND p.post_status = 'inherit' AND tt.taxonomy = %s",
        AAMET_MF_TAX
    ));

    $unsorted = max(0, $total_all - $sorted_count);

    $count_rows = $wpdb->get_results($wpdb->prepare(
        "SELECT tt.term_id, COUNT(DISTINCT p.ID) AS cnt
         FROM {$wpdb->term_taxonomy} tt
         LEFT JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
         LEFT JOIN {$wpdb->posts} p ON p.ID = tr.object_id AND p.post_type = 'attachment' AND p.post_status = 'inherit'
         WHERE tt.taxonomy = %s
         GROUP BY tt.term_id",
        AAMET_MF_TAX
    ));
    $counts = [];
    if (is_array($count_rows)) {
        foreach ($count_rows as $row) {
            $counts[(int) $row->term_id] = (int) $row->cnt;
        }
    }

    $terms = get_terms([
        'taxonomy'   => AAMET_MF_TAX,
        'hide_empty' => false,
        'orderby'    => 'name',
        'order'      => 'ASC',
    ]);
    $nodes = [];
    if (!is_wp_error($terms)) {
        foreach ($terms as $t) {
            $nodes[] = [
                'id'       => (int) $t->term_id,
                'name'     => (string) $t->name,
                'slug'     => (string) $t->slug,
                'parent'   => (int) $t->parent,
                'count'    => isset($counts[(int) $t->term_id]) ? $counts[(int) $t->term_id] : 0,
                'album_id' => (int) get_term_meta($t->term_id, '_aamet_album_id', true),
            ];
        }
    }

    $last = get_user_meta(get_current_user_id(), AAMET_MF_LAST_META, true);
    if ($last === '' || $last === false) {
        $last = 'all';
    }

    return [
        'allCount'      => $total_all,
        'unsortedCount' => $unsorted,
        'folders'       => $nodes,
        'lastFolder'    => (string) $last,
    ];
}

/**
 * Filter upload.php list mode by aamet_mf query param.
 */
add_action('pre_get_posts', function ($query) {
    if (!is_admin() || !$query->is_main_query() || wp_doing_ajax()) {
        return;
    }
    global $pagenow;
    if ($pagenow !== 'upload.php') {
        return;
    }
    if (!isset($_GET['aamet_mf'])) {
        return;
    }
    $val = sanitize_text_field(wp_unslash($_GET['aamet_mf']));
    if ($val === '' || $val === 'all') {
        return;
    }
    if ($val === 'unsorted') {
        $query->set('tax_query', [[
            'taxonomy' => AAMET_MF_TAX,
            'operator' => 'NOT EXISTS',
        ]]);
    } elseif (ctype_digit($val) && (int) $val > 0) {
        $query->set('tax_query', [[
            'taxonomy'         => AAMET_MF_TAX,
            'field'            => 'term_id',
            'terms'            => [(int) $val],
            'include_children' => false,
        ]]);
    }
});

/**
 * Filter upload.php grid mode & wp.media modal AJAX queries by aamet_mf.
 */
add_filter('ajax_query_attachments_args', function ($query) {
    $raw = '';
    if (isset($_REQUEST['query']) && is_array($_REQUEST['query']) && isset($_REQUEST['query']['aamet_mf'])) {
        $raw = sanitize_text_field(wp_unslash($_REQUEST['query']['aamet_mf']));
    } elseif (isset($_REQUEST['aamet_mf'])) {
        $raw = sanitize_text_field(wp_unslash($_REQUEST['aamet_mf']));
    }
    if ($raw === '' || $raw === 'all') {
        return $query;
    }
    $tq = isset($query['tax_query']) && is_array($query['tax_query']) ? $query['tax_query'] : [];
    if ($raw === 'unsorted') {
        $tq[] = [
            'taxonomy' => AAMET_MF_TAX,
            'operator' => 'NOT EXISTS',
        ];
    } elseif (ctype_digit($raw) && (int) $raw > 0) {
        $tq[] = [
            'taxonomy'         => AAMET_MF_TAX,
            'field'            => 'term_id',
            'terms'            => [(int) $raw],
            'include_children' => false,
        ];
    }
    if (!empty($tq)) {
        $query['tax_query'] = $tq;
    }
    return $query;
});

/**
 * Auto-assign newly uploaded attachments into the active folder.
 */
add_action('add_attachment', function ($attachment_id) {
    if (!current_user_can('upload_files')) {
        return;
    }
    $raw = isset($_REQUEST['aamet_mf']) ? sanitize_text_field(wp_unslash($_REQUEST['aamet_mf'])) : '';
    if ($raw !== '' && ctype_digit($raw) && (int) $raw > 0) {
        $tid = (int) $raw;
        $term = get_term($tid, AAMET_MF_TAX);
        if ($term && !is_wp_error($term)) {
            wp_set_object_terms((int) $attachment_id, [$tid], AAMET_MF_TAX, false);
        }
    }
});

/**
 * List-mode "Folder" column in upload.php.
 */
add_filter('manage_media_columns', function ($cols) {
    $out = [];
    foreach ($cols as $k => $v) {
        $out[$k] = $v;
        if ($k === 'title') {
            $out['aamet_mf_col'] = __('Folder', 'aamet-blocks');
        }
    }
    if (!isset($out['aamet_mf_col'])) {
        $out['aamet_mf_col'] = __('Folder', 'aamet-blocks');
    }
    return $out;
});

add_action('manage_media_custom_column', function ($col, $post_id) {
    if ($col !== 'aamet_mf_col') {
        return;
    }
    $terms = get_the_terms($post_id, AAMET_MF_TAX);
    if ($terms && !is_wp_error($terms)) {
        $parts = [];
        foreach ($terms as $t) {
            $url = add_query_arg(['mode' => 'list', 'aamet_mf' => (int) $t->term_id], admin_url('upload.php'));
            $parts[] = '<a class="aamet-mf-badge" href="' . esc_url($url) . '">' . esc_html($t->name) . '</a>';
        }
        echo implode(' ', $parts);
    } else {
        $url = add_query_arg(['mode' => 'list', 'aamet_mf' => 'unsorted'], admin_url('upload.php'));
        echo '<a class="aamet-mf-badge is-unsorted" href="' . esc_url($url) . '">' . esc_html__('Unsorted', 'aamet-blocks') . '</a>';
    }
}, 10, 2);

/**
 * Guard helper for AJAX endpoints.
 */
function aamet_mf_ajax_guard() {
    if (!current_user_can('upload_files')) {
        wp_send_json_error(['message' => __('Insufficient permissions.', 'aamet-blocks')], 403);
    }
    check_ajax_referer('aamet_mf_nonce', 'nonce');
}

add_action('wp_ajax_aamet_mf_tree', function () {
    aamet_mf_ajax_guard();
    wp_send_json_success(aamet_mf_get_tree_data());
});

add_action('wp_ajax_aamet_mf_set_last', function () {
    aamet_mf_ajax_guard();
    $val = isset($_POST['folder']) ? sanitize_text_field(wp_unslash($_POST['folder'])) : 'all';
    if ($val !== 'all' && $val !== 'unsorted' && !(ctype_digit($val) && (int) $val > 0)) {
        $val = 'all';
    }
    update_user_meta(get_current_user_id(), AAMET_MF_LAST_META, $val);
    wp_send_json_success(['lastFolder' => $val]);
});

add_action('wp_ajax_aamet_mf_create', function () {
    aamet_mf_ajax_guard();
    $name   = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    $parent = isset($_POST['parent']) ? absint($_POST['parent']) : 0;
    if ($name === '') {
        wp_send_json_error(['message' => __('Folder name is required.', 'aamet-blocks')], 400);
    }
    $res = wp_insert_term($name, AAMET_MF_TAX, ['parent' => $parent]);
    if (is_wp_error($res)) {
        wp_send_json_error(['message' => $res->get_error_message()], 400);
    }
    $data = aamet_mf_get_tree_data();
    $data['createdId'] = (int) $res['term_id'];
    wp_send_json_success($data);
});

add_action('wp_ajax_aamet_mf_rename', function () {
    aamet_mf_ajax_guard();
    $term_id = isset($_POST['term_id']) ? absint($_POST['term_id']) : 0;
    $name    = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    if ($term_id <= 0 || $name === '') {
        wp_send_json_error(['message' => __('Valid folder and name required.', 'aamet-blocks')], 400);
    }
    $res = wp_update_term($term_id, AAMET_MF_TAX, ['name' => $name]);
    if (is_wp_error($res)) {
        wp_send_json_error(['message' => $res->get_error_message()], 400);
    }
    wp_send_json_success(aamet_mf_get_tree_data());
});

add_action('wp_ajax_aamet_mf_move_folder', function () {
    aamet_mf_ajax_guard();
    $term_id = isset($_POST['term_id']) ? absint($_POST['term_id']) : 0;
    $parent  = isset($_POST['parent']) ? absint($_POST['parent']) : 0;
    if ($term_id <= 0 || $term_id === $parent) {
        wp_send_json_error(['message' => __('Invalid target folder.', 'aamet-blocks')], 400);
    }
    if ($parent > 0) {
        $ancestors = get_ancestors($parent, AAMET_MF_TAX, 'taxonomy');
        if (in_array($term_id, $ancestors, true)) {
            wp_send_json_error(['message' => __('Cannot move a folder inside its own subfolder.', 'aamet-blocks')], 400);
        }
    }
    $res = wp_update_term($term_id, AAMET_MF_TAX, ['parent' => $parent]);
    if (is_wp_error($res)) {
        wp_send_json_error(['message' => $res->get_error_message()], 400);
    }
    wp_send_json_success(aamet_mf_get_tree_data());
});

/**
 * G. Delete folder = reassign child folders + attachments to parent (or Unsorted).
 * Attachment files are NEVER deleted.
 */
add_action('wp_ajax_aamet_mf_delete', function () {
    aamet_mf_ajax_guard();
    $term_id = isset($_POST['term_id']) ? absint($_POST['term_id']) : 0;
    if ($term_id <= 0) {
        wp_send_json_error(['message' => __('Invalid folder.', 'aamet-blocks')], 400);
    }
    $term = get_term($term_id, AAMET_MF_TAX);
    if (!$term || is_wp_error($term)) {
        wp_send_json_error(['message' => __('Folder not found.', 'aamet-blocks')], 404);
    }
    $parent_id = (int) $term->parent;

    $children = get_terms([
        'taxonomy'   => AAMET_MF_TAX,
        'hide_empty' => false,
        'parent'     => $term_id,
    ]);
    $moved_children = 0;
    if (!is_wp_error($children)) {
        foreach ($children as $ch) {
            wp_update_term((int) $ch->term_id, AAMET_MF_TAX, ['parent' => $parent_id]);
            $moved_children++;
        }
    }

    $att_ids = get_objects_in_term($term_id, AAMET_MF_TAX);
    $moved_files = 0;
    if (!is_wp_error($att_ids) && is_array($att_ids)) {
        foreach ($att_ids as $aid) {
            $aid = absint($aid);
            if ($aid <= 0) {
                continue;
            }
            if ($parent_id > 0) {
                wp_set_object_terms($aid, [$parent_id], AAMET_MF_TAX, false);
            } else {
                wp_remove_object_terms($aid, $term_id, AAMET_MF_TAX);
            }
            $moved_files++;
        }
    }

    $del = wp_delete_term($term_id, AAMET_MF_TAX);
    if (is_wp_error($del)) {
        wp_send_json_error(['message' => $del->get_error_message()], 400);
    }

    $data = aamet_mf_get_tree_data();
    $data['movedChildren'] = $moved_children;
    $data['movedFiles']    = $moved_files;
    $data['fallback']      = $parent_id > 0 ? (string) $parent_id : 'unsorted';
    wp_send_json_success($data);
});

add_action('wp_ajax_aamet_mf_assign', function () {
    aamet_mf_ajax_guard();
    $raw_ids = isset($_POST['attachment_ids']) && is_array($_POST['attachment_ids']) ? $_POST['attachment_ids'] : [];
    $att_ids = array_values(array_filter(array_map('absint', $raw_ids)));
    $folder  = isset($_POST['folder']) ? sanitize_text_field(wp_unslash($_POST['folder'])) : 'unsorted';
    if (empty($att_ids)) {
        wp_send_json_error(['message' => __('No attachments selected.', 'aamet-blocks')], 400);
    }
    $target_tid = ($folder !== 'unsorted' && $folder !== 'all' && ctype_digit($folder)) ? (int) $folder : 0;
    foreach ($att_ids as $aid) {
        if ($target_tid > 0) {
            wp_set_object_terms($aid, [$target_tid], AAMET_MF_TAX, false);
        } else {
            wp_set_object_terms($aid, [], AAMET_MF_TAX, false);
        }
    }
    $data = aamet_mf_get_tree_data();
    $data['updated'] = count($att_ids);
    wp_send_json_success($data);
});

/**
 * Determine context default folder for wp.media modals on edit screens.
 */
function aamet_mf_context_default_folder() {
    global $pagenow;
    if ($pagenow === 'upload.php') {
        if (isset($_GET['aamet_mf'])) {
            return sanitize_text_field(wp_unslash($_GET['aamet_mf']));
        }
        $last = get_user_meta(get_current_user_id(), AAMET_MF_LAST_META, true);
        return $last !== '' ? (string) $last : 'all';
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen) {
        return 'all';
    }
    if ($screen->post_type === 'aamet_album') {
        $pid = isset($_GET['post']) ? absint($_GET['post']) : 0;
        if ($pid > 0) {
            $tid = aamet_mf_ensure_album_folder($pid);
            if ($tid > 0) {
                return (string) $tid;
            }
        }
        $ev = aamet_mf_ensure_root_folder('Events');
        return $ev > 0 ? (string) $ev : 'all';
    }
    $map = [
        'aamet_activity' => 'Posters',
        'aamet_guru'     => 'Gurus',
        'aamet_faculty'  => 'Faculty',
        'aamet_slide'    => 'Brand',
    ];
    if (isset($map[$screen->post_type])) {
        $tid = aamet_mf_ensure_root_folder($map[$screen->post_type]);
        return $tid > 0 ? (string) $tid : 'all';
    }
    if ($screen->post_type === 'page') {
        $pid = isset($_GET['post']) ? absint($_GET['post']) : 0;
        if ($pid > 0) {
            $slug = (string) get_post_field('post_name', $pid);
            if (strpos($slug, 'course') !== false || in_array($slug, ['bharatanatyam', 'vocal', 'veena', 'flute', 'violin', 'harmonium', 'mridangam', 'tabla'], true)) {
                $tid = aamet_mf_ensure_root_folder('Courses');
                return $tid > 0 ? (string) $tid : 'all';
            }
        }
    }
    return 'all';
}

/**
 * Enqueue admin-only assets for Media Library, Folders page, and wp.media modals.
 */
add_action('admin_enqueue_scripts', function () {
    if (!current_user_can('upload_files')) {
        return;
    }
    $dir = get_template_directory();
    $uri = get_template_directory_uri();
    $css = $dir . '/assets/css/admin-media-folders.css';
    $js  = $dir . '/assets/js/admin-media-folders.js';
    global $pagenow;

    if (file_exists($css)) {
        wp_enqueue_style(
            'aamet-admin-media-folders',
            $uri . '/assets/css/admin-media-folders.css',
            [],
            filemtime($css)
        );
    }
    if (file_exists($js)) {
        wp_enqueue_script(
            'aamet-admin-media-folders',
            $uri . '/assets/js/admin-media-folders.js',
            ['jquery'],
            filemtime($js),
            true
        );
        $tree = aamet_mf_get_tree_data();
        $tree['ajaxUrl']       = admin_url('admin-ajax.php');
        $tree['uploadUrl']     = admin_url('upload.php');
        $tree['nonce']         = wp_create_nonce('aamet_mf_nonce');
        $tree['isUploadPage']  = ($pagenow === 'upload.php' && empty($_GET['page']));
        $tree['mode']          = (isset($_GET['mode']) && $_GET['mode'] === 'list') ? 'list' : (get_user_option('media_library_mode') === 'list' ? 'list' : 'grid');
        $tree['activeFolder']  = isset($_GET['aamet_mf']) ? sanitize_text_field(wp_unslash($_GET['aamet_mf'])) : $tree['lastFolder'];
        $tree['defaultFolder'] = aamet_mf_context_default_folder();
        wp_localize_script('aamet-admin-media-folders', 'AAMET_MF', $tree);
    }
}, 25);

/**
 * F. Controller links on aamet_album edit screen + auto-assign on save.
 */
add_action('add_meta_boxes', function () {
    add_meta_box(
        'aamet_album_media_folder_box',
        __('Media Folder', 'aamet-blocks'),
        function ($post) {
            if (!$post || $post->post_status === 'auto-draft') {
                echo '<p class="description">' . esc_html__('Save this album first to create its Events media folder.', 'aamet-blocks') . '</p>';
                return;
            }
            $tid  = aamet_mf_ensure_album_folder($post->ID);
            $term = $tid > 0 ? get_term($tid, AAMET_MF_TAX) : null;
            if ($term && !is_wp_error($term)) {
                $url = add_query_arg(['mode' => 'grid', 'aamet_mf' => $tid], admin_url('upload.php'));
                echo '<p style="margin:0 0 8px"><strong>' . esc_html__('Events', 'aamet-blocks') . ' › ' . esc_html($term->name) . '</strong></p>';
                echo '<a class="button button-secondary" href="' . esc_url($url) . '">' . esc_html__('Open folder', 'aamet-blocks') . '</a>';
            } else {
                echo '<p class="description">' . esc_html__('Folder not created yet.', 'aamet-blocks') . '</p>';
            }
        },
        'aamet_album',
        'side',
        'default'
    );
});

add_action('save_post_aamet_album', function ($post_id) {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }
    $tid = aamet_mf_ensure_album_folder($post_id);
    if ($tid <= 0) {
        return;
    }
    $events_id = aamet_mf_ensure_root_folder('Events');
    $sibling_ids = [];
    if ($events_id > 0) {
        $sibs = get_terms([
            'taxonomy'   => AAMET_MF_TAX,
            'hide_empty' => false,
            'parent'     => $events_id,
            'fields'     => 'ids',
        ]);
        if (!is_wp_error($sibs)) {
            $sibling_ids = array_map('intval', $sibs);
        }
    }
    $photo_raw = (string) get_post_meta($post_id, '_aamet_photo_ids', true);
    $ids       = array_values(array_filter(array_map('absint', explode(',', $photo_raw))));
    $thumb_id  = (int) get_post_thumbnail_id($post_id);
    if ($thumb_id > 0 && !in_array($thumb_id, $ids, true)) {
        $ids[] = $thumb_id;
    }
    foreach ($ids as $aid) {
        $cur = wp_get_object_terms($aid, AAMET_MF_TAX, ['fields' => 'ids']);
        $keep = [];
        if (!is_wp_error($cur) && is_array($cur)) {
            foreach ($cur as $ct) {
                $ct = (int) $ct;
                if (!in_array($ct, $sibling_ids, true)) {
                    $keep[] = $ct;
                }
            }
        }
        $keep[] = $tid;
        wp_set_object_terms($aid, array_values(array_unique($keep)), AAMET_MF_TAX, false);
    }
}, 25);

add_action('save_post_aamet_activity', function ($post_id) {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }
    $poster_id = absint(get_post_meta($post_id, '_aamet_poster_id', true));
    if ($poster_id <= 0) {
        return;
    }
    $posters_tid = aamet_mf_ensure_root_folder('Posters');
    if ($posters_tid > 0) {
        wp_set_object_terms($poster_id, [$posters_tid], AAMET_MF_TAX, false);
    }
}, 25);

/**
 * E. Smart Organize dry-run builder + Media -> Folders admin page.
 */
function aamet_mf_build_organize_plan() {
    $plan = [];
    $assign_map = []; // attachment_id => ['folder_id' => int, 'folder_name' => string, 'reason' => string]

    $record = static function ($aid, $tid, $label, $reason) use (&$assign_map) {
        $aid = absint($aid);
        $tid = absint($tid);
        if ($aid <= 0 || $tid <= 0 || isset($assign_map[$aid])) {
            return;
        }
        if (get_post_type($aid) !== 'attachment') {
            return;
        }
        $assign_map[$aid] = [
            'folder_id'   => $tid,
            'folder_name' => $label,
            'reason'      => $reason,
        ];
    };

    // 1. Albums -> Events/<album>
    $albums = get_posts([
        'post_type'      => 'aamet_album',
        'post_status'    => ['publish', 'draft', 'private'],
        'posts_per_page' => -1,
        'orderby'        => ['menu_order' => 'ASC', 'ID' => 'ASC'],
    ]);
    foreach ($albums as $alb) {
        $tid = aamet_mf_ensure_album_folder($alb->ID);
        $term = $tid > 0 ? get_term($tid, AAMET_MF_TAX) : null;
        $label = ($term && !is_wp_error($term)) ? ('Events › ' . $term->name) : 'Events';
        $photo_raw = (string) get_post_meta($alb->ID, '_aamet_photo_ids', true);
        foreach (array_filter(array_map('absint', explode(',', $photo_raw))) as $pid) {
            $record($pid, $tid, $label, 'album meta (_aamet_photo_ids)');
        }
        $thumb = (int) get_post_thumbnail_id($alb->ID);
        if ($thumb > 0) {
            $record($thumb, $tid, $label, 'album meta (featured image)');
        }
    }

    // 2. Activity posters -> Posters
    $posters_tid = aamet_mf_ensure_root_folder('Posters');
    $activities = get_posts([
        'post_type'      => 'aamet_activity',
        'post_status'    => ['publish', 'draft', 'private'],
        'posts_per_page' => -1,
    ]);
    foreach ($activities as $act) {
        $pid = absint(get_post_meta($act->ID, '_aamet_poster_id', true));
        if ($pid > 0) {
            $record($pid, $posters_tid, 'Posters', 'poster meta (_aamet_poster_id)');
        }
    }

    // 3. Featured images: Gurus, Faculty, Slides (Brand), Courses
    $cpt_folders = [
        'aamet_guru'    => ['Gurus', 'featured image (aamet_guru)'],
        'aamet_faculty' => ['Faculty', 'featured image (aamet_faculty)'],
        'aamet_slide'   => ['Brand', 'featured image (aamet_slide)'],
    ];
    foreach ($cpt_folders as $cpt => $meta) {
        $tid = aamet_mf_ensure_root_folder($meta[0]);
        $posts = get_posts(['post_type' => $cpt, 'post_status' => ['publish', 'draft'], 'posts_per_page' => -1]);
        foreach ($posts as $p) {
            $th = (int) get_post_thumbnail_id($p->ID);
            if ($th > 0) {
                $record($th, $tid, $meta[0], $meta[1]);
            }
        }
    }

    $courses_tid = aamet_mf_ensure_root_folder('Courses');
    $course_slugs = ['bharatanatyam', 'vocal', 'veena', 'flute', 'violin', 'harmonium', 'mridangam', 'tabla'];
    $pages = get_posts(['post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => -1]);
    foreach ($pages as $pg) {
        if (in_array((string) $pg->post_name, $course_slugs, true)) {
            $th = (int) get_post_thumbnail_id($pg->ID);
            if ($th > 0) {
                $record($th, $courses_tid, 'Courses', 'featured image (course)');
            }
        }
    }

    // 4. Video mime -> Videos; logo|emblem|qr filename -> Brand
    $videos_tid = aamet_mf_ensure_root_folder('Videos');
    $brand_tid  = aamet_mf_ensure_root_folder('Brand');
    $all_atts   = get_posts([
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'posts_per_page' => -1,
        'orderby'        => 'ID',
        'order'          => 'ASC',
    ]);
    foreach ($all_atts as $att) {
        if (isset($assign_map[$att->ID])) {
            continue;
        }
        $mime = (string) get_post_mime_type($att->ID);
        $file = (string) get_post_meta($att->ID, '_wp_attached_file', true);
        $base = basename($file);
        if (strpos($mime, 'video/') === 0) {
            $record($att->ID, $videos_tid, 'Videos', 'video mime (' . $mime . ')');
        } elseif ($base !== '' && preg_match('/logo|emblem|qr/i', $base)) {
            $record($att->ID, $brand_tid, 'Brand', 'logo|qr filename (' . $base . ')');
        }
    }

    foreach ($assign_map as $aid => $info) {
        $file = (string) get_post_meta($aid, '_wp_attached_file', true);
        $plan[] = [
            'attachment_id' => (int) $aid,
            'filename'      => basename($file ?: get_the_title($aid)),
            'thumb'         => wp_get_attachment_image_url($aid, 'thumbnail') ?: '',
            'folder_id'     => $info['folder_id'],
            'folder_name'   => $info['folder_name'],
            'reason'        => $info['reason'],
        ];
    }
    return $plan;
}

add_action('admin_menu', function () {
    add_media_page(
        __('Media Folders', 'aamet-blocks'),
        __('Folders', 'aamet-blocks'),
        'upload_files',
        'aamet-media-folders',
        'aamet_mf_render_admin_page'
    );
});

function aamet_mf_render_admin_page() {
    if (!current_user_can('upload_files')) {
        wp_die(esc_html__('Insufficient permissions.', 'aamet-blocks'));
    }

    $notice = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aamet_mf_action'])) {
        $action = sanitize_key(wp_unslash($_POST['aamet_mf_action']));
        check_admin_referer('aamet_mf_page_action', 'aamet_mf_page_nonce');

        if ($action === 'seed') {
            aamet_mf_seed_tree(true);
            $notice = __('Seed tree verified / created.', 'aamet-blocks');
        } elseif ($action === 'apply_organize') {
            $plan = aamet_mf_build_organize_plan();
            $undo = [];
            $moved_by_folder = [];
            foreach ($plan as $row) {
                $aid = (int) $row['attachment_id'];
                $prev = wp_get_object_terms($aid, AAMET_MF_TAX, ['fields' => 'ids']);
                $undo[$aid] = (!is_wp_error($prev) && is_array($prev)) ? array_map('intval', $prev) : [];
                wp_set_object_terms($aid, [(int) $row['folder_id']], AAMET_MF_TAX, false);
                $fn = $row['folder_name'];
                $moved_by_folder[$fn] = isset($moved_by_folder[$fn]) ? ($moved_by_folder[$fn] + 1) : 1;
            }
            update_option(AAMET_MF_UNDO_OPT, $undo, false);
            $summary = [];
            foreach ($moved_by_folder as $fn => $cnt) {
                $summary[] = $fn . ': ' . $cnt;
            }
            $notice = sprintf(
                __('Smart Organize applied (%d attachments). %s', 'aamet-blocks'),
                count($plan),
                implode(' · ', $summary)
            );
        } elseif ($action === 'undo_organize') {
            $undo = get_option(AAMET_MF_UNDO_OPT);
            $restored = 0;
            if (is_array($undo)) {
                foreach ($undo as $aid => $tids) {
                    $aid = absint($aid);
                    if ($aid <= 0) {
                        continue;
                    }
                    $tids = is_array($tids) ? array_map('absint', $tids) : [];
                    wp_set_object_terms($aid, $tids, AAMET_MF_TAX, false);
                    $restored++;
                }
            }
            delete_option(AAMET_MF_UNDO_OPT);
            $notice = sprintf(__('Undo complete — restored prior folder assignments for %d attachments.', 'aamet-blocks'), $restored);
        }
    }

    $tree      = aamet_mf_get_tree_data();
    $plan      = aamet_mf_build_organize_plan();
    $has_undo  = is_array(get_option(AAMET_MF_UNDO_OPT)) && !empty(get_option(AAMET_MF_UNDO_OPT));
    ?>
    <div class="wrap aamet-mf-page">
      <h1><?php esc_html_e('Media Folders & Smart Organize', 'aamet-blocks'); ?></h1>
      <?php if ($notice !== '') : ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html($notice); ?></p></div>
      <?php endif; ?>

      <p>
        <a class="button button-primary" href="<?php echo esc_url(admin_url('upload.php?mode=grid')); ?>"><?php esc_html_e('Open Media Library Tree', 'aamet-blocks'); ?></a>
      </p>

      <details class="aamet-mf-card">
        <summary><strong><?php esc_html_e('Seed Tree & Rules', 'aamet-blocks'); ?></strong> <code><?php echo esc_html(count($tree['folders']) . ' folders · ' . $tree['allCount'] . ' media · ' . $tree['unsortedCount'] . ' unsorted'); ?></code></summary>
        <div class="aamet-mf-card-body">
          <p><?php esc_html_e('Root folders: Events (with one child per album), Gurus, Faculty, Courses, Posters, Brand, Videos, Notes & Documents. Deleting a folder only reassigns items to its parent or Unsorted — attachment files are never deleted.', 'aamet-blocks'); ?></p>
          <form method="post" style="display:inline">
            <?php wp_nonce_field('aamet_mf_page_action', 'aamet_mf_page_nonce'); ?>
            <input type="hidden" name="aamet_mf_action" value="seed">
            <button type="submit" class="button"><?php esc_html_e('Re-check / Ensure Seed Folders', 'aamet-blocks'); ?></button>
          </form>
        </div>
      </details>

      <details class="aamet-mf-card" open>
        <summary><strong><?php esc_html_e('Smart Organize (Dry-Run Preview)', 'aamet-blocks'); ?></strong> <code><?php echo esc_html(count($plan) . ' proposed assignments'); ?></code></summary>
        <div class="aamet-mf-card-body">
          <div style="display:flex;gap:10px;align-items:center;margin-bottom:12px;flex-wrap:wrap">
            <form method="post">
              <?php wp_nonce_field('aamet_mf_page_action', 'aamet_mf_page_nonce'); ?>
              <input type="hidden" name="aamet_mf_action" value="apply_organize">
              <button type="submit" class="button button-primary" <?php disabled(empty($plan)); ?>><?php esc_html_e('Apply Smart Organize', 'aamet-blocks'); ?></button>
            </form>
            <?php if ($has_undo) : ?>
              <form method="post">
                <?php wp_nonce_field('aamet_mf_page_action', 'aamet_mf_page_nonce'); ?>
                <input type="hidden" name="aamet_mf_action" value="undo_organize">
                <button type="submit" class="button button-secondary"><?php esc_html_e('Undo Last Organize', 'aamet-blocks'); ?></button>
              </form>
            <?php endif; ?>
            <span class="description"><?php esc_html_e('Dry-run reads live post meta and never deletes any file.', 'aamet-blocks'); ?></span>
          </div>
          <?php if (empty($plan)) : ?>
            <p><?php esc_html_e('No automatic folder matches found.', 'aamet-blocks'); ?></p>
          <?php else : ?>
            <table class="widefat striped">
              <thead>
                <tr>
                  <th><?php esc_html_e('Attachment', 'aamet-blocks'); ?></th>
                  <th><?php esc_html_e('ID', 'aamet-blocks'); ?></th>
                  <th><?php esc_html_e('Proposed Folder', 'aamet-blocks'); ?></th>
                  <th><?php esc_html_e('Reason', 'aamet-blocks'); ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($plan as $row) : ?>
                  <tr>
                    <td style="display:flex;align-items:center;gap:8px">
                      <?php if (!empty($row['thumb'])) : ?>
                        <img src="<?php echo esc_url($row['thumb']); ?>" alt="" style="width:32px;height:32px;object-fit:cover;border-radius:4px">
                      <?php endif; ?>
                      <code><?php echo esc_html($row['filename']); ?></code>
                    </td>
                    <td><?php echo (int) $row['attachment_id']; ?></td>
                    <td><strong><?php echo esc_html($row['folder_name']); ?></strong></td>
                    <td><?php echo esc_html($row['reason']); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </details>
    </div>
    <?php
}
