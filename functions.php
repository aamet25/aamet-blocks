<?php
/**
 * AAMET Blocks Theme functions and definitions.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/inc/content-manager.php';
require_once __DIR__ . '/inc/admin-content.php';
require_once __DIR__ . '/inc/cpts-lists.php';
require_once __DIR__ . '/inc/cpts-controller.php';
require_once __DIR__ . '/inc/cpts-holders.php';
require_once __DIR__ . '/inc/cpts-explorer.php';
require_once __DIR__ . '/inc/seeder.php';
require_once __DIR__ . '/inc/phase2-seed.php';
require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/forms.php';
require_once __DIR__ . '/inc/admin-media-folders.php';
require_once __DIR__ . '/inc/donate-method-pages.php';
require_once __DIR__ . '/inc/donations.php';
require_once __DIR__ . '/inc/food-pledges.php';
require_once __DIR__ . '/inc/donate-native-builder.php';
require_once __DIR__ . '/inc/mail.php';
require_once __DIR__ . '/inc/hindi-fix.php';

/**
 * Theme setup.
 */
function aamet_blocks_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('wp-block-styles');
    add_theme_support('editor-styles');
    add_editor_style('style.css');
    add_theme_support('html5', [
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script',
    ]);

    register_nav_menus([
        'primary' => __('Primary Navigation', 'aamet-blocks'),
    ]);
}
add_action('after_setup_theme', 'aamet_blocks_setup');

/**
 * Add language & front-page body classes (for Hindi masthead visibility and hero overlay masthead).
 */
function aamet_blocks_body_classes($classes) {
    $lang = aamet_current_lang();
    $classes[] = 'lang-' . $lang;

    if (is_singular()) {
        $post = get_queried_object();
        if ($post instanceof WP_Post && has_block('aamet/hero', $post)) {
            $blocks = parse_blocks($post->post_content);
            foreach ($blocks as $b) {
                if (($b['blockName'] ?? '') === 'aamet/hero' && ($b['attrs']['masthead'] ?? 'overlay') === 'overlay') {
                    $classes[] = 'is-home';
                    break;
                }
            }
        }
    }

    return $classes;
}
add_filter('body_class', 'aamet_blocks_body_classes');

/**
 * Sync <html lang="..." data-lang="..."> with Polylang current language.
 */
function aamet_blocks_language_attributes($output) {
    $lang = aamet_current_lang();
    if (strpos($output, 'data-lang=') === false) {
        $output .= ' data-lang="' . esc_attr($lang) . '"';
    }
    return $output;
}
add_filter('language_attributes', 'aamet_blocks_language_attributes');

/**
 * Enqueue Google Fonts, theme stylesheet, and theme view script.
 */
function aamet_blocks_enqueue_assets() {
    $theme_dir = get_template_directory();
    $theme_uri = get_template_directory_uri();

    $content      = aamet_get_content();
    $title_styles = (isset($content['title_styles']) && is_array($content['title_styles'])) ? $content['title_styles'] : [];

    // Dynamic Google Fonts builder: base families + all selected families, all picker weights (400-900 where supported).
    $weight_map = [
        'Source Serif 4'        => '400;500;600;700;800;900',
        'Playfair Display'      => '400;500;600;700;800;900',
        'Cinzel'                => '400;500;600;700;800;900',
        'Merriweather'          => '400;500;600;700;800;900',
        'Lora'                  => '400;500;600;700',
        'EB Garamond'           => '400;500;600;700;800',
        'Inter'                 => '400;500;600;700;800;900',
        'Noto Sans'             => '400;500;600;700;800;900',
        'Noto Serif Tamil'      => '400;500;600;700;800;900',
        'Noto Sans Tamil'       => '400;500;600;700;800;900',
        'Catamaran'             => '400;500;600;700;800;900',
        'Hind Madurai'          => '400;500;600;700',
        'Arima Madurai'         => '400;500;700;800;900',
        'Noto Serif Devanagari' => '400;500;600;700;800;900',
        'Noto Sans Devanagari'  => '400;500;600;700;800;900',
        'Tiro Devanagari Hindi' => '400',
        'Hind'                  => '400;500;600;700',
        'Mukta'                 => '400;500;600;700;800',
    ];
    $deva_set = [
        'Noto Serif Devanagari' => true,
        'Noto Sans Devanagari'  => true,
        'Tiro Devanagari Hindi' => true,
        'Hind'                  => true,
        'Mukta'                 => true,
    ];
    $main_families = [
        'Source Serif 4'   => true,
        'Inter'            => true,
        'Cinzel'           => true,
        'Noto Sans Tamil'  => true,
        'Noto Serif Tamil' => true,
    ];
    $deva_families = [
        'Noto Sans Devanagari'  => true,
        'Noto Serif Devanagari' => true,
    ];
    foreach (['home', 'inner', 'site'] as $grp) {
        if (empty($title_styles[$grp]) || !is_array($title_styles[$grp])) {
            continue;
        }
        foreach ($title_styles[$grp] as $ev) {
            if (!is_array($ev) || empty($ev['f']) || $ev['f'] === 'System UI') {
                continue;
            }
            $fam = (string) $ev['f'];
            if (!isset($weight_map[$fam])) {
                continue;
            }
            if (isset($deva_set[$fam]) && $grp !== 'site') {
                $deva_families[$fam] = true;
            } else {
                $main_families[$fam] = true;
            }
        }
    }
    $build_gf_url = static function (array $fams) use ($weight_map) {
        $parts = [];
        foreach (array_keys($fams) as $fam) {
            $w = $weight_map[$fam] ?? '400;500;600;700;800;900';
            $parts[] = 'family=' . rawurlencode($fam) . ':wght@' . $w;
        }
        return 'https://fonts.googleapis.com/css2?' . implode('&', $parts) . '&display=swap';
    };

    wp_enqueue_style(
        'aamet-fonts',
        $build_gf_url($main_families),
        [],
        null
    );

    if (aamet_current_lang() === 'hi' || is_front_page()) {
        wp_enqueue_style(
            'aamet-font-deva',
            $build_gf_url($deva_families),
            [],
            null
        );
    }

    $style_path = $theme_dir . '/style.css';
    wp_enqueue_style(
        'aamet-blocks-style',
        get_stylesheet_uri(),
        [],
        file_exists($style_path) ? filemtime($style_path) : '1.0.0'
    );

    $dyn_css = '';
    if (!empty($content['type_sizes']) && is_array($content['type_sizes'])) {
        $ts = $content['type_sizes'];
        $m_ta = isset($ts['mast_ta']) ? ((float) $ts['mast_ta'] / 100.0) : 1.0;
        $m_en = isset($ts['mast_en']) ? ((float) $ts['mast_en'] / 100.0) : 1.0;
        $m_hi = isset($ts['mast_hi']) ? ((float) $ts['mast_hi'] / 100.0) : 1.0;
        $m_rg = isset($ts['reg'])     ? ((float) $ts['reg']     / 100.0) : 1.0;
        $dyn_css .= sprintf(
            ":root{--sz-mast-ta:%.2F;--sz-mast-en:%.2F;--sz-mast-hi:%.2F;--sz-reg:%.2F}\n",
            $m_ta,
            $m_en,
            $m_hi,
            $m_rg
        );
    }
    if (!empty($content['page_controls']) && is_array($content['page_controls'])) {
        foreach ($content['page_controls'] as $pid => $cfg) {
            if (!is_array($cfg)) {
                continue;
            }
            $h = isset($cfg['h']) ? ((float) $cfg['h'] / 100.0) : 1.0;
            $b = isset($cfg['b']) ? ((float) $cfg['b'] / 100.0) : 1.0;
            $s = isset($cfg['s']) ? ((float) $cfg['s'] / 100.0) : 1.0;
            if (abs($h - 1.0) > 0.001 || abs($b - 1.0) > 0.001 || abs($s - 1.0) > 0.001) {
                $dyn_css .= sprintf(
                    "#main.pg-%s{--pg-h:%.2F;--pg-b:%.2F;--pg-s:%.2F}\n",
                    preg_replace('/[^a-z0-9_-]/', '', (string) $pid),
                    $h,
                    $b,
                    $s
                );
            }
        }
    }
    if (!empty($title_styles)) {
        $shadow_css = static function ($s) {
            $s = max(0, min(100, (int) $s));
            if ($s === 0) {
                return 'none';
            }
            $alpha = min(0.95, 0.45 * $s / 100);
            return sprintf('2px 3px 4px rgba(0,0,0,%.2F)', $alpha);
        };
        $font_stack = static function ($fam, $grp, $ek) {
            if ($fam === 'System UI') {
                return 'system-ui,-apple-system,sans-serif';
            }
            $q = '"' . str_replace(['"', '\\'], '', $fam) . '"';
            $script = function_exists('aamet_title_style_script') ? aamet_title_style_script($grp, $ek) : 'latin';
            if ($script === 'tamil') {
                return $q . ',"Noto Sans Tamil","Inter",sans-serif';
            }
            if ($script === 'deva') {
                return $q . ',"Noto Sans Devanagari","Inter",sans-serif';
            }
            if ($script === 'body' || $fam === 'Inter') {
                return $q . ',system-ui,sans-serif';
            }
            return $q . ',Georgia,serif';
        };
        $ts_vars = [];
        foreach (['home', 'inner', 'site'] as $grp) {
            if (empty($title_styles[$grp]) || !is_array($title_styles[$grp])) {
                continue;
            }
            foreach ($title_styles[$grp] as $ek => $ev) {
                if (!is_array($ev)) continue;
                $k_safe = preg_replace('/[^a-z0-9_]/', '', (string) $ek);
                if (!empty($ev['c'])) {
                    $ts_vars[] = sprintf('--tf-%s-%s-c:%s', $grp, $k_safe, esc_attr($ev['c']));
                }
                if (isset($ev['sh'])) {
                    $ts_vars[] = sprintf('--tf-%s-%s-sh:%s', $grp, $k_safe, $shadow_css($ev['sh']));
                }
                if (isset($ev['w'])) {
                    $ts_vars[] = sprintf('--tf-%s-%s-w:%d', $grp, $k_safe, (int) $ev['w']);
                }
                if (!empty($ev['f'])) {
                    $ts_vars[] = sprintf('--tf-%s-%s-f:%s', $grp, $k_safe, $font_stack((string) $ev['f'], $grp, $k_safe));
                }
            }
        }
        if (!empty($ts_vars)) {
            $dyn_css .= ':root{' . implode(';', $ts_vars) . "}\n";
        }
    }
    if ($dyn_css !== '') {
        wp_add_inline_style('aamet-blocks-style', $dyn_css);
    }

    $view_path = $theme_dir . '/assets/js/theme-view.js';
    wp_enqueue_script(
        'aamet-theme-view',
        $theme_uri . '/assets/js/theme-view.js',
        [],
        file_exists($view_path) ? filemtime($view_path) : '1.0.0',
        ['in_footer' => true, 'strategy' => 'defer']
    );

    $ts = time();
    wp_localize_script('aamet-theme-view', 'AAMET_CFG', [
        'assets'       => $theme_uri . '/assets/',
        'home'         => home_url('/'),
        'lang'         => aamet_current_lang(),
        'adminPostUrl' => admin_url('admin-post.php'),
        'enqNonce'     => wp_create_nonce('aamet_enquiry_nonce'),
        'fbNonce'      => wp_create_nonce('aamet_feedback_nonce'),
        'formTs'       => $ts,
        'formSig'      => wp_hash('aamet_form_' . $ts),
        'socials'      => aamet_get_social_links(),
        'searchIndex'  => [
            ['title' => 'About Us', 'cat' => 'Page', 'url' => home_url('/about/')],
            ['title' => 'Activities', 'cat' => 'Page', 'url' => home_url('/activities/')],
            ['title' => 'Academics & Programmes', 'cat' => 'Page', 'url' => home_url('/academics/')],
            ['title' => 'Inclusion & Rehabilitation', 'cat' => 'Page', 'url' => home_url('/inclusion/')],
            ['title' => 'Heritage & Archives', 'cat' => 'Page', 'url' => home_url('/heritage/')],
            ['title' => 'Facilities', 'cat' => 'Page', 'url' => home_url('/facilities/')],
            ['title' => 'Gallery', 'cat' => 'Page', 'url' => home_url('/gallery/')],
            ['title' => 'Notifications', 'cat' => 'Page', 'url' => home_url('/notifications/')],
            ['title' => 'Contact Us', 'cat' => 'Page', 'url' => home_url('/contact/')],
            ['title' => 'Donate (12A / 80G / CSR-1)', 'cat' => 'Page', 'url' => home_url('/donate/')],
        ],
    ]);
    wp_localize_script('aamet-theme-view', 'AAMET_CONTENT', $content);
    wp_localize_script('aamet-theme-view', 'AAMET_LISTS', aamet_get_lists_data());
}
add_action('wp_enqueue_scripts', 'aamet_blocks_enqueue_assets');

/**
 * Enqueue block editor script for custom block placeholders.
 */
function aamet_blocks_editor_assets() {
    $theme_dir = get_template_directory();
    $theme_uri = get_template_directory_uri();
    $ed_path   = $theme_dir . '/assets/js/block-editor.js';
    if (file_exists($ed_path)) {
        if (function_exists('wp_enqueue_media')) {
            wp_enqueue_media();
        }
        $deps = ['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components'];
        if (wp_script_is('wp-server-side-render', 'registered')) {
            $deps[] = 'wp-server-side-render';
        }
        wp_enqueue_script(
            'aamet-block-editor',
            $theme_uri . '/assets/js/block-editor.js',
            $deps,
            filemtime($ed_path),
            true
        );
        $cnt = static function ($pt) {
            $c = wp_count_posts($pt);
            return isset($c->publish) ? (int) $c->publish : 0;
        };
        $album_posts = get_posts([
            'post_type'      => 'aamet_album',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'meta_key'       => '_aamet_album_date',
            'orderby'        => ['meta_value' => 'DESC', 'ID' => 'DESC'],
            'no_found_rows'  => true,
        ]);
        $gallery_albums = [];
        foreach ($album_posts as $ap) {
            $p_raw = (string) get_post_meta($ap->ID, '_aamet_photo_ids', true);
            $p_cnt = count(array_filter(array_map('absint', explode(',', $p_raw))));
            if ($p_cnt === 0 && has_post_thumbnail($ap->ID)) {
                $p_cnt = 1;
            }
            $gallery_albums[] = [
                'id'         => (int) $ap->ID,
                'title_en'   => $ap->post_title,
                'title_ta'   => (string) get_post_meta($ap->ID, '_aamet_title_ta', true),
                'title_hi'   => (string) get_post_meta($ap->ID, '_aamet_title_hi', true),
                'date'       => (string) (get_post_meta($ap->ID, '_aamet_album_date', true) ?: substr((string) $ap->post_date, 0, 10)),
                'photoCount' => $p_cnt,
            ];
        }
        wp_localize_script('aamet-block-editor', 'AAMET_EDITOR_INFO', [
            'galleryAlbums' => $gallery_albums,
            'counts'        => [
                'slides'       => $cnt('aamet_slide'),
                'gurus'        => $cnt('aamet_guru'),
                'faculty'      => $cnt('aamet_faculty'),
                'notices'      => $cnt('aamet_notice'),
                'activities'   => $cnt('aamet_activity'),
                'albums'       => $cnt('aamet_album'),
                'folders'      => $cnt('aamet_folder'),
                'docs'         => $cnt('aamet_doc'),
                'donatePhotos' => $cnt('aamet_donate_photo'),
                'facilities'   => $cnt('aamet_facility'),
            ],
            'urls' => [
                'slides'           => admin_url('edit.php?post_type=aamet_slide'),
                'gurus'            => admin_url('edit.php?post_type=aamet_guru'),
                'faculty'          => admin_url('edit.php?post_type=aamet_faculty'),
                'notices'          => admin_url('edit.php?post_type=aamet_notice'),
                'activities'       => admin_url('edit.php?post_type=aamet_activity'),
                'albums'           => admin_url('edit.php?post_type=aamet_album'),
                'folders'          => admin_url('edit.php?post_type=aamet_folder'),
                'docs'             => admin_url('edit.php?post_type=aamet_doc'),
                'donatePhotos'     => admin_url('edit.php?post_type=aamet_donate_photo'),
                'order'            => admin_url('admin.php?page=aamet-order'),
                'settingsIdentity' => admin_url('admin.php?page=aamet-content&tab=identity'),
                'settingsDonation' => admin_url('admin.php?page=aamet-content&tab=donation'),
                'settingsContact'  => admin_url('admin.php?page=aamet-content&tab=contact'),
                'settingsControls' => admin_url('admin.php?page=aamet-content&tab=page_controls'),
                'media'            => admin_url('upload.php'),
            ],
        ]);
    }
}
add_action('enqueue_block_editor_assets', 'aamet_blocks_editor_assets');

/**
 * Register "AAMET Blocks" block category.
 */
function aamet_blocks_category($categories) {
    array_unshift($categories, [
        'slug'  => 'aamet',
        'title' => __('AAMET Trust Blocks', 'aamet-blocks'),
    ]);
    return $categories;
}
add_filter('block_categories_all', 'aamet_blocks_category');

/**
 * Register all custom blocks in blocks/<slug>/block.json.
 */
function aamet_blocks_register_all() {
    $blocks_dir = get_template_directory() . '/blocks';
    if (!is_dir($blocks_dir)) {
        return;
    }
    $dirs = glob($blocks_dir . '/*/block.json');
    if (!$dirs) {
        return;
    }
    foreach ($dirs as $block_json) {
        register_block_type(dirname($block_json));
    }
}
add_action('init', 'aamet_blocks_register_all');

/**
 * Register core block styles matching AAMET reference components.
 */
function aamet_blocks_register_styles() {
    register_block_style('core/group', ['name' => 'course-grid', 'label' => __('Course Grid (4-col)', 'aamet-blocks')]);
    register_block_style('core/columns', ['name' => 'course-grid', 'label' => __('Course Grid (4-col)', 'aamet-blocks')]);
    register_block_style('core/group', ['name' => 'course-card', 'label' => __('Course Card', 'aamet-blocks')]);
    register_block_style('core/column', ['name' => 'course-card', 'label' => __('Course Card', 'aamet-blocks')]);
    register_block_style('core/group', ['name' => 'icon-tile', 'label' => __('Icon Tile', 'aamet-blocks')]);
    register_block_style('core/group', ['name' => 'vision-tile', 'label' => __('Vision Tile', 'aamet-blocks')]);
    register_block_style('core/group', ['name' => 'people-card', 'label' => __('People Card', 'aamet-blocks')]);
    register_block_style('core/group', ['name' => 'section-head', 'label' => __('Section Head', 'aamet-blocks')]);
    register_block_style('core/heading', ['name' => 'section-head', 'label' => __('Section Heading (Underline)', 'aamet-blocks')]);
    register_block_style('core/heading', ['name' => 'kicker', 'label' => __('Kicker', 'aamet-blocks')]);
    register_block_style('core/paragraph', ['name' => 'kicker', 'label' => __('Kicker', 'aamet-blocks')]);
    register_block_style('core/group', ['name' => 'notice-col', 'label' => __('Notice Column', 'aamet-blocks')]);
    register_block_style('core/column', ['name' => 'notice-col', 'label' => __('Notice Column', 'aamet-blocks')]);
    register_block_style('core/group', ['name' => 'band-gradient', 'label' => __('Maroon Admissions Band', 'aamet-blocks')]);
    register_block_style('core/group', ['name' => 'stats-band', 'label' => __('Dark Stats Band', 'aamet-blocks')]);
    register_block_style('core/columns', ['name' => 'pub-covers', 'label' => __('Publications Cover Grid', 'aamet-blocks')]);
    register_block_style('core/group', ['name' => 'dn-icard', 'label' => __('Donate Impact Card', 'aamet-blocks')]);
    register_block_style('core/cover', ['name' => 'dn-cover', 'label' => __('Donate Cover Art', 'aamet-blocks')]);
    register_block_style('core/cover', ['name' => 'dn-collage-tile', 'label' => __('Donate Story Tile', 'aamet-blocks')]);
    register_block_style('core/group', ['name' => 'dn-trust-band', 'label' => __('Donate Trust Band', 'aamet-blocks')]);
    register_block_style('core/group', ['name' => 'dn-trust-card', 'label' => __('Donate Trust Card', 'aamet-blocks')]);
}
add_action('init', 'aamet_blocks_register_styles');

add_action('wp_head', function () {
    echo '<link rel="sitemap" type="application/xml" title="Sitemap" href="' . esc_url(home_url('/wp-sitemap.xml')) . '">' . "\n";
}, 5);

/**
 * Resolve current page's Page Controls ID (home, about, academics, donate, etc.).
 */
function aamet_current_page_control_id() {
    if (is_front_page()) {
        return 'home';
    }
    if (!is_page()) {
        return '';
    }
    $post = get_queried_object();
    if (!$post instanceof WP_Post) {
        return '';
    }
    $ancestors = get_post_ancestors($post->ID);
    $top_id    = !empty($ancestors) ? (int) end($ancestors) : (int) $post->ID;
    $top_post  = get_post($top_id);
    $slug      = $top_post ? (string) $top_post->post_name : (string) $post->post_name;
    $slug      = preg_replace('/-(?:ta|hi)$/', '', $slug);
    $schema    = function_exists('aamet_page_controls_schema') ? aamet_page_controls_schema() : [];
    return array_key_exists($slug, $schema) ? $slug : '';
}

add_filter('render_block', function ($block_content, $block) {
    if (($block['blockName'] ?? '') !== 'core/group' || ($block['attrs']['anchor'] ?? '') !== 'main') {
        return $block_content;
    }
    $pid = aamet_current_page_control_id();
    if ($pid === '') {
        return $block_content;
    }
    return preg_replace('/\bclass="([^"]*)"/', 'class="$1 pg-' . esc_attr($pid) . '"', $block_content, 1);
}, 10, 2);
