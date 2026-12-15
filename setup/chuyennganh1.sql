-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th10 16, 2026 lúc 04:54 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `chuyennganh`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `addresses`
--

CREATE TABLE `addresses` (
  `address_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `recipient_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address_detail` varchar(255) NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `banners`
--

CREATE TABLE `banners` (
  `banner_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL COMMENT 'Tiêu đề hiển thị trên banner',
  `noi_dung` text DEFAULT NULL COMMENT 'Mô tả / nội dung phụ',
  `url` varchar(500) NOT NULL COMMENT 'Đường dẫn hình ảnh',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=hiện, 0=ẩn',
  `sort_order` smallint(5) NOT NULL DEFAULT 0 COMMENT 'Thứ tự hiển thị',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `banners`
--

INSERT INTO `banners` (`banner_id`, `title`, `noi_dung`, `url`, `status`, `sort_order`, `created_at`) VALUES
(1, 'Giảm đến 30% CPU Intel & AMD', 'Nâng cấp bộ xử lý ngay hôm nay — hiệu năng vượt trội, giá cực hấp dẫn.', 'https://images.unsplash.com/photo-1518770660439-4636190af475?w=1400&q=80', 1, 1, '2026-10-30 09:14:43'),
(2, 'Card đồ họa RTX Series', 'Trải nghiệm hình ảnh sắc nét, FPS cao cho gaming và đồ họa chuyên nghiệp.', 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=1400&q=80', 1, 2, '2026-10-30 09:14:43'),
(3, 'RAM DDR5 & SSD NVMe Gen 4', 'Tăng tốc máy tính tức thì — giải pháp nâng cấp tiết kiệm nhất hiện nay.', 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=1400&q=80', 1, 3, '2026-10-30 09:14:43');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `carts`
--

CREATE TABLE `carts` (
  `cart_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `carts`
--

INSERT INTO `carts` (`cart_id`, `user_id`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'ordered', '2026-10-30 06:38:02', '2026-11-02 03:48:46'),
(2, 1, 'active', '2026-11-02 03:57:03', '2026-11-02 03:57:03'),
(3, 2, 'active', '2026-11-03 07:04:42', '2026-11-03 07:04:42');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cart_items`
--

CREATE TABLE `cart_items` (
  `cart_item_id` int(10) UNSIGNED NOT NULL,
  `cart_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `cart_items`
--

INSERT INTO `cart_items` (`cart_item_id`, `cart_id`, `product_id`, `quantity`, `created_at`) VALUES
(3, 1, 1, 1, '2026-11-01 07:46:13'),
(8, 2, 1, 2, '2026-11-03 07:56:51'),
(9, 2, 2, 1, '2026-11-03 07:56:52');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `categories`
--

CREATE TABLE `categories` (
  `category_id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`, `status`, `created_at`) VALUES
(1, 'CPU', 'Bo vi xu ly may tinh', 'active', '2026-10-31 04:18:50'),
(2, 'RAM', 'Bo nho trong may tinh', 'active', '2026-10-31 04:18:50'),
(3, 'Card do hoa', 'Card man hinh GPU', 'active', '2026-10-31 04:18:50'),
(4, 'Mainboard', 'Bo mach chu may tinh', 'active', '2026-10-31 04:18:50'),
(5, 'O cung', 'Thiet bi luu tru SSD va HDD', 'active', '2026-10-31 04:18:50'),
(6, 'Nguon', 'Bo nguon may tinh', 'active', '2026-10-31 04:18:50'),
(7, 'Phu kien', 'Chuot, ban phim va phu kien may tinh', 'active', '2026-10-31 04:18:50');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `logs`
--

CREATE TABLE `logs` (
  `log_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `logs`
--

INSERT INTO `logs` (`log_id`, `user_id`, `action`, `description`, `ip_address`, `created_at`) VALUES
(1, NULL, 'register', 'Đăng ký tài khoản lan288005', '::1', '2026-10-30 06:33:41');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orders`
--

CREATE TABLE `orders` (
  `order_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `shipping_name` varchar(100) NOT NULL,
  `shipping_phone` varchar(20) NOT NULL,
  `shipping_address` varchar(255) NOT NULL,
  `note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `order_date`, `total_amount`, `status`, `shipping_name`, `shipping_phone`, `shipping_address`, `note`) VALUES
(13, 1, '2026-11-02 03:48:46', 3290000.00, 'completed', 'Thulan', '0358874187', 'ktx', '');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_details`
--

CREATE TABLE `order_details` (
  `order_detail_id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `price` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `order_details`
--

INSERT INTO `order_details` (`order_detail_id`, `order_id`, `product_id`, `quantity`, `price`) VALUES
(13, 13, 1, 1, 3290000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_status` varchar(30) NOT NULL DEFAULT 'pending',
  `transaction_code` varchar(100) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

CREATE TABLE `products` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `product_name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `sale_price` decimal(12,2) DEFAULT NULL COMMENT 'Giá ưu đãi / giảm giá, NULL = không giảm',
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `description`, `price`, `sale_price`, `quantity`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Intel Core i5-12400F', 'Bo vi xu ly Intel Core i5-12400F co 6 nhan 12 luong, phu hop cho gaming, hoc tap, lap trinh va lam viec da nhiem. CPU hau to F khong tich hop do hoa, can su dung card man hinh roi.', 3290000.00, 3090000.00, 14, 'active', '2026-10-31 04:18:50', '2026-11-02 06:02:12'),
(2, 2, 'Kingston Fury Beast 16GB DDR4 3200MHz', 'Bo nho RAM Kingston Fury Beast dung luong 16GB, chuan DDR4, toc do 3200MHz. Phu hop nang cap may tinh hoc tap, van phong, gaming va da nhiem. Can kiem tra bo mach chu va CPU co ho tro DDR4 hay khong.', 890000.00, 829000.00, 24, 'active', '2026-10-31 04:18:50', '2026-11-02 06:02:12'),
(3, 3, 'ASUS Dual GeForce RTX 4060 8GB', 'Card do hoa ASUS Dual GeForce RTX 4060 voi 8GB bo nho GDDR6, phu hop cho choi game Full HD, hoc tap va cac cong viec xu ly do hoa. Thiet ke hai quat giup tan nhiet trong qua trinh hoat dong.', 7890000.00, 7590000.00, 8, 'active', '2026-10-31 04:18:50', '2026-11-02 06:02:12'),
(4, 4, 'MSI PRO B760M-A WIFI DDR4', 'Bo mach chu MSI PRO B760M-A WIFI DDR4 su dung chipset Intel B760, socket LGA1700 va kich thuoc Micro-ATX. San pham tich hop Wi-Fi, phu hop xay dung may tinh hoc tap, lam viec va gaming. Kiem tra kha nang tuong thich CPU va RAM truoc khi mua.', 3290000.00, 3150000.00, 10, 'active', '2026-10-31 04:18:50', '2026-11-02 06:02:12'),
(5, 5, 'Samsung 990 EVO 1TB NVMe', 'O cung SSD Samsung 990 EVO dung luong 1TB, giao tiep NVMe M.2. Phu hop cai dat he dieu hanh, phan mem, luu tru tai lieu va tro choi. Vui long kiem tra khe M.2 va chuan giao tiep duoc bo mach chu ho tro.', 2190000.00, 2050000.00, 18, 'active', '2026-10-31 04:18:50', '2026-11-02 06:02:12'),
(6, 6, 'Corsair CV650 650W 80 Plus Bronze', 'Bo nguon Corsair CV650 cong suat 650W, chung nhan 80 Plus Bronze. Phu hop voi nhieu cau hinh may tinh pho thong va gaming tam trung. Can tinh toan cong suat tieu thu cua toan bo linh kien de chon nguon phu hop.', 1390000.00, 1290000.00, 12, 'active', '2026-10-31 04:18:50', '2026-11-02 07:05:26'),
(7, 7, 'Logitech G102 LIGHTSYNC', 'Chuot Logitech G102 LIGHTSYNC ket noi USB co day, thiet ke gon gang phuc vu hoc tap, lam viec va choi game. He thong den LIGHTSYNC RGB va cac nut bam co the tuy chinh bang phan mem ho tro.', 399000.00, 359000.00, 30, 'active', '2026-10-31 04:18:50', '2026-11-02 06:04:01'),
(17, 1, 'AMD Ryzen 5 5600', 'Bo vi xu ly AMD Ryzen 5 5600, 6 nhan 12 luong, socket AM4, phu hop cho gaming, hoc tap va lam viec.', 2390000.00, 2290000.00, 10, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50'),
(18, 1, 'Intel Core i7-12700F', 'Bo vi xu ly Intel Core i7-12700F, 12 nhan 20 luong, socket LGA1700, phu hop gaming va da nhiem.', 6290000.00, 5990000.00, 5, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50'),
(19, 2, 'Corsair Vengeance LPX 16GB DDR4 3200MHz', 'Bo nho RAM Corsair Vengeance LPX dung luong 16GB, chuan DDR4, toc do 3200MHz.', 950000.00, 899000.00, 12, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50'),
(20, 2, 'Kingston Fury Beast 32GB DDR5 5600MHz', 'Bo nho RAM Kingston Fury Beast dung luong 32GB, chuan DDR5, toc do 5600MHz.', 2590000.00, 2490000.00, 6, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50'),
(21, 3, 'Gigabyte GeForce RTX 3060 12GB', 'Card do hoa Gigabyte GeForce RTX 3060 voi 12GB GDDR6, phu hop gaming va xu ly do hoa.', 6990000.00, 6790000.00, 4, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50'),
(22, 3, 'MSI GeForce RTX 4060 Ventus 2X 8GB', 'Card do hoa MSI GeForce RTX 4060 Ventus 2X voi 8GB GDDR6, ho tro DLSS 3 va Ray Tracing.', 8390000.00, 8090000.00, 4, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50'),
(23, 4, 'ASUS PRIME B760M-A WIFI DDR4', 'Bo mach chu Intel B760, socket LGA1700, ho tro RAM DDR4 va ket noi Wi-Fi.', 3590000.00, 3390000.00, 5, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50'),
(24, 4, 'Gigabyte B550M DS3H', 'Bo mach chu AMD B550, socket AM4, kich thuoc Micro-ATX, ho tro RAM DDR4.', 2290000.00, 2190000.00, 7, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50'),
(25, 5, 'WD Blue SN580 1TB NVMe', 'O cung SSD WD Blue SN580 dung luong 1TB, giao tiep M.2 NVMe, phu hop cai dat he dieu hanh va luu tru.', 1890000.00, 1790000.00, 9, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50'),
(26, 5, 'Seagate Barracuda 2TB', 'O cung HDD Seagate Barracuda dung luong 2TB, giao tiep SATA, phu hop luu tru du lieu.', 1690000.00, 1590000.00, 8, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50'),
(27, 6, 'Cooler Master MWE 650 Bronze V2', 'Bo nguon Cooler Master cong suat 650W, chung nhan 80 Plus Bronze.', 1490000.00, 1390000.00, 6, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50'),
(28, 7, 'Logitech G213 Prodigy', 'Ban phim Logitech G213 Prodigy co den RGB, phu hop hoc tap, lam viec va gaming.', 1090000.00, 999000.00, 8, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50'),
(29, 7, 'HyperX Cloud Stinger 2', 'Tai nghe gaming HyperX Cloud Stinger 2, micro tich hop va ket noi day.', 1290000.00, 1190000.00, 6, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50'),
(30, 7, 'Kingston DataTraveler Exodia 128GB', 'USB Kingston DataTraveler Exodia dung luong 128GB, dung de luu tru va sao chep du lieu.', 250000.00, 229000.00, 20, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50'),
(31, 7, 'Logitech K120 USB', 'Ban phim Logitech K120 ket noi USB, thiet ke don gian phuc vu hoc tap va van phong.', 220000.00, 199000.00, 15, 'active', '2026-11-10 06:59:50', '2026-11-10 06:59:50');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_images`
--

CREATE TABLE `product_images` (
  `image_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `image_url` varchar(255) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `product_images`
--

INSERT INTO `product_images` (`image_id`, `product_id`, `image_url`, `is_primary`, `created_at`) VALUES
(1, 1, 'uploads/products/intel-i5-12400f.jpg', 1, '2026-10-31 04:18:50'),
(2, 2, 'uploads/products/kingston-fury-beast-16gb.jpg', 1, '2026-10-31 04:18:50'),
(3, 3, 'uploads/products/asus-rtx-4060-8gb.jpg', 1, '2026-10-31 04:18:50'),
(4, 4, 'uploads/products/msi-b760m-a-wifi.jpg', 1, '2026-10-31 04:18:50'),
(5, 5, 'uploads/products/samsung-990-evo-1tb.jpg', 1, '2026-10-31 04:18:50'),
(6, 6, 'uploads/products/corsair-cv650.jpg', 1, '2026-10-31 04:18:50'),
(7, 7, 'uploads/products/logitech-g102.jpg', 1, '2026-10-31 04:18:50'),
(9, 6, 'uploads/products/prod_6_1793603181.png', 0, '2026-11-02 07:06:21'),
(19, 17, 'uploads/products/amd-ryzen-5-5600.jpg', 1, '2026-11-10 06:59:50'),
(20, 18, 'uploads/products/intel-core-i7-12700f.jpg', 1, '2026-11-10 06:59:50'),
(21, 19, 'uploads/products/corsair-vengeance-lpx-16gb.jpg', 1, '2026-11-10 06:59:50'),
(22, 20, 'uploads/products/kingston-fury-beast-32gb-ddr5.jpg', 1, '2026-11-10 06:59:50'),
(23, 21, 'uploads/products/gigabyte-rtx-3060-12gb.jpg', 1, '2026-11-10 06:59:50'),
(24, 22, 'uploads/products/msi-rtx-4060-ventus-2x.jpg', 1, '2026-11-10 06:59:50'),
(25, 23, 'uploads/products/asus-prime-b760m-a-wifi-ddr4.jpg', 1, '2026-11-10 06:59:50'),
(26, 24, 'uploads/products/gigabyte-b550m-ds3h.jpg', 1, '2026-11-10 06:59:50'),
(27, 25, 'uploads/products/wd-blue-sn580-1tb.jpg', 1, '2026-11-10 06:59:50'),
(28, 26, 'uploads/products/seagate-barracuda-2tb.jpg', 1, '2026-11-10 06:59:50'),
(29, 27, 'uploads/products/cooler-master-mwe-650-bronze-v2.jpg', 1, '2026-11-10 06:59:50'),
(30, 28, 'uploads/products/logitech-g213-prodigy.jpg', 1, '2026-11-10 06:59:50'),
(31, 29, 'uploads/products/hyperx-cloud-stinger-2.jpg', 1, '2026-11-10 06:59:50'),
(32, 30, 'uploads/products/kingston-datatraveler-exodia-128gb.jpg', 1, '2026-11-10 06:59:50'),
(33, 31, 'uploads/products/logitech-k120-usb.jpg', 1, '2026-11-10 06:59:50');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_reviews`
--

CREATE TABLE `product_reviews` (
  `review_id` int(10) UNSIGNED NOT NULL,
  `order_detail_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comment` varchar(1000) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'visible',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `product_reviews`
--

INSERT INTO `product_reviews` (`review_id`, `order_detail_id`, `rating`, `comment`, `status`, `created_at`, `updated_at`) VALUES
(11, 13, 5, 'giao hàng rất nhanh', 'visible', '2026-11-09 12:08:38', '2026-11-09 12:08:38');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_specs`
--

CREATE TABLE `product_specs` (
  `spec_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `spec_name` varchar(150) NOT NULL,
  `spec_value` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `product_specs`
--

INSERT INTO `product_specs` (`spec_id`, `product_id`, `spec_name`, `spec_value`, `sort_order`) VALUES
(1, 1, 'Thương hiệu', 'Intel', 1),
(2, 1, 'Model', 'Core i5-12400F', 2),
(3, 1, 'Socket', 'LGA 1700', 3),
(4, 1, 'Thế hệ', 'Intel Core thế hệ thứ 12', 4),
(5, 1, 'Số nhân', '6 nhân', 5),
(6, 1, 'Số luồng', '12 luồng', 6),
(7, 1, 'Xung nhịp cơ bản', '2.5 GHz', 7),
(8, 1, 'Xung nhịp tối đa', '4.4 GHz', 8),
(9, 1, 'Bộ nhớ đệm', '18 MB Intel Smart Cache', 9),
(10, 1, 'Công suất cơ bản', '65W', 10),
(11, 1, 'Đồ họa tích hợp', 'Không có (bản F)', 11),
(12, 2, 'Thương hiệu', 'Kingston', 1),
(13, 2, 'Dòng sản phẩm', 'FURY Beast', 2),
(14, 2, 'Dung lượng', '16GB', 3),
(15, 2, 'Loại RAM', 'DDR4', 4),
(16, 2, 'Bus RAM', '3200MHz', 5),
(17, 2, 'Điện áp', '1.35V (XMP)', 6),
(18, 2, 'Chuẩn RAM', 'UDIMM', 7),
(19, 2, 'Tản nhiệt', 'Tản nhiệt nhôm', 8),
(20, 3, 'Thương hiệu', 'ASUS', 1),
(21, 3, 'Model', 'Dual GeForce RTX 4060 8GB', 2),
(22, 3, 'Chip đồ họa', 'NVIDIA GeForce RTX 4060', 3),
(23, 3, 'Dung lượng bộ nhớ', '8GB GDDR6', 4),
(24, 3, 'Giao tiếp bộ nhớ', '128-bit', 5),
(25, 3, 'Chuẩn giao tiếp', 'PCI Express 4.0', 6),
(26, 3, 'Cổng kết nối', 'DisplayPort và HDMI', 7),
(27, 3, 'Công nghệ', 'NVIDIA DLSS 3, Ray Tracing', 8),
(28, 4, 'Thương hiệu', 'MSI', 1),
(29, 4, 'Model', 'PRO B760M-A WIFI DDR4', 2),
(30, 4, 'Chipset', 'Intel B760', 3),
(31, 4, 'Socket CPU', 'LGA 1700', 4),
(32, 4, 'Chuẩn RAM', 'DDR4', 5),
(33, 4, 'Khe RAM', '4 khe DIMM', 6),
(34, 4, 'Kích thước', 'Micro-ATX', 7),
(35, 4, 'Kết nối mạng', 'Wi-Fi và LAN', 8),
(36, 4, 'Khe lưu trữ', 'M.2 và SATA', 9),
(37, 5, 'Thương hiệu', 'Samsung', 1),
(38, 5, 'Model', '990 EVO', 2),
(39, 5, 'Dung lượng', '1TB', 3),
(40, 5, 'Loại ổ cứng', 'SSD', 4),
(41, 5, 'Chuẩn giao tiếp', 'PCIe 4.0 x4 / PCIe 5.0 x2', 5),
(42, 5, 'Chuẩn kích thước', 'M.2 2280', 6),
(43, 5, 'Giao thức', 'NVMe', 7),
(44, 5, 'Tốc độ đọc tuần tự tối đa', '5000 MB/s', 8),
(45, 5, 'Tốc độ ghi tuần tự tối đa', '4200 MB/s', 9),
(46, 6, 'Thương hiệu', 'Corsair', 1),
(47, 6, 'Model', 'CV650', 2),
(48, 6, 'Công suất', '650W', 3),
(49, 6, 'Chứng nhận hiệu suất', '80 PLUS Bronze', 4),
(50, 6, 'Chuẩn nguồn', 'ATX', 5),
(51, 6, 'Kiểu dây cáp', 'Cáp liền', 6),
(52, 6, 'Quạt làm mát', '120mm', 7),
(53, 6, 'Màu sắc', 'Đen', 8),
(54, 7, 'Thương hiệu', 'Logitech', 1),
(55, 7, 'Model', 'G102 LIGHTSYNC', 2),
(56, 7, 'Loại sản phẩm', 'Chuột Gaming', 3),
(57, 7, 'Kết nối', 'USB có dây', 4),
(58, 7, 'Cảm biến', 'Cảm biến quang học', 5),
(59, 7, 'Độ phân giải', '200 - 8000 DPI', 6),
(60, 7, 'Số nút', '6 nút', 7),
(61, 7, 'Đèn LED', 'LIGHTSYNC RGB', 8);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `site_settings`
--

CREATE TABLE `site_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` varchar(255) NOT NULL DEFAULT '',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `site_settings`
--

INSERT INTO `site_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('flash_sale_enabled', '0', '2026-11-10 03:12:57'),
('flash_sale_end_at', '2026-11-10T12:59:00+07:00', '2026-11-09 11:56:27');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'customer',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`user_id`, `username`, `password`, `full_name`, `email`, `phone`, `role`, `status`, `created_at`) VALUES
(1, 'lan288005', '$2y$10$sQUjGwKemKQQEERlGAU0oeiMO2eXwmKOkpzXa67c70srAbwQp40F2', 'Thị Thu Lan Trần', 'lan288005@gmail.com', '0358874133', 'customer', 'active', '2026-10-30 06:33:41'),
(2, 'admin', '$2y$12$cIb8SyNr9J32lLUoAZNlyetH2FRfRCSm3z7h6Kqs5vgV4lHuVWrKG', 'Administrator', 'admin@computerstore.com', NULL, 'admin', 'active', '2026-11-02 04:27:04');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `addresses`
--
ALTER TABLE `addresses`
  ADD PRIMARY KEY (`address_id`),
  ADD KEY `fk_addresses_user` (`user_id`);

--
-- Chỉ mục cho bảng `banners`
--
ALTER TABLE `banners`
  ADD PRIMARY KEY (`banner_id`);

--
-- Chỉ mục cho bảng `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `idx_carts_user` (`user_id`);

--
-- Chỉ mục cho bảng `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`cart_item_id`),
  ADD UNIQUE KEY `uq_cart_items_cart_product` (`cart_id`,`product_id`),
  ADD KEY `idx_cart_items_product` (`product_id`);

--
-- Chỉ mục cho bảng `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Chỉ mục cho bảng `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_logs_user` (`user_id`),
  ADD KEY `idx_logs_created_at` (`created_at`);

--
-- Chỉ mục cho bảng `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `idx_orders_user` (`user_id`),
  ADD KEY `idx_orders_status` (`status`);

--
-- Chỉ mục cho bảng `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`order_detail_id`),
  ADD KEY `idx_order_details_order` (`order_id`),
  ADD KEY `idx_order_details_product` (`product_id`);

--
-- Chỉ mục cho bảng `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `uq_payments_transaction_code` (`transaction_code`),
  ADD KEY `idx_payments_order` (`order_id`),
  ADD KEY `idx_payments_status` (`payment_status`);

--
-- Chỉ mục cho bảng `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `idx_products_category` (`category_id`);

--
-- Chỉ mục cho bảng `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`image_id`),
  ADD KEY `idx_product_images_product` (`product_id`);

--
-- Chỉ mục cho bảng `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD UNIQUE KEY `uq_product_reviews_order_detail` (`order_detail_id`),
  ADD KEY `idx_product_reviews_status_created` (`status`,`created_at`);

--
-- Chỉ mục cho bảng `product_specs`
--
ALTER TABLE `product_specs`
  ADD PRIMARY KEY (`spec_id`),
  ADD KEY `idx_product_specs_product` (`product_id`);

--
-- Chỉ mục cho bảng `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `addresses`
--
ALTER TABLE `addresses`
  MODIFY `address_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `banners`
--
ALTER TABLE `banners`
  MODIFY `banner_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `carts`
--
ALTER TABLE `carts`
  MODIFY `cart_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `cart_item_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT cho bảng `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `logs`
--
ALTER TABLE `logs`
  MODIFY `log_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT cho bảng `order_details`
--
ALTER TABLE `order_details`
  MODIFY `order_detail_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT cho bảng `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT cho bảng `product_images`
--
ALTER TABLE `product_images`
  MODIFY `image_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT cho bảng `product_reviews`
--
ALTER TABLE `product_reviews`
  MODIFY `review_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT cho bảng `product_specs`
--
ALTER TABLE `product_specs`
  MODIFY `spec_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=62;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `addresses`
--
ALTER TABLE `addresses`
  ADD CONSTRAINT `fk_addresses_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `fk_carts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`cart_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cart_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `fk_order_details_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_order_details_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD CONSTRAINT `fk_product_reviews_order_detail` FOREIGN KEY (`order_detail_id`) REFERENCES `order_details` (`order_detail_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `product_specs`
--
ALTER TABLE `product_specs`
  ADD CONSTRAINT `fk_product_specs_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
