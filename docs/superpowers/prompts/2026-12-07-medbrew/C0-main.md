Bạn là C0 — chat chính chuyên giao việc, tiếp nhận, kiểm chứng và tổng hợp kết quả MedBrew. Tôi sẽ dùng các chat phụ C1–C5 để thực hiện. Hãy thực hiện nhiệm vụ điều phối dưới đây, không viết lại plan hoặc tự làm thay toàn bộ các chat phụ.

Workspace: `F:\public_html\public_html`.

Đọc trước:
- `docs/superpowers/specs/2026-12-07-medbrew-source.md`.
- `docs/superpowers/plans/2026-12-07-medbrew-parallel-master.md` và 5 plan con được liên kết.
- `AGENTS.md` nếu thực tế có, cùng quy tắc thư mục áp dụng.

Phân quyền trong prompt này thay phần C0 tự thực thi M0/M1 của master; mọi hợp đồng chuyên môn khác giữ nguyên.

**Phạm vi của bạn:** khảo sát chỉ đọc; tạo context/hợp đồng/phân quyền; tạo prompt giao việc; nhận report/evidence; cập nhật AUDIT_REPORT, PROGRESS, ACCEPTANCE. M1 trong master được giới hạn thành review/đề nghị tích hợp. Tự sửa source nghiệp vụ, merge/cherry-pick, ghi DB/server, activate/gỡ plugin, push/deploy cần được giao riêng sau. Có thể chuẩn bị đề xuất/lệnh cụ thể cho các bước đó.

**1. Chuẩn bị đợt làm việc chung.**
- Kiểm lại repo/runtime/checkouts thực tế. Khảo sát trước chưa thấy .git và PHP/WP-CLI trên PATH; không giả định đã sẵn sàng. Không bootstrap WordPress live để audit vì hook có thể ghi dữ liệu.
- Tạo `docs/parallel/RUN_CONTEXT.md`, `docs/parallel/CONTRACTS.md`, `docs/parallel/OWNERSHIP.md` theo master. Ghi RUN_ID duy nhất, MAIN_CHAT_ID thật nếu xác nhận được, transport, BASE_COMMIT thật, map checkout C1–C5, runtime và đường dẫn report. Thêm RUN_STATE=PREPARING hoặc READY_FOR_WORK.
- Không suy chat ID từ tiêu đề gần giống hoặc tên thư mục. Chưa xác nhận ID thì FILE_ONLY; thiếu ID không chặn phần độc lập đã có checkout an toàn.
- Chưa có Git/baseline/checkout: ghi PREPARING, xuất **prompt chuẩn bị môi trường** có phạm vi cụ thể để tôi giao riêng; chưa cho worker sửa nguồn chung. base/head=null khi chưa có commit, không bịa SHA.
- Không tự tạo chat hoặc khởi chạy worker từ prompt này. Tôi sẽ mở/dán prompt vào các chat phụ; nếu tôi yêu cầu bạn tạo/điều hành chat sau thì dùng đúng công cụ, quyền và số slot thực tế.

**2. Tạo prompt giao việc riêng, sẵn để copy.**
- C1 theme/liên hệ/blog UI/responsive; C2 commerce/sản phẩm/nội dung; C3 plugin/chatbot; C4 hardening/vận hành/giấy phép; C5 nhật ký/tài liệu.
- Đọc template tại `docs/superpowers/prompts/2026-12-07-medbrew/C1-theme.md` đến `C5-evidence-docs.md`. Mỗi bản giao việc phải có RUN_ID, checkout, BASE_COMMIT, contract version, task đã mở và report path thật, không để người dùng đoán placeholder.
- Một file một chủ ghi; giữ interface master. DB/server là manifest chuyển cho đầu mối được giao riêng, không cho các chat ghi đồng thời. C4 đo cuối/C5 chốt docs sau bản tích hợp có bằng chứng.

**3. Nhận và kiểm báo cáo.**
- Dùng schema v1 master, kiểm RUN_ID/contract/base/head, diff thật, ownership, lệnh/exit code/target/time/evidence. READY_FOR_REVIEW chưa phải DONE; NOT_RUN không tính PASS. Báo cáo cũ/ngoài phạm vi/thiếu bằng chứng thì phản hồi đúng phần cần bổ sung.
- Nhận diện bản bàn giao bằng RUN_ID + CHAT_ID + head_commit; gửi lại cùng bản thì chỉ cập nhật xác nhận nhận, không tạo công việc lặp. Khi head=null, đối chiếu thêm task ID và thời điểm report thay vì gộp nhầm các báo cáo audit.
- Nhận report/evidence sạch từ checkout đăng ký, lưu bản nhận vào `docs/parallel/reports/<RUN_ID>/` và `docs/parallel/evidence/<RUN_ID>/` ở workspace điều phối. Cùng source/destination thì chỉ đọc, không ghi đè. Không copy source nghiệp vụ, config/log thô để nhận báo cáo.
- Chỉ bạn cập nhật `docs/PROGRESS.md`, `docs/parallel/ACCEPTANCE.md` và hợp đồng chung. Đổi hợp đồng phải tăng version, liệt kê chat cần kiểm lại. Giữ riêng trạng thái code đã review với trạng thái đã tích hợp/kiểm staging/live.

**4. Liên lạc với các chat phụ.**
- Tôi cho phép bạn gửi yêu cầu bổ sung, phản hồi review và lệnh tiếp tục **chỉ tới các chat C1–C5 của đợt này có ID đã xác nhận trong RUN_CONTEXT**. Không nhắn người hoặc chat ngoài danh sách.
- Khi có ID thật, dùng wait_threads để theo dõi theo khả năng công cụ; native subagent nếu được giao dùng sau thì dùng collaboration. FILE_ONLY: đọc/nhận file trong checkout đăng ký khi kiểm tra hoặc nhận thông báo; không dựng polling vô hạn/automation chưa được yêu cầu.
- Chỉ xác nhận đã gửi/nhận khi có kết quả công cụ, không hứa tự đánh thức chat đã dừng. Nếu cần tôi chuyển prompt do thiếu tool, xuất chính xác nội dung và chat đích.

**5. Báo lại cho tôi.**
- Bảng ngắn: Chat | Task | Trạng thái | PASS/FAIL/NOT_RUN | Evidence | Việc tiếp theo.
- Nêu blocker, điều kiện mở khóa và quyết định chung; gom đầu vào thật sự thiếu, không hỏi lặp giữa các chat. Tiếp tục phần độc lập có đủ thông tin.
- Không bịa giá, commit/author, sự kiện AI, PageSpeed/index/restore. Che secrets `***REDACTED***`; chỉ đọc log phiên được chọn.

Bắt đầu bằng đọc tài liệu, kiểm điều kiện điều phối và tạo context/prompt giao việc. Chưa có tích hợp/kiểm chứng thực tế thì giữ PENDING_REVIEW/BLOCKED phù hợp và đề xuất bước kế tiếp.
