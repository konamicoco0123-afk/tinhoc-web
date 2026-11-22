# Website khóa học Tin học (WordPress + Nginx + PHP-FPM + MySQL)

Chạy bằng Docker Compose, gồm 3 dịch vụ: `nginx`, `php` (PHP-FPM), `db` (MySQL).

## Yêu cầu
- Cài Docker Desktop (Windows, Mac) hoặc Docker Engine + Compose (Linux).
- Cổng 8080 còn trống. Lần chạy đầu cần có mạng để tải image.

## Chạy
1. Giải nén thư mục này.
2. Mở terminal trong thư mục, gõ:

       docker compose up -d

3. Đợi khoảng 1 đến 2 phút (lần đầu MySQL nhập database), rồi mở http://localhost:8080
4. Trang quản trị: http://localhost:8080/wp-admin

## Tài khoản (SỬA trước khi nộp)
- Quản trị: tài khoản gokaiku999 / mật khẩu gokaiku999
- Học viên thử: tài khoản ttk15625@gmail.com / mật khẩu gokaiku999

## Các lệnh hay dùng
- Xem trạng thái: `docker compose ps`
- Xem log: `docker compose logs -f nginx`
- Tắt: `docker compose down`
- Nhập lại database từ đầu: `docker compose down -v` rồi `docker compose up -d`

## Cấu trúc
- `wordpress/`: source code (theme Neve, plugin LearnPress, tài liệu đã tải lên)
- `database/tinhoc.sql`: database, tự nhập ở lần chạy đầu
- `nginx/default.conf`: server block, dòng `fastcgi_pass php:9000` nối Nginx với PHP-FPM
- `php/uploads.ini`: giới hạn tải lên
- `docker-compose.yml`: khai báo 3 dịch vụ

## Xử lý sự cố
- Báo cổng 8080 đã dùng: đổi `"8080:80"` trong `docker-compose.yml`, và đổi `WP_HOME`, `WP_SITEURL` trong `wordpress/wp-config.php` cho cùng cổng mới.
- Linux, không tải được file lên: `sudo chown -R 33:33 wordpress`
- Trang chủ báo lỗi kết nối database: đợi thêm, MySQL còn đang nhập dữ liệu, xem `docker compose logs db`
