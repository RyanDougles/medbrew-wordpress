# MedBrew C5 Evidence and Handoff Documents Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Xuất nhật ký AI từ sự kiện thật đã che dữ liệu và bộ tài liệu giải thích/vấn đáp/diễn tập khớp bản tích hợp.
**Architecture:** Chỉ đọc những phiên log đã chọn trong RUN_CONTEXT, trích ứng viên có nguồn rồi đối chiếu kết quả trước khi xuất. C5 có thể dựng khung sớm; code notes và ảnh cuối phải lấy từ bản C0 đã kiểm.
**Tech Stack:** Node built-ins, JSON/JSONL, node:test; Markdown, code và evidence do các chat bàn giao. Không cần Python/package mới.
**Spec:** [Nguồn](../specs/2026-12-07-medbrew-source.md), [master](2026-12-07-medbrew-parallel-master.md).

## Global Constraints

Kế thừa master. Không quét mọi cuộc hội thoại của máy hoặc đọc các phiên không thuộc dự án. “3–5 bảng nhật ký rõ ràng theo từng thành viên” phải dùng sự kiện thật và thành viên xác nhận; rubric yêu cầu số lượng khác thì báo C0 cập nhật. Chưa đủ sự kiện ghi số thực và BLOCKED, không tạo lỗi để đủ chỉ tiêu.

## Review Focus

Secret nhiều dòng/PII; JSONL lỗi; file log không tồn tại; log nói đã sửa nhưng test chưa xác minh; không rõ ai là tác giả; ảnh/code cũ bị đưa vào slide cuối. Không đưa raw log vào output/Git.

---

## File map và interface

Create `tools/medbrew-evidence/extract.cjs`, `tools/medbrew-evidence/extract.test.cjs`, `tools/medbrew-evidence/README.md`, `tools/medbrew-evidence/selection.example.json`.
Create `docs/AI_USAGE_LOG.md`, `docs/CODE_EXPLANATION.md`, `docs/SLIDE_CONTENT.md`, `docs/VANDAP_QA.md`, `docs/DRILL_10MIN.md`. Evidence/report C5 theo master. Không sửa LICENSES của C4 hoặc PROGRESS của C0.

- Export `redactText(text: string): string`, `extractCandidates(records: Array<object>, sourceId: string): Array<object>` bằng CommonJS; Node CLI `node tools/medbrew-evidence/extract.cjs --selection <private-selection.json> --out <private-candidates.json>`.
- Selection schema `{sources:[{id:string,path:string,format:'codex-jsonl'|'system-log'|'git-summary',project_root:string}]}`. Chỉ file/path được chọn, resolve realpath trước đọc, không tự đi theo symlink/thư mục sang phiên khác. `git-summary` chỉ là bản tóm tắt C0 xuất có chọn lọc, không chứng minh lịch sử Git khi chưa có repo.
- Candidate schema `{source_id,line_start,line_end,at,member,event_summary,verification_refs,status}`; `member=null` khi không xác định, `status='UNVERIFIED'` mặc định. Không chứa raw payload, prompt đầy đủ, cookie, IP/email/số điện thoại khách, mật khẩu hoặc API key. Source IDs trỏ về mapping private để truy xuất nội bộ, không công bố đường dẫn lịch sử cá nhân.
- Chỉ promote sang nhật ký `VERIFIED` khi đối chiếu bằng chứng test/diff/lỗi trước-sau thực và tác giả; không tự suy sai sót AI từ từ khóa “error” trong hướng dẫn hoặc lời gợi ý.

### Task 1: Trích nguồn log an toàn và nhật ký có thật

**Files:** tools/medbrew-evidence/* và docs/AI_USAGE_LOG.md trong file map.
**Interfaces:** Consumes selection được C0 chọn; produces candidate schema và nhật ký VERIFIED.

- [ ] **Step 1:** Viết node:test dùng fixture tổng hợp trong temp: canary password/key/token/cookie/salts/private-key nhiều dòng bị thay `***REDACTED***`; PII khách không xuất; JSONL hỏng chỉ bỏ record đó với cảnh báo đã sạch; thiếu file trả exit !=0 không bịa event; record khác project/symlink ngoài selection không được đọc; một dòng nói “fixed” không thành VERIFIED; output không chứa toàn bộ raw record.

  Dùng `node:test`, `node:assert/strict` và exports extract.cjs:

  ```js
  test('redacts named password without copying its value', () => {
    const safe = redactText('DB_PASSWORD=canary-only-for-test');
    assert.equal(safe.includes('canary-only-for-test'), false);
    assert.equal(safe.includes('***REDACTED***'), true);
  });
  ```
- [ ] **Step 2:** Run `node --test tools/medbrew-evidence/extract.test.cjs`; expected failure do exports chưa có. Fixtures chỉ dùng canary giả, không copy secret thật để làm test.
- [ ] **Step 3:** Implement exports/CLI và selection validation. Whitelist fields trước tổng hợp, redact đệ quy cả key/value nhạy cảm và multiline blocks; không chỉ match `sk-`/AIza. Dữ liệu không xác minh/không rõ cấu trúc phải bị bỏ khỏi bản công bố. Output candidates lưu private ngoài Git; ghi README cách review thủ công trước xuất. Không in record hỏng ra terminal.
- [ ] **Step 4:** Run test → exit 0; `node --check tools/medbrew-evidence/extract.cjs` → exit 0. Dùng selection thực được C0 chọn, review bản sanitized bằng canary scan và đọc tay; chỉ ghi AI_USAGE_LOG từ sự kiện VERIFIED. Mỗi bảng có thời gian/thành viên/công cụ, yêu cầu, AI sai gì, dấu vết nguồn, người kiểm/sửa, lệnh/test và kết quả, bài học. Không có lỗi thật đủ số → nêu thiếu và tiếp tục ghi nhận các ca làm việc thật.
- [ ] **Step 5:** Commit extractor/test/README/example đã sạch và nhật ký đã review; không commit selection thật/candidates/log thô. Report tiến độ C5 ngay, có thể tiếp tục Task 2 trong khi chờ evidence.

### Task 2: Bộ giải thích code và diễn tập cuối

**Files:** CODE_EXPLANATION, SLIDE_CONTENT, VANDAP_QA, DRILL_10MIN trong file map.

**Interfaces:** Consumes reports/code-notes C1–C4 từ snapshot integration C0 cung cấp; produces docs có `RUN_ID`, integrated SHA/time và link evidence đúng bản. Thành viên chưa được xác nhận ghi `CHƯA PHÂN CÔNG`, không nhận tên giả là thật.

- [ ] **Step 1:** Dựng khung bốn tài liệu theo phần dưới, gắn từng hạng mục vào chat cung cấp evidence. Chưa đủ dữ liệu ghi `CHƯA KIỂM CHỨNG`; không chép kết quả PASS từ QA cũ không đúng snapshot.
- [ ] **Step 2:** Sau barrier integration, viết CODE_EXPLANATION theo **mọi file theme/plugin tùy biến**, hook và hàm thực đang có, ghi trách nhiệm/input/output, nơi gọi và rủi ro; không giải thích toàn bộ vendor WordPress. Đối chiếu danh sách `rg -n '^function |add_action|add_filter|require' wp-content/themes/brewista wp-content/plugins/medbrew-core` với code notes và đọc cả hooks anonymous/JS functions mà regex bỏ sót.
- [ ] **Step 3:** Viết SLIDE_CONTENT: dàn ý thuyết trình, phân công thành viên thật, ảnh GSC (requested/indexed tách rõ), PageSpeed mobile ≥50 nếu đã đạt, restore staging và PR đã tạo nếu có. Link mỗi ảnh về evidence có thời điểm và target; chưa có thì ghi đang chờ, không dựng screenshot. Chỉ tạo nội dung Markdown, chưa xây PPT/PDF ngoài yêu cầu.
- [ ] **Step 4:** Viết VANDAP_QA trả lời theo code thực: hooks, nonce/capability/sanitize/escape, nguồn giá/order, AJAX/provider/key, inventory/coupon; lý thuyết GPL/MIT, Git flow, A/CNAME/NS, HTTPS/SSL, robots/sitemap. Kiểm nguồn chính thức lúc thực thi cho kết luận pháp lý/giấy phép, không biến Q&A thành bảo đảm pháp lý hoặc kết quả site chưa quan sát.
- [ ] **Step 5:** Viết DRILL_10MIN có 5 bài độc lập, mỗi bài ≤10 phút trên staging: đổi banner/màu bằng setting/tokens thật; thêm shortcode `medbrew_demo` chỉ hiển thị text đã escape; sửa widget/plugin và lint; đổi validation có test đỏ/xanh; commit/push nhánh thử bằng tài khoản thật. Mỗi bài ghi file/entry point đúng code, đầu vào, bước, output mong đợi và rollback. Không thực hiện drill trực tiếp production hoặc tạo thành tích Git thay thành viên.
- [ ] **Step 6:** Người phụ trách thật diễn tập và ghi thời gian/kết quả/điểm vướng; C5 đối chiếu code/evidence, check link cục bộ và rà secrets trước commit docs. Chưa diễn tập → NOT_RUN. Gửi report cuối C5 về C0; chỉ C0 chốt DONE khi cả doc và evidence đạt.
