# MedBrew

Mã nguồn tùy biến cho website cà phê MedBrew trên WordPress. Theme hiện có là `wp-content/themes/brewista/`, slug và text domain `brewista`; header theme khai báo PHP 7.4 trở lên, WordPress 6.0 trở lên và GPLv2-or-later.

## Phạm vi repository

- Theme Brewista: template, CSS/JavaScript, catalog và xử lý giỏ hàng/đơn hàng tùy biến, tích hợp WooCommerce, công cụ bảo trì và fixture kiểm thử.
- `docs/superpowers/`: đặc tả nguồn, master plan, plan con và prompt tham chiếu.
- `docs/parallel/`: context, hợp đồng, ownership và prompt của đợt chuẩn bị/chạy song song.
- Root `AGENTS.md`, `.gitignore` và `LICENSE`: quy tắc làm việc, loại trừ dữ liệu riêng và giấy phép mã tùy biến.

WordPress core, plugin bên thứ ba, cấu hình máy chủ, database, uploads và thông tin đăng nhập không thuộc baseline. Checkout từ repository này không phải bản WordPress có thể chạy độc lập và không chứa dữ liệu cửa hàng. Chưa cấu hình remote; không có URL GitHub được xác nhận.

Plugin `medbrew-core` nằm trong kế hoạch C3; không coi kế hoạch là chức năng đã triển khai. Các ghi nhận ngày cũ trong tài liệu theme là thông tin lịch sử, cần kiểm lại trên commit và môi trường thực.

## Bắt đầu làm việc

Đọc `AGENTS.md`, rồi context/hợp đồng/ownership trung tâm trong `F:\public_html\public_html\docs\parallel\`. Bản context trong checkout baseline có thể là snapshot PREPARING cũ; chỉ C0 đăng ký checkout và mở task. Không dùng thư mục nguồn làm checkout nghiệp vụ chung.

Theme có hook có thể thay đổi dữ liệu khi WordPress khởi động. Không include `wp-load.php` hoặc bootstrap WordPress để audit. Việc thiết lập WordPress/WooCommerce, dữ liệu và cấu hình staging cần nhiệm vụ riêng; không tự kích hoạt theme/plugin để kiểm tra repository.

## Kiểm tra có sẵn

Chạy từ gốc checkout, chỉ sau khi đã kiểm tra đúng runtime và phạm vi fixture:

```powershell
node --check wp-content/themes/brewista/assets/main.js
php wp-content/themes/brewista/tests/product-validation-test.php
php wp-content/themes/brewista/tests/ui-template-test.php
php wp-content/themes/brewista/tests/site-hardening-test.php
php wp-content/themes/brewista/tests/seo-test.php
php wp-content/themes/brewista/tests/site-maintenance-test.php
php wp-content/themes/brewista/tests/inventory-test.php
php wp-content/themes/brewista/tests/blog-content-test.php
node wp-content/themes/brewista/tests/frontend-regressions.cjs
```

Đây là lệnh tham chiếu, không phải tuyên bố đã PASS. Fixture frontend cần package `playwright` và Chrome; nếu dùng runtime bundled, đặt `BREWISTA_NODE_MODULES` theo đường dẫn thật đã xác minh. Chạy từng fixture PHP tuần tự trên bản sao disposable do nhiệm vụ runtime quản lý; một số fixture có thể ghi file. Không tự cài dependency hoặc chạy chúng đồng thời trên nguồn/checkout nghiệp vụ.

Test cô lập không thay cho kiểm thử checkout, thanh toán, mail, SEO, backup/restore hoặc hiệu năng trên staging/live. Báo rõ `NOT_RUN` khi chưa chạy hoặc thiếu điều kiện.

## Giấy phép và nguồn

Mã tùy biến mang GPL-2.0-or-later theo khai báo hiện có của theme; xem `LICENSE`. Tệp `license.txt` của WordPress và giấy phép thành phần bên thứ ba được giữ nguyên ngoài baseline. Header giấy phép không xác nhận nguồn ảnh, quyền thương hiệu hoặc quyền sử dụng tài sản thanh toán; việc đối chiếu thuộc nhiệm vụ C4. Không ghi nhận thành tích thành viên từ baseline do AI hỗ trợ chuẩn bị.
