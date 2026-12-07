<?php
/** Native WordPress persistence boundaries use an in-memory fixture; no real DB. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
define('ABSPATH', __DIR__ . '/');
define('OBJECT', 'OBJECT');
class WP_Error {
    private $message;
    public function __construct($code, $message) { $this->message = $message; }
    public function get_error_message() { return $this->message; }
}
function is_wp_error($value) { return $value instanceof WP_Error; }
function add_action($hook, $callback, $priority = 10) { $GLOBALS['blog_hooks'][$hook] = $callback; }
function is_admin() { return $GLOBALS['blog_fixture']['admin']; }
function current_user_can($cap) { return $GLOBALS['blog_fixture'][$cap] ?? false; }
function wp_doing_ajax() { return $GLOBALS['blog_fixture']['ajax']; }
function get_current_user_id() { return 7; }
function get_template_directory() { return dirname(__DIR__); }
function get_option($key, $default = false) { return $GLOBALS['blog_options'][$key] ?? $default; }
function add_option($key, $value, $deprecated = '', $autoload = true) {
    if (array_key_exists($key, $GLOBALS['blog_options'])) { return false; }
    $GLOBALS['blog_options'][$key] = $value; return true;
}
function update_option($key, $value, $autoload = null) { $GLOBALS['blog_options'][$key] = $value; return true; }
function delete_option($key) { unset($GLOBALS['blog_options'][$key]); return true; }
function maybe_serialize($value) { return serialize($value); }
function wp_cache_delete($key, $group) {}
class BlogFixtureDatabase {
    public $options = 'wp_options';
    public function delete($table, $where, $formats) {
        if (!empty($GLOBALS['blog_lock_race'])) {
            $GLOBALS['blog_options'][$where['option_name']] = ['time' => time(), 'token' => 'other-request'];
        }
        if (serialize(get_option($where['option_name'])) !== $where['option_value']) { return 0; }
        delete_option($where['option_name']); return 1;
    }
}
function get_post_stati() { return ['publish', 'draft', 'private', 'pending', 'future', 'trash']; }
function get_posts($args) {
    $posts = array_filter($GLOBALS['blog_posts'], static function ($post) use ($args) {
        return $post->post_type === ($args['post_type'] ?? 'post')
            && (!isset($args['meta_value']) || ($post->meta_input[$args['meta_key']] ?? null) === $args['meta_value']);
    });
    return array_values($posts);
}
function get_page_by_path($slug, $output = OBJECT, $types = ['page']) {
    foreach ($GLOBALS['blog_posts'] as $post) {
        if (in_array($post->post_type, (array) $types, true) && $post->post_name === $slug) { return $post; }
    }
    return null;
}
function brewista_page_url($slug) { return 'https://coffee.test/index.php/' . $slug . '/'; }
function add_query_arg($key, $value, $url) { return $url . '?' . $key . '=' . rawurlencode($value); }
function esc_url($url) { return htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); }
function sanitize_title($value) { return strtolower(preg_replace('/[^a-z0-9-]/i', '-', $value)); }
function sanitize_text_field($value) { return strip_tags($value); }
function wp_kses_post($html) { return $html; }
function wp_slash($value) { return $value; }
function term_exists($name, $taxonomy) { return isset($GLOBALS['blog_terms'][$name]) ? ['term_id' => $GLOBALS['blog_terms'][$name]] : null; }
function wp_insert_term($name, $taxonomy) {
    $id = count($GLOBALS['blog_terms']) + 1;
    $GLOBALS['blog_terms'][$name] = $id; return ['term_id' => $id];
}
function wp_insert_post($data, $return_error = false) {
    if ($GLOBALS['blog_fail_slug'] === $data['post_name']) { return new WP_Error('storage', 'Simulated write failure'); }
    $id = count($GLOBALS['blog_posts']) + 100;
    $GLOBALS['blog_posts'][$id] = (object) (['ID' => $id] + $data);
    return $id;
}
function blog_reset() {
    $GLOBALS['pagenow'] = 'index.php';
    $GLOBALS['blog_fixture'] = ['admin' => true, 'manage_options' => true, 'publish_posts' => true, 'ajax' => false];
    $GLOBALS['blog_posts'] = []; $GLOBALS['blog_terms'] = []; $GLOBALS['blog_options'] = [];
    $GLOBALS['blog_fail_slug'] = null;
    $GLOBALS['blog_lock_race'] = false;
    $GLOBALS['wpdb'] = new BlogFixtureDatabase();
}
function blog_check($condition, $message) { if (!$condition) { throw new RuntimeException($message); } }

$module = __DIR__ . '/../inc/blog-content.php';
if (!file_exists($module)) { fwrite(STDERR, "FAIL: blog content importer is missing\n"); exit(1); }
require $module;
$tests = [
    'public, unauthorized, AJAX and admin-post requests cannot import posts' => function () {
        foreach (['public', 'no-admin-cap', 'no-publish-cap', 'ajax', 'admin-post'] as $mode) {
            blog_reset();
            if ($mode === 'public') { $GLOBALS['blog_fixture']['admin'] = false; }
            if ($mode === 'no-admin-cap') { $GLOBALS['blog_fixture']['manage_options'] = false; }
            if ($mode === 'no-publish-cap') { $GLOBALS['blog_fixture']['publish_posts'] = false; }
            if ($mode === 'ajax') { $GLOBALS['blog_fixture']['ajax'] = true; }
            if ($mode === 'admin-post') { $GLOBALS['pagenow'] = 'admin-post.php'; }
            brewista_install_blog_content();
            blog_check($GLOBALS['blog_posts'] === [] && $GLOBALS['blog_options'] === [], 'Unintended writes: ' . $mode);
        }
    },
    'owner visit creates five native published posts with categories and resolved local links' => function () {
        brewista_install_blog_content();
        blog_check(count($GLOBALS['blog_posts']) === 5, 'Expected five new posts.');
        foreach ($GLOBALS['blog_posts'] as $post) {
            blog_check($post->post_status === 'publish' && $post->post_type === 'post' && $post->post_author === 7, 'Wrong post type/status/author.');
            blog_check($post->post_excerpt !== '' && count($post->post_category) === 1, 'Missing excerpt/category.');
            blog_check(strpos($post->post_content, '{{') === false, 'Unresolved content placeholder.');
            blog_check(strpos($post->post_content, 'https://coffee.test/index.php/shop/') !== false, 'Actual Shop permalink missing.');
            blog_check(strpos($post->post_content, 'https://coffee.test/index.php/menu/') !== false, 'Actual Menu permalink missing.');
            blog_check(strpos($post->post_content, '\\"') === false, 'Escaped quotes broke HTML links.');
        }
        blog_check(count($GLOBALS['blog_terms']) === 4, 'Expected four shared categories.');
    },
    'second visit preserves edits and never recreates deleted posts' => function () {
        brewista_install_blog_content();
        $ids = array_keys($GLOBALS['blog_posts']);
        $GLOBALS['blog_posts'][$ids[0]]->post_title = 'Owner edited this';
        $GLOBALS['blog_posts'][$ids[0]]->post_name = 'owner-slug';
        unset($GLOBALS['blog_posts'][$ids[1]]);
        brewista_install_blog_content();
        blog_check(count($GLOBALS['blog_posts']) === 4, 'Deleted post was recreated.');
        blog_check($GLOBALS['blog_posts'][$ids[0]]->post_title === 'Owner edited this', 'Owner content overwritten.');
    },
    'an existing draft with a matching slug is preserved' => function () {
        $GLOBALS['blog_posts'][42] = (object) ['ID' => 42, 'post_type' => 'post', 'post_status' => 'draft', 'post_name' => 'phan-biet-arabica-cau-dat-va-robusta-dak-lak', 'post_content' => 'Keep my draft', 'meta_input' => []];
        brewista_install_blog_content();
        blog_check(count($GLOBALS['blog_posts']) === 5, 'Duplicate slug imported.');
        blog_check($GLOBALS['blog_posts'][42]->post_status === 'draft' && $GLOBALS['blog_posts'][42]->post_content === 'Keep my draft', 'Existing draft changed.');
    },
    'partial import retries only failed entries and releases its lock' => function () {
        $GLOBALS['blog_fail_slug'] = 'ca-phe-culi-la-gi-dac-diem-huong-vi';
        brewista_install_blog_content();
        blog_check(count($GLOBALS['blog_posts']) === 4, 'Independent entries were not imported.');
        $GLOBALS['blog_fail_slug'] = null;
        brewista_install_blog_content();
        blog_check(count($GLOBALS['blog_posts']) === 5, 'Failed entry was not retried or duplicates were added.');
    },
    'seed metadata prevents duplicates if progress was not retained' => function () {
        brewista_install_blog_content();
        $GLOBALS['blog_options'] = [];
        $first = reset($GLOBALS['blog_posts']); $first->post_name = 'renamed-post';
        brewista_install_blog_content();
        blog_check(count($GLOBALS['blog_posts']) === 5, 'Metadata deduplication failed.');
    },
    'invalid content pack fails before any persistence' => function () {
        $file = dirname(__DIR__) . '/content/blog-posts.json';
        $original = file_get_contents($file);
        try {
            file_put_contents($file, '[{"title":"incomplete"}]');
            brewista_install_blog_content();
            blog_check($GLOBALS['blog_posts'] === [] && $GLOBALS['blog_terms'] === [], 'Invalid pack wrote data.');
        } finally { file_put_contents($file, $original); }
    },
    'invalid placeholders and duplicate slugs fail even with five articles' => function () {
        $file = dirname(__DIR__) . '/content/blog-posts.json';
        $original = file_get_contents($file);
        try {
            foreach (['placeholder', 'slug', 'key'] as $mode) {
                $posts = json_decode($original, true);
                if ($mode === 'placeholder') { $posts[0]['content_html'] .= '{{unexpected_url}}'; }
                if ($mode === 'slug') { $posts[1]['slug'] = $posts[0]['slug']; }
                if ($mode === 'key') { $posts[1]['key'] = $posts[0]['key']; }
                file_put_contents($file, json_encode($posts));
                brewista_install_blog_content();
                blog_check($GLOBALS['blog_posts'] === [] && $GLOBALS['blog_terms'] === [], 'Invalid ' . $mode . ' wrote data.');
            }
        } finally { file_put_contents($file, $original); }
    },
    'an active import lock prevents a second import' => function () {
        $GLOBALS['blog_options']['brewista_blog_pack_lock'] = ['time' => time(), 'token' => 'active'];
        brewista_install_blog_content();
        blog_check($GLOBALS['blog_posts'] === [], 'Active lock was ignored.');
    },
    'an expired lock is recovered without removing a concurrent new lock' => function () {
        $GLOBALS['blog_options']['brewista_blog_pack_lock'] = ['time' => time() - 600, 'token' => 'stale'];
        $GLOBALS['blog_lock_race'] = true;
        brewista_install_blog_content();
        blog_check($GLOBALS['blog_posts'] === [], 'Another request lock was removed.');
        blog_check(get_option('brewista_blog_pack_lock')['token'] === 'other-request', 'Concurrent lock was lost.');
        $GLOBALS['blog_lock_race'] = false;
        $GLOBALS['blog_options']['brewista_blog_pack_lock'] = ['time' => time() - 600, 'token' => 'stale'];
        brewista_install_blog_content();
        blog_check(count($GLOBALS['blog_posts']) === 5, 'Expired lock did not recover.');
    },
];
$failures = 0;
foreach ($tests as $name => $test) {
    blog_reset();
    try { $test(); echo "PASS: $name\n"; }
    catch (Throwable $error) { $failures++; echo "FAIL: $name: " . $error->getMessage() . "\n"; }
}
exit($failures ? 1 : 0);
