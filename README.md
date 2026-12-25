# Đồ án Chuyên ngành: Website Quản lý và Bán Linh Kiện Máy Tính (CS Computer Store)

## Thông tin sinh viên thực hiện
- **Họ và tên:** Trần Thị Thu Lan
- **MSSV:** 110123121
- **Lớp:** DA23TTC
- **Giảng viên hướng dẫn:** Trầm Hoàng Nam
- **Email:** qn811050@gmail.com
- **Số điện thoại:** *(Cập nhật số điện thoại liên hệ)*

## Giới thiệu đề tài
Website **CS Computer Store** quản lý và bán linh kiện máy tính được xây dựng bằng **PHP thuần (PDO)** và **MariaDB 10.4.32** (CSDL `chuyennganh` gồm 22 bảng tiếng Việt không dấu), kết hợp **HTML5, CSS3, Bootstrap (4.6.2 cho thanh trượt trang chủ, 5.3.3 cho các trang quản trị mới) và JavaScript (Fetch API, Chart.js, QRCode.js)**.

Hệ thống phân quyền theo 3 vai trò:
- **Khách hàng (`customer`):** Đăng ký, đăng nhập cục bộ hoặc Google OAuth 2.0, quên/đặt lại mật khẩu qua email (PHPMailer/SMTP), quản lý sổ địa chỉ, tìm kiếm có gợi ý, lọc và so sánh sản phẩm, giỏ hàng, đặt hàng (COD hoặc tạo mã QR kiểm tra luồng xác nhận trong chế độ demo), theo dõi/hủy đơn hàng, thông báo, đánh giá sản phẩm và hỗ trợ trực tuyến.
- **Người quản lý (`manager`):** Theo dõi Dashboard cửa hàng, quản lý danh mục, sản phẩm, hình ảnh, tồn kho, đơn hàng, chương trình khuyến mãi/Flash Sale, banner, đánh giá, hỗ trợ khách hàng, thống kê doanh thu, xem/khóa tài khoản khách hàng, nhật ký hoạt động (7 nhóm đối tượng) và sao lưu dữ liệu (thủ công & tự động).
- **Quản trị viên (`admin`):** Dashboard quản trị riêng, toàn quyền quản lý tài khoản mọi vai trò, phân quyền (`customer`/`manager`/`admin`) cùng toàn bộ các chức năng vận hành kinh doanh.

## Cấu trúc thư mục
- `src/`: Mã nguồn website PHP (giao diện khách hàng, `app/` Views/Controllers/Models, khu vực `admin/`, `manager/`, `auth/`, `api/`, `config/`, `includes/`, `assets/`, `uploads/`).
- `setup/`: Tập tin cơ sở dữ liệu SQL (`chuyennganh.sql`) phục vụ cài đặt và triển khai hệ thống.
- `progress-report/`: Lưu trữ các báo cáo tiến độ hàng tuần.
- `thesis/`: Lưu trữ tài liệu văn bản của đồ án:
  - `doc/`: Tài liệu dạng `.DOCX` (`BAO_CAO_TOT_NGHIEP_CS_COMPUTER_STORE_FINAL_REVISED.docx`)
  - `pdf/`: Tài liệu dạng `.PDF` (`BAO_CAO_TOT_NGHIEP_CS_COMPUTER_STORE_FINAL_REVISED.pdf`)
  - `html/`: Tài liệu dạng web
  - `abs/`: Báo cáo trình chiếu (`.PPT`, `.PPTX`, video demo...)
  - `refs/`: Tài liệu tham khảo

## Hướng dẫn cài đặt và chạy thử (Local - XAMPP)
1. Cài đặt **XAMPP** (Apache, PHP 8.x & MariaDB 10.4.32).
2. Sao chép nội dung thư mục `src/` vào `htdocs/` (ví dụ: `C:\xampp\htdocs\chuyennghanh`).
3. Mở **phpMyAdmin**, tạo database tên `chuyennganh` (`utf8mb4_unicode_ci`) và import tệp `setup/chuyennganh.sql`.
4. Trong `src/config/`, sao chép các tệp mẫu thành tệp cấu hình cục bộ:
   - `database.local.php.example` → `database.local.php`
   - `google.local.php.example` → `google.local.php`
   - `mail.local.php.example` → `mail.local.php`
   - `payment.local.php.example` → `payment.local.php`
5. Cập nhật thông tin kết nối CSDL / Google OAuth / SMTP / thanh toán (mặc định QR chạy chế độ `demo`) trong các tệp `.local.php` vừa tạo.
6. Khởi động **Apache** & **MySQL/MariaDB** trong XAMPP và truy cập `http://localhost/chuyennghanh`.
