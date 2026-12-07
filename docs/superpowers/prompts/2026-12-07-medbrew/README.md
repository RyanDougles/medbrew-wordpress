# Bộ prompt MedBrew: chat chính và các chat phụ

Copy toàn bộ nội dung file tương ứng và gửi vào chat trong cùng dự án `F:\public_html\public_html`.

| Chat | Prompt | Công việc |
|---|---|---|
| C0 | [Chat chính](C0-main.md) | Chuẩn bị điều phối, tạo prompt giao việc, nhận/kiểm kết quả, tổng hợp tiến độ |
| C1 | [Theme và liên hệ](C1-theme.md) | Theme, form liên hệ, blog UI, responsive |
| C2 | [Bán hàng và nội dung](C2-commerce-content.md) | Sản phẩm, checkout/coupon/payment, nhập nội dung |
| C3 | [Plugin và chatbot](C3-plugin-chatbot.md) | medbrew-core, social widgets, chatbot |
| C4 | [Vận hành](C4-operations.md) | Hardening, cache/SEO, backup/restore, hiệu năng, giấy phép |
| C5 | [Nhật ký và tài liệu](C5-evidence-docs.md) | Nhật ký AI đã che secrets, giải thích code và tài liệu vấn đáp |

1. Dán **C0 trước**. C0 đọc plan, công bố RUN_CONTEXT, hợp đồng, checkout riêng và trạng thái READY_FOR_WORK.
2. Dán prompt C1–C5 vào từng chat phụ. Prompt tự lấy run/ID/checkout từ RUN_CONTEXT; bạn không phải điền từng placeholder. Chưa có checkout hợp lệ thì chỉ khảo sát đọc.
3. Nếu cần chuyển một lệnh bắt đầu/bổ sung, C0 xuất bản đã điền thông tin thật cho từng chat; không nới quyền ngoài prompt bạn gửi.
4. Chat phụ lưu báo cáo và gửi về C0 nếu công cụ/ID đã xác nhận. Không gửi được thì giữ file để C0 nhận.
5. Chat chính chỉ điều phối/tiếp nhận/review. Tích hợp source, áp dụng DB và triển khai là bước được giao riêng sau đó.

Lần khảo sát trước chưa thấy Git repository hoặc PHP/WP-CLI trên PATH; C0 phải kiểm lại, bố trí checkout riêng trước khi các chat ghi code. Native subagents hiện có 4 slot gồm C0, chạy tối đa 3 worker cùng lúc; đây không phải giới hạn chung của mọi chat người dùng mở.

Native subagent trả parent; chat độc lập dùng ID C0 thật đã xác nhận. Chỉ coi gửi thành công khi tool xác nhận. Tin nhắn không được bảo đảm tự đánh thức chat đã dừng; FILE_ONLY cần C0 tiếp tục phiên điều phối để đọc/nhận file.

[Master plan](../../plans/2026-12-07-medbrew-parallel-master.md) là nguồn hợp đồng chung. Bộ prompt này thu hẹp C0 thành tiếp nhận/điều phối theo yêu cầu mới, giữ nguyên phạm vi chuyên môn của C1–C5. Việc soạn prompt không khởi chạy các nhiệm vụ trong prompt.
