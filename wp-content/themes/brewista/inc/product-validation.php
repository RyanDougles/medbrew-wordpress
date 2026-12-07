<?php
/** Shared whole-VND input validation. No catalog values are changed here. */
if (!defined('ABSPATH')) { exit; }

/** Technical precision ceiling shared by PHP integer arithmetic and browser JSON. */
function brewista_max_safe_vnd_amount() {
    return PHP_INT_SIZE >= 8 ? 9007199254740991 : PHP_INT_MAX;
}

/** @return int|WP_Error Parse canonical VND without applying mutable business policy. */
function brewista_parse_vnd_amount($raw) {
    if ((!is_string($raw) && !is_int($raw)) || !preg_match('/\A(?:0|[1-9][0-9]*)\z/D', (string) $raw)) {
        return new WP_Error('invalid_price', 'Giá phải là số nguyên VNĐ, chỉ gồm chữ số, không có dấu phân cách hoặc khoảng trắng.');
    }
    $digits = (string) $raw;
    $max = (string) brewista_max_safe_vnd_amount();
    if (strlen($digits) > strlen($max) || (strlen($digits) === strlen($max) && strcmp($digits, $max) > 0)) {
        return new WP_Error('price_overflow', 'Giá vượt quá giới hạn xử lý của hệ thống.');
    }
    return (int) $digits;
}

/** @return int|WP_Error Canonical VND representable exactly by PHP and JavaScript. */
function brewista_validate_vnd_price($raw, $allow_zero = true) {
    $price = brewista_parse_vnd_amount($raw);
    if (is_wp_error($price)) { return $price; }
    if (!$allow_zero && $price === 0) {
        return new WP_Error('invalid_price', 'Giá bán phải lớn hơn 0.');
    }
    // No business ceiling is assumed. Configure only after owner confirmation.
    $cap = apply_filters('brewista_vnd_price_cap', null);
    if (is_int($cap) && $cap >= 0 && $price > $cap) {
        return new WP_Error('price_cap', 'Giá vượt quá mức tối đa cửa hàng đã thiết lập.');
    }
    return $price;
}

/** @return array|WP_Error */
function brewista_validate_product_prices($regular_raw, $sale_raw = '') {
    $regular = brewista_validate_vnd_price($regular_raw, true);
    if (is_wp_error($regular)) { return $regular; }
    $sale = $sale_raw === '' ? 0 : brewista_validate_vnd_price($sale_raw, true);
    if (is_wp_error($sale)) { return $sale; }
    if ($sale > 0 && $sale >= $regular) {
        return new WP_Error('invalid_sale', 'Giá khuyến mãi phải nhỏ hơn giá bán gốc.');
    }
    return ['price' => $regular, 'sale_price' => $sale];
}

/** A supplied ID is never coerced to a different product or to a create request. */
function brewista_validate_custom_product_id($raw, $allow_create = false) {
    if ($allow_create && ($raw === '0' || $raw === 0)) { return 0; }
    if ((!is_int($raw) && !is_string($raw)) || !preg_match('/\A[1-9][0-9]*\z/D', (string) $raw)
        || strlen((string) $raw) > strlen((string) PHP_INT_MAX)
        || (strlen((string) $raw) === strlen((string) PHP_INT_MAX) && strcmp((string) $raw, (string) PHP_INT_MAX) > 0)
        || get_post_type((int) $raw) !== 'brewista_product') {
        return new WP_Error('invalid_product', 'Sản phẩm không hợp lệ hoặc không thuộc danh mục quản lý này.');
    }
    return (int) $raw;
}
