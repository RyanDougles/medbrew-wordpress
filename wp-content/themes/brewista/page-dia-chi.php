<?php
/**
 * Template Name: Brewista Address & Contact
 */
get_header();
$logged_in   = is_user_logged_in();
$cur_user    = $logged_in ? wp_get_current_user() : null;
$saved_phone = $logged_in ? (string) get_user_meta($cur_user->ID, '_brewista_saved_phone', true) : '';
$saved_addr  = $logged_in ? (string) get_user_meta($cur_user->ID, '_brewista_saved_address', true) : '';
?>
<main id="main-content" class="wrap section-page">
  <?php brewista_render_breadcrumbs([['label' => 'Địa chỉ & Liên hệ']]); ?>

  <div class="page-hero">
    <div class="page-hero-copy">
      <p class="eyebrow">Cửa hàng &amp; Hỗ trợ</p>
      <h1>Địa chỉ &amp; Thông tin liên hệ</h1>
      <p class="lead">Ghé thăm cửa hàng cà phê của chúng tôi hoặc cập nhật địa chỉ nhận hàng của bạn.</p>
    </div>
    <div class="page-hero-actions">
      <a class="btn" href="<?php echo esc_url(brewista_page_url('shop')); ?>">Ghé Cửa hàng</a>
      <a class="btn light" href="<?php echo esc_url(brewista_page_url('menu')); ?>">Xem Thực đơn</a>
    </div>
  </div>

  <div class="auth-grid">
    <div class="owner-card">
      <h2>Địa chỉ cửa hàng &amp; Liên hệ</h2>
      <div class="contact-info-list">
        <div class="contact-row">
          <strong>Địa chỉ quán &amp; Xưởng rang:</strong>
          <span><?php echo esc_html(brewista_opt('store_address')); ?></span>
        </div>
        <div class="contact-row">
          <strong>Số điện thoại (Hotline):</strong>
          <a href="tel:<?php echo esc_attr(preg_replace('/\s+/', '', brewista_opt('store_phone'))); ?>"><?php echo esc_html(brewista_opt('store_phone')); ?></a>
        </div>
        <div class="contact-row">
          <strong>Email hỗ trợ:</strong>
          <span><?php echo esc_html(get_option('admin_email')); ?></span>
        </div>
        <div class="contact-row">
          <strong>Giờ mở cửa:</strong>
          <span><?php echo esc_html(brewista_opt('store_hours')); ?></span>
        </div>
      </div>
    </div>

    <div class="owner-card">
      <h2>Địa chỉ nhận hàng của bạn</h2>
      <?php if ($logged_in) : ?>
        <form id="customer-address-form" class="stack-form" novalidate>
          <div class="field-group">
            <label for="addr-phone">Số điện thoại liên hệ (10 số, bắt đầu bằng 0) <span aria-hidden="true">*</span></label>
            <input type="tel" id="addr-phone" name="phone" value="<?php echo esc_attr($saved_phone); ?>" maxlength="14" pattern="0[0-9]{9}" placeholder="VD: 0901234567" required aria-required="true" aria-describedby="addr-phone-error" autocomplete="tel">
            <span class="field-err" id="addr-phone-error" role="alert"></span>
          </div>
          <div class="field-group">
            <label for="addr-detail">Địa chỉ giao hàng mặc định <span aria-hidden="true">*</span></label>
            <textarea id="addr-detail" name="address" rows="3" placeholder="Số nhà, tên đường, phường/xã, quận/huyện, tỉnh/thành..." required aria-required="true" aria-describedby="addr-detail-error" autocomplete="street-address"><?php echo esc_textarea($saved_addr); ?></textarea>
            <span class="field-err" id="addr-detail-error" role="alert"></span>
          </div>
          <button type="submit" class="btn full-btn" id="addr-submit-btn">Lưu địa chỉ &amp; SĐT</button>
          <p class="form-msg" id="addr-msg" role="status" aria-live="polite"></p>
        </form>
      <?php else : ?>
        <p class="muted-note">Đăng nhập tài khoản khách hàng để lưu sẵn địa chỉ giao hàng và số điện thoại cho các lần đặt hàng sau.</p>
        <a class="btn" href="<?php echo esc_url(brewista_page_url('tai-khoan')); ?>">Đăng nhập / Đăng ký</a>
      <?php endif; ?>
    </div>
  </div>
</main>
<?php get_footer(); ?>
