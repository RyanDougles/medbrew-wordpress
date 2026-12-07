<?php
/**
 * Template Name: Brewista Menu
 */
get_header();
$shop_url      = brewista_page_url('shop');
$is_owner      = current_user_can('manage_options');
$all_sections  = brewista_get_menu_sections(false);
$menu_sections = array_values(array_filter($all_sections, function ($sec) {
    return !empty($sec['items']);
}));
?>
<main id="main-content" class="wrap section-page">
  <?php brewista_render_breadcrumbs([['label' => 'Thực đơn Quán']]); ?>

  <div class="page-hero">
    <div class="page-hero-copy">
      <p class="eyebrow">Pha chế chuẩn vị mỗi ngày</p>
      <h1>Thực đơn Quán &amp; Pha chế</h1>
      <p class="lead">Thưởng thức tại quán hoặc mua hạt cà phê nguyên bản để tự pha tại nhà.</p>
    </div>
    <div class="page-hero-actions">
      <a class="btn" href="<?php echo esc_url($shop_url); ?>">Mua hạt cà phê</a>
      <?php if ($is_owner) : ?>
        <a class="btn light" href="<?php echo esc_url(add_query_arg('tab', 'owner', brewista_page_url('tai-khoan'))); ?>#owner-tab=menu">+ Quản lý Thực đơn</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if (empty($menu_sections)) : ?>
    <div class="empty-state-box">
      <div class="empty-state-icon"><?php echo brewista_icon('cup'); ?></div>
      <h3>Thực đơn đang được cập nhật</h3>
      <p>Mời bạn ghé cửa hàng hạt cà phê rang mộc trong lúc chúng tôi chuẩn bị thực đơn mới.</p>
      <div class="empty-state-actions">
        <a class="btn" href="<?php echo esc_url($shop_url); ?>">Ghé Cửa hàng</a>
      </div>
    </div>
  <?php else : ?>
    <div class="filter-pills menu-nav-pills" role="group" aria-label="Lọc danh mục thực đơn">
      <button type="button" class="pill active" data-menu-filter="all">Tất cả</button>
      <?php foreach ($menu_sections as $sec) : ?>
        <button type="button" class="pill" data-menu-filter="<?php echo esc_attr($sec['id']); ?>"><?php echo esc_html($sec['title']); ?></button>
      <?php endforeach; ?>
    </div>

    <div class="menu-sections">
      <?php foreach ($menu_sections as $sec) : ?>
        <section class="menu-block" id="<?php echo esc_attr($sec['id']); ?>" data-menu-block="<?php echo esc_attr($sec['id']); ?>">
          <div class="menu-block-hd">
            <h2><?php echo esc_html($sec['title']); ?></h2>
            <p><?php echo esc_html($sec['desc']); ?></p>
          </div>
          <div class="menu-list">
            <?php foreach ($sec['items'] as $item) : ?>
              <div class="menu-item">
                <div>
                  <h3><?php echo esc_html($item['name']); ?></h3>
                  <?php if ($item['desc'] !== '') : ?>
                    <p><?php echo esc_html($item['desc']); ?></p>
                  <?php endif; ?>
                </div>
                <strong class="menu-price"><?php echo esc_html(brewista_format_price($item['price'])); ?></strong>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="sale" style="margin-top:36px">
    <div>
      <h2>Mang hương vị <?php echo esc_html(get_bloginfo('name')); ?> về nhà</h2>
      <p>Khám phá các dòng hạt Arabica, Robusta &amp; Blend mới rang</p>
      <a class="btn light" href="<?php echo esc_url($shop_url); ?>">Ghé Shop Hạt Cà Phê</a>
    </div>
    <?php echo brewista_art('cup'); ?>
  </div>
</main>
<?php get_footer(); ?>
