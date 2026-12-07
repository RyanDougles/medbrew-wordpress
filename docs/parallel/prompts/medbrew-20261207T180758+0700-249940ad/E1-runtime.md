# E1 — Runtime và baseline kiểm thử

Tôi giao E1-RUNTIME: xác định runtime thật và kiểm thử trên bản sao audit riêng. Chạy ngay cùng E2/E3.

RUN_ID: medbrew-20261207T180758+0700-249940ad; CONTRACT_VERSION: 2; MAIN_CHAT_ID: 01a24fdb-3034-71b1-8e6d-e397ef3068c1.

Nguồn F:\public_html\public_html; PREPARING, BASE_COMMIT=null, checkout nghiệp vụ chưa đăng ký.

Đọc RUN_CONTEXT/CONTRACTS/OWNERSHIP trung tâm trong docs/parallel, spec/master và docs/superpowers/prompts/2026-12-07-medbrew/C0-main.md. Đây là nhiệm vụ chuẩn bị riêng khi tôi dán prompt này; chỉ cho phép thao tác chuẩn bị dưới đây, không mở quyền sửa nghiệp vụ.

E1/E2/E3 được chạy đồng thời, mỗi chat chỉ ghi vùng của mình. Không chạy ENV-prepare.md nguyên khối cùng ba task này. Không tự tạo chat/worker, sửa hợp đồng/PROGRESS/ACCEPTANCE, merge/cherry-pick/push/deploy, DB/server/.htaccess/wp-config.php/uploads hoặc activate/gỡ/cập nhật plugin. Không bootstrap WordPress để audit.

SELECTED_LOG_SOURCES=[]: không đọc config/log/sessions thô. Redact secrets bằng ***REDACTED***. Không in env/config toàn bộ. Thiếu đầu vào chỉ chặn phần phụ thuộc, không hỏi lại dữ liệu đã có.

Tôi cho phép gửi report/blocker bằng send_message_to_thread chỉ về C0 01a24fdb-3034-71b1-8e6d-e397ef3068c1 sau khi đối chiếu ID trong RUN_CONTEXT; không chat khác. Thiếu tool thì FILE_ONLY, trả path. Chỉ ghi đã gửi khi tool xác nhận.

Report chuẩn bị dùng Markdown, không giả schema worker C1–C5. Ghi task/run/version, ID thực nếu xác minh được, started_at/finished_at, file đổi, lệnh/exit/target/time/evidence, giới hạn/rollback/blocker. NOT_RUN không PASS; base/head chưa có dùng null.

Vùng ghi duy nhất:
- Runtime, snapshot và temp: C:\Users\user\.codex\visualizations\2026\12\07\01a24fdb-3034-71b1-8e6d-e397ef3068c1\medbrew-preparation\medbrew-20261207T180758+0700-249940ad\E1-runtime\
- Report: F:\public_html\public_html\docs\parallel\reports\medbrew-20261207T180758+0700-249940ad\E1-runtime.md
- Evidence sạch: F:\public_html\public_html\docs\parallel\evidence\medbrew-20261207T180758+0700-249940ad\E1-runtime\
Không ghi source/Git/worktree/root docs hoặc vùng E2/E3.

1. Tìm PHP/Node/Playwright thực từ PATH/vị trí cài hợp lý, ghi executable+version. Node hiện C:\Program Files\nodejs\node.exe; bundled node_modules đã xác nhận trong RUN_CONTEXT.
2. Nếu thiếu PHP, tôi cho phép thiết lập PHP portable riêng trong vùng runtime trên để test: tra nguồn Windows chính thức php.net/windows.php.net lúc thực thi, kiểm checksum nguồn phát hành trước chạy. Không cài admin/global/service hoặc sửa PATH hệ thống; không thay/chọn version production. Thiếu prerequisite/quyền tải/chạy thì báo đúng blocker, không tự cài hệ thống.
3. Tạo snapshot tối thiểu giữ cấu trúc wp-content/themes/brewista và MU-plugin liên quan nếu có; không wp-config/uploads/DB/vendor/log. Ghi SHA256 file nguồn/bản sao và timestamp. Đây là bản sao audit, không checkout triển khai. E2 không sửa mã nghiệp vụ nên không cần chờ Git.
4. Đọc test trước; chỉ chạy fixture độc lập không WP/DB/side effect ngoài snapshot. PHP lint và 7 fixture hiện có chạy tuần tự bằng PHP thật. Test có thể sửa content pack dùng bản sao disposable riêng. Không sửa source để làm baseline xanh; MU hardening thiếu là lỗi baseline bàn giao C4.
5. Ghi từng command/exit/time/target/output sạch. Node syntax và 59 frontend tests C0 đã PASS; không chạy lặp khi source/runtime liên quan không đổi. Nếu phải chạy lại, ghi lý do và chỉ routes mock.
6. Đối chiếu SHA256 nguồn không đổi, bàn giao php_executable/php_version, Node/package/Chrome paths thật, source manifest và bảng test. PHP test version không chứng minh hosting. C0 sẽ so manifest với base E2; khác bản phải kiểm lại phần phù hợp.
7. WP-CLI chỉ tìm/xác minh CLI, không nạp site/eval/eval-file/option/post list lên live. --skip-themes không bảo đảm không ghi. Chưa staging riêng thì WP/DB runtime NOT_RUN.

Xong trả READY_FOR_REVIEW cho báo cáo môi trường hoặc BLOCKED nếu runtime không dùng được, không chốt dự án DONE.
