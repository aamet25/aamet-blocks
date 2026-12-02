<?php
/**
 * Idempotent Phase 2 seeder & Phase 1 test-artifact cleanup (admin-post only).
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Create or update a page in a specific Polylang language without duplicating.
 */
function aamet_phase2_upsert_page($slug, $title, $status, $lang, $parent_id = 0, $content = '') {
    $existing = get_posts([
        'post_type'      => 'page',
        'name'           => $slug,
        'post_status'    => ['publish', 'draft', 'pending', 'private'],
        'posts_per_page' => 1,
        'lang'           => '',
        'fields'         => 'ids',
    ]);
    $post_data = [
        'post_type'   => 'page',
        'post_name'   => $slug,
        'post_title'  => $title,
        'post_status' => $status,
        'post_parent' => (int) $parent_id,
    ];
    if ($content !== '') {
        $post_data['post_content'] = wp_slash($content);
    }
    if (!empty($existing)) {
        $post_data['ID'] = (int) $existing[0];
        $pid = wp_update_post($post_data, true);
    } else {
        $pid = wp_insert_post($post_data, true);
    }
    if ($pid && !is_wp_error($pid) && function_exists('pll_set_post_language')) {
        pll_set_post_language((int) $pid, $lang);
    }
    return is_wp_error($pid) ? 0 : (int) $pid;
}

/**
 * Seed reserved draft pages (EN/TA/HI) + Home (EN/TA/HI) + Static Front Page.
 */
function aamet_handle_phase2_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase2_seed_action', 'aamet_phase2_nonce');

    $top_pages = [
        'about'         => ['en' => 'About Us',               'ta' => 'எங்களைப் பற்றி',                  'hi' => 'हमारे बारे में'],
        'activities'    => ['en' => 'Activities',             'ta' => 'செயல்பாடுகள்',                   'hi' => 'गतिविधियाँ'],
        'academics'     => ['en' => 'Academics',              'ta' => 'கல்வி',                         'hi' => 'शैक्षणिक'],
        'inclusion'     => ['en' => 'Inclusion & Rehab',      'ta' => 'உள்ளடக்கம் & மறுவாழ்வு',        'hi' => 'समावेशन एवं पुनर्वास'],
        'library'       => ['en' => 'Library',                'ta' => 'நூலகம்',                        'hi' => 'पुस्तकालय'],
        'learn-swayam'  => ['en' => 'Learn-Swayam',           'ta' => 'சுய கற்றல்',                    'hi' => 'लर्न-स्वयं'],
        'archives'      => ['en' => 'Archives',               'ta' => 'காப்பகம்',                       'hi' => 'अभिलेखागार'],
        'publications'  => ['en' => 'Publications',           'ta' => 'வெளியீடுகள்',                    'hi' => 'प्रकाशन'],
        'facilities'    => ['en' => 'Facilities',             'ta' => 'வசதிகள்',                       'hi' => 'सुविधाएँ'],
        'gallery'       => ['en' => 'Gallery',                'ta' => 'படத்தொகுப்பு',                   'hi' => 'गैलरी'],
        'notifications' => ['en' => 'Notifications',          'ta' => 'அறிவிப்புகள்',                   'hi' => 'सूचनाएँ'],
        'contact'       => ['en' => 'Contact Us',             'ta' => 'தொடர்பு',                       'hi' => 'संपर्क'],
        'donate'        => ['en' => 'Donate',                 'ta' => 'நன்கொடை',                      'hi' => 'दान करें'],
        'feedback'      => ['en' => 'Feedback',               'ta' => 'கருத்து',                        'hi' => 'प्रतिक्रिया'],
        'sitemap'       => ['en' => 'Sitemap',                'ta' => 'தள வரைபடம்',                   'hi' => 'साइटमैप'],
        'policies'      => ['en' => 'Website Policies',       'ta' => 'தளக் கொள்கைகள்',                 'hi' => 'वेबसाइट नीतियाँ'],
    ];

    $course_children = [
        'bharatanatyam' => ['en' => 'Bharatanatyam', 'ta' => 'பரதநாட்டியம்', 'hi' => 'भरतनाट्यम'],
        'vocal'         => ['en' => 'Vocal',         'ta' => 'குரலிசை',       'hi' => 'गायन'],
        'veena'         => ['en' => 'Veena',         'ta' => 'யாழிசை',       'hi' => 'वीणा'],
        'flute'         => ['en' => 'Flute',         'ta' => 'குழலிசை',      'hi' => 'बांसुरी'],
        'violin'        => ['en' => 'Violin',        'ta' => 'பிடிலிசை',      'hi' => 'वायलिन'],
        'harmonium'     => ['en' => 'Harmonium',     'ta' => 'ஆர்மோனியம்',    'hi' => 'हारमोनियम'],
        'mridangam'     => ['en' => 'Mridangam',     'ta' => 'முழவிசை',      'hi' => 'मृदंगम'],
        'tabla'         => ['en' => 'Tabla',         'ta' => 'தபலா',         'hi' => 'तबला'],
    ];

    $acad_ids = ['en' => 0, 'ta' => 0, 'hi' => 0];
    $seeded_count = 0;

    foreach ($top_pages as $slug => $titles) {
        $pair = [];
        foreach (['en', 'ta', 'hi'] as $lang) {
            $lslug = $lang === 'en' ? $slug : ($slug . '-' . $lang);
            $pid   = aamet_phase2_upsert_page($lslug, $titles[$lang], 'draft', $lang, 0);
            if ($pid > 0) {
                $pair[$lang] = $pid;
                $seeded_count++;
                if ($slug === 'academics') {
                    $acad_ids[$lang] = $pid;
                }
            }
        }
        if (count($pair) === 3 && function_exists('pll_save_post_translations')) {
            pll_save_post_translations($pair);
        }
    }

    foreach ($course_children as $slug => $titles) {
        $pair = [];
        foreach (['en', 'ta', 'hi'] as $lang) {
            $lslug = $lang === 'en' ? $slug : ($slug . '-' . $lang);
            $pid   = aamet_phase2_upsert_page($lslug, $titles[$lang], 'draft', $lang, $acad_ids[$lang]);
            if ($pid > 0) {
                $pair[$lang] = $pid;
                $seeded_count++;
            }
        }
        if (count($pair) === 3 && function_exists('pll_save_post_translations')) {
            pll_save_post_translations($pair);
        }
    }

    // Home EN, TA, HI
    $seed_dir  = get_template_directory() . '/inc/home-seed';
    $home_meta = [
        'en' => ['slug' => 'home',    'title' => 'Home',   'file' => $seed_dir . '/home_en.html'],
        'ta' => ['slug' => 'home-ta', 'title' => 'முகப்பு', 'file' => $seed_dir . '/home_ta.html'],
        'hi' => ['slug' => 'home-hi', 'title' => 'होम',    'file' => $seed_dir . '/home_hi.html'],
    ];
    $home_pair = [];
    foreach ($home_meta as $lang => $hm) {
        $content = file_exists($hm['file']) ? file_get_contents($hm['file']) : '';
        $pid     = aamet_phase2_upsert_page($hm['slug'], $hm['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $home_pair[$lang] = $pid;
            $seeded_count++;
        }
    }
    if (count($home_pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($home_pair);
    }
    if (!empty($home_pair['en'])) {
        update_option('show_on_front', 'page');
        update_option('page_on_front', (int) $home_pair['en']);
    }

    flush_rewrite_rules(false);

    $redirect = add_query_arg([
        'page'          => 'aamet-content',
        'phase2_seeded' => '1',
        'p2_count'      => $seeded_count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase2_seed', 'aamet_handle_phase2_seed');

/**
 * Clean up Phase 1 verification pages (104/105/106/107) and Verification Test Bot enquiry permanently.
 */
function aamet_handle_phase2_cleanup() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase2_cleanup_action', 'aamet_phase2_cleanup_nonce');

    $deleted_pages = 0;
    foreach ([104, 105, 106, 107] as $pid) {
        $p = get_post($pid);
        if ($p && $p->post_type === 'page') {
            wp_delete_post($pid, true);
            $deleted_pages++;
        }
    }

    $deleted_enq = 0;
    $enqs = get_posts([
        'post_type'      => 'aamet_enquiry',
        'post_status'    => ['private', 'publish', 'draft', 'trash'],
        'posts_per_page' => -1,
        'title'          => 'Verification Test Bot',
        'fields'         => 'ids',
    ]);
    foreach ($enqs as $eid) {
        wp_delete_post((int) $eid, true);
        $deleted_enq++;
    }

    $redirect = add_query_arg([
        'page'            => 'aamet-content',
        'phase2_cleaned'  => '1',
        'del_pages'       => $deleted_pages,
        'del_enq'         => $deleted_enq,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase2_cleanup', 'aamet_handle_phase2_cleanup');

/**
 * Publish Phase 3 About pages (Biography, Authorities, Vision & Mission) in EN/TA/HI and refresh Home links.
 */
function aamet_handle_phase3_about_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase3_about_action', 'aamet_phase3_about_nonce');

    $about_dir = get_template_directory() . '/inc/about-seed';
    $home_dir  = get_template_directory() . '/inc/home-seed';
    $count     = 0;

    $bio_defs = [
        'en' => ['slug' => 'about',    'title' => 'About Us',       'file' => $about_dir . '/about_bio_en.html'],
        'ta' => ['slug' => 'about-ta', 'title' => 'எங்களைப் பற்றி', 'file' => $about_dir . '/about_bio_ta.html'],
        'hi' => ['slug' => 'about-hi', 'title' => 'हमारे बारे में',  'file' => $about_dir . '/about_bio_hi.html'],
    ];
    $bio_pair = [];
    foreach ($bio_defs as $lang => $meta) {
        $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $bio_pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($bio_pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($bio_pair);
    }

    $child_defs = [
        'auth' => [
            'en' => ['slug' => 'authorities',    'title' => 'Authorities',    'file' => $about_dir . '/about_auth_en.html'],
            'ta' => ['slug' => 'authorities-ta', 'title' => 'நிர்வாகிகள்',     'file' => $about_dir . '/about_auth_ta.html'],
            'hi' => ['slug' => 'authorities-hi', 'title' => 'पदाधिकारी',      'file' => $about_dir . '/about_auth_hi.html'],
        ],
        'vision' => [
            'en' => ['slug' => 'vision',    'title' => 'Vision & Mission', 'file' => $about_dir . '/about_vision_en.html'],
            'ta' => ['slug' => 'vision-ta', 'title' => 'பார்வை & பணி',     'file' => $about_dir . '/about_vision_ta.html'],
            'hi' => ['slug' => 'vision-hi', 'title' => 'दृष्टि एवं मिशन',   'file' => $about_dir . '/about_vision_hi.html'],
        ],
    ];
    foreach ($child_defs as $langs) {
        $pair = [];
        foreach ($langs as $lang => $meta) {
            $parent_id = !empty($bio_pair[$lang]) ? (int) $bio_pair[$lang] : 0;
            $content   = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
            $pid       = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, $parent_id, $content);
            if ($pid > 0) {
                $pair[$lang] = $pid;
                $count++;
            }
        }
        if (count($pair) === 3 && function_exists('pll_save_post_translations')) {
            pll_save_post_translations($pair);
        }
    }

    // Refresh Home pages so Gurus corner link and Vision tiles point to the new About URLs
    $home_defs = [
        'en' => ['slug' => 'home',    'title' => 'Home',   'file' => $home_dir . '/home_en.html'],
        'ta' => ['slug' => 'home-ta', 'title' => 'முகப்பு', 'file' => $home_dir . '/home_ta.html'],
        'hi' => ['slug' => 'home-hi', 'title' => 'होम',    'file' => $home_dir . '/home_hi.html'],
    ];
    foreach ($home_defs as $lang => $hm) {
        if (file_exists($hm['file'])) {
            aamet_phase2_upsert_page($hm['slug'], $hm['title'], 'publish', $lang, 0, file_get_contents($hm['file']));
        }
    }

    flush_rewrite_rules(false);

    $redirect = add_query_arg([
        'page'          => 'aamet-content',
        'phase3_seeded' => '1',
        'p3_count'      => $count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase3_about_seed', 'aamet_handle_phase3_about_seed');
