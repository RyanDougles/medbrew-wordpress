<?php
/**
 * Standalone SEO boundary tests; run with PHP CLI, without WordPress or a DB.
 * Optional first argument tests another SEO plugin constant, e.g. RANK_MATH_VERSION.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
define('ABSPATH', __DIR__ . '/');

function seo_fixture_reset() {
    $GLOBALS['seo_fixture'] = [
        'front' => true, 'page' => '', 'singular' => '', 'shop' => false, 'home' => false,
        'admin' => false, 'search' => false, '404' => false, 'feed' => false,
        'preview' => false, 'embed' => false, 'post' => null,
        'title' => 'MedBrew & "Coffee"', 'tagline' => '', 'image' => '', 'icon' => '',
        'jetpack_og' => false, 'jetpack_description' => false, 'jetpack_canonical' => false,
        'archive' => false, 'paged' => 1, 'page_url' => '',
    ];
}
function is_admin() { return $GLOBALS['seo_fixture']['admin']; }
function is_search() { return $GLOBALS['seo_fixture']['search']; }
function is_404() { return $GLOBALS['seo_fixture']['404']; }
function is_feed() { return $GLOBALS['seo_fixture']['feed']; }
function is_preview() { return $GLOBALS['seo_fixture']['preview']; }
function is_embed() { return $GLOBALS['seo_fixture']['embed']; }
function is_front_page() { return $GLOBALS['seo_fixture']['front']; }
function is_home() { return $GLOBALS['seo_fixture']['home']; }
function is_shop() { return $GLOBALS['seo_fixture']['shop']; }
function is_archive() { return $GLOBALS['seo_fixture']['archive'] || is_shop(); }
function get_pagenum_link($page, $escape = true) {
    if ($GLOBALS['seo_fixture']['page_url']) { return $GLOBALS['seo_fixture']['page_url']; }
    $base = is_shop() ? '/shop/' : (is_archive() ? '/category/coffee/' : (is_home() && !is_front_page() ? '/blog/' : '/'));
    return home_url($base . ($page > 1 ? 'page/' . $page . '/' : ''));
}
function get_query_var($key) { return $key === 'paged' ? $GLOBALS['seo_fixture']['paged'] : 0; }
function get_taxonomies($args, $output) { return [(object) ['query_var' => 'product_cat']]; }
function add_query_arg($args, $url) { return $url . ($args ? '?' . http_build_query($args, '', '&') : ''); }
function get_the_archive_description() { return 'Những câu chuyện cà phê.'; }
function is_page($pages) { return in_array($GLOBALS['seo_fixture']['page'], (array) $pages, true); }
function is_singular($types = null) {
    $type = $GLOBALS['seo_fixture']['singular'];
    return $type !== '' && ($types === null || in_array($type, (array) $types, true));
}
function get_queried_object_id() { return $GLOBALS['seo_fixture']['post']->ID ?? 0; }
function wc_get_page_id($page) { return $page === 'shop' ? 11 : 0; }
function get_post($id) {
    $post = $GLOBALS['seo_fixture']['post'];
    return $post && $post->ID === (int) $id ? $post : null;
}
function is_post_publicly_viewable($post) {
    return $post->post_status === 'publish' && in_array($post->post_type, ['page', 'post', 'product'], true);
}
function get_the_excerpt($post) { return $post->post_excerpt; }
function get_the_title($post) { return 'Câu chuyện cà phê'; }
function get_bloginfo($field) {
    return $field === 'description' ? $GLOBALS['seo_fixture']['tagline'] : 'MedBrew & Coffee';
}
function wp_get_document_title() { return $GLOBALS['seo_fixture']['title']; }
function home_url($path) { return 'https://example.test' . $path; }
function get_permalink($post) {
    return home_url(($post->post_type === 'product' ? '/product/' : '/') . $post->post_name . '/');
}
function wp_get_canonical_url($post) { return get_permalink($post); }
function get_post_type_archive_link($type) { return home_url('/' . $type . '/'); }
function get_the_post_thumbnail_url($post, $size) { return $GLOBALS['seo_fixture']['image']; }
function get_site_icon_url($size) { return $GLOBALS['seo_fixture']['icon']; }
function wp_strip_all_tags($text, $remove_breaks = false) { return strip_tags($text); }
function strip_shortcodes($text) { return preg_replace('/\[[^\]]*\]/', '', $text); }
function wp_trim_words($text, $limit, $more) {
    $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
    return implode(' ', array_slice($words, 0, $limit)) . (count($words) > $limit ? $more : '');
}
function esc_attr($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8', false); }
function esc_url($url) { return esc_attr($url); }
function has_action($hook, $callback) {
    if ($hook !== 'wp_head') { return false; }
    if ($callback === 'jetpack_og_tags' && $GLOBALS['seo_fixture']['jetpack_og']) { return 10; }
    if ($callback === 'jetpack_canonical_urls_output_tag' && $GLOBALS['seo_fixture']['jetpack_canonical']) { return 10; }
    return false;
}
function apply_filters($filter, $value) {
    return $filter === 'jetpack_seo_meta_tags_enabled' ? $GLOBALS['seo_fixture']['jetpack_description'] : $value;
}
function add_action($hook, $callback, $priority = 10) {}
function seo_check($condition, $message) { if (!$condition) { throw new RuntimeException($message); } }
function seo_render() {
    seo_check(function_exists('brewista_seo_meta'), 'SEO renderer is missing.');
    ob_start();
    brewista_seo_meta();
    return ob_get_clean();
}
function seo_post($type = 'post', $excerpt = '') {
    return (object) [
        'ID' => 11, 'post_type' => $type, 'post_status' => 'publish',
        'post_password' => '', 'post_name' => 'coffee', 'post_excerpt' => $excerpt,
    ];
}

if (file_exists(__DIR__ . '/../inc/seo.php')) {
    require __DIR__ . '/../inc/seo.php';
}

$tests = [
    'posts homepage metadata escapes titles and fills the core canonical gap' => function () {
        $html = seo_render();
        seo_check(substr_count($html, 'name="description"') === 1, 'Expected one description.');
        seo_check(strpos($html, 'content="MedBrew &amp; &quot;Coffee&quot;"') !== false, 'Title attribute is not escaped.');
        seo_check(strpos($html, 'property="og:type" content="website"') !== false, 'Homepage type missing.');
        seo_check(strpos($html, 'property="og:url" content="https://example.test/"') !== false, 'Homepage URL incorrect.');
        seo_check(substr_count($html, 'rel="canonical"') === 1 && strpos($html, 'robots') === false, 'Homepage canonical gap or robots override.');
        seo_check(strpos($html, 'og:image') === false, 'Missing images should not produce an empty OG image.');
    },
    'post excerpt is cleaned, shortened, and cannot escape its attribute' => function () {
        $GLOBALS['seo_fixture']['front'] = false;
        $GLOBALS['seo_fixture']['singular'] = 'post';
        $GLOBALS['seo_fixture']['post'] = seo_post('post', '<b>Fresh</b> & "bright" [gallery] ' . str_repeat('coffee ', 50));
        $GLOBALS['seo_fixture']['image'] = 'https://example.test/featured.jpg';
        $html = seo_render();
        seo_check(strpos($html, 'Fresh &amp; &quot;bright&quot;') !== false, 'Excerpt escaping failed.');
        seo_check(strpos($html, '<b>') === false && strpos($html, '[gallery]') === false, 'Markup/shortcodes leaked.');
        seo_check(substr_count($html, 'coffee ') < 100, 'Excerpt was not shortened.');
        seo_check(strpos($html, 'property="og:type" content="article"') !== false, 'Post type incorrect.');
        seo_check(strpos($html, 'https://example.test/featured.jpg') !== false, 'Featured image missing.');
    },
    'public product uses product type and falls back to the site icon' => function () {
        $GLOBALS['seo_fixture']['front'] = false;
        $GLOBALS['seo_fixture']['singular'] = 'product';
        $GLOBALS['seo_fixture']['post'] = seo_post('product', 'Cà phê rang mộc.');
        $GLOBALS['seo_fixture']['icon'] = 'https://example.test/icon.png';
        $html = seo_render();
        seo_check(strpos($html, 'property="og:type" content="product"') !== false, 'Product type incorrect.');
        seo_check(strpos($html, 'https://example.test/product/coffee/') !== false, 'Product URL incorrect.');
        seo_check(strpos($html, 'https://example.test/icon.png') !== false, 'Site icon fallback missing.');
    },
    'excerpt containing only markup or shortcodes uses a useful fallback' => function () {
        $GLOBALS['seo_fixture']['front'] = false;
        $GLOBALS['seo_fixture']['singular'] = 'post';
        $GLOBALS['seo_fixture']['post'] = seo_post('post', '[gallery]<b> </b>');
        $html = seo_render();
        seo_check(strpos($html, 'name="description" content="Câu chuyện cà phê') !== false, 'Empty cleaned excerpt prevented the fallback.');
    },
    'core pages and shop archive receive nonempty descriptions' => function () {
        $GLOBALS['seo_fixture']['front'] = false;
        foreach (['shop', 'menu', 'about-us', 'blog', 'dia-chi'] as $page) {
            $GLOBALS['seo_fixture']['page'] = $page;
            $GLOBALS['seo_fixture']['singular'] = 'page';
            $GLOBALS['seo_fixture']['post'] = seo_post('page');
            seo_check(strpos(seo_render(), 'name="description" content="') !== false, 'Core page omitted: ' . $page);
        }
        $GLOBALS['seo_fixture']['page'] = '';
        $GLOBALS['seo_fixture']['singular'] = '';
        $GLOBALS['seo_fixture']['shop'] = true;
        seo_check(strpos(seo_render(), 'og:description') !== false, 'Shop archive omitted.');
    },
    'contact uses useful metadata and singular canonical stays with core' => function () {
        $GLOBALS['seo_fixture']['front'] = false;
        $GLOBALS['seo_fixture']['page'] = 'dia-chi';
        $GLOBALS['seo_fixture']['singular'] = 'page';
        $GLOBALS['seo_fixture']['post'] = seo_post('page');
        $html = seo_render();
        seo_check(strpos($html, 'name="description" content="Liên hệ') !== false, 'Contact description missing.');
        seo_check(strpos($html, 'og:url') !== false, 'Contact Open Graph missing.');
        seo_check(strpos($html, 'rel="canonical"') === false, 'Singular canonical duplicated.');
    },
    'home and archive pagination use the current clean permalink for OG and canonical' => function () {
        $GLOBALS['seo_fixture']['front'] = false;
        foreach (['home' => '/blog/page/3/', 'shop' => '/shop/page/3/', 'archive' => '/category/coffee/page/3/'] as $kind => $path) {
            $GLOBALS['seo_fixture'][$kind] = true;
            $GLOBALS['seo_fixture']['paged'] = 3;
            $html = seo_render();
            seo_check(strpos($html, 'rel="canonical" href="https://example.test' . $path . '"') !== false, 'Archive canonical incorrect: ' . $kind);
            seo_check(strpos($html, 'property="og:url" content="https://example.test' . $path . '"') !== false, 'Paged OG incorrect: ' . $kind);
            $GLOBALS['seo_fixture'][$kind] = false;
        }
    },
    'archive term IDs cannot select an unrelated post excerpt' => function () {
        $GLOBALS['seo_fixture']['front'] = false;
        $GLOBALS['seo_fixture']['archive'] = true;
        // A term ID can collide with a post ID; the queried object is not a post.
        $GLOBALS['seo_fixture']['post'] = seo_post('post', 'UNRELATED-POST-EXCERPT');
        $html = seo_render();
        seo_check(strpos($html, 'UNRELATED-POST-EXCERPT') === false, 'Archive borrowed a post with the same ID.');
        seo_check(strpos($html, 'Những câu chuyện cà phê.') !== false, 'Archive description missing.');
    },
    'plain permalink archives retain routing and pagination without tracking or catalog filters' => function () {
        $GLOBALS['seo_fixture']['front'] = false;
        $GLOBALS['seo_fixture']['shop'] = true;
        $GLOBALS['seo_fixture']['page_url'] = 'https://example.test/?post_type=product&paged=3&utm_source=test&cat=gift';
        $html = seo_render();
        seo_check(strpos($html, 'rel="canonical" href="https://example.test/?post_type=product&amp;paged=3"') !== false, 'Plain archive routing/pagination lost.');
        seo_check(strpos($html, 'utm_source') === false && strpos($html, 'cat=gift') === false, 'Tracking/filter query leaked into canonical.');
        $GLOBALS['seo_fixture']['shop'] = false;
        $GLOBALS['seo_fixture']['archive'] = true;
        $GLOBALS['seo_fixture']['page_url'] = 'https://example.test/?product_cat=coffee&paged=2';
        seo_check(strpos(seo_render(), '?product_cat=coffee&amp;paged=2') !== false, 'Taxonomy routing lost.');
    },
    'static front page canonical stays with WordPress core' => function () {
        $GLOBALS['seo_fixture']['singular'] = 'page';
        $GLOBALS['seo_fixture']['post'] = seo_post('page');
        seo_check(strpos(seo_render(), 'rel="canonical"') === false, 'Static front page canonical duplicated.');
    },
    'private drafts and password-protected posts never disclose excerpts' => function () {
        $GLOBALS['seo_fixture']['front'] = false;
        $GLOBALS['seo_fixture']['singular'] = 'post';
        foreach (['private', 'draft'] as $status) {
            $GLOBALS['seo_fixture']['post'] = seo_post('post', 'Secret copy');
            $GLOBALS['seo_fixture']['post']->post_status = $status;
            seo_check(seo_render() === '', 'Nonpublic post leaked metadata: ' . $status);
        }
        $GLOBALS['seo_fixture']['post'] = seo_post('post', 'Secret copy');
        $GLOBALS['seo_fixture']['post']->post_password = 'protected';
        seo_check(seo_render() === '', 'Protected post leaked metadata.');
    },
    'utility pages and excluded request contexts produce no theme metadata' => function () {
        foreach (['admin', 'search', '404', 'feed', 'preview', 'embed'] as $context) {
            $GLOBALS['seo_fixture'][$context] = true;
            seo_check(seo_render() === '', 'Excluded context emitted metadata: ' . $context);
            $GLOBALS['seo_fixture'][$context] = false;
        }
        $GLOBALS['seo_fixture']['front'] = false;
        $GLOBALS['seo_fixture']['singular'] = 'page';
        foreach (['tai-khoan', 'gio-hang', 'thanh-toan', 'my-account', 'cart', 'checkout'] as $page) {
            $GLOBALS['seo_fixture']['page'] = $page;
            seo_check(seo_render() === '', 'Utility page emitted metadata: ' . $page);
        }
    },
    'Jetpack owns Open Graph while the theme can still supply a description' => function () {
        $GLOBALS['seo_fixture']['jetpack_og'] = true;
        $html = seo_render();
        seo_check(substr_count($html, 'name="description"') === 1, 'Fallback description missing.');
        seo_check(strpos($html, 'property="og:') === false, 'Duplicate Jetpack Open Graph tags.');
    },
    'Jetpack canonical owner suppresses duplicate home and archive tags while keeping OG URLs' => function () {
        foreach (['front' => '/page/3/', 'home' => '/blog/page/3/', 'shop' => '/shop/page/3/', 'archive' => '/category/coffee/page/3/'] as $kind => $path) {
            seo_fixture_reset();
            $GLOBALS['seo_fixture']['front'] = false;
            $GLOBALS['seo_fixture'][$kind] = true;
            $GLOBALS['seo_fixture']['paged'] = 3;
            $GLOBALS['seo_fixture']['jetpack_canonical'] = true;
            $html = seo_render();
            seo_check(strpos($html, 'rel="canonical"') === false, 'Theme duplicated Jetpack canonical: ' . $kind);
            seo_check(strpos($html, 'property="og:url" content="https://example.test' . $path . '"') !== false, 'Jetpack canonical owner suppressed theme OG URL: ' . $kind);
        }
    },
    'Jetpack SEO description is not duplicated by the theme' => function () {
        if (!class_exists('Jetpack_SEO')) { class Jetpack_SEO {} }
        $GLOBALS['seo_fixture']['jetpack_description'] = true;
        $html = seo_render();
        seo_check(strpos($html, 'name="description"') === false, 'Duplicate Jetpack description.');
        seo_check(strpos($html, 'og:description') !== false, 'Theme OG fallback missing.');
    },
    'recognized SEO plugins take full ownership' => function () use ($argv) {
        $constant = $argv[1] ?? 'WPSEO_VERSION';
        seo_check(in_array($constant, ['WPSEO_VERSION', 'RANK_MATH_VERSION', 'AIOSEO_VERSION', 'SEOPRESS_VERSION'], true), 'Unknown test plugin.');
        define($constant, 'test');
        seo_check(seo_render() === '', 'Theme duplicated SEO plugin metadata.');
    },
];

$failures = 0;
foreach ($tests as $name => $test) {
    seo_fixture_reset();
    try { $test(); echo "PASS: {$name}\n"; }
    catch (Throwable $error) { $failures++; echo "FAIL: {$name}: {$error->getMessage()}\n"; }
}
exit($failures ? 1 : 0);
