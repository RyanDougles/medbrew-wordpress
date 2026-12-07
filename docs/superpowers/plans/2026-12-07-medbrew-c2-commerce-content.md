# MedBrew C2 Commerce and Content Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Sửa dữ liệu bán hàng có xác nhận, kiểm checkout/coupon/thanh toán và bổ sung nội dung đạt ≥20 bài published thực.
**Architecture:** Kiểm nguồn dữ liệu thật trước; chuẩn bị manifest và công cụ dry-run, C0 mới ghi staging/live. Giữ gói 5 bài và importer hiện có; bài bổ sung qua công cụ CLI rõ ràng, không tự publish khi mở wp-admin.
**Tech Stack:** PHP 7.4+, WooCommerce và Brewista hiện có, WP-CLI, JSON, PHP fixture tests.
**Spec:** [Nguồn](../specs/2026-12-07-medbrew-source.md), [master](2026-12-07-medbrew-parallel-master.md).

## Global Constraints

Kế thừa master. “150.000₫ – 350.000₫” là khoảng đề bài, không phải bảng giá thật. Chưa có SKU/trọng lượng/ID/giá được xác nhận thì không áp dụng. Không sửa UI/templates của C1, provider C3 hoặc DB dùng chung. Draft không được tính published.

## Review Focus

ID Woo và CPT trùng số; chạy import lại; input giá giả từ trình duyệt; coupon bị bypass; DB đã thay đổi từ lúc dry-run; gói blog tự publish qua admin_init; bài/ảnh thiếu nguồn. Test đúng các trường hợp này.

---

## File map và interface

Modify trong `wp-content/themes/brewista/`: `inc/catalog.php`, `inc/ajax-handlers.php`, `inc/product-validation.php`, `inc/inventory.php` chỉ khi regression chứng minh cần; `inc/blog-content.php`, `tools/site-maintenance.php`, `content/san-pham.json`, `content/SAN-PHAM.md`, `content/blog-posts.json`, `content/blog-drafts-a.json`, `content/blog-drafts-b.json`, `content/BLOG.md`; tests `product-validation-test.php`, `inventory-test.php`, `site-maintenance-test.php`, `blog-content-test.php`.
Create trong theme: `inc/commerce-maintenance.php`, `tools/medbrew-commerce.php`, `tools/medbrew-content.php`, `tests/commerce-maintenance-test.php`, `tests/content-import-test.php`, `content/blog-additions.json`.
Create `docs/commerce/{PRODUCT_CHANGES,CHECKOUT_TESTS,CONTENT_INDEX,SITE_CHANGES}.md` và `site-changes.example.json` cùng thư mục. JSON ví dụ không chứa dữ liệu khách hay giá được giả là thật.

- Consumes RUN_CONTEXT, giá/thông tin quán đã xác nhận, bản đếm published từ DB và `brewista_get_products($limit=-1)`/`brewista_product_json($p)` hiện có.
- Produces `medbrew_commerce_build_plan(array $manifest)` → array thay đổi hoặc WP_Error; `medbrew_commerce_apply(array $plan)` → true hoặc WP_Error. PHPDoc, không dùng union syntax PHP8. Manifest thực lưu riêng ngoài Git nếu chứa cấu hình riêng.
- Mỗi sản phẩm: `{id:int, source:woocommerce|brewista, sku:string, weight_label:string, old_title:string, new_title:string, old_price:string, new_price:string}`; ID positive, giá VND dạng số nguyên dương trong khoảng đã chốt, so khớp `before` trước ghi. Culi999 đổi thành “Cà phê Culi rang mộc” chỉ khi chủ shop xác nhận đúng sản phẩm.
- CLI `wp --skip-themes eval-file wp-content/themes/brewista/tools/medbrew-commerce.php -- --manifest=<absolute-path> [--apply]`; dry-run mặc định, thiếu manifest/ID/source sai phải fail không ghi. Content CLI tương tự `tools/medbrew-content.php -- --apply`, dùng pack cố định trong theme, mặc định chỉ xuất kế hoạch.

### Task 1: Dữ liệu, checkout và thay đổi site có thể kiểm tra

**Files:** commerce-maintenance module/CLI/test, SITE_CHANGES/PRODUCT_CHANGES/CHECKOUT_TESTS và các catalog/AJAX/product/inventory/site-maintenance files trong file map nếu test yêu cầu.
**Interfaces:** Consumes manifest đã xác nhận; produces build_plan/apply và dry-run CLI ở trên, các thay đổi site chỉ để C0 áp dụng.

- [ ] **Step 1:** Viết `tests/commerce-maintenance-test.php` với WP/Woo fixture: source/ID sai hoặc giá thiếu → lỗi và 0 write; dry-run → 0 write; mapping đủ 4 SKU đã xác nhận → đúng 4 thay đổi; apply lần 2 không đổi; before lệch → lỗi không ghi. Thêm vào product/inventory test: giá client=1 không đổi server total; coupon MEDBREW10 =10%, giới hạn theo cấu hình, không cộng hai lần; COD/VietQR được allowlist, payment lạ bị từ chối và không tạo đơn/giảm kho. Không sửa inventory nếu test hiện có đã đáp ứng.

  Ca `invalid_source_performs_zero_writes`, fixture DB ghi mọi write vào `$GLOBALS['writes']`:

  ```php
  $result = medbrew_commerce_build_plan([['id'=>123, 'source'=>'unknown']]);
  if (!is_wp_error($result) || $GLOBALS['writes'] !== []) {
      throw new RuntimeException('Invalid source did not fail without writes');
  }
  ```
- [ ] **Step 2:** Run từng PHP test Task 1; expected failure ở chức năng mới và giữ bằng chứng baseline cho phần cũ. Runtime thiếu → NOT_RUN.
- [ ] **Step 3:** Audit và ghi rõ nguồn giá/order frontend thực tế. Implement signatures/CLI trên, tái sử dụng công cụ bảo trì hiện có ở nơi phù hợp. Nếu checkout là Brewista CPT thì nối coupon/gateway vào đường đó với tính toán server; không coi Woo option sẵn là bằng chứng coupon dùng được. COD và VietQR/chuyển khoản là phương thức thử, không đánh dấu paid từ lời báo client; chỉ tạo đơn test staging, không chuyển tiền thật.
- [ ] **Step 4:** Chốt `SITE_CHANGES.md` theo schema master: coming-soon=no, blog_public=1, permalink `/%postname%/`, coupon, payment và contact fields. C0 kiểm backup/quyền rồi áp dụng; before/rollback từng thay đổi phải có. Không chạy write commands từ C2. Ghi test mong đợi: URL cũ redirect đúng, order endpoints không 404, coupon đúng tổng, đơn không trùng khi retry, kho trừ đúng.
- [ ] **Step 5:** Run `php` cho commerce/product/inventory/site-maintenance tests → exit 0 và lint files đổi. C0 chạy staging checkout cả guest/login (nếu policy yêu cầu login thì redirect đúng), COD/VietQR và coupon, xác nhận 4 giá hiển thị/đơn đúng; ghi order ID test đã che. Commit phần code/data đã sạch hoặc patch và report phần chưa chạy.

### Task 2: Nội dung ≥20 bài có nguồn và không tự ghi ngầm

**Files:** blog-content module/test, additions pack, content CLI/test và CONTENT_INDEX/BLOG trong file map.

**Interfaces:** Additions pack giữ trường gốc `key,slug,title,excerpt,category,content_html`, bổ sung `sources:[URL]`, `image_source:string|null`, `image_license:string|null`; `null` = chưa chọn ảnh, không tự suy giấy phép. Produces manifest URL/status/nguồn của bài thực tế, không suy published từ JSON.

- [ ] **Step 1:** Viết `tests/content-import-test.php`; assertions: slug/key trùng hoặc placeholder lạ → 0 write; dry-run → 0 write; apply → draft; lần 2 không thêm trùng; marker giữ được khi đổi slug; không ghi đè bài chỉnh tay/draft/trash. Sửa blog-content-test thêm `admin_init` không tạo/publish mới và gói 5 bài vẫn validate/không bị nhân đôi.

  Ca `admin_init_never_publishes` dùng hooks fixture lưu callback qua stub add_action, rồi dispatch như WordPress:

  ```php
  foreach ($GLOBALS['hooks']['admin_init'] ?? [] as $callback) { $callback(); }
  if ($GLOBALS['blog_posts'] !== []) { throw new RuntimeException('Admin visit wrote blog posts'); }
  ```
- [ ] **Step 2:** Run 2 test → fail cho write ngầm/additions CLI còn thiếu. Test `blog-content-test.php` có thể tạm sửa pack fixture: chạy tuần tự trong checkout riêng, không cùng checkout chat khác.
- [ ] **Step 3:** Bỏ auto-write hook `admin_init` khỏi importer gốc, giữ API đọc/validate; CLI mới gọi nhập có chủ đích, mặc định draft. Kiểm số published `post` thực trước, tái dùng draft hiện có, chỉ bổ sung phần thiếu `max(0,20-published_count)`, tránh trùng chủ đề. Fact-check từng thông số và ảnh bằng nguồn kiểm thực lúc viết; chưa có bằng chứng thì sửa/bỏ claim hoặc bỏ ảnh, không dùng ảnh thiếu quyền. C0 chọn publish sau review.
- [ ] **Step 4:** Run importer tests và PHP lint → exit 0. Sau C0 import/review/publish staging/live theo quyền, xuất CONTENT_INDEX có ID, slug, URL, status, category, nguồn/ảnh và thời điểm; đạt ≥20 **published** mới đóng yêu cầu số lượng. C1 sở hữu search/categories/related UI; gửi dữ liệu test cần thiết qua C0.
- [ ] **Step 5:** Commit/patch Task 2, hoàn thành report C2 với manifest cần C0 áp dụng, code-notes và các gate dữ liệu. Không tự publish để làm đủ số hoặc bịa PageSpeed/GSC.
