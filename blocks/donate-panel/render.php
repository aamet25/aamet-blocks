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

$js_strings = [
    'dnL500'     => $tr('dnL500'),
    'dnL1000'    => $imp1000,
    'dnL2500'    => $tr('dnL2500'),
    'dnL5000'    => $tr('dnL5000'),
    'dnL10000'   => $tr('dnL10000'),
    'dnLCustom'  => $tr('dnLCustom'),
    'dnDonate'   => $tr('dnDonate', 'Donate {amt} securely'),
    'dnNoteUpi'  => $tr('dnNoteUpi'),
    'dnNoteCard' => $tr('dnNoteCard'),
    'dnNoteBank' => $tr('dnNoteBank'),
    'dnDoneH'    => $tr('dnDoneH'),
    'dnDoneSub'  => $tr('dnDoneSub'),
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

$wrapper_attrs = get_block_wrapper_attributes();
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-donate data-qr="<?php echo esc_url($qr_url); ?>" data-strings="<?php echo esc_attr(wp_json_encode($js_strings)); ?>" data-bank="<?php echo esc_attr(wp_json_encode($bank_payload)); ?>">
  <section class="dn-hero" id="donate-hero">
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
      </div>

      <div class="dn-card" id="dnCard">
        <div id="dnCardBody">
          <h3 id="dnCardH" tabindex="-1"><?php echo esc_html($tr('dnMake')); ?></h3>
          <p class="dn-sub"><?php echo esc_html($tr('dnSub')); ?></p>

          <div class="dn-label"><?php echo esc_html($tr('dnChoose')); ?></div>
          <div class="dn-amts">
            <button type="button" class="dn-amt" data-amt="500" aria-pressed="false">₹500</button>
            <button type="button" class="dn-amt" data-amt="1000" aria-pressed="true">₹1,000</button>
            <button type="button" class="dn-amt" data-amt="2500" aria-pressed="false">₹2,500</button>
            <button type="button" class="dn-amt" data-amt="5000" aria-pressed="false">₹5,000</button>
            <button type="button" class="dn-amt" data-amt="10000" aria-pressed="false">₹10,000</button>
            <button type="button" class="dn-amt" data-amt="other" aria-pressed="false"><?php echo esc_html($tr('dnOther')); ?></button>
          </div>
          <div class="dn-other" id="dnOtherWrap">
            <input type="number" class="dn-in" id="dnCustomAmt" min="100" step="1" placeholder="<?php echo esc_attr($tr('dnOtherPh')); ?>" aria-label="<?php echo esc_attr($tr('dnOtherPh')); ?>">
          </div>

          <div class="dn-impact" id="dnImpact"><?php echo esc_html($imp1000); ?></div>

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
            <p class="dn-paynote" id="dnPayNote"><?php echo esc_html($tr('dnNoteUpi')); ?></p>

            <div class="dn-bankbox on" id="dnBankBox">
              <dl class="dn-bankgrid">
                <dt><?php echo esc_html($tr('dnBankName')); ?></dt><dd><?php echo esc_html($payee); ?></dd>
                <dt><?php echo esc_html($tr('dnBranch')); ?></dt><dd><?php echo esc_html($bank_ac); ?></dd>
                <dt><?php echo esc_html($tr('dnUpiId')); ?></dt><dd><?php echo $vpa === '[TBC]' ? '<span class="dn-tbc">[TBC]</span>' : esc_html($vpa); ?></dd>
              </dl>
              <div class="dn-qr">
                <img src="<?php echo esc_url($qr_url); ?>" alt="<?php echo esc_attr($tr('dnQrCap')); ?>" width="84" height="84">
                <p><?php echo esc_html($tr('dnQrCap')); ?></p>
              </div>
            </div>

            <button type="submit" class="btn btn-gold dn-submit" id="dnSubmitBtn"><?php echo esc_html(str_replace('{amt}', '₹1,000', $tr('dnDonate', 'Donate {amt} securely'))); ?></button>
          </form>
        </div>
      </div>
    </div>
  </section>

  <section class="dn-sec" id="impact">
    <div class="wrap">
      <div class="dn-kicker"><?php echo esc_html($tr('dnImpK')); ?></div>
      <h2><?php echo esc_html($tr('dnImpH')); ?></h2>
      <div class="dn-impacts">
        <?php
        $impacts = [
            ['500', '₹500', 'dnI1t', 'dnI1d'],
            ['1000', '₹1,000', 'dnI2t', 'dnI2d'],
            ['2500', '₹2,500', 'dnI3t', 'dnI3d'],
            ['5000', '₹5,000', 'dnI4t', 'dnI4d'],
        ];
        foreach ($impacts as $imp) : ?>
          <div class="dn-icard"><div class="dn-icard-b">
            <span class="amt"><?php echo esc_html($imp[1]); ?></span>
            <h4><?php echo esc_html($tr($imp[2])); ?></h4>
            <p><?php echo esc_html($tr($imp[3])); ?></p>
            <button type="button" class="dn-give" data-give="<?php echo esc_attr($imp[0]); ?>"><?php echo esc_html($tr('dnGive')); ?> <svg class="ic" aria-hidden="true"><use href="#i-next"/></svg></button>
          </div></div>
        <?php endforeach; ?>
      </div>
      <p class="dn-small" style="text-align:left;margin-top:.8rem"><?php echo esc_html($tr('dnImpNote')); ?></p>
    </div>
  </section>

  <section class="dn-story" id="story">
    <div class="wrap dn-story-grid">
      <div class="dn-story-body">
        <div class="dn-kicker"><?php echo esc_html($tr('dnStoryK')); ?></div>
        <h2><?php echo esc_html($tr('dnStoryH')); ?></h2>
        <p class="dn-story-p"><?php echo esc_html($tr('dnStoryP')); ?></p>
        <p class="dn-assure-line"><?php echo esc_html($tr('dnAssure')); ?></p>
        <div class="dn-who">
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
      <div class="dn-faq-list">
        <?php for ($qi = 1; $qi <= 4; $qi++) : ?>
          <details class="dn-q"><summary><?php echo esc_html($tr('dnQ' . $qi)); ?></summary><div class="a"><?php echo esc_html($tr('dnA' . $qi)); ?></div></details>
        <?php endfor; ?>
      </div>
    </div>
  </section>
</div>
