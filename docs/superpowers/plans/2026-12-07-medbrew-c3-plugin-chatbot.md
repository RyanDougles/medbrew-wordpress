# MedBrew C3 Plugin and Chatbot Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Tạo medbrew-core có nút Zalo/Facebook và chatbot tư vấn cà phê với key phía server.
**Architecture:** Plugin độc lập render qua wp_footer, dùng Settings API và AJAX; chọn Gemini làm provider đầu tiên, không xây thêm Ollama nếu chưa được yêu cầu. Lớp provider tách để test không gọi mạng.
**Tech Stack:** PHP 7.4+, WordPress Settings/HTTP/AJAX APIs, JS/CSS riêng, PHP fixtures.
**Spec:** [Nguồn](../specs/2026-12-07-medbrew-source.md), [master](2026-12-07-medbrew-parallel-master.md).

## Global Constraints

Kế thừa master. Chỉ ghi `wp-content/plugins/medbrew-core/**` và report/evidence C3. Không sửa theme hay lưu key trong Git/HTML/JS/log. Chỉ C0 kích hoạt/cấu hình môi trường chung. Đọc skill security-review lúc triển khai; xác minh tài liệu provider hiện hành lúc đó.

## Review Focus

Nonce public không thay rate limit; không cho public request đổi provider URL; account thường không lưu settings; HTTP 429/timeout/JSON lỗi không lộ key; phản hồi HTML không thành XSS; chatbot không biết tồn kho/giá thì không tự cam kết.

---

## File map và interface

Create dưới `wp-content/plugins/medbrew-core/`: `medbrew-core.php` bootstrap; `includes/settings.php`; `includes/widgets.php`; `includes/chat.php`; `includes/provider-gemini.php`; `assets/chat.js`; `assets/chat.css`; `tests/settings-test.php`; `tests/chat-test.php`; `tests/widget-regressions.cjs`; `README.md`.

- `medbrew_core_sanitize_settings(array $input): array`: option `medbrew_core_settings`, fields `enabled`, `facebook_url`, `zalo_url`, `provider`, `model`, `api_key`. `provider=gemini` duy nhất đợt đầu; lưu `autoload=false`; field key trống giữ key cũ, `clear_api_key=1` mới xóa; không hiển thị lại key cũ ở input.
- `medbrew_core_render_floating_contacts(): void`, `medbrew_core_render_chat_widget(): void` hook `wp_footer`; assets enqueue có điều kiện, prefix `.medbrew-*`. Facebook chỉ HTTPS host facebook.com/www.facebook.com; Zalo HTTPS zalo.me; URL không hợp lệ bị loại; chưa cấu hình không render nút.
- `medbrew_core_chat_reply(string $message)` → `{reply:string}|WP_Error`; `medbrew_core_gemini_reply(string $message, array $context)` → `string|WP_Error`; `medbrew_core_ajax_chat(): void` đăng ký `wp_ajax_medbrew_chat` và `wp_ajax_nopriv_medbrew_chat`.
- Request POST `{action:'medbrew_chat', nonce:string, message:string}`. Success WP JSON `{success:true,data:{reply:string}}`; lỗi `{success:false,data:{code:string,message:string}}`, HTTP 400 input/nonce, 429 rate, 503 provider. Các kiểu union trên là PHPDoc.
- UI gửi tối đa 500 ký tự; server kiểm 1–500 ký tự sau trim, rate 5/phút cho một actor và ngân sách toàn site mặc định 100/ngày. Bộ đếm phải có kiểm tra cập nhật đồng thời an toàn, không chỉ dựa biến JS hoặc get/set không khóa; actor băm, không ghi IP/key vào report. Giới hạn này là quyết định triển khai, C0 có thể đổi bằng contract version.

### Task 1: Settings và nút liên hệ tách khỏi theme

**Files:** bootstrap, settings, widgets, settings-test trong file map.
**Interfaces:** Consumes Settings API/options và fields v1; produces sanitize_settings/render functions ở trên.

- [ ] **Step 1:** Viết settings fixtures: URL javascript hoặc host giả facebook.com.evil.test bị loại; key trống không xóa key cũ; role không có manage_options/nonce sai không ghi; bản HTML/JS/public config không chứa canary API key; plugin/theme không có Woo/Brewista vẫn không fatal.

  Ca `rejects_fake_social_host` (giá trị URL bị loại dùng chuỗi rỗng):

  ```php
  $settings = medbrew_core_sanitize_settings(['facebook_url'=>'https://facebook.com.evil.test/page']);
  if ($settings['facebook_url'] !== '') { throw new RuntimeException('Fake Facebook host accepted'); }
  ```
- [ ] **Step 2:** Run `php wp-content/plugins/medbrew-core/tests/settings-test.php`; expected fail vì functions chưa có, ghi NOT_RUN nếu runtime thiếu.
- [ ] **Step 3:** Implement bootstrap/settings/widgets theo signature. Không đăng ký API key vào REST/public localization; thông báo cấu hình thiếu ở admin, widget chỉ bật khi cấu hình đủ. Không inject vào functions.php của C1, không hard-code số điện thoại/tài khoản quán.
- [ ] **Step 4:** Test lại → exit 0; PHP lint mỗi file mới. C0 kiểm staging nút liên hệ và setting save bằng admin/role thường; guest không đọc settings bí mật. UI không đè nút checkout ở 360px.
- [ ] **Step 5:** Commit Task 1 hoặc patch, chỉ các file đã được cấp quyền và không chứa key.

### Task 2: Chatbot có xử lý lỗi và kiểm soát truy cập

**Files:** chat/provider modules, assets, chat-test, widget-regressions và README trong file map.
**Interfaces:** Consumes settings và catalog public C2; produces chat_reply/provider/AJAX response contracts ở trên.

- [ ] **Step 1:** Viết `tests/chat-test.php` fake HTTP/DB/clock: input trống/>500/nonce sai → 400 và 0 provider calls; request thứ 6 trong phút và vượt daily cap → 429; concurrent requests không vượt cap; provider timeout/429/invalid JSON → 503 thông báo chung; key không xuất hiện ở response/log; URL user đưa không trở thành HTTP target. Viết Node/Playwright widget-regressions mock AJAX: reply `<img src=x onerror="window.injected=1">` hiển thị dạng text, không có img con và window.injected undefined; keyboard open/close trả focus đúng nút.

  Ca `empty_message_never_calls_provider`, HTTP spy tăng `$GLOBALS['provider_calls']`:

  ```php
  $result = medbrew_core_chat_reply('');
  if (!is_wp_error($result) || $GLOBALS['provider_calls'] !== 0) {
      throw new RuntimeException('Empty message reached provider');
  }
  ```
- [ ] **Step 2:** Run `php wp-content/plugins/medbrew-core/tests/chat-test.php`, `node wp-content/plugins/medbrew-core/tests/widget-regressions.cjs` → fail đúng hành vi còn thiếu; không gọi API thật trong red test. Dùng Playwright/Chrome từ runtime đã được C0 xác nhận.
- [ ] **Step 3:** Implement chat/provider và assets theo hợp đồng. Chọn endpoint/model từ tài liệu chính thức kiểm tại lúc thực thi, ghi nguồn/ngày vào README, không đoán API version. Timeout 10 giây, không retry tự động làm nhân chi phí; context chỉ catalog public đọc server từ nguồn C2 đã audit. Nếu không có catalog xác minh, chỉ tư vấn cách pha, không bịa giá/tồn kho; không có tool sửa đơn hàng/DB và không nhận HTML để render.
- [ ] **Step 4:** Run settings/chat fixtures, `node --check wp-content/plugins/medbrew-core/assets/chat.js`, `node wp-content/plugins/medbrew-core/tests/widget-regressions.cjs`, PHP lint → exit 0. C0 kiểm staging 3 câu hỏi về chọn hạt/cách pha, 1 câu ngoài phạm vi, 1 lần lỗi provider và keyboard open/close/focus/aria-live ở 360/768/1440. Fake provider PASS và live NOT_RUN ghi riêng; chưa có key/quyền gọi provider thì live BLOCKED, không coi chatbot thật đã nghiệm thu.
- [ ] **Step 5:** Commit Task 2, README liệt kê option/hook/function, giới hạn, cách tắt plugin và xóa/đổi key; report C3 về C0 theo master. Chỉ đề nghị activate sau review.
