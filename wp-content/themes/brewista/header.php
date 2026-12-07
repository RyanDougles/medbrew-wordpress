<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open();
$account_url = brewista_page_url('tai-khoan');
$cart_url    = brewista_page_url('gio-hang');
$shop_url    = brewista_page_url('shop');
$menu_url    = brewista_page_url('menu');
$about_url   = brewista_page_url('about-us');
$blog_url    = brewista_page_url('blog');
$addr_url    = brewista_page_url('dia-chi');
$track_url   = add_query_arg('tab', 'track', $account_url);
$logged_in   = is_user_logged_in();
$cur_user    = $logged_in ? wp_get_current_user() : null;
$is_owner    = $logged_in && current_user_can('manage_options');
$search_q    = get_search_query();
$header_category_counts = array_count_values(array_column(brewista_get_products(-1), 'category'));
?>
<a class="skip-link screen-reader-text" href="#main-content">Chuyển đến nội dung chính</a>
<header class="site-header">
  <div class="hd-top">
    <div class="wrap hd-top-in">
      <div class="helpful-links-wrap" id="helpful-links-wrap">
        <button type="button" class="helpful-links-trigger" id="helpful-links-trigger" aria-expanded="false" aria-controls="helpful-links-dropdown">
          <span>Liên kết hữu ích</span>
          <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <div class="helpful-links-dropdown" id="helpful-links-dropdown">
          <a href="<?php echo esc_url($about_url); ?>">Về chúng tôi</a>
          <a href="<?php echo esc_url($blog_url); ?>">Blog cà phê</a>
          <a href="<?php echo esc_url($addr_url); ?>">Địa chỉ &amp; Liên hệ</a>
          <a href="<?php echo esc_url($track_url); ?>">Tra cứu đơn hàng</a>
        </div>
      </div>

      <div class="hd-top-search">
        <form role="search" method="get" class="header-search-form" action="<?php echo esc_url(home_url('/')); ?>">
          <label class="screen-reader-text" for="header-search-input">Tìm kiếm sản phẩm hoặc bài viết</label>
          <input type="search" id="header-search-input" name="s" placeholder="Tìm hạt cà phê, hương vị hoặc bài viết..." value="<?php echo esc_attr($search_q); ?>">
          <button type="submit" class="header-search-submit" aria-label="Tìm kiếm">
            <?php echo brewista_icon('search'); ?>
          </button>
        </form>
      </div>

      <div class="hd-utility">
        <a class="hd-util-link" href="<?php echo esc_url($addr_url); ?>">
          <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6-5.3-6-10a6 6 0 1 1 12 0c0 4.7-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg>
          <span>Cửa hàng</span>
        </a>

        <div class="account-wrap" id="account-wrap">
          <button type="button" class="account-trigger" id="account-trigger" aria-expanded="false" aria-controls="account-dropdown">
            <?php if ($logged_in && $cur_user) : ?>
              <span class="avatar-dot"><?php echo esc_html(mb_strtoupper(mb_substr($cur_user->display_name ?: 'U', 0, 1))); ?></span>
              <span class="acc-name"><?php echo esc_html($cur_user->display_name ?: $cur_user->user_login); ?></span>
            <?php else : ?>
              <?php echo brewista_icon('user'); ?>
              <span class="acc-name">Tài khoản</span>
            <?php endif; ?>
          </button>

          <div class="account-dropdown" id="account-dropdown">
            <?php if ($logged_in && $cur_user) : ?>
              <div class="acc-head">
                <strong><?php echo esc_html($cur_user->display_name ?: $cur_user->user_login); ?></strong>
                <small><?php echo esc_html($cur_user->user_email); ?></small>
              </div>
              <a href="<?php echo esc_url($account_url); ?>">Đơn hàng của tôi</a>
              <a href="<?php echo esc_url($track_url); ?>">Tra cứu đơn hàng</a>
              <a href="<?php echo esc_url($addr_url); ?>">Địa chỉ &amp; Liên hệ</a>
              <?php if ($is_owner) : ?>
                <a href="<?php echo esc_url(add_query_arg('tab', 'owner', $account_url)); ?>" class="acc-owner-link">Quản lý Shop &amp; Blog (Chủ quán)</a>
              <?php endif; ?>
              <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>" class="acc-logout">Đăng xuất</a>
            <?php else : ?>
              <div class="acc-head">
                <strong>Khách hàng</strong>
                <small>Đăng nhập để theo dõi đơn hàng</small>
              </div>
              <a href="<?php echo esc_url($account_url); ?>">Đăng nhập / Đăng ký</a>
              <a href="<?php echo esc_url($track_url); ?>">Tra cứu đơn hàng</a>
              <a href="<?php echo esc_url($addr_url); ?>">Địa chỉ &amp; Liên hệ</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="hd-main">
    <div class="wrap hd-main-in">
      <button type="button" class="burger" aria-label="Mở menu điều hướng" aria-expanded="false" aria-controls="primary-nav"><span></span></button>

      <?php if (has_custom_logo()) : the_custom_logo(); else : ?>
        <a class="logo" href="<?php echo esc_url(home_url('/')); ?>">
          <span class="logo-emblem" aria-hidden="true"><?php echo brewista_icon('cup'); ?></span>
          <span><?php bloginfo('name'); ?></span>
        </a>
      <?php endif; ?>

      <nav class="nav" id="primary-nav" aria-label="Menu chính">
        <button type="button" class="icon-btn nav-drawer-close" id="nav-drawer-close" aria-label="Đóng menu điều hướng">
          <?php echo brewista_icon('close'); ?>
        </button>
        <ul>
          <li class="has-mega" data-mega="menu">
            <a href="<?php echo esc_url($menu_url); ?>"<?php echo is_page('menu') ? ' aria-current="page"' : ''; ?> aria-expanded="false" aria-controls="mega-menu">Thực đơn</a>
          </li>
          <li class="has-mega" data-mega="shop">
            <a href="<?php echo esc_url($shop_url); ?>"<?php echo (is_page('shop') || (function_exists('is_shop') && is_shop())) ? ' aria-current="page"' : ''; ?> aria-expanded="false" aria-controls="mega-shop">Cửa hàng tại nhà</a>
          </li>
          <li><a href="<?php echo esc_url($about_url); ?>"<?php echo is_page('about-us') ? ' aria-current="page"' : ''; ?>>Về chúng tôi</a></li>
          <li><a href="<?php echo esc_url($blog_url); ?>"<?php echo (is_page('blog') || (is_home() && !is_front_page())) ? ' aria-current="page"' : ''; ?>>Blog</a></li>
          <li><a href="<?php echo esc_url($track_url); ?>">Theo dõi đơn hàng</a></li>
          <li class="nav-mobile-only">
            <a href="<?php echo esc_url($account_url); ?>"><?php echo $logged_in ? 'Tài khoản của tôi' : 'Đăng nhập / Đăng ký'; ?></a>
          </li>
          <?php if ($is_owner) : ?>
            <li class="nav-mobile-only">
              <a href="<?php echo esc_url(add_query_arg('tab', 'owner', $account_url)); ?>">Quản lý Shop &amp; Blog</a>
            </li>
          <?php endif; ?>
          <li class="nav-mobile-only">
            <a href="<?php echo esc_url($addr_url); ?>">Địa chỉ &amp; Liên hệ</a>
          </li>
        </ul>
      </nav>

      <div class="icons">
        <button type="button" class="icon-btn mobile-search-trigger" id="search-toggle" aria-label="Tìm kiếm" aria-expanded="false" aria-controls="header-search-panel">
          <?php echo brewista_icon('search'); ?>
        </button>

        <a id="cart-trigger" class="icon-btn cart-trigger" href="<?php echo esc_url($cart_url); ?>" aria-label="Xem giỏ hàng">
          <?php echo brewista_icon('cart'); ?>
          <span class="cart-n" id="cart-count" style="display:none">0</span>
        </a>
      </div>
    </div>

    <div class="mega-panel" id="mega-menu" role="region" aria-label="Thực đơn tại quán" hidden>
      <div class="wrap mega-grid">
        <div class="mega-col">
          <h4>Cà phê &amp; Pha chế</h4>
          <ul>
            <li><a href="<?php echo esc_url($menu_url . '#espresso'); ?>">Espresso &amp; Cà phê Máy</a></li>
            <li><a href="<?php echo esc_url($menu_url . '#traditional'); ?>">Cà phê Phin Truyền Thống</a></li>
            <li><a href="<?php echo esc_url($menu_url . '#cold-brew'); ?>">Cold Brew Ủ Lạnh &amp; V60</a></li>
          </ul>
        </div>
        <div class="mega-col">
          <h4>Trà &amp; Bánh Ngọt</h4>
          <ul>
            <li><a href="<?php echo esc_url($menu_url . '#pastry'); ?>">Trà Trái Cây &amp; Matcha Latte</a></li>
            <li><a href="<?php echo esc_url($menu_url . '#pastry'); ?>">Bánh Ngọt &amp; Croissant Bơ</a></li>
            <li><a href="<?php echo esc_url($addr_url); ?>">Ghé quán thưởng thức</a></li>
          </ul>
        </div>
        <div class="mega-feature">
          <h4>Trải nghiệm tại quán</h4>
          <p>Hạt rang mộc mới mỗi tuần, pha chế chuẩn vị từ Espresso Ý đến Phin truyền thống Việt Nam.</p>
          <a class="btn sm gold" href="<?php echo esc_url($menu_url); ?>">Xem toàn bộ Thực đơn</a>
        </div>
      </div>
    </div>

    <div class="mega-panel" id="mega-shop" role="region" aria-label="Cửa hàng tại nhà" hidden>
      <div class="wrap mega-grid">
        <div class="mega-col">
          <h4>Hạt cà phê rang mộc</h4>
          <ul>
            <?php foreach (['arabica' => 'Arabica Cầu Đất', 'robusta' => 'Robusta Đậm Đà', 'blend' => 'Blend (Phối trộn)', 'specialty' => 'Culi / Đặc sản'] as $category_key => $category_label) : ?>
              <?php if (!empty($header_category_counts[$category_key])) : ?>
                <li><a href="<?php echo esc_url(add_query_arg('cat', $category_key, $shop_url)); ?>"><?php echo esc_html($category_label); ?></a></li>
              <?php endif; ?>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="mega-col">
          <h4>Dụng cụ &amp; Mua sắm</h4>
          <ul>
            <?php if (!empty($header_category_counts['gift'])) : ?>
              <li><a href="<?php echo esc_url(add_query_arg('cat', 'gift', $shop_url)); ?>">Dụng cụ &amp; Quà tặng</a></li>
            <?php endif; ?>
            <li><a href="<?php echo esc_url($shop_url); ?>">Tất cả sản phẩm</a></li>
            <li><a href="<?php echo esc_url($cart_url); ?>">Giỏ hàng &amp; Thanh toán</a></li>
            <li><a href="<?php echo esc_url($track_url); ?>">Tra cứu đơn hàng</a></li>
          </ul>
        </div>
        <div class="mega-feature">
          <h4>Xay theo yêu cầu</h4>
          <p>Chọn độ xay phù hợp cho máy Espresso, Phin truyền thống, Pour Over V60 hoặc giữ nguyên hạt.</p>
          <a class="btn sm" href="<?php echo esc_url($shop_url); ?>">Mua hạt tại nhà</a>
        </div>
      </div>
    </div>
  </div>

  <div class="search-panel" id="header-search-panel" hidden>
    <div class="wrap">
      <form role="search" method="get" class="header-search-form" action="<?php echo esc_url(home_url('/')); ?>">
        <label class="screen-reader-text" for="mobile-search-input">Tìm kiếm sản phẩm hoặc bài viết</label>
        <input type="search" id="mobile-search-input" name="s" placeholder="Tìm hạt cà phê, hương vị hoặc bài viết..." value="<?php echo esc_attr($search_q); ?>">
        <button type="submit" class="btn sm">Tìm kiếm</button>
      </form>
    </div>
  </div>

  <nav class="mobile-quick-bar" aria-label="Truy cập nhanh">
    <a href="<?php echo esc_url($menu_url); ?>">Thực đơn</a>
    <a href="<?php echo esc_url($shop_url); ?>">Cửa hàng</a>
    <a href="<?php echo esc_url($track_url); ?>">Theo dõi đơn</a>
  </nav>
</header>
