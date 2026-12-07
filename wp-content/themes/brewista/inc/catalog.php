<?php
/**
 * Brewista Catalog, Orders, Breadcrumbs, and Auto-Page Setup.
 */
if (!defined('ABSPATH')) {
    exit;
}
require_once __DIR__ . '/product-validation.php';
require_once __DIR__ . '/inventory.php';

/**
 * Register custom post types for simple products and customer orders.
 */
add_action('init', function () {
    register_post_type('brewista_product', [
        'labels' => [
            'name'          => 'Sản phẩm Cà phê',
            'singular_name' => 'Sản phẩm',
        ],
        'public'      => false,
        'show_ui'     => false,
        'supports'    => ['title', 'editor', 'thumbnail'],
        'has_archive' => false,
    ]);

    register_post_type('brewista_order', [
        'labels' => [
            'name'          => 'Đơn hàng MedBrew',
            'singular_name' => 'Đơn hàng',
        ],
        'public'      => false,
        'show_ui'     => false,
        'supports'    => ['title'],
        'has_archive' => false,
    ]);
});

/**
 * Automatically create core pages (Shop, Menu, About Us, Blog, Địa chỉ, Tài khoản, Giỏ hàng) once
 * and flush rewrite rules so pretty permalinks (like /shop/ and /gio-hang/) do not 404.
 */
add_action('init', function () {
    if (get_option('brewista_pages_v5_ready')) {
        return;
    }

    $pages = [
        'shop'      => ['title' => 'Cửa hàng', 'template' => 'page-shop.php'],
        'menu'      => ['title' => 'Thực đơn', 'template' => 'page-menu.php'],
        'about-us'  => ['title' => 'Về chúng tôi', 'template' => 'page-about-us.php'],
        'blog'      => ['title' => 'Blog', 'template' => 'page-blog.php'],
        'dia-chi'   => ['title' => 'Địa chỉ & Liên hệ', 'template' => 'page-dia-chi.php'],
        'tai-khoan' => ['title' => 'Tài khoản', 'template' => 'page-tai-khoan.php'],
        'gio-hang'  => ['title' => 'Giỏ hàng', 'template' => 'page-gio-hang.php'],
    ];

    $wc_shop_id = function_exists('wc_get_page_id') ? (int) wc_get_page_id('shop') : 0;
    $wc_cart_id = function_exists('wc_get_page_id') ? (int) wc_get_page_id('cart') : 0;

    foreach ($pages as $slug => $info) {
        $existing = get_page_by_path($slug);
        if (!$existing) {
            $page_id = wp_insert_post([
                'post_title'   => $info['title'],
                'post_name'    => $slug,
                'post_status'  => 'publish',
                'post_type'    => 'page',
                'post_content' => '',
            ]);
            if ($page_id && !is_wp_error($page_id)) {
                update_post_meta($page_id, '_wp_page_template', $info['template']);
            }
        } elseif (
            $existing->post_status === 'publish'
            && (int) $existing->ID !== $wc_shop_id
            && (int) $existing->ID !== $wc_cart_id
        ) {
            $current_tpl = (string) get_post_meta($existing->ID, '_wp_page_template', true);
            if ($current_tpl === '' || $current_tpl === 'default') {
                update_post_meta($existing->ID, '_wp_page_template', $info['template']);
            }
        }
    }

    flush_rewrite_rules(false);
    update_option('brewista_pages_v5_ready', 1);
}, 20);

add_action('after_switch_theme', function () {
    delete_option('brewista_pages_v5_ready');
    flush_rewrite_rules(false);
});

/**
 * Get URL for a core theme page by slug with safe fallback.
 *
 * @param string $slug Page slug.
 * @return string
 */
function brewista_page_url($slug) {
    $page = get_page_by_path($slug);
    if ($page && $page->post_status === 'publish') {
        return get_permalink($page->ID);
    }
    if ($slug === 'shop' && function_exists('wc_get_page_permalink')) {
        $wc_shop = wc_get_page_permalink('shop');
        if ($wc_shop) {
            return $wc_shop;
        }
    }
    return home_url('/' . ltrim($slug, '/') . '/');
}

/**
 * Format numeric price cleanly in VND.
 *
 * @param float|int|string $amount Raw price amount.
 * @return string
 */
function brewista_format_price($amount) {
    $val = (float) $amount;
    if ($val <= 0) {
        return 'Liên hệ';
    }
    return number_format($val, 0, ',', '.') . '₫';
}

/**
 * Keep accepted custom whole-VND amounts exact through HTML and JSON output.
 * Other legacy values retain their existing read-only display behavior.
 */
function brewista_catalog_price_amount($raw) {
    $integer = brewista_parse_vnd_amount($raw);
    return is_wp_error($integer) ? max(0.0, (float) $raw) : $integer;
}

/**
 * Allowed coffee bean categories.
 *
 * @return array<string, string>
 */
function brewista_bean_categories() {
    return [
        'arabica'   => 'Arabica',
        'robusta'   => 'Robusta',
        'blend'     => 'Blend (Phối trộn)',
        'specialty' => 'Culi / Đặc sản',
        'gift'      => 'Dụng cụ & Quà tặng',
    ];
}

/**
 * Allowed roast levels.
 *
 * @return array<string, string>
 */
function brewista_roast_levels() {
    return [
        'light'  => 'Light Roast (Rang nhạt)',
        'medium' => 'Medium Roast (Rang vừa)',
        'dark'   => 'Dark Roast (Rang đậm)',
    ];
}

/**
 * Allowed coffee grind options for cart & checkout.
 *
 * @return array<string, string>
 */
function brewista_grind_options() {
    return [
        'whole'    => 'Nguyên hạt',
        'phin'     => 'Xay pha Phin',
        'espresso' => 'Xay pha Máy (Espresso)',
        'pourover' => 'Xay Pour Over / V60',
    ];
}

/**
 * Allowed order statuses with labels and step index for progress tracking.
 *
 * @return array<string, array{label:string, step:int, color:string}>
 */
function brewista_order_statuses() {
    return [
        'pending'    => ['label' => 'Chờ xác nhận', 'step' => 1, 'color' => '#9a5b25'],
        'processing' => ['label' => 'Đang rang & chuẩn bị', 'step' => 2, 'color' => '#6b3f1d'],
        'shipping'   => ['label' => 'Đang giao hàng', 'step' => 3, 'color' => '#1e5a96'],
        'completed'  => ['label' => 'Hoàn thành', 'step' => 4, 'color' => '#216e45'],
        'cancelled'  => ['label' => 'Đã hủy', 'step' => 0, 'color' => '#b42318'],
    ];
}

/**
 * Retrieve all published Brewista products (and WooCommerce products if any exist).
 *
 * @param int $limit Max products to return (-1 for all).
 * @return array<int, array<string, mixed>>
 */
function brewista_get_products($limit = -1) {
    $out = [];

    $posts = get_posts([
        'post_type'      => 'brewista_product',
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ]);

    $cats   = brewista_bean_categories();
    $roasts = brewista_roast_levels();

    foreach ($posts as $post) {
        $id         = (int) $post->ID;
        $price      = brewista_catalog_price_amount(get_post_meta($id, '_brewista_price', true));
        $sale_price = brewista_catalog_price_amount(get_post_meta($id, '_brewista_sale_price', true));
        $cat_key    = sanitize_key((string) get_post_meta($id, '_brewista_category', true));
        $roast_key  = sanitize_key((string) get_post_meta($id, '_brewista_roast', true));
        $weight     = (string) get_post_meta($id, '_brewista_weight', true);
        $notes      = (string) get_post_meta($id, '_brewista_notes', true);
        $inventory  = brewista_inventory_product_state($id);
        $image_url  = (string) get_post_meta($id, '_brewista_image_url', true);
        $attachment_id = $image_url !== '' ? (int) attachment_url_to_postid($image_url) : (int) get_post_thumbnail_id($id);

        if (!$image_url && has_post_thumbnail($id)) {
            $image_url = (string) get_the_post_thumbnail_url($id, 'medium');
        }

        $has_sale        = ($price > 0 && $sale_price > 0 && $sale_price < $price);
        $effective_price = $has_sale ? $sale_price : $price;
        $valid_cat       = isset($cats[$cat_key]) ? $cat_key : 'arabica';
        $valid_roast     = isset($roasts[$roast_key]) ? $roast_key : 'medium';

        $out[] = [
            'id'              => $id,
            'source'          => 'brewista',
            'name'            => $post->post_title,
            'description'     => $post->post_content,
            'price'           => $price,
            'sale_price'      => $has_sale ? $sale_price : 0,
            'effective_price' => $effective_price,
            'price_html'      => $has_sale
                ? '<del>' . esc_html(brewista_format_price($price)) . '</del> <ins>' . esc_html(brewista_format_price($sale_price)) . '</ins>'
                : esc_html(brewista_format_price($price)),
            'category'        => $valid_cat,
            'category_label'  => $cats[$valid_cat],
            'roast'           => $valid_roast,
            'roast_label'     => $roasts[$valid_roast],
            'weight'          => $weight ? $weight : '250g',
            'notes'           => $notes,
            'stock_quantity'  => $inventory['stock_quantity'],
            'stock_revision'  => $inventory['stock_revision'],
            'stock_status'    => $inventory['stock_status'],
            'stock_managed'   => $inventory['stock_managed'],
            'in_stock'        => $inventory['in_stock'],
            'image_url'       => $image_url,
            'attachment_id'   => $attachment_id,
            'url'             => brewista_page_url('shop') . '#product-' . $id,
        ];
    }

    if (class_exists('WooCommerce') && function_exists('wc_get_products')) {
        $wc_limit = $limit > 0 ? max(0, $limit - count($out)) : -1;
        if ($limit <= 0 || $wc_limit > 0) {
            $wc_unit = get_option('woocommerce_weight_unit', 'g');
            $wc_unit = ($wc_unit !== '' && $wc_unit !== false) ? (string) $wc_unit : 'g';

            foreach (wc_get_products(['limit' => $wc_limit, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC']) as $p) {
                $pid       = (int) $p->get_id();
                $img_id    = $p->get_image_id();
                $raw_reg   = $p->get_regular_price();
                $reg_price = max(0.0, (float) $raw_reg);
                $sal_price = max(0.0, (float) $p->get_sale_price());
                $eff_price = max(0.0, (float) $p->get_price());
                if ($p->is_type('variable') && ($raw_reg === '' || $reg_price <= 0)) {
                    if (method_exists($p, 'get_variation_regular_price')) {
                        $reg_price = max(0.0, (float) $p->get_variation_regular_price('min'));
                    }
                    if (method_exists($p, 'get_variation_sale_price')) {
                        $sal_price = max(0.0, (float) $p->get_variation_sale_price('min'));
                    }
                }
                $display_reg = $reg_price > 0 ? $reg_price : $eff_price;
                $has_wc_sale = ($display_reg > 0 && $sal_price > 0 && $sal_price < $display_reg);
                $terms     = get_the_terms($pid, 'product_cat');
                $cat_slug  = '';
                $cat_lbl   = 'Cà phê hạt';
                if (is_array($terms) && !empty($terms)) {
                    // Stable priority follows the public category list, independent of term order.
                    $term_slugs = array_map(static function ($term) { return $term->slug; }, $terms);
                    foreach ($cats as $key => $label) {
                        if (in_array($key, $term_slugs, true)) {
                            $cat_slug = $key;
                            $cat_lbl = $label;
                            break;
                        }
                    }
                }
                $raw_weight = (string) $p->get_weight();

                $out[] = [
                    'id'              => $pid,
                    'source'          => 'woocommerce',
                    'name'            => $p->get_name(),
                    'description'     => wp_strip_all_tags($p->get_short_description() ?: $p->get_description()),
                    'price'           => $display_reg,
                    'sale_price'      => $has_wc_sale ? $sal_price : 0.0,
                    'effective_price' => $eff_price > 0 ? $eff_price : ($has_wc_sale ? $sal_price : $display_reg),
                    'price_html'      => $p->get_price_html() ?: esc_html(brewista_format_price($eff_price)),
                    'category'        => $cat_slug,
                    'category_label'  => $cat_lbl,
                    'roast'           => 'medium',
                    'roast_label'     => $roasts['medium'],
                    'weight'          => $raw_weight !== '' ? $raw_weight . $wc_unit : '250g',
                    'notes'           => '',
                    'stock_quantity'  => $p->managing_stock() && $p->get_stock_quantity() !== null ? (int) $p->get_stock_quantity() : null,
                    'stock_revision'  => 0,
                    'stock_status'    => $p->is_in_stock() ? 'in' : 'out',
                    'stock_managed'   => (bool) $p->managing_stock(),
                    'in_stock'        => $p->is_in_stock(),
                    'image_url'       => $img_id ? (string) wp_get_attachment_image_url($img_id, 'medium') : '',
                    'attachment_id'   => (int) $img_id,
                    'url'             => (string) get_permalink($pid),
                ];
            }
        }
    }

    return $out;
}

/** Responsive Media Library image, or escaped URL fallback without remote probes. */
function brewista_product_image($product, $size = 'medium', $attributes = []) {
    $attributes = array_merge(['alt' => (string) ($product['name'] ?? ''), 'loading' => 'lazy', 'decoding' => 'async'], $attributes);
    if (!empty($product['attachment_id'])) {
        $html = wp_get_attachment_image((int) $product['attachment_id'], $size, false, $attributes);
        if ($html) { return $html; }
    }
    $url = (string) ($product['image_url'] ?? '');
    if (!in_array(strtolower((string) wp_parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) { return ''; }
    $safe_url = esc_url($url);
    if ($safe_url === '') { return ''; }
    foreach (['width', 'height'] as $dimension) {
        if (!empty($product['image_' . $dimension]) && !isset($attributes[$dimension])) {
            $attributes[$dimension] = (int) $product['image_' . $dimension];
        }
    }
    $html = '<img src="' . $safe_url . '"';
    // Limit fallback attributes; no inline handlers or unvalidated src/srcset overrides.
    foreach (['alt', 'class', 'width', 'height', 'loading', 'decoding', 'fetchpriority', 'sizes'] as $key) {
        if (isset($attributes[$key])) { $html .= ' ' . $key . '="' . esc_attr((string) $attributes[$key]) . '"'; }
    }
    return $html . '>';
}

/**
 * Build JSON payload for quick-view product modal.
 *
 * @param array<string, mixed> $p Product item.
 * @return string
 */
function brewista_product_json($p) {
    if (($p['source'] ?? '') === 'brewista') {
        $reg_price = brewista_catalog_price_amount($p['price'] ?? 0);
        $sal_price = brewista_catalog_price_amount($p['sale_price'] ?? 0);
        $eff_price = isset($p['effective_price']) ? brewista_catalog_price_amount($p['effective_price']) : $reg_price;
    } else {
        $reg_price = isset($p['price']) ? max(0.0, (float) $p['price']) : 0.0;
        $sal_price = isset($p['sale_price']) ? max(0.0, (float) $p['sale_price']) : 0.0;
        $eff_price = isset($p['effective_price']) ? max(0.0, (float) $p['effective_price']) : $reg_price;
    }
    $has_sale  = ($reg_price > 0 && $sal_price > 0 && $sal_price <= $reg_price && $sal_price < $reg_price);

    if ($eff_price <= 0 && $reg_price > 0) {
        $eff_price = $has_sale ? $sal_price : $reg_price;
    }

    return esc_attr(wp_json_encode([
        'id'             => (int) $p['id'],
        'source'         => (string) $p['source'],
        'name'           => (string) $p['name'],
        'category_label' => (string) $p['category_label'],
        'roast_label'    => (string) $p['roast_label'],
        'weight'         => (string) $p['weight'],
        'notes'          => (string) $p['notes'],
        'description'    => (string) $p['description'],
        'effectivePrice' => $eff_price,
        'priceFormatted' => brewista_format_price($eff_price),
        'regularPrice'   => $has_sale ? brewista_format_price($reg_price) : '',
        'inStock'        => (bool) $p['in_stock'],
        'imageUrl'       => esc_url_raw((string) $p['image_url']),
        'url'            => esc_url_raw((string) $p['url']),
    ]));
}

/**
 * Render the primary product action button/badge consistently across templates.
 *
 * @param array<string, mixed> $p Product item.
 * @return string
 */
function brewista_render_product_action($p) {
    if ($p['source'] === 'brewista' && !empty($p['in_stock'])) {
        if ($p['effective_price'] > 0) {
            return '<button type="button" class="btn sm full-btn js-add-cart"'
                . ' data-id="' . (int) $p['id'] . '"'
                . ' data-name="' . esc_attr($p['name']) . '"'
                . ' data-price="' . esc_attr((string) $p['effective_price']) . '"'
                . ' data-weight="' . esc_attr($p['weight']) . '"'
                . ' data-image="' . esc_attr($p['image_url']) . '">Thêm vào giỏ</button>';
        }
        return '<a class="btn sm light full-btn" href="' . esc_url(brewista_page_url('dia-chi')) . '">Liên hệ báo giá</a>';
    }
    if ($p['source'] === 'woocommerce' && !empty($p['in_stock'])) {
        return '<a class="btn sm full-btn" href="' . esc_url($p['url']) . '">Xem &amp; Đặt hàng</a>';
    }
    return '<span class="out-badge">Tạm hết hàng</span>';
}

/**
 * Render an empty product slot card for shop owners only.
 *
 * @param bool $is_owner Whether current user can manage products.
 * @return string
 */
function brewista_render_empty_product_slot($is_owner = false) {
    $html  = '<div class="card card-empty">';
    $html .= '<div class="pic pic-empty">';
    $html .= '<div class="empty-frame">';
    $html .= brewista_icon('cup');
    $html .= '<span>Ô trống sản phẩm</span>';
    $html .= '</div>';
    $html .= '</div>';
    $html .= '<div class="b">';
    $html .= '<h3 class="empty-title">Chưa có sản phẩm</h3>';
    $html .= '<div class="price empty-price">— ₫</div>';
    if ($is_owner) {
        $owner_url = add_query_arg('tab', 'owner', brewista_page_url('tai-khoan'));
        $html .= '<a class="btn sm empty-add-btn" href="' . esc_url($owner_url) . '#owner-tab=products">+ Thêm sản phẩm</a>';
    } else {
        $html .= '<span class="empty-hint">Đang cập nhật hạt cà phê mới</span>';
    }
    $html .= '</div></div>';
    return $html;
}

/**
 * Render a clean customer-facing empty state when no items exist.
 *
 * @param string $type Context: shop | blog | home.
 * @return string
 */
function brewista_render_customer_empty_state($type = 'shop') {
    $shop_url = brewista_page_url('shop');
    $menu_url = brewista_page_url('menu');
    $contact  = brewista_page_url('dia-chi');

    if ($type === 'blog') {
        $title = 'Chưa có bài viết mới';
        $desc  = 'Xưởng rang MedBrew đang chuẩn bị các bài viết chia sẻ kinh nghiệm pha chế và chọn hạt cà phê.';
        $cta   = '<a class="btn sm" href="' . esc_url($shop_url) . '">Khám phá hạt cà phê</a>';
    } else {
        $title = 'Sản phẩm hạt cà phê đang được cập nhật';
        $desc  = 'Mẻ rang mới sẽ sớm lên kệ. Trong lúc chờ đợi, mời bạn xem thực đơn pha chế tại quán hoặc liên hệ đặt rang riêng.';
        $cta   = '<a class="btn sm" href="' . esc_url($menu_url) . '">Xem Thực đơn</a> <a class="btn sm light" href="' . esc_url($contact) . '">Liên hệ quán</a>';
    }

    return '<div class="empty-state-box">'
        . '<div class="empty-state-icon">' . brewista_icon('cup') . '</div>'
        . '<h3>' . esc_html($title) . '</h3>'
        . '<p>' . esc_html($desc) . '</p>'
        . '<div class="empty-state-actions">' . $cta . '</div>'
        . '</div>';
}

/**
 * Render accessible breadcrumbs navigation.
 *
 * @param array<int, array{label:string, url?:string}> $items Breadcrumb items.
 */
function brewista_render_breadcrumbs($items) {
    if (empty($items)) {
        return;
    }
    echo '<nav class="breadcrumbs" aria-label="Đường dẫn trang"><ol>';
    echo '<li><a href="' . esc_url(home_url('/')) . '">Trang chủ</a></li>';
    $last_idx = count($items) - 1;
    foreach ($items as $idx => $item) {
        $is_last = ($idx === $last_idx);
        echo '<li>';
        if (!$is_last && !empty($item['url'])) {
            echo '<a href="' . esc_url($item['url']) . '">' . esc_html($item['label']) . '</a>';
        } else {
            echo '<span aria-current="page">' . esc_html($item['label']) . '</span>';
        }
        echo '</li>';
    }
    echo '</ol></nav>';
}

/**
 * Format an order post into a clean structured array.
 *
 * @param WP_Post $post Order post object.
 * @return array<string, mixed>
 */
function brewista_format_order($post) {
    $id       = (int) $post->ID;
    $statuses = brewista_order_statuses();
    $status   = (string) get_post_meta($id, '_brewista_order_status', true);
    if (!isset($statuses[$status])) {
        $status = 'pending';
    }

    $items_raw = get_post_meta($id, '_brewista_order_items', true);
    $items     = is_array($items_raw) ? $items_raw : [];

    return [
        'id'             => $id,
        'code'           => (string) get_post_meta($id, '_brewista_order_code', true),
        'customer_name'  => (string) get_post_meta($id, '_brewista_customer_name', true),
        'customer_phone' => (string) get_post_meta($id, '_brewista_customer_phone', true),
        'customer_email' => (string) get_post_meta($id, '_brewista_customer_email', true),
        'address'        => (string) get_post_meta($id, '_brewista_customer_address', true),
        'payment_method' => (string) get_post_meta($id, '_brewista_payment_method', true),
        'note'           => (string) get_post_meta($id, '_brewista_order_note', true),
        'items'          => $items,
        'total'          => (float) get_post_meta($id, '_brewista_order_total', true),
        'status'         => $status,
        'status_info'    => $statuses[$status],
        'date'           => get_the_date('d/m/Y H:i', $id),
    ];
}

/**
 * Default drink & pastry menu sections for Brewista.
 *
 * @return array<int, array{id:string, title:string, desc:string, items:array<int, array{id:string, name:string, desc:string, price:float, available:bool}>}>
 */
function brewista_default_menu_sections() {
    return [
        [
            'id'    => 'espresso',
            'title' => 'Espresso & Cà phê Máy',
            'desc'  => 'Chiết xuất từ hạt Arabica & Blend rang vừa, cân bằng vị ngọt và độ chua thanh.',
            'items' => [
                ['id' => 'esp-1', 'name' => 'Espresso (Single / Double)', 'desc' => 'Đậm đà, lớp crema dày mịn, hậu vị socola đen.', 'price' => 45000, 'available' => true],
                ['id' => 'esp-2', 'name' => 'Americano (Nóng / Đá)', 'desc' => 'Espresso pha loãng thanh mát, giữ trọn hương thơm hoa quả.', 'price' => 50000, 'available' => true],
                ['id' => 'esp-3', 'name' => 'Cappuccino', 'desc' => 'Espresso kết hợp sữa tươi đánh bọt mịn dày.', 'price' => 58000, 'available' => true],
                ['id' => 'esp-4', 'name' => 'Cafe Latte', 'desc' => 'Vị cà phê dịu nhẹ hòa quyện cùng sữa nóng béo ngậy.', 'price' => 58000, 'available' => true],
                ['id' => 'esp-5', 'name' => 'Caramel Mocha', 'desc' => 'Espresso, sốt socola nguyên chất và caramel thơm lừng.', 'price' => 62000, 'available' => true],
            ],
        ],
        [
            'id'    => 'traditional',
            'title' => 'Cà phê Phin Truyền Thống',
            'desc'  => 'Pha phin chậm từ hạt Robusta & Culi tuyển chọn, đậm vị Việt Nam.',
            'items' => [
                ['id' => 'trd-1', 'name' => 'Cà phê Đen Đá / Nóng', 'desc' => 'Vị đắng thanh, hương thơm nồng nàn đặc trưng.', 'price' => 35000, 'available' => true],
                ['id' => 'trd-2', 'name' => 'Cà phê Sữa Đá Sài Gòn', 'desc' => 'Sữa đặc béo ngọt hòa quyện cùng cà phê phin đậm đặc.', 'price' => 40000, 'available' => true],
                ['id' => 'trd-3', 'name' => 'Bạc Xỉu', 'desc' => 'Nhiều sữa, ít cà phê – dịu nhẹ, thơm béo.', 'price' => 42000, 'available' => true],
                ['id' => 'trd-4', 'name' => 'Cà phê Muối', 'desc' => 'Lớp kem muối mặn béo cân bằng vị đắng cà phê.', 'price' => 48000, 'available' => true],
            ],
        ],
        [
            'id'    => 'cold-brew',
            'title' => 'Cold Brew & Thủ Công',
            'desc'  => 'Ủ lạnh 18 giờ giúp giảm vị chua gắt, mang lại cảm giác sảng khoái.',
            'items' => [
                ['id' => 'cb-1', 'name' => 'Original Cold Brew', 'desc' => 'Hậu vị ngọt tự nhiên, thanh mát.', 'price' => 55000, 'available' => true],
                ['id' => 'cb-2', 'name' => 'Cold Brew Cam Sả', 'desc' => 'Kết hợp cam vàng tươi và hương sả dịu nhẹ.', 'price' => 62000, 'available' => true],
                ['id' => 'cb-3', 'name' => 'Cold Brew Vải Hoa Hồng', 'desc' => 'Hương vị nhiệt đới thanh tao.', 'price' => 65000, 'available' => true],
                ['id' => 'cb-4', 'name' => 'Pour Over V60', 'desc' => 'Pha thủ công bằng phễu V60 làm nổi bật nốt hương single-origin.', 'price' => 68000, 'available' => true],
            ],
        ],
        [
            'id'    => 'pastry',
            'title' => 'Trà & Bánh Ngọt',
            'desc'  => 'Thức uống thanh mát và bánh nướng mới mỗi ngày dùng kèm cà phê.',
            'items' => [
                ['id' => 'pas-1', 'name' => 'Matcha Latte', 'desc' => 'Bột trà xanh Uji Nhật Bản đánh mịn cùng sữa tươi.', 'price' => 58000, 'available' => true],
                ['id' => 'pas-2', 'name' => 'Trà Đào Cam Sả', 'desc' => 'Trà ô long ủ lạnh kết hợp đào miếng giòn ngọt.', 'price' => 52000, 'available' => true],
                ['id' => 'pas-3', 'name' => 'Croissant Bơ Pháp', 'desc' => 'Vỏ ngàn lớp giòn rụm, thơm lừng bơ lạt.', 'price' => 42000, 'available' => true],
                ['id' => 'pas-4', 'name' => 'Tiramisu Cà Phê', 'desc' => 'Bánh tiramisu mềm mịn thấm đẫm hương espresso.', 'price' => 55000, 'available' => true],
            ],
        ],
    ];
}

/**
 * Retrieve normalized menu sections (saved by owner or defaults).
 *
 * @param bool $include_unavailable Whether to include hidden/unavailable items.
 * @return array<int, array<string, mixed>>
 */
function brewista_get_menu_sections($include_unavailable = false) {
    $defaults = brewista_default_menu_sections();
    $saved    = get_option('brewista_menu_sections', null);

    if (!is_array($saved)) {
        return $defaults;
    }

    $by_id = [];
    foreach ($saved as $sec) {
        if (!empty($sec['id'])) {
            $by_id[(string) $sec['id']] = $sec;
        }
    }

    $out = [];
    foreach ($defaults as $def) {
        $sid   = $def['id'];
        $src   = isset($by_id[$sid]) ? $by_id[$sid] : null;
        $title = ($src && !empty($src['title'])) ? (string) $src['title'] : $def['title'];
        $desc  = ($src && isset($src['desc'])) ? (string) $src['desc'] : $def['desc'];
        $raw_items = ($src && isset($src['items']) && is_array($src['items'])) ? $src['items'] : [];

        $items = [];
        foreach ($raw_items as $idx => $it) {
            $name = isset($it['name']) ? trim((string) $it['name']) : '';
            if ($name === '') {
                continue;
            }
            $avail = !isset($it['available']) || (bool) $it['available'];
            if (!$include_unavailable && !$avail) {
                continue;
            }
            $items[] = [
                'id'        => !empty($it['id']) ? (string) $it['id'] : ($sid . '-' . ($idx + 1)),
                'name'      => $name,
                'desc'      => isset($it['desc']) ? (string) $it['desc'] : '',
                'price'     => isset($it['price']) ? max(0, (float) $it['price']) : 0.0,
                'available' => $avail,
            ];
        }

        $out[] = [
            'id'    => $sid,
            'title' => $title,
            'desc'  => $desc,
            'items' => $items,
        ];
    }

    return $out;
}
