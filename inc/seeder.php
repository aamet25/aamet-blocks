<?php
/**
 * One-time idempotent seeder for Notices, Activities, and Gallery Albums,
 * plus Media Library asset sideload/reuse helper.
 *
 * @package AAMET
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Reuse an existing Media Library attachment by _aamet_source_asset or basename,
 * or sideload from the theme's assets/ directory without creating duplicates.
 *
 * @param string $rel_path Path relative to theme root (e.g. 'assets/img/brand/logo.png').
 * @return int Attachment ID or 0.
 */
function aamet_sideload_or_reuse_asset($rel_path) {
    $rel_path = ltrim($rel_path, '/');

    $existing = get_posts([
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'posts_per_page' => 1,
        'meta_key'       => '_aamet_source_asset',
        'meta_value'     => $rel_path,
        'fields'         => 'ids',
    ]);
    if (!empty($existing)) {
        return (int) $existing[0];
    }

    $base = pathinfo(basename($rel_path), PATHINFO_FILENAME);
    $by_name = get_posts([
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'posts_per_page' => 10,
        's'              => $base,
        'fields'         => 'ids',
    ]);
    foreach ($by_name as $att_id) {
        $file = get_attached_file($att_id);
        if ($file && basename($file) === basename($rel_path)) {
            update_post_meta($att_id, '_aamet_source_asset', $rel_path);
            return (int) $att_id;
        }
    }

    $src_file = get_template_directory() . '/' . $rel_path;
    if (!file_exists($src_file)) {
        return 0;
    }

    if (!function_exists('media_handle_sideload')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
    }

    $tmp = wp_tempnam(basename($src_file));
    if (!$tmp || !copy($src_file, $tmp)) {
        return 0;
    }

    $file_array = [
        'name'     => basename($src_file),
        'tmp_name' => $tmp,
    ];
    $att_id = media_handle_sideload($file_array, 0, $base);
    if (is_wp_error($att_id)) {
        @unlink($tmp);
        return 0;
    }
    update_post_meta($att_id, '_aamet_source_asset', $rel_path);
    return (int) $att_id;
}

/**
 * Find existing post by CPT + _aamet_seed_id meta (prevents duplicates).
 */
function aamet_find_seeded_post($post_type, $seed_id) {
    $found = get_posts([
        'post_type'      => $post_type,
        'post_status'    => ['publish', 'draft', 'pending', 'private'],
        'posts_per_page' => 1,
        'meta_key'       => '_aamet_seed_id',
        'meta_value'     => $seed_id,
        'fields'         => 'ids',
    ]);
    return !empty($found) ? (int) $found[0] : 0;
}

/**
 * Idempotently seed current built-in NOTICES (23), ACTIVITIES (9), and GALLERY_EVENTS (6).
 *
 * @return array Report counts per CPT.
 */
function aamet_run_lists_seed() {
    $report = [
        'aamet_notice'   => ['created' => 0, 'existing' => 0],
        'aamet_activity' => ['created' => 0, 'existing' => 0],
        'aamet_album'    => ['created' => 0, 'existing' => 0],
    ];

    // 1. Seed 23 Notices
    $notices = [
        ['id'=>'evt-1','cat'=>'events','sub'=>'','title'=>'Demo — Swathi Pooja — date & schedule announced [TBC]','date'=>'2026-11-08','last'=>''],
        ['id'=>'evt-2','cat'=>'events','sub'=>'','title'=>'Demo — Guru Pooja celebrations — programme announced','date'=>'2026-11-02','last'=>''],
        ['id'=>'evt-3','cat'=>'events','sub'=>'','title'=>'Demo — Trust music concert — schedule [TBC]','date'=>'2026-10-30','last'=>''],
        ['id'=>'evt-4','cat'=>'events','sub'=>'','title'=>'Demo — Annual music festival calendar released','date'=>'2026-10-15','last'=>''],
        ['id'=>'rel-1','cat'=>'releases','sub'=>'notes','title'=>'Demo — Braille notation pack — Vocal basics [TBC]','date'=>'2026-11-06','last'=>''],
        ['id'=>'rel-2','cat'=>'releases','sub'=>'video','title'=>'Demo — Demonstration video — Veena fingering [TBC]','date'=>'2026-11-01','last'=>''],
        ['id'=>'rel-3','cat'=>'releases','sub'=>'audio','title'=>'Demo — New vocal recording series released','date'=>'2026-10-28','last'=>''],
        ['id'=>'rel-4','cat'=>'releases','sub'=>'module','title'=>'Demo — Module 1 study notes updated [TBC]','date'=>'2026-10-22','last'=>''],
        ['id'=>'rec-1','cat'=>'recruitment','sub'=>'teaching','title'=>'Demo — Teaching faculty recruitment (Vocal & Veena)','date'=>'2026-11-10','last'=>'2026-12-05'],
        ['id'=>'rec-2','cat'=>'recruitment','sub'=>'nonteaching','title'=>'Demo — Office assistant (Non-teaching) recruitment','date'=>'2026-11-08','last'=>'2026-11-30'],
        ['id'=>'rec-3','cat'=>'recruitment','sub'=>'nonteaching','title'=>'Demo — Musical Lab attendant recruitment','date'=>'2026-11-06','last'=>'2026-11-28'],
        ['id'=>'rec-4','cat'=>'recruitment','sub'=>'teaching','title'=>'Demo — Veena faculty recruitment [TBC]','date'=>'2026-11-04','last'=>'2026-12-01'],
        ['id'=>'rec-5','cat'=>'recruitment','sub'=>'nonteaching','title'=>'Demo — Braille transcriber (part-time) recruitment','date'=>'2026-10-24','last'=>'2026-11-20'],
        ['id'=>'rec-6','cat'=>'recruitment','sub'=>'nonteaching','title'=>'Demo — Library assistant (Non-teaching) recruitment','date'=>'2026-10-18','last'=>'2026-11-15'],
        ['id'=>'adm-1','cat'=>'admissions','sub'=>'','title'=>'Demo — Admissions open — 2027 batch (all courses) [TBC]','date'=>'2026-11-12','last'=>'2026-12-20'],
        ['id'=>'adm-2','cat'=>'admissions','sub'=>'','title'=>'Demo — New evening batch — Mridangam [TBC]','date'=>'2026-11-03','last'=>'2026-11-25'],
        ['id'=>'adm-3','cat'=>'admissions','sub'=>'','title'=>'Demo — Foundation batch timetable released [TBC]','date'=>'2026-10-26','last'=>''],
        ['id'=>'ten-1','cat'=>'tender','sub'=>'','title'=>'Demo — Tender: Library shelving & furniture','date'=>'2026-11-04','last'=>'2026-11-25'],
        ['id'=>'ten-2','cat'=>'tender','sub'=>'','title'=>'Demo — Tender: Recording studio equipment','date'=>'2026-10-20','last'=>'2026-11-18'],
        ['id'=>'ten-3','cat'=>'tender','sub'=>'','title'=>'Demo — Tender: Braille embosser supply [TBC]','date'=>'2026-10-12','last'=>'2026-11-10'],
        ['id'=>'cir-1','cat'=>'circulars','sub'=>'','title'=>'Demo — Deepavali holiday circular [TBC]','date'=>'2026-11-07','last'=>''],
        ['id'=>'cir-2','cat'=>'circulars','sub'=>'','title'=>'Demo — Office counter timings — circular [TBC]','date'=>'2026-10-29','last'=>''],
        ['id'=>'cir-3','cat'=>'circulars','sub'=>'','title'=>'Demo — Annual report 2025–26 published [TBC]','date'=>'2026-10-18','last'=>''],
    ];

    foreach ($notices as $n) {
        if (aamet_find_seeded_post('aamet_notice', $n['id']) > 0) {
            $report['aamet_notice']['existing']++;
            continue;
        }
        $pid = wp_insert_post([
            'post_type'   => 'aamet_notice',
            'post_status' => 'publish',
            'post_title'  => $n['title'],
        ]);
        if ($pid && !is_wp_error($pid)) {
            update_post_meta($pid, '_aamet_seed_id', $n['id']);
            update_post_meta($pid, '_aamet_notice_cat', $n['cat']);
            update_post_meta($pid, '_aamet_notice_sub', $n['sub']);
            update_post_meta($pid, '_aamet_notice_date', $n['date']);
            update_post_meta($pid, '_aamet_notice_last', $n['last']);
            update_post_meta($pid, '_aamet_demo', '1');
            $report['aamet_notice']['created']++;
        }
    }

    // 2. Seed 6 Gallery Albums
    $albums = [
        ['id'=>'gp-2026-12','title'=>'Guru Pooja','date'=>'2026-12-12','cat'=>'pooja','photos'=>18,'videos'=>2,'seed'=>101],
        ['id'=>'sp-2026-12','title'=>'Swathi Pooja','date'=>'2026-12-28','cat'=>'pooja','photos'=>12,'videos'=>1,'seed'=>102],
        ['id'=>'lf-2026-11','title'=>'Local Function','date'=>'2026-11-05','cat'=>'local','photos'=>9,'videos'=>0,'seed'=>103],
        ['id'=>'gf-2026-10','title'=>'Government Function','date'=>'2026-10-02','cat'=>'govt','photos'=>14,'videos'=>1,'seed'=>104],
        ['id'=>'gp-2025-12','title'=>'Guru Pooja','date'=>'2025-12-12','cat'=>'pooja','photos'=>16,'videos'=>2,'seed'=>105],
        ['id'=>'lf-2025-08','title'=>'Local Function','date'=>'2025-08-15','cat'=>'local','photos'=>8,'videos'=>0,'seed'=>106],
    ];

    foreach ($albums as $al) {
        if (aamet_find_seeded_post('aamet_album', $al['id']) > 0) {
            $report['aamet_album']['existing']++;
            continue;
        }
        $pid = wp_insert_post([
            'post_type'   => 'aamet_album',
            'post_status' => 'publish',
            'post_title'  => $al['title'],
        ]);
        if ($pid && !is_wp_error($pid)) {
            update_post_meta($pid, '_aamet_seed_id', $al['id']);
            update_post_meta($pid, '_aamet_album_date', $al['date']);
            update_post_meta($pid, '_aamet_album_cat', $al['cat']);
            update_post_meta($pid, '_aamet_seed_photos', $al['photos']);
            update_post_meta($pid, '_aamet_seed_videos', $al['videos']);
            update_post_meta($pid, '_aamet_seed_num', $al['seed']);
            update_post_meta($pid, '_aamet_demo', '1');
            $report['aamet_album']['created']++;
        }
    }

    // 3. Seed 9 Activities relative to current date (same offsets as static app)
    $today = strtotime(gmdate('Y-m-d'));
    $dOff = function ($days) use ($today) {
        return gmdate('Y-m-d', $today + ((int) $days * 86400));
    };

    $activities = [
        ['id'=>'act-now-1','title'=>'Carnatic music batches — Vocal & Veena [TBC batch]','cat'=>'training','start'=>$dOff(-20),'end'=>$dOff(365),'link'=>'#/academics#programmes','seed'=>301],
        ['id'=>'act-now-2','title'=>'Vocational training — Mridangam making [TBC batch]','cat'=>'training','start'=>$dOff(-45),'end'=>$dOff(365),'link'=>'#/inclusion#vocational','seed'=>302],
        ['id'=>'act-now-3','title'=>'Learn-Swayam recording series — new releases [TBC]','cat'=>'workshop','start'=>$dOff(-10),'end'=>$dOff(365),'link'=>'#/learn-swayam#recordings','seed'=>303],
        ['id'=>'act-up-1','title'=>'Guru Pooja [TBC date]','cat'=>'pooja','start'=>$dOff(9),'end'=>'','link'=>'','seed'=>304],
        ['id'=>'act-up-2','title'=>'Swathi Pooja [TBC date]','cat'=>'pooja','start'=>$dOff(23),'end'=>'','link'=>'','seed'=>305],
        ['id'=>'act-up-3','title'=>'Trust music concert — [TBC title]','cat'=>'concert','start'=>$dOff(38),'end'=>'','link'=>'','seed'=>306],
        ['id'=>'act-up-4','title'=>'Government function participation [TBC]','cat'=>'function','start'=>$dOff(52),'end'=>'','link'=>'','seed'=>307],
        ['id'=>'act-past-1','title'=>'Braille notes distribution drive [TBC]','cat'=>'function','start'=>$dOff(-70),'end'=>'','link'=>'','seed'=>308],
        ['id'=>'act-past-2','title'=>'Recording techniques workshop [TBC]','cat'=>'workshop','start'=>$dOff(-100),'end'=>'','link'=>'','seed'=>309],
    ];

    foreach ($activities as $a) {
        if (aamet_find_seeded_post('aamet_activity', $a['id']) > 0) {
            $report['aamet_activity']['existing']++;
            continue;
        }
        $pid = wp_insert_post([
            'post_type'   => 'aamet_activity',
            'post_status' => 'publish',
            'post_title'  => $a['title'],
        ]);
        if ($pid && !is_wp_error($pid)) {
            update_post_meta($pid, '_aamet_seed_id', $a['id']);
            update_post_meta($pid, '_aamet_act_start', $a['start']);
            update_post_meta($pid, '_aamet_act_end', $a['end']);
            update_post_meta($pid, '_aamet_act_cat', $a['cat']);
            update_post_meta($pid, '_aamet_link', $a['link']);
            update_post_meta($pid, '_aamet_seed_num', $a['seed']);
            update_post_meta($pid, '_aamet_demo', '1');
            $report['aamet_activity']['created']++;
        }
    }

    update_option('aamet_lists_seeded', '1');
    return $report;
}

/**
 * Auto-run once if 'aamet_lists_seeded' is not yet set.
 */
// Note: Auto-seeding on init is disabled in aamet-blocks so existing staging/live CPTs
// are not overwritten. Use Trust Content -> "Import current site content" to run manually.

/**
 * Manual admin button handler: "Import current site content".
 */
function aamet_handle_import_lists() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'aamet'));
    }
    check_admin_referer('aamet_import_lists_action', 'aamet_import_nonce');

    $report = aamet_run_lists_seed();

    $redirect = add_query_arg([
        'page'        => 'aamet-content',
        'tab'         => 'identity',
        'imported'    => '1',
        'imp_notices' => $report['aamet_notice']['created'],
        'imp_acts'    => $report['aamet_activity']['created'],
        'imp_albums'  => $report['aamet_album']['created'],
        'ex_notices'  => $report['aamet_notice']['existing'],
        'ex_acts'     => $report['aamet_activity']['existing'],
        'ex_albums'   => $report['aamet_album']['existing'],
    ], admin_url('admin.php'));

    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_aamet_import_lists', 'aamet_handle_import_lists');
