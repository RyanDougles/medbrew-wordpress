<?php
/**
 * 404 Not Found Template.
 */
get_header();
?>
<main id="main-content" class="wrap section-page">
  <div class="empty-state-box not-found-box">
    <div class="empty-state-icon"><?php echo brewista_icon('cup'); ?></div>
    <p class="eyebrow">Lỗi 404</p>
    <h1>Không tìm thấy trang bạn yêu cầu</h1>
    <p>Đường dẫn có thể đã được thay đổi hoặc không còn tồn tại. Bạn có thể tìm kiếm hoặc quay lại các trang chính bên dưới.</p>
    <form role="search" method="get" class="search-page-form" action="<?php echo esc_url(home_url('/')); ?>">
      <label class="screen-reader-text" for="notfound-search-input">Tìm kiếm nội dung</label>
      <input type="search" id="notfound-search-input" name="s" placeholder="Tìm hạt cà phê hoặc bài viết...">
      <button type="submit" class="btn">Tìm kiếm</button>
    </form>
    <div class="empty-state-actions">
      <a class="btn" href="<?php echo esc_url(home_url('/')); ?>">Về Trang chủ</a>
      <a class="btn light" href="<?php echo esc_url(brewista_page_url('shop')); ?>">Ghé Cửa hàng</a>
      <a class="btn light" href="<?php echo esc_url(brewista_page_url('menu')); ?>">Xem Thực đơn</a>
    </div>
  </div>
</main>
<?php get_footer(); ?>
