# Tài Liệu Ôn Vấn Đáp & Thao Tác Nhanh 10 Phút — MedBrew

Tài liệu này hỗ trợ **Tiêu chí 11 (Vấn đáp — 1,5đ)** và **Tiêu chí 12 (Thao tác tại chỗ — 1,5đ)** bằng ngôn ngữ đơn giản, dễ nhớ.

---

## Phần A: Câu hỏi lý thuyết thường gặp khi vấn đáp (Tiêu chí 11)

### 1. Giấy phép mã nguồn mở (GPL) là gì? Tại sao không được dùng bản nulled?
- **GPL (GNU General Public License):** Cho phép tự do dùng, sửa, chia sẻ mã nguồn; nhưng nếu phân phối lại bản đã sửa thì phải giữ cùng giấy phép mở (copyleft). WordPress và hầu hết theme/plugin dùng **GPL-2.0-or-later** hoặc **GPL-3.0-or-later**.
- **Tại sao không dùng bản bẻ khóa (nulled):** Vi phạm bản quyền, không nhận được bản vá bảo mật, và thường bị kẻ xấu chèn sẵn mã độc (backdoor, chuyển hướng spam, đánh cắp mật khẩu).

### 2. Git và GitHub khác nhau thế nào? `.gitignore` dùng để làm gì?
- **Git:** Phần mềm quản lý phiên bản chạy ngay trên máy tính (lưu lịch sử thay đổi bằng các `commit`, tạo nhánh `branch`, quay lại bản cũ khi lỗi).
- **GitHub:** Dịch vụ lưu trữ kho Git trên mạng để cả nhóm làm việc chung, đẩy code (`push`), kéo code (`pull`) và gửi yêu cầu gộp code (`Pull Request`).
- **`.gitignore`:** Danh sách các file/thư mục Git **cố tình bỏ qua**, không đẩy lên GitHub — quan trọng nhất là `wp-config.php` (chứa mật khẩu database), `.env`, API key, và các file backup `.zip`/`.sql`.

### 3. DNS và HTTPS hoạt động ra sao?
- **DNS (Domain Name System):** Giống như "danh bạ điện thoại" của Internet, dịch tên miền dễ nhớ (`nguyenhuuthro.id.vn`) sang địa chỉ IP của máy chủ hosting (`163.44.207.19`) thông qua bản ghi **A Record**.
- **HTTPS:** Là giao thức HTTP có mã hóa bằng chứng chỉ **SSL/TLS**. Giúp dữ liệu giữa trình duyệt khách hàng và máy chủ (mật khẩu, thông tin đơn hàng) không bị nghe lén hay sửa đổi trên đường truyền.

### 4. `robots.txt` và `sitemap.xml` có vai trò gì trong SEO?
- **`robots.txt`:** File quy định cho bot tìm kiếm (như Googlebot) biết thư mục nào **được phép** hoặc **không nên** thu thập (ví dụ chặn `/wp-admin/` và `?add-to-cart=`), đồng thời chỉ đường tới file sitemap.
- **`sitemap.xml` (`sitemap_index.xml`):** "Bản đồ" liệt kê đầy đủ danh sách các bài viết, trang, chuyên mục trên website để Google tìm thấy và đưa lên kết quả tìm kiếm (index) nhanh và đủ hơn.

### 5. Giải thích nhanh Theme & Plugin tùy biến của nhóm
- **Theme `brewista`:** Theme tùy biến giao diện cà phê MedBrew (trang chủ, cửa hàng, blog, tìm kiếm, bài viết liên quan, trang liên hệ).
- **Plugin `medbrew-toolkit`:** Plugin riêng của nhóm cung cấp 3 tính năng:
  1. Widget **Chatbot AI Barista** gọi endpoint `/wp-json/medbrew/v1/chat` (API key/logic nằm ở backend PHP nên không bị lộ ra trình duyệt).
  2. Nút liên hệ nhanh **Zalo / Facebook**.
  3. Shortcode **`[medbrew_contact_form]`** cho form liên hệ tại trang `/dia-chi/`.

---

## Phần B: Kịch bản thao tác tại chỗ trong 10 phút (Tiêu chí 12)

Khi giảng viên yêu cầu làm 1 thay đổi nhỏ ngay tại lớp trong 10 phút, hãy làm theo 1 trong 3 kịch bản mẫu sau:

### Kịch bản 1: Sửa nhanh giao diện / màu sắc / chữ trên website (2–3 phút)
1. Vào **WP Admin → Giao diện (Appearance) → Tùy biến (Customize) → CSS bổ sung (Additional CSS)** (hoặc sửa file `style.css` trong `wp-content/themes/brewista/`).
2. Thêm đoạn CSS theo yêu cầu (ví dụ đổi màu nút chính hoặc cỡ chữ tiêu đề).
3. Nhấn **Đăng (Publish)** → vào thanh công cụ trên cùng bấm **LiteSpeed Cache → Purge All** → tải lại trang để kiểm tra.

### Kịch bản 2: Thêm 1 chức năng nhỏ (ví dụ thêm mã giảm giá mới hoặc sửa câu chào) (3 phút)
- **Thêm mã giảm giá:** Vào **WP Admin → Tiếp thị (Marketing) → Mã ưu đãi (Coupons) → Thêm mã ưu đãi**, nhập mã (ví dụ `TEST15`), chọn giảm 15%, bấm **Đăng**.
- **Thêm banner thông báo nhỏ bằng code:** Mở file `functions.php` (hoặc plugin `medbrew-toolkit`), gắn 1 hook `wp_body_open` hoặc `wp_footer` in ra dòng thông báo đã escape bằng `esc_html()`.

### Kịch bản 3: Commit và Push lên GitHub (2 phút)
Mở Terminal tại thư mục dự án (`F:\public_html\public_html`) và chạy đúng 4 lệnh:
```powershell
git status                                  # 1. Xem file nào vừa sửa (chắc chắn không có wp-config.php)
git add <đường-dẫn-file-vừa-sửa>            # 2. Chỉ chọn đúng file cần lưu (tránh git add .)
git commit -m "feat: mô tả ngắn thay đổi"   # 3. Lưu lại thay đổi kèm lời nhắn rõ ràng
git push                                    # 4. Đẩy lên GitHub và mở link GitHub kiểm tra
```
