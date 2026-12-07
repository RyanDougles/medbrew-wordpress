# MedBrew — Contracts v2

RUN_ID: `medbrew-20261207T180758+0700-249940ad`. Version `2`, PREPARING. Nguồn: master, C0-main.md và yêu cầu chia prompt chuẩn bị song song. C0 giữ quyền sửa. Null base/checkout không cấp quyền triển khai nghiệp vụ.

## Interface khóa

1. MedBrew hiển thị; theme slug/text domain brewista; plugin slug/text domain medbrew-core. PHP 7.4; union trong plan là PHPDoc. Giữ CSS tokens; C3 dùng `.medbrew-*` riêng.
2. C1 dùng brewista_opt với store_address/store_phone/store_hours, không đoán thông tin quán. Contact gửi admin email hợp lệ server, From cố định/Reply-To đã validate. Giữ brewista_contact_validate/send/handle theo plan; admin_post và nopriv action/nonce brewista_contact, honeypot website, redirect chỉ contact=sent|invalid|limited|failed. Name <=100, message 10–2000 ký tự; limit 5/300 giây.
3. C2 giữ brewista_get_products($limit=-1), brewista_product_json($p), CPT/meta/API và luồng order. Không chuyển ngầm Woo. Code có đường brewista_order; nguồn runtime/product mapping vẫn cần xác minh. Giá tính server; coupon/gateway phải chạy trên chính checkout khách dùng.
4. Giữ window.brewistaData, action/nonce cũ, localStorage brewista_cart_v1, footer modal/toast. Blog GET blog_q/blog_cat/blog_page; s dành global search, cat shop giữ tương thích. C1 giữ canonical blog/tests seo. `brewista_blog_query_args(array $query): array` tạo query post/publish/12 bài; `brewista_related_query_args(int $post_id,array $category_ids): array` tối đa 3 published cùng category, trừ bài hiện tại.
5. C3 option medbrew_core_settings autoload=false, manage_options; enabled/facebook_url/zalo_url/provider/model/api_key. Key trống giữ cũ, clear_api_key=1 mới xóa. Provider đầu gemini, endpoint/model tra tài liệu chính thức lúc thực thi. Key chỉ server, không HTML/JS/REST/log/report; URL provider không từ public request.
6. C3 medbrew_core_render_floating_contacts(): void và medbrew_core_render_chat_widget(): void hook wp_footer; không sửa theme functions.php. Facebook HTTPS facebook.com/www.facebook.com, Zalo HTTPS zalo.me; link chỉ hiện khi cấu hình hợp lệ.
7. AJAX/nonce medbrew_chat, POST action/nonce/message. Message trim 1–500; 5/phút/actor và 100/ngày/site, counter chống race. Success {success:true,data:{reply}}, error {success:false,data:{code,message}}, HTTP 400 input/nonce, 429 limit, 503 provider. Render text; timeout 10s, không retry tự tăng phí. Fake tests và live NOT_RUN tách riêng.
8. Commerce build_plan/apply theo signature master/plan C2. Source woocommerce|brewista; ID/SKU/weight/title/price trước-sau xác nhận. Dry-run mặc định, before lệch không ghi, apply lặp không nhân đôi. Content mặc định draft, không auto-publish admin_init, giữ pack 5 bài; draft không tính published.
9. C4 giữ API fixture hardening theo plan; không chặn REST Woo/public shop. Cache bypass đúng layer. Backup chưa phải restore PASS; Mobile >=50, mục tiêu >=65, đo cuối trên integrated HEAD thật. Header license không chứng minh nguồn sạch/quyền ảnh.
10. C5 chỉ đọc SELECTED_LOG_SOURCES, giữ extractor/selection/candidate schema của plan C5. Candidate mặc định UNVERIFIED/member=null; VERIFIED cần tác giả và evidence trước-sau. Log/config/selection/candidates thô ngoài Git. Docs cuối đối chiếu integrated SHA; chưa có ghi CHƯA KIỂM CHỨNG.

## Môi trường

Manifest từng mục: change_id, target, before, after, verification, rollback. Một đầu mối được giao riêng áp dụng tuần tự có snapshot/post-check. C0 hiện chỉ review/đề nghị tích hợp, không áp dụng theo quyền cũ trong master. Không web endpoint 1-click. Staging riêng, chặn mail/payment/webhook thật trước thử.

## Report v1

Bắt buộc schema_version=1, run_id, chat_id C1–C5, contract_version=2, status, base_commit, head_commit, changed_files[], checks[], site_changes[], blockers[], human_actions[], report_delivery. Schema report vẫn v1; version hợp đồng hiện v2.

- status IN_PROGRESS|BLOCKED|READY_FOR_REVIEW|FAILED; worker không DONE.
- Mỗi check: command/target/result/exit_code/at/evidence. PASS|FAIL|NOT_RUN; target local-fixture, staging hoặc URL live thật. NOT_RUN exit=null và lý do; PASS exit=0 cùng output thật. at ISO-8601, evidence path relative repo.
- Base/head SHA xác minh được. Trước Git dùng null/null và BLOCKED. Head là deliverable commit trước report, không commit tự chứa SHA.
- changed_files kê diff deliverable; Markdown kê riêng report/evidence, code-notes, giới hạn, rollback. Audit snapshot/hash không thay gate tích hợp Git.
- Delivery PARENT_RETURN|THREAD_MESSAGE|FILE_ONLY; chỉ xác nhận tool đã gửi khi có kết quả. Chưa checkout thì report BLOCKED bằng text, C0 lưu bản nhận.
- Dedup RUN_ID+chat_id+head; head=null thêm task ID và thời điểm report trong Markdown/thông điệp. Không gộp các audit null.
- C0 kiểm diff/ownership/lệnh/exit/target/time/evidence mới. READY_FOR_REVIEW chưa DONE, NOT_RUN không PASS; tách review code, integrated, staging, live.
- Chỉ nhận report/evidence sạch từ checkout đăng ký, hoặc text có provenance xác nhận; không source nghiệp vụ/config/log thô. Nguồn=đích thì không ghi đè.

## Chuẩn bị song song — bổ sung v2

E1-RUNTIME, E2-GIT-CHECKOUTS, E3-INPUTS là các nhiệm vụ chuẩn bị riêng khi người dùng dán prompt giao việc. PREPARING không chặn đúng thao tác chuẩn bị được cấp trong prompt; vẫn chặn source nghiệp vụ. C0 hiện chỉ tạo prompt, chưa thực hiện hay dispatch các nhiệm vụ.

- E1 chỉ ghi scratch runtime/snapshot riêng ngoài repo và report/evidence E1. Có thể thiết lập PHP portable test trong scratch theo prompt, không global/admin/service/PATH hệ thống. Fixture có thể ghi chỉ trên bản sao disposable, không source hay checkout E2.
- E2 duy nhất ghi Git/root scaffold/worktrees. Baseline stage allowlist, không thu output E1/E3 đang thay đổi; không push/deploy hoặc bịa identity. Git/worktree trong E2 tuần tự; không cần chờ input nghiệp vụ E3.
- E3 chỉ ghi worksheet riêng và report/evidence E3; không sửa content/source, không đọc log chưa chọn. Thiếu input ghi null và gom một lần, không chặn phần độc lập.
- ENV-PREP nguyên khối là phương án thay thế, không chạy cùng E1/E2/E3 vì trùng ownership. Chỉ một đầu mối ghi Git trong đợt.
- Report E1–E3 dùng Markdown chuẩn bị, không thay worker schema v1. C0 đối chiếu fingerprint nguồn E1 với base E2 trước nhận PASS baseline. PREPARING chỉ chuyển sau kiểm chứng; C4 đo cuối/C5 chốt docs vẫn sau integration.
- ID E1–E3 chưa được xác nhận, không bổ sung vào allowlist C0 tự nhắn. Nhu cầu bổ sung xuất để người dùng chuyển. C1–C5 giữ quyền liên lạc đúng ID đã xác nhận theo C0-main.md.

## Thay hợp đồng

CONTRACT_CHANGE phải nêu lý do/chat ảnh hưởng; C0 tăng version, liệt kê chat kiểm lại. Không tự đổi signature/option/hook/schema/ownership. ID worker đều null, không suy từ tên.

Change v1→v2 ngày 2026-12-07: tách chuẩn bị môi trường thành E1/E2/E3 với vùng ghi riêng và lịch song song theo yêu cầu người dùng; interface/source ownership C1–C5 không đổi. E1–E3 đọc v2 khi nhận task; C1–C5 phải đọc lại v2 trước triển khai. Chưa có worker đang chạy hoặc report v1 đã được nhận, nên không phát sinh kiểm lại code hiện hành.
