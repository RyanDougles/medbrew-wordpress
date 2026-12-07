<?php
/** One-time native posts for the coffee topics requested by the website owner. */
if (!defined('ABSPATH')) { exit; }

/** Read and validate the entire bundled pack before writing any content. */
function brewista_blog_content_pack() {
    $file = get_template_directory() . '/content/blog-posts.json';
    $raw = is_readable($file) ? file_get_contents($file) : false;
    $posts = $raw !== false ? json_decode($raw, true) : null;
    if (!is_array($posts) || count($posts) !== 5) {
        return new WP_Error('brewista_blog_pack', 'Không thể đọc bộ 5 bài blog.');
    }
    $keys = []; $slugs = [];
    foreach ($posts as $post) {
        foreach (['key', 'slug', 'title', 'excerpt', 'category', 'content_html'] as $field) {
            if (!isset($post[$field]) || !is_string($post[$field]) || trim($post[$field]) === '') {
                return new WP_Error('brewista_blog_pack', 'Bài blog thiếu thông tin.');
            }
        }
        if (!preg_match('/^[a-z0-9-]+$/D', $post['key']) || !preg_match('/^[a-z0-9-]+$/D', $post['slug'])
            || isset($keys[$post['key']]) || isset($slugs[$post['slug']])) {
            return new WP_Error('brewista_blog_pack', 'Khóa hoặc đường dẫn bài blog không hợp lệ.');
        }
        preg_match_all('/\{\{[^}]+\}\}/', $post['content_html'], $matches);
        if (array_diff($matches[0], ['{{shop_url}}', '{{menu_url}}', '{{culi_url}}'])) {
            return new WP_Error('brewista_blog_pack', 'Bài blog chứa liên kết chưa xác định.');
        }
        $keys[$post['key']] = true; $slugs[$post['slug']] = true;
    }
    return $posts;
}

/** No guest/AJAX writes. Existing posts, including drafts/trash, are never updated. */
function brewista_install_blog_content() {
    if (!is_admin() || wp_doing_ajax() || ($GLOBALS['pagenow'] ?? '') === 'admin-post.php'
        || !current_user_can('manage_options') || !current_user_can('publish_posts')) {
        return;
    }
    $progress_option = 'brewista_blog_pack_20261206';
    $progress = get_option($progress_option, []);
    $progress = is_array($progress) ? $progress : [];
    $posts = brewista_blog_content_pack();
    if (is_wp_error($posts)) { return; }
    $pending = array_filter($posts, static function ($post) use ($progress) { return !isset($progress[$post['key']]); });
    if (!$pending) { return; }

    $lock_option = 'brewista_blog_pack_lock';
    $old_lock = get_option($lock_option);
    if (is_array($old_lock) && isset($old_lock['time']) && time() - (int) $old_lock['time'] > 300) {
        // Compare the stored value so recovery cannot remove another request's new lock.
        global $wpdb;
        $removed = $wpdb->delete($wpdb->options, [
            'option_name' => $lock_option, 'option_value' => maybe_serialize($old_lock),
        ], ['%s', '%s']);
        if ($removed) {
            wp_cache_delete($lock_option, 'options');
            wp_cache_delete('notoptions', 'options');
        }
    }
    $lock = ['time' => time(), 'token' => uniqid('blog-', true)];
    if (!add_option($lock_option, $lock, '', false)) { return; }
    try {
        $progress = get_option($progress_option, []);
        $progress = is_array($progress) ? $progress : [];
        $pending = array_filter($posts, static function ($post) use ($progress) { return !isset($progress[$post['key']]); });
        $shop = brewista_page_url('shop');
        $links = [
            '{{shop_url}}' => esc_url($shop),
            '{{menu_url}}' => esc_url(brewista_page_url('menu')),
            '{{culi_url}}' => esc_url(add_query_arg('cat', 'specialty', $shop)),
        ];
        foreach ($pending as $post) {
            // A marker survives an edited slug; the progress ledger survives deletion.
            $existing = get_posts([
                'post_type' => 'post', 'post_status' => get_post_stati(), 'posts_per_page' => 1,
                'meta_key' => '_brewista_blog_key', 'meta_value' => $post['key'],
            ]);
            $same_slug = get_page_by_path($post['slug'], OBJECT, ['post']);
            if ($existing || $same_slug) {
                $progress[$post['key']] = $same_slug ? (int) $same_slug->ID : (int) $existing[0]->ID;
                update_option($progress_option, $progress, false);
                continue;
            }
            $term = term_exists($post['category'], 'category');
            if (!$term) { $term = wp_insert_term($post['category'], 'category'); }
            if (is_wp_error($term)) { continue; }
            $term_id = is_array($term) ? (int) $term['term_id'] : (int) $term;
            if (!$term_id) { continue; }

            $id = wp_insert_post(wp_slash([
                'post_type' => 'post', 'post_status' => 'publish',
                'post_author' => get_current_user_id(), 'post_name' => $post['slug'],
                'post_title' => sanitize_text_field($post['title']),
                'post_excerpt' => sanitize_text_field($post['excerpt']),
                'post_content' => wp_kses_post(strtr($post['content_html'], $links)),
                'post_category' => [$term_id],
                'meta_input' => ['_brewista_blog_key' => $post['key']],
                'comment_status' => 'closed', 'ping_status' => 'closed',
            ]), true);
            if (is_wp_error($id) || !$id) { continue; }
            $progress[$post['key']] = (int) $id;
            update_option($progress_option, $progress, false);
        }
    } finally {
        if (get_option($lock_option) === $lock) { delete_option($lock_option); }
    }
}
add_action('admin_init', 'brewista_install_blog_content', 30);
