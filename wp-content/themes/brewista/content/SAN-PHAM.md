# Nội dung cho bốn sản phẩm cà phê

Bản nội dung này đi cùng `san-pham.json`. Khi cập nhật, chọn đúng nguồn sản phẩm và ID; không áp dụng hàng loạt theo danh mục. Giá, khối lượng, mức rang, tồn kho và ảnh giữ nguyên theo dữ liệu đang có.

## Arabica

Một gói Arabica cho những buổi tự pha và thưởng thức chậm tại nhà. Thử với V60/Pour Over hoặc máy Espresso, chọn kiểu xay tương ứng và điều chỉnh lượng nước để tìm công thức hợp gu. Chọn nguyên hạt nếu bạn muốn tự xay ngay trước khi pha.

## Robusta

Pha một ly Robusta bằng phin, uống đen hoặc thêm sữa theo khẩu vị. Chọn xay pha Phin cho cách pha quen thuộc tại nhà, hoặc giữ nguyên hạt để chủ động độ xay trong mỗi lần pha. Một gói cà phê cho thói quen thưởng thức mỗi ngày.

## Blend

Cà phê phối trộn để bạn khám phá thêm một gu uống trong thói quen hằng ngày. Dùng công thức quen thuộc làm điểm bắt đầu, sau đó điều chỉnh lượng cà phê, nước và độ xay theo cách bạn thích. Chọn kiểu xay phù hợp với phin, máy Espresso hoặc bộ lọc đang dùng.

## Culi

Tên đề xuất: **Cà phê Culi rang mộc**, thay cho **Culi999**. Chỉ dùng tên này khi sản phẩm thực tế là Culi rang mộc; không thêm tên vùng trồng khi chưa có nguồn xác nhận.

Thêm Culi vào góc cà phê tại nhà để đổi vị cho những lần tự pha. Thử pha phin và thưởng thức đen hoặc cùng sữa theo gu uống của bạn. Chọn nguyên hạt nếu muốn tự xay, hoặc chọn xay pha Phin để thuận tiện cho mỗi lần chuẩn bị.

## Đối chiếu khi cập nhật

- `arabica`, `robusta`, `blend`, `specialty` là các khóa nội dung. Khóa `specialty` ở đây chỉ dành cho sản phẩm Culi999 được chọn bằng ID, không đại diện cho mọi sản phẩm thuộc nhóm “Culi / Đặc sản”.
- Sản phẩm Brewista lưu mô tả ở `post_content`; WooCommerce có mô tả ngắn và mô tả đầy đủ. Chọn đúng nơi hiển thị trong cửa hàng và cửa sổ xem nhanh.
- Mã nguồn có giá trị dự phòng “rang vừa” và “250g”; các giá trị này không xác nhận mức rang hoặc khối lượng thật của từng gói.
- Vùng trồng, phương pháp sơ chế, ngày rang, tỷ lệ phối trộn và ghi chú hương vị cần đối chiếu với thông tin của chủ cửa hàng hoặc nhà cung cấp trước khi bổ sung.
- Các cách pha trong mô tả là gợi ý sử dụng; người mua vẫn cần chọn kiểu xay phù hợp với dụng cụ. Không có cam kết hương vị, caffeine hoặc hiệu quả sức khỏe.

Chưa cập nhật cơ sở dữ liệu. Tệp JSON chỉ chứa mô tả và tên Culi đề xuất, không chứa giá.
