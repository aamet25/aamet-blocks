<?php
/**
 * Donate Trio Native-Block Builder (Money, Food, Pooja items × EN/TA/HI).
 * Re-seeds all 9 Donate posts with 100% native core/* + locked aamet/* blocks:
 * ZERO core/html chunks, ZERO core/shortcode blocks.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

define('AAMET_DN_NATIVE_OPT', 'aamet_donate_trio_native_v1');

/**
 * Helper: render a native core/cover tile (uses real image URL if present, else gradient + editable "Photo [TBC]" chip).
 */
function aamet_nb_cover($url, $cls, $min_h = 180, $chip = 'Photo [TBC]') {
    $attrs = [
        'className'     => $cls,
        'minHeight'     => (int) $min_h,
        'minHeightUnit' => 'px',
        'dimRatio'      => $url ? 0 : 0,
    ];
    if ($url) {
        $attrs['url'] = esc_url_raw($url);
        $json = wp_json_encode($attrs);
        return "<!-- wp:cover {$json} -->\n"
            . "<div class=\"wp-block-cover {$cls}\" style=\"min-height:{$min_h}px\">"
            . "<span aria-hidden=\"true\" class=\"wp-block-cover__background has-background-dim-0 has-background-dim\"></span>"
            . "<img class=\"wp-block-cover__image-background\" alt=\"\" src=\"" . esc_url($url) . "\" data-object-fit=\"cover\"/>"
            . "<div class=\"wp-block-cover__inner-container\"><!-- wp:paragraph {\"className\":\"dn-ph-spacer\"} -->\n<p class=\"dn-ph-spacer\"></p>\n<!-- /wp:paragraph --></div>"
            . "</div>\n<!-- /wp:cover -->";
    }
    $json = wp_json_encode($attrs);
    return "<!-- wp:cover {$json} -->\n"
        . "<div class=\"wp-block-cover {$cls}\" style=\"min-height:{$min_h}px\">"
        . "<span aria-hidden=\"true\" class=\"wp-block-cover__background has-background-dim-0 has-background-dim\"></span>"
        . "<div class=\"wp-block-cover__inner-container\"><!-- wp:paragraph {\"className\":\"dn-photo-chip\"} -->\n"
        . "<p class=\"dn-photo-chip\">" . esc_html($chip) . "</p>\n"
        . "<!-- /wp:paragraph --></div>"
        . "</div>\n<!-- /wp:cover -->";
}

/**
 * Helper: lookup uploaded aamet_donate_photo featured image URLs keyed by _aamet_holder_key.
 */
function aamet_nb_money_photo_urls() {
    $out = [];
    $posts = get_posts([
        'post_type'      => 'aamet_donate_photo',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
    ]);
    foreach ($posts as $p) {
        $k = (string) get_post_meta($p->ID, '_aamet_holder_key', true);
        if ($k !== '' && has_post_thumbnail($p->ID)) {
            $out[$k] = (string) get_the_post_thumbnail_url($p->ID, 'full');
        }
    }
    return $out;
}

/**
 * Helper: build the shared native-block Trust / Certificates band.
 */
function aamet_nb_trust_band(array $s) {
    $certs = [
        ['dnC1t', 'dnC1d', '12A'],
        ['dnC2t', 'dnC2d', '80G'],
        ['dnC3t', 'dnC3d', 'CSR-1'],
        ['dnC4t', 'dnC4d', 'FCRA'],
    ];
    $cards = '';
    foreach ($certs as $c) {
        $t = $s[$c[0]] ?? $c[2];
        $d = $s[$c[1]] ?? '';
        $r = $s['dnReq'] ?? 'Request official copy';
        $mail = 'mailto:aamet2025@gmail.com?subject=' . rawurlencode('Request for ' . $c[2] . ' certificate — AAMET');
        $cards .= "<!-- wp:group {\"className\":\"dn-ccard is-style-dn-trust-card\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group dn-ccard is-style-dn-trust-card\">"
            . "<!-- wp:heading {\"level\":4} -->\n<h4 class=\"wp-block-heading\">" . esc_html($t) . "</h4>\n<!-- /wp:heading -->\n"
            . "<!-- wp:paragraph -->\n<p>" . esc_html($d) . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-req\"} -->\n<p class=\"dn-req\"><a href=\"" . esc_url($mail) . "\">" . esc_html($r) . " →</a></p>\n<!-- /wp:paragraph -->"
            . "</div>\n<!-- /wp:group -->\n";
    }
    return "<!-- wp:group {\"className\":\"dn-certs is-style-dn-trust-band\",\"anchor\":\"certificates\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
        . "<div id=\"certificates\" class=\"wp-block-group dn-certs is-style-dn-trust-band\">"
        . "<!-- wp:group {\"className\":\"wrap\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
        . "<div class=\"wp-block-group wrap\">"
        . "<!-- wp:paragraph {\"className\":\"dn-kicker\"} -->\n<p class=\"dn-kicker\">" . esc_html($s['dnCertK'] ?? 'Transparent · Verified · Tax-benefit ready') . "</p>\n<!-- /wp:paragraph -->\n"
        . "<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">" . esc_html($s['dnCertH'] ?? 'Your giving is protected and recognised') . "</h2>\n<!-- /wp:heading -->\n"
        . "<!-- wp:group {\"className\":\"dn-cgrid\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
        . "<div class=\"wp-block-group dn-cgrid\">\n" . $cards . "</div>\n<!-- /wp:group -->"
        . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->";
}

/**
 * Build native post_content for Money, Food, or Pooja page in EN/TA/HI.
 */
function aamet_nb_build_page($page_key, $lang) {
    $dn_file = get_template_directory() . '/inc/donate-seed/dn_str.json';
    $dn_all  = file_exists($dn_file) ? json_decode((string) file_get_contents($dn_file), true) : [];
    $dn_s    = array_merge($dn_all['en'] ?? [], $dn_all[$lang] ?? []);
    $f_s     = function_exists('aamet_food_strings') ? aamet_food_strings($lang) : [];
    $p_s     = function_exists('aamet_pooja_strings') ? aamet_pooja_strings($lang) : [];

    $home_url    = function_exists('pll_home_url') ? pll_home_url($lang) : home_url('/');
    $parent_slug = $lang === 'en' ? 'donate' : ('donate-' . $lang);
    $money_pg    = get_page_by_path($parent_slug);
    $money_url   = ($money_pg instanceof WP_Post) ? get_permalink($money_pg->ID) : home_url($lang === 'en' ? '/donate/' : "/{$lang}/{$parent_slug}/");

    $blocks = [];
    $blocks[] = '<!-- wp:aamet/donate-tabs {"active":"' . esc_attr($page_key) . '","lock":{"move":true,"remove":true}} /-->';

    if ($page_key === 'money') {
        $photos = aamet_nb_money_photo_urls();
        $hero_bg = $photos['hero'] ?? '';
        $hero_inner = "<!-- wp:group {\"className\":\"wrap\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group wrap\">"
            . "<!-- wp:group {\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group\">"
            . "<!-- wp:paragraph {\"className\":\"dn-eyebrow\"} -->\n<p class=\"dn-eyebrow\">" . esc_html($dn_s['dnSupport'] ?? '') . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:heading {\"level\":2,\"className\":\"dn-h2\"} -->\n<h2 class=\"wp-block-heading dn-h2\">" . esc_html($dn_s['dnH2'] ?? '') . "</h2>\n<!-- /wp:heading -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-lead\"} -->\n<p class=\"dn-lead\">" . esc_html($dn_s['dnLead'] ?? '') . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:group {\"className\":\"dn-badges\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group dn-badges\">"
            . "<!-- wp:paragraph {\"className\":\"dn-badge\"} -->\n<p class=\"dn-badge\">" . esc_html($dn_s['dnB1'] ?? '12A Tax-Exempt') . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-badge\"} -->\n<p class=\"dn-badge\">" . esc_html($dn_s['dnB2'] ?? '80G · 50% Deduction') . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-badge\"} -->\n<p class=\"dn-badge\">" . esc_html($dn_s['dnB3'] ?? 'CSR-1 Registered') . "</p>\n<!-- /wp:paragraph -->"
            . "</div>\n<!-- /wp:group -->\n"
            . "<!-- wp:group {\"className\":\"dn-stats\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group dn-stats\">"
            . "<!-- wp:group {\"className\":\"dn-stat\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-stat\"><!-- wp:paragraph --><p><b>6</b></p><!-- /wp:paragraph --><!-- wp:paragraph --><p><span>" . esc_html($dn_s['dnS1'] ?? 'Swamigals in the lineage') . "</span></p><!-- /wp:paragraph --></div>\n<!-- /wp:group -->\n"
            . "<!-- wp:group {\"className\":\"dn-stat\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-stat\"><!-- wp:paragraph --><p><b>9</b></p><!-- /wp:paragraph --><!-- wp:paragraph --><p><span>" . esc_html($dn_s['dnS2'] ?? 'Archived musical works') . "</span></p><!-- /wp:paragraph --></div>\n<!-- /wp:group -->\n"
            . "<!-- wp:group {\"className\":\"dn-stat\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-stat\"><!-- wp:paragraph --><p><b>6</b></p><!-- /wp:paragraph --><!-- wp:paragraph --><p><span>" . esc_html($dn_s['dnS3'] ?? 'Vocational trades taught') . "</span></p><!-- /wp:paragraph --></div>\n<!-- /wp:group -->"
            . "</div>\n<!-- /wp:group -->\n"
            . "<!-- wp:group {\"className\":\"dn-inset\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group dn-inset\">"
            . aamet_nb_cover($photos['heroInset'] ?? '', 'dn-inset-cover is-style-dn-cover', 160)
            . "<!-- wp:paragraph {\"className\":\"dn-inset-cap\"} -->\n<p class=\"dn-inset-cap\">" . esc_html($dn_s['dnCapInset'] ?? 'Braille music notation class · Puducherry [TBC]') . "</p>\n<!-- /wp:paragraph -->"
            . "</div>\n<!-- /wp:group -->"
            . "</div>\n<!-- /wp:group -->\n"
            . '<!-- wp:aamet/donate-panel {"mode":"card","lock":{"move":true,"remove":true}} /-->'
            . "</div>\n<!-- /wp:group -->";

        $blocks[] = "<!-- wp:group {\"className\":\"dn-hero\",\"anchor\":\"donate-hero\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div id=\"donate-hero\" class=\"wp-block-group dn-hero\">"
            . ($hero_bg ? aamet_nb_cover($hero_bg, 'dn-hero-cover', 460) : '')
            . $hero_inner
            . "</div>\n<!-- /wp:group -->";

        // 4 Impact Cards
        $imp_map = [
            ['imp1', '₹500', 'dnI1t', 'dnI1d', '500'],
            ['imp2', '₹1,000', 'dnI2t', 'dnI2d', '1000'],
            ['imp3', '₹2,500', 'dnI3t', 'dnI3d', '2500'],
            ['imp4', '₹5,000', 'dnI4t', 'dnI4d', '5000'],
        ];
        $cards = '';
        foreach ($imp_map as $im) {
            $cards .= "<!-- wp:group {\"className\":\"dn-icard is-style-dn-icard\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
                . "<div class=\"wp-block-group dn-icard is-style-dn-icard\">"
                . aamet_nb_cover($photos[$im[0]] ?? '', 'dn-icard-cover is-style-dn-cover', 180)
                . "<!-- wp:group {\"className\":\"dn-icard-b\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
                . "<div class=\"wp-block-group dn-icard-b\">"
                . "<!-- wp:heading {\"level\":3,\"className\":\"amt\"} -->\n<h3 class=\"wp-block-heading amt\">" . esc_html($im[1]) . "</h3>\n<!-- /wp:heading -->\n"
                . "<!-- wp:heading {\"level\":4} -->\n<h4 class=\"wp-block-heading\">" . esc_html($dn_s[$im[2]] ?? '') . "</h4>\n<!-- /wp:heading -->\n"
                . "<!-- wp:paragraph -->\n<p>" . esc_html($dn_s[$im[3]] ?? '') . "</p>\n<!-- /wp:paragraph -->\n"
                . "<!-- wp:paragraph {\"className\":\"dn-give-link\"} -->\n<p class=\"dn-give-link\"><a class=\"dn-give\" href=\"#dnCard\">" . esc_html($dn_s['dnGive'] ?? 'Give this') . " →</a></p>\n<!-- /wp:paragraph -->"
                . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->\n";
        }
        $blocks[] = "<!-- wp:group {\"className\":\"dn-sec\",\"anchor\":\"impact\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div id=\"impact\" class=\"wp-block-group dn-sec\"><!-- wp:group {\"className\":\"wrap\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group wrap\">"
            . "<!-- wp:paragraph {\"className\":\"dn-kicker\"} -->\n<p class=\"dn-kicker\">" . esc_html($dn_s['dnImpK'] ?? '') . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">" . esc_html($dn_s['dnImpH'] ?? '') . "</h2>\n<!-- /wp:heading -->\n"
            . "<!-- wp:group {\"className\":\"dn-impacts\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-impacts\">\n" . $cards . "</div>\n<!-- /wp:group -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-small\"} -->\n<p class=\"dn-small\">" . esc_html($dn_s['dnImpNote'] ?? '') . "</p>\n<!-- /wp:paragraph -->"
            . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->";

        // Story Collage + Body
        $blocks[] = "<!-- wp:group {\"className\":\"dn-story\",\"anchor\":\"story\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div id=\"story\" class=\"wp-block-group dn-story\"><!-- wp:group {\"className\":\"wrap dn-story-grid\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group wrap dn-story-grid\">"
            . "<!-- wp:group {\"className\":\"dn-collage\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-collage\">"
            . aamet_nb_cover($photos['story1'] ?? '', 'dn-c1 is-style-dn-collage-tile', 160)
            . aamet_nb_cover($photos['story2'] ?? '', 'dn-c2 is-style-dn-collage-tile', 160)
            . aamet_nb_cover($photos['story3'] ?? '', 'dn-c3 is-style-dn-collage-tile', 160)
            . "</div>\n<!-- /wp:group -->\n"
            . "<!-- wp:group {\"className\":\"dn-story-body\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-story-body\">"
            . "<!-- wp:paragraph {\"className\":\"dn-kicker\"} -->\n<p class=\"dn-kicker\">" . esc_html($dn_s['dnStoryK'] ?? '') . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">" . esc_html($dn_s['dnStoryH'] ?? '') . "</h2>\n<!-- /wp:heading -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-story-p\"} -->\n<p class=\"dn-story-p\">" . esc_html($dn_s['dnStoryP'] ?? '') . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-assure-line\"} -->\n<p class=\"dn-assure-line\">" . esc_html($dn_s['dnAssure'] ?? '') . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:group {\"className\":\"dn-who\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-who\">"
            . (!empty($photos['portrait']) ? "<!-- wp:image {\"className\":\"dn-avatar-img\"} -->\n<figure class=\"wp-block-image dn-avatar-img\"><img src=\"" . esc_url($photos['portrait']) . "\" alt=\"President\"/></figure>\n<!-- /wp:image -->\n" : '')
            . "<!-- wp:paragraph -->\n<p><strong>“Kalaimamani” Dr. R. Sivaraman</strong> — " . esc_html($dn_s['dnWhoNote'] ?? 'message from the Trust [TBC]') . "</p>\n<!-- /wp:paragraph -->"
            . "</div>\n<!-- /wp:group -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-story-cta\"} -->\n<p class=\"dn-story-cta\"><a class=\"btn btn-gold\" href=\"#dnCard\">" . esc_html($dn_s['dnStoryCta'] ?? 'Support this work') . "</a></p>\n<!-- /wp:paragraph -->"
            . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->";

        $blocks[] = aamet_nb_trust_band($dn_s);

        // FAQ (4 collapsed core/details)
        $faqs = '';
        for ($qi = 1; $qi <= 4; $qi++) {
            $faqs .= "<!-- wp:details {\"className\":\"dn-q\"} -->\n<details class=\"wp-block-details dn-q\"><summary>" . esc_html($dn_s['dnQ' . $qi] ?? '') . "</summary><!-- wp:paragraph --><p>" . esc_html($dn_s['dnA' . $qi] ?? '') . "</p><!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n";
        }
        $blocks[] = "<!-- wp:group {\"className\":\"dn-faq\",\"anchor\":\"faq\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div id=\"faq\" class=\"wp-block-group dn-faq\"><!-- wp:group {\"className\":\"wrap\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group wrap\">"
            . "<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">" . esc_html($dn_s['dnFaqH'] ?? 'Questions donors ask') . "</h2>\n<!-- /wp:heading -->\n"
            . "<!-- wp:group {\"className\":\"dn-faq-grid\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-faq-grid\">"
            . "<!-- wp:group {\"className\":\"dn-faq-photo\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-faq-photo\">"
            . aamet_nb_cover($photos['faq'] ?? '', 'dn-faq-cover is-style-dn-cover', 220)
            . "<!-- wp:paragraph {\"className\":\"dn-faq-cap\"} -->\n<p class=\"dn-faq-cap\">" . esc_html($dn_s['dnCapFaq'] ?? 'The Trust, Lawspet, Puducherry [TBC]') . "</p>\n<!-- /wp:paragraph -->"
            . "</div>\n<!-- /wp:group -->\n"
            . "<!-- wp:group {\"className\":\"dn-faq-list\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-faq-list\">\n" . $faqs . "</div>\n<!-- /wp:group -->"
            . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->";

        return implode("\n\n", $blocks);
    }

    // FOOD or POOJA
    $is_pooja = ($page_key === 'pooja');
    $s = $is_pooja ? array_merge($f_s, $p_s) : $f_s;
    $impact_defs = $is_pooja ? [
        'en' => [['[TBC]', '1 kg camphor', 'Evening aarti for a month of class days.'], ['[TBC]', '5 L lamp oil', 'Lamps lit through a term of evening practice.'], ['[TBC]', '100 cotton wicks', 'Daily deepam for a month.'], ['[TBC]', 'Festival garland set', 'Flowers for Guru Pooja week.']],
        'ta' => [['[TBC]', '1 கிலோ கற்பூரம்', 'ஒரு மாத வகுப்பு நாட்களின் மாலை ஆரத்தி.'], ['[TBC]', '5 லிட்டர் விளக்கு எண்ணெய்', 'ஒரு பருவத்தின் மாலைப் பயிற்சி தீபங்களுக்கு.'], ['[TBC]', '100 பஞ்சு திரி', 'ஒரு மாத தினசரி தீபத்திற்கு.'], ['[TBC]', 'விழா மாலைத் தொகுப்பு', 'குரு பூஜை வாரத்திற்கான மலர்கள்.']],
        'hi' => [['[TBC]', '1 किग्रा कपूर', 'एक माह की कक्षाओं हेतु संध्या आरती।'], ['[TBC]', '5 लीटर दीपक तेल', 'एक सत्र के संध्या अभ्यास हेतु दीप।'], ['[TBC]', '100 बत्तियाँ', 'एक माह का दैनिक दीपम।'], ['[TBC]', 'उत्सव माला सेट', 'गुरु पूजा सप्ताह हेतु फूल।']],
    ] : [
        'en' => [['[TBC]', '25 kg rice', 'Example staple pack for resident learners.'], ['[TBC]', '10 kg pulses', 'Protein-rich lentils for daily meals.'], ['[TBC]', '5 L cooking oil', 'Essential cooking oil for the kitchen.'], ['[TBC]', 'A week of vegetables & fruits', 'Fresh produce arranged with the Trust.']],
        'ta' => [['[TBC]', '25 கிலோ அரிசி', 'தங்கிப் பயிலும் மாணவர்களுக்கான எடுத்துக்காட்டு.'], ['[TBC]', '10 கிலோ பருப்பு', 'அன்றாட உணவிற்கான புரதப் பருப்பு.'], ['[TBC]', '5 லிட்டர் எண்ணெய்', 'சமையலறைக்கான அத்தியாவசிய எண்ணெய்.'], ['[TBC]', 'ஒரு வார காய்கறி & பழங்கள்', 'அறக்கட்டளை ஏற்பாட்டின்படி புதிய பொருட்கள்.']],
        'hi' => [['[TBC]', '25 किलो चावल', 'आवासीय शिक्षार्थियों हेतु उदाहरण पैक।'], ['[TBC]', '10 किलो दाल', 'दैनिक भोजन हेतु प्रोटीन युक्त दाल।'], ['[TBC]', '5 ली. खाना पकाने का तेल', 'रसोई हेतु आवश्यक तेल।'], ['[TBC]', 'एक सप्ताह की सब्ज़ियाँ व फल', 'ट्रस्ट समन्वय से ताज़ी सामग्री।']],
    ];

    $blocks[] = "<!-- wp:group {\"className\":\"dn-hero fp-hero\",\"anchor\":\"{$page_key}-hero\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
        . "<div id=\"{$page_key}-hero\" class=\"wp-block-group dn-hero fp-hero\">"
        . "<!-- wp:group {\"className\":\"wrap\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group wrap\">"
        . "<!-- wp:group {\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group\">"
        . "<!-- wp:paragraph {\"className\":\"dn-eyebrow\"} -->\n<p class=\"dn-eyebrow\">" . esc_html($s['kicker'] ?? '') . "</p>\n<!-- /wp:paragraph -->\n"
        . "<!-- wp:heading {\"level\":1,\"className\":\"dn-h2\"} -->\n<h1 class=\"wp-block-heading dn-h2\">" . esc_html($s['h1'] ?? '') . "</h1>\n<!-- /wp:heading -->\n"
        . "<!-- wp:paragraph {\"className\":\"dn-lead\"} -->\n<p class=\"dn-lead\"><strong>" . esc_html($s['heroLine'] ?? '') . "</strong> " . esc_html($s['lead'] ?? '') . "</p>\n<!-- /wp:paragraph -->\n"
        . "<!-- wp:group {\"className\":\"dn-badges\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-badges\">"
        . "<!-- wp:paragraph {\"className\":\"dn-badge\"} -->\n<p class=\"dn-badge\">12A Tax-Exempt</p>\n<!-- /wp:paragraph -->\n"
        . "<!-- wp:paragraph {\"className\":\"dn-badge\"} -->\n<p class=\"dn-badge\">CSR-1 Registered</p>\n<!-- /wp:paragraph -->\n"
        . "<!-- wp:paragraph {\"className\":\"dn-badge\"} -->\n<p class=\"dn-badge\">Photo [TBC]</p>\n<!-- /wp:paragraph -->"
        . "</div>\n<!-- /wp:group -->"
        . "</div>\n<!-- /wp:group -->\n"
        . '<!-- wp:aamet/food-pledge {"kind":"' . esc_attr($page_key) . '","lock":{"move":true,"remove":true}} /-->'
        . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->";

    $cards = '';
    foreach ($impact_defs[$lang] ?? $impact_defs['en'] as $ic) {
        $cards .= "<!-- wp:group {\"className\":\"dn-icard is-style-dn-icard\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
            . "<div class=\"wp-block-group dn-icard is-style-dn-icard\">"
            . aamet_nb_cover('', 'dn-icard-cover is-style-dn-cover', 180)
            . "<!-- wp:group {\"className\":\"dn-icard-b\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-icard-b\">"
            . "<!-- wp:heading {\"level\":3,\"className\":\"amt\"} -->\n<h3 class=\"wp-block-heading amt\">" . esc_html($ic[0]) . "</h3>\n<!-- /wp:heading -->\n"
            . "<!-- wp:heading {\"level\":4} -->\n<h4 class=\"wp-block-heading\">" . esc_html($ic[1]) . "</h4>\n<!-- /wp:heading -->\n"
            . "<!-- wp:paragraph -->\n<p>" . esc_html($ic[2]) . "</p>\n<!-- /wp:paragraph -->\n"
            . "<!-- wp:paragraph {\"className\":\"dn-give-link\"} -->\n<p class=\"dn-give-link\"><a class=\"dn-give\" href=\"#fpCard\">" . esc_html($s['giveThis'] ?? 'Give this') . " →</a></p>\n<!-- /wp:paragraph -->"
            . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->\n";
    }
    $blocks[] = "<!-- wp:group {\"className\":\"dn-sec\",\"anchor\":\"{$page_key}-impact\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
        . "<div id=\"{$page_key}-impact\" class=\"wp-block-group dn-sec\"><!-- wp:group {\"className\":\"wrap\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group wrap\">"
        . "<!-- wp:paragraph {\"className\":\"dn-kicker\"} -->\n<p class=\"dn-kicker\">" . esc_html($s['impKicker'] ?? '') . "</p>\n<!-- /wp:paragraph -->\n"
        . "<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">" . esc_html($s['impHead'] ?? '') . "</h2>\n<!-- /wp:heading -->\n"
        . "<!-- wp:group {\"className\":\"dn-impacts\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-impacts\">\n" . $cards . "</div>\n<!-- /wp:group -->\n"
        . "<!-- wp:paragraph {\"className\":\"dn-small\"} -->\n<p class=\"dn-small\">" . esc_html($s['impFoot'] ?? '') . "</p>\n<!-- /wp:paragraph -->"
        . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->";

    $blocks[] = "<!-- wp:group {\"className\":\"dn-story\",\"anchor\":\"{$page_key}-story\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
        . "<div id=\"{$page_key}-story\" class=\"wp-block-group dn-story\"><!-- wp:group {\"className\":\"wrap dn-story-grid\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group wrap dn-story-grid\">"
        . "<!-- wp:group {\"className\":\"dn-collage\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-collage\">"
        . aamet_nb_cover('', 'dn-c1 is-style-dn-collage-tile', 140)
        . aamet_nb_cover('', 'dn-c2 is-style-dn-collage-tile', 140)
        . aamet_nb_cover('', 'dn-c3 is-style-dn-collage-tile', 140)
        . "</div>\n<!-- /wp:group -->\n"
        . "<!-- wp:group {\"className\":\"dn-story-body\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-story-body\">"
        . "<!-- wp:paragraph {\"className\":\"dn-kicker\"} -->\n<p class=\"dn-kicker\">" . esc_html($s['storyKicker'] ?? '') . "</p>\n<!-- /wp:paragraph -->\n"
        . "<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">" . esc_html($s['storyHead'] ?? '') . "</h2>\n<!-- /wp:heading -->\n"
        . "<!-- wp:paragraph {\"className\":\"dn-story-p\"} -->\n<p class=\"dn-story-p\">" . esc_html($s['storyPara'] ?? '') . "</p>\n<!-- /wp:paragraph -->\n"
        . "<!-- wp:paragraph {\"className\":\"fp-cross-card\"} -->\n<p class=\"fp-cross-card\"><strong>" . esc_html($s['crossTitle'] ?? '') . "</strong> <a class=\"btn btn-gold\" href=\"" . esc_url($money_url) . "\">" . esc_html($s['crossBtn'] ?? 'Donate Money →') . "</a></p>\n<!-- /wp:paragraph -->"
        . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->";

    $blocks[] = aamet_nb_trust_band($dn_s);

    $faqs = '';
    for ($qi = 1; $qi <= 4; $qi++) {
        $faqs .= "<!-- wp:details {\"className\":\"dn-q\"} -->\n<details class=\"wp-block-details dn-q\"><summary>" . esc_html($s['q' . $qi] ?? '') . "</summary><!-- wp:paragraph --><p>" . esc_html($s['a' . $qi] ?? '') . "</p><!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n";
    }
    $blocks[] = "<!-- wp:group {\"className\":\"dn-faq\",\"anchor\":\"{$page_key}-faq\",\"lock\":{\"move\":true,\"remove\":true}} -->\n"
        . "<div id=\"{$page_key}-faq\" class=\"wp-block-group dn-faq\"><!-- wp:group {\"className\":\"wrap\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group wrap\">"
        . "<!-- wp:heading {\"level\":2} -->\n<h2 class=\"wp-block-heading\">" . esc_html($s['faqHead'] ?? '') . "</h2>\n<!-- /wp:heading -->\n"
        . "<!-- wp:group {\"className\":\"dn-faq-list\",\"lock\":{\"move\":true,\"remove\":true}} -->\n<div class=\"wp-block-group dn-faq-list\">\n" . $faqs . "</div>\n<!-- /wp:group -->"
        . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->";

    return implode("\n\n", $blocks);
}

/**
 * Guarded one-time conversion of all 9 Donate pages (Money, Food, Pooja × EN/TA/HI)
 * to 100% native blocks. Preserves page IDs, slugs, and Polylang translation links.
 */
add_action('admin_init', function () {
    if (!current_user_can('publish_pages') || wp_doing_ajax()) return;
    if (get_option(AAMET_DN_NATIVE_OPT) === '1') return;

    $map = [
        ['money', 'en', 'donate'],
        ['money', 'ta', 'donate-ta'],
        ['money', 'hi', 'donate-hi'],
        ['food',  'en', 'donate/food'],
        ['food',  'ta', 'donate-ta/food-ta'],
        ['food',  'hi', 'donate-hi/food-hi'],
        ['pooja', 'en', 'donate/pooja-items'],
        ['pooja', 'ta', 'donate-ta/pooja-items-ta'],
        ['pooja', 'hi', 'donate-hi/pooja-items-hi'],
    ];

    foreach ($map as $row) {
        $pg = get_page_by_path($row[2]);
        if (!$pg instanceof WP_Post) continue;
        wp_update_post([
            'ID'           => (int) $pg->ID,
            'post_content' => aamet_nb_build_page($row[0], $row[1]),
        ]);
    }

    update_option(AAMET_DN_NATIVE_OPT, '1', false);
}, 40);
