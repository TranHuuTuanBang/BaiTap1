# Bàn giao hosting RIFT Mint — bản kiểm thử cuối

**Dựng website mới:** [Hướng dẫn triển khai](hosting/final/README.md). Mã tùy chỉnh được cập nhật trong `wordpress/wp-content/`. Nhận tệp `RIFT-Mint-Hosting.zip` từ chủ dự án để có cơ sở dữ liệu đã làm sạch và thư viện ảnh.

---

# RIFT Mint cho WordPress và WooCommerce

RIFT là website đồ án cửa hàng thiết bị gaming và góc làm việc. Bản Mint bổ sung giao diện đen than và xanh mint, bố cục ảnh bàn phím, trang Giới thiệu, bốn bài tạp chí, đánh giá WooCommerce và xếp hạng theo lượng bán ròng trong 30 ngày.

## Cài trên bản RIFT đã chạy trong Local

1. Sao lưu cơ sở dữ liệu và thư mục `wp-content`. Thử trên bản sao trước khi áp dụng vào bản chính.
2. Mở trang quản trị của site Local. Giữ theme cha Astra, WooCommerce và plugin RIFT Store Operations đang hoạt động.
3. Vào **Giao diện → Giao diện → Thêm giao diện → Tải giao diện lên**. Chọn `RIFT-Mint-child-theme.zip` và xác nhận thay bản RIFT cũ. Có thể chép thư mục `wordpress/wp-content/themes/rift` từ mã nguồn vào đúng vị trí trong WordPress thay cho thao tác tải ZIP.
4. Mở **Open Site Shell** trong Local. Ở thư mục WordPress có `wp-config.php`, chạy:

   ```bash
   wp eval-file wp-content/themes/rift/tools/apply-editorial.php
   ```

   Lệnh cập nhật nội dung các bài có slug đã định và bật đánh giá sao dành cho người đã mua. Lần chạy sau bỏ qua nội dung đã đúng phiên bản. Để khôi phục nội dung cũ, dùng bản sửa đổi WordPress hoặc bản sao lưu.
5. Xóa cache nếu có. Mở trang chủ, cửa hàng, chi tiết K380, tạp chí và biểu mẫu Liên hệ để kiểm tra.

## Dựng bản gốc trên hosting rồi áp dụng Mint

- Chuẩn bị hosting có PHP, MySQL hoặc MariaDB, HTTPS, quyền ghi thư mục WordPress và WP-CLI. Có thể tham khảo [yêu cầu của WordPress](https://wordpress.org/about/requirements/). Bản gốc sử dụng WordPress 7.1.2, WooCommerce 11.1.0 và MySQL 8.4.0.
- Nguồn WordPress/Astra/WooCommerce cùng ghi chú bản gốc nằm tại [commit a4fc6f8 của RIFT](https://github.com/nDoubleH174/rift-wordpress-woocommerce/tree/a4fc6f82511087c46f8f1cdf6196fbd9c4be2db4). Lấy thư mục `wordpress` từ bản nền hoặc chạy `bash tools/get-wordpress-base.sh rift-base`. Bản khôi phục đầy đủ cần thêm `rift.sql` và `RIFT-content-reviewed-current.zip` do chủ dự án cung cấp riêng.
- Tạo database riêng và nhập `rift.sql` vào database trống. Đặt `$table_prefix = 'rift_';` và bổ sung cấu hình kết nối trong `wp-config.php` trên hosting. Giải nén các thư mục bên trong ZIP vào `wp-content/`. Duy trì cấu trúc `themes/`, `plugins/`, `mu-plugins/` và `uploads/`.
- Chạy thay URL bằng WP-CLI từ thư mục WordPress. Hãy thay địa chỉ ví dụ bằng tên miền đã được cấp. Bỏ `--dry-run` sau khi đã đối chiếu kết quả.

  ```bash
  wp search-replace 'http://localhost:8086' 'https://rift.example' --all-tables-with-prefix --skip-columns=guid --dry-run
  wp search-replace 'http://localhost:8086' 'https://rift.example' --all-tables-with-prefix --skip-columns=guid
  wp rewrite flush
  ```

- Áp dụng theme Mint và lệnh cập nhật nội dung ở mục trên. Kiểm tra liên kết, ảnh, tài khoản, giỏ hàng, biến thể, checkout, đánh giá và quyền truy cập.
- Plugin vận hành gốc dùng Mailpit cục bộ. Trước khi cho người dùng gửi biểu mẫu qua Internet, đặt cấu hình SMTP phù hợp trên máy chủ và kiểm thử thư đến một hộp thư được chỉ định. Hiện mục COD/chuyển khoản thuộc luồng đồ án.

## Dữ liệu và ảnh

- Bảng bán chạy dùng đơn hoàn tất trong 30 ngày và trừ số lượng đã hoàn theo dòng hàng. Khi chưa có dữ liệu, trang chủ giữ khối gợi ý thiết bị. WooCommerce hiển thị sao theo đánh giá đã duyệt.
- Gói GitHub chứa mã giao diện, nội dung cập nhật và plugin vận hành. Hãy trao đổi riêng file SQL, cấu hình máy chủ và thông tin đăng nhập.
- Ảnh bố cục bàn tại trang Giới thiệu dùng ảnh của Sergiy Galyonkin, CC BY-SA 4.0, ghi nguồn tại ảnh. Ảnh bìa bài dọn bàn là minh họa AI. Ảnh ATH-M70x trên thẻ danh mục được tách nền bằng AI từ ảnh nguồn RIFT, còn chi tiết sản phẩm lấy ảnh từ thư viện WordPress. Xem danh mục tác giả và giấy phép tại trang Nguồn hình ảnh của bản gốc.
