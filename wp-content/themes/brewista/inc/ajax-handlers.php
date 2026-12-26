<?php
/**
 * Brewista Secure AJAX Handlers (Auth, Orders, Owner Shop & Blog Management).
 */
if (!defined('ABSPATH')) {
    exit;
}
require_once __DIR__ . '/product-validation.php';
require_once __DIR__ . '/inventory.php';

/** Emit errors only after the transaction has ended. */
function brewista_inventory_ajax_error($error) {
    $data = $error->get_error_data();
    $payload = is_array($data) ? $data : [];
    $payload['code'] = $error->get_error_code();
    $payload['message'] = $error->get_error_message();
    wp_send_json_error($payload, in_array($payload['code'], ['stock_conflict', 'cart_price_changed', 'insufficient_stock'], true) ? 409 : 400);
}


/**
 * Verify AJAX nonce and return JSON error on failure.
 */
function brewista_verify_ajax_nonce() {
    if (!check_ajax_referer('brewista_nonce', 'nonce', false)) {
        wp_send_json_error(['message' => 'Phiên làm việc hết hạn. Vui lòng tải lại trang.'], 403);
    }
}

/**
 * Verify owner/admin capability.
 */
function brewista_require_owner() {
    brewista_verify_ajax_nonce();
    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Bạn không có quyền thực hiện thao tác này.'], 403);
    }
}

/**
 * Validate HTTP/HTTPS URL safely.
 *
 * @param string $raw Raw URL string.
 * @return string Validated URL or empty string.
 */
function brewista_sanitize_http_url($raw) {
    $url = esc_url_raw(trim($raw));
    if ($url === '') {
        return '';
    }
    $scheme = wp_parse_url($url, PHP_URL_SCHEME);
    return in_array(strtolower((string) $scheme), ['http', 'https'], true) ? $url : '';
}

/**
 * Normalize and validate Vietnamese phone number (starts with 0, exactly 10 digits).
 *
 * @param string $phone Raw phone input.
 * @return string|false Normalized 10-digit string or false if invalid.
 */
function brewista_validate_phone($phone) {
    $clean = preg_replace('/[\s.\-]/', '', trim((string) $phone));
    if (!preg_match('/^0\d{9}$/', $clean)) {
        return false;
    }
    return $clean;
}

/**
 * Normalize phone digits for order-tracking comparison (+84/84 -> 0).
 *
 * @param string $phone Raw phone string.
 * @return string
 */
function brewista_normalize_phone_compare($phone) {
    $digits = preg_replace('/[^0-9]/', '', $phone);
    if (strpos($digits, '84') === 0 && strlen($digits) >= 11) {
        $digits = '0' . substr($digits, 2);
    }
    return $digits;
}

/**
 * Apply lightweight transient rate limiting to public auth/lookup endpoints.
 *
 * @param string $bucket         Endpoint bucket key.
 * @param int    $max_attempts   Max requests allowed in window.
 * @param int    $window_seconds Window length in seconds.
 */
function brewista_check_rate_limit($bucket, $max_attempts = 15, $window_seconds = 300) {
    $ip  = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown';
    $key = 'brewista_rl_' . md5($bucket . '|' . $ip . '|' . wp_salt('auth'));
    $hit = (int) get_transient($key);
    if ($hit >= $max_attempts) {
        wp_send_json_error(['message' => 'Bạn thao tác quá nhanh. Vui lòng thử lại sau ít phút.'], 429);
    }
    set_transient($key, $hit + 1, $window_seconds);
}

/**
 * Handle image file upload safely for Owner product/blog forms.
 *
 * @param string $field_name File input name.
 * @return string|WP_Error Uploaded image URL or empty string if no file.
 */
function brewista_handle_image_upload($field_name) {
    if (empty($_FILES[$field_name]) || empty($_FILES[$field_name]['name'])) {
        return '';
    }

    $file = $_FILES[$field_name];
    if (!empty($file['error']) && $file['error'] !== UPLOAD_ERR_OK) {
        return new WP_Error('upload_err', 'Tải ảnh thất bại. Vui lòng thử lại.');
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        return new WP_Error('upload_size', 'Ảnh vượt quá giới hạn 5MB.');
    }

    $allowed_mimes = [
        'jpg|jpeg|jpe' => 'image/jpeg',
        'png'          => 'image/png',
        'webp'         => 'image/webp',
    ];

    $filetype = wp_check_filetype_and_ext($file['tmp_name'], $file['name'], $allowed_mimes);
    if (empty($filetype['type']) || !in_array($filetype['type'], $allowed_mimes, true)) {
        return new WP_Error('upload_type', 'Chỉ hỗ trợ ảnh JPG, PNG hoặc WebP.');
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    $uploaded = wp_handle_upload($file, [
        'test_form' => false,
        'mimes'     => $allowed_mimes,
    ]);

    if (isset($uploaded['error'])) {
        return new WP_Error('upload_fail', $uploaded['error']);
    }

    return esc_url_raw($uploaded['url']);
}

/* ==========================================================================
   1. USER AUTHENTICATION (LOGIN / REGISTER / ADDRESS)
   ========================================================================== */

add_action('wp_ajax_nopriv_brewista_login', function () {
    brewista_verify_ajax_nonce();
    brewista_check_rate_limit('login', 15, 300);

    $login    = isset($_POST['login']) ? sanitize_text_field(wp_unslash($_POST['login'])) : '';
    $password = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';

    if ($login === '' || $password === '') {
        wp_send_json_error(['message' => 'Vui lòng nhập tên đăng nhập hoặc email và mật khẩu.']);
    }

    $user = wp_signon([
        'user_login'    => $login,
        'user_password' => $password,
        'remember'      => true,
    ], is_ssl());

    if (is_wp_error($user)) {
        wp_send_json_error(['message' => 'Thông tin đăng nhập không chính xác.']);
    }

    wp_send_json_success(['message' => 'Đăng nhập thành công!']);
});

add_action('wp_ajax_nopriv_brewista_register', function () {
    brewista_verify_ajax_nonce();
    brewista_check_rate_limit('register', 10, 300);

    $name     = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    $email    = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    $password = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';

    if ($name === '' || !is_email($email)) {
        wp_send_json_error(['message' => 'Vui lòng nhập họ tên và địa chỉ email hợp lệ.']);
    }
    if (strlen($password) < 6) {
        wp_send_json_error(['message' => 'Mật khẩu phải có ít nhất 6 ký tự.']);
    }
    if (email_exists($email)) {
        wp_send_json_error(['message' => 'Email này đã được đăng ký.']);
    }

    $username = sanitize_user(current(explode('@', $email)), true);
    if (username_exists($username) || $username === '') {
        $username = 'user_' . wp_generate_password(6, false, false);
    }

    $user_id = wp_insert_user([
        'user_login'   => $username,
        'user_email'   => $email,
        'user_pass'    => $password,
        'display_name' => $name,
        'role'         => 'subscriber',
    ]);

    if (is_wp_error($user_id)) {
        wp_send_json_error(['message' => 'Không thể tạo tài khoản. Vui lòng thử lại.']);
    }

    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, true, is_ssl());

    wp_send_json_success(['message' => 'Đăng ký tài khoản thành công!']);
});

add_action('wp_ajax_brewista_save_address', function () {
    brewista_verify_ajax_nonce();
    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => 'Vui lòng đăng nhập để lưu địa chỉ.'], 403);
    }

    $phone   = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
    $address = isset($_POST['address']) ? sanitize_textarea_field(wp_unslash($_POST['address'])) : '';

    if ($phone === '' || $address === '') {
        wp_send_json_error(['message' => 'Vui lòng nhập đầy đủ số điện thoại và địa chỉ.']);
    }
    $validated_phone = brewista_validate_phone($phone);
    if ($validated_phone === false) {
        wp_send_json_error(['message' => 'Số điện thoại phải bắt đầu bằng số 0 và có đủ 10 chữ số (VD: 0901234567).']);
    }

    $uid = get_current_user_id();
    update_user_meta($uid, '_brewista_saved_phone', $validated_phone);
    update_user_meta($uid, '_brewista_saved_address', $address);

    wp_send_json_success(['message' => 'Đã lưu địa chỉ và số điện thoại thành công!']);
});

/* ==========================================================================
   2. CUSTOMER ORDER PLACEMENT & TRACKING
   ========================================================================== */

add_action('wp_ajax_brewista_place_order', 'brewista_ajax_place_order');
add_action('wp_ajax_nopriv_brewista_place_order', 'brewista_ajax_place_order');

/**
 * Send order notification email to shop admin and confirmation email to customer.
 *
 * @param string                            $order_code     Generated order code.
 * @param array<string, string>             $customer       Sanitized customer details.
 * @param array<int, array<string, mixed>>  $verified_items Verified order items.
 * @param float                             $total          Verified order total.
 * @param string                            $payment        Payment method key ('cod'|'bank').
 */
function brewista_send_order_emails($order_code, $customer, $verified_items, $total, $payment) {
    $strip_crlf = static function ($value) {
        return trim((string) preg_replace('/[\r\n]+/', ' ', (string) $value));
    };

    $clean_code    = $strip_crlf($order_code);
    $clean_name    = $strip_crlf($customer['name'] ?? '');
    $clean_phone   = $strip_crlf($customer['phone'] ?? '');
    $clean_email   = sanitize_email((string) ($customer['email'] ?? ''));
    $clean_address = trim((string) ($customer['address'] ?? ''));
    $clean_note    = trim((string) ($customer['note'] ?? ''));

    $item_lines = [];
    foreach ($verified_items as $it) {
        $qty          = (int) ($it['qty'] ?? 0);
        $line_total   = brewista_format_price((float) ($it['price'] ?? 0) * $qty);
        $weight_label = !empty($it['weight']) ? $strip_crlf($it['weight']) : '250g';
        $grind_label  = !empty($it['grind_label']) ? $strip_crlf($it['grind_label']) : 'Nguyên hạt';
        $item_lines[] = sprintf(
            '- %s (%s · %s) × %d: %s',
            $strip_crlf($it['name'] ?? ''),
            $weight_label,
            $grind_label,
            $qty,
            $line_total
        );
    }

    $items_text    = implode("\n", $item_lines);
    $total_fmt     = brewista_format_price($total);
    $payment_label = ($payment === 'bank')
        ? 'Chuyển khoản VietQR'
        : 'Thanh toán khi nhận hàng (COD)';
    $headers       = ['Content-Type: text/plain; charset=UTF-8'];

    $admin_email = sanitize_email((string) get_option('admin_email'));
    if ($admin_email !== '' && is_email($admin_email)) {
        $admin_lines = [
            'Bạn vừa nhận được một đơn hàng mới tại MedBrew:',
            '',
            'Mã đơn hàng: ' . $clean_code,
            'Khách hàng: ' . $clean_name,
            'Số điện thoại: ' . $clean_phone,
            'Email: ' . ($clean_email !== '' ? $clean_email : '(Không cung cấp)'),
            'Địa chỉ nhận hàng: ' . $clean_address,
            'Phương thức thanh toán: ' . $payment_label,
        ];
        if ($clean_note !== '') {
            $admin_lines[] = 'Ghi chú: ' . $clean_note;
        }
        $admin_lines[] = '';
        $admin_lines[] = 'Danh sách sản phẩm:';
        $admin_lines[] = $items_text;
        $admin_lines[] = '';
        $admin_lines[] = 'Tổng cộng: ' . $total_fmt;

        wp_mail(
            $admin_email,
            sprintf('[MedBrew] Đơn hàng mới %s', $clean_code),
            implode("\n", $admin_lines),
            $headers
        );
    }

    if ($clean_email !== '' && is_email($clean_email)) {
        $track_url  = add_query_arg('tab', 'track', brewista_page_url('tai-khoan'));
        $cust_lines = [
            sprintf('Xin chào %s,', $clean_name),
            '',
            'Cảm ơn bạn đã đặt hàng tại MedBrew! Đơn hàng của bạn đã được ghi nhận với thông tin sau:',
            '',
            'Mã đơn hàng: ' . $clean_code,
            'Phương thức thanh toán: ' . $payment_label,
            'Địa chỉ nhận hàng: ' . $clean_address,
            '',
            'Chi tiết đơn hàng:',
            $items_text,
            '',
            'Tổng cộng: ' . $total_fmt,
            '',
            'Theo dõi đơn hàng tại: ' . esc_url_raw($track_url),
        ];

        if ($payment === 'bank') {
            $bank         = brewista_bank_info();
            $cust_lines[] = '';
            $cust_lines[] = 'Thông tin chuyển khoản VietQR:';
            $cust_lines[] = '- Ngân hàng: ' . $strip_crlf($bank['bank_name']);
            $cust_lines[] = '- Chủ tài khoản: ' . $strip_crlf($bank['account_owner']);
            $cust_lines[] = '- Số tài khoản: ' . $strip_crlf($bank['account_number']);
            $cust_lines[] = '- Nội dung chuyển khoản: ' . $clean_code;
        }

        $cust_lines[] = '';
        $cust_lines[] = 'Trân trọng,';
        $cust_lines[] = 'MedBrew Coffee';

        wp_mail(
            $clean_email,
            sprintf('[MedBrew] Xác nhận đơn hàng %s', $clean_code),
            implode("\n", $cust_lines),
            $headers
        );
    }
}

/**
 * Create a customer order with server-side price, grind option, & total verification.
 */
function brewista_ajax_place_order() {
    brewista_verify_ajax_nonce();

    if (!is_user_logged_in()) {
        wp_send_json_error([
            'message'       => 'Vui lòng đăng nhập tài khoản để tiến hành đặt hàng.',
            'require_login' => true,
        ], 401);
    }

    $name      = isset($_POST['customer_name']) ? sanitize_text_field(wp_unslash($_POST['customer_name'])) : '';
    $phone     = isset($_POST['customer_phone']) ? sanitize_text_field(wp_unslash($_POST['customer_phone'])) : '';
    $email_raw = isset($_POST['customer_email']) ? trim((string) wp_unslash($_POST['customer_email'])) : '';
    $email     = $email_raw !== '' ? sanitize_email($email_raw) : '';
    $address   = isset($_POST['customer_address']) ? sanitize_textarea_field(wp_unslash($_POST['customer_address'])) : '';
    $payment   = isset($_POST['payment_method']) ? sanitize_key(wp_unslash($_POST['payment_method'])) : 'cod';
    $note      = isset($_POST['order_note']) ? sanitize_textarea_field(wp_unslash($_POST['order_note'])) : '';
    $raw_items = isset($_POST['items']) ? json_decode(wp_unslash($_POST['items']), true) : [];

    if ($name === '' || $phone === '' || $address === '') {
        wp_send_json_error(['message' => 'Vui lòng điền đầy đủ Họ tên, Số điện thoại và Địa chỉ nhận hàng.']);
    }
    $validated_phone = brewista_validate_phone($phone);
    if ($validated_phone === false) {
        wp_send_json_error(['message' => 'Số điện thoại phải bắt đầu bằng số 0 và có đủ 10 chữ số (VD: 0901234567).']);
    }
    $phone = $validated_phone;
    if ($email_raw !== '' && !is_email($email)) {
        wp_send_json_error(['message' => 'Địa chỉ email không hợp lệ.']);
    }
    if (!in_array($payment, ['cod', 'bank'], true)) {
        $payment = 'cod';
    }
    if (!is_array($raw_items) || empty($raw_items)) {
        wp_send_json_error(['message' => 'Giỏ hàng đang trống.']);
    }

    $grind_map = brewista_grind_options();
    $catalog   = [];
    foreach (brewista_get_products(-1) as $p) {
        $catalog[(int) $p['id']] = $p;
    }

    $verified_items = [];
    $total          = 0;
    $price_changed  = false;

    foreach ($raw_items as $row) {
        if (!is_array($row)) {
            wp_send_json_error(['message' => 'Giỏ hàng có sản phẩm không hợp lệ. Vui lòng tải lại giỏ hàng.']);
        }
        $pid = brewista_validate_custom_product_id($row['id'] ?? null);
        $qty_raw = $row['qty'] ?? null;
        if (is_wp_error($pid) || (!is_int($qty_raw) && !is_string($qty_raw))
            || !preg_match('/\A[1-9][0-9]?\z/D', (string) $qty_raw) || !isset($catalog[$pid])) {
            wp_send_json_error(['message' => 'Giỏ hàng có sản phẩm hoặc số lượng không hợp lệ. Vui lòng tải lại giỏ hàng.']);
        }
        $qty = (int) $qty_raw;
        $grind_key = isset($row['grind']) ? sanitize_key((string) $row['grind']) : 'whole';
        if (!isset($grind_map[$grind_key])) {
            $grind_key = 'whole';
        }

        $prod = $catalog[$pid];
        if ($prod['source'] !== 'brewista' || (isset($row['source']) && $row['source'] !== 'brewista')) {
            wp_send_json_error(['message' => 'Sản phẩm WooCommerce cần được đặt qua trang sản phẩm tương ứng.']);
        }
        if (!$prod['in_stock']) {
            wp_send_json_error(['message' => 'Sản phẩm "' . $prod['name'] . '" hiện đã hết hàng.']);
        }
        $stored_prices = brewista_validate_product_prices(get_post_meta($pid, '_brewista_price', true), get_post_meta($pid, '_brewista_sale_price', true));
        if (is_wp_error($stored_prices)) {
            wp_send_json_error(['message' => 'Giá sản phẩm cần được cửa hàng kiểm tra. Vui lòng liên hệ quán.']);
        }
        $unit_price = $stored_prices['sale_price'] ?: $stored_prices['price'];
        if ($unit_price === 0) {
            wp_send_json_error(['message' => 'Sản phẩm "' . $prod['name'] . '" hiện chưa có giá bán trực tuyến, vui lòng liên hệ quán.']);
        }
        $max_amount = brewista_max_safe_vnd_amount();
        // Check before multiplying: PHP must not promote an overflowing integer to float,
        // and JSON amounts must remain exactly representable by the browser.
        if ($unit_price > intdiv($max_amount, $qty)) {
            wp_send_json_error(['message' => 'Tổng đơn hàng vượt quá giới hạn xử lý. Vui lòng liên hệ quán.']);
        }
        $line_total = $unit_price * $qty;
        if ($total > $max_amount - $line_total) {
            wp_send_json_error(['message' => 'Tổng đơn hàng vượt quá giới hạn xử lý. Vui lòng liên hệ quán.']);
        }
        $displayed_price = brewista_validate_vnd_price($row['price'] ?? null, false);
        if (is_wp_error($displayed_price) || $displayed_price !== $unit_price) { $price_changed = true; }
        $total     += $line_total;

        $verified_items[] = [
            'id'          => $pid,
            'name'        => $prod['name'],
            'weight'      => $prod['weight'],
            'grind'       => $grind_key,
            'grind_label' => $grind_map[$grind_key],
            'price'       => $unit_price,
            'qty'         => $qty,
        ];
    }

    if (empty($verified_items)) {
        wp_send_json_error(['message' => 'Không tìm thấy sản phẩm hợp lệ trong giỏ hàng.']);
    }
    if ($price_changed) {
        wp_send_json_error([
            'code' => 'cart_price_changed',
            'message' => 'Giá sản phẩm đã được cập nhật. Vui lòng kiểm tra lại giỏ hàng và tổng tiền rồi xác nhận đặt hàng lần nữa.',
            'items' => $verified_items,
            'total_raw' => $total,
        ], 409);
    }

    $order_code = 'BRW-' . wp_date('ymd') . '-' . strtoupper(wp_generate_password(4, false, false));

    $saved = brewista_inventory_create_order([
        'post_title' => $order_code . ' - ' . $name,
        'post_status' => 'publish',
        'post_type' => 'brewista_order',
        'post_author' => get_current_user_id(),
    ], [
        '_brewista_order_code' => $order_code,
        '_brewista_customer_name' => $name,
        '_brewista_customer_phone' => $phone,
        '_brewista_customer_email' => $email,
        '_brewista_customer_address' => $address,
        '_brewista_payment_method' => $payment,
        '_brewista_order_note' => $note,
        '_brewista_user_id' => get_current_user_id(),
    ], $verified_items);
    if (is_wp_error($saved)) { brewista_inventory_ajax_error($saved); }
    $verified_items = $saved['items'];
    $total = $saved['total_raw'];

    brewista_send_order_emails(
        $order_code,
        [
            'name'    => $name,
            'phone'   => $phone,
            'email'   => $email,
            'address' => $address,
            'note'    => $note,
        ],
        $verified_items,
        $total,
        $payment
    );

    $payload = [
        'inventory'      => $saved['inventory'],
        'message'        => 'Đặt hàng thành công!',
        'order_code'     => $order_code,
        'total'          => brewista_format_price($total),
        'total_raw'      => $total,
        'payment_method' => $payment,
    ];
    if ($payment === 'bank') {
        $payload['bank_info'] = brewista_bank_info();
    }

    wp_send_json_success($payload);
}

add_action('wp_ajax_brewista_track_order', 'brewista_ajax_track_order');
add_action('wp_ajax_nopriv_brewista_track_order', 'brewista_ajax_track_order');

/**
 * Track an order securely by order code + phone number.
 */
function brewista_ajax_track_order() {
    brewista_verify_ajax_nonce();
    brewista_check_rate_limit('track', 20, 300);

    $code  = isset($_POST['order_code']) ? strtoupper(sanitize_text_field(wp_unslash($_POST['order_code']))) : '';
    $phone = isset($_POST['phone']) ? brewista_normalize_phone_compare(sanitize_text_field(wp_unslash($_POST['phone']))) : '';

    if ($code === '' || $phone === '') {
        wp_send_json_error(['message' => 'Vui lòng nhập đầy đủ Mã đơn hàng và Số điện thoại.']);
    }

    $orders = get_posts([
        'post_type'      => 'brewista_order',
        'post_status'    => 'publish',
        'posts_per_page' => 1,
        'meta_query'     => [
            [
                'key'   => '_brewista_order_code',
                'value' => $code,
            ],
        ],
    ]);

    if (empty($orders)) {
        wp_send_json_error(['message' => 'Không tìm thấy đơn hàng với mã này.']);
    }

    $order        = brewista_format_order($orders[0]);
    $stored_phone = brewista_normalize_phone_compare($order['customer_phone']);

    if ($stored_phone !== $phone && !current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Số điện thoại không khớp với đơn hàng.']);
    }

    wp_send_json_success([
        'order' => [
            'code'           => $order['code'],
            'date'           => $order['date'],
            'customer_name'  => $order['customer_name'],
            'status'         => $order['status'],
            'status_label'   => $order['status_info']['label'],
            'status_color'   => $order['status_info']['color'],
            'step'           => $order['status_info']['step'],
            'payment_method' => $order['payment_method'],
            'total_fmt'      => brewista_format_price($order['total']),
            'items'          => $order['items'],
        ],
    ]);
}

/* ==========================================================================
   3. OWNER MANAGEMENT (PRODUCTS, PRICING, BLOG, ORDERS)
   ========================================================================== */

add_action('wp_ajax_brewista_owner_inventory', function () {
    brewista_require_owner();
    $inventory = [];
    foreach (brewista_get_products(-1) as $product) {
        $inventory[] = array_intersect_key($product, array_flip(['id','source','stock_quantity','stock_revision','stock_status','stock_managed','in_stock']));
    }
    wp_send_json_success(['inventory' => $inventory]);
});

add_action('wp_ajax_brewista_owner_save_product', function () {
    brewista_require_owner();
    if (isset($_POST['source']) && $_POST['source'] !== 'brewista') {
        wp_send_json_error(['message' => 'Nguồn sản phẩm không hợp lệ.']);
    }

    $product_id = brewista_validate_custom_product_id($_POST['product_id'] ?? null, true);
    if (is_wp_error($product_id)) { wp_send_json_error(['message' => $product_id->get_error_message()]); }
    $name       = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    $category   = isset($_POST['category']) ? sanitize_key(wp_unslash($_POST['category'])) : 'arabica';
    $roast      = isset($_POST['roast']) ? sanitize_key(wp_unslash($_POST['roast'])) : 'medium';
    $weight     = isset($_POST['weight']) ? sanitize_text_field(wp_unslash($_POST['weight'])) : '250g';
    $prices = brewista_validate_product_prices($_POST['price'] ?? null, $_POST['sale_price'] ?? '');
    if (is_wp_error($prices)) { wp_send_json_error(['message' => $prices->get_error_message()]); }
    $price = $prices['price'];
    $sale_price = $prices['sale_price'];
    $notes      = isset($_POST['notes']) ? sanitize_text_field(wp_unslash($_POST['notes'])) : '';
    $desc       = isset($_POST['description']) ? sanitize_textarea_field(wp_unslash($_POST['description'])) : '';
    $stock      = (isset($_POST['stock']) && $_POST['stock'] === 'out') ? 'out' : 'in';
    $image_url  = isset($_POST['image_url']) ? brewista_sanitize_http_url((string) wp_unslash($_POST['image_url'])) : '';

    if ($name === '') {
        wp_send_json_error(['message' => 'Vui lòng nhập tên sản phẩm.']);
    }
    if ($sale_price > 0 && $sale_price >= $price) {
        wp_send_json_error(['message' => 'Giá khuyến mãi phải nhỏ hơn giá bán gốc.']);
    }

    $cats   = brewista_bean_categories();
    $roasts = brewista_roast_levels();
    if (!isset($cats[$category])) {
        $category = 'arabica';
    }
    if (!isset($roasts[$roast])) {
        $roast = 'medium';
    }

    $uploaded_url = brewista_handle_image_upload('image_file');
    if (is_wp_error($uploaded_url)) {
        wp_send_json_error(['message' => $uploaded_url->get_error_message()]);
    }
    if ($uploaded_url !== '') {
        $image_url = $uploaded_url;
    }

    $post_data = [
        'post_title'   => $name,
        'post_content' => $desc,
        'post_status'  => 'publish',
        'post_type'    => 'brewista_product',
    ];

    $saved = brewista_inventory_save_product($product_id, $post_data, [
        '_brewista_category' => $category,
        '_brewista_roast' => $roast,
        '_brewista_weight' => $weight ?: '250g',
        '_brewista_price' => $price,
        '_brewista_sale_price' => $sale_price,
        '_brewista_notes' => $notes,
        '_brewista_image_url' => $image_url,
    ], $_POST);
    if (is_wp_error($saved)) { brewista_inventory_ajax_error($saved); }
    wp_send_json_success(['message' => 'Đã lưu sản phẩm thành công!', 'image_url' => $image_url] + $saved);
});

add_action('wp_ajax_brewista_owner_update_price', function () {
    brewista_require_owner();
    if (isset($_POST['source']) && $_POST['source'] !== 'brewista') {
        wp_send_json_error(['message' => 'Nguồn sản phẩm không hợp lệ.']);
    }

    $product_id = brewista_validate_custom_product_id($_POST['product_id'] ?? null);
    if (is_wp_error($product_id)) { wp_send_json_error(['message' => $product_id->get_error_message()]); }
    $prices = brewista_validate_product_prices($_POST['price'] ?? null, $_POST['sale_price'] ?? '');
    if (is_wp_error($prices)) { wp_send_json_error(['message' => $prices->get_error_message()]); }
    $price = $prices['price'];
    $sale_price = $prices['sale_price'];
    $stock      = (isset($_POST['stock']) && $_POST['stock'] === 'out') ? 'out' : 'in';

    if ($product_id <= 0 || get_post_type($product_id) !== 'brewista_product') {
        wp_send_json_error(['message' => 'Sản phẩm không hợp lệ.']);
    }
    if ($sale_price > 0 && $sale_price >= $price) {
        wp_send_json_error(['message' => 'Giá khuyến mãi phải nhỏ hơn giá bán gốc.']);
    }

    $saved = brewista_inventory_save_prices($product_id, $prices, $_POST);
    if (is_wp_error($saved)) { brewista_inventory_ajax_error($saved); }
    wp_send_json_success([
        'message' => 'Đã cập nhật giá & trạng thái!',
        'price_fmt' => brewista_format_price($sale_price > 0 && $sale_price < $price ? $sale_price : $price),
    ] + $saved);
});

add_action('wp_ajax_brewista_owner_delete_product', function () {
    brewista_require_owner();

    $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
    if ($product_id <= 0 || get_post_type($product_id) !== 'brewista_product') {
        wp_send_json_error(['message' => 'Sản phẩm không hợp lệ.']);
    }

    $saved = brewista_inventory_archive_product($product_id);
    if (is_wp_error($saved)) { brewista_inventory_ajax_error($saved); }
    wp_send_json_success(['message' => 'Đã lưu trữ sản phẩm.'] + $saved);
});

add_action('wp_ajax_brewista_owner_save_blog', function () {
    brewista_require_owner();

    $post_id  = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    $title    = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
    $category = isset($_POST['category']) ? sanitize_text_field(wp_unslash($_POST['category'])) : '';
    $excerpt  = isset($_POST['excerpt']) ? sanitize_textarea_field(wp_unslash($_POST['excerpt'])) : '';
    $content  = isset($_POST['content']) ? wp_kses_post(wp_unslash($_POST['content'])) : '';
    $cover    = isset($_POST['cover_url']) ? brewista_sanitize_http_url((string) wp_unslash($_POST['cover_url'])) : '';

    if ($title === '' || $content === '') {
        wp_send_json_error(['message' => 'Vui lòng nhập tiêu đề và nội dung bài viết.']);
    }

    $uploaded_url = brewista_handle_image_upload('cover_file');
    if (is_wp_error($uploaded_url)) {
        wp_send_json_error(['message' => $uploaded_url->get_error_message()]);
    }
    if ($uploaded_url !== '') {
        $cover = $uploaded_url;
    }

    $post_data = [
        'post_title'   => $title,
        'post_excerpt' => $excerpt,
        'post_content' => $content,
        'post_status'  => 'publish',
        'post_type'    => 'post',
    ];

    if ($post_id > 0 && get_post_type($post_id) === 'post') {
        $post_data['ID'] = $post_id;
        $saved_id = wp_update_post($post_data, true);
    } else {
        $saved_id = wp_insert_post($post_data, true);
    }

    if (is_wp_error($saved_id) || !$saved_id) {
        wp_send_json_error(['message' => 'Không thể lưu bài viết.']);
    }

    if ($category !== '') {
        $term = term_exists($category, 'category');
        if (!$term) {
            $term = wp_insert_term($category, 'category');
        }
        if (!is_wp_error($term) && isset($term['term_id'])) {
            wp_set_post_categories($saved_id, [(int) $term['term_id']]);
        }
    }

    update_post_meta($saved_id, '_brewista_cover_url', $cover);

    wp_send_json_success(['message' => 'Đã lưu bài viết Blog!', 'id' => $saved_id]);
});

add_action('wp_ajax_brewista_owner_delete_blog', function () {
    brewista_require_owner();

    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    if ($post_id <= 0 || get_post_type($post_id) !== 'post') {
        wp_send_json_error(['message' => 'Bài viết không hợp lệ.']);
    }

    wp_delete_post($post_id, true);
    wp_send_json_success(['message' => 'Đã xóa bài viết.']);
});

add_action('wp_ajax_brewista_owner_update_order', function () {
    brewista_require_owner();

    $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
    $status   = isset($_POST['status']) ? sanitize_key(wp_unslash($_POST['status'])) : '';
    $statuses = brewista_order_statuses();

    if ($order_id <= 0 || get_post_type($order_id) !== 'brewista_order' || !isset($statuses[$status])) {
        wp_send_json_error(['message' => 'Thông tin đơn hàng không hợp lệ.']);
    }

    $saved = brewista_inventory_set_order_status($order_id, $status);
    if (is_wp_error($saved)) { brewista_inventory_ajax_error($saved); }

    wp_send_json_success([
        'message' => 'Đã cập nhật trạng thái đơn hàng!',
        'label'   => $statuses[$status]['label'],
        'inventory' => $saved['inventory'],
    ]);
});

/* ==========================================================================
   4. OWNER MENU MANAGEMENT (DRINK & PASTRY MENU)
   ========================================================================== */

add_action('wp_ajax_brewista_owner_save_menu', function () {
    brewista_require_owner();

    $item_id    = isset($_POST['item_id']) ? sanitize_text_field(wp_unslash($_POST['item_id'])) : '';
    $section_id = isset($_POST['section_id']) ? sanitize_key(wp_unslash($_POST['section_id'])) : 'espresso';
    $name       = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    $desc       = isset($_POST['desc']) ? sanitize_textarea_field(wp_unslash($_POST['desc'])) : '';
    $price      = isset($_POST['price']) ? (float) $_POST['price'] : 0;
    $available  = !isset($_POST['available']) || $_POST['available'] !== '0';

    if ($name === '') {
        wp_send_json_error(['message' => 'Vui lòng nhập tên món trong thực đơn.']);
    }
    if ($price <= 0) {
        wp_send_json_error(['message' => 'Giá bán món phải lớn hơn 0.']);
    }

    $sections     = brewista_get_menu_sections(true);
    $valid_sec    = false;
    foreach ($sections as $sec) {
        if ($sec['id'] === $section_id) {
            $valid_sec = true;
            break;
        }
    }
    if (!$valid_sec) {
        $section_id = 'espresso';
    }

    if ($item_id === '') {
        $item_id = 'm_' . strtolower(wp_generate_password(6, false, false));
    } else {
        foreach ($sections as $s_idx => $sec) {
            foreach ($sec['items'] as $i_idx => $it) {
                if ($it['id'] === $item_id) {
                    array_splice($sections[$s_idx]['items'], $i_idx, 1);
                    break 2;
                }
            }
        }
    }

    $new_item = [
        'id'        => $item_id,
        'name'      => $name,
        'desc'      => $desc,
        'price'     => $price,
        'available' => $available,
    ];

    foreach ($sections as $s_idx => $sec) {
        if ($sec['id'] === $section_id) {
            $sections[$s_idx]['items'][] = $new_item;
            break;
        }
    }

    update_option('brewista_menu_sections', $sections, false);
    wp_send_json_success(['message' => 'Đã lưu món vào thực đơn!', 'id' => $item_id]);
});

add_action('wp_ajax_brewista_owner_quick_menu', function () {
    brewista_require_owner();

    $item_id   = isset($_POST['item_id']) ? sanitize_text_field(wp_unslash($_POST['item_id'])) : '';
    $price     = isset($_POST['price']) ? (float) $_POST['price'] : 0;
    $available = !isset($_POST['available']) || $_POST['available'] !== '0';

    if ($item_id === '' || $price <= 0) {
        wp_send_json_error(['message' => 'Giá món không hợp lệ (phải lớn hơn 0).']);
    }

    $sections = brewista_get_menu_sections(true);
    $found    = false;
    foreach ($sections as $s_idx => $sec) {
        foreach ($sec['items'] as $i_idx => $it) {
            if ($it['id'] === $item_id) {
                $sections[$s_idx]['items'][$i_idx]['price']     = $price;
                $sections[$s_idx]['items'][$i_idx]['available'] = $available;
                $found = true;
                break 2;
            }
        }
    }

    if (!$found) {
        wp_send_json_error(['message' => 'Không tìm thấy món cần cập nhật.']);
    }

    update_option('brewista_menu_sections', $sections, false);
    wp_send_json_success(['message' => 'Đã cập nhật giá thực đơn!', 'price_fmt' => brewista_format_price($price)]);
});

add_action('wp_ajax_brewista_owner_delete_menu', function () {
    brewista_require_owner();

    $item_id = isset($_POST['item_id']) ? sanitize_text_field(wp_unslash($_POST['item_id'])) : '';
    if ($item_id === '') {
        wp_send_json_error(['message' => 'Món không hợp lệ.']);
    }

    $sections = brewista_get_menu_sections(true);
    $found    = false;
    foreach ($sections as $s_idx => $sec) {
        foreach ($sec['items'] as $i_idx => $it) {
            if ($it['id'] === $item_id) {
                array_splice($sections[$s_idx]['items'], $i_idx, 1);
                $found = true;
                break 2;
            }
        }
    }

    if (!$found) {
        wp_send_json_error(['message' => 'Không tìm thấy món cần xóa.']);
    }

    update_option('brewista_menu_sections', $sections, false);
    wp_send_json_success(['message' => 'Đã xóa món khỏi thực đơn.']);
});

add_action('wp_ajax_brewista_owner_reset_menu', function () {
    brewista_require_owner();
    delete_option('brewista_menu_sections');
    wp_send_json_success(['message' => 'Đã khôi phục thực đơn mặc định!']);
});

/* ==========================================================================
   5. OWNER COUPON MANAGEMENT (WOOCOMMERCE SHOP_COUPON)
   ========================================================================== */

add_action('wp_ajax_brewista_owner_save_coupon', function () {
    brewista_require_owner();

    $coupon_id = isset($_POST['coupon_id']) ? absint($_POST['coupon_id']) : 0;
    $input     = [
        'coupon_id'     => $coupon_id,
        'code'          => isset($_POST['code']) ? wp_unslash($_POST['code']) : '',
        'discount_type' => isset($_POST['discount_type']) ? wp_unslash($_POST['discount_type']) : '',
        'amount'        => isset($_POST['amount']) ? wp_unslash($_POST['amount']) : '',
        'min_amount'    => isset($_POST['min_amount']) ? wp_unslash($_POST['min_amount']) : '',
        'expiry_date'   => isset($_POST['expiry_date']) ? wp_unslash($_POST['expiry_date']) : '',
        'description'   => isset($_POST['description']) ? wp_unslash($_POST['description']) : '',
    ];

    $saved = brewista_owner_save_coupon_record($input);
    if (is_wp_error($saved)) {
        wp_send_json_error(['message' => $saved->get_error_message()], 400);
    }

    wp_send_json_success([
        'message' => $coupon_id > 0 ? 'Đã cập nhật mã giảm giá thành công!' : 'Đã tạo mã giảm giá thành công!',
        'coupon'  => $saved,
    ]);
});

add_action('wp_ajax_brewista_owner_toggle_coupon', function () {
    brewista_require_owner();

    $coupon_id = isset($_POST['coupon_id']) ? absint($_POST['coupon_id']) : 0;
    if ($coupon_id <= 0 || get_post_type($coupon_id) !== 'shop_coupon') {
        wp_send_json_error(['message' => 'Mã giảm giá không hợp lệ.'], 400);
    }

    $current_status = get_post_status($coupon_id);
    $new_status     = ($current_status === 'publish') ? 'draft' : 'publish';

    $updated = wp_update_post([
        'ID'          => $coupon_id,
        'post_status' => $new_status,
    ], true);

    if (is_wp_error($updated) || !$updated) {
        wp_send_json_error(['message' => 'Không thể cập nhật trạng thái mã giảm giá.'], 500);
    }

    brewista_owner_flush_coupon_cache($coupon_id);

    wp_send_json_success([
        'message' => $new_status === 'publish' ? 'Đã bật lại mã giảm giá!' : 'Đã tạm tắt mã giảm giá!',
        'status'  => $new_status,
    ]);
});

add_action('wp_ajax_brewista_owner_delete_coupon', function () {
    brewista_require_owner();

    $coupon_id = isset($_POST['coupon_id']) ? absint($_POST['coupon_id']) : 0;
    if ($coupon_id <= 0 || get_post_type($coupon_id) !== 'shop_coupon') {
        wp_send_json_error(['message' => 'Mã giảm giá không hợp lệ.'], 400);
    }

    $deleted = wp_delete_post($coupon_id, true);
    if (!$deleted) {
        wp_send_json_error(['message' => 'Không thể xóa mã giảm giá.'], 500);
    }

    brewista_owner_flush_coupon_cache($coupon_id);

    wp_send_json_success(['message' => 'Đã xóa mã giảm giá.']);
});
