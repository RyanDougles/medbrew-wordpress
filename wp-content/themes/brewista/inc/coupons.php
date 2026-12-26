<?php
/**
 * Brewista Owner Studio – Coupon Management (WooCommerce shop_coupon compatible).
 *
 * PHP 7.4+ & 8.3 compatible.
 */
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Format a numeric coupon value cleanly for WooCommerce post meta.
 *
 * @param float $value Numeric value.
 * @return string
 */
function brewista_owner_format_coupon_number($value) {
    $num = (float) $value;
    if (abs($num - round($num)) < 0.00001) {
        return (string) (int) round($num);
    }
    return rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
}

/**
 * Convert a validated YYYY-MM-DD date string to a Unix timestamp for WooCommerce `date_expires`.
 *
 * @param string $ymd Validated YYYY-MM-DD date string.
 * @return string Unix timestamp string or empty string.
 */
function brewista_owner_coupon_date_to_timestamp($ymd) {
    $ymd = trim((string) $ymd);
    if ($ymd === '') {
        return '';
    }

    try {
        $tz = function_exists('wp_timezone') ? wp_timezone() : new DateTimeZone('UTC');
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd, $tz);
        if ($dt instanceof DateTimeImmutable) {
            return (string) $dt->getTimestamp();
        }
    } catch (Exception $e) {
        // Fallback below.
    }

    $ts = strtotime($ymd . ' 00:00:00 UTC');
    return ($ts !== false && $ts > 0) ? (string) $ts : '';
}

/**
 * Normalize a raw `date_expires` meta value into YYYY-MM-DD or empty string.
 *
 * @param mixed $raw_expires Raw post meta value.
 * @return string
 */
function brewista_owner_coupon_timestamp_to_date($raw_expires) {
    if ($raw_expires === null || $raw_expires === '' || $raw_expires === false) {
        return '';
    }

    if (is_numeric($raw_expires)) {
        $ts = (int) $raw_expires;
        if ($ts <= 0) {
            return '';
        }
        return function_exists('wp_date') ? (string) wp_date('Y-m-d', $ts) : gmdate('Y-m-d', $ts);
    }

    if (is_string($raw_expires)) {
        $trimmed = trim($raw_expires);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return $trimmed;
        }
    }

    return '';
}

/**
 * Invalidate coupon caches after create, update, toggle, or delete.
 *
 * @param int $coupon_id Coupon post ID.
 */
function brewista_owner_flush_coupon_cache($coupon_id) {
    $coupon_id = absint($coupon_id);
    if ($coupon_id > 0) {
        clean_post_cache($coupon_id);
    }
    delete_transient('rest_api_coupons_type_count');
    if (class_exists('WC_Cache_Helper') && method_exists('WC_Cache_Helper', 'invalidate_cache_group')) {
        WC_Cache_Helper::invalidate_cache_group('coupons');
    }
}

/**
 * Format a single `shop_coupon` post into a normalized associative array.
 *
 * @param int|WP_Post $post_or_id Coupon post object or ID.
 * @return array<string, mixed>|null
 */
function brewista_owner_format_coupon($post_or_id) {
    $post = ($post_or_id instanceof WP_Post) ? $post_or_id : get_post(absint($post_or_id));
    if (!$post || $post->post_type !== 'shop_coupon') {
        return null;
    }

    $id            = (int) $post->ID;
    $status        = ($post->post_status === 'publish') ? 'publish' : 'draft';
    $code          = strtoupper(trim((string) $post->post_title));
    $discount_type = '';
    $amount        = 0.0;
    $min_amount    = 0.0;
    $expiry_date   = '';
    $description   = (string) $post->post_excerpt;
    $usage_count   = 0;

    $loaded_wc = false;
    if (class_exists('WC_Coupon')) {
        try {
            $wc_coupon = new WC_Coupon($id);
            if ((int) $wc_coupon->get_id() === $id) {
                $wc_code = strtoupper(trim((string) $wc_coupon->get_code()));
                if ($wc_code !== '') {
                    $code = $wc_code;
                }
                $discount_type = (string) $wc_coupon->get_discount_type();
                $amount        = (float) $wc_coupon->get_amount();
                $min_amount    = (float) $wc_coupon->get_minimum_amount();
                $date_expires  = $wc_coupon->get_date_expires();
                if (is_object($date_expires) && method_exists($date_expires, 'date')) {
                    $expiry_date = (string) $date_expires->date('Y-m-d');
                }
                $description = (string) $wc_coupon->get_description();
                $usage_count = (int) $wc_coupon->get_usage_count();
                $loaded_wc   = true;
            }
        } catch (Exception $e) {
            $loaded_wc = false;
        }
    }

    if (!$loaded_wc) {
        $discount_type = (string) get_post_meta($id, 'discount_type', true);
        $amount        = (float) get_post_meta($id, 'coupon_amount', true);
        $min_amount    = (float) get_post_meta($id, 'minimum_amount', true);
        $expiry_date   = brewista_owner_coupon_timestamp_to_date(get_post_meta($id, 'date_expires', true));
        $usage_count   = (int) get_post_meta($id, 'usage_count', true);
    }

    if ($discount_type === '') {
        $discount_type = 'fixed_cart';
    }

    return [
        'id'            => $id,
        'code'          => $code,
        'discount_type' => $discount_type,
        'amount'        => $amount,
        'min_amount'    => $min_amount,
        'expiry_date'   => $expiry_date,
        'description'   => $description,
        'usage_count'   => $usage_count,
        'status'        => $status,
    ];
}

/**
 * Retrieve all `shop_coupon` records (`publish` & `draft`) for the Owner Studio.
 *
 * @return array<int, array<string, mixed>>
 */
function brewista_owner_get_coupons() {
    $posts = get_posts([
        'post_type'      => 'shop_coupon',
        'post_status'    => ['publish', 'draft'],
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ]);

    $coupons = [];
    foreach ($posts as $post) {
        $formatted = brewista_owner_format_coupon($post);
        if ($formatted !== null) {
            $coupons[] = $formatted;
        }
    }

    return $coupons;
}

/**
 * Check whether another `shop_coupon` post already uses the given code (case-insensitive).
 *
 * @param string $code       Normalized uppercase coupon code.
 * @param int    $exclude_id Coupon ID to exclude when editing.
 * @return bool
 */
function brewista_owner_coupon_code_exists($code, $exclude_id = 0) {
    global $wpdb;

    $exclude_id = absint($exclude_id);
    $sql = $wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts}
         WHERE post_type = 'shop_coupon'
           AND post_status IN ('publish', 'draft', 'pending', 'private')
           AND LOWER(post_title) = LOWER(%s)
           AND ID != %d
         LIMIT 1",
        (string) $code,
        $exclude_id
    );

    return (int) $wpdb->get_var($sql) > 0;
}

/**
 * Validate, sanitize, and persist a `shop_coupon` record.
 *
 * @param array<string, mixed> $input Raw coupon input data.
 * @return array<string, mixed>|WP_Error Normalized coupon array on success, WP_Error on validation/save failure.
 */
function brewista_owner_save_coupon_record($input) {
    if (!is_array($input)) {
        return new WP_Error('invalid_input', 'Dữ liệu mã giảm giá không hợp lệ.');
    }

    $coupon_id = isset($input['coupon_id']) ? absint($input['coupon_id']) : 0;
    $existing_status = 'publish';
    if ($coupon_id > 0) {
        $existing_post = get_post($coupon_id);
        if (!$existing_post || $existing_post->post_type !== 'shop_coupon') {
            return new WP_Error('invalid_coupon', 'Không tìm thấy mã giảm giá cần cập nhật.');
        }
        $existing_status = ($existing_post->post_status === 'draft') ? 'draft' : 'publish';
    }

    $raw_code = isset($input['code']) && is_scalar($input['code']) ? (string) $input['code'] : '';
    $code     = strtoupper(trim($raw_code));
    if (!preg_match('/^[A-Z0-9_-]{3,32}$/', $code)) {
        return new WP_Error(
            'invalid_code',
            'Mã giảm giá phải từ 3–32 ký tự, chỉ gồm chữ in hoa A-Z, số 0-9, dấu gạch ngang (-) hoặc gạch dưới (_).'
        );
    }

    if (brewista_owner_coupon_code_exists($code, $coupon_id)) {
        return new WP_Error('duplicate_code', 'Mã giảm giá này đã tồn tại. Vui lòng chọn mã khác.');
    }

    $raw_type      = isset($input['discount_type']) && is_scalar($input['discount_type']) ? (string) $input['discount_type'] : '';
    $discount_type = sanitize_key($raw_type);
    if (!in_array($discount_type, ['percent', 'fixed_cart'], true)) {
        return new WP_Error('invalid_discount_type', 'Loại giảm giá không hợp lệ.');
    }

    $raw_amount = isset($input['amount']) && is_scalar($input['amount']) ? trim((string) $input['amount']) : '';
    if ($raw_amount === '' || !is_numeric($raw_amount)) {
        return new WP_Error('invalid_amount', 'Vui lòng nhập mức giảm giá hợp lệ.');
    }
    $amount = (float) $raw_amount;
    if (!is_finite($amount) || $amount <= 0) {
        return new WP_Error('invalid_amount', 'Mức giảm giá phải lớn hơn 0.');
    }
    if ($discount_type === 'percent' && $amount > 100) {
        return new WP_Error('invalid_percent', 'Mức giảm theo phần trăm không được vượt quá 100%.');
    }

    $raw_min = isset($input['min_amount']) && is_scalar($input['min_amount']) ? trim((string) $input['min_amount']) : '';
    if ($raw_min === '') {
        $min_amount = 0.0;
    } else {
        if (!is_numeric($raw_min)) {
            return new WP_Error('invalid_min_amount', 'Giá trị đơn hàng tối thiểu không hợp lệ.');
        }
        $min_amount = (float) $raw_min;
        if (!is_finite($min_amount) || $min_amount < 0) {
            return new WP_Error('invalid_min_amount', 'Giá trị đơn hàng tối thiểu phải lớn hơn hoặc bằng 0.');
        }
    }

    $raw_expiry  = isset($input['expiry_date']) && is_scalar($input['expiry_date']) ? trim((string) $input['expiry_date']) : '';
    $expiry_date = '';
    if ($raw_expiry !== '') {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw_expiry, $matches)) {
            return new WP_Error('invalid_expiry_date', 'Ngày hết hạn không hợp lệ (định dạng YYYY-MM-DD).');
        }
        if (!checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            return new WP_Error('invalid_expiry_date', 'Ngày hết hạn không tồn tại trên lịch.');
        }
        $expiry_date = $raw_expiry;
    }

    $raw_desc    = isset($input['description']) && is_scalar($input['description']) ? (string) $input['description'] : '';
    $description = sanitize_text_field($raw_desc);

    $post_data = [
        'post_title'   => $code,
        'post_excerpt' => $description,
        'post_content' => '',
        'post_status'  => $existing_status,
        'post_type'    => 'shop_coupon',
    ];

    if ($coupon_id > 0) {
        $post_data['ID'] = $coupon_id;
        $saved_id        = wp_update_post($post_data, true);
    } else {
        $post_data['post_author'] = get_current_user_id();
        $saved_id                 = wp_insert_post($post_data, true);
    }

    if (is_wp_error($saved_id) || !$saved_id) {
        return new WP_Error('save_failed', 'Không thể lưu mã giảm giá. Vui lòng thử lại.');
    }

    $saved_id = (int) $saved_id;

    update_post_meta($saved_id, 'discount_type', $discount_type);
    update_post_meta($saved_id, 'coupon_amount', brewista_owner_format_coupon_number($amount));
    update_post_meta($saved_id, 'minimum_amount', $min_amount > 0 ? brewista_owner_format_coupon_number($min_amount) : '');
    update_post_meta($saved_id, 'date_expires', brewista_owner_coupon_date_to_timestamp($expiry_date));
    update_post_meta($saved_id, 'individual_use', 'no');

    brewista_owner_flush_coupon_cache($saved_id);

    $formatted = brewista_owner_format_coupon($saved_id);
    if ($formatted === null) {
        return new WP_Error('load_failed', 'Đã lưu nhưng không thể đọc lại thông tin mã giảm giá.');
    }

    return $formatted;
}
