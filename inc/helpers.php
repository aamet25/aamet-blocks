<?php
/**
 * Helper functions and Trust identity constants for AAMET Blocks theme.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Current language code ('en', 'ta', 'hi') via Polylang when active.
 */
function aamet_current_lang() {
    if (function_exists('pll_current_language')) {
        $lang = pll_current_language('slug');
        if (in_array($lang, ['en', 'ta', 'hi'], true)) {
            return $lang;
        }
    }
    return 'en';
}

/**
 * Resolve a localized string array ['en' => ..., 'ta' => ..., 'hi' => ...] with fallback to English.
 */
function aamet_pick_lang($val, $lang = null) {
    if (!is_array($val)) {
        return (string) $val;
    }
    $lang = $lang ?: aamet_current_lang();
    if (!empty($val[$lang])) {
        return (string) $val[$lang];
    }
    return isset($val['en']) ? (string) $val['en'] : '';
}

/**
 * Trust identity merged from saved Trust Content option (aamet_content) + defaults.
 */
function aamet_get_identity() {
    $img_uri = get_template_directory_uri() . '/assets/img';
    $defaults = [
        'name_en'       => 'ARUTGURU ACCHUTHADASAR MUSICAL AND EDUCATIONAL TRUST',
        'name_ta'       => 'அருட்குரு அச்சுததாசர் இசை மற்றும் கல்வி அறக்கட்டளை',
        'name_hi'       => 'अरुत्गुरु अच्चुतदासर संगीत एवं शैक्षिक ट्रस्ट',
        'prayer_left'   => 'அன்பே சிவம்!',
        'prayer_center' => 'அருளே ஆனந்தம்!',
        'prayer_right'  => 'ஒளியே ஜோதி!',
        'reg_ta'        => 'பதிவு எண்: 1751/2025',
        'reg_en'        => 'Reg. No. 1751/2025',
        'logo_ta'       => $img_uri . '/brand/logo.png',
        'logo_en'       => $img_uri . '/brand/emblem.png',
        'address'       => "No. 30, 2nd Main Road, Avvai Nagar,\nLawspet, Puducherry – 605 008",
        'website_url'   => 'https://www.aametngopy.org.in',
        'website_label' => 'www.aametngopy.org.in',
        'foot_about'    => 'A public charitable trust in Puducherry dedicated to free Carnatic and Tamil music education, VI/PWD inclusion and rehabilitation, and Tamil–Sanskrit musical heritage.',
    ];

    if (function_exists('aamet_get_content')) {
        $content = aamet_get_content();
        $id      = isset($content['identity']) && is_array($content['identity']) ? $content['identity'] : [];
        foreach ($defaults as $k => $v) {
            if (!isset($id[$k])) {
                continue;
            }
            if ($k === 'foot_about') {
                $picked = aamet_pick_lang($id[$k]);
                if ($picked !== '') {
                    $defaults[$k] = $picked;
                }
            } elseif (is_string($id[$k]) && $id[$k] !== '') {
                $defaults[$k] = $id[$k];
            }
        }
    }

    return $defaults;
}

function aamet_get_contact() {
    $defaults = [
        'phone1'     => '+91 97894 40664',
        'phone2'     => '+91 95978 57710',
        'whatsapp'   => '+91 73586 97514',
        'email1'     => 'aamet2025@gmail.com',
        'email2'     => 'aamtms@gmail.com',
        'maps_query' => 'No. 30, 2nd Main Road, Avvai Nagar, Lawspet, Puducherry 605008',
    ];

    if (function_exists('aamet_get_content')) {
        $content = aamet_get_content();
        $ct      = isset($content['contact']) && is_array($content['contact']) ? $content['contact'] : [];
        foreach ($defaults as $k => $v) {
            if (isset($ct[$k]) && is_string($ct[$k]) && $ct[$k] !== '') {
                $defaults[$k] = $ct[$k];
            }
        }
    }

    return $defaults;
}

function aamet_get_social_links() {
    $ct = aamet_get_contact();
    $wa_digits = preg_replace('/\D+/', '', $ct['whatsapp']);
    $wa_url = $wa_digits ? 'https://wa.me/' . $wa_digits : '#';

    if (function_exists('aamet_get_content')) {
        $content = aamet_get_content();
        $social  = isset($content['social']) && is_array($content['social']) ? $content['social'] : [];
        if (!empty($social)) {
            $out     = [];
            $has_wa  = false;
            foreach ($social as $s) {
                if (!is_array($s) || empty($s['id'])) {
                    continue;
                }
                if ($s['id'] === 'whatsapp') {
                    $has_wa = true;
                }
                $url     = isset($s['url']) ? trim((string) $s['url']) : '';
                $pending = empty($s['live']) || $url === '';
                $out[]   = [
                    'id'      => $s['id'],
                    'label'   => $s['label'] ?? ucfirst($s['id']),
                    'brand'   => $s['brand'] ?? 'var(--navy)',
                    'url'     => $pending ? '#' : $url,
                    'pending' => $pending,
                ];
            }
            if (!$has_wa) {
                $out[] = [
                    'id'      => 'whatsapp',
                    'label'   => 'WhatsApp',
                    'brand'   => 'var(--wa)',
                    'url'     => $wa_url,
                    'pending' => empty($wa_digits),
                ];
            }
            return $out;
        }
    }

    return [
        ['id' => 'youtube',   'label' => 'YouTube',   'brand' => 'var(--yt)', 'url' => 'https://www.youtube.com/@AAMET-NGO', 'pending' => false],
        ['id' => 'instagram', 'label' => 'Instagram', 'brand' => 'var(--ig)', 'url' => 'https://www.instagram.com/aamet_ngo/', 'pending' => false],
        ['id' => 'facebook',  'label' => 'Facebook',  'brand' => 'var(--fb)', 'url' => 'https://www.facebook.com/profile.php?id=61595640925711', 'pending' => false],
        ['id' => 'twitter',   'label' => 'X',         'brand' => 'var(--xx)', 'url' => '#', 'pending' => true],
        ['id' => 'telegram',  'label' => 'Telegram',  'brand' => 'var(--tg)', 'url' => '#', 'pending' => true],
        ['id' => 'linkedin',  'label' => 'LinkedIn',  'brand' => 'var(--li)', 'url' => '#', 'pending' => true],
        ['id' => 'whatsapp',  'label' => 'WhatsApp',  'brand' => 'var(--wa)', 'url' => $wa_url, 'pending' => empty($wa_digits)],
    ];
}

/**
 * Format registration caption cleanly with bold registration number.
 */
function aamet_format_reg_html($str) {
    $safe = esc_html($str);
    return preg_replace('/(\d+\/\d+)/', '<b>$1</b>', $safe, 1);
}

/**
 * Render Polylang language switcher styled as .langseg pill buttons.
 */
function aamet_render_lang_switcher() {
    $cur = aamet_current_lang();
    if (function_exists('pll_the_languages')) {
        $langs = pll_the_languages(['raw' => 1, 'hide_if_empty' => 0]);
        if (is_array($langs) && !empty($langs)) {
            $by_slug = [];
            foreach ($langs as $item) {
                $s = $item['slug'] ?? '';
                if (in_array($s, ['en', 'ta', 'hi'], true)) {
                    $by_slug[$s] = $item;
                }
            }
            if (!empty($by_slug)) {
                $out = '<div class="langseg pll-switcher" role="group" aria-label="Language">';
                foreach (['en', 'ta', 'hi'] as $slug) {
                    if (empty($by_slug[$slug])) {
                        continue;
                    }
                    $item    = $by_slug[$slug];
                    $url     = $item['url'] ?? '#';
                    $pressed = !empty($item['current_lang']) ? 'true' : 'false';
                    $cls     = $slug === 'ta' ? 'ta' : ($slug === 'hi' ? 'hi' : '');
                    if (!empty($item['current_lang'])) {
                        $cls = trim($cls . ' current-lang');
                    }
                    $label = $slug === 'ta' ? 'தமிழ்' : ($slug === 'hi' ? 'हिन्दी' : 'English');
                    $out .= sprintf(
                        '<a href="%s" class="%s" lang="%s" hreflang="%s" aria-pressed="%s">%s</a>',
                        esc_url($url),
                        esc_attr($cls),
                        esc_attr($slug),
                        esc_attr($slug),
                        esc_attr($pressed),
                        esc_html($label)
                    );
                }
                $out .= '</div>';
                return $out;
            }
        }
    }

    // Fallback when Polylang is not yet active
    $items = [
        'en' => ['label' => 'English', 'cls' => ''],
        'ta' => ['label' => 'தமிழ்',   'cls' => 'ta'],
        'hi' => ['label' => 'हिन्दी',  'cls' => 'hi'],
    ];
    $out = '<div class="langseg" role="group" aria-label="Language">';
    foreach ($items as $slug => $meta) {
        $pressed = ($cur === $slug) ? 'true' : 'false';
        $url = add_query_arg('lang', $slug, home_url('/'));
        $out .= sprintf(
            '<a href="%s" class="%s" lang="%s" aria-pressed="%s">%s</a>',
            esc_url($url),
            esc_attr($meta['cls']),
            esc_attr($slug),
            esc_attr($pressed),
            esc_html($meta['label'])
        );
    }
    $out .= '</div>';
    return $out;
}

/**
 * Resolve a localized page URL from its English slug via Polylang.
 */
function aamet_page_url($en_slug, $fallback_path = '') {
    $lang = aamet_current_lang();
    $page = get_page_by_path($en_slug);
    if ($page && function_exists('pll_get_post')) {
        $tr_id = pll_get_post($page->ID, $lang);
        if ($tr_id && get_post_status($tr_id) === 'publish') {
            $url = get_permalink($tr_id);
            if ($url) {
                return $url;
            }
        }
    }
    if ($page && get_post_status($page->ID) === 'publish') {
        $url = get_permalink($page->ID);
        if ($url) {
            return $url;
        }
    }
    $path = $fallback_path !== '' ? $fallback_path : '/' . trim($en_slug, '/') . '/';
    if ($lang !== 'en') {
        $segs = array_filter(explode('/', trim($path, '/')));
        $suffixed = implode('/', array_map(static function ($s) use ($lang) {
            return $s . '-' . $lang;
        }, $segs));
        return home_url('/' . $lang . '/' . $suffixed . '/');
    }
    return home_url($path);
}

/**
 * Fallback navigation markup matching the approved AAMET reference structure.
 */
function aamet_nav_fallback() {
    $lang  = aamet_current_lang();
    $home  = function_exists('pll_home_url') ? pll_home_url($lang) : home_url('/');
    $caret = '<span class="caret" data-act="dd" aria-hidden="true"><svg class="ic car"><use href="#i-car"/></svg></span>';
    $home_lbl = aamet_pick_lang(['en' => 'Home', 'ta' => 'முகப்பு', 'hi' => 'होम'], $lang);
    echo '<li class="' . (is_front_page() ? 'active' : '') . '"><a class="top" href="' . esc_url($home) . '"' . (is_front_page() ? ' aria-current="page"' : '') . '>' . esc_html($home_lbl) . '</a></li>';

    $about_lbl = aamet_pick_lang(['en' => 'About Us', 'ta' => 'எங்களைப் பற்றி', 'hi' => 'हमारे बारे में'], $lang);
    $bio_lbl   = aamet_pick_lang(['en' => 'Biography — Guru Lineage', 'ta' => 'வாழ்க்கை வரலாறு — குரு பரம்பரை', 'hi' => 'जीवन परिचय — गुरु परंपरा'], $lang);
    $auth_lbl  = aamet_pick_lang(['en' => 'Authorities', 'ta' => 'நிர்வாகிகள்', 'hi' => 'पदाधिकारी'], $lang);
    $vis_lbl   = aamet_pick_lang(['en' => 'Vision & Mission', 'ta' => 'பார்வை & பணி', 'hi' => 'दृष्टि एवं मिशन'], $lang);

    echo '<li><a class="top" href="' . esc_url(aamet_page_url('about')) . '"><span>' . esc_html($about_lbl) . '</span>' . $caret . '</a><div class="ddp">'
        . '<a href="' . esc_url(aamet_page_url('about')) . '"><svg class="ic"><use href="#i-user"/></svg>' . esc_html($bio_lbl) . '</a>'
        . '<a href="' . esc_url(aamet_page_url('about/authorities', '/about/authorities/')) . '"><svg class="ic"><use href="#i-users"/></svg>' . esc_html($auth_lbl) . '</a>'
        . '<a href="' . esc_url(aamet_page_url('about/vision', '/about/vision/')) . '"><svg class="ic"><use href="#i-lotus"/></svg>' . esc_html($vis_lbl) . '</a>'
        . '</div></li>';

    $act_lbl  = aamet_pick_lang(['en' => 'Activities', 'ta' => 'செயல்பாடுகள்', 'hi' => 'गतिविधियाँ'], $lang);
    $now_lbl  = aamet_pick_lang(['en' => 'Happening Now', 'ta' => 'தற்போது நடைபெறுபவை', 'hi' => 'वर्तमान गतिविधियाँ'], $lang);
    $up_lbl   = aamet_pick_lang(['en' => 'Upcoming', 'ta' => 'வரவிருப்பவை', 'hi' => 'आगामी'], $lang);
    $past_lbl = aamet_pick_lang(['en' => 'Past Activities', 'ta' => 'முந்தைய செயல்பாடுகள்', 'hi' => 'पिछली गतिविधियाँ'], $lang);

    echo '<li><a class="top" href="' . esc_url(aamet_page_url('activities')) . '"><span>' . esc_html($act_lbl) . '</span>' . $caret . '</a><div class="ddp">'
        . '<a href="' . esc_url(aamet_page_url('activities')) . '"><svg class="ic"><use href="#i-bolt"/></svg>' . esc_html($now_lbl) . '</a>'
        . '<a href="' . esc_url(aamet_page_url('activities/upcoming', '/activities/upcoming/')) . '"><svg class="ic"><use href="#i-cal"/></svg>' . esc_html($up_lbl) . '</a>'
        . '<a href="' . esc_url(aamet_page_url('activities/past', '/activities/past/')) . '"><svg class="ic"><use href="#i-archive"/></svg>' . esc_html($past_lbl) . '</a>'
        . '</div></li>';

    $acad_lbl = aamet_pick_lang(['en' => 'Academics', 'ta' => 'கல்வி', 'hi' => 'शैक्षणिक'], $lang);
    $prog_lbl = aamet_pick_lang(['en' => 'Programmes Offered', 'ta' => 'பாடத்திட்டங்கள்', 'hi' => 'पाठ्यक्रम'], $lang);
    $fac_lbl  = aamet_pick_lang(['en' => 'Faculty', 'ta' => 'ஆசிரியர்கள்', 'hi' => 'संकाय'], $lang);
    $adm_lbl  = aamet_pick_lang(['en' => 'Admission Enquiry', 'ta' => 'சேர்க்கை விசாரணை', 'hi' => 'प्रवेश पूछताछ'], $lang);

    echo '<li><a class="top" href="' . esc_url(aamet_page_url('academics')) . '"><span>' . esc_html($acad_lbl) . '</span>' . $caret . '</a><div class="ddp">'
        . '<a href="' . esc_url(aamet_page_url('academics')) . '"><svg class="ic"><use href="#i-book"/></svg>' . esc_html($prog_lbl) . '</a>'
        . '<a href="' . esc_url(aamet_page_url('academics/faculty', '/academics/faculty/')) . '"><svg class="ic"><use href="#i-users"/></svg>' . esc_html($fac_lbl) . '</a>'
        . '<a href="' . esc_url(aamet_page_url('academics/admission', '/academics/admission/')) . '"><svg class="ic"><use href="#i-grad"/></svg>' . esc_html($adm_lbl) . '</a>'
        . '</div></li>';

    $inc_lbl = aamet_pick_lang(['en' => 'Inclusion & Rehab', 'ta' => 'உள்ளடக்கம் & மறுவாழ்வு', 'hi' => 'समावेशन एवं पुनर्वास'], $lang);
    $svc_lbl = aamet_pick_lang(['en' => 'VI / PWD / Rehabilitation Students', 'ta' => 'பார்வையற்ற / மாற்றுத்திறனாளி / மறுவாழ்வு மாணவர்கள்', 'hi' => 'दृष्टिबाधित / दिव्यांग / पुनर्वास छात्र'], $lang);
    $voc_lbl = aamet_pick_lang(['en' => 'Vocational Activities with Music', 'ta' => 'இசையுடன் தொழில் பயிற்சி', 'hi' => 'संगीत के साथ व्यावसायिक गतिविधियाँ'], $lang);

    echo '<li><a class="top" href="' . esc_url(aamet_page_url('inclusion')) . '"><span>' . esc_html($inc_lbl) . '</span>' . $caret . '</a><div class="ddp">'
        . '<a href="' . esc_url(aamet_page_url('inclusion')) . '"><svg class="ic"><use href="#i-wheel"/></svg>' . esc_html($svc_lbl) . '</a>'
        . '<a href="' . esc_url(aamet_page_url('inclusion/vocational', '/inclusion/vocational/')) . '"><svg class="ic"><use href="#i-hand"/></svg>' . esc_html($voc_lbl) . '</a>'
        . '</div></li>';

    $her_lbl = aamet_pick_lang(['en' => 'Heritage & Archives', 'ta' => 'பாரம்பரியம் & காப்பகம்', 'hi' => 'विरासत एवं अभिलेखागार'], $lang);
    $lib_lbl = aamet_pick_lang(['en' => 'Library', 'ta' => 'நூலகம்', 'hi' => 'पुस्तकालय'], $lang);
    $sw_lbl  = aamet_pick_lang(['en' => 'Learn-Swayam', 'ta' => 'சுய கற்றல்', 'hi' => 'लर्न-स्वयं'], $lang);
    $arc_lbl = aamet_pick_lang(['en' => 'Archives', 'ta' => 'காப்பகம்', 'hi' => 'अभिलेखागार'], $lang);
    $pub_lbl = aamet_pick_lang(['en' => 'Publications', 'ta' => 'வெளியீடுகள்', 'hi' => 'प्रकाशन'], $lang);

    echo '<li><a class="top" href="' . esc_url(aamet_page_url('library')) . '"><span>' . esc_html($her_lbl) . '</span>' . $caret . '</a><div class="ddp">'
        . '<a href="' . esc_url(aamet_page_url('library')) . '"><svg class="ic"><use href="#i-book"/></svg>' . esc_html($lib_lbl) . '</a>'
        . '<a href="' . esc_url(aamet_page_url('learn-swayam')) . '"><svg class="ic"><use href="#i-bookopen"/></svg>' . esc_html($sw_lbl) . '</a>'
        . '<a href="' . esc_url(aamet_page_url('archives')) . '"><svg class="ic"><use href="#i-archive"/></svg>' . esc_html($arc_lbl) . '</a>'
        . '<a href="' . esc_url(aamet_page_url('publications')) . '"><svg class="ic"><use href="#i-news"/></svg>' . esc_html($pub_lbl) . '</a>'
        . '</div></li>';

    echo '<li><a class="top" href="' . esc_url(home_url('/facilities/')) . '"><span>Facilities</span>' . $caret . '</a><div class="ddp">'
        . '<a href="' . esc_url(home_url('/facilities/#library')) . '"><svg class="ic"><use href="#i-book"/></svg>Library</a>'
        . '<a href="' . esc_url(home_url('/facilities/#lab')) . '"><svg class="ic"><use href="#i-music"/></svg>Musical Lab</a>'
        . '</div></li>';

    echo '<li><a class="top" href="' . esc_url(home_url('/gallery/')) . '"><span>Gallery</span>' . $caret . '</a><div class="ddp">'
        . '<a href="' . esc_url(home_url('/gallery/?cat=pooja')) . '"><svg class="ic"><use href="#i-lotus"/></svg>Guru Pooja / Swathi Pooja</a>'
        . '<a href="' . esc_url(home_url('/gallery/?cat=govt')) . '"><svg class="ic"><use href="#i-scales"/></svg>Government Functions</a>'
        . '<a href="' . esc_url(home_url('/gallery/?cat=local')) . '"><svg class="ic"><use href="#i-users"/></svg>Local Functions</a>'
        . '</div></li>';

    echo '<li><a class="top" href="' . esc_url(home_url('/notifications/')) . '"><span>Notifications</span>' . $caret . '</a><div class="ddp">'
        . '<a href="' . esc_url(home_url('/notifications/#events')) . '"><svg class="ic"><use href="#i-cal"/></svg>Programmes &amp; Events</a>'
        . '<a href="' . esc_url(home_url('/notifications/#releases')) . '"><svg class="ic"><use href="#i-headphones"/></svg>Learn-Swayam Releases</a>'
        . '<a href="' . esc_url(home_url('/notifications/#recruitment')) . '"><svg class="ic"><use href="#i-brief"/></svg>Recruitment</a>'
        . '<a href="' . esc_url(home_url('/notifications/#admissions')) . '"><svg class="ic"><use href="#i-grad"/></svg>Admissions</a>'
        . '<a href="' . esc_url(home_url('/notifications/#tender')) . '"><svg class="ic"><use href="#i-file"/></svg>Tender</a>'
        . '<a href="' . esc_url(home_url('/notifications/#circulars')) . '"><svg class="ic"><use href="#i-news"/></svg>Circulars &amp; News</a>'
        . '</div></li>';

    echo '<li><a class="top" href="' . esc_url(home_url('/contact/')) . '"><span>Contact</span>' . $caret . '</a><div class="ddp">'
        . '<a href="' . esc_url(home_url('/contact/')) . '"><svg class="ic"><use href="#i-phone"/></svg>Contact Us</a>'
        . '<a href="' . esc_url(home_url('/feedback/')) . '"><svg class="ic"><use href="#i-mail"/></svg>Feedback</a>'
        . '</div></li>';

    echo '<li class="donli"><a class="top navdonate" href="' . esc_url(home_url('/donate/')) . '"><svg class="ic"><use href="#i-heart"/></svg>DONATE</a></li>';
}
