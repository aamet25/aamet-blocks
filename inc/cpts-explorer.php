<?php
/**
 * Phase 19 Folders & Documents Controller:
 * - Taxonomy: aamet_explorer (11 terms for all Explorer panels)
 * - CPTs: aamet_folder (hierarchical, thumbnail = cover, menu_order) & aamet_doc (post_parent = folder ID)
 * - Admin list columns, term filter, "Add document here" meta box, trashing warning
 * - Guarded one-time seeder from inc/explorer-seed-trees.json (preserving exact ?folder=<slug> keys)
 * - Tree builder aamet_build_explorer_tree($term_slug) for aamet/explorer block
 *
 * Polylang rule: aamet_folder and aamet_doc intentionally do NOT use Polylang translations;
 * multilingual titles live in _aamet_name_ta / _aamet_name_hi post meta with EN fallback.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

function aamet_explorer_terms_map() {
    return [
        'lib-tamil'      => 'Library — Tamil Music',
        'lib-elements'   => 'Library — Elements of Tamil Literature',
        'lib-sanskrit'   => 'Library — Sanskrit Works',
        'sw-modules'     => 'Learn-Swayam — Modules',
        'sw-recordings'  => 'Learn-Swayam — Recordings',
        'sw-lectures'    => 'Learn-Swayam — Lectures / Demonstrations',
        'sw-collections' => 'Learn-Swayam — Collections',
        'archives'       => 'Archives',
        'publications'   => 'Publications',
        'inc-services'   => 'Inclusion — Services',
        'inc-vocational' => 'Inclusion — Vocational Activities',
    ];
}

function aamet_resolve_explorer_term($key) {
    $map = [
        'services'   => 'inc-services',
        'vocational' => 'inc-vocational',
    ];
    $k = sanitize_key((string) $key);
    return $map[$k] ?? $k;
}

/**
 * 1. Register Taxonomy aamet_explorer + CPTs aamet_folder & aamet_doc.
 */
add_action('init', function () {
    register_taxonomy('aamet_explorer', ['aamet_folder'], [
        'labels' => [
            'name'          => __('Explorers', 'aamet-blocks'),
            'singular_name' => __('Explorer', 'aamet-blocks'),
        ],
        'public'            => false,
        'show_ui'           => true,
        'show_admin_column' => false,
        'hierarchical'      => true,
        'rewrite'           => false,
    ]);

    register_post_type('aamet_folder', [
        'labels' => [
            'name'          => __('Folders', 'aamet-blocks'),
            'singular_name' => __('Folder', 'aamet-blocks'),
            'add_new_item'  => __('Add New Folder', 'aamet-blocks'),
            'edit_item'     => __('Edit Folder', 'aamet-blocks'),
        ],
        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => true,
        'hierarchical'  => true,
        'menu_icon'     => 'dashicons-portfolio',
        'menu_position' => 29,
        'supports'      => ['title', 'thumbnail', 'page-attributes'],
        'taxonomies'    => ['aamet_explorer'],
        'capability_type' => 'post',
    ]);

    register_post_type('aamet_doc', [
        'labels' => [
            'name'          => __('Documents', 'aamet-blocks'),
            'singular_name' => __('Document', 'aamet-blocks'),
            'add_new_item'  => __('Add New Document', 'aamet-blocks'),
            'edit_item'     => __('Edit Document', 'aamet-blocks'),
        ],
        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => true,
        'menu_icon'     => 'dashicons-media-document',
        'menu_position' => 30,
        'supports'      => ['title', 'page-attributes'],
        'capability_type' => 'post',
    ]);
});

add_filter('enter_title_here', function ($title, $post) {
    if ($post->post_type === 'aamet_folder') {
        return __('Enter Folder Title (English)', 'aamet-blocks');
    }
    if ($post->post_type === 'aamet_doc') {
        return __('Enter Document / Media Title (English)', 'aamet-blocks');
    }
    return $title;
}, 10, 2);

add_action('admin_enqueue_scripts', function ($hook) {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || !in_array($screen->post_type, ['aamet_folder', 'aamet_doc'], true)) {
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
});

/**
 * 2. Admin List Columns & Filter Dropdowns.
 */
add_filter('manage_aamet_folder_posts_columns', function ($cols) {
    $new = [];
    if (isset($cols['cb'])) $new['cb'] = $cols['cb'];
    $new['aamet_cover']    = __('Cover', 'aamet-blocks');
    $new['title']          = $cols['title'] ?? __('Title', 'aamet-blocks');
    $new['aamet_term']     = __('Explorer', 'aamet-blocks');
    $new['aamet_parent']   = __('Parent', 'aamet-blocks');
    $new['aamet_contents'] = __('Contents', 'aamet-blocks');
    $new['aamet_order']    = __('Order', 'aamet-blocks');
    $new['aamet_langs']    = __('Languages', 'aamet-blocks');
    return $new;
});

add_action('manage_aamet_folder_posts_custom_column', function ($col, $post_id) {
    if ($col === 'aamet_cover') {
        if (has_post_thumbnail($post_id)) {
            echo get_the_post_thumbnail($post_id, [48, 36], ['style' => 'border-radius:4px;object-fit:cover;width:48px;height:36px']);
        } else {
            $h1 = get_post_meta($post_id, '_aamet_h1', true) ?: '#14265C';
            echo '<span style="display:inline-block;width:48px;height:32px;border-radius:4px;background:' . esc_attr($h1) . ';color:#fff;font-size:10px;line-height:32px;text-align:center">SVG</span>';
        }
    } elseif ($col === 'aamet_term') {
        $terms = get_the_terms($post_id, 'aamet_explorer');
        if ($terms && !is_wp_error($terms)) {
            echo '<span style="background:#eef2f7;padding:2px 7px;border-radius:4px;font-size:11px;font-weight:600">' . esc_html($terms[0]->slug) . '</span>';
        } else {
            echo '—';
        }
    } elseif ($col === 'aamet_parent') {
        $pid = (int) wp_get_post_parent_id($post_id);
        echo $pid > 0 ? '<a href="' . esc_url(get_edit_post_link($pid)) . '">' . esc_html(get_the_title($pid)) . '</a>' : '<em>Root</em>';
    } elseif ($col === 'aamet_contents') {
        $c_folders = count(get_posts(['post_type' => 'aamet_folder', 'post_parent' => $post_id, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids']));
        $c_docs    = count(get_posts(['post_type' => 'aamet_doc', 'post_parent' => $post_id, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids']));
        echo esc_html("{$c_folders} children · {$c_docs} docs");
        if ($c_folders + $c_docs > 0) {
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
           . $b('TA', trim((string) get_post_meta($post_id, '_aamet_name_ta', true)) !== '')
           . $b('HI', trim((string) get_post_meta($post_id, '_aamet_name_hi', true)) !== '');
    }
}, 10, 2);

add_action('restrict_manage_posts', function ($post_type) {
    if ($post_type !== 'aamet_folder') {
        return;
    }
    $sel = isset($_GET['aamet_explorer']) ? sanitize_key(wp_unslash($_GET['aamet_explorer'])) : '';
    echo '<select name="aamet_explorer"><option value="">' . esc_html__('All Explorers', 'aamet-blocks') . '</option>';
    foreach (aamet_explorer_terms_map() as $slug => $lbl) {
        echo '<option value="' . esc_attr($slug) . '"' . selected($sel, $slug, false) . '>' . esc_html($lbl) . '</option>';
    }
    echo '</select>';
});

add_filter('manage_aamet_doc_posts_columns', function ($cols) {
    $new = [];
    if (isset($cols['cb'])) $new['cb'] = $cols['cb'];
    $new['title']        = $cols['title'] ?? __('Title', 'aamet-blocks');
    $new['aamet_dtype']  = __('Type', 'aamet-blocks');
    $new['aamet_folder'] = __('Folder', 'aamet-blocks');
    $new['aamet_order']  = __('Order', 'aamet-blocks');
    $new['aamet_langs']  = __('Languages', 'aamet-blocks');
    return $new;
});

add_action('manage_aamet_doc_posts_custom_column', function ($col, $post_id) {
    if ($col === 'aamet_dtype') {
        $tp = get_post_meta($post_id, '_aamet_doc_type', true) ?: 'doc';
        echo '<span style="background:#eef2f7;padding:2px 7px;border-radius:4px;font-size:11px;font-weight:600">' . esc_html($tp) . '</span>';
    } elseif ($col === 'aamet_folder') {
        $fid = (int) wp_get_post_parent_id($post_id);
        if ($fid > 0) {
            $terms = get_the_terms($fid, 'aamet_explorer');
            $t_lbl = ($terms && !is_wp_error($terms)) ? ' (' . $terms[0]->slug . ')' : '';
            echo '<a href="' . esc_url(get_edit_post_link($fid)) . '">' . esc_html(get_the_title($fid)) . '</a><small style="color:#64748b">' . esc_html($t_lbl) . '</small>';
        } else {
            echo '<span style="color:#b91c1c">' . esc_html__('Unassigned', 'aamet-blocks') . '</span>';
        }
    } elseif ($col === 'aamet_order') {
        echo (int) get_post_field('menu_order', $post_id);
    } elseif ($col === 'aamet_langs') {
        $b = function ($l, $ok) {
            $bg = $ok ? '#dcfce7;color:#166534' : '#f1f5f9;color:#64748b';
            return '<span style="display:inline-block;padding:1px 6px;border-radius:4px;font-size:11px;font-weight:600;margin-right:3px;background:' . $bg . '">' . esc_html($l) . '</span>';
        };
        echo $b('EN', trim((string) get_the_title($post_id)) !== '')
           . $b('TA', trim((string) get_post_meta($post_id, '_aamet_name_ta', true)) !== '')
           . $b('HI', trim((string) get_post_meta($post_id, '_aamet_name_hi', true)) !== '');
    }
}, 10, 2);

/**
 * 3. Meta Boxes for aamet_folder & aamet_doc.
 */
add_action('add_meta_boxes', function () {
    add_meta_box('aamet_folder_meta', __('Folder Details (Featured Image = Folder Cover)', 'aamet-blocks'), 'aamet_render_folder_metabox', 'aamet_folder', 'normal', 'high');
    add_meta_box('aamet_folder_docs', __('Documents & Subfolders Inside', 'aamet-blocks'), 'aamet_render_folder_docs_metabox', 'aamet_folder', 'normal', 'default');
    add_meta_box('aamet_doc_meta', __('Document / Media Details', 'aamet-blocks'), 'aamet_render_doc_metabox', 'aamet_doc', 'normal', 'high');
});

function aamet_render_folder_metabox($post) {
    wp_nonce_field('aamet_save_folder_meta', 'aamet_folder_nonce');
    $m = function ($k, $d = '') use ($post) {
        $v = get_post_meta($post->ID, $k, true);
        return $v !== '' ? $v : $d;
    };
    echo '<p><strong>' . esc_html__('Deep-Link Key (Slug):', 'aamet-blocks') . '</strong> <code>' . esc_html($post->post_name ?: '(generated on publish)') . '</code></p>';
    echo '<p><strong>' . esc_html__('Localized Folder Titles (EN Title above)', 'aamet-blocks') . '</strong></p>';
    aamet_meta_tri(
        ['ta' => $m('_aamet_name_ta'), 'hi' => $m('_aamet_name_hi')],
        ['ta' => 'aamet_name_ta', 'hi' => 'aamet_name_hi']
    );
    $is_demo = $m('_aamet_demo') === '1';
    echo '<p style="margin-top:12px"><label><input type="checkbox" name="aamet_demo" value="1"' . checked($is_demo, true, false) . '> <strong>' . esc_html__('Show Demo chip ("Demo folder — contents from the Trust [TBC]")', 'aamet-blocks') . '</strong></label></p>';
    echo '<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:12px">';
    echo '<div><label><strong>SVG Bg 1</strong></label><input type="text" name="aamet_h1" value="' . esc_attr($m('_aamet_h1', '#14265C')) . '" style="width:100%"></div>';
    echo '<div><label><strong>SVG Bg 2</strong></label><input type="text" name="aamet_h2" value="' . esc_attr($m('_aamet_h2', '#1E4FA3')) . '" style="width:100%"></div>';
    echo '<div><label><strong>Glyph</strong></label><input type="text" name="aamet_glyph" value="' . esc_attr($m('_aamet_glyph', 'folder')) . '" style="width:100%"></div>';
    echo '<div><label><strong>Seed</strong></label><input type="number" name="aamet_seed" value="' . esc_attr($m('_aamet_seed', '300')) . '" style="width:100%"></div>';
    echo '</div>';
}

function aamet_render_folder_docs_metabox($post) {
    if ($post->post_status === 'auto-draft') {
        echo '<p>' . esc_html__('Publish or save this folder first to add documents directly inside it.', 'aamet-blocks') . '</p>';
        return;
    }
    $add_url = admin_url('post-new.php?post_type=aamet_doc&aamet_parent=' . (int) $post->ID);
    echo '<p><a class="button button-primary" href="' . esc_url($add_url) . '">' . esc_html__('+ Add document here', 'aamet-blocks') . '</a></p>';

    $docs = get_posts([
        'post_type'      => 'aamet_doc',
        'post_parent'    => (int) $post->ID,
        'post_status'    => ['publish', 'draft'],
        'posts_per_page' => -1,
        'orderby'        => ['menu_order' => 'ASC', 'ID' => 'ASC'],
    ]);
    if (empty($docs)) {
        echo '<p style="color:#64748b">' . esc_html__('No documents assigned to this folder yet.', 'aamet-blocks') . '</p>';
    } else {
        echo '<ul style="margin:8px 0;padding-left:18px">';
        foreach ($docs as $d) {
            $tp = get_post_meta($d->ID, '_aamet_doc_type', true) ?: 'doc';
            echo '<li><a href="' . esc_url(get_edit_post_link($d->ID)) . '">' . esc_html($d->post_title) . '</a> <small style="color:#64748b">[' . esc_html($tp) . ' · #' . (int) $d->menu_order . ']</small></li>';
        }
        echo '</ul>';
    }
}

function aamet_render_doc_metabox($post) {
    wp_nonce_field('aamet_save_doc_meta', 'aamet_doc_nonce');
    $m = function ($k, $d = '') use ($post) {
        $v = get_post_meta($post->ID, $k, true);
        return $v !== '' ? $v : $d;
    };
    $parent_id = (int) $post->post_parent;
    if ($parent_id === 0 && !empty($_GET['aamet_parent'])) {
        $parent_id = absint($_GET['aamet_parent']);
    }
    $folders = get_posts([
        'post_type'      => 'aamet_folder',
        'post_status'    => ['publish', 'draft'],
        'posts_per_page' => -1,
        'orderby'        => ['menu_order' => 'ASC', 'title' => 'ASC'],
    ]);
    echo '<p><label><strong>' . esc_html__('Parent Folder:', 'aamet-blocks') . '</strong></label><br>';
    echo '<select name="aamet_doc_parent" style="width:100%;max-width:480px"><option value="0">' . esc_html__('— Select Folder —', 'aamet-blocks') . '</option>';
    foreach ($folders as $f) {
        $terms = get_the_terms($f->ID, 'aamet_explorer');
        $t_lbl = ($terms && !is_wp_error($terms)) ? ' [' . $terms[0]->slug . ']' : '';
        echo '<option value="' . (int) $f->ID . '"' . selected($parent_id, (int) $f->ID, false) . '>' . esc_html($f->post_title . $t_lbl) . '</option>';
    }
    echo '</select></p>';

    echo '<p style="margin-top:12px"><strong>' . esc_html__('Localized Document Titles (EN Title above)', 'aamet-blocks') . '</strong></p>';
    aamet_meta_tri(
        ['ta' => $m('_aamet_name_ta'), 'hi' => $m('_aamet_name_hi')],
        ['ta' => 'aamet_name_ta', 'hi' => 'aamet_name_hi']
    );

    $dtype = $m('_aamet_doc_type', 'doc');
    $pages = $m('_aamet_doc_pages', '1');
    $furl  = $m('_aamet_doc_file_url', '');
    $is_demo = $m('_aamet_demo') === '1';

    echo '<div style="display:grid;grid-template-columns:1fr 1fr 2fr;gap:12px;margin-top:12px">';
    echo '<div><label><strong>Type</strong></label><select name="aamet_doc_type" style="width:100%">';
    foreach (['doc' => 'Document', 'audio' => 'Audio', 'video' => 'Video', 'notes' => 'Notes'] as $tk => $tl) {
        echo '<option value="' . esc_attr($tk) . '"' . selected($dtype, $tk, false) . '>' . esc_html($tl) . '</option>';
    }
    echo '</select></div>';
    echo '<div><label><strong>Pages</strong></label><input type="number" min="1" name="aamet_doc_pages" value="' . esc_attr($pages) . '" style="width:100%"></div>';
    echo '<div><label><strong>File URL / Media Attachment</strong></label><input type="url" name="aamet_doc_file_url" value="' . esc_attr($furl) . '" placeholder="https://..." style="width:100%"></div>';
    echo '</div>';
    echo '<p style="margin-top:10px"><label><input type="checkbox" name="aamet_demo" value="1"' . checked($is_demo, true, false) . '> <strong>' . esc_html__('Demo document [TBC]', 'aamet-blocks') . '</strong></label></p>';
}

function aamet_save_explorer_cpt_meta($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    $pt = get_post_type($post_id);
    if ($pt === 'aamet_folder' && isset($_POST['aamet_folder_nonce']) && wp_verify_nonce(wp_unslash($_POST['aamet_folder_nonce']), 'aamet_save_folder_meta')) {
        foreach (['name_ta', 'name_hi', 'h1', 'h2', 'glyph'] as $f) {
            if (isset($_POST['aamet_' . $f])) {
                update_post_meta($post_id, '_aamet_' . $f, sanitize_text_field(wp_unslash($_POST['aamet_' . $f])));
            }
        }
        if (isset($_POST['aamet_seed'])) {
            update_post_meta($post_id, '_aamet_seed', absint($_POST['aamet_seed']));
        }
        update_post_meta($post_id, '_aamet_demo', !empty($_POST['aamet_demo']) ? '1' : '0');
    } elseif ($pt === 'aamet_doc' && isset($_POST['aamet_doc_nonce']) && wp_verify_nonce(wp_unslash($_POST['aamet_doc_nonce']), 'aamet_save_doc_meta')) {
        foreach (['name_ta', 'name_hi', 'doc_type'] as $f) {
            if (isset($_POST['aamet_' . $f])) {
                update_post_meta($post_id, '_aamet_' . $f, sanitize_text_field(wp_unslash($_POST['aamet_' . $f])));
            }
        }
        if (isset($_POST['aamet_doc_pages'])) {
            update_post_meta($post_id, '_aamet_doc_pages', max(1, absint($_POST['aamet_doc_pages'])));
        }
        if (isset($_POST['aamet_doc_file_url'])) {
            update_post_meta($post_id, '_aamet_doc_file_url', esc_url_raw(wp_unslash($_POST['aamet_doc_file_url'])));
        }
        update_post_meta($post_id, '_aamet_demo', !empty($_POST['aamet_demo']) ? '1' : '0');
        if (isset($_POST['aamet_doc_parent'])) {
            $np = absint($_POST['aamet_doc_parent']);
            if ((int) wp_get_post_parent_id($post_id) !== $np) {
                remove_action('save_post', 'aamet_save_explorer_cpt_meta');
                wp_update_post(['ID' => $post_id, 'post_parent' => $np]);
                add_action('save_post', 'aamet_save_explorer_cpt_meta');
            }
        }
    }
}
add_action('save_post', 'aamet_save_explorer_cpt_meta');

/**
 * 4. One-Time Guarded Reference Seeder (11 terms, 70 folders, 243 docs/media).
 */
function aamet_p19_maybe_seed($force = false) {
    if (!$force && get_option('aamet_p19_seeded_v1') === '1') {
        return;
    }

    // Ensure all 11 explorer terms exist
    $term_ids = [];
    foreach (aamet_explorer_terms_map() as $slug => $lbl) {
        $existing = term_exists($slug, 'aamet_explorer');
        if (!$existing) {
            $res = wp_insert_term($lbl, 'aamet_explorer', ['slug' => $slug]);
            if (!is_wp_error($res)) {
                $term_ids[$slug] = (int) $res['term_id'];
            }
        } else {
            $term_ids[$slug] = (int) (is_array($existing) ? $existing['term_id'] : $existing);
        }
    }

    $counts = wp_count_posts('aamet_folder');
    if (($counts->publish ?? 0) + ($counts->draft ?? 0) === 0) {
        $seed_file = get_template_directory() . '/inc/explorer-seed-trees.json';
        if (file_exists($seed_file)) {
            $all_trees = json_decode((string) file_get_contents($seed_file), true);
            if (is_array($all_trees)) {
                $insert_nodes = static function ($nodes, $term_slug, $parent_id) use (&$insert_nodes, $term_ids) {
                    foreach ($nodes as $idx => $n) {
                        $ntype = $n['type'] ?? 'folder';
                        if ($ntype === 'folder') {
                            $fid = wp_insert_post([
                                'post_type'   => 'aamet_folder',
                                'post_status' => 'publish',
                                'post_title'  => $n['title_en'] ?? $n['id'],
                                'post_name'   => $n['id'],
                                'post_parent' => (int) $parent_id,
                                'menu_order'  => (int) $idx,
                            ]);
                            if ($fid && !is_wp_error($fid)) {
                                if (!empty($term_ids[$term_slug])) {
                                    wp_set_object_terms($fid, [$term_ids[$term_slug]], 'aamet_explorer', false);
                                }
                                update_post_meta($fid, '_aamet_node_key', $n['id']);
                                if (!empty($n['title_ta'])) update_post_meta($fid, '_aamet_name_ta', $n['title_ta']);
                                if (!empty($n['title_hi'])) update_post_meta($fid, '_aamet_name_hi', $n['title_hi']);
                                update_post_meta($fid, '_aamet_demo', !empty($n['demo']) ? '1' : '0');
                                if (!empty($n['h1'])) update_post_meta($fid, '_aamet_h1', $n['h1']);
                                if (!empty($n['h2'])) update_post_meta($fid, '_aamet_h2', $n['h2']);
                                if (!empty($n['glyph'])) update_post_meta($fid, '_aamet_glyph', $n['glyph']);
                                if (isset($n['seed'])) update_post_meta($fid, '_aamet_seed', (int) $n['seed']);
                                if (!empty($n['children']) && is_array($n['children'])) {
                                    $insert_nodes($n['children'], $term_slug, $fid);
                                }
                            }
                        } else {
                            $did = wp_insert_post([
                                'post_type'   => 'aamet_doc',
                                'post_status' => 'publish',
                                'post_title'  => $n['title_en'] ?? $n['id'],
                                'post_name'   => $n['id'],
                                'post_parent' => (int) $parent_id,
                                'menu_order'  => (int) $idx,
                            ]);
                            if ($did && !is_wp_error($did)) {
                                update_post_meta($did, '_aamet_node_key', $n['id']);
                                update_post_meta($did, '_aamet_doc_type', $ntype);
                                if (!empty($n['title_ta'])) update_post_meta($did, '_aamet_name_ta', $n['title_ta']);
                                if (!empty($n['title_hi'])) update_post_meta($did, '_aamet_name_hi', $n['title_hi']);
                                if (isset($n['pages'])) update_post_meta($did, '_aamet_doc_pages', max(1, (int) $n['pages']));
                                update_post_meta($did, '_aamet_demo', !empty($n['demo']) ? '1' : '0');
                            }
                        }
                    }
                };
                foreach ($all_trees as $panel_key => $nodes) {
                    $term_slug = aamet_resolve_explorer_term($panel_key);
                    $insert_nodes($nodes, $term_slug, 0);
                }
            }
        }
    }

    update_option('aamet_p19_seeded_v1', '1', false);
}
add_action('admin_init', function () {
    if (is_admin() && current_user_can('manage_options')) {
        aamet_p19_maybe_seed(false);
    }
});

/**
 * 5. Build Explorer JSON Tree from aamet_folder + aamet_doc CPTs for a given term.
 */
function aamet_build_explorer_tree($term_slug) {
    $resolved = aamet_resolve_explorer_term($term_slug);
    $folders  = get_posts([
        'post_type'      => 'aamet_folder',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => ['menu_order' => 'ASC', 'ID' => 'ASC'],
        'tax_query'      => [[
            'taxonomy' => 'aamet_explorer',
            'field'    => 'slug',
            'terms'    => $resolved,
        ]],
    ]);
    if (empty($folders)) {
        return [];
    }

    $folder_ids = wp_list_pluck($folders, 'ID');
    $docs       = get_posts([
        'post_type'       => 'aamet_doc',
        'post_status'     => 'publish',
        'posts_per_page'  => -1,
        'post_parent__in' => $folder_ids,
        'orderby'         => ['menu_order' => 'ASC', 'ID' => 'ASC'],
    ]);

    $docs_by_parent = [];
    foreach ($docs as $d) {
        $pid = (int) $d->post_parent;
        $key = get_post_meta($d->ID, '_aamet_node_key', true) ?: $d->post_name;
        $tp  = get_post_meta($d->ID, '_aamet_doc_type', true) ?: 'doc';
        $docs_by_parent[$pid][] = [
            'id'       => $key,
            'type'     => $tp === 'notes' ? 'doc' : $tp,
            'title'    => $d->post_title,
            'title_en' => $d->post_title,
            'title_ta' => (string) get_post_meta($d->ID, '_aamet_name_ta', true),
            'title_hi' => (string) get_post_meta($d->ID, '_aamet_name_hi', true),
            'pages'    => (int) (get_post_meta($d->ID, '_aamet_doc_pages', true) ?: 1),
            'fileUrl'  => (string) get_post_meta($d->ID, '_aamet_doc_file_url', true),
            'demo'     => get_post_meta($d->ID, '_aamet_demo', true) === '1',
        ];
    }

    $folders_by_parent = [];
    foreach ($folders as $f) {
        $folders_by_parent[(int) $f->post_parent][] = $f;
    }

    $build_level = static function ($parent_id) use (&$build_level, &$folders_by_parent, &$docs_by_parent) {
        $out = [];
        foreach (($folders_by_parent[$parent_id] ?? []) as $f) {
            $fid      = (int) $f->ID;
            $key      = get_post_meta($fid, '_aamet_node_key', true) ?: $f->post_name;
            $cover    = get_the_post_thumbnail_url($fid, 'large') ?: '';
            $children = array_merge($build_level($fid), $docs_by_parent[$fid] ?? []);
            $node     = [
                'id'       => $key,
                'type'     => 'folder',
                'title'    => $f->post_title,
                'title_en' => $f->post_title,
                'title_ta' => (string) get_post_meta($fid, '_aamet_name_ta', true),
                'title_hi' => (string) get_post_meta($fid, '_aamet_name_hi', true),
                'demo'     => get_post_meta($fid, '_aamet_demo', true) === '1',
                'h1'       => (string) (get_post_meta($fid, '_aamet_h1', true) ?: '#14265C'),
                'h2'       => (string) (get_post_meta($fid, '_aamet_h2', true) ?: '#1E4FA3'),
                'glyph'    => (string) (get_post_meta($fid, '_aamet_glyph', true) ?: 'folder'),
                'seed'     => (int) (get_post_meta($fid, '_aamet_seed', true) ?: 300),
                'children' => $children,
            ];
            if ($cover !== '') {
                $node['cover'] = $cover;
            }
            $out[] = $node;
        }
        return $out;
    };

    return $build_level(0);
}
