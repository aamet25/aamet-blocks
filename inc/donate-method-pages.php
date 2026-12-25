<?php
/**
 * Donate method shells: /donate/upi/, /donate/bank-transfer/, /donate/card/ (+ TA/HI Polylang pages).
 * Provides [aamet_donate_method method="upi|bank|card"] shortcode and one-time guarded page creator.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

define('AAMET_DN_METHODS_OPT', 'aamet_donate_method_pages_created');

/**
 * Resolve localized Donate method URLs (used by aamet/donate-panel and shells).
 */
function aamet_donate_method_urls($lang = '') {
    if ($lang === '') {
        $lang = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';
    }
    $slugs = [
        'upi'  => ['en' => 'upi', 'ta' => 'upi-ta', 'hi' => 'upi-hi'],
        'bank' => ['en' => 'bank-transfer', 'ta' => 'bank-transfer-ta', 'hi' => 'bank-transfer-hi'],
        'card' => ['en' => 'card', 'ta' => 'card-ta', 'hi' => 'card-hi'],
    ];
    $parent_slug = $lang === 'en' ? 'donate' : ('donate-' . $lang);
    $out = [];
    foreach ($slugs as $key => $map) {
        $path = $parent_slug . '/' . ($map[$lang] ?? $map['en']);
        $page = get_page_by_path($path);
        if ($page instanceof WP_Post && $page->post_status === 'publish') {
            $out[$key] = get_permalink($page->ID);
        } else {
            $prefix = $lang === 'en' ? '' : ($lang . '/');
            $out[$key] = home_url('/' . $prefix . $path . '/');
        }
    }
    return $out;
}

/**
 * Verbatim strings for Donate method shells (EN/TA/HI).
 */
function aamet_donate_method_strings($method, $lang) {
    $h1 = [
        'upi' => [
            'en' => 'UPI payment',
            'ta' => 'UPI வழி பணம்',
            'hi' => 'UPI भुगतान',
        ],
        'bank' => [
            'en' => 'Bank transfer',
            'ta' => 'வங்கி பரிமாற்றம்',
            'hi' => 'बैंक ट्रांसफर',
        ],
        'card' => [
            'en' => 'Card / Net banking',
            'ta' => 'அட்டை / நெட் வங்கி',
            'hi' => 'कार्ड / नेट बैंकिंग',
        ],
    ];
    $line = [
        'en' => 'Detailed payment steps for this method will be published here shortly.',
        'ta' => 'இந்த வழிக்கான விரிவான பணம் செலுத்தும் படிகள் விரைவில் இங்கு வெளியிடப்படும்.',
        'hi' => 'इस विधि के विस्तृत भुगतान चरण शीघ्र ही यहाँ प्रकाशित किए जाएँगे।',
    ];
    $amt_tpl = [
        'en' => 'Selected amount: ₹{n}',
        'ta' => 'தேர்ந்த தொகை: ₹{n}',
        'hi' => 'चुनी गई राशि: ₹{n}',
    ];
    $back = [
        'en' => '← Back to Donate',
        'ta' => '← நன்கொடை பக்கத்திற்கு',
        'hi' => '← दान पृष्ठ पर वापस',
    ];
    $home_lbl = [
        'en' => 'Home',
        'ta' => 'முகப்பு',
        'hi' => 'मुखपृष्ठ',
    ];
    $donate_lbl = [
        'en' => 'Donate',
        'ta' => 'நன்கொடை',
        'hi' => 'दान',
    ];
    $l = isset($line[$lang]) ? $lang : 'en';
    $m = isset($h1[$method]) ? $method : 'upi';
    return [
        'h1'         => $h1[$m][$l],
        'line'       => $line[$l],
        'amt_tpl'    => $amt_tpl[$l],
        'back'       => $back[$l],
        'home_lbl'   => $home_lbl[$l],
        'donate_lbl' => $donate_lbl[$l],
    ];
}

/**
 * Shortcode [aamet_donate_method method="upi|bank|card"].
 */
add_shortcode('aamet_donate_method', function ($atts) {
    $atts   = shortcode_atts(['method' => 'upi'], $atts, 'aamet_donate_method');
    $method = in_array($atts['method'], ['upi', 'bank', 'card'], true) ? $atts['method'] : 'upi';
    $lang   = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';
    $str    = aamet_donate_method_strings($method, $lang);

    $home_url   = function_exists('pll_home_url') ? pll_home_url($lang) : home_url('/');
    $donate_pg  = get_page_by_path($lang === 'en' ? 'donate' : ('donate-' . $lang));
    $donate_url = ($donate_pg instanceof WP_Post) ? get_permalink($donate_pg->ID) : home_url($lang === 'en' ? '/donate/' : "/{$lang}/donate-{$lang}/");

    $raw_amt = isset($_GET['amount']) ? wp_unslash($_GET['amount']) : '';
    $amt     = (is_string($raw_amt) && ctype_digit(trim($raw_amt)) && (int) trim($raw_amt) >= 1) ? (int) trim($raw_amt) : 0;
    $amt_fmt = '';
    if ($amt > 0) {
        $s_n = (string) $amt;
        if (strlen($s_n) > 3) {
            $last3 = substr($s_n, -3);
            $rest  = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($s_n, 0, -3));
            $amt_fmt = $rest . ',' . $last3;
        } else {
            $amt_fmt = $s_n;
        }
    }

    $content = function_exists('aamet_get_content') ? aamet_get_content() : [];
    $contact = isset($content['contact']) && is_array($content['contact']) ? $content['contact'] : [];
    $phone1  = !empty($contact['phone1']) ? (string) $contact['phone1'] : '+91 97894 40664';
    $wa_num  = !empty($contact['whatsapp']) ? preg_replace('/\D+/', '', (string) $contact['whatsapp']) : '917358697514';
    $wa_disp = !empty($contact['whatsapp']) ? (string) $contact['whatsapp'] : '+91 73586 97514';

    ob_start();
    ?>
    <div class="pagehead"><div class="wrap">
      <nav class="crumb2" aria-label="Breadcrumb">
        <a href="<?php echo esc_url($home_url); ?>"><?php echo esc_html($str['home_lbl']); ?></a>
        <span class="sep">›</span>
        <a href="<?php echo esc_url($donate_url); ?>"><?php echo esc_html($str['donate_lbl']); ?></a>
        <span class="sep">›</span>
        <span class="cur"><?php echo esc_html($str['h1']); ?></span>
      </nav>
    </div></div>
    <section class="dn-method-shell">
      <div class="wrap">
        <div class="dn-method-card">
          <h1><?php echo esc_html($str['h1']); ?></h1>
          <?php if ($amt > 0) : ?>
            <p class="dn-method-amt"><?php echo esc_html(str_replace('{n}', $amt_fmt, $str['amt_tpl'])); ?></p>
          <?php endif; ?>
          <p class="dn-method-lead"><?php echo esc_html($str['line']); ?></p>
          <p class="dn-method-contact">
            <a href="<?php echo esc_url('tel:' . preg_replace('/[^\d+]/', '', $phone1)); ?>"><?php echo esc_html($phone1); ?></a>
            &nbsp;·&nbsp;
            <a href="<?php echo esc_url('https://wa.me/' . $wa_num); ?>" target="_blank" rel="noopener">WhatsApp <?php echo esc_html($wa_disp); ?></a>
          </p>
          <p class="dn-method-back"><a class="btn btn-navy" href="<?php echo esc_url($donate_url); ?>"><?php echo esc_html($str['back']); ?></a></p>
        </div>
      </div>
    </section>
    <?php
    return (string) ob_get_clean();
});

/**
 * One-time guarded creation of the 6 Donate method shell pages + Polylang translation linking.
 */
function aamet_donate_ensure_method_pages() {
    if (get_option(AAMET_DN_METHODS_OPT) === '1') {
        return;
    }
    $defs = [
        'upi' => [
            'en' => ['slug' => 'upi', 'title' => 'UPI payment'],
            'ta' => ['slug' => 'upi-ta', 'title' => 'UPI வழி பணம்'],
            'hi' => ['slug' => 'upi-hi', 'title' => 'UPI भुगतान'],
        ],
        'bank' => [
            'en' => ['slug' => 'bank-transfer', 'title' => 'Bank transfer'],
            'ta' => ['slug' => 'bank-transfer-ta', 'title' => 'வங்கி பரிமாற்றம்'],
            'hi' => ['slug' => 'bank-transfer-hi', 'title' => 'बैंक ट्रांसफर'],
        ],
        'card' => [
            'en' => ['slug' => 'card', 'title' => 'Card / Net banking'],
            'ta' => ['slug' => 'card-ta', 'title' => 'அட்டை / நெட் வங்கி'],
            'hi' => ['slug' => 'card-hi', 'title' => 'कार्ड / नेट बैंकिंग'],
        ],
    ];

    $parent_ids = [];
    foreach (['en' => 'donate', 'ta' => 'donate-ta', 'hi' => 'donate-hi'] as $lang => $pslug) {
        $pg = get_page_by_path($pslug);
        $parent_ids[$lang] = ($pg instanceof WP_Post) ? (int) $pg->ID : 0;
    }

    foreach ($defs as $method => $langs) {
        $created_map = [];
        foreach (['en', 'ta', 'hi'] as $lang) {
            $parent_id = $parent_ids[$lang];
            $slug      = $langs[$lang]['slug'];
            $title     = $langs[$lang]['title'];
            $parent_path = $lang === 'en' ? 'donate' : ('donate-' . $lang);
            $existing  = get_page_by_path($parent_path . '/' . $slug);
            $content   = "<!-- wp:shortcode -->\n[aamet_donate_method method=\"{$method}\"]\n<!-- /wp:shortcode -->";

            if ($existing instanceof WP_Post) {
                $pid = (int) $existing->ID;
            } else {
                $pid = wp_insert_post([
                    'post_type'    => 'page',
                    'post_status'  => 'publish',
                    'post_title'   => $title,
                    'post_name'    => $slug,
                    'post_parent'  => $parent_id,
                    'post_content' => $content,
                ]);
                if (is_wp_error($pid)) {
                    continue;
                }
                $pid = (int) $pid;
            }
            if ($pid > 0 && function_exists('pll_set_post_language')) {
                pll_set_post_language($pid, $lang);
            }
            if ($pid > 0) {
                $created_map[$lang] = $pid;
            }
        }
        if (count($created_map) > 1 && function_exists('pll_save_post_translations')) {
            pll_save_post_translations($created_map);
        }
    }

    update_option(AAMET_DN_METHODS_OPT, '1', false);
}

add_action('admin_init', function () {
    if (!current_user_can('publish_pages') || wp_doing_ajax()) {
        return;
    }
    if (get_option(AAMET_DN_METHODS_OPT) !== '1') {
        aamet_donate_ensure_method_pages();
    }
    if (get_option('aamet_upi_page_v2_done') !== '1') {
        aamet_upi_upgrade_pages_v2();
    }
    if (get_option('aamet_bank_page_v2_done') !== '1') {
        aamet_bank_upgrade_pages_v2();
    }
    if (get_option('aamet_card_page_v2_done') !== '1') {
        aamet_card_upgrade_pages_v2();
    }
    if (get_option('aamet_donate_food_v1_done') !== '1') {
        aamet_donate_ensure_food_pages();
    }
    if (get_option('aamet_donate_money_tabs_v1') !== '1') {
        aamet_donate_prepend_money_tabs();
    }
    if (get_option('aamet_donate_pooja_v1_done') !== '1') {
        aamet_donate_ensure_pooja_pages();
    }
}, 22);

/**
 * Guarded one-time upgrade of /donate/upi/ (+ TA/HI) from shell shortcode
 * to native editable prose blocks + locked aamet/upi-pay block.
 * Leaves /donate/bank-transfer/ and /donate/card/ shells untouched.
 */
function aamet_upi_upgrade_pages_v2() {
    if (get_option('aamet_upi_page_v2_done') === '1' || !function_exists('aamet_upi_strings')) {
        return;
    }
    $targets = [
        'en' => 'donate/upi',
        'ta' => 'donate-ta/upi-ta',
        'hi' => 'donate-hi/upi-hi',
    ];
    foreach ($targets as $lang => $path) {
        $pg = get_page_by_path($path);
        if (!$pg instanceof WP_Post) {
            continue;
        }
        $s          = aamet_upi_strings($lang);
        $home_url   = function_exists('pll_home_url') ? pll_home_url($lang) : home_url('/');
        $donate_pg  = get_page_by_path($lang === 'en' ? 'donate' : ('donate-' . $lang));
        $donate_url = ($donate_pg instanceof WP_Post) ? get_permalink($donate_pg->ID) : home_url($lang === 'en' ? '/donate/' : "/{$lang}/donate-{$lang}/");
        $urls       = aamet_donate_method_urls($lang);

        $blocks = [];
        $blocks[] = "<!-- wp:group {\"className\":\"upi-page-head\",\"layout\":{\"type\":\"constrained\"}} -->\n"
            . "<div class=\"wp-block-group upi-page-head\">"
            . "<!-- wp:paragraph {\"className\":\"upi-crumb\"} -->\n"
            . "<p class=\"upi-crumb\"><a href=\"" . esc_url($home_url) . "\">" . esc_html($s['home']) . "</a> › <a href=\"" . esc_url($donate_url) . "\">" . esc_html($s['donate']) . "</a> › <span>" . esc_html($s['title']) . "</span></p>\n"
            . "<!-- /wp:paragraph -->\n"
            . "<!-- wp:paragraph {\"className\":\"upi-kicker\"} -->\n"
            . "<p class=\"upi-kicker\">" . esc_html($s['kicker']) . "</p>\n"
            . "<!-- /wp:paragraph -->\n"
            . "<!-- wp:heading {\"level\":1,\"className\":\"upi-h1\"} -->\n"
            . "<h1 class=\"wp-block-heading upi-h1\">" . esc_html($s['title']) . "</h1>\n"
            . "<!-- /wp:heading -->\n"
            . "<!-- wp:paragraph {\"className\":\"upi-subline\"} -->\n"
            . "<p class=\"upi-subline\">" . esc_html($s['subline']) . "</p>\n"
            . "<!-- /wp:paragraph -->"
            . "</div>\n<!-- /wp:group -->";

        $blocks[] = '<!-- wp:aamet/upi-pay {"lock":{"move":true,"remove":true}} /-->';

        $blocks[] = "<!-- wp:group {\"className\":\"upi-more-sec\",\"layout\":{\"type\":\"constrained\"}} -->\n"
            . "<div class=\"wp-block-group upi-more-sec\">"
            . "<!-- wp:heading {\"level\":2,\"className\":\"upi-sec-h\"} -->\n"
            . "<h2 class=\"wp-block-heading upi-sec-h\">" . esc_html($s['otherWays']) . "</h2>\n"
            . "<!-- /wp:heading -->\n"
            . "<!-- wp:html -->\n"
            . "<div class=\"upi-other-cards\">"
            . "<a class=\"upi-other-card\" href=\"" . esc_url($urls['bank']) . "\"><strong>" . esc_html($s['bankTitle']) . "</strong><span>" . esc_html($s['bankDesc']) . "</span></a>"
            . "<a class=\"upi-other-card\" href=\"" . esc_url($urls['card']) . "\"><strong>" . esc_html($s['cardTitle']) . "</strong><span>" . esc_html($s['cardDesc']) . "</span></a>"
            . "</div>\n"
            . "<!-- /wp:html -->"
            . "</div>\n<!-- /wp:group -->";

        $blocks[] = "<!-- wp:group {\"className\":\"upi-faq-sec\",\"layout\":{\"type\":\"constrained\"}} -->\n"
            . "<div class=\"wp-block-group upi-faq-sec\">"
            . "<!-- wp:heading {\"level\":2,\"className\":\"upi-sec-h\"} -->\n"
            . "<h2 class=\"wp-block-heading upi-sec-h\">" . esc_html($s['faqH']) . "</h2>\n"
            . "<!-- /wp:heading -->\n"
            . "<!-- wp:details {\"className\":\"upi-faq\"} -->\n"
            . "<details class=\"wp-block-details upi-faq\"><summary>" . esc_html($s['q1']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a1']) . "</p><!-- /wp:paragraph --></details>\n"
            . "<!-- /wp:details -->\n"
            . "<!-- wp:details {\"className\":\"upi-faq\"} -->\n"
            . "<details class=\"wp-block-details upi-faq\"><summary>" . esc_html($s['q2']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a2']) . "</p><!-- /wp:paragraph --></details>\n"
            . "<!-- /wp:details -->\n"
            . "<!-- wp:details {\"className\":\"upi-faq\"} -->\n"
            . "<details class=\"wp-block-details upi-faq\"><summary>" . esc_html($s['q3']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a3']) . "</p><!-- /wp:paragraph --></details>\n"
            . "<!-- /wp:details -->"
            . "</div>\n<!-- /wp:group -->";

        wp_update_post([
            'ID'           => (int) $pg->ID,
            'post_title'   => $s['title'],
            'post_content' => implode("\n\n", $blocks),
        ]);
    }
    update_option('aamet_upi_page_v2_done', '1', false);
}

/**
 * Guarded one-time upgrade of /donate/bank-transfer/ (+ TA/HI) from shell shortcode
 * to native editable prose blocks + locked aamet/bank-pay block.
 * Leaves UPI and Card pages untouched.
 */
function aamet_bank_upgrade_pages_v2() {
    if (get_option('aamet_bank_page_v2_done') === '1' || !function_exists('aamet_upi_strings') || !function_exists('aamet_bank_strings')) {
        return;
    }
    $targets = [
        'en' => 'donate/bank-transfer',
        'ta' => 'donate-ta/bank-transfer-ta',
        'hi' => 'donate-hi/bank-transfer-hi',
    ];
    foreach ($targets as $lang => $path) {
        $pg = get_page_by_path($path);
        if (!$pg instanceof WP_Post) {
            continue;
        }
        $s          = array_merge(aamet_upi_strings($lang), aamet_bank_strings($lang));
        $home_url   = function_exists('pll_home_url') ? pll_home_url($lang) : home_url('/');
        $donate_pg  = get_page_by_path($lang === 'en' ? 'donate' : ('donate-' . $lang));
        $donate_url = ($donate_pg instanceof WP_Post) ? get_permalink($donate_pg->ID) : home_url($lang === 'en' ? '/donate/' : "/{$lang}/donate-{$lang}/");
        $urls       = aamet_donate_method_urls($lang);

        $blocks = [];
        $blocks[] = "<!-- wp:group {\"className\":\"upi-page-head\",\"layout\":{\"type\":\"constrained\"}} -->\n"
            . "<div class=\"wp-block-group upi-page-head\">"
            . "<!-- wp:paragraph {\"className\":\"upi-crumb\"} -->\n"
            . "<p class=\"upi-crumb\"><a href=\"" . esc_url($home_url) . "\">" . esc_html($s['home']) . "</a> › <a href=\"" . esc_url($donate_url) . "\">" . esc_html($s['donate']) . "</a> › <span>" . esc_html($s['title']) . "</span></p>\n"
            . "<!-- /wp:paragraph -->\n"
            . "<!-- wp:paragraph {\"className\":\"upi-kicker\"} -->\n"
            . "<p class=\"upi-kicker\">" . esc_html($s['kicker']) . "</p>\n"
            . "<!-- /wp:paragraph -->\n"
            . "<!-- wp:heading {\"level\":1,\"className\":\"upi-h1\"} -->\n"
            . "<h1 class=\"wp-block-heading upi-h1\">" . esc_html($s['title']) . "</h1>\n"
            . "<!-- /wp:heading -->\n"
            . "<!-- wp:paragraph {\"className\":\"upi-subline\"} -->\n"
            . "<p class=\"upi-subline\">" . esc_html($s['subline']) . "</p>\n"
            . "<!-- /wp:paragraph -->"
            . "</div>\n<!-- /wp:group -->";

        $blocks[] = '<!-- wp:aamet/bank-pay {"lock":{"move":true,"remove":true}} /-->';

        $blocks[] = "<!-- wp:group {\"className\":\"upi-more-sec\",\"layout\":{\"type\":\"constrained\"}} -->\n"
            . "<div class=\"wp-block-group upi-more-sec\">"
            . "<!-- wp:heading {\"level\":2,\"className\":\"upi-sec-h\"} -->\n"
            . "<h2 class=\"wp-block-heading upi-sec-h\">" . esc_html($s['otherWays']) . "</h2>\n"
            . "<!-- /wp:heading -->\n"
            . "<!-- wp:html -->\n"
            . "<div class=\"upi-other-cards\">"
            . "<a class=\"upi-other-card\" href=\"" . esc_url($urls['upi']) . "\"><strong>" . esc_html($s['upiTitle']) . "</strong><span>" . esc_html($s['upiDesc']) . "</span></a>"
            . "<a class=\"upi-other-card\" href=\"" . esc_url($urls['card']) . "\"><strong>" . esc_html($s['cardTitle']) . "</strong><span>" . esc_html($s['cardDesc']) . "</span></a>"
            . "</div>\n"
            . "<!-- /wp:html -->"
            . "</div>\n<!-- /wp:group -->";

        $blocks[] = "<!-- wp:group {\"className\":\"upi-faq-sec\",\"layout\":{\"type\":\"constrained\"}} -->\n"
            . "<div class=\"wp-block-group upi-faq-sec\">"
            . "<!-- wp:heading {\"level\":2,\"className\":\"upi-sec-h\"} -->\n"
            . "<h2 class=\"wp-block-heading upi-sec-h\">" . esc_html($s['faqH']) . "</h2>\n"
            . "<!-- /wp:heading -->\n"
            . "<!-- wp:details {\"className\":\"upi-faq\"} -->\n"
            . "<details class=\"wp-block-details upi-faq\"><summary>" . esc_html($s['q1']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a1']) . "</p><!-- /wp:paragraph --></details>\n"
            . "<!-- /wp:details -->\n"
            . "<!-- wp:details {\"className\":\"upi-faq\"} -->\n"
            . "<details class=\"wp-block-details upi-faq\"><summary>" . esc_html($s['q2']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a2']) . "</p><!-- /wp:paragraph --></details>\n"
            . "<!-- /wp:details -->\n"
            . "<!-- wp:details {\"className\":\"upi-faq\"} -->\n"
            . "<details class=\"wp-block-details upi-faq\"><summary>" . esc_html($s['q3']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a3']) . "</p><!-- /wp:paragraph --></details>\n"
            . "<!-- /wp:details -->"
            . "</div>\n<!-- /wp:group -->";

        wp_update_post([
            'ID'           => (int) $pg->ID,
            'post_title'   => $s['title'],
            'post_content' => implode("\n\n", $blocks),
        ]);
    }
    update_option('aamet_bank_page_v2_done', '1', false);
}

/**
 * Guarded one-time upgrade of /donate/card/ (+ TA/HI) from shell shortcode
 * to native editable prose blocks + locked aamet/card-pay block.
 * Leaves UPI and Bank pages untouched.
 */
function aamet_card_upgrade_pages_v2() {
    if (get_option('aamet_card_page_v2_done') === '1' || !function_exists('aamet_upi_strings') || !function_exists('aamet_card_strings')) {
        return;
    }
    $targets = [
        'en' => 'donate/card',
        'ta' => 'donate-ta/card-ta',
        'hi' => 'donate-hi/card-hi',
    ];
    foreach ($targets as $lang => $path) {
        $pg = get_page_by_path($path);
        if (!$pg instanceof WP_Post) {
            continue;
        }
        $s          = array_merge(aamet_upi_strings($lang), aamet_card_strings($lang));
        $home_url   = function_exists('pll_home_url') ? pll_home_url($lang) : home_url('/');
        $donate_pg  = get_page_by_path($lang === 'en' ? 'donate' : ('donate-' . $lang));
        $donate_url = ($donate_pg instanceof WP_Post) ? get_permalink($donate_pg->ID) : home_url($lang === 'en' ? '/donate/' : "/{$lang}/donate-{$lang}/");
        $urls       = aamet_donate_method_urls($lang);

        $blocks = [];
        $blocks[] = "<!-- wp:group {\"className\":\"upi-page-head\",\"layout\":{\"type\":\"constrained\"}} -->\n"
            . "<div class=\"wp-block-group upi-page-head\">"
            . "<!-- wp:paragraph {\"className\":\"upi-crumb\"} -->\n"
            . "<p class=\"upi-crumb\"><a href=\"" . esc_url($home_url) . "\">" . esc_html($s['home']) . "</a> › <a href=\"" . esc_url($donate_url) . "\">" . esc_html($s['donate']) . "</a> › <span>" . esc_html($s['title']) . "</span></p>\n"
            . "<!-- /wp:paragraph -->\n"
            . "<!-- wp:paragraph {\"className\":\"upi-kicker\"} -->\n"
            . "<p class=\"upi-kicker\">" . esc_html($s['kicker']) . "</p>\n"
            . "<!-- /wp:paragraph -->\n"
            . "<!-- wp:heading {\"level\":1,\"className\":\"upi-h1\"} -->\n"
            . "<h1 class=\"wp-block-heading upi-h1\">" . esc_html($s['title']) . "</h1>\n"
            . "<!-- /wp:heading -->\n"
            . "<!-- wp:paragraph {\"className\":\"upi-subline\"} -->\n"
            . "<p class=\"upi-subline\">" . esc_html($s['subline']) . "</p>\n"
            . "<!-- /wp:paragraph -->"
            . "</div>\n<!-- /wp:group -->";

        $blocks[] = '<!-- wp:aamet/card-pay {"lock":{"move":true,"remove":true}} /-->';

        $blocks[] = "<!-- wp:group {\"className\":\"upi-more-sec\",\"layout\":{\"type\":\"constrained\"}} -->\n"
            . "<div class=\"wp-block-group upi-more-sec\">"
            . "<!-- wp:heading {\"level\":2,\"className\":\"upi-sec-h\"} -->\n"
            . "<h2 class=\"wp-block-heading upi-sec-h\">" . esc_html($s['otherWays']) . "</h2>\n"
            . "<!-- /wp:heading -->\n"
            . "<!-- wp:html -->\n"
            . "<div class=\"upi-other-cards\">"
            . "<a class=\"upi-other-card\" href=\"" . esc_url($urls['upi']) . "\"><strong>" . esc_html($s['upiTitle']) . "</strong><span>" . esc_html($s['upiDesc']) . "</span></a>"
            . "<a class=\"upi-other-card\" href=\"" . esc_url($urls['bank']) . "\"><strong>" . esc_html($s['bankTitle']) . "</strong><span>" . esc_html($s['bankDesc']) . "</span></a>"
            . "</div>\n"
            . "<!-- /wp:html -->"
            . "</div>\n<!-- /wp:group -->";

        $blocks[] = "<!-- wp:group {\"className\":\"upi-faq-sec\",\"layout\":{\"type\":\"constrained\"}} -->\n"
            . "<div class=\"wp-block-group upi-faq-sec\">"
            . "<!-- wp:heading {\"level\":2,\"className\":\"upi-sec-h\"} -->\n"
            . "<h2 class=\"wp-block-heading upi-sec-h\">" . esc_html($s['faqH']) . "</h2>\n"
            . "<!-- /wp:heading -->\n"
            . "<!-- wp:details {\"className\":\"upi-faq\"} -->\n"
            . "<details class=\"wp-block-details upi-faq\"><summary>" . esc_html($s['q1']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a1']) . "</p><!-- /wp:paragraph --></details>\n"
            . "<!-- /wp:details -->\n"
            . "<!-- wp:details {\"className\":\"upi-faq\"} -->\n"
            . "<details class=\"wp-block-details upi-faq\"><summary>" . esc_html($s['q2']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a2']) . "</p><!-- /wp:paragraph --></details>\n"
            . "<!-- /wp:details -->\n"
            . "<!-- wp:details {\"className\":\"upi-faq\"} -->\n"
            . "<details class=\"wp-block-details upi-faq\"><summary>" . esc_html($s['q3']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a3']) . "</p><!-- /wp:paragraph --></details>\n"
            . "<!-- /wp:details -->"
            . "</div>\n<!-- /wp:group -->";

        wp_update_post([
            'ID'           => (int) $pg->ID,
            'post_title'   => $s['title'],
            'post_content' => implode("\n\n", $blocks),
        ]);
    }
    update_option('aamet_card_page_v2_done', '1', false);
}

/**
 * Guarded one-time prepend of the shared [aamet_donate_tabs active="money"] bar
 * onto /donate/, /ta/donate-ta/, /hi/donate-hi/ (keeps all existing blocks intact).
 */
function aamet_donate_prepend_money_tabs() {
    if (get_option('aamet_donate_money_tabs_v1') === '1') {
        return;
    }
    foreach (['en' => 'donate', 'ta' => 'donate-ta', 'hi' => 'donate-hi'] as $slug) {
        $pg = get_page_by_path($slug);
        if (!$pg instanceof WP_Post) {
            continue;
        }
        if (strpos($pg->post_content, '[aamet_donate_tabs') !== false) {
            continue;
        }
        $tab_block = "<!-- wp:shortcode {\"lock\":{\"move\":true,\"remove\":true}} -->\n[aamet_donate_tabs active=\"money\"]\n<!-- /wp:shortcode -->\n\n";
        wp_update_post([
            'ID'           => (int) $pg->ID,
            'post_content' => $tab_block . $pg->post_content,
        ]);
    }
    update_option('aamet_donate_money_tabs_v1', '1', false);
}

/**
 * Guarded one-time creation of /donate/food/ (+ TA/HI Polylang pages) with full
 * block-editable prose, placeholders, trust band, FAQs, and locked aamet/food-pledge card.
 */
function aamet_donate_ensure_food_pages() {
    if (get_option('aamet_donate_food_v1_done') === '1' || !function_exists('aamet_food_strings')) {
        return;
    }
    $defs = [
        'en' => ['parent' => 'donate', 'slug' => 'food', 'title' => 'Donate food'],
        'ta' => ['parent' => 'donate-ta', 'slug' => 'food-ta', 'title' => 'உணவு அன்பளிப்பு'],
        'hi' => ['parent' => 'donate-hi', 'slug' => 'food-hi', 'title' => 'भोजन दान'],
    ];
    $impact_defs = [
        'en' => [
            ['rice',   '25 kg rice',   'Example staple pack for resident learners.', '[TBC]'],
            ['pulses', '10 kg pulses', 'Protein-rich lentils for daily meals.',      '[TBC]'],
            ['oil',    '5 L cooking oil', 'Essential cooking oil for the kitchen.',  '[TBC]'],
            ['veg',    'A week of vegetables & fruits', 'Fresh produce arranged with the Trust.', '[TBC]'],
        ],
        'ta' => [
            ['rice',   '25 கிலோ அரிசி',   'தங்கிப் பயிலும் மாணவர்களுக்கான எடுத்துக்காட்டு.', '[TBC]'],
            ['pulses', '10 கிலோ பருப்பு', 'அன்றாட உணவிற்கான புரதப் பருப்பு.', '[TBC]'],
            ['oil',    '5 லிட்டர் எண்ணெய்', 'சமையலறைக்கான அத்தியாவசிய எண்ணெய்.', '[TBC]'],
            ['veg',    'ஒரு வார காய்கறி & பழங்கள்', 'அறக்கட்டளை ஏற்பாட்டின்படி புதிய பொருட்கள்.', '[TBC]'],
        ],
        'hi' => [
            ['rice',   '25 किलो चावल', 'आवासीय शिक्षार्थियों हेतु उदाहरण पैक।', '[TBC]'],
            ['pulses', '10 किलो दाल',  'दैनिक भोजन हेतु प्रोटीन युक्त दाल।', '[TBC]'],
            ['oil',    '5 ली. खाना पकाने का तेल', 'रसोई हेतु आवश्यक तेल।', '[TBC]'],
            ['veg',    'एक सप्ताह की सब्ज़ियाँ व फल', 'ट्रस्ट समन्वय से ताज़ी सामग्री।', '[TBC]'],
        ],
    ];

    $created_map = [];
    foreach ($defs as $lang => $d) {
        $parent_pg  = get_page_by_path($d['parent']);
        $parent_id  = ($parent_pg instanceof WP_Post) ? (int) $parent_pg->ID : 0;
        $money_url  = $parent_id > 0 ? get_permalink($parent_id) : home_url($lang === 'en' ? '/donate/' : "/{$lang}/{$d['parent']}/");
        $s          = aamet_food_strings($lang);
        $home_url   = function_exists('pll_home_url') ? pll_home_url($lang) : home_url('/');

        $blocks = [];
        $blocks[] = "<!-- wp:shortcode {\"lock\":{\"move\":true,\"remove\":true}} -->\n[aamet_donate_tabs active=\"food\"]\n<!-- /wp:shortcode -->";

        // Hero (same visual language, placeholder gradient until real photo supplied)
        $blocks[] = "<!-- wp:group {\"className\":\"dn-hero fp-hero\",\"anchor\":\"food-hero\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div id=\"food-hero\" class=\"wp-block-group dn-hero fp-hero\">"
            . "<!-- wp:group {\"className\":\"wrap\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group wrap\">"
            . "<!-- wp:group {\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group\">"
            . "<!-- wp:paragraph {\"className\":\"dn-eyebrow\"} -->\n<p class=\"dn-eyebrow\">" . esc_html($s['kicker']) . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:heading {\"level\":1,\"className\":\"dn-h2\"} -->\n<h1 class=\"wp-block-heading dn-h2\">" . esc_html($s['h1']) . "</h1>\n<!-- /wp:heading -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-lead\"} -->\n<p class=\"dn-lead\"><strong>" . esc_html($s['heroLine']) . "</strong> " . esc_html($s['lead']) . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:group {\"className\":\"dn-badges\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group dn-badges\">"
            . "<!-- wp:paragraph {\"className\":\"dn-badge\"} -->\n<p class=\"dn-badge\">12A Tax-Exempt</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-badge\"} -->\n<p class=\"dn-badge\">CSR-1 Registered</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-badge\"} -->\n<p class=\"dn-badge\">Photo [TBC]</p>\n<!-- /wp:paragraph -->"
            . "</div>\n<!-- /wp:group -->"
            . "</div>\n<!-- /wp:group -->\n"
            . '<!-- wp:aamet/food-pledge {"lock":{"move":true,"remove":true}} /-->'
            . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->";

        // 4 Editable Example Impact Cards
        $cards_html = '';
        foreach ($impact_defs[$lang] as $ic) {
            $cards_html .= "<!-- wp:group {\"className\":\"dn-icard\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
                . "<div class=\"wp-block-group dn-icard\">"
                . "<!-- wp:html -->\n<div class=\"fp-card-ph\"><span>Photo [TBC]</span></div>\n<!-- /wp:html -->\n"
                . "<!-- wp:group {\"className\":\"dn-icard-b\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
                . "<div class=\"wp-block-group dn-icard-b\">"
                . "<!-- wp:paragraph {\"className\":\"amt\"} -->\n<p class=\"amt\">" . esc_html($ic[3]) . "</p>\n<!-- /wp:paragraph -->\n"
                . "<!-- wp:heading {\"level\":4} -->\n<h4 class=\"wp-block-heading\">" . esc_html($ic[1]) . "</h4>\n<!-- /wp:heading -->\n"
                . "<!-- wp:paragraph -->\n<p>" . esc_html($ic[2]) . "</p>\n<!-- /wp:paragraph -->\n"
                . "<!-- wp:html -->\n<button type=\"button\" class=\"dn-give\" data-fp-give=\"" . esc_attr($ic[0]) . "\">" . esc_html($s['giveThis']) . " →</button>\n<!-- /wp:html -->"
                . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->\n";
        }
        $blocks[] = "<!-- wp:group {\"className\":\"dn-sec\",\"anchor\":\"food-impact\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div id=\"food-impact\" class=\"wp-block-group dn-sec\"><div class=\"wrap\">"
            . "<!-- wp:paragraph {\"className\":\"dn-kicker\"} -->\n<p class=\"dn-kicker\">" . esc_html($s['impKicker']) . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">" . esc_html($s['impHead']) . "</h2>\n<!-- /wp:heading -->\n"
            . "<!-- wp:group {\"className\":\"dn-impacts\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group dn-impacts\">\n" . $cards_html . "</div>\n<!-- /wp:group -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-small\"} -->\n<p class=\"dn-small\" style=\"text-align:left;margin-top:.8rem\">" . esc_html($s['impFoot']) . "</p>\n<!-- /wp:paragraph -->"
            . "</div></div>\n<!-- /wp:group -->";

        // Story + Cross-link
        $blocks[] = "<!-- wp:group {\"className\":\"dn-story\",\"anchor\":\"food-story\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div id=\"food-story\" class=\"wp-block-group dn-story\"><div class=\"wrap dn-story-grid\">"
            . "<!-- wp:html -->\n<div class=\"dn-collage\"><div class=\"fp-collage-ph\">Photo [TBC]</div><div class=\"fp-collage-ph\">Photo [TBC]</div><div class=\"fp-collage-ph\">Photo [TBC]</div></div>\n<!-- /wp:html -->\n"
            . "<!-- wp:group {\"className\":\"dn-story-body\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group dn-story-body\">"
            . "<!-- wp:paragraph {\"className\":\"dn-kicker\"} -->\n<p class=\"dn-kicker\">" . esc_html($s['storyKicker']) . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">" . esc_html($s['storyHead']) . "</h2>\n<!-- /wp:heading -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-story-p\"} -->\n<p class=\"dn-story-p\">" . esc_html($s['storyPara']) . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:html -->\n<div class=\"fp-cross-card\"><strong>" . esc_html($s['crossTitle']) . "</strong> <a class=\"btn btn-gold\" href=\"" . esc_url($money_url) . "\">" . esc_html($s['crossBtn']) . "</a></div>\n<!-- /wp:html -->"
            . "</div>\n<!-- /wp:group --></div></div>\n<!-- /wp:group -->";

        // FAQ (4 collapsed core/details)
        $blocks[] = "<!-- wp:group {\"className\":\"dn-faq\",\"anchor\":\"food-faq\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div id=\"food-faq\" class=\"wp-block-group dn-faq\"><div class=\"wrap\">"
            . "<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">" . esc_html($s['faqHead']) . "</h2>\n<!-- /wp:heading -->\n"
            . "<!-- wp:group {\"className\":\"dn-faq-list\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group dn-faq-list\">"
            . "<!-- wp:details {\"className\":\"dn-q\"} -->\n<details class=\"wp-block-details dn-q\"><summary>" . esc_html($s['q1']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a1']) . "</p><!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n"
            . "<!-- wp:details {\"className\":\"dn-q\"} -->\n<details class=\"wp-block-details dn-q\"><summary>" . esc_html($s['q2']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a2']) . "</p><!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n"
            . "<!-- wp:details {\"className\":\"dn-q\"} -->\n<details class=\"wp-block-details dn-q\"><summary>" . esc_html($s['q3']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a3']) . "</p><!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n"
            . "<!-- wp:details {\"className\":\"dn-q\"} -->\n<details class=\"wp-block-details dn-q\"><summary>" . esc_html($s['q4']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a4']) . "</p><!-- /wp:paragraph --></details>\n<!-- /wp:details -->"
            . "</div>\n<!-- /wp:group --></div></div>\n<!-- /wp:group -->";

        $content  = implode("\n\n", $blocks);
        $existing = get_page_by_path($d['parent'] . '/' . $d['slug']);
        if ($existing instanceof WP_Post) {
            $pid = (int) $existing->ID;
        } else {
            $pid = wp_insert_post([
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_title'   => $d['title'],
                'post_name'    => $d['slug'],
                'post_parent'  => $parent_id,
                'post_content' => $content,
            ]);
            if (is_wp_error($pid)) continue;
            $pid = (int) $pid;
        }
        if ($pid > 0 && function_exists('pll_set_post_language')) {
            pll_set_post_language($pid, $lang);
        }
        if ($pid > 0) $created_map[$lang] = $pid;
    }
    if (count($created_map) > 1 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($created_map);
    }
    update_option('aamet_donate_food_v1_done', '1', false);
}

/**
 * Guarded one-time creation of /donate/pooja-items/ (+ TA/HI Polylang pages)
 * mirroring /donate/food/ with kind="pooja".
 */
function aamet_donate_ensure_pooja_pages() {
    if (get_option('aamet_donate_pooja_v1_done') === '1' || !function_exists('aamet_pooja_strings') || !function_exists('aamet_food_strings')) {
        return;
    }
    $defs = [
        'en' => ['parent' => 'donate', 'slug' => 'pooja-items', 'title' => 'Donate pooja items'],
        'ta' => ['parent' => 'donate-ta', 'slug' => 'pooja-items-ta', 'title' => 'பூஜை பொருட்கள் அன்பளிப்பு'],
        'hi' => ['parent' => 'donate-hi', 'slug' => 'pooja-items-hi', 'title' => 'पूजा सामग्री दान'],
    ];
    $impact_defs = [
        'en' => [
            ['camphor', '1 kg camphor', 'Evening aarti for a month of class days.', '[TBC]'],
            ['oil',     '5 L lamp oil', 'Lamps lit through a term of evening practice.', '[TBC]'],
            ['wicks',   '100 cotton wicks', 'Daily deepam for a month.', '[TBC]'],
            ['flowers', 'Festival garland set', 'Flowers for Guru Pooja week.', '[TBC]'],
        ],
        'ta' => [
            ['camphor', '1 கிலோ கற்பூரம்', 'ஒரு மாத வகுப்பு நாட்களின் மாலை ஆரத்தி.', '[TBC]'],
            ['oil',     '5 லிட்டர் விளக்கு எண்ணெய்', 'ஒரு பருவத்தின் மாலைப் பயிற்சி தீபங்களுக்கு.', '[TBC]'],
            ['wicks',   '100 பஞ்சு திரி', 'ஒரு மாத தினசரி தீபத்திற்கு.', '[TBC]'],
            ['flowers', 'விழா மாலைத் தொகுப்பு', 'குரு பூஜை வாரத்திற்கான மலர்கள்.', '[TBC]'],
        ],
        'hi' => [
            ['camphor', '1 किग्रा कपूर', 'एक माह की कक्षाओं हेतु संध्या आरती।', '[TBC]'],
            ['oil',     '5 लीटर दीपक तेल', 'एक सत्र के संध्या अभ्यास हेतु दीप।', '[TBC]'],
            ['wicks',   '100 बत्तियाँ', 'एक माह का दैनिक दीपम।', '[TBC]'],
            ['flowers', 'उत्सव माला सेट', 'गुरु पूजा सप्ताह हेतु फूल।', '[TBC]'],
        ],
    ];

    $created_map = [];
    foreach ($defs as $lang => $d) {
        $parent_pg = get_page_by_path($d['parent']);
        $parent_id = ($parent_pg instanceof WP_Post) ? (int) $parent_pg->ID : 0;
        $money_url = $parent_id > 0 ? get_permalink($parent_id) : home_url($lang === 'en' ? '/donate/' : "/{$lang}/{$d['parent']}/");
        $f_s       = aamet_food_strings($lang);
        $s         = array_merge($f_s, aamet_pooja_strings($lang));

        $blocks = [];
        $blocks[] = "<!-- wp:shortcode {\"lock\":{\"move\":true,\"remove\":true}} -->\n[aamet_donate_tabs active=\"pooja\"]\n<!-- /wp:shortcode -->";

        $blocks[] = "<!-- wp:group {\"className\":\"dn-hero fp-hero\",\"anchor\":\"pooja-hero\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div id=\"pooja-hero\" class=\"wp-block-group dn-hero fp-hero\">"
            . "<!-- wp:group {\"className\":\"wrap\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group wrap\">"
            . "<!-- wp:group {\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group\">"
            . "<!-- wp:paragraph {\"className\":\"dn-eyebrow\"} -->\n<p class=\"dn-eyebrow\">" . esc_html($s['kicker']) . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:heading {\"level\":1,\"className\":\"dn-h2\"} -->\n<h1 class=\"wp-block-heading dn-h2\">" . esc_html($s['h1']) . "</h1>\n<!-- /wp:heading -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-lead\"} -->\n<p class=\"dn-lead\"><strong>" . esc_html($s['heroLine']) . "</strong> " . esc_html($s['lead']) . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:group {\"className\":\"dn-badges\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group dn-badges\">"
            . "<!-- wp:paragraph {\"className\":\"dn-badge\"} -->\n<p class=\"dn-badge\">12A Tax-Exempt</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-badge\"} -->\n<p class=\"dn-badge\">CSR-1 Registered</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-badge\"} -->\n<p class=\"dn-badge\">Photo [TBC]</p>\n<!-- /wp:paragraph -->"
            . "</div>\n<!-- /wp:group -->"
            . "</div>\n<!-- /wp:group -->\n"
            . '<!-- wp:aamet/food-pledge {"kind":"pooja","lock":{"move":true,"remove":true}} /-->'
            . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->";

        $cards_html = '';
        foreach ($impact_defs[$lang] as $ic) {
            $cards_html .= "<!-- wp:group {\"className\":\"dn-icard\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
                . "<div class=\"wp-block-group dn-icard\">"
                . "<!-- wp:html -->\n<div class=\"fp-card-ph\"><span>Photo [TBC]</span></div>\n<!-- /wp:html -->\n"
                . "<!-- wp:group {\"className\":\"dn-icard-b\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
                . "<div class=\"wp-block-group dn-icard-b\">"
                . "<!-- wp:paragraph {\"className\":\"amt\"} -->\n<p class=\"amt\">" . esc_html($ic[3]) . "</p>\n<!-- /wp:paragraph -->\n"
                . "<!-- wp:heading {\"level\":4} -->\n<h4 class=\"wp-block-heading\">" . esc_html($ic[1]) . "</h4>\n<!-- /wp:heading -->\n"
                . "<!-- wp:paragraph -->\n<p>" . esc_html($ic[2]) . "</p>\n<!-- /wp:paragraph -->\n"
                . "<!-- wp:html -->\n<button type=\"button\" class=\"dn-give\" data-fp-give=\"" . esc_attr($ic[0]) . "\">" . esc_html($s['giveThis']) . " →</button>\n<!-- /wp:html -->"
                . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->\n";
        }
        $blocks[] = "<!-- wp:group {\"className\":\"dn-sec\",\"anchor\":\"pooja-impact\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div id=\"pooja-impact\" class=\"wp-block-group dn-sec\"><div class=\"wrap\">"
            . "<!-- wp:paragraph {\"className\":\"dn-kicker\"} -->\n<p class=\"dn-kicker\">" . esc_html($s['impKicker']) . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">" . esc_html($s['impHead']) . "</h2>\n<!-- /wp:heading -->\n"
            . "<!-- wp:group {\"className\":\"dn-impacts\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group dn-impacts\">\n" . $cards_html . "</div>\n<!-- /wp:group -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-small\"} -->\n<p class=\"dn-small\" style=\"text-align:left;margin-top:.8rem\">" . esc_html($s['impFoot']) . "</p>\n<!-- /wp:paragraph -->"
            . "</div></div>\n<!-- /wp:group -->";

        $blocks[] = "<!-- wp:group {\"className\":\"dn-story\",\"anchor\":\"pooja-story\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div id=\"pooja-story\" class=\"wp-block-group dn-story\"><div class=\"wrap dn-story-grid\">"
            . "<!-- wp:html -->\n<div class=\"dn-collage\"><div class=\"fp-collage-ph\">Photo [TBC]</div><div class=\"fp-collage-ph\">Photo [TBC]</div><div class=\"fp-collage-ph\">Photo [TBC]</div></div>\n<!-- /wp:html -->\n"
            . "<!-- wp:group {\"className\":\"dn-story-body\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group dn-story-body\">"
            . "<!-- wp:paragraph {\"className\":\"dn-kicker\"} -->\n<p class=\"dn-kicker\">" . esc_html($s['storyKicker']) . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">" . esc_html($s['storyHead']) . "</h2>\n<!-- /wp:heading -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-story-p\"} -->\n<p class=\"dn-story-p\">" . esc_html($s['storyPara']) . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:html -->\n<div class=\"fp-cross-card\"><strong>" . esc_html($s['crossTitle']) . "</strong> <a class=\"btn btn-gold\" href=\"" . esc_url($money_url) . "\">" . esc_html($s['crossBtn']) . "</a></div>\n<!-- /wp:html -->"
            . "</div>\n<!-- /wp:group --></div></div>\n<!-- /wp:group -->";

        $blocks[] = "<!-- wp:group {\"className\":\"dn-faq\",\"anchor\":\"pooja-faq\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div id=\"pooja-faq\" class=\"wp-block-group dn-faq\"><div class=\"wrap\">"
            . "<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">" . esc_html($s['faqHead']) . "</h2>\n<!-- /wp:heading -->\n"
            . "<!-- wp:group {\"className\":\"dn-faq-list\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group dn-faq-list\">"
            . "<!-- wp:details {\"className\":\"dn-q\"} -->\n<details class=\"wp-block-details dn-q\"><summary>" . esc_html($s['q1']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a1']) . "</p><!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n"
            . "<!-- wp:details {\"className\":\"dn-q\"} -->\n<details class=\"wp-block-details dn-q\"><summary>" . esc_html($s['q2']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a2']) . "</p><!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n"
            . "<!-- wp:details {\"className\":\"dn-q\"} -->\n<details class=\"wp-block-details dn-q\"><summary>" . esc_html($s['q3']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a3']) . "</p><!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n"
            . "<!-- wp:details {\"className\":\"dn-q\"} -->\n<details class=\"wp-block-details dn-q\"><summary>" . esc_html($s['q4']) . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a4']) . "</p><!-- /wp:paragraph --></details>\n<!-- /wp:details -->"
            . "</div>\n<!-- /wp:group --></div></div>\n<!-- /wp:group -->";

        $content  = implode("\n\n", $blocks);
        $existing = get_page_by_path($d['parent'] . '/' . $d['slug']);
        if ($existing instanceof WP_Post) {
            $pid = (int) $existing->ID;
        } else {
            $pid = wp_insert_post([
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_title'   => $d['title'],
                'post_name'    => $d['slug'],
                'post_parent'  => $parent_id,
                'post_content' => $content,
            ]);
            if (is_wp_error($pid)) continue;
            $pid = (int) $pid;
        }
        if ($pid > 0 && function_exists('pll_set_post_language')) {
            pll_set_post_language($pid, $lang);
        }
        if ($pid > 0) $created_map[$lang] = $pid;
    }
    if (count($created_map) > 1 && function_exists('pll_save_post_translations')) {
        pll_save_post_translations($created_map);
    }
    update_option('aamet_donate_pooja_v1_done', '1', false);
}
