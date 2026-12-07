# Kiểm tra và bảo trì MedBrew

## Cập nhật triển khai mã nguồn 06/12/2026

Các sửa đổi nằm trên nhánh `codex/medbrew-remediation`; chưa có bản triển khai hosting hoặc thay đổi DB thật. Khi đưa lên staging cần cả theme, `.htaccess` và `wp-content/mu-plugins/medbrew-site-hardening.php`; chỉ tải theme sẽ thiếu chính sách độc lập theme. Sao lưu cấu hình máy chủ trước khi ghép `.htaccess`; giữ các rule hosting hiện hữu và kiểm tra lỗi 500/redirect sau từng nhóm.

Không chạy lại thao tác chỉ vì một kết quả không rõ: đọc lại dữ liệu/response trước khi thử lại. Có nhiều thay đổi local có sẵn trước lượt sửa; không reset hoặc ghi đè chúng. Trước khi triển khai production cần backup mới và phương án bảo toàn đơn phát sinh sau thời điểm backup.

Kết quả hiện tại và các giới hạn được ghi trong `KET-QUA-KIEM-TRA.md`. Truy vấn chuẩn bị tại `docs/superpowers/reports/2026-12-06-medbrew-db-readonly.sql` tính từ gốc WordPress. Tệp này **chưa chạy**, chỉ có SELECT và metadata; kiểm tra đúng DB/prefix rồi chạy từng khối ở phpMyAdmin. Không gửi DB dump đầy đủ, mật khẩu, hash tài khoản hoặc dữ liệu khách chỉ để kiểm tra giá. Có thể chia sẻ kết quả inventory sản phẩm và allowlist options trong tệp sau khi rà thông tin.

Ảnh cho thấy default DB `latin1`, nhưng các bảng hiển thị đã là `utf8mb4_unicode_520_ci`. Không chuyển mã hàng loạt hoặc xóa bảng trống/nhiều dòng từ màn hình Structure. `TABLE_ROWS` có thể chỉ là ước lượng; số lượng cần kết luận phải được đếm bằng truy vấn đúng phạm vi.

Giá custom hiện nhận số nguyên không có dấu nhóm, ví dụ `185000`; `0` giữ nghĩa liên hệ, giá giảm trống/0 là không giảm và giá giảm dương phải nhỏ hơn giá gốc. Giới hạn kỹ thuật giữ số nguyên chính xác giữa PHP/JavaScript; trần giá nghiệp vụ chỉ áp dụng qua filter `brewista_vnd_price_cap` khi chủ cửa hàng đã chốt. Đây không phải thao tác sửa 4 giá đang lưu trong DB.

MU plugin không tự bật indexing, không cài SMTP/cache và không điều khiển cache CDN trước khi PHP chạy. Giữ staging noindex, loại account/cart/checkout/AJAX/session đăng nhập ở tầng cache thực tế, purge và thử hai phiên. `MEDBREW_HSTS_MAX_AGE` chỉ thiết lập sau khi HTTPS/redirect đã được xác minh; không tự thêm `includeSubDomains` hoặc preload.

Các fixture PHP có thể chạy bằng PHP CLI trên máy kiểm thử, từng tiến trình riêng:

```bash
php wp-content/themes/brewista/tests/product-validation-test.php
php wp-content/themes/brewista/tests/ui-template-test.php
php wp-content/themes/brewista/tests/site-hardening-test.php
php wp-content/themes/brewista/tests/seo-test.php
php wp-content/themes/brewista/tests/site-maintenance-test.php
```

Fixture không tạo đơn thật hoặc gửi email. Nghiệm thu WordPress/WooCommerce/SMTP/HTTP trên staging vẫn bắt buộc trước khi coi toàn website hoàn tất.

## Số lượng tồn kho tự động — cập nhật 06/12/2026

Tính năng đã có trong mã nguồn local, chưa triển khai hoặc ghi database hosting. Hướng dẫn đầy đủ và danh sách nghiệm thu: `docs/superpowers/reports/2026-12-06-medbrew-inventory.md` tính từ gốc WordPress.

Trong quản lý sản phẩm custom, nhập số lượng tồn thực tế ở form hoặc bảng sửa nhanh rồi lưu. Số nhập là **tồn khả dụng mới**, không phải số cộng thêm. Một đơn vị tương ứng một gói/quy cách đang niêm yết; các kiểu xay cùng ID dùng chung tồn. Sản phẩm cũ hiện **Chưa thiết lập** cho đến khi nhập tồn thật; trước đó vẫn dùng trạng thái thủ công và chưa tự trừ theo số lượng. Sản phẩm mới bắt buộc nhập số lượng, kể cả `0`.

Đơn custom được tiếp nhận ở trạng thái chờ xử lý giữ/trừ kho ngay, cả COD và chuyển khoản: tồn 20, mua 3 → còn 17. Chuyển xử lý/giao/hoàn tất không trừ lại. Hủy hoàn đúng lượng đã giữ một lần; mở lại phải kiểm tra đủ tồn. Đơn chưa thanh toán vẫn giữ hàng đến khi hủy, chưa có hết hạn giữ hàng tự động. Đơn lịch sử hoặc đơn nhận khi chưa theo dõi số lượng không được tự suy diễn sổ kho; kiểm kê ban đầu cần loại lượng đã dành cho đơn cũ chưa giao.

Tồn `0` tự ngừng nhận đơn; cờ tạm ngừng bán vẫn độc lập. Trang quản lý tự làm mới mỗi 30 giây khi hiển thị và bảo vệ phần nhập chưa lưu. Khi báo kho đã đổi, đối chiếu rồi chọn **Làm mới kho** trước khi nhập/lưu lại số lượng. Chỉ sửa giá không ghi lại lượng tồn cũ. Cùng một sản phẩm đang lưu ở form/sửa nhanh thì đợi hoàn tất trước khi thao tác tiếp.

Kho WooCommerce chỉ hiển thị đọc tại đây và có liên kết sửa trong WooCommerce; không gắn thêm hook custom trừ/hoàn kho Woo. Không sửa trực tiếp các khóa kho hoặc sổ kho bằng phpMyAdmin. Cần InnoDB cho posts/postmeta, thử tranh đơn vị cuối bằng hai phiên trên MySQL/staging thật, kiểm tra cache/plugin và email sau commit trước khi nghiệm thu.

Kiểm thử cô lập bổ sung khi có PHP CLI:

```bash
php wp-content/themes/brewista/tests/inventory-test.php
```

## Công cụ bảo trì đã có

Mã nguồn đã có script `tools/site-maintenance.php`. Máy hiện tại chưa có PHP/WP-CLI/MySQL đang chạy, nên chưa áp dụng hoặc xác nhận các giá trị trong cơ sở dữ liệu thật.

## Chạy trên hosting có WordPress và WP-CLI

Mở terminal tại thư mục WordPress chứa `wp-config.php`. Sao lưu cơ sở dữ liệu bằng công cụ hosting trước khi áp dụng; giữ bản sao lưu ngoài thư mục web công khai. Với multisite, thêm `--url=https://ten-mien-can-sua` trước `eval-file` để chọn đúng site.

Chạy thử, xem từng giá trị cũ → mới:

```bash
wp --skip-themes eval-file wp-content/themes/brewista/tools/site-maintenance.php
```

Áp dụng đúng các thay đổi đã xem:

```bash
wp --skip-themes eval-file wp-content/themes/brewista/tools/site-maintenance.php -- --apply
```

Dấu `--` trước `--apply` chuyển tùy chọn cho script qua `$args` của [WP-CLI eval-file](https://developer.wordpress.org/cli/commands/eval-file/). Giữ `--skip-themes` vì theme hiện có các hook `init` tự tạo trang/đổi tên site; bỏ qua theme giúp tránh các thay đổi này khi kiểm tra. Plugin vẫn được WordPress tải bình thường. Script từ chối truy cập qua trình duyệt hoặc chạy PHP trực tiếp.

Script đặt múi giờ `Asia/Ho_Chi_Minh`, độ lệch GMT `7`; chỉ điền tagline `MedBrew – Cà phê rang mộc` khi tagline trống; chỉ đổi tiêu đề trang `about-us` từ đúng `About Us` thành `Về chúng tôi`. Nó giữ nguyên hotline, liên hệ, tài khoản Techcombank, giá bán, trạng thái plugin và chế độ ra mắt.

## Đường dẫn đẹp (tùy chọn)

```bash
wp --skip-themes eval-file wp-content/themes/brewista/tools/site-maintenance.php -- --clean-permalinks
wp --skip-themes eval-file wp-content/themes/brewista/tools/site-maintenance.php -- --apply --clean-permalinks
```

Chỉ cấu trúc trống được đổi thành `/%postname%/`; tiền tố `/index.php/` được bỏ và phần cấu trúc còn lại được giữ. Cấu trúc đẹp khác không bị đổi. Script xóa bộ quy tắc đường dẫn đã lưu, không tái tạo trong lượt chạy hiện tại và không ghi `.htaccess`. Sau khi áp dụng, mở một URL của website để WordPress tạo lại quy tắc sau khi plugin đã đăng ký đầy đủ endpoint, rồi kiểm tra cửa hàng, tài khoản và thanh toán WooCommerce. Nếu URL mới bị 404, kiểm tra Apache `mod_rewrite`/`AllowOverride`, hoặc cấu hình `try_files` của Nginx, rồi lưu lại Cài đặt → Đường dẫn tĩnh. Kiểm tra chuyển hướng URL cũ trên staging trước khi áp dụng cho website đang có lượt truy cập.

## Áp dụng mô tả cho sản phẩm đã xác định

Nội dung nằm trong `content/san-pham.json` và [bản xem trước](content/SAN-PHAM.md). Xác định ID và loại dữ liệu trước; không suy ra từ tên hoặc danh mục:

```bash
wp --skip-themes post list --post_type=brewista_product,product --post_status=publish,draft,pending,private,future --fields=ID,post_type,post_title --format=table
```

Ví dụ sau dùng **ID minh họa 123 và 456**; thay bằng ID thật đã kiểm tra. `brewista` là `brewista_product`; `woocommerce` là `product`. Các khóa nội dung hợp lệ: `arabica`, `robusta`, `blend`, `specialty`.

```bash
wp --skip-themes eval-file wp-content/themes/brewista/tools/site-maintenance.php -- --product=arabica:brewista:123 --product=specialty:woocommerce:456
wp --skip-themes eval-file wp-content/themes/brewista/tools/site-maintenance.php -- --apply --product=arabica:brewista:123 --product=specialty:woocommerce:456
```

Chỉ các ID được chỉ định được cập nhật mô tả; với WooCommerce, cả mô tả dài và mô tả ngắn đều nhận nội dung này để thẻ sản phẩm không giữ mô tả cũ. Giá, tồn kho, danh mục và trạng thái đăng được giữ. Khóa `specialty` chỉ đổi tên khi sản phẩm được chỉ định đang có tên chính xác `Culi999`, thành `Cà phê Culi rang mộc`. Không truyền `--product` thì không sửa sản phẩm. Script không tự xóa sản phẩm demo; chuyển đúng sản phẩm mẫu sang Nháp/Thùng rác trong trang quản trị sau khi kiểm tra.

## Chế độ ra mắt, SEO và lỗi plugin

Theme đã bổ sung `inc/seo.php`: meta description và Open Graph cho trang chủ, Cửa hàng, Thực đơn, Về chúng tôi, Blog và bài viết/sản phẩm công khai. Khi có Yoast/Rank Math/AIOSEO/SEOPress hoặc thành phần metadata của Jetpack, theme nhường phần tương ứng để tránh thẻ trùng. Ảnh chia sẻ lấy từ ảnh đại diện hoặc biểu tượng website nếu đã cấu hình. Canonical, robots và quyền lập chỉ mục tiếp tục theo WordPress/plugin. Kiểm tra mã nguồn HTML sau khi cập nhật để xác nhận metadata thực tế.

Script chỉ báo cáo các tùy chọn sau:

```bash
wp --skip-themes option get woocommerce_coming_soon
wp --skip-themes option get woocommerce_store_pages_only
wp --skip-themes option get blog_public
wp --skip-themes plugin list --fields=name,status,version --format=table
```

`woocommerce_coming_soon=yes` nghĩa là còn chế độ sắp ra mắt; `woocommerce_store_pages_only=yes` chỉ giới hạn các trang cửa hàng. Khi chủ website đã quyết định công khai, đổi trạng thái trong WooCommerce → Cài đặt → Khả năng hiển thị trang web. Chỉ khi đã quyết định cho phép máy tìm kiếm lập chỉ mục, bỏ chọn “Ngăn chặn các công cụ tìm kiếm đánh chỉ mục website này” trong Cài đặt → Đọc. Hai quyết định này không được script tự thực hiện. Để xem sitemap, mở `/wp-sitemap.xml`; chỉ cài một plugin SEO nếu cần quản lý SEO nâng cao.

Kiểm tra Công cụ → Sức khỏe website và WooCommerce → Trạng thái → Nhật ký. Nếu WP-CLI dừng trước khi script chạy vì plugin lỗi, ghi lại thông báo và tên plugin, chẩn đoán trên staging bằng `wp --skip-plugins --skip-themes core is-installed`; không vô hiệu hóa hàng loạt plugin trên website thật. Lỗi kết nối DB cần xử lý dịch vụ DB/cấu hình hosting trước. Script dừng khi đối số, ánh xạ, JSON hoặc bước ghi không hợp lệ; các bước ghi trước đó có thể đã được lưu. Đọc lỗi, chạy lại dry-run, đối chiếu sao lưu và chỉ thử lại sau khi xử lý nguyên nhân.

## Kiểm tra sau áp dụng

Chạy lại cùng lệnh dry-run; các mục đã áp dụng phải không còn xuất hiện trong danh sách thay đổi. Kiểm tra trang chủ, cửa hàng, thực đơn, Về chúng tôi, Blog, Liên hệ và giỏ hàng ở máy tính/điện thoại; xem console JavaScript; thử điều hướng bàn phím và thanh gạch chân menu. Đối chiếu giá, hotline và Techcombank với dữ liệu hiện có. Kiểm tra website bằng cửa sổ ẩn danh để thấy đúng trạng thái ra mắt của khách.

Kiểm thử cô lập script khi có PHP CLI:

```bash
php wp-content/themes/brewista/tests/site-maintenance-test.php
php wp-content/themes/brewista/tests/seo-test.php
```

Bộ kiểm thử dùng dữ liệu trong bộ nhớ; không thay thế việc chạy thử trên staging với WordPress và plugin thật.

Kết quả và giới hạn kiểm thử hiện tại nằm trong [KET-QUA-KIEM-TRA.md](KET-QUA-KIEM-TRA.md).
