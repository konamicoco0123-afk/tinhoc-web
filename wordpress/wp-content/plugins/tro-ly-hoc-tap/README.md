# Trợ lý học tập FAQ

Chatbot tra cứu các câu hỏi thường gặp về học phí, chuẩn bị học, tài liệu, tài khoản, cách bắt đầu, nội dung khóa học và truy cập bài học. FAQ được tra cứu ngay trong trình duyệt; câu hỏi chưa khớp có thể gửi đến Groq để được AI trả lời dựa trên danh sách FAQ.

## Cách dùng

1. Kích hoạt **Trợ lý học tập FAQ** trong trang quản trị WordPress.
2. Nút **Hỏi nhanh** xuất hiện ở góc dưới trang web.
3. Chọn một trong các câu hỏi gợi ý hoặc nhập câu hỏi với cách diễn đạt gần nghĩa.

## Hoạt động và quyền riêng tư

- FAQ vẫn hoạt động offline và không gọi dịch vụ bên ngoài.
- Khi FAQ không khớp, câu hỏi được gửi từ trình duyệt đến máy chủ WordPress, rồi máy chủ gọi Groq; khóa API không được đưa ra trình duyệt.
- Không lưu nội dung hội thoại. WordPress chỉ giữ số lượt AI theo địa chỉ IP trong một giờ để giới hạn 10 câu/giờ.
- Không trả lời bằng thông tin ngoài danh sách FAQ; nếu không xác minh được, chatbot đề nghị liên hệ giáo viên.
- Chatbot chỉ trả lời các FAQ đã khai báo trong `tro-ly-hoc-tap.php`; câu hỏi không khớp sẽ được hướng dẫn tới trang khóa học hoặc liên hệ giáo viên.
- Nội dung câu trả lời dựa trên thông tin đã có trên website; hãy cập nhật FAQ khi nội dung khóa học thay đổi.

## Cấu hình Groq

Thêm khóa API vào `wp-config.php`, trước dòng `/* That's all, stop editing! */`:

```php
define( 'GROQ_API_KEY', 'thay-bang-khoa-groq-cua-ban' );
```

Không commit khóa vào Git hoặc gửi khóa trong chat. Sau khi thêm khóa và kích hoạt lại plugin, câu hỏi ngoài FAQ sẽ gọi mô hình `llama-3.1-8b-instant` qua Groq. Nếu khóa không được cấu hình, chatbot tiếp tục hoạt động ở chế độ FAQ offline.
