<?php
/**
 * Search Results Template (Products + Blog Posts).
 */
get_header();
$q = trim(get_search_query());
$q_lower = mb_strtolower($q);

$matched_products = [];
if ($q !== '') {
    foreach (brewista_get_products(-1) as $p) {
        $haystack = mb_strtolower($p['name'] . ' ' . $p['category_label'] . ' ' . $p['roast_label'] . ' ' . $p['notes'] . ' ' . $p['description']);
        if (mb_strpos($haystack, $q_lower) !== false) {
            $matched_products[] = $p;
        }
    }
}
?>
<main id="main-content" class="wrap section-page">
  <?php brewista_render_breadcrumbs([['label' => 'Tìm kiếm']]); ?>

  <div class="page-hero">
    <div class="page-hero-copy">
      <p class="eyebrow">Tìm kiếm</p>
      <h1><?php echo $q !== '' ? 'Kết quả cho: "' . esc_html($q) . '"' : 'Tìm kiếm sản phẩm &amp; bài viết'; ?></h1>
      <p class="lead">Tìm nhanh hạt cà phê rang mộc, hương vị yêu thích hoặc bài viết hướng dẫn pha chế.</p>
    </div>
  </div>

  <form role="search" method="get" class="search-page-form" action="<?php echo esc_url(home_url('/')); ?>">
    <label class="screen-reader-text" for="page-search-input">Từ khóa tìm kiếm</label>
    <input type="search" id="page-search-input" name="s" value="<?php echo esc_attr($q); ?>" placeholder="Nhập tên hạt cà phê, hương vị hoặc bài viết..." required>
    <button type="submit" class="btn">Tìm kiếm</button>
  </form>

  <?php if (!empty($matched_products)) : ?>
    <section class="search-sec">
      <h2>Sản phẩm hạt cà phê (<?php echo count($matched_products); ?>)</h2>
      <div class="shop-grid">
        <?php foreach ($matched_products as $p) :
            $p_json = brewista_product_json($p);
            ?>
          <article class="card shop-card">
            <a class="pic js-quick-view" href="<?php echo esc_url($p['url']); ?>" data-product="<?php echo $p_json; ?>">
              <?php if (!empty($p['image_url'])) : ?>
                <img src="<?php echo esc_url($p['image_url']); ?>" alt="<?php echo esc_attr($p['name']); ?>" loading="lazy">
              <?php else : ?>
                <div class="empty-frame small"><?php echo brewista_icon('cup'); ?><span>Chưa có ảnh</span></div>
              <?php endif; ?>
            </a>
            <div class="b">
              <span class="badge-cat"><?php echo esc_html($p['category_label']); ?> · <?php echo esc_html($p['weight']); ?></span>
              <h3><a class="js-quick-view" href="<?php echo esc_url($p['url']); ?>" data-product="<?php echo $p_json; ?>"><?php echo esc_html($p['name']); ?></a></h3>
              <div class="price"><?php echo wp_kses_post($p['price_html']); ?></div>
              <div class="card-actions card-hover-cta">
                <?php echo brewista_render_product_action($p); ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if (have_posts()) : ?>
    <section class="search-sec">
      <h2>Bài viết &amp; Trang</h2>
      <div class="blog-grid">
        <?php while (have_posts()) : the_post(); ?>
          <article class="blog-card">
            <div class="blog-body">
              <small class="blog-date"><?php echo esc_html(get_the_date('d/m/Y')); ?></small>
              <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
              <p><?php echo esc_html(wp_trim_words(get_the_excerpt() ?: wp_strip_all_tags(get_the_content()), 22)); ?></p>
              <a class="read-more" href="<?php the_permalink(); ?>">Xem chi tiết &rarr;</a>
            </div>
          </article>
        <?php endwhile; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if (empty($matched_products) && !have_posts()) : ?>
    <div class="empty-state-box">
      <div class="empty-state-icon"><?php echo brewista_icon('search'); ?></div>
      <h3>Không tìm thấy kết quả phù hợp</h3>
      <p>Hãy thử từ khóa khác như "Arabica", "Robusta", "Espresso" hoặc xem toàn bộ cửa hàng.</p>
      <div class="empty-state-actions">
        <a class="btn" href="<?php echo esc_url(brewista_page_url('shop')); ?>">Xem Cửa hàng</a>
        <a class="btn light" href="<?php echo esc_url(brewista_page_url('menu')); ?>">Xem Thực đơn</a>
      </div>
    </div>
  <?php endif; ?>
</main>
<?php get_footer(); ?>
