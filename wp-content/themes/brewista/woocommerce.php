<?php
/**
 * WooCommerce Wrapper Template for Brewista.
 */
if (!defined('ABSPATH')) {
    exit;
}

get_header();

$crumbs = [];
if (function_exists('is_shop') && is_shop()) {
    $crumbs[] = ['label' => 'Cửa hàng'];
} elseif (function_exists('is_product_taxonomy') && is_product_taxonomy()) {
    $crumbs[] = ['label' => 'Cửa hàng', 'url' => brewista_page_url('shop')];
    $term     = get_queried_object();
    if ($term && !is_wp_error($term) && !empty($term->name)) {
        $crumbs[] = ['label' => $term->name];
    }
} elseif (function_exists('is_product') && is_product()) {
    $crumbs[] = ['label' => 'Cửa hàng', 'url' => brewista_page_url('shop')];
    $crumbs[] = ['label' => get_the_title()];
}
?>
<main id="main-content" class="wrap section-page woo-page">
  <?php
  if (!empty($crumbs)) {
      brewista_render_breadcrumbs($crumbs);
  }
  if (function_exists('woocommerce_content')) {
      woocommerce_content();
  }
  ?>
</main>
<?php get_footer();
