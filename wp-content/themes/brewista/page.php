<?php
/**
 * Default Page Template (including WooCommerce Cart, Checkout, and My Account).
 */
if (!defined('ABSPATH')) {
    exit;
}

get_header();

$is_woo_page = (function_exists('is_cart') && is_cart())
    || (function_exists('is_checkout') && is_checkout())
    || (function_exists('is_account_page') && is_account_page());

$main_class = $is_woo_page ? 'wrap section-page woo-page' : 'wrap page';
?>
<main id="main-content" class="<?php echo esc_attr($main_class); ?>">
  <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <?php
    if ($is_woo_page && function_exists('brewista_render_breadcrumbs')) {
        brewista_render_breadcrumbs([['label' => get_the_title()]]);
    }
    ?>
    <article <?php post_class('entry'); ?>>
      <h1><?php the_title(); ?></h1>
      <div class="content"><?php the_content(); ?></div>
    </article>
  <?php endwhile; endif; ?>
</main>
<?php get_footer();
