<?php
/**
 * Render callback for aamet/explorer.
 * Supports trilingual node titles (title_en/title_ta/title_hi with EN fallback),
 * ?folder=<key> deep-linking, suffixed per-panel IDs, and reference reader/audio modal.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$lang      = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';
$title     = !empty($attributes['title']) ? $attributes['title'] : 'Explorer';
$root_lbl  = isset($attributes['rootLabel']) ? (string) $attributes['rootLabel'] : '';
$panel_key     = !empty($attributes['panelKey']) ? sanitize_key($attributes['panelKey']) : 'explorer';
$explorer_attr = !empty($attributes['explorer']) ? sanitize_key($attributes['explorer']) : $panel_key;
$source        = !empty($attributes['source']) ? $attributes['source'] : 'cpt';
$open_btn_cls  = !empty($attributes['openBtnClass']) ? sanitize_html_class($attributes['openBtnClass']) : 'btn-navy';

$tree = [];
if ($source !== 'json' && function_exists('aamet_build_explorer_tree')) {
    $tree = aamet_build_explorer_tree($explorer_attr);
}
if (empty($tree)) {
    $raw  = !empty($attributes['data']) ? $attributes['data'] : '';
    $tree = json_decode((string) $raw, true);
}

if (!is_array($tree) || empty($tree)) {
    $tree = [];
}

$localize_tree = static function ($nodes) use (&$localize_tree, $lang) {
    $out = [];
    foreach ($nodes as $n) {
        if (!is_array($n)) {
            continue;
        }
        $node_title = $n['title'] ?? '';
        if ($lang === 'ta' && !empty($n['title_ta'])) {
            $node_title = $n['title_ta'];
        } elseif ($lang === 'hi' && !empty($n['title_hi'])) {
            $node_title = $n['title_hi'];
        } elseif (!empty($n['title_en'])) {
            $node_title = $n['title_en'];
        }
        $copy = $n;
        $copy['title'] = (string) $node_title;
        if (!empty($n['children']) && is_array($n['children'])) {
            $copy['children'] = $localize_tree($n['children']);
        }
        $out[] = $copy;
    }
    return $out;
};

$loc_tree = $localize_tree($tree);

$str_all = [
    'en' => [
        'back'           => '← Back',
        'arOpenFolder'   => 'Open folder',
        'arRead'         => 'Read',
        'arSearchFolder' => 'Search within folder',
        'arDemoFolder'   => 'Demo folder — contents from the Trust [TBC]',
        'arTbcText'      => '[TBC — original text will be published by the Trust]',
        'libEmptyFolder' => 'This folder is empty — contents from the Trust [TBC]',
        'noMatches'      => 'No matches — try another spelling.',
        'folder'         => 'folder',
        'folders'        => 'folders',
        'document'       => 'document',
        'documents'      => 'documents',
        'pages'          => 'pages',
        'items'          => 'items',
        'audio'          => 'audio',
        'listen'         => 'Listen',
        'audioPending'   => 'Audio will be published by the Trust.',
        'video'          => 'video',
        'videos'         => 'videos',
        'watchBtn'       => 'Watch',
        'videoPending'   => 'Video will be published by the Trust',
        'tbc'            => '[TBC]',
        'loadmore'       => 'Load more',
    ],
    'ta' => [
        'back'           => '← பின்செல்',
        'arOpenFolder'   => 'கோப்புறையைத் திற',
        'arRead'         => 'படிக்க',
        'arSearchFolder' => 'கோப்புறையினுள் தேட',
        'arDemoFolder'   => 'மாதிரி கோப்புறை — அறக்கட்டளையிடமிருந்து ஆவணங்கள் [TBC]',
        'arTbcText'      => '[TBC — அசல் உரை அறக்கட்டளையால் வெளியிடப்படும்]',
        'libEmptyFolder' => 'இந்தக் கோப்புறை காலியாக உள்ளது — உள்ளடக்கங்கள் அறக்கட்டளையிடமிருந்து [TBC]',
        'noMatches'      => 'பொருத்தம் இல்லை — வேறு எழுத்துப்பிழை முயற்சிக்கவும்.',
        'folder'         => 'கோப்புறை',
        'folders'        => 'கோப்புறைகள்',
        'document'       => 'ஆவணம்',
        'documents'      => 'ஆவணங்கள்',
        'pages'          => 'பக்கங்கள்',
        'items'          => 'உருப்படிகள்',
        'audio'          => 'ஒலிப்பதிவு',
        'listen'         => 'கேளுங்கள்',
        'audioPending'   => 'ஒலிப்பதிவு அறக்கட்டளையால் வெளியிடப்படும்.',
        'video'          => 'காணொளி',
        'videos'         => 'காணொளிகள்',
        'watchBtn'       => 'பார்',
        'videoPending'   => 'காணொளி அறக்கட்டளையால் விரைவில் வெளியிடப்படும்',
        'tbc'            => '[TBC]',
        'loadmore'       => 'மேலும் ஏற்றுக',
    ],
    'hi' => [
        'back'           => '← वापस',
        'arOpenFolder'   => 'फ़ोल्डर खोलें',
        'arRead'         => 'पढ़ें',
        'arSearchFolder' => 'फ़ोल्डर में खोजें',
        'arDemoFolder'   => 'डेमो फ़ोल्डर — ट्रस्ट से सामग्री [TBC]',
        'arTbcText'      => '[TBC — मूल पाठ ट्रस्ट द्वारा प्रकाशित किया जाएगा]',
        'libEmptyFolder' => 'यह फ़ोल्डर खाली है — ट्रस्ट से सामग्री [TBC]',
        'noMatches'      => 'कोई मिलान नहीं — दूसरी वर्तनी आज़माएँ।',
        'folder'         => 'फ़ोल्डर',
        'folders'        => 'फ़ोल्डर',
        'document'       => 'दस्तावेज़',
        'documents'      => 'दस्तावेज़',
        'pages'          => 'पृष्ठ',
        'items'          => 'आइटम',
        'audio'          => 'ऑडियो',
        'listen'         => 'सुनें',
        'audioPending'   => 'ऑडियो ट्रस्ट द्वारा प्रकाशित किया जाएगा।',
        'video'          => 'वीडियो',
        'videos'         => 'वीडियो',
        'watchBtn'       => 'देखें',
        'videoPending'   => 'वीडियो ट्रस्ट द्वारा शीघ्र प्रकाशित किया जाएगा',
        'tbc'            => '[TBC]',
        'loadmore'       => 'और देखें',
    ],
];
$t = $str_all[$lang] ?? $str_all['en'];

$default_folder = !empty($attributes['defaultFolder']) ? sanitize_text_field((string) $attributes['defaultFolder']) : '';
$show_search    = !isset($attributes['showSearch']) || (bool) $attributes['showSearch'];
$folder_param   = isset($_GET['folder']) ? sanitize_text_field(wp_unslash($_GET['folder'])) : $default_folder;
$wrapper_attrs  = get_block_wrapper_attributes(['class' => 'ar-folder-view']);
?>
<div <?php echo $wrapper_attrs; ?>
     data-aamet-explorer
     data-panel-key="<?php echo esc_attr($panel_key); ?>"
     data-open-btn-class="<?php echo esc_attr($open_btn_cls); ?>"
     data-root-label="<?php echo esc_attr($root_lbl); ?>"
     data-title="<?php echo esc_attr($title); ?>"
     data-initial-folder="<?php echo esc_attr($folder_param); ?>"
     data-show-search="<?php echo $show_search ? '1' : '0'; ?>"
     data-i18n="<?php echo esc_attr(wp_json_encode($t)); ?>"
     data-tree="<?php echo esc_attr(wp_json_encode($loc_tree)); ?>">
</div>
