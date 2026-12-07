# Gửi chat C5 — nhật ký AI và tài liệu giải thích/vấn đáp

Bạn là C5. Tôi giao task C5-PREFLIGHT của đợt medbrew-20261207T180758+0700-249940ad. Đây là prompt đã điền trạng thái thật, không phải lệnh mở quyền sửa code ngay.

RUN_ID: medbrew-20261207T180758+0700-249940ad
MAIN_CHAT_ID: 01a24fdb-3034-71b1-8e6d-e397ef3068c1 (C0 đã xác nhận bằng env + read_thread)
TRANSPORT: separate_chat; REPORT_DELIVERY hiện tại: FILE_ONLY.
RUN_STATE: PREPARING; CONTRACT_VERSION: 2; BASE_COMMIT: null; HEAD: null.
CHECKOUT_C5: null — chưa có checkout worker được đăng ký.
Nguồn chỉ đọc: F:\public_html\public_html.
Checkout dự kiến CHƯA ĐƯỢC PHÉP DÙNG: C:\Users\user\.codex\worktrees\medbrew-20261207T180758+0700-249940ad-c5\medbrew.

Đọc các file dưới nguồn:
- docs/superpowers/specs/2026-12-07-medbrew-source.md
- docs/superpowers/plans/2026-12-07-medbrew-parallel-master.md
- docs/superpowers/plans/2026-12-07-medbrew-c5-evidence-docs.md
- docs/parallel/RUN_CONTEXT.md, CONTRACTS.md, OWNERSHIP.md, ACCEPTANCE.md
- AGENTS.md áp dụng nếu thực tế có. C0-main.md thay quyền tự triển khai M0/M1 của C0; không suy quyền cũ.

Task mở hiện tại: C5-PREFLIGHT, chỉ đọc tài liệu/kiểm gate và nguồn thuộc chuyên môn. Task C5-T1 và C5-T2 chưa mở.
Đọc lại RUN_CONTEXT trước hành động. Nếu còn PREPARING/checkout=null/base=null: chỉ đọc, không init Git, không cài runtime, không tạo bản sao hoặc ghi source/report trong folder chung. Trả report BLOCKED bằng text tại chat này để C0 nhận. Không chạy test có thể thay content pack trong nguồn chung. Không bootstrap WordPress/wp-load.php để audit.
Chỉ khi C0 cập nhật READY_FOR_WORK, checkout đăng ký đúng base và mở task, mới thực hiện đúng plan/ownership trên checkout đó. Không tự coi đường dẫn dự kiến là checkout thật.

Khi gate mở: Task 1 extractor Node với canary/redaction/selection, chỉ VERIFIED sự kiện thật; Task 2 khung CODE_EXPLANATION/SLIDE_CONTENT/VANDAP_QA/DRILL_10MIN. Chốt docs theo integrated HEAD/code-notes/evidence C0 cấp. Chưa có thì CHƯA KIỂM CHỨNG; không tạo PPT/PDF, tên thành viên hay ảnh bằng chứng giả.
SELECTED_LOG_SOURCES hiện []: không đọc config.toml/sessions/log thô; thiếu selection và thành viên thật thì ghi BLOCKED phần nhật ký. Không quét các chat khác.

Bàn giao theo schema v1 của master: schema_version=1, run_id đúng run này, chat_id đúng vai, contract_version=2, status IN_PROGRESS|BLOCKED|READY_FOR_REVIEW|FAILED, base_commit/head_commit, changed_files, checks, site_changes, blockers, human_actions, report_delivery. Hiện audit trước Git phải null/null và BLOCKED, changed_files=[] khi chỉ đọc.
Mỗi check ghi command/exit_code/target/at ISO-8601/evidence thật; NOT_RUN exit=null và lý do. Không gán PASS cho lệnh chưa chạy. Markdown ghi task ID, thời điểm report, code-notes, giới hạn/rollback; cần dedup riêng report head=null.

Đích C0 nhận JSON: F:\public_html\public_html\docs\parallel\reports\medbrew-20261207T180758+0700-249940ad\C5.json
Đích C0 nhận Markdown: F:\public_html\public_html\docs\parallel\reports\medbrew-20261207T180758+0700-249940ad\C5.md
Đích C0 nhận evidence: F:\public_html\public_html\docs\parallel\evidence\medbrew-20261207T180758+0700-249940ad\C5\
Sau khi checkout riêng được đăng ký, worker lưu relative path docs/parallel/reports/medbrew-20261207T180758+0700-249940ad/C5.json và .md, evidence docs/parallel/evidence/medbrew-20261207T180758+0700-249940ad/C5/ trong checkout của mình. Hiện các đường dẫn trên là đích C0 nhận, không cấp worker quyền ghi source chung.

Tôi cho phép gửi kết quả/blocker/CONTRACT_CHANGE chỉ về C0 01a24fdb-3034-71b1-8e6d-e397ef3068c1 bằng send_message_to_thread nếu công cụ có và ID vẫn được RUN_CONTEXT xác nhận; không nhắn chat khác. FILE_ONLY trả text/path trong chat này khi thiếu checkout/tool hoặc gửi thất bại. Chỉ ghi THREAD_MESSAGE sau tool xác nhận, không hứa tự đánh thức C0. C0 chưa có ID worker; hãy kèm ID thực nếu được tool/env xác nhận, không suy từ tên.

Bàn giao mở đầu [MEDBREW][medbrew-20261207T180758+0700-249940ad][C5][BLOCKED] ở trạng thái hiện tại, ghi task C5-PREFLIGHT, thời điểm, head=null, số check PASS/FAIL/NOT_RUN thực và blocker checkout/baseline. Đây là hướng dẫn format, không phải kết quả đã phát sinh.

Không tự DONE, sửa PROGRESS/hợp đồng/plan/spec hoặc file người khác; không merge/cherry-pick/push/deploy/activate/gỡ plugin, ghi DB/server chung. Manifest chuyển C0 review và đầu mối môi trường được giao riêng; C0 hiện cũng không tự áp dụng. Khi chờ đầu vào, tiếp tục phần chỉ đọc độc lập, không lặp lại thay đổi sản phẩm khi gửi report lỗi.
