<?php
/**
 * Brewista Owner Studio – Interface for the shop owner to manage
 * products, adjust prices, write/edit blog posts, and update order statuses.
 */
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render the Owner Studio UI.
 */
function brewista_render_owner_studio() {
    if (!current_user_can('manage_options')) {
        echo '<p class="muted-note">Bạn cần quyền quản trị (Chủ shop) để sử dụng bảng điều khiển này.</p>';
        return;
    }

    $products      = brewista_get_products(-1);
    $cats          = brewista_bean_categories();
    $roasts        = brewista_roast_levels();
    $statuses      = brewista_order_statuses();
    $menu_sections = brewista_get_menu_sections(true);
    $menu_count    = 0;
    foreach ($menu_sections as $ms) {
        $menu_count += count($ms['items']);
    }

    $blog_posts = get_posts([
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => 30,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ]);

    $orders = get_posts([
        'post_type'      => 'brewista_order',
        'post_status'    => 'publish',
        'posts_per_page' => 50,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ]);

    $coupons = function_exists('brewista_owner_get_coupons') ? brewista_owner_get_coupons() : [];
    if (!is_array($coupons)) {
        $coupons = [];
    }
    ?>
    <div class="owner-studio" id="brewista-owner-studio">
      <div class="owner-tabs" role="tablist" aria-label="Khu vực quản lý chủ quán">
        <button type="button" id="otab-products" class="owner-tab active" role="tab" aria-selected="true" aria-controls="opanel-products" data-owner-tab="products">Sản phẩm &amp; Giá cả (<?php echo count($products); ?>)</button>
        <button type="button" id="otab-menu" class="owner-tab" role="tab" aria-selected="false" aria-controls="opanel-menu" tabindex="-1" data-owner-tab="menu">Quản lý Thực đơn (<?php echo (int) $menu_count; ?>)</button>
        <button type="button" id="otab-blog" class="owner-tab" role="tab" aria-selected="false" aria-controls="opanel-blog" tabindex="-1" data-owner-tab="blog">Quản lý Blog (<?php echo count($blog_posts); ?>)</button>
        <button type="button" id="otab-orders" class="owner-tab" role="tab" aria-selected="false" aria-controls="opanel-orders" tabindex="-1" data-owner-tab="orders">Đơn hàng khách đặt (<?php echo count($orders); ?>)</button>
        <button type="button" id="otab-coupons" class="owner-tab" role="tab" aria-selected="false" aria-controls="opanel-coupons" tabindex="-1" data-owner-tab="coupons">Mã giảm giá (<?php echo count($coupons); ?>)</button>
      </div>

      <!-- TAB 1: PRODUCTS & PRICING -->
      <div class="owner-panel active" id="opanel-products" role="tabpanel" aria-labelledby="otab-products" data-owner-panel="products">
        <div class="owner-card">
          <h3 id="owner-product-form-title">Thêm sản phẩm hạt cà phê mới</h3>
          <form id="owner-product-form" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="product_id" id="op-id" value="0">
            <input type="hidden" name="stock_revision" id="op-stock-revision" value="0">
            <div class="form-grid">
              <label for="op-name">
                <span>Tên sản phẩm *</span>
                <input type="text" name="name" id="op-name" placeholder="VD: Arabica Cầu Đất Nguyên Hạt" required>
              </label>
              <label for="op-category">
                <span>Loại hạt</span>
                <select name="category" id="op-category">
                  <?php foreach ($cats as $k => $lbl) : ?>
                    <option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($lbl); ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label for="op-roast">
                <span>Độ rang</span>
                <select name="roast" id="op-roast">
                  <?php foreach ($roasts as $k => $lbl) : ?>
                    <option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($lbl); ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label for="op-weight">
                <span>Khối lượng</span>
                <input type="text" name="weight" id="op-weight" value="250g" placeholder="VD: 250g, 500g, 1kg">
              </label>
              <label for="op-price">
                <span>Giá bán (VNĐ) *</span>
                <input type="number" name="price" id="op-price" min="0" step="1" inputmode="numeric" placeholder="VD: 185000" required>
              </label>
              <label for="op-sale-price">
                <span>Giá khuyến mãi (tùy chọn)</span>
                <input type="number" name="sale_price" id="op-sale-price" min="0" step="1" inputmode="numeric" placeholder="Để trống nếu không giảm">
              </label>
              <label for="op-stock">
                <span>Cho phép bán</span>
                <select name="stock" id="op-stock">
                  <option value="in">Cho phép bán</option>
                  <option value="out">Tạm ngừng bán</option>
                </select>
              </label>
              <label for="op-stock-quantity">
                <span>Số lượng tồn (gói/quy cách) *</span>
                <input type="text" name="stock_quantity" id="op-stock-quantity" inputmode="numeric" pattern="0|[1-9][0-9]*" placeholder="Nhập tồn thực tế" aria-describedby="op-stock-help" required>
                <small id="op-stock-help">Một đơn vị là một gói/quy cách. Hàng cũ chưa thiết lập có thể để trống; kho đã thiết lập không được xóa.</small>
              </label>
              <label for="op-notes">
                <span>Hương vị (Tasting Notes)</span>
                <input type="text" name="notes" id="op-notes" placeholder="VD: Socola, Cam chanh, Hậu vị ngọt">
              </label>
              <label for="op-image-file">
                <span>Tải ảnh từ máy (JPG/PNG/WebP)</span>
                <input type="file" name="image_file" id="op-image-file" accept="image/jpeg,image/png,image/webp">
              </label>
              <label for="op-image-url">
                <span>Hoặc dán link ảnh (URL)</span>
                <input type="url" name="image_url" id="op-image-url" placeholder="https://...">
              </label>
            </div>
            <label class="full-label" for="op-desc">
              <span>Mô tả ngắn</span>
              <textarea name="description" id="op-desc" rows="2" placeholder="Mô tả nguồn gốc, cách pha phù hợp..."></textarea>
            </label>
            <div class="owner-actions">
              <button type="submit" class="btn" id="op-submit-btn">Lưu sản phẩm</button>
              <button type="button" class="btn light" id="op-reset-btn" style="display:none">Hủy sửa</button>
              <span class="form-msg" id="op-msg" role="status" aria-live="polite"></span>
            </div>
          </form>
        </div>

        <div class="owner-card">
          <h3>Danh sách sản phẩm &amp; Điều chỉnh giá nhanh</h3>
          <p class="muted-note">Kho bằng 0 tự ngừng nhận đơn mới. Cờ cho phép bán được giữ riêng; hủy đơn không tự bật bán lại.</p>
          <button type="button" class="btn sm light" id="owner-inventory-refresh">Làm mới kho</button>
          <p class="form-msg" id="owner-inventory-msg" role="status" aria-live="polite"></p>
          <?php if (empty($products)) : ?>
            <p class="muted-note">Chưa có sản phẩm nào. Bạn có thể thêm sản phẩm đầu tiên ở biểu mẫu phía trên.</p>
          <?php else : ?>
            <div class="owner-table-wrap">
              <table class="owner-table responsive-table">
                <thead>
                  <tr>
                    <th>Sản phẩm</th>
                    <th>Phân loại</th>
                    <th>Giá bán (VNĐ)</th>
                    <th>Giá KM (VNĐ)</th>
                    <th>Số lượng tồn (gói/quy cách)</th>
                    <th>Cho phép bán</th>
                    <th>Thao tác</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($products as $p) : ?>
                    <tr data-product-row="<?php echo (int) $p['id']; ?>" data-source="<?php echo esc_attr($p['source']); ?>" data-stock-revision="<?php echo (int) $p['stock_revision']; ?>">
                      <td data-label="Sản phẩm">
                        <strong><?php echo esc_html($p['name']); ?></strong>
                        <div class="sub-txt product-weight-roast"><?php echo esc_html($p['weight']); ?> · <?php echo esc_html($p['roast_label']); ?></div>
                      </td>
                      <td class="product-category" data-label="Phân loại"><?php echo esc_html($p['category_label']); ?></td>
                      <td data-label="Giá bán (VNĐ)">
                        <?php if ($p['source'] === 'brewista') : ?>
                        <input type="number" class="quick-price" value="<?php echo esc_attr((string) $p['price']); ?>" min="0" step="1" inputmode="numeric" aria-label="Giá bán <?php echo esc_attr($p['name']); ?>">
                        <?php else : ?><?php echo esc_html(brewista_format_price($p['price'])); ?><?php endif; ?>
                      </td>
                      <td data-label="Giá KM (VNĐ)">
                        <?php if ($p['source'] === 'brewista') : ?>
                        <input type="number" class="quick-sale" value="<?php echo esc_attr($p['sale_price'] > 0 ? (string) $p['sale_price'] : ''); ?>" min="0" step="1" inputmode="numeric" placeholder="0" aria-label="Giá khuyến mãi <?php echo esc_attr($p['name']); ?>">
                        <?php else : ?><?php echo esc_html($p['sale_price'] > 0 ? brewista_format_price($p['sale_price']) : '—'); ?><?php endif; ?>
                      </td>
                      <td class="inventory-quantity-cell" data-label="Số lượng tồn (gói/quy cách)">
                        <?php if ($p['source'] === 'brewista') : ?>
                          <input type="text" class="quick-quantity" value="<?php echo esc_attr($p['stock_quantity'] === null ? '' : (string) $p['stock_quantity']); ?>" inputmode="numeric" pattern="0|[1-9][0-9]*" placeholder="Chưa thiết lập" aria-label="Số lượng tồn <?php echo esc_attr($p['name']); ?>">
                        <?php else : ?>
                          <span class="inventory-quantity-text"><?php echo esc_html($p['stock_quantity'] === null ? 'Chưa thiết lập' : $p['stock_quantity'] . ' gói/quy cách'); ?></span>
                        <?php endif; ?>
                      </td>
                      <td data-label="Cho phép bán">
                        <?php if ($p['source'] === 'brewista') : ?>
                        <select class="quick-stock" aria-label="Trạng thái kho <?php echo esc_attr($p['name']); ?>">
                          <option value="in" <?php selected($p['stock_status'], 'in'); ?>>Cho phép bán</option>
                          <option value="out" <?php selected($p['stock_status'], 'out'); ?>>Tạm ngừng bán</option>
                        </select>
                        <?php else : ?><span class="inventory-stock-text"><?php echo esc_html($p['in_stock'] ? 'Còn hàng' : 'Hết hàng'); ?></span><?php endif; ?>
                      </td>
                      <td class="row-actions" data-label="Thao tác">
                        <?php if ($p['source'] === 'brewista') : ?>
                          <button type="button" class="btn sm js-quick-save-price" data-id="<?php echo (int) $p['id']; ?>">Lưu giá</button>
                          <button type="button" class="btn sm light js-edit-product"
                            data-product="<?php echo esc_attr(wp_json_encode([
                                'id'          => $p['id'],
                                'name'        => $p['name'],
                                'category'    => $p['category'],
                                'roast'       => $p['roast'],
                                'weight'      => $p['weight'],
                                'price'       => $p['price'],
                                'sale_price'  => $p['sale_price'],
                                'source'      => $p['source'],
                                'stock'       => $p['stock_status'],
                                'stock_status' => $p['stock_status'],
                                'stock_quantity' => $p['stock_quantity'],
                                'stock_revision' => $p['stock_revision'],
                                'notes'       => $p['notes'],
                                'description' => $p['description'],
                                'image_url'   => $p['image_url'],
                            ])); ?>">Sửa</button>
                          <button type="button" class="btn sm danger js-delete-product" data-id="<?php echo (int) $p['id']; ?>">Xóa</button>
                        <?php else : ?>
                          <a class="btn sm light" href="<?php echo esc_url(get_edit_post_link($p['id'])); ?>">Sửa kho WooCommerce</a>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- TAB 2: MENU MANAGER -->
      <div class="owner-panel" id="opanel-menu" role="tabpanel" aria-labelledby="otab-menu" data-owner-panel="menu" hidden>
        <div class="owner-card">
          <h3 id="owner-menu-form-title">Thêm món mới vào Thực đơn</h3>
          <form id="owner-menu-form" novalidate>
            <input type="hidden" name="item_id" id="om-id" value="">
            <div class="form-grid">
              <label for="om-name">
                <span>Tên món *</span>
                <input type="text" name="name" id="om-name" placeholder="VD: Cà phê Muối" required>
              </label>
              <label for="om-section">
                <span>Nhóm thực đơn</span>
                <select name="section_id" id="om-section">
                  <?php foreach ($menu_sections as $ms) : ?>
                    <option value="<?php echo esc_attr($ms['id']); ?>"><?php echo esc_html($ms['title']); ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label for="om-price">
                <span>Giá bán (VNĐ) *</span>
                <input type="number" name="price" id="om-price" min="1000" step="1000" placeholder="VD: 45000" required>
              </label>
              <label for="om-available">
                <span>Hiển thị trên Thực đơn</span>
                <select name="available" id="om-available">
                  <option value="1">Đang phục vụ</option>
                  <option value="0">Tạm ẩn</option>
                </select>
              </label>
            </div>
            <label class="full-label" for="om-desc">
              <span>Mô tả món</span>
              <textarea name="desc" id="om-desc" rows="2" placeholder="Mô tả hương vị, thành phần..."></textarea>
            </label>
            <div class="owner-actions">
              <button type="submit" class="btn" id="om-submit-btn">Lưu món thực đơn</button>
              <button type="button" class="btn light" id="om-reset-btn" style="display:none">Hủy sửa</button>
              <button type="button" class="btn light" id="om-reset-default-btn">Khôi phục mặc định</button>
              <span class="form-msg" id="om-msg" role="status" aria-live="polite"></span>
            </div>
          </form>
        </div>

        <div class="owner-card">
          <h3>Danh sách Thực đơn quán &amp; Chỉnh giá nhanh</h3>
          <?php if ($menu_count === 0) : ?>
            <p class="muted-note">Chưa có món nào trong thực đơn. Hãy thêm món mới ở biểu mẫu trên hoặc khôi phục mặc định.</p>
          <?php else : ?>
            <div class="owner-table-wrap">
              <table class="owner-table responsive-table">
                <thead>
                  <tr>
                    <th>Tên món</th>
                    <th>Nhóm</th>
                    <th>Giá bán (VNĐ)</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($menu_sections as $ms) :
                      foreach ($ms['items'] as $mi) :
                          ?>
                      <tr data-menu-row="<?php echo esc_attr($mi['id']); ?>">
                        <td data-label="Tên món">
                          <strong><?php echo esc_html($mi['name']); ?></strong>
                          <?php if ($mi['desc'] !== '') : ?>
                            <div class="sub-txt"><?php echo esc_html($mi['desc']); ?></div>
                          <?php endif; ?>
                        </td>
                        <td data-label="Nhóm"><?php echo esc_html($ms['title']); ?></td>
                        <td data-label="Giá bán (VNĐ)">
                          <input type="number" class="quick-menu-price" value="<?php echo esc_attr((string) $mi['price']); ?>" min="1000" step="1000" aria-label="Giá <?php echo esc_attr($mi['name']); ?>">
                        </td>
                        <td data-label="Trạng thái">
                          <select class="quick-menu-avail" aria-label="Trạng thái <?php echo esc_attr($mi['name']); ?>">
                            <option value="1" <?php selected(!empty($mi['available']), true); ?>>Đang phục vụ</option>
                            <option value="0" <?php selected(!empty($mi['available']), false); ?>>Tạm ẩn</option>
                          </select>
                        </td>
                        <td class="row-actions" data-label="Thao tác">
                          <button type="button" class="btn sm js-quick-save-menu" data-id="<?php echo esc_attr($mi['id']); ?>">Lưu giá</button>
                          <button type="button" class="btn sm light js-edit-menu"
                            data-menu="<?php echo esc_attr(wp_json_encode([
                                'id'         => $mi['id'],
                                'section_id' => $ms['id'],
                                'name'       => $mi['name'],
                                'desc'       => $mi['desc'],
                                'price'      => $mi['price'],
                                'available'  => !empty($mi['available']) ? '1' : '0',
                            ])); ?>">Sửa</button>
                          <button type="button" class="btn sm danger js-delete-menu" data-id="<?php echo esc_attr($mi['id']); ?>">Xóa</button>
                        </td>
                      </tr>
                      <?php endforeach;
                  endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- TAB 3: BLOG MANAGER -->
      <div class="owner-panel" id="opanel-blog" role="tabpanel" aria-labelledby="otab-blog" data-owner-panel="blog" hidden>
        <div class="owner-card">
          <h3 id="owner-blog-form-title">Viết bài Blog mới</h3>
          <form id="owner-blog-form" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="post_id" id="ob-id" value="0">
            <div class="form-grid">
              <label for="ob-title">
                <span>Tiêu đề bài viết *</span>
                <input type="text" name="title" id="ob-title" placeholder="VD: Cách phân biệt Arabica và Robusta" required>
              </label>
              <label for="ob-category">
                <span>Chuyên mục</span>
                <input type="text" name="category" id="ob-category" value="Kiến thức cà phê" placeholder="VD: Kiến thức cà phê, Pha chế">
              </label>
              <label for="ob-cover-file">
                <span>Tải ảnh bìa (JPG/PNG/WebP)</span>
                <input type="file" name="cover_file" id="ob-cover-file" accept="image/jpeg,image/png,image/webp">
              </label>
              <label for="ob-cover-url">
                <span>Hoặc dán link ảnh bìa</span>
                <input type="url" name="cover_url" id="ob-cover-url" placeholder="https://...">
              </label>
            </div>
            <label class="full-label" for="ob-excerpt">
              <span>Tóm tắt ngắn</span>
              <textarea name="excerpt" id="ob-excerpt" rows="2" placeholder="Đoạn mở đầu hiển thị ở trang Blog..."></textarea>
            </label>
            <label class="full-label" for="ob-content">
              <span>Nội dung bài viết *</span>
              <textarea name="content" id="ob-content" rows="6" placeholder="Nhập nội dung bài viết..." required></textarea>
            </label>
            <div class="owner-actions">
              <button type="submit" class="btn" id="ob-submit-btn">Đăng bài Blog</button>
              <button type="button" class="btn light" id="ob-reset-btn" style="display:none">Hủy sửa</button>
              <span class="form-msg" id="ob-msg" role="status" aria-live="polite"></span>
            </div>
          </form>
        </div>

        <div class="owner-card">
          <h3>Danh sách bài viết Blog</h3>
          <?php if (empty($blog_posts)) : ?>
            <p class="muted-note">Chưa có bài viết nào. Hãy viết bài đầu tiên ở trên.</p>
          <?php else : ?>
            <div class="owner-table-wrap">
              <table class="owner-table responsive-table">
                <thead>
                  <tr>
                    <th>Tiêu đề</th>
                    <th>Chuyên mục</th>
                    <th>Ngày đăng</th>
                    <th>Thao tác</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($blog_posts as $bp) :
                      $bp_cats  = get_the_category($bp->ID);
                      $cat_name = !empty($bp_cats) ? $bp_cats[0]->name : 'Tin tức';
                      $cover    = (string) get_post_meta($bp->ID, '_brewista_cover_url', true);
                      ?>
                    <tr data-blog-row="<?php echo (int) $bp->ID; ?>">
                      <td data-label="Tiêu đề"><a href="<?php echo esc_url(get_permalink($bp->ID)); ?>" target="_blank" rel="noopener noreferrer"><strong><?php echo esc_html($bp->post_title); ?></strong></a></td>
                      <td data-label="Chuyên mục"><?php echo esc_html($cat_name); ?></td>
                      <td data-label="Ngày đăng"><?php echo esc_html(get_the_date('d/m/Y', $bp->ID)); ?></td>
                      <td class="row-actions" data-label="Thao tác">
                        <button type="button" class="btn sm light js-edit-blog"
                          data-blog="<?php echo esc_attr(wp_json_encode([
                              'id'        => $bp->ID,
                              'title'     => $bp->post_title,
                              'category'  => $cat_name,
                              'excerpt'   => $bp->post_excerpt,
                              'content'   => $bp->post_content,
                              'cover_url' => $cover,
                          ])); ?>">Sửa</button>
                        <button type="button" class="btn sm danger js-delete-blog" data-id="<?php echo (int) $bp->ID; ?>">Xóa</button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- TAB 3: CUSTOMER ORDERS -->
      <div class="owner-panel" id="opanel-orders" role="tabpanel" aria-labelledby="otab-orders" data-owner-panel="orders" hidden>
        <div class="owner-card">
          <h3>Quản lý đơn hàng của khách</h3>
          <?php if (empty($orders)) : ?>
            <p class="muted-note">Chưa có đơn hàng nào được đặt.</p>
          <?php else : ?>
            <div class="filter-pills owner-order-filters" role="group" aria-label="Lọc trạng thái đơn hàng">
              <button type="button" class="pill active" data-owner-order-filter="all">Tất cả</button>
              <?php foreach ($statuses as $sk => $sv) : ?>
                <button type="button" class="pill" data-owner-order-filter="<?php echo esc_attr($sk); ?>"><?php echo esc_html($sv['label']); ?></button>
              <?php endforeach; ?>
            </div>
            <div class="owner-table-wrap">
              <table class="owner-table responsive-table">
                <thead>
                  <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Sản phẩm</th>
                    <th>Tổng &amp; Thanh toán</th>
                    <th>Trạng thái</th>
                    <th>Cập nhật</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($orders as $op) :
                      $ord     = brewista_format_order($op);
                      $pay_lbl = ($ord['payment_method'] === 'bank') ? 'Chuyển khoản' : 'COD';
                      ?>
                    <tr data-order-row="<?php echo (int) $ord['id']; ?>" data-order-status="<?php echo esc_attr($ord['status']); ?>">
                      <td data-label="Mã đơn">
                        <strong><?php echo esc_html($ord['code']); ?></strong>
                        <div class="sub-txt"><?php echo esc_html($ord['date']); ?></div>
                      </td>
                      <td data-label="Khách hàng">
                        <strong><?php echo esc_html($ord['customer_name']); ?></strong>
                        <div class="sub-txt"><?php echo esc_html($ord['customer_phone']); ?></div>
                        <div class="sub-txt"><?php echo esc_html($ord['address']); ?></div>
                      </td>
                      <td data-label="Sản phẩm">
                        <?php foreach ($ord['items'] as $it) :
                            $grind_txt = !empty($it['grind_label']) ? ' · ' . $it['grind_label'] : '';
                            ?>
                          <div class="sub-txt"><?php echo esc_html($it['name']); ?> (<?php echo esc_html($it['weight'] . $grind_txt); ?>) × <?php echo (int) $it['qty']; ?></div>
                        <?php endforeach; ?>
                        <?php if ($ord['note'] !== '') : ?>
                          <div class="sub-txt"><em>Ghi chú: <?php echo esc_html($ord['note']); ?></em></div>
                        <?php endif; ?>
                      </td>
                      <td data-label="Tổng & Thanh toán">
                        <strong><?php echo esc_html(brewista_format_price($ord['total'])); ?></strong>
                        <div class="sub-txt"><?php echo esc_html($pay_lbl); ?></div>
                      </td>
                      <td data-label="Trạng thái">
                        <select class="order-status-select" aria-label="Trạng thái đơn <?php echo esc_attr($ord['code']); ?>">
                          <?php foreach ($statuses as $sk => $sv) : ?>
                            <option value="<?php echo esc_attr($sk); ?>" <?php selected($ord['status'], $sk); ?>><?php echo esc_html($sv['label']); ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                      <td data-label="Cập nhật">
                        <button type="button" class="btn sm js-update-order" data-id="<?php echo (int) $ord['id']; ?>">Cập nhật</button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- TAB 5: COUPON MANAGER -->
      <div class="owner-panel" id="opanel-coupons" role="tabpanel" aria-labelledby="otab-coupons" data-owner-panel="coupons" hidden>
        <div class="owner-card">
          <h3 id="owner-coupon-form-title">Tạo mã giảm giá mới</h3>
          <form id="owner-coupon-form" novalidate>
            <input type="hidden" name="coupon_id" id="oc-id" value="0">
            <div class="form-grid">
              <label for="oc-code">
                <span>Mã giảm giá *</span>
                <input type="text" name="code" id="oc-code" class="oc-code-input" placeholder="VD: MEDBREW15, CAFE20K" autocomplete="off" autocapitalize="characters" spellcheck="false" required>
              </label>
              <label for="oc-type">
                <span>Loại giảm giá *</span>
                <select name="discount_type" id="oc-type" required>
                  <option value="percent">Giảm theo phần trăm (%)</option>
                  <option value="fixed_cart">Giảm số tiền cố định (VNĐ)</option>
                </select>
              </label>
              <label for="oc-amount">
                <span>Mức giảm *</span>
                <input type="number" name="amount" id="oc-amount" min="1" step="any" inputmode="decimal" placeholder="10 hoặc 20000" required>
              </label>
              <label for="oc-min">
                <span>Đơn hàng tối thiểu (VNĐ)</span>
                <input type="number" name="min_amount" id="oc-min" min="0" step="1000" inputmode="numeric" value="0" placeholder="0 (Không giới hạn)">
              </label>
              <label for="oc-expiry">
                <span>Ngày hết hạn</span>
                <input type="date" name="expiry_date" id="oc-expiry">
              </label>
              <label for="oc-desc">
                <span>Mô tả ngắn</span>
                <input type="text" name="description" id="oc-desc" placeholder="VD: Giảm 15% cho khách mua hạt rang mộc">
              </label>
            </div>
            <div class="owner-actions">
              <button type="submit" class="btn" id="oc-submit-btn">Tạo mã giảm giá</button>
              <button type="button" class="btn light" id="oc-reset-btn" style="display:none">Hủy sửa</button>
              <span class="form-msg" id="oc-msg" role="status" aria-live="polite"></span>
            </div>
          </form>
        </div>

        <div class="owner-card">
          <h3>Danh sách mã giảm giá</h3>
          <?php if (empty($coupons)) : ?>
            <p class="muted-note">Chưa có mã giảm giá nào. Bạn có thể tạo mã đầu tiên ở biểu mẫu phía trên.</p>
          <?php else : ?>
            <div class="owner-table-wrap">
              <table class="owner-table responsive-table">
                <thead>
                  <tr>
                    <th>Mã giảm giá</th>
                    <th>Mức giảm</th>
                    <th>Đơn tối thiểu</th>
                    <th>Hạn dùng</th>
                    <th>Lượt dùng</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($coupons as $cp) :
                      $cp_id         = isset($cp['id']) ? (int) $cp['id'] : 0;
                      $cp_code       = isset($cp['code']) ? (string) $cp['code'] : '';
                      $cp_type       = (isset($cp['discount_type']) && $cp['discount_type'] === 'fixed_cart') ? 'fixed_cart' : 'percent';
                      $cp_amount     = isset($cp['amount']) ? (float) $cp['amount'] : 0;
                      $cp_min        = isset($cp['min_amount']) ? (float) $cp['min_amount'] : 0;
                      $cp_expiry_raw = isset($cp['expiry_date']) ? trim((string) $cp['expiry_date']) : '';
                      $cp_desc       = isset($cp['description']) ? (string) $cp['description'] : '';
                      $cp_usage      = isset($cp['usage_count']) ? (int) $cp['usage_count'] : 0;
                      $cp_status     = (isset($cp['status']) && $cp['status'] === 'draft') ? 'draft' : 'publish';
                      $is_active     = ($cp_status === 'publish');

                      if ($cp_type === 'percent') {
                          $amount_display = rtrim(rtrim(number_format($cp_amount, 2, '.', ''), '0'), '.') . '%';
                      } else {
                          $amount_display = number_format($cp_amount, 0, ',', '.') . 'đ';
                      }

                      $min_display = $cp_min > 0 ? number_format($cp_min, 0, ',', '.') . 'đ' : 'Không giới hạn';

                      $expiry_display = 'Không hết hạn';
                      if ($cp_expiry_raw !== '') {
                          $dt = DateTime::createFromFormat('Y-m-d', $cp_expiry_raw);
                          $expiry_display = $dt ? $dt->format('d/m/Y') : $cp_expiry_raw;
                      }
                      ?>
                    <tr data-coupon-row="<?php echo $cp_id; ?>" data-coupon-status="<?php echo esc_attr($cp_status); ?>">
                      <td data-label="Mã giảm giá">
                        <div class="coupon-code-cell">
                          <span class="coupon-code-pill"><?php echo esc_html($cp_code); ?></span>
                          <?php if ($cp_desc !== '') : ?>
                            <div class="sub-txt"><?php echo esc_html($cp_desc); ?></div>
                          <?php endif; ?>
                        </div>
                      </td>
                      <td data-label="Mức giảm"><strong><?php echo esc_html($amount_display); ?></strong></td>
                      <td data-label="Đơn tối thiểu"><?php echo esc_html($min_display); ?></td>
                      <td data-label="Hạn dùng"><?php echo esc_html($expiry_display); ?></td>
                      <td data-label="Lượt dùng"><?php echo esc_html((string) $cp_usage); ?></td>
                      <td data-label="Trạng thái">
                        <span class="coupon-status-badge <?php echo $is_active ? 'is-active' : 'is-paused'; ?>"><?php echo esc_html($is_active ? 'Đang hoạt động' : 'Tạm tắt'); ?></span>
                      </td>
                      <td class="row-actions" data-label="Thao tác">
                        <button type="button" class="btn sm light js-edit-coupon"
                          data-coupon="<?php echo esc_attr(wp_json_encode([
                              'id'            => $cp_id,
                              'code'          => $cp_code,
                              'discount_type' => $cp_type,
                              'amount'        => $cp_amount,
                              'min_amount'    => $cp_min,
                              'expiry_date'   => $cp_expiry_raw,
                              'description'   => $cp_desc,
                          ])); ?>">Sửa</button>
                        <button type="button" class="btn sm light js-toggle-coupon" data-id="<?php echo $cp_id; ?>"><?php echo esc_html($is_active ? 'Tạm tắt' : 'Bật lại'); ?></button>
                        <button type="button" class="btn sm danger js-delete-coupon" data-id="<?php echo $cp_id; ?>">Xóa</button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php
}
