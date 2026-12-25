<?php
/**
 * Render callback for aamet/card-pay block (58/42 two-column Card / Net banking request flow).
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$lang    = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';
$u_str   = function_exists('aamet_upi_strings') ? aamet_upi_strings($lang) : [];
$c_str   = function_exists('aamet_card_strings') ? aamet_card_strings($lang) : [];
$str     = array_merge($u_str, $c_str);
$content = function_exists('aamet_get_content') ? aamet_get_content() : [];
$dn      = isset($content['donation']) && is_array($content['donation']) ? $content['donation'] : [];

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

// Impact strings
$impacts = [];
foreach (['500', '1000', '2500', '5000', '10000', 'custom'] as $ik) {
    $val = '';
    if (isset($dn['impact'][$ik]) && function_exists('aamet_pick_lang')) {
        $val = (string) aamet_pick_lang($dn['impact'][$ik], $lang);
    }
    $impacts[$ik] = $val;
}
$init_impact = $impacts[(string) $initial_amt] ?? ($impacts['custom'] ?? '');

$urls = function_exists('aamet_donate_method_urls')
    ? aamet_donate_method_urls($lang)
    : ['upi' => home_url('/donate/upi/'), 'bank' => home_url('/donate/bank-transfer/')];

$fmt_n = static function ($n) {
    return function_exists('aamet_fmt_inr_plain') ? aamet_fmt_inr_plain($n) : (string) (int) $n;
};

$card_sent_ok = isset($_GET['card_sent']) && $_GET['card_sent'] === '1';
$ts       = time();
$sig      = wp_hash('aamet_donation_' . $ts);
$nonce    = wp_create_nonce('aamet_donation_nonce');
$post_url = admin_url('admin-post.php');

$wrapper_attrs = get_block_wrapper_attributes(['class' => 'upi-wrap cd-wrap']);
?>
<div <?php echo $wrapper_attrs; ?>
  data-aamet-card
  data-lang="<?php echo esc_attr($lang); ?>"
  data-initial-amt="<?php echo (int) $initial_amt; ?>"
  data-post-url="<?php echo esc_url($post_url); ?>"
  data-impacts="<?php echo esc_attr(wp_json_encode($impacts)); ?>"
  data-strings="<?php echo esc_attr(wp_json_encode($str)); ?>">

  <div class="upi-grid">
    <!-- LEFT (58%): Amount pills + 1-2-3 steps + safety line + chips + timing -->
    <div class="upi-left">
      <div class="upi-panel">
        <h2 class="upi-panel-h"><?php echo esc_html($str['leftHead']); ?></h2>

        <div class="upi-amts" role="group" aria-label="<?php echo esc_attr($str['amountLabel']); ?>">
          <?php foreach ($tiers as $t_amt) : $pressed = (!$is_other && $t_amt === $initial_amt); ?>
            <button type="button" class="upi-amt" data-cd-amt="<?php echo (int) $t_amt; ?>" aria-pressed="<?php echo $pressed ? 'true' : 'false'; ?>">₹<?php echo esc_html($fmt_n($t_amt)); ?></button>
          <?php endforeach; ?>
          <button type="button" class="upi-amt" data-cd-amt="other" aria-pressed="<?php echo $is_other ? 'true' : 'false'; ?>"><?php echo esc_html($str['other']); ?></button>
        </div>

        <ol class="upi-steps" style="border-top:none;padding-top:6px;margin-bottom:16px">
          <li><span class="upi-step-num">1</span><span><?php echo esc_html($str['cdStep1']); ?></span></li>
          <li><span class="upi-step-num">2</span><span><?php echo esc_html($str['cdStep2']); ?></span></li>
          <li><span class="upi-step-num">3</span><span><?php echo esc_html($str['cdStep3']); ?></span></li>
        </ol>

        <div class="cd-safety">
          <p><?php echo esc_html($str['safety']); ?></p>
        </div>

        <div class="cd-chips">
          <?php foreach (explode(' · ', $str['chips']) as $chip) : ?>
            <span class="cd-chip"><?php echo esc_html(trim($chip)); ?></span>
          <?php endforeach; ?>
        </div>

        <p class="bk-timing" style="text-align:left;margin-bottom:0">
          <?php echo esc_html($str['timing']); ?>
          &nbsp;
          <a href="<?php echo esc_url($urls['upi']); ?>"><?php echo esc_html($str['upiTitle'] ?? 'UPI'); ?></a>
          ·
          <a href="<?php echo esc_url($urls['bank']); ?>"><?php echo esc_html($str['bankTitle'] ?? 'Bank transfer'); ?></a>
        </p>
      </div>
    </div>

    <!-- RIGHT (42%): Gift card + green request-link panel (works WITHOUT JS) -->
    <div class="upi-right">
      <div class="upi-gift-card" id="cdRequestCard">
        <div class="upi-gift-head">
          <h3><?php echo esc_html($str['yourGift']); ?></h3>
          <span class="upi-gift-amt" data-cd-gift-amt>₹<?php echo esc_html($fmt_n($initial_amt)); ?></span>
        </div>
        <p class="upi-impact" data-cd-impact><?php echo esc_html($init_impact); ?></p>

        <form class="upi-form" data-cd-form method="post" action="<?php echo esc_url($post_url); ?>" novalidate <?php echo $card_sent_ok ? 'hidden' : ''; ?>>
          <input type="hidden" name="action" value="aamet_donation">
          <input type="hidden" name="aamet_nonce" value="<?php echo esc_attr($nonce); ?>">
          <input type="hidden" name="aamet_ts" value="<?php echo (int) $ts; ?>">
          <input type="hidden" name="aamet_sig" value="<?php echo esc_attr($sig); ?>">
          <input type="hidden" name="lang" value="<?php echo esc_attr($lang); ?>">
          <input type="hidden" name="method" value="card">
          <div style="position:absolute;left:-9999px;top:-9999px" aria-hidden="true">
            <label>Leave empty <input type="text" name="aamet_hp" tabindex="-1" autocomplete="off"></label>
          </div>

          <div class="upi-field">
            <label for="cdAmount"><?php echo esc_html($str['amountLabel']); ?> *</label>
            <input id="cdAmount" name="selected_amount" type="number" min="1" step="1" class="upi-in" required value="<?php echo (int) $initial_amt; ?>" data-cd-amt-input aria-describedby="cdAmtErr">
            <div class="upi-err" id="cdAmtErr" role="alert"></div>
          </div>

          <div class="upi-field">
            <label for="cdName"><?php echo esc_html($str['name']); ?> *</label>
            <input id="cdName" name="name" type="text" class="upi-in" required autocomplete="name" aria-describedby="cdNameErr">
            <div class="upi-err" id="cdNameErr" role="alert"></div>
          </div>

          <div class="upi-row2">
            <div class="upi-field">
              <label for="cdEmail"><?php echo esc_html($str['email']); ?> *</label>
              <input id="cdEmail" name="email" type="email" class="upi-in" required autocomplete="email" aria-describedby="cdEmailErr">
              <div class="upi-err" id="cdEmailErr" role="alert"></div>
            </div>
            <div class="upi-field">
              <label for="cdMobile"><?php echo esc_html($str['mobile']); ?> *</label>
              <input id="cdMobile" name="mobile" type="tel" class="upi-in" required autocomplete="tel" maxlength="10" aria-describedby="cdMobileErr">
              <div class="upi-err" id="cdMobileErr" role="alert"></div>
            </div>
          </div>

          <div class="upi-field">
            <label for="cdPan"><?php echo esc_html($str['pan']); ?></label>
            <input id="cdPan" name="pan" type="text" class="upi-in" maxlength="10" placeholder="ABCDE1234F" aria-describedby="cdPanErr">
            <div class="upi-err" id="cdPanErr" role="alert"></div>
          </div>

          <label class="upi-anon">
            <input type="checkbox" name="anonymous" value="1">
            <span><?php echo esc_html($str['anon']); ?></span>
          </label>

          <!-- Green Request-Link Panel -->
          <div class="upi-confirm-panel">
            <h4><?php echo esc_html($str['panelHead']); ?></h4>
            <button type="submit" class="upi-confirm-btn" data-cd-submit><?php echo esc_html($str['reqBtn']); ?></button>
            <div class="upi-form-err" data-cd-form-err role="alert" aria-live="assertive"></div>
          </div>
        </form>

        <div class="upi-success-panel" data-cd-success <?php echo $card_sent_ok ? '' : 'hidden'; ?> role="status" aria-live="polite">
          <p class="upi-success-msg" data-cd-success-msg><?php echo esc_html($str['cdSuccess']); ?></p>
          <p class="upi-success-note" data-cd-smtp-note hidden></p>
        </div>
      </div>
    </div>
  </div>

  <!-- Mobile sticky bottom bar (<=900px) -->
  <div class="upi-sticky-bar" data-cd-sticky>
    <span class="upi-sticky-amt" data-cd-sticky-amt>₹<?php echo esc_html($fmt_n($initial_amt)); ?></span>
    <a class="upi-sticky-btn" href="#cdRequestCard" data-cd-sticky-go><?php echo esc_html($str['stickyReq']); ?></a>
  </div>
</div>
