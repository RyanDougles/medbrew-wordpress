<?php
/** Standalone policy fixtures; no WordPress bootstrap, network, or database. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
define('ABSPATH', __DIR__ . '/');
$GLOBALS['policy'] = [];
function add_action($hook, $callback, $priority = 10, $args = 1) {}
function add_filter($hook, $callback, $priority = 10, $args = 1) {}
function remove_action($hook, $callback, $priority = 10) { $GLOBALS['policy']['removed'][] = $callback; }
function is_user_logged_in() { return !empty($GLOBALS['policy']['logged_in']); }
function is_page($slugs) { return in_array($GLOBALS['policy']['page'] ?? '', (array) $slugs, true); }
function is_page_template($templates) { return in_array($GLOBALS['policy']['template'] ?? '', (array) $templates, true); }
function is_account_page() { return !empty($GLOBALS['policy']['account']); }
function is_cart() { return !empty($GLOBALS['policy']['cart']); }
function is_checkout() { return !empty($GLOBALS['policy']['checkout']); }
function nocache_headers() { $GLOBALS['policy']['nocache'] = ($GLOBALS['policy']['nocache'] ?? 0) + 1; }
function wc_get_page_id($type) { return ['myaccount' => 51, 'cart' => 52, 'checkout' => 53][$type] ?? -1; }
function get_posts($args) { return isset($args['post_name__in']) ? [11, 12] : [13]; }
function get_page_template_slug($post) { return $post->template ?? ''; }
class WP_Error { public $code; public $data; function __construct($code, $message, $data) { $this->code = $code; $this->data = $data; } }
class PolicyRequest { private $route; function __construct($route) { $this->route = $route; } function get_route() { return $this->route; } }
function policy_check($ok, $message) { if (!$ok) { throw new RuntimeException($message); } }
$file = dirname(__DIR__, 3) . '/mu-plugins/medbrew-site-hardening.php';
if (file_exists($file)) { require $file; }
$tests = [
    'anonymous REST user list and IDs are denied; unrelated routes retain their result' => function () {
        policy_check(function_exists('medbrew_rest_user_privacy'), 'Anonymous REST policy is missing.');
        foreach (['/wp/v2/users', '/wp/v2/users/', '/wp/v2/users/42'] as $route) {
            $result = medbrew_rest_user_privacy(null, null, new PolicyRequest($route));
            policy_check($result instanceof WP_Error && $result->data['status'] === 401, 'User route exposed: ' . $route);
        }
        foreach (['/wp/v2/users/me', '/wp/v2/posts', '/wc/store/v1/products'] as $route) {
            policy_check(medbrew_rest_user_privacy('core', null, new PolicyRequest($route)) === 'core', 'Core ownership lost: ' . $route);
        }
    },
    'authenticated editor author and user workflows keep core capability checks' => function () {
        $GLOBALS['policy']['logged_in'] = true;
        foreach (['/wp/v2/users?who=authors', '/wp/v2/users', '/wp/v2/users/42', '/wp/v2/users/me', '/WP/v2/USERS', '/wp/v2/UsErS/42'] as $route) {
            policy_check(medbrew_rest_user_privacy(null, null, new PolicyRequest($route)) === null, 'Authenticated route blocked.');
        }
    },
    'mixed-case REST routes cannot bypass anonymous user privacy' => function () {
        foreach (['/WP/v2/USERS', '/wp/V2/users/', '/wp/v2/UsErS/42', '/WP/V2/USERS/42/'] as $route) {
            $result = medbrew_rest_user_privacy(null, null, new PolicyRequest($route));
            policy_check($result instanceof WP_Error && $result->data['status'] === 401, 'Mixed-case user route exposed: ' . $route);
        }
        policy_check(medbrew_rest_user_privacy('core', null, new PolicyRequest('/WP/V2/USERS/ME')) === 'core', 'Mixed-case users/me lost core ownership.');
    },
    'sensitive paths, plain REST routes, reset queries and sessions bypass page caching' => function () {
        foreach (['/tai-khoan/?tab=owner', '/index.php/gio-hang/', '/checkout/order-received/9/', '/wp-login.php?action=rp', '/?rest_route=%2Fwp%2Fv2%2Fusers', '/?wc-ajax=checkout', '/?key=abc&login=test', '/?tab=track'] as $uri) {
            $_SERVER['REQUEST_URI'] = $uri;
            policy_check(medbrew_request_is_sensitive(), 'Cache-sensitive URI missed: ' . $uri);
        }
        $_SERVER['REQUEST_URI'] = '/shop/';
        policy_check(!medbrew_request_is_sensitive(), 'Public shop marked private.');
        $_COOKIE['wordpress_logged_in_test'] = 'session';
        policy_check(medbrew_should_bypass_cache(), 'Logged-in cookie cached.');
        $_COOKIE = ['wp_woocommerce_session_test' => 'session'];
        policy_check(medbrew_should_bypass_cache(), 'Woo session cached.');
    },
    'custom templates and Woo private pages are noindex without altering public robots' => function () {
        foreach (['tai-khoan', 'gio-hang', 'thanh-toan', 'my-account', 'cart', 'checkout'] as $page) {
            $GLOBALS['policy']['page'] = $page;
            policy_check(medbrew_private_robots(['max-image-preview' => 'large']) === ['max-image-preview' => 'large', 'noindex' => true], 'Private page not noindex.');
        }
        $GLOBALS['policy'] = ['template' => 'page-tai-khoan.php'];
        policy_check(medbrew_is_private_page(), 'Renamed custom account page missed.');
        foreach (['account', 'cart', 'checkout'] as $type) {
            $GLOBALS['policy'] = [$type => true];
            policy_check(medbrew_is_private_page(), 'Assigned Woo page missed.');
        }
        $GLOBALS['policy'] = ['page' => 'shop'];
        policy_check(medbrew_private_robots(['noindex' => true]) === ['noindex' => true], 'Staging noindex changed.');
        policy_check(medbrew_private_robots(['max-image-preview' => 'large']) === ['max-image-preview' => 'large'], 'Public shop indexing changed.');
    },
    'resolved private pages suppress canonical and send nocache headers' => function () {
        $GLOBALS['policy']['page'] = 'tai-khoan';
        medbrew_private_response();
        policy_check(defined('DONOTCACHEPAGE') && DONOTCACHEPAGE, 'Private response cache flag missing.');
        policy_check(($GLOBALS['policy']['nocache'] ?? 0) === 1, 'Private response missing no-cache headers.');
        policy_check(in_array('rel_canonical', $GLOBALS['policy']['removed'] ?? [], true), 'Private canonical remains.');
        policy_check(medbrew_private_canonical('https://example.test/tai-khoan/') === false, 'Private canonical URL exposed.');
    },
    'core sitemap excludes custom and Woo pages while retaining prior exclusions' => function () {
        $args = medbrew_sitemap_query(['post__not_in' => [99]], 'page');
        foreach ([99, 11, 12, 13, 51, 52, 53] as $id) { policy_check(in_array($id, $args['post__not_in'], true), 'Sitemap private ID missed: ' . $id); }
        policy_check(medbrew_sitemap_query(['post__not_in' => [99]], 'product') === ['post__not_in' => [99]], 'Products excluded.');
        policy_check(medbrew_jetpack_sitemap_skip(false, (object) ['post_type' => 'page', 'post_name' => 'tai-khoan']) === true, 'Jetpack private page included.');
        policy_check(medbrew_jetpack_sitemap_skip(false, (object) ['post_type' => 'product', 'post_name' => 'coffee']) === false, 'Jetpack public product excluded.');
    },
];
$failures = 0;
foreach ($tests as $name => $test) {
    $GLOBALS['policy'] = []; $_SERVER['REQUEST_URI'] = '/'; $_COOKIE = [];
    try { $test(); echo "PASS: {$name}\n"; }
    catch (Throwable $error) { $failures++; echo "FAIL: {$name}: {$error->getMessage()}\n"; }
}
exit($failures ? 1 : 0);
