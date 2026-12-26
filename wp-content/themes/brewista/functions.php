<?php
/**
 * Brewista – functions.php
 */
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Return cache-busting version for a theme asset file.
 *
 * @param string $rel_path Relative path from theme directory.
 * @return string|int
 */
function brewista_asset_version($rel_path) {
    $full = get_template_directory() . '/' . ltrim($rel_path, '/');
    return file_exists($full) ? filemtime($full) : wp_get_theme()->get('Version');
}

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('responsive-embeds');
    add_theme_support('custom-logo', ['height' => 40, 'width' => 160, 'flex-width' => true]);
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');
    register_nav_menus(['primary' => 'Menu chính']);
});

add_filter('xmlrpc_enabled', '__return_false');
remove_action('wp_head', 'wp_generator');

add_filter('woocommerce_checkout_registration_required', '__return_true');

add_action('template_redirect', function () {
    if (
        function_exists('is_checkout') && is_checkout()
        && !is_user_logged_in()
        && !(function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('order-received'))
    ) {
        $checkout_url = function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : home_url('/');
        $login_url    = add_query_arg('redirect_to', rawurlencode($checkout_url), brewista_page_url('tai-khoan'));
        wp_safe_redirect($login_url);
        exit;
    }
});

add_action('woocommerce_checkout_process', function () {
    $phone = isset($_POST['billing_phone']) ? sanitize_text_field(wp_unslash($_POST['billing_phone'])) : '';
    if ($phone !== '' && function_exists('brewista_validate_phone') && brewista_validate_phone($phone) === false) {
        wc_add_notice('Số điện thoại phải bắt đầu bằng số 0 và có đủ 10 chữ số (VD: 0901234567).', 'error');
    }
});

add_action('init', function () {
    if (get_option('brewista_brand_medbrew_ready')) {
        return;
    }
    update_option('blogname', 'MedBrew');
    update_option('brewista_brand_medbrew_ready', 1);
}, 15);

add_action('wp_head', function () {
    echo "<script>document.documentElement.className+=' js'</script>\n";
}, 1);

require_once get_template_directory() . '/inc/catalog.php';
require_once get_template_directory() . '/inc/coupons.php';
require_once get_template_directory() . '/inc/ajax-handlers.php';
require_once get_template_directory() . '/inc/owner-studio.php';
require_once get_template_directory() . '/inc/admin-dashboard.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/blog-content.php';

/**
 * Theme Customizer fields (Giao diện > Tuỳ biến > Brewista).
 *
 * @return array<string, array{0:string, 1:string, 2:string}>
 */
function brewista_fields() {
    $default_qr = get_template_directory_uri() . '/assets/qr-techcombank.jpg';
    return [
        'hero_title'            => ['Tiêu đề Slide 1 (xuống dòng = dòng mới)', 'textarea', "Nâng Tầm\nTrải Nghiệm\nCà Phê Việt"],
        'hero_text'             => ['Mô tả Slide 1', 'textarea', 'Hạt cà phê rang mới mỗi tuần, hương vị nguyên bản đậm đà – giao tận tay bạn.'],
        'hero_image'            => ['Ảnh Slide 1 (PNG nền trong suốt đẹp nhất; bỏ trống = dùng hình vẽ SVG)', 'image', ''],
        'hero_cta_label'        => ['Nhãn nút CTA Slide 1', 'text', 'Mua hạt ngay'],
        'hero_cta_url'          => ['Đường dẫn nút CTA Slide 1 (bỏ trống = Cửa hàng)', 'url', ''],
        'hero_slide2_title'     => ['Tiêu đề Slide 2 (xuống dòng = dòng mới)', 'textarea', "Hương Vị\nPhin Việt\nĐậm Đà Nguyên Bản"],
        'hero_slide2_text'      => ['Mô tả Slide 2', 'textarea', 'Tuyển chọn hạt Robusta & Culi rang mộc, giữ trọn hậu vị socola đen và hương thơm nồng nàn.'],
        'hero_slide2_image'     => ['Ảnh Slide 2 (bỏ trống = dùng hình vẽ minh họa)', 'image', ''],
        'hero_slide2_cta_label' => ['Nhãn nút CTA Slide 2', 'text', 'Khám phá hạt rang'],
        'hero_slide2_cta_url'   => ['Đường dẫn nút CTA Slide 2 (bỏ trống = Cửa hàng)', 'url', ''],
        'hero_slide3_title'     => ['Tiêu đề Slide 3 (xuống dòng = dòng mới)', 'textarea', "Cold Brew\nỦ Lạnh 18 Giờ\nThanh Mát Mỗi Ngày"],
        'hero_slide3_text'      => ['Mô tả Slide 3', 'textarea', 'Chiết xuất chậm từ hạt Arabica Cầu Đất, giảm vị chua gắt và bừng sáng nốt hương trái cây.'],
        'hero_slide3_image'     => ['Ảnh Slide 3 (bỏ trống = dùng hình vẽ minh họa)', 'image', ''],
        'hero_slide3_cta_label' => ['Nhãn nút CTA Slide 3', 'text', 'Xem Thực đơn'],
        'hero_slide3_cta_url'   => ['Đường dẫn nút CTA Slide 3 (bỏ trống = Thực đơn)', 'url', ''],
        'free_ship_label'       => ['Mô tả miễn phí giao hàng', 'text', 'Cho đơn từ 500.000₫'],
        'sale_title'            => ['Banner khuyến mãi - dòng 1', 'text', 'Ưu Đãi Mùa Hè'],
        'sale_text'             => ['Banner khuyến mãi - dòng 2', 'text', 'Giảm đến 30% các dòng hạt rang mộc'],
        'store_address'         => ['Địa chỉ cửa hàng', 'text', '123 Đường Cà Phê, Quận 1, TP. Hồ Chí Minh'],
        'store_phone'           => ['Số điện thoại liên hệ (Hotline)', 'text', '0901 234 567'],
        'store_hours'           => ['Giờ mở cửa', 'text', '07:00 – 22:00 (Thứ 2 – Chủ nhật)'],
        'bank_name'             => ['Ngân hàng nhận chuyển khoản', 'text', 'Techcombank'],
        'bank_account_owner'    => ['Chủ tài khoản ngân hàng', 'text', 'NGUYEN HUU THIEN'],
        'bank_account_number'   => ['Số tài khoản ngân hàng', 'text', '1907 2326 7320 11'],
        'bank_qr_image'         => ['Ảnh mã QR chuyển khoản (mặc định: QR Techcombank)', 'image', $default_qr],
        'newsletter'            => ['Shortcode form email (Mailchimp...). Bỏ trống = dùng form gửi mail mặc định', 'text', ''],
    ];
}

function brewista_opt($k) {
    $f = brewista_fields();
    $val = get_theme_mod('brewista_' . $k, $f[$k][2]);
    return ($val !== '' && $val !== false) ? $val : $f[$k][2];
}

/**
 * Structured bank transfer details for Footer & Checkout confirmation.
 *
 * @return array{bank_name:string, account_owner:string, account_number:string, account_raw:string, qr_url:string}
 */
function brewista_bank_info() {
    $acc_num = (string) brewista_opt('bank_account_number');
    return [
        'bank_name'      => (string) brewista_opt('bank_name'),
        'account_owner'  => (string) brewista_opt('bank_account_owner'),
        'account_number' => $acc_num,
        'account_raw'    => preg_replace('/\s+/', '', $acc_num),
        'qr_url'         => (string) brewista_opt('bank_qr_image'),
    ];
}

/**
 * Build shared localized script data for frontend and WP Admin dashboard.
 *
 * @return array<string, mixed>
 */
function brewista_script_data() {
    return [
        'ajaxUrl'           => admin_url('admin-ajax.php'),
        'nonce'             => wp_create_nonce('brewista_nonce'),
        'shopUrl'           => brewista_page_url('shop'),
        'cartUrl'           => brewista_page_url('gio-hang'),
        'accountUrl'        => brewista_page_url('tai-khoan'),
        'trackUrl'          => add_query_arg('tab', 'track', brewista_page_url('tai-khoan')),
        'isLoggedIn'        => is_user_logged_in(),
        'isOwner'           => current_user_can('manage_options'),
        'freeShipThreshold' => 500000,
        'grindOptions'      => brewista_grind_options(),
        'bankInfo'          => brewista_bank_info(),
        'wcCartCount'       => (class_exists('WooCommerce') && function_exists('WC') && WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0,
        'wcCartUrl'         => function_exists('wc_get_cart_url') ? wc_get_cart_url() : '',
        'wcCheckoutUrl'     => function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : '',
    ];
}

add_action('wp_enqueue_scripts', function () {
    $css_v = brewista_asset_version('style.css');
    $js_v  = brewista_asset_version('assets/main.js');
    wp_enqueue_style('brewista-fonts', 'https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap', [], null);
    wp_enqueue_style('brewista', get_stylesheet_uri(), ['brewista-fonts'], $css_v);
    wp_enqueue_script('brewista', get_template_directory_uri() . '/assets/main.js', [], $js_v, true);
    wp_localize_script('brewista', 'brewistaData', brewista_script_data());
});

add_action('customize_register', function ($c) {
    $c->add_section('brewista', ['title' => 'MedBrew', 'priority' => 30]);
    foreach (brewista_fields() as $id => $o) {
        $sanitize_cb = ($o[1] === 'image' || $o[1] === 'url') ? 'esc_url_raw' : 'sanitize_textarea_field';
        $c->add_setting('brewista_' . $id, [
            'default'           => $o[2],
            'sanitize_callback' => $sanitize_cb,
        ]);
        $args = ['label' => $o[0], 'section' => 'brewista', 'settings' => 'brewista_' . $id, 'type' => $o[1]];
        if ($o[1] === 'image') {
            $c->add_control(new WP_Customize_Image_Control($c, 'brewista_' . $id, $args));
        } else {
            $c->add_control(new WP_Customize_Control($c, 'brewista_' . $id, $args));
        }
    }
});

/**
 * Build the 3 Hero carousel slides from Customizer settings with Vietnamese defaults.
 *
 * @return array<int, array{eyebrow:string, title:string, text:string, image:string, art:string, cta_label:string, cta_url:string}>
 */
function brewista_hero_slides() {
    $shop_url = brewista_page_url('shop');
    $menu_url = brewista_page_url('menu');

    $resolve_url = static function ($raw, $fallback) {
        $clean = esc_url_raw(trim((string) $raw));
        return $clean !== '' ? $clean : $fallback;
    };

    $slides = [
        [
            'eyebrow'   => 'Cà phê ngon. Ngày trọn vẹn.',
            'title'     => (string) brewista_opt('hero_title'),
            'text'      => (string) brewista_opt('hero_text'),
            'image'     => esc_url_raw((string) brewista_opt('hero_image')),
            'art'       => 'cup',
            'cta_label' => (string) brewista_opt('hero_cta_label'),
            'cta_url'   => $resolve_url(brewista_opt('hero_cta_url'), $shop_url),
        ],
        [
            'eyebrow'   => 'Rang mộc thủ công mỗi tuần',
            'title'     => (string) brewista_opt('hero_slide2_title'),
            'text'      => (string) brewista_opt('hero_slide2_text'),
            'image'     => esc_url_raw((string) brewista_opt('hero_slide2_image')),
            'art'       => 'bag',
            'cta_label' => (string) brewista_opt('hero_slide2_cta_label'),
            'cta_url'   => $resolve_url(brewista_opt('hero_slide2_cta_url'), $shop_url),
        ],
        [
            'eyebrow'   => 'Thức uống & Pha chế tại quán',
            'title'     => (string) brewista_opt('hero_slide3_title'),
            'text'      => (string) brewista_opt('hero_slide3_text'),
            'image'     => esc_url_raw((string) brewista_opt('hero_slide3_image')),
            'art'       => 'glass',
            'cta_label' => (string) brewista_opt('hero_slide3_cta_label'),
            'cta_url'   => $resolve_url(brewista_opt('hero_slide3_cta_url'), $menu_url),
        ],
    ];

    return $slides;
}

/**
 * Render a full-bleed #F2DECD section divider band with a subtle coffee-leaf SVG watermark.
 *
 * @param string $eyebrow Optional small eyebrow label.
 * @param string $title   Section heading text.
 * @return string
 */
function brewista_section_band($eyebrow = '', $title = '') {
    $eyebrow = trim((string) $eyebrow);
    $title   = trim((string) $title);

    $svg = '<svg class="section-band-watermark" viewBox="0 0 240 160" aria-hidden="true" focusable="false">'
        . '<path d="M26 134C48 76 106 34 198 24c-12 68-56 108-126 116-16 2-32 0-46-6Z" fill="none" stroke="currentColor" stroke-width="2"/>'
        . '<path d="M26 134C74 102 128 66 198 24" fill="none" stroke="currentColor" stroke-width="1.6"/>'
        . '<path d="M84 98c10-20 28-34 50-40M112 78c18 6 34 2 48-10M62 114c22 6 42 4 62-4" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>'
        . '<circle cx="194" cy="118" r="14" fill="none" stroke="currentColor" stroke-width="1.6"/>'
        . '<path d="M186 110c6 5 6 11 16 16" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>'
        . '</svg>';

    $html  = '<div class="section-band">';
    $html .= $svg;
    $html .= '<div class="wrap section-band-in">';
    if ($eyebrow !== '') {
        $html .= '<p class="section-band-eyebrow">' . esc_html($eyebrow) . '</p>';
    }
    if ($title !== '') {
        $html .= '<h2 class="section-band-title">' . esc_html($title) . '</h2>';
    }
    $html .= '</div></div>';
    return $html;
}

/* ---------- Form đăng ký email mặc định (kèm CSRF nonce) ---------- */
function brewista_subscribe() {
    $nonce = isset($_POST['brewista_sub_nonce']) ? sanitize_text_field(wp_unslash($_POST['brewista_sub_nonce'])) : '';
    $mail  = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    $ok    = 0;

    if (wp_verify_nonce($nonce, 'brewista_subscribe_nonce') && empty($_POST['website']) && is_email($mail)) {
        $sent = wp_mail(get_option('admin_email'), 'Đăng ký nhận tin mới', 'Email: ' . $mail);
        $ok   = $sent ? 1 : 0;
    }

    $back = wp_get_referer() ? wp_get_referer() : home_url('/');
    wp_safe_redirect(add_query_arg('sub', $ok, $back) . '#newsletter');
    exit;
}
add_action('admin_post_nopriv_brewista_subscribe', 'brewista_subscribe');
add_action('admin_post_brewista_subscribe', 'brewista_subscribe');

/* ---------- Menu dự phòng tiếng Việt (tối đa 6 mục theo Miller's Law) ---------- */
function brewista_fallback_menu() {
    $links = [
        'Trang chủ'        => home_url('/'),
        'Cửa hàng'         => brewista_page_url('shop'),
        'Thực đơn'         => brewista_page_url('menu'),
        'Về chúng tôi'     => brewista_page_url('about-us'),
        'Blog'             => brewista_page_url('blog'),
        'Địa chỉ & Liên hệ' => brewista_page_url('dia-chi'),
    ];
    echo '<ul>';
    foreach ($links as $label => $url) {
        echo '<li><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
    }
    echo '</ul>';
}

/* ---------- Biểu tượng (SVG nét mảnh) ---------- */
function brewista_icon($n) {
    $p = [
        'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'cart'    => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6"/>',
        'cup'     => '<path d="M4 10h13v4a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z"/><path d="M17 11h1.5a2.5 2.5 0 0 1 0 5H16"/><path d="M8 3c-1 1 1 2 0 3M12 3c-1 1 1 2 0 3"/>',
        'truck'   => '<path d="M2 6h11v10H2zM13 9h5l3 3v4h-8"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
        'leaf'    => '<path d="M5 19c0-9 5-14 15-14 0 10-5 15-14 15"/><path d="M5 19 13 11"/>',
        'shield'  => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
        'headset' => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/>',
        'award'   => '<circle cx="12" cy="9" r="5"/><path d="M8.5 13 7 21l5-3 5 3-1.5-8"/>',
        'heart'   => '<path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.5A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/>',
        'flame'   => '<path d="M12 3c1 4 5 5 5 10a5 5 0 0 1-10 0c0-2 1-3 2-4 0 2 1 2 1.5 2C10 8 11 5 12 3z"/>',
        'smile'   => '<circle cx="12" cy="12" r="9"/><path d="M8 14c1 1.5 2.5 2 4 2s3-.5 4-2M9 9.5h.01M15 9.5h.01"/>',
        'left'    => '<path d="m15 5-7 7 7 7"/>',
        'right'   => '<path d="m9 5 7 7-7 7"/>',
        'insta'   => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>',
        'close'   => '<path d="M18 6 6 18M6 6l12 12"/>',
        'package' => '<path d="M12 2 3 7v10l9 5 9-5V7z"/><path d="M3 7l9 5 9-5M12 22V12"/>',
        'copy'    => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'check'   => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/>',
    ];
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">' . (isset($p[$n]) ? $p[$n] : '') . '</svg>';
}

/* ---------- Hình minh hoạ SVG (có hoạt ảnh hơi nước) ---------- */
function brewista_art($n, $c = '#2a2522') {
    if ($n === 'cup') {
        return '<svg class="art art-cup" viewBox="0 0 400 320" aria-hidden="true">'
            . '<ellipse cx="200" cy="282" rx="176" ry="28" fill="#000" opacity=".18"/>'
            . '<ellipse cx="200" cy="268" rx="172" ry="32" fill="#e6d7c3"/>'
            . '<ellipse cx="200" cy="262" rx="150" ry="24" fill="#f6eee3"/>'
            . '<path d="M300 140h18a30 30 0 0 1 0 60h-26" fill="none" stroke="#f1e6d6" stroke-width="15" stroke-linecap="round"/>'
            . '<path d="M92 118h216v42c0 56-48 96-108 96S92 216 92 160z" fill="#f7f0e6"/>'
            . '<path d="M262 124h46v36c0 50-38 88-90 94 34-22 44-68 44-130z" fill="#dcc9ae" opacity=".6"/>'
            . '<ellipse cx="200" cy="118" rx="108" ry="22" fill="#fbf6ee"/>'
            . '<ellipse cx="200" cy="120" rx="94" ry="16" fill="#3a1f0e"/>'
            . '<ellipse cx="200" cy="122" rx="66" ry="8" fill="#7a4522" opacity=".65"/>'
            . '<text x="200" y="196" text-anchor="middle" font-family="Georgia,serif" font-size="28" font-weight="700" fill="#5a3418">MedBrew</text>'
            . '<text x="200" y="216" text-anchor="middle" font-family="Arial,sans-serif" font-size="9" letter-spacing="2" fill="#6b3f1d">COFFEE CO.</text>'
            . '<g fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round">'
            . '<path class="steam" d="M168 96c-16-18 16-30 0-52"/><path class="steam s2" d="M202 92c-16-20 16-34 0-58"/><path class="steam s3" d="M236 96c-14-16 14-28 0-48"/></g>'
            . '<g fill="#4b2a12"><ellipse cx="38" cy="292" rx="15" ry="9" transform="rotate(-28 38 292)"/><ellipse cx="70" cy="304" rx="14" ry="8" transform="rotate(20 70 304)"/>'
            . '<ellipse cx="352" cy="296" rx="15" ry="9" transform="rotate(24 352 296)"/><ellipse cx="382" cy="274" rx="13" ry="8" transform="rotate(-18 382 274)"/><ellipse cx="320" cy="306" rx="13" ry="8" transform="rotate(8 320 306)"/></g>'
            . '</svg>';
    }
    if ($n === 'glass') {
        return '<svg class="art art-glass" viewBox="0 0 160 220" aria-hidden="true">'
            . '<path d="M30 30h100l-12 175a10 10 0 0 1-10 9H52a10 10 0 0 1-10-9z" fill="#fff" fill-opacity=".12" stroke="#fff" stroke-opacity=".65" stroke-width="3"/>'
            . '<path d="M36 72h88l-10 131a8 8 0 0 1-8 7H54a8 8 0 0 1-8-7z" fill="#2e1709"/>'
            . '<g fill="#fff" fill-opacity=".38"><rect x="50" y="52" width="34" height="34" rx="7" transform="rotate(-12 67 69)"/><rect x="84" y="58" width="32" height="32" rx="7" transform="rotate(10 100 74)"/><rect x="66" y="94" width="34" height="34" rx="7" transform="rotate(6 83 111)"/></g>'
            . '<path d="M98 8 88 140" stroke="#f2e6d6" stroke-width="7" stroke-linecap="round"/></svg>';
    }
    return '<svg class="art art-bag" viewBox="0 0 120 160" aria-hidden="true">'
        . '<ellipse cx="60" cy="154" rx="46" ry="5" fill="#000" opacity=".15"/>'
        . '<path d="M22 20h76l6 128a8 8 0 0 1-8 8H24a8 8 0 0 1-8-8z" fill="' . esc_attr($c) . '"/>'
        . '<path d="M22 20h76v14H22z" fill="#000" opacity=".22"/>'
        . '<rect x="33" y="62" width="54" height="58" rx="5" fill="#f6efe6" opacity=".93"/>'
        . '<text x="60" y="88" text-anchor="middle" font-family="Georgia,serif" font-size="10" font-weight="700" fill="#4a2a14">MedBrew</text>'
        . '<rect x="44" y="97" width="32" height="3" rx="1.5" fill="#4a2a14" opacity=".45"/><rect x="48" y="105" width="24" height="3" rx="1.5" fill="#4a2a14" opacity=".3"/></svg>';
}

/* ---------- Sản phẩm: trả về danh sách thật từ Owner/WooCommerce ---------- */
function brewista_products() {
    return brewista_get_products(8);
}


/**
 * Tự động thêm 3 dòng sản phẩm túi cà phê thủ công mới vào cửa hàng (chỉ chạy 1 lần duy nhất).
 */
add_action('init', function () {
    if (get_option('medbrew_seed_3_artisan_bags_v2')) {
        return;
    }
    if (!post_type_exists('brewista_product')) {
        return;
    }
    $theme_uri = get_template_directory_uri();
    $new_items = [
        [
            'title'    => 'Arabica Cầu Đất (Mẻ Rang Thủ Công)',
            'content'  => 'Vùng cao Lâm Đồng · Độ cao 1600m. Hạt cà phê rang mộc nguyên bản với hương hoa quả, chocolate và hậu vị thanh tao.',
            'price'    => 165000,
            'category' => 'arabica',
            'roast'    => 'light',
            'weight'   => '250g',
            'notes'    => 'Hương hoa quả, Chocolate, Hậu vị thanh',
            'image'    => $theme_uri . '/assets/prod-arabica-caudat.webp',
        ],
        [
            'title'    => 'Robusta & Phin Việt (Gu Truyền Thống)',
            'content'  => 'Gu truyền thống đậm đà. Rang mộc mộc mạc, đậm đà cùng hương khói nhẹ chuẩn vị cà phê phin Việt.',
            'price'    => 145000,
            'category' => 'robusta',
            'roast'    => 'dark',
            'weight'   => '250g',
            'notes'    => 'Rang mộc mộc mạc, Đậm đà, Hương khói nhẹ',
            'image'    => $theme_uri . '/assets/prod-robusta-phinviet.webp',
        ],
        [
            'title'    => 'Gu Đậm — Batch No. 04 (Rang Củi Thủ Công)',
            'content'  => 'Robusta Rang Đậm dành riêng cho Phin & Espresso. Đắng đượm, đậm đà và hậu ngọt kéo dài.',
            'price'    => 155000,
            'category' => 'blend',
            'roast'    => 'dark',
            'weight'   => '250g',
            'notes'    => 'Đắng đượm, Đậm đà, Hậu ngọt kéo dài',
            'image'    => $theme_uri . '/assets/prod-gu-dam.webp',
        ],
    ];

    foreach ($new_items as $item) {
        $existing = get_posts([
            'post_type'      => 'brewista_product',
            'title'          => $item['title'],
            'post_status'    => 'any',
            'posts_per_page' => 1,
            'fields'         => 'ids',
        ]);
        $pid = !empty($existing) ? (int) $existing[0] : wp_insert_post([
            'post_type'    => 'brewista_product',
            'post_status'  => 'publish',
            'post_title'   => $item['title'],
            'post_content' => $item['content'],
        ]);
        if ($pid && !is_wp_error($pid)) {
            update_post_meta($pid, '_brewista_price', $item['price']);
            update_post_meta($pid, '_brewista_category', $item['category']);
            update_post_meta($pid, '_brewista_roast', $item['roast']);
            update_post_meta($pid, '_brewista_weight', $item['weight']);
            update_post_meta($pid, '_brewista_notes', $item['notes']);
            update_post_meta($pid, '_brewista_image_url', $item['image']);
            update_post_meta($pid, '_brewista_stock', 'in');
            update_post_meta($pid, '_brewista_stock_quantity', 50);
            update_post_meta($pid, '_brewista_stock_revision', 1);
        }
    }
    update_option('medbrew_seed_3_artisan_bags_v2', 1);
}, 25);


/**
 * Chuẩn hóa trực tiếp trong wp_postmeta cho toàn bộ sản phẩm brewista_product (sửa dứt điểm lỗi kho).
 */
add_action('init', function () {
    if (get_option('medbrew_repair_inventory_meta_v2')) {
        return;
    }
    global $wpdb;
    $rows = $wpdb->get_results("SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'brewista_product' AND post_status != 'trash'", ARRAY_A);
    if (empty($rows)) {
        return;
    }
    foreach ($rows as $row) {
        $pid   = (int) $row['ID'];
        $title = (string) $row['post_title'];
        $is_robusta_phin = (strpos($title, 'Robusta') !== false && strpos($title, 'Phin') !== false);

        // Đọc trực tiếp từ wp_postmeta (bỏ qua cache cũ)
        $meta_rows = $wpdb->get_results($wpdb->prepare(
            "SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key IN ('_brewista_stock','_brewista_stock_quantity','_brewista_stock_revision')",
            $pid
        ), ARRAY_A);

        $by_key = ['_brewista_stock' => [], '_brewista_stock_quantity' => [], '_brewista_stock_revision' => []];
        foreach ($meta_rows as $mr) {
            $by_key[$mr['meta_key']][] = (string) $mr['meta_value'];
        }

        $stock = (count($by_key['_brewista_stock']) === 1 && in_array($by_key['_brewista_stock'][0], ['in', 'out'], true))
            ? $by_key['_brewista_stock'][0] : 'in';
        $qty = (count($by_key['_brewista_stock_quantity']) === 1 && preg_match('/\A(?:0|[1-9][0-9]*)\z/', $by_key['_brewista_stock_quantity'][0]))
            ? $by_key['_brewista_stock_quantity'][0] : '50';
        $rev = (count($by_key['_brewista_stock_revision']) === 1 && preg_match('/\A(?:0|[1-9][0-9]*)\z/', $by_key['_brewista_stock_revision'][0]))
            ? $by_key['_brewista_stock_revision'][0] : '0';

        // Nếu là Robusta & Phin Việt đang bị lỗi kho -> đưa về Còn hàng, số lượng 10 theo yêu cầu
        if ($is_robusta_phin) {
            $stock = 'in';
            $qty   = '10';
            $rev   = '1';
        }

        foreach (['_brewista_stock' => $stock, '_brewista_stock_quantity' => $qty, '_brewista_stock_revision' => $rev] as $mk => $mv) {
            $wpdb->delete($wpdb->postmeta, ['post_id' => $pid, 'meta_key' => $mk]);
            $wpdb->insert($wpdb->postmeta, ['post_id' => $pid, 'meta_key' => $mk, 'meta_value' => $mv]);
        }

        clean_post_cache($pid);
        wp_cache_delete($pid, 'post_meta');
    }
    update_option('medbrew_repair_inventory_meta_v2', 1);
}, 30);
