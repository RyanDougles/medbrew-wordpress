<?php
/**
 * Template Name: Brewista Account & Order Tracking
 */
get_header();
$logged_in = is_user_logged_in();
$cur_user  = $logged_in ? wp_get_current_user() : null;
$is_owner    = $logged_in && current_user_can('manage_options');
$req_tab     = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : '';
$redirect_to = isset($_GET['redirect_to']) ? wp_validate_redirect(wp_unslash($_GET['redirect_to']), '') : '';

if (!in_array($req_tab, ['orders', 'track', 'owner', 'auth'], true)) {
    $req_tab = $logged_in ? 'orders' : 'auth';
}
if ($req_tab === 'owner' && !$is_owner) {
    $req_tab = $logged_in ? 'orders' : 'auth';
}
if ($req_tab === 'orders' && !$logged_in) {
    $req_tab = 'auth';
}
if ($req_tab === 'auth' && $logged_in) {
    $req_tab = 'orders';
}

$my_orders     = [];
$saved_phone   = '';
$saved_address = '';
if ($logged_in && $cur_user) {
    $saved_phone   = (string) get_user_meta($cur_user->ID, '_brewista_saved_phone', true);
    $saved_address = (string) get_user_meta($cur_user->ID, '_brewista_saved_address', true);
    $order_posts   = get_posts([
        'post_type'      => 'brewista_order',
        'post_status'    => 'publish',
        'posts_per_page' => 20,
        'meta_query'     => [
            [
                'key'   => '_brewista_user_id',
                'value' => (int) $cur_user->ID,
            ],
        ],
    ]);
    foreach ($order_posts as $op) {
        $my_orders[] = brewista_format_order($op);
    }
}
?>
<main id="main-content" class="wrap section-page">
  <?php brewista_render_breadcrumbs([['label' => 'Tài khoản & Đơn hàng']]); ?>

  <div class="page-hero">
    <div class="page-hero-copy">
      <p class="eyebrow">Cổng khách hàng &amp; Quản trị</p>
      <h1><?php echo $logged_in && $cur_user ? 'Xin chào, ' . esc_html($cur_user->display_name ?: $cur_user->user_login) : 'Tài khoản &amp; Đơn hàng'; ?></h1>
      <p class="lead">Theo dõi trạng thái đơn hàng cà phê của bạn hoặc quản lý cửa hàng dành cho chủ quán.</p>
    </div>
    <?php if ($logged_in) : ?>
      <div class="page-hero-actions">
        <a class="btn light" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Đăng xuất</a>
      </div>
    <?php endif; ?>
  </div>

  <div class="filter-pills account-tabs" role="tablist" aria-label="Điều hướng tài khoản">
    <?php if ($logged_in) : ?>
      <button type="button" id="atab-orders" class="pill <?php echo $req_tab === 'orders' ? 'active' : ''; ?>" role="tab" aria-selected="<?php echo $req_tab === 'orders' ? 'true' : 'false'; ?>" aria-controls="apanel-orders" data-acc-tab="orders">Đơn hàng của tôi (<?php echo count($my_orders); ?>)</button>
    <?php else : ?>
      <button type="button" id="atab-auth" class="pill <?php echo $req_tab === 'auth' ? 'active' : ''; ?>" role="tab" aria-selected="<?php echo $req_tab === 'auth' ? 'true' : 'false'; ?>" aria-controls="apanel-auth" data-acc-tab="auth">Đăng nhập / Đăng ký</button>
    <?php endif; ?>
    <button type="button" id="atab-track" class="pill <?php echo $req_tab === 'track' ? 'active' : ''; ?>" role="tab" aria-selected="<?php echo $req_tab === 'track' ? 'true' : 'false'; ?>" aria-controls="apanel-track" data-acc-tab="track">Tra cứu đơn hàng</button>
    <?php if ($is_owner) : ?>
      <button type="button" id="atab-owner" class="pill <?php echo $req_tab === 'owner' ? 'active' : ''; ?>" role="tab" aria-selected="<?php echo $req_tab === 'owner' ? 'true' : 'false'; ?>" aria-controls="apanel-owner" data-acc-tab="owner">Quản lý Shop &amp; Blog (Chủ quán)</button>
    <?php endif; ?>
  </div>

  <?php if (!$logged_in) : ?>
    <section class="acc-panel <?php echo $req_tab === 'auth' ? 'active' : ''; ?>" id="apanel-auth" role="tabpanel" aria-labelledby="atab-auth" data-acc-panel="auth" <?php echo $req_tab === 'auth' ? '' : 'hidden'; ?>>
      <div class="auth-grid">
        <div class="owner-card">
          <h3>Đăng nhập</h3>
          <form id="brewista-login-form" class="stack-form" data-redirect="<?php echo esc_url($redirect_to); ?>" novalidate>
            <div class="field-group">
              <label for="login-user">Tên đăng nhập hoặc Email *</label>
              <input type="text" id="login-user" name="login" required autocomplete="username">
              <span class="field-err" role="alert"></span>
            </div>
            <div class="field-group">
              <label for="login-pass">Mật khẩu *</label>
              <div class="pw-wrap">
                <input type="password" id="login-pass" name="password" required autocomplete="current-password">
                <button type="button" class="pw-toggle" data-target="login-pass" aria-label="Hiện mật khẩu">Hiện</button>
              </div>
              <span class="field-err" role="alert"></span>
            </div>
            <button type="submit" class="btn full-btn" id="login-submit-btn">Đăng nhập</button>
            <a class="forgot-password" href="<?php echo esc_url(wp_lostpassword_url()); ?>">Quên mật khẩu?</a>
            <p class="form-msg" id="login-msg" role="status" aria-live="polite"></p>
          </form>
        </div>

        <div class="owner-card">
          <h3>Đăng ký tài khoản mới</h3>
          <form id="brewista-register-form" class="stack-form" data-redirect="<?php echo esc_url($redirect_to); ?>" novalidate>
            <div class="field-group">
              <label for="reg-name">Họ và tên *</label>
              <input type="text" id="reg-name" name="name" required autocomplete="name">
              <span class="field-err" role="alert"></span>
            </div>
            <div class="field-group">
              <label for="reg-email">Email *</label>
              <input type="email" id="reg-email" name="email" required autocomplete="email">
              <span class="field-err" role="alert"></span>
            </div>
            <div class="field-group">
              <label for="reg-pass">Mật khẩu (tối thiểu 6 ký tự) *</label>
              <div class="pw-wrap">
                <input type="password" id="reg-pass" name="password" minlength="6" required autocomplete="new-password">
                <button type="button" class="pw-toggle" data-target="reg-pass" aria-label="Hiện mật khẩu">Hiện</button>
              </div>
              <div class="pw-strength" id="reg-pw-strength" aria-live="polite" hidden>
                <div class="pw-bar"><span></span></div>
                <small></small>
              </div>
              <span class="field-err" role="alert"></span>
            </div>
            <button type="submit" class="btn full-btn" id="reg-submit-btn">Tạo tài khoản</button>
            <p class="form-msg" id="register-msg" role="status" aria-live="polite"></p>
          </form>
        </div>
      </div>
    </section>
  <?php else : ?>
    <section class="acc-panel <?php echo $req_tab === 'orders' ? 'active' : ''; ?>" id="apanel-orders" role="tabpanel" aria-labelledby="atab-orders" data-acc-panel="orders" <?php echo $req_tab === 'orders' ? '' : 'hidden'; ?>>
      <?php
      $has_saved_addr = ($saved_phone !== '' || $saved_address !== '');
      $addr_page_url  = brewista_page_url('dia-chi');
      ?>
      <div class="owner-card saved-address-bar">
        <div class="saved-address-info">
          <strong>Địa chỉ giao hàng mặc định</strong>
          <?php if ($has_saved_addr) : ?>
            <p class="sub-txt">
              <?php if ($saved_phone !== '') : ?>
                <span>SĐT: <strong><?php echo esc_html($saved_phone); ?></strong></span>
              <?php endif; ?>
              <?php if ($saved_phone !== '' && $saved_address !== '') : ?> · <?php endif; ?>
              <?php if ($saved_address !== '') : ?>
                <span><?php echo esc_html($saved_address); ?></span>
              <?php endif; ?>
            </p>
          <?php else : ?>
            <p class="muted-note">Bạn chưa lưu địa chỉ giao hàng mặc định. Thêm ngay để đặt hàng nhanh hơn.</p>
          <?php endif; ?>
        </div>
        <a class="btn sm light" href="<?php echo esc_url($addr_page_url); ?>"><?php echo $has_saved_addr ? 'Cập nhật địa chỉ' : 'Thêm địa chỉ'; ?></a>
      </div>

      <?php if (empty($my_orders)) : ?>
        <div class="empty-state-box">
          <div class="empty-state-icon"><?php echo brewista_icon('package'); ?></div>
          <h3>Bạn chưa có đơn hàng nào</h3>
          <p>Khám phá các dòng hạt cà phê rang mộc và đặt đơn hàng đầu tiên ngay hôm nay.</p>
          <div class="empty-state-actions">
            <a class="btn" href="<?php echo esc_url(brewista_page_url('shop')); ?>">Khám phá hạt cà phê ngay</a>
          </div>
        </div>
      <?php else : ?>
        <div class="orders-list">
          <?php foreach ($my_orders as $ord) :
              $step    = (int) $ord['status_info']['step'];
              $pay_lbl = ($ord['payment_method'] === 'bank') ? 'Chuyển khoản VietQR' : 'Thanh toán khi nhận hàng (COD)';
              ?>
            <div class="owner-card order-card">
              <div class="order-card-hd">
                <div>
                  <strong>Mã đơn: <?php echo esc_html($ord['code']); ?></strong>
                  <small class="sub-txt">Ngày đặt: <?php echo esc_html($ord['date']); ?> · <?php echo esc_html($pay_lbl); ?></small>
                </div>
                <span class="status-pill" style="background:<?php echo esc_attr($ord['status_info']['color']); ?>"><?php echo esc_html($ord['status_info']['label']); ?></span>
              </div>

              <?php if ($ord['status'] !== 'cancelled') : ?>
                <div class="order-timeline">
                  <?php
                  $steps = [1 => 'Chờ xác nhận', 2 => 'Đang rang & chuẩn bị', 3 => 'Đang giao hàng', 4 => 'Hoàn thành'];
                  foreach ($steps as $idx => $s_label) :
                      $done = $step >= $idx ? 'done' : '';
                      ?>
                    <div class="tl-step <?php echo esc_attr($done); ?>">
                      <span class="tl-dot"><?php echo (int) $idx; ?></span>
                      <small><?php echo esc_html($s_label); ?></small>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>

              <div class="order-items-box">
                <?php foreach ($ord['items'] as $it) :
                    $grind_txt = !empty($it['grind_label']) ? ' · ' . $it['grind_label'] : '';
                    ?>
                  <div class="order-item-row">
                    <span><?php echo esc_html($it['name']); ?> (<?php echo esc_html($it['weight'] . $grind_txt); ?>) × <?php echo (int) $it['qty']; ?></span>
                    <strong><?php echo esc_html(brewista_format_price($it['price'] * $it['qty'])); ?></strong>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="order-card-ft">
                <span>Giao đến: <?php echo esc_html($ord['address']); ?></span>
                <strong>Tổng cộng: <?php echo esc_html(brewista_format_price($ord['total'])); ?></strong>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <section class="acc-panel <?php echo $req_tab === 'track' ? 'active' : ''; ?>" id="apanel-track" role="tabpanel" aria-labelledby="atab-track" data-acc-panel="track" <?php echo $req_tab === 'track' ? '' : 'hidden'; ?>>
    <div class="owner-card track-box">
      <h3>Tra cứu &amp; Theo dõi đơn hàng</h3>
      <p class="muted-note">Nhập mã đơn hàng (VD: BRW-261201-ABCD) và số điện thoại đặt hàng để kiểm tra tiến độ.</p>
      <form id="track-order-form" class="track-form-grid" novalidate>
        <div class="field-group">
          <label for="track-order-code">Mã đơn hàng *</label>
          <input type="text" id="track-order-code" name="order_code" placeholder="VD: BRW-261201-ABCD" required>
          <span class="field-err" role="alert"></span>
        </div>
        <div class="field-group">
          <label for="track-phone">Số điện thoại đặt hàng *</label>
          <input type="tel" id="track-phone" name="phone" placeholder="VD: 0901234567" required autocomplete="tel">
          <span class="field-err" role="alert"></span>
        </div>
        <div class="track-submit-wrap">
          <button type="submit" class="btn" id="track-submit-btn">Kiểm tra</button>
        </div>
      </form>
      <p class="form-msg" id="track-msg" role="status" aria-live="polite"></p>
      <div id="track-result" class="track-result" hidden></div>
    </div>
  </section>

  <?php if ($is_owner) : ?>
    <section class="acc-panel <?php echo $req_tab === 'owner' ? 'active' : ''; ?>" id="apanel-owner" role="tabpanel" aria-labelledby="atab-owner" data-acc-panel="owner" <?php echo $req_tab === 'owner' ? '' : 'hidden'; ?>>
      <?php brewista_render_owner_studio(); ?>
    </section>
  <?php endif; ?>
</main>
<?php get_footer(); ?>
