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

## Audio Review

1. Vào **Bài viết → Bố cục trang bài viết → Audio Review** để đặt cấu hình chung. Mặc định trình phát nằm dưới thanh công cụ. Tự chuyển tập và liên kết tải tệp mặc định tắt.
2. Mở bài viết và tìm hộp **Audio Review**. Chọn bản thu từ Media hoặc dán URL trực tiếp đến tệp âm thanh. Dùng HTTPS nếu website chạy HTTPS. Liên kết trang YouTube thuộc công cụ nghe sách riêng.
3. Nhấn **Kiểm tra và nghe thử**, kiểm tra thời lượng, nhập người đọc và tiêu đề nếu cần rồi cập nhật bài. Nếu không lấy được thời lượng, có thể nhập thủ công theo dạng 24:36 hoặc 01:12:30.
4. Mở bài trên điện thoại, phát thử rồi cuộn xuống. Tiến độ và tốc độ được lưu theo trình duyệt. Trình phát thu gọn chỉ hoạt động trong bài đang mở. Khi bật chuyển tập, trang mở tập có audio tiếp theo cùng sách, trình duyệt có thể yêu cầu bấm Phát lại.

Bài thiếu bản thu, tắt audio hoặc được bảo vệ bằng mật khẩu sẽ không có trình phát và nhãn. Danh sách chỉ hiện biểu tượng cùng thời lượng nếu có. Để tua và nghe tiếp, chọn máy chủ hỗ trợ HTTP Range (206). Tắt nút tải không bảo vệ URL công khai. Với nguồn khác tên miền, máy chủ có thể cần trả Content-Disposition attachment để tải xuống. Đổi URL khi thay bản thu để tránh dùng lại tiến độ cũ.

### Danh sách phát, hẹn giờ và báo cáo

- Trong **Bài viết → Bố cục trang bài viết**, bật hoặc tắt từng tính năng. Mặc định danh sách phát, hẹn giờ và thống kê được bật. Tự chuyển tập vẫn là lựa chọn riêng.
- Bật phần review trên trang sách và gắn số tập cho từng bài. Danh sách phát theo thứ tự số tập, sau đó đến các bài chưa đánh số theo ngày đăng. Trên bài viết có nhiều sách, vào từ sách cụ thể để xác định danh sách. Chọn một tập sẽ mở trang bài đó. Một số trình duyệt yêu cầu nhấn Phát thêm lần nữa.
- **Tiếp tục nghe** trên trang sách dùng mốc lưu gần nhất còn dở của trình duyệt. Khi đổi URL bản thu, trình phát bắt đầu lại. Hẹn giờ tính theo đồng hồ, kể cả khi đang tạm dừng, và được giữ khi tự chuyển tập. Chọn **Hết tập này** để dừng trước tập tiếp theo.
- **Bài viết → Thống kê Audio Review** dành cho quản trị viên. Bảng `{prefix}htt_audio_daily` được tự tạo khi cần và chỉ lưu ngày theo múi giờ WordPress, ID bài và tổng lượt nghe. Kiểm tra tài khoản database có quyền tạo bảng nếu không có báo cáo. Tắt thống kê sẽ giữ số liệu cũ.
- Bộ đếm ghi nhận sau 10 giây phát hoặc khi nghe hết bản ngắn hơn. Trình duyệt có bộ nhớ cục bộ hạn chế ghi trùng cho cùng bài trong 30 phút. Đây là số liệu ước tính, có thể sai lệch khi xóa bộ nhớ, dùng nhiều thiết bị, chặn yêu cầu hoặc gửi yêu cầu giả. Không dùng làm căn cứ thanh toán.
- Xem [Hướng dẫn Cloudflare R2 và CDN](CLOUDFLARE-R2-CDN.md) để chuyển từng tập sang nguồn bên ngoài.

### Nghe liên tục khi chuyển trang

Trong **Bài viết → Bố cục trang bài viết → Audio Review → Trình phát toàn website**, mặc định điều hướng AJAX chỉ chạy sau khi bắt đầu nghe. Nếu cần tự dừng lúc mở bài có audio khác, bật **Tạm dừng khi mở bài có bản thu khác**. Bấm tiêu đề trên Mini Player để mở bảng điều khiển, xem danh sách tập và quay về bài gốc. Đóng bằng dấu × sẽ tạm dừng phiên nghe và ẩn thanh.

Trang chủ, chuyên mục, kết quả tìm kiếm, bài viết, sách và tác giả có thể chuyển trong cùng tab. WordPress vẫn xuất HTML đầy đủ cho từng URL. Khi đổi trang, theme thay phần main, giữ một phần tử audio ngoài main và khởi tạo lại các module của trang mới. Các trang có mã tương tác riêng ngoài danh sách module hỗ trợ nên dùng thuộc tính `data-no-ajax` trên liên kết để tải bình thường.

F5, đóng tab, chuyển ra ngoài website, tài khoản, giỏ hàng, thanh toán, bài có mật khẩu và trang không tương thích vẫn tải theo trình duyệt. Nếu yêu cầu AJAX lỗi, theme lưu tiến độ rồi dùng điều hướng thông thường. Sau khi cập nhật theme, xóa cache HTML cũ của các trang nội dung để chúng nhận cùng phiên bản script.

## Tệp triển khai

Template `templates/single.html` giữ khối bình luận WordPress, dùng hai block động `htt/article` và `htt/article-related`. Cần triển khai cả thư mục `inc/post/` cùng module thư viện sách và theme con. Bản jsPDF đi kèm lấy từ dự án tham chiếu của website, giấy phép đi kèm trong `jsPDF-LICENSE.txt`. Không cần chạy build.
