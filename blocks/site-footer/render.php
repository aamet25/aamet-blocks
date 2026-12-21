<?php
/**
 * Render callback for aamet/site-footer.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$aamet_id  = aamet_get_identity();
$aamet_ct  = aamet_get_contact();
$p1_href   = preg_replace('/[^+\d]/', '', $aamet_ct['phone1']);
$p2_href   = preg_replace('/[^+\d]/', '', $aamet_ct['phone2']);
$wa_digits = preg_replace('/\D+/', '', $aamet_ct['whatsapp']);

$foot_notices = get_posts([
    'post_type'      => 'aamet_notice',
    'post_status'    => 'publish',
    'posts_per_page' => 3,
    'meta_key'       => '_aamet_notice_date',
    'orderby'        => ['meta_value' => 'DESC', 'ID' => 'DESC'],
]);
?>
<div class="donateband">
  <div class="wrap">
    <h2><span>Support our work — keep music free for every learner</span>
      <small>Account details, UPI and QR are published on the Donate page · Statutory certificates available for download.</small></h2>
    <div class="certs"><span>12A / 80G</span><span>CSR-1</span><span>FCRA</span></div>
    <a class="btn btn-gold" href="<?php echo esc_url(home_url('/donate/')); ?>"><svg class="ic" aria-hidden="true"><use href="#i-heart"/></svg><span>Donate Now</span></a>
  </div>
</div>

<footer>
  <div class="wrap">
    <div class="footgrid">
      <div>
        <h4>About the Trust</h4>
        <p style="margin-bottom:.6rem"><?php echo esc_html($aamet_id['foot_about']); ?></p>
        <div class="contactline"><svg class="ic" aria-hidden="true"><use href="#i-pin"/></svg><span><?php echo nl2br(esc_html($aamet_id['address'])); ?></span></div>
        <div class="contactline"><svg class="ic" aria-hidden="true"><use href="#i-link"/></svg><a href="<?php echo esc_url($aamet_id['website_url']); ?>" target="_blank" rel="noopener"><?php echo esc_html($aamet_id['website_label']); ?></a></div>
      </div>
      <div>
        <h4>Quick Links</h4>
        <ul id="footLinks">
          <li><a href="<?php echo esc_url(home_url('/about/')); ?>">About Us</a></li>
          <li><a href="<?php echo esc_url(home_url('/academics/')); ?>">Programmes Offered</a></li>
          <li><a href="<?php echo esc_url(home_url('/inclusion/')); ?>">Inclusion &amp; Rehabilitation</a></li>
          <li><a href="<?php echo esc_url(home_url('/heritage/')); ?>">Heritage &amp; Archives</a></li>
          <li><a href="<?php echo esc_url(home_url('/gallery/')); ?>">Gallery</a></li>
          <li><a href="<?php echo esc_url(home_url('/activities/')); ?>">Activities</a></li>
        </ul>
      </div>
      <div>
        <h4>Notifications</h4>
        <div id="footNotices">
          <?php if ($foot_notices) : ?>
            <?php foreach ($foot_notices as $fn) :
              $fcat   = get_post_meta($fn->ID, '_aamet_notice_cat', true) ?: 'events';
              $fdate  = get_post_meta($fn->ID, '_aamet_notice_date', true) ?: substr($fn->post_date, 0, 10);
              $flang  = aamet_current_lang();
              $ftitle = $fn->post_title;
              if ($flang === 'ta') {
                  $ftitle = get_post_meta($fn->ID, '_aamet_title_ta', true) ?: $ftitle;
              } elseif ($flang === 'hi') {
                  $ftitle = get_post_meta($fn->ID, '_aamet_title_hi', true) ?: $ftitle;
              }
              $bcls  = match ($fcat) {
                  'releases'    => 'b-rel',
                  'recruitment' => 'b-rec',
                  'admissions'  => 'b-adm',
                  'tender'      => 'b-ten',
                  'circulars'   => 'b-new',
                  default       => 'b-evt',
              };
            ?>
              <div class="footnotice">
                <span class="badge <?php echo esc_attr($bcls); ?>"><?php echo esc_html($fcat); ?></span>
                <div>
                  <a href="<?php echo esc_url(home_url('/notifications/')); ?>"><?php echo esc_html($ftitle); ?></a>
                  <div class="d"><?php echo esc_html($fdate); ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else : ?>
            <p style="opacity:.8">No notices published yet.</p>
          <?php endif; ?>
        </div>
        <a href="<?php echo esc_url(home_url('/notifications/')); ?>" style="margin-top:.5rem;color:var(--text-gold-on-dark);font-weight:700">Notice board →</a>
      </div>
      <div>
        <h4>Contact + Map</h4>
        <div class="contactline"><svg class="ic" aria-hidden="true"><use href="#i-phone"/></svg><span><a href="tel:<?php echo esc_attr($p1_href); ?>"><?php echo esc_html($aamet_ct['phone1']); ?></a><br><a href="tel:<?php echo esc_attr($p2_href); ?>"><?php echo esc_html($aamet_ct['phone2']); ?></a></span></div>
        <div class="contactline"><svg class="ic" aria-hidden="true"><use href="#i-whatsapp"/></svg><a href="https://wa.me/<?php echo esc_attr($wa_digits); ?>" target="_blank" rel="noopener">WhatsApp <?php echo esc_html($aamet_ct['whatsapp']); ?></a></div>
        <div class="contactline"><svg class="ic" aria-hidden="true"><use href="#i-mail"/></svg><span><a href="mailto:<?php echo esc_attr($aamet_ct['email1']); ?>"><?php echo esc_html($aamet_ct['email1']); ?></a><br><a href="mailto:<?php echo esc_attr($aamet_ct['email2']); ?>"><?php echo esc_html($aamet_ct['email2']); ?></a></span></div>
        <div class="contactline"><svg class="ic" aria-hidden="true"><use href="#i-pin"/></svg><a href="https://www.google.com/maps/search/?api=1&query=<?php echo rawurlencode($aamet_ct['maps_query']); ?>" target="_blank" rel="noopener">Open in Maps →</a></div>
      </div>
    </div>
  </div>
  <div class="bottombar">
    <div class="wrap">
      <span>© <?php echo esc_html(gmdate('Y')); ?> <?php echo esc_html($aamet_id['name_en']); ?></span>
      <a href="<?php echo esc_url(home_url('/sitemap/')); ?>">Sitemap</a>
      <a href="<?php echo esc_url(home_url('/contact/#feedback')); ?>">Feedback</a>
      <a href="<?php echo esc_url(home_url('/policies/')); ?>">Website Policies</a>
      <span class="spacer"></span>
      <div class="footsocial" id="footSocial" aria-label="Trust social media"></div>
      <button type="button" data-act="share"><svg class="ic" aria-hidden="true"><use href="#i-share"/></svg><span>Share</span></button>
      <button type="button" data-act="copy"><svg class="ic" aria-hidden="true"><use href="#i-link"/></svg><span>Copy link</span></button>
    </div>
  </div>
</footer>

<button type="button" id="toTop" data-act="top" aria-label="Back to top"><svg class="ic" aria-hidden="true"><use href="#i-up"/></svg></button>
<div class="toast" id="toast" role="status" aria-live="polite"></div>

<div class="overlay" id="modal" hidden>
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="mTitle">
    <div class="mhead">
      <button type="button" class="mnav" id="mPrev" data-act="m-prev" aria-label="Previous"><svg class="ic" aria-hidden="true"><use href="#i-prev"/></svg></button>
      <h3 id="mTitle"></h3>
      <button type="button" class="mnav" id="mNext" data-act="m-next" aria-label="Next"><svg class="ic" aria-hidden="true"><use href="#i-next"/></svg></button>
      <button type="button" class="mnav" data-act="m-close" aria-label="Close"><svg class="ic" aria-hidden="true"><use href="#i-x"/></svg></button>
    </div>
    <div class="mbody" id="mBody"></div>
  </div>
</div>

<div class="lb-ov" id="lightbox" role="dialog" aria-modal="true" aria-label="Photo viewer" hidden>
  <button type="button" class="lb-btn lb-close" data-act="lb-close" aria-label="Close"><svg class="ic" aria-hidden="true"><use href="#i-x"/></svg></button>
  <button type="button" class="lb-btn lb-arrow lb-prev" data-act="lb-prev" aria-label="Previous photo"><svg class="ic" aria-hidden="true"><use href="#i-prev"/></svg></button>
  <button type="button" class="lb-btn lb-arrow lb-next" data-act="lb-next" aria-label="Next photo"><svg class="ic" aria-hidden="true"><use href="#i-next"/></svg></button>
  <div class="lb-stage" id="lbStage">
    <div class="lb-art" id="lbArt"></div>
  </div>
  <div class="lb-meta" id="lbMeta"><span id="lbCap"></span><span id="lbIdx"></span></div>
  <div class="lb-strip" id="lbStrip" role="list" aria-label="Album thumbnails"></div>
</div>

<div class="overlay" id="reader" hidden>
  <div class="modal ar-reader-modal" role="dialog" aria-modal="true" aria-labelledby="arReaderTitle">
    <div class="mhead ar-reader-head">
      <h3 id="arReaderTitle"></h3>
      <span class="ar-reader-head-counter" id="arHeadCounter"></span>
      <button type="button" class="mnav" data-act="ar-close" aria-label="Close reader"><svg class="ic" aria-hidden="true"><use href="#i-x"/></svg></button>
    </div>
    <div class="ar-reader-body">
      <div class="ar-sheet" id="arSheet"></div>
    </div>
    <div class="ar-reader-foot">
      <button type="button" class="btn btn-navy btn-sm" data-act="ar-prev" id="arPrevBtn" aria-label="Previous page">
        <svg class="ic" aria-hidden="true"><use href="#i-prev"/></svg> <span id="arPrevBtnLabel">Previous</span>
      </button>
      <span class="ar-reader-foot-counter" id="arFootCounter" aria-live="polite"></span>
      <button type="button" class="btn btn-navy btn-sm" data-act="ar-next" id="arNextBtn" aria-label="Next page">
        <span id="arNextBtnLabel">Next</span> <svg class="ic" aria-hidden="true"><use href="#i-next"/></svg>
      </button>
    </div>
  </div>
</div>
