# MedBrew — Bộ prompt và lịch chạy

RUN_ID: medbrew-20261207T180758+0700-249940ad; contract v2; RUN_STATE PREPARING. Chưa tạo chat hoặc khởi chạy worker.

**Bắt đầu:** mở 3 chat riêng, copy toàn bộ E1/E2/E3 vào đúng chat. Ba prompt này chạy song song được ngay. Xem [lịch và dependency](RUN_ORDER.md).

| Chat | Prompt copy | Phạm vi | Khi chạy |
|---|---|---|---|
| E1 | [Runtime và baseline tests](E1-runtime.md) | Runtime portable/test trên snapshot riêng | Ngay, cùng E2/E3 |
| E2 | [Git baseline và checkout riêng](E2-git-checkouts.md) | Duy nhất ghi Git/root scaffold/worktrees | Ngay, cùng E1/E3 |
| E3 | [Dữ liệu đầu vào](E3-inputs.md) | Worksheet, source chỉ đọc | Ngay, cùng E1/E2 |
| C0 | [Nhận kết quả chuẩn bị](C0-resume-after-preparation.md) | Xác minh, đăng ký, điền prompt thực thi | Dán lại vào C0 khi có report |

**Sau khi C0 mở task với SHA/checkout thật:** lịch khuyến nghị A=C1+C2+C3, B=C4+C5. Các prompt dưới hiện vẫn preflight vì chưa có Git/base/checkout thật; không dùng để sửa source ngay.

| Chat | Prompt | Nghiệp vụ |
|---|---|---|
| C1 | [Theme](C1-theme.md) | Liên hệ/blog UI/responsive |
| C2 | [Commerce/content](C2-commerce-content.md) | Sản phẩm/checkout/import/nội dung |
| C3 | [Plugin/chatbot](C3-plugin-chatbot.md) | medbrew-core/Gemini |
| C4 | [Operations](C4-operations.md) | Hardening/runbook/license/performance |
| C5 | [Evidence/docs](C5-evidence-docs.md) | Extractor/nhật ký/docs vấn đáp |

C4 audit/runbook và C5 extractor/khung docs có thể làm cùng A khi đủ tài nguyên, checkout và task được mở. C4 đo cuối/C5 chốt docs phải chờ cùng integrated HEAD/evidence thật. Ghi DB/server/deploy tuần tự theo nhiệm vụ riêng.

[ENV-prepare nguyên khối](ENV-prepare.md) là phương án thay thế dùng một chat cho môi trường; **không chạy cùng E1/E2/E3** vì trùng nhiệm vụ Git/runtime.

C0 chưa được giao tự tạo chat/worker. Chưa có ID E1–E3/C1–C5 xác nhận, không suy từ tên. Prompt chuẩn bị có vùng ghi riêng và report path cụ thể; base/checkout chưa có vẫn null, không bắt người dùng đoán.

Tài liệu: [RUN_CONTEXT](../../RUN_CONTEXT.md), [CONTRACTS v2](../../CONTRACTS.md), [OWNERSHIP v2](../../OWNERSHIP.md), [AUDIT_REPORT](../../../AUDIT_REPORT.md), [PROGRESS](../../../PROGRESS.md), [ACCEPTANCE](../../ACCEPTANCE.md).

Baseline C0: [checks](../../evidence/medbrew-20261207T180758+0700-249940ad/C0/checks.json). Kiểm tra bộ prompt v2 lưu tại docs/parallel/evidence/medbrew-20261207T180758+0700-249940ad/C0/prompt-parallel-review.json.
