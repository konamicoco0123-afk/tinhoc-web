# Website khóa học Tin học

Website khóa học Tin học cho học sinh, xây dựng trên WordPress (theme Neve, plugin LearnPress).
Nhóm phát triển child theme và plugin riêng. Giấy phép: GPL v2 trở lên (xem `LICENSE`).

## Yêu cầu
- Docker Desktop (Windows, Mac) hoặc Docker Engine với Compose (Linux)
- Git
- Có mạng ở lần chạy đầu (tải image, theme Neve, plugin)
- Cổng 8080 còn trống

## Chạy lần đầu
```
git clone https://github.com/konamicoco0123-afk/tinhoc-web.git
cd tinhoc-web
setup.bat          (Windows)
sh setup.sh        (Linux, Mac)
```
Hai lệnh bên trong script là `docker compose up -d` rồi `docker compose run --rm wpcli`.
Lần đầu mất khoảng 3 đến 5 phút. Xong thì mở http://localhost:8080 .

Tài khoản quản trị: hỏi trưởng nhóm (không ghi mật khẩu trong kho).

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
| `wordpress/wp-content/themes/neve-tinhoc/` | Child theme: `style.css`, `functions.php`, `pages/*.html` (trang chủ, giới thiệu, liên hệ), `courses/*.html` (mô tả khóa học tùy chỉnh) |
| `wordpress/wp-content/plugins/tai-lieu-bai-hoc/` | Plugin của nhóm: tài liệu tải về của bài học, shortcode `[tai_lieu_bai_hoc]`, đếm lượt tải |
| `wordpress/wp-content/plugins/thong-ke-truy-cap/` | Plugin thống kê lượt xem trang và khóa học theo ngày, xem trong trang quản trị |
| `wordpress/wp-content/plugins/tro-ly-hoc-tap/` | Chatbot FAQ cục bộ, trả lời câu hỏi thường gặp ngay trên trình duyệt, dùng được offline |
| `CHANGELOG.md` | Nhật ký thay đổi theo phiên bản |
| `wordpress/wp-content/uploads/` | Ảnh và tài liệu của khóa học |
| `database/tinhoc.sql` | Dữ liệu mẫu, tự nhập ở lần chạy đầu |
| `plugins.txt` | Danh sách plugin tải tự động (LearnPress 4.4.10, Neve 4.2.16 ghim trong script) |
| `private-plugins/` | Plugin không có trên wordpress.org (learnpress-scorm) |
| `docker-compose.yml`, `nginx/`, `php/`, `scripts/` | Cấu hình môi trường |

Không có trong kho (tải tự động): lõi WordPress, theme Neve, plugin tải về, `wp-config.php`.

## Plugin không có trên wordpress.org (learnpress-scorm)
Plugin `learnpress-scorm` nằm trong `private-plugins/learnpress-scorm/` và đã có trong kho. `setup.bat` tự chép vào WordPress và bật lên.

## Làm việc hằng ngày
- Sửa giao diện: sửa `style.css` hoặc `pages/*.html`, tải lại trình duyệt là thấy.
- Lỗi PHP: xem `docker compose exec php tail -f /var/www/html/wp-content/debug.log`
- Tắt: `docker compose down` (giữ dữ liệu). Làm lại từ đầu: `docker compose down -v` rồi chạy lại setup.
- Mỗi người làm trên nhánh riêng, gửi Pull Request, không commit thẳng vào `main`.

### Đẩy source giao diện lên GitHub (Windows)
Chạy `push-source.bat` ở thư mục gốc dự án. Script chỉ stage file này, `README.md`, `CHANGELOG.md` và child theme `neve-tinhoc`; hiển thị danh sách file, yêu cầu nhập nội dung commit và xác nhận trước khi push lên `origin/main`.

Script không đưa database, backup, uploads hay các thay đổi khác vào commit; cũng không triển khai website hoặc đồng bộ dữ liệu. Cần đang ở nhánh `main`, không có file stage sẵn và đã có commit mới nhất từ GitHub. Các source ngoài child theme cần được commit riêng.

## Ảnh và tài liệu của khóa học (uploads)
Thư mục `wordpress/wp-content/uploads` đã có trong kho, nên clone về là có đủ ảnh và tài liệu. Kho vì thế nặng khoảng 230MB, lần clone đầu hơi lâu.

## Cập nhật dữ liệu mẫu (trưởng nhóm)
Khi nội dung trong web thay đổi và cần chia sẻ, xuất lại database (chạy trong cmd, không dùng PowerShell):
```
docker compose exec -T db sh -c "mysqldump -uwpuser -ptinhoc_pass --no-tablespaces --default-character-set=utf8mb4 wordpress > /tmp/tinhoc.sql"
docker compose cp db:/tmp/tinhoc.sql database/tinhoc.sql
```
Lưu ý: file này chứa tài khoản người dùng. Giữ kho ở chế độ Private, hoặc làm sạch dữ liệu trước khi công khai.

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
