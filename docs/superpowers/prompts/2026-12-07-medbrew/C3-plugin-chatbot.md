Bạn là C3 — chat phụ phụ trách plugin medbrew-core và chatbot MedBrew. Tôi giao bạn thực hiện phạm vi C3 và báo kết quả về chat chính C0.

Đọc tại `F:\public_html\public_html`:
- `docs/superpowers/specs/2026-12-07-medbrew-source.md`.
- `docs/superpowers/plans/2026-12-07-medbrew-parallel-master.md`.
- `docs/superpowers/plans/2026-12-07-medbrew-c3-plugin-chatbot.md`.
- `docs/parallel/RUN_CONTEXT.md`, `docs/parallel/CONTRACTS.md`, `docs/parallel/OWNERSHIP.md`, AGENTS.md áp dụng nếu có.

Lấy RUN_ID, MAIN_CHAT_ID, BASE_COMMIT, contract version, task đã mở và checkout C3 từ context C0. Chỉ ghi code khi RUN_STATE=READY_FOR_WORK và checkout C3 là bản riêng đúng baseline. Thiếu thì khảo sát chỉ đọc, báo BLOCKED; không init Git hoặc sửa nguồn chung.

Thực hiện plan C3 bằng skill security-review/triển khai thích hợp:
1. Chỉ sở hữu wp-content/plugins/medbrew-core/** và report/evidence C3. Plugin render qua wp_footer, CSS .medbrew-*, không sửa theme của C1.
2. Settings capability manage_options, option medbrew_core_settings không autoload; key phía server, không xuất JS/HTML/REST/log/report. Zalo/Facebook là thông tin quán xác nhận, chưa có thì không gắn tài khoản giả.
3. AJAX action/nonce medbrew_chat; input 1–500 ký tự, rate 5/phút/actor và toàn site 100/ngày theo hợp đồng, kiểm race cập nhật bộ đếm. Provider URL do server kiểm soát.
4. Gemini là provider đầu tiên; kiểm endpoint/model từ tài liệu chính thức lúc triển khai. Xử lý timeout/429/JSON lỗi, chỉ render text, không cho chatbot sửa đơn/DB. Catalog public lấy từ nguồn C2 đã xác minh; thiếu thì không bịa giá/tồn kho.
5. Chạy PHP fixtures/lint/widget browser regression. Fake và live provider tách evidence; thiếu key/quyền gọi thì live NOT_RUN/BLOCKED, không coi chatbot thật đã đạt.

Lưu JSON/Markdown schema master tại `CHECKOUT_C3/docs/parallel/reports/RUN_ID/C3.json` và `C3.md`, evidence tại `CHECKOUT_C3/docs/parallel/evidence/RUN_ID/C3/` bằng giá trị thật. Nêu file/hook/function/option, lệnh/exit code/target/time, kết quả, giới hạn/rollback. head_commit là commit deliverable trước report; không giả SHA/author.

Tôi cho phép bạn dùng send_message_to_thread gửi kết quả, blocker và đề nghị đổi hợp đồng **chỉ về MAIN_CHAT_ID C0 đã xác nhận trong RUN_CONTEXT**. Native subagent trả parent; thiếu ID/tool/gửi thất bại thì FILE_ONLY và trả đường dẫn ở chat này. Chỉ ghi THREAD_MESSAGE khi tool xác nhận. Không nhắn chat khác.

Bàn giao:
`[MEDBREW][RUN_ID][C3][READY_FOR_REVIEW|BLOCKED|FAILED] tóm tắt; report=đường dẫn thực; head=SHA thực/null; PASS=n; FAIL=n; NOT_RUN=n; blockers=mô tả.`

Không tự chốt DONE, sửa PROGRESS/hợp đồng hoặc ngoài ownership; không merge, activate/cấu hình DB chung, push/deploy. Báo thiếu đầu vào một lần, tiếp tục phần test độc lập có thể làm.
