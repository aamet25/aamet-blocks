<?php
/**
 * Render callback for aamet/donate-tabs (auto-detects active tab from current page).
 *
 * @package AAMET_Blocks
 */

if (!defined('ABSPATH')) {
    exit;
}

$lang  = function_exists('aamet_current_lang') ? aamet_current_lang() : 'en';
$f_str = function_exists('aamet_food_strings') ? aamet_food_strings($lang) : ['tabMoney' => 'Donate Money', 'tabFood' => 'Donate Food'];
$p_str = function_exists('aamet_pooja_strings') ? aamet_pooja_strings($lang) : ['tabPooja' => 'Donate Pooja items'];

$active = isset($attributes['active']) ? (string) $attributes['active'] : '';
if (!in_array($active, ['money', 'food', 'pooja'], true)) {
    $slug = '';
    if (is_singular()) {
        $post = get_queried_object();
        if ($post instanceof WP_Post) {
            $slug = (string) $post->post_name;
        }
    }
    if (strpos($slug, 'food') === 0) {
        $active = 'food';
    } elseif (strpos($slug, 'pooja') === 0) {
        $active = 'pooja';
    } else {
        $active = 'money';
    }
}

$parent_slug = $lang === 'en' ? 'donate' : ('donate-' . $lang);
$money_pg    = get_page_by_path($parent_slug);
$money_url   = ($money_pg instanceof WP_Post) ? get_permalink($money_pg->ID) : home_url($lang === 'en' ? '/donate/' : "/{$lang}/{$parent_slug}/");
$food_path   = $parent_slug . '/' . ($lang === 'en' ? 'food' : "food-{$lang}");
$food_pg     = get_page_by_path($food_path);
$food_url    = ($food_pg instanceof WP_Post) ? get_permalink($food_pg->ID) : home_url($lang === 'en' ? '/donate/food/' : "/{$lang}/{$food_path}/");
$pooja_path  = $parent_slug . '/' . ($lang === 'en' ? 'pooja-items' : "pooja-items-{$lang}");
$pooja_pg    = get_page_by_path($pooja_path);
$pooja_url   = ($pooja_pg instanceof WP_Post) ? get_permalink($pooja_pg->ID) : home_url($lang === 'en' ? '/donate/pooja-items/' : "/{$lang}/{$pooja_path}/");

$wrapper_attrs = get_block_wrapper_attributes(['class' => 'dn-tabs-bar']);
?>
<div <?php echo $wrapper_attrs; ?>>
  <div class="wrap">
    <nav class="tabs dn-tabs" aria-label="Donate options">
      <a class="tab" href="<?php echo esc_url($money_url); ?>" aria-selected="<?php echo $active === 'money' ? 'true' : 'false'; ?>"><?php echo esc_html($f_str['tabMoney']); ?></a>
      <a class="tab" href="<?php echo esc_url($food_url); ?>" aria-selected="<?php echo $active === 'food' ? 'true' : 'false'; ?>"><?php echo esc_html($f_str['tabFood']); ?></a>
      <a class="tab" href="<?php echo esc_url($pooja_url); ?>" aria-selected="<?php echo $active === 'pooja' ? 'true' : 'false'; ?>"><?php echo esc_html($p_str['tabPooja']); ?></a>
    </nav>
  </div>
</div>
