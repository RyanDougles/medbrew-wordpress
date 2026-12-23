# Nhật Ký Sử Dụng AI Có Trách Nhiệm (AI Usage Log) — MedBrew

Tài liệu này ghi lại **4 lần sử dụng AI thực tế** trong quá trình kiểm tra, sửa lỗi và tối ưu website MedBrew (`https://nguyenhuuthro.id.vn/`), đáp ứng **Tiêu chí 10 (Dùng AI có trách nhiệm — tối thiểu 3 lần)**.

---

## Lần 1: Kiểm tra tên miền và nguyên nhân không thấy kết quả trên Google

- **Hỏi AI việc gì:** Nhờ AI kiểm tra lỗi `site:nguyenhuutho.id.vn` trả về 0 kết quả và đo tốc độ trang web theo bảng tiêu chí môn học.
- **AI sai hoặc thiếu chỗ nào:** Ban đầu trong đề bài có nhắc tên miền `nguyenhuutho.id.vn` (thiếu chữ `r`). Nếu không kiểm tra DNS thực tế mà cứ đi sửa SEO cho `nguyenhuutho.id.vn` thì sẽ sai hoàn toàn mục tiêu.
- **Cách mình kiểm tra và sửa:**
  - Chạy lệnh kiểm tra DNS thực tế (`nslookup` với Google DNS `8.8.8.8` và Cloudflare `1.1.1.1`).
  - Phát hiện `nguyenhuutho.id.vn` trả về `Non-existent domain (NXDOMAIN)`, còn tên miền đang chạy thật trên hosting là **`nguyenhuuthro.id.vn`** (trỏ về IP `163.44.207.19`).
  - Kiểm tra lại `site:nguyenhuuthro.id.vn` và thấy Google thực tế đã index trang chủ cùng nhiều bài viết blog. Chuyển toàn bộ quy trình kiểm tra sang đúng tên miền thật `nguyenhuuthro.id.vn`.

---

## Lần 2: Kiểm tra cổng thanh toán WooCommerce theo rubric

- **Hỏi AI việc gì:** Nhờ AI kiểm tra trang `/gio-hang/` xem đã đủ ≥ 2 phương thức thanh toán ở chế độ thử nghiệm chưa.
- **AI sai hoặc thiếu chỗ nào:** Khi chỉ quét mã HTML trang `/gio-hang/` từ bên ngoài, thấy có chữ `COD`, `chuyển khoản` và `PayPal` nên dễ nhầm tưởng rằng các cổng thanh toán trong WooCommerce đều đã được bật.
- **Cách mình kiểm tra và sửa:**
  - Mở trực tiếp **WP Admin → WooCommerce → Settings → Payments** để đối chiếu thực tế.
  - Phát hiện trong WooCommerce **chưa bật cổng thanh toán nào** (cả COD và Chuyển khoản ngân hàng đều đang ở trạng thái tắt).
  - Bật trực tiếp cả 2 phương thức **Thanh toán khi nhận hàng (COD)** và **Chuyển khoản ngân hàng trực tiếp (BACS)** qua trang cài đặt `section=cod` và `section=bacs` (vượt qua lỗi giao diện React Router của WooCommerce 11.4.1 khi bấm nút "Bật" ở danh sách ngoài), sau đó tải lại trang để xác nhận cả 2 đã bật.

---

## Lần 3: Tối ưu tốc độ với LiteSpeed Cache và xử lý lỗi kết nối sau khi xóa cache

- **Hỏi AI việc gì:** Nhờ AI cài đặt plugin cache miễn phí để tăng điểm PageSpeed Mobile và thêm Meta Description để điểm SEO đạt 100/100.
- **AI sai hoặc thiếu chỗ nào:** Sau khi cài **LiteSpeed Cache** và bấm **Purge All**, trình duyệt báo lỗi `ERR_CONNECTION_REFUSED` / `ERR_QUIC_PROTOCOL_ERROR` khiến bước kiểm tra tiếp theo bị gián đoạn; ngoài ra nếu không loại trừ các trang giỏ hàng/thanh toán thì cache có thể làm lỗi giỏ hàng của khách.
- **Cách mình kiểm tra và sửa:**
  - Trước khi cài/cập nhật bất kỳ plugin nào, đã tạo sẵn **bản sao lưu toàn bộ bằng UpdraftPlus** để phòng rủi ro.
  - Cấu hình rõ mục **Do Not Cache URIs** cho `/gio-hang`, `/thanh-toan`, `/tai-khoan` để không cache nhầm giỏ hàng.
  - Kiểm tra lại bằng HTTP request (`Invoke-WebRequest`), xác nhận website hoạt động bình thường (`HTTP 200 OK`), header trả về `X-LiteSpeed-Cache: hit` và thẻ `<meta name="description">` đã xuất hiện đúng trên trang chủ.

---

## Lần 4: Kiểm tra bảo mật, rà soát danh sách plugin & xuất bảng kiểm duyệt 20 bài viết

- **Hỏi AI việc gì:** Nhờ AI lập danh sách giấy phép plugin và kiểm tra xem repo Git có bị lộ mật khẩu hay `wp-config.php` không.
- **AI sai hoặc thiếu chỗ nào:** Thư mục local cũ trên máy tính (`F:\public_html\public_html`) khác với bản đang chạy trên hosting (local cũ còn các plugin marketing như Klaviyo/Pinterest/Snapchat, trong khi live thực tế đã thay đổi và có thêm Yoast SEO, UpdraftPlus, Site Kit, MedBrew Toolkit). Nếu chỉ dựa vào thư mục local để viết báo cáo giấy phép thì sẽ sai danh sách thực tế.
- **Cách mình kiểm tra và sửa:**
  - Đối chiếu trực tiếp danh sách 13 plugin đang cài trên WP Admin live để lập `docs/LICENSES_AND_CREDITS.md` chính xác 100%, gỡ plugin thừa `Hello Dolly`.
  - Quét `git ls-files` và `git grep` xác nhận không có `wp-config.php`, mật khẩu hay API key thật trong lịch sử Git.
  - Xuất dữ liệu 20 bài viết thật từ WP REST API ra `docs/content-audit.csv` và đánh dấu rõ các cột cần con người kiểm duyệt lại tính chính xác & nguồn ảnh, không để AI tự bịa nguồn ảnh.
