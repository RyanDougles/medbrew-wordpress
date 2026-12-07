# MedBrew — Audit điều phối

RUN_ID: `medbrew-20261207T180758+0700-249940ad`; contract v1. Khảo sát 2026-12-07, timezone +07:00. Phạm vi C0 theo C0-main.md, không thay source nghiệp vụ/Git/DB/server.

Khảo sát trên được ghi lúc v1; điều phối hiện dùng contracts v2 để tách E1/E2/E3 chuẩn bị song song. Chưa nhận runtime/baseline/checkout hoặc kết quả audit vận hành mới. [Thứ tự giao việc hiện tại](parallel/prompts/medbrew-20261207T180758+0700-249940ad/RUN_ORDER.md).

| Phát hiện | Mức | Nguồn / ý nghĩa |
|---|---|---|
| Workspace chưa là Git repository | observed / BLOCKED baseline | git rev-parse --show-toplevel exit 128; base/head=null; không có lịch sử để review/scan |
| Chưa có checkout worker đăng ký | observed / BLOCKED code | Map RUN_CONTEXT ghi null; đường dẫn dự kiến chưa phải checkout |
| Git 2.56.1, Node v26.13.0 trên PATH | observed | Lệnh version và path đã kiểm, không cần bootstrap WP |
| PHP/WP-CLI chưa tìm được | blocked runtime | PATH và vị trí phổ biến đã kiểm; 7 PHP fixtures/lint NOT_RUN |
| JS syntax | observed / PASS | node --check main.js exit 0, 2026-12-07T18:12:05.2295257+07:00 |
| Frontend regression | observed / PASS baseline | 59 pass, 0 fail/skip, exit 0; Chrome headless + routes mock brewista.test; không thay acceptance staging/live |
| MAIN_CHAT_ID xác minh | observed | env CODEX_THREAD_ID + read_thread cùng ID/cwd. Chưa có ID C1–C5; allowlist nhắn rỗng |
| Hook WP có thể ghi khi audit | observed tĩnh | catalog init tạo page/update option/flush rewrite; blog-content admin_init gọi importer. Không nạp WordPress để khảo sát |
| Code checkout tùy biến | observed tĩnh / runtime unverified | AJAX brewista_place_order tạo brewista_order; cần C2 xác minh source/mapping giá thực trước thay đổi |
| Plugin folders Woo/Reddit/Snapchat và khác | observed / active unverified | Folder không chứng minh active/latest/nguồn hợp lệ; không activate/gỡ |
| Theme GPLv2-or-later theo header | observed / provenance unverified | style.css; không kết luận không nulled hoặc quyền media |
| Log/config tồn tại | observed metadata | config.toml/sessions/wc-logs có; debug.log không thấy. Selection=[]; chưa đọc log/config thô |
| Live/staging/DB/HTTP/SEO/GSC/PageSpeed/restore | unverified / NOT_RUN | Chưa có target staging/quyền/backup; URL live chỉ theo spec |
| Giá/SKU/quán/liên hệ/thành viên/provider | unverified | Chưa có dữ liệu xác nhận; không bịa hoặc yêu cầu dán secrets |

Evidence: [khảo sát](parallel/evidence/medbrew-20261207T180758+0700-249940ad/C0/read-only-survey.md), [checks](parallel/evidence/medbrew-20261207T180758+0700-249940ad/C0/checks.json), [frontend 59/59](parallel/evidence/medbrew-20261207T180758+0700-249940ad/C0/frontend-regressions.txt).

## Quyết định

- RUN_STATE=PREPARING; không mở task sửa source trên folder chung. Chưa nhận report worker, chưa tích hợp/kiểm staging/live.
- C0 đã tạo contracts/ownership/context và prompt giao riêng ENV-PREP; C1–C5 prompt hiện chỉ preflight chỉ đọc. Không chạy worker/chat mới hoặc sửa plan gốc.
- M1 của master chỉ review/đề nghị tích hợp theo quyền mới. Mọi manifest DB/server chuyển đầu mối được giao riêng; không tự áp dụng bởi C0.
- Không coi thiếu PHP là test chức năng FAIL; không coi Node fixture PASS là đơn hàng/mail/provider thật đã hoạt động.

## Mở khóa một lần

Giao [ENV-PREP](parallel/prompts/medbrew-20261207T180758+0700-249940ad/ENV-prepare.md) cho đầu mối môi trường: xác minh repo/baseline/danh tính thật, runtime và checkout tách biệt. Repo URL/remote và identity thiếu phải giữ null, không đoán. C0 nhận report rồi kiểm base/checkout và phát prompt thực thi mới.

Các đầu vào nghiệp vụ/live/log được gom ở RUN_CONTEXT; chỉ cần cung cấp khi mở task phụ thuộc, không hỏi lặp từng chat. OAuth GSC/GA4 và commit/push/PR của thành viên thật giữ gate riêng. Chưa có dữ liệu/bằng chứng thì giữ BLOCKED/PENDING_REVIEW.
