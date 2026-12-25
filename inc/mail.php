<?php
/**
 * Outgoing Mail Identity & Admin Test Harness.
 * Sets Trust English name, domain From address, aligned Return-Path/Sender,
 * and Reply-To across every wp_mail() call in WordPress.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

define('AAMET_MAIL_FROM_NAME_FALLBACK', 'Arutguru Acchuthadasar Musical & Educational Trust');
define('AAMET_MAIL_FROM_ADDRESS', 'receipts@aametngopy.org.in');
define('AAMET_MAIL_REPLY_TO', 'aamet2025@gmail.com');

/**
 * Resolve the Trust English name for outgoing email FromName.
 */
function aamet_mail_trust_name() {
    if (function_exists('aamet_get_content')) {
        $content = aamet_get_content();
        $name = isset($content['identity']['name']['en']) ? trim((string) $content['identity']['name']['en']) : '';
        if ($name !== '') {
            return $name;
        }
    }
    return AAMET_MAIL_FROM_NAME_FALLBACK;
}

/**
 * Resolve Reply-To address (Contact email1 or fallback).
 */
function aamet_mail_reply_to() {
    if (function_exists('aamet_get_contact')) {
        $ct = aamet_get_contact();
        $em = isset($ct['email1']) ? sanitize_email((string) $ct['email1']) : '';
        if ($em !== '') {
            return $em;
        }
    }
    return AAMET_MAIL_REPLY_TO;
}

add_filter('wp_mail_from_name', function () {
    return aamet_mail_trust_name();
}, 99);

add_filter('wp_mail_from', function () {
    return AAMET_MAIL_FROM_ADDRESS;
}, 99);

add_action('phpmailer_init', function ($phpmailer) {
    $name     = aamet_mail_trust_name();
    $from     = AAMET_MAIL_FROM_ADDRESS;
    $reply_to = aamet_mail_reply_to();

    $phpmailer->From     = $from;
    $phpmailer->FromName = $name;
    $phpmailer->Sender   = $from;
    if (method_exists($phpmailer, 'clearReplyTos')) {
        $phpmailer->clearReplyTos();
    }
    if (method_exists($phpmailer, 'addReplyTo')) {
        $phpmailer->addReplyTo($reply_to, $name);
    }
}, 99);

/**
 * Admin-only Mail Identity test harness handler (no receipts or donation records created).
 */
add_action('admin_post_aamet_send_test_mail', function () {
    if (!current_user_can('manage_options')) {
        wp_die('Forbidden', 403);
    }
    check_admin_referer('aamet_send_test_mail');

    $to = isset($_POST['aamet_test_email_to']) ? sanitize_email(wp_unslash($_POST['aamet_test_email_to'])) : '';
    if (!$to || !is_email($to)) {
        set_transient('aamet_mail_test_notice_' . get_current_user_id(), [
            'type' => 'error',
            'msg'  => 'Please enter a valid target email address.',
        ], 60);
        wp_safe_redirect(admin_url('admin.php?page=aamet-content&tab=contact'));
        exit;
    }

    $name     = aamet_mail_trust_name();
    $from     = AAMET_MAIL_FROM_ADDRESS;
    $reply_to = aamet_mail_reply_to();
    $subj     = 'Mail identity test — AAMET';
    $body     = "This is a test email from the AAMET website mail identity harness.\n\n"
        . "Expected From: {$name} <{$from}>\n"
        . "Expected Reply-To: {$name} <{$reply_to}>\n"
        . "Sent at: " . wp_date('Y-m-d H:i:s T') . "\n";

    $mailed = (bool) wp_mail($to, $subj, $body, ['Content-Type: text/plain; charset=UTF-8']);

    set_transient('aamet_mail_test_notice_' . get_current_user_id(), [
        'type' => $mailed ? 'success' : 'error',
        'msg'  => ($mailed ? 'Test email sent to ' : 'Test email failed for ') . $to
            . " | From: {$name} <{$from}> | Reply-To: {$name} <{$reply_to}>",
    ], 60);

    wp_safe_redirect(admin_url('admin.php?page=aamet-content&tab=contact'));
    exit;
});

add_action('admin_notices', function () {
    if (!current_user_can('manage_options')) {
        return;
    }
    $key  = 'aamet_mail_test_notice_' . get_current_user_id();
    $data = get_transient($key);
    if (!is_array($data) || empty($data['msg'])) {
        return;
    }
    delete_transient($key);
    $cls = ($data['type'] ?? 'info') === 'success' ? 'notice-success' : 'notice-error';
    echo '<div class="notice ' . esc_attr($cls) . ' is-dismissible"><p>' . esc_html($data['msg']) . '</p></div>';
});
