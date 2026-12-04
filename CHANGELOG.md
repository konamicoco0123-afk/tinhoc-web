# Nhật ký thay đổi

Định dạng theo Keep a Changelog. Giấy phép: GPL v2 trở lên.

## [Chưa phát hành]
- Mở rộng chatbot FAQ cục bộ với cách hỏi tương đương, hướng dẫn bắt đầu học và tóm tắt nội dung hai khóa; không cần API, không lưu hội thoại, dùng được offline.
- Thêm plugin thống kê lượt xem trang và khóa học theo ngày, xem báo cáo 7/30 ngày trong trang quản trị; không lưu dữ liệu định danh.
- Hiển thị danh sách tài liệu học tập trong trang khóa 4A và xử lý shortcode khi nạp nội dung tùy chỉnh.
- Làm mới trang chủ để giới thiệu cả khóa 4A và khóa B, cập nhật nội dung kỹ năng và lộ trình học cho hai chủ đề.
- Hiển thị rõ nút quay lại khóa học trong trình xem bài học.
- Ngăn phần giới thiệu khóa 4A thay thế nội dung các bài học khi xem trong LearnPress.
- Thêm hai giáo viên và địa chỉ lên trang Giới thiệu.
- Mở rộng thẻ khóa học liên quan để không bị bó hẹp khi số khóa gợi ý ít.
- Làm mới giao diện trang danh sách và chi tiết khóa học LearnPress.
- Sửa poster trang chủ, footer mặc định, cải thiện trình xem bài học trên điện thoại và chuẩn hóa liên kết tệp tải từ Ubuntu.
- Tạo bản PDF để xem trực tiếp tài liệu Word trong trình duyệt, đồng thời giữ link tải bản DOCX.
- Thiết kế phần giới thiệu riêng cho khóa học Chủ đề 4A: Sử dụng bảng tính điện tử nâng cao.
- Script sao lưu và phục hồi database, uploads (`backup.bat`, `restore.bat`, `scripts/backup.sh`, `scripts/restore.sh`), hỗ trợ chạy tự động bằng cron trên Ubuntu.

## [0.1.0]
### Thêm
- Child theme `neve-tinhoc`: nội dung trang chủ, giới thiệu, liên hệ nằm trong `pages/*.html`, CSS gom về `style.css`.
- Plugin `tai-lieu-bai-hoc`: kiểu nội dung "Tài liệu", shortcode `[tai_lieu_bai_hoc]`, đếm lượt tải, trang cài đặt.
- Môi trường phát triển bằng Docker Compose (Nginx, PHP-FPM, MySQL, WP-CLI), tải Neve và LearnPress tự động.
- Tùy chọn đưa lên mạng miễn phí bằng Cloudflare Tunnel hoặc ngrok.
