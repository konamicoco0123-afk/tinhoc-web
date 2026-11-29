# Tài liệu bài học

Plugin WordPress của nhóm, dùng cùng LearnPress: quản lý tài liệu tải về cho khóa học hoặc bài học, hiển thị bằng shortcode và đếm lượt tải.

## Cách dùng
1. Vào **Tài liệu → Thêm tài liệu**, đặt tên, chọn tệp, chọn khóa học hoặc bài học để gắn, chọn loại (lý thuyết, thực hành, ôn tập).
2. Chèn `[tai_lieu_bai_hoc]` vào nội dung khóa học hoặc bài học đó.
   - Chỉ một loại: `[tai_lieu_bai_hoc loai="thuc-hanh"]`
   - Chỉ định bài: `[tai_lieu_bai_hoc bai="123"]`
3. Cài đặt (tiêu đề, bắt đăng nhập, hiện lượt tải): **Cài đặt → Tài liệu bài học**.

## Cách hoạt động
Liên kết tải đi qua `?tlbh_tai=<ID>`: plugin kiểm tra tài liệu, tăng lượt tải rồi chuyển tới tệp.

## Cấu trúc
- `tai-lieu-bai-hoc.php`: khai báo plugin
- `includes/class-tlbh-tai-lieu.php`: kiểu nội dung, hộp nhập, cột quản trị
- `includes/class-tlbh-hien-thi.php`: shortcode, xử lý tải
- `includes/class-tlbh-cai-dat.php`: trang cài đặt
- `assets/`: CSS giao diện và JS chọn tệp

Giấy phép GPL v2 trở lên.
