# MedBrew — Tiến độ điều phối

RUN_ID: `medbrew-20261207T180758+0700-249940ad`; contract v2; RUN_STATE `PREPARING`. C0 duy nhất cập nhật file này. Đợt hiện tại: chuẩn bị/review, chưa triển khai nguồn.

| Chat | Task | Trạng thái | PASS/FAIL/NOT_RUN | Evidence | Việc tiếp theo |
|---|---|---|---|---|---|
| C0 | Context/contracts/ownership/prompts | PENDING_REVIEW | Node syntax PASS; frontend 59/59 PASS; Git gate FAIL 128; PHP NOT_RUN | [checks](parallel/evidence/medbrew-20261207T180758+0700-249940ad/C0/checks.json) | Bàn giao bộ prompt và điều kiện mở khóa |
| E1 | Runtime và baseline tests | Chưa giao | NOT_RUN | [Prompt E1](parallel/prompts/medbrew-20261207T180758+0700-249940ad/E1-runtime.md) | Chạy ngay cùng E2/E3, fixture trên snapshot riêng |
| E2 | Git/baseline/checkouts | Chưa giao | NOT_RUN | [Prompt E2](parallel/prompts/medbrew-20261207T180758+0700-249940ad/E2-git-checkouts.md) | Chạy ngay cùng E1/E3, duy nhất ghi Git |
| E3 | Worksheet đầu vào | Chưa giao | NOT_RUN | [Prompt E3](parallel/prompts/medbrew-20261207T180758+0700-249940ad/E3-inputs.md) | Chạy ngay cùng E1/E2, chỉ đọc source |
| C1 | C1-PREFLIGHT; T1/T2 chưa mở | BLOCKED, chưa giao | NOT_RUN | Chưa có report C1 | Checkout/base thật rồi mở liên hệ/blog/UI |
| C2 | C2-PREFLIGHT; T1/T2 chưa mở | BLOCKED, chưa giao | NOT_RUN | Chưa có report C2 | Checkout/base và mapping giá/source; manifest, không DB write |
| C3 | C3-PREFLIGHT; T1/T2 chưa mở | BLOCKED, chưa giao | NOT_RUN | Chưa có report C3 | Checkout/base; fake provider độc lập trước live |
| C4 | C4-PREFLIGHT; T1/T2 chưa mở | BLOCKED, chưa giao | NOT_RUN | Chưa có report C4 | Checkout/base; đo cuối sau integration và target |
| C5 | C5-PREFLIGHT; T1/T2 chưa mở | BLOCKED, chưa giao | NOT_RUN | Chưa có report C5 | Checkout/base; selection/thành viên; chốt docs sau integration |

## Barrier và gate

- BASE_COMMIT=null, INTEGRATION_HEAD=null; checkout C1–C5=null. Không tự fan-out ghi source.
- Chưa có report code được review hoặc đề nghị merge cụ thể. Integrated/staging/live đều NOT_RUN.
- Live HTTP/index, PHP, số bài published, checkout/coupon/payment/contact/provider thật, Mobile PageSpeed, backup restore, license provenance và GitHub contributions chưa có bằng chứng nghiệm thu.
- MAIN_CHAT_ID đã xác nhận; ID worker chưa có nên không nhắn chat. Thiếu ID riêng không chặn công việc độc lập khi checkout an toàn đã được đăng ký.
- Chưa chọn log AI; không đọc sessions/config hoặc tạo sự kiện để đủ số lượng.

## Giao việc và tiếp nhận

Danh sách prompt copy: [README đợt này](parallel/prompts/medbrew-20261207T180758+0700-249940ad/README.md), [lịch song song](parallel/prompts/medbrew-20261207T180758+0700-249940ad/RUN_ORDER.md). Giao E1/E2/E3 song song, sau report dùng C0-resume-after-preparation. ENV-PREP nguyên khối là phương án thay thế, không chạy cùng ba chat đó. 5 prompt C1–C5 hiện chỉ preflight, base/checkout vẫn null.

Chưa có bản bàn giao C1–C5 được nhận, nên không có receipt/dedup key. Khi nhận: kiểm RUN_ID/contract/base/head, diff/ownership và evidence. head=null thêm task ID/thời điểm; giữ READY_FOR_REVIEW khác DONE. C0 không tự merge/áp dụng môi trường theo scope hiện tại.
