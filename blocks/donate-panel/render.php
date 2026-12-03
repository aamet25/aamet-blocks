<?php
/**
 * Render callback for aamet/donate-panel.
 * Reads bank/UPI/QR/impact from Trust Content -> Donation (aamet_get_content()['donation'])
 * and EN/TA/HI strings verbatim from inc/donate-seed/dn_str.json.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$lang = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';

$dn_file = get_template_directory() . '/inc/donate-seed/dn_str.json';
$dn_all  = file_exists($dn_file) ? json_decode((string) file_get_contents($dn_file), true) : [];
$dn_en   = isset($dn_all['en']) && is_array($dn_all['en']) ? $dn_all['en'] : [];
$dn_loc  = isset($dn_all[$lang]) && is_array($dn_all[$lang]) ? $dn_all[$lang] : [];
$s       = array_merge($dn_en, $dn_loc);
$tr      = function ($k, $fallback = '') use ($s) {
    return isset($s[$k]) && $s[$k] !== '' ? $s[$k] : $fallback;
};

$content  = function_exists('aamet_get_content') ? aamet_get_content() : [];
$donation = isset($content['donation']) && is_array($content['donation']) ? $content['donation'] : [];
$bank     = isset($donation['bank']) && is_array($donation['bank']) ? $donation['bank'] : [];
$payee    = !empty($bank['payee']) ? $bank['payee'] : 'Arutguru Acchuthadasar Musical & Educational Trust';
$bank_ac  = !empty($bank['name']) && !empty($bank['number'])
    ? ($bank['name'] . ' · A/c ' . $bank['number'] . (!empty($bank['ifsc']) ? ' · IFSC ' . $bank['ifsc'] : ''))
    : '[TBC — Trust Bank Details]';
$vpa      = !empty($donation['vpa']) ? $donation['vpa'] : '[TBC]';
$qr_url   = !empty($donation['qr_image']) ? $donation['qr_image'] : (get_template_directory_uri() . '/assets/img/photos/qr_code/Qr_Code.jpeg');

$imp1000  = $tr('dnL1000', '₹1,000 funds one month of music tuition for a deserving learner.');
if (isset($donation['impact']['1000']) && function_exists('aamet_pick_lang')) {
    $picked = aamet_pick_lang($donation['impact']['1000'], $lang);
    if ($picked) {
        $imp1000 = $picked;
    }
}

$founder_role = function_exists('aamet_pick_lang')
    ? aamet_pick_lang(['en' => 'Founder-cum-President', 'ta' => 'நிறுவனர் மற்றும் தலைவர்', 'hi' => 'संस्थापक-सह-अध्यक्ष'], $lang)
    : 'Founder-cum-President';

$mode = (isset($attributes['mode']) && $attributes['mode'] === 'full') ? 'full' : 'card';
$raw_tiers = isset($attributes['tiers']) ? (string) $attributes['tiers'] : '500,1000,2500,5000,10000';
$tiers = array_values(array_filter(array_map('absint', explode(',', $raw_tiers)), function ($n) {
    return $n >= 100;
}));
if (empty($tiers)) {
    $tiers = [500, 1000, 2500, 5000, 10000];
}
$default_amt = in_array(1000, $tiers, true) ? 1000 : $tiers[0];
$allow_custom = !isset($attributes['allowCustom']) || (bool) $attributes['allowCustom'];
$show_qr = !isset($attributes['showQr']) || (bool) $attributes['showQr'];
$show_bank = !isset($attributes['showBankDetails']) || (bool) $attributes['showBankDetails'];
$upi_note_attr = trim((string) ($attributes['upiNote'] ?? ''));
$note_map = [
    'en' => trim((string) ($attributes['receiptNoteEn'] ?? '')),
    'ta' => trim((string) ($attributes['receiptNoteTa'] ?? '')),
    'hi' => trim((string) ($attributes['receiptNoteHi'] ?? '')),
];
$receipt_note = $note_map[$lang] ?: $note_map['en'];
$fmt_inr = function ($n) {
    $s_n = (string) (int) $n;
    if (strlen($s_n) > 3) {
        $last3 = substr($s_n, -3);
        $rest  = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($s_n, 0, -3));
        return '₹' . $rest . ',' . $last3;
    }
    return '₹' . $s_n;
};

$js_strings = [
    'dnL500'     => $tr('dnL500'),
    'dnL1000'    => $imp1000,
    'dnL2500'    => $tr('dnL2500'),
    'dnL5000'    => $tr('dnL5000'),
    'dnL10000'   => $tr('dnL10000'),
    'dnLCustom'  => $tr('dnLCustom'),
    'dnDonate'   => $tr('dnDonate', 'Donate {amt} securely'),
    'dnNoteUpi'  => $upi_note_attr !== '' ? $upi_note_attr : $tr('dnNoteUpi'),
    'dnNoteCard' => $tr('dnNoteCard'),
    'dnNoteBank' => $tr('dnNoteBank'),
    'dnDoneH'    => $tr('dnDoneH'),
    'dnDoneSub'  => $receipt_note !== '' ? $receipt_note : $tr('dnDoneSub'),
    'dnRef'      => $tr('dnRef'),
    'dnAmount'   => $tr('dnAmount'),
    'dnMethod'   => $tr('dnMethod'),
    'dnDonor'    => $tr('dnDonor'),
    'dnAnonymous'=> $tr('dnAnonymous'),
    'dnCopy'     => $tr('dnCopy'),
    'dnCopied'   => $tr('dnCopied'),
    'dnWa'       => $tr('dnWa'),
    'dnMail'     => $tr('dnMail'),
    'dnUpiPay'   => $tr('dnUpiPay', 'Pay {amt} with UPI app'),
    'dnAgain'    => $tr('dnAgain'),
    'dnBankName' => $tr('dnBankName'),
    'dnBankNo'   => $tr('dnBankNo'),
    'dnIfsc'     => $tr('dnIfsc'),
    'dnBranch'   => $tr('dnBranch'),
    'dnUpiId'    => $tr('dnUpiId'),
    'dnStep1'    => $tr('dnStep1'),
    'dnStep2'    => $tr('dnStep2'),
    'dnGiveToast'=> $tr('dnGiveToast', '{amt} selected — complete the gift form'),
    'dnUpi'      => $tr('dnUpi', 'UPI'),
    'dnBank'     => $tr('dnBank', 'Bank transfer'),
    'dnCard'     => $tr('dnCard', 'Card / NB'),
];

$bank_payload = [
    'payee'  => $payee,
    'bankAc' => $bank_ac,
    'number' => !empty($bank['number']) ? $bank['number'] : '',
    'ifsc'   => !empty($bank['ifsc']) ? $bank['ifsc'] : '',
    'branch' => !empty($bank['branch']) ? $bank['branch'] : '',
    'vpa'    => $vpa,
];

$dn_photo_posts = get_posts([
    'post_type'      => 'aamet_donate_photo',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'orderby'        => ['menu_order' => 'ASC', 'ID' => 'ASC'],
]);
$dn_slots = [];
foreach ($dn_photo_posts as $dp) {
    $k = (string) get_post_meta($dp->ID, '_aamet_holder_key', true);
    if ($k !== '') {
        $dn_slots[$k] = $dp;
    }
}
$tbc_lbl = $tr('dnPhotoTbc', 'Photo [TBC]');
$dn_img  = function ($key, $cls, $alt_key, $glyph, $h1, $h2, $seed) use ($dn_slots, $lang, $tr, $tbc_lbl) {
    $post_obj = $dn_slots[$key] ?? null;
    $pid      = $post_obj ? (int) $post_obj->ID : 0;
    $alt      = $pid && function_exists('aamet_pick_holder_meta') ? aamet_pick_holder_meta($pid, '_aamet_holder_alt', $lang) : '';
    if ($alt === '') {
        $alt = $tr($alt_key, '');
    }
    if (function_exists('aamet_render_holder_media')) {
        return aamet_render_holder_media($pid, $cls, $alt, $tbc_lbl, [
            'h1' => $h1, 'h2' => $h2, 'glyph' => $glyph, 'seed' => $seed,
        ]);
    }
    return '';
};
$dn_cap = function ($key, $str_key) use ($dn_slots, $lang, $tr) {
    $post_obj = $dn_slots[$key] ?? null;
    if ($post_obj && function_exists('aamet_pick_holder_meta')) {
        $c = aamet_pick_holder_meta((int) $post_obj->ID, '_aamet_holder_desc', $lang);
        if ($c !== '') return $c;
    }
    return $tr($str_key, '');
};

$wrapper_attrs = get_block_wrapper_attributes();
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-donate data-qr="<?php echo esc_url($qr_url); ?>" data-strings="<?php echo esc_attr(wp_json_encode($js_strings)); ?>" data-bank="<?php echo esc_attr(wp_json_encode($bank_payload)); ?>">
  <?php if ($mode === 'full') : ?>
  <section class="dn-hero" id="donate-hero">
    <?php if (!empty($dn_slots['hero']) && has_post_thumbnail($dn_slots['hero']->ID)) : ?>
      <img class="dn-hero-bg" src="<?php echo esc_url(get_the_post_thumbnail_url($dn_slots['hero']->ID, 'full')); ?>" alt="" aria-hidden="true">
    <?php endif; ?>
    <div class="wrap">
      <div>
        <span class="dn-eyebrow"><?php echo esc_html($tr('dnSupport')); ?></span>
        <h2 class="dn-h2"><?php echo esc_html($tr('dnH2')); ?></h2>
        <p class="dn-lead"><?php echo esc_html($tr('dnLead')); ?></p>
        <div class="dn-badges">
          <span class="dn-badge"><svg class="ic" aria-hidden="true"><use href="#i-check"/></svg> <?php echo esc_html($tr('dnB1')); ?></span>
          <span class="dn-badge"><svg class="ic" aria-hidden="true"><use href="#i-check"/></svg> <?php echo esc_html($tr('dnB2')); ?></span>
          <span class="dn-badge"><svg class="ic" aria-hidden="true"><use href="#i-check"/></svg> <?php echo esc_html($tr('dnB3')); ?></span>
        </div>
        <div class="dn-stats">
          <div class="dn-stat"><b>6</b><span><?php echo esc_html($tr('dnS1')); ?></span></div>
          <div class="dn-stat"><b>9</b><span><?php echo esc_html($tr('dnS2')); ?></span></div>
          <div class="dn-stat"><b>6</b><span><?php echo esc_html($tr('dnS3')); ?></span></div>
        </div>
        <figure class="dn-inset">
          <?php echo $dn_img('heroInset', 'dn-inset-img', 'dnAltInset', 'mic', '#7A1F2B', '#D9A62E', 705); ?>
          <figcaption><?php echo esc_html($dn_cap('heroInset', 'dnCapInset')); ?></figcaption>
        </figure>
      </div>
  <?php endif; ?>

      <div class="dn-card" id="dnCard">
        <div id="dnCardBody">
          <h3 id="dnCardH" tabindex="-1"><?php echo esc_html($tr('dnMake')); ?></h3>
          <p class="dn-sub"><?php echo esc_html($tr('dnSub')); ?></p>

          <div class="dn-label"><?php echo esc_html($tr('dnChoose')); ?></div>
          <div class="dn-amts">
            <?php foreach ($tiers as $t_amt) : $is_def = ($t_amt === $default_amt); ?>
              <button type="button" class="dn-amt" data-amt="<?php echo (int) $t_amt; ?>" aria-pressed="<?php echo $is_def ? 'true' : 'false'; ?>"><?php echo esc_html($fmt_inr($t_amt)); ?></button>
            <?php endforeach; ?>
            <?php if ($allow_custom) : ?>
              <button type="button" class="dn-amt" data-amt="other" aria-pressed="false"><?php echo esc_html($tr('dnOther')); ?></button>
            <?php endif; ?>
          </div>
          <?php if ($allow_custom) : ?>
          <div class="dn-other" id="dnOtherWrap">
            <input type="number" class="dn-in" id="dnCustomAmt" min="100" step="1" placeholder="<?php echo esc_attr($tr('dnOtherPh')); ?>" aria-label="<?php echo esc_attr($tr('dnOtherPh')); ?>">
          </div>
          <?php endif; ?>

          <div class="dn-impact" id="dnImpact"><?php echo esc_html($js_strings['dnL' . $default_amt] ?? $imp1000); ?></div>

          <form id="dnForm" novalidate>
            <div class="dn-field">
              <label class="dn-fl" for="dnName"><?php echo esc_html($tr('dnName')); ?> *</label>
              <input class="dn-in" id="dnName" type="text" required autocomplete="name">
              <div class="dn-err"><?php echo esc_html($tr('dnErrName')); ?></div>
            </div>
            <div class="dn-row2">
              <div class="dn-field">
                <label class="dn-fl" for="dnEmail"><?php echo esc_html($tr('dnEmail')); ?> *</label>
                <input class="dn-in" id="dnEmail" type="email" required autocomplete="email">
                <div class="dn-err"><?php echo esc_html($tr('dnErrEmail')); ?></div>
              </div>
              <div class="dn-field">
                <label class="dn-fl" for="dnMobile"><?php echo esc_html($tr('dnMobile')); ?> *</label>
                <input class="dn-in" id="dnMobile" type="tel" required autocomplete="tel" maxlength="10">
                <div class="dn-err"><?php echo esc_html($tr('dnErrMobile')); ?></div>
              </div>
            </div>
            <div class="dn-field">
              <label class="dn-fl" for="dnPan"><?php echo esc_html($tr('dnPan')); ?></label>
              <input class="dn-in" id="dnPan" type="text" maxlength="10" placeholder="ABCDE1234F">
              <div class="dn-err"><?php echo esc_html($tr('dnErrPan')); ?></div>
            </div>
            <label class="dn-anon"><input type="checkbox" id="dnAnon"> <?php echo esc_html($tr('dnAnon')); ?></label>

            <div class="dn-label"><?php echo esc_html($tr('dnPay')); ?></div>
            <div class="dn-pay">
              <button type="button" class="dn-paybtn" data-pay="upi" aria-pressed="true"><?php echo esc_html($tr('dnUpi')); ?></button>
              <button type="button" class="dn-paybtn" data-pay="bank" aria-pressed="false"><?php echo esc_html($tr('dnBank')); ?></button>
              <button type="button" class="dn-paybtn" data-pay="card" aria-pressed="false"><?php echo esc_html($tr('dnCard')); ?></button>
            </div>
            <p class="dn-paynote" id="dnPayNote"><?php echo esc_html($js_strings['dnNoteUpi']); ?></p>

            <?php if ($show_bank || $show_qr) : ?>
            <div class="dn-bankbox on" id="dnBankBox">
              <?php if ($show_bank) : ?>
              <dl class="dn-bankgrid">
                <dt><?php echo esc_html($tr('dnBankName')); ?></dt><dd><?php echo esc_html($payee); ?></dd>
                <dt><?php echo esc_html($tr('dnBranch')); ?></dt><dd><?php echo esc_html($bank_ac); ?></dd>
                <dt><?php echo esc_html($tr('dnUpiId')); ?></dt><dd><?php echo $vpa === '[TBC]' ? '<span class="dn-tbc">[TBC]</span>' : esc_html($vpa); ?></dd>
              </dl>
              <?php endif; ?>
              <?php if ($show_qr) : ?>
              <div class="dn-qr">
                <img src="<?php echo esc_url($qr_url); ?>" alt="<?php echo esc_attr($tr('dnQrCap')); ?>" width="84" height="84">
                <p><?php echo esc_html($tr('dnQrCap')); ?></p>
              </div>
              <?php endif; ?>
            </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-gold dn-submit" id="dnSubmitBtn"><?php echo esc_html(str_replace('{amt}', $fmt_inr($default_amt), $tr('dnDonate', 'Donate {amt} securely'))); ?></button>
            <?php if ($receipt_note !== '') : ?>
              <p class="dn-small dn-receipt-note"><?php echo esc_html($receipt_note); ?></p>
            <?php endif; ?>
          </form>
        </div>
      </div>

  <?php if ($mode === 'full') : ?>
    </div>
  </section>

  <section class="dn-sec" id="impact">
    <div class="wrap">
      <div class="dn-kicker"><?php echo esc_html($tr('dnImpK')); ?></div>
      <h2><?php echo esc_html($tr('dnImpH')); ?></h2>
      <div class="dn-impacts">
        <?php
        $impacts_map = [
            'imp1' => ['500', '₹500', 'dnI1t', 'dnI1d', 'dnAltI1', 'braille', '#0E5548', '#1E8FA3', 701],
            'imp2' => ['1000', '₹1,000', 'dnI2t', 'dnI2d', 'dnAltI2', 'mic', '#7A1F2B', '#D9A62E', 702],
            'imp3' => ['2500', '₹2,500', 'dnI3t', 'dnI3d', 'dnAltI3', 'veena', '#4A2A7A', '#8A5ABA', 703],
            'imp4' => ['5000', '₹5,000', 'dnI4t', 'dnI4d', 'dnAltI4', 'users', '#8A6D1F', '#D9A62E', 704],
        ];
        $imp_order = [];
        foreach (array_keys($dn_slots) as $sk) {
            if (isset($impacts_map[$sk])) {
                $imp_order[] = $sk;
            }
        }
        foreach (array_keys($impacts_map) as $sk) {
            if (!in_array($sk, $imp_order, true)) {
                $imp_order[] = $sk;
            }
        }
        foreach ($imp_order as $sk) :
            $imp = $impacts_map[$sk];
        ?>
          <div class="dn-icard">
            <?php echo $dn_img($sk, 'dn-icard-img', $imp[4], $imp[5], $imp[6], $imp[7], $imp[8]); ?>
            <div class="dn-icard-b">
              <span class="amt"><?php echo esc_html($imp[1]); ?></span>
              <h4><?php echo esc_html($tr($imp[2])); ?></h4>
              <p><?php echo esc_html($tr($imp[3])); ?></p>
              <button type="button" class="dn-give" data-give="<?php echo esc_attr($imp[0]); ?>"><?php echo esc_html($tr('dnGive')); ?> <svg class="ic" aria-hidden="true"><use href="#i-next"/></svg></button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="dn-small" style="text-align:left;margin-top:.8rem"><?php echo esc_html($tr('dnImpNote')); ?></p>
    </div>
  </section>

  <section class="dn-story" id="story">
    <div class="wrap dn-story-grid">
      <div class="dn-collage">
        <?php
        $story_map = [
            'story1' => ['dn-c1', 'dnAltS1', 'lotus', '#14265C', '#1E4FA3', 706],
            'story2' => ['dn-c2', 'dnAltS2', 'scroll', '#7A1F2B', '#D9A62E', 707],
            'story3' => ['dn-c3', 'dnAltS3', 'users', '#0E5548', '#1E8FA3', 708],
        ];
        $story_order = [];
        foreach (array_keys($dn_slots) as $sk) {
            if (isset($story_map[$sk])) $story_order[] = $sk;
        }
        foreach (array_keys($story_map) as $sk) {
            if (!in_array($sk, $story_order, true)) $story_order[] = $sk;
        }
        $slot_classes = ['dn-c1', 'dn-c2', 'dn-c3'];
        foreach ($story_order as $idx => $sk) {
            $sm = $story_map[$sk];
            echo $dn_img($sk, $slot_classes[$idx] ?? $sm[0], $sm[1], $sm[2], $sm[3], $sm[4], $sm[5]);
        }
        ?>
      </div>
      <div class="dn-story-body">
        <div class="dn-kicker"><?php echo esc_html($tr('dnStoryK')); ?></div>
        <h2><?php echo esc_html($tr('dnStoryH')); ?></h2>
        <p class="dn-story-p"><?php echo esc_html($tr('dnStoryP')); ?></p>
        <p class="dn-assure-line"><?php echo esc_html($tr('dnAssure')); ?></p>
        <div class="dn-who">
          <span class="dn-avatar"><?php echo $dn_img('portrait', 'dn-avatar-img', 'dnAltPortrait', 'user', '#14265C', '#1E4FA3', 709); ?></span>
          <div><b>“Kalaimamani” Dr. R. Sivaraman</b><span><?php echo esc_html($founder_role . ' · ' . $tr('dnWhoNote')); ?></span></div>
        </div>
        <button type="button" class="btn btn-gold" data-dn-focus><svg class="ic" aria-hidden="true"><use href="#i-heart"/></svg> <?php echo esc_html($tr('dnStoryCta')); ?></button>
      </div>
    </div>
  </section>

  <section class="dn-certs" id="certificates">
    <div class="wrap">
      <div class="dn-kicker"><?php echo esc_html($tr('dnCertK')); ?></div>
      <h2><?php echo esc_html($tr('dnCertH')); ?></h2>
      <div class="dn-cgrid">
        <?php
        $certs = [
            ['dnC1t', 'dnC1d', '12A'],
            ['dnC2t', 'dnC2d', '80G'],
            ['dnC3t', 'dnC3d', 'CSR-1'],
            ['dnC4t', 'dnC4d', 'FCRA'],
        ];
        foreach ($certs as $c) :
            $mail_href = 'mailto:aamet2025@gmail.com?subject=' . rawurlencode('Request for ' . $c[2] . ' certificate — AAMET');
        ?>
          <div class="dn-ccard">
            <span class="dn-check"><svg class="ic" aria-hidden="true"><use href="#i-check"/></svg></span>
            <h4><?php echo esc_html($tr($c[0])); ?></h4>
            <p><?php echo esc_html($tr($c[1])); ?></p>
            <a class="dn-req" href="<?php echo esc_url($mail_href); ?>"><?php echo esc_html($tr('dnReq')); ?> <svg class="ic" aria-hidden="true"><use href="#i-next"/></svg></a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="dn-faq" id="faq">
    <div class="wrap">
      <h2><?php echo esc_html($tr('dnFaqH')); ?></h2>
      <div class="dn-faq-grid">
        <figure class="dn-faq-photo">
          <?php echo $dn_img('faq', 'dn-faq-img', 'dnAltFaq', 'house', '#14265C', '#1E4FA3', 710); ?>
          <figcaption><?php echo esc_html($dn_cap('faq', 'dnCapFaq')); ?></figcaption>
        </figure>
        <div class="dn-faq-list">
          <?php for ($qi = 1; $qi <= 4; $qi++) : ?>
            <details class="dn-q"><summary><?php echo esc_html($tr('dnQ' . $qi)); ?></summary><div class="a"><?php echo esc_html($tr('dnA' . $qi)); ?></div></details>
          <?php endfor; ?>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>
</div>
