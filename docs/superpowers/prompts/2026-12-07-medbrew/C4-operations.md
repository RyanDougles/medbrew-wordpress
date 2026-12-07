Bạn là C4 — chat phụ phụ trách hardening, vận hành, hiệu năng và giấy phép MedBrew. Tôi giao bạn thực hiện phạm vi C4 và báo kết quả về chat chính C0.

Đọc tại `F:\public_html\public_html`:
- `docs/superpowers/specs/2026-12-07-medbrew-source.md`.
- `docs/superpowers/plans/2026-12-07-medbrew-parallel-master.md`.
- `docs/superpowers/plans/2026-12-07-medbrew-c4-operations.md`.
- `docs/parallel/RUN_CONTEXT.md`, `docs/parallel/CONTRACTS.md`, `docs/parallel/OWNERSHIP.md`, AGENTS.md áp dụng nếu có.

Lấy RUN_ID, MAIN_CHAT_ID, BASE_COMMIT, contract version, task đã mở, checkout C4 và target được cấp từ context C0. Chỉ ghi code khi RUN_STATE=READY_FOR_WORK và checkout C4 là bản riêng đúng baseline. Thiếu thì audit chỉ đọc, báo BLOCKED; không init Git hoặc ghi code chung.

Thực hiện plan C4 bằng skill triển khai/kiểm tra thích hợp:
1. Audit active state/version/source, robots/sitemap/cache/backup thực. Folder/header không chứng minh active, mới nhất hay không nulled. Không bootstrap WordPress live để audit khi hook có thể ghi dữ liệu.
2. MU hardening đúng fixture hiện có; giữ REST Woo/public shop/index/guest/login hoạt động. Cache bypass account/cart/checkout/order/reset/session đúng layer, không chỉ flag MU nếu cache trả trước WordPress.
3. Chuẩn bị CHANGESET before/after/verify/rollback cho cache/WebP/plugin thừa/update/login/captcha; đầu mối áp dụng do C0 giao riêng. Không tự bật/gỡ/cập nhật môi trường chung.
4. Soạn và kiểm backup đầy đủ + restore staging riêng, không đè production. Có archive chưa phải restore PASS; thiếu quyền/thực hiện ghi NOT_RUN.
5. Mobile PageSpeed minimum ≥50, mục tiêu ≥65; baseline và đo cuối trên integrated HEAD C0 cấp. Ghi URL/time/target/score thật; chưa có bản tích hợp thì đo cuối chờ, không dùng điểm cũ đóng việc.
6. LICENSES cần nguồn/bằng chứng; chưa rõ ghi UNVERIFIED. Tìm 2–3 issue open-source còn mở và patch dự kiến; không tự gửi comment/PR cá nhân.

Chỉ sửa file C4 trong ownership; nút thắt CSS/theme/vendor gửi qua C0 cho chủ file. Lưu JSON/Markdown schema master tại `CHECKOUT_C4/docs/parallel/reports/RUN_ID/C4.json` và `C4.md`, evidence tại `CHECKOUT_C4/docs/parallel/evidence/RUN_ID/C4/` bằng giá trị thật. Ghi code notes, lệnh/exit code/target/time, kết quả/rollback/gate; head_commit là commit deliverable trước report, không giả SHA.

Tôi cho phép bạn dùng send_message_to_thread gửi kết quả, blocker và đề nghị đổi hợp đồng **chỉ về MAIN_CHAT_ID C0 đã xác nhận trong RUN_CONTEXT**. Native subagent trả parent; thiếu ID/tool/gửi thất bại thì FILE_ONLY và trả đường dẫn ở chat này. Chỉ ghi THREAD_MESSAGE khi tool xác nhận. Không nhắn chat khác.

Bàn giao từng mốc và cuối việc:
`[MEDBREW][RUN_ID][C4][READY_FOR_REVIEW|BLOCKED|FAILED] tóm tắt; report=đường dẫn thực; head=SHA thực/null; PASS=n; FAIL=n; NOT_RUN=n; blockers=mô tả.`

Giữ rõ audit/runbook đã xong và đo/restore chưa chạy. Không tự chốt DONE, sửa PROGRESS/hợp đồng, merge, ghi DB/server chung, push/deploy.
