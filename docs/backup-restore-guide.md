# Hướng Dẫn Sao Lưu & Khôi Phục Website (Backup & Restore) — MedBrew

Tài liệu này mô tả quy trình **sao lưu (backup)** và **khôi phục (restore)** thực tế của website `https://nguyenhuuthro.id.vn/` để đáp ứng **Tiêu chí 8 (Bảo mật & sao lưu)**.

---

## 1. Bản sao lưu đã thực hiện (Bằng chứng thực tế)

- **Công cụ sử dụng:** Plugin **UpdraftPlus - Backup/Restore** (v1.26.17, chính thức từ WordPress.org).
- **Thời điểm tạo bản sao lưu mới nhất:** `23/12/2026 lúc 05:41 UTC` (hoàn tất `05:42:03`).
- **Nội dung bao gồm đầy đủ 5 phần:**
  1. `Database` (toàn bộ bài viết, sản phẩm, đơn hàng, cài đặt WordPress)
  2. `Plugins` (toàn bộ plugin đã cài)
  3. `Themes` (theme `brewista` và các theme khác)
  4. `Uploads` (hình ảnh sản phẩm & blog)
  5. `Others` (các file khác trong `wp-content`)
- **Tổng số bản sao lưu đang lưu trên máy chủ:** 3 bản (tổng dung lượng `240.7 MB`), xem tại **WP Admin → Cài đặt (Settings) → UpdraftPlus Backups → Existing Backups**.

> **Lưu ý bảo mật:** File backup `.zip` và `.sql` **KHÔNG BAO GIỜ** đưa lên GitHub (đã chặn trong `.gitignore`) vì chúng chứa dữ liệu người dùng và cấu hình nhạy cảm.

---

## 2. Cách tạo bản sao lưu mới (3 bước)

1. Đăng nhập **WP Admin** (`https://nguyenhuuthro.id.vn/wp-admin/`).
2. Vào **Settings → UpdraftPlus Backups**.
3. Nhấn nút **Backup Now**, tick chọn cả **Include your database** và **Include your files**, rồi bấm **Backup Now**. Chờ thanh tiến trình chạy xong 100%, bản sao lưu mới sẽ xuất hiện ở mục **Existing Backups**.
4. *(Khuyên dùng)* Bấm vào từng nút `Database`, `Plugins`, `Themes`, `Uploads`, `Others` trong mục Existing Backups để tải về máy tính cá nhân cất giữ ngoài hosting.

---

## 3. Cách khôi phục khi website gặp sự cố (Restore)

### Trường hợp A: Vẫn vào được WP Admin
1. Vào **Settings → UpdraftPlus Backups → Existing Backups**.
2. Chọn bản sao lưu gần nhất còn hoạt động tốt, bấm nút **Restore (Khôi phục)**.
3. Tick chọn các thành phần cần khôi phục (ví dụ: hỏng giao diện thì chọn `Themes`; mất dữ liệu bài viết/cài đặt thì chọn `Database`; hoặc chọn tất cả).
4. Bấm **Next → Restore** và chờ thông báo *"Restore successful!"*.
5. Bấm **Return to UpdraftPlus configuration** và mở trang chủ kiểm tra lại.

### Trường hợp B: Website lỗi trắng trang, không vào được WP Admin
1. Đăng nhập **DirectAdmin** (`https://sv02.secureweb.vn:2222/evo/`).
2. Vào **File Manager → `public_html/wp-content/`**.
3. Nếu lỗi do plugin mới cài/cập nhật: đổi tên thư mục plugin gây lỗi (ví dụ thêm `-disabled` vào cuối tên) để vào lại WP Admin rồi khôi phục bằng UpdraftPlus.
4. Nếu cần khôi phục hoàn toàn: cài lại WordPress sạch, cài UpdraftPlus, tải 5 file backup đã lưu về máy lên mục **Upload backup files**, sau đó nhấn **Restore**.

---

## 4. Sao lưu mã nguồn tùy biến lên GitHub

Song song với UpdraftPlus (sao lưu toàn bộ site + DB), phần **mã nguồn tùy biến** (`wp-content/themes/brewista/`, plugin tùy biến, `README.md`, `LICENSE`, `docs/`) được quản lý phiên bản trên GitHub.
- File `.gitignore` đã loại trừ `wp-config.php`, `.env`, `*.sql`, `*.zip`, `wp-content/uploads/`, `wp-content/updraft/` để tránh lộ mật khẩu và làm nặng repo.
