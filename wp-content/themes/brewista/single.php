<?php
/**
 * Single Blog Post Template.
 */
get_header();
$blog_url = brewista_page_url('blog');
?>
<main id="main-content" class="wrap page">
  <?php if (have_posts()) : while (have_posts()) : the_post();
      $cover = (string) get_post_meta(get_the_ID(), '_brewista_cover_url', true);
      if (!$cover && has_post_thumbnail()) {
          $cover = (string) get_the_post_thumbnail_url(get_the_ID(), 'large');
      }
      brewista_render_breadcrumbs([
          ['label' => 'Blog Cà phê', 'url' => $blog_url],
          ['label' => get_the_title()],
      ]);
      ?>
    <a class="back-link" href="<?php echo esc_url($blog_url); ?>">&larr; Quay lại Blog</a>
    <article <?php post_class('entry single-article'); ?>>
      <p class="eyebrow"><?php echo esc_html(get_the_date('d/m/Y')); ?></p>
      <h1><?php the_title(); ?></h1>
      <?php if ($cover) : ?>
        <div class="single-cover"><img src="<?php echo esc_url($cover); ?>" alt="<?php the_title_attribute(); ?>"></div>
      <?php endif; ?>
      <div class="content"><?php the_content(); ?></div>
    </article>
  <?php endwhile; endif; ?>
</main>
<?php get_footer(); ?>
