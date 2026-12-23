# Giải Thích Hoàn Thành Từng Tiêu Chí (Đơn Giản, Dễ Hiểu) — MedBrew

Tài liệu này giải thích **ngắn gọn, dễ hiểu** cách website **MedBrew (`https://nguyenhuuthro.id.vn/`)** hoàn thành từng tiêu chí trong bảng chấm điểm môn học. Mỗi tiêu chí gồm 3 phần:
1. **Đã làm gì?**
2. **Mở ở đâu để giảng viên kiểm tra?**
3. **Nếu giảng viên hỏi thì trả lời ngắn gọn thế nào?**

---

## A. Website (nhóm) — 3,5 điểm

### 1. Giao diện & đáp ứng (0,5đ)
- **Đã làm gì:** Xây dựng giao diện bán cà phê rang mộc & blog bằng theme tùy biến `brewista`. Bố cục tự co giãn cho cả máy tính và điện thoại, menu rõ ràng, độ giật khung hình (CLS) đo bằng Lighthouse bằng `0` trên điện thoại và `0.003` trên máy tính.
- **Kiểm tra ở đâu:** Mở `https://nguyenhuuthro.id.vn/` trên máy tính và co nhỏ cửa sổ (hoặc F12 chuyển sang chế độ điện thoại).
- **Trả lời ngắn gọn:** *"Giao diện dùng theme tự tùy biến `brewista` theo tông màu cà phê, menu điều hướng rõ ràng và tự co giãn tốt trên cả điện thoại lẫn máy tính (chỉ số CLS = 0)."*

### 2. Chức năng theo chủ đề (1đ)
- **Đã làm gì:**
  - **Bán hàng:** Có trang cửa hàng `/shop/` với 4 sản phẩm hạt cà phê, giỏ hàng `/gio-hang/`, **2 phương thức thanh toán** ở chế độ thử (`Thanh toán khi nhận hàng COD` và `Chuyển khoản ngân hàng VietQR`, đã bật cả 2 trong WooCommerce Payments), và **2 mã giảm giá** hoạt động thật (`MEDBREW10` giảm 10% và `MEDBREW20K` giảm 20.000đ).
  - **Blog:** Có 5 chuyên mục, thanh tìm kiếm (`/?s=...`), và mục bài viết liên quan ở cuối mỗi bài.
  - **Chung:** Có form liên hệ ở `/dia-chi/` và nút gọi nhanh Zalo / Facebook.
- **Kiểm tra ở đâu:** Vào `/shop/` thêm sản phẩm `Culi999` → vào `/gio-hang/` nhập mã `MEDBREW10` (giảm từ 100.000đ còn 90.000đ) và xem danh sách 2 phương thức thanh toán; vào `/blog/` và `/dia-chi/`.
- **Trả lời ngắn gọn:** *"Website có đủ chức năng bán hàng (sản phẩm, giỏ hàng, 2 cách thanh toán COD & chuyển khoản, mã giảm giá `MEDBREW10`), blog (chuyên mục, tìm kiếm, bài liên quan), form liên hệ và nút Zalo/Facebook."*

### 3. Nội dung (1đ)
- **Đã làm gì:**
  - Đăng đủ **20 bài viết** chuẩn SEO về chủ đề cà phê & pha chế (tất cả đều có tiêu đề H1, tiêu đề phụ H2, ảnh minh họa có thuộc tính `alt`).
  - Bổ sung thẻ **Meta Description** chuẩn cho trang chủ (giúp điểm SEO Lighthouse đạt **100/100**).
  - Tạo bảng kiểm duyệt `docs/content-audit.csv` liệt kê đủ 20 bài để nhóm rà soát tính chính xác và ghi nguồn ảnh, không để nguyên văn AI viết sai/bịa.
  - Kiểm tra `site:nguyenhuuthro.id.vn` trên Google đã có trang chủ và các bài viết được index (xem hướng dẫn kiểm tra đủ 20/20 bài trong Google Search Console).
- **Kiểm tra ở đâu:** Vào `/blog/`, xem file `docs/content-audit.csv`, và tìm `site:nguyenhuuthro.id.vn` trên Google.
- **Trả lời ngắn gọn:** *"Nhóm đã đăng đủ 20 bài viết đúng chủ đề cà phê, có bảng `content-audit.csv` để rà soát nội dung & nguồn ảnh, tối ưu Meta Description đạt SEO 100/100 và gửi sitemap lên Google Search Console để index."*

### 4. Theme & Plugin tùy biến (1đ)
- **Đã làm gì:**
  - Nhóm sử dụng theme tùy biến `brewista` và plugin tự phát triển **`MedBrew Toolkit & AI Barista`** (xử lý Chatbot AI, nút Zalo/Facebook, form liên hệ `[medbrew_contact_form]` và kiểm tra mã giảm giá).
  - Đã kết nối **Google Search Console** và **Google Analytics (GA4)** thông qua plugin chính thức **Site Kit by Google**.
- **Kiểm tra ở đâu:** Vào **WP Admin → Plugins** (xem `MedBrew Toolkit & AI Barista`), **WP Admin → Site Kit → Dashboard** (xem trạng thái Search Console & Analytics).
- **Trả lời ngắn gọn:** *"Nhóm tự phát triển theme `brewista` và plugin `MedBrew Toolkit` chạy không lỗi, đồng thời kết nối Google Search Console và Google Analytics qua Site Kit để theo dõi lượt truy cập và lập chỉ mục."*

---

## B. Mã nguồn mở & triển khai (nhóm) — 3 điểm

### 5. Tên miền & HTTPS (0,5đ)
- **Đã làm gì:** Website chạy trên tên miền riêng `https://nguyenhuuthro.id.vn/` (đuôi `.id.vn`), có chứng chỉ bảo mật SSL/HTTPS hợp lệ (biểu tượng ổ khóa trên trình duyệt).
- **Kiểm tra ở đâu:** Nhìn thanh địa chỉ trình duyệt `https://nguyenhuuthro.id.vn/`.
- **Trả lời ngắn gọn:** *"Website chạy trên tên miền riêng `.id.vn` trỏ DNS bản ghi A về máy chủ hosting và đã cài chứng chỉ SSL để mã hóa kết nối HTTPS."*

### 6. Git & GitHub (0,5đ)
- **Đã làm gì:**
  - Repository có đủ `README.md`, `LICENSE`, `.gitignore`.
  - File `.gitignore` chặn tuyệt đối `wp-config.php`, mật khẩu, API key, database và file backup. Đã chạy lệnh quét kiểm tra xác nhận **0 secret bị lộ**.
  - Đã đẩy mã nguồn sạch lên GitHub (`https://github.com/RyanDougles/medbrew-wordpress`).
  - *(Lưu ý cho nhóm)*: Các thành viên khác trong nhóm cần tự tạo thêm ít nhất 1 commit bằng tài khoản GitHub thật của mình (ví dụ cập nhật tên/phần phụ trách vào `README.md` hoặc `docs/content-audit.csv`) để đủ yêu cầu *"mỗi thành viên đều có commit"*.
- **Kiểm tra ở đâu:** Mở link GitHub của dự án, kiểm tra danh sách file (không có `wp-config.php`) và tab **Commits**.
- **Trả lời ngắn gọn:** *"Nhóm dùng Git trên máy tính đẩy code tùy biến lên GitHub, có đủ `README.md`, `LICENSE`, `.gitignore` và đã quét kỹ để đảm bảo không lộ `wp-config.php` hay mật khẩu."*

### 7. Giấy phép & ghi nguồn (0,5đ)
- **Đã làm gì:** Tạo file `docs/LICENSES_AND_CREDITS.md` liệt kê đầy đủ theme `brewista`, toàn bộ 13 plugin đang cài trên website, font chữ Google Fonts và hình ảnh kèm loại giấy phép (`GPL-2.0`, `GPL-3.0`, `Apache-2.0`, `OFL-1.1`). Xác nhận 100% cài từ WordPress.org hoặc tự viết, **không dùng bản bẻ khóa (nulled)**.
- **Kiểm tra ở đâu:** Mở file `docs/LICENSES_AND_CREDITS.md` và `LICENSE`.
- **Trả lời ngắn gọn:** *"Toàn bộ plugin và theme đều là bản mã nguồn mở chính thức từ WordPress.org hoặc nhóm tự viết, tuyệt đối không dùng bản nulled, và đã được liệt kê giấy phép đầy đủ trong `docs/LICENSES_AND_CREDITS.md`."*

### 8. Bảo mật & sao lưu (0,5đ)
- **Đã làm gì:**
  - Cài đặt và kích hoạt **Limit Login Attempts Reloaded** (v3.4.13) để tự động chặn IP đăng nhập sai nhiều lần.
  - Cập nhật đầy đủ toàn bộ 6 plugin đang chờ cập nhật (`WooCommerce`, `Yoast SEO`, `Jetpack`, `Site Kit`, `Limit Login Attempts`, `Google for WooCommerce`) + bản dịch, gỡ plugin thừa `Hello Dolly`.
  - Chạy **sao lưu toàn bộ website (Database + Files)** bằng plugin **UpdraftPlus** (lúc `23/12/2026 05:41`, tổng 3 bản lưu trên server) và viết hướng dẫn khôi phục chi tiết tại `docs/backup-restore-guide.md`.
- **Kiểm tra ở đâu:** Vào **WP Admin → Settings → UpdraftPlus Backups → Existing Backups** và **WP Admin → Limit Login Attempts**.
- **Trả lời ngắn gọn:** *"Website chặn đăng nhập sai nhiều lần bằng Limit Login Attempts Reloaded, đã cập nhật đầy đủ plugin và có bản sao lưu toàn bộ (Database + Files) bằng UpdraftPlus kèm quy trình khôi phục trong `docs/backup-restore-guide.md`."*

### 9. SEO & tốc độ (0,5đ)
- **Đã làm gì:**
  - Có `robots.txt` hợp lệ (`https://nguyenhuuthro.id.vn/robots.txt`) và Sitemap XML tự động từ Yoast SEO (`https://nguyenhuuthro.id.vn/sitemap_index.xml`).
  - Cài đặt và bật **LiteSpeed Cache** (khớp với máy chủ LiteSpeed) gồm Page Cache, Browser Cache (TTL 1 năm), tự động loại trừ `/gio-hang`, `/thanh-toan`, `/tai-khoan`.
  - Kết quả đo Lighthouse thực tế: **SEO đạt 100/100**, **Best Practices 100/100**, **Mobile Performance ≥ 53/100** (vượt mốc ≥ 50 của rubric), **Desktop Performance 86/100**.
- **Kiểm tra ở đâu:** Mở `/robots.txt`, `/sitemap_index.xml`, và chạy Google PageSpeed Insights cho `https://nguyenhuuthro.id.vn/`.
- **Trả lời ngắn gọn:** *"`robots.txt` hướng dẫn Googlebot khu vực được phép đọc và chỉ đường tới `sitemap_index.xml` chứa danh sách toàn bộ bài viết. Nhóm dùng LiteSpeed Cache và Yoast SEO giúp tốc độ Mobile vượt mốc 50 điểm và SEO đạt 100/100."*

---

## C. AI & năng lực cá nhân — 3,5 điểm

### 10. Dùng AI có trách nhiệm (0,5đ)
- **Đã làm gì:** Ghi lại **4 lần dùng AI thực tế** trong `docs/ai-usage-log.md` (ghi rõ đã hỏi gì, phát hiện sai sót gì như nhầm tên miền hay WooCommerce chưa bật cổng thanh toán, và cách tự kiểm tra sửa lại).
- **Kiểm tra ở đâu:** Mở file `docs/ai-usage-log.md`.

### 11 & 12. Vấn đáp (1,5đ) & Thao tác tại chỗ (1,5đ)
- **Đã làm gì:** Soạn sẵn tài liệu ôn tập ngắn gọn, dễ nhớ trong `docs/van-dap-va-thao-tac-nhanh.md` gồm 5 câu hỏi lý thuyết cốt lõi (GPL, Git/GitHub, DNS/HTTPS, robots.txt/sitemap, giải thích code) và 3 kịch bản thao tác nhanh trong 10 phút (sửa giao diện, thêm chức năng nhỏ, git commit & push).
- **Kiểm tra ở đâu:** Mở file `docs/van-dap-va-thao-tac-nhanh.md`.

---

## Điểm cộng (+1 điểm)

### Gắn tính năng AI vào website
- **Đã làm gì:** Tích hợp thành công widget **MedBrew AI Barista** ngay góc dưới màn hình website thông qua plugin `MedBrew Toolkit & AI Barista` + `AI Provider for Google`. Khi khách hỏi về cà phê/cách pha, trình duyệt gửi yêu cầu về API nội bộ `/wp-json/medbrew/v1/chat` xử lý ở backend PHP (không bao giờ lộ API key ra trình duyệt) và trả câu trả lời tư vấn đúng sản phẩm của quán.
- **Kiểm tra ở đâu:** Mở trang chủ `https://nguyenhuuthro.id.vn/`, bấm vào biểu tượng **MedBrew AI Barista** góc dưới bên phải và gõ thử *"Gợi ý cà phê pha phin đậm đà"*.
- **Trả lời ngắn gọn:** *"Nhóm tích hợp Chatbot AI Barista qua plugin tùy biến, mọi yêu cầu đi qua REST API `/wp-json/medbrew/v1/chat` ở phía máy chủ PHP để bảo mật tuyệt đối API key và tư vấn đúng danh mục cà phê của MedBrew."*

---

## Phần bổ sung 1: Cải tiến trải nghiệm (Trình soạn thảo không hiện code & Giao diện Mobile)

### 1. Trình soạn thảo bài viết trực quan cho Chủ cửa hàng (không hiện mã HTML)
- **Trước khi sửa:** Ô *Nội dung bài viết* trong giao diện quản lý Blog hiển thị nguyên thẻ code HTML (`<p>`, `<strong>`, `<h2>`), khiến người quản lý cửa hàng không biết lập trình khó sử dụng.
- **Sau khi sửa:** Nâng cấp plugin `MedBrew Toolkit` (v1.3.1) thay ô code thô bằng **Trình soạn thảo trực quan như Word** với thanh công cụ tiếng Việt (*Tiêu đề lớn, Tiêu đề nhỏ, Đoạn thường, B, I, Danh sách, Đánh số, Xóa định dạng*), có bộ lọc chống XSS và tự động lưu nội dung sạch vào WordPress.

### 2. Tối ưu giao diện Điện thoại (Giữ nguyên 100% bản Máy tính)
- Bổ sung CSS riêng gói hoàn toàn trong `@media (max-width: 768px)` qua WP Customizer: hết tràn thanh header/nút menu ☰, chia đều 3 cột menu nhanh, gỡ lớp phủ tối thừa trên Hero giúp chữ sắc nét. Giao diện máy tính (`> 768px`) không thay đổi 1 pixel nào.

---

## Phần bổ sung 2: Giải thích tất cả Plugin đã sử dụng & Tác dụng

| STT | Tên Plugin | Tác dụng đơn giản, dễ hiểu |
|---|---|---|
| 1 | **MedBrew Toolkit & AI Barista (v1.3.1)** | Plugin riêng của nhóm: Chatbot AI Barista, nút Zalo/Facebook, form liên hệ `[medbrew_contact_form]`, kiểm tra mã giảm giá và Trình soạn thảo Blog trực quan (không hiện code). |
| 2 | **WooCommerce (v11.4.1)** | Hệ thống bán hàng: quản lý sản phẩm, giỏ hàng, đơn hàng, mã giảm giá (`MEDBREW10`, `MEDBREW20K`) và 2 cách thanh toán (COD, Chuyển khoản ngân hàng). |
| 3 | **WooCommerce PayPal Payments (v4.2.3)** | Mở rộng thêm cổng thanh toán quốc tế PayPal (chế độ thử nghiệm/Sandbox). |
| 4 | **Yoast SEO (v29.1)** | Tự tạo `sitemap_index.xml`, quản lý `robots.txt`, tối ưu Tiêu đề & Meta Description (giúp SEO đạt 100/100). |
| 5 | **LiteSpeed Cache (v7.9.5)** | Tăng tốc website bằng Page Cache & Browser Cache trên máy chủ LiteSpeed (tự loại trừ giỏ hàng/thanh toán). |
| 6 | **Site Kit by Google (v1.194.0)** | Kết nối trực tiếp Google Search Console, Google Analytics (GA4) và PageSpeed Insights ngay trong WP Admin. |
| 7 | **Limit Login Attempts Reloaded (v3.4.13)** | Chống dò mật khẩu: tự động chặn IP đăng nhập sai nhiều lần. |
| 8 | **UpdraftPlus - Backup/Restore (v1.26.17)** | Sao lưu toàn bộ website (Database + Files) và khôi phục nhanh khi gặp sự cố. |
| 9 | **Jetpack (v16.5.3)** | Bảo mật bổ trợ và theo dõi hoạt động website. |
| 10 | **Google for WooCommerce (v3.14.0)** | Hỗ trợ đồng bộ sản phẩm WooCommerce với hệ sinh thái Google. |
| 11 | **AI Provider for Google (v1.3.1)** | Kết nối an toàn giữa WordPress và dịch vụ AI của Google ở phía máy chủ. |
| 12 | **MCP Adapter (v0.7.4)** | Hỗ trợ kết nối chuẩn với công cụ quản trị kỹ thuật. |
| 13 | **Akismet Anti-spam (v5.7.2 — Đang tắt)** | Lọc bình luận rác mặc định của WordPress (đang tắt khi chưa cần dùng). |

---

## Phần bổ sung 3: Luồng Người dùng & Luồng Quản trị

### 1. Luồng Người dùng (Khách hàng)
1. **Truy cập & Khám phá:** Vào `https://nguyenhuuthro.id.vn/` (HTTPS) → xem Thực đơn, Cửa hàng (`/shop/`) hoặc dùng ô tìm kiếm.
2. **Đọc Blog & Hỏi AI:** Đọc 20 bài viết pha chế (5 chuyên mục, có bài liên quan) → hỏi **Chatbot AI Barista** tư vấn loại cà phê hợp gu.
3. **Thêm vào giỏ hàng:** Chọn hạt cà phê và thêm vào `/gio-hang/`.
4. **Áp mã giảm giá:** Nhập `MEDBREW10` (giảm 10%) hoặc `MEDBREW20K` → hệ thống tự trừ tiền.
5. **Thanh toán & Đặt hàng:** Chọn **COD** hoặc **Chuyển khoản VietQR** → xác nhận đơn.
6. **Theo dõi & Liên hệ:** Tra cứu đơn hàng tại `/tai-khoan/`, gửi form liên hệ (`/dia-chi/`) hoặc nhắn Zalo/Facebook.

### 2. Luồng Quản trị (Chủ cửa hàng & Admin)
1. **Đăng nhập an toàn:** Vào `/wp-admin/` hoặc `/tai-khoan/` (được bảo vệ bởi Limit Login Attempts Reloaded).
2. **Quản lý bán hàng:** Thêm/sửa sản phẩm, xử lý đơn hàng khách đặt, tạo/tắt mã giảm giá.
3. **Đăng & Sửa Blog không cần code:** Soạn bài bằng **Trình soạn thảo trực quan như Word** (không thấy thẻ HTML).
4. **SEO & Thống kê:** Cấu hình mô tả bài viết (Yoast SEO) và xem báo cáo lượt khách + index qua **Site Kit (GA4 + Search Console)**.
5. **Tối ưu & Cập nhật:** Bấm **LiteSpeed Cache → Purge All** khi sửa web; cập nhật plugin chính hãng định kỳ.
6. **Sao lưu & GitHub:** Chạy backup toàn bộ bằng **UpdraftPlus**; quét sạch mật khẩu và đẩy mã nguồn tùy biến lên GitHub.
