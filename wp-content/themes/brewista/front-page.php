<?php
get_header();
$shop_url = brewista_page_url('shop');
$menu_url = brewista_page_url('menu');
$blog_url = brewista_page_url('blog');
$products = brewista_products();
$collection_products = brewista_get_products(-1);
$collection_counts = array_count_values(array_column($collection_products, 'category'));
$is_owner = current_user_can('manage_options');

if (function_exists('brewista_hero_slides')) {
    $slides = brewista_hero_slides();
} else {
    $slides = [
        [
            'eyebrow'   => 'Cà phê ngon. Ngày trọn vẹn.',
            'title'     => (string) brewista_opt('hero_title'),
            'text'      => (string) brewista_opt('hero_text'),
            'image'     => esc_url_raw((string) brewista_opt('hero_image')),
            'art'       => 'cup',
            'cta_label' => 'Mua hạt ngay',
            'cta_url'   => $shop_url,
        ],
        [
            'eyebrow'   => 'Rang mộc thủ công mỗi tuần',
            'title'     => "Hương Vị\nPhin Việt\nĐậm Đà Nguyên Bản",
            'text'      => 'Tuyển chọn hạt Robusta & Culi rang mộc, giữ trọn hậu vị socola đen và hương thơm nồng nàn.',
            'image'     => '',
            'art'       => 'bag',
            'cta_label' => 'Khám phá hạt rang',
            'cta_url'   => $shop_url,
        ],
        [
            'eyebrow'   => 'Thức uống & Pha chế tại quán',
            'title'     => "Cold Brew\nỦ Lạnh 18 Giờ\nThanh Mát Mỗi Ngày",
            'text'      => 'Chiết xuất chậm từ hạt Arabica Cầu Đất, giảm vị chua gắt và bừng sáng nốt hương trái cây.',
            'image'     => '',
            'art'       => 'glass',
            'cta_label' => 'Xem Thực đơn',
            'cta_url'   => $menu_url,
        ],
    ];
}

// Pick representative product images for the 3-col "Cửa hàng tại nhà" cards when available.
$cat_images = ['arabica' => '', 'robusta' => '', 'blend' => ''];
$cat_products = [];
foreach ($collection_products as $prod) {
    $c = isset($prod['category']) ? (string) $prod['category'] : '';
    if ($c !== '' && isset($cat_images[$c]) && $cat_images[$c] === '' && !empty($prod['image_url'])) {
        $cat_images[$c] = (string) $prod['image_url'];
        $cat_products[$c] = $prod;
    }
}
?>
<main id="main-content">

<section class="hero" id="hero-carousel" aria-label="Nổi bật tại MedBrew">
  <?php foreach ($slides as $idx => $slide) :
      $is_active = ($idx === 0);
      $art_type  = !empty($slide['art']) ? (string) $slide['art'] : 'cup';
      $cta_url   = !empty($slide['cta_url']) ? (string) $slide['cta_url'] : $shop_url;
      $cta_label = !empty($slide['cta_label']) ? (string) $slide['cta_label'] : 'Khám phá ngay';
      ?>
    <div class="hero-slide<?php echo $is_active ? ' active' : ''; ?>" data-slide-index="<?php echo (int) $idx; ?>" aria-hidden="<?php echo $is_active ? 'false' : 'true'; ?>" <?php echo $is_active ? '' : 'inert'; ?>>
      <div class="wrap hero-in">
        <div class="hero-copy">
          <?php if (!empty($slide['eyebrow'])) : ?>
            <p class="eyebrow rise" style="--d:1"><?php echo esc_html($slide['eyebrow']); ?></p>
          <?php endif; ?>
          <?php if ($idx === 0) : ?>
            <h1 class="rise" style="--d:2"><?php echo nl2br(esc_html($slide['title'])); ?></h1>
          <?php else : ?>
            <h2 class="hero-slide-title rise" style="--d:2"><?php echo nl2br(esc_html($slide['title'])); ?></h2>
          <?php endif; ?>
          <p class="lead rise" style="--d:3"><?php echo esc_html($slide['text']); ?></p>
          <div class="hero-ctas rise" style="--d:4">
            <a class="btn" href="<?php echo esc_url($cta_url); ?>"><?php echo esc_html($cta_label); ?></a>
            <a class="btn outline" href="<?php echo esc_url($idx === 2 ? $shop_url : $menu_url); ?>">
              <?php echo $idx === 2 ? 'Mua hạt tại nhà' : 'Xem Thực đơn'; ?>
            </a>
          </div>
        </div>
        <?php
        $theme_uri = get_template_directory_uri();
        $hero_img  = !empty($slide['image']) ? (string) $slide['image'] : '';
        if ($hero_img === '') {
            if ($idx === 0) {
                $hero_img = $theme_uri . '/assets/hero-phin.webp';
            } elseif ($idx === 2) {
                $hero_img = $theme_uri . '/assets/menu-coldbrew.webp';
            }
        }
        $is_cup_slide = ($hero_img === '' && $idx === 1);
        ?>
        <div class="hero-art rise<?php echo $is_cup_slide ? ' hero-art--cup' : ' hero-art--photo'; ?>" style="--d:2">
          <div class="par">
            <?php if ($hero_img !== '') : ?>
              <img src="<?php echo esc_url($hero_img); ?>" alt="<?php echo esc_attr(wp_strip_all_tags($slide['title'])); ?>" width="960" height="720" <?php echo $idx === 0 ? 'loading="eager" fetchpriority="high"' : 'loading="lazy" decoding="async"'; ?>>
            <?php else : ?>
              <?php echo brewista_art($is_cup_slide ? 'cup' : $art_type); ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (count($slides) > 1) : ?>
    <button type="button" class="hero-arrow prev" data-hero-dir="prev" aria-label="Slide trước"><?php echo brewista_icon('left'); ?></button>
    <button type="button" class="hero-arrow next" data-hero-dir="next" aria-label="Slide tiếp theo"><?php echo brewista_icon('right'); ?></button>
    <div class="hero-dots" role="group" aria-label="Chọn slide nổi bật">
      <?php foreach ($slides as $idx => $slide) : ?>
        <button type="button" class="hero-dot<?php echo $idx === 0 ? ' active' : ''; ?>" data-hero-dot="<?php echo (int) $idx; ?>" aria-label="Slide <?php echo (int) ($idx + 1); ?>" aria-pressed="<?php echo $idx === 0 ? 'true' : 'false'; ?>"></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php
if (function_exists('brewista_section_band')) {
    echo brewista_section_band('Rang mộc nguyên bản', 'Cửa hàng tại nhà');
} else {
    ?>
  <div class="section-band">
    <svg class="section-band-watermark" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19c0-9 5-14 15-14 0 10-5 15-14 15" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M5 19 13 11" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
    <div class="wrap section-band-in">
      <p class="eyebrow">Rang mộc nguyên bản</p>
      <h2>Cửa hàng tại nhà</h2>
    </div>
  </div>
    <?php
}
?>

<section class="wrap">
  <div class="shop-home-grid">
    <?php
    $theme_uri = get_template_directory_uri();
    $home_collections = [
        [
            'title' => 'Arabica Cầu Đất',
            'desc'  => 'Vùng cao Lâm Đồng · Độ cao 1600m. Hương hoa quả, chocolate và hậu vị thanh tao cho Pour Over & Espresso.',
            'url'   => add_query_arg('cat', 'arabica', $shop_url),
            'cta'   => 'Mua Arabica',
            'img'   => $theme_uri . '/assets/prod-arabica-caudat.webp',
            'color' => '#4A2A14',
        ],
        [
            'title' => 'Robusta & Phin Việt',
            'desc'  => 'Gu truyền thống đậm đà, rang mộc mộc mạc cùng hương khói nhẹ chuẩn bản sắc cà phê phin Việt Nam.',
            'url'   => add_query_arg('cat', 'robusta', $shop_url),
            'cta'   => 'Mua Robusta',
            'img'   => $theme_uri . '/assets/prod-robusta-phinviet.webp',
            'color' => '#2A2522',
        ],
        [
            'title' => 'Gu Đậm · Rang Củi Thủ Công',
            'desc'  => 'Robusta Rang Đậm cho Phin & Espresso (Batch No. 04) — đắng đượm, đậm đà và hậu ngọt kéo dài.',
            'url'   => add_query_arg('cat', 'blend', $shop_url),
            'cta'   => 'Khám phá Gu Đậm',
            'img'   => $theme_uri . '/assets/prod-gu-dam.webp',
            'color' => '#936B2C',
        ],
    ];
    foreach ($home_collections as $idx => $col) :
        ?>
      <article class="home-promo-card reveal" style="--d:<?php echo (int) $idx; ?>">
        <div class="home-promo-media">
          <img src="<?php echo esc_url($col['img']); ?>" alt="<?php echo esc_attr($col['title']); ?>" width="720" height="720" loading="lazy" decoding="async">
        </div>
        <div class="home-promo-body">
          <h3><?php echo esc_html($col['title']); ?></h3>
          <p><?php echo esc_html($col['desc']); ?></p>
          <a class="btn" href="<?php echo esc_url($col['url']); ?>"><?php echo esc_html($col['cta']); ?></a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <div class="section-hairline-cta">
    <a class="btn outline" href="<?php echo esc_url($shop_url); ?>">Xem tất cả sản phẩm</a>
  </div>
</section>

<section class="wrap" id="best-sellers">
  <div class="sec-hd reveal"><h2>Hạt cà phê nổi bật</h2><a class="all" href="<?php echo esc_url($shop_url); ?>">Xem tất cả</a></div>
  <?php if (empty($products) && !$is_owner) : ?>
    <?php echo brewista_render_customer_empty_state('home'); ?>
  <?php else : ?>
    <div class="car reveal">
      <button type="button" class="arrow prev" data-dir="prev" aria-label="Sản phẩm trước"><?php echo brewista_icon('left'); ?></button>
      <div class="track">
        <?php
        $filled = count($products);
        foreach ($products as $p) :
            $p_json = brewista_product_json($p);
            ?>
          <article class="card">
            <div class="card-media">
              <a class="pic js-quick-view" href="<?php echo esc_url($p['url']); ?>" data-product="<?php echo $p_json; ?>" aria-label="Xem nhanh <?php echo esc_attr($p['name']); ?>">
                <?php if (!empty($p['image_url'])) : ?>
                  <?php echo brewista_product_image($p, 'medium_large'); ?>
                <?php else : ?>
                  <?php echo brewista_art('bag'); ?>
                <?php endif; ?>
              </a>
              <div class="card-hover-cta">
                <?php echo brewista_render_product_action($p); ?>
              </div>
            </div>
            <div class="b">
              <span class="badge-cat"><?php echo esc_html($p['category_label']); ?> · <?php echo esc_html($p['weight']); ?></span>
              <h3><a class="js-quick-view" href="<?php echo esc_url($p['url']); ?>" data-product="<?php echo $p_json; ?>"><?php echo esc_html($p['name']); ?></a></h3>
              <div class="price"><?php echo wp_kses_post($p['price_html']); ?></div>
            </div>
          </article>
        <?php endforeach;
        if ($is_owner) {
            for ($slot = $filled; $slot < 4; $slot++) {
                echo brewista_render_empty_product_slot(true);
            }
        }
        ?>
      </div>
      <button type="button" class="arrow next" data-dir="next" aria-label="Sản phẩm tiếp theo"><?php echo brewista_icon('right'); ?></button>
      <div class="car-dots" aria-hidden="true"></div>
    </div>
  <?php endif; ?>
</section>

<?php
if (function_exists('brewista_section_band')) {
    echo brewista_section_band('Thưởng thức tại quầy', 'Thực đơn & Trải nghiệm tại quán');
} else {
    ?>
  <div class="section-band">
    <svg class="section-band-watermark" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19c0-9 5-14 15-14 0 10-5 15-14 15" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M5 19 13 11" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
    <div class="wrap section-band-in">
      <p class="eyebrow">Thưởng thức tại quầy</p>
      <h2>Thực đơn &amp; Trải nghiệm tại quán</h2>
    </div>
  </div>
    <?php
}
?>

<section class="wrap">
  <div class="cafe-orders-grid">
    <?php
    $theme_uri = get_template_directory_uri();
    $cafe_cards = [
        [
            'title' => 'Espresso & Cà phê Máy',
            'desc'  => 'Cappuccino, Latte, Caramel Mocha pha từ hạt rang mới với lớp sữa đánh bọt mịn dày.',
            'url'   => $menu_url . '#espresso',
            'cta'   => 'Xem thực đơn →',
            'img'   => content_url('/uploads/2026/12/cong-thuc-pha-ca-phe-latte-duong-nau-don-gian-ai-cung-lam-duoc-2-1.webp'),
            'art'   => 'cup',
            'color' => '#4A2A14',
        ],
        [
            'title' => 'Cà phê Phin Truyền Thống',
            'desc'  => 'Cà phê Sữa Đá Sài Gòn, Bạc Xỉu và Cà phê Muối chiết xuất chậm đậm đà hương vị Việt.',
            'url'   => $menu_url . '#traditional',
            'cta'   => 'Xem thực đơn →',
            'img'   => $theme_uri . '/assets/hero-phin.webp',
            'art'   => 'bag',
            'color' => '#6B3F1D',
        ],
        [
            'title' => 'Cold Brew & Trà Bánh',
            'desc'  => 'Cold Brew ủ lạnh 18 giờ thanh mát, Pour Over V60 cùng trà trái cây và bánh nướng mỗi ngày.',
            'url'   => $menu_url . '#cold-brew',
            'cta'   => 'Xem thực đơn →',
            'img'   => $theme_uri . '/assets/menu-coldbrew.webp',
            'art'   => 'glass',
            'color' => '#2E1709',
        ],
    ];
    foreach ($cafe_cards as $idx => $cc) : ?>
      <article class="cafe-order-card reveal" style="--d:<?php echo (int) $idx; ?>">
        <div class="cafe-order-media">
          <?php if (!empty($cc['img'])) : ?>
            <img src="<?php echo esc_url($cc['img']); ?>" alt="<?php echo esc_attr($cc['title']); ?>" width="720" height="540" loading="lazy" decoding="async">
          <?php else : ?>
            <?php echo brewista_art($cc['art'], $cc['color']); ?>
          <?php endif; ?>
        </div>
        <div class="cafe-order-body">
          <h3><?php echo esc_html($cc['title']); ?></h3>
          <p><?php echo esc_html($cc['desc']); ?></p>
          <a class="mb-text-link" href="<?php echo esc_url($cc['url']); ?>"><?php echo esc_html($cc['cta']); ?></a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="wrap feat" aria-label="Cam kết dịch vụ MedBrew">
  <?php
  $feat = [
      ['truck', 'Miễn phí giao hàng', brewista_opt('free_ship_label')],
      ['leaf', 'Rang mới mỗi tuần', '100% hạt cà phê tuyển chọn'],
      ['shield', 'Thanh toán an toàn', 'Hỗ trợ COD & Chuyển khoản VietQR'],
      ['headset', 'Tư vấn tận tâm', '07:00 – 22:00 mỗi ngày'],
  ];
  foreach ($feat as $i => $f) : ?>
    <div class="reveal" style="--d:<?php echo (int) $i; ?>"><?php echo brewista_icon($f[0]); ?><b><?php echo esc_html($f[1]); ?></b><span><?php echo esc_html($f[2]); ?></span></div>
  <?php endforeach; ?>
</section>

  <?php
  $recent_posts = get_posts([
      'post_type'      => 'post',
      'post_status'    => 'publish',
      'posts_per_page' => 3,
  ]);
  ?>
<?php if (!empty($recent_posts) || $is_owner) : ?>
<section class="wrap" id="latest-blog">
  <div class="sec-hd reveal"><h2>Góc chia sẻ Cà phê</h2><a class="all" href="<?php echo esc_url($blog_url); ?>">Xem tất cả</a></div>
  <?php if (!empty($recent_posts)) : ?>
    <div class="blog-grid reveal">
      <?php foreach ($recent_posts as $bp) :
          $cover = (string) get_post_meta($bp->ID, '_brewista_cover_url', true);
          if (!$cover && has_post_thumbnail($bp->ID)) {
              $cover = (string) get_the_post_thumbnail_url($bp->ID, 'medium_large');
          }
          ?>
        <article class="blog-card">
          <a class="blog-thumb" href="<?php echo esc_url(get_permalink($bp->ID)); ?>">
            <?php if ($cover) : ?>
              <img src="<?php echo esc_url($cover); ?>" alt="<?php echo esc_attr($bp->post_title); ?>" loading="lazy">
            <?php else : ?>
              <div class="blog-thumb-empty"><?php echo brewista_icon('cup'); ?></div>
            <?php endif; ?>
          </a>
          <div class="blog-body">
            <small class="blog-date"><?php echo esc_html(get_the_date('d/m/Y', $bp->ID)); ?></small>
            <h3><a href="<?php echo esc_url(get_permalink($bp->ID)); ?>"><?php echo esc_html($bp->post_title); ?></a></h3>
            <p><?php echo esc_html(wp_trim_words($bp->post_excerpt ?: wp_strip_all_tags($bp->post_content), 20)); ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php elseif ($is_owner) : ?>
    <div class="blog-grid reveal">
      <?php for ($b = 0; $b < 3; $b++) : ?>
        <div class="blog-card blog-card-empty">
          <div class="blog-thumb-empty"><?php echo brewista_icon('cup'); ?><span>Ô trống bài viết</span></div>
          <div class="blog-body">
            <small class="blog-date">Chưa có bài viết</small>
            <h3>Chưa có bài viết</h3>
            <p>Chủ quán có thể đăng bài viết chia sẻ kiến thức cà phê trong mục Quản lý Blog.</p>
          </div>
        </div>
      <?php endfor; ?>
    </div>
  <?php else : ?>
    <?php echo brewista_render_customer_empty_state('blog'); ?>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="wrap" id="newsletter">
  <div class="news reveal">
    <div><b>Tham gia cộng đồng <?php echo esc_html(get_bloginfo('name')); ?>!</b><small>Nhận thông báo mẻ rang mới, ưu đãi độc quyền và mẹo pha chế tại nhà.</small></div>
    <?php $sc = brewista_opt('newsletter'); if ($sc) : echo do_shortcode($sc); else : ?>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="brewista_subscribe">
        <?php wp_nonce_field('brewista_subscribe_nonce', 'brewista_sub_nonce'); ?>
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <label class="screen-reader-text" for="newsletter-email">Email nhận bản tin</label>
        <input type="email" id="newsletter-email" name="email" placeholder="Nhập email của bạn" required autocomplete="email">
        <button class="btn" type="submit">Đăng ký</button>
      </form>
    <?php endif; ?>
    <?php if (isset($_GET['sub'])) : ?>
      <p class="note" role="status"><?php echo (int) $_GET['sub'] ? 'Cảm ơn bạn đã đăng ký nhận tin!' : 'Không thể gửi đăng ký lúc này hoặc email không hợp lệ, vui lòng thử lại.'; ?></p>
    <?php endif; ?>
  </div>
</section>

</main>
<?php get_footer(); ?>
