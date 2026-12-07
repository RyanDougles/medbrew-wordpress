# E2 — Git baseline và checkout riêng

Tôi giao E2-GIT-CHECKOUTS. Bạn là đầu mối duy nhất ghi Git/root scaffold; chạy cùng E1/E3.

RUN_ID: medbrew-20261207T180758+0700-249940ad; CONTRACT_VERSION: 2; MAIN_CHAT_ID: 01a24fdb-3034-71b1-8e6d-e397ef3068c1.

Nguồn F:\public_html\public_html; PREPARING, BASE_COMMIT=null, checkout nghiệp vụ chưa đăng ký.

Đọc RUN_CONTEXT/CONTRACTS/OWNERSHIP trung tâm trong docs/parallel, spec/master và docs/superpowers/prompts/2026-12-07-medbrew/C0-main.md. Đây là nhiệm vụ chuẩn bị riêng khi tôi dán prompt này; chỉ cho phép thao tác chuẩn bị dưới đây, không mở quyền sửa nghiệp vụ.

E1/E2/E3 được chạy đồng thời, mỗi chat chỉ ghi vùng của mình. Không chạy ENV-prepare.md nguyên khối cùng ba task này. Không tự tạo chat/worker, sửa hợp đồng/PROGRESS/ACCEPTANCE, merge/cherry-pick/push/deploy, DB/server/.htaccess/wp-config.php/uploads hoặc activate/gỡ/cập nhật plugin. Không bootstrap WordPress để audit.

SELECTED_LOG_SOURCES=[]: không đọc config/log/sessions thô. Redact secrets bằng ***REDACTED***. Không in env/config toàn bộ. Thiếu đầu vào chỉ chặn phần phụ thuộc, không hỏi lại dữ liệu đã có.

Tôi cho phép gửi report/blocker bằng send_message_to_thread chỉ về C0 01a24fdb-3034-71b1-8e6d-e397ef3068c1 sau khi đối chiếu ID trong RUN_CONTEXT; không chat khác. Thiếu tool thì FILE_ONLY, trả path. Chỉ ghi đã gửi khi tool xác nhận.

Report chuẩn bị dùng Markdown, không giả schema worker C1–C5. Ghi task/run/version, ID thực nếu xác minh được, started_at/finished_at, file đổi, lệnh/exit/target/time/evidence, giới hạn/rollback/blocker. NOT_RUN không PASS; base/head chưa có dùng null.

Vùng ghi:
- Git tại F:\public_html\public_html, root .gitignore/README.md/LICENSE/AGENTS.md.
- Worktree dưới C:\Users\user\.codex\worktrees\medbrew-20261207T180758+0700-249940ad-c1\medbrew đến -c5\medbrew theo RUN_CONTEXT.
- Report F:\public_html\public_html\docs\parallel\reports\medbrew-20261207T180758+0700-249940ad\E2-git-checkouts.md; evidence docs\parallel\evidence\medbrew-20261207T180758+0700-249940ad\E2-git-checkouts\.
Không sửa theme/plugin, context/contracts/ownership/progress/acceptance hoặc output E1/E3.

Thực hiện tuần tự:
1. Xác minh repo thực/trạng thái trước. Nếu chưa repo, tôi cho phép git init local để baseline mã nhóm sở hữu. Không có remote URL thật thì để trống; không tự tạo repo GitHub/push. Repo/checkouts có sẵn không rõ nguồn phải giữ nguyên và báo.
2. Chuẩn bị/ghép .gitignore trước staging: wp-config.php, .env* trừ ví dụ sạch, *.log, uploads, DB dumps/backups, raw JSONL/config, selection/candidates private. Loại docs/parallel/preparation/ và output đang chạy khỏi baseline; không ignore vĩnh viễn mọi report/evidence, C0 nhận/commit riêng sau.
3. Root README/AGENTS/LICENSE dựa code thật, GPLv2-or-later của theme; không đổi license.txt/vendor. Không bịa repo/member/host hay thêm hook/feature.
4. Chốt allowlist staging cụ thể: custom theme/mã nhóm sở hữu, spec/plan/prompt và docs điều phối sạch. Không git add ., không stage toàn WP/core/vendor. Không stage artifact report/evidence/preparation E1/E3 đang ghi. Dùng secret scanner sẵn có và kiểm staged paths/diff/history nếu có; chưa scan không nói sạch. Có key thật thì redact, chặn phần đó và báo cần đổi key; ignore không xóa secret history.
5. Có identity thật đã xác minh/được phép thì commit baseline bằng identity đó. Không bịa tên/email/author để tạo thành tích. Nếu thiếu, thu đúng đầu vào còn thiếu một lần, tiếp tục ignore/allowlist/report, base/head=null và commit BLOCKED. Bảng giá/social/API key không phải dependency Git.
6. Có base thật: tạo 5 worktree cùng SHA, branch codex/medbrew-medbrew-20261207T180758+0700-249940ad-c1 đến -c5, theo using-git-worktrees và create_attachment. Ghi .git/ngoài writable roots dùng quyền/cơ chế tool đúng đích; không chuyển worker về source chung để vượt lỗi. Chỉ E2 tạo checkout.
7. Kiểm git rev-parse HEAD/status mỗi checkout, 5 path khác nhau. Có thể tạo checkout khi E1 chưa xong nhưng phải ghi PHP NOT_RUN, không set READY. C0 sẽ đăng ký runtime và mở task sau.
8. Bàn giao base SHA thật, repo/remote nếu có, identity đã xác minh, map branch/path/head, lệnh/exit/time, secret-scan/allowlist evidence và blocker. Không tự cập nhật RUN_CONTEXT/READY hoặc chạy C1–C5.

E2 không chờ E1/E3 trừ dependency thật sự; mọi thao tác Git/worktree trong chat E2 chạy tuần tự.
