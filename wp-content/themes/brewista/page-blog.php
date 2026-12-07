<?php
/**
 * Template Name: Brewista Blog
 */
get_header();
$is_owner   = current_user_can('manage_options');
$blog_posts = get_posts([
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => 24,
    'orderby'        => 'date',
    'order'          => 'DESC',
]);

$cat_list = [];
foreach ($blog_posts as $bp) {
    foreach (get_the_category($bp->ID) as $c) {
        $cat_list[$c->slug] = $c->name;
    }
}
?>
<main id="main-content" class="wrap section-page">
  <?php brewista_render_breadcrumbs([['label' => 'Blog & Kiến thức Cà phê']]); ?>

  <div class="page-hero">
    <div class="page-hero-copy">
      <p class="eyebrow">Tạp chí Cà phê</p>
      <h1>Blog &amp; Kiến thức Cà phê</h1>
      <p class="lead">Chia sẻ kinh nghiệm chọn hạt, công thức pha chế tại nhà và câu chuyện từ xưởng rang.</p>
    </div>
    <?php if ($is_owner) : ?>
      <div class="page-hero-actions">
        <a class="btn" href="<?php echo esc_url(add_query_arg('tab', 'owner', brewista_page_url('tai-khoan'))); ?>#owner-tab=blog">+ Viết bài Blog mới</a>
      </div>
    <?php endif; ?>
  </div>

  <?php if (!empty($cat_list)) : ?>
    <div class="filter-pills" id="blog-cat-pills" role="group" aria-label="Lọc chuyên mục bài viết">
      <button type="button" class="pill active" data-blog-cat="all">Tất cả</button>
      <?php foreach ($cat_list as $slug => $name) : ?>
        <button type="button" class="pill" data-blog-cat="<?php echo esc_attr($slug); ?>"><?php echo esc_html($name); ?></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (empty($blog_posts) && !$is_owner) : ?>
    <?php echo brewista_render_customer_empty_state('blog'); ?>
  <?php else : ?>
    <div class="blog-grid" id="blog-grid">
      <?php if (empty($blog_posts)) : ?>
        <?php for ($i = 0; $i < 3; $i++) : ?>
          <div class="blog-card blog-card-empty">
            <div class="blog-thumb-empty"><?php echo brewista_icon('cup'); ?><span>Ô trống bài viết</span></div>
            <div class="blog-body">
              <small class="blog-date">Chưa có bài viết</small>
              <h3>Bài viết sắp ra mắt</h3>
              <p>Chủ quán có thể vào mục Quản lý Blog để đăng bài viết mới một cách nhanh chóng.</p>
            </div>
          </div>
        <?php endfor; ?>
      <?php else : ?>
        <?php foreach ($blog_posts as $bp) :
            $cover = (string) get_post_meta($bp->ID, '_brewista_cover_url', true);
            if (!$cover && has_post_thumbnail($bp->ID)) {
                $cover = (string) get_the_post_thumbnail_url($bp->ID, 'medium_large');
            }
            $cats      = get_the_category($bp->ID);
            $cat_slugs = implode(' ', wp_list_pluck($cats, 'slug'));
            $cat_label = !empty($cats) ? $cats[0]->name : 'Tin tức';
            ?>
          <article class="blog-card" data-blog-cats="<?php echo esc_attr($cat_slugs); ?>">
            <a class="blog-thumb" href="<?php echo esc_url(get_permalink($bp->ID)); ?>" aria-label="<?php echo esc_attr('Đọc bài: ' . $bp->post_title); ?>">
              <?php if ($cover) : ?>
                <img src="<?php echo esc_url($cover); ?>" alt="<?php echo esc_attr($bp->post_title); ?>" loading="lazy">
              <?php else : ?>
                <div class="blog-thumb-empty"><?php echo brewista_icon('cup'); ?></div>
              <?php endif; ?>
            </a>
            <div class="blog-body">
              <div class="blog-meta">
                <span class="badge-cat"><?php echo esc_html($cat_label); ?></span>
                <small class="blog-date"><?php echo esc_html(get_the_date('d/m/Y', $bp->ID)); ?></small>
              </div>
              <h3><a href="<?php echo esc_url(get_permalink($bp->ID)); ?>"><?php echo esc_html($bp->post_title); ?></a></h3>
              <p><?php echo esc_html(wp_trim_words($bp->post_excerpt ?: wp_strip_all_tags($bp->post_content), 24)); ?></p>
              <a class="read-more" href="<?php echo esc_url(get_permalink($bp->ID)); ?>">Đọc tiếp &rarr;</a>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</main>
<?php get_footer(); ?>
