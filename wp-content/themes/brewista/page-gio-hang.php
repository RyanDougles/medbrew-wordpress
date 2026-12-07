<?php
/**
 * Template Name: Brewista Cart
 */
if (!defined('ABSPATH')) {
    exit;
}

get_header();

$shop_url    = brewista_page_url('shop');
$menu_url    = brewista_page_url('menu');
$acc_url     = brewista_page_url('tai-khoan');
$cart_url    = brewista_page_url('gio-hang');
$bank        = brewista_bank_info();
$logged_in   = is_user_logged_in();
$cur_user    = $logged_in ? wp_get_current_user() : null;
$saved_phone = ($logged_in && $cur_user) ? (string) get_user_meta($cur_user->ID, '_brewista_saved_phone', true) : '';
$saved_addr  = ($logged_in && $cur_user) ? (string) get_user_meta($cur_user->ID, '_brewista_saved_address', true) : '';
$wc_count    = (class_exists('WooCommerce') && function_exists('WC') && WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0;
?>
<main id="main-content" class="section-page">
  <section class="collection-hero">
    <div class="wrap collection-hero-in">
      <div class="collection-hero-copy">
        <p class="eyebrow">Thanh toán nhanh · Rang mới mỗi tuần</p>
        <h1>Giỏ hàng &amp; Thanh toán</h1>
        <p class="lead">Kiểm tra lại hạt cà phê, chọn kiểu xay phù hợp và hoàn tất đơn hàng giao tận nơi.</p>
      </div>
      <div class="collection-hero-actions page-hero-actions">
        <a class="btn light" href="<?php echo esc_url($shop_url); ?>">Tiếp tục mua sắm</a>
        <a class="btn" href="<?php echo esc_url(add_query_arg('tab', 'track', $acc_url)); ?>">Theo dõi đơn hàng</a>
      </div>
    </div>
  </section>

  <div class="wrap section-page-body">
    <?php brewista_render_breadcrumbs([['label' => 'Giỏ hàng']]); ?>

    <div id="cart-page-root" class="cart-page-root">
      <p id="cart-load-state" role="status">Đang tải giỏ hàng. Nếu nội dung chưa xuất hiện, vui lòng <a href="<?php echo esc_url($cart_url); ?>">tải lại giỏ hàng</a>.</p>
      <noscript><p>Vui lòng bật JavaScript trong trình duyệt để xem giỏ hàng và đặt hàng.</p></noscript>
      <div class="cart-page-grid" id="cart-page-grid">
        <div class="cart-step-items" id="cart-step-items">
          <?php if ($wc_count > 0 && function_exists('wc_get_cart_url')) : ?>
            <div class="woo-cart-notice">
              <span>Giỏ WooCommerce hiện có <strong><?php echo (int) $wc_count; ?></strong> sản phẩm.</span>
              <a href="<?php echo esc_url(wc_get_cart_url()); ?>">Xem giỏ &amp; Thanh toán &rarr;</a>
            </div>
          <?php endif; ?>

          <div class="ship-progress" id="cart-ship-progress" hidden>
            <p id="cart-ship-text"></p>
            <div class="ship-bar"><span id="cart-ship-fill"></span></div>
          </div>

          <div class="cart-items-list" id="cart-items-list"></div>

          <div class="empty-state-box cart-empty-state" id="cart-empty-state" hidden>
            <div class="empty-state-icon"><?php echo brewista_icon('cart'); ?></div>
            <h2>Giỏ hàng đang trống</h2>
            <p>Hãy chọn những dòng hạt cà phê rang mộc mới nhất tại <?php bloginfo('name'); ?> để bắt đầu đơn hàng.</p>
            <div class="empty-state-actions">
              <a class="btn" href="<?php echo esc_url($shop_url); ?>">Khám phá Cửa hàng</a>
              <a class="btn light" href="<?php echo esc_url($menu_url); ?>">Xem Thực đơn</a>
            </div>
          </div>
        </div>

        <aside class="cart-summary-panel" id="cart-summary-panel" hidden>
          <div class="cart-step-checkout" id="cart-step-checkout">
            <div class="owner-card cart-summary-card">
              <h2>Tóm tắt đơn hàng</h2>
              <div class="checkout-summary-box" id="cart-checkout-summary"></div>
              <div class="cart-total-row">
                <span>Tổng cộng:</span>
                <strong id="cart-total-amount">0₫</strong>
              </div>

              <?php if (!$logged_in) : ?>
                <div class="checkout-login-gate" id="co-login-gate">
                  <h3>Yêu cầu đăng nhập</h3>
                  <p class="muted-note">Bạn cần đăng nhập tài khoản <?php bloginfo('name'); ?> trước khi xác nhận đặt hàng. Giỏ hàng của bạn sẽ được giữ nguyên.</p>
                  <a class="btn full-btn" id="co-login-link" href="<?php echo esc_url(add_query_arg('redirect_to', rawurlencode($cart_url), $acc_url)); ?>">Đăng nhập / Đăng ký ngay</a>
                </div>
              <?php else : ?>
                <form id="checkout-form" class="checkout-form" novalidate>
                  <h3>Thông tin giao hàng</h3>
                  <div class="field-group">
                    <label for="co-name">Họ và tên <span aria-hidden="true">*</span></label>
                    <input type="text" id="co-name" name="customer_name" required autocomplete="name" value="<?php echo esc_attr($cur_user->display_name); ?>">
                    <span class="field-err" role="alert"></span>
                  </div>
                  <div class="field-group">
                    <label for="co-phone">Số điện thoại (10 số, bắt đầu bằng 0) <span aria-hidden="true">*</span></label>
                    <input type="tel" id="co-phone" name="customer_phone" required autocomplete="tel" maxlength="14" pattern="0[0-9]{9}" placeholder="VD: 0901234567" value="<?php echo esc_attr($saved_phone); ?>">
                    <span class="field-err" role="alert"></span>
                  </div>
                  <div class="field-group">
                    <label for="co-email">Email (không bắt buộc)</label>
                    <input type="email" id="co-email" name="customer_email" autocomplete="email" placeholder="example@gmail.com" value="<?php echo esc_attr($cur_user->user_email); ?>">
                    <span class="field-err" role="alert"></span>
                  </div>
                  <div class="field-group">
                    <label for="co-address">Địa chỉ nhận hàng chi tiết <span aria-hidden="true">*</span></label>
                    <textarea id="co-address" name="customer_address" rows="2" required autocomplete="street-address" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành..."><?php echo esc_textarea($saved_addr); ?></textarea>
                    <span class="field-err" role="alert"></span>
                  </div>
                  <div class="field-group">
                    <label for="co-payment">Phương thức thanh toán</label>
                    <select id="co-payment" name="payment_method">
                      <option value="cod">Thanh toán khi nhận hàng (COD)</option>
                      <option value="bank">Chuyển khoản ngân hàng (VietQR)</option>
                    </select>
                  </div>
                  <div class="bank-preview-note" id="co-bank-preview" hidden>
                    <strong>Thanh toán chuyển khoản VietQR</strong>
                    <small>Thông tin tài khoản ngân hàng, mã QR và nội dung chuyển khoản (Mã đơn hàng) sẽ hiển thị ngay sau khi bạn xác nhận đặt hàng.</small>
                  </div>
                  <div class="field-group">
                    <label for="co-note">Ghi chú thêm (tùy chọn)</label>
                    <input type="text" id="co-note" name="order_note" placeholder="VD: Giao giờ hành chính">
                  </div>
                  <button type="submit" class="btn full-btn" id="place-order-btn">Xác nhận đặt hàng</button>
                  <p class="form-msg" id="checkout-msg" role="alert" aria-live="polite"></p>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </aside>
      </div>

      <section class="cart-step-success owner-card" id="cart-step-success" hidden>
        <div class="order-success-body">
          <div class="success-badge"><?php echo brewista_icon('check'); ?></div>
          <h2>Đặt hàng thành công!</h2>
          <p class="muted-note">Vui lòng lưu lại mã đơn hàng để tra cứu tiến độ rang &amp; giao hàng.</p>
          <div class="order-code-card">
            <span>Mã đơn hàng của bạn</span>
            <div class="order-code-row">
              <strong id="co-success-code">BRW-</strong>
              <button type="button" class="copy-pill" id="co-copy-code" aria-label="Sao chép mã đơn hàng">
                <?php echo brewista_icon('copy'); ?><span>Sao chép</span>
              </button>
            </div>
            <div class="order-total-confirm">Tổng thanh toán: <strong id="co-success-total">0₫</strong></div>
          </div>

          <div class="checkout-bank-box" id="co-success-bank" hidden>
            <h3>Thông tin chuyển khoản</h3>
            <?php if (!empty($bank['qr_url'])) : ?>
              <img class="checkout-bank-qr" src="<?php echo esc_url($bank['qr_url']); ?>" alt="Mã QR chuyển khoản">
            <?php endif; ?>
            <div class="bank-info-lines">
              <div><span>Ngân hàng:</span> <strong id="co-bank-name"><?php echo esc_html($bank['bank_name']); ?></strong></div>
              <div><span>Chủ TK:</span> <strong id="co-bank-owner"><?php echo esc_html($bank['account_owner']); ?></strong></div>
              <div class="bank-copy-row">
                <span>Số TK:</span>
                <strong id="co-bank-number"><?php echo esc_html($bank['account_number']); ?></strong>
                <button type="button" class="copy-pill js-copy-text" data-copy="<?php echo esc_attr($bank['account_raw']); ?>" aria-label="Sao chép số tài khoản">
                  <?php echo brewista_icon('copy'); ?><span>Sao chép</span>
                </button>
              </div>
              <div class="bank-copy-row">
                <span>Nội dung CK:</span>
                <strong class="transfer-note-highlight" id="co-bank-note">BRW-</strong>
                <button type="button" class="copy-pill" id="co-copy-note" aria-label="Sao chép nội dung chuyển khoản">
                  <?php echo brewista_icon('copy'); ?><span>Sao chép</span>
                </button>
              </div>
            </div>
          </div>

          <div class="success-actions">
            <a class="btn full-btn" href="<?php echo esc_url(add_query_arg('tab', 'track', $acc_url)); ?>">Theo dõi đơn hàng</a>
            <a class="btn light full-btn" id="co-continue-btn" href="<?php echo esc_url($shop_url); ?>">Tiếp tục mua sắm</a>
          </div>
        </div>
      </section>
    </div>
  </div>
</main>
<?php get_footer(); ?>
