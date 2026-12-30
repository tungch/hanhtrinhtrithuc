# Trang chi tiết sách

- Vào **Sách → Bố cục trang sách** để chọn thông tin, nút chức năng, số cột và thứ tự bài viết. Trong màn hình sửa một cuốn sách, bật **Dùng bố cục riêng cho sách này** nếu muốn ghi đè. Bỏ chọn rồi lưu để quay về thiết lập chung.
- Nhập năm xuất bản và ISBN trong **Thông tin sách**. Nhập số trang, điểm biên tập viên, URL nghe sách và ID sản phẩm trong **Dữ liệu và bố cục trang sách**. Trường trống tự ẩn. Nút mua cần WooCommerce và sản phẩm công khai còn bán. ID sản phẩm dùng chung cho in theo yêu cầu bị loại.
- Tại **Bài viết → Chỉnh sửa → Sách liên quan**, đánh dấu từng sách rồi nhập số tập và tên tập cho từng liên kết. Số tập trống được xếp sau các tập đã đánh số khi sắp xếp theo tập. Tên tập trống dùng tiêu đề bài. Bài chưa xuất bản và bài có mật khẩu không được hiển thị. Nút đọc thử mở nội dung 3D của bài có bật chế độ này.
- Khi truy cập từ tủ sách, liên kết quay lại dùng đúng chuyên mục và vị trí kệ. Nếu mở thẳng URL sách, trang tìm kệ từ chuyên mục của bài đã liên kết. Gợi ý khác ưu tiên thể loại, tác giả, kệ hiện tại rồi sách mới.
- Danh sách đã lưu nằm trong localStorage của trình duyệt, riêng theo website. Mở sách đã lưu và nhấn **Đã lưu sách** để bỏ lưu. Nút chia sẻ dùng URL chính của sách, bỏ thông tin kệ.
- Template `templates/single-htt_book.html` sử dụng block động `htt/book-detail`. Triển khai cùng plugin tự nạp `wp-content/mu-plugins/htt-library.php` và thư mục `wp-content/mu-plugins/htt-library/`.
