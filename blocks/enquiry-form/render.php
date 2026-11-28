<?php
/**
 * Render callback for aamet/enquiry-form.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$kind = isset($attributes['kind']) ? $attributes['kind'] : 'enq';
$wrapper_attrs = get_block_wrapper_attributes(['class' => 'wrap']);
$courses = ['Bharatanatyam', 'Vocal', 'Veena', 'Flute', 'Violin', 'Harmonium', 'Mridangam', 'Tabla', 'Not sure yet'];
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-form="enquiry" data-kind="<?php echo esc_attr($kind); ?>">
  <form class="fm" novalidate>
    <input type="text" name="aamet_hp" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;width:1px;height:1px" aria-hidden="true">
    <div class="row2">
      <div class="fgrp">
        <label for="aametEnqName">Full Name *</label>
        <input id="aametEnqName" name="name" type="text" required autocomplete="name">
        <div class="err">Please enter your full name.</div>
      </div>
      <div class="fgrp">
        <label for="aametEnqContact">Phone or Email *</label>
        <input id="aametEnqContact" name="contact" type="text" required placeholder="+91… or email@example.com">
        <div class="err">Please enter a valid phone number or email address.</div>
      </div>
    </div>
    <?php if ($kind === 'enq') : ?>
      <div class="fgrp">
        <label for="aametEnqCourse">Programme / Course</label>
        <select id="aametEnqCourse" name="course">
          <?php foreach ($courses as $c) : ?>
            <option value="<?php echo esc_attr($c); ?>"><?php echo esc_html($c); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
    <div class="fgrp">
      <label for="aametEnqMsg">Message <?php echo $kind === 'enq' ? '(optional)' : '*'; ?></label>
      <textarea id="aametEnqMsg" name="message" <?php echo $kind === 'enq' ? '' : 'required'; ?>></textarea>
      <div class="err">Please enter your message.</div>
    </div>
    <div>
      <button type="submit" class="btn btn-navy">Submit Enquiry →</button>
    </div>
  </form>
</div>
