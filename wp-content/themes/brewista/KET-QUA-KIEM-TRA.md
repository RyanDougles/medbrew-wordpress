# Kết quả sửa lỗi MedBrew — 06/12/2026

Trạng thái cập nhật: mã nguồn local đã được sửa và kiểm thử cô lập; **chưa triển khai lên hosting, chưa truy vấn hoặc ghi database thật**. Nhánh làm việc: `codex/medbrew-remediation`. Các thay đổi chưa commit có sẵn trước lượt triển khai được giữ nguyên; có bản sao trước sửa ngoài webroot.

## Đã sửa trong mã nguồn

- Selector mega-menu hợp lệ, không dừng khởi tạo phần còn lại của JavaScript.
- Nội dung `.reveal` mặc định hiển thị khi JavaScript không tải; hiệu ứng chỉ bật sau khi bộ quan sát sẵn sàng và tôn trọng giảm chuyển động.
- Gạch chân menu theo hover, focus, menu mở hoặc trang hiện tại; menu điện thoại đóng không giữ các liên kết trong thứ tự Tab.
- Tab tài khoản dùng phím mũi tên/Home/End, thông báo lỗi nối với trường nhập, Escape trả focus, giỏ hàng giữ focus khi thay số lượng hoặc gộp kiểu xay.
- Xác nhận đặt hàng nhận focus; tra cứu đơn hàng có thông báo thành công cho trình đọc màn hình.
- Giỏ hàng có thông báo tải/dự phòng; footer sửa dấu câu và nhãn dễ hiểu. Theo yêu cầu tiếp theo, toàn bộ khối VietQR ở footer đã được bỏ; thông tin chuyển khoản vẫn nằm trong bước thanh toán.
- SEO cơ bản bổ sung description/Open Graph, nhường cho plugin SEO/Jetpack tương ứng.
- Reveal có vùng đệm `150px 0px`, xử lý nhảy anchor/khôi phục vị trí cuộn và không phụ thuộc sự kiện kết thúc transition để hiện nội dung.
- Thanh độ mạnh mật khẩu ẩn toàn bộ khi trống, cập nhật cả khi trình quản lý mật khẩu điền/xóa; đã thêm liên kết “Quên mật khẩu?” theo endpoint WordPress.
- Bộ lọc và liên kết quảng bá bỏ danh mục không có sản phẩm hiển thị. URL trực tiếp đến danh mục rỗng có thông báo và liên kết đặt lại, kể cả khi JavaScript tắt. Blog trang chủ ẩn với khách khi chưa có bài công khai.
- Giá custom được kiểm tra số nguyên VNĐ đúng cú pháp, nguồn + ID và giá giảm; từ chối dữ liệu không hợp lệ trước ghi. Giữ số nguyên chính xác qua catalog, JSON, form và giỏ hàng; kiểm tra tràn trước nhân/cộng tổng đơn. Chưa tự đặt trần giá kinh doanh.
- Khi giá khách đang xem đã cũ, server trả giá hiện tại trước khi tạo đơn; giao diện giữ thông tin khách/giỏ và yêu cầu bấm xác nhận lần nữa. Dòng giỏ sai hoặc khác nguồn không bị âm thầm bỏ để tạo đơn thiếu hàng.
- Catalog lấy đủ sản phẩm WooCommerce khi yêu cầu toàn bộ; ánh xạ danh mục rõ ràng hơn. Thẻ sản phẩm dùng ảnh responsive khi có Media attachment; chưa thay hoặc nén 4 ảnh gốc trên hosting.
- MU plugin `wp-content/mu-plugins/medbrew-site-hardening.php` chặn đọc danh sách/ID REST users cho khách, gồm URL viết hoa; giữ quyền WordPress cho phiên đã đăng nhập. Thêm chính sách noindex/sitemap/cache cho trang riêng tư; chưa thay cấu hình cache hosting/CDN.
- SEO bổ sung trang liên hệ và canonical archive/phân trang; nhường canonical cho module Jetpack để tránh trùng. `.htaccess` thêm bảo vệ Git, cấu hình, tài liệu/công cụ nội bộ và backup ngoài block WordPress tự sinh.

Giữ địa chỉ, hotline, giờ mở cửa, liên kết mạng xã hội chung và tài khoản Techcombank hiện có theo xác nhận của người dùng. Không đổi giá bán.

## Tính năng tồn kho bổ sung

- Sản phẩm custom có số lượng và phiên bản kho. Tạo đơn chờ xử lý thành công giữ/trừ đúng lượng, gồm cả COD và chuyển khoản; kiểu xay cùng ID dùng chung kho. Thiếu hàng/lỗi lưu không tạo đơn tiêu thụ kho một phần.
- Chuyển xử lý/giao/hoàn tất không trừ thêm. Hủy hoàn một lần; mở lại kiểm tra tồn và giữ lại. Đơn lịch sử không có sổ kho không tự bị trừ/hoàn. Cờ tạm ngừng bán độc lập với số lượng bằng 0.
- Hàng cũ chưa thiết lập vẫn dùng trạng thái thủ công cho tới khi nhập tồn thật; không tự gán tồn giả. Hàng mới bắt buộc nhập số lượng. WooCommerce giữ luồng kho riêng, chỉ hiển thị đọc và liên kết sửa từ quản lý.
- Transaction InnoDB, khóa theo thứ tự và đọc SQL có khóa bảo vệ toàn bộ tồn/sổ kho/đơn. Lưu số lượng từ trang cũ bị chặn theo revision; sửa giá không ghi đè số lượng vừa bán. Form/sửa nhanh/đưa vào thùng rác cùng sản phẩm không gửi chồng thao tác trong một trang.
- Làm mới kho mỗi 30 giây khi trang hiển thị, bảo vệ phần đang nhập và phần nhập sau khi gửi yêu cầu làm mới. Hai finding quan trọng do rà soát độc lập đã được sửa và rà lại.

Hướng dẫn nhập tồn ban đầu, quy tắc giữ hàng và nghiệm thu: `docs/superpowers/reports/2026-12-06-medbrew-inventory.md` tính từ gốc WordPress. Chưa tự hết hạn giữ hàng của đơn chuyển khoản chưa trả tiền.

## Kiểm thử đã chạy

- **59/59 đạt** trong `tests/frontend-regressions.cjs`, bằng Chrome headless và Playwright với JavaScript/CSS thật của theme. Gồm 34 regression trước tính năng kho và 25 tình huống kho, bao gồm ghi đè do phản hồi lưu sai thứ tự và nhập trong lúc làm mới.
- `node --check assets/main.js`: đạt.
- PHP 8.3 WASM: `inventory-test.php` **62 assertions**, `seo-test.php` **16/16**, `site-hardening-test.php` **7/7**, `site-maintenance-test.php` **7/7**, `ui-template-test.php` **44 assertions**, bộ `product-validation-test.php` đạt (có fixture endpoint AJAX thực). Các fixture chạy trong bộ nhớ, không bootstrap WordPress hoặc database.
- PHP 8.3 lint trên 12 tệp PHP của đợt sửa trước và 7 tệp liên quan tính năng kho: đạt. `php-parser` chế độ PHP 7.4 trên 30 tệp đợt trước và 7 tệp của tính năng kho: đạt (các nhóm có tệp trùng); kiểm tra parser chỉ xác nhận cú pháp, không xác nhận môi trường PHP 7.4 thực tế.
- `git diff --check`: đạt; Git chỉ báo chuyển đổi LF/CRLF.

Đã quan sát test thất bại trước sửa cho các regression chính. Rà soát độc lập tìm ra và đã sửa: REST viết hoa, canonical Jetpack trùng và mất chính xác giá khi đổi sang chuỗi PHP. Fixture UI đã bỏ phụ thuộc hàm chỉ có trong PHP 8.

Chạy lại bộ kiểm thử trình duyệt bằng `node wp-content/themes/brewista/tests/frontend-regressions.cjs` từ thư mục WordPress. Cần package `playwright` và Chrome; có thể đặt `BREWISTA_NODE_MODULES` đến thư mục node_modules đi kèm Codex nếu dùng runtime có sẵn.

## Chưa xác nhận trên website thật

- Các trang kiểm thử là fixture theo DOM của theme. Phản hồi tạo đơn COD/VietQR và tra cứu được mô phỏng; chưa ghi đơn thật, xác minh đăng nhập hay giao dịch ngân hàng.
- Fixture kho kiểm tra transaction bằng mô hình giả lập, không chứng minh tranh khóa trên hai kết nối MySQL thật. Chưa nghiệm thu plugin chạy hook trong transaction, cache metadata thật, email sau commit hoặc nhập tồn thực tế. Cần kiểm tra đủ/thiếu hàng, hủy/mở lại và tranh đơn vị cuối trên staging.
- Máy chưa có môi trường WordPress/MySQL/WP-CLI chạy được với DB của website. Runtime PHP WASM chỉ dùng kiểm thử cô lập, không thay thế hosting/staging.
- Chưa áp dụng script bảo trì hoặc mô tả vào DB thật; chưa xác nhận múi giờ/tagline/tiêu đề trang/permalink/active plugins/Coming Soon trong DB.
- Công cụ trình duyệt chặn vì không xác minh được URL được phép truy cập dù đã nhận diện cửa sổ phpMyAdmin. Không dùng phương pháp khác để lấy cookie hoặc vượt chặn. Chưa export/import/đổi collation/xóa bảng hoặc sửa giá trên hosting.
- Hai ảnh phpMyAdmin cho thấy bảng hiển thị là InnoDB/`utf8mb4_unicode_520_ci`; default DB `latin1` không tự chứng minh lỗi dữ liệu. `wp_options` khoảng 2,1 MiB, Action Scheduler có nhiều dòng và bảng Woo rỗng là các mục cần truy vấn, không phải căn cứ dọn/xóa.
- Còn cần giá/tên/tồn kho/nội dung chính thức theo nguồn + ID, ảnh và icon thương hiệu; xác minh SMTP/reset email, permalink, trạng thái ra mắt/index, cache hai session và HTTP headers trên hosting. HSTS chỉ có cơ chế bật có chủ đích sau xác minh HTTPS, hiện chưa bật mặc định.
- Chưa chạy axe, kiểm tra trình đọc màn hình thủ công hoặc đo Core Web Vitals trên bản triển khai. Không có baseline ảnh chụp để kết luận visual regression toàn trang.

**Nghiệm thu toàn website: chưa xác nhận.** Thực hiện các bước trong [HUONG-DAN-KIEM-TRA.md](HUONG-DAN-KIEM-TRA.md) trên hosting/staging, đối chiếu ID sản phẩm và kiểm tra mua hàng đầu cuối trước khi công khai.
