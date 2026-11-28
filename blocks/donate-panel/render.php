<?php
/**
 * Render callback for aamet/donate-panel.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$content  = function_exists('aamet_get_content') ? aamet_get_content() : [];
$donation = isset($content['donation']) && is_array($content['donation']) ? $content['donation'] : [];
$bank     = isset($donation['bank']) && is_array($donation['bank']) ? $donation['bank'] : [];
$payee    = !empty($bank['payee']) ? $bank['payee'] : 'Arutguru Acchuthadasar Musical & Educational Trust';
$bank_ac  = !empty($bank['name']) && !empty($bank['number'])
    ? ($bank['name'] . ' · A/c ' . $bank['number'] . (!empty($bank['ifsc']) ? ' · IFSC ' . $bank['ifsc'] : ''))
    : '[TBC — Trust Bank Details]';
$vpa      = !empty($donation['vpa']) ? $donation['vpa'] : '[TBC]';
$qr_url   = !empty($donation['qr_image']) ? $donation['qr_image'] : (get_template_directory_uri() . '/assets/img/photos/qr_code/Qr_Code.jpeg');
$imp1000  = isset($donation['impact']['1000'])
    ? aamet_pick_lang($donation['impact']['1000'])
    : 'Your ₹1,000 gift supports one month of free music & braille learning materials.';
$wrapper_attrs = get_block_wrapper_attributes();
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-donate data-qr="<?php echo esc_url($qr_url); ?>">
  <section class="dn-hero">
    <div class="wrap">
      <div>
        <span class="dn-eyebrow">100% Free Music &amp; Inclusion</span>
        <h2 class="dn-h2">Give the gift of music. Change a life.</h2>
        <p class="dn-lead">Every rupee sustains free Carnatic and Tamil music classes, braille &amp; tactile learning kits, and vocational training at Lawspet, Puducherry.</p>
        <div class="dn-badges">
          <span class="dn-badge"><svg class="ic" aria-hidden="true"><use href="#i-cert"/></svg> 12A Registered</span>
          <span class="dn-badge"><svg class="ic" aria-hidden="true"><use href="#i-cert"/></svg> 80G Tax Exempt</span>
          <span class="dn-badge"><svg class="ic" aria-hidden="true"><use href="#i-cert"/></svg> CSR-1 Eligible</span>
        </div>
        <div class="dn-stats">
          <div class="dn-stat"><b>6</b><span>Swamigals</span></div>
          <div class="dn-stat"><b>9</b><span>Heritage Works</span></div>
          <div class="dn-stat"><b>6</b><span>Vocational Trades</span></div>
        </div>
      </div>

      <div class="dn-card" id="dnCard">
        <h3>Make a Gift</h3>
        <p class="dn-sub">One-time charitable contribution · Official 80G receipt issued</p>

        <div class="dn-label">Select Amount (INR)</div>
        <div class="dn-amts">
          <button type="button" class="dn-amt" data-amt="500" aria-pressed="false">₹500</button>
          <button type="button" class="dn-amt" data-amt="1000" aria-pressed="true">₹1,000</button>
          <button type="button" class="dn-amt" data-amt="2500" aria-pressed="false">₹2,500</button>
          <button type="button" class="dn-amt" data-amt="5000" aria-pressed="false">₹5,000</button>
          <button type="button" class="dn-amt" data-amt="10000" aria-pressed="false">₹10,000</button>
          <button type="button" class="dn-amt" data-amt="other" aria-pressed="false">Other</button>
        </div>
        <div class="dn-other" id="dnOtherWrap">
          <input type="number" class="dn-in" id="dnCustomAmt" min="100" step="1" placeholder="Enter amount (min ₹100)" aria-label="Custom amount in INR">
        </div>

        <div class="dn-impact" id="dnImpact"><?php echo esc_html($imp1000); ?></div>

        <form id="dnForm" novalidate>
          <div class="dn-field">
            <label class="dn-fl" for="dnName">Full Name *</label>
            <input class="dn-in" id="dnName" type="text" required autocomplete="name">
            <div class="dn-err">Please enter your full name.</div>
          </div>
          <div class="dn-row2">
            <div class="dn-field">
              <label class="dn-fl" for="dnEmail">Email *</label>
              <input class="dn-in" id="dnEmail" type="email" required autocomplete="email">
              <div class="dn-err">Enter a valid email address.</div>
            </div>
            <div class="dn-field">
              <label class="dn-fl" for="dnMobile">Mobile (10 digits) *</label>
              <input class="dn-in" id="dnMobile" type="tel" required autocomplete="tel" maxlength="10">
              <div class="dn-err">Enter a valid 10-digit Indian mobile number.</div>
            </div>
          </div>
          <div class="dn-field">
            <label class="dn-fl" for="dnPan">PAN (optional, for 80G receipt)</label>
            <input class="dn-in" id="dnPan" type="text" maxlength="10" placeholder="ABCDE1234F">
            <div class="dn-err">Invalid PAN format (e.g. ABCDE1234F).</div>
          </div>
          <label class="dn-anon"><input type="checkbox" id="dnAnon"> Keep my name off public donor lists</label>

          <div class="dn-label">Pay With</div>
          <div class="dn-pay">
            <button type="button" class="dn-paybtn" data-pay="upi" aria-pressed="true">UPI / QR</button>
            <button type="button" class="dn-paybtn" data-pay="bank" aria-pressed="false">Bank Transfer</button>
            <button type="button" class="dn-paybtn" data-pay="card" aria-pressed="false">Card / NB</button>
          </div>
          <p class="dn-paynote" id="dnPayNote">Scan the official Trust QR code or use UPI after generating your reference.</p>

          <div class="dn-bankbox" id="dnBankBox">
            <dl class="dn-bankgrid">
              <dt>Payee</dt><dd><?php echo esc_html($payee); ?></dd>
              <dt>Bank / A/c</dt><dd><?php echo esc_html($bank_ac); ?></dd>
              <dt>UPI ID</dt><dd><?php echo $vpa === '[TBC]' ? '<span class="dn-tbc">[TBC]</span>' : esc_html($vpa); ?></dd>
            </dl>
            <div class="dn-qr">
              <img src="<?php echo esc_url($qr_url); ?>" alt="AAMET Official UPI QR Code" width="84" height="84">
              <p>Scan with any UPI app and share the transaction reference with the Trust office.</p>
            </div>
          </div>

          <button type="submit" class="btn btn-gold dn-submit" id="dnSubmitBtn">Proceed to Give ₹1,000 →</button>
        </form>
      </div>
    </div>
  </section>

  <section class="dn-sec">
    <div class="wrap">
      <div class="dn-kicker">Impact</div>
      <h2>What your gift accomplishes</h2>
      <div class="dn-impacts">
        <div class="dn-icard"><div class="dn-icard-b"><div class="amt">₹500</div><h4>Music Notation &amp; Materials</h4><p>Provides printed &amp; braille swara sheets for one student.</p><button type="button" class="dn-give" data-give="500">Give this →</button></div></div>
        <div class="dn-icard"><div class="dn-icard-b"><div class="amt">₹1,000</div><h4>Monthly Class Support</h4><p>Supports one month of free Carnatic music instruction.</p><button type="button" class="dn-give" data-give="1000">Give this →</button></div></div>
        <div class="dn-icard"><div class="dn-icard-b"><div class="amt">₹2,500</div><h4>Vocational Tool Kit</h4><p>Contributes toward tactile &amp; vocational training tools.</p><button type="button" class="dn-give" data-give="2500">Give this →</button></div></div>
        <div class="dn-icard"><div class="dn-icard-b"><div class="amt">₹5,000</div><h4>Instrument Maintenance</h4><p>Maintains veena, mridangam, and harmonium practice instruments.</p><button type="button" class="dn-give" data-give="5000">Give this →</button></div></div>
      </div>
    </div>
  </section>

  <section class="dn-faq">
    <div class="wrap">
      <h2>Donor FAQs</h2>
      <details class="dn-q"><summary>Are donations eligible for 80G tax exemption?</summary><div class="a">Yes, the Trust holds 12A and 80G registrations. Provide your PAN to receive an 80G receipt.</div></details>
      <details class="dn-q"><summary>When will I receive my official receipt?</summary><div class="a">Receipts are issued by the Trust office after verifying the bank/UPI transaction reference.</div></details>
      <details class="dn-q"><summary>Can I donate anonymously?</summary><div class="a">Yes, check "Keep my name off public donor lists" in the form above.</div></details>
      <details class="dn-q"><summary>How can CSR / institutional donors contribute?</summary><div class="a">The Trust is CSR-1 registered. Please contact aamet2025@gmail.com for institutional grants.</div></details>
    </div>
  </section>
</div>
