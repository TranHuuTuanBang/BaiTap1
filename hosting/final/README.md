# Bàn giao hosting RIFT Mint

Bản RIFT kiểm thử cuối dùng WordPress và WooCommerce. Gói triển khai giữ theme Mint, bốn bài tạp chí, chín trang chính sách, danh mục và ảnh, các trang WooCommerce và quy tắc cửa hàng. Kho dữ liệu triển khai bắt đầu với danh mục và cấu hình sạch. Tài khoản, đơn thử, yêu cầu liên hệ, lịch thử, hồ sơ đổi trả và dữ liệu đăng nhập được tách khỏi bản triển khai. Dữ liệu kiểm thử dành cho báo cáo vẫn nằm trong môi trường cục bộ.

## Nhận gói triển khai

Nhận tệp `RIFT-Mint-Hosting.zip` do chủ dự án chuyển riêng. Giải nén trên máy trước hoặc tại một thư mục nằm ngoài web root. Gói có `rift.sql`, `wp-content/`, danh sách phiên bản, script cài plugin và hướng dẫn này.

Mã tùy chỉnh để đối chiếu có tại `wordpress/wp-content/` trong kho. Khi dựng mới, dùng gói nói trên để có đủ cơ sở dữ liệu và thư viện ảnh.

## Chuẩn bị hosting

Cần môi trường WordPress có PHP, MariaDB/MySQL, HTTPS và WP-CLI. Dùng database mới để nhập. Nếu hosting chưa bật lệnh `wp`, người quản trị hosting có thể cài WP-CLI hoặc yêu cầu nhà cung cấp hỗ trợ. Bản thử dùng WordPress 7.1.2 với PHP và WooCommerce 11.1.0. Phiên bản theme cha và plugin được ghi trong `dependencies.txt`. Cài WordPress chính thức trên thư mục site đích, tạo `wp-config.php` bằng thông tin MySQL của hosting và đặt tiền tố bảng thành `rift_`. Giữ cấu hình kết nối, tài khoản và khóa ở hosting.

## Nhập và khởi tạo

1. Từ gói đã giải nén, chép **nội dung** của `wp-content/` vào `wp-content/` của site đích. Dùng đúng thư mục con `themes`, `plugins`, `mu-plugins`, `uploads`. Nếu thư mục site đã có dữ liệu, sao lưu và dựng ở site thử riêng.
2. Nhập `rift.sql` vào database **trống** qua bảng điều khiển hosting hoặc dùng `wp db import /duong-dan-rieng/rift.sql` từ thư mục WordPress. Giữ tệp SQL ngoài thư mục công khai.
3. Cài theme cha và plugin từ WordPress.org theo `dependencies.txt`, rồi kích hoạt theme RIFT. Có thể chạy `bash /duong-dan-goi/install-dependencies.sh` từ thư mục WordPress. Các phiên bản ghi trong tệp là mốc kiểm thử. Nếu nhà cung cấp yêu cầu bản khác, dùng bản tương thích và chạy lại kiểm tra bên dưới.
4. Thay hai địa chỉ Local thành URL HTTPS của nhóm. Lệnh WP-CLI giữ cấu trúc dữ liệu tuần tự hóa. Xem kết quả với `--dry-run` trước, sau đó lặp lại bỏ tham số này.

   ```bash
   wp search-replace 'http://127.0.0.1:4173' 'https://rift.example' --all-tables-with-prefix --skip-columns=guid --dry-run
   wp search-replace 'http://localhost:8086' 'https://rift.example' --all-tables-with-prefix --skip-columns=guid --dry-run
   wp option update home 'https://rift.example'
   wp option update siteurl 'https://rift.example'
   wp rewrite flush
   ```

5. Tạo quản trị viên mới, dùng email của nhóm và nhập mật khẩu qua lời nhắc. Thay các địa chỉ minh họa bằng địa chỉ liên hệ đã xác nhận.

   ```bash
   wp user create quan-tri-rift quantri@example.net --role=administrator --prompt=user_pass
   wp option update admin_email quantri@example.net
   wp option update woocommerce_stock_email_recipient quantri@example.net
   ```

6. Cấu hình địa chỉ nhận thông báo Liên hệ trong `wp-config.php` nếu địa chỉ đó khác email quản trị WordPress. Khi chưa cấu hình email hợp lệ, biểu mẫu vẫn lưu yêu cầu trong **WooCommerce → Liên hệ RIFT**. Chỉ thêm địa chỉ công khai đã được nhóm xác nhận.

   ```php
   define('RIFT_CONTACT_EMAIL', 'hotro@example.net');
   define('RIFT_PUBLIC_CONTACT_EMAIL', 'hotro@example.net');
   ```

## Kiểm tra bàn giao

- Mở trang chủ, Cửa hàng, các bài Tạp chí, chính sách, ảnh sản phẩm và chọn biến thể.
- Thử bộ lọc phụ kiện, mã RIFT10 và một đơn COD mô phỏng trên URL thật. Đối chiếu mã đơn, phí giao và giá trong WooCommerce.
- Kiểm tra các trang Tài khoản, Đặt lịch, Liên hệ và Đổi trả. Gửi một yêu cầu Liên hệ và đối chiếu bản ghi trong WooCommerce với hộp thư đã cấu hình. Sau khi tạo đơn thử hoàn tất, có thể kiểm tra điểm thành viên và báo cáo.
- Trên hosting, cấu hình email gửi đi rồi đối chiếu tại hộp thư thử. Giữ `WP_ENVIRONMENT_TYPE` của site đích ở `production` hoặc `staging`. SMTP Local chỉ chạy với môi trường `local`.
- COD và chuyển khoản đang dùng nội dung mô phỏng. Plugin RIFT VNPAY Sandbox có trong gói; chỉ kích hoạt khi có cấu hình merchant thử hợp lệ.
- Ghi URL và ảnh HTTPS, WP Admin và đơn thử vào Phụ lục E của báo cáo sau khi kiểm tra.
