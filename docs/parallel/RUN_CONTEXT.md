# MedBrew — Run context

RUN_ID: `medbrew-20261207T180758+0700-249940ad`
RUN_STATE: `PREPARING`
CONTRACT_VERSION: `2`
CREATED_AT: `2026-12-07T18:07:58.2431707+07:00`
COORDINATOR_WORKSPACE: `F:\public_html\public_html`
MAIN_CHAT_ID: `01a24fdb-3034-71b1-8e6d-e397ef3068c1`
MAIN_CHAT_ID_VERIFICATION: CODEX_THREAD_ID và read_thread(includeTurns=false) xác nhận cùng ID, cwd và host local; không suy từ tiêu đề.
TRANSPORT: `separate_chat`
REPORT_DELIVERY: `FILE_ONLY` trong đợt chuẩn bị.
BASE_COMMIT: `null`
INTEGRATION_HEAD: `null`

## Quyền và checkout

Áp dụng C0-main.md: C0 chỉ khảo sát, lập context/hợp đồng/prompt, nhận/review report và cập nhật tài liệu điều phối. M1 giới hạn review/đề nghị tích hợp. Git init/baseline/worktree, sửa nghiệp vụ, merge/cherry-pick, DB/server, activate/gỡ plugin, push/deploy cần nhiệm vụ riêng. Chưa tạo chat/khởi chạy worker.

| Chat | ID thật | Checkout đăng ký | Checkout dự kiến, chưa tồn tại/được xác minh |
|---|---|---|---|
| C1 | null | null | C:\Users\user\.codex\worktrees\medbrew-20261207T180758+0700-249940ad-c1\medbrew |
| C2 | null | null | C:\Users\user\.codex\worktrees\medbrew-20261207T180758+0700-249940ad-c2\medbrew |
| C3 | null | null | C:\Users\user\.codex\worktrees\medbrew-20261207T180758+0700-249940ad-c3\medbrew |
| C4 | null | null | C:\Users\user\.codex\worktrees\medbrew-20261207T180758+0700-249940ad-c4\medbrew |
| C5 | null | null | C:\Users\user\.codex\worktrees\medbrew-20261207T180758+0700-249940ad-c5\medbrew |

Nguồn chỉ đọc khi PREPARING: `F:\public_html\public_html`. Không dùng làm checkout code chung. Null là dữ liệu thiếu thật, không phải placeholder để worker tự đoán. Snapshot audit sạch riêng cũng phải được C0 xác minh/đăng ký trước khi ghi.

## Runtime đã quan sát

| Thành phần | Đường dẫn / kết quả |
|---|---|
| Git | F:\git\Git\cmd\git.exe — 2.56.1.windows.1 |
| Repository | rev-parse/status/worktree list đều fatal not a git repository; không thấy .git ở workspace và 2 thư mục cha |
| Node | C:\Program Files\nodejs\node.exe — v26.13.0 |
| npm | C:\Program Files\nodejs\npm.ps1 |
| PHP/WP-CLI/Composer | Chưa resolve trên PATH; PHP chưa thấy ở các vị trí phổ biến đã kiểm; không kết luận toàn máy không cài |
| Playwright | Bundled package.json đã xác nhận; kết quả launch/test xem evidence thực |

BREWISTA_NODE_MODULES thật từ load_workspace_dependencies và kiểm file:
`C:\Program Files\WindowsApps\OpenAI.CodexPrimaryRuntime.v26-1205-1369-0_26.1205.1369.0_x64__3k8sg7r9htsxt\dependencies\node\node_modules`

PHP lint/fixtures hiện NOT_RUN; không cài runtime trong audit. Không gán HOME/CODEX_HOME.

## Target, đầu vào và log

- Live URL theo spec: https://nguyenhuuthro.id.vn — HTTP/SEO/index/PageSpeed chưa kiểm trong đợt này.
- Staging URL/path/DB riêng, backup và quyền thay đổi: null/chưa xác nhận.
- Repo URL/remote, baseline, tác giả được phép commit: null/chưa xác nhận; không tạo author/SHA giả.
- Giá/ID/source/SKU/trọng lượng 4 sản phẩm, thông tin quán, email nhận tin, Zalo/Facebook, thành viên: chưa xác nhận.
- Provider credential/quyền gọi: chưa xác nhận; không dán secret vào chat/report.
- SELECTED_LOG_SOURCES: `[]`. Chưa chọn phiên JSONL/config/log nào để đọc. Chỉ kiểm tồn tại config.toml, sessions, wc-logs; không mở nội dung.
- Integrated SHA và evidence C5: chưa có; không tự quét sessions hoặc dựng sự kiện AI.

## Task và gate

E1-RUNTIME, E2-GIT-CHECKOUTS, E3-INPUTS: prompt đã chuẩn bị, chưa dispatch. Có thể được người dùng mở 3 chat riêng chạy song song với vùng ghi tách biệt theo hợp đồng v2. E2 là đầu mối Git duy nhất; E1 fixture chạy bản sao ngoài repo. ENV-PREP nguyên khối chỉ là phương án thay thế, không chạy cùng E1/E2/E3.
C1-PREFLIGHT, C2-PREFLIGHT, C3-PREFLIGHT, C4-PREFLIGHT, C5-PREFLIGHT: mở **đọc/kiểm gate**, chưa dispatch. Khi chưa có checkout, chỉ trả BLOCKED trong chat.

C1-T1/T2, C2-T1/T2, C3-T1/T2, C4-T1/T2, C5-T1/T2 chưa mở quyền ghi. C0 phải cập nhật task và prompt sau khi có dữ liệu thật.

READY_FOR_WORK cần repo/baseline sạch xác minh được; checkout riêng cùng base đã đăng ký; ownership/contracts rõ; runtime/target/baseline kết quả đủ cho task được mở. Thiếu ID worker chỉ chuyển FILE_ONLY, không chặn phần độc lập đã có checkout an toàn. Gate live/data/log/integration chỉ chặn phần phụ thuộc.

Thứ tự và prompt copy: [RUN_ORDER](prompts/medbrew-20261207T180758+0700-249940ad/RUN_ORDER.md). Sau report E1/E2/E3, dùng prompt C0-resume-after-preparation để C0 xác minh và phát lại C1–C5 với base/checkout thật. Worker phải đọc context trung tâm này; bản PREPARING cũ trong checkout baseline không là nguồn quyền hiện tại. Chưa có runtime/base/checkout mới được nhận.

## Report và liên lạc

Nơi nhận report thực: `F:\public_html\public_html\docs\parallel\reports\medbrew-20261207T180758+0700-249940ad\C1.json` đến C5.json, kèm .md. Evidence: `docs/parallel/evidence/medbrew-20261207T180758+0700-249940ad/C1/` đến C5/.

Chưa có checkout nghiệp vụ: C1–C5 chỉ trả report BLOCKED bằng text; C0 lưu bản nhận sau kiểm nguồn. Khi đã đăng ký checkout: C1–C5 ghi cùng relative path trong checkout của mình; C0 chỉ nhận report/evidence sạch, không source/config/log thô. E1–E3 có quyền riêng v2 ghi đúng report/evidence chuẩn bị của mình như OWNERSHIP. Cùng nguồn/đích thì chỉ đọc, không ghi đè.

Allowlist ID C1–C5 mà C0 được nhắn: `[]`. Chưa nhắn chat nào; không tạo chat/native subagent, polling vô hạn/automation. MAIN_CHAT_ID đã xác nhận để nhận báo cáo khi prompt cấp quyền. Nếu được giao native sau: 4 slot gồm chính, tối đa 3 worker.

Prompt: [Danh sách](prompts/medbrew-20261207T180758+0700-249940ad/README.md).
