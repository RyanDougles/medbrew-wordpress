<?php get_header(); ?>
<main id="main-content" class="wrap page">
<?php if (have_posts()) : while (have_posts()) : the_post(); ?>
  <article <?php post_class('entry'); ?>>
    <?php if (is_singular()) : ?>
      <h1><?php the_title(); ?></h1>
      <div class="content"><?php the_content(); ?></div>
    <?php else : ?>
      <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
      <div class="content"><?php the_excerpt(); ?></div>
    <?php endif; ?>
  </article>
<?php endwhile; the_posts_pagination(); if (is_single() && comments_open()) : comments_template(); endif; else : ?>
  <p>Không tìm thấy nội dung.</p>
<?php endif; ?>
</main>
<?php get_footer(); ?>
