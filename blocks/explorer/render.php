<?php
/**
 * Render callback for aamet/explorer.
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$title = !empty($attributes['title']) ? $attributes['title'] : 'Explorer';
$raw   = !empty($attributes['data']) ? $attributes['data'] : '';
$tree  = json_decode((string) $raw, true);

if (!is_array($tree) || empty($tree)) {
    $tree = [
        [
            'id'       => 'tamil-music',
            'type'     => 'folder',
            'title'    => 'Tamil Music Works',
            'demo'     => true,
            'children' => [
                ['id' => 'tm-1', 'type' => 'doc', 'title' => 'Tevaram Pann Isai Collection', 'pages' => 12, 'demo' => true],
                ['id' => 'tm-2', 'type' => 'doc', 'title' => 'Thiruppugazh Chhandam Notes', 'pages' => 8, 'demo' => true],
            ],
        ],
        [
            'id'       => 'sanskrit-works',
            'type'     => 'folder',
            'title'    => 'Sanskrit Musical Works',
            'demo'     => true,
            'children' => [
                ['id' => 'sk-1', 'type' => 'doc', 'title' => 'Sangita Ratnakara Study Guide', 'pages' => 10, 'demo' => true],
            ],
        ],
    ];
}

$wrapper_attrs = get_block_wrapper_attributes(['class' => 'ar-folder-view']);
?>
<div <?php echo $wrapper_attrs; ?>
     data-aamet-explorer
     data-title="<?php echo esc_attr($title); ?>"
     data-tree="<?php echo esc_attr(wp_json_encode($tree)); ?>">
</div>
