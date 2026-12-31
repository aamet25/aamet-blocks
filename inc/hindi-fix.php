<?php
/**
 * 1. Theme-side LiteSpeed self-purge when deployed style.css filemtime changes.
 * 2. Guarded one-time DB migration (owner override 2026-12):
 *    replaces saved occurrences of "अरुत्गुरु" / "अरुटगुरु" with "अरुट्गुरु"
 *    in aamet_content option, post_content, and postmeta via standard WP APIs.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Fix B: Auto-purge LiteSpeed Cache once on the first request after any deploy.
 */
add_action('init', function () {
    $css = get_stylesheet_directory() . '/style.css';
    if (!file_exists($css)) {
        return;
    }
    $stamp = (string) filemtime($css);
    $saved = (string) get_option('aamet_build_stamp', '');
    if ($stamp !== '' && $stamp !== $saved) {
        update_option('aamet_build_stamp', $stamp, true);
        if (has_action('litespeed_purge_all')) {
            do_action('litespeed_purge_all');
        }
    }
}, 5);

/**
 * Recursive string replacement helper for option arrays.
 */
function aamet_replace_hindi_recursive($value, &$count, $path = '', &$changed_keys = []) {
    if (is_string($value)) {
        $c1 = substr_count($value, 'अरुत्गुरु');
        $c2 = substr_count($value, 'अरुटगुरु');
        if ($c1 > 0 || $c2 > 0) {
            $count += ($c1 + $c2);
            $changed_keys[] = $path;
            return str_replace(['अरुत्गुरु', 'अरुटगुरु'], 'अरुट्गुरु', $value);
        }
        return $value;
    }
    if (is_array($value)) {
        foreach ($value as $k => $v) {
            $sub_path = $path === '' ? (string) $k : ($path . '.' . $k);
            $value[$k] = aamet_replace_hindi_recursive($v, $count, $sub_path, $changed_keys);
        }
    }
    return $value;
}

/**
 * Fix C: One-time guarded DB spelling update for saved option, post_content, and postmeta.
 */
add_action('init', function () {
    if (get_option('aamet_hindi_spelling_fix_v1') === '1') {
        return;
    }

    global $wpdb;
    $changed_opt_keys = [];
    $changed_post_ids = [];
    $changed_meta_ids = [];
    $total_hits       = 0;

    // 1. Saved aamet_content option
    $opt = get_option('aamet_content');
    if (is_array($opt)) {
        $opt_hits = 0;
        $updated  = aamet_replace_hindi_recursive($opt, $opt_hits, 'aamet_content', $changed_opt_keys);
        if ($opt_hits > 0) {
            update_option('aamet_content', $updated);
            $total_hits += $opt_hits;
        }
    }

    // 2. Saved post_content (all post types except revisions/auto-drafts)
    $like1 = '%' . $wpdb->esc_like('अरुत्गुरु') . '%';
    $like2 = '%' . $wpdb->esc_like('अरुटगुरु') . '%';
    $post_ids = $wpdb->get_col($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts}
         WHERE post_type NOT IN ('revision')
           AND (post_content LIKE %s OR post_content LIKE %s OR post_title LIKE %s OR post_title LIKE %s)",
        $like1, $like2, $like1, $like2
    ));
    foreach ((array) $post_ids as $pid) {
        $pid = (int) $pid;
        $p   = get_post($pid);
        if (!$p instanceof WP_Post) continue;
        $new_content = str_replace(['अरुत्गुरु', 'अरुटगुरु'], 'अरुट्गुरु', $p->post_content);
        $new_title   = str_replace(['अरुत्गुरु', 'अरुटगुरु'], 'अरुट्गुरु', $p->post_title);
        if ($new_content !== $p->post_content || $new_title !== $p->post_title) {
            wp_update_post([
                'ID'           => $pid,
                'post_content' => $new_content,
                'post_title'   => $new_title,
            ]);
            $changed_post_ids[] = $pid;
            $total_hits++;
        }
    }

    // 3. Saved postmeta values
    $meta_rows = $wpdb->get_results($wpdb->prepare(
        "SELECT meta_id, post_id, meta_key, meta_value FROM {$wpdb->postmeta}
         WHERE meta_value LIKE %s OR meta_value LIKE %s",
        $like1, $like2
    ));
    foreach ((array) $meta_rows as $mr) {
        $mv = $mr->meta_value;
        if (is_serialized($mv)) continue;
        $new_mv = str_replace(['अरुत्गुरु', 'अरुटगुरु'], 'अरुट्गुरु', (string) $mv);
        if ($new_mv !== $mv) {
            update_post_meta((int) $mr->post_id, (string) $mr->meta_key, $new_mv);
            $changed_meta_ids[] = $mr->post_id . ':' . $mr->meta_key;
            $total_hits++;
        }
    }

    update_option('aamet_hindi_spelling_report', [
        'total'    => $total_hits,
        'opt_keys' => $changed_opt_keys,
        'post_ids' => $changed_post_ids,
        'meta'     => $changed_meta_ids,
        'at'       => wp_date('Y-m-d H:i:s T'),
    ], false);
    update_option('aamet_hindi_spelling_fix_v1', '1', false);

    if (has_action('litespeed_purge_all')) {
        do_action('litespeed_purge_all');
    }
}, 20);

add_action('admin_notices', function () {
    if (!current_user_can('manage_options')) return;
    $rep = get_option('aamet_hindi_spelling_report');
    if (!is_array($rep) || empty($rep['total'])) return;
    $summary = sprintf(
        'Hindi spelling migration updated %d item(s) — options: [%s], posts: [%s], meta: [%s].',
        (int) $rep['total'],
        implode(', ', (array) ($rep['opt_keys'] ?? [])),
        implode(', ', (array) ($rep['post_ids'] ?? [])),
        implode(', ', (array) ($rep['meta'] ?? []))
    );
    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($summary) . '</p></div>';
});
