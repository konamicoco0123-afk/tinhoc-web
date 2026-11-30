# Tài liệu bối cảnh dự án (để chuyển giao cho trợ lý AI khác)

Cập nhật: 29/11/2026. Người dùng viết và đọc tiếng Việt, hãy trả lời bằng tiếng Việt.
Bạn không nhìn thấy máy của người dùng. Mọi kết quả lệnh, lỗi, ảnh chụp đều do người dùng dán lại. Phần "Chưa kiểm tra" ở cuối nói rõ những gì chưa ai chạy thử.

## 1. Người dùng và môn học
- Sinh viên Việt Nam, môn **Phát triển phần mềm mã nguồn mở** (viết tắt PTPM MNM, lớp SPTIN23C).
- Giai đoạn 1 (bài tập nhóm, đã xong): triển khai website mã nguồn mở trên **Ubuntu Server** (Nginx, PHP-FPM, MySQL, WordPress), có slide thuyết trình và demo. Thầy nhận xét việc dùng ngrok ở giai đoạn này là lạc đề.
- Giai đoạn 2 (**bài cuối môn, đang làm**): phát triển tiếp từ bài nhóm, làm theo nhóm. Thầy nói: không bắt thuê tên miền hay hosting, báo cáo là **chạy offline trên localhost**; đưa lên mạng miễn phí được thì cộng điểm. Tiêu chí chấm chưa rõ (người dùng bảo bỏ qua).
- **Hạn nộp:** khoảng 05 đến 06/12/2026 (người dùng nói "còn 1 tuần" vào khoảng 28 đến 29/11).
- Nhóm gồm người dùng và một bạn, đã được mời làm Collaborator trên GitHub. Slide và báo cáo cho bài cuối **chưa làm, để sau**.

## 2. Sản phẩm
Website khóa học Tin học lớp 9 cho học sinh, miễn phí, hiện có **một khóa: "Chủ đề 9b. Làm quen với phần mềm làm video"** (gồm 3 tài liệu: lý thuyết, hướng dẫn thực hành, bài tập ôn tập). Nền tảng WordPress + theme **Neve 4.2.16** + plugin **LearnPress 4.4.10** + add-on **learnpress-scorm 4.0.0** (add-on thương mại của ThimPress, không có trên wordpress.org; người dùng đã bảo bỏ qua chuyện giấy phép).
Giáo viên ghi trên trang Giới thiệu: Th.S Trịnh Trọng Nhả.

## 3. Môi trường
**A. Máy ảo Ubuntu (bài nhóm, giữ làm bản "triển khai trên Ubuntu")** trong VMware trên Windows:
- Ubuntu 22.04 (Nginx 1.18, PHP 8.1-FPM, MySQL 8.0).
- Máy `.128` (user `gokaiku999`, IP `192.168.61.128`): web hoàn chỉnh. Source ở `/var/www/wordpress`, database `wordpress`, user `wpuser`. Truy cập bằng tên `tinhoc.local` (khai báo trong file hosts của Windows). Server block ở `/etc/nginx/sites-available/tinhoc`. Có cài ngrok (dịch vụ) và Tailscale. Card mạng `ens33` từng không tự bật khi khởi động, đã sửa bằng netplan `dhcp4: true` với renderer networkd.
- Máy `.129` (user `gokaiku9`): dựng lại từ đầu để chụp ảnh slide (source `/var/www/tinhoc`, database `tinhoc_wp`).
- Hai máy cùng IP kiểu DHCP, có thể đổi sau khi khởi động lại.

**B. Môi trường phát triển chính của bài cuối: Docker Desktop trên Windows**
- Thư mục: `C:\Users\MSI PC\Desktop\tinhoc-web`. Địa chỉ web: `http://localhost:8080`.
- GitHub: `https://github.com/konamicoco0123-afk/tinhoc-web` (Private), nhánh `main`.
- Người dùng dùng **Command Prompt (cmd)**. **Không dùng PowerShell cho lệnh có dấu `>` ghi file**: PowerShell ghi UTF-16 làm hỏng tiếng Việt (đã gặp lỗi này thật). Lệnh có `>` hoặc `<` chạy trong cmd, hoặc dùng `docker compose cp`.

## 4. Cấu trúc kho Git
```
tinhoc-web/
├── docker-compose.yml      db, php, nginx, wpcli (profile tools), cloudflared (profile public), ngrok (profile ngrok)
├── setup.bat, setup.sh     chạy: docker compose up -d rồi docker compose run --rm wpcli
├── backup.bat, restore.bat, scripts/backup.sh, scripts/restore.sh   sao lưu và phục hồi (cron trên Ubuntu)
├── scripts/install-deps.sh cài Neve, plugin trong plugins.txt, chép private-plugins/, bật plugin và theme của nhóm
├── plugins.txt             learnpress 4.4.10
├── private-plugins/learnpress-scorm/   plugin không có trên wordpress.org (nằm trong Git)
├── nginx/default.conf, php/uploads.ini
├── database/tinhoc.sql     dữ liệu mẫu, MySQL tự nhập ở lần chạy đầu (cũng chứa tài khoản người dùng)
├── .env.example            mẫu cho ngrok (NGROK_AUTHTOKEN, NGROK_DOMAIN)
├── CHANGELOG.md, LICENSE (GPL v2), README.md (hướng dẫn cho thành viên)
└── wordpress/wp-content/
    ├── themes/neve-tinhoc/     child theme của nhóm
    ├── plugins/tai-lieu-bai-hoc/   plugin của nhóm
    └── uploads/                ảnh, docx, zip bài 9b (đã đưa vào Git, khoảng 230MB)
```
`.gitignore` bỏ qua: lõi WordPress, theme Neve, plugin tải về, `backups/`, `.env`, `*.log`, file zip ở thư mục gốc. Người dùng đã quyết định **không quan tâm** việc `wp-config.php`, `uploads`, `private-plugins` bị lộ; đừng nhắc lại cảnh báo đó.
Quy tắc làm việc nhóm đã đề xuất: nhánh riêng, Pull Request, không commit thẳng vào `main`.

## 5. Docker, những điểm quan trọng
- `db`: `mysql:8.0` với `--sql-mode=NO_ENGINE_SUBSTITUTION --character-set-client-handshake=FALSE` (bắt buộc; thiếu thì nhập `tinhoc.sql` lỗi `Invalid default value ... 0000-00-00` hoặc chữ tiếng Việt bị mã hóa hai lần). User `wpuser`, mật khẩu `tinhoc_pass`, root `root_pass` (chỉ dùng cho dev).
- `php`: `wordpress:php8.1-fpm`. Lõi WordPress nằm trong volume `wp_core`; bind-mount thư mục theme con, plugin của nhóm và `uploads` từ máy chủ. `wp-config.php` được tạo tự động từ biến môi trường `WORDPRESS_*`. `WP_HOME`/`WP_SITEURL` lấy theo `HTTP_HOST` (cho phép truy cập qua link đường hầm). Trong YAML phải viết `$$` thay cho `$`.
- `wpcli` (`wordpress:cli-php8.1`, chạy root, `--allow-root`) cần **cùng biến môi trường DB** như `php` (đã gặp lỗi treo khi thiếu). Chạy bằng `docker compose run --rm wpcli`.
- Đường hầm miễn phí (điểm cộng): `docker compose --profile public up -d` rồi `docker compose logs cloudflared` để lấy link `*.trycloudflare.com`; hoặc `--profile ngrok` (cần `.env`). **Chưa thử chạy thật.**
- Cảnh báo `cURL error 7: Failed to connect to localhost port 8080` trong Site Health là bình thường (PHP trong container không tự gọi được cổng 8080 của máy chủ), bỏ qua.
- Đừng bấm cập nhật WordPress, Neve, LearnPress (đang cố định phiên bản để cả nhóm giống nhau).
- `docker compose down -v` **xóa database**; không dùng nếu không chủ ý. Volume được đặt tên theo tên thư mục.

## 6. Mã do nhóm viết
**Child theme `neve-tinhoc` (v0.2.0)**
- `style.css`: toàn bộ CSS dùng chung (lớp `.th`, `.th-hero--home`, `.th-btn`, `.th-grid`...). Đã kiểm tra bằng trình duyệt: giao diện sau khi gom CSS giống hệt từng điểm ảnh ở khổ 1280 và 390.
- `functions.php`: nạp font Be Vietnam Pro và `style.css`; bộ lọc `the_content` (ưu tiên 99) thay nội dung trang bằng file trong `pages/` cho **trang chủ** (`home.html`), trang có slug `about` và `contact`. Nếu file thiếu thì dùng nội dung trong database. Có xử lý file UTF-16 hoặc BOM.
- Nội dung trang nằm trong file HTML để quản lý bằng Git. Chỗ cần sửa nội dung: `pages/*.html`.
- Còn tồn tại: ảnh poster trang chủ là chỗ giữ chỗ `/wp-content/uploads/ANH-POSTER.jpg`; chữ "Chủ đề 9b / Chủ đề B / bài 9b" chưa thống nhất.

**Plugin `tai-lieu-bai-hoc` (v0.1.0)**
- Kiểu nội dung `tai_lieu` (menu "Tài liệu"), hộp nhập có chọn tệp từ Media, gắn với khóa học/bài học/trang, loại (lý thuyết, thực hành, ôn tập, khác).
- Meta: `_tlbh_file_id`, `_tlbh_gan_voi`, `_tlbh_loai`, `_tlbh_luot_tai`.
- Shortcode `[tai_lieu_bai_hoc]`, tuỳ chọn `bai="ID"`, `loai="thuc-hanh"`. Liên kết tải đi qua `?tlbh_tai=ID`: kiểm tra, tăng lượt tải, chuyển tới tệp.
- Cài đặt ở Settings → Tài liệu bài học (option `tlbh_options`: `tieu_de`, `yeu_cau_dang_nhap`, `hien_luot_tai`).
- Người dùng đã **thử 7 bước trên web thật, đều đạt** (bật plugin, tạo tài liệu, shortcode, tải và đếm, cài đặt) và đã thử luồng học viên: đạt.

## 7. Gói nộp cho thầy và phương án nộp
- Quyết định: **nộp cả hai**: (1) gói chạy một lệnh làm bản chính; (2) kho Git làm bằng chứng phần phát triển. Báo cáo ghi: sản phẩm chạy offline trên localhost, đưa lên mạng miễn phí bằng đường hầm là phần mở rộng.
- Gói chạy nhanh tạo bằng `dong-goi.sh` (chạy trong máy ảo `.128`, cần `rsync zip python3` và WP-CLI): tạo `~/tinhoc-web.zip` có `docker-compose.yml` kiểu cũ (gắn cả thư mục `wordpress/`), database đã đổi địa chỉ sang `localhost:8080`, cổng 8080. **Phải chạy sau cùng**, khi nội dung đã chốt, rồi thử giải nén ở thư mục sạch, `docker compose up -d`, mở `http://localhost:8080`. Điền tài khoản vào `README.md` trong gói trước khi nộp. Nếu script trong máy ảo còn bản cũ (không có chữ `handshake`), phải cập nhật.
- Ngoài ra có bản dự phòng: `database.sql` (mysqldump) và `source-code.zip`.

## 8. Việc đã xong
Bài nhóm: cài LEMP + WordPress trên Ubuntu, tường lửa UFW, ngrok (không còn là trọng tâm), slide 43 trang đã thiết kế lại (`Bai-thuyet-trinh-thiet-ke-moi.pptx`), đóng gói Docker. Bài cuối: Git và GitHub, Docker môi trường dev, child theme, plugin, sao lưu và phục hồi (đã sửa lỗi `restore.bat`; phải gõ đúng `restore.bat backups\tên-file.sql`, không có dấu cách), đưa `uploads` và `private-plugins` vào Git (đã push).

## 9. Việc còn lại (ưu tiên)
1. **Làm đẹp trang danh sách khóa học và chi tiết bài học** của LearnPress (đang giao diện mặc định). Cần ảnh chụp trang thật (máy tính và điện thoại) từ người dùng. Nên viết CSS trong `style.css` của child theme.
2. Bạn của người dùng clone về, chạy `setup.bat`, thử web và plugin; sửa lỗi nếu có.
3. Hoàn thiện kho theo chuẩn mã nguồn mở: `CONTRIBUTING.md`, mẫu Issue/Pull Request, GitHub Actions kiểm tra cú pháp PHP (tuỳ chọn).
4. Thử đưa lên mạng miễn phí (Cloudflare hoặc ngrok), đặt mật khẩu admin mạnh trước, tắt sau khi demo.
5. Chốt nội dung: poster trang chủ, thống nhất cách gọi "bài 9b", bổ sung vài bài học cho khóa.
6. Cập nhật biểu mẫu đăng ký bài tập lớn nếu còn sửa được (nội dung gợi ý: "Website khóa học Tin học, WordPress (Neve, LearnPress), phát triển child theme và plugin riêng, quản lý mã bằng Git, môi trường Docker, triển khai trên Ubuntu").
7. Slide, báo cáo, video demo cho bài cuối (người dùng bảo để sau).
8. Cuối cùng: chạy `dong-goi.sh`, thử gói trên máy sạch, nộp.

## 10. Cách làm việc với người dùng
- Hướng dẫn **từng bước, lệnh sẵn để dán**, ghi rõ chạy trong cmd Windows hay trong máy ảo Ubuntu. Giải thích ngắn nguyên nhân khi có lỗi.
- Yêu cầu người dùng dán **nguyên văn** thông báo lỗi hoặc ảnh chụp trước khi kết luận. Không đoán số phiên bản, đường dẫn, tên plugin khi chưa có bằng chứng.
- Trước các lệnh có thể mất dữ liệu (`down -v`, ghi đè file, `restore`) hãy nhắc sao lưu (`backup.bat`) và nói rõ hậu quả.
- Người dùng ít quen code: khi sửa HTML thì chỉ ra đúng dòng, nhắc giữ nguyên thẻ, hoặc đưa file hoàn chỉnh để dán. Không để lẫn `<?php` vào lệnh terminal (đã gặp).
- Trả lời gọn, không dùng biểu tượng cảm xúc. Nói thật những gì chưa kiểm tra được.

## 11. Chưa kiểm tra
- `setup.bat` trên **máy thứ hai** (bạn của người dùng) và clone sạch sau khi đưa `uploads` vào Git.
- Hai profile đường hầm (`public`, `ngrok`) và hiển thị qua link công khai; ảnh chèn bằng địa chỉ `localhost` trong nội dung bài học (nếu có) có thể không hiện.
- Shortcode `[tai_lieu_bai_hoc]` đặt trong phần mô tả khóa học của LearnPress (người dùng thử OK trên trang thường và bài học; trang khóa học chưa xác nhận).
- `backup.bat` bước nén `uploads` bằng `tar` của Windows chạy được (đã có file zip 245MB nên có vẻ đạt); `cron` trên Ubuntu chưa thử.
- Phiên bản ghim Neve 4.2.16, LearnPress 4.4.10 tải được trên máy khác.
