<?php
/**
 * Render callback for aamet/upi-pay block (58/42 two-column UPI payment machine).
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$lang    = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';
$str     = function_exists('aamet_upi_strings') ? aamet_upi_strings($lang) : [];
$content = function_exists('aamet_get_content') ? aamet_get_content() : [];
$dn      = isset($content['donation']) && is_array($content['donation']) ? $content['donation'] : [];
$bank    = isset($dn['bank']) && is_array($dn['bank']) ? $dn['bank'] : [];
$vpa     = trim((string) ($dn['vpa'] ?? ''));
$payee   = trim((string) ($bank['payee'] ?? 'Arutguru Acchuthadasar Musical and Educational Trust'));
$saved_qr_raw = $dn['qr_image'] ?? '';
$has_qr_img   = !empty($saved_qr_raw);
$qr_img       = $has_qr_img ? (string) $saved_qr_raw : '';
$saved_mode   = isset($dn['qr_mode']) ? (string) $dn['qr_mode'] : '';
// Safe default = 'static' until owner confirms real-phone scan of smart QR.
$qr_mode      = ($saved_mode === 'smart') ? 'smart' : 'static';
// Preview URL override (?qrmode=smart or ?qrmode=static) without changing saved setting.
if (isset($_GET['qrmode'])) {
    $ov = sanitize_key(wp_unslash($_GET['qrmode']));
    if ($ov === 'smart' || $ov === 'static') {
        $qr_mode = $ov;
    }
}
$is_admin_debug = current_user_can('manage_options') && isset($_GET['qrdebug']) && $_GET['qrdebug'] === '1';

$raw_tiers = isset($attributes['tiers']) ? (string) $attributes['tiers'] : '500,1000,2500,5000,10000';
$tiers     = array_values(array_filter(array_map('absint', explode(',', $raw_tiers)), static function ($n) {
    return $n >= 1;
}));
if (empty($tiers)) {
    $tiers = [500, 1000, 2500, 5000, 10000];
}

// ?amount= preselect contract
$req_amt = 0;
if (isset($_GET['amount'])) {
    $raw_a = trim((string) wp_unslash($_GET['amount']));
    if (ctype_digit($raw_a) && (int) $raw_a >= 1) {
        $req_amt = (int) $raw_a;
    }
}
$initial_amt = $req_amt > 0 ? $req_amt : (in_array(1000, $tiers, true) ? 1000 : $tiers[0]);
$is_other    = $req_amt > 0 && !in_array($req_amt, $tiers, true);

// Impact strings from Site Settings -> Donation
$impacts = [];
foreach (['500', '1000', '2500', '5000', '10000', 'custom'] as $ik) {
    $val = '';
    if (isset($dn['impact'][$ik]) && function_exists('aamet_pick_lang')) {
        $val = (string) aamet_pick_lang($dn['impact'][$ik], $lang);
    }
    $impacts[$ik] = $val;
}
$init_impact = $impacts[(string) $initial_amt] ?? ($impacts['custom'] ?? '');

$fmt_n = static function ($n) {
    return function_exists('aamet_fmt_inr_plain') ? aamet_fmt_inr_plain($n) : (string) (int) $n;
};

// Ensure QR encoder + jsQR decoder are enqueued before view.js
$qr_js_path   = get_template_directory() . '/assets/js/vendor/qrcode-gen.js';
$qr_js_uri    = get_template_directory_uri() . '/assets/js/vendor/qrcode-gen.js';
$jsqr_path    = get_template_directory() . '/assets/js/vendor/jsQR.min.js';
$jsqr_uri     = get_template_directory_uri() . '/assets/js/vendor/jsQR.min.js';
wp_enqueue_script(
    'aamet-qrcode-gen',
    $qr_js_uri,
    [],
    file_exists($qr_js_path) ? (string) filemtime($qr_js_path) : '1.0.0',
    true
);
wp_enqueue_script(
    'aamet-jsqr',
    $jsqr_uri,
    [],
    file_exists($jsqr_path) ? (string) filemtime($jsqr_path) : '1.4.0',
    true
);

$ts  = time();
$sig = wp_hash('aamet_donation_' . $ts);
$nonce = wp_create_nonce('aamet_donation_nonce');
$post_url = admin_url('admin-post.php');

$wrapper_attrs = get_block_wrapper_attributes(['class' => 'upi-wrap']);
?>
<div <?php echo $wrapper_attrs; ?>
  data-aamet-upi
  data-vpa="<?php echo esc_attr($vpa); ?>"
  data-payee="<?php echo esc_attr($payee); ?>"
  data-qr-mode="<?php echo esc_attr($qr_mode); ?>"
  data-qr-img="<?php echo esc_url($qr_img); ?>"
  data-qr-debug="<?php echo $is_admin_debug ? '1' : '0'; ?>"
  data-is-admin="<?php echo current_user_can('manage_options') ? '1' : '0'; ?>"
  data-lang="<?php echo esc_attr($lang); ?>"
  data-initial-amt="<?php echo (int) $initial_amt; ?>"
  data-post-url="<?php echo esc_url($post_url); ?>"
  data-impacts="<?php echo esc_attr(wp_json_encode($impacts)); ?>"
  data-strings="<?php echo esc_attr(wp_json_encode($str)); ?>">

  <div class="upi-grid">
    <!-- LEFT (58%): Amount pills + Live QR + App buttons + Steps -->
    <div class="upi-left">
      <div class="upi-panel">
        <h2 class="upi-panel-h"><?php echo esc_html($str['scanPay']); ?></h2>

        <div class="upi-amts" role="group" aria-label="<?php echo esc_attr($str['step1']); ?>">
          <?php foreach ($tiers as $t_amt) : $pressed = (!$is_other && $t_amt === $initial_amt); ?>
            <button type="button" class="upi-amt" data-upi-amt="<?php echo (int) $t_amt; ?>" aria-pressed="<?php echo $pressed ? 'true' : 'false'; ?>">₹<?php echo esc_html($fmt_n($t_amt)); ?></button>
          <?php endforeach; ?>
          <button type="button" class="upi-amt" data-upi-amt="other" aria-pressed="<?php echo $is_other ? 'true' : 'false'; ?>"><?php echo esc_html($str['other']); ?></button>
        </div>

        <div class="upi-other<?php echo $is_other ? ' is-open' : ''; ?>" data-upi-other-wrap>
          <input type="number" class="upi-in" data-upi-custom min="1" step="1" value="<?php echo $is_other ? (int) $initial_amt : ''; ?>" placeholder="<?php echo esc_attr($str['otherPh']); ?>" aria-label="<?php echo esc_attr($str['otherPh']); ?>">
        </div>

        <div class="upi-qr-stage">
          <div class="upi-qr-frame" aria-live="polite">
            <span class="upi-corner tl" aria-hidden="true"></span>
            <span class="upi-corner tr" aria-hidden="true"></span>
            <span class="upi-corner bl" aria-hidden="true"></span>
            <span class="upi-corner br" aria-hidden="true"></span>
            <div class="upi-qr-box" data-upi-qr>
              <?php if ($qr_img !== '') : ?>
                <img src="<?php echo esc_url($qr_img); ?>" alt="Trust UPI QR code" class="upi-qr-static">
              <?php endif; ?>
            </div>
          </div>
          <p class="upi-qr-cap" data-upi-cap><?php echo esc_html(str_replace('{n}', $fmt_n($initial_amt), $qr_mode === 'static' ? $str['captionStatic'] : $str['caption'])); ?></p>
          <?php if ($qr_mode === 'static') : ?>
            <p class="upi-qr-amt-line" data-upi-amt-line><?php echo esc_html(str_replace('{n}', $fmt_n($initial_amt), $str['amountLine'])); ?></p>
          <?php else : ?>
            <p class="upi-qr-assurance" data-upi-assurance><?php echo esc_html(str_replace('{n}', $fmt_n($initial_amt), $str['assurance'])); ?></p>
          <?php endif; ?>
          <p class="upi-qr-notice" data-upi-notice hidden role="status"></p>
          <?php if ($is_admin_debug) : ?>
            <pre class="upi-qr-debug" data-upi-debug style="margin:12px 0 0;padding:10px 12px;background:#16384d;color:#fff;font-size:11px;line-height:1.45;border-radius:8px;max-width:100%;overflow:auto;white-space:pre-wrap;word-break:break-all"></pre>
          <?php endif; ?>
        </div>

        <div class="upi-id-row">
          <span class="upi-id-lbl"><?php echo esc_html($str['upiId']); ?>:</span>
          <?php if ($vpa !== '') : ?>
            <code class="upi-id-val" data-upi-vpa><?php echo esc_html($vpa); ?></code>
            <button type="button" class="upi-copy-btn" data-upi-copy><?php echo esc_html($str['copy']); ?></button>
          <?php else : ?>
            <span class="upi-id-missing"><?php echo esc_html($str['upiNotSet']); ?></span>
          <?php endif; ?>
        </div>

        <div class="upi-apps" aria-label="UPI apps">
          <a class="upi-app" data-upi-app="gpay" href="#">GPay</a>
          <a class="upi-app" data-upi-app="phonepe" href="#">PhonePe</a>
          <a class="upi-app" data-upi-app="paytm" href="#">Paytm</a>
          <a class="upi-app" data-upi-app="bhim" href="#">BHIM</a>
        </div>
        <p class="upi-hint" data-upi-hint><?php echo esc_html($str['desktopHint']); ?></p>

        <ol class="upi-steps">
          <li><span class="upi-step-num">1</span><span><?php echo esc_html($str['step1']); ?></span></li>
          <li><span class="upi-step-num">2</span><span><?php echo esc_html($str['step2']); ?></span></li>
          <li><span class="upi-step-num">3</span><span><?php echo esc_html($str['step3']); ?></span></li>
        </ol>

        <noscript>
          <div class="upi-noscript">
            <h3><?php echo esc_html($str['noscriptTitle']); ?></h3>
            <?php if ($qr_img !== '') : ?>
              <img src="<?php echo esc_url($qr_img); ?>" alt="Trust UPI QR code" style="max-width:260px;height:auto">
            <?php endif; ?>
            <p><strong><?php echo esc_html($str['upiId']); ?>:</strong> <?php echo esc_html($vpa !== '' ? $vpa : $str['upiNotSet']); ?></p>
            <p><strong><?php echo esc_html($str['noscriptAmt']); ?>:</strong>
              <?php echo esc_html(implode(' · ', array_map(static function ($n) use ($fmt_n) { return '₹' . $fmt_n($n); }, $tiers))); ?>
            </p>
          </div>
        </noscript>
      </div>
    </div>

    <!-- RIGHT (42%): Sticky "Your gift" card + Green UTR confirmation -->
    <div class="upi-right">
      <div class="upi-gift-card">
        <div class="upi-gift-head">
          <h3><?php echo esc_html($str['yourGift']); ?></h3>
          <span class="upi-gift-amt" data-upi-gift-amt>₹<?php echo esc_html($fmt_n($initial_amt)); ?></span>
        </div>
        <p class="upi-impact" data-upi-impact><?php echo esc_html($init_impact); ?></p>

        <form class="upi-form" data-upi-form novalidate>
          <input type="hidden" name="action" value="aamet_donation">
          <input type="hidden" name="aamet_nonce" value="<?php echo esc_attr($nonce); ?>">
          <input type="hidden" name="aamet_ts" value="<?php echo (int) $ts; ?>">
          <input type="hidden" name="aamet_sig" value="<?php echo esc_attr($sig); ?>">
          <input type="hidden" name="lang" value="<?php echo esc_attr($lang); ?>">
          <input type="hidden" name="method" value="upi">
          <input type="hidden" name="selected_amount" value="<?php echo (int) $initial_amt; ?>" data-upi-amt-input>
          <div style="position:absolute;left:-9999px;top:-9999px" aria-hidden="true">
            <label>Leave empty <input type="text" name="aamet_hp" tabindex="-1" autocomplete="off"></label>
          </div>

          <div class="upi-field">
            <label for="upiName"><?php echo esc_html($str['name']); ?> *</label>
            <input id="upiName" name="name" type="text" class="upi-in" required autocomplete="name" aria-describedby="upiNameErr">
            <div class="upi-err" id="upiNameErr" role="alert"></div>
          </div>

          <div class="upi-row2">
            <div class="upi-field">
              <label for="upiEmail"><?php echo esc_html($str['email']); ?> *</label>
              <input id="upiEmail" name="email" type="email" class="upi-in" required autocomplete="email" aria-describedby="upiEmailErr">
              <div class="upi-err" id="upiEmailErr" role="alert"></div>
            </div>
            <div class="upi-field">
              <label for="upiMobile"><?php echo esc_html($str['mobile']); ?> *</label>
              <input id="upiMobile" name="mobile" type="tel" class="upi-in" required autocomplete="tel" maxlength="10" aria-describedby="upiMobileErr">
              <div class="upi-err" id="upiMobileErr" role="alert"></div>
            </div>
          </div>

          <div class="upi-field">
            <label for="upiPan"><?php echo esc_html($str['pan']); ?></label>
            <input id="upiPan" name="pan" type="text" class="upi-in" maxlength="10" placeholder="ABCDE1234F" aria-describedby="upiPanErr">
            <div class="upi-err" id="upiPanErr" role="alert"></div>
          </div>

          <label class="upi-anon">
            <input type="checkbox" name="anonymous" value="1">
            <span><?php echo esc_html($str['anon']); ?></span>
          </label>

          <!-- Green Confirm Panel -->
          <div class="upi-confirm-panel">
            <h4><?php echo esc_html($str['havePaid']); ?></h4>
            <div class="upi-field">
              <label for="upiPaidAmt"><?php echo esc_html($str['paidLabel']); ?> *</label>
              <input id="upiPaidAmt" name="paid_amount" type="number" min="1" step="1" class="upi-in" required value="<?php echo (int) $initial_amt; ?>" data-upi-paid-input aria-describedby="upiPaidHelp upiPaidErr">
              <p class="upi-paid-help" id="upiPaidHelp"><?php echo esc_html($str['paidHelper']); ?></p>
              <p class="upi-mismatch-hint" data-upi-mismatch hidden role="status"></p>
              <div class="upi-err" id="upiPaidErr" role="alert"></div>
            </div>
            <div class="upi-field">
              <label for="upiUtr"><?php echo esc_html($str['utr']); ?> *</label>
              <input id="upiUtr" name="utr" type="text" class="upi-in" required maxlength="22" placeholder="<?php echo esc_attr($str['utrPh']); ?>" aria-describedby="upiUtrErr">
              <div class="upi-err" id="upiUtrErr" role="alert"></div>
            </div>
            <div class="upi-field">
              <label for="upiPayDate"><?php echo esc_html($str['payDate']); ?></label>
              <input id="upiPayDate" name="pay_date" type="date" class="upi-in">
            </div>
            <button type="submit" class="upi-confirm-btn" data-upi-submit><?php echo esc_html($str['confirmBtn']); ?></button>
            <div class="upi-form-err" data-upi-form-err role="alert" aria-live="assertive"></div>
          </div>
        </form>

        <div class="upi-success-panel" data-upi-success hidden role="status" aria-live="polite">
          <p class="upi-success-msg" data-upi-success-msg><?php echo esc_html($str['success']); ?></p>
          <p class="upi-success-note" data-upi-smtp-note hidden></p>
        </div>
      </div>
    </div>
  </div>

  <!-- Mobile sticky bottom bar (<=900px) -->
  <div class="upi-sticky-bar" data-upi-sticky>
    <span class="upi-sticky-amt" data-upi-sticky-amt>₹<?php echo esc_html($fmt_n($initial_amt)); ?></span>
    <a class="upi-sticky-btn" data-upi-sticky-link href="#"><?php echo esc_html($str['stickyBtn']); ?></a>
  </div>
</div>
