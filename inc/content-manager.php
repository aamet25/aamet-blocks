<?php
/**
 * Option registration, deep merge, attachment resolution, and sanitization
 * for AAMET Trust dashboard-editable content.
 *
 * @package AAMET
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/content-defaults.php';

/**
 * Register the single 'aamet_content' option.
 */
function aamet_register_content_setting() {
    register_setting('aamet_content_group', 'aamet_content', [
        'type'              => 'array',
        'sanitize_callback' => 'aamet_sanitize_content_option',
        'default'           => [],
    ]);
}
add_action('init', 'aamet_register_content_setting');

/**
 * Keys that represent media attachment IDs (saved as int) / URLs (resolved).
 *
 * @return array
 */
function aamet_media_field_paths() {
    $paths = [
        ['identity', 'logo_ta'],
        ['identity', 'logo_en'],
        ['president', 'photo'],
        ['donation', 'qr_image'],
    ];
    for ($i = 0; $i < 6; $i++) {
        $paths[] = ['gurus', $i, 'photo'];
        $paths[] = ['faculty', $i, 'photo'];
    }
    for ($i = 0; $i < 5; $i++) {
        $paths[] = ['authorities', $i, 'photo'];
    }
    for ($i = 0; $i < 8; $i++) {
        $paths[] = ['courses', $i, 'img'];
    }
    for ($i = 0; $i < 3; $i++) {
        $paths[] = ['hero', $i, 'image'];
    }
    return $paths;
}

/**
 * Get nested value from array by path, or null.
 */
function aamet_arr_get($arr, $path) {
    $cur = $arr;
    foreach ($path as $seg) {
        if (!is_array($cur) || !array_key_exists($seg, $cur)) {
            return null;
        }
        $cur = $cur[$seg];
    }
    return $cur;
}

/**
 * Set nested value in array by path.
 */
function aamet_arr_set(&$arr, $path, $val) {
    $cur = &$arr;
    foreach ($path as $seg) {
        if (!is_array($cur)) {
            $cur = [];
        }
        if (!array_key_exists($seg, $cur)) {
            $cur[$seg] = [];
        }
        $cur = &$cur[$seg];
    }
    $cur = $val;
}

/**
 * Strip empty strings and empty arrays recursively so blanks fall back to defaults.
 * Preserves explicit booleans (such as social[].live = false).
 *
 * @param array $data
 * @return array
 */
function aamet_strip_empty_values($data) {
    if (!is_array($data)) {
        return [];
    }
    $out = [];
    foreach ($data as $k => $v) {
        if (is_array($v)) {
            $sub = aamet_strip_empty_values($v);
            if (!empty($sub)) {
                $out[$k] = $sub;
            }
        } elseif (is_bool($v)) {
            $out[$k] = $v;
        } elseif (is_int($v)) {
            if ($v > 0) {
                $out[$k] = $v;
            }
        } elseif (is_string($v)) {
            if ($v !== '') {
                $out[$k] = $v;
            }
        }
    }
    return $out;
}

/**
 * Fixed Page Controls registry: pages, routes, allowed hideable block keys,
 * and tab keys (minimum 1 visible tab enforced per tabbed page).
 *
 * @return array
 */
function aamet_page_controls_schema() {
    return [
        'home' => [
            'label'  => 'Home',
            'route'  => '#/home',
            'blocks' => [
                'hero'          => 'Hero Slider',
                'flashnews'     => 'Flash News Ticker',
                'president'     => 'President\'s Desk',
                'notifications' => 'Notifications Band (3 Columns)',
                'gurus'         => 'The Gurus Carousel',
                'courses'       => 'Academics & Programmes (S3)',
                'inclusion'     => 'Inclusion & Rehabilitation (S4)',
                'facilities'    => 'Heritage & Facilities (S5 top)',
                'gallery'       => 'From the Gallery Albums (S5 bottom)',
            ],
            'tabs' => [],
        ],
        'about' => [
            'label'  => 'About Us',
            'route'  => '#/about',
            'blocks' => [
                'heading'         => 'Page Heading & Breadcrumb',
                'tab:biography'   => 'Tab: Biography — Guru Lineage',
                'tab:authorities' => 'Tab: Authorities',
                'tab:vision'      => 'Tab: Vision & Mission',
                'sidebar-quick'   => 'Sidebar: Quick Links',
                'sidebar-help'    => 'Sidebar: Need Help Card',
            ],
            'tabs' => ['tab:biography', 'tab:authorities', 'tab:vision'],
        ],
        'activities' => [
            'label'  => 'Activities',
            'route'  => '#/activities',
            'blocks' => [
                'heading'       => 'Page Heading & Breadcrumb',
                'tab:now'       => 'Tab: Happening Now',
                'tab:upcoming'  => 'Tab: Upcoming',
                'tab:past'      => 'Tab: Past Archive',
                'sidebar-quick' => 'Sidebar: Quick Links',
                'sidebar-help'  => 'Sidebar: Need Help Card',
            ],
            'tabs' => ['tab:now', 'tab:upcoming', 'tab:past'],
        ],
        'academics' => [
            'label'  => 'Academics',
            'route'  => '#/academics',
            'blocks' => [
                'heading'        => 'Page Heading & Breadcrumb',
                'tab:programmes' => 'Tab: Programmes Offered',
                'tab:faculty'    => 'Tab: Faculty',
                'tab:admission'  => 'Tab: Admission Enquiry',
                'sidebar-quick'  => 'Sidebar: Quick Links',
                'sidebar-help'   => 'Sidebar: Need Help Card',
            ],
            'tabs' => ['tab:programmes', 'tab:faculty', 'tab:admission'],
        ],
        'inclusion' => [
            'label'  => 'Inclusion & Rehab',
            'route'  => '#/inclusion',
            'blocks' => [
                'heading'        => 'Page Heading & Breadcrumb',
                'tab:services'   => 'Tab: VI / PWD / Rehab Students',
                'tab:vocational' => 'Tab: Vocational Activities',
                'sidebar-quick'  => 'Sidebar: Quick Links',
                'sidebar-help'   => 'Sidebar: Need Help Card',
            ],
            'tabs' => ['tab:services', 'tab:vocational'],
        ],
        'library' => [
            'label'  => 'Library (Granthalaya)',
            'route'  => '#/library',
            'blocks' => [
                'heading'       => 'Page Heading & Breadcrumb',
                'tab:sanskrit'  => 'Tab: Sanskrit Works',
                'tab:tamil'     => 'Tab: Tamil Music',
                'tab:elements'  => 'Tab: Musical Elements',
                'sidebar-quick' => 'Sidebar: Quick Links',
                'sidebar-help'  => 'Sidebar: Need Help Card',
            ],
            'tabs' => ['tab:sanskrit', 'tab:tamil', 'tab:elements'],
        ],
        'learn-swayam' => [
            'label'  => 'Learn-Swayam',
            'route'  => '#/learn-swayam',
            'blocks' => [
                'heading'         => 'Page Heading & Breadcrumb',
                'tab:modules'     => 'Tab: Modules',
                'tab:recordings'  => 'Tab: Recordings',
                'tab:lectures'    => 'Tab: Lectures / Demos',
                'tab:collections' => 'Tab: Collections',
                'sidebar-quick'   => 'Sidebar: Quick Links',
                'sidebar-help'    => 'Sidebar: Need Help Card',
            ],
            'tabs' => ['tab:modules', 'tab:recordings', 'tab:lectures', 'tab:collections'],
        ],
        'archives' => [
            'label'  => 'Archives',
            'route'  => '#/archives',
            'blocks' => [
                'heading'       => 'Page Heading & Breadcrumb',
                'works'         => 'Archives Explorer',
                'sidebar-quick' => 'Sidebar: Quick Links',
                'sidebar-help'  => 'Sidebar: Need Help Card',
            ],
            'tabs' => [],
        ],
        'publications' => [
            'label'  => 'Publications',
            'route'  => '#/publications',
            'blocks' => [
                'heading'       => 'Page Heading & Breadcrumb',
                'catalog'       => 'Publications Catalogue',
                'sidebar-quick' => 'Sidebar: Quick Links',
                'sidebar-help'  => 'Sidebar: Need Help Card',
            ],
            'tabs' => [],
        ],
        'facilities' => [
            'label'  => 'Facilities',
            'route'  => '#/facilities',
            'blocks' => [
                'heading'       => 'Page Heading & Breadcrumb',
                'tab:library'   => 'Tab: Library',
                'tab:lab'       => 'Tab: Musical Lab',
                'sidebar-quick' => 'Sidebar: Quick Links',
                'sidebar-help'  => 'Sidebar: Need Help Card',
            ],
            'tabs' => ['tab:library', 'tab:lab'],
        ],
        'gallery' => [
            'label'  => 'Gallery',
            'route'  => '#/gallery',
            'blocks' => [
                'heading'       => 'Page Heading & Breadcrumb',
                'filters'       => 'Category Filter Tabs',
                'sidebar-quick' => 'Sidebar: Quick Links',
                'sidebar-help'  => 'Sidebar: Need Help Card',
            ],
            'tabs' => [],
        ],
        'notifications' => [
            'label'  => 'Notifications',
            'route'  => '#/notifications',
            'blocks' => [
                'heading'         => 'Page Heading & Breadcrumb',
                'tab:events'      => 'Tab: Programmes & Events',
                'tab:releases'    => 'Tab: Learn-Swayam Releases',
                'tab:recruitment' => 'Tab: Recruitment',
                'tab:admissions'  => 'Tab: Admissions',
                'tab:tender'      => 'Tab: Tender',
                'tab:circulars'   => 'Tab: Circulars & News',
                'sidebar-quick'   => 'Sidebar: Quick Links',
                'sidebar-help'    => 'Sidebar: Need Help Card',
            ],
            'tabs' => ['tab:events', 'tab:releases', 'tab:recruitment', 'tab:admissions', 'tab:tender', 'tab:circulars'],
        ],
        'contact' => [
            'label'  => 'Contact Us',
            'route'  => '#/contact',
            'blocks' => [
                'heading'       => 'Page Heading & Breadcrumb',
                'tab:contact'   => 'Tab: Contact Us',
                'tab:feedback'  => 'Tab: Feedback',
                'sidebar-quick' => 'Sidebar: Quick Links',
                'sidebar-help'  => 'Sidebar: Need Help Card',
            ],
            'tabs' => ['tab:contact', 'tab:feedback'],
        ],
        'feedback' => [
            'label'  => 'Feedback',
            'route'  => '#/feedback',
            'blocks' => [
                'heading'       => 'Page Heading & Breadcrumb',
                'tab:contact'   => 'Tab: Contact Us',
                'tab:feedback'  => 'Tab: Feedback',
                'sidebar-quick' => 'Sidebar: Quick Links',
                'sidebar-help'  => 'Sidebar: Need Help Card',
            ],
            'tabs' => ['tab:contact', 'tab:feedback'],
        ],
        'donate' => [
            'label'  => 'Donate',
            'route'  => '#/donate',
            'blocks' => [
                'hero'         => 'Hero Left Intro & Photo',
                'impact'       => 'Your Gift in Action Band',
                'stories'      => 'Our Story & Assurance Band',
                'certificates' => 'Statutory Certificates Band',
                'faq'          => 'Donation FAQ Band',
            ],
            'tabs' => [],
        ],
        'sitemap' => [
            'label'  => 'Sitemap',
            'route'  => '#/sitemap',
            'blocks' => [
                'heading'       => 'Page Heading & Breadcrumb',
                'list'          => 'Sitemap Links List',
                'sidebar-quick' => 'Sidebar: Quick Links',
                'sidebar-help'  => 'Sidebar: Need Help Card',
            ],
            'tabs' => [],
        ],
        'policies' => [
            'label'  => 'Website Policies',
            'route'  => '#/policies',
            'blocks' => [
                'heading'       => 'Page Heading & Breadcrumb',
                'notice'        => 'Policies Note Banner',
                'a11y'          => 'Accessibility Statement',
                'copy'          => 'Copyright Policy',
                'priv'          => 'Privacy Policy',
                'upd'           => 'Update Policy',
                'sidebar-quick' => 'Sidebar: Quick Links',
                'sidebar-help'  => 'Sidebar: Need Help Card',
            ],
            'tabs' => [],
        ],
    ];
}

/**
 * Whitelisted field-level hide/remove keys.
 *
 * @return array
 */
function aamet_hidden_fields_whitelist() {
    $keys = [
        'identity.foot_about',
        'president.message',
    ];
    for ($i = 0; $i < 6; $i++) {
        $keys[] = 'guru.' . $i . '.bio';
        $keys[] = 'vision.' . $i;
        $keys[] = 'faculty.' . $i . '.qual';
    }
    for ($i = 0; $i < 8; $i++) {
        $keys[] = 'course.' . $i . '.dur';
    }
    foreach (['500', '1000', '2500', '5000', '10000', 'custom'] as $tier) {
        $keys[] = 'donation.impact.' . $tier;
    }
    return $keys;
}

/**
 * Sanitize incoming 'aamet_content' array before saving.
 * Strips empty strings and zero media IDs so blanks fall back to defaults.
 *
 * @param mixed $raw
 * @return array
 */
function aamet_sanitize_content_option($raw) {
    if (!is_array($raw)) {
        return [];
    }

    $clean = [];

    // Identity
    if (isset($raw['identity']) && is_array($raw['identity'])) {
        $id = $raw['identity'];
        foreach (['prayer_left', 'prayer_center', 'prayer_right', 'name_ta', 'name_en', 'name_hi', 'reg_ta', 'reg_en', 'website_label'] as $k) {
            if (isset($id[$k])) {
                $clean['identity'][$k] = trim(sanitize_text_field(wp_unslash($id[$k])));
            }
        }
        if (isset($id['address'])) {
            $clean['identity']['address'] = trim(sanitize_textarea_field(wp_unslash($id['address'])));
        }
        if (isset($id['website_url'])) {
            $url = trim(wp_unslash($id['website_url']));
            $clean['identity']['website_url'] = $url === '' ? '' : esc_url_raw($url);
        }
        if (isset($id['foot_about']) && is_array($id['foot_about'])) {
            foreach (['en', 'ta', 'hi'] as $l) {
                if (isset($id['foot_about'][$l])) {
                    $clean['identity']['foot_about'][$l] = trim(wp_kses_post(wp_unslash($id['foot_about'][$l])));
                }
            }
        }
    }

    // Contact
    if (isset($raw['contact']) && is_array($raw['contact'])) {
        $ct = $raw['contact'];
        foreach (['phone1', 'phone2', 'whatsapp', 'maps_query'] as $k) {
            if (isset($ct[$k])) {
                $clean['contact'][$k] = trim(sanitize_text_field(wp_unslash($ct[$k])));
            }
        }
        foreach (['email1', 'email2'] as $k) {
            if (isset($ct[$k])) {
                $clean['contact'][$k] = trim(sanitize_email(wp_unslash($ct[$k])));
            }
        }
        if (isset($ct['address'])) {
            $clean['contact']['address'] = trim(sanitize_textarea_field(wp_unslash($ct['address'])));
        }
    }

    // Social (6 rows)
    if (isset($raw['social']) && is_array($raw['social'])) {
        for ($i = 0; $i < 6; $i++) {
            if (isset($raw['social'][$i]) && is_array($raw['social'][$i])) {
                $row = $raw['social'][$i];
                $url = isset($row['url']) ? trim(wp_unslash($row['url'])) : '';
                $clean['social'][$i] = [
                    'url'  => $url === '' ? '' : esc_url_raw($url),
                    'live' => !empty($row['live']),
                ];
            }
        }
    }

    // President
    if (isset($raw['president']) && is_array($raw['president'])) {
        $pr = $raw['president'];
        if (isset($pr['name'])) {
            $clean['president']['name'] = trim(sanitize_text_field(wp_unslash($pr['name'])));
        }
        if (isset($pr['message']) && is_array($pr['message'])) {
            foreach (['en', 'ta', 'hi'] as $l) {
                if (isset($pr['message'][$l])) {
                    $clean['president']['message'][$l] = trim(wp_kses_post(wp_unslash($pr['message'][$l])));
                }
            }
        }
        if (isset($pr['photo'])) {
            $clean['president']['photo'] = absint($pr['photo']);
        }
    }

    // Gurus (6 rows)
    if (isset($raw['gurus']) && is_array($raw['gurus'])) {
        for ($i = 0; $i < 6; $i++) {
            if (isset($raw['gurus'][$i]) && is_array($raw['gurus'][$i])) {
                $g = $raw['gurus'][$i];
                if (isset($g['name'])) {
                    $clean['gurus'][$i]['name'] = trim(sanitize_text_field(wp_unslash($g['name'])));
                }
                if (isset($g['bio']) && is_array($g['bio'])) {
                    foreach (['en', 'ta', 'hi'] as $l) {
                        if (isset($g['bio'][$l])) {
                            $clean['gurus'][$i]['bio'][$l] = trim(wp_kses_post(wp_unslash($g['bio'][$l])));
                        }
                    }
                }
                if (isset($g['photo'])) {
                    $clean['gurus'][$i]['photo'] = absint($g['photo']);
                }
            }
        }
    }

    // Authorities (5 rows)
    if (isset($raw['authorities']) && is_array($raw['authorities'])) {
        for ($i = 0; $i < 5; $i++) {
            if (isset($raw['authorities'][$i]) && is_array($raw['authorities'][$i])) {
                $a = $raw['authorities'][$i];
                if (isset($a['name'])) {
                    $clean['authorities'][$i]['name'] = trim(sanitize_text_field(wp_unslash($a['name'])));
                }
                if (isset($a['role']) && is_array($a['role'])) {
                    foreach (['en', 'ta', 'hi'] as $l) {
                        if (isset($a['role'][$l])) {
                            $clean['authorities'][$i]['role'][$l] = trim(sanitize_text_field(wp_unslash($a['role'][$l])));
                        }
                    }
                }
                if (isset($a['photo'])) {
                    $clean['authorities'][$i]['photo'] = absint($a['photo']);
                }
            }
        }
    }

    // Courses (8 rows)
    if (isset($raw['courses']) && is_array($raw['courses'])) {
        for ($i = 0; $i < 8; $i++) {
            if (isset($raw['courses'][$i]) && is_array($raw['courses'][$i])) {
                $c = $raw['courses'][$i];
                if (isset($c['duration_eligibility']) && is_array($c['duration_eligibility'])) {
                    foreach (['en', 'ta', 'hi'] as $l) {
                        if (isset($c['duration_eligibility'][$l])) {
                            $clean['courses'][$i]['duration_eligibility'][$l] = trim(sanitize_text_field(wp_unslash($c['duration_eligibility'][$l])));
                        }
                    }
                }
                if (isset($c['img'])) {
                    $clean['courses'][$i]['img'] = absint($c['img']);
                }
            }
        }
    }

    // Faculty (6 rows)
    if (isset($raw['faculty']) && is_array($raw['faculty'])) {
        for ($i = 0; $i < 6; $i++) {
            if (isset($raw['faculty'][$i]) && is_array($raw['faculty'][$i])) {
                $f = $raw['faculty'][$i];
                foreach (['name', 'subject', 'qual'] as $k) {
                    if (isset($f[$k])) {
                        $clean['faculty'][$i][$k] = trim(sanitize_text_field(wp_unslash($f[$k])));
                    }
                }
                if (isset($f['photo'])) {
                    $clean['faculty'][$i]['photo'] = absint($f['photo']);
                }
            }
        }
    }

    // Vision (6 lines, 3 langs)
    if (isset($raw['vision']) && is_array($raw['vision'])) {
        for ($i = 0; $i < 6; $i++) {
            if (isset($raw['vision'][$i]) && is_array($raw['vision'][$i])) {
                foreach (['en', 'ta', 'hi'] as $l) {
                    if (isset($raw['vision'][$i][$l])) {
                        $clean['vision'][$i][$l] = trim(sanitize_text_field(wp_unslash($raw['vision'][$i][$l])));
                    }
                }
            }
        }
    }

    // Donation
    if (isset($raw['donation']) && is_array($raw['donation'])) {
        $dn = $raw['donation'];
        if (isset($dn['impact']) && is_array($dn['impact'])) {
            foreach (['500', '1000', '2500', '5000', '10000', 'custom'] as $tier) {
                if (isset($dn['impact'][$tier]) && is_array($dn['impact'][$tier])) {
                    foreach (['en', 'ta', 'hi'] as $l) {
                        if (isset($dn['impact'][$tier][$l])) {
                            $clean['donation']['impact'][$tier][$l] = trim(sanitize_text_field(wp_unslash($dn['impact'][$tier][$l])));
                        }
                    }
                }
            }
        }
        if (isset($dn['bank']) && is_array($dn['bank'])) {
            foreach (['payee', 'name', 'number', 'ifsc', 'branch', 'address', 'micr', 'swift', 'account_type'] as $k) {
                if (isset($dn['bank'][$k])) {
                    $clean['donation']['bank'][$k] = trim(sanitize_text_field(wp_unslash($dn['bank'][$k])));
                }
            }
        }
        if (isset($dn['vpa'])) {
            $clean['donation']['vpa'] = trim(sanitize_text_field(wp_unslash($dn['vpa'])));
        }
        if (isset($dn['qr_image'])) {
            $clean['donation']['qr_image'] = absint($dn['qr_image']);
        }
        if (isset($dn['qr_mode'])) {
            $qm = sanitize_key(wp_unslash($dn['qr_mode']));
            if ($qm === 'dynamic') {
                $qm = 'smart';
            }
            $clean['donation']['qr_mode'] = in_array($qm, ['smart', 'static'], true) ? $qm : 'smart';
        }
    }

    // Hero (3 slides)
    if (isset($raw['hero']) && is_array($raw['hero'])) {
        for ($i = 0; $i < 3; $i++) {
            if (isset($raw['hero'][$i]) && is_array($raw['hero'][$i])) {
                $h = $raw['hero'][$i];
                if (isset($h['tag']) && is_array($h['tag'])) {
                    foreach (['en', 'ta', 'hi'] as $l) {
                        if (isset($h['tag'][$l])) {
                            $clean['hero'][$i]['tag'][$l] = trim(sanitize_text_field(wp_unslash($h['tag'][$l])));
                        }
                    }
                }
                if (isset($h['image'])) {
                    $clean['hero'][$i]['image'] = absint($h['image']);
                }
            }
        }
    }

    // Page Controls (per-page typography scale 80-130 + whitelisted hidden blocks)
    $pc_schema = aamet_page_controls_schema();
    if (isset($raw['page_controls']) && is_array($raw['page_controls'])) {
        foreach ($pc_schema as $pid => $meta) {
            if (empty($raw['page_controls'][$pid]) || !is_array($raw['page_controls'][$pid])) {
                continue;
            }
            $row = $raw['page_controls'][$pid];
            $clamp = function ($val) {
                $n = absint($val);
                if ($n < 80 || $n > 130) {
                    $n = $n === 0 ? 100 : max(80, min(130, $n));
                }
                return $n;
            };
            $h_val = isset($row['h']) ? $clamp($row['h']) : 100;
            $b_val = isset($row['b']) ? $clamp($row['b']) : 100;
            $s_val = isset($row['s']) ? $clamp($row['s']) : 100;

            $hide_clean = [];
            if (!empty($row['hide']) && is_array($row['hide'])) {
                foreach ($meta['blocks'] as $bkey => $_blabel) {
                    if (!empty($row['hide'][$bkey])) {
                        $hide_clean[$bkey] = true;
                    }
                }
            }
            // Guard: a tabbed page can never hide ALL of its tabs — keep at least one
            if (!empty($meta['tabs'])) {
                $visible_tabs = 0;
                foreach ($meta['tabs'] as $tkey) {
                    if (empty($hide_clean[$tkey])) {
                        $visible_tabs++;
                    }
                }
                if ($visible_tabs === 0) {
                    unset($hide_clean[$meta['tabs'][0]]);
                }
            }

            if ($h_val !== 100 || $b_val !== 100 || $s_val !== 100 || !empty($hide_clean)) {
                $entry = ['h' => $h_val, 'b' => $b_val, 's' => $s_val];
                if (!empty($hide_clean)) {
                    $entry['hide'] = $hide_clean;
                }
                $clean['page_controls'][$pid] = $entry;
            }
        }
    }

    // Global Type Sizes (Masthead & Reg. No. captions, 80-130%, default 100)
    $ts_keys = ['mast_ta', 'mast_en', 'mast_hi', 'reg'];
    if (isset($raw['type_sizes']) && is_array($raw['type_sizes'])) {
        $ts_clean = [];
        foreach ($ts_keys as $tk) {
            if (!isset($raw['type_sizes'][$tk])) {
                continue;
            }
            $n = absint($raw['type_sizes'][$tk]);
            if ($n < 80 || $n > 130) {
                $n = $n === 0 ? 100 : max(80, min(130, $n));
            }
            if ($n !== 100) {
                $ts_clean[$tk] = $n;
            }
        }
        if (!empty($ts_clean)) {
            $clean['type_sizes'] = $ts_clean;
        }
    }

    // Global Title Colors, Shadows, Weights & Fonts
    $ts_defs    = aamet_title_styles_defaults();
    $ts_weights = [400, 500, 600, 700, 800, 900];
    if (isset($raw['title_styles']) && is_array($raw['title_styles'])) {
        $ts_out = [];
        foreach (['home', 'inner', 'site'] as $grp) {
            if (empty($raw['title_styles'][$grp]) || !is_array($raw['title_styles'][$grp])) {
                continue;
            }
            foreach ($ts_defs[$grp] as $ek => $def) {
                $row = $raw['title_styles'][$grp][$ek] ?? null;
                if (!is_array($row)) continue;
                $entry = [];
                if (isset($def['c'])) {
                    $c = isset($row['c']) ? sanitize_hex_color((string) $row['c']) : '';
                    if ($c && strtoupper($c) !== strtoupper($def['c'])) {
                        $entry['c'] = strtoupper($c);
                    }
                }
                if (isset($def['sh'])) {
                    $sh = isset($row['sh']) ? max(0, min(100, (int) $row['sh'])) : (int) $def['sh'];
                    if ($sh !== (int) $def['sh']) {
                        $entry['sh'] = $sh;
                    }
                }
                if (isset($def['w'])) {
                    $w = isset($row['w']) ? (int) $row['w'] : (int) $def['w'];
                    if (in_array($w, $ts_weights, true) && $w !== (int) $def['w']) {
                        $entry['w'] = $w;
                    }
                }
                if (isset($def['f'])) {
                    $allowed_fonts = aamet_title_style_allowed_fonts($grp, $ek);
                    $f = isset($row['f']) ? sanitize_text_field((string) $row['f']) : '';
                    if ($f !== '' && in_array($f, $allowed_fonts, true) && $f !== $def['f']) {
                        $entry['f'] = $f;
                    }
                }
                if (!empty($entry)) {
                    $ts_out[$grp][$ek] = $entry;
                }
            }
        }
        if (!empty($ts_out)) {
            $clean['title_styles'] = $ts_out;
        }
    }

    // Field-level text removals (whitelisted keys only)
    $hf_allowed = aamet_hidden_fields_whitelist();
    if (isset($raw['hidden_fields']) && is_array($raw['hidden_fields'])) {
        foreach ($hf_allowed as $fkey) {
            if (!empty($raw['hidden_fields'][$fkey])) {
                $clean['hidden_fields'][$fkey] = true;
            }
        }
    }

    return aamet_strip_empty_values($clean);
}

/**
 * Returns the merged content array:
 * $defaults <- array_replace_recursive <- $saved,
 * with attachment IDs converted to URLs and structured edits synced to dict.
 *
 * @return array
 */
function aamet_get_content() {
    $defaults = aamet_content_defaults();
    $saved    = get_option('aamet_content', []);
    if (!is_array($saved)) {
        $saved = [];
    }

    $content = array_replace_recursive($defaults, $saved);

    // Resolve stored attachment IDs to URLs; fallback to default if attachment deleted/invalid
    foreach (aamet_media_field_paths() as $path) {
        $val = aamet_arr_get($content, $path);
        if (is_int($val) || (is_string($val) && ctype_digit($val))) {
            $id  = (int) $val;
            $url = $id > 0 ? wp_get_attachment_url($id) : false;
            if ($url) {
                aamet_arr_set($content, $path, $url);
            } else {
                $defVal = aamet_arr_get($defaults, $path);
                aamet_arr_set($content, $path, $defVal !== null ? $defVal : '');
            }
        }
    }

    // Sync structured editable fields into $content['dict'] so single source of truth holds
    foreach (['en', 'ta', 'hi'] as $l) {
        $content['dict'][$l]['footAbout'] = $content['identity']['foot_about'][$l];

        for ($i = 0; $i < 6; $i++) {
            $content['dict'][$l]['v' . ($i + 1)] = $content['vision'][$i][$l];
        }

        $impactMap = [
            '500'    => 'dnL500',
            '1000'   => 'dnL1000',
            '2500'   => 'dnL2500',
            '5000'   => 'dnL5000',
            '10000'  => 'dnL10000',
            'custom' => 'dnLCustom',
        ];
        foreach ($impactMap as $tier => $dictKey) {
            $content['dict'][$l][$dictKey] = $content['donation']['impact'][$tier][$l];
        }

        for ($i = 0; $i < 3; $i++) {
            $content['dict'][$l]['heroTag' . ($i + 1)] = $content['hero'][$i]['tag'][$l];
        }

        for ($i = 0; $i < 5; $i++) {
            $key = $content['authorities'][$i]['key'];
            $content['dict'][$l][$key] = $content['authorities'][$i]['role'][$l];
        }
    }

    if (!isset($content['page_controls']) || !is_array($content['page_controls'])) {
        $content['page_controls'] = [];
    }
    if (!isset($content['hidden_fields']) || !is_array($content['hidden_fields'])) {
        $content['hidden_fields'] = [];
    }
    $ts_raw = (isset($content['type_sizes']) && is_array($content['type_sizes'])) ? $content['type_sizes'] : [];
    $content['type_sizes'] = [
        'mast_ta' => isset($ts_raw['mast_ta']) ? max(80, min(130, (int) $ts_raw['mast_ta'])) : 100,
        'mast_en' => isset($ts_raw['mast_en']) ? max(80, min(130, (int) $ts_raw['mast_en'])) : 100,
        'mast_hi' => isset($ts_raw['mast_hi']) ? max(80, min(130, (int) $ts_raw['mast_hi'])) : 100,
        'reg'     => isset($ts_raw['reg'])     ? max(80, min(130, (int) $ts_raw['reg']))     : 100,
    ];

    $tstyle_defs    = aamet_title_styles_defaults();
    $tstyle_raw     = (isset($content['title_styles']) && is_array($content['title_styles'])) ? $content['title_styles'] : [];
    $tstyle_weights = [400, 500, 600, 700, 800, 900];
    $tstyle_out     = [];
    foreach (['home', 'inner', 'site'] as $grp) {
        foreach ($tstyle_defs[$grp] as $ek => $def) {
            $row = (isset($tstyle_raw[$grp][$ek]) && is_array($tstyle_raw[$grp][$ek])) ? $tstyle_raw[$grp][$ek] : [];
            $item = [];
            if (isset($def['c'])) {
                $c = !empty($row['c']) ? sanitize_hex_color((string) $row['c']) : '';
                $item['c'] = $c ? strtoupper($c) : $def['c'];
            }
            if (isset($def['sh'])) {
                $item['sh'] = isset($row['sh']) ? max(0, min(100, (int) $row['sh'])) : (int) $def['sh'];
            }
            if (isset($def['w'])) {
                $w = isset($row['w']) ? (int) $row['w'] : (int) $def['w'];
                $item['w'] = in_array($w, $tstyle_weights, true) ? $w : (int) $def['w'];
            }
            if (isset($def['f'])) {
                $allowed_fonts = aamet_title_style_allowed_fonts($grp, $ek);
                $f = isset($row['f']) ? (string) $row['f'] : '';
                $item['f'] = in_array($f, $allowed_fonts, true) ? $f : $def['f'];
            }
            $tstyle_out[$grp][$ek] = $item;
        }
    }
    $content['title_styles'] = $tstyle_out;

    return $content;
}

/**
 * Script-safe curated font allowlists for Page Controls.
 */
function aamet_font_allowlists() {
    return [
        'latin' => ['Source Serif 4', 'Playfair Display', 'Cinzel', 'Merriweather', 'Lora', 'EB Garamond', 'Inter'],
        'tamil' => ['Noto Serif Tamil', 'Noto Sans Tamil', 'Catamaran', 'Hind Madurai', 'Arima Madurai'],
        'deva'  => ['Noto Serif Devanagari', 'Noto Sans Devanagari', 'Tiro Devanagari Hindi', 'Hind', 'Mukta'],
        'body'  => ['Inter', 'Noto Sans', 'Mukta', 'Hind', 'System UI'],
    ];
}

/**
 * Script bucket for a given title_styles group + element key.
 */
function aamet_title_style_script($grp, $ek) {
    if ($grp === 'site' && $ek === 'body') {
        return 'body';
    }
    if (in_array($ek, ['ta', 'mottos'], true)) {
        return 'tamil';
    }
    if ($ek === 'hi') {
        return 'deva';
    }
    return 'latin';
}

/**
 * Allowed font families for a title_styles row.
 */
function aamet_title_style_allowed_fonts($grp, $ek) {
    $lists = aamet_font_allowlists();
    $bucket = aamet_title_style_script($grp, $ek);
    return $lists[$bucket] ?? $lists['latin'];
}

/**
 * Default per-element title colors, shadow strengths (0-100), weights, and fonts.
 */
function aamet_title_styles_defaults() {
    return [
        'home' => [
            'ta'    => ['c' => '#E7C978', 'sh' => 80, 'w' => 800, 'f' => 'Noto Serif Tamil'],
            'en'    => ['c' => '#FFF4DE', 'sh' => 80, 'w' => 800, 'f' => 'Cinzel'],
            'hi'    => ['c' => '#E7C978', 'sh' => 80, 'w' => 800, 'f' => 'Noto Serif Devanagari'],
            'reg_l' => ['c' => '#FFF4DE', 'sh' => 0,  'w' => 600, 'f' => 'Inter'],
            'reg_n' => ['c' => '#FFFFFF', 'sh' => 0,  'w' => 700, 'f' => 'Inter'],
        ],
        'inner' => [
            'mottos' => ['c' => '#1E4FA3', 'sh' => 0, 'w' => 700, 'f' => 'Noto Sans Tamil'],
            'ta'     => ['c' => '#F0B429', 'sh' => 0, 'w' => 700, 'f' => 'Noto Sans Tamil'],
            'en'     => ['c' => '#14265C', 'sh' => 0, 'w' => 700, 'f' => 'Source Serif 4'],
            'hi'     => ['c' => '#F0B429', 'sh' => 0, 'w' => 700, 'f' => 'Noto Sans Devanagari'],
            'reg_l'  => ['c' => '#14265C', 'sh' => 0, 'w' => 600, 'f' => 'Inter'],
            'reg_n'  => ['c' => '#F0B429', 'sh' => 0, 'w' => 700, 'f' => 'Inter'],
        ],
        'site' => [
            'body'     => ['w' => 400, 'f' => 'Inter'],
            'headings' => ['w' => 700, 'f' => 'Source Serif 4'],
        ],
    ];
}
