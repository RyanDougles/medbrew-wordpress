# Quy tắc làm việc MedBrew

## Nguồn thẩm quyền

- Workspace điều phối: `F:\public_html\public_html`.
- Luôn đọc bản trung tâm `docs/parallel/RUN_CONTEXT.md`, `CONTRACTS.md`, `OWNERSHIP.md` và prompt task được người dùng giao tại workspace điều phối trước khi ghi. Không dùng snapshot baseline cũ để suy quyền hiện tại.
- Đặc tả/master/plan nằm trong `docs/superpowers/`. Prompt giao việc riêng và hợp đồng trung tâm giới hạn các quyền rộng hơn trong tài liệu tham chiếu.
- PREPARING chỉ mở ngoại lệ chuẩn bị đúng vùng được giao cho E1/E2/E3. C1–C5 chưa được ghi source khi chưa có task mở và checkout được C0 đăng ký.

## Git và phân quyền

- Một file một chủ ghi theo OWNERSHIP. E2 là đầu mối duy nhất chuẩn bị Git/root scaffold/worktrees của run `medbrew-20261207T180758+0700-249940ad`.
- C1–C5 làm trong checkout riêng từ base thật đã xác minh. Không chuyển các worker về thư mục nguồn chung để vượt lỗi quyền.
- Stage allowlist đường dẫn cụ thể; không `git add .`, không stage toàn WordPress/core/vendor, dữ liệu chuẩn bị riêng hoặc output E1/E3 đang thay đổi.
- Không tự đổi hợp đồng, PROGRESS, ACCEPTANCE hoặc nội dung của chủ khác. Không tạo chat/worker, merge, cherry-pick, push hoặc deploy nếu prompt riêng chưa cấp quyền.
- Dùng danh tính Git thật đã cấu hình/xác minh hoặc được người dùng cho phép. Không bịa author/email hay tạo commit để giả thành tích thành viên.

## Dữ liệu riêng và môi trường

- `SELECTED_LOG_SOURCES=[]` cho tới khi context trung tâm chỉ định nguồn được phép. Không tự đọc config, log hoặc sessions thô; không quét lịch sử AI để tìm thêm đầu vào.
- Không commit `wp-config.php`, `.env`, log, key/token/password, DB dump, backup, uploads, raw JSONL/config, selection/candidates riêng. Ví dụ cấu hình cũng phải được rà trước khi stage.
- Chỉ đọc đúng khóa Git cần xác minh identity/remote, không in toàn bộ Git/env/config. Redact giá trị nhạy cảm thành `***REDACTED***` trước mọi output/report.
- Không bootstrap WordPress để audit; hook có thể tạo trang, publish nội dung hoặc đổi options. Không ghi DB/server/`.htaccess`/`wp-config.php`/uploads, activate/gỡ/cập nhật plugin nếu chưa có nhiệm vụ riêng.
- Secret scan phải kiểm giá trị, staged paths/diff và history khi có. `.gitignore` không xóa secret đã có trong history. Key thật bị lộ phải được báo thu hồi/đổi, không in giá trị.

## Tương thích và kiểm chứng

- Thương hiệu hiển thị MedBrew; giữ theme slug/text domain `brewista`, PHP 7.4 và interface trong CONTRACTS. Không thêm hook/feature ngoài task.
- Runtime/fixture của E1 tách khỏi source và checkout E2. Chạy fixture có khả năng ghi chỉ trên bản sao disposable; không tự cài dependency từ prompt chuẩn bị Git.
- Báo lệnh, exit code, target, thời điểm và evidence thực. `NOT_RUN` không phải PASS; kế hoạch, header giấy phép và file tồn tại không chứng minh chức năng/nguồn/quyền sử dụng đã kiểm.
- Chỉ C0 đăng ký runtime/checkout, cập nhật RUN_CONTEXT/READY và nghiệm thu. Báo cáo E1–E3 dùng Markdown chuẩn bị, không giả schema C1–C5.
- Không tự đọc bảng giá/social/API key để chặn việc Git độc lập. Thiếu đầu vào chỉ chặn phần phụ thuộc, gom yêu cầu thiếu thật một lần.
