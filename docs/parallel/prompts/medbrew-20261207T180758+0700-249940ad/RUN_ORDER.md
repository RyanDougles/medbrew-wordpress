# MedBrew — Thứ tự và khả năng chạy song song

RUN_ID medbrew-20261207T180758+0700-249940ad; contracts v2; hiện PREPARING. Đây là hướng dẫn giao việc, chưa chat nào được khởi chạy.

## Mở ngay 3 chat riêng

| Chat | Copy prompt | Chạy cùng | Vùng ghi |
|---|---|---|---|
| E1 | [Runtime và baseline tests](E1-runtime.md) | E2 + E3 | Runtime/snapshot riêng; report/evidence E1 |
| E2 | [Git baseline và checkout](E2-git-checkouts.md) | E1 + E3 | Git/root scaffold/worktrees; report/evidence E2 |
| E3 | [Dữ liệu đầu vào](E3-inputs.md) | E1 + E2 | Worksheet riêng; report/evidence E3 |

E1/E3 không sửa source chung. E2 duy nhất ghi Git và stage allowlist cố định, không thu artifact E1/E3 đang ghi. E1 chạy fixture có thể ghi trên bản sao riêng ngoài repo.

Không chạy ENV-prepare.md nguyên khối cùng E1/E2/E3 vì trùng việc. Nếu đã có ENV-PREP đang chạy, giữ một đầu mối Git, không mở E2 thứ hai.

## Nhận kết quả

Dán [C0 nhận báo cáo](C0-resume-after-preparation.md) lại vào C0 hiện tại. E2 có thể xong trước E1; C0 mở task khi base/checkout/runtime của task đó đủ. Thiếu giá/social/member không chặn fake provider/fixture độc lập.

## Sau khi C0 phát prompt thực thi bằng SHA/checkout thật

| Đợt | Chạy song song | Điều kiện |
|---|---|---|
| A | [C1 theme](C1-theme.md) + [C2 commerce](C2-commerce-content.md) + [C3 chatbot](C3-plugin-chatbot.md) | READY_FOR_WORK, task mở, checkout riêng cùng base, prompt cập nhật |
| B | [C4 operations](C4-operations.md) + [C5 evidence/docs](C5-evidence-docs.md) | Checkout/runtime đủ; làm phần code/runbook/khung tài liệu độc lập |
| Sau tích hợp | C4 đo cuối + C5 chốt docs | Cùng integrated HEAD, target và evidence thật; source không đổi trong lúc đo |

Chat độc lập đủ tài nguyên: C4 audit/runbook, C5 extractor/khung docs có thể bắt đầu cùng A sau khi có checkout. A/B giới hạn 3 chat làm việc là khuyến nghị dễ theo dõi; native subagent nếu được giao dùng sau có 4 slot gồm C0, tối đa 3 worker.

Tuần tự bắt buộc: baseline trước worktrees; review trước đề nghị tích hợp; DB/server/deploy chỉ một đầu mối được giao riêng. Đo cuối/chốt docs sau integration. Hiện 5 prompt C1–C5 vẫn preflight, chưa được dùng sửa source.

Master plan không đổi; hợp đồng v2 chỉ bổ sung phân quyền chuẩn bị. Không tự điền SHA/checkout giả.
