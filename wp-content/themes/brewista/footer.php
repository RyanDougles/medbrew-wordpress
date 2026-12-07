<?php
$shop_url  = brewista_page_url('shop');
$menu_url  = brewista_page_url('menu');
$about_url = brewista_page_url('about-us');
$blog_url  = brewista_page_url('blog');
$acc_url   = brewista_page_url('tai-khoan');
$addr_url  = brewista_page_url('dia-chi');
$cart_url  = brewista_page_url('gio-hang');
$track_url = add_query_arg('tab', 'track', $acc_url);
$grinds    = brewista_grind_options();

$cols = [
    'Cửa hàng tại nhà' => [
        [$shop_url, 'Tất cả hạt cà phê'],
        [add_query_arg('cat', 'arabica', $shop_url), 'Arabica'],
        [add_query_arg('cat', 'robusta', $shop_url), 'Robusta'],
        [add_query_arg('cat', 'blend', $shop_url), 'Blend (Phối trộn)'],
        [$cart_url, 'Giỏ hàng & Thanh toán'],
    ],
    'Thực đơn tại quán' => [
        [$menu_url . '#espresso', 'Espresso & Cà phê máy'],
        [$menu_url . '#traditional', 'Cà phê Phin truyền thống'],
        [$menu_url . '#cold-brew', 'Cold Brew & Thủ công'],
        [$menu_url . '#pastry', 'Trà & Bánh ngọt'],
    ],
    'Về MedBrew' => [
        [$about_url, 'Về chúng tôi'],
        [$blog_url, 'Blog cà phê'],
        [$addr_url, 'Địa chỉ & Liên hệ'],
        [$track_url, 'Theo dõi đơn hàng'],
        [$acc_url, 'Tài khoản của tôi'],
    ],
];
?>
<footer class="site-footer">
  <div class="wrap">
    <div class="fgrid">
      <div>
        <a class="logo" href="<?php echo esc_url(home_url('/')); ?>">
          <span class="logo-emblem" aria-hidden="true"><?php echo brewista_icon('cup'); ?></span>
          <span><?php bloginfo('name'); ?></span>
        </a>
        <p>Rang mộc nguyên bản, trọn vị mỗi ngày.</p>
        <p class="footer-contact-mini">
          Hotline: <a href="tel:<?php echo esc_attr(preg_replace('/\s+/', '', brewista_opt('store_phone'))); ?>"><?php echo esc_html(brewista_opt('store_phone')); ?></a><br>
          <?php echo esc_html(brewista_opt('store_hours')); ?><br>
          <?php echo esc_html(brewista_opt('store_address')); ?>
        </p>
      </div>
      <?php foreach ($cols as $title => $links) : ?>
        <div>
          <h2><?php echo esc_html($title); ?></h2>
          <ul>
            <?php foreach ($links as $item) : ?>
              <li><a href="<?php echo esc_url($item[0]); ?>"><?php echo esc_html($item[1]); ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="footer-social-row">
      <p class="copy">&copy; <?php echo esc_html(date('Y')); ?> <?php bloginfo('name'); ?>. Bảo lưu mọi quyền.</p>
      <nav class="footer-socials" aria-label="Kết nối với <?php echo esc_attr(get_bloginfo('name')); ?>">
        <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" aria-label="Instagram (mở trong tab mới)">
          <?php echo brewista_icon('insta'); ?>
        </a>
        <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" aria-label="Facebook (mở trong tab mới)">
          <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
        </a>
        <a href="<?php echo esc_url($addr_url); ?>" aria-label="Địa chỉ &amp; thông tin liên hệ">
          <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6-5.3-6-10a6 6 0 1 1 12 0c0 4.7-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg>
        </a>
      </nav>
    </div>
  </div>
</footer>

<!-- Upgraded Product Quick-View Modal -->
<div class="modal-backdrop" id="product-modal-backdrop" hidden></div>
<div class="product-modal" id="product-modal" role="dialog" aria-modal="true" aria-labelledby="pm-title" tabindex="-1" hidden>
  <button type="button" class="icon-btn modal-close" id="pm-close" aria-label="Đóng chi tiết sản phẩm"><?php echo brewista_icon('close'); ?></button>
  <div class="pm-grid">
    <div class="pm-media" id="pm-media"></div>
    <div class="pm-info">
      <span class="badge-cat" id="pm-badge"></span>
      <h2 id="pm-title"></h2>
      <p class="pm-roast" id="pm-roast"></p>
      <p class="pm-notes" id="pm-notes"></p>
      <p class="pm-desc" id="pm-desc"></p>
      <div class="pm-price" id="pm-price"></div>

      <div class="pm-specs" id="pm-specs">
        <div class="pm-spec-item">
          <?php echo brewista_icon('leaf'); ?>
          <span id="pm-spec-cat">Cà phê hạt</span>
        </div>
        <div class="pm-spec-item">
          <?php echo brewista_icon('flame'); ?>
          <span id="pm-spec-roast">Rang vừa</span>
        </div>
        <div class="pm-spec-item">
          <?php echo brewista_icon('package'); ?>
          <span id="pm-spec-weight">250g</span>
        </div>
      </div>

      <div class="pm-controls" id="pm-controls">
        <label class="pm-label" id="pm-grind-label" for="pm-grind">Kiểu xay mong muốn</label>
        <select id="pm-grind" class="pm-grind-select-hidden" aria-hidden="true" tabindex="-1">
          <?php foreach ($grinds as $gk => $gl) : ?>
            <option value="<?php echo esc_attr($gk); ?>"><?php echo esc_html($gl); ?></option>
          <?php endforeach; ?>
        </select>
        <div class="pm-grind-pills" id="pm-grind-pills" role="group" aria-labelledby="pm-grind-label">
          <?php
          $first_grind = true;
          foreach ($grinds as $gk => $gl) :
              ?>
            <button type="button" class="pm-grind-pill<?php echo $first_grind ? ' active' : ''; ?>" data-grind="<?php echo esc_attr($gk); ?>" aria-pressed="<?php echo $first_grind ? 'true' : 'false'; ?>"><?php echo esc_html($gl); ?></button>
              <?php
              $first_grind = false;
          endforeach;
          ?>
        </div>

        <div class="pm-qty-row">
          <label for="pm-qty">Số lượng</label>
          <div class="pm-qty-stepper">
            <button type="button" id="pm-qty-minus" aria-label="Giảm số lượng">&minus;</button>
            <input type="number" id="pm-qty" min="1" max="99" value="1">
            <button type="button" id="pm-qty-plus" aria-label="Tăng số lượng">+</button>
          </div>
        </div>
        <button type="button" class="btn full-btn" id="pm-add-btn">Thêm vào giỏ hàng</button>
      </div>

      <a class="btn full-btn" id="pm-woo-link" href="#" hidden>Xem chi tiết &amp; Đặt hàng</a>
      <p class="out-badge" id="pm-out-badge" hidden>Sản phẩm tạm hết hàng</p>

      <div class="pm-accordion">
        <button type="button" class="pm-accordion-trigger" id="pm-accordion-trigger" aria-expanded="false" aria-controls="pm-accordion-panel">
          <span>Hướng dẫn pha chế &amp; Bảo quản</span>
          <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <div class="pm-accordion-panel" id="pm-accordion-panel" hidden>
          <p>Bảo quản hạt ở nơi khô ráo, thoáng mát, đậy kín van một chiều sau khi mở túi. Tỷ lệ khuyến nghị: 1:15 cho Pour Over V60, 1:2 cho Espresso hoặc 25g cà phê cho Phin truyền thống.</p>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Global Toast Notifications -->
<div class="toast-region" id="brewista-toast-region" aria-live="polite" aria-atomic="true"></div>

<?php wp_footer(); ?>
</body>
</html>
