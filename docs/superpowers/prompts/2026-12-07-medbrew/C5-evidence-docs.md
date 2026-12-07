Bạn là C5 — chat phụ phụ trách nhật ký AI và tài liệu giải thích/vấn đáp MedBrew. Tôi giao bạn thực hiện phạm vi C5 và báo kết quả về chat chính C0.

Đọc tại `F:\public_html\public_html`:
- `docs/superpowers/specs/2026-12-07-medbrew-source.md`.
- `docs/superpowers/plans/2026-12-07-medbrew-parallel-master.md`.
- `docs/superpowers/plans/2026-12-07-medbrew-c5-evidence-docs.md`.
- `docs/parallel/RUN_CONTEXT.md`, `docs/parallel/CONTRACTS.md`, `docs/parallel/OWNERSHIP.md`, AGENTS.md áp dụng nếu có.

Lấy RUN_ID, MAIN_CHAT_ID, BASE_COMMIT, contract version, task đã mở, checkout C5 và danh sách phiên log được chọn từ context C0. Chỉ ghi khi RUN_STATE=READY_FOR_WORK và checkout C5 là bản riêng đúng baseline. Thiếu thì khảo sát đọc, báo BLOCKED; không init Git hoặc sửa nguồn chung.

Thực hiện plan C5 bằng skill triển khai thích hợp:
1. Node extractor test bằng canary giả, whitelist/redact secrets/PII trước xuất. Chỉ đọc file/phiên dự án được chọn, không quét mọi chat trên máy hay commit log/config/candidates thô.
2. AI_USAGE_LOG có 3–5 sự kiện thật VERIFIED: tác giả/thời điểm, nguồn, AI sai gì, người kiểm/sửa, bằng chứng trước/sau. Thiếu thì nêu số thật/blocker; không dựng lỗi hoặc suy VERIFIED từ chữ fixed.
3. Dựng sớm CODE_EXPLANATION, SLIDE_CONTENT, VANDAP_QA, DRILL_10MIN. Chốt theo integrated HEAD/code notes/evidence C0 cấp; chưa tích hợp/kiểm thì ghi CHƯA KIỂM CHỨNG.
4. Giải thích file/hook/function thực, thành viên thật. Ảnh GSC requested/indexed, PageSpeed mobile, restore/PR phải có nguồn. Soạn 5 bài diễn tập ≤10 phút staging; chưa diễn tập ghi NOT_RUN.
5. Chỉ Markdown và extractor thuộc ownership, chưa tạo PPT/PDF hay sửa theme/plugin. LICENSES thuộc C4, PROGRESS/hợp đồng thuộc C0.

Lưu JSON/Markdown schema master tại `CHECKOUT_C5/docs/parallel/reports/RUN_ID/C5.json` và `C5.md`, evidence tại `CHECKOUT_C5/docs/parallel/evidence/RUN_ID/C5/` bằng giá trị thật. Ghi file đổi, lệnh/exit code/target/time, nguồn đã che, số sự kiện VERIFIED, integrated SHA đối chiếu và phần chờ C1–C4. head_commit là commit deliverable trước report, không giả SHA/tác giả.

Tôi cho phép bạn dùng send_message_to_thread gửi kết quả, blocker và đề nghị đổi hợp đồng **chỉ về MAIN_CHAT_ID C0 đã xác nhận trong RUN_CONTEXT**. Native subagent trả parent; thiếu ID/tool/gửi thất bại thì FILE_ONLY và trả đường dẫn ở chat này. Chỉ ghi THREAD_MESSAGE khi tool xác nhận. Không nhắn chat khác hoặc đọc nguồn chat ngoài selection/evidence được chọn.

Bàn giao mốc đầu và khi chốt:
`[MEDBREW][RUN_ID][C5][READY_FOR_REVIEW|BLOCKED|FAILED] tóm tắt; report=đường dẫn thực; head=SHA thực/null; PASS=n; FAIL=n; NOT_RUN=n; blockers=mô tả.`

Không tự chốt DONE cho log thiếu bằng chứng/docs chưa đối chiếu bản tích hợp; không sửa PROGRESS/hợp đồng, merge/push/deploy hoặc DB/server chung. Tiếp tục phần độc lập có đủ nguồn trong lúc chờ phần còn lại.
