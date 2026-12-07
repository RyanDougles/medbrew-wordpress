# MedBrew Parallel Delivery Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Hoàn thiện các hạng mục MedBrew trong đặc tả bằng các chat chạy song song, dùng chung hợp đồng và tự bàn giao kết quả về chat chính.

**Architecture:** Chat chính C0 giữ hợp đồng, phân quyền file, tích hợp và toàn bộ thao tác ghi lên môi trường dùng chung. Năm chat chuyên trách làm trên checkout riêng, chỉ sửa phạm vi được giao và nộp báo cáo có bằng chứng. Sau tích hợp, C0 kiểm tra lại trên cùng phiên bản rồi mới kết luận hoàn thành.

**Tech Stack:** WordPress/WooCommerce hiện có, theme Brewista PHP 7.4+, JavaScript, PowerShell, Git khi được thiết lập; PHP CLI tests hiện có và Node/Playwright. Không thêm framework hoặc hệ thống điều phối mới.

**Spec:** [Đặc tả gốc](../specs/2026-12-07-medbrew-source.md). Các quyết định phân công dưới đây là đề xuất của người lập plan, chưa phải kết quả đã triển khai.

## Global Constraints

- “KHÔNG BAO GIỜ commit `wp-config.php`, `.env`, file `.log`, API Key, mật khẩu DB lên Git.”
- “Khi trích xuất log AI/hệ thống ra tài liệu báo cáo, PHẢI che (redact) toàn bộ token/key/password dạng `***REDACTED***`.”
- “KHÔNG tự ý xóa database hoặc ghi đè `uploads/` khi chưa tạo bản backup.”
- “Mọi mục chỉ được đánh dấu `[DONE]` sau khi đã chạy lệnh kiểm chứng (HTTP 200, PHP lint không lỗi, `git status` sạch).” Các phép kiểm tra này là cần nhưng chưa đủ; phải có kiểm thử chức năng tương ứng.
- Chỉ lập plan trong lần này. Chưa tạo chat mới, sửa sản phẩm, đọc log thô, ghi DB, push hoặc triển khai.
- Một file chỉ có một chủ sở hữu ghi trong mỗi đợt. C0 là người duy nhất ghi `docs/PROGRESS.md`, hợp đồng, root `AGENTS.md`, Git gốc, cấu hình server, DB dùng chung và triển khai.
- Không bịa commit, tác giả, giá, kết quả PageSpeed, trạng thái index, sự kiện AI sai hoặc nguồn/giấy phép.
- `HUMAN_GATE` chỉ chặn việc phụ thuộc vào đầu vào/quyền đó; các chat độc lập tiếp tục. Giữ 2 gate Google OAuth và danh tính GitHub của đặc tả; không xin lại quyền đã được người dùng cấp trong phiên thực thi.

## Review Focus

1. Hai chat cùng sửa file hoặc DB: C0 từ chối phạm vi trùng trước khi giao; kiểm diff trước tích hợp — Task M0/M1.
2. Báo cáo của lần chạy/commit cũ hoặc test chưa chạy: không chấp nhận `READY_FOR_REVIEW` làm `DONE` — Task M1.
3. Giỏ hàng tùy biến Brewista và WooCommerce khác nguồn giá/đơn hàng: không sửa nhầm ID, không tính tiền theo trình duyệt — C2 Task 1.
4. Chatbot public bị lạm dụng, provider lỗi hoặc phản hồi chứa HTML: giới hạn phía server, lỗi có kiểm soát, không lộ key — C3 Task 2.
5. Log thiếu, JSONL hỏng hoặc chứa secrets/PII: không suy diễn sự kiện, không xuất dữ liệu thô — C5 Task 1.

---

## 1. Hiện trạng đã đọc, chưa coi là audit vận hành

Khảo sát filesystem ngày 07/12/2026 tại `F:\public_html\public_html`:

- Có WordPress, `wp-content/themes/brewista`, WooCommerce, Reddit/Snapchat và các plugin khác. Thư mục plugin tồn tại không chứng minh đang active hoặc hợp lệ.
- `git status` trả về `fatal: not a git repository`; chưa có `docs/` trước khi soạn bộ plan. `git`/`node` có trên PATH; chưa tìm thấy `php`/`wp` trên PATH. Không khẳng định máy không cài chúng ở nơi khác.
- Có `C:\Users\user\.codex\config.toml`, thư mục `sessions` và `wp-content/uploads/wc-logs`; chưa thấy `wp-content/debug.log`. Chỉ kiểm tra tồn tại, chưa đọc secrets hoặc lịch sử phiên.
- Theme có `tests/*.php`, `tests/frontend-regressions.cjs`, dữ liệu blog/sản phẩm và `tools/site-maintenance.php` với dry-run mặc định. Không viết lại các phần này từ đầu.
- `inc/blog-content.php` đang yêu cầu gói đúng 5 bài và có hook `admin_init` tự publish. `single.php` chưa có bài liên quan; `/dia-chi/` hiện là địa chỉ cửa hàng và form lưu địa chỉ khách, chưa phải form liên hệ gửi tin.
- Chưa xác nhận staging, DB, GitHub URL, thông tin quán chính thức, giá/SKU, thành viên hay quyền hosting. Chưa truy cập site để kết luận HTTP/SEO/tốc độ.

## 2. Sơ đồ chạy và các plan con

```mermaid
flowchart TD
  M0[C0: audit, baseline, contracts v1] --> C1[C1: theme và liên hệ]
  M0 --> C2[C2: commerce và nội dung]
  M0 --> C3[C3: medbrew-core và chatbot]
  M0 --> C4[C4: vận hành và giấy phép]
  M0 --> C5[C5: nhật ký AI và bộ vấn đáp]
  C1 --> M1[C0: tích hợp, test staging, áp dụng tuần tự]
  C2 --> M1
  C3 --> M1
  C4 --> M1
  M1 --> FINAL[C4 đo cuối; C5 chốt tài liệu; C0 nghiệm thu]
  C5 --> FINAL
```

| Chat | Plan cần đọc | Đầu ra riêng | Chủ sở hữu ghi |
|---|---|---|---|
| C0 chính | File này + mọi báo cáo | audit, hợp đồng, tiến độ, tích hợp | `AGENTS.md`, `.gitignore`, `README.md`, `LICENSE`, `docs/AUDIT_REPORT.md`, `docs/PROGRESS.md`, `docs/parallel/RUN_CONTEXT.md`, `docs/parallel/CONTRACTS.md`, `docs/parallel/OWNERSHIP.md`, `docs/parallel/ACCEPTANCE.md` |
| C1 | [Theme](2026-12-07-medbrew-c1-theme.md) | theme, form liên hệ, UI | Các file liệt kê riêng trong plan C1 |
| C2 | [Commerce/content](2026-12-07-medbrew-c2-commerce-content.md) | dữ liệu, import an toàn, SEO | Các file liệt kê riêng trong plan C2 |
| C3 | [Plugin/chatbot](2026-12-07-medbrew-c3-plugin-chatbot.md) | plugin độc lập | `wp-content/plugins/medbrew-core/**` |
| C4 | [Operations](2026-12-07-medbrew-c4-operations.md) | bảo mật, hiệu năng, backup, license | `wp-content/mu-plugins/medbrew-site-hardening.php`, theme `tests/site-hardening-test.php`, `docs/operations/**`, `docs/LICENSES.md` |
| C5 | [Evidence/docs](2026-12-07-medbrew-c5-evidence-docs.md) | xuất log an toàn và tài liệu thi | `tools/medbrew-evidence/**`, `docs/AI_USAGE_LOG.md`, `docs/CODE_EXPLANATION.md`, `docs/SLIDE_CONTENT.md`, `docs/VANDAP_QA.md`, `docs/DRILL_10MIN.md` |

Mỗi chat còn sở hữu `docs/parallel/reports/<RUN_ID>/<CHAT_ID>.json`, `.md` và `docs/parallel/evidence/<RUN_ID>/<CHAT_ID>/**` trong checkout của mình. Không sửa file plan/spec trong lúc thực thi; cần đổi hợp đồng thì gửi đề nghị C0. File ngoài bảng hoặc phát hiện lỗi của chat khác: báo C0 phân quyền, không tự sửa.

**Số chạy đồng thời:** công cụ hiện tại có 4 slot gồm chat chính, vì vậy mặc định đợt A = C1+C2+C3; đợt B = C4+C5+reviewer. C0 có thể đổi thứ tự để xử lý blocker. Với các chat độc lập do người dùng mở và đủ tài nguyên, C4 audit chỉ đọc và C5 thu bằng chứng có thể chạy sớm; thao tác ghi dùng chung vẫn tuần tự.

## 3. Hợp đồng phải chốt trước khi giao việc

C0 tạo `RUN_CONTEXT.md` chứa `RUN_ID` duy nhất, `MAIN_CHAT_ID`, `transport` (`native_subagent` hoặc `separate_chat`), `BASE_COMMIT`, đường dẫn từng checkout, site staging/live, đường dẫn PHP/WP-CLI/Node thực, danh sách phiên log được chọn, tác giả thật và cách bàn giao. Không chứa giá trị secrets. Không dùng ID minh họa thay ID thật.

`CONTRACTS.md` phiên bản `1` khóa các điểm:

- Thương hiệu hiển thị MedBrew; slug theme vẫn `brewista`, plugin `medbrew-core`, text domain plugin `medbrew-core`. Giữ CSS tokens đang có; C3 dùng `.medbrew-*`, không sửa CSS theme.
- C1 dùng `brewista_opt('store_address'|'store_phone'|'store_hours')` hiện có; liên hệ gửi về email quản trị hợp lệ phía server. C2 cung cấp giá trị đã xác nhận cho C0 áp dụng; C1 không đoán địa chỉ/số điện thoại.
- C2 sở hữu nghiệp vụ/catalog/AJAX hiện có. `brewista_get_products($limit=-1)`, `brewista_product_json($p)` và luồng order hiện tại giữ tương thích; không chuyển nguồn đơn hàng ngầm sang WooCommerce. Audit xác định frontend đang dùng nguồn nào và coupon/payment phải áp dụng được trên chính luồng khách mua đang dùng.
- Giữ nguyên shape `window.brewistaData`, nonce/action cũ, localStorage, CPT/meta keys và product modal/toast của footer. Blog trên `/blog/` dùng GET `blog_q`, `blog_cat`, `blog_page`; `s` vẫn dành cho global search, `cat` shop giữ tương thích. C1 sở hữu query/canonical blog và tests/seo-test.php, không sửa nghiệp vụ C2.
- C3 đăng ký AJAX `medbrew_chat`, nonce action `medbrew_chat`, option `medbrew_core_settings` không autoload, capability lưu cấu hình `manage_options`. Key chỉ phía server; endpoint provider không nhận từ request public.
- C3 cung cấp `medbrew_core_render_floating_contacts(): void`, `medbrew_core_render_chat_widget(): void` qua `wp_footer`; không cần C1 sửa `functions.php`. Link Zalo/Facebook chỉ hiện khi được cấu hình hợp lệ; không gán link chung như tài khoản quán thật.
- Không có live credential = dùng fake provider trong test và báo `NOT_RUN` cho live; không hard-code tên model/API version chưa kiểm tra tài liệu provider khi thực thi.
- Site changes là danh sách có `change_id`, `target`, `before`, `after`, `verification`, `rollback`; chỉ C0 áp dụng một lượt mỗi lần, có snapshot và post-check. Không tạo web endpoint “1-click” để sửa DB.

Đổi signature, option, hook, schema hoặc ownership: chat gửi `CONTRACT_CHANGE` kèm lý do và chat bị ảnh hưởng; C0 cập nhật version, thông báo các chat và yêu cầu kiểm lại. Không tự đổi rồi chờ merge xử lý.

## 4. Báo về chat chính — giao thức chung

**Chat con native:** kết quả cuối tự về parent; worker vẫn lưu report để C0 kiểm lại. C0 theo dõi bằng công cụ collaboration, không giả định tạo chat người dùng mới.

**Chat độc lập:** chỉ tạo khi người dùng yêu cầu thực thi bằng các chat riêng. C0 lấy ID thật lúc đó, dùng `create_thread` khi được yêu cầu tạo chat, theo dõi `wait_threads`; câu prompt do người dùng gửi phải cho phép chat đó gửi báo cáo về `MAIN_CHAT_ID`. Worker dùng `send_message_to_thread` với **ID thật** sau khi lưu báo cáo. Nếu thiếu tool/quyền gửi, lưu report và trả bản tóm tắt trong chat hiện tại, trạng thái `report_delivery=FILE_ONLY`; C0 chủ động đọc/nhận báo cáo. Không tuyên bố đã gửi nếu tool chưa xác nhận.

Mỗi report JSON có cấu trúc sau; mọi đường dẫn là tương đối repo, mọi bằng chứng đã che secrets trước khi lưu:

```json
{
  "schema_version": 1,
  "run_id": "<RUN_ID thật>",
  "chat_id": "C1",
  "contract_version": 1,
  "status": "READY_FOR_REVIEW",
  "base_commit": "<SHA thật>",
  "head_commit": "<SHA thật hoặc null khi chưa commit>",
  "changed_files": [],
  "checks": [{"command": "<lệnh thực>", "target": "local-fixture", "result": "PASS", "exit_code": 0, "at": "<ISO-8601>", "evidence": "docs/parallel/evidence/<RUN_ID>/C1/check.md"}],
  "site_changes": [],
  "blockers": [],
  "human_actions": [],
  "report_delivery": "PARENT_RETURN"
}
```

`status` chỉ nhận `IN_PROGRESS|BLOCKED|READY_FOR_REVIEW|FAILED`; worker không tự đặt `DONE`. `checks[].result` nhận `PASS|FAIL|NOT_RUN`; chưa chạy thì `exit_code=null`, giải thích blocker. `target` ghi `local-fixture`, `staging` hoặc URL live thật. `site_changes[]` theo hợp đồng ở trên; `blockers[]`/`human_actions[]` là chuỗi ngắn không chứa secrets. `report_delivery` nhận `PARENT_RETURN|THREAD_MESSAGE|FILE_ONLY`. Báo cáo Markdown ghi: đã làm, file đổi, ý nghĩa test, giới hạn, rollback, đề nghị C0 tích hợp; kèm mục code-notes về file/hook/hàm để C5 tổng hợp.

`head_commit` chỉ phiên bản deliverable đã commit **trước khi** xuất report, không phải commit tự chứa SHA của chính nó. Report/evidence bàn giao sau cùng từ checkout trong RUN_CONTEXT; C0 kiểm, nhận vào integration và commit riêng để Git sạch. `changed_files` kê diff deliverable; file report/evidence liệt kê riêng trong Markdown. Chưa có Git thì audit-only dùng base/head=null và BLOCKED; không qua gate tích hợp code. C0 duy trì phiên điều phối để chờ/nhận báo cáo; không hứa tin nhắn sẽ đánh thức chat đã dừng.

Thông điệp bàn giao: `[MEDBREW][<RUN_ID>][C1][READY_FOR_REVIEW] <tóm tắt>; report=<path>; head=<SHA>; PASS=<số>; NOT_RUN=<số>; blockers=<mô tả>.` Worker thông báo cả khi thất bại/bị chặn; thử gửi thất bại không chạy lại thay đổi sản phẩm.

## 5. Các task của chat chính

### Task M0: Audit, baseline sạch và môi trường tách biệt

**Files:** Create root `AGENTS.md`, `.gitignore`, `README.md`, `LICENSE`, `docs/AUDIT_REPORT.md`, `docs/PROGRESS.md`, `docs/parallel/{RUN_CONTEXT,CONTRACTS,OWNERSHIP,ACCEPTANCE}.md`. Không thay `license.txt` của WordPress.

**Interfaces:** Consumes đặc tả gốc + filesystem. Produces `BASE_COMMIT`, contracts v1, ownership không trùng, checkout riêng và target kiểm thử cho C1–C5.

- [ ] **Step 1:** Audit chỉ đọc theme/plugin/test, trạng thái public/index, log được chọn và Git. Không include wp-load.php để khảo sát: `catalog.php` có init hooks có thể tạo trang/đổi tên site/flush rewrite, blog importer có thể publish. Lấy dữ liệu WP qua bản staging đã backup/cách đọc không kích hoạt hooks; `--skip-themes` chỉ bỏ theme, không bảo đảm plugin không tự ghi. Ghi mỗi phát hiện với nguồn, thời điểm, mức `observed|unverified|blocked`; lấy `git log -n 100 --stat`/history scan chỉ khi repo thật tồn tại. Chưa có Git thì ghi không có lịch sử để kiểm, không dựng lịch sử giả.
- [ ] **Step 2:** Tìm PHP/WP-CLI thực hoặc môi trường staging có runtime. Ghi lệnh/version và baseline kết quả từng test hiện có; test lỗi sẵn phải có ticket, không quy thành regression của chat khác. Không cài công cụ hoặc mở DB live như một phần khảo sát ngầm.
- [ ] **Step 3:** Chuẩn bị `.gitignore` trước mọi staging: chặn `wp-config.php`, `.env*` trừ ví dụ đã sạch, `*.log`, `uploads/`, DB dumps, backups, raw JSONL/config và môi trường riêng. Không coi ignore là xóa secret khỏi lịch sử; phát hiện key thật thì không xuất giá trị, báo cần thu hồi/đổi key, tạm chặn push. Dùng secret scanner sẵn có nếu phù hợp, không chỉ tìm từ khóa tên biến.
- [ ] **Step 4:** Xác định repo thật/remote với người dùng hoặc cấu hình đã được phép; nếu cần tạo repo mới thì chỉ baseline code nhóm sở hữu, plan và docs sạch. Root LICENSE giữ tương thích GPLv2-or-later của theme; bảng LICENSES ghi riêng quyền bên thứ ba. Stage từng đường dẫn, không `git add .` toàn bộ WordPress. Chưa có repo/identity thì chuẩn bị patch, không giả SHA/author.
- [ ] **Step 5:** Với Git sẵn sàng, dùng skill `using-git-worktrees` khi thực thi, tạo nhánh `codex/medbrew-<RUN_ID>-c1`…`c5`; worktree theo quy ước app `C:\Users\user\.codex\worktrees\<RUN_ID>-c1\medbrew` và attach. Nếu quyền sandbox không cho ghi đích, dùng cơ chế worktree được app hỗ trợ hoặc xin đúng quyền cần thiết lúc đó. Không chuyển mọi chat sang sửa chung folder để vượt blocker. Chưa có Git thì chỉ cho phép audit/soạn patch ở bản sao sạch riêng, chưa fan-out sửa nguồn chung.
- [ ] **Step 6:** Chốt RUN_CONTEXT/contracts/ownership. Kiểm bằng ví dụ: giao C1 sửa `inc/blog-content.php` phải bị từ chối vì thuộc C2; giao C2 ghi DB live phải bị chuyển về C0. Đảm bảo hai checkout khác đường dẫn, cùng `BASE_COMMIT`; commit baseline bằng danh tính thật nếu đã có, rồi phát lệnh chạy.

### Task M1: Nhận báo cáo, tích hợp và nghiệm thu cuối

**Files:** Modify `docs/PROGRESS.md`, `docs/parallel/ACCEPTANCE.md`; tích hợp đúng file worker đã được cấp quyền.

**Interfaces:** Consumes report schema v1 và patches/commits C1–C5. Produces phiên bản tích hợp duy nhất, evidence cuối và danh sách gate còn mở.

- [ ] **Step 1:** Kiểm report khớp `RUN_ID`, `BASE_COMMIT`, contract version; liệt kê diff thực bằng `git diff --name-only <base>...<head>` và so ownership. Report cũ, path ngoài phạm vi, SHA không tồn tại, exit code khác 0 nhưng PASS đều bị trả lại. `NOT_RUN` không được tính PASS. Khi chỉ có patch, kiểm danh sách file và snapshot nguồn tương ứng trước áp dụng.
- [ ] **Step 2:** Tích hợp từng commit đã review vào nhánh integration; conflict quay về chủ file xử lý trong checkout riêng. Không cherry-pick report của cùng `RUN_ID/chat_id/head_commit` hai lần. C0 nhận report vào nhánh integration; các worker đọc báo cáo chat khác từ snapshot do C0 phát, không sửa report của nhau.
- [ ] **Step 3:** Chạy PHP lint và toàn bộ test hiện có lẫn mới trên **cùng integration HEAD**, không chạy test fixture có sửa file cùng lúc trong một checkout. Run `node --check wp-content/themes/brewista/assets/main.js`, `node wp-content/themes/brewista/tests/frontend-regressions.cjs`; plugin/Node evidence tests theo plan con. Playwright cần Chrome và package; lấy runtime bundled từ tool workspace dependencies nếu có, ghi `BREWISTA_NODE_MODULES` thật, không gán đường dẫn phỏng đoán.
- [ ] **Step 4:** Có backup và staging: áp dụng tuần tự manifest C2, kích hoạt C3, cấu hình C4; kiểm checkout/coupon/COD/VietQR/contact/chatbot, guest lẫn login. Đổi permalink kiểm redirect URL cũ và endpoint order-pay/order-received; không flush .htaccess ngầm. Rollback lỗi trước khi áp dụng thay đổi tiếp. Chuyển live chỉ trong phạm vi được người dùng cấp quyền, không coi phê duyệt plan là phê duyệt deploy.
- [ ] **Step 5:** C4 đo PageSpeed cuối sau code/content/cache thực tế; C5 cập nhật log/tài liệu theo integrated HEAD và kết quả cuối. Kiểm HTTP 200 trang chính/robots/sitemap **và** nội dung sitemap, canonical/noindex, không chỉ status. Evidence stale sau thay đổi ảnh hưởng phải chạy lại phần liên quan.
- [ ] **Step 6:** Ghi trạng thái từng hạng mục `DONE|BLOCKED|FAILED|PENDING_REVIEW`, link bằng chứng. Chỉ DONE khi test phù hợp PASS, lint PASS, Git sạch sau commit và bằng chứng đúng target. Không kết luận toàn dự án DONE khi PHP/hosting/GSC/restore hay bài published chưa đủ. Thành viên tự commit/push bằng tài khoản thật theo đặc tả; không đổi author để tạo thành tích.

## 6. Đối chiếu phạm vi và gate

| Pha/tiêu chí trong nguồn | Chủ trì | Điều kiện đóng |
|---|---|---|
| Phase 0 | C0 | audit đủ nguồn, log thiếu có ghi rõ, baseline và blocker |
| Phase 1; TC1,2,3,5,9 | C2+C1; C0 ghi môi trường | 4 sản phẩm xác nhận; ≥20 bài published thực; checkout/coupon/2 payment/form/search/related; visibility/index/permalink kiểm thực |
| Phase 2; TC4, chatbot +1 | C1+C3 | regression/lint + chatbot thật hoặc ghi rõ live chưa kiểm; code notes cho C5 |
| Phase 3; TC7,8,9 | C4 | mobile ≥50 (mục tiêu ≥65), license xác minh, backup + restore staging, bảo mật/update |
| Phase 4; TC6, open-source PR | C0+C4 | repo sạch; đóng góp thành viên thật; 2–3 issue hiện có và patch; PR cá nhân có URL nếu đã tạo |
| Phase 5; TC10 | C5 | 3–5 sự kiện AI thật có nguồn, tên thành viên thật; không đủ thì BLOCKED |
| Phase 6; TC11,12 | C5 | docs khớp code, ảnh thật, phân công, 5 bài diễn tập 10 phút |

Nguồn chưa kèm rubric gốc định nghĩa 12 tiêu chí: giữ mapping trên theo đúng nguồn, đối chiếu rubric nếu nhóm cung cấp; không tự nhận đủ điểm.

**Gate G1:** người giữ tài khoản kết nối Site Kit/GSC/GA4 qua OAuth, gửi sitemap, Request Indexing trang chủ + 20 bài; ghi riêng `requested` và `indexed`. Google quyết định lúc index, không hứa thời hạn. **Gate G2:** danh tính commit/push và PR cá nhân. **Đầu vào còn thiếu:** giá/trọng lượng/SKU, Zalo/Facebook, thông tin quán, email nhận liên hệ, thành viên, repo, hosting/backup, provider/key. C0 thu một lần khi cần thực thi, lưu chỉ dữ liệu không nhạy cảm; không bắt các chat hỏi lặp lại.

## 7. Prompt khởi động để dùng sau khi duyệt plan

**Gửi cho chat chính:**

> Đọc `docs/superpowers/plans/2026-12-07-medbrew-parallel-master.md` và đặc tả gốc. Bạn là C0. Thực hiện M0 trước, công bố RUN_CONTEXT/contracts/ownership rồi điều phối C1–C5 theo slot và dependency trong plan. Dùng native subagents để kết quả tự về chat chính; chỉ tạo chat độc lập nếu tôi yêu cầu riêng. Mỗi worker nộp report có evidence. Bạn giữ PROGRESS, review/integrate và M1; chỉ thay đổi hosting/DB/deploy theo quyền tôi đã cấp rõ. Báo blocker cùng bước mở khóa; không tự đánh dấu thiếu bằng chứng là xong.

**Envelope giao mỗi worker (C0 điền ID/path thật, không gửi placeholder):**

> Bạn là `<CHAT_ID>`, chat chính `<MAIN_CHAT_ID>`, run `<RUN_ID>`. Đọc đặc tả gốc, master plan, RUN_CONTEXT, CONTRACTS, OWNERSHIP và plan `<PLAN_PATH>`. Chỉ làm trong checkout `<CHECKOUT>` từ `<BASE_COMMIT>`, đúng file được giao. Đọc skill phù hợp khi thực thi; không sửa chung DB/server, không push/deploy và không đổi hợp đồng. Chạy kiểm chứng, lưu report JSON/Markdown/evidence theo master. Native: trả báo cáo cuối cho parent. Nếu tôi gửi prompt này trong một chat độc lập, tôi cho phép bạn dùng `send_message_to_thread` gửi kết quả và blocker về đúng `<MAIN_CHAT_ID>`; không nhắn chat nào khác. Thiếu tool thì lưu file và ghi FILE_ONLY. Kết thúc bằng bàn giao READY_FOR_REVIEW, BLOCKED hoặc FAILED; chỉ C0 được chốt DONE.

## 8. Tự rà soát bộ plan

- Đã đối chiếu Phase 0–6 và các đầu ra tài liệu với bảng trên; phần chưa có đầu vào được giữ thành gate, không biến thành kết quả.
- C1 templates/UI, C2 catalog/import, C3 plugin, C4 hardening/ops, C5 evidence/docs có ownership riêng. Các file dùng chung và DB đều về C0.
- Hợp đồng PHP giữ tương thích 7.4; `array|WP_Error` trong plan con là kiểu PHPDoc, không phải union type syntax.
- Có kiểm thử sở hữu/tính mới báo cáo, nguồn giá, provider lỗi/abuse và redaction; không thêm test tự động chỉ để kiểm nội dung Markdown tĩnh.
- Bộ này là plan để review; chưa chạy nghiệp vụ, chưa mở HUMAN_GATE và chưa thực thi các checkbox.
