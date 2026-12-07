# MedBrew — Acceptance ledger

RUN_ID: `medbrew-20261207T180758+0700-249940ad`; contract v2. RUN_STATE PREPARING. Chỉ C0 cập nhật. Chưa có kết luận toàn dự án DONE.

| Hạng mục | Điều kiện | Review code | Integrated | Staging | Live | Trạng thái hiện tại |
|---|---|---|---|---|---|---|
| M0 điều phối | context/contracts/ownership/prompt và evidence | PENDING_REVIEW tài liệu | NOT_RUN | NOT_RUN | NOT_RUN | Chuẩn bị đã tạo; Git/checkouts còn BLOCKED |
| C1 liên hệ/blog/UI | fixture/lint, mail thật, bài thứ 25/search/related, 3 viewport | PENDING_REVIEW | NOT_RUN | NOT_RUN | NOT_RUN | BLOCKED: chưa giao/checkout/base/PHP |
| C2 commerce/content | giá/source xác nhận, coupon/2 payment đúng luồng, >=20 published thực | PENDING_REVIEW | NOT_RUN | NOT_RUN | NOT_RUN | BLOCKED: môi trường/dữ liệu |
| C3 plugin/chatbot | settings/security/rate-race/XSS, fake và live tách | PENDING_REVIEW | NOT_RUN | NOT_RUN | NOT_RUN | BLOCKED: chưa giao; provider live chưa xác nhận |
| C4 hardening/ops/license | fixture/lint; cache privacy, restore staging, Mobile >=50, provenance | PENDING_REVIEW | NOT_RUN | NOT_RUN | NOT_RUN | BLOCKED; đo cuối chờ integrated HEAD |
| C5 nhật ký/docs | 3–5 sự kiện thật, người thật, docs khớp integrated SHA, drill | PENDING_REVIEW | NOT_RUN | NOT_RUN | NOT_RUN | BLOCKED: selection/member/integration |
| G1 Google | OAuth/GSC/GA4/sitemap/requested và indexed riêng | N/A | N/A | NOT_RUN | NOT_RUN | BLOCKED: tài khoản/evidence |
| G2 GitHub | commit/push đúng identity; issue/PR cá nhân URL thật | N/A | NOT_RUN | N/A | N/A | BLOCKED: repo/identity/evidence |

Baseline C0: JS syntax exit 0 và frontend 59 pass/0 fail/0 skip exit 0 chỉ local-fixture; không đóng các gate tính năng/live. Git rev-parse exit 128 là gate môi trường FAIL; 7 PHP fixtures/lint NOT_RUN vì chưa runtime. [Bằng chứng](evidence/medbrew-20261207T180758+0700-249940ad/C0/checks.json).

## Registry nhận report

Chưa nhận report C1–C5. Không tạo report READY_FOR_REVIEW hoặc SHA thay worker.

Mỗi receipt lưu run/chat/head (head=null thêm task ID+thời điểm), nguồn checkout đăng ký hoặc provenance text, đường dẫn bản nhận sạch, tình trạng schema/diff/ownership/checks và quyết định review. Gửi lại cùng bản chỉ xác nhận receipt, không tái thực hiện công việc. Source=destination chỉ đọc. Không copy source nghiệp vụ/config/log thô vào nơi nhận.

## Gate tiếp theo

1. E1 runtime, E2 baseline/checkouts, E3 worksheet có thể chuẩn bị song song theo v2; chưa được dispatch. ENV-PREP nguyên khối chỉ là phương án thay thế. C0 so fingerprint E1 với base E2, xác minh và đăng ký rồi mở task độc lập. E3 thiếu dữ liệu/ID không tự chặn FILE_ONLY hoặc phần độc lập có checkout an toàn.
2. Mỗi worker report schema v1; NOT_RUN không PASS, stale/out-of-scope/exit!=0 mà PASS bị trả đúng phần cần bổ sung.
3. Tích hợp/DB/server/deploy cần nhiệm vụ riêng; C0 hiện review/đề nghị. C4 đo cuối/C5 chốt docs sau integration có evidence đúng HEAD/target.
4. DONE chỉ khi gate tương ứng có bằng chứng mới phù hợp. Node baseline PASS hoặc tài liệu đã tạo không thay PHP/live/restore/index/identity.
