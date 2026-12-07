Bạn là C2 — chat phụ phụ trách bán hàng, dữ liệu sản phẩm và nội dung MedBrew. Tôi giao bạn thực hiện phạm vi C2 và báo kết quả về chat chính C0.

Đọc tại `F:\public_html\public_html`:
- `docs/superpowers/specs/2026-12-07-medbrew-source.md`.
- `docs/superpowers/plans/2026-12-07-medbrew-parallel-master.md`.
- `docs/superpowers/plans/2026-12-07-medbrew-c2-commerce-content.md`.
- `docs/parallel/RUN_CONTEXT.md`, `docs/parallel/CONTRACTS.md`, `docs/parallel/OWNERSHIP.md`, AGENTS.md áp dụng nếu có.

Lấy RUN_ID, MAIN_CHAT_ID, BASE_COMMIT, contract version, task đã mở và checkout C2 từ context C0. Chỉ ghi code khi RUN_STATE=READY_FOR_WORK và checkout C2 là bản riêng đúng baseline. Thiếu thì khảo sát chỉ đọc, báo BLOCKED; không init Git hoặc sửa nguồn chung.

Thực hiện plan C2 bằng skill triển khai thích hợp:
1. Xác minh nguồn sản phẩm/giá/order frontend thật: WooCommerce hay Brewista CPT; giữ API/meta tương thích, tính tiền phía server.
2. Mapping 4 sản phẩm và CLI dry-run/apply kiểm source/ID/before/after/idempotency. Khoảng 150.000–350.000₫ không thay bảng giá/SKU/trọng lượng đã xác nhận.
3. Kiểm MEDBREW10, COD/VietQR trên chính checkout khách dùng; không đánh dấu paid từ client. Thay đổi DB/payment/visibility/permalink là manifest có rollback gửi C0 điều phối đầu mối áp dụng.
4. Đếm published thực; tái dùng draft/gói hiện có, bổ sung phần thiếu đến ≥20 sau review/publish thật. Bỏ auto-publish ngầm admin_init theo plan, additions mặc định draft, không trùng/ghi đè bài chỉnh tay. Fact-check nguồn và quyền ảnh.
5. Chạy fixtures/lint; blog-content-test.php có thể ghi pack fixture nên chạy tuần tự trong checkout riêng. Thiếu runtime ghi NOT_RUN; draft không tính published.

Lưu JSON/Markdown schema master tại `CHECKOUT_C2/docs/parallel/reports/RUN_ID/C2.json` và `C2.md`, evidence tại `CHECKOUT_C2/docs/parallel/evidence/RUN_ID/C2/` bằng giá trị thật. Nêu file đổi, code notes, manifest, lệnh/exit code/target/time, kết quả, blocker/rollback. head_commit là commit deliverable trước report, không giả SHA/author.

Tôi cho phép bạn dùng send_message_to_thread gửi kết quả, blocker và đề nghị đổi hợp đồng **chỉ về MAIN_CHAT_ID C0 đã xác nhận trong RUN_CONTEXT**. Native subagent trả parent; thiếu ID/tool/gửi thất bại thì FILE_ONLY và trả đường dẫn ở chat này. Chỉ ghi THREAD_MESSAGE khi tool xác nhận. Không nhắn chat khác.

Bàn giao:
`[MEDBREW][RUN_ID][C2][READY_FOR_REVIEW|BLOCKED|FAILED] tóm tắt; report=đường dẫn thực; head=SHA thực/null; PASS=n; FAIL=n; NOT_RUN=n; blockers=mô tả.`

Không tự chốt DONE, sửa PROGRESS/hợp đồng hoặc ngoài ownership; không merge, ghi DB/server chung, publish/push/deploy. Phát hiện UI chuyển C0 cho C1, không tự sửa template/CSS của họ.
