# MedBrew C4 Operations Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Hoàn thiện cache/SEO kỹ thuật, bảo mật, backup/restore, nguồn giấy phép và bằng chứng Mobile ≥50.
**Architecture:** Audit và runbook có rollback trước, C0 áp dụng thay đổi site tuần tự. Hardening thiếu trong snapshot được bổ sung theo các test theme đã có, không sửa trực tiếp vendor/core.
**Tech Stack:** WordPress/WooCommerce, MU plugin PHP 7.4+, PHP fixtures, HTTP/PageSpeed/browser tools sẵn có, backup hosting hoặc UpdraftPlus.
**Spec:** [Nguồn](../specs/2026-12-07-medbrew-source.md), [master](2026-12-07-medbrew-parallel-master.md).

## Global Constraints

Kế thừa master; C4 không tự ghi live/DB/.htaccess, nâng/gỡ plugin hay restore đè production. “PageSpeed Mobile ≥ 50” và “mục tiêu ≥ 65” giữ nguyên; không bảo đảm đạt khi chưa đo. Header license không chứng minh nguồn sạch hoặc quyền ảnh.

## Review Focus

Cache lộ tài khoản/đơn/nonce; noindex private ảnh hưởng toàn site; updates xung đột checkout; backup không restore được; license chưa rõ bị gán GPL/CC0; sitemap 200 nhưng là HTML/lỗi.

---

## File map và interface

Create `wp-content/mu-plugins/medbrew-site-hardening.php`; modify `wp-content/themes/brewista/tests/site-hardening-test.php`.
Create `docs/operations/BASELINE.md`, `CHANGESET.md`, `BACKUP_RESTORE.md`, `PERFORMANCE.md`, `SEO_SECURITY.md`, `OPEN_SOURCE_CANDIDATES.md`; create `docs/LICENSES.md`. Không sửa CSS/ảnh theme của C1: gửi phát hiện qua C0 cho chủ file.

- Consumes tests hiện có `site-hardening-test.php`, snapshot và quyền môi trường từ C0; produces manifest site changes theo master và kết quả đo cuối gắn integration HEAD.
- Triển khai đúng API fixture hiện có: `medbrew_rest_user_privacy($result,$server,$request)`; `medbrew_request_is_sensitive(): bool`; `medbrew_should_bypass_cache(): bool`; `medbrew_is_private_page(): bool`; `medbrew_private_robots(array $robots): array`; `medbrew_private_response(): void`; `medbrew_private_canonical($url)` → string|false; `medbrew_sitemap_query(array $args,string $post_type): array`; `medbrew_jetpack_sitemap_skip(bool $skip,$post): bool`. Đọc assertions để giữ prior result/capability checks, private CPT/URL đổi slug và Woo assigned pages.

### Task 1: Hardening khớp test và không chặn site bán hàng

**Files:** MU-plugin và site-hardening-test.php trong file map.
**Interfaces:** Consumes WP hooks/cache/robots/sitemap; produces functions fixture yêu cầu ở trên.

- [ ] **Step 1:** Run `php wp-content/themes/brewista/tests/site-hardening-test.php` xác nhận baseline thiếu MU-plugin, không tự coi test đã pass. Bổ sung ca query `rest_route`/wc-ajax/login reset, cookies khách, plugin SEO khác giữ noindex staging; public shop/products vẫn index và REST Woo không bị chặn.

  Giữ ca hiện có `public_shop_is_cacheable_and_indexable`:

  ```php
  $_SERVER['REQUEST_URI'] = '/shop/'; $_COOKIE = [];
  $GLOBALS['policy'] = ['page'=>'shop'];
  policy_check(!medbrew_request_is_sensitive(), 'Public shop marked private');
  policy_check(medbrew_private_robots(['max-image-preview'=>'large']) === ['max-image-preview'=>'large'], 'Public indexing changed');
  ```
- [ ] **Step 2:** Run test lần nữa để xác nhận các assertions mới fail đúng nguyên nhân trước sửa.
- [ ] **Step 3:** Implement MU-plugin theo API trên và hook WP phù hợp, không block toàn REST API. Runtime DONOTCACHEPAGE chưa đủ nếu advanced-cache đã trả response trước MU plugin: CHANGESET phải thêm rule cache bypass ở layer cache/hosting cho account/cart/checkout/order/reset, Woo sessions và cookies login.
- [ ] **Step 4:** Run fixture và PHP lint → exit 0. C0 kiểm staging guest + 2 tài khoản test riêng: không thấy dữ liệu nhau qua cache, cache HIT vẫn đúng trang public, AJAX/order hoạt động, guest không đọc danh sách users; không lưu dữ liệu cá nhân vào evidence.
- [ ] **Step 5:** Commit Task 1 hoặc patch và bàn giao C0; không tự bật MU plugin trên live.

### Task 2: Hiệu năng, SEO, backup/restore và nguồn phần mềm

**Files:** docs/operations/*.md và docs/LICENSES.md liệt kê trong file map.
**Interfaces:** Consumes integration HEAD/target C0; produces runbook/change manifests và evidence final, không sửa theme/vendor.

- [ ] **Step 1:** Audit active plugins/core/theme và đo baseline thực bằng công cụ hiện có. Ghi source/version được quan sát, official update availability kiểm lúc thực thi, PHP compatibility; không tuyên bố “mới nhất/không nulled” từ folder/header. Kiểm HTTP trang chủ, /robots.txt, /sitemap_index.xml; nếu site chỉ có /wp-sitemap.xml thì ghi thực tế và đề xuất provider/redirect hợp lệ, không đổi tên trong báo cáo để giả đạt yêu cầu.
- [ ] **Step 2:** Lập CHANGESET có before/after/verify/rollback: deactivate Reddit/Snapchat trước, chỉ gỡ sau backup và kiểm dependency; chọn LiteSpeed Cache khi host thực hỗ trợ, nếu không WP Super Cache; một stack cache, không cài cả hai. WebP giữ ảnh gốc/URL fallback, không ghi đè uploads; chọn login limiter + captcha phù hợp không xung đột, kiểm tài khoản test không khóa admin thật. C0 áp dụng từng mục staging rồi kiểm checkout trước live theo quyền.
- [ ] **Step 3:** Tạo BACKUP_RESTORE runbook ghi DB + code/wp-content/uploads + cấu hình cần phục hồi, vị trí private ngoài webroot, thời gian/dung lượng/checksum, quyền truy cập và thời gian giữ. C0 thực hiện backup rồi **restore vào DB/path staging riêng**, sửa URL an toàn, tắt mail/payment/webhook thật. PASS khi login, media, theme/options, blog, products/orders và checkout test hoạt động; chỉ có archive không phải restore PASS. Không đưa dump/key/backup vào Git.
- [ ] **Step 4:** Trên integrated build C0 chỉ định, đo PageSpeed mobile và lưu URL/time/tool/score/điều kiện. Nếu <50: chọn nút thắt từ báo cáo, giao CSS/JS C1 hoặc ảnh/nội dung C2 qua C0, đo lại khi thay đổi ảnh hưởng; không loop vô hạn khi bị quota/host/resource, ghi blocker. ≥50 đóng minimum; ≥65 là mục tiêu. Thử mobile guest thực, không dùng desktop score thay mobile.
- [ ] **Step 5:** Hoàn thành SEO_SECURITY: robots/sitemap HTTP 200 + XML/URL canonical hợp lệ, không chứa trang private, bài public không noindex, HTTPS không mixed content. LICENSES bảng `Tên | Loại | Nguồn | Giấy phép | Bằng chứng nguồn hợp lệ/không nulled | Ghi chú`; ảnh chưa chứng minh quyền ghi UNVERIFIED và chuyển C2 thay/bỏ. Không tự đổi license vendor.
- [ ] **Step 6:** Tìm 2–3 issue nhỏ **đang còn mở** trong repo open-source phù hợp lúc thực thi; ghi URL issue/contribution rules/license và patch dự kiến sạch ở OPEN_SOURCE_CANDIDATES. Chưa gửi comment/PR ra ngoài; tác giả thật xem và tạo PR cá nhân ở G2. Commit docs/evidence sạch, report C4 có mọi NOT_RUN/gate và gửi C0. Docs tĩnh được kiểm thủ công/đối chiếu evidence, không viết test chỉ so câu chữ.
