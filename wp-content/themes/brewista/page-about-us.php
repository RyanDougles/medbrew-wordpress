<?php
/**
 * Template Name: Brewista About Us
 */
get_header();
$shop_url = brewista_page_url('shop');
$menu_url = brewista_page_url('menu');
?>
<main id="main-content" class="wrap section-page">
  <?php brewista_render_breadcrumbs([['label' => 'Về chúng tôi']]); ?>

  <div class="page-hero">
    <div class="page-hero-copy">
      <p class="eyebrow">Câu chuyện &amp; Tâm huyết</p>
      <h1>Về <?php bloginfo('name'); ?></h1>
      <p class="lead">Hành trình từ những nông trại cà phê cao nguyên đến tách cà phê trọn vẹn hương vị mỗi sáng của bạn.</p>
    </div>
    <div class="page-hero-actions">
      <a class="btn" href="<?php echo esc_url($shop_url); ?>">Khám phá sản phẩm</a>
    </div>
  </div>

  <section class="about-split" id="story">
    <div class="about-copy">
      <h2>Câu chuyện thương hiệu</h2>
      <p>Chúng tôi bắt đầu với một niềm tin giản dị: cà phê ngon không cần quá cầu kỳ, nhưng nhất định phải trung thực với nguồn gốc hạt và sự tỉ mỉ trong từng mẻ rang.</p>
      <p>Tại <?php bloginfo('name'); ?>, mỗi lô hạt Arabica Cầu Đất hay Robusta Đắk Lắk đều được tuyển chọn thủ công, loại bỏ hạt lỗi và rang theo hồ sơ nhiệt riêng để giữ trọn vị ngọt tự nhiên và hương thơm đặc trưng.</p>
    </div>
    <div class="about-visual">
      <?php echo brewista_art('cup'); ?>
    </div>
  </section>

  <section class="why" id="sourcing">
    <h2>Giá trị cốt lõi</h2>
    <div class="why-g">
      <div><?php echo brewista_icon('award'); ?><b>100% Hạt Tuyển Chọn</b>Thu hái chín mọng từ các vùng trồng đạt chuẩn tại Việt Nam và thế giới.</div>
      <div><?php echo brewista_icon('flame'); ?><b>Rang Mới Mỗi Tuần</b>Hạt được rang theo từng mẻ nhỏ, đảm bảo độ tươi và hương thơm tối đa.</div>
      <div><?php echo brewista_icon('heart'); ?><b>Canh Tác Bền Vững</b>Hợp tác trực tiếp cùng nông hộ, đảm bảo thu nhập công bằng và bảo vệ môi trường.</div>
      <div><?php echo brewista_icon('smile'); ?><b>Tư Vấn Tận Tâm</b>Hỗ trợ chọn hạt, mức xay phù hợp cho phin, máy espresso hay pour-over.</div>
    </div>
  </section>

  <section class="about-cta">
    <h2>Sẵn sàng cho tách cà phê hoàn hảo?</h2>
    <p>Xem thực đơn tại quán hoặc đặt mua hạt cà phê rang mộc giao tận nơi.</p>
    <div class="hero-ctas" style="justify-content:center">
      <a class="btn" href="<?php echo esc_url($shop_url); ?>">Đặt mua hạt cà phê</a>
      <a class="btn light" href="<?php echo esc_url($menu_url); ?>">Xem Menu quán</a>
    </div>
  </section>
</main>
<?php get_footer(); ?>
