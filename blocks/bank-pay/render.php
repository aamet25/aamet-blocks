<?php
/**
 * Render callback for aamet/bank-pay block (58/42 two-column Bank transfer machine).
 * Reuses the exact same gift-card & green confirm panel classes/contract as aamet/upi-pay.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$lang    = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';
$u_str   = function_exists('aamet_upi_strings') ? aamet_upi_strings($lang) : [];
$b_str   = function_exists('aamet_bank_strings') ? aamet_bank_strings($lang) : [];
$str     = array_merge($u_str, $b_str);
$content = function_exists('aamet_get_content') ? aamet_get_content() : [];
$dn      = isset($content['donation']) && is_array($content['donation']) ? $content['donation'] : [];
$bk      = isset($dn['bank']) && is_array($dn['bank']) ? $dn['bank'] : [];

// Non-empty rows only, in exact owner-specified order (zero [TBC] chips).
$row_defs = [
    ['key' => 'payee',        'label' => $str['rPayee'],  'val' => trim((string) ($bk['payee'] ?? ''))],
    ['key' => 'name',         'label' => $str['rBank'],   'val' => trim((string) ($bk['name'] ?? ''))],
    ['key' => 'branch',       'label' => $str['rBranch'], 'val' => trim((string) ($bk['branch'] ?? ''))],
    ['key' => 'number',       'label' => $str['rAcctNo'], 'val' => trim((string) ($bk['number'] ?? ''))],
    ['key' => 'ifsc',         'label' => $str['rIfsc'],   'val' => trim((string) ($bk['ifsc'] ?? ''))],
    ['key' => 'account_type', 'label' => $str['rType'],   'val' => trim((string) ($bk['account_type'] ?? ''))],
];
$rows = array_values(array_filter($row_defs, static function ($r) {
    return $r['val'] !== '';
}));
$copy_all_text = implode("\n", array_map(static function ($r) {
    return $r['label'] . ': ' . $r['val'];
}, $rows));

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

$ts       = time();
$sig      = wp_hash('aamet_donation_' . $ts);
$nonce    = wp_create_nonce('aamet_donation_nonce');
$post_url = admin_url('admin-post.php');

$wrapper_attrs = get_block_wrapper_attributes(['class' => 'upi-wrap bk-wrap']);
?>
<div <?php echo $wrapper_attrs; ?>
  data-aamet-bank
  data-lang="<?php echo esc_attr($lang); ?>"
  data-initial-amt="<?php echo (int) $initial_amt; ?>"
  data-post-url="<?php echo esc_url($post_url); ?>"
  data-copy-all="<?php echo esc_attr($copy_all_text); ?>"
  data-impacts="<?php echo esc_attr(wp_json_encode($impacts)); ?>"
  data-strings="<?php echo esc_attr(wp_json_encode($str)); ?>">

  <div class="upi-grid">
    <!-- LEFT (58%): Amount pills + Bank copy-rows + Copy all + Steps -->
    <div class="upi-left">
      <div class="upi-panel">
        <h2 class="upi-panel-h"><?php echo esc_html($str['leftHead']); ?></h2>

        <div class="upi-amts" role="group" aria-label="<?php echo esc_attr($str['step1']); ?>">
          <?php foreach ($tiers as $t_amt) : $pressed = (!$is_other && $t_amt === $initial_amt); ?>
            <button type="button" class="upi-amt" data-bk-amt="<?php echo (int) $t_amt; ?>" aria-pressed="<?php echo $pressed ? 'true' : 'false'; ?>">₹<?php echo esc_html($fmt_n($t_amt)); ?></button>
          <?php endforeach; ?>
          <button type="button" class="upi-amt" data-bk-amt="other" aria-pressed="<?php echo $is_other ? 'true' : 'false'; ?>"><?php echo esc_html($str['other']); ?></button>
        </div>

        <div class="upi-other<?php echo $is_other ? ' is-open' : ''; ?>" data-bk-other-wrap>
          <input type="number" class="upi-in" data-bk-custom min="1" step="1" value="<?php echo $is_other ? (int) $initial_amt : ''; ?>" placeholder="<?php echo esc_attr($str['otherPh']); ?>" aria-label="<?php echo esc_attr($str['otherPh']); ?>">
        </div>

        <?php if (!empty($rows)) : ?>
          <div class="bk-rows">
            <?php foreach ($rows as $row) : ?>
              <div class="bk-row">
                <div class="bk-row-meta">
                  <span class="bk-row-lbl"><?php echo esc_html($row['label']); ?></span>
                  <span class="bk-row-val"><?php echo esc_html($row['val']); ?></span>
                </div>
                <button type="button" class="upi-copy-btn" data-bk-copy="<?php echo esc_attr($row['val']); ?>"><?php echo esc_html($str['copy']); ?></button>
              </div>
            <?php endforeach; ?>
          </div>

          <button type="button" class="btn btn-gold bk-copy-all" data-bk-copy-all><?php echo esc_html($str['copyAll']); ?></button>
        <?php endif; ?>

        <p class="bk-timing"><?php echo esc_html($str['timing']); ?></p>

        <ol class="upi-steps">
          <li><span class="upi-step-num">1</span><span><?php echo esc_html($str['bkStep1']); ?></span></li>
          <li><span class="upi-step-num">2</span><span><?php echo esc_html($str['bkStep2']); ?></span></li>
          <li><span class="upi-step-num">3</span><span><?php echo esc_html($str['bkStep3']); ?></span></li>
        </ol>
      </div>
    </div>

    <!-- RIGHT (42%): Sticky "Your gift" card + Green UTR confirmation (same component as UPI) -->
    <div class="upi-right">
      <div class="upi-gift-card">
        <div class="upi-gift-head">
          <h3><?php echo esc_html($str['yourGift']); ?></h3>
          <span class="upi-gift-amt" data-bk-gift-amt>₹<?php echo esc_html($fmt_n($initial_amt)); ?></span>
        </div>
        <p class="upi-impact" data-bk-impact><?php echo esc_html($init_impact); ?></p>

        <form class="upi-form" data-bk-form novalidate>
          <input type="hidden" name="action" value="aamet_donation">
          <input type="hidden" name="aamet_nonce" value="<?php echo esc_attr($nonce); ?>">
          <input type="hidden" name="aamet_ts" value="<?php echo (int) $ts; ?>">
          <input type="hidden" name="aamet_sig" value="<?php echo esc_attr($sig); ?>">
          <input type="hidden" name="lang" value="<?php echo esc_attr($lang); ?>">
          <input type="hidden" name="method" value="bank">
          <input type="hidden" name="selected_amount" value="<?php echo (int) $initial_amt; ?>" data-bk-amt-input>
          <div style="position:absolute;left:-9999px;top:-9999px" aria-hidden="true">
            <label>Leave empty <input type="text" name="aamet_hp" tabindex="-1" autocomplete="off"></label>
          </div>

          <div class="upi-field">
            <label for="bkName"><?php echo esc_html($str['name']); ?> *</label>
            <input id="bkName" name="name" type="text" class="upi-in" required autocomplete="name" aria-describedby="bkNameErr">
            <div class="upi-err" id="bkNameErr" role="alert"></div>
          </div>

          <div class="upi-row2">
            <div class="upi-field">
              <label for="bkEmail"><?php echo esc_html($str['email']); ?> *</label>
              <input id="bkEmail" name="email" type="email" class="upi-in" required autocomplete="email" aria-describedby="bkEmailErr">
              <div class="upi-err" id="bkEmailErr" role="alert"></div>
            </div>
            <div class="upi-field">
              <label for="bkMobile"><?php echo esc_html($str['mobile']); ?> *</label>
              <input id="bkMobile" name="mobile" type="tel" class="upi-in" required autocomplete="tel" maxlength="10" aria-describedby="bkMobileErr">
              <div class="upi-err" id="bkMobileErr" role="alert"></div>
            </div>
          </div>

          <div class="upi-field">
            <label for="bkPan"><?php echo esc_html($str['pan']); ?></label>
            <input id="bkPan" name="pan" type="text" class="upi-in" maxlength="10" placeholder="ABCDE1234F" aria-describedby="bkPanErr">
            <div class="upi-err" id="bkPanErr" role="alert"></div>
          </div>

          <label class="upi-anon">
            <input type="checkbox" name="anonymous" value="1">
            <span><?php echo esc_html($str['anon']); ?></span>
          </label>

          <!-- Green Confirm Panel -->
          <div class="upi-confirm-panel">
            <h4><?php echo esc_html($str['havePaid']); ?></h4>
            <div class="upi-field">
              <label for="bkPaidAmt"><?php echo esc_html($str['paidLabel']); ?> *</label>
              <input id="bkPaidAmt" name="paid_amount" type="number" min="1" step="1" class="upi-in" required value="<?php echo (int) $initial_amt; ?>" data-bk-paid-input aria-describedby="bkPaidHelp bkPaidErr">
              <p class="upi-paid-help" id="bkPaidHelp"><?php echo esc_html($str['paidHelper']); ?></p>
              <p class="upi-mismatch-hint" data-bk-mismatch hidden role="status"></p>
              <div class="upi-err" id="bkPaidErr" role="alert"></div>
            </div>
            <div class="upi-field">
              <label for="bkUtr"><?php echo esc_html($str['utr']); ?> *</label>
              <input id="bkUtr" name="utr" type="text" class="upi-in" required maxlength="35" placeholder="8–35 alphanumeric characters" aria-describedby="bkUtrErr">
              <div class="upi-err" id="bkUtrErr" role="alert"></div>
            </div>
            <div class="upi-row2">
              <div class="upi-field">
                <label for="bkType"><?php echo esc_html($str['typeLabel']); ?></label>
                <select id="bkType" name="transfer_type" class="upi-in">
                  <option value="">—</option>
                  <option value="NEFT">NEFT</option>
                  <option value="IMPS">IMPS</option>
                  <option value="RTGS">RTGS</option>
                </select>
              </div>
              <div class="upi-field">
                <label for="bkPayDate"><?php echo esc_html($str['payDate']); ?></label>
                <input id="bkPayDate" name="pay_date" type="date" class="upi-in">
              </div>
            </div>
            <button type="submit" class="upi-confirm-btn" data-bk-submit><?php echo esc_html($str['confirmBtn']); ?></button>
            <div class="upi-form-err" data-bk-form-err role="alert" aria-live="assertive"></div>
          </div>
        </form>

        <div class="upi-success-panel" data-bk-success hidden role="status" aria-live="polite">
          <p class="upi-success-msg" data-bk-success-msg><?php echo esc_html($str['success']); ?></p>
          <p class="upi-success-note" data-bk-smtp-note hidden></p>
        </div>
      </div>
    </div>
  </div>

  <!-- Mobile sticky bottom bar (<=900px) -->
  <div class="upi-sticky-bar" data-bk-sticky>
    <span class="upi-sticky-amt" data-bk-sticky-amt>₹<?php echo esc_html($fmt_n($initial_amt)); ?></span>
    <button type="button" class="upi-sticky-btn" data-bk-sticky-copy style="border:none;cursor:pointer"><?php echo esc_html($str['stickyCopy']); ?></button>
  </div>
</div>
