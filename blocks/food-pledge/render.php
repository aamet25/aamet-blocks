<?php
/**
 * Render callback for aamet/food-pledge (right-column pledge card on /donate/food/).
 * Works both with JS fetch and without JS (standard POST + redirect).
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$lang    = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';
$kind    = (isset($attributes['kind']) && $attributes['kind'] === 'pooja') ? 'pooja' : 'food';
$f_str   = function_exists('aamet_food_strings') ? aamet_food_strings($lang) : [];
$p_str   = ($kind === 'pooja' && function_exists('aamet_pooja_strings')) ? aamet_pooja_strings($lang) : [];
$str     = $kind === 'pooja' ? array_merge($f_str, $p_str) : $f_str;
$units   = $kind === 'pooja' && !empty($str['units']) ? $str['units'] : ['kg' => 'kg', 'L' => 'L', 'packs' => 'packs'];
$sent_ok = isset($_GET['pledge_sent']) && $_GET['pledge_sent'] === '1';
$err_msg = isset($_GET['pledge_err']) ? sanitize_text_field(wp_unslash($_GET['pledge_err'])) : '';

$ts       = time();
$sig      = wp_hash('aamet_food_' . $ts);
$nonce    = wp_create_nonce('aamet_food_pledge_nonce');
$post_url = admin_url('admin-post.php');

$wrapper_attrs = get_block_wrapper_attributes(['class' => 'dn-card fp-card', 'id' => 'fpCard']);
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-food-pledge data-post-url="<?php echo esc_url($post_url); ?>" data-strings="<?php echo esc_attr(wp_json_encode($str)); ?>">
  <h3><?php echo esc_html($str['cardHead']); ?></h3>
  <p class="dn-sub"><?php echo esc_html($str['cardSub']); ?></p>

  <form method="post" action="<?php echo esc_url($post_url); ?>" data-fp-form novalidate <?php echo $sent_ok ? 'hidden' : ''; ?>>
    <input type="hidden" name="action" value="aamet_food_pledge">
    <input type="hidden" name="aamet_nonce" value="<?php echo esc_attr($nonce); ?>">
    <input type="hidden" name="aamet_ts" value="<?php echo (int) $ts; ?>">
    <input type="hidden" name="aamet_sig" value="<?php echo esc_attr($sig); ?>">
    <input type="hidden" name="lang" value="<?php echo esc_attr($lang); ?>">
    <input type="hidden" name="kind" value="<?php echo esc_attr($kind); ?>">
    <div style="position:absolute;left:-9999px;top:-9999px" aria-hidden="true">
      <label>Leave empty <input type="text" name="aamet_hp" tabindex="-1" autocomplete="off"></label>
    </div>

    <div class="dn-label"><?php echo esc_html($str['itemsLabel']); ?> *</div>
    <div class="fp-chips" role="group" aria-label="<?php echo esc_attr($str['itemsLabel']); ?>">
      <?php foreach ($str['items'] as $k => $lbl) : ?>
        <label class="fp-chip">
          <input type="checkbox" name="items[]" value="<?php echo esc_attr($k); ?>" data-fp-item="<?php echo esc_attr($k); ?>">
          <span><?php echo esc_html($lbl); ?></span>
        </label>
      <?php endforeach; ?>
    </div>
    <div class="dn-err" id="fpItemsErr" role="alert"></div>

    <div class="dn-row2" style="margin-top:10px">
      <div class="dn-field">
        <label class="dn-fl" for="fpQty"><?php echo esc_html($str['qtyLabel']); ?></label>
        <input class="dn-in" id="fpQty" name="qty" type="number" min="1" step="any" placeholder="e.g. 25">
      </div>
      <div class="dn-field">
        <label class="dn-fl" for="fpUnit"><?php echo esc_html($str['unitLabel']); ?></label>
        <select class="dn-in" id="fpUnit" name="unit">
          <?php foreach ($units as $uk => $ulbl) : ?>
            <option value="<?php echo esc_attr($uk); ?>"><?php echo esc_html($ulbl); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="dn-label"><?php echo esc_html($str['modeLabel']); ?></div>
    <div class="fp-radios">
      <label><input type="radio" name="handover" value="drop" checked> <?php echo esc_html($str['modeDrop']); ?></label>
      <label><input type="radio" name="handover" value="pickup"> <?php echo esc_html($str['modePickup']); ?></label>
    </div>

    <div class="dn-field">
      <label class="dn-fl" for="fpDate"><?php echo esc_html($str['dateLabel']); ?></label>
      <input class="dn-in" id="fpDate" name="pref_date" type="date">
    </div>

    <div class="dn-field">
      <label class="dn-fl" for="fpName"><?php echo esc_html($str['nameLabel']); ?> *</label>
      <input class="dn-in" id="fpName" name="name" type="text" required autocomplete="name" aria-describedby="fpNameErr">
      <div class="dn-err" id="fpNameErr" role="alert"></div>
    </div>

    <div class="dn-field">
      <label class="dn-fl" for="fpPhone"><?php echo esc_html($str['phoneLabel']); ?> *</label>
      <input class="dn-in" id="fpPhone" name="phone" type="tel" required maxlength="10" autocomplete="tel" aria-describedby="fpPhoneErr">
      <div class="dn-err" id="fpPhoneErr" role="alert"></div>
    </div>

    <div class="dn-field">
      <label class="dn-fl" for="fpNote"><?php echo esc_html($str['noteLabel']); ?></label>
      <textarea class="dn-in" id="fpNote" name="note" rows="2"></textarea>
    </div>

    <button type="submit" class="btn btn-gold dn-submit" data-fp-submit><?php echo esc_html($str['submitBtn']); ?></button>
    <div class="upi-form-err" data-fp-form-err role="alert" aria-live="assertive"><?php echo esc_html($err_msg); ?></div>
  </form>

  <div class="upi-success-panel" data-fp-success <?php echo $sent_ok ? '' : 'hidden'; ?> role="status" aria-live="polite">
    <p class="upi-success-msg" data-fp-success-msg><?php echo esc_html($str['success']); ?></p>
  </div>
</div>
