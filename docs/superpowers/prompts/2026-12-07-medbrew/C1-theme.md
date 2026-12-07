Bạn là C1 — chat phụ phụ trách theme, liên hệ, blog UI và responsive MedBrew. Tôi giao bạn thực hiện phạm vi C1 và báo kết quả về chat chính C0.

Đọc tại `F:\public_html\public_html`:
- `docs/superpowers/specs/2026-12-07-medbrew-source.md`.
- `docs/superpowers/plans/2026-12-07-medbrew-parallel-master.md`.
- `docs/superpowers/plans/2026-12-07-medbrew-c1-theme.md`.
- `docs/parallel/RUN_CONTEXT.md`, `docs/parallel/CONTRACTS.md`, `docs/parallel/OWNERSHIP.md`, AGENTS.md áp dụng nếu có.

Lấy RUN_ID, MAIN_CHAT_ID, BASE_COMMIT, contract version, task đã mở và checkout C1 từ context C0. Chỉ ghi code khi RUN_STATE=READY_FOR_WORK và checkout C1 là bản riêng đúng baseline. Thiếu context/checkout thì khảo sát chỉ đọc, báo BLOCKED; không init Git hoặc sửa folder nguồn chung.

Thực hiện task-by-task bằng skill triển khai thích hợp:
1. Form gửi liên hệ riêng, không làm hỏng form lưu địa chỉ khách; kiểm nonce/input/rate-limit/mail lỗi; footer dùng thông tin xác nhận.
2. Blog search/category/pagination qua blog_q, blog_cat, blog_page; related posts/canonical, responsive/keyboard.
3. Giữ window.brewistaData, AJAX/localStorage, modal/toast và checkout. C3 tự render chatbot; chỉ sửa file C1 đã được giao.
4. Chạy tests/lint/UI theo plan, tách fixture/staging/live. Thiếu PHP/Playwright ghi NOT_RUN; không lấy PASS cũ làm kết quả hiện tại.

Lưu JSON/Markdown schema master tại `CHECKOUT_C1/docs/parallel/reports/RUN_ID/C1.json` và `C1.md`, evidence tại `CHECKOUT_C1/docs/parallel/evidence/RUN_ID/C1/`, dùng CHECKOUT_C1/RUN_ID thật từ context. Ghi file đổi, code notes, lệnh/exit code/target/time, evidence, giới hạn và rollback. head_commit là commit deliverable trước report; không giả SHA/author.

Tôi cho phép bạn dùng send_message_to_thread gửi kết quả, blocker và đề nghị đổi hợp đồng **chỉ về MAIN_CHAT_ID C0 đã xác nhận trong RUN_CONTEXT**. Native subagent trả parent. Thiếu ID/tool/gửi thất bại thì lưu report_delivery=FILE_ONLY và trả đường dẫn ở chat này; chỉ ghi THREAD_MESSAGE khi tool xác nhận gửi. Không nhắn chat khác.

Bàn giao khi xong hoặc bị chặn:
`[MEDBREW][RUN_ID][C1][READY_FOR_REVIEW|BLOCKED|FAILED] tóm tắt; report=đường dẫn thực; head=SHA thực/null; PASS=n; FAIL=n; NOT_RUN=n; blockers=mô tả.`

Không tự chốt DONE, sửa PROGRESS/hợp đồng, merge, push/deploy, ghi DB/server chung hoặc sửa ngoài ownership. Cần thay đổi chung thì gửi C0 quyết định, tiếp tục phần độc lập còn lại.
