<?php
/** Render the real PHP templates against public, in-memory fixtures; no WP bootstrap/DB/mail. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$owner = false; $fixture_posts = []; $fixture_products = []; $checks = 0;
function expect_ui($condition, $label) { if (!$condition) throw new RuntimeException($label); $GLOBALS['checks']++; }
function contains_ui($haystack, $needle) { return strpos($haystack, $needle) !== false; }
function render_ui($name) { ob_start(); include dirname(__DIR__) . '/' . $name; return ob_get_clean(); }
function get_header() {} function get_footer() {} function wp_nonce_field(...$args) {}
function current_user_can(...$args) { return $GLOBALS['owner']; }
function is_user_logged_in() { return false; }
function esc_html($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function esc_attr($v) { return esc_html($v); }
function esc_url($v) { return esc_attr($v); }
function esc_url_raw($v) { return $v; }
function wp_kses_post($v) { return $v; }
function wp_strip_all_tags($v) { return strip_tags($v); }
function wp_trim_words($v, ...$args) { return $v; }
function wp_unslash($v) { return $v; }
function sanitize_key($v) { return preg_replace('/[^a-z0-9_-]/', '', strtolower($v)); }
function add_query_arg($key, $value, $url) { return $url . '?' . $key . '=' . rawurlencode($value); }
function brewista_page_url($slug) { return '/' . $slug . '/'; }
function home_url($path = '') { return 'https://example.test' . $path; }
function admin_url($path = '') { return home_url('/wp-admin/' . $path); }
function get_bloginfo(...$args) { return 'MedBrew'; }
function brewista_opt(...$args) { return ''; }
function brewista_art(...$args) { return '<svg aria-hidden="true"></svg>'; }
function brewista_icon(...$args) { return '<svg aria-hidden="true"></svg>'; }
function brewista_render_breadcrumbs(...$args) {}
function brewista_products() { return array_slice($GLOBALS['fixture_products'], 0, 8); }
function brewista_get_products(...$args) { return $GLOBALS['fixture_products']; }
function brewista_product_json($product) { return esc_attr(json_encode($product)); }
function brewista_product_image($product, ...$args) { return '<img src="/fixture.jpg" alt="Coffee">'; }
function brewista_render_product_action(...$args) { return '<button>Thêm vào giỏ</button>'; }
function brewista_render_empty_product_slot(...$args) { return '<div>Ô trống sản phẩm</div>'; }
function brewista_render_customer_empty_state($type) { return '<div>Chưa có ' . esc_html($type) . '</div>'; }
function brewista_bean_categories() { return ['arabica' => 'Arabica', 'gift' => 'Quà tặng']; }
function brewista_roast_levels() { return ['medium' => 'Vừa']; }
function get_posts($args) {
    expect_ui(($args['post_status'] ?? '') === 'publish', 'Only published posts may enter the homepage');
    return $GLOBALS['fixture_posts'];
}
function get_post_meta(...$args) { return ''; }
function has_post_thumbnail(...$args) { return false; }
function get_permalink($id) { return '/blog/' . $id; }
function get_the_date(...$args) { return '06/12/2026'; }
function wp_lostpassword_url() { return 'https://example.test/wp-login.php?action=lostpassword&fixture=1'; }
function language_attributes() { echo 'lang="vi"'; }
function bloginfo(...$args) { echo 'UTF-8'; }
function wp_head() {} function wp_body_open() {} function body_class() {}
function get_search_query() { return ''; }
function has_custom_logo() { return false; }
function is_front_page() { return true; }
function is_home() { return false; }
function is_page(...$args) { return false; }
function selected($actual, $expected) { if ($actual === $expected) echo 'selected="selected"'; }
function wp_json_encode($value) { return json_encode($value); }
function brewista_order_statuses() { return ['pending' => ['label' => 'Chờ xác nhận']]; }
function brewista_get_menu_sections(...$args) { return []; }
function brewista_format_price($value) { return $value . '₫'; }
function get_edit_post_link($id) { return '/wp-admin/post.php?post=' . $id . '&action=edit'; }

foreach ([0, 1, 3] as $post_count) {
    $fixture_posts = [];
    for ($i = 1; $i <= $post_count; $i++) $fixture_posts[] = (object) ['ID' => $i, 'post_title' => 'Bài công khai ' . $i, 'post_excerpt' => 'Giới thiệu', 'post_content' => 'Nội dung'];
    foreach ([false, true] as $owner) {
        $html = render_ui('front-page.php');
        expect_ui(contains_ui($html, 'id="latest-blog"') === ($post_count > 0 || $owner), "Homepage blog visibility: {$post_count} published, owner=" . (int) $owner);
        expect_ui(substr_count($html, '<article class="blog-card">') === $post_count, 'Published article count renders faithfully');
    }
}
$owner = false;
$fixture_products = [['id' => 1, 'category' => 'arabica', 'category_label' => 'Arabica', 'name' => 'Arabica', 'roast' => 'medium', 'roast_label' => 'Vừa', 'notes' => '', 'weight' => '250g', 'description' => '', 'image_url' => '', 'price_html' => '185.000₫', 'url' => '/shop/']];
$_GET = ['cat' => 'gift'];
$html = render_ui('page-shop.php');
expect_ui(!contains_ui($html, 'data-cat="gift"'), 'Empty gift category control is absent server side');
expect_ui((bool) preg_match('/id="shop-empty-filter"\s*>/', $html), 'Direct empty category has visible recovery without JavaScript');
expect_ui(contains_ui($html, 'id="shop-reset-filter" href="/shop/"'), 'Reset is a navigable link without JavaScript');
expect_ui(contains_ui($html, '<strong>0</strong> sản phẩm'), 'Direct category server count is zero');
expect_ui((bool) preg_match('/data-search="[^"]*" style="display:none"/', $html), 'Nonmatching product hidden server side');
$html = render_ui('header.php');
expect_ui(!contains_ui($html, 'cat=gift'), 'Header has no link promoting the empty gift category');
$fixture_products[] = array_merge($fixture_products[0], ['id' => 2, 'category' => 'gift']);
$html = render_ui('page-shop.php');
expect_ui(contains_ui($html, 'data-cat="gift"'), 'Gift becomes available when the merged catalog contains it');
expect_ui((bool) preg_match('/id="shop-empty-filter" hidden/', $html), 'Populated category hides empty-state server side');
$html = render_ui('header.php');
expect_ui(contains_ui($html, 'cat=gift'), 'Header automatically restores a populated gift category');
$_GET = [];
$html = render_ui('page-tai-khoan.php');
expect_ui(contains_ui($html, 'href="https://example.test/wp-login.php?action=lostpassword&amp;fixture=1">Quên mật khẩu?</a>'), 'Recovery link uses WordPress URL with escaped query parameters');
expect_ui((bool) preg_match('/id="reg-pw-strength"[^>]*hidden/', $html), 'Empty password meter starts entirely hidden without JavaScript');

define('ABSPATH', '/fixture/');
require dirname(__DIR__) . '/inc/owner-studio.php';
$owner = true;
$fixture_posts = [];
$base_product = array_merge($fixture_products[0], ['source' => 'brewista', 'price' => 185000, 'sale_price' => 0, 'in_stock' => false, 'stock_status' => 'in', 'stock_quantity' => 0, 'stock_revision' => 7, 'stock_managed' => true]);
$fixture_products = [$base_product, array_merge($base_product, ['id' => 2, 'stock_quantity' => null, 'stock_revision' => 0, 'stock_managed' => false]), array_merge($base_product, ['id' => 3, 'source' => 'woocommerce'])];
ob_start(); brewista_render_owner_studio(); $html = ob_get_clean();
expect_ui(contains_ui($html, 'id="op-stock-quantity"'), 'Product form has stock quantity');
expect_ui(contains_ui($html, 'name="stock_revision" id="op-stock-revision" value="0"'), 'Product form carries initial revision');
expect_ui(contains_ui($html, 'id="owner-inventory-refresh"'), 'Owner has controlled inventory refresh');
preg_match_all('/<tr data-product-row="(\d+)".*?<\/tr>/s', $html, $rows, PREG_SET_ORDER);
expect_ui(count($rows) === 3, 'All custom and Woo inventory rows render');
expect_ui(contains_ui($rows[0][0], 'class="quick-quantity" value="0"'), 'Real zero is never rendered as blank');
expect_ui(contains_ui($rows[0][0], '<option value="in" selected="selected"'), 'Effective zero stock preserves manual sale permission');
expect_ui(contains_ui($rows[0][0], '&quot;stock_revision&quot;:7'), 'Edit payload includes the revision');
expect_ui(contains_ui($rows[0][0], '&quot;stock_quantity&quot;:0'), 'Edit payload includes real zero');
expect_ui(contains_ui($rows[1][0], 'class="quick-quantity" value=""'), 'Unconfigured stock stays blank');
expect_ui(contains_ui($rows[1][0], '&quot;stock_quantity&quot;:null'), 'Edit payload preserves null stock');
expect_ui(!contains_ui($rows[2][0], '<input') && !contains_ui($rows[2][0], '<select'), 'Woo row offers no misleading editable stock or price inputs');
expect_ui(contains_ui($rows[2][0], '/wp-admin/post.php?post=3&amp;action=edit'), 'Woo edit link points to its native product editor');
expect_ui(contains_ui($rows[2][0], '0 gói/quy cách'), 'Woo quantity is visible read only');
echo "UI templates: {$checks} assertions passed; no WordPress/database bootstrap.\n";
