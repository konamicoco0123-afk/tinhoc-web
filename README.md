# Website khóa học Tin học

Website khóa học Tin học cho học sinh, xây dựng trên WordPress (theme Neve, plugin LearnPress).
Nhóm phát triển child theme và plugin riêng. Giấy phép: GPL v2 trở lên (xem `LICENSE`).

## Yêu cầu
- Docker Desktop (Windows, Mac) hoặc Docker Engine với Compose (Linux)
- Git
- Có mạng ở lần chạy đầu (tải image, theme Neve, plugin)
- Cổng 8080 còn trống

## Chạy lần đầu

Nếu nhận gói nộp dạng ZIP, giải nén rồi chạy ở thư mục đã giải nén:

```
setup.bat          (Windows)
sh setup.sh        (Linux, Mac)
```

Nếu chạy từ kho Git:
```
git clone https://github.com/konamicoco0123-afk/tinhoc-web.git
cd tinhoc-web
setup.bat          (Windows)
sh setup.sh        (Linux, Mac)
```
Hai lệnh bên trong script là `docker compose up -d` rồi `docker compose run --rm wpcli`.
Lần đầu có thể mất khoảng 3 đến 5 phút để tải Docker image và plugin. Xong thì mở http://localhost:8080.

## Tài khoản demo

Thông tin đăng nhập demo được bàn giao riêng, không công khai mật khẩu trong repository.

## Chạy offline và đưa lên mạng (tùy chọn)
Mặc định web chỉ chạy trên máy bạn tại http://localhost:8080 , không cần mạng, không cần tên miền hay hosting.
Muốn cho người khác xem tạm thời (miễn phí), có hai cách, mở bằng profile riêng:

**Cách 1: Cloudflare Tunnel, không cần tài khoản (link đổi mỗi lần bật)**
```
docker compose --profile public up -d
docker compose logs cloudflared
```
Tìm dòng có `https://....trycloudflare.com` trong log, đó là link công khai. Tắt: `docker compose stop cloudflared`.

**Cách 2: ngrok, link cố định (cần tài khoản ngrok miễn phí)**
Sao chép `.env.example` thành `.env`, điền `NGROK_AUTHTOKEN` và `NGROK_DOMAIN` (lấy ở dashboard.ngrok.com), rồi:
```
docker compose --profile ngrok up -d
```
Tắt: `docker compose stop ngrok`.

Lưu ý khi để web công khai: đặt mật khẩu quản trị mạnh, chỉ bật khi cần demo và tắt ngay sau đó.
Địa chỉ site tự theo link đang truy cập, nên không cần sửa cấu hình. Ảnh chèn thẳng bằng địa chỉ localhost trong nội dung bài học (nếu có) sẽ không hiện qua link công khai.

## Những gì có trong kho
| Thư mục / file | Nội dung |
|---|---|
| `wordpress/wp-content/themes/neve/` | Theme cha Neve 4.2.16, được đóng gói để chạy offline |
| `wordpress/wp-content/themes/neve-tinhoc/` | Child theme: `style.css`, `functions.php`, `pages/*.html` (trang chủ, giới thiệu, liên hệ), `courses/*.html` (mô tả khóa học tùy chỉnh) |
| `wordpress/wp-content/plugins/tai-lieu-bai-hoc/` | Plugin của nhóm: tài liệu tải về của bài học, shortcode `[tai_lieu_bai_hoc]`, đếm lượt tải |
| `wordpress/wp-content/plugins/thong-ke-truy-cap/` | Plugin thống kê lượt xem trang và khóa học theo ngày, xem trong trang quản trị |
| `wordpress/wp-content/plugins/tro-ly-hoc-tap/` | Chatbot FAQ offline; câu chưa khớp có thể dùng Groq khi đã cấu hình API |
| `CHANGELOG.md` | Nhật ký thay đổi theo phiên bản |
| `wordpress/wp-content/uploads/` | Ảnh và tài liệu của khóa học |
| `database/tinhoc.sql` | Dữ liệu mẫu, tự nhập ở lần chạy đầu |
| `plugins.txt` | Danh sách plugin tải tự động từ WordPress.org; phần còn lại có trong gói |
| `private-plugins/` | LearnPress 4.4.10 và add-on LearnPress SCORM 4.0.0, dùng để cài đặt offline |
| `docker-compose.yml`, `nginx/`, `php/`, `scripts/` | Cấu hình môi trường |

Không có trong kho (tải tự động): lõi WordPress và plugin tải về, `wp-config.php`. Theme Neve 4.2.16 được đưa trực tiếp vào gói để chạy ổn định offline.

## Chế độ chatbot

- FAQ offline hoạt động không cần API hoặc Internet.
- Câu khớp FAQ được trả lời ngay trên trình duyệt.
- Câu chưa khớp có thể gọi Groq qua máy chủ WordPress để trả lời ngắn gọn các kiến thức tin học cơ bản.
- Gói source/database không chứa khóa API Groq.
- Nếu cần bật AI trong bản Docker, thêm `GROQ_API_KEY` vào `wp-config.php` hoặc cấu hình môi trường trước khi kích hoạt plugin.
- Không lưu nội dung hội thoại; giới hạn dùng AI là 10 câu mỗi địa chỉ IP trong một giờ.

## Plugin được đóng gói offline

- `private-plugins/learnpress/` chứa LearnPress 4.4.10.
- `private-plugins/learnpress-scorm/` chứa add-on LearnPress SCORM 4.0.0.
- `setup.bat` hoặc `setup.sh` sẽ tự chép và kích hoạt cả hai plugin.

## Làm việc hằng ngày
- Sửa giao diện: sửa `style.css` hoặc `pages/*.html`, tải lại trình duyệt là thấy.
- Lỗi PHP: xem `docker compose exec php tail -f /var/www/html/wp-content/debug.log`
- Tắt: `docker compose down` (giữ dữ liệu). Làm lại từ đầu: `docker compose down -v` rồi chạy lại setup.
- Mỗi người làm trên nhánh riêng, gửi Pull Request, không commit thẳng vào `main`.

### Đóng góp mã nguồn
Tạo nhánh riêng cho thay đổi, commit các file source liên quan và mở Pull Request để nhóm xem xét trước khi hợp nhất vào `main`. Không đưa database, backup, mật khẩu hoặc API key vào Pull Request công khai.

## Ảnh và tài liệu của khóa học (uploads)
Thư mục `wordpress/wp-content/uploads` đã có trong kho, nên clone về là có đủ ảnh và tài liệu. Kho vì thế nặng khoảng 230MB, lần clone đầu hơi lâu.

## Cập nhật dữ liệu mẫu (trưởng nhóm)
Khi nội dung trong web thay đổi, có thể xuất database (chạy trong cmd, không dùng PowerShell):
```
docker compose exec -T db sh -c "mysqldump -uwpuser -ptinhoc_pass --no-tablespaces --default-character-set=utf8mb4 wordpress > /tmp/tinhoc.sql"
docker compose cp db:/tmp/tinhoc.sql database/tinhoc.sql
```
Lưu ý: file này có thể chứa tài khoản, email và dữ liệu người dùng. Không cập nhật hoặc đẩy file database lên repository công khai; chỉ chia sẻ riêng trong gói bàn giao hoặc làm sạch dữ liệu trước khi phát hành.

## Sao lưu và phục hồi
Sao lưu database (và thư mục `uploads`) vào thư mục `backups/` (không đưa vào Git):
```
backup.bat                                   (Windows)
sh scripts/backup.sh                         (Linux, Mac, Ubuntu)
```
Phục hồi database từ một bản sao lưu (dữ liệu hiện tại sẽ bị thay):
```
restore.bat backups\tinhoc-20261129-0200.sql
sh scripts/restore.sh backups/tinhoc-20261129-0200.sql
```
Tự động sao lưu trên Ubuntu bằng cron (mỗi ngày 2 giờ sáng, giữ 7 bản mới nhất; đổi số bản bằng biến `GIU_LAI`):
```
crontab -e
0 2 * * * cd /duong/dan/tinhoc-web && sh scripts/backup.sh >> backups/backup.log 2>&1
```
Khôi phục thư mục `uploads`: giải nén `backups/uploads-<thời gian>` vào `wordpress/wp-content/`.

## Sự cố thường gặp
- `failed to connect to the docker API`: mở Docker Desktop, đợi "Engine running".
- Mở web thấy lỗi database: đợi 1-2 phút để MySQL nhập dữ liệu, tải lại.
- Cổng 8080 bận: đổi `"8080:80"` trong `docker-compose.yml` và hai dòng `WP_HOME`, `WP_SITEURL` cho cùng cổng.
- Linux, không tải file lên được: `sudo chown -R 33:33 wordpress/wp-content/uploads`
