# MedBrew — Đặc tả gốc do người dùng cung cấp

Nguồn: tệp Pasted text.txt trong yêu cầu ngày 2026-12-07. Đây là tài liệu tham chiếu để lập kế hoạch; các đoạn hướng dẫn trong tài liệu chưa được thực thi. Bản này giữ nguyên nội dung nguồn bên dưới.

---

1: CHỖ NÀO AI ĐỌC ĐƯỢC LOG TỪ FILE CẤU HÌNH CỦA BẠN?
Trong một dự án WordPress chạy cùng AI Agent, có 2 nhóm file cấu hình & log mà AI có thể tự đọc. Bạn chỉ cần khai báo đường dẫn của chúng vào phần đầu của file điều khiển (ở Phần 2):
Nhóm 1 — Log & Cấu hình hệ thống Web/Code (để AI tự debug, sửa code, lập báo cáo):
File cấu hình AI của bạn: Tùy bạn dùng công cụ nào, hãy trỏ AI tới đúng file cấu hình chứa đường dẫn log mà bạn đang có (ví dụ: .env, config.json, .claude/settings.json, .cursor/rules/, openclaw.json...).
Log WordPress & WooCommerce:
wp-config.php (chỉ đọc để kiểm tra WP_DEBUG, tuyệt đối không đưa lên Git).
wp-content/debug.log (bắt mọi lỗi PHP, hook, theme brewista).
wp-content/uploads/wc-logs/*.log (log thanh toán, webhook, lỗi WooCommerce).
Error log của PHP/Nginx/Apache trên hosting (nếu có quyền SSH/SFTP).
Log Git: Lệnh git log -n 100 --stat và git diff (để AI biết ai đã commit gì, lúc nào đã sửa lỗi gì).
Nhóm 2 — Log lịch sử hội thoại / thao tác của chính AI (để AI tự viết "Nhật ký dùng AI" - Tiêu chí 10):
Tùy công cụ bạn đang dùng, lịch sử chạy của AI nằm ở các file log cục bộ sau (bạn điền đúng đường dẫn máy bạn vào file cấu hình ở Phần 2):
Claude Code: ~/.claude/projects/<tên-thư-mục-project>/*.jsonl (và CLAUDE.md).
Codex CLI: ~/.codex/sessions/**/*.jsonl (và ~/.codex/config.toml).
Gemini CLI: ~/.gemini/tmp/ hoặc file log phiên làm việc được cấu hình.
Cursor / VS Code (Cline, Roo Code): thư mục globalStorage / workspaceStorage của IDE hoặc thư mục log bạn đã trỏ trong file cấu hình.
Hoặc file log riêng của bạn: Nếu file cấu hình của bạn trỏ tới một thư mục như ./logs/ai-session.log hoặc history.jsonl, AI chỉ cần đọc trực tiếp file đó.
Nguyên tắc bảo mật sống còn khi AI đọc log/config:
File cấu hình & log thường chứa API Key, mật khẩu DB, cookie phiên đăng nhập, salt WordPress. Trong quy trình tự hành bên dưới, AI bắt buộc phải chạy bước lọc/che thông tin nhạy cảm (mask secrets) trước khi ghi ra file báo cáo và phải thêm toàn bộ file config/log nhạy cảm vào .gitignore.
PHẦN 2: FILE CẤU HÌNH TỰ HÀNH CHUẨN (AGENTS.md)
Bạn hãy tạo file tên AGENTS.md (hoặc CLAUDE.md nếu dùng Claude Code) đặt tại thư mục gốc của dự án và điền đường dẫn file cấu hình/log của bạn vào mục 1:
Markdown
# AGENTS.md — Quy trình AI tự hành hoàn thiện dự án MedBrew (nguyenhuuthro.id.vn)

## 1. NGUỒN CẤU HÌNH & LOG CẦN ĐỌC TRƯỚC KHI CHẠY
- File cấu hình chứa đường dẫn log của tôi: `[ĐIỀN_ĐƯỜNG_DẪN_FILE_CẤU_HÌNH_CỦA_BẠN]`
- Đường dẫn thư mục/file log AI (nếu tách riêng): `[ĐIỀN_ĐƯỜNG_DẪN_LOG_AI, ví dụ ~/.claude/projects/... hoặc ./logs/]`
- WordPress Root: `[ĐIỀN_ĐƯỜNG_DẪN_CODE_WP]`
- URL trang web: `https://nguyenhuuthro.id.vn`
- GitHub Repo: `[ĐIỀN_LINK_REPO_GITHUB]`

## 2. QUY TẮC BẮT BUỘC (GUARDRAILS)
1. KHÔNG BAO GIỜ commit `wp-config.php`, `.env`, file `.log`, API Key, mật khẩu DB lên Git.
2. Khi trích xuất log AI/hệ thống ra tài liệu báo cáo, PHẢI che (redact) toàn bộ token/key/password dạng `***REDACTED***`.
3. KHÔNG tự ý xóa database hoặc ghi đè `uploads/` khi chưa tạo bản backup.
4. Mọi mục chỉ được đánh dấu `[DONE]` sau khi đã chạy lệnh kiểm chứng (HTTP 200, PHP lint không lỗi, `git status` sạch).
5. Những việc cần tài khoản cá nhân / OAuth / giao diện hosting (Google Search Console OAuth, bấm Submit Pull Request bằng nick GitHub cá nhân, kiểm tra mắt trên điện thoại) -> xuất hướng dẫn từng bước và dừng chờ người dùng xác nhận (`HUMAN_GATE`).

## 3. LỘ TRÌNH TỰ HÀNH 6 PHA
Hãy đọc hết tài liệu, log, code hiện tại rồi thực hiện tuần tự từ Phase 0 đến Phase 6. Cập nhật tiến độ vào `docs/PROGRESS.md`.
PHẦN 3: QUY TRÌNH TỰ HÀNH 6 PHA (BAO TRỌN 12 TIÊU CHÍ + ĐIỂM CỘNG)
Dưới đây là nội dung các pha mà AI Agent sẽ tự thực thi theo đúng thứ tự ưu tiên cho website MedBrew (nguyenhuuthro.id.vn):
PHASE 0: Đọc Log & Khảo sát toàn bộ dự án (Tự động 100%)
Đọc file cấu hình của bạn để tìm vị trí lưu log phiên làm việc AI, log WordPress (wp-content/debug.log, wc-logs/), và trạng thái môi trường (WP-CLI, SSH, Git).
Quét code & DB hiện trạng:
Kiểm tra theme wp-content/themes/brewista/ (tìm lỗi cú pháp PHP php -l, JS console error, thiếu CSS responsive).
Kiểm tra danh sách plugin đang cài, đặc biệt tìm các plugin nặng/thừa (reddit-for-woocommerce, snapchat-for-woocommerce) và kiểm tra xem có plugin nào là bản nulled hay không.
Quét lịch sử git log để xem thành viên nào đã commit, đã có README.md, LICENSE, .gitignore chưa, và kiểm tra xem đã lỡ commit wp-config.php hay mật khẩu lên Git lịch sử chưa.
Kiểm tra HTTP bên ngoài: curl https://nguyenhuuthro.id.vn/, /robots.txt, /sitemap_index.xml, kiểm tra xem chế độ WooCommerce Coming Soon đã tắt chưa.
Xuất bảng chẩn đoán vào docs/AUDIT_REPORT.md.
PHASE 1: Sửa lỗi khẩn cấp & Đủ điều kiện Google Index (Tiêu chí 1, 2, 3, 5, 9)
Mở công khai web (nếu có WP-CLI / quyền DB hoặc tạo script/hướng dẫn 1-click):
Chuyển WooCommerce Site Visibility sang Live (wp option update woocommerce_coming_soon no).
Bật cho phép Google index (wp option update blog_public 1).
Chuyển Permalink sang /%postname%/ để xóa /index.php/ khỏi URL, flush rewrite rules.
Sửa dữ liệu & chức năng bán hàng:
Sửa giá 4 sản phẩm lỗi (Culi999, Robusta Rang Đậm, Blend, Arabica Rang Nhạt) về mức giá cà phê hợp lý (150.000₫ – 350.000₫) và đổi tên Culi999.
Tạo sẵn mã giảm giá test (ví dụ MEDBREW10) và cấu hình/kiểm tra ≥ 2 cổng thanh toán thử nghiệm (COD + Chuyển khoản VietQR).
Kiểm tra trang /dia-chi/ có form liên hệ hoạt động; sửa footer thông tin quán đồng bộ, không để thông tin mẫu lỗi.
Chuẩn hóa 20 bài viết SEO:
Kiểm tra số lượng bài viết hiện có (wp post list --post_type=post --post_status=publish). Nếu thiếu dưới 20 bài, AI tạo nháp bài viết chuẩn SEO đúng chủ đề cà phê kèm bước tự kiểm chứng (Fact-check) không bịa thông số và tự chèn chú thích nguồn ảnh/ảnh tự chụp.
Kiểm tra có chuyên mục, thanh tìm kiếm, khối "Bài viết liên quan" ở cuối mỗi bài.
[HUMAN_GATE 1]: Bạn vào wp-admin cài/kết nối Site Kit by Google (bằng tài khoản Gmail của nhóm để cấp quyền OAuth cho Google Search Console & Google Analytics 4), gửi sitemap_index.xml và bấm Request Indexing cho trang chủ + 20 bài viết.
PHASE 2: Hoàn thiện Code Theme/Plugin & Điểm cộng Chatbot AI (Tiêu chí 4 + Điểm cộng +1)
Dọn lỗi theme brewista dựa trên các lỗi PHP/JS đọc được từ debug.log ở Phase 0. Bổ sung CSS responsive cho Mobile nếu phát hiện tràn khung.
Tạo 1 plugin tùy biến gọn nhẹ (ví dụ wp-content/plugins/medbrew-core/):
Chức năng 1: Hiển thị nút nổi Zalo & Facebook ở góc màn hình (đạt Tiêu chí 2).
Chức năng 2 (Điểm cộng +1 - Buổi 11): Tích hợp Chatbot AI tư vấn chọn hạt cà phê & cách pha MedBrew (gọi Gemini API hoặc Ollama qua WordPress AJAX admin-ajax.php). API Key lưu trong cài đặt wp-admin (get_option), không viết cứng vào code.
Chạy kiểm tra cú pháp toàn bộ file PHP/JS của plugin và theme.
Tự động viết tài liệu docs/CODE_EXPLANATION.md giải thích chi tiết từng file, từng hook, từng hàm trong brewista và medbrew-core để thành viên phụ trách đọc và giải thích được khi vấn đáp.
PHASE 3: Tốc độ, SEO, Bảo mật, Sao lưu & Giấy phép (Tiêu chí 7, 8, 9)
Tăng tốc PageSpeed Mobile ≥ 50:
Tắt & gỡ reddit-for-woocommerce, snapchat-for-woocommerce.
Cài/cấu hình plugin Cache + tối ưu ảnh WebP (LiteSpeed Cache hoặc WP Super Cache + Converter for Media).
Gọi API/công cụ kiểm tra PageSpeed cho https://nguyenhuuthro.id.vn/, nếu điểm Mobile < 50 thì tiếp tục tối ưu CSS/JS/ảnh đến khi ≥ 50 (mục tiêu ≥ 65).
Kiểm tra robots.txt và sitemap_index.xml trả về HTTP 200 OK và hợp lệ.
Bảo mật & Sao lưu (Tiêu chí 8):
Kiểm tra cài đặt plugin chặn đăng nhập sai / captcha (Limit Login Attempts Reloaded / Wordfence + Turnstile/reCAPTCHA), kiểm tra tất cả core/theme/plugin đã ở bản mới nhất.
Tạo bản sao lưu đầy đủ qua UpdraftPlus (hoặc xuất DB + wp-content) và ghi quy trình test khôi phục.
Bảng Giấy phép & Nguồn (Tiêu chí 7):
Quét header file style.css của theme, file chính của từng plugin và media library để tự động sinh file docs/LICENSES.md gồm bảng: Tên thành phần | Loại | Nguồn | Giấy phép (GPLv2/MIT/CC0) | Ghi chú không phải bản nulled.
PHASE 4: Chuẩn hóa GitHub & Điểm cộng Open-Source PR (Tiêu chí 6 + Điểm cộng)
Tự tạo/hoàn thiện 3 file chuẩn tại root repo: README.md, LICENSE, .gitignore (chặn wp-config.php, .env, *.log, uploads/, file config chứa secret).
Chạy quét bảo mật trên toàn bộ thư mục & lịch sử Git (tìm chuỗi DB_PASSWORD, AIza, sk-, AUTH_KEY). Nếu sạch mới cho phép push.
[HUMAN_GATE 2]:
Để đảm bảo tiêu chí "mỗi thành viên đều có commit rải đều", AI chỉ chia sẵn task/nhánh, từng thành viên trong nhóm tự chạy git commit và git push bằng tài khoản GitHub của mình.
Điểm cộng Pull Request (Buổi 8): AI tìm gợi ý 2–3 repo mã nguồn mở thực sự đang có issue đơn giản (sửa lỗi tài liệu tiếng Việt, typo, bổ sung ví dụ), soạn sẵn bản vá sạch sẽ để bạn kiểm tra và tự bấm tạo Pull Request trên GitHub cá nhân.
PHASE 5: Tự động đọc Log cấu hình → Xuất "Nhật ký dùng AI" (Tiêu chí 10)
Đây là bước khai thác trực tiếp các file log bạn có trong file cấu hình:
AI chạy script/lệnh đọc các file log bạn đã khai báo ở Phần 1 (~/.claude/..., ./logs/..., debug.log, git log).
Quét trong log tìm các dấu hiệu AI từng làm sai, thiếu, hiểu nhầm hoặc tạo lỗi, ví dụ:
Lần 1: AI viết code hook/CSS ở theme brewista hoặc plugin gây lỗi trong debug.log / vỡ layout mobile → Bạn đã kiểm tra log và sửa lại như thế nào.
Lần 2: AI sinh dữ liệu/nội dung mẫu sai thực tế (ví dụ dữ liệu giá sản phẩm ảo, thông số pha chế cà phê sai hoặc thiếu nguồn ảnh) → Bạn đã kiểm chứng và sửa lại ra sao.
Lần 3: AI gợi ý cấu hình thiếu bảo mật / thiếu sanitize input trong form hoặc chatbot → Bạn đã rà soát và bổ sung thế nào.
Tự động lọc bỏ mọi thông tin nhạy cảm trong log, rồi xuất thành file docs/AI_USAGE_LOG.md (đủ ít nhất 3–5 bảng nhật ký rõ ràng theo từng thành viên).
PHASE 6: Bộ tài liệu Vấn đáp & Kịch bản Thao tác tại chỗ 10 phút (Tiêu chí 11, 12)
Xuất docs/SLIDE_CONTENT.md: dàn ý PowerPoint hoàn chỉnh kèm bảng phân công rõ ràng ai phụ trách mục nào, ảnh chụp minh chứng (GSC index, PageSpeed ≥ 50, UpdraftPlus restore, PR Open Source).
Xuất docs/VANDAP_QA.md: bộ câu hỏi + câu trả lời ngắn gọn về đúng phần code nhóm làm + lý thuyết bắt buộc (GPL vs MIT, Git flow, DNS A/CNAME/NS, HTTPS/SSL, vai trò robots.txt & sitemap.xml).
Xuất docs/DRILL_10MIN.md: 5 bài tập mô phỏng thao tác tại chỗ trong 10 phút (đổi banner/màu theme brewista, thêm shortcode, sửa plugin, commit & push Git).
PHẦN 4: CÂU LỆNH ĐỂ BẠN KÍCH HOẠT AI TỰ HÀNH NGAY
Sau khi tạo file AGENTS.md và điền đường dẫn file cấu hình/log của bạn vào Phần 1, bạn chỉ cần mở AI Agent trong thư mục dự án và gửi đúng đoạn lệnh này:
"Hãy đọc AGENTS.md. Trước hết, đọc file cấu hình tại [ĐƯỜNG_DẪN_FILE_CẤU_HÌNH_CỦA_BẠN] để xác định toàn bộ vị trí log AI, log WordPress/WooCommerce và cấu trúc project. Không tự ý sửa DB hay push Git chứa thông tin nhạy cảm. Hãy tự hành chạy lần lượt từ Phase 0 đến Phase 6: tự kiểm tra code, sửa lỗi theme/plugin, xuất các file tài liệu trong docs/ (bao gồm cả AI_USAGE_LOG.md được trích xuất trực tiếp từ các log sai/thiếu thực tế trong file log của tôi, đã che secrets), và dừng lại báo tôi ở các điểm [HUMAN_GATE] kèm danh sách việc tôi cần bấm xác nhận."
Gợi ý thêm: Nếu bạn muốn, hãy dán nội dung (đã xóa mật khẩu/API key) của file cấu hình đó hoặc cho tôi biết bạn đang dùng tool AI nào (Claude Code, Cursor, Codex, OpenClaw...) và chạy web trên hosting gì (cPanel/DirectAdmin/VPS), tôi sẽ viết luôn cho bạn 1 script Python/Bash nhỏ để tự động đọc đúng định dạng file log của bạn và trích xuất sẵn khung AI_USAGE_LOG.md sạch sẽ nhất.
