# Dán lại C0 — Nhận báo cáo chuẩn bị

Tiếp tục C0 run medbrew-20261207T180758+0700-249940ad, MAIN_CHAT_ID 01a24fdb-3034-71b1-8e6d-e397ef3068c1, contracts v2. Đọc context/contracts/ownership trung tâm và RUN_ORDER.md tại F:\public_html\public_html\docs\parallel\prompts\medbrew-20261207T180758+0700-249940ad. Không tự làm thay E1–E3 hoặc khởi chạy C1–C5.

Đọc report thực tại F:\public_html\public_html\docs\parallel\reports\medbrew-20261207T180758+0700-249940ad: E1-runtime.md, E2-git-checkouts.md, E3-inputs.md nếu có. File chưa có là chưa nhận, không suy DONE/FAILED. Text report người dùng chuyển thì nhận sạch kèm provenance; nguồn=đích chỉ đọc.

1. Kiểm run/version/task/ID/provenance/time/evidence; lệnh/exit/target. Git/base/checkout phải kiểm thật; path dự kiến không phải checkout. Head=null thêm task/time khi dedup.
2. So manifest source E1 với tracked source tại base E2. Khác bản phải yêu cầu kiểm lại phần liên quan; không dùng PASS của bản khác. Baseline lỗi sẵn ghi ticket, NOT_RUN không PASS.
3. Chỉ đăng ký base/checkout/runtime thật sau xác minh; cập nhật RUN_CONTEXT/OWNERSHIP/PROGRESS/ACCEPTANCE. Đủ checkout/base/runtime cần thiết thì mở task độc lập; thiếu input E3/ID không chặn fake provider/fixtures, FILE_ONLY nếu chưa ID. Chưa đủ giữ PREPARING/BLOCKED.
4. Phát lại 5 prompt C1–C5 bằng SHA/checkout/version2/task/report path thật, không yêu cầu người dùng tự điền. Các worker đọc RUN_CONTEXT trung tâm tại F:\public_html\public_html\docs\parallel\RUN_CONTEXT.md và hợp đồng trung tâm đúng version; bản PREPARING cũ trong checkout baseline không là nguồn quyền hiện tại.
5. Lịch: C1+C2+C3 song song; C4+C5 có thể song song làm phần độc lập sau đó. Đủ tài nguyên/chat riêng thì C4 audit/runbook, C5 extractor/khung docs có thể sớm hơn trên checkout riêng. Đo cuối C4/chốt docs C5 chờ integrated HEAD+target/evidence thật.
6. Chỉ review/đề nghị tích hợp; không merge/cherry-pick/DB/server/activate/gỡ plugin/push/deploy nếu chưa giao riêng. Không tự tạo chat/worker/automation/polling vô hạn. C0 chỉ nhắn C1–C5 ID đã xác nhận trong allowlist; E1–E3 chưa thuộc allowlist, nội dung bổ sung xuất để người dùng chuyển.
7. Trả bảng ngắn task/status/PASS-FAIL-NOT_RUN/evidence/next, link 5 prompt đã cập nhật và blocker thật. Không hỏi lại dữ liệu đã có hoặc bắt mở mọi live gate trước phần độc lập.
