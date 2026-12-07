<?php
/** Basic public-page metadata when a dedicated SEO plugin does not own it. */
if (!defined('ABSPATH')) {
    exit;
}

/** Clean archive URLs without breaking WordPress' plain permalink routing. */
function brewista_archive_canonical_url() {
    $url = get_pagenum_link(max(1, (int) get_query_var('paged')), false);
    $query = [];
    parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);
    $routing = ['post_type', 'paged', 'page_id', 'pagename', 'cat', 'category_name', 'tag', 'taxonomy', 'term', 'author', 'author_name', 'm', 'year', 'monthnum', 'day', 'w'];
    foreach (get_taxonomies(['public' => true], 'objects') as $taxonomy) {
        if (is_string($taxonomy->query_var) && $taxonomy->query_var !== '') { $routing[] = $taxonomy->query_var; }
    }
    $query = array_intersect_key($query, array_flip($routing));
    // The custom catalog also uses ?cat=gift; only numeric cat values are WP's
    // category-ID route. Catalog filters must not create canonical duplicates.
    if (isset($query['cat']) && (!is_string($query['cat']) || !preg_match('/^[0-9,+-]+$/', $query['cat']))) { unset($query['cat']); }
    return add_query_arg($query, preg_replace('/[?#].*$/', '', $url));
}

/** Keep WordPress title, singular canonical, robots and site visibility intact. */
function brewista_seo_meta() {
    if (is_admin() || is_search() || is_404() || is_feed() || is_preview() || is_embed()) {
        return;
    }

    if ((function_exists('medbrew_is_private_page') && medbrew_is_private_page()) || is_page(['tai-khoan', 'gio-hang', 'thanh-toan', 'my-account', 'cart', 'checkout'])) {
        return;
    }

    foreach (['WPSEO_VERSION', 'RANK_MATH_VERSION', 'AIOSEO_VERSION', 'SEOPRESS_VERSION'] as $plugin_constant) {
        if (defined($plugin_constant)) {
            return;
        }
    }

    $is_shop = function_exists('is_shop') && is_shop();
    if (
        !is_front_page() && !is_home() && !$is_shop && !is_archive()
        && !is_page(['shop', 'menu', 'about-us', 'blog', 'dia-chi'])
        && !is_singular(['post', 'product'])
    ) {
        return;
    }

    // Archive queried IDs identify terms/authors, not posts with coincident IDs.
    $post_id = (is_singular() || is_home()) ? get_queried_object_id() : 0;
    if ($is_shop && function_exists('wc_get_page_id')) {
        $post_id = wc_get_page_id('shop');
    }
    $post = $post_id > 0 ? get_post($post_id) : null;
    if (is_singular() && !$post) {
        return;
    }
    if ($post && (!is_post_publicly_viewable($post) || !empty($post->post_password))) {
        return;
    }

    $site_name = get_bloginfo('name');
    $description = $post ? wp_strip_all_tags(strip_shortcodes(get_the_excerpt($post)), true) : (is_archive() ? get_the_archive_description() : '');
    if (trim($description) === '') {
        if (is_front_page()) {
            $description = wp_strip_all_tags(strip_shortcodes(get_bloginfo('description')), true);
            if (trim($description) === '') {
                $description = 'Khám phá hạt cà phê rang mộc, thực đơn tại quán và câu chuyện cà phê tại ' . $site_name . '.';
            }
        } elseif ($is_shop || is_page('shop')) {
            $description = 'Khám phá hạt cà phê rang mộc và dụng cụ pha cà phê tại nhà cùng ' . $site_name . '.';
        } elseif (is_page('menu')) {
            $description = 'Xem thực đơn cà phê, trà và bánh ngọt tại ' . $site_name . '.';
        } elseif (is_page('about-us')) {
            $description = 'Tìm hiểu câu chuyện và niềm đam mê cà phê của ' . $site_name . '.';
        } elseif (is_page('dia-chi')) {
            $description = 'Liên hệ ' . $site_name . ', xem địa chỉ quán và thông tin kết nối với chúng tôi.';
        } elseif (is_home() || is_page('blog')) {
            $description = 'Đọc các bài viết về hạt cà phê, cách pha và văn hóa cà phê cùng ' . $site_name . '.';
        } else {
            $description = get_the_title($post) . ' tại ' . $site_name . '.';
        }
    }
    $description = wp_trim_words(wp_strip_all_tags(strip_shortcodes($description), true), 30, '…');

    // Jetpack loads its optional SEO module before wp_head; respect its output.
    $jetpack_description = class_exists('Jetpack_SEO') && apply_filters('jetpack_seo_meta_tags_enabled', true);
    if (!$jetpack_description) {
        echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
    }
    // Core emits canonical links only on singular queries. Fill its archive/home
    // gap, preserving routing/pagination and discarding tracking/catalog filters.
    if (is_singular()) {
        $url = wp_get_canonical_url($post);
    } else {
        $url = brewista_archive_canonical_url();
        // Jetpack's optional canonical-urls module owns these tags when hooked.
        // Still calculate $url above for the theme's independent OG fallback.
        if ($url && has_action('wp_head', 'jetpack_canonical_urls_output_tag') === false) {
            echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n";
        }
    }
    if (has_action('wp_head', 'jetpack_og_tags') !== false) { return; }
    $type = is_singular('post') ? 'article' : (is_singular('product') ? 'product' : 'website');
    $tags = [
        'og:title'       => wp_get_document_title(),
        'og:description' => $description,
        'og:type'        => $type,
        'og:site_name'   => $site_name,
    ];
    foreach ($tags as $property => $value) {
        echo '<meta property="' . esc_attr($property) . '" content="' . esc_attr($value) . '">' . "\n";
    }
    echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";

    $image = $post ? get_the_post_thumbnail_url($post, 'large') : '';
    if (!$image) {
        $image = get_site_icon_url(512);
    }
    if ($image) {
        echo '<meta property="og:image" content="' . esc_url($image) . '">' . "\n";
    }
}
add_action('wp_head', 'brewista_seo_meta', 5);
