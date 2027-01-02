# Hành Trình Tri Thức · Cài Audio Review với Namecheap, Cloudflare R2 và WordPress

**Kết quả cần đạt** — Website và cơ sở dữ liệu WordPress vẫn ở Namecheap. Tên miền vẫn đăng ký và gia hạn ở Namecheap. Cloudflare quản lý DNS trong phương án chuyển toàn phần và phục vụ MP3 từ R2 qua tên miền con. Người đọc bấm Phát thì trình duyệt mới yêu cầu tệp.

> **Đang thao tác dở?** Mở [Cloudflare Dashboard](https://dash.cloudflare.com/) → chọn tài khoản → **Domains**. Tìm tên miền gốc của website, chẳng hạn `example.com`. Dùng bảng dưới đây để chọn đúng bước tiếp theo. Không đổi nameserver lần thứ hai nếu domain đã Active đúng tài khoản.

| Bạn đang thấy gì? | Đi tiếp ở đâu? |
|---|---|
| Chưa có tên miền trong Cloudflare | [1. Kiểm tra Namecheap](#namecheap) → [2. Chép DNS](#dns) → [3. Đổi nameserver](#ns) |
| **Pending Nameserver Update** | Kiểm tra bản ghi ở [bước 2](#dns), sau đó so sánh đúng hai nameserver ở [bước 3](#ns) |
| Tên miền **Active** trong cùng tài khoản R2 | Bỏ qua thay đổi DNS gốc, đến [4. Tạo bucket](#bucket) |
| Đã có bucket và MP3 | [5. Gắn Custom Domain](#domain) |
| Tên miền audio đã hoạt động | [6. Kiểm tra tệp](#test) → [7. Cache CDN](#cache) |
| MP3 mở được và tua được | [8. Gắn vào WordPress](#wp) → [9. Kiểm thử](#browser) |
| Không phát được hoặc cần khôi phục | [10. Xử lý sự cố](#help) |

**Cách đọc trên Windows** — Nếu mở tệp .md bằng trình duyệt mà chỉ thấy văn bản thô, mở bằng VS Code rồi nhấn **Ctrl + Shift + V** để xem bảng và dùng liên kết điều hướng. Tên nút tiếng Anh được giữ để bạn đối chiếu với màn hình.

## Sơ đồ các màn hình cần mở

| Tab | Nơi đăng nhập | Việc thực hiện |
|---|---|---|
| A · Namecheap | [Namecheap](https://www.namecheap.com/) → Sign In → Dashboard → Domain List | Xác định DNS hiện tại và chỉ đổi Nameservers nếu cần |
| B · cPanel | Namecheap → Hosting List → Go to cPanel cạnh đúng gói | Xem bản ghi hosting, địa chỉ IP, email và đúng thư mục WordPress |
| C · Cloudflare | [Dashboard](https://dash.cloudflare.com/) → chọn tài khoản | Domains để quản lý DNS và cache, Storage & databases để quản lý R2 |
| D · WordPress | `https://example.com/wp-admin/` | Sửa bài, chọn nguồn audio, quản lý trình phát và thống kê |
| E · Máy cá nhân | Windows PowerShell và Chrome | Kiểm tra DNS, cache, tua và trải nghiệm nghe |

### Điền giá trị của bạn trước khi bắt đầu

| Mục | Giá trị mẫu cần thay theo website |
|---|---|
| Tên miền đang quản lý | `example.com` |
| Tên miền con dành riêng cho audio | `audio.example.com` |
| Bucket mới | `htt-audio-public` |
| Đường dẫn đối tượng | `abooks/siddhartha/tap-01-v1.mp3` |
| URL điền trong bài viết | `https://audio.example.com/abooks/siddhartha/tap-01-v1.mp3` |

- Chỉ đưa bản thu được phép phát công khai vào bucket này. Bất cứ ai có URL đều có thể tải. Cài đặt ẩn nút tải và mật khẩu bài viết không bảo vệ tệp công khai. Giữ bản gốc và bản thu riêng tư ngoài bucket này.
- Lưu lại ID bài, nguồn cũ, thời lượng, URL mới và ngày chuyển trong bảng theo dõi. Giữ tệp cũ đến khi xác nhận chuyển thành công.
- Chọn một MP3 ngắn để thử. Với giọng nói, có thể thử MP3 mono 64 kbps. Đặt tên chữ thường, không dấu, có phiên bản để tránh nhầm cache.
- Đăng nhập [Cloudflare Dashboard](https://dash.cloudflare.com/). Chọn đúng tài khoản quản lý tên miền và R2. Kiểm tra [giá Standard và hạn mức đang áp dụng](https://developers.cloudflare.com/r2/pricing/). Theo dõi cả lưu trữ, số lần ghi và đọc. Một lượt nghe có thể tạo nhiều yêu cầu khi tua.

Ví dụ trong toàn bộ hướng dẫn dùng `example.com`. Nếu tên miền của bạn là `tenmien.vn`, ô tên miền gốc nhận `tenmien.vn`, ô Custom Domain nhận `audio.tenmien.vn`, còn ô URL của WordPress nhận `https://audio.tenmien.vn/abooks/siddhartha/tap-01-v1.mp3`. Tên bucket có thể giữ nguyên. Đừng đưa mật khẩu, API token hay bản sao thông tin DNS riêng vào tệp này vì theme có thể được triển khai công khai.

<a id="namecheap"></a>
## 1. Namecheap · Xác định nơi quản lý DNS và sao lưu

### 1.1. Xem Nameservers ở tab A

1. Đăng nhập Namecheap, mở **Domain List** bên trái. Tìm đúng tên miền gốc và nhấn **Manage**.
2. Vào tab **Domain**, cuộn xuống **Nameservers**. Chụp lại lựa chọn hiện tại cùng mọi dòng máy chủ tên miền. Chưa nhấn dấu tích lưu.
3. Đối chiếu bảng. Việc mua cả hai dịch vụ tại Namecheap vẫn có thể dẫn tới các màn hình quản lý DNS khác nhau.

| Giá trị Nameservers | Nơi lấy bản ghi đang sử dụng |
|---|---|
| **Namecheap Web Hosting DNS** | Tab B, cPanel → Domains → Zone Editor → Manage. Làm bước 1.2 |
| **Namecheap BasicDNS** hoặc **PremiumDNS** | Tab A, Domain List → Manage → Advanced DNS → Host Records và Mail Settings. Làm bước 1.3 |
| **Custom DNS** với hai máy chủ Cloudflare | So sánh với hai tên tại Cloudflare → tên miền → Overview. Nếu khớp và Active, sang bước 4 |
| **Custom DNS** với nhà cung cấp khác hoặc cặp Cloudflare khác | Lấy bản ghi từ hệ thống đang phục vụ DNS. Nếu đã dùng Cloudflare ở tài khoản khác, ưu tiên tạo R2 tại tài khoản đang quản lý domain |

Xem [cách xác định nhà cung cấp DNS của Namecheap](https://www.namecheap.com/support/knowledgebase/article.aspx/10837/93/how-to-find-your-domains-dns-provider/) và [vị trí quản lý Host Records](https://www.namecheap.com/support/knowledgebase/article.aspx/434/2237/how-do-i-set-up-host-records-for-a-domain/).

### 1.2. Nếu đang dùng Namecheap Web Hosting DNS

1. Giữ tab A mở. Tại tab B chọn **Hosting List**, tìm gói hosting chứa website và bấm **Go to cPanel**. Nếu không thấy nút, xem [cách vào cPanel của Namecheap](https://www.namecheap.com/support/knowledgebase/article.aspx/10132/27/where-can-i-log-in-to-my-cpanel-hosting-account/).
2. Trong cPanel tìm **Domains**. Xem cột **Document Root** của tên miền cần cấu hình để tránh nhầm website khi một hosting có nhiều domain. Ghi lại địa chỉ IP trong **General Information** nếu có. IP này dùng để đối chiếu, ưu tiên giá trị DNS thật đang hoạt động.
3. Gõ **Zone Editor** vào ô tìm kiếm cPanel. Mở **Domains → Zone Editor**. Ở dòng tên miền chính chọn **Manage**, không chọn nút thêm A hay CNAME.
4. Chọn **All** và xem hết các trang. Chép từng dòng gồm Name, TTL, Type, Record và Priority nếu có vào bảng cá nhân. Chụp lại các dòng TXT dài, MX, CAA và SRV. Nếu giao diện không hiện đủ loại bản ghi, hỏi hỗ trợ Namecheap trước khi đổi nameserver.
5. Nếu dùng email tạo ở **Email Accounts** của cPanel, mở thêm **Email → Email Deliverability → Manage** để đối chiếu DKIM và SPF. Ghi nhận cấu hình **Email Routing** hiện có và giữ nguyên khi chuyển DNS.

Tài liệu [cPanel Zone Editor](https://docs.cpanel.net/cpanel/domains/zone-editor/) và [email Namecheap khi dùng Cloudflare](https://www.namecheap.com/support/knowledgebase/article.aspx/9967/2176/how-to-set-up-dns-records-for-namecheap-email-service-with-cloudflare-cpanel-and-private-email/).

### 1.3. Nếu đang dùng BasicDNS hoặc PremiumDNS

1. Tab A → **Domain List → Manage → Advanced DNS**. Sao chép toàn bộ **Host Records** gồm Type, Host, Value, TTL và các trường bổ sung.
2. Kiểm tra riêng **Mail Settings**. Ghi rõ dịch vụ email đang dùng, kể cả cấu hình Private Email, MX tùy chỉnh hoặc chuyển tiếp thư. Dùng cấu hình của chính dịch vụ đó khi tạo MX.
3. Với **URL Redirect Record** hoặc chuyển tiếp email do Namecheap cung cấp, xác định dịch vụ thay thế trước khi chuyển. Các tính năng này cần cấu hình riêng ngoài các bản ghi DNS thông thường.
4. Nếu không thấy **Host Records**, quay lại bước 1.1. Không chuyển sang BasicDNS chỉ để hiện nút này.

<a id="dns"></a>
## 2. Cloudflare · Thêm tên miền và đối chiếu DNS trước khi chuyển

1. Tab C → chọn đúng **Account** → **Domains → Onboard a domain**. Với giao diện cũ có thể thấy **Add a domain**. Nếu đã có zone đang chờ kích hoạt, mở zone đó, tránh tạo lại.
2. Nhập tên miền gốc, chẳng hạn `example.com`. Bỏ `https://`, `www`, `audio` và dấu gạch chéo. Chọn quét DNS tự động **Quick scan** nếu có, nhấn **Continue**.
3. Chọn gói DNS phù hợp. Có thể bắt đầu với **Free** cho mô hình chuyển DNS toàn phần. Đăng ký sử dụng R2 được thực hiện riêng tại bước 4.
4. Tại **Review DNS records**, hoặc khi đã ở trang tên miền thì mở **DNS → Records**. So từng dòng với bản sao bước 1. Quét tự động có thể bỏ sót email, tên miền con hoặc TXT xác minh.
5. Thiếu dòng nào thì chọn **Add record**, chọn **Type**, nhập **Name**, **Content** hoặc **Target**, nhập **Priority** cho MX, chọn **TTL → Auto** nếu phù hợp, rồi **Save**. Nếu dòng đã có, dùng **Edit** để sửa. Với DNS có tùy chọn proxy, bấm biểu tượng đám mây để chọn **DNS only** màu xám hoặc **Proxied** màu cam.

| Bản ghi cũ ở Namecheap | Type và Name trên Cloudflare | Giá trị cần chép | Proxy khi mới chuyển |
|---|---|---|---|
| `example.com.` | A · `@` | IPv4 website đang dùng | DNS only để giữ đường truy cập hosting hiện tại nếu trước đó kết nối trực tiếp |
| `www.example.com.` | CNAME · `www` nếu nguồn là CNAME | Tên đích cũ, ví dụ `example.com`. Nếu nguồn là A thì giữ loại A và IP | DNS only khi thử chuyển lần đầu |
| `mail.example.com.` | A · `mail` nếu nguồn là A | IP máy chủ thư thực tế | DNS only |
| MX tên miền gốc | MX · `@` | Chép đủ tên máy chủ thư và số Priority của từng dòng | MX không có nút proxy. Tên đích MX cần phân giải trực tiếp |
| SPF, DKIM, DMARC | TXT · `@`, `selector._domainkey`, `_dmarc` | Giữ nguyên tên selector, nội dung, cả chuỗi dài | Không áp dụng |
| AAAA, CAA, SRV, TXT xác minh, subdomain khác | Giữ đúng loại và tên tương đối | Chép từ bảng nguồn, không suy đoán IP hay tạo bản ghi không có ở nguồn | Dịch vụ ngoài HTTP như FTP dùng DNS only |

**Ví dụ thao tác** — Nếu cPanel ghi `www.example.com.` là CNAME trỏ về `example.com.`, trong Cloudflare chọn **Add record → CNAME**, Name nhập `www`, Target nhập `example.com`, chọn **DNS only → Save**. Nếu không có thay đổi ở website chính đã được Cloudflare proxy từ trước, giữ cấu hình proxy sẵn có.

**Email cần kiểm tra riêng.** Nếu dùng Private Email, giữ MX của Private Email và các bản ghi xác thực tương ứng. Nếu dùng cPanel Email, lấy MX và IP mail theo cấu hình cPanel. Không trộn hai bộ MX. Không tạo thêm dòng SPF thứ hai ở cùng tên. Xem [ví dụ của Namecheap theo từng dịch vụ](https://www.namecheap.com/support/knowledgebase/article.aspx/9967/2176/how-to-set-up-dns-records-for-namecheap-email-service-with-cloudflare-cpanel-and-private-email/).

**Chưa tạo bản ghi audio thủ công.** Không sao chép NS và SOA quản lý vùng gốc của Namecheap vào Cloudflare. Giữ NS ủy quyền riêng cho tên miền con nếu thực tế có sử dụng. Không xóa cấu hình ở nhà cung cấp cũ.

> **Điểm dừng trước khi bấm Continue** — Đã kiểm đủ tên miền chính, www, máy chủ thư, bản ghi xác thực, các tên miền con và dịch vụ chuyển tiếp. Nếu chưa đủ, giữ nameserver hiện tại. Có thể tạo bucket và tải MP3 ở bước 4 trong lúc đối chiếu.

Tham khảo [Cloudflare Full setup](https://developers.cloudflare.com/dns/zone-setups/full-setup/setup/). Nếu bắt buộc giữ DNS Namecheap, [Partial CNAME setup](https://developers.cloudflare.com/dns/zone-setups/partial-setup/) yêu cầu gói Business hoặc Enterprise. Một lựa chọn là dùng tên miền khác đã Active trong cùng tài khoản. Không trỏ CNAME trực tiếp sang r2.dev.

<a id="ns"></a>
## 3. Namecheap và Cloudflare · Chuyển nameserver một lần

### 3.1. Kiểm tra DNSSEC trước khi đổi

1. Tab C, chọn tên miền → **Overview**. Sao chép hai dòng Cloudflare Nameservers được cấp cho chính tên miền đó, giữ riêng từng dòng. Không sử dụng tên máy chủ từ bài hướng dẫn trên mạng.
2. Tab A → **Domain List → Manage → Advanced DNS → DNSSEC** nếu mục này có sẵn. Kiểm tra trạng thái và bản ghi DS tại nhà đăng ký. Nếu không thấy mục DNSSEC và không rõ trạng thái, xác nhận với Namecheap trước khi thay NS.
3. Nếu DNSSEC cũ đang hoạt động, với quy trình chuyển thông thường hãy thực hiện việc gỡ DS cũ tại nhà đăng ký theo đúng chế độ DNS, đợi DS cũ hết hiệu lực rồi mới đổi NS. Tránh ngừng ký vùng cũ khi DS cũ còn được công bố. Nếu đang dùng DNSSEC có quản lý, nhờ nhà cung cấp thực hiện đúng thứ tự. Xem [BasicDNS và PremiumDNS](https://www.namecheap.com/support/knowledgebase/article.aspx/9723/2232/managing-dnssec-for-domains-pointed-to-premium-or-basicdns/) hoặc [Custom DNS](https://www.namecheap.com/support/knowledgebase/article.aspx/9722/2232/managing-dnssec-for-domains-pointed-to-custom-dns/).
4. Nếu không dùng DNSSEC và không có DS, sang 3.2. Không tạo DS Cloudflare lúc này.

### 3.2. Nhập cặp máy chủ Cloudflare ở Namecheap

1. Mở lại **Domain List → Manage → Domain → Nameservers**. Chọn **Custom DNS**.
2. Dán dòng thứ nhất vào **Nameserver 1**, dòng thứ hai vào **Nameserver 2**. Mỗi ô chỉ chứa tên máy chủ, không có giao thức, IP hoặc khoảng trắng. Nếu danh sách còn tên máy chủ cũ, bỏ chúng khỏi biểu mẫu sau khi đã lưu bản sao.
3. Bấm **dấu tích xanh** bên phải. Tải lại trang Namecheap và kiểm tra hai dòng đã được giữ nguyên.
4. Tab C → **Overview** của tên miền → chọn **Check nameservers now** nếu có. Chờ trạng thái **Active**. Theo [Namecheap](https://www.namecheap.com/support/knowledgebase/article.aspx/767/10/how-to-change-dns-for-a-domain/), bộ nhớ đệm DNS tại các mạng có thể cần tới 24 giờ hoặc lâu hơn trong một số trường hợp. Tránh đổi qua lại khi đang chờ.
5. Từ Windows PowerShell, thay tên miền rồi kiểm tra. Dòng đầu phải trả về cặp NS được Cloudflare cấp sau khi cập nhật hoàn tất.

```powershell
$domain = 'example.com'
Resolve-DnsName -Name $domain -Type NS -Server 1.1.1.1
Resolve-DnsName -Name $domain -Type A -Server 1.1.1.1
Resolve-DnsName -Name "www.$domain" -Type A -Server 1.1.1.1
Resolve-DnsName -Name $domain -Type MX -Server 1.1.1.1
```

6. Mở trang chủ, www và wp-admin qua HTTPS ở cửa sổ riêng tư. Nếu dùng email tên miền, thử gửi đi và nhận lại từ hộp thư ngoài. Nếu có lỗi, đối chiếu DNS hiện tại trước khi làm bước tiếp theo.
7. Khi DNS đã ổn định, nếu cần bật lại DNSSEC, vào Cloudflare **DNS → Settings → DNSSEC**, lấy thông số DS mới rồi cấu hình tại Namecheap theo [hướng dẫn cho Custom DNS](https://www.namecheap.com/support/knowledgebase/article.aspx/9722/2232/managing-dnssec-for-domains-pointed-to-custom-dns/). Kiểm tra trạng thái xác thực. Không dùng lại DS cũ.

Từ thời điểm Cloudflare quản lý DNS toàn phần, mọi thay đổi DNS công khai tiếp theo thực hiện trong **Cloudflare → DNS → Records**. Vẫn gia hạn hosting và domain trên Namecheap. Không cần chuyển mã nguồn, thay địa chỉ website WordPress hoặc tạo thư mục audio trong public_html.

<a id="bucket"></a>
## 4. Cloudflare R2 · Tạo kho lưu trữ và tải MP3

### 4.1. Tìm R2 đúng cấp tài khoản

1. Từ tab C bấm logo Cloudflare hoặc bộ chọn tài khoản để trở lại **Account Home**. Chọn đúng tài khoản đang chứa tên miền. Khi thanh bên chỉ có DNS, SSL/TLS và Caching, bạn đang ở cấp tên miền.
2. Mở **Storage & databases → R2 Object Storage → Overview**. Một số giao diện hiển thị tên rút gọn **R2**. Có thể dùng ô tìm kiếm Dashboard với từ khóa `R2`.
3. Nếu thấy bước đăng ký, mở phần kích hoạt R2, kiểm tra thông tin thanh toán, hạn mức miễn phí và khoản vượt mức trước khi xác nhận. Nếu đã thấy **Create bucket** thì bỏ qua đăng ký. Xem [bắt đầu sử dụng R2](https://developers.cloudflare.com/r2/get-started/) và [bảng giá](https://developers.cloudflare.com/r2/pricing/).
4. Nếu đã có bucket riêng cho MP3 công khai, mở bucket đó rồi sang 4.3. Tránh gắn tên miền công khai vào bucket có bản sao website, dữ liệu khách hàng hoặc nội dung trả phí.

### 4.2. Điền biểu mẫu Create bucket

| Trường trên màn hình | Giá trị gợi ý | Ý nghĩa |
|---|---|---|
| Bucket name | `htt-audio-public` | Tên nội bộ dùng chữ thường, số, gạch ngang |
| Location | Automatic | Để Cloudflare chọn vị trí. Nếu có yêu cầu lưu trữ theo khu vực, kiểm tra điều kiện trước khi tạo |
| Default Storage Class | Standard | Phù hợp cho tệp phát thường xuyên |
| Public Development URL | Giữ tắt nếu có | Sẽ dùng tên miền riêng ở bước 5 |

Nhấn **Create bucket**. Sau khi tạo, chọn bucket trong danh sách, xác nhận có thể mở **Objects** và **Settings**. Không cần tạo API Token, Access Key, Worker, R2 binding hay cài plugin offload. Xem [hướng dẫn tạo bucket](https://developers.cloudflare.com/r2/buckets/create-buckets/).

### 4.3. Tải một bản thu thử

1. Trên Windows mở File Explorer. Bật hiển thị phần mở rộng tệp rồi kiểm tra tên `tap-01-v1.mp3`, tránh đuôi kép `.mp3.mp3`. Nghe thử trên máy và ghi lại thời lượng.
2. Trong bucket → **Objects → Create folder**. Nhập `abooks` và xác nhận. Bấm mở thư mục vừa tạo.
3. Bấm **Create folder** lần nữa, nhập `siddhartha` rồi mở thư mục. Kiểm tra thanh đường dẫn đang ở `htt-audio-public / abooks / siddhartha`.
4. Nhấn **Upload**, chọn hoặc kéo tệp từ Windows vào vùng tải. Xác nhận nếu có nút tải lần hai, đợi thông báo thành công.
5. Bấm tên tệp để xem thông tin. Kiểm tra kích thước lớn hơn 0 và **Object key** là `abooks/siddhartha/tap-01-v1.mp3`. Nếu ghi nhận Content-Type, giá trị mong muốn là `audio/mpeg`. Nếu sai, kiểm tra định dạng thật của tệp và metadata khi tải lại.
6. Ghi lại đúng key phân biệt chữ hoa và thường. Nếu bấm Copy URL mà thấy địa chỉ Dashboard hoặc S3 endpoint thì chỉ giữ lại đường dẫn đối tượng, sau đó ghép với tên miền công khai ở bước 5.

Tham khảo [Cloudflare Upload objects](https://developers.cloudflare.com/r2/objects/upload-objects/).

<a id="domain"></a>
## 5. Cloudflare R2 · Kết nối tên miền con với bucket

**Điều kiện trước khi công khai** — Tên miền gốc đã Active trong cùng tài khoản, bucket chỉ chứa tệp được phép phát công khai. Không cần vào cPanel → Domains để tạo website phụ. Không cần mua chứng chỉ riêng trên Namecheap cho endpoint R2 này.

1. Tab C → **Domains → example.com → DNS → Records**. Tìm `audio`. Nếu đã có A, AAAA hoặc CNAME đang phục vụ dịch vụ khác, chọn tên trống như `listen.example.com`. Dùng thống nhất tên đã chọn cho toàn bộ phần sau.
2. Quay lại cấp tài khoản → **Storage & databases → R2 Object Storage → Overview → htt-audio-public**.
3. Mở **Settings** của bucket, tìm **Custom Domains** rồi nhấn **Add**. Nếu chỉ thấy **Public Development URL**, cuộn đến đúng phần Custom Domains.
4. Trong ô Domain nhập `audio.example.com`. Không nhập giao thức hoặc đường dẫn. Nhấn **Continue**.
5. Xem lại tên miền, bucket và bản ghi DNS dự kiến. Nếu màn hình yêu cầu thay một bản ghi đang dùng, hủy thao tác và kiểm tra lại bước 1. Khi thông tin đúng, bấm **Connect Domain**.
6. Trở lại **Settings → Custom Domains** và kiểm tra trạng thái. Nếu còn **Initializing** hoặc **Pending**, đợi Cloudflare xử lý chứng chỉ và DNS rồi tải lại trang. Khi trạng thái hoạt động, kiểm tra HTTPS trước khi dán URL vào WordPress. Giữ r2.dev tắt để tránh thêm đường công khai khác.
7. Ghép tên miền với key của tệp, có đúng một dấu gạch chéo ở giữa.

```text
Tên miền       audio.example.com
Object key     abooks/siddhartha/tap-01-v1.mp3
URL hoàn chỉnh https://audio.example.com/abooks/siddhartha/tap-01-v1.mp3
```

8. Nhấn **Ctrl + Shift + N** trong Chrome, dán URL hoàn chỉnh. Bấm Phát, thử tua giữa tập. Truy cập riêng `https://audio.example.com/` có thể báo lỗi do thiếu tệp tại thư mục gốc. Hãy dùng URL có tên MP3 để kết luận.

**CORS và bảo mật** — Trình phát hiện dùng thẻ audio trực tiếp và không đặt crossorigin. Bắt đầu với cấu hình CORS mặc định. Nếu Console báo vi phạm Content Security Policy, kiểm tra chỉ thị media-src trên cả trang quản trị và trang đọc, chỉ bổ sung hostname HTTPS cần thiết. Không mở toàn bộ quyền truy cập ghi để xử lý lỗi phát nhạc. Xem [Custom Domain và cache R2](https://developers.cloudflare.com/r2/buckets/public-buckets/) và [CORS](https://developers.cloudflare.com/r2/buckets/cors/).

<a id="test"></a>
## 6. Windows · Kiểm tra HTTPS, tải từng phần và cache

1. Nhấn **Windows + R**, nhập `powershell`, nhấn Enter. Không cần quyền quản trị.
2. Thay URL mẫu ở dòng đầu bằng URL của chính tệp thử. Dùng `curl.exe` để tránh nhầm lệnh curl của PowerShell.
3. Sao chép từng dòng vào **cùng một cửa sổ**, nhấn Enter. Hai lệnh GET đầy đủ tải dữ liệu về máy và bỏ phần thân phản hồi. Chọn tệp thử nhỏ để tránh tốn dữ liệu.

```powershell
$url = 'https://audio.example.com/abooks/siddhartha/tap-01-v1.mp3'
curl.exe -sS -I "$url"
curl.exe -sS -D - -o NUL "$url"
curl.exe -sS -D - -o NUL "$url"
curl.exe -sS -D - -o NUL --range 0-1023 "$url"
```

| Kiểm tra | Dấu hiệu đạt |
|---|---|
| GET đầy đủ | HTTP 200, Content-Type audio/mpeg, kích thước hợp lý |
| Cache | So sánh CF-Cache-Status trên hai GET. MISS rồi HIT là bình thường. Có thể đã HIT từ trước. Age có thể xuất hiện khi trả từ cache |
| Tua | HTTP 206 và Content-Range dạng bytes 0-1023/TỔNG_SỐ_BYTE cho tệp lớn hơn 1 KB |
| Bảo mật kết nối | Không lỗi chứng chỉ, không chuyển hướng sang trang HTML hoặc màn hình xác minh |

Nếu luôn MISS, kiểm tra cùng URL và điểm mạng, TTL, kích thước đối tượng và cache rule. Với BYPASS hoặc DYNAMIC, xem Cache-Control, quy tắc bypass và Worker. Nếu Range trả 200, kiểm tra Content-Length, thử GET đầy đủ để làm nóng cache rồi kiểm tra lại. Đối chiếu [trạng thái cache](https://developers.cloudflare.com/cache/concepts/cache-responses/) và [HTTP Range](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/Range_requests).

### Ví dụ kết quả cần tìm

```text
HTTP/2 206
content-type: audio/mpeg
content-range: bytes 0-1023/14400000
content-length: 1024
cf-cache-status: HIT
```

Đây là ví dụ cho **lệnh cuối**, số byte tổng tùy tệp. HTTP/1.1 cũng có thể trả 206 hợp lệ. Lệnh HEAD đầu tiên giúp xem header, còn hai lần GET liên tiếp mới dùng để đối chiếu cache. Nếu GET trả 200 và Range trả 206, bạn có thể thử phát. Nếu GET thứ hai đã HIT thì bỏ qua việc tạo quy tắc tùy chỉnh ở bước 7.

<a id="cache"></a>
## 7. Cloudflare CDN · Tùy chỉnh cache khi cần

MP3 thuộc [danh sách đuôi được Cloudflare cache mặc định](https://developers.cloudflare.com/cache/concepts/default-cache-behavior/). Thử cấu hình mặc định trước. Nếu muốn đặt thời gian cache cụ thể cho bản thu có phiên bản, tạo quy tắc sau trong **zone của tên miền**, không phải trong bucket.

1. Quay về **Domains → example.com**. Chọn **Caching → Cache Rules → Create rule**. Nếu giao diện gom mục Rules, tìm Cache Rules bằng thanh tìm kiếm.
2. Đặt tên `HTT audio MP3`, chọn **Custom filter expression → Edit expression** và thay hostname thật.

```text
(http.host eq "audio.example.com" and ends_with(http.request.uri.path, ".mp3"))
```

3. Chọn **Eligible for cache**. Ban đầu giữ Edge TTL theo header và mặc định Cloudflare. Nếu cần thời gian cố định cho tệp công khai có phiên bản, chọn ghi đè Edge TTL, ví dụ 7 ngày. Hạn chế cache lỗi 404 lâu. Giữ Browser TTL theo header trong thời gian thử.
4. Chọn **Deploy**. Rà soát quy tắc khác có thể bypass cache tên miền audio. Không mở rộng quy tắc này sang website WordPress, trang đăng nhập hoặc admin-ajax.php.
5. Xem [tạo Cache Rule](https://developers.cloudflare.com/cache/how-to/cache-rules/create-dashboard/) và [các tùy chọn TTL](https://developers.cloudflare.com/cache/how-to/cache-rules/settings/).

### Nếu muốn dùng biểu mẫu thay cho Edit expression

| Dòng | Field | Operator | Value |
|---|---|---|---|
| 1 | Hostname | equals | `audio.example.com` |
| Nối hai điều kiện | AND | | |
| 2 | URI Path | ends with | `.mp3` |

Kiểm tra phần xem trước điều kiện phải yêu cầu **đồng thời** đúng hostname và đuôi MP3. Trong **Then → Cache eligibility** chọn **Eligible for cache**. Nếu muốn dùng mặc định thì bỏ qua các nút thêm Edge TTL và Browser TTL. Sau **Deploy**, kiểm tra quy tắc đang bật rồi chạy lại hai GET và Range ở bước 6.

**Không thấy Cache Rules?** Kiểm tra bạn đã chọn tên miền gốc trong Domains chứ không ở trang Settings của bucket. Tránh tạo quy tắc áp dụng cho **All incoming requests** vì website có WordPress và WooCommerce.

<a id="wp"></a>
## 8. Namecheap cPanel và WordPress · Cấu hình Audio Review

### 8.1. Kiểm tra đúng website trên hosting

Nếu bạn đã thấy **Audio Review** khi sửa bài trên hosting, sang 8.2. Nếu chỉ thấy trên localhost, kiểm tra bản deploy trước.

1. Namecheap → **Hosting List → Go to cPanel → Domains**. Xem Document Root của website. Cấu hình `.cpanel.yml` trong dự án hiện chép theme vào `public_html/wp-content/themes/hanhtrinhtrithuc/`. Nếu tên miền dùng thư mục khác, kiểm tra đích deploy trước khi cập nhật.
2. Vào **File Manager** → Document Root → `wp-content/themes/hanhtrinhtrithuc/inc/post/`. Tìm `audio.php`, `audio-player.php`, `audio-admin.js`, `audio.js`, `audio.navigation.js` và các tệp playlist, thống kê trong cùng thư mục. Kiểm tra theme đang dùng tại **Giao diện → Giao diện** trong WordPress.
3. Nếu thiếu tệp, kiểm tra commit đã chứa các tệp mới. Với quy trình Git cPanel của dự án, vào **Git Version Control → Manage → Pull or Deploy**, đối chiếu nhánh và commit, dùng **Update from Remote** rồi **Deploy HEAD Commit** khi đã sẵn sàng triển khai. Xem [cPanel Git Version Control](https://docs.cpanel.net/cpanel/files/git-version-control/).
4. Sau triển khai, xóa cache HTML của trang liên quan nếu có. Không cần chép MP3 vào File Manager và không nhập khóa Cloudflare vào wp-config.php.

### 8.2. Bật cấu hình chung ở tab D

1. Đăng nhập **trang quản trị của website thật** bằng tài khoản quản trị. Nếu WordPress đặt trong thư mục con, giữ nguyên phần đường dẫn đó trước `wp-admin`.
2. Chọn **Bài viết → Bố cục trang bài viết**. Đường dẫn tương đối là `wp-admin/edit.php?page=htt-article`.
3. Cuộn tới **Audio Review**, bật **Bật Audio Review**, **Hiển thị thời lượng**, **Ghi nhớ vị trí nghe** và **Hiện nhãn audio trong danh sách**.
4. Bật Mini Player cho cả máy tính và điện thoại. Trong **Trình phát toàn website**, bật **Trình phát toàn website**, **Giữ phiên nghe khi chuyển trang nội dung** và **Hiện Mini Player trên trang khác**. Giữ **Chỉ chuyển trang bằng AJAX khi có phiên nghe** nếu người chỉ đọc bài cần điều hướng thông thường.
5. Khi thử lần đầu, để **Tự chuyển sang tập có audio tiếp theo cùng sách** tắt để dễ quan sát. Kéo xuống cuối biểu mẫu → **Lưu thay đổi**. Tải lại trang cài đặt để xác nhận các lựa chọn đã được lưu.

### 8.3. Gắn MP3 cho một bài review

1. Vào **Bài viết → Tất cả bài viết**. Tìm bài thử theo tiêu đề và bấm **Chỉnh sửa**. Mỗi tập có thể dùng một MP3 riêng. Trường **URL nghe sách** của mục Sách dành cho liên kết khác.
2. Tìm hộp **Audio Review** bên dưới trình soạn thảo. Nếu bị ẩn, kiểm tra tùy chọn hiển thị bảng điều khiển của trình soạn thảo hoặc **Tùy chọn hiển thị** ở giao diện cổ điển.
3. Ghi lại nguồn cũ. Tích **Hiện trình phát khi có bản thu**. Tại **Nguồn audio**, chọn **URL bên ngoài**.
4. Dán đường dẫn đã thử ở bước 6 vào **URL trực tiếp đến tệp âm thanh**. Ví dụ `https://audio.example.com/abooks/siddhartha/tap-01-v1.mp3`.
5. Nhấn **Kiểm tra và nghe thử**. Đợi báo đã lấy thời lượng, bấm Play trong khung nghe thử. Với tệp dài, kiểm tra gần cuối bản thu. Nếu cần nhập tay, dùng dạng `24:36` hoặc `01:12:30`. Hãy xử lý lỗi phát trước khi cập nhật bài.
6. Điền **Người đọc** và **Tiêu đề tùy chỉnh** nếu muốn. Để trống tiêu đề sẽ dùng tên bài. Muốn có danh sách tập, gắn các bài vào cùng một sách và điền số tập trong phần liên kết sách.
7. Bấm **Cập nhật** hoặc **Lưu** tùy phiên bản trình soạn thảo. Mở lại bài trong admin để xác nhận URL còn đúng. Chọn **Xem bài viết** rồi sao chép đường dẫn công khai sang cửa sổ riêng tư.

<a id="browser"></a>
## 9. Chrome, điện thoại và báo cáo · Nghiệm thu

### 9.1. Kiểm tra MP3 đến từ máy chủ nào

1. Mở bài công khai trên Chrome → **F12 → Network**. Bật **Preserve log** để giữ lịch sử khi di chuyển. Nhấn nút xóa lịch sử Network, nhập `mp3` vào ô Filter rồi tải lại trang.
2. Trước khi bấm Phát, kiểm tra chưa có yêu cầu cho bản thu review. Bấm Phát và chọn dòng có tên MP3 → **Headers → General → Request URL**. Tên máy chủ mong đợi là `audio.example.com` đã thay bằng tên thật.
3. Tại **Response Headers**, xem Content-Type, Content-Range và CF-Cache-Status. Nếu trình duyệt trả từ bộ nhớ máy, hãy kiểm tra lại CDN bằng PowerShell ở bước 6.
4. Tua từ đầu đến giữa tập. Có thể có nhiều dòng 206 vì trình duyệt lấy từng phần. Không quy đổi số request thành số lượt nghe.

### 9.2. Kiểm tra tính năng của website

- [ ] Sau khi phát 15 giây, bấm liên kết nội bộ sang Abooks, trang sách và tác giả trong cùng tab. Âm thanh tiếp tục chạy, Mini Player hiển thị đúng tên bài.
- [ ] Mở bài khác có audio. Với thiết lập mặc định, bản cũ tiếp tục cho tới khi chọn phát bản mới.
- [ ] Bấm Quay lại, thử tốc độ 1,25×, hẹn giờ, thu gọn và mở rộng trình phát.
- [ ] Tạm dừng, tải lại và bấm tiếp tục nghe ở cùng trình duyệt. F5 sẽ ngắt phiên hiện tại. Không đóng cửa sổ riêng tư giữa các lần kiểm tra tiến độ.
- [ ] Thử trên điện thoại qua Wi-Fi rồi mạng di động. Kiểm tra tốc độ bắt đầu phát và khả năng tua.
- [ ] Nếu bật thống kê, xem **Bài viết → Thống kê Audio Review → Hôm nay** sau khi nghe hơn 10 giây. Cùng bài trên cùng trình duyệt có giới hạn đếm trùng trong 30 phút.
- [ ] Cloudflare → **R2 Object Storage → Overview → htt-audio-public → Metrics** để theo dõi dung lượng và yêu cầu. Xem [R2 Metrics](https://developers.cloudflare.com/r2/platform/metrics-analytics/). Kiểm tra chi phí ở mục Billing của tài khoản, nhất là sau khi chuyển nhiều tập.

### 9.3. Chuyển các tập còn lại

Chỉ chuyển theo nhóm nhỏ sau khi bài thử đạt. Lặp lại bước 4.3, 6, 8.3 và 9.1 cho từng tập. Có thể dùng bảng này trong tài liệu cá nhân.

| ID bài | Tên tập | Nguồn cũ | Object key | URL mới | GET 200 | Range 206 | Nghe trên mobile | Ngày đổi |
|---|---|---|---|---|---|---|---|---|
| … | … | … | … | … | ☐ | ☐ | ☐ | … |

<a id="help"></a>
## 10. Xử lý sự cố và khôi phục

| Triệu chứng | Kiểm tra theo thứ tự |
|---|---|
| Namecheap không cho sửa Host Records | Xem lại Nameservers. Nếu là Web Hosting DNS, xem cPanel Zone Editor. Nếu là Custom DNS của Cloudflare đã Active, sửa tại Cloudflare |
| Domain còn Pending | So hai NS tại Cloudflare và Namecheap, kiểm tra dấu tích lưu, NS công khai và DS cũ. Không tạo thêm zone để thử |
| Website hoặc email hỏng sau khi đổi NS | Tạm dừng chuyển audio. Kiểm tra A, AAAA, www, MX, máy chủ mail, proxy, TXT và DNSSEC. Nếu SERVFAIL, kiểm tra chuỗi DNSSEC trước khi đổi tiếp |
| Không có tùy chọn Custom Domain | Mở Settings của đúng bucket, xác nhận zone Active, cùng tài khoản và quyền quản lý R2 và DNS |
| Tên audio bị trùng bản ghi | Dùng tên trống như listen và thay hostname ở quy tắc cache lẫn URL bài viết |
| HTTPS báo lỗi chứng chỉ | Kiểm tra trạng thái Custom Domain, DNS và CAA. Không bỏ qua kiểm tra HTTPS, không hạ bảo mật website chính |
| Nghe được ở URL trực tiếp nhưng WordPress không phát | Kiểm tra URL đã lưu, nguồn được chọn, HTTPS, Console → CSP, trạng thái bài có mật khẩu, mục bật Audio Review và cache HTML |
| Giao diện local có tính năng nhưng hosting không có | Làm bước 8.1, đối chiếu Document Root, theme đang kích hoạt và commit mới nhất |
| Audio dừng khi chuyển giữa các trang nội dung | Kiểm tra cài đặt tại 8.2, tệp audio.navigation.js trong Network và cache HTML của cả trang nguồn lẫn đích. Trang thanh toán, tài khoản và liên kết ngoài dùng điều hướng thường |

### Thay phiên bản và xóa cache đúng một tệp

1. Tải bản mới với tên `tap-01-v2.mp3`. Kiểm tra URL, cập nhật bài rồi thử lại trên trang công khai. Mỗi URL khác có mốc nghe riêng.
2. Khi phải dùng lại đường dẫn cũ, tab C → chọn tên miền gốc → **Caching → Configuration → Purge Cache → Custom Purge → URL**. Dán URL đầy đủ của đúng tệp, kiểm tra lại rồi xác nhận **Purge**. Tránh Purge Everything. Xem [hướng dẫn xóa cache một URL](https://developers.cloudflare.com/cache/how-to/purge-cache/purge-by-single-file/).
3. Thử lại trong cửa sổ riêng tư mới. Cache trình duyệt có thể vẫn giữ tệp cũ sau khi xóa cache CDN.

- **403 hoặc HTML** — Kiểm tra trạng thái Custom Domain, Access, WAF và quy tắc chặn nhúng. Xem sự kiện bảo mật trước khi điều chỉnh, giới hạn thay đổi ở đường dẫn audio cần phát.
- **404** — Kiểm tra đường dẫn, tên thư mục lặp, chữ hoa, phiên bản và cache lỗi. Không thêm tên bucket vào URL của custom domain.
- **Nghe được nhưng tua lỗi** — Thử lệnh Range, kiểm tra tệp MP3 có thời lượng hợp lệ và thử một tệp khác để tách lỗi mã hóa khỏi lỗi CDN.
- **Quay lui** — Mở bài, chọn lại tệp Media hoặc URL cũ, lưu, xóa cache HTML có liên quan và thử nghe. Giữ DNS và bucket cho đến khi không còn bài nào sử dụng. Nếu cần thu hồi tệp công khai, gỡ đối tượng và purge URL đã cache, kiểm tra tất cả đường truy cập công khai.

**Nếu phải khôi phục DNS của toàn tên miền** — Chỉ cân nhắc khi việc chuyển NS gây gián đoạn website hoặc email và không thể khắc phục bằng cách sửa bản ghi. Trước khi quay lại, xác nhận vùng DNS cũ vẫn đầy đủ, trạng thái DS tương thích và dịch vụ cũ đang hoạt động. Tại Namecheap → Domain List → Manage → Nameservers, chọn đúng chế độ đã ghi ở 1.1, phục hồi cặp NS cũ nếu là Custom DNS, nhấn dấu tích xanh. Thay đổi có thể cần thời gian để cập nhật. Nếu không chắc về DS hoặc bản ghi mail, liên hệ Namecheap trước khi đổi lại. Nếu chỉ một tập MP3 bị lỗi, quay lại nguồn cũ của bài đó là đủ.
