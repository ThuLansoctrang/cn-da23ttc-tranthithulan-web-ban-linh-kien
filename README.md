# Đồ án Chuyên ngành: Website Quản lý và Bán Linh Kiện Máy Tính

## Thông tin sinh viên thực hiện
- **Họ và tên:** Trần Thị Thu Lan
- **Lớp:** DA23TTC
- **Email:** qn811050@gmail.com
- **Số điện thoại:** *(Cập nhật số điện thoại liên hệ)*

## Giới thiệu đề tài
Website Quản lý và Bán Linh Kiện Máy Tính được xây dựng bằng PHP & MySQL, hỗ trợ khách hàng xem, so sánh, tìm kiếm sản phẩm, đặt hàng, thanh toán QR, đánh giá sản phẩm, cũng như hỗ trợ quản trị viên và quản lý kho/đơn hàng/khuyến mãi (Flash Sale).

## Cấu trúc thư mục
- `src/`: Mã nguồn website PHP (giao diện người dùng, trang quản trị `admin/`, `manager/`, API, cấu hình, giao diện & tài nguyên).
- `setup/`: Tập tin cơ sở dữ liệu SQL (`chuyennganh.sql`, `chuyennganh1.sql`) phục vụ cài đặt và triển khai hệ thống.
- `progress-report/`: Lưu trữ các báo cáo tiến độ hàng tuần.
- `thesis/`: Lưu trữ tài liệu văn bản của đồ án:
  - `doc/`: Tài liệu dạng `.DOC`/`.DOCX`
  - `pdf/`: Tài liệu dạng `.PDF`
  - `html/`: Tài liệu dạng web
  - `abs/`: Báo cáo trình chiếu (`.PPT`, `.PPTX`, video demo...)
  - `refs/`: Tài liệu tham khảo

## Hướng dẫn cài đặt và chạy thử (Local - XAMPP)
1. Cài đặt **XAMPP** (PHP 8.x & MySQL/MariaDB).
2. Sao chép thư mục `src/` vào `htdocs/` (ví dụ: `C:\xampp\htdocs\chuyennghanh`).
3. Mở phpMyAdmin, tạo database mới và import file `setup/chuyennganh.sql` (và các file migration trong `src/database/migrations/` nếu cần).
4. Trong `src/config/`, sao chép các file mẫu thành file cấu hình cục bộ:
   - `database.local.php.example` → `database.local.php`
   - `mail.local.php.example` → `mail.local.php`
   - `payment.local.php.example` → `payment.local.php`
5. Cập nhật thông tin kết nối database / SMTP / thanh toán trong các file `.local.php` vừa tạo.
6. Khởi động Apache & MySQL trong XAMPP và truy cập `http://localhost/chuyennghanh`.
