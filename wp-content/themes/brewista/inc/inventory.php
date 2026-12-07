<?php
/** Custom inventory only. WooCommerce retains its native stock lifecycle. */
if (!defined('ABSPATH')) { exit; }
require_once __DIR__ . '/product-validation.php';

function brewista_inventory_parse_integer($raw) {
    $value = brewista_parse_vnd_amount($raw);
    return is_wp_error($value) ? new WP_Error('invalid_stock', 'Số lượng và phiên bản kho phải là số nguyên không âm, chỉ gồm chữ số trong giới hạn hệ thống.') : $value;
}

class Brewista_Inventory_Failure extends RuntimeException {
    public $problem;
    public function __construct($problem) { parent::__construct($problem->get_error_message()); $this->problem = $problem; }
}
function brewista_inventory_fail($code = 'inventory_storage', $message = 'Không thể cập nhật kho an toàn. Vui lòng thử lại hoặc liên hệ quản trị.', $data = null) {
    throw new Brewista_Inventory_Failure(new WP_Error($code, $message, $data));
}
function brewista_inventory_checked($result) {
    global $wpdb;
    if ($result === false || $wpdb->last_error !== '') { brewista_inventory_fail(); }
    return $result;
}
function brewista_inventory_rows($sql) {
    global $wpdb;
    $wpdb->last_error = '';
    $rows = $wpdb->get_results($sql, ARRAY_A);
    if (!is_array($rows) || $wpdb->last_error !== '') { brewista_inventory_fail(); }
    return $rows;
}
/** No metadata/object cache may decide a write after this row lock. */
function brewista_inventory_lock($id, $type) {
    global $wpdb;
    $rows = brewista_inventory_rows($wpdb->prepare("SELECT ID, post_type, post_status, post_title, post_content FROM {$wpdb->posts} WHERE ID = %d FOR UPDATE", $id));
    if (count($rows) !== 1 || $rows[0]['post_type'] !== $type) { brewista_inventory_fail('invalid_product', 'Sản phẩm hoặc đơn hàng không hợp lệ.'); }
    return $rows[0];
}
function brewista_inventory_raw_meta($id, $keys) {
    global $wpdb;
    // A plain SELECT can reuse an older REPEATABLE READ snapshot after another
    // product lock waited. Locking reads always inspect the committed current row.
    $rows = brewista_inventory_rows($wpdb->prepare("SELECT meta_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d FOR UPDATE", $id));
    $out = [];
    foreach ($rows as $row) {
        if (!in_array($row['meta_key'], $keys, true)) { continue; }
        if (isset($out[$row['meta_key']])) { brewista_inventory_fail('inventory_corrupt', 'Dữ liệu kho bị trùng. Vui lòng liên hệ quản trị.'); }
        $out[$row['meta_key']] = $row;
    }
    return $out;
}
function brewista_inventory_meta_value($meta, $key, $default = null) { return isset($meta[$key]) ? $meta[$key]['meta_value'] : $default; }
function brewista_inventory_put($id, $key, $value) {
    global $wpdb;
    $meta = brewista_inventory_raw_meta($id, [$key]);
    $value = maybe_serialize($value);
    $wpdb->last_error = '';
    if (isset($meta[$key])) { brewista_inventory_checked($wpdb->update($wpdb->postmeta, ['meta_value' => (string) $value], ['meta_id' => (int) $meta[$key]['meta_id']])); }
    else { brewista_inventory_checked($wpdb->insert($wpdb->postmeta, ['post_id' => $id, 'meta_key' => $key, 'meta_value' => (string) $value])); }
}
/** Locking protocol: existing order first; then one product row at a time, ascending. */
function brewista_inventory_transaction($callback) {
    global $wpdb;
    static $active = false;
    if ($active) { return new WP_Error('inventory_transaction', 'Không thể lồng giao dịch kho. Vui lòng thử lại sau khi thao tác hiện tại hoàn tất.'); }
    $active = true;
    $touched = []; $started = false;
    try {
        // Inspect real table engines on every transaction; never assume host defaults.
        $engines = brewista_inventory_rows($wpdb->prepare('SHOW TABLE STATUS WHERE Name IN (%s, %s)', $wpdb->posts, $wpdb->postmeta));
        $safe = [];
        foreach ($engines as $row) { if (strcasecmp((string) ($row['Engine'] ?? ''), 'InnoDB') === 0) { $safe[$row['Name']] = true; } }
        if (empty($safe[$wpdb->posts]) || empty($safe[$wpdb->postmeta])) { brewista_inventory_fail('inventory_engine', 'Kho cần bảng posts và postmeta dùng InnoDB. Chưa thể lưu thay đổi; vui lòng liên hệ quản trị.'); }
        // MySQL/MariaDB reject this unscoped SET inside an existing transaction
        // without committing it. Outside one it configures only the NEXT
        // transaction, leaving session/global defaults unchanged. Any failure
        // stops before START, so an outer caller's transaction is never owned here.
        $wpdb->last_error = '';
        $guard = $wpdb->query('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        if ($guard === false || $wpdb->last_error !== '') {
            brewista_inventory_fail('inventory_transaction', 'Cơ sở dữ liệu đang có giao dịch khác hoặc không thể thiết lập giao dịch kho an toàn. Vui lòng thử lại.');
        }
        $wpdb->last_error = ''; brewista_inventory_checked($wpdb->query('START TRANSACTION')); $started = true;
        $result = $callback($touched);
        $wpdb->last_error = ''; brewista_inventory_checked($wpdb->query('COMMIT')); $started = false;
        return $result;
    } catch (Throwable $error) {
        if ($started) {
            $wpdb->last_error = '';
            $rollback = $wpdb->query('ROLLBACK');
            if ($rollback === false || $wpdb->last_error !== '') {
                return new WP_Error('inventory_rollback', 'Chưa thể xác nhận hoàn tác giao dịch kho. Vui lòng tải lại dữ liệu và liên hệ quản trị trước khi thử lại.');
            }
        }
        return $error instanceof Brewista_Inventory_Failure ? $error->problem : new WP_Error('inventory_storage', 'Không thể lưu thay đổi kho. Vui lòng thử lại.');
    } finally {
        $active = false;
        foreach (array_unique($touched) as $id) { clean_post_cache($id); wp_cache_delete($id, 'post_meta'); }
    }
}
function brewista_inventory_state_from_meta($id, $meta) {
    $quantity = brewista_inventory_meta_value($meta, '_brewista_stock_quantity');
    $revision = brewista_inventory_parse_integer(brewista_inventory_meta_value($meta, '_brewista_stock_revision', '0'));
    if (isset($meta['_brewista_stock_quantity'])) { $quantity = brewista_inventory_parse_integer($quantity); }
    $manual = brewista_inventory_meta_value($meta, '_brewista_stock', 'in');
    if (is_wp_error($quantity) || is_wp_error($revision) || !in_array($manual, ['in','out'], true)) { brewista_inventory_fail('inventory_corrupt', 'Dữ liệu kho không hợp lệ. Vui lòng liên hệ quản trị.'); }
    return ['id' => (int) $id, 'source' => 'brewista', 'stock_quantity' => $quantity, 'stock_revision' => $revision, 'stock_status' => $manual, 'stock_managed' => $quantity !== null, 'in_stock' => $manual === 'in' && ($quantity === null || $quantity > 0)];
}
function brewista_inventory_read_locked($id) {
    return brewista_inventory_state_from_meta($id, brewista_inventory_raw_meta($id, ['_brewista_stock_quantity','_brewista_stock_revision','_brewista_stock']));
}
/** Read-only catalog state: invalid metadata closes ordering, never repairs live data. */
function brewista_inventory_product_state($id) {
    $meta = [];
    try {
        foreach (['_brewista_stock_quantity','_brewista_stock_revision','_brewista_stock'] as $key) {
            $values = get_post_meta($id, $key, false);
            if (count($values) > 1) { brewista_inventory_fail('inventory_corrupt'); }
            if (count($values)) { $meta[$key] = ['meta_value' => $values[0]]; }
        }
        return brewista_inventory_state_from_meta($id, $meta);
    } catch (Throwable $error) {
        return ['id'=>(int)$id,'source'=>'brewista','stock_quantity'=>null,'stock_revision'=>0,'stock_status'=>'out','stock_managed'=>false,'in_stock'=>false];
    }
}
function brewista_inventory_change($state, $quantity, $manual = null) {
    if ($manual === null) { $manual = $state['stock_status']; }
    if ($quantity === $state['stock_quantity'] && $manual === $state['stock_status']) { return $state; }
    if ($state['stock_revision'] >= brewista_max_safe_vnd_amount()) { brewista_inventory_fail('stock_overflow', 'Phiên bản kho vượt giới hạn xử lý.'); }
    if ($quantity !== null) { brewista_inventory_put($state['id'], '_brewista_stock_quantity', $quantity); }
    brewista_inventory_put($state['id'], '_brewista_stock', $manual);
    brewista_inventory_put($state['id'], '_brewista_stock_revision', $state['stock_revision'] + 1);
    return brewista_inventory_read_locked($state['id']);
}
function brewista_inventory_owner_state($id, $input, $is_new) {
    $state = $is_new ? ['id'=>$id,'source'=>'brewista','stock_quantity'=>null,'stock_revision'=>0,'stock_status'=>'in','stock_managed'=>false,'in_stock'=>true] : brewista_inventory_read_locked($id);
    $quantity = $state['stock_quantity']; $manual = $state['stock_status'];
    if ($is_new && !array_key_exists('stock_quantity', $input)) { brewista_inventory_fail('invalid_stock', 'Vui lòng nhập số lượng tồn cho sản phẩm mới.'); }
    if (array_key_exists('stock_quantity', $input)) { $quantity = brewista_inventory_parse_integer($input['stock_quantity']); if (is_wp_error($quantity)) { throw new Brewista_Inventory_Failure($quantity); } }
    if (array_key_exists('stock', $input)) { $manual = $input['stock']; if (!in_array($manual, ['in','out'], true)) { brewista_inventory_fail('invalid_stock', 'Trạng thái bán không hợp lệ.'); } }
    // Sending quantity means the owner edited it, even if it happens to equal current stock.
    if (!$is_new && (array_key_exists('stock_quantity', $input) || $manual !== $state['stock_status'])) {
        $revision = brewista_inventory_parse_integer($input['stock_revision'] ?? null);
        if (is_wp_error($revision) || $revision !== $state['stock_revision']) { brewista_inventory_fail('stock_conflict', 'Kho đã thay đổi. Vui lòng kiểm tra số lượng mới rồi lưu lại.', ['inventory'=>[$state]]); }
    }
    return [$state, $quantity, $manual];
}
function brewista_inventory_save_product($id, $post_data, $meta, $input) {
    return brewista_inventory_transaction(function (&$touched) use ($id, $post_data, $meta, $input) {
        global $wpdb;
        $is_new = $id === 0;
        if (!$is_new) { $touched[] = $id; brewista_inventory_lock($id, 'brewista_product'); }
        [$state, $quantity, $manual] = brewista_inventory_owner_state($id, $input, $is_new);
        if ($is_new) {
            $wpdb->last_error = '';
            // WordPress insert hooks run here. Integrations must not commit the
            // connection or perform irreversible external effects in those hooks.
            $id = wp_insert_post(array_merge($post_data, ['post_type'=>'brewista_product','post_status'=>'publish']), true);
            if (is_wp_error($id) || !$id || $wpdb->last_error !== '') { brewista_inventory_fail(); }
            $touched[] = $id; $state['id'] = $id;
        } elseif ($post_data) {
            $allowed = array_intersect_key($post_data, array_flip(['post_title','post_content','post_status']));
            if ($allowed) { $wpdb->last_error = ''; brewista_inventory_checked($wpdb->update($wpdb->posts, $allowed, ['ID'=>$id])); }
        }
        foreach ($meta as $key=>$value) {
            if (!in_array($key, ['_brewista_category','_brewista_roast','_brewista_weight','_brewista_price','_brewista_sale_price','_brewista_notes','_brewista_image_url'], true)) { brewista_inventory_fail('invalid_product'); }
            brewista_inventory_put($id,$key,$value);
        }
        if ($is_new) { brewista_inventory_put($id,'_brewista_stock_quantity',$quantity); brewista_inventory_put($id,'_brewista_stock',$manual); brewista_inventory_put($id,'_brewista_stock_revision',0); $state=brewista_inventory_read_locked($id); }
        else { $state=brewista_inventory_change($state,$quantity,$manual); }
        return ['id'=>$id,'inventory'=>[$state]];
    });
}
function brewista_inventory_save_prices($id, $prices, $input) {
    return brewista_inventory_save_product($id, [], ['_brewista_price'=>$prices['price'],'_brewista_sale_price'=>$prices['sale_price']], $input);
}
function brewista_inventory_archive_product($id) {
    return brewista_inventory_transaction(function (&$touched) use ($id) {
        global $wpdb;
        $touched[]=$id; brewista_inventory_lock($id,'brewista_product'); $state=brewista_inventory_read_locked($id);
        $wpdb->last_error=''; brewista_inventory_checked($wpdb->update($wpdb->posts,['post_status'=>'trash'],['ID'=>$id]));
        return ['id'=>$id,'inventory'=>[$state]];
    });
}
/** Reserve only managed products; historical/uninitialized stock never gets guessed. */
function brewista_inventory_create_order($post_data, $meta, $items) {
    return brewista_inventory_transaction(function (&$touched) use ($post_data, $meta, $items) {
        global $wpdb;
        $demand = [];
        if (!$items) { brewista_inventory_fail('invalid_cart', 'Giỏ hàng đang trống.'); }
        foreach ($items as $item) {
            $id = brewista_inventory_parse_integer($item['id'] ?? null);
            $qty = brewista_inventory_parse_integer($item['qty'] ?? null);
            if (is_wp_error($id) || $id === 0 || is_wp_error($qty) || $qty === 0
                || ($demand[$id] ?? 0) > brewista_max_safe_vnd_amount() - $qty) {
                brewista_inventory_fail('invalid_cart', 'Số lượng trong giỏ hàng không hợp lệ.');
            }
            $demand[$id] = ($demand[$id] ?? 0) + $qty;
        }
        ksort($demand, SORT_NUMERIC);
        $states = []; $posts = []; $prices = []; $weights = [];
        foreach ($demand as $id => $qty) {
            $touched[] = $id;
            $posts[$id] = brewista_inventory_lock($id, 'brewista_product');
            $states[$id] = brewista_inventory_read_locked($id);
            if ($posts[$id]['post_status'] !== 'publish' || !$states[$id]['in_stock']
                || ($states[$id]['stock_managed'] && $states[$id]['stock_quantity'] < $qty)) {
                brewista_inventory_fail('insufficient_stock', 'Không đủ hàng cho đơn này. Vui lòng kiểm tra lại giỏ hàng.', ['inventory' => array_values($states)]);
            }
            $raw = brewista_inventory_raw_meta($id, ['_brewista_price', '_brewista_sale_price', '_brewista_weight']);
            $validated = brewista_validate_product_prices(
                brewista_inventory_meta_value($raw, '_brewista_price', ''),
                brewista_inventory_meta_value($raw, '_brewista_sale_price', '')
            );
            if (is_wp_error($validated)) { throw new Brewista_Inventory_Failure($validated); }
            $prices[$id] = $validated['sale_price'] ?: $validated['price'];
            $weights[$id] = brewista_inventory_meta_value($raw, '_brewista_weight', '250g');
            if ($prices[$id] === 0) { brewista_inventory_fail('invalid_price', 'Sản phẩm chưa có giá bán trực tuyến.'); }
        }
        $total = 0; $changed = false;
        foreach ($items as &$item) {
            $id = (int) $item['id']; $qty = (int) $item['qty']; $price = $prices[$id];
            if ($price > intdiv(brewista_max_safe_vnd_amount(), $qty)
                || $total > brewista_max_safe_vnd_amount() - $price * $qty) {
                brewista_inventory_fail('price_overflow', 'Tổng đơn hàng vượt quá giới hạn xử lý.');
            }
            if (($item['price'] ?? null) !== $price) { $changed = true; }
            $item['price'] = $price;
            $item['name'] = $posts[$id]['post_title'];
            $item['weight'] = $weights[$id];
            $total += $price * $qty;
        }
        unset($item);
        if ($changed) {
            brewista_inventory_fail('cart_price_changed', 'Giá sản phẩm đã được cập nhật. Vui lòng kiểm tra lại giỏ hàng và xác nhận lần nữa.', [
                'items' => $items, 'total_raw' => $total, 'inventory' => array_values($states),
            ]);
        }
        $wpdb->last_error = '';
        // The same insert-hook restriction as product creation applies here.
        $id = wp_insert_post(array_merge($post_data, ['post_type' => 'brewista_order']), true);
        if (!$id || is_wp_error($id) || $wpdb->last_error !== '') { brewista_inventory_fail(); }
        $touched[] = $id;
        $quantities = [];
        foreach ($demand as $pid => $qty) {
            if ($states[$pid]['stock_managed']) {
                $quantities[$pid] = $qty;
                $states[$pid] = brewista_inventory_change($states[$pid], $states[$pid]['stock_quantity'] - $qty);
            }
        }
        $meta['_brewista_order_items'] = $items;
        $meta['_brewista_order_total'] = $total;
        $meta['_brewista_order_status'] = 'pending';
        $meta['_brewista_inventory_ledger'] = wp_json_encode(['version' => 1, 'state' => 'reserved', 'quantities' => (object) $quantities]);
        foreach ($meta as $key => $value) { brewista_inventory_put($id, $key, $value); }
        return ['id' => $id, 'items' => $items, 'total_raw' => $total, 'inventory' => array_values($states)];
    });
}

/** Change only ledger state: its originally reserved quantities remain immutable. */
function brewista_inventory_set_order_status($id, $status) {
    if (!in_array($status, ['pending', 'processing', 'shipping', 'completed', 'cancelled'], true)) {
        return new WP_Error('invalid_status', 'Trạng thái đơn không hợp lệ.');
    }
    return brewista_inventory_transaction(function (&$touched) use ($id, $status) {
        $touched[] = $id;
        brewista_inventory_lock($id, 'brewista_order');
        $meta = brewista_inventory_raw_meta($id, ['_brewista_inventory_ledger', '_brewista_order_status']);
        $raw = brewista_inventory_meta_value($meta, '_brewista_inventory_ledger');
        $states = [];
        if (isset($meta['_brewista_inventory_ledger'])) {
            if (!is_string($raw)) { brewista_inventory_fail('inventory_corrupt', 'Sổ kho của đơn không hợp lệ.'); }
            $ledger = json_decode($raw, true);
            if (!is_array($ledger) || ($ledger['version'] ?? null) !== 1
                || !in_array($ledger['state'] ?? null, ['reserved', 'released'], true)
                || !is_array($ledger['quantities'] ?? null)) {
                brewista_inventory_fail('inventory_corrupt', 'Sổ kho của đơn không hợp lệ.');
            }
            $demand = $ledger['quantities'];
            ksort($demand, SORT_NUMERIC);
            $release = $status === 'cancelled';
            $change = ($release && $ledger['state'] === 'reserved') || (!$release && $ledger['state'] === 'released');
            foreach ($demand as $pid => $qty) {
                $valid_id = brewista_inventory_parse_integer($pid);
                $valid_qty = brewista_inventory_parse_integer($qty);
                if (is_wp_error($valid_id) || $valid_id === 0 || is_wp_error($valid_qty) || $valid_qty === 0) {
                    brewista_inventory_fail('inventory_corrupt');
                }
                $touched[] = $pid;
                $post = brewista_inventory_lock($pid, 'brewista_product');
                $state = brewista_inventory_read_locked($pid);
                if (!$state['stock_managed']) { brewista_inventory_fail('inventory_corrupt'); }
                if ($change) {
                    if ($release) {
                        if ($state['stock_quantity'] > brewista_max_safe_vnd_amount() - $qty) { brewista_inventory_fail('stock_overflow'); }
                        $quantity = $state['stock_quantity'] + $qty;
                    } else {
                        if ($post['post_status'] !== 'publish' || !$state['in_stock'] || $state['stock_quantity'] < $qty) {
                            brewista_inventory_fail('insufficient_stock', 'Không đủ hàng để mở lại đơn này.', ['inventory' => [$state]]);
                        }
                        $quantity = $state['stock_quantity'] - $qty;
                    }
                    $state = brewista_inventory_change($state, $quantity);
                }
                $states[] = $state;
            }
            if ($change) {
                $ledger['state'] = $release ? 'released' : 'reserved';
                $ledger['quantities'] = (object) $ledger['quantities'];
                brewista_inventory_put($id, '_brewista_inventory_ledger', wp_json_encode($ledger));
            }
        }
        brewista_inventory_put($id, '_brewista_order_status', $status);
        return ['id' => $id, 'inventory' => $states];
    });
}
