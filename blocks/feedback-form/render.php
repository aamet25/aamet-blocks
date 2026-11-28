<?php
/**
 * Render callback for aamet/feedback-form.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$wrapper_attrs = get_block_wrapper_attributes(['class' => 'wrap']);
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-form="feedback">
  <form class="fm" novalidate>
    <input type="text" name="aamet_hp" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;width:1px;height:1px" aria-hidden="true">
    <div class="row2">
      <div class="fgrp">
        <label for="aametFbName">Your Name *</label>
        <input id="aametFbName" name="name" type="text" required autocomplete="name">
        <div class="err">Please enter your name.</div>
      </div>
      <div class="fgrp">
        <label for="aametFbContact">Phone or Email *</label>
        <input id="aametFbContact" name="contact" type="text" required placeholder="+91… or email@example.com">
        <div class="err">Please enter a valid phone number or email address.</div>
      </div>
    </div>
    <div class="fgrp">
      <label for="aametFbType">Feedback Category</label>
      <select id="aametFbType" name="fbtype">
        <option value="Suggestions">Suggestions</option>
        <option value="Appreciation">Appreciation</option>
        <option value="Accessibility">Accessibility</option>
        <option value="Content Correction">Content Correction</option>
      </select>
    </div>
    <div class="fgrp">
      <label for="aametFbMsg">Your Feedback *</label>
      <textarea id="aametFbMsg" name="message" required></textarea>
      <div class="err">Please enter your feedback message.</div>
    </div>
    <div>
      <button type="submit" class="btn btn-maroon">Send Feedback →</button>
    </div>
  </form>
</div>
