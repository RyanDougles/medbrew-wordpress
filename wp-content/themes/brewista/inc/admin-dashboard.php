<?php
/**
 * Brewista WordPress Admin Menu – Easy Owner Dashboard inside WP Admin.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', function () {
    add_menu_page(
        'Quản lý MedBrew Shop',
        'MedBrew Shop',
        'manage_options',
        'brewista-shop',
        'brewista_render_wp_admin_page',
        'dashicons-coffee',
        25
    );
});

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'toplevel_page_brewista-shop') {
        return;
    }
    $css_v = brewista_asset_version('style.css');
    $js_v  = brewista_asset_version('assets/main.js');
    wp_enqueue_style('brewista', get_stylesheet_uri(), [], $css_v);
    wp_enqueue_script('brewista', get_template_directory_uri() . '/assets/main.js', [], $js_v, true);
    wp_localize_script('brewista', 'brewistaData', brewista_script_data());
});

/**
 * Render the WP Admin page wrapping the shared Owner Studio.
 */
function brewista_render_wp_admin_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    echo '<div class="wrap brewista-admin-wrap">';
    echo '<h1 class="brewista-admin-title">Quản lý Cửa hàng, Thực đơn &amp; Blog – MedBrew</h1>';
    brewista_render_owner_studio();
    echo '</div>';
}
