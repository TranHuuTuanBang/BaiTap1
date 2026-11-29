# RIFT VNPAY Sandbox

Plugin dành cho checkout cổ điển của WooCommerce với đơn hàng VND. Địa chỉ chuyển thanh toán cố định ở VNPAY Sandbox. Plugin không hỗ trợ Checkout Block hoặc gửi lệnh hoàn tiền qua VNPAY.

## Cài lên bản thử của RIFT

1. Vào **Plugins → Thêm plugin → Tải plugin lên**, chọn ZIP rồi kích hoạt.
2. Đăng ký merchant tại https://sandbox.vnpayment.vn/devreg sau khi có URL thử. Dùng mã website và chuỗi bí mật do VNPAY Sandbox cấp cho tài khoản đó.
3. Cấu hình hai hằng số trong `wp-config.php` hoặc cung cấp chúng dưới dạng biến môi trường cho PHP. Giữ khóa ở phía máy chủ và tránh đưa vào Git. Nếu dùng biến môi trường, xác minh PHP của website đọc được biến trước khi bật phương thức.
4. Vào **WooCommerce → Cài đặt → Thanh toán → VNPAY Sandbox**. Sao chép địa chỉ IPN hiện trong cấu hình vào trang quản trị VNPAY Sandbox. Bật phương thức thanh toán. Checkout dùng VND và chỉ hiện lựa chọn khi hai giá trị đã được cấu hình.
5. Thử đặt đơn bằng tài khoản và thẻ kiểm thử của VNPAY. Đối chiếu mã giao dịch, số tiền, trạng thái WooCommerce và thông báo IPN. Kiểm tra cả giao dịch hủy và thông báo gửi lặp.

```php
define( 'RIFT_VNPAY_TMN_CODE', 'MA_WEBSITE_SANDBOX' );
define( 'RIFT_VNPAY_HASH_SECRET', 'KHOA_SANDBOX_DO_VNPAY_CAP' );
```

Địa chỉ IPN phải truy cập được từ bên ngoài khi thử với VNPAY. Nếu dùng bộ nhớ đệm hoặc tường lửa trên hosting, cấu hình địa chỉ này để nhà cung cấp gửi thông báo được. Màn hình khách quay lại chỉ hiển thị trạng thái hiện tại. Website chỉ xác nhận thanh toán sau IPN hợp lệ, khớp đơn và số tiền.

## Kiểm thử của bản bàn giao

Đã chạy thử cục bộ với khóa mô phỏng: khởi tạo URL Sandbox có chữ ký, trình duyệt quay lại không tự xác nhận thanh toán, từ chối chữ ký sai và tiền sai, xác nhận IPN thành công mô phỏng, xử lý IPN lặp và ghi trạng thái giao dịch thất bại. Việc thanh toán trên VNPAY Sandbox thật cần mã merchant của nhóm và URL HTTPS công khai của site thử.

Tài liệu giao thức: https://sandbox.vnpayment.vn/apis/docs/thanh-toan-pay/pay.html
