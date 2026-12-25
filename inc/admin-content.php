<?php
/**
 * Admin UI: "Trust Content" top-level dashboard menu and tabbed editor.
 *
 * @package AAMET
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register "Trust Content" top-level admin menu.
 */
function aamet_register_admin_menu() {
    add_menu_page(
        __('Site Settings', 'aamet'),
        __('Site Settings', 'aamet'),
        'manage_options',
        'aamet-content',
        'aamet_render_admin_page',
        'dashicons-edit-page',
        25
    );
}
add_action('admin_menu', 'aamet_register_admin_menu');

/**
 * Enqueue Media Library + small vanilla admin assets strictly on Trust Content page.
 */
function aamet_admin_assets($hook) {
    if ($hook !== 'toplevel_page_aamet-content') {
        return;
    }

    wp_enqueue_media();

    $dir = get_template_directory();
    $uri = get_template_directory_uri();

    $css_path = $dir . '/assets/css/admin-content.css';
    $js_path  = $dir . '/assets/js/admin-content.js';

    wp_enqueue_style(
        'aamet-admin-content',
        $uri . '/assets/css/admin-content.css',
        [],
        file_exists($css_path) ? filemtime($css_path) : '1.0.0'
    );
    wp_enqueue_script(
        'aamet-admin-content',
        $uri . '/assets/js/admin-content.js',
        [],
        file_exists($js_path) ? filemtime($js_path) : '1.0.0',
        true
    );
}
add_action('admin_enqueue_scripts', 'aamet_admin_assets');

/**
 * Save handler for Trust Content form.
 */
function aamet_handle_admin_save() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to edit Trust content.', 'aamet'));
    }
    check_admin_referer('aamet_save_content_action', 'aamet_content_nonce');

    $raw   = isset($_POST['aamet_content']) && is_array($_POST['aamet_content']) ? $_POST['aamet_content'] : [];
    $clean = aamet_sanitize_content_option($raw);
    update_option('aamet_content', $clean);

    $tab = isset($_POST['active_tab']) ? sanitize_key(wp_unslash($_POST['active_tab'])) : 'identity';
    $redirect = add_query_arg([
        'page'             => 'aamet-content',
        'tab'              => $tab,
        'settings-updated' => '1',
    ], admin_url('admin.php'));

    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_save_content', 'aamet_handle_admin_save');

/**
 * Helper: render EN / தமிழ் / हिन्दी side-by-side inputs or textareas.
 */
function aamet_admin_tri($namePrefix, $vals, $type = 'text', $rows = 3) {
    $langs = [
        'en' => 'EN',
        'ta' => 'தமிழ்',
        'hi' => 'हिन्दी',
    ];
    echo '<div class="aamet-tri">';
    foreach ($langs as $code => $label) {
        $val = isset($vals[$code]) ? (string) $vals[$code] : '';
        $id  = esc_attr(str_replace(['[', ']'], ['_', ''], $namePrefix . '_' . $code));
        echo '<div class="aamet-lang-col">';
        echo '<label for="' . $id . '">' . esc_html($label) . '</label>';
        if ($type === 'textarea') {
            echo '<textarea id="' . $id . '" name="' . esc_attr($namePrefix . '[' . $code . ']') . '" rows="' . (int) $rows . '">' . esc_textarea($val) . '</textarea>';
        } else {
            echo '<input type="text" id="' . $id . '" name="' . esc_attr($namePrefix . '[' . $code . ']') . '" value="' . esc_attr($val) . '">';
        }
        echo '</div>';
    }
    echo '</div>';
}

/**
 * Helper: render Media Library picker + preview + "Use default" button.
 */
function aamet_admin_media($fieldName, $savedVal, $mergedUrl, $defaultUrl) {
    $rawId = (is_int($savedVal) || (is_string($savedVal) && ctype_digit($savedVal))) ? (int) $savedVal : 0;
    $idVal = $rawId > 0 ? (string) $rawId : '';
    echo '<div class="aamet-media-box">';
    echo '<input type="hidden" class="aamet-media-id" name="' . esc_attr($fieldName) . '" value="' . esc_attr($idVal) . '">';
    echo '<div class="aamet-media-preview">';
    if ($mergedUrl) {
        echo '<img src="' . esc_url($mergedUrl) . '" alt="">';
    } else {
        echo '<span class="aamet-no-img">Default</span>';
    }
    echo '</div>';
    echo '<div class="aamet-media-btns">';
    echo '<button type="button" class="button aamet-media-pick">' . esc_html__('Choose photo', 'aamet') . '</button>';
    echo '<button type="button" class="button aamet-media-clear" data-default-url="' . esc_attr($defaultUrl) . '">' . esc_html__('Use default', 'aamet') . '</button>';
    echo '</div>';
    echo '</div>';
}

/**
 * Helper: render a "Remove from site" checkbox for major text fields.
 */
function aamet_admin_hide_field_cb($fieldKey, $hiddenFields) {
    $checked = !empty($hiddenFields[$fieldKey]);
    echo '<label class="aamet-hide-field-cb">';
    echo '<input type="checkbox" name="aamet_content[hidden_fields][' . esc_attr($fieldKey) . ']" value="1" ' . checked($checked, true, false) . '> ';
    echo '<span>' . esc_html__('Remove from site', 'aamet') . '</span>';
    echo '</label>';
}

/**
 * Render the Trust Content admin page.
 */
function aamet_render_admin_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $tabs = [
        'identity'      => 'Identity',
        'contact'       => 'Contact',
        'social'        => 'Social',
        'donation'      => 'Donation',
        'page_controls' => 'Page Controls',
    ];

    $activeTab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'identity';
    if (!array_key_exists($activeTab, $tabs)) {
        $activeTab = 'identity';
    }

    $saved    = get_option('aamet_content', []);
    if (!is_array($saved)) {
        $saved = [];
    }
    $defaults = aamet_content_defaults();
    $content  = aamet_get_content();
    $hf       = isset($content['hidden_fields']) && is_array($content['hidden_fields']) ? $content['hidden_fields'] : [];
    $pc       = isset($content['page_controls']) && is_array($content['page_controls']) ? $content['page_controls'] : [];
    ?>
    <div class="wrap aamet-admin-wrap">
        <details class="aamet-edit-guide" open style="background:#fff;border:1px solid #d0d7e2;border-left:4px solid #1E4FA3;border-radius:6px;padding:12px 16px;margin:10px 0 16px">
            <summary style="cursor:pointer;font-weight:700;font-size:14px;color:#14265C"><?php esc_html_e('Where do I edit what? — AAMET Content Homes', 'aamet-blocks'); ?></summary>
            <table class="widefat striped" style="margin-top:10px">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Content Home', 'aamet-blocks'); ?></th>
                        <th><?php esc_html_e('What Lives Here', 'aamet-blocks'); ?></th>
                        <th><?php esc_html_e('Pages / Screens', 'aamet-blocks'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong><?php esc_html_e('1. Page Blocks (Block Editor)', 'aamet-blocks'); ?></strong></td>
                        <td><?php esc_html_e('Headings, paragraphs, leads, chips, impact cards, story prose, certificates, FAQs, contact tiles, policies, sitemap lists, course details', 'aamet-blocks'); ?></td>
                        <td><?php esc_html_e('Home, About (Vision & Mission, Authorities), Academics (Programmes, 8 Courses, Admission), Contact, Donate, Policies, Sitemap', 'aamet-blocks'); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e('2. wp-admin CPT Menus & AAMET Order', 'aamet-blocks'); ?></strong></td>
                        <td><?php esc_html_e('Hero Slides, Gurus, Faculty, Notices, Activities, Gallery Albums, Folders, Documents, Donate Photos, Facilities + drag-and-drop ordering', 'aamet-blocks'); ?></td>
                        <td><?php esc_html_e('Home, About Bio, Faculty, Facilities, Activities, Notifications, Gallery, Library, Archives, Publications, Inclusion, Learn-Swayam, Donate photos', 'aamet-blocks'); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e('3. Block Sidebar (InspectorControls)', 'aamet-blocks'); ?></strong></td>
                        <td><?php esc_html_e('Display-only settings: notice category/limit/order, activity status bucket/search toggle, explorer tree/default folder, gallery mode/default category, people variant/order, hero masthead/autoplay/dots/arrows, stats columns/icons, donate tiers/custom/QR/receipt line', 'aamet-blocks'); ?></td>
                        <td><?php esc_html_e('Any page containing an aamet/* block (select the block in the editor)', 'aamet-blocks'); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e('4. Site Settings Tabs (Below)', 'aamet-blocks'); ?></strong></td>
                        <td><?php esc_html_e('Trust Identity (names, reg nos, logos, mottos), Contact (phones, WhatsApp, emails, address, map), Social Links, Donation (bank, UPI VPA, QR), Page Controls', 'aamet-blocks'); ?></td>
                        <td><?php esc_html_e('Site-wide Header, Footer, Rail, Enquiry/Feedback forms, Donate transfer card', 'aamet-blocks'); ?></td>
                    </tr>
                </tbody>
            </table>
        </details>
        <div class="aamet-admin-head">
            <h1><span class="dashicons dashicons-edit-page" aria-hidden="true"></span> <?php esc_html_e('Site Settings', 'aamet'); ?></h1>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_import_lists">
                    <?php wp_nonce_field('aamet_import_lists_action', 'aamet_import_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Import current site content', 'aamet'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase2_seed">
                    <?php wp_nonce_field('aamet_phase2_seed_action', 'aamet_phase2_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 2 Reserved Pages & Home', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase2_cleanup">
                    <?php wp_nonce_field('aamet_phase2_cleanup_action', 'aamet_phase2_cleanup_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Clean Up Phase 1 Test Data', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase3_about_seed">
                    <?php wp_nonce_field('aamet_phase3_about_action', 'aamet_phase3_about_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 3 About (9 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase4_academics_seed">
                    <?php wp_nonce_field('aamet_phase4_academics_action', 'aamet_phase4_academics_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 4 Academics (33 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase5_activities_seed">
                    <?php wp_nonce_field('aamet_phase5_activities_action', 'aamet_phase5_activities_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 5 Activities (9 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase6_inclusion_seed">
                    <?php wp_nonce_field('aamet_phase6_inclusion_action', 'aamet_phase6_inclusion_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 6 Inclusion (6 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase7_library_seed">
                    <?php wp_nonce_field('aamet_phase7_library_action', 'aamet_phase7_library_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 7 Library (9 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase8_swayam_seed">
                    <?php wp_nonce_field('aamet_phase8_swayam_action', 'aamet_phase8_swayam_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 8 Learn-Swayam (12 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase9_archives_seed">
                    <?php wp_nonce_field('aamet_phase9_archives_action', 'aamet_phase9_archives_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 9 Archives (3 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase10_publications_seed">
                    <?php wp_nonce_field('aamet_phase10_publications_action', 'aamet_phase10_publications_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 10 Publications (3 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase11_facilities_seed">
                    <?php wp_nonce_field('aamet_phase11_facilities_action', 'aamet_phase11_facilities_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 11 Facilities (3 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase12_gallery_seed">
                    <?php wp_nonce_field('aamet_phase12_gallery_action', 'aamet_phase12_gallery_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 12 Gallery (3 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase13_notifications_seed">
                    <?php wp_nonce_field('aamet_phase13_notifications_action', 'aamet_phase13_notifications_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 13 Notifications + G4 (3 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase14_contact_seed">
                    <?php wp_nonce_field('aamet_phase14_contact_action', 'aamet_phase14_contact_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 14 Contact (3 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase15_donate_seed">
                    <?php wp_nonce_field('aamet_phase15_donate_action', 'aamet_phase15_donate_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 15 Donate (3 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase16_feedback_seed">
                    <?php wp_nonce_field('aamet_phase16_feedback_action', 'aamet_phase16_feedback_nonce'); ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Seed Phase 16 Feedback (3 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0">
                    <input type="hidden" name="action" value="aamet_phase17_p17_seed">
                    <?php wp_nonce_field('aamet_phase17_p17_action', 'aamet_phase17_p17_nonce'); ?>
                    <button type="submit" class="button button-primary"><?php esc_html_e('Seed Phase 17 Sitemap + Policies (6 Pages)', 'aamet-blocks'); ?></button>
                </form>
                <a class="button button-secondary" href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener"><?php esc_html_e('View site ↗', 'aamet'); ?></a>
            </div>
        </div>
        <p class="aamet-admin-lead">
            <?php esc_html_e('Every field starts pre-filled with current Trust content. Clear any text field (or click "Use default" on any photo) and save to restore the built-in default.', 'aamet'); ?>
        </p>

        <?php if (!empty($_GET['phase17_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 17 Sitemap + Policies pages published (%d pages synced across EN/TA/HI).', isset($_GET['p17_count']) ? absint($_GET['p17_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase16_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 16 Feedback pages published (%d pages synced across EN/TA/HI).', isset($_GET['p16_count']) ? absint($_GET['p16_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase15_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 15 Donate pages published (%d pages synced across EN/TA/HI).', isset($_GET['p15_count']) ? absint($_GET['p15_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase14_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 14 Contact pages published (%d pages synced across EN/TA/HI).', isset($_GET['p14_count']) ? absint($_GET['p14_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase13_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 13 Notifications pages published (%d pages synced across EN/TA/HI + %d past activities linked to albums).', isset($_GET['p13_count']) ? absint($_GET['p13_count']) : 0, isset($_GET['g4_linked']) ? absint($_GET['g4_linked']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase12_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 12 Gallery pages published (%d pages synced across EN/TA/HI).', isset($_GET['p12_count']) ? absint($_GET['p12_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase11_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 11 Facilities pages published (%d pages synced across EN/TA/HI).', isset($_GET['p11_count']) ? absint($_GET['p11_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase10_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 10 Publications pages published (%d pages synced across EN/TA/HI + Home S8 links refreshed).', isset($_GET['p10_count']) ? absint($_GET['p10_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase9_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 9 Archives pages published (%d pages synced across EN/TA/HI + Home S8 links refreshed).', isset($_GET['p9_count']) ? absint($_GET['p9_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase8_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 8 Learn-Swayam pages published (%d pages synced across EN/TA/HI + Home S5 links refreshed).', isset($_GET['p8_count']) ? absint($_GET['p8_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase7_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 7 Library pages published (%d pages synced across EN/TA/HI + Home S8 links refreshed).', isset($_GET['p7_count']) ? absint($_GET['p7_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase6_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 6 Inclusion pages published (%d pages synced across EN/TA/HI + Home S6 links refreshed).', isset($_GET['p6_count']) ? absint($_GET['p6_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase5_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 5 Activities pages published (%d pages synced across EN/TA/HI).', isset($_GET['p5_count']) ? absint($_GET['p5_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase4_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 4 Academics pages published (%d pages synced across EN/TA/HI + Home/About links refreshed).', isset($_GET['p4_count']) ? absint($_GET['p4_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase3_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 3 About pages published (%d pages synced across EN/TA/HI + Home links refreshed).', isset($_GET['p3_count']) ? absint($_GET['p3_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase2_seeded'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 2 pages synced (%d pages updated/created; Home EN/TA/HI published and set as Static Front Page).', isset($_GET['p2_count']) ? absint($_GET['p2_count']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['phase2_cleaned'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php echo esc_html(sprintf('Phase 1 cleanup complete: %d test pages and %d test enquiries permanently deleted.', isset($_GET['del_pages']) ? absint($_GET['del_pages']) : 0, isset($_GET['del_enq']) ? absint($_GET['del_enq']) : 0)); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['imported'])) : ?>
            <div class="notice notice-info is-dismissible">
                <p>
                    <strong><?php esc_html_e('Site content import complete:', 'aamet'); ?></strong>
                    <?php
                    echo esc_html(sprintf(
                        'Notices: %d created (%d already imported) · Activities: %d created (%d already imported) · Albums: %d created (%d already imported).',
                        isset($_GET['imp_notices']) ? absint($_GET['imp_notices']) : 0,
                        isset($_GET['ex_notices']) ? absint($_GET['ex_notices']) : 0,
                        isset($_GET['imp_acts']) ? absint($_GET['imp_acts']) : 0,
                        isset($_GET['ex_acts']) ? absint($_GET['ex_acts']) : 0,
                        isset($_GET['imp_albums']) ? absint($_GET['imp_albums']) : 0,
                        isset($_GET['ex_albums']) ? absint($_GET['ex_albums']) : 0
                    ));
                    ?>
                </p>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['settings-updated'])) : ?>
            <div class="notice notice-success is-dismissible">
                <p>
                    <strong><?php esc_html_e('Settings saved.', 'aamet'); ?></strong>
                    <a href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener"><?php esc_html_e('View site →', 'aamet'); ?></a>
                </p>
            </div>
        <?php endif; ?>

        <h2 class="nav-tab-wrapper aamet-tabs" role="tablist">
            <?php foreach ($tabs as $key => $label) : ?>
                <a href="<?php echo esc_url(add_query_arg(['page' => 'aamet-content', 'tab' => $key], admin_url('admin.php'))); ?>"
                   class="nav-tab <?php echo $activeTab === $key ? 'nav-tab-active' : ''; ?>"
                   data-tab="<?php echo esc_attr($key); ?>"
                   role="tab"
                   aria-selected="<?php echo $activeTab === $key ? 'true' : 'false'; ?>">
                    <?php echo esc_html($label); ?>
                </a>
            <?php endforeach; ?>
        </h2>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="aamet_save_content">
            <input type="hidden" name="active_tab" id="aametActiveTab" value="<?php echo esc_attr($activeTab); ?>">
            <?php wp_nonce_field('aamet_save_content_action', 'aamet_content_nonce'); ?>

            <!-- 1. IDENTITY -->
            <div class="aamet-tab-panel <?php echo $activeTab === 'identity' ? 'is-active' : ''; ?>" data-panel="identity">
                <?php $id = $content['identity']; ?>
                <div class="aamet-field-group">
                    <span class="aamet-field-label">Masthead Prayers (Tamil)</span>
                    <div class="aamet-tri">
                        <div class="aamet-lang-col">
                            <label>Left Prayer</label>
                            <input type="text" name="aamet_content[identity][prayer_left]" value="<?php echo esc_attr($id['prayer_left']); ?>">
                        </div>
                        <div class="aamet-lang-col">
                            <label>Center Prayer</label>
                            <input type="text" name="aamet_content[identity][prayer_center]" value="<?php echo esc_attr($id['prayer_center']); ?>">
                        </div>
                        <div class="aamet-lang-col">
                            <label>Right Prayer</label>
                            <input type="text" name="aamet_content[identity][prayer_right]" value="<?php echo esc_attr($id['prayer_right']); ?>">
                        </div>
                    </div>
                </div>

                <div class="aamet-field-group">
                    <span class="aamet-field-label">Trust Name (Masthead)</span>
                    <div class="aamet-tri">
                        <div class="aamet-lang-col">
                            <label>EN</label>
                            <input type="text" name="aamet_content[identity][name_en]" value="<?php echo esc_attr($id['name_en']); ?>">
                        </div>
                        <div class="aamet-lang-col">
                            <label>தமிழ்</label>
                            <input type="text" name="aamet_content[identity][name_ta]" value="<?php echo esc_attr($id['name_ta']); ?>">
                        </div>
                        <div class="aamet-lang-col">
                            <label>हिन्दी</label>
                            <input type="text" name="aamet_content[identity][name_hi]" value="<?php echo esc_attr($id['name_hi']); ?>">
                        </div>
                    </div>
                </div>

                <div class="aamet-field-group">
                    <span class="aamet-field-label">Registration Captions</span>
                    <div class="aamet-row-grid">
                        <div class="aamet-lang-col">
                            <label>Tamil Registration Caption</label>
                            <input type="text" name="aamet_content[identity][reg_ta]" value="<?php echo esc_attr($id['reg_ta']); ?>">
                        </div>
                        <div class="aamet-lang-col">
                            <label>English Registration Caption</label>
                            <input type="text" name="aamet_content[identity][reg_en]" value="<?php echo esc_attr($id['reg_en']); ?>">
                        </div>
                    </div>
                </div>

                <div class="aamet-field-group">
                    <div class="aamet-field-head">
                        <span class="aamet-field-label">Footer "About the Trust"</span>
                        <?php aamet_admin_hide_field_cb('identity.foot_about', $hf); ?>
                    </div>
                    <?php aamet_admin_tri('aamet_content[identity][foot_about]', $id['foot_about'], 'textarea', 4); ?>
                </div>

                <div class="aamet-field-group">
                    <div class="aamet-row-grid">
                        <div>
                            <label class="aamet-field-label">Footer Address</label>
                            <textarea name="aamet_content[identity][address]" rows="3" style="width:100%"><?php echo esc_textarea($id['address']); ?></textarea>
                        </div>
                        <div>
                            <label class="aamet-field-label">Website Link &amp; Display Label</label>
                            <div style="margin-bottom:8px">
                                <input type="url" name="aamet_content[identity][website_url]" value="<?php echo esc_attr($id['website_url']); ?>" placeholder="https://aametngopy.org.in" style="width:100%">
                                <span class="aamet-field-hint">Full URL (https://...)</span>
                            </div>
                            <div>
                                <input type="text" name="aamet_content[identity][website_label]" value="<?php echo esc_attr($id['website_label']); ?>" placeholder="aametngopy.org.in" style="width:100%">
                                <span class="aamet-field-hint">Visible text in footer</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. CONTACT -->
            <div class="aamet-tab-panel <?php echo $activeTab === 'contact' ? 'is-active' : ''; ?>" data-panel="contact">
                <?php $ct = $content['contact']; ?>
                <div class="aamet-field-group">
                    <div class="aamet-row-grid">
                        <div>
                            <label class="aamet-field-label">Phone 1</label>
                            <input type="text" name="aamet_content[contact][phone1]" value="<?php echo esc_attr($ct['phone1']); ?>">
                        </div>
                        <div>
                            <label class="aamet-field-label">Phone 2</label>
                            <input type="text" name="aamet_content[contact][phone2]" value="<?php echo esc_attr($ct['phone2']); ?>">
                        </div>
                    </div>
                    <div class="aamet-row-grid">
                        <div>
                            <label class="aamet-field-label">WhatsApp Number</label>
                            <input type="text" name="aamet_content[contact][whatsapp]" value="<?php echo esc_attr($ct['whatsapp']); ?>">
                        </div>
                        <div>
                            <label class="aamet-field-label">Google Maps Query</label>
                            <input type="text" name="aamet_content[contact][maps_query]" value="<?php echo esc_attr($ct['maps_query']); ?>">
                        </div>
                    </div>
                    <div class="aamet-row-grid">
                        <div>
                            <label class="aamet-field-label">Email 1</label>
                            <input type="email" name="aamet_content[contact][email1]" value="<?php echo esc_attr($ct['email1']); ?>">
                        </div>
                        <div>
                            <label class="aamet-field-label">Email 2</label>
                            <input type="email" name="aamet_content[contact][email2]" value="<?php echo esc_attr($ct['email2']); ?>">
                        </div>
                    </div>
                    <div>
                        <label class="aamet-field-label">Contact Page Address</label>
                        <textarea name="aamet_content[contact][address]" rows="3" style="width:100%"><?php echo esc_textarea($ct['address']); ?></textarea>
                    </div>
                </div>
                <div class="aamet-field-group" style="margin-top:16px;padding:14px;background:#f0f6fc;border:1px solid #c5d9ed;border-radius:6px">
                    <span class="aamet-field-label" style="display:block;margin-bottom:6px">Mail Identity Test Harness</span>
                    <p class="description" style="margin:0 0 8px">Sends a test email via <code>wp_mail()</code> using From: <strong><?php echo esc_html(function_exists('aamet_mail_trust_name') ? aamet_mail_trust_name() : 'Arutguru Acchuthadasar Musical & Educational Trust'); ?> &lt;receipts@aametngopy.org.in&gt;</strong> and Reply-To: <strong><?php echo esc_html(function_exists('aamet_mail_reply_to') ? aamet_mail_reply_to() : 'aamet2025@gmail.com'); ?></strong>. No receipt numbers or donation records are touched.</p>
                    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                        <input type="email" id="aametTestEmailTo" placeholder="recipient@example.com" value="<?php echo esc_attr($ct['email1']); ?>" style="min-width:260px">
                        <button type="button" class="button" id="aametSendTestMailBtn" data-url="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('aamet_send_test_mail')); ?>">Send test email</button>
                    </div>
                    <script>
                    (function(){
                      var btn = document.getElementById('aametSendTestMailBtn');
                      if (!btn) return;
                      btn.addEventListener('click', function(){
                        var to = (document.getElementById('aametTestEmailTo').value || '').trim();
                        if (!to) { alert('Enter a target email address.'); return; }
                        var f = document.createElement('form');
                        f.method = 'POST';
                        f.action = btn.getAttribute('data-url');
                        [['action','aamet_send_test_mail'],['_wpnonce',btn.getAttribute('data-nonce')],['aamet_test_email_to',to]].forEach(function(p){
                          var i = document.createElement('input'); i.type='hidden'; i.name=p[0]; i.value=p[1]; f.appendChild(i);
                        });
                        document.body.appendChild(f);
                        f.submit();
                      });
                    })();
                    </script>
                </div>
            </div>

            <!-- 3. SOCIAL -->
            <div class="aamet-tab-panel <?php echo $activeTab === 'social' ? 'is-active' : ''; ?>" data-panel="social">
                <?php foreach ($content['social'] as $i => $s) : ?>
                    <div class="aamet-card-row">
                        <h3><?php echo esc_html($s['label']); ?></h3>
                        <div class="aamet-row-grid" style="align-items:center;margin-bottom:0">
                            <div>
                                <label class="aamet-field-label">Profile / Channel URL</label>
                                <input type="url" name="aamet_content[social][<?php echo (int) $i; ?>][url]" value="<?php echo esc_attr($s['url']); ?>" placeholder="https://...">
                            </div>
                            <div style="padding-top:20px">
                                <label>
                                    <input type="checkbox" name="aamet_content[social][<?php echo (int) $i; ?>][live]" value="1" <?php checked(!empty($s['live'])); ?>>
                                    <strong>Live</strong> (checked opens the URL; unchecked marks as pending dot)
                                </label>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- 4. PRESIDENT -->
            <div class="aamet-tab-panel <?php echo $activeTab === 'president' ? 'is-active' : ''; ?>" data-panel="president">
                <?php $pr = $content['president']; ?>
                <div class="aamet-field-group">
                    <label class="aamet-field-label">President Name</label>
                    <input type="text" name="aamet_content[president][name]" value="<?php echo esc_attr($pr['name']); ?>" style="width:100%;max-width:460px">
                </div>
                <div class="aamet-field-group">
                    <div class="aamet-field-head">
                        <span class="aamet-field-label">Message from the President's Desk (separate paragraphs with a blank line)</span>
                        <?php aamet_admin_hide_field_cb('president.message', $hf); ?>
                    </div>
                    <?php aamet_admin_tri('aamet_content[president][message]', $pr['message'], 'textarea', 8); ?>
                </div>
                <div class="aamet-field-group">
                    <span class="aamet-field-label">President Portrait</span>
                    <?php
                    aamet_admin_media(
                        'aamet_content[president][photo]',
                        aamet_arr_get($saved, ['president', 'photo']),
                        $pr['photo'],
                        $defaults['president']['photo']
                    );
                    ?>
                </div>
            </div>

            <!-- 5. GURUS -->
            <div class="aamet-tab-panel <?php echo $activeTab === 'gurus' ? 'is-active' : ''; ?>" data-panel="gurus">
                <?php foreach ($content['gurus'] as $i => $g) : ?>
                    <div class="aamet-card-row">
                        <h3>Guru <?php echo (int) ($i + 1); ?> — <?php echo esc_html($g['name']); ?></h3>
                        <div class="aamet-field-group">
                            <label class="aamet-field-label">Name</label>
                            <input type="text" name="aamet_content[gurus][<?php echo (int) $i; ?>][name]" value="<?php echo esc_attr($g['name']); ?>" style="width:100%;max-width:460px">
                        </div>
                        <div class="aamet-field-group">
                            <div class="aamet-field-head">
                                <span class="aamet-field-label">Biography</span>
                                <?php aamet_admin_hide_field_cb('guru.' . (int) $i . '.bio', $hf); ?>
                            </div>
                            <?php aamet_admin_tri('aamet_content[gurus][' . $i . '][bio]', $g['bio'], 'textarea', 5); ?>
                        </div>
                        <div class="aamet-field-group">
                            <span class="aamet-field-label">Portrait Photo</span>
                            <?php
                            aamet_admin_media(
                                'aamet_content[gurus][' . $i . '][photo]',
                                aamet_arr_get($saved, ['gurus', $i, 'photo']),
                                $g['photo'],
                                $defaults['gurus'][$i]['photo']
                            );
                            ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- 6. AUTHORITIES -->
            <div class="aamet-tab-panel <?php echo $activeTab === 'authorities' ? 'is-active' : ''; ?>" data-panel="authorities">
                <?php foreach ($content['authorities'] as $i => $a) : ?>
                    <div class="aamet-card-row">
                        <h3>Authority <?php echo (int) ($i + 1); ?> — <?php echo esc_html($a['role']['en']); ?></h3>
                        <div class="aamet-field-group">
                            <label class="aamet-field-label">Name (leave blank to show [TBC])</label>
                            <input type="text" name="aamet_content[authorities][<?php echo (int) $i; ?>][name]" value="<?php echo esc_attr($a['name']); ?>" style="width:100%;max-width:460px">
                        </div>
                        <div class="aamet-field-group">
                            <span class="aamet-field-label">Role Label</span>
                            <?php aamet_admin_tri('aamet_content[authorities][' . $i . '][role]', $a['role'], 'text'); ?>
                        </div>
                        <div class="aamet-field-group">
                            <span class="aamet-field-label">Portrait Photo</span>
                            <?php
                            aamet_admin_media(
                                'aamet_content[authorities][' . $i . '][photo]',
                                aamet_arr_get($saved, ['authorities', $i, 'photo']),
                                $a['photo'],
                                $defaults['authorities'][$i]['photo']
                            );
                            ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- 7. COURSES -->
            <div class="aamet-tab-panel <?php echo $activeTab === 'courses' ? 'is-active' : ''; ?>" data-panel="courses">
                <?php foreach ($content['courses'] as $i => $c) : ?>
                    <div class="aamet-card-row">
                        <h3><?php echo esc_html($c['title']['en'] . ' · ' . $c['title']['ta'] . ' · ' . $c['title']['hi']); ?></h3>
                        <div class="aamet-field-group">
                            <div class="aamet-field-head">
                                <span class="aamet-field-label">Duration &amp; Eligibility (leave blank to keep [TBC])</span>
                                <?php aamet_admin_hide_field_cb('course.' . (int) $i . '.dur', $hf); ?>
                            </div>
                            <?php aamet_admin_tri('aamet_content[courses][' . $i . '][duration_eligibility]', $c['duration_eligibility'], 'text'); ?>
                        </div>
                        <div class="aamet-field-group">
                            <span class="aamet-field-label">Course Image</span>
                            <?php
                            aamet_admin_media(
                                'aamet_content[courses][' . $i . '][img]',
                                aamet_arr_get($saved, ['courses', $i, 'img']),
                                $c['img'],
                                $defaults['courses'][$i]['img']
                            );
                            ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- 8. FACULTY -->
            <div class="aamet-tab-panel <?php echo $activeTab === 'faculty' ? 'is-active' : ''; ?>" data-panel="faculty">
                <?php foreach ($content['faculty'] as $i => $f) : ?>
                    <div class="aamet-card-row">
                        <h3>Faculty Slot <?php echo (int) ($i + 1); ?> — <?php echo esc_html($f['subject']); ?></h3>
                        <div class="aamet-row-grid">
                            <div>
                                <label class="aamet-field-label">Faculty Name (blank = [TBC])</label>
                                <input type="text" name="aamet_content[faculty][<?php echo (int) $i; ?>][name]" value="<?php echo esc_attr($f['name']); ?>">
                            </div>
                            <div>
                                <label class="aamet-field-label">Subject</label>
                                <input type="text" name="aamet_content[faculty][<?php echo (int) $i; ?>][subject]" value="<?php echo esc_attr($f['subject']); ?>">
                            </div>
                        </div>
                        <div class="aamet-field-group">
                            <div class="aamet-field-head">
                                <label class="aamet-field-label">Qualification (blank = [TBC])</label>
                                <?php aamet_admin_hide_field_cb('faculty.' . (int) $i . '.qual', $hf); ?>
                            </div>
                            <input type="text" name="aamet_content[faculty][<?php echo (int) $i; ?>][qual]" value="<?php echo esc_attr($f['qual']); ?>" style="width:100%;max-width:460px">
                        </div>
                        <div class="aamet-field-group">
                            <span class="aamet-field-label">Portrait Photo</span>
                            <?php
                            aamet_admin_media(
                                'aamet_content[faculty][' . $i . '][photo]',
                                aamet_arr_get($saved, ['faculty', $i, 'photo']),
                                $f['photo'],
                                $defaults['faculty'][$i]['photo']
                            );
                            ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- 9. VISION -->
            <div class="aamet-tab-panel <?php echo $activeTab === 'vision' ? 'is-active' : ''; ?>" data-panel="vision">
                <?php foreach ($content['vision'] as $i => $v) : ?>
                    <div class="aamet-field-group">
                        <div class="aamet-field-head">
                            <span class="aamet-field-label">Vision Line <?php echo (int) ($i + 1); ?></span>
                            <?php aamet_admin_hide_field_cb('vision.' . (int) $i, $hf); ?>
                        </div>
                        <?php aamet_admin_tri('aamet_content[vision][' . $i . ']', $v, 'text'); ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- 10. DONATION -->
            <div class="aamet-tab-panel <?php echo $activeTab === 'donation' ? 'is-active' : ''; ?>" data-panel="donation">
                <?php $dn = $content['donation']; ?>
                <h2 style="margin-top:0">Impact Lines</h2>
                <?php
                $tiers = [
                    '500'    => '₹500 Impact Line',
                    '1000'   => '₹1,000 Impact Line',
                    '2500'   => '₹2,500 Impact Line',
                    '5000'   => '₹5,000 Impact Line',
                    '10000'  => '₹10,000 Impact Line',
                    'custom' => 'Custom Amount Impact Line',
                ];
                foreach ($tiers as $tKey => $tLabel) :
                ?>
                    <div class="aamet-field-group">
                        <div class="aamet-field-head">
                            <span class="aamet-field-label"><?php echo esc_html($tLabel); ?></span>
                            <?php aamet_admin_hide_field_cb('donation.impact.' . $tKey, $hf); ?>
                        </div>
                        <?php aamet_admin_tri('aamet_content[donation][impact][' . $tKey . ']', $dn['impact'][$tKey], 'text'); ?>
                    </div>
                <?php endforeach; ?>

                <h2>Bank &amp; UPI Details</h2>
                <?php $bk = $dn['bank']; ?>
                <div class="aamet-row-grid">
                    <div>
                        <label class="aamet-field-label">Account Name / Payee</label>
                        <input type="text" name="aamet_content[donation][bank][payee]" value="<?php echo esc_attr($bk['payee']); ?>">
                    </div>
                    <div>
                        <label class="aamet-field-label">Account Number</label>
                        <input type="text" name="aamet_content[donation][bank][number]" value="<?php echo esc_attr($bk['number']); ?>">
                    </div>
                    <div>
                        <label class="aamet-field-label">Bank Name</label>
                        <input type="text" name="aamet_content[donation][bank][name]" value="<?php echo esc_attr($bk['name']); ?>">
                    </div>
                    <div>
                        <label class="aamet-field-label">IFSC Code</label>
                        <input type="text" name="aamet_content[donation][bank][ifsc]" value="<?php echo esc_attr($bk['ifsc']); ?>">
                    </div>
                    <div>
                        <label class="aamet-field-label">Branch</label>
                        <input type="text" name="aamet_content[donation][bank][branch]" value="<?php echo esc_attr($bk['branch']); ?>">
                    </div>
                    <div>
                        <label class="aamet-field-label">Branch Address</label>
                        <input type="text" name="aamet_content[donation][bank][address]" value="<?php echo esc_attr($bk['address']); ?>">
                    </div>
                    <div>
                        <label class="aamet-field-label">MICR Code</label>
                        <input type="text" name="aamet_content[donation][bank][micr]" value="<?php echo esc_attr($bk['micr']); ?>">
                    </div>
                    <div>
                        <label class="aamet-field-label">SWIFT Code</label>
                        <input type="text" name="aamet_content[donation][bank][swift]" value="<?php echo esc_attr($bk['swift']); ?>">
                    </div>
                    <div>
                        <label class="aamet-field-label">Account Type (optional — e.g. Current / Savings)</label>
                        <input type="text" name="aamet_content[donation][bank][account_type]" value="<?php echo esc_attr($bk['account_type'] ?? ''); ?>">
                    </div>
                </div>
                <div class="aamet-field-group">
                    <label class="aamet-field-label">UPI ID (VPA — leave blank while awaiting verification)</label>
                    <input type="text" name="aamet_content[donation][vpa]" value="<?php echo esc_attr($dn['vpa']); ?>" style="width:100%;max-width:460px">
                </div>
                <div class="aamet-field-group">
                    <span class="aamet-field-label">UPI QR Code Image</span>
                    <?php
                    aamet_admin_media(
                        'aamet_content[donation][qr_image]',
                        aamet_arr_get($saved, ['donation', 'qr_image']),
                        $dn['qr_image'],
                        $defaults['donation']['qr_image']
                    );
                    ?>
                </div>
                <?php
                $has_qr_img = !empty(aamet_arr_get($saved, ['donation', 'qr_image'])) || !empty($dn['qr_image']);
                $saved_qr_mode = aamet_arr_get($saved, ['donation', 'qr_mode']);
                $qr_mode = ($saved_qr_mode === 'smart') ? 'smart' : 'static';
                ?>
                <div class="aamet-field-group">
                    <label class="aamet-field-label" for="aamet_dn_qr_mode">QR shown on UPI page</label>
                    <select id="aamet_dn_qr_mode" name="aamet_content[donation][qr_mode]" style="max-width:380px">
                        <option value="smart" <?php selected($qr_mode, 'smart'); ?>>Smart — amount embedded (recommended)</option>
                        <option value="static" <?php selected($qr_mode, 'static'); ?>>Static image (donor types amount)</option>
                    </select>
                    <p class="description" style="margin:6px 0 0;max-width:640px">Smart reads the payee from your uploaded QR (or saved UPI ID) and embeds the donor's selected amount automatically. Static displays your bank's QR image as-is; the donor types the amount in their app.</p>
                    <?php if ($qr_mode === 'static' && !$has_qr_img) : ?>
                        <div class="notice notice-warning inline" style="margin:10px 0 0"><p>No QR image saved — upload one or switch to Smart mode.</p></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 11. HERO -->
            <div class="aamet-tab-panel <?php echo $activeTab === 'hero' ? 'is-active' : ''; ?>" data-panel="hero">
                <?php foreach ($content['hero'] as $i => $h) : ?>
                    <div class="aamet-card-row">
                        <h3>Slide <?php echo (int) ($i + 1); ?></h3>
                        <div class="aamet-field-group">
                            <span class="aamet-field-label">Chip Label</span>
                            <?php aamet_admin_tri('aamet_content[hero][' . $i . '][tag]', $h['tag'], 'text'); ?>
                        </div>
                        <div class="aamet-field-group">
                            <span class="aamet-field-label">Optional Slide Image (1920×720 recommended; leave blank to keep the built-in artwork)</span>
                            <?php
                            aamet_admin_media(
                                'aamet_content[hero][' . $i . '][image]',
                                aamet_arr_get($saved, ['hero', $i, 'image']),
                                $h['image'],
                                $defaults['hero'][$i]['image']
                            );
                            ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- 12. PAGE CONTROLS -->
            <div class="aamet-tab-panel <?php echo $activeTab === 'page_controls' ? 'is-active' : ''; ?>" data-panel="page_controls">
                <p class="description" style="margin-top:0;margin-bottom:14px">
                    <?php esc_html_e('Adjust text sizes (80%–130%) or hide individual sections per page. Header, navigation, footer, donate band, and the Donate payment gift card are always protected. Changes take effect after clicking Save Changes.', 'aamet'); ?>
                </p>
                <?php
                $ts_cfg = isset($content['type_sizes']) && is_array($content['type_sizes']) ? $content['type_sizes'] : [];
                $ts_defs = [
                    'mast_ta' => ['label' => __('Masthead Tamil name', 'aamet-blocks'), 'val' => (int) ($ts_cfg['mast_ta'] ?? 100)],
                    'mast_en' => ['label' => __('Masthead English name', 'aamet-blocks'), 'val' => (int) ($ts_cfg['mast_en'] ?? 100)],
                    'mast_hi' => ['label' => __('Masthead Hindi line', 'aamet-blocks'), 'val' => (int) ($ts_cfg['mast_hi'] ?? 100)],
                    'reg'     => ['label' => __('Reg. No. caption', 'aamet-blocks'), 'val' => (int) ($ts_cfg['reg'] ?? 100)],
                ];
                $ts_mod = false;
                foreach ($ts_defs as $td) {
                    if ($td['val'] !== 100) {
                        $ts_mod = true;
                        break;
                    }
                }
                ?>
                <details class="aamet-pc-card" data-page="type_sizes">
                    <summary class="aamet-pc-summary">
                        <strong><?php esc_html_e('Type sizes (Global Masthead & Captions)', 'aamet-blocks'); ?></strong>
                        <code class="aamet-pc-route"><?php esc_html_e('Site-wide', 'aamet-blocks'); ?></code>
                        <?php if ($ts_mod) : ?>
                            <span class="aamet-pc-badge"><?php esc_html_e('Modified', 'aamet'); ?></span>
                        <?php endif; ?>
                    </summary>
                    <div class="aamet-pc-body">
                        <div class="aamet-pc-actions">
                            <button type="button" class="button button-small aamet-pc-reset"><?php esc_html_e('Reset type sizes', 'aamet-blocks'); ?></button>
                        </div>
                        <div class="aamet-pc-sliders">
                            <?php foreach ($ts_defs as $tk => $td) : ?>
                                <div class="aamet-pc-slider-row">
                                    <label for="aamet-ts-<?php echo esc_attr($tk); ?>"><?php echo esc_html($td['label']); ?></label>
                                    <input type="range" class="aamet-pc-range"
                                           id="aamet-ts-<?php echo esc_attr($tk); ?>"
                                           name="aamet_content[type_sizes][<?php echo esc_attr($tk); ?>]"
                                           min="80" max="130" step="5"
                                           value="<?php echo (int) $td['val']; ?>">
                                    <output class="aamet-pc-out"><?php echo (int) $td['val']; ?>%</output>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </details>
                <?php
                $tstyle_defs = function_exists('aamet_title_styles_defaults') ? aamet_title_styles_defaults() : ['home' => [], 'inner' => [], 'site' => []];
                $tstyle_cur  = isset($content['title_styles']) && is_array($content['title_styles']) ? $content['title_styles'] : $tstyle_defs;
                $tstyle_weights = [400, 500, 600, 700, 800, 900];
                $tstyle_labels = [
                    'home' => [
                        'title' => __('Group 1: Home hero title', 'aamet-blocks'),
                        'rows'  => [
                            'ta'    => __('Tamil title', 'aamet-blocks'),
                            'en'    => __('English title', 'aamet-blocks'),
                            'hi'    => __('Hindi title', 'aamet-blocks'),
                            'reg_l' => __('Reg label', 'aamet-blocks'),
                            'reg_n' => __('Reg number', 'aamet-blocks'),
                        ],
                    ],
                    'inner' => [
                        'title' => __('Group 2: Inner page masthead', 'aamet-blocks'),
                        'rows'  => [
                            'mottos' => __('Mottos (3 lines)', 'aamet-blocks'),
                            'ta'     => __('Tamil name', 'aamet-blocks'),
                            'en'     => __('English name', 'aamet-blocks'),
                            'hi'     => __('Hindi line', 'aamet-blocks'),
                            'reg_l'  => __('Reg label', 'aamet-blocks'),
                            'reg_n'  => __('Reg number', 'aamet-blocks'),
                        ],
                    ],
                    'site' => [
                        'title' => __('Group 3: Site-wide text', 'aamet-blocks'),
                        'rows'  => [
                            'body'     => __('Body text', 'aamet-blocks'),
                            'headings' => __('Section headings', 'aamet-blocks'),
                        ],
                    ],
                ];
                $tstyle_mod = false;
                foreach (['home', 'inner', 'site'] as $grp) {
                    foreach ($tstyle_defs[$grp] as $ek => $def) {
                        $cv = $tstyle_cur[$grp][$ek] ?? $def;
                        if (isset($def['c']) && strtoupper((string) ($cv['c'] ?? $def['c'])) !== strtoupper($def['c'])) {
                            $tstyle_mod = true;
                            break 2;
                        }
                        if (isset($def['sh']) && (int) ($cv['sh'] ?? $def['sh']) !== (int) $def['sh']) {
                            $tstyle_mod = true;
                            break 2;
                        }
                        if (isset($def['w']) && (int) ($cv['w'] ?? $def['w']) !== (int) $def['w']) {
                            $tstyle_mod = true;
                            break 2;
                        }
                        if (isset($def['f']) && (string) ($cv['f'] ?? $def['f']) !== (string) $def['f']) {
                            $tstyle_mod = true;
                            break 2;
                        }
                    }
                }
                ?>
                <details class="aamet-pc-card" data-page="title_styles">
                    <summary class="aamet-pc-summary">
                        <strong><?php esc_html_e('Title Colors, Shadows, Fonts & Weight', 'aamet-blocks'); ?></strong>
                        <code class="aamet-pc-route"><?php esc_html_e('Hero, Masthead & Site Text', 'aamet-blocks'); ?></code>
                        <?php if ($tstyle_mod) : ?>
                            <span class="aamet-pc-badge"><?php esc_html_e('Modified', 'aamet'); ?></span>
                        <?php endif; ?>
                    </summary>
                    <div class="aamet-pc-body">
                        <div class="aamet-pc-actions">
                            <a class="button button-small" href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener"><?php esc_html_e('View site →', 'aamet'); ?></a>
                            <button type="button" class="button button-small aamet-pc-reset"><?php esc_html_e('Reset all', 'aamet-blocks'); ?></button>
                        </div>
                        <?php foreach (['home', 'inner', 'site'] as $grp) : $gmeta = $tstyle_labels[$grp]; ?>
                            <div class="aamet-ts-group" data-group="<?php echo esc_attr($grp); ?>" style="margin-top:12px;padding-top:10px;border-top:1px solid #d0d7e2">
                                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                                    <strong><?php echo esc_html($gmeta['title']); ?></strong>
                                    <button type="button" class="button button-small aamet-pc-group-reset"><?php esc_html_e('Reset group', 'aamet-blocks'); ?></button>
                                </div>
                                <div class="aamet-pc-sliders">
                                    <?php foreach ($gmeta['rows'] as $ek => $elbl) :
                                        $def   = $tstyle_defs[$grp][$ek];
                                        $cur   = $tstyle_cur[$grp][$ek] ?? $def;
                                        $w_val = (int) ($cur['w'] ?? $def['w']);
                                        $f_val = (string) ($cur['f'] ?? $def['f']);
                                        $fonts = function_exists('aamet_title_style_allowed_fonts') ? aamet_title_style_allowed_fonts($grp, $ek) : [$def['f']];
                                    ?>
                                        <div class="aamet-pc-slider-row" style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:6px 0;border-bottom:1px dashed #e5e7eb">
                                            <span style="min-width:130px;font-weight:600"><?php echo esc_html($elbl); ?></span>
                                            <?php if (isset($def['c'])) :
                                                $c_val = (string) ($cur['c'] ?? $def['c']);
                                            ?>
                                                <label style="display:inline-flex;align-items:center;gap:4px">
                                                    <span><?php esc_html_e('Color', 'aamet-blocks'); ?></span>
                                                    <input type="color" class="aamet-pc-color"
                                                           name="aamet_content[title_styles][<?php echo esc_attr($grp); ?>][<?php echo esc_attr($ek); ?>][c]"
                                                           value="<?php echo esc_attr($c_val); ?>"
                                                           data-default="<?php echo esc_attr($def['c']); ?>"
                                                           aria-label="<?php echo esc_attr($elbl . ' Color'); ?>">
                                                </label>
                                            <?php endif; ?>
                                            <?php if (isset($def['sh'])) :
                                                $sh_val = (int) ($cur['sh'] ?? $def['sh']);
                                            ?>
                                                <label style="display:inline-flex;align-items:center;gap:6px;min-width:190px">
                                                    <span><?php esc_html_e('Shadow', 'aamet-blocks'); ?></span>
                                                    <input type="range" class="aamet-pc-range"
                                                           id="aamet-tstyle-<?php echo esc_attr($grp . '-' . $ek); ?>"
                                                           name="aamet_content[title_styles][<?php echo esc_attr($grp); ?>][<?php echo esc_attr($ek); ?>][sh]"
                                                           min="0" max="100" step="5"
                                                           value="<?php echo (int) $sh_val; ?>"
                                                           data-default="<?php echo (int) $def['sh']; ?>"
                                                           data-unit="%"
                                                           style="width:100px"
                                                           aria-label="<?php echo esc_attr($elbl . ' Shadow'); ?>">
                                                    <output class="aamet-pc-out" style="min-width:36px"><?php echo (int) $sh_val; ?>%</output>
                                                </label>
                                            <?php endif; ?>
                                            <label style="display:inline-flex;align-items:center;gap:4px">
                                                <span><?php esc_html_e('Bold', 'aamet-blocks'); ?></span>
                                                <select class="aamet-pc-weight"
                                                        name="aamet_content[title_styles][<?php echo esc_attr($grp); ?>][<?php echo esc_attr($ek); ?>][w]"
                                                        data-default="<?php echo (int) $def['w']; ?>"
                                                        aria-label="<?php echo esc_attr($elbl . ' Bold'); ?>">
                                                    <?php foreach ($tstyle_weights as $wv) : ?>
                                                        <option value="<?php echo (int) $wv; ?>" <?php selected($w_val, $wv); ?>><?php echo (int) $wv; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </label>
                                            <label style="display:inline-flex;align-items:center;gap:4px">
                                                <span><?php esc_html_e('Font', 'aamet-blocks'); ?></span>
                                                <select class="aamet-pc-font"
                                                        name="aamet_content[title_styles][<?php echo esc_attr($grp); ?>][<?php echo esc_attr($ek); ?>][f]"
                                                        data-default="<?php echo esc_attr($def['f']); ?>"
                                                        aria-label="<?php echo esc_attr($elbl . ' Font'); ?>">
                                                    <?php foreach ($fonts as $fn) : ?>
                                                        <option value="<?php echo esc_attr($fn); ?>" <?php selected($f_val, $fn); ?>><?php echo esc_html($fn); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </details>
                <?php
                $pc_schema = aamet_page_controls_schema();
                foreach ($pc_schema as $pid => $meta) :
                    $cfg      = isset($pc[$pid]) && is_array($pc[$pid]) ? $pc[$pid] : [];
                    $h_val    = isset($cfg['h']) ? (int) $cfg['h'] : 100;
                    $b_val    = isset($cfg['b']) ? (int) $cfg['b'] : 100;
                    $s_val    = isset($cfg['s']) ? (int) $cfg['s'] : 100;
                    $hide_map = isset($cfg['hide']) && is_array($cfg['hide']) ? $cfg['hide'] : [];
                    $has_tabs = !empty($meta['tabs']);
                    $modified = ($h_val !== 100 || $b_val !== 100 || $s_val !== 100 || !empty($hide_map));
                    $view_url = rtrim(home_url('/'), '/') . '/' . $meta['route'];
                ?>
                    <details class="aamet-pc-card" data-page="<?php echo esc_attr($pid); ?>" data-has-tabs="<?php echo $has_tabs ? '1' : '0'; ?>">
                        <summary class="aamet-pc-summary">
                            <strong><?php echo esc_html($meta['label']); ?></strong>
                            <code class="aamet-pc-route"><?php echo esc_html($meta['route']); ?></code>
                            <?php if ($modified) : ?>
                                <span class="aamet-pc-badge">Modified</span>
                            <?php endif; ?>
                        </summary>
                        <div class="aamet-pc-body">
                            <div class="aamet-pc-actions">
                                <button type="button" class="button button-small aamet-pc-reset"><?php esc_html_e('Reset page', 'aamet'); ?></button>
                                <a class="button button-small" href="<?php echo esc_url($view_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('View page →', 'aamet'); ?></a>
                            </div>

                            <?php if ($pid === 'donate') : ?>
                                <p class="aamet-pc-protected">
                                    <strong><?php esc_html_e('Protected:', 'aamet'); ?></strong>
                                    <?php esc_html_e('The donation gift card (.dn-card) and its payment flow cannot be hidden or scaled.', 'aamet'); ?>
                                </p>
                            <?php endif; ?>

                            <div class="aamet-pc-sliders">
                                <?php
                                $sliders = [
                                    'h' => ['label' => 'Headings', 'val' => $h_val],
                                    'b' => ['label' => 'Body text', 'val' => $b_val],
                                    's' => ['label' => 'Small text', 'val' => $s_val],
                                ];
                                foreach ($sliders as $sk => $sl) :
                                    $sid = 'aamet-pc-' . $pid . '-' . $sk;
                                ?>
                                    <div class="aamet-pc-slider-row">
                                        <label for="<?php echo esc_attr($sid); ?>"><?php echo esc_html($sl['label']); ?></label>
                                        <input type="range"
                                               id="<?php echo esc_attr($sid); ?>"
                                               class="aamet-pc-range"
                                               name="aamet_content[page_controls][<?php echo esc_attr($pid); ?>][<?php echo esc_attr($sk); ?>]"
                                               min="80" max="130" step="5"
                                               value="<?php echo (int) $sl['val']; ?>">
                                        <output class="aamet-pc-out"><?php echo (int) $sl['val']; ?>%</output>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="aamet-pc-hide-wrap">
                                <span class="aamet-field-label"><?php esc_html_e('Hide Blocks', 'aamet'); ?></span>
                                <?php if ($has_tabs) : ?>
                                    <span class="aamet-pc-tab-note"><?php esc_html_e('(At least one tab must remain visible)', 'aamet'); ?></span>
                                <?php endif; ?>
                                <div class="aamet-pc-checks">
                                    <?php foreach ($meta['blocks'] as $bkey => $blabel) :
                                        $is_tab = in_array($bkey, $meta['tabs'], true);
                                        $is_chk = !empty($hide_map[$bkey]);
                                    ?>
                                        <label class="aamet-pc-check">
                                            <input type="checkbox"
                                                   class="aamet-pc-hide-cb<?php echo $is_tab ? ' aamet-pc-tab-cb' : ''; ?>"
                                                   name="aamet_content[page_controls][<?php echo esc_attr($pid); ?>][hide][<?php echo esc_attr($bkey); ?>]"
                                                   value="1"
                                                   <?php checked($is_chk, true); ?>>
                                            <span><?php echo esc_html($blabel); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>

            <div class="aamet-submit-bar">
                <button type="submit" class="button button-primary button-large"><?php esc_html_e('Save Changes', 'aamet'); ?></button>
                <a class="button button-secondary" href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener"><?php esc_html_e('View site ↗', 'aamet'); ?></a>
            </div>
        </form>
    </div>
    <?php
}
