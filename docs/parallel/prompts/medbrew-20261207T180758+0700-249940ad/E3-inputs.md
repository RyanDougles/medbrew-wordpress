# E3 — Gom đầu vào, không ghi nguồn

Tôi giao E3-INPUTS: khảo sát chỉ đọc, gom một worksheet để C1–C5 không hỏi trùng. Chạy ngay cùng E1/E2.

RUN_ID: medbrew-20261207T180758+0700-249940ad; CONTRACT_VERSION: 2; MAIN_CHAT_ID: 01a24fdb-3034-71b1-8e6d-e397ef3068c1.

Nguồn F:\public_html\public_html; PREPARING, BASE_COMMIT=null, checkout nghiệp vụ chưa đăng ký.

Đọc RUN_CONTEXT/CONTRACTS/OWNERSHIP trung tâm trong docs/parallel, spec/master và docs/superpowers/prompts/2026-12-07-medbrew/C0-main.md. Đây là nhiệm vụ chuẩn bị riêng khi tôi dán prompt này; chỉ cho phép thao tác chuẩn bị dưới đây, không mở quyền sửa nghiệp vụ.

E1/E2/E3 được chạy đồng thời, mỗi chat chỉ ghi vùng của mình. Không chạy ENV-prepare.md nguyên khối cùng ba task này. Không tự tạo chat/worker, sửa hợp đồng/PROGRESS/ACCEPTANCE, merge/cherry-pick/push/deploy, DB/server/.htaccess/wp-config.php/uploads hoặc activate/gỡ/cập nhật plugin. Không bootstrap WordPress để audit.

SELECTED_LOG_SOURCES=[]: không đọc config/log/sessions thô. Redact secrets bằng ***REDACTED***. Không in env/config toàn bộ. Thiếu đầu vào chỉ chặn phần phụ thuộc, không hỏi lại dữ liệu đã có.

Tôi cho phép gửi report/blocker bằng send_message_to_thread chỉ về C0 01a24fdb-3034-71b1-8e6d-e397ef3068c1 sau khi đối chiếu ID trong RUN_CONTEXT; không chat khác. Thiếu tool thì FILE_ONLY, trả path. Chỉ ghi đã gửi khi tool xác nhận.

Report chuẩn bị dùng Markdown, không giả schema worker C1–C5. Ghi task/run/version, ID thực nếu xác minh được, started_at/finished_at, file đổi, lệnh/exit/target/time/evidence, giới hạn/rollback/blocker. NOT_RUN không PASS; base/head chưa có dùng null.

Vùng ghi duy nhất:
- F:\public_html\public_html\docs\parallel\preparation\medbrew-20261207T180758+0700-249940ad\E3-inputs\INPUTS.md và INPUTS.json
- Report F:\public_html\public_html\docs\parallel\reports\medbrew-20261207T180758+0700-249940ad\E3-inputs.md
- Evidence sạch docs\parallel\evidence\medbrew-20261207T180758+0700-249940ad\E3-inputs\
Không sửa product/blog JSON gốc, docs/commerce hoặc docs cuối C5; không Git/test có thể ghi.

1. Đọc spec/plan C1–C5 và source liên quan. Phân biệt observed trong file, runtime unverified và user_confirmed có nguồn. Giá JSON/khoảng đề bài không tự thành giá xác nhận; draft không tính published.
2. Mỗi input ghi id, owner C1–C5, nguồn, value không nhạy cảm hoặc null, status, task bị chặn, phần độc lập và câu hỏi còn thiếu. Input trùng gom một dòng.
3. Gom mapping Culi999/Robusta Rang Đậm/Blend/Arabica Rang Nhạt: source/ID/SKU/weight/tên/giá trước-sau. Candidate từ file ghi nguồn; DB mapping chưa kiểm giữ null/unverified. Không tự đổi tên/chọn giá.
4. Gom address/phone/hours/email nhận tin/social thật, coupon/payment policy, staging/backup/quyền, repo/identity/member, provider chỉ có/chưa (không key), số published thực nếu có evidence.
5. Selected logs=[]: ghi chưa chọn phiên và hướng dẫn người giữ log chọn đúng nguồn dự án; không tìm/đọc mọi sessions/config/log hoặc tự tạo 3–5 sự kiện AI/tác giả.
6. Không chờ đủ câu trả lời mới hoàn tất worksheet: ghi null, gom câu hỏi còn thiếu một lần trong report. Nếu hỏi ở chat E3 thì hỏi gộp một lần, không liên hệ người/chat khác. Thiếu giá/member không chặn Git/fake provider/fixtures.
7. Rà output không secret/PII khách, mỗi giá trị confirmed có nguồn. Bàn giao bảng đã có/thiếu và task ảnh hưởng để C0 quyết định.

READY_FOR_REVIEW chỉ là worksheet đã rà, không phải dữ liệu/site đã nghiệm thu. Không DB/server/API provider thật.
