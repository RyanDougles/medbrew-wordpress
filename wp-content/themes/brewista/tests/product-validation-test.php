<?php
/** Standalone fixtures: no WordPress bootstrap, database, mail or network. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
define('ABSPATH', __DIR__ . '/');
define('ARRAY_A', 'ARRAY_A');
define('BREWISTA_INVENTORY_FIXTURE_ONLY', true);
require __DIR__ . '/inventory-test.php';
class WP_Error {
    public $message, $code, $data;
    public function __construct($code, $message, $data = null) { $this->message = $message; $this->code = $code; $this->data = $data; }
    public function get_error_code() { return $this->code; }
    public function get_error_data() { return $this->data; }
    public function get_error_message() { return $this->message; }
}
class FixtureResponse extends Exception {
    public $data;
    public $success;
    public $status;
    public function __construct($success, $data, $status = 200) { parent::__construct('response'); $this->success = $success; $this->data = $data; $this->status = $status; }
}
class WooCommerce {}
class FixtureWooProduct {
    public $id;
    public function __construct($id) { $this->id = $id; }
    public function get_id() { return $this->id; }
    public function get_image_id() { return 77; }
    public function get_regular_price() { return '200000'; }
    public function get_sale_price() { return ''; }
    public function get_price() { return '200000'; }
    public function is_type($type) { return false; }
    public function get_weight() { return '250'; }
    public function get_name() { return 'Woo Coffee'; }
    public function get_short_description() { return ''; }
    public function get_description() { return ''; }
    public function get_price_html() { return ''; }
    public function is_in_stock() { return true; }
    public function managing_stock() { return true; }
    public function get_stock_quantity() { return 9; }
}
$actions = []; $writes = []; $cap = null; $wc_count = 0; $fixture_price = '185001';
function add_action($name, $callback, ...$rest) { $GLOBALS['actions'][$name] = $callback; }
function add_filter(...$args) {}
function apply_filters($name, $value) { return $name === 'brewista_vnd_price_cap' ? $GLOBALS['cap'] : $value; }
function is_wp_error($value) { return $value instanceof WP_Error; }
function check_ajax_referer(...$args) { return $GLOBALS['fixture_nonce'] ?? true; }
function is_user_logged_in() { return $GLOBALS['fixture_logged_in'] ?? true; }
function current_user_can($cap) { return $GLOBALS['fixture_owner'] ?? true; }
function wp_send_json_error($data, $status = null) { throw new FixtureResponse(false, $data, $status); }
function wp_send_json_success($data) { throw new FixtureResponse(true, $data); }
function wp_unslash($value) { return $value; }
function absint($value) { return abs((int) $value); }
function sanitize_key($value) { return preg_replace('/[^a-z0-9_-]/', '', strtolower($value)); }
function sanitize_text_field($value) { return strip_tags($value); }
function sanitize_textarea_field($value) { return strip_tags($value); }
function sanitize_email($value) { return $value; }
function is_email($value) { return filter_var($value, FILTER_VALIDATE_EMAIL); }
function esc_html($value) { return htmlspecialchars((string) $value, ENT_QUOTES); }
function esc_attr($value) { return htmlspecialchars((string) $value, ENT_QUOTES); }
function esc_url($value) { return preg_match('#^https?://#', $value) ? esc_attr($value) : ''; }
function esc_url_raw($value) { return $value; }
function wp_parse_url($value, $component) { return parse_url($value, $component); }
function wp_strip_all_tags($value) { return strip_tags($value); }
function get_post_type($id) { return $id === 1 ? 'brewista_product' : ($id === 2 ? 'product' : ($id === 3 ? 'product_variation' : false)); }
function get_posts($args) { return $args['post_type'] === 'brewista_product' ? [(object) ['ID' => 1, 'post_title' => 'Cà phê', 'post_content' => '']] : []; }
function get_post_meta($id, $key, $single = true) {
    $values = ['_brewista_price' => $GLOBALS['fixture_price'], '_brewista_sale_price' => $GLOBALS['fixture_sale_price'] ?? '', '_brewista_category' => 'robusta', '_brewista_roast' => 'medium', '_brewista_weight' => '250g', '_brewista_stock' => 'in'];
    foreach (['_brewista_stock_quantity', '_brewista_stock_revision', '_brewista_stock'] as $stock_key) {
        if (isset($GLOBALS['wpdb'])) { $value = $GLOBALS['wpdb']->value($id, $stock_key); if ($value !== null) { $values[$stock_key] = $value; } }
    }
    return $single ? ($values[$key] ?? '') : (array_key_exists($key, $values) ? [$values[$key]] : []);
}
function get_option($name, $default = false) { return $default; }
function get_page_by_path($slug) { return null; }
function home_url($path) { return 'https://example.test' . $path; }
function add_query_arg($key, $value, $url) { return $url . '?' . http_build_query([$key=>$value]); }
function has_post_thumbnail($id) { return false; }
function get_post_thumbnail_id($id) { return 0; }
function attachment_url_to_postid($url) { return 0; }
function wp_get_attachment_image_url($id, $size) { return 'https://example.test/coffee.webp'; }
function wp_get_attachment_image($id, $size, $icon = false, $attributes = []) { return '<img src="coffee.webp" srcset="coffee-300.webp 300w" width="300" height="300" alt="coffee">'; }
function get_permalink($id) { return 'https://example.test/product/' . $id; }
function wc_get_products($args) {
    $count = $args['limit'] === -1 ? $GLOBALS['wc_count'] : min($GLOBALS['wc_count'], $args['limit']);
    return array_map(function ($id) { return new FixtureWooProduct($id); }, $count ? range(100, 99 + $count) : []);
}
function get_the_terms($id, $taxonomy) { return [(object) ['slug' => 'unknown', 'name' => 'Unknown'], (object) ['slug' => 'robusta', 'name' => 'Robusta']]; }
function wp_insert_post($post, $error = false) { $GLOBALS['writes'][] = $post; $GLOBALS['wpdb']->posts_data[1000] = ['ID'=>1000] + $post; return 1000; }
function wp_update_post($post, $error = false) { $GLOBALS['writes'][] = $post; return $post['ID']; }
function update_post_meta(...$args) { $GLOBALS['writes'][] = $args; }
function wp_date($format) { return '261206'; }
function wp_generate_password(...$args) { return 'TEST'; }
function get_current_user_id() { return 5; }
function get_bloginfo($field) { return 'MedBrew'; }
function wp_specialchars_decode($text, $flags) { return $text; }
function brewista_bank_info() { return ['bank_name'=>'Fixture Bank','account_owner'=>'Fixture Shop','account_number'=>'012345','account_raw'=>'012345','qr_url'=>'https://example.test/qr.png']; }
function wp_mail(...$args) { if ($GLOBALS['wpdb']->snapshot !== null) { throw new Exception('Email before inventory commit'); } $GLOBALS['fixture_mails'] = ($GLOBALS['fixture_mails'] ?? 0) + 1; return true; }
function wp_json_encode($value) { return json_encode($value); }
function maybe_serialize($v) { return is_array($v) || is_object($v) ? serialize($v) : $v; }
function clean_post_cache($id) {}
function wp_cache_delete(...$args) {}
function selected($selected, $current) { if ($selected == $current) { echo 'selected="selected"'; } }
require __DIR__ . '/../inc/catalog.php';
require __DIR__ . '/../inc/ajax-handlers.php';
require __DIR__ . '/../inc/owner-studio.php';
function expect_fixture($ok, $message) { if (!$ok) { fwrite(STDERR, 'FAIL: ' . $message . "\n"); exit(1); } }
function endpoint_fixture($callback, $data) {
    $_POST = $data; $_FILES = [];
    $GLOBALS['wpdb'] = new FixtureInventoryDb();
    $GLOBALS['wpdb']->seed(1, $GLOBALS['fixture_quantity'] ?? null);
    foreach ($GLOBALS['wpdb']->meta as &$row) {
        if ($row['meta_key'] === '_brewista_price') { $row['meta_value'] = $GLOBALS['fixture_price']; }
        if ($row['meta_key'] === '_brewista_sale_price') { $row['meta_value'] = $GLOBALS['fixture_sale_price'] ?? ''; }
    } unset($row);
    $GLOBALS['wpdb']->fail = $GLOBALS['fixture_db_fail'] ?? '';
    $GLOBALS['wpdb']->before_lock = $GLOBALS['fixture_before_lock'] ?? null;
    $GLOBALS['fixture_mails'] = 0;
    $GLOBALS['writes'] = [];
    try { $callback(); } catch (FixtureResponse $response) { return $response; }
    throw new Exception('Missing JSON response');
}
$safe_max = PHP_INT_SIZE >= 8 ? 9007199254740991 : PHP_INT_MAX;
$unsafe_price = PHP_INT_SIZE >= 8 ? '9007199254740992' : '2147483648';
foreach (['wp_ajax_brewista_owner_save_product', 'wp_ajax_brewista_owner_update_price'] as $action) {
    $response = endpoint_fixture($actions[$action], ['product_id' => '1', 'name' => 'Coffee', 'price' => $unsafe_price]);
    expect_fixture(!$response->success && !$writes, $action . ' rejects price above shared PHP/JavaScript safe-integer ceiling before writes');
    $response = endpoint_fixture($actions[$action], ['product_id' => '1', 'name' => 'Coffee', 'price' => (string) $safe_max]);
    expect_fixture($response->success && in_array([1, '_brewista_price', $safe_max], $writes, true), 'exact shared integer ceiling is saved without precision loss');
    foreach (['-1', '1.5', '185.000', '185,000', '1e12', 'NaN', 'Infinity', ' 185000', "185000\n", '00', '99999999999999999999999999', [], INF] as $raw) {
        $response = endpoint_fixture($actions[$action], ['product_id' => '1', 'name' => 'Cà phê', 'price' => $raw]);
        expect_fixture(!$response->success && !$writes, $action . ' rejects malformed price without writes: ' . json_encode($raw));
    }
    foreach (['185001', '200000'] as $sale) {
        $response = endpoint_fixture($actions[$action], ['product_id' => '1', 'name' => 'Cà phê', 'price' => '185001', 'sale_price' => $sale]);
        expect_fixture(!$response->success && !$writes, 'sale must be strictly below regular');
    }
    $response = endpoint_fixture($actions[$action], ['product_id' => '1', 'name' => 'Cà phê', 'price' => '185001', 'sale_price' => '']);
    expect_fixture($response->success && in_array([1, '_brewista_price', 185001], $writes, true), 'canonical price saves as whole VND without rounding to thousands');
    foreach (['2', '3', '999', '-1', '1junk', []] as $id) {
        $response = endpoint_fixture($actions[$action], ['product_id' => $id, 'name' => 'Coffee', 'price' => '185000']);
        expect_fixture(!$response->success && !$writes, 'invalid or wrong-source ID cannot insert or write');
    }
    $response = endpoint_fixture($actions[$action], ['product_id' => '1', 'source' => 'woocommerce', 'name' => 'Coffee', 'price' => '185000']);
    expect_fixture(!$response->success && !$writes, 'explicit wrong source cannot update a custom product');
}
expect_fixture(brewista_format_price('185000') === '185.000₫', 'VND display groups correctly');
expect_fixture(brewista_validate_vnd_price('0', true) === 0, 'zero remains contact pricing');
expect_fixture(is_wp_error(brewista_validate_vnd_price('0', false)), 'positive price rejects zero');
$cap = 100000;
expect_fixture(is_wp_error(brewista_validate_vnd_price('185000', true)), 'configured cap is enforced');
$cap = null;
$wc_count = 26; $catalog = brewista_get_products(-1);
expect_fixture(count($catalog) === 27, 'all products includes Woo product beyond 24');
expect_fixture($catalog[1]['category'] === 'robusta', 'recognized category is chosen despite unknown first term');
expect_fixture($catalog[1]['attachment_id'] === 77, 'Woo attachment ID is preserved');
expect_fixture(strpos(brewista_product_image($catalog[1]), 'srcset=') !== false, 'attachment uses responsive WordPress image');
$fallback = brewista_product_image(['image_url' => 'https://example.test/x.webp', 'name' => '<coffee>', 'image_width' => 400, 'image_height' => 300]);
expect_fixture(strpos($fallback, 'width="400"') !== false && strpos($fallback, '&lt;coffee&gt;') !== false, 'fallback dimensions and alt are safe');
expect_fixture(brewista_product_image(['image_url' => 'javascript:alert(1)']) === '', 'unsafe image URL rejected');
$wc_count = 0;
$customer = ['customer_name' => 'Test', 'customer_phone' => '0901234567', 'customer_address' => 'Fixture only'];
foreach ([999, 2, 3, -1] as $id) {
    $response = endpoint_fixture('brewista_ajax_place_order', $customer + ['items' => json_encode([['id' => 1, 'qty' => 1, 'price' => 185001], ['id' => $id, 'qty' => 1, 'price' => 185001]])]);
    expect_fixture(!$response->success && !$writes, 'invalid cart line never creates a partial order');
}
foreach ([-1, 0, 1.5, '2junk', 100] as $qty) {
    $response = endpoint_fixture('brewista_ajax_place_order', $customer + ['items' => json_encode([['id' => 1, 'qty' => $qty, 'price' => 185001]])]);
    expect_fixture(!$response->success && !$writes, 'invalid quantity never creates an order');
}
foreach ([['price' => 185000], []] as $displayed) {
    $response = endpoint_fixture('brewista_ajax_place_order', $customer + ['items' => json_encode([['id' => 1, 'qty' => 2] + $displayed])]);
    expect_fixture(!$response->success && !$writes && ($response->data['code'] ?? '') === 'cart_price_changed', 'stale or absent price requires review before creating order');
    expect_fixture($response->data['items'][0]['price'] === 185001 && $response->data['total_raw'] === 370002, 'stale cart response has current prices and total');
}
$response = endpoint_fixture('brewista_ajax_place_order', $customer + ['items' => json_encode([['id' => 1, 'qty' => 2, 'price' => 185001]])]);
expect_fixture($response->success && $response->data['total_raw'] === 370002, 'confirmed current custom cart creates correct order');
$fixture_price = (string) (intdiv($safe_max, 2) + 1);
$response = endpoint_fixture('brewista_ajax_place_order', $customer + ['items' => json_encode([['id' => 1, 'qty' => 2, 'price' => $fixture_price]])]);
expect_fixture(!$response->success && !$writes, 'unsafe line multiplication is rejected before order or metadata writes');
$fixture_price = (string) $safe_max;
$response = endpoint_fixture('brewista_ajax_place_order', $customer + ['items' => json_encode([['id' => 1, 'qty' => 1, 'price' => $fixture_price], ['id' => 1, 'qty' => 1, 'price' => $fixture_price]])]);
expect_fixture(!$response->success && !$writes, 'unsafe aggregate total is rejected even when each line is safe');
$response = endpoint_fixture('brewista_ajax_place_order', $customer + ['items' => json_encode([['id' => 1, 'qty' => 1, 'price' => $fixture_price]])]);
expect_fixture($response->success && $response->data['total_raw'] === $safe_max && in_array([1000, '_brewista_order_total', $safe_max], $writes, true), 'exact shared ceiling stays integer in response and saved order total');
$fixture_price = $unsafe_price;
$response = endpoint_fixture('brewista_ajax_place_order', $customer + ['items' => json_encode([['id' => 1, 'qty' => 1, 'price' => $fixture_price]])]);
expect_fixture(!$response->success && !$writes, 'unsafe existing catalog price is rejected before order writes');
// A host's float precision must never alter an accepted whole-VND roundtrip.
$old_precision = ini_set('precision', '14');
$old_serialize_precision = ini_set('serialize_precision', '14');
$fixture_price = (string) $safe_max;
foreach (['', (string) ($safe_max - 1)] as $fixture_sale_price) {
    $expected_effective = $fixture_sale_price === '' ? $safe_max : $safe_max - 1;
    $product = brewista_get_products(-1)[0];
    $action_html = brewista_render_product_action($product);
    expect_fixture(strpos($action_html, 'data-price="' . $expected_effective . '"') !== false, 'actual cart button preserves exact accepted price as canonical digits at precision14');
    expect_fixture($product['price'] === $safe_max && $product['effective_price'] === $expected_effective, 'custom catalog retains regular and effective amounts as integers');
    $modal_json = html_entity_decode(brewista_product_json($product), ENT_QUOTES, 'UTF-8');
    expect_fixture(strpos($modal_json, '"effectivePrice":' . $expected_effective) !== false, 'actual modal JSON preserves exact accepted integer despite serialization precision14');
    ob_start(); brewista_render_owner_studio(); $owner_html = ob_get_clean();
    expect_fixture(strpos($owner_html, 'class="quick-price" value="' . $safe_max . '"') !== false, 'actual owner quick-price input preserves canonical accepted digits');
    if ($fixture_sale_price !== '') {
        expect_fixture(strpos($owner_html, 'class="quick-sale" value="' . $fixture_sale_price . '"') !== false, 'actual owner quick-sale input preserves canonical accepted digits');
    }
    preg_match('/data-product="([^"]*)"/', $owner_html, $owner_match);
    $owner_product = json_decode(html_entity_decode($owner_match[1] ?? '', ENT_QUOTES, 'UTF-8'), true);
    expect_fixture(($owner_product['price'] ?? null) === $safe_max, 'actual owner edit JSON roundtrips accepted price exactly');
    preg_match('/data-price="([^"]*)"/', $action_html, $button_match);
    $response = endpoint_fixture('brewista_ajax_place_order', $customer + ['items' => json_encode([['id' => 1, 'qty' => 1, 'price' => $button_match[1] ?? '']])]);
    expect_fixture($response->success && $response->data['total_raw'] === $expected_effective, 'actual catalog button price confirms successfully against server without false stale-price response');
}
$cap = 100000;
expect_fixture(brewista_get_products(-1)[0]['price'] === $safe_max, 'a new business cap does not round an existing canonical price during read-only catalog display');
$cap = null;
ini_set('precision', $old_precision); ini_set('serialize_precision', $old_serialize_precision);
// Inventory endpoint/security and payload integration, through the real handlers.
$fixture_price='185001'; $fixture_sale_price=''; $fixture_quantity='20';
$response=endpoint_fixture($actions['wp_ajax_brewista_owner_update_price'], ['product_id'=>'1','price'=>'200000','stock_quantity'=>'25','stock_revision'=>'9']);
expect_fixture(!$response->success && $response->status===409 && $response->data['code']==='stock_conflict' && $response->data['inventory'][0]['stock_quantity']===20 && !$writes, 'stale owner stock save returns inventory array and no partial price write');
$response=endpoint_fixture($actions['wp_ajax_brewista_owner_save_product'], ['product_id'=>'0','name'=>'New','price'=>'200000']);
expect_fixture(!$response->success && !$writes, 'owner new product requires explicit stock quantity');
$response=endpoint_fixture($actions['wp_ajax_brewista_owner_save_product'], ['product_id'=>'0','name'=>'New','price'=>'200000','stock_quantity'=>'0']);
expect_fixture($response->success && $response->data['inventory'][0]['stock_quantity']===0 && $response->data['inventory'][0]['stock_revision']===0, 'new product stock0 and revision0 survive actual endpoint');
$response=endpoint_fixture($actions['wp_ajax_brewista_owner_inventory'], []);
expect_fixture($response->success && is_array($response->data['inventory']) && $response->data['inventory'][0]['stock_quantity']===20, 'owner snapshot contains stock array');
foreach (['fixture_nonce', 'fixture_logged_in', 'fixture_owner'] as $denied) {
    $GLOBALS[$denied]=false;
    $response=endpoint_fixture($actions['wp_ajax_brewista_owner_inventory'], []);
    expect_fixture(!$response->success && $response->status===403 && !$writes, 'snapshot rejects '.$denied);
    unset($GLOBALS[$denied]);
}
$wc_count=1; $products=brewista_get_products(-1);
expect_fixture($products[1]['stock_quantity']===9 && $products[1]['stock_managed']===true && $products[1]['source']==='woocommerce', 'Woo inventory is read only through native methods');
$wc_count=0;
$response=endpoint_fixture('brewista_ajax_place_order', $customer + ['items'=>json_encode([['id'=>1,'qty'=>3,'price'=>185001]])]);
expect_fixture($response->success && $response->data['inventory'][0]['stock_quantity']===17, 'actual checkout success includes remaining stock');
$fixture_before_lock = function ($db) { foreach ($db->meta as &$row) { if ($row['meta_key']==='_brewista_price') { $row['meta_value']='200000'; } } unset($row); };
$response=endpoint_fixture('brewista_ajax_place_order', $customer + ['items'=>json_encode([['id'=>1,'qty'=>3,'price'=>185001]])]);
expect_fixture(!$response->success && $response->status===409 && $response->data['code']==='cart_price_changed' && $response->data['items'][0]['price']===200000 && $fixture_mails===0 && count($wpdb->posts_data)===1, 'price changing after catalog verification returns actual locked price and sends no email');
unset($fixture_before_lock);
$fixture_db_fail='COMMIT';
$response=endpoint_fixture('brewista_ajax_place_order', $customer + ['items'=>json_encode([['id'=>1,'qty'=>3,'price'=>185001]])]);
expect_fixture(!$response->success && $fixture_mails===0 && $wpdb->value(1,'_brewista_stock_quantity')==='20' && count($wpdb->posts_data)===1, 'commit failure returns error, rolls back quantity/order and sends no mail');
unset($fixture_db_fail);
foreach (['cod','bank'] as $method) {
    $response=endpoint_fixture('brewista_ajax_place_order', $customer + ['payment_method'=>$method,'customer_email'=>'buyer@example.test','items'=>json_encode([['id'=>1,'qty'=>3,'price'=>185001]])]);
    expect_fixture($response->success && $response->data['inventory'][0]['stock_quantity']===17 && $fixture_mails===1 && $wpdb->value(1000,'_brewista_order_status')==='pending', 'pending '.$method.' reserves stock and emails only after commit');
}
echo "PASS product validation, source boundaries, catalog, images, cart and inventory endpoint fixtures\n";
