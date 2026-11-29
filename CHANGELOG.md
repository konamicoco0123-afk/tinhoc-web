# Nhật ký thay đổi

Định dạng theo Keep a Changelog. Giấy phép: GPL v2 trở lên.

## [Chưa phát hành]
- Script sao lưu và phục hồi database, uploads (`backup.bat`, `restore.bat`, `scripts/backup.sh`, `scripts/restore.sh`), hỗ trợ chạy tự động bằng cron trên Ubuntu.

## [0.1.0]
### Thêm
- Child theme `neve-tinhoc`: nội dung trang chủ, giới thiệu, liên hệ nằm trong `pages/*.html`, CSS gom về `style.css`.
- Plugin `tai-lieu-bai-hoc`: kiểu nội dung "Tài liệu", shortcode `[tai_lieu_bai_hoc]`, đếm lượt tải, trang cài đặt.
- Môi trường phát triển bằng Docker Compose (Nginx, PHP-FPM, MySQL, WP-CLI), tải Neve và LearnPress tự động.
- Tùy chọn đưa lên mạng miễn phí bằng Cloudflare Tunnel hoặc ngrok.
