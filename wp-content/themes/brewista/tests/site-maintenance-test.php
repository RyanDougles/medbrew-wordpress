<?php
/** Run with PHP CLI; WordPress/DB boundaries are replaced with an in-memory fixture. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
define('WP_CLI', true);
define('ABSPATH', __DIR__ . '/');

class WP_CLI {
    public static $messages = [];
    public static function log($message) { self::$messages[] = $message; }
    public static function warning($message) { self::$messages[] = $message; }
    public static function success($message) { self::$messages[] = $message; }
    public static function error($message) { throw new RuntimeException($message); }
}

function get_option($key, $default = false) {
    if ($key === 'gmt_offset' && !empty($GLOBALS['gmt_filter_enabled'])) {
        return ($GLOBALS['fixture_options']['timezone_string'] ?? '') === 'Asia/Ho_Chi_Minh' ? 7 : 0;
    }
    return $GLOBALS['fixture_options'][$key] ?? $default;
}
function has_filter($tag, $callback) { return $tag === 'pre_option_gmt_offset' && $GLOBALS['gmt_filter_enabled'] ? 10 : false; }
function remove_filter($tag, $callback, $priority) { if ($tag === 'pre_option_gmt_offset') { $GLOBALS['gmt_filter_enabled'] = false; } }
function add_filter($tag, $callback, $priority) { if ($tag === 'pre_option_gmt_offset') { $GLOBALS['gmt_filter_enabled'] = true; } }
function update_option($key, $value) {
    if (!empty($GLOBALS['fail_option']) && $GLOBALS['fail_option'] === $key) { return false; }
    if ((string) get_option($key) === (string) $value) { return false; }
    $GLOBALS['fixture_writes'][] = $key;
    $GLOBALS['fixture_options'][$key] = $value;
    return true;
}
function delete_option($key) {
    if (!array_key_exists($key, $GLOBALS['fixture_options'])) { return false; }
    unset($GLOBALS['fixture_options'][$key]);
    $GLOBALS['fixture_writes'][] = 'delete:' . $key;
    return true;
}
function home_url($path = '') { return 'https://example.test' . $path; }
function get_page_by_path($path) { return $path === 'about-us' ? ($GLOBALS['fixture_posts'][10] ?? null) : null; }
function get_post($id) { return $GLOBALS['fixture_posts'][$id] ?? null; }
function get_post_type($id) { $post = get_post($id); return $post ? $post->post_type : false; }
function post_type_exists($type) { return in_array($type, $GLOBALS['fixture_types'], true); }
function register_post_type($type, $arguments) { $GLOBALS['fixture_types'][] = $type; }
function wp_json_encode($value, $flags = 0) { return json_encode($value, $flags); }
function wp_slash($value) { return $value; }
function is_wp_error($value) { return false; }
function wp_update_post($data, $return_error = false) {
    $id = $data['ID'];
    if (!isset($GLOBALS['fixture_posts'][$id])) { return 0; }
    foreach ($data as $key => $value) { $GLOBALS['fixture_posts'][$id]->$key = $value; }
    $GLOBALS['fixture_writes'][] = 'post:' . $id;
    return $id;
}
class FixtureRewrite {
    public $permalink_structure;
    public $endpoints = ['order-pay', 'order-received'];
    public $extra_rules = ['plugin-rule' => 'index.php?plugin=1'];
    public $non_wp_rules = ['plugin-path' => 'plugin-handler.php'];
    public function set_permalink_structure($structure) {
        update_option('permalink_structure', $structure);
        $this->permalink_structure = $structure;
        // WP_Rewrite::init() clears plugin registrations in the current request.
        $this->endpoints = [];
        $this->extra_rules = [];
        $this->non_wp_rules = [];
    }
}
function flush_rewrite_rules($hard = true) {
    $GLOBALS['fixture_flushes']++;
    if ($hard) { throw new RuntimeException('The test forbids writing .htaccess.'); }
    if (!$GLOBALS['wp_rewrite']->endpoints) {
        throw new RuntimeException('Flush would save rules without WooCommerce endpoints.');
    }
    if ($GLOBALS['wp_rewrite']->permalink_structure !== get_option('permalink_structure')) {
        throw new RuntimeException('Rewrites used a stale permalink structure.');
    }
}

function fixture_reset() {
    $GLOBALS['fixture_options'] = [
        'timezone_string' => 'UTC', 'gmt_offset' => 0, 'blogdescription' => '',
        'permalink_structure' => '/index.php/%postname%/',
        'rewrite_rules' => ['old-checkout-rule' => 'index.php?order-pay=1'],
        'woocommerce_coming_soon' => 'yes', 'woocommerce_store_pages_only' => 'yes',
        'blog_public' => '0', 'active_plugins' => ['woocommerce/woocommerce.php'],
    ];
    $GLOBALS['fixture_posts'] = [
        10 => (object) ['ID' => 10, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'About Us'],
        20 => (object) ['ID' => 20, 'post_type' => 'brewista_product', 'post_status' => 'publish', 'post_title' => 'Culi999', 'post_content' => 'Old copy'],
        30 => (object) ['ID' => 30, 'post_type' => 'product', 'post_status' => 'draft', 'post_title' => 'Arabica existing', 'post_content' => 'Existing copy', 'post_excerpt' => 'Old short copy'],
        40 => (object) ['ID' => 40, 'post_type' => 'product', 'post_status' => 'publish', 'post_title' => 'Unmapped product', 'post_content' => 'Keep this copy', 'post_excerpt' => 'Keep short copy'],
    ];
    $GLOBALS['fixture_types'] = ['post', 'page', 'product'];
    $GLOBALS['fixture_writes'] = [];
    $GLOBALS['fixture_flushes'] = 0;
    $GLOBALS['fail_option'] = null;
    $GLOBALS['gmt_filter_enabled'] = true;
    $GLOBALS['wp_rewrite'] = new FixtureRewrite();
    $GLOBALS['wp_rewrite']->permalink_structure = '/index.php/%postname%/';
    WP_CLI::$messages = [];
}
function execute_maintenance($args = []) { include __DIR__ . '/../tools/site-maintenance.php'; }
function check($condition, $message) { if (!$condition) { throw new RuntimeException($message); } }

$tests = [
    'dry-run reports changes without writing or flushing' => function () {
        execute_maintenance(['--clean-permalinks', '--product=specialty:brewista:20']);
        check($GLOBALS['fixture_writes'] === [], 'Dry-run wrote data.');
        check($GLOBALS['fixture_flushes'] === 0, 'Dry-run flushed rewrites.');
        check(isset($GLOBALS['fixture_options']['rewrite_rules']), 'Dry-run invalidated rewrite rules.');
        check(strpos(implode("\n", WP_CLI::$messages), 'UTC') !== false, 'Old value absent from preview.');
        check(strpos(implode("\n", WP_CLI::$messages), 'Asia/Ho_Chi_Minh') !== false, 'New value absent from preview.');
    },
    'apply makes only intended settings and mapped product changes' => function () {
        execute_maintenance(['--apply', '--clean-permalinks', '--product=specialty:brewista:20', '--product=arabica:woocommerce:30']);
        check($GLOBALS['fixture_options']['timezone_string'] === 'Asia/Ho_Chi_Minh', 'Timezone did not update.');
        check((float) $GLOBALS['fixture_options']['gmt_offset'] === 7.0, 'GMT offset did not update.');
        check($GLOBALS['gmt_filter_enabled'] === true, 'Core offset filter was not restored.');
        check($GLOBALS['fixture_options']['permalink_structure'] === '/%postname%/', 'Index prefix not removed.');
        check($GLOBALS['fixture_options']['blogdescription'] !== '', 'Empty tagline did not update.');
        check($GLOBALS['fixture_posts'][10]->post_title === 'Về chúng tôi', 'About title not localized.');
        check($GLOBALS['fixture_posts'][20]->post_title === 'Cà phê Culi rang mộc', 'Known Culi title not corrected.');
        check($GLOBALS['fixture_posts'][20]->post_content !== 'Old copy', 'Mapped description not updated.');
        check($GLOBALS['fixture_posts'][30]->post_content !== 'Existing copy', 'Mapped Woo description not updated.');
        check($GLOBALS['fixture_posts'][30]->post_excerpt === $GLOBALS['fixture_posts'][30]->post_content, 'Woo cards would retain the old short description.');
        check($GLOBALS['fixture_posts'][30]->post_status === 'draft', 'Draft product was published.');
        check($GLOBALS['fixture_posts'][40]->post_content === 'Keep this copy', 'Unmapped product changed.');
        check($GLOBALS['fixture_options']['woocommerce_coming_soon'] === 'yes', 'Store was launched.');
        check($GLOBALS['fixture_options']['blog_public'] === '0', 'Index visibility changed.');
        check($GLOBALS['fixture_options']['active_plugins'] === ['woocommerce/woocommerce.php'], 'Plugin state changed.');
        check($GLOBALS['fixture_flushes'] === 0, 'Rules regenerated before plugins could register endpoints again.');
        check(!isset($GLOBALS['fixture_options']['rewrite_rules']), 'Old rewrite rules were not invalidated.');
        $GLOBALS['fixture_writes'] = [];
        execute_maintenance(['--apply', '--clean-permalinks', '--product=specialty:brewista:20', '--product=arabica:woocommerce:30']);
        check($GLOBALS['fixture_writes'] === [], 'Second apply was not idempotent.');
    },
    'custom wording and permalink schemes are preserved' => function () {
        $GLOBALS['fixture_options']['blogdescription'] = 'Existing owner tagline';
        $GLOBALS['fixture_options']['permalink_structure'] = '/%year%/%monthnum%/%postname%/';
        $GLOBALS['fixture_posts'][10]->post_title = 'Câu chuyện MedBrew';
        $GLOBALS['fixture_posts'][20]->post_title = 'Culi của quán';
        execute_maintenance(['--apply', '--clean-permalinks', '--product=specialty:brewista:20']);
        check($GLOBALS['fixture_options']['blogdescription'] === 'Existing owner tagline', 'Owner tagline overwritten.');
        check($GLOBALS['fixture_options']['permalink_structure'] === '/%year%/%monthnum%/%postname%/', 'Custom permalink overwritten.');
        check($GLOBALS['fixture_posts'][10]->post_title === 'Câu chuyện MedBrew', 'Custom About title overwritten.');
        check($GLOBALS['fixture_posts'][20]->post_title === 'Culi của quán', 'Custom product title overwritten.');
    },
    'invalid mappings fail before any settings write' => function () {
        try { execute_maintenance(['--apply', '--product=arabica:brewista:30']); }
        catch (RuntimeException $error) {
            check($GLOBALS['fixture_writes'] === [], 'Validation failure caused partial writes.');
            return;
        }
        throw new RuntimeException('Wrong product source was accepted.');
    },
    'blank permalinks change only when explicitly requested' => function () {
        $GLOBALS['fixture_options']['permalink_structure'] = '';
        execute_maintenance(['--apply']);
        check($GLOBALS['fixture_options']['permalink_structure'] === '', 'Blank structure changed without opt-in.');
        execute_maintenance(['--apply', '--clean-permalinks']);
        check($GLOBALS['fixture_options']['permalink_structure'] === '/%postname%/', 'Blank structure not normalized.');
    },
    'unknown arguments fail before any write' => function () {
        try { execute_maintenance(['--apply', '--launch']); }
        catch (RuntimeException $error) {
            check($GLOBALS['fixture_writes'] === [], 'Invalid argument caused writes.');
            return;
        }
        throw new RuntimeException('Unknown argument accepted.');
    },
    'failed option persistence is reported as an error' => function () {
        $GLOBALS['fail_option'] = 'timezone_string';
        try { execute_maintenance(['--apply']); }
        catch (RuntimeException $error) {
            check(strpos($error->getMessage(), 'timezone_string') !== false, 'Failed option not identified.');
            return;
        }
        throw new RuntimeException('Failed write reported as successful.');
    },
];

$failures = 0;
foreach ($tests as $name => $test) {
    fixture_reset();
    try { $test(); echo "PASS: {$name}\n"; }
    catch (Throwable $error) { $failures++; echo "FAIL: {$name}: {$error->getMessage()}\n"; }
}
exit($failures ? 1 : 0);
