# Bố cục chuyên mục Hành Trình Tri Thức

## Bật và hoàn tác

1. Mở **Bài viết → Chuyên mục**. Nếu cần chuyên mục mới, tạo và lưu trước.
2. Chọn **Chỉnh sửa** dưới tên chuyên mục. Trong **Bố cục chuyên mục**, chọn **Tùy chỉnh**.
3. Bấm tên mục để mở thiết lập. Dùng tay nắm bên trái hoặc nút **Lên**, **Xuống** để sắp xếp. Bỏ chọn **Hiện** để tạm ẩn mà vẫn giữ cấu hình. Có thể nhân bản một mục và đổi nguồn sang một chuyên mục con.
4. Nhấn **Cập nhật** rồi mở liên kết **Xem** của chuyên mục.
5. Muốn quay lại giao diện cũ, chọn **Mặc định** rồi cập nhật. Thiết lập riêng vẫn được lưu. Nút **Khôi phục mẫu** thay thế danh sách đang chỉnh sửa bằng cấu hình ban đầu.

**Kế thừa chuyên mục cha** lấy bố cục của cha. Dữ liệu lấy theo chuyên mục đang xem. Nếu một nguồn cố định trong mẫu cha nằm ngoài nhánh hiện tại, hệ thống chuyển về chuyên mục đang xem. Tên và mô tả giới thiệu tự điền từ chuyên mục khi bỏ trống hai ô tương ứng.

## Chuẩn bị nội dung

- **Bài viết** hiển thị bài đã xuất bản, không đặt mật khẩu. Nhập ID cách nhau bằng dấu phẩy để chọn thủ công theo thứ tự mong muốn. Các bài ngoài phạm vi bị loại. Mỗi mục có thể bật hoặc tắt việc lấy bài từ chuyên mục con.
- **Sách** nằm trong menu quản trị riêng. Dùng tiêu đề cho tên sách, ảnh đại diện cho bìa, nội dung cho phần giới thiệu. Chọn tác giả và thể loại. Có thể nhập năm xuất bản và ISBN. Mở bài viết, đánh dấu sách trong **Sách liên quan** rồi lưu. Nhiều bài dùng chung một sách chỉ tạo một bìa trong mỗi mục. Nhấn bìa để xem thông tin và tối đa 20 bài liên quan trên toàn website. Bản in bài viết và sách 3D hiện tại vẫn dùng dữ liệu riêng.
- **Thể loại** lọc các bìa đang có trên kệ. Tăng số lượng sách hoặc nhân bản kệ theo chuyên mục con khi cần.
- **Tác giả sách** dùng phần mô tả cho tiểu sử. Mở chỉnh sửa tác giả, nhập quốc gia và bấm **Chọn ảnh** để dùng thư viện Media hoặc tải ảnh mới lên. Nhấn **Cập nhật** để lưu. **Gỡ ảnh** chỉ bỏ liên kết với tác giả, vẫn giữ tệp trong thư viện. Số sách cạnh tên chỉ tính các sách liên quan trong phạm vi đã chọn.
- **Bình luận** chỉ lấy phản hồi đã duyệt. Trong danh sách quản trị phản hồi, chọn **Đánh dấu nổi bật**. Chế độ ưu tiên đưa các phản hồi này lên trước rồi bổ sung phản hồi mới.
- **Thẻ** tổng hợp từ bài viết, đếm mỗi bài một lần. Nhấn một thẻ để tải bài trong phạm vi mục đó. Nhấn lại để đóng kết quả.
- **Câu nói** dùng tiêu đề cho tên tác giả, nội dung cho lời trích và ảnh đại diện cho chân dung. Chọn chuyên mục ở **Nơi hiển thị câu nói**. Bỏ chọn **Trang chủ** để dành riêng cho chuyên mục. Các câu nói cũ vẫn xuất hiện ở trang chủ.
- **Đăng ký nhận tin** mặc định tắt. Quản trị viên có thể nhập một shortcode biểu mẫu đã đăng ký từ plugin nhận tin. Cần cấu hình dịch vụ gửi thư trong plugin đó.

## Bảo trì

Plugin tự nạp `wp-content/mu-plugins/htt-library.php` quản lý sách và các liên kết. Triển khai cùng với theme con. Không cần chạy build. Cấu hình mỗi chuyên mục nằm trong term meta `htt_layout`. Template `category-htt-sections.html` được ưu tiên trên trang đầu của chuyên mục có bố cục tùy chỉnh. Các URL phân trang WordPress cũ tiếp tục dùng mẫu lưu trữ.

Truy vấn tổng hợp lưu transient tối đa một giờ và kiểm tra mã phiên bản khi bài viết, quan hệ phân loại, sách hoặc bình luận thay đổi. Nếu có plugin cache HTML toàn trang, cần xóa cache HTML sau khi chỉnh bố cục.
