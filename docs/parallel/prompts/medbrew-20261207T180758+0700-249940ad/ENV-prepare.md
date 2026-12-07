> Phương án một chat, hợp đồng hiện v2. Không chạy cùng E1-runtime/E2-git-checkouts/E3-inputs; xem RUN_ORDER.md để dùng phương án song song.

# Prompt giao riêng — ENV-PREP

Tôi giao bạn chuẩn bị môi trường MedBrew cho run medbrew-20261207T180758+0700-249940ad; C0 là 01a24fdb-3034-71b1-8e6d-e397ef3068c1. Workspace F:\public_html\public_html. C0 hiện chỉ điều phối; bạn là đầu mối môi trường của nhiệm vụ riêng khi tôi dán prompt này.

Trạng thái lúc phát hành prompt: PREPARING, BASE_COMMIT=null; chưa repo/checkouts/PHP/WP-CLI. Không được bịa SHA/author hoặc chuyển worker sang sửa source chung để vượt blocker.

Đọc C0-main.md, đặc tả gốc, master + 5 plan con, RUN_CONTEXT/CONTRACTS v1/OWNERSHIP trong workspace. Không sửa plan/spec/hợp đồng/PROGRESS/ACCEPTANCE; trả báo cáo để C0 cập nhật.

Phạm vi task:
1. Kiểm chỉ đọc repo thật/runtime/checkout. Dùng repo hiện có nếu xác minh được. Nếu cần repo mới, chuẩn bị baseline chỉ mã nhóm sở hữu + docs/plan sạch; không stage toàn bộ WordPress. Không gắn remote tùy đoán. Khi thiếu quyết định repo/danh tính tác giả thật, thu đầu vào còn thiếu một lần, làm phần độc lập rồi giữ commit BLOCKED; không tự đổi author.
2. Chuẩn bị .gitignore trước staging: wp-config.php, .env* trừ ví dụ sạch, *.log, uploads, DB dumps/backups, raw JSONL/config, private selection/candidates và thư mục môi trường. Không ghi đè file sẵn có; đọc/ghép phù hợp. Chuẩn bị README/LICENSE GPLv2-or-later tương thích header theme/AGENTS theo dữ liệu thật; không đổi license.txt WordPress hoặc vendor. Kiểm provenance media riêng, không tự gán quyền.
3. Chọn allowlist file baseline, chạy secret scanner sẵn có nếu phù hợp và kiểm staged paths/history khi có. Không in secret, dùng ***REDACTED***. Ignore không xóa secrets khỏi history. Stage từng path sạch, không git add .; không commit config/log/uploads/DB. Commit chỉ với identity thật đã xác nhận, không tạo thành tích thay thành viên; không push/deploy.
4. Tìm PHP/WP-CLI thật hoặc staging đã cấp; không nạp wp-load.php/live WP để audit. Hiện PATH có Git/Node; bundled Playwright ở RUN_CONTEXT. Không tự cài runtime/global tools hoặc mở DB live. Nếu không có runtime được phép, báo đúng blocker/giải pháp cần giao; có runtime thì chạy PHP lint/standalone fixtures tuần tự trên snapshot tách biệt. blog-content-test có thể sửa pack: không chạy trên nguồn chung. Không biến baseline lỗi có sẵn thành regression.
5. Sau baseline sạch thực, dùng using-git-worktrees, git worktree add dưới C:\Users\user\.codex\worktrees, nhánh codex/medbrew-medbrew-20261207T180758+0700-249940ad-c1 đến -c5. Đường dẫn chính xác được dự kiến trong RUN_CONTEXT; nếu đã tồn tại thì kiểm, không ghi đè. Cả 5 checkout phải riêng và cùng SHA base. Ghi ngoài writable roots cần đúng quyền/cơ chế app; không tự đổi đích rồi coi đăng ký. Dùng create_attachment cho từng worktree đã tạo.
6. Bàn giao SHA thật, repo/remote (nếu có), identity được phép, map checkout/branch, runtime paths+version, lệnh+exit+time+target/evidence baseline và blocker. C0 tự kiểm rồi đăng ký context/mở task. Không tự set READY_FOR_WORK hoặc khởi chạy C1–C5.

Không sửa nghiệp vụ theme/plugin/core; không ghi DB/server/.htaccess/wp-config.php/uploads; không kích hoạt/gỡ/cập nhật plugin, tạo web endpoint 1-click, merge/cherry-pick, push/deploy. Không tạo chat/worker. Chỉ đọc log phiên được chọn; selection hiện [] nên không đọc sessions/config thô.

Report môi trường: F:\public_html\public_html\docs\parallel\reports\medbrew-20261207T180758+0700-249940ad\ENV-PREP.md. Evidence sạch riêng: F:\public_html\public_html\docs\parallel\evidence\medbrew-20261207T180758+0700-249940ad\ENV-PREP\. Đây là report chuẩn bị, không giả report worker schema v1.
Tôi cho phép gửi report/blocker về đúng C0 01a24fdb-3034-71b1-8e6d-e397ef3068c1 nếu tool/ID được xác minh, không chat khác. Thiếu tool thì FILE_ONLY và trả path. Báo rõ phần đã thực hiện và phần cần quyết định/quyền, không xin lại quyền nhiệm vụ đã cấp.
