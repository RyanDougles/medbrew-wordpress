# Hướng Dẫn Bật Tự Động Triển Khai (GitHub Actions CI/CD) — MedBrew

Hệ thống đã được cấu hình sẵn file `.github/workflows/deploy.yml`. Khi kích hoạt xong, mỗi lần thành viên trong nhóm đẩy (`git push`) thay đổi trong thư mục theme `wp-content/themes/brewista/` lên nhánh `main`:

1. **GitHub tự động kiểm tra lỗi trước (CI):**
   - Kiểm tra tuyệt đối không có `wp-config.php`.
   - Chạy kiểm tra cú pháp toàn bộ file PHP (`php -l`) và JavaScript (`node --check`).
   - **Nếu có lỗi cú pháp → Dừng ngay lập tức**, không đẩy lên hosting (bảo vệ website không bị trắng trang).
2. **Tự động cập nhật lên Hosting (CD):**
   - Nếu vượt qua bước kiểm tra, GitHub tự đồng bộ **chỉ thư mục theme `brewista`** lên hosting qua kết nối mã hóa **FTPS**.
   - **Tuyệt đối không đụng vào** `wp-config.php`, Database, `uploads/` hay thư mục `plugins/`.

---

## Cách kích hoạt trong 2 phút (chỉ làm 1 lần duy nhất)

### Bước 1: Tạo/lấy tài khoản FTP trên DirectAdmin
1. Đăng nhập **DirectAdmin** (`https://sv02.secureweb.vn:2222/evo/`).
2. Vào **Account Manager → FTP Management** → tạo 1 tài khoản FTP (hoặc dùng tài khoản FTP sẵn có) trỏ vào thư mục `public_html`.
3. Ghi lại 3 thông tin:
   - **Server (Host):** `sv02.secureweb.vn` (hoặc IP `163.44.207.19`)
   - **Username:** tên đăng nhập FTP vừa tạo (ví dụ `deploy@nguyenhuuthro.id.vn`)
   - **Password:** mật khẩu mạnh vừa đặt

### Bước 2: Nhập vào GitHub Secrets (An toàn, không lộ mật khẩu ra code)
1. Mở kho GitHub: `https://github.com/RyanDougles/medbrew-wordpress`
2. Vào **Settings → Secrets and variables → Actions → New repository secret**.
3. Lần lượt tạo **3 Secret bắt buộc**:
   - `FTP_SERVER` → nhập địa chỉ máy chủ FTP (ví dụ `sv02.secureweb.vn`)
   - `FTP_USERNAME` → nhập tên đăng nhập FTP
   - `FTP_PASSWORD` → nhập mật khẩu FTP
4. *(Tùy chọn)* Tạo thêm `FTP_THEME_DIR` nếu tài khoản FTP của anh/chị trỏ thẳng vào `public_html` thì điền `/wp-content/themes/brewista/` (mặc định nếu không điền là `/domains/nguyenhuuthro.id.vn/public_html/wp-content/themes/brewista/`).

### Bước 3: Chạy thử
- Vào tab **Actions** trên GitHub → chọn **MedBrew Safe CI/CD Deploy (Theme Brewista)** → bấm **Run workflow** để kiểm tra.
- Sau khi thấy dấu tick xanh, vào WP Admin bấm **LiteSpeed Cache → Purge All** là website hiển thị ngay bản mới!
