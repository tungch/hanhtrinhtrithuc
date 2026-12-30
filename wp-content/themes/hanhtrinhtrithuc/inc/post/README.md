# Bố cục và công cụ đọc bài viết

## Cấu hình

1. Vào **Bài viết → Bố cục trang bài viết** để đặt mặc định. Chọn một, hai hoặc ba cột, kiểu ảnh, công cụ và nội dung cuối bài. Kéo tay nắm hoặc nhấn **Lên / Xuống** để sắp xếp các khối thông tin.
2. Vào **Bài viết → Chuyên mục → Chỉnh sửa → Bố cục bài viết trong chuyên mục** để đặt cấu hình riêng cho các bài trong chuyên mục. Phần này độc lập với bố cục trang danh mục.
3. Khi sửa bài, tìm **Trải nghiệm đọc và bố cục bài viết**. Chọn **Dùng bố cục riêng** nếu muốn thay toàn bộ cấu hình kế thừa. Bỏ chọn và lưu để kế thừa trở lại.

Thứ tự ưu tiên là bài viết, chuyên mục đang truy cập, các chuyên mục cha, cuối cùng là mặc định website. Khi truy cập trực tiếp bài thuộc nhiều chuyên mục, trang dùng chuyên mục đầu tiên WordPress trả về. Thiết lập riêng là bản cấu hình đầy đủ.

## Nội dung và công cụ

- Dùng ô Tóm tắt để nhập đoạn giới thiệu dưới tiêu đề. Mục lục lấy các tiêu đề H2 và H3. Ở màn hình nhỏ, mục lục có thể mở hoặc thu gọn phía trên bài.
- **Đọc nhanh** có thể lấy các khối Trích dẫn và Trích dẫn nổi bật trong Gutenberg, dùng nội dung nhập tay hoặc kết hợp. Mỗi mục nhập tay có tiêu đề, câu trích và bài học. Khi không có trích dẫn, nút tự ẩn. Thời gian đọc ước tính theo 220 từ/phút.
- **Nghe sách** dùng URL video của bài, sau đó là URL nghe của sách nếu bài chỉ liên kết một sách. Khi thiếu cả hai, liên kết kênh YouTube có thể xuất hiện ở đầu nội dung như trước.
- **Sách 3D** dùng thiết lập và bìa của bài. **In theo yêu cầu** giữ quy trình đặt in WooCommerce. Hai nút có thể bật tắt riêng.
- **Tải PDF** mặc định tắt ở từng bài. Muốn hiện nút, bật quyền hiển thị trong bố cục, sau đó chọn tệp PDF trong Media hoặc chọn tạo tự động trong bài. Tạo tự động dùng jsPDF cục bộ để xuất A4 từ toàn văn trên trang đang đọc. Chữ được vẽ thành ảnh để giữ dấu tiếng Việt. Các khối tương tác, video và âm thanh không được nhúng. Ảnh ngoài website có thể bị bỏ qua. Ưu tiên PDF biên soạn sẵn khi cần giữ bố cục phức tạp hoặc văn bản có thể tìm kiếm.
- **Lưu bài** sử dụng localStorage của trình duyệt. Mở bài đã lưu rồi nhấn **Đã lưu bài** để bỏ lưu. Không đồng bộ giữa các thiết bị.
- Các tập cùng sách được sắp theo số tập đã đặt trong **Sách liên quan**. Bài mở từ chuyên mục giữ điều hướng theo chuyên mục. Bài mở từ liên kết có ngữ cảnh tác giả sách được kiểm tra theo quan hệ tác giả và sách.
- Bài viết liên quan ưu tiên các tập cùng sách, cùng tác giả, thẻ, chuyên mục rồi bài mới. Tối đa bốn bài công khai, loại bài hiện tại và bài có mật khẩu.

## Tệp triển khai

Template `templates/single.html` giữ khối bình luận WordPress, dùng hai block động `htt/article` và `htt/article-related`. Cần triển khai cả thư mục `inc/post/` cùng module thư viện sách và theme con. Bản jsPDF đi kèm lấy từ dự án tham chiếu của website, giấy phép đi kèm trong `jsPDF-LICENSE.txt`. Không cần chạy build.
