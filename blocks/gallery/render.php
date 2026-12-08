<?php
/**
 * Render callback for aamet/gallery (reads aamet_album CPT directly via WP_Query).
 * Variants: drill (full Year/Month/Event drill-down) | home-albums (3 whole-card links on Home S5/S9)
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$variant     = isset($attributes['variant']) ? sanitize_key((string) $attributes['variant']) : 'drill';
$default_cat = isset($attributes['defaultCategory']) ? sanitize_key((string) $attributes['defaultCategory']) : 'all';
$limit       = isset($attributes['limit']) ? max(1, min(3, (int) $attributes['limit'])) : 3;
$lang        = aamet_current_lang();

if ($variant === 'home-albums') {
    $cats = [
        ['id' => 'pooja', 'title' => aamet_pick_lang(['en' => 'Guru Pooja / Swathi Pooja', 'ta' => 'குரு பூஜை / ஸ்வாதி பூஜை', 'hi' => 'गुरु पूजा / स्वाति पूजा'], $lang), 'h1' => '#7A1F2B', 'h2' => '#D9A62E'],
        ['id' => 'govt',  'title' => aamet_pick_lang(['en' => 'Government Functions', 'ta' => 'அரசு விழாக்கள்', 'hi' => 'सरकारी कार्यक्रम'], $lang), 'h1' => '#14265C', 'h2' => '#1E4FA3'],
        ['id' => 'local', 'title' => aamet_pick_lang(['en' => 'Local Functions', 'ta' => 'உள்ளூர் விழாக்கள்', 'hi' => 'स्थानीय कार्यक्रम'], $lang), 'h1' => '#0E5548', 'h2' => '#1E8FA3'],
    ];
    $cats = array_slice($cats, 0, $limit);
    $pending_lbl   = aamet_pick_lang(['en' => 'Photo pending · [TBC]', 'ta' => 'புகைப்படம் வரவுள்ளது · [TBC]', 'hi' => 'फ़ोटो प्रतीक्षित · [TBC]'], $lang);
    $open_lbl      = aamet_pick_lang(['en' => 'Open album', 'ta' => 'ஆல்பத்தைத் திற', 'hi' => 'एल्बम खोलें'], $lang);
    $wrapper_attrs = get_block_wrapper_attributes(['class' => 'grid g3']);
    ?>
    <div <?php echo $wrapper_attrs; ?>>
      <?php foreach ($cats as $i => $c) :
        $href = add_query_arg('cat', $c['id'], home_url('/gallery/'));
        $cat_cover = '';
        $cat_albums = get_posts([
            'post_type'      => 'aamet_album',
            'post_status'    => 'publish',
            'post_parent'    => 0,
            'posts_per_page' => 1,
            'meta_key'       => '_aamet_album_date',
            'orderby'        => ['menu_order' => 'ASC', 'meta_value' => 'DESC', 'ID' => 'DESC'],
            'meta_query'     => [['key' => '_aamet_album_cat', 'value' => $c['id']]],
        ]);
        if (!empty($cat_albums)) {
            $ap_id = (int) $cat_albums[0]->ID;
            $cat_cover = get_the_post_thumbnail_url($ap_id, 'large') ?: '';
            if ($cat_cover === '') {
                $pr = (string) get_post_meta($ap_id, '_aamet_photo_ids', true);
                $pids = array_values(array_filter(array_map('absint', explode(',', $pr))));
                if (!empty($pids)) {
                    $cat_cover = wp_get_attachment_image_url($pids[0], 'large') ?: '';
                }
            }
        }
      ?>
        <a class="card clickcard" href="<?php echo esc_url($href); ?>">
          <div class="art">
            <?php if ($cat_cover !== '') : ?>
              <img src="<?php echo esc_url($cat_cover); ?>" alt="<?php echo esc_attr($c['title']); ?>" loading="lazy" decoding="async">
            <?php else : ?>
              <svg viewBox="0 0 400 250" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <defs><linearGradient id="ga<?php echo (int) $i; ?>" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="<?php echo esc_attr($c['h1']); ?>"/><stop offset="100%" stop-color="<?php echo esc_attr($c['h2']); ?>"/></linearGradient></defs>
                <rect width="400" height="250" fill="url(#ga<?php echo (int) $i; ?>)"/>
                <circle cx="330" cy="45" r="70" fill="#F0B429" fill-opacity="0.14"/>
                <circle cx="65" cy="215" r="85" fill="#ffffff" fill-opacity="0.08"/>
                <use href="#i-cam" x="152" y="77" width="96" height="96" fill="#ffffff" fill-opacity="0.24"/>
              </svg>
            <?php endif; ?>
          </div>
          <div class="body">
            <h3><?php echo esc_html($c['title']); ?></h3>
            <p><?php echo esc_html($pending_lbl); ?></p>
            <span class="go"><?php echo esc_html($open_lbl); ?> →</span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
    <?php
    return;
}

$q = new WP_Query([
    'post_type'      => 'aamet_album',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'meta_key'       => '_aamet_album_date',
    'orderby'        => ['menu_order' => 'ASC', 'meta_value' => 'DESC', 'ID' => 'DESC'],
    'no_found_rows'  => true,
]);

$albums = [];
if ($q->have_posts()) {
    while ($q->have_posts()) {
        $q->the_post();
        $pid       = get_the_ID();
        $parent_id = (int) wp_get_post_parent_id($pid);
        $title     = get_the_title();
        if ($lang === 'ta') {
            $title = get_post_meta($pid, '_aamet_title_ta', true) ?: $title;
        } elseif ($lang === 'hi') {
            $title = get_post_meta($pid, '_aamet_title_hi', true) ?: $title;
        }
        $photo_raw  = get_post_meta($pid, '_aamet_photo_ids', true);
        $photo_ids  = array_values(array_filter(array_map('absint', explode(',', (string) $photo_raw))));
        $photo_urls = [];
        foreach ($photo_ids as $aid) {
            $u = wp_get_attachment_url($aid);
            if ($u) $photo_urls[] = $u;
        }
        $video_urls = get_post_meta($pid, '_aamet_video_urls', true);
        if (!is_array($video_urls)) $video_urls = [];
        $seed_photos = (int) get_post_meta($pid, '_aamet_seed_photos', true);
        $seed_videos = (int) get_post_meta($pid, '_aamet_seed_videos', true);

        $thumb_url = get_the_post_thumbnail_url($pid, 'large') ?: '';
        $albums[] = [
            'id'        => 'album-' . $pid,
            'parentId'  => $parent_id > 0 ? ('album-' . $parent_id) : '',
            'slug'      => get_post_field('post_name', $pid),
            'title'     => $title,
            'date'      => get_post_meta($pid, '_aamet_album_date', true) ?: get_the_date('Y-m-d'),
            'cat'       => get_post_meta($pid, '_aamet_album_cat', true) ?: 'pooja',
            'photos'    => !empty($photo_urls) ? count($photo_urls) : $seed_photos,
            'videos'    => !empty($video_urls) ? count($video_urls) : $seed_videos,
            'photoUrls' => $photo_urls,
            'videoUrls' => array_values(array_filter($video_urls)),
            'cover'     => $thumb_url ?: (!empty($photo_urls) ? $photo_urls[0] : null),
            'demo'      => get_post_meta($pid, '_aamet_demo', true) === '1',
        ];
    }
    wp_reset_postdata();
}

$str_all = [
    'en' => [
        'gallery' => 'Gallery', 'allCats' => 'All categories',
        'pooja' => 'Guru Pooja / Swathi Pooja', 'govt' => 'Government Functions', 'local' => 'Local Functions',
        'back' => '← Back', 'openFolder' => 'Open folder', 'openAlbum' => 'Open album',
        'demoFolder' => 'Demo folder — contents from the Trust [TBC]', 'searchFolder' => 'Search within folder',
        'loadMore' => 'Load more', 'allShown' => 'All photos shown',
        'noMatches' => 'No matches — try another spelling.', 'noEvents' => 'No events here yet',
        'event' => 'event', 'eventsCount' => 'events', 'events' => 'events', 'child' => 'folder', 'children' => 'folders', 'photo' => 'photo', 'photos' => 'photos', 'video' => 'video', 'videos' => 'videos',
        'videoPending' => 'Video will be published by the Trust', 'photoOf' => 'photo {i} of {n}',
        'photosNote' => 'Real photographs will be supplied by the Trust; these are styled placeholders.', 'tbc' => '[TBC]',
        'months' => ['January','February','March','April','May','June','July','August','September','October','November','December'],
    ],
    'ta' => [
        'gallery' => 'படத்தொகுப்பு', 'allCats' => 'அனைத்து பிரிவுகள்',
        'pooja' => 'குரு பூஜை / ஸ்வாதி பூஜை', 'govt' => 'அரசு விழாக்கள்', 'local' => 'உள்ளூர் விழாக்கள்',
        'back' => '← பின்செல்', 'openFolder' => 'கோப்புறையைத் திற', 'openAlbum' => 'ஆல்பத்தைத் திற',
        'demoFolder' => 'மாதிரி கோப்புறை — அறக்கட்டளையிடமிருந்து ஆவணங்கள் [TBC]', 'searchFolder' => 'கோப்புறையினுள் தேட',
        'loadMore' => 'மேலும் ஏற்றுக', 'allShown' => 'அனைத்து படங்களும் காட்டப்பட்டன',
        'noMatches' => 'பொருத்தம் இல்லை — வேறு எழுத்துப்பிழை முயற்சிக்கவும்.', 'noEvents' => 'இங்கு இன்னும் நிகழ்வுகள் இல்லை',
        'event' => 'நிகழ்வு', 'eventsCount' => 'நிகழ்வுகள்', 'events' => 'நிகழ்வுகள்', 'child' => 'கோப்புறை', 'children' => 'கோப்புறைகள்', 'photo' => 'புகைப்படம்', 'photos' => 'புகைப்படங்கள்', 'video' => 'காணொளி', 'videos' => 'காணொளிகள்',
        'videoPending' => 'காணொளி அறக்கட்டளையால் விரைவில் வெளியிடப்படும்', 'photoOf' => 'படம் {i} / {n}',
        'photosNote' => 'உண்மையான புகைப்படங்கள் அறக்கட்டளையால் வழங்கப்படும்; இவை வடிவமைப்பு இடம்பிடிப்பிகள்.', 'tbc' => '[TBC]',
        'months' => ['ஜனவரி','பிப்ரவரி','மார்ச்','ஏப்ரல்','மே','ஜூன்','ஜூலை','ஆகஸ்ட்','செப்டம்பர்','அக்டோபர்','நவம்பர்','டிசம்பர்'],
    ],
    'hi' => [
        'gallery' => 'गैलरी', 'allCats' => 'सभी श्रेणियां',
        'pooja' => 'गुरु पूजा / स्वाति पूजा', 'govt' => 'सरकारी कार्यक्रम', 'local' => 'स्थानीय कार्यक्रम',
        'back' => '← वापस', 'openFolder' => 'फ़ोल्डर खोलें', 'openAlbum' => 'एल्बम खोलें',
        'demoFolder' => 'डेमो फ़ोल्डर — ट्रस्ट से सामग्री [TBC]', 'searchFolder' => 'फ़ोल्डर में खोजें',
        'loadMore' => 'और लोड करें', 'allShown' => 'सभी फ़ोटो दिखाई गईं',
        'noMatches' => 'कोई मिलान नहीं — दूसरी वर्तनी आज़माएँ।', 'noEvents' => 'यहाँ अभी कोई कार्यक्रम नहीं है',
        'event' => 'कार्यक्रम', 'eventsCount' => 'कार्यक्रम', 'events' => 'कार्यक्रम', 'child' => 'फ़ोल्डर', 'children' => 'फ़ोल्डर', 'photo' => 'तस्वीर', 'photos' => 'तस्वीरें', 'video' => 'वीडियो', 'videos' => 'वीडियो',
        'videoPending' => 'वीडियो ट्रस्ट द्वारा जल्द प्रकाशित किया जाएगा', 'photoOf' => 'तस्वीर {i} / {n}',
        'photosNote' => 'वास्तविक फ़ोटो ट्रस्ट द्वारा दिए जाएँगे; ये शैलीबद्ध प्लेसहोल्डर हैं।', 'tbc' => '[TBC]',
        'months' => ['जनवरी','फ़रवरी','मार्च','अप्रैल','मई','जून','जुलाई','अगस्त','सितम्बर','अक्टूबर','नवम्बर','दिसम्बर'],
    ],
];
$strings = isset($str_all[$lang]) ? $str_all[$lang] : $str_all['en'];
$base_url = home_url($lang === 'en' ? '/gallery/' : "/{$lang}/gallery-{$lang}/");
$req_cat = isset($_GET['cat']) ? sanitize_key(wp_unslash($_GET['cat'])) : ($default_cat !== 'all' ? $default_cat : '');
$req_album = isset($_GET['album']) ? sanitize_text_field(wp_unslash($_GET['album'])) : '';

$wrapper_attrs = get_block_wrapper_attributes(['class' => 'wrap']);
?>
<div <?php echo $wrapper_attrs; ?> data-aamet-gallery data-base-url="<?php echo esc_url($base_url); ?>" data-cat="<?php echo esc_attr($req_cat); ?>" data-album="<?php echo esc_attr($req_album); ?>" data-strings="<?php echo esc_attr(wp_json_encode($strings)); ?>" data-albums="<?php echo esc_attr(wp_json_encode($albums)); ?>"></div>
