<?php
/**
 * Run from the WordPress root with WP-CLI; dry-run is the default.
 * wp --skip-themes eval-file wp-content/themes/brewista/tools/site-maintenance.php
 * wp --skip-themes eval-file wp-content/themes/brewista/tools/site-maintenance.php -- --apply
 *
 * --clean-permalinks: opt into removing an initial index.php or setting a blank structure.
 * --product=arabica:brewista:123: explicitly map a content key, source, and existing ID.
 * Repeat --product for additional IDs. The -- delimiter belongs before script arguments.
 */
if (PHP_SAPI !== 'cli' || !defined('WP_CLI') || !WP_CLI || !class_exists('WP_CLI')) {
    if (PHP_SAPI !== 'cli') {
        http_response_code(403);
    }
    exit(1);
}
if (!defined('ABSPATH') || !function_exists('get_option')) {
    WP_CLI::error('WordPress must be loaded. Do not use --skip-wordpress.');
}

// Host-level WP-CLI access is the authorization boundary; no web endpoint is registered.
(static function ($arguments) {
    $apply = false;
    $dry_run_requested = false;
    $clean_permalinks = false;
    $mappings = [];
    $seen_ids = [];
    $types = ['brewista' => 'brewista_product', 'woocommerce' => 'product'];
    $keys = ['arabica', 'robusta', 'blend', 'specialty'];

    foreach ($arguments as $argument) {
        if ($argument === '--apply') {
            $apply = true;
        } elseif ($argument === '--dry-run') {
            $dry_run_requested = true;
        } elseif ($argument === '--clean-permalinks') {
            $clean_permalinks = true;
        } elseif (preg_match('/^--product=([a-z]+):(brewista|woocommerce):([1-9][0-9]*)$/D', $argument, $matches)) {
            $key = $matches[1];
            $id = filter_var($matches[3], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!in_array($key, $keys, true) || $id === false || isset($seen_ids[$id])) {
                WP_CLI::error('Invalid or duplicate product mapping: ' . $argument);
            }
            $seen_ids[$id] = true;
            $mappings[] = ['key' => $key, 'type' => $types[$matches[2]], 'id' => $id];
        } else {
            WP_CLI::error('Unknown argument: ' . $argument . '. Put script options after --.');
        }
    }
    if ($apply && $dry_run_requested) {
        WP_CLI::error('Choose either --apply or --dry-run.');
    }

    $format = static function ($value) {
        return wp_json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    };
    // Core derives gmt_offset from timezone_string; use its stored value for maintenance.
    $option_access = static function ($name, $callback) {
        $priority = $name === 'gmt_offset' ? has_filter('pre_option_gmt_offset', 'wp_timezone_override_offset') : false;
        if ($priority !== false) {
            remove_filter('pre_option_gmt_offset', 'wp_timezone_override_offset', $priority);
        }
        try {
            return $callback();
        } finally {
            if ($priority !== false) {
                add_filter('pre_option_gmt_offset', 'wp_timezone_override_offset', $priority);
            }
        }
    };
    $read_option = static function ($name, $default = false) use ($option_access) {
        return $option_access($name, static function () use ($name, $default) {
            return get_option($name, $default);
        });
    };
    $plan = [];
    $option_change = static function ($name, $after) use (&$plan, $read_option) {
        $before = $read_option($name);
        if ((string) $before !== (string) $after) {
            $plan[] = ['kind' => 'option', 'name' => $name, 'before' => $before, 'after' => $after];
        }
    };
    $option_change('timezone_string', 'Asia/Ho_Chi_Minh');
    $option_change('gmt_offset', 7);
    if (trim((string) get_option('blogdescription', '')) === '') {
        $option_change('blogdescription', 'MedBrew – Cà phê rang mộc');
    }

    $about = get_page_by_path('about-us');
    if ($about && $about->post_type === 'page' && trim($about->post_title) === 'About Us') {
        $plan[] = [
            'kind' => 'post', 'id' => (int) $about->ID, 'type' => 'page',
            'fields' => ['post_title' => ['before' => $about->post_title, 'after' => 'Về chúng tôi']],
        ];
    }

    if ($clean_permalinks) {
        $structure = (string) get_option('permalink_structure', '');
        if ($structure === '') {
            $option_change('permalink_structure', '/%postname%/');
        } elseif (strpos($structure, '/index.php/') === 0) {
            $option_change('permalink_structure', substr($structure, strlen('/index.php')));
        } elseif ($structure === '/index.php') {
            WP_CLI::warning('Permalink /index.php has no post tokens; inspect it manually.');
        }
    }

    // Validate every mapping before performing any write, including settings writes.
    if ($mappings) {
        $content_path = dirname(__DIR__) . '/content/san-pham.json';
        if (!is_readable($content_path)) {
            WP_CLI::error('Cannot read content/san-pham.json. No maintenance changes were applied.');
        }
        $content = json_decode(file_get_contents($content_path), true);
        if (!is_array($content) || json_last_error() !== JSON_ERROR_NONE) {
            WP_CLI::error('Invalid content/san-pham.json. No maintenance changes were applied.');
        }
        foreach ($mappings as $mapping) {
            $post = get_post($mapping['id']);
            $copy = isset($content[$mapping['key']]) ? $content[$mapping['key']] : null;
            if (!$post || $post->post_type !== $mapping['type'] || in_array($post->post_status, ['trash', 'auto-draft', 'inherit'], true)) {
                WP_CLI::error('Product ' . $mapping['id'] . ' does not match its source or is not editable.');
            }
            if (!is_array($copy) || !isset($copy['description']) || !is_string($copy['description']) || trim($copy['description']) === '') {
                WP_CLI::error('Missing description for content key ' . $mapping['key'] . '.');
            }
            $fields = [];
            if ($post->post_content !== $copy['description']) {
                $fields['post_content'] = ['before' => $post->post_content, 'after' => $copy['description']];
            }
            // Catalog cards prefer WooCommerce's short description when present.
            if ($mapping['type'] === 'product' && $post->post_excerpt !== $copy['description']) {
                $fields['post_excerpt'] = ['before' => $post->post_excerpt, 'after' => $copy['description']];
            }
            if ($mapping['key'] === 'specialty' && $post->post_title === 'Culi999') {
                $fields['post_title'] = ['before' => $post->post_title, 'after' => 'Cà phê Culi rang mộc'];
            }
            if ($fields) {
                $plan[] = ['kind' => 'post', 'id' => $mapping['id'], 'type' => $mapping['type'], 'fields' => $fields];
            }
        }
    }

    global $wp_rewrite;
    foreach ($plan as $change) {
        if ($change['kind'] === 'option' && $change['name'] === 'permalink_structure'
            && (!is_object($wp_rewrite) || !method_exists($wp_rewrite, 'set_permalink_structure'))) {
            WP_CLI::error('WordPress rewrite service is unavailable. No maintenance changes were applied.');
        }
    }

    WP_CLI::log(($apply ? 'APPLY' : 'DRY-RUN') . ' | Site: ' . home_url('/'));
    foreach ($plan as $change) {
        if ($change['kind'] === 'option') {
            WP_CLI::log($change['name'] . ': ' . $format($change['before']) . ' -> ' . $format($change['after']));
        } else {
            foreach ($change['fields'] as $field => $values) {
                WP_CLI::log('Post #' . $change['id'] . ' ' . $field . ': ' . $format($values['before']) . ' -> ' . $format($values['after']));
            }
        }
    }
    if (!$plan) {
        WP_CLI::log('No requested changes are needed.');
    }
    if (!$clean_permalinks) {
        WP_CLI::log('Permalink structure: ' . $format(get_option('permalink_structure', '')) . ' (use --clean-permalinks to opt in).');
    }
    foreach (['woocommerce_coming_soon', 'woocommerce_store_pages_only', 'blog_public', 'active_plugins'] as $name) {
        WP_CLI::log('REPORT ONLY ' . $name . ': ' . $format(get_option($name, '(not set)')));
    }

    if (!$apply) {
        WP_CLI::success('Preview complete. The script performed no writes. Re-run with -- --apply and the same optional mappings to apply.');
        return;
    }

    foreach ($plan as $change) {
        if ($change['kind'] === 'option') {
            // Refuse to overwrite a value changed after the preview was built.
            if ($read_option($change['name']) !== $change['before']) {
                WP_CLI::error('Concurrent change to ' . $change['name'] . '. Re-run dry-run before retrying.');
            }
            if ($change['name'] === 'permalink_structure') {
                // The setter resets endpoints. A fresh request must register plugins again.
                $wp_rewrite->set_permalink_structure($change['after']);
                delete_option('rewrite_rules');
                if (get_option('rewrite_rules', false) !== false) {
                    WP_CLI::error('Could not invalidate rewrite_rules. Earlier changes may remain; inspect before retrying.');
                }
            } else {
                $option_access($change['name'], static function () use ($change) {
                    update_option($change['name'], $change['after']);
                });
            }
            if ((string) $read_option($change['name']) !== (string) $change['after']) {
                WP_CLI::error('Could not persist ' . $change['name'] . '. Earlier changes may remain; inspect and re-run dry-run.');
            }
        } else {
            $post = get_post($change['id']);
            if (!$post || $post->post_type !== $change['type']) {
                WP_CLI::error('Post #' . $change['id'] . ' changed. Earlier changes may remain; re-run dry-run.');
            }
            $data = ['ID' => $change['id']];
            foreach ($change['fields'] as $field => $values) {
                if ($post->$field !== $values['before']) {
                    WP_CLI::error('Concurrent change to post #' . $change['id'] . '. Earlier changes may remain; re-run dry-run.');
                }
                $data[$field] = $values['after'];
            }
            // --skip-themes avoids theme init writes; this registration is memory-only.
            if (!post_type_exists($change['type'])) {
                register_post_type($change['type'], ['public' => false, 'supports' => ['title', 'editor']]);
            }
            $saved_id = wp_update_post(wp_slash($data), true);
            if (is_wp_error($saved_id) || !$saved_id) {
                WP_CLI::error('Could not update post #' . $change['id'] . '. Earlier changes may remain; re-run dry-run.');
            }
            $saved_post = get_post($change['id']);
            foreach ($change['fields'] as $field => $values) {
                if (!$saved_post || $saved_post->$field !== $values['after']) {
                    WP_CLI::error('Post #' . $change['id'] . ' did not retain ' . $field . '. Earlier changes may remain; inspect filters before retrying.');
                }
            }
        }
    }
    WP_CLI::success('Applied ' . count($plan) . ' requested changes. Run dry-run again and verify the website.');
})(isset($args) && is_array($args) ? $args : []);
