<?php
/**
 * Render callback for aamet/activity-list (reads aamet_activity CPT directly via WP_Query).
 * Server-side bucketing:
 *   now      = start <= today <= end
 *   upcoming = start > today
 *   past     = end < today
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$status_attr = isset($attributes['status']) && in_array($attributes['status'], ['now', 'upcoming', 'past'], true)
    ? $attributes['status']
    : 'now';
$act_limit      = isset($attributes['limit']) ? max(0, (int) $attributes['limit']) : 0;
$show_search    = !isset($attributes['showSearch']) || (bool) $attributes['showSearch'];
$show_cat_flt   = !isset($attributes['showCatFilter']) || (bool) $attributes['showCatFilter'];
$lang = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';

$str_all = [
    'en' => [
        'ongoing'          => 'Ongoing',
        'since'            => 'since',
        'actDayN'          => 'day {n}',
        'inNDays'          => 'in {n} days',
        'today'            => 'Today',
        'addToCal'         => 'Add to calendar',
        'enqWa'            => 'Enquire on WhatsApp',
        'enqMail'          => 'Email enquiry',
        'details'          => 'Details',
        'viewProg'         => 'View programme',
        'viewPhotos'       => 'View photos',
        'cat_pooja'        => 'Pooja',
        'cat_concert'      => 'Concert',
        'cat_workshop'     => 'Workshop',
        'cat_training'     => 'Training',
        'cat_function'     => 'Function',
        'searchActPh'      => 'Search activities…',
        'actNoNow'         => 'No ongoing activities yet [TBC]',
        'actNoUpcoming'    => 'No upcoming activities announced yet [TBC]',
        'actNoPast'        => 'No past activities recorded yet [TBC]',
        'actDemoChip'      => 'Demo — the Trust will publish real activities [TBC]',
        'date'             => 'Date',
        'time'             => 'Time',
        'venue'            => 'Venue',
        'status'           => 'Status',
        'category'         => 'Category',
        'allCategories'    => 'All categories',
        'actModalNotice'   => 'Description, time and venue will be published by the Trust. [TBC]',
        'calDownloaded'    => 'calendar file downloaded',
        'actOngoingWord'   => 'ongoing',
        'actUpcomingWord'  => 'upcoming',
        'actRecordedWord'  => 'recorded',
        'nextInDays'       => 'next in {n} days',
        'actStatusNow'     => 'Happening Now',
        'actStatusUp'      => 'Upcoming',
        'actStatusPast'    => 'Completed',
        'poster'           => 'Poster',
        'posterTbc'        => 'Poster [TBC]',
        'posterHint'       => 'Tap the poster to view it full size',
        'viewPoster'       => 'View poster',
        'photos'           => 'photos',
        'videos'           => 'videos',
        'tbc'              => '[TBC]',
        'loadmore'         => 'Load more',
    ],
    'ta' => [
        'ongoing'          => 'நடைபெறுகிறது',
        'since'            => 'தொடங்கிய நாள்:',
        'actDayN'          => 'நாள் {n}',
        'inNDays'          => '{n} நாட்களில்',
        'today'            => 'இன்று',
        'addToCal'         => 'நாட்காட்டியில் சேர்க்க',
        'enqWa'            => 'வாட்ஸ்அப் மூலம் விசாரிக்க',
        'enqMail'          => 'மின்னஞ்சல் விசாரணை',
        'details'          => 'விவரங்கள்',
        'viewProg'         => 'பாடத்திட்டத்தைக் காண்க',
        'viewPhotos'       => 'புகைப்படங்களைக் காண்க',
        'cat_pooja'        => 'பூஜை',
        'cat_concert'      => 'இசைக்கச்சேரி',
        'cat_workshop'     => 'பயிற்சிப்பட்டறை',
        'cat_training'     => 'பயிற்சி',
        'cat_function'     => 'நிகழ்வு',
        'searchActPh'      => 'செயல்பாடுகளைத் தேடுக…',
        'actNoNow'         => 'தற்போது நடைபெறும் செயல்பாடுகள் எதுவும் இல்லை [TBC]',
        'actNoUpcoming'    => 'வரவிருக்கும் செயல்பாடுகள் எதுவும் அறிவிக்கப்படவில்லை [TBC]',
        'actNoPast'        => 'முந்தைய செயல்பாடுகள் எதுவும் பதிவு செய்யப்படவில்லை [TBC]',
        'actDemoChip'      => 'மாதிரி — அறக்கட்டளை உண்மையான செயல்பாடுகளை வெளியிடும் [TBC]',
        'date'             => 'தேதி',
        'time'             => 'நேரம்',
        'venue'            => 'இடம்',
        'status'           => 'நிலை',
        'category'         => 'வகை',
        'allCategories'    => 'அனைத்து வகைகளும்',
        'actModalNotice'   => 'விளக்கம், நேரம் மற்றும் இடம் அறக்கட்டளையால் வெளியிடப்படும். [TBC]',
        'calDownloaded'    => 'நாட்காட்டி கோப்பு பதிவிறக்கப்பட்டது',
        'actOngoingWord'   => 'நடைபெறுபவை',
        'actUpcomingWord'  => 'வரவிருப்பவை',
        'actRecordedWord'  => 'பதிவு செய்யப்பட்டவை',
        'nextInDays'       => 'அடுத்தது {n} நாட்களில்',
        'actStatusNow'     => 'நடைபெறுகிறது',
        'actStatusUp'      => 'வரவிருப்பவை',
        'actStatusPast'    => 'முடிவடைந்தவை',
        'poster'           => 'சுவரொட்டி',
        'posterTbc'        => 'சுவரொட்டி [TBC]',
        'posterHint'       => 'சுவரொட்டியை முழு அளவில் காண தட்டவும்',
        'viewPoster'       => 'சுவரொட்டியைக் காண்க',
        'photos'           => 'புகைப்படங்கள்',
        'videos'           => 'காணொளிகள்',
        'tbc'              => '[TBC]',
        'loadmore'         => 'மேலும் ஏற்றுக',
    ],
    'hi' => [
        'ongoing'          => 'चल रहा है',
        'since'            => 'आरंभ:',
        'actDayN'          => 'दिन {n}',
        'inNDays'          => '{n} दिनों में',
        'today'            => 'आज',
        'addToCal'         => 'कैलेंडर में जोड़ें',
        'enqWa'            => 'WhatsApp पर पूछताछ करें',
        'enqMail'          => 'ईमेल पूछताछ',
        'details'          => 'विवरण',
        'viewProg'         => 'कार्यक्रम देखें',
        'viewPhotos'       => 'फ़ोटो देखें',
        'cat_pooja'        => 'पूजा',
        'cat_concert'      => 'संगीत सभा',
        'cat_workshop'     => 'कार्यशाला',
        'cat_training'     => 'प्रशिक्षण',
        'cat_function'     => 'समारोह',
        'searchActPh'      => 'गतिविधियाँ खोजें…',
        'actNoNow'         => 'अभी कोई चल रही गतिविधि नहीं है [TBC]',
        'actNoUpcoming'    => 'अभी कोई आगामी गतिविधि घोषित नहीं है [TBC]',
        'actNoPast'        => 'अभी कोई पिछली गतिविधि दर्ज नहीं है [TBC]',
        'actDemoChip'      => 'डेमो — ट्रस्ट वास्तविक गतिविधियों को प्रकाशित करेगा [TBC]',
        'date'             => 'दिनांक',
        'time'             => 'समय',
        'venue'            => 'स्थान',
        'status'           => 'स्थिति',
        'category'         => 'श्रेणी',
        'allCategories'    => 'सभी श्रेणियाँ',
        'actModalNotice'   => 'विवरण, समय और स्थान ट्रस्ट द्वारा प्रकाशित किया जाएगा। [TBC]',
        'calDownloaded'    => 'कैलेंडर फ़ाइल डाउनलोड की गई',
        'actOngoingWord'   => 'जारी',
        'actUpcomingWord'  => 'आगामी',
        'actRecordedWord'  => 'दर्ज',
        'nextInDays'       => 'अगला {n} दिनों में',
        'actStatusNow'     => 'वर्तमान गतिविधि',
        'actStatusUp'      => 'आगामी',
        'actStatusPast'    => 'संपन्न',
        'poster'           => 'पोस्टर',
        'posterTbc'        => 'पोस्टर [TBC]',
        'posterHint'       => 'पोस्टर को पूरे आकार में देखने के लिए टैप करें',
        'viewPoster'       => 'पोस्टर देखें',
        'photos'           => 'फ़ोटो',
        'videos'           => 'वीडियो',
        'tbc'              => '[TBC]',
        'loadmore'         => 'और देखें',
    ],
];
$t = $str_all[$lang] ?? $str_all['en'];

$today    = wp_date('Y-m-d');
$today_ts = strtotime($today . ' 00:00:00 UTC');

$resolve_link = static function ($raw) {
    $raw = trim((string) $raw);
    if ($raw === '') {
        return '';
    }
    if (strpos($raw, '#/academics') === 0) {
        return function_exists('aamet_page_url') ? aamet_page_url('academics') : home_url('/academics/');
    }
    if (strpos($raw, '#/inclusion') === 0) {
        $base = function_exists('aamet_page_url') ? aamet_page_url('inclusion') : home_url('/inclusion/');
        return $base . (strpos($raw, '#vocational') !== false ? '#vocational' : '');
    }
    if (strpos($raw, '#/learn-swayam') === 0) {
        $base = function_exists('aamet_page_url') ? aamet_page_url('learn-swayam') : home_url('/learn-swayam/');
        return $base . (strpos($raw, '#recordings') !== false ? '#recordings' : '');
    }
    return $raw;
};

$q = new WP_Query([
    'post_type'      => 'aamet_activity',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'no_found_rows'  => true,
]);

$items = [];
if ($q->have_posts()) {
    $idx = 0;
    while ($q->have_posts()) {
        $q->the_post();
        $pid   = get_the_ID();
        $start = get_post_meta($pid, '_aamet_act_start', true) ?: get_the_date('Y-m-d');
        $end_r = get_post_meta($pid, '_aamet_act_end', true);
        $end   = ($end_r !== '') ? $end_r : $start;

        if ($start <= $today && $today <= $end) {
            $bucket = 'now';
        } elseif ($start > $today) {
            $bucket = 'upcoming';
        } else {
            $bucket = 'past';
        }
        if ($bucket !== $status_attr) {
            $idx++;
            continue;
        }

        $title = get_the_title();
        $desc  = get_post_meta($pid, '_aamet_desc_en', true);
        $time  = get_post_meta($pid, '_aamet_time_en', true);
        $venue = get_post_meta($pid, '_aamet_venue_en', true);
        if ($lang === 'ta') {
            $title = get_post_meta($pid, '_aamet_title_ta', true) ?: $title;
            $desc  = get_post_meta($pid, '_aamet_desc_ta', true) ?: $desc;
            $time  = get_post_meta($pid, '_aamet_time_ta', true) ?: $time;
            $venue = get_post_meta($pid, '_aamet_venue_ta', true) ?: $venue;
        } elseif ($lang === 'hi') {
            $title = get_post_meta($pid, '_aamet_title_hi', true) ?: $title;
            $desc  = get_post_meta($pid, '_aamet_desc_hi', true) ?: $desc;
            $time  = get_post_meta($pid, '_aamet_time_hi', true) ?: $time;
            $venue = get_post_meta($pid, '_aamet_venue_hi', true) ?: $venue;
        }

        $thumb_id   = (int) get_post_thumbnail_id($pid);
        $poster_id  = $thumb_id > 0 ? $thumb_id : (int) get_post_meta($pid, '_aamet_poster_id', true);
        $album_id   = (int) get_post_meta($pid, '_aamet_album_id', true);
        $album_slug = '';
        $album_url  = '';
        $cover_url  = '';
        $photos_cnt = 0;
        $videos_cnt = 0;
        if ($album_id > 0) {
            $album_slug = get_post_field('post_name', $album_id) ?: (string) get_post_meta($album_id, '_aamet_seed_id', true);
            if ($album_slug !== '') {
                $gal_base  = function_exists('aamet_page_url') ? aamet_page_url('gallery') : home_url('/gallery/');
                $album_url = add_query_arg('album', $album_slug, $gal_base);
            }
            $photos_raw = get_post_meta($album_id, '_aamet_album_photos', true);
            $videos_raw = get_post_meta($album_id, '_aamet_album_videos', true);
            $p_ids      = array_filter(array_map('absint', explode(',', (string) $photos_raw)));
            $v_lines    = array_filter(array_map('trim', explode("\n", (string) $videos_raw)));
            $photos_cnt = count($p_ids);
            $videos_cnt = count($v_lines);
            $cover_id   = (int) get_post_meta($album_id, '_aamet_album_cover_id', true);
            if ($cover_id > 0) {
                $cover_url = (string) wp_get_attachment_image_url($cover_id, 'large');
            }
        }

        $seed_id  = get_post_meta($pid, '_aamet_seed_id', true);
        $seed_num = (int) get_post_meta($pid, '_aamet_seed_num', true);
        $ics_url  = add_query_arg([
            'action' => 'aamet_activity_ics',
            'id'     => $pid,
            'lang'   => $lang,
        ], admin_url('admin-post.php'));

        $items[] = [
            'pid'       => $pid,
            'id'        => $seed_id ?: ('act-' . $pid),
            'title'     => (string) $title,
            'cat'       => get_post_meta($pid, '_aamet_act_cat', true) ?: 'pooja',
            'start'     => $start,
            'end'       => $end_r ?: '',
            'status'    => $bucket,
            'time'      => (string) $time,
            'venue'     => (string) $venue,
            'desc'      => (string) $desc,
            'link'      => $resolve_link(get_post_meta($pid, '_aamet_link', true)),
            'poster'    => $poster_id > 0 ? (string) wp_get_attachment_image_url($poster_id, 'large') : '',
            'cover'     => $cover_url,
            'albumSlug' => $album_slug,
            'albumUrl'  => $album_url,
            'photos'    => $photos_cnt,
            'videos'    => $videos_cnt,
            'seed'      => $seed_num > 0 ? $seed_num : (301 + $idx),
            'demo'      => get_post_meta($pid, '_aamet_demo', true) === '1',
            'icsUrl'    => $ics_url,
        ];
        $idx++;
    }
    wp_reset_postdata();
}

usort($items, static function ($a, $b) use ($status_attr) {
    return $status_attr === 'past'
        ? strcmp($b['start'], $a['start'])
        : strcmp($a['start'], $b['start']);
});

$cat_cols = [
    'pooja'    => ['#7A1F2B', '#D9A62E'],
    'concert'  => ['#14265C', '#7A1F2B'],
    'workshop' => ['#0E5548', '#1E8FA3'],
    'training' => ['#14265C', '#1E4FA3'],
    'function' => ['#16384D', '#369CBB'],
];

$fmt_date = static function ($iso) {
    $ts = strtotime($iso . ' 00:00:00 UTC');
    return $ts ? gmdate('j M Y', $ts) : $iso;
};

$wrapper_attrs = get_block_wrapper_attributes();
?>
<div <?php echo $wrapper_attrs; ?>
  data-aamet-activities
  data-status="<?php echo esc_attr($status_attr); ?>"
  data-today="<?php echo esc_attr($today); ?>"
  data-lang="<?php echo esc_attr($lang); ?>"
  data-items="<?php echo esc_attr(wp_json_encode($items)); ?>"
  data-i18n="<?php echo esc_attr(wp_json_encode($t)); ?>">

  <?php if ($status_attr === 'now') : ?>
    <div class="act-tab-header" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;margin:1rem 0">
      <span class="count" id="actCount-now" style="font:600 .85rem var(--sans);color:var(--text-muted)">
        <?php echo esc_html(count($items) . ' ' . $t['actOngoingWord']); ?>
      </span>
    </div>
    <?php if (empty($items)) : ?>
      <div class="noticebox"><svg class="ic" aria-hidden="true"><use href="#i-info"/></svg><span><?php echo esc_html($t['actNoNow']); ?></span></div>
    <?php else : ?>
      <div class="grid g3" id="actContent-now">
        <?php foreach ($items as $act) :
            $start_ts = strtotime($act['start'] . ' 00:00:00 UTC') ?: $today_ts;
            $days_on  = max(1, (int) floor(($today_ts - $start_ts) / 86400) + 1);
            $day_chip = str_replace('{n}', (string) $days_on, $t['actDayN']);
            $since_tx = $t['ongoing'] . ' · ' . $t['since'] . ' ' . $fmt_date($act['start']);
            $cat_lbl  = $t['cat_' . $act['cat']] ?? ucfirst($act['cat']);
        ?>
          <div class="card clickcard" data-act="act-open" data-id="<?php echo esc_attr($act['id']); ?>" role="button" tabindex="0" aria-label="<?php echo esc_attr($t['details'] . ' — ' . $act['title']); ?>">
            <div class="art" data-act-art="<?php echo esc_attr($act['cat'] . '|' . $act['seed']); ?>">
              <?php if ($act['poster'] !== '') : ?>
                <img src="<?php echo esc_url($act['poster']); ?>" alt="<?php echo esc_attr($act['title']); ?>" loading="lazy" decoding="async">
              <?php endif; ?>
            </div>
            <div class="body">
              <h3 style="font:700 1.05rem var(--serif);color:var(--text-heading);margin:0 0 .4rem"><?php echo esc_html($act['title']); ?></h3>
              <div class="ap-meta">
                <span class="ap-live"><?php echo esc_html($since_tx); ?></span>
                <span class="ap-live"><?php echo esc_html($day_chip); ?></span>
                <span class="ap-cat"><?php echo esc_html($cat_lbl); ?></span>
              </div>
              <?php if ($act['demo']) : ?>
                <div class="ap-meta" style="margin-top:-.2rem"><span class="ar-demo-chip"><?php echo esc_html($t['actDemoChip']); ?></span></div>
              <?php endif; ?>
              <div class="ap-actions" style="margin-top:auto">
                <?php if ($act['link'] !== '') : ?>
                  <a href="<?php echo esc_url($act['link']); ?>" class="btn btn-navy btn-sm"><?php echo esc_html($t['viewProg']); ?> →</a>
                <?php endif; ?>
                <button type="button" class="btn btn-alt btn-sm" data-act="act-open" data-id="<?php echo esc_attr($act['id']); ?>"><?php echo esc_html($t['details']); ?></button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php elseif ($status_attr === 'upcoming') : ?>
    <?php
    $up_count_txt = '0 ' . $t['actUpcomingWord'];
    if (!empty($items)) {
        $first_ts   = strtotime($items[0]['start'] . ' 00:00:00 UTC') ?: $today_ts;
        $next_diff  = (int) ceil(($first_ts - $today_ts) / 86400);
        $next_str   = ($next_diff <= 0) ? $t['today'] : str_replace('{n}', (string) $next_diff, $t['nextInDays']);
        $up_count_txt = count($items) . ' ' . $t['actUpcomingWord'] . ' · ' . $next_str;
    }
    ?>
    <div class="act-searchbar">
      <div class="searchline">
        <input type="search" id="actSearch-up" data-on="act-q" placeholder="<?php echo esc_attr($t['searchActPh']); ?>" aria-label="<?php echo esc_attr($t['searchActPh']); ?>">
        <span class="count" id="actCount-up"><?php echo esc_html($up_count_txt); ?></span>
      </div>
      <select class="act-select" id="actCat-up" data-on="act-cat" aria-label="<?php echo esc_attr($t['category']); ?>">
        <option value="all"><?php echo esc_html($t['allCategories']); ?></option>
        <option value="pooja"><?php echo esc_html($t['cat_pooja']); ?></option>
        <option value="concert"><?php echo esc_html($t['cat_concert']); ?></option>
        <option value="workshop"><?php echo esc_html($t['cat_workshop']); ?></option>
        <option value="training"><?php echo esc_html($t['cat_training']); ?></option>
        <option value="function"><?php echo esc_html($t['cat_function']); ?></option>
      </select>
    </div>
    <div id="actContent-up">
      <?php if (empty($items)) : ?>
        <div class="noticebox"><svg class="ic" aria-hidden="true"><use href="#i-info"/></svg><span><?php echo esc_html($t['actNoUpcoming']); ?></span></div>
      <?php else : ?>
        <div class="ap-list">
          <?php foreach ($items as $act) :
              $start_ts   = strtotime($act['start'] . ' 00:00:00 UTC') ?: $today_ts;
              $days_ahead = (int) ceil(($start_ts - $today_ts) / 86400);
              $days_text  = ($days_ahead <= 0) ? $t['today'] : str_replace('{n}', (string) $days_ahead, $t['inNDays']);
              $cat_lbl    = mb_strtoupper($t['cat_' . $act['cat']] ?? $act['cat'], 'UTF-8');
          ?>
            <div class="ap-row clickcard" data-act="act-open" data-id="<?php echo esc_attr($act['id']); ?>" role="button" tabindex="0" aria-label="<?php echo esc_attr($t['details'] . ' — ' . $act['title']); ?>">
              <button type="button" class="ap-poster" data-act="act-poster" data-id="<?php echo esc_attr($act['id']); ?>" aria-label="<?php echo esc_attr($t['viewPoster'] . ': ' . $act['title']); ?>">
                <?php if ($act['poster'] !== '') : ?>
                  <img src="<?php echo esc_url($act['poster']); ?>" alt="<?php echo esc_attr($act['title']); ?>" loading="lazy" decoding="async">
                <?php else : ?>
                  <span data-act-poster="<?php echo esc_attr($act['cat'] . '|' . $act['seed']); ?>"></span>
                  <span class="pt"><?php echo esc_html($t['posterTbc']); ?></span>
                <?php endif; ?>
              </button>
              <div class="ap-main">
                <h4 class="ap-title"><?php echo esc_html($act['title']); ?></h4>
                <div class="ap-meta">
                  <span class="ap-date"><?php echo esc_html($fmt_date($act['start'])); ?></span>
                  <span class="ap-cat"><?php echo esc_html($cat_lbl); ?></span>
                  <?php if ($act['demo']) : ?>
                    <span class="ar-demo-chip"><?php echo esc_html($t['actDemoChip']); ?></span>
                  <?php endif; ?>
                </div>
              </div>
              <div class="ap-side">
                <span class="ap-count" data-start="<?php echo esc_attr($act['start']); ?>"><?php echo esc_html($days_text); ?></span>
                <div class="ap-actions">
                  <a href="<?php echo esc_url($act['icsUrl']); ?>" download="AAMET-activity-<?php echo esc_attr($act['id']); ?>.ics" class="btn btn-alt btn-sm" data-act="act-ics" data-id="<?php echo esc_attr($act['id']); ?>" aria-label="<?php echo esc_attr($t['addToCal'] . ' — ' . $act['title']); ?>">
                    <svg class="ic" aria-hidden="true"><use href="#i-cal"/></svg> <?php echo esc_html($t['addToCal']); ?>
                  </a>
                  <button type="button" class="btn btn-navy btn-sm" data-act="act-open" data-id="<?php echo esc_attr($act['id']); ?>" aria-label="<?php echo esc_attr($t['details'] . ' — ' . $act['title']); ?>"><?php echo esc_html($t['details']); ?></button>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

  <?php else : ?>
    <?php if ($show_search || $show_cat_flt) : ?>
    <div class="act-searchbar">
      <?php if ($show_search) : ?>
      <div class="searchline">
        <input type="search" id="actSearch-past" data-on="act-q" placeholder="<?php echo esc_attr($t['searchActPh']); ?>" aria-label="<?php echo esc_attr($t['searchActPh']); ?>">
        <span class="count" id="actCount-past"><?php echo esc_html(count($items) . ' ' . $t['actRecordedWord']); ?></span>
      </div>
      <?php endif; ?>
      <?php if ($show_cat_flt) : ?>
      <select class="act-select" id="actCat-past" data-on="act-cat" aria-label="<?php echo esc_attr($t['category']); ?>">
        <option value="all"><?php echo esc_html($t['allCategories']); ?></option>
        <option value="pooja"><?php echo esc_html($t['cat_pooja']); ?></option>
        <option value="concert"><?php echo esc_html($t['cat_concert']); ?></option>
        <option value="workshop"><?php echo esc_html($t['cat_workshop']); ?></option>
        <option value="training"><?php echo esc_html($t['cat_training']); ?></option>
        <option value="function"><?php echo esc_html($t['cat_function']); ?></option>
      </select>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <div id="actContent-past">
      <?php if (empty($items)) : ?>
        <div class="noticebox"><svg class="ic" aria-hidden="true"><use href="#i-info"/></svg><span><?php echo esc_html($t['actNoPast']); ?></span></div>
      <?php else :
          $years = [];
          foreach ($items as $act) {
              $yr = substr($act['start'], 0, 4);
              if (!isset($years[$yr])) {
                  $years[$yr] = [];
              }
              $years[$yr][] = $act;
          }
          krsort($years);
      ?>
        <div class="act-years-wrap">
          <?php foreach ($years as $yr => $yr_items) : ?>
            <div class="act-year-group">
              <h3 class="act-year-title blk"><?php echo esc_html($yr); ?></h3>
              <div class="grid g3">
                <?php foreach ($yr_items as $act) :
                    $cat_lbl = $t['cat_' . $act['cat']] ?? ucfirst($act['cat']);
                    $img_src = $act['cover'] ?: $act['poster'];
                ?>
                  <div class="card clickcard" data-act="act-open" data-id="<?php echo esc_attr($act['id']); ?>" role="button" tabindex="0" aria-label="<?php echo esc_attr($t['details'] . ' — ' . $act['title']); ?>">
                    <div class="art" data-act-art="<?php echo esc_attr($act['cat'] . '|' . $act['seed']); ?>">
                      <?php if ($img_src !== '') : ?>
                        <img src="<?php echo esc_url($img_src); ?>" alt="<?php echo esc_attr($act['title']); ?>" loading="lazy" decoding="async">
                      <?php endif; ?>
                    </div>
                    <div class="body">
                      <h4 style="font:700 1rem var(--serif);color:var(--text-heading);margin:0 0 .3rem"><?php echo esc_html($act['title']); ?></h4>
                      <div class="ap-meta" style="margin-bottom:.4rem">
                        <span class="ap-date"><?php echo esc_html($fmt_date($act['start'])); ?></span>
                        <span class="ap-cat"><?php echo esc_html($cat_lbl); ?></span>
                      </div>
                      <?php if ($act['albumUrl'] !== '') : ?>
                        <div class="ap-meta" style="font:600 .76rem var(--sans);color:var(--text-link);margin-bottom:.4rem">
                          <?php
                          $m_txt = $act['photos'] . ' ' . $t['photos'];
                          if ($act['videos'] > 0) {
                              $m_txt .= ' · ' . $act['videos'] . ' ' . $t['videos'];
                          }
                          echo esc_html($m_txt);
                          ?>
                        </div>
                        <div class="ap-actions" style="margin-top:auto">
                          <a href="<?php echo esc_url($act['albumUrl']); ?>" class="btn btn-navy btn-sm"><?php echo esc_html($t['viewPhotos']); ?> →</a>
                        </div>
                      <?php else : ?>
                        <div class="ap-actions" style="margin-top:auto">
                          <button type="button" class="btn btn-alt btn-sm" data-act="act-open" data-id="<?php echo esc_attr($act['id']); ?>"><?php echo esc_html($t['details']); ?></button>
                        </div>
                      <?php endif; ?>
                      <?php if ($act['demo']) : ?>
                        <div class="ap-meta" style="margin-top:.4rem"><span class="ar-demo-chip"><?php echo esc_html($t['actDemoChip']); ?></span></div>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
