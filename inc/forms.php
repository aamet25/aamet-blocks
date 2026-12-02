<?php
/**
 * Real Form Submissions: private CPTs (aamet_enquiry, aamet_feedback),
 * Enquiries admin menu, unread/read tracking, admin-post endpoints,
 * honeypot + signed time-trap, and wp_mail notifications.
 *
 * @package AAMET
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register private CPTs for Enquiries and Feedback (admin-only UI).
 */
function aamet_register_form_cpts() {
    register_post_type('aamet_enquiry', [
        'labels' => [
            'name'          => __('Admission Enquiries', 'aamet'),
            'singular_name' => __('Admission Enquiry', 'aamet'),
            'edit_item'     => __('View Enquiry', 'aamet'),
            'view_item'     => __('View Enquiry', 'aamet'),
            'not_found'     => __('No enquiries yet.', 'aamet'),
        ],
        'public'              => false,
        'publicly_queryable'  => false,
        'exclude_from_search' => true,
        'has_archive'         => false,
        'show_ui'             => true,
        'show_in_menu'        => false,
        'supports'            => ['title'],
        'capabilities'        => [
            'edit_post'          => 'manage_options',
            'read_post'          => 'manage_options',
            'delete_post'        => 'manage_options',
            'edit_posts'         => 'manage_options',
            'edit_others_posts'  => 'manage_options',
            'publish_posts'      => 'manage_options',
            'read_private_posts' => 'manage_options',
            'create_posts'       => 'do_not_allow',
        ],
        'map_meta_cap'        => false,
    ]);

    register_post_type('aamet_feedback', [
        'labels' => [
            'name'          => __('Feedback Submissions', 'aamet'),
            'singular_name' => __('Feedback', 'aamet'),
            'edit_item'     => __('View Feedback', 'aamet'),
            'view_item'     => __('View Feedback', 'aamet'),
            'not_found'     => __('No feedback submissions yet.', 'aamet'),
        ],
        'public'              => false,
        'publicly_queryable'  => false,
        'exclude_from_search' => true,
        'has_archive'         => false,
        'show_ui'             => true,
        'show_in_menu'        => false,
        'supports'            => ['title'],
        'capabilities'        => [
            'edit_post'          => 'manage_options',
            'read_post'          => 'manage_options',
            'delete_post'        => 'manage_options',
            'edit_posts'         => 'manage_options',
            'edit_others_posts'  => 'manage_options',
            'publish_posts'      => 'manage_options',
            'read_private_posts' => 'manage_options',
            'create_posts'       => 'do_not_allow',
        ],
        'map_meta_cap'        => false,
    ]);
}
add_action('init', 'aamet_register_form_cpts');

/**
 * Count unread submissions for admin menu badge.
 */
function aamet_count_unread_submissions($post_type = null) {
    $types = $post_type ? [$post_type] : ['aamet_enquiry', 'aamet_feedback'];
    $ids   = get_posts([
        'post_type'      => $types,
        'post_status'    => 'private',
        'posts_per_page' => -1,
        'meta_key'       => '_aamet_read',
        'meta_value'     => '0',
        'fields'         => 'ids',
    ]);
    return count($ids);
}

/**
 * Register top-level "Enquiries" menu with two submenus.
 */
function aamet_register_enquiries_menu() {
    $unread = aamet_count_unread_submissions();
    $badge  = $unread > 0 ? ' <span class="awaiting-mod">' . (int) $unread . '</span>' : '';

    add_menu_page(
        __('Enquiries', 'aamet'),
        __('Enquiries', 'aamet') . $badge,
        'manage_options',
        'edit.php?post_type=aamet_enquiry',
        '',
        'dashicons-email-alt',
        29
    );

    add_submenu_page(
        'edit.php?post_type=aamet_enquiry',
        __('Admission Enquiries', 'aamet'),
        __('Admission Enquiries', 'aamet'),
        'manage_options',
        'edit.php?post_type=aamet_enquiry'
    );

    add_submenu_page(
        'edit.php?post_type=aamet_enquiry',
        __('Feedback', 'aamet'),
        __('Feedback', 'aamet'),
        'manage_options',
        'edit.php?post_type=aamet_feedback'
    );
}
add_action('admin_menu', 'aamet_register_enquiries_menu');

/**
 * Admin columns: Name, Course / Subject, Contact, Date, Read/Unread.
 */
function aamet_submission_columns($cols) {
    return [
        'cb'            => isset($cols['cb']) ? $cols['cb'] : '',
        'title'         => __('Name', 'aamet'),
        'aamet_subject' => __('Course / Subject', 'aamet'),
        'aamet_contact' => __('Phone / Email', 'aamet'),
        'date'          => __('Date', 'aamet'),
        'aamet_status'  => __('Status', 'aamet'),
    ];
}
add_filter('manage_aamet_enquiry_posts_columns', 'aamet_submission_columns');
add_filter('manage_aamet_feedback_posts_columns', 'aamet_submission_columns');

function aamet_submission_column_value($col, $post_id) {
    $ptype = get_post_type($post_id);
    if ($col === 'aamet_subject') {
        if ($ptype === 'aamet_enquiry') {
            $c = get_post_meta($post_id, '_aamet_sub_course', true);
            echo esc_html($c ?: 'Not sure / General');
        } else {
            echo esc_html(get_post_meta($post_id, '_aamet_sub_fbtype', true) ?: 'Feedback');
        }
    } elseif ($col === 'aamet_contact') {
        echo esc_html(get_post_meta($post_id, '_aamet_sub_contact', true));
    } elseif ($col === 'aamet_status') {
        $read = get_post_meta($post_id, '_aamet_read', true) === '1';
        if ($read) {
            echo '<span style="color:#50575e">Read</span>';
        } else {
            echo '<span style="display:inline-block;padding:2px 7px;border-radius:3px;background:#dbeafe;color:#1e40af;font-weight:700;font-size:11px">Unread</span>';
        }
    }
}
add_action('manage_aamet_enquiry_posts_custom_column', 'aamet_submission_column_value', 10, 2);
add_action('manage_aamet_feedback_posts_custom_column', 'aamet_submission_column_value', 10, 2);

/**
 * Render submission detail meta box and mark submission Read upon viewing.
 */
function aamet_add_submission_metabox() {
    add_meta_box('aamet_submission_detail', __('Submission Details', 'aamet'), 'aamet_render_submission_metabox', ['aamet_enquiry', 'aamet_feedback'], 'normal', 'high');
}
add_action('add_meta_boxes', 'aamet_add_submission_metabox');

function aamet_mark_submission_read_on_view() {
    if (!is_admin() || !current_user_can('manage_options')) {
        return;
    }
    $post_id = isset($_GET['post']) ? absint($_GET['post']) : 0;
    if ($post_id > 0 && in_array(get_post_type($post_id), ['aamet_enquiry', 'aamet_feedback'], true)) {
        update_post_meta($post_id, '_aamet_read', '1');
    }
}
add_action('load-post.php', 'aamet_mark_submission_read_on_view');

function aamet_render_submission_metabox($post) {
    $ptype   = get_post_type($post->ID);
    $name    = get_post_meta($post->ID, '_aamet_sub_name', true) ?: $post->post_title;
    $contact = get_post_meta($post->ID, '_aamet_sub_contact', true);
    $subject = $ptype === 'aamet_enquiry'
        ? (get_post_meta($post->ID, '_aamet_sub_course', true) ?: 'Not sure yet')
        : (get_post_meta($post->ID, '_aamet_sub_fbtype', true) ?: 'Suggestions');
    $msg  = get_post_meta($post->ID, '_aamet_sub_message', true);
    $lang = get_post_meta($post->ID, '_aamet_sub_lang', true) ?: 'en';
    $at   = get_post_meta($post->ID, '_aamet_sub_at', true) ?: $post->post_date;
    $read = get_post_meta($post->ID, '_aamet_read', true) === '1';

    $extra_fields = [
        'Father'       => get_post_meta($post->ID, '_aamet_sub_father', true),
        'Mother'       => get_post_meta($post->ID, '_aamet_sub_mother', true),
        'Guardian'     => get_post_meta($post->ID, '_aamet_sub_guardian', true),
        'Gender'       => get_post_meta($post->ID, '_aamet_sub_gender', true),
        'Date of Birth'=> get_post_meta($post->ID, '_aamet_sub_dob', true),
        'Address'      => get_post_meta($post->ID, '_aamet_sub_address', true),
        'State / UT'   => get_post_meta($post->ID, '_aamet_sub_state', true),
        'City / Town'  => get_post_meta($post->ID, '_aamet_sub_city', true),
        'Constituency' => get_post_meta($post->ID, '_aamet_sub_constituency', true),
        'Email'        => get_post_meta($post->ID, '_aamet_sub_email', true),
        'Phone'        => get_post_meta($post->ID, '_aamet_sub_phone', true),
    ];
    ?>
    <table class="form-table" role="presentation">
        <tr><th>Name</th><td><strong><?php echo esc_html($name); ?></strong></td></tr>
        <tr><th>Phone / Email</th><td><?php echo esc_html($contact); ?></td></tr>
        <tr><th><?php echo $ptype === 'aamet_enquiry' ? 'Course / Topic' : 'Feedback Type'; ?></th><td><?php echo esc_html($subject); ?></td></tr>
        <?php foreach ($extra_fields as $lbl => $val) : if ($val !== '') : ?>
            <tr><th><?php echo esc_html($lbl); ?></th><td><?php echo esc_html($val); ?></td></tr>
        <?php endif; endforeach; ?>
        <tr><th>Language</th><td><code><?php echo esc_html(strtoupper($lang)); ?></code></td></tr>
        <tr><th>Submitted At</th><td><?php echo esc_html($at); ?></td></tr>
        <tr><th>Status</th><td><?php echo $read ? 'Read (marked read when opened)' : 'Unread'; ?></td></tr>
        <tr><th>Message</th><td><div style="white-space:pre-line;background:#f6f7f7;padding:12px;border:1px solid #dcdcde;border-radius:4px"><?php echo esc_html($msg ?: '(no message entered)'); ?></div></td></tr>
    </table>
    <?php
}

/**
 * Shared processor for admission enquiry / contact and feedback submissions.
 */
function aamet_process_form_submission($mode) {
    $nonce_action = $mode === 'feedback' ? 'aamet_feedback_nonce' : 'aamet_enquiry_nonce';
    $nonce_val    = isset($_POST['aamet_nonce']) ? sanitize_text_field(wp_unslash($_POST['aamet_nonce'])) : '';

    if (!wp_verify_nonce($nonce_val, $nonce_action)) {
        wp_send_json_error(['message' => 'Invalid security token. Please reload the page and try again.'], 403);
    }

    // Honeypot check (hidden input must remain empty)
    $hp = isset($_POST['aamet_hp']) ? trim((string) wp_unslash($_POST['aamet_hp'])) : '';
    if ($hp !== '') {
        wp_send_json_error(['message' => 'Submission blocked.'], 400);
    }

    // Time-trap check (valid signed server timestamp rendered >= 2s ago)
    $ts  = isset($_POST['aamet_ts']) ? absint($_POST['aamet_ts']) : 0;
    $sig = isset($_POST['aamet_sig']) ? sanitize_text_field(wp_unslash($_POST['aamet_sig'])) : '';
    $expected_sig = $ts > 0 ? wp_hash('aamet_form_' . $ts) : '';
    if ($ts <= 0 || !$sig || !hash_equals($expected_sig, $sig) || (time() - $ts) < 2) {
        wp_send_json_error(['message' => 'Please wait a moment before submitting.'], 400);
    }

    $name         = isset($_POST['name']) ? trim(sanitize_text_field(wp_unslash($_POST['name']))) : '';
    $phone        = isset($_POST['phone']) ? trim(sanitize_text_field(wp_unslash($_POST['phone']))) : '';
    $email        = isset($_POST['email']) ? trim(sanitize_email(wp_unslash($_POST['email']))) : '';
    $contact      = isset($_POST['contact']) ? trim(sanitize_text_field(wp_unslash($_POST['contact']))) : '';
    $message      = isset($_POST['message']) ? trim(sanitize_textarea_field(wp_unslash($_POST['message']))) : '';
    $course       = isset($_POST['course']) ? trim(sanitize_text_field(wp_unslash($_POST['course']))) : '';
    $fbtype       = isset($_POST['fbtype']) ? trim(sanitize_text_field(wp_unslash($_POST['fbtype']))) : 'Suggestions';
    $father       = isset($_POST['father']) ? trim(sanitize_text_field(wp_unslash($_POST['father']))) : '';
    $mother       = isset($_POST['mother']) ? trim(sanitize_text_field(wp_unslash($_POST['mother']))) : '';
    $guardian     = isset($_POST['guardian']) ? trim(sanitize_text_field(wp_unslash($_POST['guardian']))) : '';
    $gender       = isset($_POST['gender']) ? trim(sanitize_text_field(wp_unslash($_POST['gender']))) : '';
    $dob          = isset($_POST['dob']) ? trim(sanitize_text_field(wp_unslash($_POST['dob']))) : '';
    $address      = isset($_POST['address']) ? trim(sanitize_textarea_field(wp_unslash($_POST['address']))) : '';
    $state        = isset($_POST['state']) ? trim(sanitize_text_field(wp_unslash($_POST['state']))) : '';
    $city         = isset($_POST['city']) ? trim(sanitize_text_field(wp_unslash($_POST['city']))) : '';
    $constituency = isset($_POST['constituency']) ? trim(sanitize_text_field(wp_unslash($_POST['constituency']))) : '';
    $kind         = isset($_POST['kind']) ? sanitize_key(wp_unslash($_POST['kind'])) : $mode;
    $lang         = isset($_POST['lang']) ? sanitize_key(wp_unslash($_POST['lang'])) : 'en';

    if ($kind === 'enq' && $contact === '') {
        $contact = $phone !== '' && $email !== '' ? ($phone . ' · ' . $email) : ($phone ?: $email);
    }

    if ($name === '' || $contact === '') {
        wp_send_json_error(['message' => 'Name and contact details are required.'], 400);
    }
    if ($kind === 'enq') {
        if ($gender === '' || $dob === '' || $state === '' || $city === '' || $phone === '') {
            wp_send_json_error(['message' => 'Please complete all required applicant, address, and phone fields.'], 400);
        }
        $d = preg_replace('/\D+/', '', $phone);
        if (strlen($d) === 11 && strpos($d, '0') === 0) {
            $d = substr($d, 1);
        } elseif (strlen($d) === 12 && strpos($d, '91') === 0) {
            $d = substr($d, 2);
        }
        if (!preg_match('/^[6-9]\d{9}$/', $d)) {
            wp_send_json_error(['message' => 'Enter a valid 10-digit Indian mobile number (6–9).'], 400);
        }
        $today_iso = wp_date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob) || $dob > $today_iso || $dob < '1900-01-01') {
            wp_send_json_error(['message' => 'Enter a valid date of birth (not in the future).'], 400);
        }
        if (isset($_POST['email']) && trim((string) wp_unslash($_POST['email'])) !== '' && !is_email($email)) {
            wp_send_json_error(['message' => 'Enter a valid email address.'], 400);
        }
    } else {
        if (!preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $contact) && !preg_match('/^[+\d][\d\s-]{7,}$/', $contact)) {
            wp_send_json_error(['message' => 'Please enter a valid phone number or email.'], 400);
        }
        if ($message === '') {
            wp_send_json_error(['message' => 'Please enter your message.'], 400);
        }
    }

    $is_feedback = ($mode === 'feedback');
    $post_type   = $is_feedback ? 'aamet_feedback' : 'aamet_enquiry';
    $subject_val = $is_feedback ? ($fbtype ?: 'Suggestions') : ($course ?: ($kind === 'ct' ? 'Contact Enquiry' : 'Not sure yet'));
    $now_str     = wp_date('Y-m-d H:i:s T');

    $pid = wp_insert_post([
        'post_type'   => $post_type,
        'post_status' => 'private',
        'post_title'  => $name,
    ]);

    if (!$pid || is_wp_error($pid)) {
        wp_send_json_error(['message' => 'Could not save submission.'], 500);
    }

    update_post_meta($pid, '_aamet_read', '0');
    update_post_meta($pid, '_aamet_sub_name', $name);
    update_post_meta($pid, '_aamet_sub_contact', $contact);
    update_post_meta($pid, '_aamet_sub_message', $message);
    update_post_meta($pid, '_aamet_sub_lang', $lang);
    update_post_meta($pid, '_aamet_sub_at', $now_str);
    if ($is_feedback) {
        update_post_meta($pid, '_aamet_sub_fbtype', $subject_val);
    } else {
        update_post_meta($pid, '_aamet_sub_course', $subject_val);
        foreach ([
            '_aamet_sub_father'       => $father,
            '_aamet_sub_mother'       => $mother,
            '_aamet_sub_guardian'     => $guardian,
            '_aamet_sub_gender'       => $gender,
            '_aamet_sub_dob'          => $dob,
            '_aamet_sub_address'      => $address,
            '_aamet_sub_state'        => $state,
            '_aamet_sub_city'         => $city,
            '_aamet_sub_constituency' => $constituency,
            '_aamet_sub_email'        => $email,
            '_aamet_sub_phone'        => $phone,
        ] as $mk => $mv) {
            if ($mv !== '') {
                update_post_meta($pid, $mk, $mv);
            }
        }
    }

    // Send wp_mail to dynamic Contact emails from Trust Content
    $ct      = aamet_get_contact();
    $to      = sanitize_email($ct['email1'] ?? 'aamet2025@gmail.com');
    $cc      = sanitize_email($ct['email2'] ?? 'aamtms@gmail.com');

    $headers = ['Content-Type: text/plain; charset=UTF-8'];
    if ($cc && $cc !== $to) {
        $headers[] = 'Cc: ' . $cc;
    }
    $reply_email = $email !== '' ? $email : (is_email($contact) ? $contact : '');
    if ($reply_email !== '') {
        $headers[] = 'Reply-To: ' . $name . ' <' . $reply_email . '>';
    }

    $mail_subject = $is_feedback
        ? "[AAMET Website] New feedback ({$subject_val}) — {$name}"
        : ($kind === 'ct'
            ? "[AAMET Website] New contact message — {$name}"
            : "[AAMET Website] New admission enquiry — {$name}" . ($course !== '' ? " ({$course})" : ''));

    $body_lines = [
        $is_feedback ? 'New website feedback received:' : ($kind === 'ct' ? 'New contact form message received:' : 'New admission enquiry received:'),
        '',
        'Name: ' . $name,
        ($is_feedback ? 'Feedback type: ' : 'Course / Topic: ') . $subject_val,
    ];
    if ($kind === 'enq') {
        foreach ([
            'Father name'   => $father,
            'Mother name'   => $mother,
            'Guardian'      => $guardian,
            'Gender'        => $gender,
            'Date of birth' => $dob,
            'Address'       => $address,
            'State / UT'    => $state,
            'City / Town'   => $city,
            'Constituency'  => $constituency,
            'Email'         => $email,
            'Phone'         => $phone,
        ] as $lbl => $val) {
            if ($val !== '') {
                $body_lines[] = $lbl . ': ' . $val;
            }
        }
    } else {
        $body_lines[] = 'Phone / Email: ' . $contact;
    }
    $body_lines = array_merge($body_lines, [
        'Language: ' . strtoupper($lang),
        'Timestamp: ' . $now_str,
        '',
        'Message:',
        $message ?: '(none)',
        '',
        'View in WordPress Admin: ' . admin_url('post.php?post=' . $pid . '&action=edit'),
    ]);
    $mail_body = implode("\n", $body_lines);

    $mailed = false;
    if ($to) {
        $mailed = (bool) wp_mail($to, $mail_subject, $mail_body, $headers);
    }

    wp_send_json_success([
        'id'     => $pid,
        'mailed' => $mailed,
    ]);
}

function aamet_handle_enquiry_post() {
    aamet_process_form_submission('enquiry');
}
function aamet_handle_feedback_post() {
    aamet_process_form_submission('feedback');
}
add_action('admin_post_nopriv_aamet_enquiry', 'aamet_handle_enquiry_post');
add_action('admin_post_aamet_enquiry', 'aamet_handle_enquiry_post');
add_action('admin_post_nopriv_aamet_feedback', 'aamet_handle_feedback_post');
add_action('admin_post_aamet_feedback', 'aamet_handle_feedback_post');
