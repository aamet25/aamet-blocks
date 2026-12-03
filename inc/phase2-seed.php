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

/**
 * Publish Phase 4 Academics (Programmes, Faculty, Admission, 8 Course Detail pages) in EN/TA/HI and refresh Home/About links.
 */
function aamet_handle_phase4_academics_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase4_academics_action', 'aamet_phase4_academics_nonce');

    $acad_dir  = get_template_directory() . '/inc/academics-seed';
    $about_dir = get_template_directory() . '/inc/about-seed';
    $home_dir  = get_template_directory() . '/inc/home-seed';
    $count     = 0;

    $acad_defs = [
        'en' => ['slug' => 'academics',    'title' => 'Academics',  'file' => $acad_dir . '/acad_programmes_en.html'],
        'ta' => ['slug' => 'academics-ta', 'title' => 'கல்வி',       'file' => $acad_dir . '/acad_programmes_ta.html'],
        'hi' => ['slug' => 'academics-hi', 'title' => 'शैक्षणिक',   'file' => $acad_dir . '/acad_programmes_hi.html'],
    ];
    $acad_pair = [];
    foreach ($acad_defs as $lang => $meta) {
        $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $acad_pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($acad_pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($acad_pair);
    }

    $child_sections = [
        'faculty' => [
            'en' => ['slug' => 'faculty',    'title' => 'Faculty',           'file' => $acad_dir . '/acad_faculty_en.html'],
            'ta' => ['slug' => 'faculty-ta', 'title' => 'ஆசிரியர்கள்',        'file' => $acad_dir . '/acad_faculty_ta.html'],
            'hi' => ['slug' => 'faculty-hi', 'title' => 'संकाय',             'file' => $acad_dir . '/acad_faculty_hi.html'],
        ],
        'admission' => [
            'en' => ['slug' => 'admission',    'title' => 'Admission Enquiry', 'file' => $acad_dir . '/acad_admission_en.html'],
            'ta' => ['slug' => 'admission-ta', 'title' => 'சேர்க்கை விசாரணை',  'file' => $acad_dir . '/acad_admission_ta.html'],
            'hi' => ['slug' => 'admission-hi', 'title' => 'प्रवेश पूछताछ',      'file' => $acad_dir . '/acad_admission_hi.html'],
        ],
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

    foreach ($course_children as $c_slug => $titles) {
        $child_sections[$c_slug] = [];
        foreach (['en', 'ta', 'hi'] as $lang) {
            $slug = ($lang === 'en') ? $c_slug : $c_slug . '-' . $lang;
            $child_sections[$c_slug][$lang] = [
                'slug'  => $slug,
                'title' => $titles[$lang],
                'file'  => $acad_dir . '/acad_course_' . $c_slug . '_' . $lang . '.html',
            ];
        }
    }

    foreach ($child_sections as $langs) {
        $pair = [];
        foreach ($langs as $lang => $meta) {
            $parent_id = !empty($acad_pair[$lang]) ? (int) $acad_pair[$lang] : 0;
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

    // Refresh Home & About pages so updated Faculty / Admission links apply everywhere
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

    $about_refresh = [
        ['en' => 'about',             'ta' => 'about-ta',                'hi' => 'about-hi',                'key' => 'bio'],
        ['en' => 'about/authorities', 'ta' => 'about-ta/authorities-ta', 'hi' => 'about-hi/authorities-hi', 'key' => 'auth'],
        ['en' => 'about/vision',      'ta' => 'about-ta/vision-ta',      'hi' => 'about-hi/vision-hi',      'key' => 'vision'],
    ];
    foreach ($about_refresh as $item) {
        foreach (['en', 'ta', 'hi'] as $lang) {
            $p = get_page_by_path($item[$lang]);
            $f = $about_dir . '/about_' . $item['key'] . '_' . $lang . '.html';
            if ($p && file_exists($f)) {
                wp_update_post([
                    'ID'           => (int) $p->ID,
                    'post_content' => wp_slash(file_get_contents($f)),
                ]);
            }
        }
    }

    flush_rewrite_rules(false);

    $redirect = add_query_arg([
        'page'          => 'aamet-content',
        'phase4_seeded' => '1',
        'p4_count'      => $count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase4_academics_seed', 'aamet_handle_phase4_academics_seed');

/**
 * Publish Phase 5 Activities pages (Happening Now, Upcoming, Past) in EN/TA/HI.
 */
function aamet_handle_phase5_activities_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase5_activities_action', 'aamet_phase5_activities_nonce');

    $act_dir = get_template_directory() . '/inc/activities-seed';
    $count   = 0;

    $now_defs = [
        'en' => ['slug' => 'activities',    'title' => 'Activities',    'file' => $act_dir . '/act_now_en.html'],
        'ta' => ['slug' => 'activities-ta', 'title' => 'செயல்பாடுகள்', 'file' => $act_dir . '/act_now_ta.html'],
        'hi' => ['slug' => 'activities-hi', 'title' => 'गतिविधियाँ',    'file' => $act_dir . '/act_now_hi.html'],
    ];
    $now_pair = [];
    foreach ($now_defs as $lang => $meta) {
        $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $now_pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($now_pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($now_pair);
    }

    $children = [
        'upcoming' => [
            'en' => ['slug' => 'upcoming',    'title' => 'Upcoming',    'file' => $act_dir . '/act_upcoming_en.html'],
            'ta' => ['slug' => 'upcoming-ta', 'title' => 'வரவிருப்பவை', 'file' => $act_dir . '/act_upcoming_ta.html'],
            'hi' => ['slug' => 'upcoming-hi', 'title' => 'आगामी',      'file' => $act_dir . '/act_upcoming_hi.html'],
        ],
        'past' => [
            'en' => ['slug' => 'past',    'title' => 'Past Activities',    'file' => $act_dir . '/act_past_en.html'],
            'ta' => ['slug' => 'past-ta', 'title' => 'முந்தைய செயல்பாடுகள்', 'file' => $act_dir . '/act_past_ta.html'],
            'hi' => ['slug' => 'past-hi', 'title' => 'पिछली गतिविधियाँ',    'file' => $act_dir . '/act_past_hi.html'],
        ],
    ];
    foreach ($children as $langs) {
        $pair = [];
        foreach ($langs as $lang => $meta) {
            $parent_id = !empty($now_pair[$lang]) ? (int) $now_pair[$lang] : 0;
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

    flush_rewrite_rules(false);

    $redirect = add_query_arg([
        'page'          => 'aamet-content',
        'phase5_seeded' => '1',
        'p5_count'      => $count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase5_activities_seed', 'aamet_handle_phase5_activities_seed');

/**
 * Publish Phase 6 Inclusion & Rehab pages (Services, Vocational) in EN/TA/HI and refresh Home deep links.
 */
function aamet_handle_phase6_inclusion_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase6_inclusion_action', 'aamet_phase6_inclusion_nonce');

    $inc_dir  = get_template_directory() . '/inc/inclusion-seed';
    $home_dir = get_template_directory() . '/inc/home-seed';
    $count    = 0;

    $svc_defs = [
        'en' => ['slug' => 'inclusion',    'title' => 'Inclusion & Rehab',      'file' => $inc_dir . '/inc_services_en.html'],
        'ta' => ['slug' => 'inclusion-ta', 'title' => 'உள்ளடக்கம் & மறுவாழ்வு', 'file' => $inc_dir . '/inc_services_ta.html'],
        'hi' => ['slug' => 'inclusion-hi', 'title' => 'समावेशन एवं पुनर्वास',     'file' => $inc_dir . '/inc_services_hi.html'],
    ];
    $svc_pair = [];
    foreach ($svc_defs as $lang => $meta) {
        $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $svc_pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($svc_pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($svc_pair);
    }

    $voc_defs = [
        'en' => ['slug' => 'vocational',    'title' => 'Vocational Activities with Music', 'file' => $inc_dir . '/inc_vocational_en.html'],
        'ta' => ['slug' => 'vocational-ta', 'title' => 'இசையுடன் தொழில் பயிற்சி',           'file' => $inc_dir . '/inc_vocational_ta.html'],
        'hi' => ['slug' => 'vocational-hi', 'title' => 'संगीत के साथ व्यावसायिक गतिविधियाँ',  'file' => $inc_dir . '/inc_vocational_hi.html'],
    ];
    $voc_pair = [];
    foreach ($voc_defs as $lang => $meta) {
        $parent_id = !empty($svc_pair[$lang]) ? (int) $svc_pair[$lang] : 0;
        $content   = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid       = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, $parent_id, $content);
        if ($pid > 0) {
            $voc_pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($voc_pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($voc_pair);
    }

    // Refresh Home pages so S6 service/trade tiles deep-link to ?folder=<key>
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
        'phase6_seeded' => '1',
        'p6_count'      => $count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase6_inclusion_seed', 'aamet_handle_phase6_inclusion_seed');

/**
 * Publish Phase 7 Library pages (Tamil Music, Musical Elements, Sanskrit Works) in EN/TA/HI and refresh Home S8 links.
 */
function aamet_handle_phase7_library_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase7_library_action', 'aamet_phase7_library_nonce');

    $lib_dir  = get_template_directory() . '/inc/library-seed';
    $home_dir = get_template_directory() . '/inc/home-seed';
    $count    = 0;

    $tam_defs = [
        'en' => ['slug' => 'library',    'title' => 'Library', 'file' => $lib_dir . '/lib_tamil_en.html'],
        'ta' => ['slug' => 'library-ta', 'title' => 'நூலகம்',  'file' => $lib_dir . '/lib_tamil_ta.html'],
        'hi' => ['slug' => 'library-hi', 'title' => 'पुस्तकालय', 'file' => $lib_dir . '/lib_tamil_hi.html'],
    ];
    $tam_pair = [];
    foreach ($tam_defs as $lang => $meta) {
        $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $tam_pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($tam_pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($tam_pair);
    }

    $children = [
        'elements' => [
            'en' => ['slug' => 'elements',    'title' => 'Musical Elements of Tamil Literature', 'file' => $lib_dir . '/lib_elements_en.html'],
            'ta' => ['slug' => 'elements-ta', 'title' => 'தமிழ் இலக்கிய இசைக் கூறுகள்',          'file' => $lib_dir . '/lib_elements_ta.html'],
            'hi' => ['slug' => 'elements-hi', 'title' => 'तमिल साहित्य के संगीत तत्व',           'file' => $lib_dir . '/lib_elements_hi.html'],
        ],
        'sanskrit' => [
            'en' => ['slug' => 'sanskrit',    'title' => 'Sanskrit Works',     'file' => $lib_dir . '/lib_sanskrit_en.html'],
            'ta' => ['slug' => 'sanskrit-ta', 'title' => 'சமஸ்கிருத படைப்புகள்', 'file' => $lib_dir . '/lib_sanskrit_ta.html'],
            'hi' => ['slug' => 'sanskrit-hi', 'title' => 'संस्कृत रचनाएँ',       'file' => $lib_dir . '/lib_sanskrit_hi.html'],
        ],
    ];
    foreach ($children as $langs) {
        $pair = [];
        foreach ($langs as $lang => $meta) {
            $parent_id = !empty($tam_pair[$lang]) ? (int) $tam_pair[$lang] : 0;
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

    // Refresh Home pages so S8 Heritage tiles point to /library/, /library/elements/, /library/sanskrit/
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
        'phase7_seeded' => '1',
        'p7_count'      => $count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase7_library_seed', 'aamet_handle_phase7_library_seed');

function aamet_handle_phase8_swayam_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase8_swayam_action', 'aamet_phase8_swayam_nonce');

    $sw_dir   = get_template_directory() . '/inc/swayam-seed';
    $home_dir = get_template_directory() . '/inc/home-seed';
    $count    = 0;

    $root_defs = [
        'en' => ['slug' => 'learn-swayam',    'title' => 'Learn-Swayam', 'file' => $sw_dir . '/sw_modules_en.html'],
        'ta' => ['slug' => 'learn-swayam-ta', 'title' => 'சுய கற்றல்',   'file' => $sw_dir . '/sw_modules_ta.html'],
        'hi' => ['slug' => 'learn-swayam-hi', 'title' => 'लर्न-स्वयं',   'file' => $sw_dir . '/sw_modules_hi.html'],
    ];
    $root_pair = [];
    foreach ($root_defs as $lang => $meta) {
        $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $root_pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($root_pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($root_pair);
    }

    $children = [
        'recordings' => [
            'en' => ['slug' => 'recordings',    'title' => 'Recordings',  'file' => $sw_dir . '/sw_recordings_en.html'],
            'ta' => ['slug' => 'recordings-ta', 'title' => 'ஒலிப் பதிவுகள்', 'file' => $sw_dir . '/sw_recordings_ta.html'],
            'hi' => ['slug' => 'recordings-hi', 'title' => 'रिकॉर्डिंग',    'file' => $sw_dir . '/sw_recordings_hi.html'],
        ],
        'lectures' => [
            'en' => ['slug' => 'lectures',    'title' => 'Lectures / Demonstrations',    'file' => $sw_dir . '/sw_lectures_en.html'],
            'ta' => ['slug' => 'lectures-ta', 'title' => 'விரிவுரைகள் / செயல்விளக்கங்கள்', 'file' => $sw_dir . '/sw_lectures_ta.html'],
            'hi' => ['slug' => 'lectures-hi', 'title' => 'व्याख्यान / प्रदर्शन',          'file' => $sw_dir . '/sw_lectures_hi.html'],
        ],
        'collections' => [
            'en' => ['slug' => 'collections',    'title' => 'Collections', 'file' => $sw_dir . '/sw_collections_en.html'],
            'ta' => ['slug' => 'collections-ta', 'title' => 'தொகுப்புகள்',   'file' => $sw_dir . '/sw_collections_ta.html'],
            'hi' => ['slug' => 'collections-hi', 'title' => 'संग्रह',       'file' => $sw_dir . '/sw_collections_hi.html'],
        ],
    ];
    foreach ($children as $langs) {
        $pair = [];
        foreach ($langs as $lang => $meta) {
            $parent_id = !empty($root_pair[$lang]) ? (int) $root_pair[$lang] : 0;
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

    // Refresh Home pages so S5 Learn-Swayam tiles point to /learn-swayam/ (+ recordings, lectures, collections)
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
        'phase8_seeded' => '1',
        'p8_count'      => $count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase8_swayam_seed', 'aamet_handle_phase8_swayam_seed');

function aamet_handle_phase9_archives_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase9_archives_action', 'aamet_phase9_archives_nonce');

    $arch_dir = get_template_directory() . '/inc/archives-seed';
    $home_dir = get_template_directory() . '/inc/home-seed';
    $count    = 0;

    $defs = [
        'en' => ['slug' => 'archives',    'title' => 'Archives',    'file' => $arch_dir . '/archives_en.html'],
        'ta' => ['slug' => 'archives-ta', 'title' => 'காப்பகம்',    'file' => $arch_dir . '/archives_ta.html'],
        'hi' => ['slug' => 'archives-hi', 'title' => 'अभिलेखागार', 'file' => $arch_dir . '/archives_hi.html'],
    ];
    $pair = [];
    foreach ($defs as $lang => $meta) {
        $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($pair);
    }

    // Refresh Home pages so S8 Archives tile links cleanly to /archives/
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
        'phase9_seeded' => '1',
        'p9_count'      => $count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase9_archives_seed', 'aamet_handle_phase9_archives_seed');

function aamet_handle_phase10_publications_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase10_publications_action', 'aamet_phase10_publications_nonce');

    $pub_dir  = get_template_directory() . '/inc/publications-seed';
    $home_dir = get_template_directory() . '/inc/home-seed';
    $count    = 0;

    $defs = [
        'en' => ['slug' => 'publications',    'title' => 'Publications', 'file' => $pub_dir . '/publications_en.html'],
        'ta' => ['slug' => 'publications-ta', 'title' => 'வெளியீடுகள்',  'file' => $pub_dir . '/publications_ta.html'],
        'hi' => ['slug' => 'publications-hi', 'title' => 'प्रकाशन',      'file' => $pub_dir . '/publications_hi.html'],
    ];
    $pair = [];
    foreach ($defs as $lang => $meta) {
        $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($pair);
    }

    // Refresh Home pages so S8 Publications tile links cleanly to /publications/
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
        'page'           => 'aamet-content',
        'phase10_seeded' => '1',
        'p10_count'      => $count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase10_publications_seed', 'aamet_handle_phase10_publications_seed');

function aamet_handle_phase11_facilities_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase11_facilities_action', 'aamet_phase11_facilities_nonce');

    $fac_dir = get_template_directory() . '/inc/facilities-seed';
    $count   = 0;

    $defs = [
        'en' => ['slug' => 'facilities',    'title' => 'Facilities', 'file' => $fac_dir . '/facilities_en.html'],
        'ta' => ['slug' => 'facilities-ta', 'title' => 'வசதிகள்',    'file' => $fac_dir . '/facilities_ta.html'],
        'hi' => ['slug' => 'facilities-hi', 'title' => 'सुविधाएँ',    'file' => $fac_dir . '/facilities_hi.html'],
    ];
    $pair = [];
    foreach ($defs as $lang => $meta) {
        $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($pair);
    }

    flush_rewrite_rules(false);

    $redirect = add_query_arg([
        'page'           => 'aamet-content',
        'phase11_seeded' => '1',
        'p11_count'      => $count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase11_facilities_seed', 'aamet_handle_phase11_facilities_seed');

function aamet_handle_phase12_gallery_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase12_gallery_action', 'aamet_phase12_gallery_nonce');

    $gal_dir = get_template_directory() . '/inc/gallery-seed';
    $count   = 0;

    $defs = [
        'en' => ['slug' => 'gallery',    'title' => 'Gallery',     'file' => $gal_dir . '/gallery_en.html'],
        'ta' => ['slug' => 'gallery-ta', 'title' => 'படத்தொகுப்பு', 'file' => $gal_dir . '/gallery_ta.html'],
        'hi' => ['slug' => 'gallery-hi', 'title' => 'गैलरी',       'file' => $gal_dir . '/gallery_hi.html'],
    ];
    $pair = [];
    foreach ($defs as $lang => $meta) {
        $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($pair);
    }

    flush_rewrite_rules(false);

    $redirect = add_query_arg([
        'page'           => 'aamet-content',
        'phase12_seeded' => '1',
        'p12_count'      => $count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase12_gallery_seed', 'aamet_handle_phase12_gallery_seed');

/**
 * G4: Link past aamet_activity posts lacking _aamet_album_id to matching aamet_album posts
 * so past cards render "View photos -> /gallery/?album=<slug>".
 */
function aamet_link_past_activities_to_albums() {
    $albums = get_posts([
        'post_type'      => 'aamet_album',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'ID',
        'order'          => 'ASC',
    ]);
    if (empty($albums)) {
        return 0;
    }
    $today      = current_time('Y-m-d');
    $activities = get_posts([
        'post_type'      => 'aamet_activity',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
    ]);
    $linked = 0;
    $idx    = 0;
    foreach ($activities as $act) {
        $start = (string) get_post_meta($act->ID, '_aamet_act_start', true) ?: get_the_date('Y-m-d', $act->ID);
        $end_r = (string) get_post_meta($act->ID, '_aamet_act_end', true);
        $end   = ($end_r !== '') ? $end_r : $start;
        if (!$end || $end >= $today) {
            continue;
        }
        $existing = (int) get_post_meta($act->ID, '_aamet_album_id', true);
        if ($existing > 0 && get_post_status($existing) === 'publish') {
            $linked++;
            continue;
        }
        $target = $albums[$idx % count($albums)];
        update_post_meta($act->ID, '_aamet_album_id', (int) $target->ID);
        $linked++;
        $idx++;
    }
    return $linked;
}

function aamet_handle_phase13_notifications_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase13_notifications_action', 'aamet_phase13_notifications_nonce');

    $notif_dir = get_template_directory() . '/inc/notifications-seed';
    $count     = 0;

    $defs = [
        'en' => ['slug' => 'notifications',    'title' => 'Notifications', 'file' => $notif_dir . '/notifications_en.html'],
        'ta' => ['slug' => 'notifications-ta', 'title' => 'அறிவிப்புகள்',  'file' => $notif_dir . '/notifications_ta.html'],
        'hi' => ['slug' => 'notifications-hi', 'title' => 'सूचनाएँ',        'file' => $notif_dir . '/notifications_hi.html'],
    ];
    $pair = [];
    foreach ($defs as $lang => $meta) {
        $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($pair);
    }

    // Apply G4: link past activities to albums for "View photos" links
    $linked = aamet_link_past_activities_to_albums();

    flush_rewrite_rules(false);

    $redirect = add_query_arg([
        'page'           => 'aamet-content',
        'phase13_seeded' => '1',
        'p13_count'      => $count,
        'g4_linked'      => $linked,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase13_notifications_seed', 'aamet_handle_phase13_notifications_seed');

function aamet_handle_phase14_contact_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase14_contact_action', 'aamet_phase14_contact_nonce');

    $ct_dir = get_template_directory() . '/inc/contact-seed';
    $count  = 0;

    $defs = [
        'en' => ['slug' => 'contact',    'title' => 'Contact', 'file' => $ct_dir . '/contact_en.html'],
        'ta' => ['slug' => 'contact-ta', 'title' => 'தொடர்பு',  'file' => $ct_dir . '/contact_ta.html'],
        'hi' => ['slug' => 'contact-hi', 'title' => 'संपर्क',   'file' => $ct_dir . '/contact_hi.html'],
    ];
    $pair = [];
    foreach ($defs as $lang => $meta) {
        $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($pair);
    }

    flush_rewrite_rules(false);

    $redirect = add_query_arg([
        'page'           => 'aamet-content',
        'phase14_seeded' => '1',
        'p14_count'      => $count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase14_contact_seed', 'aamet_handle_phase14_contact_seed');

function aamet_handle_phase15_donate_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase15_donate_action', 'aamet_phase15_donate_nonce');

    $dn_dir = get_template_directory() . '/inc/donate-seed';
    $count  = 0;

    $defs = [
        'en' => ['slug' => 'donate',    'title' => 'DONATE',  'file' => $dn_dir . '/donate_en.html'],
        'ta' => ['slug' => 'donate-ta', 'title' => 'நன்கொடை', 'file' => $dn_dir . '/donate_ta.html'],
        'hi' => ['slug' => 'donate-hi', 'title' => 'दान करें', 'file' => $dn_dir . '/donate_hi.html'],
    ];
    $pair = [];
    foreach ($defs as $lang => $meta) {
        $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($pair);
    }

    flush_rewrite_rules(false);

    $redirect = add_query_arg([
        'page'           => 'aamet-content',
        'phase15_seeded' => '1',
        'p15_count'      => $count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase15_donate_seed', 'aamet_handle_phase15_donate_seed');

function aamet_handle_phase16_feedback_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase16_feedback_action', 'aamet_phase16_feedback_nonce');

    $fb_dir = get_template_directory() . '/inc/feedback-seed';
    $count  = 0;

    $defs = [
        'en' => ['slug' => 'feedback',    'title' => 'Feedback', 'file' => $fb_dir . '/feedback_en.html'],
        'ta' => ['slug' => 'feedback-ta', 'title' => 'கருத்து',   'file' => $fb_dir . '/feedback_ta.html'],
        'hi' => ['slug' => 'feedback-hi', 'title' => 'प्रतिक्रिया', 'file' => $fb_dir . '/feedback_hi.html'],
    ];
    $pair = [];
    foreach ($defs as $lang => $meta) {
        $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
        $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
        if ($pid > 0) {
            $pair[$lang] = $pid;
            $count++;
        }
    }
    if (count($pair) === 3 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($pair);
    }

    flush_rewrite_rules(false);

    $redirect = add_query_arg([
        'page'           => 'aamet-content',
        'phase16_seeded' => '1',
        'p16_count'      => $count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase16_feedback_seed', 'aamet_handle_phase16_feedback_seed');

function aamet_handle_phase17_p17_seed() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet-blocks'));
    }
    check_admin_referer('aamet_phase17_p17_action', 'aamet_phase17_p17_nonce');

    $p17_dir = get_template_directory() . '/inc/p17-seed';
    $count   = 0;

    $sets = [
        'sitemap' => [
            'en' => ['slug' => 'sitemap',    'title' => 'Sitemap',         'file' => $p17_dir . '/sitemap_en.html'],
            'ta' => ['slug' => 'sitemap-ta', 'title' => 'தள வரைபடம்',      'file' => $p17_dir . '/sitemap_ta.html'],
            'hi' => ['slug' => 'sitemap-hi', 'title' => 'साइटमैप',         'file' => $p17_dir . '/sitemap_hi.html'],
        ],
        'policies' => [
            'en' => ['slug' => 'policies',    'title' => 'Website Policies', 'file' => $p17_dir . '/policies_en.html'],
            'ta' => ['slug' => 'policies-ta', 'title' => 'இணையதள கொள்கைகள்', 'file' => $p17_dir . '/policies_ta.html'],
            'hi' => ['slug' => 'policies-hi', 'title' => 'वेबसाइट नीतियाँ',  'file' => $p17_dir . '/policies_hi.html'],
        ],
    ];
    foreach ($sets as $defs) {
        $pair = [];
        foreach ($defs as $lang => $meta) {
            $content = file_exists($meta['file']) ? file_get_contents($meta['file']) : '';
            $pid     = aamet_phase2_upsert_page($meta['slug'], $meta['title'], 'publish', $lang, 0, $content);
            if ($pid > 0) {
                $pair[$lang] = $pid;
                $count++;
            }
        }
        if (count($pair) === 3 && function_exists('pll_save_post_translations')) {
            pll_save_post_translations($pair);
        }
    }

    flush_rewrite_rules(false);

    $redirect = add_query_arg([
        'page'           => 'aamet-content',
        'phase17_seeded' => '1',
        'p17_count'      => $count,
    ], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_phase17_p17_seed', 'aamet_handle_phase17_p17_seed');

/**
 * One-time guarded sync for Editor Granularity Pass (Donate, Admission, Sitemap across EN/TA/HI).
 */
function aamet_sync_granularity_pages_once() {
    if (get_option('aamet_granularity_seeded_v1')) {
        return;
    }
    $map = [
        ['slug' => 'donate',       'file' => __DIR__ . '/donate-seed/donate_en.html'],
        ['slug' => 'donate-ta',    'file' => __DIR__ . '/donate-seed/donate_ta.html'],
        ['slug' => 'donate-hi',    'file' => __DIR__ . '/donate-seed/donate_hi.html'],
        ['slug' => 'admission',    'file' => __DIR__ . '/academics-seed/acad_admission_en.html'],
        ['slug' => 'admission-ta', 'file' => __DIR__ . '/academics-seed/acad_admission_ta.html'],
        ['slug' => 'admission-hi', 'file' => __DIR__ . '/academics-seed/acad_admission_hi.html'],
        ['slug' => 'sitemap',      'file' => __DIR__ . '/p17-seed/sitemap_en.html'],
        ['slug' => 'sitemap-ta',   'file' => __DIR__ . '/p17-seed/sitemap_ta.html'],
        ['slug' => 'sitemap-hi',   'file' => __DIR__ . '/p17-seed/sitemap_hi.html'],
    ];
    foreach ($map as $item) {
        if (!file_exists($item['file'])) continue;
        $pages = get_posts([
            'post_type'      => 'page',
            'name'           => $item['slug'],
            'post_status'    => ['publish', 'draft'],
            'posts_per_page' => 1,
        ]);
        if (!empty($pages)) {
            wp_update_post([
                'ID'           => $pages[0]->ID,
                'post_content' => (string) file_get_contents($item['file']),
            ]);
        }
    }
    update_option('aamet_granularity_seeded_v1', 1);
}
add_action('admin_init', 'aamet_sync_granularity_pages_once', 30);
