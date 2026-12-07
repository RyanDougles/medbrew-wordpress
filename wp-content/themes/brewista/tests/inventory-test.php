<?php
/** Explicit SQL/WordPress boundary double. These fixtures do NOT prove MySQL concurrency. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
class FixtureInventoryDb {
    public $posts = 'wp_posts', $postmeta = 'wp_postmeta', $last_error = '', $engine = 'InnoDB', $fail = '', $queries = [], $posts_data = [], $meta = [], $insert_id = 0, $snapshot = null, $before_lock = null, $stale_meta = null, $rollback_fail = false, $session_isolation = 'READ COMMITTED', $next_isolation = null;
    function prepare($sql, ...$args) {
        foreach ($args as $arg) { $sql = preg_replace_callback('/%[ds]/', function ($m) use ($arg) { return $m[0] === '%d' ? (string)(int)$arg : "'" . str_replace("'", "''", (string)$arg) . "'"; }, $sql, 1); }
        return $sql;
    }
    function query($sql) {
        $this->queries[] = $sql; $this->last_error = '';
        if ($this->fail === $sql || ($sql === 'ROLLBACK' && $this->rollback_fail)) { $this->last_error = 'injected SQL failure'; return false; }
        if ($sql === 'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ') {
            if ($this->snapshot !== null) { $this->last_error = '1568: Transaction characteristics cannot be changed while a transaction is in progress'; return false; }
            $this->next_isolation = 'REPEATABLE READ'; return 1;
        }
        if ($sql === 'START TRANSACTION') { $this->snapshot = [$this->posts_data, $this->meta]; $this->next_isolation = null; }
        elseif ($sql === 'ROLLBACK' && $this->snapshot !== null) { [$this->posts_data, $this->meta] = $this->snapshot; $this->snapshot = null; }
        elseif ($sql === 'COMMIT') { $this->snapshot = null; }
        else { if (!in_array($sql, ['COMMIT','ROLLBACK','START TRANSACTION'], true)) { throw new Exception('Unrecognized query: ' . $sql); } }
        return 1;
    }
    function get_results($sql, $mode = null) {
        $this->queries[] = $sql; $this->last_error = '';
        if ($this->fail && strpos($sql, $this->fail) !== false) { $this->last_error = 'injected read failure'; return null; }
        // Standard MySQL has no MariaDB-specific in_transaction system variable.
        if (strpos($sql, '@@session.in_transaction') !== false) { $this->last_error = '1193: Unknown system variable in_transaction'; return null; }
        if (strpos($sql, 'SHOW TABLE STATUS') === 0) { return [['Name'=>$this->posts,'Engine'=>$this->engine],['Name'=>$this->postmeta,'Engine'=>$this->engine]]; }
        if (preg_match('/FROM wp_posts WHERE ID = (\d+)/', $sql, $m)) { if ($this->before_lock) { $callback=$this->before_lock; $this->before_lock=null; $callback($this); } return isset($this->posts_data[$m[1]]) ? [$this->posts_data[$m[1]]] : []; }
        if (preg_match('/FROM wp_postmeta WHERE post_id = (\d+)/', $sql, $m)) { $source = $this->stale_meta !== null && strpos($sql,'FOR UPDATE') === false ? $this->stale_meta : $this->meta; return array_values(array_filter($source, function ($r) use ($m) { return $r['post_id'] == $m[1]; })); }
        throw new Exception('Unrecognized read: ' . $sql);
    }
    function insert($table, $data) {
        $this->last_error = '';
        if ($this->fail === 'insert:' . $table || $this->fail === ($data['meta_key'] ?? '!')) { $this->last_error = 'injected insert failure'; return false; }
        if ($table !== $this->postmeta) { throw new Exception('Unrecognized insert'); }
        $this->insert_id = count($this->meta) + 1; $data['meta_id'] = $this->insert_id; $this->meta[$this->insert_id] = $data;
        $this->record($data); return 1;
    }
    function update($table, $data, $where) {
        $this->last_error = '';
        if ($this->fail === 'update:' . $table) { $this->last_error = 'injected update failure'; return false; }
        if ($table === $this->posts) { $id = $where['ID']; $this->posts_data[$id] = array_merge($this->posts_data[$id], $data); return 1; }
        if ($table !== $this->postmeta || !isset($this->meta[$where['meta_id']])) { throw new Exception('Unrecognized update'); }
        $id = $where['meta_id'];
        if ($this->fail === $this->meta[$id]['meta_key']) { $this->last_error = 'injected update failure'; return false; }
        $this->meta[$id] = array_merge($this->meta[$id], $data); $this->record($this->meta[$id]); return 1;
    }
    function record($r) { if (isset($GLOBALS['writes'])) { $value = $r['meta_value']; if (is_string($value) && preg_match('/^i:\d+;$/', $value)) { $value = unserialize($value); } elseif (is_string($value) && ctype_digit($value)) { $value = (int)$value; } $GLOBALS['writes'][] = [(int)$r['post_id'], $r['meta_key'], $value]; } }
    function seed($id, $quantity = '20', $type = 'brewista_product') {
        $this->posts_data[$id] = ['ID'=>$id,'post_type'=>$type,'post_status'=>'publish','post_title'=>'Coffee','post_content'=>''];
        if ($type === 'brewista_product') { foreach (['_brewista_stock'=>'in','_brewista_stock_revision'=>'0','_brewista_price'=>'100','_brewista_sale_price'=>''] as $key=>$value) { $this->insert($this->postmeta,['post_id'=>$id,'meta_key'=>$key,'meta_value'=>$value]); } if ($quantity !== null) { $this->insert($this->postmeta,['post_id'=>$id,'meta_key'=>'_brewista_stock_quantity','meta_value'=>$quantity]); } }
    }
    function value($id, $key) { foreach ($this->meta as $r) { if ($r['post_id'] == $id && $r['meta_key'] === $key) { return $r['meta_value']; } } return null; }
}
if (!defined('BREWISTA_INVENTORY_FIXTURE_ONLY')) {
define('ABSPATH', __DIR__ . '/'); define('ARRAY_A', 'ARRAY_A');
class WP_Error { public $code,$message,$data; function __construct($c,$m,$d=null) { $this->code=$c;$this->message=$m;$this->data=$d; } function get_error_code(){return $this->code;} function get_error_message(){return $this->message;} function get_error_data(){return $this->data;} }
function is_wp_error($v){return $v instanceof WP_Error;} function apply_filters($n,$v){return $v;}
function wp_json_encode($v){return json_encode($v);} function maybe_serialize($v){return is_array($v)||is_object($v)?serialize($v):$v;}
function clean_post_cache($id){$GLOBALS['invalidated'][]=$id;} function wp_cache_delete(...$a){}
function get_post_meta($id,$key,$single=true){$values=[];foreach($GLOBALS['wpdb']->meta as $r){if($r['post_id']==$id&&$r['meta_key']===$key){$values[]=$r['meta_value'];}}return $single?($values[0]??''):$values;}
function wp_insert_post($p,$error=false){$db=$GLOBALS['wpdb'];if($db->fail==='post'){return new WP_Error('write','failed');}if(isset($GLOBALS['fixture_insert_hook'])){$hook=$GLOBALS['fixture_insert_hook'];unset($GLOBALS['fixture_insert_hook']);$hook();}$id=max(array_keys($db->posts_data)?:[0])+100;$db->posts_data[$id]=['ID'=>$id]+$p;return $id;}
require_once __DIR__ . '/../inc/product-validation.php';
function inv_expect($ok,$message){if(!$ok){fwrite(STDERR,"FAIL: $message\n");exit(1);}$GLOBALS['assertions']++;}
$assertions=0;
inv_expect(file_exists(__DIR__.'/../inc/inventory.php'), 'inventory transaction service exists');
require __DIR__ . '/../inc/inventory.php';
function inv_reset($q='20'){$GLOBALS['wpdb']=new FixtureInventoryDb();$GLOBALS['wpdb']->seed(1,$q);$GLOBALS['invalidated']=[];}
function inv_order($items=null){return brewista_inventory_create_order(['post_title'=>'Order','post_status'=>'publish','post_type'=>'brewista_order'],[], $items??[['id'=>1,'qty'=>3,'price'=>100]]);}
function inv_qty($id=1){return $GLOBALS['wpdb']->value($id,'_brewista_stock_quantity');}
foreach(['-1','1.2','1e3',' 1','01','',[],9007199254740992] as $bad){inv_expect(is_wp_error(brewista_inventory_parse_integer($bad)), 'reject noncanonical stock');}
inv_expect(brewista_inventory_parse_integer('0')===0,'quantity zero is valid');
inv_reset();$r=inv_order();inv_expect(!is_wp_error($r)&&inv_qty()==='17','20 minus 3 commits 17');$oid=$r['id'];
inv_expect(json_decode($wpdb->value($oid,'_brewista_inventory_ledger'),true)['quantities']===[1=>3],'ledger records reserved quantity');
$r=brewista_inventory_set_order_status($oid,'shipping');inv_expect(!is_wp_error($r)&&inv_qty()==='17','shipping does not rededuct');
brewista_inventory_set_order_status($oid,'cancelled');brewista_inventory_set_order_status($oid,'cancelled');inv_expect(inv_qty()==='20','repeated cancel restores once');
brewista_inventory_set_order_status($oid,'pending');inv_expect(inv_qty()==='17','reopen reserves again');brewista_inventory_set_order_status($oid,'cancelled');inv_expect(inv_qty()==='20','second cancel restores second reservation');
inv_reset('4');$r=inv_order([['id'=>1,'qty'=>2,'price'=>100],['id'=>1,'qty'=>2,'price'=>100]]);inv_expect(!is_wp_error($r)&&inv_qty()==='0','different grinds aggregate same ID');
$before=$wpdb->posts_data;$r=inv_order([['id'=>1,'qty'=>1,'price'=>100]]);inv_expect(is_wp_error($r)&&$before===$wpdb->posts_data&&inv_qty()==='0','last unit already reserved rejects next order');
inv_reset('2');$wpdb->seed(2,'0');$before=$wpdb->meta;$r=inv_order([['id'=>2,'qty'=>1,'price'=>100],['id'=>1,'qty'=>1,'price'=>100]]);inv_expect(is_wp_error($r)&&$before===$wpdb->meta,'insufficient second product rolls back all');
$locks=array_values(array_filter($wpdb->queries,function($s){return strpos($s,'FROM wp_posts')!==false&&strpos($s,'FOR UPDATE')!==false;}));inv_expect(strpos($locks[0],'ID = 1')!==false&&strpos($locks[1],'ID = 2')!==false,'locks products in ascending order');
foreach(['post','_brewista_inventory_ledger','COMMIT','update:wp_postmeta','START TRANSACTION'] as $failure){inv_reset();$before=$wpdb->meta;$wpdb->fail=$failure;$r=inv_order();inv_expect(is_wp_error($r)&&$before===$wpdb->meta&&count($wpdb->posts_data)===1,'rollback failure '.$failure);}
inv_reset();$wpdb->engine='MyISAM';$r=inv_order();inv_expect(is_wp_error($r)&&inv_qty()==='20'&&!in_array('START TRANSACTION',$wpdb->queries,true),'unsupported engine fails closed');
inv_reset();$r=inv_order([['id'=>1,'qty'=>1,'price'=>99]]);inv_expect(is_wp_error($r)&&$r->get_error_code()==='cart_price_changed'&&inv_qty()==='20','locked authoritative price returns review contract');
inv_reset(null);$r=inv_order();inv_expect(!is_wp_error($r)&&inv_qty()===null&&json_decode($wpdb->value($r['id'],'_brewista_inventory_ledger'),true)['quantities']===[],'legacy products stay untracked');
inv_reset();$wpdb->seed(99,null,'brewista_order');brewista_inventory_set_order_status(99,'cancelled');inv_expect(inv_qty()==='20'&&$wpdb->value(99,'_brewista_inventory_ledger')===null,'historical orders never infer ledger');
inv_reset();$order=inv_order();$r=brewista_inventory_save_prices(1,['price'=>200,'sale_price'=>0],['stock_quantity'=>'25','stock_revision'=>'0']);inv_expect(is_wp_error($r)&&$r->get_error_code()==='stock_conflict'&&inv_qty()==='17'&&$wpdb->value(1,'_brewista_price')==='100','stale owner entire request unchanged');
$r=brewista_inventory_save_prices(1,['price'=>200,'sale_price'=>0],[]);inv_expect(!is_wp_error($r)&&inv_qty()==='17','price-only preserves sold stock');
$r=brewista_inventory_save_prices(1,['price'=>200,'sale_price'=>0],['stock'=>'out','stock_revision'=>'1']);inv_expect(!is_wp_error($r),'manual flag update validates revision');
brewista_inventory_set_order_status($order['id'],'cancelled');inv_expect(inv_qty()==='20'&&$wpdb->value(1,'_brewista_stock')==='out','cancel preserves manual pause');
$r=brewista_inventory_set_order_status($order['id'],'pending');inv_expect(is_wp_error($r)&&inv_qty()==='20','reopen paused product fails');
inv_reset();$order=inv_order();brewista_inventory_archive_product(1);brewista_inventory_set_order_status($order['id'],'cancelled');inv_expect(inv_qty()==='20'&&$wpdb->posts_data[1]['post_status']==='trash','archived products retain metadata for restoration');
inv_expect(is_wp_error(brewista_inventory_set_order_status($order['id'],'pending')),'archived product cannot reopen');
inv_reset();$r=brewista_inventory_save_product(0,['post_title'=>'New'],[],[]);inv_expect(is_wp_error($r),'new product requires quantity');
$r=brewista_inventory_save_product(0,['post_title'=>'New'],[],['stock_quantity'=>'0']);inv_expect(!is_wp_error($r)&&$r['inventory'][0]['stock_quantity']===0,'new product quantity0 preserved');
inv_reset();$wpdb->seed(2,'20','product');inv_expect(is_wp_error(brewista_inventory_save_prices(2,['price'=>200,'sale_price'=>0],[])),'Woo cannot enter custom write service');
inv_reset();$wpdb->insert($wpdb->postmeta,['post_id'=>1,'meta_key'=>'_brewista_stock_quantity','meta_value'=>'10']);inv_expect(is_wp_error(inv_order()),'duplicate critical metadata fails closed');
inv_reset('0');$state=brewista_inventory_product_state(1);inv_expect($state['stock_quantity']===0&&$state['stock_status']==='in'&&!$state['in_stock'],'zero stock does not erase manual flag');
inv_reset();$order=inv_order();brewista_inventory_set_order_status($order['id'],'cancelled');
brewista_inventory_save_prices(1,['price'=>100,'sale_price'=>0],['stock_quantity'=>'2','stock_revision'=>'2']);$before=$wpdb->meta;
$r=brewista_inventory_set_order_status($order['id'],'pending');inv_expect(is_wp_error($r)&&$wpdb->meta===$before&&inv_qty()==='2','reopen insufficient stock leaves ledger and status released');
inv_reset();$order=inv_order();$original=json_decode($wpdb->value($order['id'],'_brewista_inventory_ledger'),true)['quantities'];
$wpdb->queries=[];brewista_inventory_set_order_status($order['id'],'cancelled');$locks=array_values(array_filter($wpdb->queries,function($s){return strpos($s,'FROM wp_posts')!==false&&strpos($s,'FOR UPDATE')!==false;}));
inv_expect(strpos($locks[0],'ID = '.$order['id'])!==false&&strpos($locks[1],'ID = 1')!==false,'existing order locks before its product');
inv_expect(json_decode($wpdb->value($order['id'],'_brewista_inventory_ledger'),true)['quantities']===$original,'ledger quantities immutable across state transition');
foreach(['SELECT meta_id','SELECT ID','SHOW TABLE STATUS'] as $failure){inv_reset();$wpdb->fail=$failure;$r=inv_order();inv_expect(is_wp_error($r)&&inv_qty()==='20'&&count($wpdb->posts_data)===1,'raw read failure closes transaction '.$failure);}
inv_reset();$wpdb->fail='_brewista_inventory_ledger';$r=inv_order();inv_expect(is_wp_error($r)&&in_array(1,$invalidated,true)&&count($invalidated)===2,'failed writes invalidate product and attempted order caches after rollback');
inv_reset();$before=$wpdb->meta;$r=brewista_inventory_save_prices(1,['price'=>200,'sale_price'=>0],['stock'=>'out']);inv_expect(is_wp_error($r)&&$before===$wpdb->meta,'manual flag changes require revision and leave prices unchanged');
inv_reset();$r=brewista_inventory_save_prices(1,['price'=>200,'sale_price'=>0],['stock_quantity'=>'','stock_revision'=>'0']);inv_expect(is_wp_error($r)&&inv_qty()==='20','initialized stock cannot be cleared');
inv_reset();foreach($wpdb->meta as &$row){if($row['meta_key']==='_brewista_stock_revision'){$row['meta_value']=(string)brewista_max_safe_vnd_amount();}}unset($row);$before=$wpdb->meta;
inv_expect(is_wp_error(inv_order())&&$wpdb->meta===$before,'revision overflow rolls back reservation');
inv_reset();$order=inv_order();brewista_inventory_set_order_status($order['id'],'cancelled');$ledger=$wpdb->value($order['id'],'_brewista_inventory_ledger');
foreach($wpdb->meta as &$row){if($row['meta_key']==='_brewista_inventory_ledger'){$row['meta_value']='{"version":1,"state":"reserved","quantities":{"1":-2}}';}}unset($row);
inv_expect(is_wp_error(brewista_inventory_set_order_status($order['id'],'cancelled'))&&inv_qty()==='20','corrupt ledger cannot mutate stock');
// Emulate an older repeatable-read snapshot: only locking/current metadata reads see quantity1.
inv_reset();$wpdb->stale_meta=$wpdb->meta;
foreach($wpdb->meta as &$row){if($row['meta_key']==='_brewista_stock_quantity'){$row['meta_value']='1';}}unset($row);
inv_expect(is_wp_error(inv_order())&&inv_qty()==='1','critical metadata uses current reads rather than old repeatable-read snapshot');
inv_reset('1');$wpdb->rollback_fail=true;$r=inv_order();inv_expect(is_wp_error($r)&&$r->get_error_code()==='inventory_rollback','failed rollback explicitly reports uncertain transaction');
inv_reset();$wpdb->seed(2,'10');$before=$wpdb->meta;$wpdb->fail='_brewista_inventory_ledger';
$r=inv_order([['id'=>1,'qty'=>3,'price'=>100],['id'=>2,'qty'=>4,'price'=>100]]);
inv_expect(is_wp_error($r)&&$wpdb->meta===$before&&count($wpdb->posts_data)===2,'ledger write failure rolls back multiple already deducted products and order');
inv_reset();inv_order();$before=$wpdb->meta;$before_post=$wpdb->posts_data[1];
$r=brewista_inventory_save_product(1,['post_title'=>'Stale name','post_content'=>'Stale body'],['_brewista_price'=>200],['stock_quantity'=>'30','stock_revision'=>'0']);
inv_expect(is_wp_error($r)&&$before===$wpdb->meta&&$before_post===$wpdb->posts_data[1],'stale full edit cannot write title body price or stock');
inv_reset();foreach($wpdb->meta as &$row){if($row['meta_key']==='_brewista_stock_quantity'){$row['meta_value']=null;}}unset($row);
inv_expect(is_wp_error(inv_order()),'SQL NULL quantity row is corruption rather than an untracked legacy product');
inv_reset();$wpdb->query('START TRANSACTION');$outer=$wpdb->snapshot;$wpdb->queries=[];$before=$wpdb->meta;
$r=inv_order();inv_expect(is_wp_error($r)&&$wpdb->snapshot===$outer&&$wpdb->meta===$before&&!in_array('START TRANSACTION',$wpdb->queries,true)&&!in_array('COMMIT',$wpdb->queries,true)&&!in_array('ROLLBACK',$wpdb->queries,true),'existing outer transaction remains untouched');
inv_reset();$fixture_insert_hook=function(){$GLOBALS['nested_result']=inv_order();};$r=inv_order();
inv_expect(!is_wp_error($r)&&is_wp_error($nested_result)&&inv_qty()==='17'&&count($wpdb->posts_data)===2,'same-service hook reentry cannot start or finish a nested transaction');
inv_reset();$wpdb->fail='SET TRANSACTION ISOLATION LEVEL REPEATABLE READ';$r=inv_order();
inv_expect(is_wp_error($r)&&!in_array('START TRANSACTION',$wpdb->queries,true)&&inv_qty()==='20','unsupported next-transaction isolation guard fails closed before writes');
inv_reset();$r=inv_order();
$guard=array_search('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ',$wpdb->queries,true);
$start=array_search('START TRANSACTION',$wpdb->queries,true);
inv_expect(!is_wp_error($r)&&$guard!==false&&$start===$guard+1&&strpos($wpdb->queries[$guard-1]??'','SHOW TABLE STATUS')===0,'MySQL-compatible isolation guard follows engine check immediately before START');
inv_expect($wpdb->session_isolation==='READ COMMITTED'&&$wpdb->next_isolation===null,'inventory does not alter session isolation defaults');
echo "PASS $assertions inventory assertions; SQL double does not prove live MySQL concurrency\n";
}
