# MedBrew C1 Theme Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Hoàn thiện liên hệ, footer, blog và responsive mà không làm hỏng giỏ hàng/tài khoản.
**Architecture:** Tái sử dụng theme hiện có; form liên hệ dùng admin-post phía server. C3 tự render widget qua wp_footer nên C1 không nhúng chatbot vào theme.
**Tech Stack:** PHP tương thích 7.4, WordPress hooks, CSS/JS hiện có, PHP fixtures và Node/Playwright.
**Spec:** [Nguồn](../specs/2026-12-07-medbrew-source.md), [master và hợp đồng bắt buộc](2026-12-07-medbrew-parallel-master.md).

## Global Constraints

Kế thừa toàn bộ Global Constraints, schema report và ownership của master; đọc RUN_CONTEXT/contracts trước sửa. Không sửa catalog/AJAX nghiệp vụ, blog importer, plugin, DB hoặc server. `array|WP_Error` dưới đây là PHPDoc.

## Review Focus

Form guest/login phải gửi được tin; email lỗi không báo thành công. Blog >24 bài vẫn tìm/lọc được. Mobile/menu/modal và checkout không regression. Social chưa cấu hình không trỏ tài khoản giả. Theme chạy được khi medbrew-core tắt.

---

## File map và interface

Create trong `wp-content/themes/brewista/`: `inc/contact.php`, `inc/blog-query.php`, `tests/contact-test.php`, `tests/blog-template-test.php`.
Modify trong cùng theme: `functions.php` (require contact/blog-query modules), `page-dia-chi.php`, `footer.php`, `page-blog.php`, `single.php`, `search.php`, `header.php`, `front-page.php`, `style.css`, `assets/main.js`, `inc/seo.php`, `tests/seo-test.php`, `tests/ui-template-test.php`, `tests/frontend-regressions.cjs`.

Chỉ sửa header/front-page/search nếu có ca lỗi từ audit. Chỉ sửa inc/seo.php cho canonical blog; không chỉnh các `inc/*` ngoài danh sách. Thiếu file cần sửa thì đề nghị C0 chuyển ownership trước.

- Consumes `brewista_opt()`, `brewista_page_url()`, WordPress mail/nonces; option `medbrew_core_settings` với `facebook_url`, `zalo_url` do C3 định nghĩa.
- Produces `brewista_contact_validate(array $input)` → normalized `{name,email,message}` hoặc `WP_Error`; `brewista_contact_send(array $input)` → `true|WP_Error`; `brewista_handle_contact(): void`, đăng ký cả `admin_post_brewista_contact` và `admin_post_nopriv_brewista_contact`.
- Form action `admin-post.php`, hidden `action=brewista_contact`, nonce action `brewista_contact`, honeypot `website`. Redirect chỉ mang mã `contact=sent|invalid|limited|failed`, không mang nội dung/email.

### Task 1: Form gửi liên hệ và footer đúng dữ liệu

**Files:** contact module/test, functions.php, page-dia-chi.php, footer.php.

- [ ] **Step 1:** Viết fixture PHP độc lập `tests/contact-test.php`, không bootstrap WP/DB thật. Assertions: email sai và message trống trả `WP_Error`; nonce thiếu hoặc honeypot có nội dung không gọi mail; lần thứ 6/300 giây bị giới hạn; `wp_mail=false` trả lỗi; mail thành công trả true; header From cố định phía server, email khách chỉ là Reply-To đã validate. Guest/login dùng cùng kiểm tra; escaping giữ `<script>` thành text, không thực thi.

  Test tên `invalid_email_does_not_send`; fixture spy `wp_mail` ghi vào `$GLOBALS['mail_calls']`:

  ```php
  $result = brewista_contact_send(['name'=>'Lan', 'email'=>'bad-email', 'message'=>'Tư vấn giúp tôi']);
  if (!is_wp_error($result) || $GLOBALS['mail_calls'] !== 0) {
      throw new RuntimeException('Invalid email was accepted or sent');
  }
  ```
- [ ] **Step 2:** Run `php wp-content/themes/brewista/tests/contact-test.php`; expected exit 1 trước triển khai vì handler chưa có. Thiếu PHP ghi BLOCKED, không ghi test đã fail chức năng.
- [ ] **Step 3:** Implement các signature trên. Giới hạn name 100 ký tự, message 10–2000 ký tự; `wp_mail` tới admin email hợp lệ; server rate limit 5 yêu cầu/300 giây, key băm, không lưu nội dung tin vào log. Bổ sung form công khai riêng và giữ form lưu địa chỉ khách hiện có. Footer dùng store fields hiện có; social lấy URL hợp lệ từ option C3 nếu có, bỏ link placeholder khi chưa cấu hình.
- [ ] **Step 4:** Run lại contact test → exit 0, mọi assertion PASS. Staging gửi một tin test tới hộp thư được chỉ định, ghi xác nhận nhận mail, không công bố nội dung/địa chỉ cá nhân. Chỉ test stub PASS chưa chứng minh mail đã được nhận.
- [ ] **Step 5:** Commit riêng các file Task 1 theo quy tắc danh tính trong master; chưa có Git/identity thì bàn giao patch, không tạo commit giả.

### Task 2: Blog đủ khả năng duyệt và UI ổn định

**Files:** inc/blog-query.php, functions.php, page-blog/single/search, inc/seo.php và UI/test trong ownership.
**Interfaces:** Consumes WP post/category/search API; produces `brewista_blog_query_args(array $query): array` đọc GET `blog_q`, `blog_cat`, `blog_page` thành WP_Query args (`s`, `category_name`, `paged`, `post_type=post`, `post_status=publish`, `posts_per_page=12`); `brewista_related_query_args(int $post_id,array $category_ids): array` tối đa 3 bài cùng category, published, trừ ID hiện tại; thiếu category/bài khác thì ẩn section. Không dùng native `s` làm URL form blog vì WordPress sẽ đổi sang search.php.

- [ ] **Step 1:** Thêm fixture `tests/blog-template-test.php`: `brewista_blog_query_args(['blog_q'=>'Bài 25','blog_cat'=>'pha-phin','blog_page'=>2])` có s='Bài 25', category_name='pha-phin', paged=2, posts_per_page=12, post_status='publish'; category không chỉ dựa 24 card đầu; query độc hại được sanitize; related không chứa ID hiện tại/draft. Cập nhật seo-test kiểm canonical/pagination blog không phá cat shop hoặc global s. Trong frontend-regressions thêm ca 360/768/1440px cho contact/blog/widget giả lập, không tràn ngang (`scrollWidth <= innerWidth + 1`), focus/keyboard và không pageerror.

  Ca Node `mobile contact has no horizontal overflow`, dùng helper fixture đang có:

  ```js
  test('mobile contact has no horizontal overflow', async t => {
    const {page, errors} = await fixture(t, '<form class="stack-form"><input type="email"><textarea></textarea><button>Gửi liên hệ</button></form>', {width:360});
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), true);
    assert.deepEqual(errors, []);
  });
  ```
- [ ] **Step 2:** Run `php wp-content/themes/brewista/tests/blog-template-test.php` và Node regression; expected fail đúng ca còn thiếu trước sửa. Ghi rõ phụ thuộc Playwright/Chrome nếu chưa sẵn.
- [ ] **Step 3:** Implement 2 query helpers và require từ functions.php, WP_Query có pagination/filter phía server, category list từ taxonomy đầy đủ; giữ JS filter chỉ hỗ trợ UI, không che kết quả search server. Thêm related section trong single.php, canonical phù hợp trong inc/seo.php. Sửa CSS/JS đúng lỗi được tái hiện, giữ tokens, modal/toast và window.brewistaData hiện tại; không thiết kế lại toàn theme hoặc sửa luồng tính giá C2.
- [ ] **Step 4:** Run hai PHP test mới, `php wp-content/themes/brewista/tests/ui-template-test.php`, `php wp-content/themes/brewista/tests/seo-test.php`, `node --check wp-content/themes/brewista/assets/main.js`, `node wp-content/themes/brewista/tests/frontend-regressions.cjs`; expected exit 0. PHP lint từng file PHP đổi bằng `php -l <file>`. Staging có 25 posts: tìm/lọc đúng bài thứ 25 qua blog params, pagination không 404, global search vẫn dùng s; mở /dia-chi/, bài đơn, shop/cart/account ở 3 kích thước; thử plugin C3 tắt/bật.
- [ ] **Step 5:** Commit Task 2, lưu report C1 theo master với ảnh đã che, code-notes, kết quả fixture/staging tách biệt; trả về C0. Không viết PROGRESS hay CODE_EXPLANATION chung.
