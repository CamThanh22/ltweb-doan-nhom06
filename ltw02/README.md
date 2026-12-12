# LTW02 · Chợ đồ cũ sinh viên

Ứng dụng Laravel 12, PHP 8.2+ và MySQL/MariaDB. Dùng cùng kho nhóm 06, ứng dụng nằm trong thư mục `ltw02/`.

## Chạy cục bộ

Tạo CSDL rỗng `ltw02` và chọn tài khoản MySQL được cấp quyền trên CSDL đó. Trong thư mục ứng dụng, sao chép `.env.example` thành `.env` và điền thông tin DB. Sau đó chạy:

```sh
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Mở http://127.0.0.1:8000. Chạy thêm `php artisan schedule:work` khi cần kiểm thử hết hạn không truy cập web. Khi triển khai, trỏ document root tới `public`, cấu hình HTTPS, `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`, cookie HTTPS và cron `php artisan schedule:run` mỗi phút. Đổi mật khẩu tài khoản mẫu trước khi mở truy cập ngoài nhóm.

## Tài khoản mẫu

| Email | Vai trò |
|---|---|
| linh@example.test | Thành viên |
| nam@example.test | Thành viên |
| an@example.test | Thành viên |
| admin@example.test | Quản trị viên |

Mật khẩu mẫu lấy từ `MARKET_DEMO_PASSWORD` trong `.env`. Khách truy cập trang chủ trực tiếp.

## Chức năng

| URL | Chức năng |
|---|---|
| `/`, `/tin/{id}` | Chợ, bộ lọc và chi tiết |
| `/dang-tin`, `/tin-cua-toi` | Đăng tin, ảnh và quản lý tin cá nhân |
| `/yeu-thich` | Tin đã lưu theo tài khoản, có trạng thái tin và nút bỏ lưu |
| `/giao-dich` | Yêu cầu, tin nhắn, lịch hẹn, hoàn tất và đánh giá |
| `/quan-tri` | Duyệt, báo cáo, danh mục và thống kê |
| `/ho-so/{id}` | Hồ sơ người đăng và đánh giá |
| `/api/tin` | API với danh sách, chi tiết và yêu cầu mua. Xem `api.http`. |

## Kiểm tra phần giữ món

Dùng ba tài khoản thành viên. Hai người gửi yêu cầu đến cùng một tin, người bán mở hai yêu cầu ở hai tab và thử chấp nhận gần như cùng lúc. Một yêu cầu thành công, yêu cầu kia bị từ chối. Hẹn gặp ở yêu cầu đã chấp nhận, sau đó xác nhận giao dịch và đánh giá từ tài khoản người mua.

## Triển khai bản nộp

1. Chọn máy chủ PHP có Composer hoặc quyền tải bản đã cài dependencies, MySQL/MariaDB và HTTPS. Đặt document root tại thư mục `ltw02/public`. Giữ `.env` ngoài document root.
2. Đặt `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<ten-mien>`, `SESSION_SECURE_COOKIE=true`, các biến `DB_*` và khóa ứng dụng riêng cho máy chủ. Tạo khóa một lần khi cài mới. Nếu máy chủ chấm dứt TLS tại reverse proxy, cấu hình proxy tin cậy theo hạ tầng để Laravel sinh URL HTTPS.
3. Chạy `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force` và `php artisan storage:link`. Bảo đảm tiến trình web ghi được vào `storage` và `bootstrap/cache`, giữ ảnh người dùng trên lưu trữ bền vững. Đặt cron chạy `php artisan schedule:run` mỗi phút.
4. Với cơ sở dữ liệu demo mới, đặt `MARKET_DEMO_PASSWORD` riêng rồi chạy `php artisan db:seed --force` một lần. Đổi mật khẩu tài khoản quản trị trước khi chia sẻ tài khoản thành viên. Sau đó chạy `php artisan optimize`.
5. Mở URL HTTPS và kiểm tra trang chủ, ảnh tải lên, đăng nhập, duyệt tin, gửi yêu cầu, giữ món và hẹn gặp. Điền URL thật vào README và báo cáo sau khi nghiệm thu.

## Giỏ hàng và kiểm thử

Thành viên có thể mở `/gio-hang` từ thanh điều hướng. Giỏ được lưu theo phiên đăng nhập. Thêm món vào giỏ không thay đổi trạng thái tin. Nút gửi yêu cầu dùng chung luồng giao dịch ở trang chi tiết.

Chạy `php artisan test` để kiểm tra mặc định với SQLite. Khi chạy bằng MySQL/MariaDB, dùng cơ sở dữ liệu **riêng dành cho kiểm thử** vì các bài test dùng `RefreshDatabase`. Ghi rõ phiên bản CSDL và kết quả khi đưa minh chứng vào báo cáo.
