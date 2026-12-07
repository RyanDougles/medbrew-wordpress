<?php
/**
 * Template Name: Brewista Shop
 */
get_header();
$products = brewista_get_products(-1);
$cats     = brewista_bean_categories();
$roasts   = brewista_roast_levels();
$is_owner = current_user_can('manage_options');
$init_cat = isset($_GET['cat']) ? sanitize_key(wp_unslash($_GET['cat'])) : 'all';
if ($init_cat !== 'all' && !isset($cats[$init_cat])) {
    $init_cat = 'all';
}
$visible_initial = 0;
$category_counts = array_count_values(array_column($products, 'category'));
foreach ($products as $p) {
    if ($init_cat === 'all' || $p['category'] === $init_cat) {
        $visible_initial++;
    }
}
?>
<main id="main-content" class="section-page">
  <section class="collection-hero">
    <div class="wrap collection-hero-in">
      <div class="collection-hero-copy">
        <p class="eyebrow">Hạt cà phê rang mới mỗi tuần</p>
        <h1>Cửa hàng Hạt Cà Phê</h1>
        <p class="lead">Chọn loại hạt cà phê yêu thích, xem độ rang, hương vị và đặt hàng giao tận nơi.</p>
      </div>
      <div class="collection-hero-actions page-hero-actions">
        <a class="btn light" href="<?php echo esc_url(add_query_arg('tab', 'track', brewista_page_url('tai-khoan'))); ?>">Theo dõi đơn hàng</a>
        <?php if ($is_owner) : ?>
          <a class="btn" href="<?php echo esc_url(add_query_arg('tab', 'owner', brewista_page_url('tai-khoan'))); ?>#owner-tab=products">+ Quản lý sản phẩm</a>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <div class="wrap section-page-body">
    <?php brewista_render_breadcrumbs([['label' => 'Cửa hàng Hạt Cà Phê']]); ?>

    <?php if (!empty($products)) : ?>
      <div class="shop-toolbar">
        <div class="filter-pills" id="shop-cat-pills" role="group" aria-label="Lọc theo loại hạt">
          <button type="button" class="pill <?php echo $init_cat === 'all' ? 'active' : ''; ?>" data-cat="all">Tất cả</button>
          <?php foreach ($cats as $k => $lbl) : ?>
            <?php if (empty($category_counts[$k])) continue; ?>
            <button type="button" class="pill <?php echo $init_cat === $k ? 'active' : ''; ?>" data-cat="<?php echo esc_attr($k); ?>"><?php echo esc_html($lbl); ?></button>
          <?php endforeach; ?>
        </div>
        <div class="shop-controls">
          <select id="shop-roast-filter" aria-label="Lọc theo độ rang">
            <option value="all">Tất cả độ rang</option>
            <?php foreach ($roasts as $k => $lbl) : ?>
              <option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($lbl); ?></option>
            <?php endforeach; ?>
          </select>
          <input type="search" id="shop-search" placeholder="Tìm tên hạt, hương vị..." aria-label="Tìm kiếm sản phẩm">
        </div>
      </div>
      <p class="shop-result-meta" id="shop-result-count" aria-live="polite">Hiển thị <strong><?php echo (int) $visible_initial; ?></strong> sản phẩm</p>
    <?php endif; ?>

    <?php if (empty($products) && !$is_owner) : ?>
      <?php echo brewista_render_customer_empty_state('shop'); ?>
    <?php else : ?>
      <div class="shop-grid" id="shop-grid" data-initial-cat="<?php echo esc_attr($init_cat); ?>">
        <?php if (empty($products)) : ?>
          <?php for ($i = 0; $i < 4; $i++) {
              echo brewista_render_empty_product_slot(true);
          } ?>
        <?php else : ?>
          <?php foreach ($products as $product_index => $p) :
              $hidden = ($init_cat !== 'all' && $p['category'] !== $init_cat) ? ' style="display:none"' : '';
              $p_json = brewista_product_json($p);
              ?>
            <article class="card shop-card" id="product-<?php echo (int) $p['id']; ?>"
              data-cat="<?php echo esc_attr($p['category']); ?>"
              data-roast="<?php echo esc_attr($p['roast']); ?>"
              data-search="<?php echo esc_attr(mb_strtolower($p['name'] . ' ' . $p['notes'] . ' ' . $p['category_label'])); ?>"<?php echo $hidden; ?>>
              <a class="pic js-quick-view" href="#product-<?php echo (int) $p['id']; ?>" data-product="<?php echo $p_json; ?>" aria-label="Xem chi tiết <?php echo esc_attr($p['name']); ?>">
                <?php if (!empty($p['image_url'])) : ?>
                  <?php echo brewista_product_image($p, 'medium_large', ['loading' => $product_index === 0 ? 'eager' : 'lazy']); ?>
                <?php else : ?>
                  <div class="empty-frame small">
                    <?php echo brewista_icon('cup'); ?>
                    <span>Chưa có ảnh</span>
                  </div>
                <?php endif; ?>
              </a>
              <div class="b">
                <span class="badge-cat"><?php echo esc_html($p['category_label']); ?> · <?php echo esc_html($p['weight']); ?></span>
                <h3><a class="js-quick-view" href="#product-<?php echo (int) $p['id']; ?>" data-product="<?php echo $p_json; ?>"><?php echo esc_html($p['name']); ?></a></h3>
                <p class="roast-line"><?php echo esc_html($p['roast_label']); ?></p>
                <?php if ($p['notes'] !== '') : ?>
                  <p class="notes-line">Hương vị: <?php echo esc_html($p['notes']); ?></p>
                <?php endif; ?>
                <?php if ($p['description'] !== '') : ?>
                  <p class="desc-line"><?php echo esc_html(wp_trim_words($p['description'], 16)); ?></p>
                <?php endif; ?>
                <div class="price"><?php echo wp_kses_post($p['price_html']); ?></div>
                <div class="card-actions card-hover-cta">
                  <?php echo brewista_render_product_action($p); ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div class="empty-state-box" id="shop-empty-filter" <?php echo $visible_initial > 0 ? 'hidden' : ''; ?>>
        <div class="empty-state-icon"><?php echo brewista_icon('search'); ?></div>
        <h3>Không tìm thấy sản phẩm phù hợp</h3>
        <p>Thử đổi từ khóa tìm kiếm hoặc đặt lại bộ lọc để xem tất cả hạt cà phê.</p>
        <div class="empty-state-actions">
          <a class="btn" id="shop-reset-filter" href="<?php echo esc_url(brewista_page_url('shop')); ?>">Xóa bộ lọc</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</main>
<?php get_footer(); ?>
