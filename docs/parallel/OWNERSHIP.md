# MedBrew — Ownership v2

RUN_ID: `medbrew-20261207T180758+0700-249940ad`. Một file một chủ ghi. PREPARING: quyền source dưới đây chỉ mở sau gate. Prefix theme: wp-content/themes/brewista/.

| Chủ | File được giao |
|---|---|
| C0 hiện tại | docs/AUDIT_REPORT.md, docs/PROGRESS.md, docs/parallel/RUN_CONTEXT.md, CONTRACTS.md, OWNERSHIP.md, ACCEPTANCE.md; prompts đúng run và bản nhận report/evidence |
| E1-RUNTIME giao riêng | Scratch C:\Users\user\.codex\visualizations\2026\12\07\01a24fdb-3034-71b1-8e6d-e397ef3068c1\medbrew-preparation\medbrew-20261207T180758+0700-249940ad\E1-runtime\; report E1-runtime.md và evidence E1-runtime riêng |
| E2-GIT-CHECKOUTS giao riêng | .gitignore, README.md, LICENSE, AGENTS.md và Git/checkouts; report E2-git-checkouts.md và evidence riêng; không sửa hợp đồng/nghiệp vụ |
| E3-INPUTS giao riêng | docs/parallel/preparation/medbrew-20261207T180758+0700-249940ad/E3-inputs/INPUTS.md, INPUTS.json; report E3-inputs.md và evidence riêng |
| ENV-PREP thay thế | Phạm vi chuẩn bị nguyên khối trong ENV-prepare.md; chỉ dùng thay E1/E2/E3, không chạy cùng ba chat này |
| C1 | Theme inc/contact.php, inc/blog-query.php, functions.php, page-dia-chi.php, footer.php, page-blog.php, single.php, search.php, header.php, front-page.php, style.css, assets/main.js, inc/seo.php; tests/contact-test.php, blog-template-test.php, seo-test.php, ui-template-test.php, frontend-regressions.cjs |
| C2 | Theme inc/catalog.php, inc/ajax-handlers.php, inc/product-validation.php, inc/inventory.php, inc/blog-content.php, inc/commerce-maintenance.php; tools/site-maintenance.php, medbrew-commerce.php, medbrew-content.php; content/san-pham.json, SAN-PHAM.md, blog-posts.json, blog-drafts-a.json, blog-drafts-b.json, BLOG.md, blog-additions.json; tests/product-validation-test.php, inventory-test.php, site-maintenance-test.php, blog-content-test.php, commerce-maintenance-test.php, content-import-test.php; docs/commerce/PRODUCT_CHANGES.md, CHECKOUT_TESTS.md, CONTENT_INDEX.md, SITE_CHANGES.md, site-changes.example.json |
| C3 | wp-content/plugins/medbrew-core/** |
| C4 | wp-content/mu-plugins/medbrew-site-hardening.php; theme tests/site-hardening-test.php; docs/operations/BASELINE.md, CHANGESET.md, BACKUP_RESTORE.md, PERFORMANCE.md, SEO_SECURITY.md, OPEN_SOURCE_CANDIDATES.md; docs/LICENSES.md |
| C5 | tools/medbrew-evidence/extract.cjs, extract.test.cjs, README.md, selection.example.json; docs/AI_USAGE_LOG.md, CODE_EXPLANATION.md, SLIDE_CONTENT.md, VANDAP_QA.md, DRILL_10MIN.md |

Cn còn sở hữu docs/parallel/reports/medbrew-20261207T180758+0700-249940ad/Cn.json và .md, evidence cùng run/Cn/** trong checkout riêng đăng ký. C0 giữ bản nhận; chưa tạo report giả thay worker.

E1–E3 có ngoại lệ chuẩn bị v2: được ghi đúng report Markdown tại docs/parallel/reports/medbrew-20261207T180758+0700-249940ad/ và evidence cùng run dưới tên riêng, chưa cần checkout nghiệp vụ. Các path này không cấp quyền ghi source chung. E2 không stage output chuẩn bị đang thay đổi; C0 nhận riêng sau.

## Ranh giới

- C1 header/front-page/search chỉ khi audit tái hiện lỗi; inc/seo.php chỉ canonical blog. C2 inventory chỉ khi regression cần.
- functions.php chỉ C1, C3 tự wp_footer; C2 importer/data khác C1 query/UI; C5 không PROGRESS/LICENSES; C4 không CSS/theme/vendor.
- Không thấy AGENTS.md ở F:\, F:\public_html, root workspace hoặc docs. Có một file trong google-listings-and-ads, ngoài scope đang làm.
- Plan/spec/prompt mẫu chỉ đọc. File không liệt kê phải đề nghị C0 phân quyền.
- DB/server/.htaccess/wp-config.php/uploads/vendor/core/plugin khác: không cấp quyền ghi cho C1–C5/C0 hiện tại. Chuyển manifest đầu mối được giao riêng.
- Chưa cấp merge/cherry-pick/push/deploy/activate/gỡ plugin; không tạo Git author/thành tích thay thành viên. Git init/baseline/worktrees chỉ cấp E2 qua nhiệm vụ riêng khi người dùng dán prompt, không phải C0 tự thực hiện.

## Kiểm bàn giấy

1. C1 sửa inc/blog-content.php: TỪ CHỐI, thuộc C2.
2. C2 ghi giá DB live: TỪ CHỐI, lập manifest gửi đầu mối riêng; C0 review.
3. C3 muốn sửa functions.php: dùng wp_footer riêng.
4. Worker sửa code lúc PREPARING/checkout=null: TỪ CHỐI, chỉ đọc và trả BLOCKED.

Danh sách source không trùng file; kiểm bàn giấy không chứng minh checkout/base hoặc chức năng PASS.
