-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 25, 2026 lúc 02:03 PM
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
-- Cấu trúc bảng cho bảng `banner`
--

CREATE TABLE `banner` (
  `ma_banner` int(10) UNSIGNED NOT NULL,
  `tieu_de` varchar(255) NOT NULL COMMENT 'Tiêu đề hiển thị trên banner',
  `noi_dung` text DEFAULT NULL COMMENT 'Mô tả / nội dung phụ',
  `duong_dan_anh` varchar(500) NOT NULL COMMENT 'Đường dẫn hình ảnh',
  `lien_ket` varchar(500) DEFAULT NULL,
  `trang_thai` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=hiện, 0=ẩn',
  `thu_tu_hien_thi` smallint(5) NOT NULL DEFAULT 0 COMMENT 'Thứ tự hiển thị',
  `ngay_bat_dau` datetime DEFAULT NULL,
  `ngay_ket_thuc` datetime DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `banner`
--

INSERT INTO `banner` (`ma_banner`, `tieu_de`, `noi_dung`, `duong_dan_anh`, `lien_ket`, `trang_thai`, `thu_tu_hien_thi`, `ngay_bat_dau`, `ngay_ket_thuc`, `ngay_tao`) VALUES
(1, 'Giảm đến 50%', NULL, 'uploads/banners/banner_20261224_081800_62cece42fb97.png', NULL, 1, 1, NULL, NULL, '2026-10-30 09:14:43'),
(2, 'Card đồ họa RTX Series', 'Trải nghiệm hình ảnh sắc nét, FPS cao cho gaming và đồ họa chuyên nghiệp.', 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=1400&q=80', NULL, 1, 2, NULL, NULL, '2026-10-30 09:14:43'),
(3, 'RAM DDR5 & SSD NVMe Gen 4', 'Tăng tốc máy tính tức thì — giải pháp nâng cấp tiết kiệm nhất hiện nay.', 'https://images.unsplash.com/photo-1562976540-1502c2145186?w=1400&q=80', NULL, 1, 3, NULL, NULL, '2026-10-30 09:14:43');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cai_dat_he_thong`
--

CREATE TABLE `cai_dat_he_thong` (
  `khoa_cai_dat` varchar(100) NOT NULL,
  `gia_tri_cai_dat` varchar(255) NOT NULL DEFAULT '',
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `cai_dat_he_thong`
--

INSERT INTO `cai_dat_he_thong` (`khoa_cai_dat`, `gia_tri_cai_dat`, `ngay_cap_nhat`) VALUES
('flash_sale_enabled', '1', '2026-12-24 05:31:55'),
('flash_sale_end', '2027-03-12T23:59', '2026-12-24 04:13:29'),
('flash_sale_end_at', '2026-12-09T12:59:00+07:00', '2026-12-07 02:39:01'),
('flash_sale_start', '2027-01-25T00:00', '2026-12-24 04:12:04'),
('promo_coupons_json', '[{\"id\":\"cp_6b18203c84e80\",\"code\":\"GIAM10\",\"type\":\"amount\",\"value\":10,\"min_order\":0,\"expires_at\":\"2026-12-09\",\"active\":true},{\"id\":\"cp_6b182051da087\",\"code\":\"GIAM10K\",\"type\":\"amount\",\"value\":10000,\"min_order\":0,\"expires_at\":\"2026-12-10\",\"active\":true}]', '2026-12-08 15:36:17');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chi_tiet_don_hang`
--

CREATE TABLE `chi_tiet_don_hang` (
  `ma_chi_tiet_don_hang` int(10) UNSIGNED NOT NULL,
  `ma_don_hang` int(10) UNSIGNED NOT NULL,
  `ma_san_pham` int(10) UNSIGNED NOT NULL,
  `so_luong` int(10) UNSIGNED NOT NULL,
  `don_gia` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `chi_tiet_don_hang`
--

INSERT INTO `chi_tiet_don_hang` (`ma_chi_tiet_don_hang`, `ma_don_hang`, `ma_san_pham`, `so_luong`, `don_gia`) VALUES
(13, 13, 1, 1, 3290000.00),
(14, 14, 1, 2, 3290000.00),
(15, 14, 2, 1, 890000.00),
(16, 15, 1, 1, 3290000.00),
(17, 16, 21, 1, 6990000.00),
(18, 17, 19, 12, 950000.00),
(19, 19, 1, 1, 3290000.00),
(20, 19, 30, 1, 250000.00),
(21, 20, 1, 1, 3290000.00),
(22, 21, 1, 1, 3290000.00),
(23, 22, 31, 1, 220000.00),
(24, 23, 30, 1, 250000.00),
(25, 25, 7, 1, 399000.00),
(26, 26, 7, 1, 399000.00),
(27, 26, 31, 1, 220000.00),
(28, 27, 6, 1, 1390000.00),
(29, 27, 33, 1, 6379000.00),
(30, 27, 41, 1, 3490000.00),
(31, 28, 4, 1, 3290000.00),
(32, 28, 40, 1, 24990000.00),
(33, 29, 25, 1, 1890000.00),
(34, 29, 40, 1, 24990000.00),
(35, 29, 37, 1, 5290000.00),
(36, 30, 3, 1, 7890000.00),
(37, 30, 6, 1, 1390000.00),
(38, 31, 41, 1, 3490000.00),
(39, 31, 35, 1, 6490000.00),
(40, 31, 2, 1, 890000.00),
(41, 32, 50, 1, 1590000.00),
(42, 33, 56, 1, 2290000.00),
(43, 34, 65, 1, 2490000.00),
(44, 35, 69, 1, 989001.00),
(45, 36, 72, 5, 5290000.00),
(46, 36, 79, 2, 490000.00),
(47, 37, 78, 1, 290000.00),
(48, 38, 69, 1, 1390000.00),
(49, 38, 77, 1, 250000.00),
(50, 39, 70, 1, 2590000.00),
(51, 39, 73, 2, 450000.00),
(52, 40, 77, 1, 250000.00),
(53, 41, 77, 1, 250000.00),
(54, 42, 79, 1, 490000.00),
(55, 43, 77, 1, 250000.00),
(56, 44, 77, 1, 250000.00),
(57, 45, 72, 1, 5290000.00),
(58, 46, 78, 1, 290000.00),
(59, 47, 1, 1, 3290000.00),
(60, 47, 2, 2, 890000.00),
(61, 48, 3, 1, 7890000.00),
(62, 48, 4, 1, 3290000.00),
(63, 48, 5, 2, 2190000.00),
(64, 49, 6, 1, 1390000.00),
(65, 49, 7, 1, 399000.00),
(66, 49, 17, 1, 2390000.00),
(67, 49, 18, 1, 6290000.00),
(68, 50, 19, 1, 950000.00),
(69, 50, 20, 1, 2590000.00),
(70, 50, 21, 2, 6990000.00),
(71, 50, 23, 1, 3590000.00),
(72, 50, 24, 1, 2290000.00),
(73, 50, 25, 1, 1890000.00),
(74, 51, 26, 3, 1690000.00),
(75, 52, 27, 1, 1490000.00),
(76, 52, 28, 2, 1090000.00),
(77, 53, 29, 4, 1290000.00),
(78, 53, 30, 2, 250000.00),
(79, 53, 31, 1, 220000.00),
(80, 54, 32, 1, 3990000.00),
(81, 54, 33, 1, 7490000.00),
(82, 54, 34, 1, 5890000.00),
(83, 55, 35, 1, 6490000.00),
(84, 55, 36, 1, 10490000.00),
(85, 56, 37, 1, 5290000.00),
(86, 56, 38, 1, 16490000.00),
(87, 56, 39, 1, 7590000.00),
(88, 56, 40, 1, 24990000.00),
(89, 56, 41, 1, 3490000.00),
(90, 57, 42, 1, 1290000.00),
(91, 57, 43, 2, 4890000.00),
(92, 58, 44, 1, 6990000.00),
(93, 58, 45, 1, 2490000.00),
(94, 59, 1, 1, 3290000.00),
(95, 59, 3, 1, 7890000.00),
(96, 59, 5, 1, 2190000.00),
(97, 59, 7, 1, 399000.00),
(98, 59, 18, 1, 6290000.00),
(99, 59, 20, 1, 2590000.00),
(100, 59, 23, 1, 3590000.00),
(101, 60, 2, 2, 890000.00),
(102, 60, 6, 1, 1390000.00),
(103, 61, 4, 1, 3290000.00),
(104, 62, 72, 7, 5290000.00),
(105, 62, 79, 24, 490000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chi_tiet_gio_hang`
--

CREATE TABLE `chi_tiet_gio_hang` (
  `ma_chi_tiet_gio_hang` int(10) UNSIGNED NOT NULL,
  `ma_gio_hang` int(10) UNSIGNED NOT NULL,
  `ma_san_pham` int(10) UNSIGNED NOT NULL,
  `so_luong` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `chi_tiet_gio_hang`
--

INSERT INTO `chi_tiet_gio_hang` (`ma_chi_tiet_gio_hang`, `ma_gio_hang`, `ma_san_pham`, `so_luong`, `ngay_tao`) VALUES
(3, 1, 1, 1, '2026-11-01 07:46:13'),
(8, 2, 1, 2, '2026-11-03 07:56:51'),
(9, 2, 2, 1, '2026-11-03 07:56:52'),
(10, 4, 25, 1, '2026-12-03 13:26:56'),
(11, 5, 1, 1, '2026-12-06 11:39:21'),
(13, 6, 21, 1, '2026-12-07 02:25:49'),
(14, 7, 19, 12, '2026-12-07 02:31:51'),
(15, 8, 30, 1, '2026-12-07 08:21:21'),
(16, 8, 1, 1, '2026-12-07 08:35:27'),
(17, 9, 1, 1, '2026-12-07 09:12:52'),
(18, 10, 1, 1, '2026-12-07 09:15:45'),
(19, 11, 31, 1, '2026-12-07 09:17:18'),
(20, 12, 30, 1, '2026-12-07 09:17:58'),
(21, 13, 1, 1, '2026-12-07 09:21:43'),
(22, 14, 7, 1, '2026-12-07 09:32:54'),
(23, 15, 7, 1, '2026-12-07 09:34:06'),
(24, 15, 31, 1, '2026-12-08 11:51:03'),
(25, 16, 50, 1, '2026-12-08 15:35:34'),
(28, 18, 56, 1, '2026-12-10 14:59:44'),
(32, 17, 65, 1, '2026-12-24 00:55:15'),
(33, 20, 69, 1, '2026-12-24 06:27:55'),
(34, 23, 79, 2, '2026-12-24 07:54:03'),
(35, 23, 72, 5, '2026-12-24 07:59:30'),
(36, 24, 78, 1, '2026-12-24 08:02:59'),
(37, 25, 77, 1, '2026-12-24 08:04:11'),
(38, 25, 69, 1, '2026-12-24 08:04:20'),
(39, 26, 70, 1, '2026-12-24 08:05:58'),
(40, 26, 73, 2, '2026-12-24 08:06:25'),
(41, 27, 77, 1, '2026-12-24 08:11:23'),
(42, 28, 77, 1, '2026-12-24 08:14:19'),
(43, 29, 79, 1, '2026-12-24 08:16:50'),
(44, 30, 77, 1, '2026-12-24 08:23:50'),
(45, 31, 77, 1, '2026-12-24 08:26:41'),
(46, 32, 72, 1, '2026-12-24 08:28:23'),
(47, 33, 78, 1, '2026-12-24 08:32:09'),
(48, 34, 72, 7, '2026-12-24 08:33:45'),
(49, 34, 79, 24, '2026-12-24 08:50:45');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chi_tiet_khuyen_mai`
--

CREATE TABLE `chi_tiet_khuyen_mai` (
  `ma_chi_tiet` int(10) UNSIGNED NOT NULL,
  `ma_chuong_trinh` int(10) UNSIGNED NOT NULL,
  `ma_san_pham` int(10) UNSIGNED NOT NULL,
  `gia_khuyen_mai` decimal(12,2) NOT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chi_tiet_khuyen_mai`
--

INSERT INTO `chi_tiet_khuyen_mai` (`ma_chi_tiet`, `ma_chuong_trinh`, `ma_san_pham`, `gia_khuyen_mai`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(1, 1, 33, 6379000.00, '2026-12-24 04:16:49', '2026-12-24 04:16:49'),
(2, 2, 50, 1431000.00, '2026-12-24 04:16:49', '2026-12-24 04:16:49'),
(3, 1, 69, 989001.00, '2026-12-24 05:26:09', '2026-12-24 05:26:09'),
(4, 1, 36, 789000.00, '2026-12-24 06:34:20', '2026-12-24 06:34:20');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chuong_trinh_khuyen_mai`
--

CREATE TABLE `chuong_trinh_khuyen_mai` (
  `ma_chuong_trinh` int(10) UNSIGNED NOT NULL,
  `ten_chuong_trinh` varchar(150) NOT NULL,
  `loai_chuong_trinh` enum('flash_sale','normal') NOT NULL DEFAULT 'normal',
  `mo_ta` text DEFAULT NULL,
  `ngay_bat_dau` datetime NOT NULL,
  `ngay_ket_thuc` datetime NOT NULL,
  `trang_thai` enum('active','paused','ended') NOT NULL DEFAULT 'active',
  `ma_nguoi_tao` int(10) UNSIGNED DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chuong_trinh_khuyen_mai`
--

INSERT INTO `chuong_trinh_khuyen_mai` (`ma_chuong_trinh`, `ten_chuong_trinh`, `loai_chuong_trinh`, `mo_ta`, `ngay_bat_dau`, `ngay_ket_thuc`, `trang_thai`, `ma_nguoi_tao`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(1, 'Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz', 'normal', NULL, '2026-12-24 11:04:00', '2027-01-23 11:04:00', 'paused', NULL, '2026-12-24 04:16:49', '2026-12-24 06:51:50'),
(2, 'Khuyến mãi Akko 3087S RGB World Tour Tokyo (Akko CS Switch)', 'normal', NULL, '2026-12-24 11:04:55', '2027-01-23 11:04:55', 'ended', NULL, '2026-12-24 04:16:49', '2026-12-24 05:24:29'),
(3, 'Khuyến Mãi ngày 1 tháng 1', 'flash_sale', NULL, '2026-12-31 06:55:00', '2027-01-01 06:55:00', 'active', 2, '2026-12-24 06:55:21', '2026-12-24 06:55:28');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cuoc_tro_chuyen_ho_tro`
--

CREATE TABLE `cuoc_tro_chuyen_ho_tro` (
  `ma_cuoc_tro_chuyen` int(10) UNSIGNED NOT NULL,
  `ma_nguoi_dung` int(10) UNSIGNED DEFAULT NULL,
  `ma_khach_vang_lai` varchar(64) DEFAULT NULL,
  `ten_khach_hang` varchar(120) NOT NULL,
  `lien_he_khach_hang` varchar(150) NOT NULL,
  `chu_de` varchar(80) NOT NULL DEFAULT 'Tư vấn sản phẩm',
  `ma_don_hang` int(10) UNSIGNED DEFAULT NULL,
  `trang_thai` enum('new','in_progress','waiting_customer','resolved') NOT NULL DEFAULT 'new',
  `ma_nhan_vien_phu_trach` int(10) UNSIGNED DEFAULT NULL,
  `ten_nhan_vien_phu_trach` varchar(120) DEFAULT NULL,
  `chua_doc_nhan_vien` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `chua_doc_khach_hang` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `tin_nhan_cuoi_luc` datetime NOT NULL DEFAULT current_timestamp(),
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `cuoc_tro_chuyen_ho_tro`
--

INSERT INTO `cuoc_tro_chuyen_ho_tro` (`ma_cuoc_tro_chuyen`, `ma_nguoi_dung`, `ma_khach_vang_lai`, `ten_khach_hang`, `lien_he_khach_hang`, `chu_de`, `ma_don_hang`, `trang_thai`, `ma_nhan_vien_phu_trach`, `ten_nhan_vien_phu_trach`, `chua_doc_nhan_vien`, `chua_doc_khach_hang`, `tin_nhan_cuoi_luc`, `ngay_tao`) VALUES
(2, 1, NULL, 'Thị Thu Lan Trần', '0358874133 lan288005@gmail.com', 'Hỏi về đơn hàng', 32, 'in_progress', 2, 'Administrator (ADMIN)', 0, 1, '2026-12-25 18:55:36', '2026-12-09 22:14:32'),
(3, 40, NULL, 'Trần Thị Thu Lan', '', 'Khuyến mãi', NULL, 'new', NULL, NULL, 0, 0, '2026-12-24 13:04:40', '2026-12-24 13:04:40');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `danh_gia_san_pham`
--

CREATE TABLE `danh_gia_san_pham` (
  `ma_danh_gia` int(10) UNSIGNED NOT NULL,
  `ma_chi_tiet_don_hang` int(10) UNSIGNED NOT NULL,
  `so_sao` tinyint(3) UNSIGNED NOT NULL,
  `binh_luan` varchar(1000) NOT NULL DEFAULT '',
  `trang_thai` varchar(20) NOT NULL DEFAULT 'visible',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `danh_gia_san_pham`
--

INSERT INTO `danh_gia_san_pham` (`ma_danh_gia`, `ma_chi_tiet_don_hang`, `so_sao`, `binh_luan`, `trang_thai`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(11, 13, 5, 'giao hàng rất nhanh', 'visible', '2026-11-09 12:08:38', '2026-11-09 12:08:38'),
(12, 17, 4, 'rất tốt', 'visible', '2026-12-07 02:33:40', '2026-12-08 14:50:59'),
(13, 28, 5, 'Sản phẩm chính hãng, đóng gói rất cẩn thận, giao hàng nhanh!', 'visible', '2026-12-08 15:25:35', '2026-12-08 15:25:35'),
(14, 29, 4, 'Hiệu năng rất tốt trong tầm giá, chạy êm và mát.', 'visible', '2026-12-08 15:25:35', '2026-12-08 15:25:35'),
(15, 30, 5, 'Shop tư vấn nhiệt tình, linh kiện nguyên seal, rất hài lòng.', 'visible', '2026-12-08 15:25:35', '2026-12-08 15:25:35'),
(16, 31, 5, 'Hiệu năng rất tốt trong tầm giá, chạy êm và mát.', 'visible', '2026-12-08 15:25:35', '2026-12-08 15:25:35'),
(17, 32, 4, 'Shop tư vấn nhiệt tình, linh kiện nguyên seal, rất hài lòng.', 'visible', '2026-12-08 15:25:35', '2026-12-08 15:25:35'),
(18, 33, 5, 'Shop tư vấn nhiệt tình, linh kiện nguyên seal, rất hài lòng.', 'visible', '2026-12-08 15:25:35', '2026-12-08 15:25:35'),
(19, 34, 4, 'Lắp vào máy chạy mượt mà, đáng tiền nâng cấp.', 'visible', '2026-12-08 15:25:35', '2026-12-08 15:25:35'),
(20, 35, 5, 'Giao đúng hẹn, bảo hành đầy đủ, sẽ ủng hộ thêm.', 'visible', '2026-12-08 15:25:35', '2026-12-08 15:25:35'),
(21, 36, 5, 'Lắp vào máy chạy mượt mà, đáng tiền nâng cấp.', 'visible', '2026-12-08 15:25:35', '2026-12-08 15:25:35'),
(22, 37, 4, 'Giao đúng hẹn, bảo hành đầy đủ, sẽ ủng hộ thêm.', 'visible', '2026-12-08 15:25:35', '2026-12-08 15:25:35'),
(23, 38, 5, 'Giao đúng hẹn, bảo hành đầy đủ, sẽ ủng hộ thêm.', 'visible', '2026-12-08 15:25:35', '2026-12-08 15:25:35'),
(24, 39, 4, 'Sản phẩm chính hãng, đóng gói rất cẩn thận, giao hàng nhanh!', 'visible', '2026-12-08 15:25:35', '2026-12-08 15:25:35'),
(25, 40, 5, 'Hiệu năng rất tốt trong tầm giá, chạy êm và mát.', 'visible', '2026-12-08 15:25:35', '2026-12-08 15:25:35'),
(26, 14, 5, 'Sản phẩm chính hãng, đóng gói cẩn thận, hiệu năng rất tốt trong tầm giá.', 'visible', '2026-11-17 07:04:08', '2026-12-24 08:41:52'),
(27, 15, 5, 'Lắp vào chạy mượt ngay lần đầu, nhiệt độ ổn định, rất hài lòng với shop.', 'visible', '2026-11-18 07:04:08', '2026-12-24 08:41:52'),
(28, 16, 5, 'Giao hàng nhanh, tư vấn nhiệt tình, linh kiện mới nguyên seal đúng mô tả.', 'visible', '2026-12-09 11:39:45', '2026-12-24 08:41:52'),
(29, 18, 5, 'Hiệu năng vượt mong đợi, chơi game và làm việc đồ họa đều rất ổn định.', 'visible', '2026-12-11 05:51:38', '2026-12-24 08:41:52'),
(30, 19, 5, 'Thiết kế đẹp, hoàn thiện chắc chắn, xứng đáng 5 sao sẽ ủng hộ shop tiếp.', 'visible', '2026-12-12 09:00:55', '2026-12-24 08:41:52'),
(31, 20, 5, 'Hoạt động êm ái, tiết kiệm điện, bảo hành đầy đủ nên rất yên tâm sử dụng.', 'visible', '2026-12-13 09:00:55', '2026-12-24 08:41:52'),
(32, 21, 5, 'Chất lượng tuyệt vời, đúng thông số kỹ thuật như đã đăng trên website.', 'visible', '2026-12-14 09:13:14', '2026-12-24 08:41:52'),
(33, 22, 5, 'Sản phẩm chính hãng, đóng gói cẩn thận, hiệu năng rất tốt trong tầm giá.', 'visible', '2026-12-08 09:15:47', '2026-12-24 08:41:52'),
(34, 23, 5, 'Lắp vào chạy mượt ngay lần đầu, nhiệt độ ổn định, rất hài lòng với shop.', 'visible', '2026-12-09 09:17:23', '2026-12-24 08:41:52'),
(35, 24, 5, 'Giao hàng nhanh, tư vấn nhiệt tình, linh kiện mới nguyên seal đúng mô tả.', 'visible', '2026-12-10 09:18:02', '2026-12-24 08:41:52'),
(36, 25, 5, 'Hiệu năng vượt mong đợi, chơi game và làm việc đồ họa đều rất ổn định.', 'visible', '2026-12-11 09:33:40', '2026-12-24 08:41:52'),
(37, 26, 5, 'Thiết kế đẹp, hoàn thiện chắc chắn, xứng đáng 5 sao sẽ ủng hộ shop tiếp.', 'visible', '2026-12-13 11:59:56', '2026-12-24 08:41:52'),
(38, 27, 5, 'Hoạt động êm ái, tiết kiệm điện, bảo hành đầy đủ nên rất yên tâm sử dụng.', 'visible', '2026-12-14 11:59:56', '2026-12-24 08:41:52'),
(39, 41, 4, 'Chạy mượt, đáp ứng tốt nhu cầu học tập và làm việc hằng ngày.', 'visible', '2026-12-15 15:39:48', '2026-12-24 08:41:52'),
(40, 42, 4, 'Ổn áp trong tầm giá, quạt chạy hơi rõ khi tải nặng nhưng chấp nhận được.', 'visible', '2026-12-11 15:00:07', '2026-12-24 08:41:52'),
(41, 43, 4, 'Sản phẩm dùng ổn định, đóng gói kỹ. Giao hàng hơi chậm hơn dự kiến một chút.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(42, 48, 4, 'Hiệu năng tốt so với mức giá, ngoại hình đẹp, sẽ giới thiệu cho bạn bè.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(43, 49, 4, 'Linh kiện chính hãng, dễ lắp đặt, nhìn chung rất đáng tiền.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(44, 50, 3, 'Sản phẩm hoạt động bình thường, đúng như mô tả cơ bản.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(45, 51, 3, 'Chất lượng ổn so với giá tiền, đóng gói tạm ổn.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(46, 52, 5, 'Chất lượng tuyệt vời, đúng thông số kỹ thuật như đã đăng trên website.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(47, 53, 5, 'Sản phẩm chính hãng, đóng gói cẩn thận, hiệu năng rất tốt trong tầm giá.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(48, 54, 5, 'Lắp vào chạy mượt ngay lần đầu, nhiệt độ ổn định, rất hài lòng với shop.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(49, 55, 5, 'Giao hàng nhanh, tư vấn nhiệt tình, linh kiện mới nguyên seal đúng mô tả.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(50, 56, 5, 'Hiệu năng vượt mong đợi, chơi game và làm việc đồ họa đều rất ổn định.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(51, 57, 5, 'Thiết kế đẹp, hoàn thiện chắc chắn, xứng đáng 5 sao sẽ ủng hộ shop tiếp.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(52, 58, 5, 'Hoạt động êm ái, tiết kiệm điện, bảo hành đầy đủ nên rất yên tâm sử dụng.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(53, 59, 5, 'Chất lượng tuyệt vời, đúng thông số kỹ thuật như đã đăng trên website.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(54, 60, 5, 'Sản phẩm chính hãng, đóng gói cẩn thận, hiệu năng rất tốt trong tầm giá.', 'visible', '2026-12-24 02:15:00', '2026-12-24 08:41:52'),
(55, 61, 5, 'Lắp vào chạy mượt ngay lần đầu, nhiệt độ ổn định, rất hài lòng với shop.', 'visible', '2026-12-23 03:15:00', '2026-12-24 08:41:52'),
(56, 62, 5, 'Giao hàng nhanh, tư vấn nhiệt tình, linh kiện mới nguyên seal đúng mô tả.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(57, 63, 5, 'Hiệu năng vượt mong đợi, chơi game và làm việc đồ họa đều rất ổn định.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(58, 64, 5, 'Thiết kế đẹp, hoàn thiện chắc chắn, xứng đáng 5 sao sẽ ủng hộ shop tiếp.', 'visible', '2026-12-22 04:15:00', '2026-12-24 08:41:52'),
(59, 65, 4, 'Chạy mượt, đáp ứng tốt nhu cầu học tập và làm việc hằng ngày.', 'visible', '2026-12-23 04:15:00', '2026-12-24 08:41:52'),
(60, 66, 4, 'Ổn áp trong tầm giá, quạt chạy hơi rõ khi tải nặng nhưng chấp nhận được.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(61, 67, 4, 'Sản phẩm dùng ổn định, đóng gói kỹ. Giao hàng hơi chậm hơn dự kiến một chút.', 'visible', '2026-12-18 04:15:00', '2026-12-24 08:41:52'),
(62, 68, 4, 'Hiệu năng tốt so với mức giá, ngoại hình đẹp, sẽ giới thiệu cho bạn bè.', 'visible', '2026-12-12 05:15:00', '2026-12-24 08:41:52'),
(63, 69, 4, 'Linh kiện chính hãng, dễ lắp đặt, nhìn chung rất đáng tiền.', 'visible', '2026-12-13 05:15:00', '2026-12-24 08:41:52'),
(64, 70, 3, 'Dùng tạm được cho nhu cầu văn phòng cơ bản, giao hàng bình thường.', 'visible', '2026-12-14 05:15:00', '2026-12-24 08:41:52'),
(65, 71, 3, 'Sản phẩm hoạt động bình thường, đúng như mô tả cơ bản.', 'visible', '2026-12-15 05:15:00', '2026-12-24 08:41:52'),
(66, 72, 5, 'Hoạt động êm ái, tiết kiệm điện, bảo hành đầy đủ nên rất yên tâm sử dụng.', 'visible', '2026-12-16 05:15:00', '2026-12-24 08:41:52'),
(67, 73, 5, 'Chất lượng tuyệt vời, đúng thông số kỹ thuật như đã đăng trên website.', 'visible', '2026-12-17 05:15:00', '2026-12-24 08:41:52'),
(68, 74, 5, 'Sản phẩm chính hãng, đóng gói cẩn thận, hiệu năng rất tốt trong tầm giá.', 'visible', '2026-12-23 06:15:00', '2026-12-24 08:41:52'),
(69, 75, 5, 'Lắp vào chạy mượt ngay lần đầu, nhiệt độ ổn định, rất hài lòng với shop.', 'visible', '2026-12-21 07:15:00', '2026-12-24 08:41:52'),
(70, 76, 5, 'Giao hàng nhanh, tư vấn nhiệt tình, linh kiện mới nguyên seal đúng mô tả.', 'visible', '2026-12-22 07:15:00', '2026-12-24 08:41:52'),
(71, 77, 5, 'Hiệu năng vượt mong đợi, chơi game và làm việc đồ họa đều rất ổn định.', 'visible', '2026-12-18 08:15:00', '2026-12-24 08:41:52'),
(72, 78, 5, 'Thiết kế đẹp, hoàn thiện chắc chắn, xứng đáng 5 sao sẽ ủng hộ shop tiếp.', 'visible', '2026-12-19 08:15:00', '2026-12-24 08:41:52'),
(73, 79, 5, 'Hoạt động êm ái, tiết kiệm điện, bảo hành đầy đủ nên rất yên tâm sử dụng.', 'visible', '2026-12-20 08:15:00', '2026-12-24 08:41:52'),
(74, 80, 5, 'Chất lượng tuyệt vời, đúng thông số kỹ thuật như đã đăng trên website.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(75, 81, 5, 'Sản phẩm chính hãng, đóng gói cẩn thận, hiệu năng rất tốt trong tầm giá.', 'visible', '2026-12-21 09:15:00', '2026-12-24 08:41:52'),
(76, 82, 5, 'Lắp vào chạy mượt ngay lần đầu, nhiệt độ ổn định, rất hài lòng với shop.', 'visible', '2026-12-22 09:15:00', '2026-12-24 08:41:52'),
(77, 85, 5, 'Giao hàng nhanh, tư vấn nhiệt tình, linh kiện mới nguyên seal đúng mô tả.', 'visible', '2026-12-21 03:15:00', '2026-12-24 08:41:52'),
(78, 86, 5, 'Hiệu năng vượt mong đợi, chơi game và làm việc đồ họa đều rất ổn định.', 'visible', '2026-12-22 03:15:00', '2026-12-24 08:41:52'),
(79, 87, 4, 'Chạy mượt, đáp ứng tốt nhu cầu học tập và làm việc hằng ngày.', 'visible', '2026-12-23 03:15:00', '2026-12-24 08:41:52'),
(80, 88, 4, 'Ổn áp trong tầm giá, quạt chạy hơi rõ khi tải nặng nhưng chấp nhận được.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(81, 89, 4, 'Sản phẩm dùng ổn định, đóng gói kỹ. Giao hàng hơi chậm hơn dự kiến một chút.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(82, 90, 4, 'Hiệu năng tốt so với mức giá, ngoại hình đẹp, sẽ giới thiệu cho bạn bè.', 'visible', '2026-12-04 04:15:00', '2026-12-24 08:41:52'),
(83, 91, 4, 'Linh kiện chính hãng, dễ lắp đặt, nhìn chung rất đáng tiền.', 'visible', '2026-12-05 04:15:00', '2026-12-24 08:41:52'),
(84, 92, 3, 'Chất lượng ổn so với giá tiền, đóng gói tạm ổn.', 'visible', '2026-12-19 05:15:00', '2026-12-24 08:41:52'),
(85, 93, 3, 'Dùng tạm được cho nhu cầu văn phòng cơ bản, giao hàng bình thường.', 'visible', '2026-12-20 05:15:00', '2026-12-24 08:41:52'),
(86, 94, 5, 'Thiết kế đẹp, hoàn thiện chắc chắn, xứng đáng 5 sao sẽ ủng hộ shop tiếp.', 'visible', '2026-12-04 06:15:00', '2026-12-24 08:41:52'),
(87, 95, 5, 'Hoạt động êm ái, tiết kiệm điện, bảo hành đầy đủ nên rất yên tâm sử dụng.', 'visible', '2026-12-05 06:15:00', '2026-12-24 08:41:52'),
(88, 96, 5, 'Chất lượng tuyệt vời, đúng thông số kỹ thuật như đã đăng trên website.', 'visible', '2026-12-06 06:15:00', '2026-12-24 08:41:52'),
(89, 97, 5, 'Sản phẩm chính hãng, đóng gói cẩn thận, hiệu năng rất tốt trong tầm giá.', 'visible', '2026-11-30 06:15:00', '2026-12-24 08:41:52'),
(90, 98, 5, 'Lắp vào chạy mượt ngay lần đầu, nhiệt độ ổn định, rất hài lòng với shop.', 'visible', '2026-12-01 06:15:00', '2026-12-24 08:41:52'),
(91, 99, 5, 'Giao hàng nhanh, tư vấn nhiệt tình, linh kiện mới nguyên seal đúng mô tả.', 'visible', '2026-12-02 06:15:00', '2026-12-24 08:41:52'),
(92, 100, 5, 'Hiệu năng vượt mong đợi, chơi game và làm việc đồ họa đều rất ổn định.', 'visible', '2026-12-03 06:15:00', '2026-12-24 08:41:52'),
(93, 101, 5, 'Thiết kế đẹp, hoàn thiện chắc chắn, xứng đáng 5 sao sẽ ủng hộ shop tiếp.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52'),
(94, 102, 5, 'Hoạt động êm ái, tiết kiệm điện, bảo hành đầy đủ nên rất yên tâm sử dụng.', 'visible', '2026-12-24 02:41:52', '2026-12-24 08:41:52');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `danh_muc`
--

CREATE TABLE `danh_muc` (
  `ma_danh_muc` int(10) UNSIGNED NOT NULL,
  `ten_danh_muc` varchar(100) NOT NULL,
  `mo_ta` text DEFAULT NULL,
  `trang_thai` varchar(20) NOT NULL DEFAULT 'active',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `danh_muc`
--

INSERT INTO `danh_muc` (`ma_danh_muc`, `ten_danh_muc`, `mo_ta`, `trang_thai`, `ngay_tao`) VALUES
(1, 'CPU', 'Bo vi xu ly may tinh', 'active', '2026-10-31 04:18:50'),
(2, 'RAM', 'Bo nho trong may tinh', 'active', '2026-10-31 04:18:50'),
(3, 'Card đồ họa', 'Card man hinh GPU', 'active', '2026-10-31 04:18:50'),
(4, 'Mainboard', 'Bo mach chu may tinh', 'active', '2026-10-31 04:18:50'),
(5, 'Ổ cứng', 'Thiet bi luu tru SSD va HDD', 'active', '2026-10-31 04:18:50'),
(6, 'Nguồn', 'Bo nguon may tinh', 'active', '2026-10-31 04:18:50'),
(7, 'Phụ kiện', 'Chuot, ban phim va phu kien may tinh', 'active', '2026-10-31 04:18:50'),
(8, 'Màn hình', 'Màn hình máy tính gaming, đồ họa và văn phòng', 'active', '2026-12-08 12:19:33'),
(9, 'Bàn phím', 'Bàn phím cơ, bàn phím gaming có dây và không dây', 'active', '2026-12-08 12:19:33'),
(10, 'Chuột', 'Chuột gaming, chuột văn phòng không dây', 'active', '2026-12-08 12:19:33'),
(11, 'Tản nhiệt', 'Tản nhiệt khí, tản nhiệt nước AIO cho CPU', 'active', '2026-12-08 12:19:33'),
(12, 'Vỏ máy tính', 'Case máy tính Mid-Tower, Full-Tower thoáng khí', 'active', '2026-12-08 12:19:33');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `dia_chi`
--

CREATE TABLE `dia_chi` (
  `ma_dia_chi` int(10) UNSIGNED NOT NULL,
  `ma_nguoi_dung` int(10) UNSIGNED NOT NULL,
  `ten_nguoi_nhan` varchar(100) NOT NULL,
  `so_dien_thoai` varchar(20) NOT NULL,
  `tinh_thanh` varchar(100) NOT NULL DEFAULT '',
  `quan_huyen` varchar(100) NOT NULL DEFAULT '',
  `phuong_xa` varchar(100) NOT NULL DEFAULT '',
  `dia_chi_chi_tiet` varchar(255) NOT NULL,
  `loai_dia_chi` enum('home','office','other') NOT NULL DEFAULT 'home',
  `mac_dinh` tinyint(1) NOT NULL DEFAULT 0,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `dia_chi`
--

INSERT INTO `dia_chi` (`ma_dia_chi`, `ma_nguoi_dung`, `ten_nguoi_nhan`, `so_dien_thoai`, `tinh_thanh`, `quan_huyen`, `phuong_xa`, `dia_chi_chi_tiet`, `loai_dia_chi`, `mac_dinh`, `ngay_tao`) VALUES
(1, 1, 'Thị Thu Lan Trần', '0358874187', 'Tỉnh Phú Thọ', '', 'Xã Lương Sơn', 'ký túc xá đại hoc trà vinh', 'home', 1, '2026-12-07 09:00:55'),
(2, 9, 'Thulan', '0358874187', 'Tỉnh Tuyên Quang', '', 'Xã Tát Ngà', '56 đường b', 'home', 1, '2026-12-10 15:00:07');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `don_hang`
--

CREATE TABLE `don_hang` (
  `ma_don_hang` int(10) UNSIGNED NOT NULL,
  `ma_nguoi_dung` int(10) UNSIGNED NOT NULL,
  `ngay_dat_hang` timestamp NOT NULL DEFAULT current_timestamp(),
  `tong_tien` decimal(12,2) NOT NULL DEFAULT 0.00,
  `trang_thai` varchar(30) NOT NULL DEFAULT 'pending',
  `ten_nguoi_nhan` varchar(100) NOT NULL,
  `so_dien_thoai_nhan` varchar(20) NOT NULL,
  `dia_chi_giao_hang` varchar(255) NOT NULL,
  `ghi_chu` text DEFAULT NULL,
  `ly_do_huy` varchar(500) DEFAULT NULL,
  `ngay_huy` datetime DEFAULT NULL,
  `ngay_giao_du_kien_tu` date DEFAULT NULL,
  `ngay_giao_du_kien_den` date DEFAULT NULL,
  `ma_van_don` varchar(100) DEFAULT NULL,
  `don_vi_van_chuyen` varchar(100) DEFAULT NULL,
  `duong_dan_theo_doi` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `don_hang`
--

INSERT INTO `don_hang` (`ma_don_hang`, `ma_nguoi_dung`, `ngay_dat_hang`, `tong_tien`, `trang_thai`, `ten_nguoi_nhan`, `so_dien_thoai_nhan`, `dia_chi_giao_hang`, `ghi_chu`, `ly_do_huy`, `ngay_huy`, `ngay_giao_du_kien_tu`, `ngay_giao_du_kien_den`, `ma_van_don`, `don_vi_van_chuyen`, `duong_dan_theo_doi`) VALUES
(13, 1, '2026-11-02 03:48:46', 3290000.00, 'completed', 'Thulan', '0358874187', 'ktx', '', NULL, NULL, NULL, NULL, 'VTP000013', 'Viettel Post', NULL),
(14, 1, '2026-11-16 07:04:08', 7470000.00, 'completed', 'Thulan', '038874187', 'ktx', '', NULL, NULL, NULL, NULL, 'GHTK000014', 'Giao Hàng Tiết Kiệm (GHTK)', NULL),
(15, 1, '2026-12-06 11:39:45', 3290000.00, 'completed', 'Nguyễn Văn QA', '0901234567', '123 Đường QA, Quận 1, TP.HCM', 'Đơn test QA Playwright', NULL, NULL, NULL, NULL, 'GHN000015', 'Giao Hàng Nhanh (GHN)', NULL),
(16, 1, '2026-12-07 02:27:34', 6990000.00, 'completed', 'Nguyễn Thiên Trân', '0358874187', 'ktx', 'giao nhanh', NULL, NULL, NULL, NULL, 'VTP000016', 'Viettel Post', NULL),
(17, 1, '2026-12-07 05:51:38', 11400000.00, 'completed', 'Thị Thu Lan Trần', '0358874133', 'ký túc xá đại hoc trà vinh, Phường Nguyệt Hóa, Tỉnh Vĩnh Long', '', NULL, NULL, NULL, NULL, 'GHTK000017', 'Giao Hàng Tiết Kiệm (GHTK)', NULL),
(19, 1, '2026-12-07 09:00:55', 3540000.00, 'completed', 'Thị Thu Lan Trần', '0358874133', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', '', NULL, NULL, NULL, NULL, 'VTP000019', 'Viettel Post', NULL),
(20, 1, '2026-12-07 09:13:14', 3290000.00, 'completed', 'Thị Thu Lan Trần', '0358874133', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', '', NULL, NULL, NULL, NULL, 'GHTK000020', 'Giao Hàng Tiết Kiệm (GHTK)', NULL),
(21, 1, '2026-12-07 09:15:47', 3290000.00, 'completed', 'Thị Thu Lan Trần', '0358874133', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', '', NULL, NULL, NULL, NULL, 'GHN000021', 'Giao Hàng Nhanh (GHN)', NULL),
(22, 1, '2026-12-07 09:17:23', 220000.00, 'completed', 'Thị Thu Lan Trần', '0358874133', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', '', NULL, NULL, NULL, NULL, 'VTP000022', 'Viettel Post', NULL),
(23, 1, '2026-12-07 09:18:02', 250000.00, 'completed', 'Thị Thu Lan Trần', '0358874133', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', '', NULL, NULL, NULL, NULL, 'GHTK000023', 'Giao Hàng Tiết Kiệm (GHTK)', NULL),
(24, 1, '2026-12-07 09:21:53', 3290000.00, 'completed', 'Thị Thu Lan Trần', '0358874133', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-10', '2026-12-12', 'GHN000024', 'Giao Hàng Nhanh (GHN)', NULL),
(25, 1, '2026-12-07 09:33:40', 399000.00, 'completed', 'Thị Thu Lan Trần', '0358874133', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-10', '2026-12-12', 'VTP000025', 'Viettel Post', NULL),
(26, 1, '2026-12-08 11:59:56', 619000.00, 'completed', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-11', '2026-12-13', 'GHTK000026', 'Giao Hàng Tiết Kiệm (GHTK)', NULL),
(27, 4, '2026-12-07 09:25:35', 11259000.00, 'completed', 'Nguyễn Minh Anh', '0912345601', '123 Lê Lợi, Quận 1, TP.HCM', NULL, NULL, NULL, NULL, NULL, 'GHN000027', 'Giao Hàng Nhanh (GHN)', NULL),
(28, 5, '2026-12-06 09:25:35', 28280000.00, 'completed', 'Trần Hoàng Nam', '0912345602', '45 Nguyễn Huệ, Quận 1, TP.HCM', NULL, NULL, NULL, NULL, NULL, 'VTP000028', 'Viettel Post', NULL),
(29, 6, '2026-12-05 09:25:35', 32170000.00, 'completed', 'Lê Thùy Trang', '0912345603', '89 Cầu Giấy, Hà Nội', NULL, NULL, NULL, NULL, NULL, 'GHTK000029', 'Giao Hàng Tiết Kiệm (GHTK)', NULL),
(30, 7, '2026-12-04 09:25:35', 9280000.00, 'completed', 'Phạm Đức Mạnh', '0912345604', '12 Hải Châu, Đà Nẵng', NULL, NULL, NULL, NULL, NULL, 'GHN000030', 'Giao Hàng Nhanh (GHN)', NULL),
(31, 8, '2026-12-03 09:25:35', 10870000.00, 'completed', 'Võ Khánh Linh', '0912345605', '56 Ninh Kiều, Cần Thơ', NULL, NULL, NULL, NULL, NULL, 'GHN0903', 'Giao Hàng Nhanh (GHN)', NULL),
(32, 1, '2026-12-08 15:39:48', 1590000.00, 'completed', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-11', '2026-12-13', NULL, NULL, NULL),
(33, 9, '2026-12-10 15:00:07', 2290000.00, 'completed', 'Thulan', '0358874187', '56 đường b, Xã Tát Ngà, Tỉnh Tuyên Quang', NULL, NULL, NULL, '2026-12-13', '2026-12-15', NULL, NULL, NULL),
(34, 1, '2026-12-24 06:10:09', 2490000.00, 'completed', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-27', '2026-12-29', NULL, NULL, NULL),
(35, 1, '2026-12-24 06:45:53', 989001.00, 'cancelled', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, 'Tôi đặt nhầm đơn hàng.', '2026-12-24 14:17:25', '2026-12-27', '2026-12-29', NULL, NULL, NULL),
(36, 1, '2026-12-24 08:02:30', 27430000.00, 'cancelled', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, 'Tôi muốn thay đổi địa chỉ hoặc thông tin nhận hàng.', '2026-12-24 15:04:07', '2026-12-27', '2026-12-29', NULL, NULL, NULL),
(37, 1, '2026-12-24 08:03:40', 290000.00, 'cancelled', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, 'Tôi muốn thay đổi sản phẩm hoặc số lượng.', '2026-12-24 15:04:05', '2026-12-27', '2026-12-29', NULL, NULL, NULL),
(38, 1, '2026-12-24 08:04:35', 1640000.00, 'completed', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-27', '2026-12-29', NULL, NULL, NULL),
(39, 1, '2026-12-24 08:08:40', 3490000.00, 'completed', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-27', '2026-12-29', NULL, NULL, NULL),
(40, 1, '2026-12-24 08:12:03', 250000.00, 'completed', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-27', '2026-12-29', NULL, NULL, NULL),
(41, 1, '2026-12-24 08:15:28', 250000.00, 'completed', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-27', '2026-12-29', NULL, NULL, NULL),
(42, 1, '2026-12-24 08:16:53', 490000.00, 'completed', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-27', '2026-12-29', NULL, NULL, NULL),
(43, 1, '2026-12-24 08:26:33', 250000.00, 'completed', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-27', '2026-12-29', NULL, NULL, NULL),
(44, 1, '2026-12-24 08:27:56', 250000.00, 'completed', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-27', '2026-12-29', NULL, NULL, NULL),
(45, 1, '2026-12-24 08:28:26', 5290000.00, 'completed', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-27', '2026-12-29', NULL, NULL, NULL),
(46, 1, '2026-12-24 08:32:15', 290000.00, 'completed', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-27', '2026-12-29', NULL, NULL, NULL),
(47, 1, '2026-12-23 02:15:00', 5070000.00, 'completed', 'Trần Thị Thu Lan', '0358874133', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Giao giờ hành chính', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(48, 1, '2026-12-21 03:15:00', 15560000.00, 'completed', 'Trần Thị Thu Lan', '0358874133', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Đơn PC văn phòng', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(49, 1, '2026-12-17 04:15:00', 10469000.00, 'completed', 'Trần Thị Thu Lan', '0358874133', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Gọi trước khi giao 15p', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(50, 1, '2026-12-10 05:15:00', 25290000.00, 'completed', 'Trần Thị Thu Lan', '0358874133', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Build PC Gaming trọn bộ', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(51, 4, '2026-12-22 06:15:00', 5070000.00, 'completed', 'Nguyễn Minh Anh', '0912345601', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Chờ kiểm tra chuyển khoản', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(52, 4, '2026-12-19 07:15:00', 3670000.00, 'completed', 'Nguyễn Minh Anh', '0912345601', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Mua nâng cấp máy', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(53, 4, '2026-12-14 08:15:00', 5880000.00, 'completed', 'Nguyễn Minh Anh', '0912345601', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Đơn phụ kiện số lượng lớn', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(54, 5, '2026-12-20 09:15:00', 17370000.00, 'completed', 'Trần Hoàng Nam', '0912345602', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Giao tại sảnh tòa nhà', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(55, 5, '2026-12-06 02:15:00', 16980000.00, 'cancelled', 'Trần Hoàng Nam', '0912345602', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Khách đổi ý muốn chọn cấu hình khác', 'Khách hàng yêu cầu hủy đơn (mẫu)', '2026-12-06 09:15:00', NULL, NULL, NULL, NULL, NULL),
(56, 6, '2026-12-18 03:15:00', 57850000.00, 'completed', 'Lê Thùy Trang', '0912345603', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Combo linh kiện 5 món', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(57, 6, '2026-12-03 04:15:00', 11070000.00, 'completed', 'Lê Thùy Trang', '0912345603', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Đã nhận hàng đầy đủ', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(58, 7, '2026-12-16 05:15:00', 9480000.00, 'completed', 'Phạm Đức Mạnh', '0912345604', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Đơn giao ngoại thành', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(59, 7, '2026-11-29 06:15:00', 26239000.00, 'completed', 'Phạm Đức Mạnh', '0912345604', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Đơn hàng 7 sản phẩm', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(60, 8, '2026-12-22 07:15:00', 3170000.00, 'completed', 'Võ Khánh Linh', '0912345605', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Mua thêm RAM & SSD', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(61, 9, '2026-12-12 08:15:00', 3290000.00, 'cancelled', 'Thulan', '0358874187', '123 Đường Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', '[SAMPLE] Đặt nhầm sản phẩm', 'Khách hàng yêu cầu hủy đơn (mẫu)', '2026-12-12 15:15:00', NULL, NULL, NULL, NULL, NULL),
(62, 1, '2026-12-24 09:33:16', 48790000.00, 'pending', 'Thị Thu Lan Trần', '0358874187', 'ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ', NULL, NULL, NULL, '2026-12-27', '2026-12-29', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `gio_hang`
--

CREATE TABLE `gio_hang` (
  `ma_gio_hang` int(10) UNSIGNED NOT NULL,
  `ma_nguoi_dung` int(10) UNSIGNED NOT NULL,
  `trang_thai` varchar(20) NOT NULL DEFAULT 'active',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `gio_hang`
--

INSERT INTO `gio_hang` (`ma_gio_hang`, `ma_nguoi_dung`, `trang_thai`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(1, 1, 'ordered', '2026-10-30 06:38:02', '2026-11-02 03:48:46'),
(2, 1, 'ordered', '2026-11-02 03:57:03', '2026-11-16 07:04:08'),
(3, 2, 'active', '2026-11-03 07:04:42', '2026-11-03 07:04:42'),
(4, 3, 'active', '2026-11-27 07:18:42', '2026-11-27 07:18:42'),
(5, 1, 'ordered', '2026-12-06 11:37:15', '2026-12-06 11:39:45'),
(6, 1, 'ordered', '2026-12-06 11:43:44', '2026-12-07 02:27:34'),
(7, 1, 'ordered', '2026-12-07 02:31:51', '2026-12-07 05:51:38'),
(8, 1, 'ordered', '2026-12-07 08:21:13', '2026-12-07 09:00:55'),
(9, 1, 'ordered', '2026-12-07 09:12:52', '2026-12-07 09:13:14'),
(10, 1, 'ordered', '2026-12-07 09:15:45', '2026-12-07 09:15:47'),
(11, 1, 'ordered', '2026-12-07 09:17:16', '2026-12-07 09:17:23'),
(12, 1, 'ordered', '2026-12-07 09:17:54', '2026-12-07 09:18:02'),
(13, 1, 'ordered', '2026-12-07 09:21:43', '2026-12-07 09:21:53'),
(14, 1, 'ordered', '2026-12-07 09:32:54', '2026-12-07 09:33:40'),
(15, 1, 'ordered', '2026-12-07 09:34:06', '2026-12-08 11:59:56'),
(16, 1, 'ordered', '2026-12-08 15:35:34', '2026-12-08 15:39:48'),
(17, 1, 'ordered', '2026-12-09 14:15:29', '2026-12-24 06:10:09'),
(18, 9, 'ordered', '2026-12-10 14:59:44', '2026-12-10 15:00:07'),
(20, 1, 'ordered', '2026-12-24 06:27:55', '2026-12-24 06:45:53'),
(23, 1, 'ordered', '2026-12-24 07:48:58', '2026-12-24 08:02:30'),
(24, 1, 'ordered', '2026-12-24 08:02:56', '2026-12-24 08:03:40'),
(25, 1, 'ordered', '2026-12-24 08:03:47', '2026-12-24 08:04:35'),
(26, 1, 'ordered', '2026-12-24 08:05:58', '2026-12-24 08:08:40'),
(27, 1, 'ordered', '2026-12-24 08:11:03', '2026-12-24 08:12:03'),
(28, 1, 'ordered', '2026-12-24 08:14:17', '2026-12-24 08:15:28'),
(29, 1, 'ordered', '2026-12-24 08:16:19', '2026-12-24 08:16:53'),
(30, 1, 'ordered', '2026-12-24 08:19:07', '2026-12-24 08:26:33'),
(31, 1, 'ordered', '2026-12-24 08:26:38', '2026-12-24 08:27:56'),
(32, 1, 'ordered', '2026-12-24 08:28:23', '2026-12-24 08:28:26'),
(33, 1, 'ordered', '2026-12-24 08:32:07', '2026-12-24 08:32:15'),
(34, 1, 'ordered', '2026-12-24 08:33:45', '2026-12-24 09:33:16'),
(35, 1, 'active', '2026-12-25 11:32:56', '2026-12-25 11:32:56');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `hinh_anh_san_pham`
--

CREATE TABLE `hinh_anh_san_pham` (
  `ma_hinh_anh` int(10) UNSIGNED NOT NULL,
  `ma_san_pham` int(10) UNSIGNED NOT NULL,
  `duong_dan_anh` varchar(255) NOT NULL,
  `anh_chinh` tinyint(1) NOT NULL DEFAULT 0,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `hinh_anh_san_pham`
--

INSERT INTO `hinh_anh_san_pham` (`ma_hinh_anh`, `ma_san_pham`, `duong_dan_anh`, `anh_chinh`, `ngay_tao`) VALUES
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
(33, 31, 'uploads/products/logitech-k120-usb.jpg', 1, '2026-11-10 06:59:50'),
(34, 32, 'uploads/products/lg-24gn65r.jpg', 1, '2026-12-08 12:25:09'),
(35, 33, 'uploads/products/prod_33.png', 1, '2026-12-08 12:25:09'),
(36, 34, 'uploads/products/prod_34.jpg', 1, '2026-12-08 12:25:09'),
(37, 35, 'uploads/products/prod_35.png', 1, '2026-12-08 12:25:09'),
(38, 36, 'uploads/products/prod_36.jpg', 1, '2026-12-08 12:25:09'),
(39, 37, 'uploads/products/intel-i5-12400f.jpg', 1, '2026-12-08 12:25:09'),
(40, 38, 'uploads/products/prod_38.png', 1, '2026-12-08 12:25:09'),
(41, 39, 'uploads/products/prod_39.webp', 1, '2026-12-08 12:25:09'),
(42, 40, 'uploads/products/prod_40.jpg', 1, '2026-12-08 12:25:09'),
(43, 41, 'uploads/products/prod_41.png', 1, '2026-12-08 12:25:09'),
(44, 42, 'uploads/products/prod_42.jpg', 1, '2026-12-08 12:25:09'),
(45, 43, 'uploads/products/prod_43.png', 1, '2026-12-08 12:25:10'),
(46, 44, 'uploads/products/prod_44.png', 1, '2026-12-08 12:25:10'),
(47, 45, 'uploads/products/prod_45.png', 1, '2026-12-08 12:25:10'),
(48, 46, 'uploads/products/prod_46.jpg', 1, '2026-12-08 12:25:10'),
(49, 47, 'uploads/products/prod_47.png', 1, '2026-12-08 12:25:10'),
(50, 48, 'uploads/products/prod_48.png', 1, '2026-12-08 12:25:10'),
(51, 49, 'uploads/products/prod_49.jpg', 1, '2026-12-08 12:25:10'),
(52, 50, 'uploads/products/prod_50.png', 1, '2026-12-08 12:25:10'),
(53, 51, 'uploads/products/prod_51.jpg', 1, '2026-12-08 12:25:10'),
(54, 52, 'uploads/products/prod_52.png', 1, '2026-12-08 12:25:10'),
(55, 53, 'uploads/products/prod_53.webp', 1, '2026-12-08 12:25:10'),
(56, 54, 'uploads/products/prod_54.jpg', 1, '2026-12-08 12:25:10'),
(57, 55, 'uploads/products/prod_55.jpg', 1, '2026-12-08 12:25:10'),
(58, 56, 'uploads/products/prod_56.jpg', 1, '2026-12-08 12:25:10'),
(59, 57, 'uploads/products/prod_57.png', 1, '2026-12-08 12:25:10'),
(60, 58, 'uploads/products/amd-ryzen-5-5600.jpg', 1, '2026-12-17 02:42:14'),
(61, 59, 'uploads/products/amd-ryzen-5-5600.jpg', 1, '2026-12-17 02:42:14'),
(62, 60, 'uploads/products/amd-ryzen-5-5600.jpg', 1, '2026-12-17 02:42:14'),
(63, 61, 'uploads/products/cooler-master-mwe-650-bronze-v2.jpg', 1, '2026-12-17 02:42:14'),
(64, 62, 'uploads/products/cooler-master-mwe-650-bronze-v2.jpg', 1, '2026-12-17 02:42:14'),
(65, 63, 'uploads/products/amd-ryzen-5-5600.jpg', 1, '2026-12-17 02:42:14'),
(66, 64, 'uploads/products/amd-ryzen-5-5600.jpg', 1, '2026-12-17 02:42:14'),
(67, 65, 'uploads/products/amd-ryzen-5-5600.jpg', 1, '2026-12-17 02:42:14'),
(68, 66, 'uploads/products/corsair-cv650.jpg', 1, '2026-12-17 02:42:14'),
(69, 67, 'uploads/products/asus-rtx-4060-8gb.jpg', 1, '2026-12-17 02:43:36'),
(70, 68, 'uploads/products/asus-rtx-4060-8gb.jpg', 1, '2026-12-17 02:43:36'),
(71, 69, 'uploads/products/corsair-cv650.jpg', 1, '2026-12-17 02:45:09'),
(72, 70, 'uploads/products/amd-ryzen-5-5600.jpg', 1, '2026-12-17 02:45:09'),
(73, 71, 'uploads/products/amd-ryzen-5-5600.jpg', 1, '2026-12-17 02:45:09'),
(74, 72, 'uploads/products/amd-ryzen-5-5600.jpg', 1, '2026-12-17 02:45:09'),
(75, 73, 'uploads/products/cooler-master-mwe-650-bronze-v2.jpg', 1, '2026-12-17 02:45:09'),
(76, 74, 'uploads/products/amd-ryzen-5-5600.jpg', 1, '2026-12-17 02:45:09'),
(77, 75, 'uploads/products/monitor-arm-t6.jpg', 1, '2026-12-17 02:45:09'),
(78, 76, 'uploads/products/hyperx-cloud-stinger-2.jpg', 1, '2026-12-17 02:45:09'),
(79, 77, 'uploads/products/usb-bluetooth-tplink.jpg', 1, '2026-12-17 02:45:09'),
(80, 78, 'uploads/products/hdmi-cable-ugreen.jpg', 1, '2026-12-17 02:45:09'),
(81, 79, 'uploads/products/ssd-box-ugreen.jpg', 1, '2026-12-17 02:45:09');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `khuyen_mai`
--

CREATE TABLE `khuyen_mai` (
  `ma_khuyen_mai` int(10) UNSIGNED NOT NULL,
  `ma_san_pham` int(10) UNSIGNED NOT NULL,
  `loai_chuong_trinh` enum('flash_sale','normal') NOT NULL DEFAULT 'normal',
  `ten_khuyen_mai` varchar(150) NOT NULL,
  `gia_khuyen_mai` decimal(12,2) NOT NULL,
  `ngay_bat_dau` datetime NOT NULL,
  `ngay_ket_thuc` datetime NOT NULL,
  `trang_thai` enum('active','ended') NOT NULL DEFAULT 'active',
  `ma_nguoi_tao` int(10) UNSIGNED DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `khuyen_mai`
--

INSERT INTO `khuyen_mai` (`ma_khuyen_mai`, `ma_san_pham`, `loai_chuong_trinh`, `ten_khuyen_mai`, `gia_khuyen_mai`, `ngay_bat_dau`, `ngay_ket_thuc`, `trang_thai`, `ma_nguoi_tao`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(1, 33, 'normal', 'Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz', 6379000.00, '2026-12-24 11:04:55', '2027-01-23 11:04:55', 'active', NULL, '2026-12-24 04:04:55', '2026-12-24 04:04:55'),
(2, 50, 'normal', 'Khuyến mãi Akko 3087S RGB World Tour Tokyo (Akko CS Switch)', 1431000.00, '2026-12-24 11:04:55', '2027-01-23 11:04:55', 'active', NULL, '2026-12-24 04:04:55', '2026-12-24 04:04:55');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ma_dat_lai_mat_khau`
--

CREATE TABLE `ma_dat_lai_mat_khau` (
  `ma_dat_lai` int(11) NOT NULL,
  `ma_nguoi_dung` int(10) UNSIGNED NOT NULL,
  `ma_bam_token` varchar(64) NOT NULL,
  `ngay_het_han` datetime NOT NULL,
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nguoi_dung`
--

CREATE TABLE `nguoi_dung` (
  `ma_nguoi_dung` int(10) UNSIGNED NOT NULL,
  `ten_dang_nhap` varchar(50) NOT NULL,
  `mat_khau` varchar(255) NOT NULL,
  `ho_ten` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `ma_google` varchar(64) DEFAULT NULL,
  `nha_cung_cap` varchar(20) NOT NULL DEFAULT 'local',
  `so_dien_thoai` varchar(20) DEFAULT NULL,
  `vai_tro` varchar(20) NOT NULL DEFAULT 'customer',
  `trang_thai` varchar(20) NOT NULL DEFAULT 'active',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `nguoi_dung`
--

INSERT INTO `nguoi_dung` (`ma_nguoi_dung`, `ten_dang_nhap`, `mat_khau`, `ho_ten`, `email`, `ma_google`, `nha_cung_cap`, `so_dien_thoai`, `vai_tro`, `trang_thai`, `ngay_tao`) VALUES
(1, 'lan288005', '$2y$10$PCL2ELyHDcw5b5/oAXvMhuezaoCILrhCNY0X5Ba9eecZv73.S6rAC', 'Trần Thị Thu Lan', 'lan288005@gmail.com', '103701470559937804211', 'google', '0358874133', 'customer', 'active', '2026-10-30 06:33:41'),
(2, 'admin', '$2y$12$cIb8SyNr9J32lLUoAZNlyetH2FRfRCSm3z7h6Kqs5vgV4lHuVWrKG', 'Administrator', 'admin@computerstore.com', NULL, 'local', NULL, 'admin', 'active', '2026-11-02 04:27:04'),
(3, 'hoaithuong', '$2y$10$MuWxfvqoAgsjNfsI9cOKNuJHYrohrG4GPjr7cQvMBTSRB6QDFlT4G', 'Nguyễn Hoài Thương', 'hoaithuong@gmail.com', NULL, 'local', '0923855426', 'manager', 'active', '2026-11-27 07:18:36'),
(4, 'minhanh99', '$2y$10$rLxckj9D1qSY/0CsAWu45.i96HSK1Tis683/l77/RP6xQftpkoe0i', 'Nguyễn Minh Anh', 'minhanh99@gmail.com', NULL, 'local', '0912345601', 'customer', 'active', '2026-12-08 15:25:35'),
(5, 'hoangnam88', '$2y$10$rLxckj9D1qSY/0CsAWu45.i96HSK1Tis683/l77/RP6xQftpkoe0i', 'Trần Hoàng Nam', 'hoangnam88@gmail.com', NULL, 'local', '0912345602', 'customer', 'active', '2026-12-08 15:25:35'),
(6, 'thuytrang02', '$2y$10$rLxckj9D1qSY/0CsAWu45.i96HSK1Tis683/l77/RP6xQftpkoe0i', 'Lê Thùy Trang', 'thuytrang02@gmail.com', NULL, 'local', '0912345603', 'customer', 'active', '2026-12-08 15:25:35'),
(7, 'ducmanh95', '$2y$10$rLxckj9D1qSY/0CsAWu45.i96HSK1Tis683/l77/RP6xQftpkoe0i', 'Phạm Đức Mạnh', 'ducmanh95@gmail.com', NULL, 'local', '0912345604', 'customer', 'active', '2026-12-08 15:25:35'),
(8, 'khanhlinh01', '$2y$10$rLxckj9D1qSY/0CsAWu45.i96HSK1Tis683/l77/RP6xQftpkoe0i', 'Võ Khánh Linh', 'khanhlinh01@gmail.com', NULL, 'local', '0912345605', 'customer', 'active', '2026-12-08 15:25:35'),
(9, 'TranThiThuLan', '$2y$10$t81J6ZpILEIZQKR4VkwrTOX.WvZeD3y225gi0ZopWcEHJjpVogMli', 'Thulan', 'qn811050@gmail.com', '105370845865951721217', 'google', '0358874187', 'customer', 'active', '2026-12-10 14:59:17');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nhat_ky_he_thong`
--

CREATE TABLE `nhat_ky_he_thong` (
  `ma_nhat_ky` bigint(20) UNSIGNED NOT NULL,
  `ma_nguoi_dung` int(10) UNSIGNED DEFAULT NULL,
  `vai_tro` varchar(20) DEFAULT NULL,
  `ten_nguoi_thuc_hien` varchar(100) DEFAULT NULL,
  `hanh_dong` varchar(100) NOT NULL,
  `doi_tuong` varchar(50) DEFAULT NULL,
  `ma_doi_tuong` varchar(64) DEFAULT NULL,
  `mo_ta` text DEFAULT NULL,
  `du_lieu_truoc` longtext DEFAULT NULL,
  `du_lieu_sau` longtext DEFAULT NULL,
  `dia_chi_ip` varchar(45) DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `nhat_ky_he_thong`
--

INSERT INTO `nhat_ky_he_thong` (`ma_nhat_ky`, `ma_nguoi_dung`, `vai_tro`, `ten_nguoi_thuc_hien`, `hanh_dong`, `doi_tuong`, `ma_doi_tuong`, `mo_ta`, `du_lieu_truoc`, `du_lieu_sau`, `dia_chi_ip`, `ngay_tao`) VALUES
(1, NULL, NULL, NULL, 'register', NULL, NULL, 'Đăng ký tài khoản lan288005', NULL, NULL, '::1', '2026-10-30 06:33:41'),
(3, 3, 'manager', 'hoaithuong', 'update', 'san_pham', '19', 'Cập nhật sản phẩm: Corsair Vengeance LPX 16GB DDR4 3200MHz', NULL, NULL, '::1', '2026-12-24 03:30:35'),
(4, 2, 'admin', 'admin', 'logout', 'xac_thuc', '2', 'Đăng xuất hệ thống: admin', NULL, NULL, '::1', '2026-12-24 03:38:07'),
(5, 2, 'admin', 'admin', 'login', 'xac_thuc', '2', 'Đăng nhập thành công: admin', NULL, NULL, '::1', '2026-12-24 03:42:56'),
(6, 1, 'customer', 'lan288005', 'login', 'xac_thuc', '1', 'Đăng nhập thành công: lan288005', NULL, NULL, '::1', '2026-12-24 03:51:13'),
(7, 3, 'manager', 'hoaithuong', 'update', 'san_pham', '39', 'Cập nhật sản phẩm: MSI Radeon RX 7600 MECH 2X CLASSIC 8G', '{\"gia_ban\":\"7290000.00\"}', '{\"gia_ban\":7590000}', '::1', '2026-12-24 03:57:44'),
(8, 2, 'admin', 'admin', 'status_update', 'flash_sale', NULL, 'Bật chương trình Flash Sale', '{\"trang_thai\":\"0\"}', '{\"trang_thai\":\"1\"}', '::1', '2026-12-24 04:09:55'),
(9, 2, 'admin', 'admin', 'status_update', 'flash_sale', NULL, 'Tắt chương trình Flash Sale', '{\"trang_thai\":\"1\"}', '{\"trang_thai\":\"0\"}', '::1', '2026-12-24 04:09:58'),
(10, 2, 'admin', 'admin', 'update', 'flash_sale', NULL, 'Cập nhật lịch trình Flash Sale', '{\"bat_dau_flash_sale\":\"\",\"ket_thuc_flash_sale\":\"\"}', '{\"bat_dau_flash_sale\":\"2026-12-24T00:00\",\"ket_thuc_flash_sale\":\"2026-12-31T23:59\"}', '::1', '2026-12-24 04:10:01'),
(11, 2, 'admin', 'admin', 'status_update', 'flash_sale', NULL, 'Bật chương trình Flash Sale', '{\"trang_thai\":\"0\"}', '{\"trang_thai\":\"1\"}', '::1', '2026-12-24 04:11:41'),
(12, 2, 'admin', 'admin', 'update', 'flash_sale', NULL, 'Cập nhật lịch trình Flash Sale', '{\"bat_dau_flash_sale\":\"2026-12-24T00:00\",\"ket_thuc_flash_sale\":\"2026-12-31T23:59\"}', '{\"bat_dau_flash_sale\":\"2027-01-25T00:00\",\"ket_thuc_flash_sale\":\"2027-03-11T23:59\"}', '::1', '2026-12-24 04:12:04'),
(13, 2, 'admin', 'admin', 'update', 'flash_sale', NULL, 'Cập nhật lịch trình Flash Sale', NULL, NULL, '::1', '2026-12-24 04:13:12'),
(14, 2, 'admin', 'admin', 'update', 'flash_sale', NULL, 'Cập nhật lịch trình Flash Sale', NULL, NULL, '::1', '2026-12-24 04:13:24'),
(15, 2, 'admin', 'admin', 'update', 'flash_sale', NULL, 'Cập nhật lịch trình Flash Sale', '{\"ket_thuc_flash_sale\":\"2027-03-11T23:59\"}', '{\"ket_thuc_flash_sale\":\"2027-03-12T23:59\"}', '::1', '2026-12-24 04:13:29'),
(16, 2, 'admin', 'admin', 'status_update', 'flash_sale', NULL, 'Tắt chương trình Flash Sale', '{\"trang_thai\":\"1\"}', '{\"trang_thai\":\"0\"}', '::1', '2026-12-24 04:13:35'),
(17, 2, 'admin', 'admin', 'login', 'xac_thuc', '2', 'Đăng nhập thành công: admin', NULL, NULL, '::1', '2026-12-24 05:19:50'),
(18, 2, 'admin', 'admin', 'status_update', 'flash_sale', NULL, 'Bật Flash Sale toàn hệ thống', '{\"trang_thai\":\"0\"}', '{\"trang_thai\":\"1\"}', '::1', '2026-12-24 05:23:58'),
(19, 2, 'admin', 'admin', 'status_update', 'flash_sale', '2', 'Kết thúc chương trình CT#2 (Khuyến mãi Akko 3087S RGB World Tour Tokyo (Akko CS Switch))', '{\"trang_thai\":\"active\"}', '{\"trang_thai\":\"ended\"}', '::1', '2026-12-24 05:24:29'),
(20, 2, 'admin', 'admin', 'status_update', 'flash_sale', '2', 'Kết thúc chương trình CT#2 (Khuyến mãi Akko 3087S RGB World Tour Tokyo (Akko CS Switch))', NULL, NULL, '::1', '2026-12-24 05:24:40'),
(21, 2, 'admin', 'admin', 'update', 'flash_sale', '1', 'Cập nhật chương trình khuyến mãi #1: Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz', '{\"ngay_bat_dau\":\"2026-12-24 11:04:55\",\"ngay_ket_thuc\":\"2027-01-23 11:04:55\",\"trang_thai\":\"active\"}', '{\"ngay_bat_dau\":\"2026-12-24 11:04:00\",\"ngay_ket_thuc\":\"2027-01-23 11:04:00\",\"trang_thai\":null}', '::1', '2026-12-24 05:24:46'),
(22, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Tạm dừng chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', '{\"trang_thai\":\"active\"}', '{\"trang_thai\":\"paused\"}', '::1', '2026-12-24 05:24:53'),
(23, 2, 'admin', 'admin', 'create', 'flash_sale', '1', 'Thêm SP#69 (Nguồn PSU MSI MAG A650BN 650W 80 Plus Bronze) vào CT#1', NULL, '{\"ma_san_pham\":69,\"gia_khuyen_mai\":989001}', '::1', '2026-12-24 05:26:09'),
(24, 2, 'admin', 'admin', 'status_update', 'flash_sale', NULL, 'Tắt Flash Sale toàn hệ thống', '{\"trang_thai\":\"1\"}', '{\"trang_thai\":\"0\"}', '::1', '2026-12-24 05:31:51'),
(25, 2, 'admin', 'admin', 'status_update', 'flash_sale', NULL, 'Bật Flash Sale toàn hệ thống', '{\"trang_thai\":\"0\"}', '{\"trang_thai\":\"1\"}', '::1', '2026-12-24 05:31:53'),
(26, 2, 'admin', 'admin', 'status_update', 'flash_sale', NULL, 'Tắt Flash Sale toàn hệ thống', '{\"trang_thai\":\"1\"}', '{\"trang_thai\":\"0\"}', '::1', '2026-12-24 05:31:54'),
(27, 2, 'admin', 'admin', 'status_update', 'flash_sale', NULL, 'Bật Flash Sale toàn hệ thống', '{\"trang_thai\":\"0\"}', '{\"trang_thai\":\"1\"}', '::1', '2026-12-24 05:31:55'),
(28, 2, 'admin', 'admin', 'status_update', 'flash_sale', NULL, 'Bật Flash Sale toàn hệ thống', NULL, NULL, '::1', '2026-12-24 05:33:19'),
(29, 2, 'admin', 'admin', 'status_update', 'flash_sale', NULL, 'Bật Flash Sale toàn hệ thống', NULL, NULL, '::1', '2026-12-24 05:33:28'),
(30, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Kích hoạt chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', '{\"trang_thai\":\"paused\"}', '{\"trang_thai\":\"active\"}', '::1', '2026-12-24 05:54:09'),
(31, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Tạm dừng chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', '{\"trang_thai\":\"active\"}', '{\"trang_thai\":\"paused\"}', '::1', '2026-12-24 05:54:18'),
(32, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Kích hoạt chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', '{\"trang_thai\":\"paused\"}', '{\"trang_thai\":\"active\"}', '::1', '2026-12-24 05:54:45'),
(33, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Kích hoạt chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', NULL, NULL, '::1', '2026-12-24 05:55:39'),
(34, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Kích hoạt chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', NULL, NULL, '::1', '2026-12-24 05:55:39'),
(35, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Kích hoạt chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', NULL, NULL, '::1', '2026-12-24 05:55:39'),
(36, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Kích hoạt chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', NULL, NULL, '::1', '2026-12-24 05:55:40'),
(37, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Kích hoạt chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', NULL, NULL, '::1', '2026-12-24 05:56:35'),
(39, 1, 'customer', 'lan288005', 'login', 'xac_thuc', '1', 'Đăng nhập thành công: lan288005', NULL, NULL, '::1', '2026-12-24 06:09:59'),
(40, 2, 'admin', 'admin', 'status_update', 'don_hang', '34', 'Cập nhật trạng thái đơn hàng #34: Chờ xác nhận → Đã xác nhận', '{\"trang_thai\":\"pending\"}', '{\"trang_thai\":\"confirmed\"}', '::1', '2026-12-24 06:10:48'),
(41, 2, 'admin', 'admin', 'status_update', 'don_hang', '34', 'Cập nhật trạng thái đơn hàng #34: Đã xác nhận → Đang giao', '{\"trang_thai\":\"confirmed\"}', '{\"trang_thai\":\"shipping\"}', '::1', '2026-12-24 06:10:50'),
(42, 2, 'admin', 'admin', 'status_update', 'don_hang', '34', 'Cập nhật trạng thái đơn hàng #34: Đang giao → Hoàn thành', '{\"trang_thai\":\"shipping\"}', '{\"trang_thai\":\"completed\"}', '::1', '2026-12-24 06:10:53'),
(43, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Tạm dừng chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', '{\"trang_thai\":\"active\"}', '{\"trang_thai\":\"paused\"}', '::1', '2026-12-24 06:22:35'),
(44, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Tạm dừng chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', NULL, NULL, '::1', '2026-12-24 06:23:20'),
(45, 2, 'admin', 'admin', 'update', 'flash_sale', '1', 'Cập nhật chương trình khuyến mãi #1: Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz', '{\"ten_chuong_trinh\":\"Khuyến mãi ASUS TUF Gaming VG27AQ 27\\\" 2K IPS 165Hz\",\"trang_thai\":\"paused\"}', '{\"ten_chuong_trinh\":\"Khuyến mãi ASUS TUF Gaming VG27AQ 27\\\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\\\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\\\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\\\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\\\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\\\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\\\" 2K IPS 165Hz\",\"trang_thai\":null}', '::1', '2026-12-24 06:23:45'),
(46, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Kích hoạt chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', '{\"trang_thai\":\"paused\"}', '{\"trang_thai\":\"active\"}', '::1', '2026-12-24 06:24:37'),
(47, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Tạm dừng chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', '{\"trang_thai\":\"active\"}', '{\"trang_thai\":\"paused\"}', '::1', '2026-12-24 06:24:40'),
(48, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Kích hoạt chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', '{\"trang_thai\":\"paused\"}', '{\"trang_thai\":\"active\"}', '::1', '2026-12-24 06:24:46'),
(49, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Kích hoạt chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', NULL, NULL, '::1', '2026-12-24 06:27:12'),
(50, 2, 'admin', 'admin', 'update', 'flash_sale', '1', 'Cập nhật chương trình khuyến mãi CT#1: Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz', NULL, NULL, '::1', '2026-12-24 06:27:32'),
(51, 2, 'admin', 'admin', 'update', 'flash_sale', '1', 'Cập nhật chương trình khuyến mãi CT#1: Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz', NULL, NULL, '::1', '2026-12-24 06:30:47'),
(52, 2, 'admin', 'admin', 'update', 'flash_sale', '1', 'Cập nhật chương trình khuyến mãi CT#1: Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz', NULL, NULL, '::1', '2026-12-24 06:32:39'),
(53, 2, 'admin', 'admin', 'update', 'flash_sale', '1', 'Cập nhật chương trình khuyến mãi CT#1: Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz', NULL, NULL, '::1', '2026-12-24 06:34:06'),
(54, 2, 'admin', 'admin', 'create', 'flash_sale', '1', 'Thêm SP#36 (AMD Ryzen 7 7800X3D (8 nhân 16 luồng)) vào CT#1', NULL, '{\"ma_san_pham\":36,\"gia_khuyen_mai\":789000}', '::1', '2026-12-24 06:34:20'),
(55, 2, 'admin', 'admin', 'status_update', 'flash_sale', '1', 'Tạm dừng chương trình CT#1 (Khuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165HzKhuyến mãi ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz)', '{\"trang_thai\":\"active\"}', '{\"trang_thai\":\"paused\"}', '::1', '2026-12-24 06:51:50'),
(56, 2, 'admin', 'admin', 'create', 'flash_sale', '3', 'Tạo chương trình khuyến mãi #3: Khuyến Mãi ngày 1 tháng 1', NULL, '{\"ten_chuong_trinh\":\"Khuyến Mãi ngày 1 tháng 1\",\"loai_chuong_trinh\":\"normal\",\"mo_ta\":null,\"ngay_bat_dau\":\"2026-12-31 06:55:00\",\"ngay_ket_thuc\":\"2027-01-01 06:55:00\",\"trang_thai\":\"active\"}', '::1', '2026-12-24 06:55:21'),
(57, 2, 'admin', 'admin', 'update', 'flash_sale', '3', 'Cập nhật chương trình khuyến mãi #3: Khuyến Mãi ngày 1 tháng 1', '{\"loai_chuong_trinh\":\"normal\",\"trang_thai\":\"active\"}', '{\"loai_chuong_trinh\":\"flash_sale\",\"trang_thai\":null}', '::1', '2026-12-24 06:55:28'),
(58, 2, 'admin', 'admin', 'update', 'banner', '1', 'Cập nhật banner #1: Giảm đến 30% CPU Intel & AMD', '{\"ma_banner\":1,\"noi_dung\":\"Nâng cấp bộ xử lý ngay hôm nay — hiệu năng vượt trội, giá cực hấp dẫn.\",\"duong_dan_anh\":\"https:\\/\\/images.unsplash.com\\/photo-1518770660439-4636190af475?w=1400&q=80\",\"ngay_tao\":\"2026-10-30 16:14:43\"}', '{\"ma_banner\":null,\"noi_dung\":null,\"duong_dan_anh\":null,\"ngay_tao\":null}', '::1', '2026-12-24 07:06:09'),
(59, 2, 'admin', 'admin', 'update', 'banner', '1', 'Cập nhật banner #1: Giảm đến 50%', '{\"ma_banner\":1,\"tieu_de\":\"\",\"duong_dan_anh\":\"uploads\\/banners\\/banner_20261224_080609_1e2fffa3b7b0.png\",\"ngay_tao\":\"2026-10-30 16:14:43\"}', '{\"ma_banner\":null,\"tieu_de\":\"Giảm đến 50%\",\"duong_dan_anh\":null,\"ngay_tao\":null}', '::1', '2026-12-24 07:18:00'),
(61, 1, 'customer', 'lan288005', 'login', 'xac_thuc', '1', 'Đăng nhập thành công: lan288005', NULL, NULL, '::1', '2026-12-24 07:48:58'),
(62, 2, 'admin', 'admin', 'login', 'xac_thuc', '2', 'Đăng nhập thành công: admin', NULL, NULL, '::1', '2026-12-24 08:22:30');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `san_pham`
--

CREATE TABLE `san_pham` (
  `ma_san_pham` int(10) UNSIGNED NOT NULL,
  `ma_danh_muc` int(10) UNSIGNED NOT NULL,
  `ten_san_pham` varchar(200) NOT NULL,
  `mo_ta` text DEFAULT NULL,
  `gia_ban` decimal(12,2) NOT NULL DEFAULT 0.00,
  `so_luong` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `trang_thai` varchar(20) NOT NULL DEFAULT 'active',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `san_pham`
--

INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ten_san_pham`, `mo_ta`, `gia_ban`, `so_luong`, `trang_thai`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(1, 1, 'Intel Core i5-12400F', 'Bo vi xu ly Intel Core i5-12400F co 6 nhan 12 luong, phu hop cho gaming, hoc tap, lap trinh va lam viec da nhiem. CPU hau to F khong tich hop do hoa, can su dung card man hinh roi.', 3290000.00, 8, 'active', '2026-10-31 04:18:50', '2026-12-08 15:22:01'),
(2, 2, 'Kingston Fury Beast 16GB DDR4 3200MHz', 'Bo nho RAM Kingston Fury Beast dung luong 16GB, chuan DDR4, toc do 3200MHz. Phu hop nang cap may tinh hoc tap, van phong, gaming va da nhiem. Can kiem tra bo mach chu va CPU co ho tro DDR4 hay khong.', 890000.00, 23, 'active', '2026-10-31 04:18:50', '2026-12-08 15:12:34'),
(3, 3, 'ASUS Dual GeForce RTX 4060 8GB', 'Card do hoa ASUS Dual GeForce RTX 4060 voi 8GB bo nho GDDR6, phu hop cho choi game Full HD, hoc tap va cac cong viec xu ly do hoa. Thiet ke hai quat giup tan nhiet trong qua trinh hoat dong.', 7890000.00, 8, 'active', '2026-10-31 04:18:50', '2026-12-08 15:21:56'),
(4, 4, 'MSI PRO B760M-A WIFI DDR4', 'Bo mach chu MSI PRO B760M-A WIFI DDR4 su dung chipset Intel B760, socket LGA1700 va kich thuoc Micro-ATX. San pham tich hop Wi-Fi, phu hop xay dung may tinh hoc tap, lam viec va gaming. Kiem tra kha nang tuong thich CPU va RAM truoc khi mua.', 3290000.00, 10, 'active', '2026-10-31 04:18:50', '2026-12-08 15:12:34'),
(5, 5, 'Samsung 990 EVO 1TB NVMe', 'O cung SSD Samsung 990 EVO dung luong 1TB, giao tiep NVMe M.2. Phu hop cai dat he dieu hanh, phan mem, luu tru tai lieu va tro choi. Vui long kiem tra khe M.2 va chuan giao tiep duoc bo mach chu ho tro.', 2190000.00, 18, 'active', '2026-10-31 04:18:50', '2026-12-08 15:21:55'),
(6, 6, 'Corsair CV650 650W 80 Plus Bronze', 'Bo nguon Corsair CV650 cong suat 650W, chung nhan 80 Plus Bronze. Phu hop voi nhieu cau hinh may tinh pho thong va gaming tam trung. Can tinh toan cong suat tieu thu cua toan bo linh kien de chon nguon phu hop.', 1390000.00, 12, 'active', '2026-10-31 04:18:50', '2026-12-08 15:12:34'),
(7, 7, 'Logitech G102 LIGHTSYNC', 'Chuot Logitech G102 LIGHTSYNC ket noi USB co day, thiet ke gon gang phuc vu hoc tap, lam viec va choi game. He thong den LIGHTSYNC RGB va cac nut bam co the tuy chinh bang phan mem ho tro.', 399000.00, 28, 'active', '2026-10-31 04:18:50', '2026-12-08 15:12:34'),
(17, 1, 'AMD Ryzen 5 5600', 'Bo vi xu ly AMD Ryzen 5 5600, 6 nhan 12 luong, socket AM4, phu hop cho gaming, hoc tap va lam viec.', 2390000.00, 10, 'active', '2026-11-10 06:59:50', '2026-12-08 15:12:34'),
(18, 1, 'Intel Core i7-12700F', 'Bo vi xu ly Intel Core i7-12700F, 12 nhan 20 luong, socket LGA1700, phu hop gaming va da nhiem.', 6290000.00, 5, 'active', '2026-11-10 06:59:50', '2026-12-07 02:38:34'),
(19, 2, 'Corsair Vengeance LPX 16GB DDR4 3200MHz', 'Bo nho RAM Corsair Vengeance LPX dung luong 16GB, chuan DDR4, toc do 3200MHz.', 950000.00, 15, 'active', '2026-11-10 06:59:50', '2026-12-24 03:25:51'),
(20, 2, 'Kingston Fury Beast 32GB DDR5 5600MHz', 'Bo nho RAM Kingston Fury Beast dung luong 32GB, chuan DDR5, toc do 5600MHz.', 2590000.00, 6, 'active', '2026-11-10 06:59:50', '2026-12-08 15:12:34'),
(21, 3, 'Gigabyte GeForce RTX 3060 12GB', 'Card do hoa Gigabyte GeForce RTX 3060 voi 12GB GDDR6, phu hop gaming va xu ly do hoa.', 6990000.00, 3, 'active', '2026-11-10 06:59:50', '2026-12-08 15:12:34'),
(22, 3, 'MSI GeForce RTX 4060 Ventus 2X 8GB', 'Card do hoa MSI GeForce RTX 4060 Ventus 2X voi 8GB GDDR6, ho tro DLSS 3 va Ray Tracing.', 8390000.00, 4, 'inactive', '2026-11-10 06:59:50', '2026-12-11 12:56:32'),
(23, 4, 'ASUS PRIME B760M-A WIFI DDR4', 'Bo mach chu Intel B760, socket LGA1700, ho tro RAM DDR4 va ket noi Wi-Fi.', 3590000.00, 5, 'active', '2026-11-10 06:59:50', '2026-12-08 15:12:34'),
(24, 4, 'Gigabyte B550M DS3H', 'Bo mach chu AMD B550, socket AM4, kich thuoc Micro-ATX, ho tro RAM DDR4.', 2290000.00, 7, 'active', '2026-11-10 06:59:50', '2026-12-08 15:12:34'),
(25, 5, 'WD Blue SN580 1TB NVMe', 'O cung SSD WD Blue SN580 dung luong 1TB, giao tiep M.2 NVMe, phu hop cai dat he dieu hanh va luu tru.', 1890000.00, 9, 'active', '2026-11-10 06:59:50', '2026-12-08 15:12:34'),
(26, 5, 'Seagate Barracuda 2TB', 'O cung HDD Seagate Barracuda dung luong 2TB, giao tiep SATA, phu hop luu tru du lieu.', 1690000.00, 8, 'active', '2026-11-10 06:59:50', '2026-12-08 15:12:34'),
(27, 6, 'Cooler Master MWE 650 Bronze V2', 'Bo nguon Cooler Master cong suat 650W, chung nhan 80 Plus Bronze.', 1490000.00, 6, 'active', '2026-11-10 06:59:50', '2026-12-08 15:12:34'),
(28, 7, 'Logitech G213 Prodigy', 'Ban phim Logitech G213 Prodigy co den RGB, phu hop hoc tap, lam viec va gaming.', 1090000.00, 8, 'active', '2026-11-10 06:59:50', '2026-12-08 15:12:34'),
(29, 7, 'HyperX Cloud Stinger 2', 'Tai nghe gaming HyperX Cloud Stinger 2, micro tich hop va ket noi day.', 1290000.00, 6, 'active', '2026-11-10 06:59:50', '2026-12-08 15:12:34'),
(30, 7, 'Kingston DataTraveler Exodia 128GB', 'USB Kingston DataTraveler Exodia dung luong 128GB, dung de luu tru va sao chep du lieu.', 250000.00, 18, 'active', '2026-11-10 06:59:50', '2026-12-08 15:12:34'),
(31, 7, 'Logitech K120 USB', 'Ban phim Logitech K120 ket noi USB, thiet ke don gian phuc vu hoc tap va van phong.', 220000.00, 13, 'active', '2026-11-10 06:59:50', '2026-12-08 15:12:34'),
(32, 8, 'LG UltraGear 24GN65R-B 24\" IPS 144Hz 1ms', 'Màn hình gaming LG 24 inch Full HD tấm nền IPS, tần số quét 144Hz, 1ms GtG, hỗ trợ FreeSync Premium.', 3990000.00, 12, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(33, 8, 'ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz', 'Màn hình ASUS 27 inch QHD 2560x1440, 165Hz, G-Sync Compatible, HDR10.', 7490000.00, 6, 'active', '2026-12-08 12:19:33', '2026-12-08 15:22:18'),
(34, 8, 'Dell UltraSharp U2422H 24\" Full HD IPS', 'Màn hình văn phòng và đồ họa Dell UltraSharp viền siêu mỏng, chuẩn màu 100% sRGB.', 5890000.00, 3, 'active', '2026-12-08 12:19:33', '2026-12-08 12:19:33'),
(35, 8, 'Samsung Odyssey G5 27\" Cong 2K 144Hz', 'Màn hình cong 1000R Samsung 27 inch độ phân giải 2K QHD, tần số quét 144Hz.', 6490000.00, 8, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(36, 1, 'AMD Ryzen 7 7800X3D (8 nhân 16 luồng)', 'CPU gaming hàng đầu từ AMD với công nghệ 3D V-Cache, socket AM5, xung nhịp tối đa 5.0GHz.', 10490000.00, 5, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(37, 1, 'Intel Core i5-14400F (10 nhân 16 luồng)', 'CPU Intel thế hệ 14 socket LGA 1700, 10 nhân 16 luồng, hiệu năng tối ưu cho gaming và làm việc.', 5290000.00, 14, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(38, 3, 'Gigabyte GeForce RTX 4070 WINDFORCE OC 12GB', 'Card đồ họa Gigabyte 3 quạt tản nhiệt, 12GB GDDR6X, hỗ trợ DLSS 3 và Ray Tracing.', 16490000.00, 4, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(39, 3, 'MSI Radeon RX 7600 MECH 2X CLASSIC 8G', 'Card đồ họa AMD Radeon RX 7600 từ MSI, 8GB GDDR6, chiến mượt game Full HD.', 7590000.00, 2, 'active', '2026-12-08 12:19:33', '2026-12-24 03:57:44'),
(40, 3, 'ASUS ROG Strix GeForce RTX 4070 Ti SUPER 16GB', 'Card đồ họa cao cấp ASUS ROG Strix, 16GB GDDR6X, thiết kế tản nhiệt hầm hố.', 24990000.00, 45, 'active', '2026-12-08 12:19:33', '2026-12-08 14:41:21'),
(41, 2, 'G.Skill Trident Z5 RGB 32GB (2x16GB) DDR5 6000MHz', 'RAM DDR5 cao cấp G.Skill với LED RGB, bus 6000MHz tối ưu cho Intel Gen 13/14 và AMD AM5.', 3490000.00, 11, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(42, 2, 'TeamGroup T-Force Delta RGB 16GB (2x8GB) DDR4 3600MHz', 'RAM gaming TeamGroup tản nhiệt nhôm kèm LED RGB đồng bộ mainboard.', 1290000.00, 15, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(43, 4, 'Gigabyte B650M AORUS ELITE AX (AM5)', 'Bo mạch chủ Gigabyte socket AM5 hỗ trợ RAM DDR5, tích hợp Wi-Fi 6E và 2 khe M.2 PCIe 4.0.', 4890000.00, 7, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(44, 4, 'ASUS TUF GAMING Z790-PLUS WIFI (LGA 1700)', 'Mainboard ASUS Z790 chuẩn ATX, VRM 16+1 pha, hỗ trợ DDR5 và PCIe 5.0.', 6990000.00, 3, 'active', '2026-12-08 12:19:33', '2026-12-08 12:19:33'),
(45, 5, 'WD Black SN850X 1TB NVMe PCIe Gen4', 'Ổ cứng SSD NVMe tốc độ đọc lên tới 7300MB/s từ Western Digital cho PC gaming và PS5.', 2490000.00, 9, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(46, 5, 'Kingston NV2 500GB M.2 PCIe Gen4 NVMe', 'SSD Kingston NV2 500GB giá tốt, tốc độ đọc 3500MB/s phù hợp nâng cấp laptop và PC.', 990000.00, 20, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(47, 6, 'Cooler Master MWE 750 Bronze V2 750W 80 Plus Bronze', 'Nguồn máy tính Cooler Master công suất 750W, dây đen dẹt, tụ Nhật bền bỉ.', 1790000.00, 10, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(48, 6, 'Seasonic Focus GX-850 850W 80 Plus Gold Full Modular', 'Nguồn cao cấp Seasonic 850W chuẩn 80 Plus Gold, thiết kế Full Modular dễ đi dây.', 3490000.00, 40, 'inactive', '2026-12-08 12:19:33', '2026-12-24 03:21:58'),
(49, 9, 'Keychron K2 V2 Nhôm RGB Hotswap (Brown Switch)', 'Bàn phím cơ không dây Keychron K2 layout 75%, khung nhôm, hỗ trợ Mac/Windows.', 2190000.00, 9, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(50, 9, 'Akko 3087S RGB World Tour Tokyo (Akko CS Switch)', 'Bàn phím cơ Akko TKL 87 phím, keycap PBT Dye-Sub, đèn nền RGB.', 1590000.00, 5, 'active', '2026-12-08 12:19:33', '2026-12-08 15:39:48'),
(51, 9, 'Razer BlackWidow V3 Tenkeyless (Green Switch)', 'Bàn phím cơ gaming Razer TKL nhỏ gọn, switch Razer Green phản hồi xúc giác.', 2490000.00, 3, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(52, 10, 'Logitech G Pro X Superlight Wireless (Đen)', 'Chuột gaming không dây siêu nhẹ 63g, cảm biến HERO 25K, pin 70 giờ.', 2990000.00, 7, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(53, 10, 'Razer DeathAdder V3 Pro Wireless', 'Chuột công thái học không dây Razer, cảm biến Focus Pro 30K, trọng lượng 63g.', 3390000.00, 4, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(54, 11, 'DeepCool AK400 Digital (Màn hình hiển thị nhiệt độ)', 'Tản nhiệt khí CPU DeepCool 4 ống đồng, kèm màn hình LED hiển thị nhiệt độ CPU.', 890000.00, 14, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(55, 11, 'NZXT Kraken 240 RGB (Tản nhiệt nước AIO 240mm)', 'Tản nhiệt nước AIO NZXT 240mm với màn hình LCD trên block nước và 2 quạt RGB.', 3890000.00, 5, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(56, 12, 'NZXT H5 Flow Matte Black (Mid-Tower)', 'Vỏ case NZXT H5 Flow mặt lưới thoáng khí tối đa, kèm quạt nghiêng làm mát GPU.', 2290000.00, 7, 'active', '2026-12-08 12:19:33', '2026-12-10 15:00:07'),
(57, 12, 'Montech Air 903 Max Black (4 quạt ARGB)', 'Case Montech rộng rãi hỗ trợ VGA dài 400mm, gắn sẵn 4 quạt 140mm.', 1690000.00, 11, 'active', '2026-12-08 12:19:33', '2026-12-08 15:12:34'),
(58, 10, 'Chuột Gaming Razer DeathAdder V3', 'Chuột gaming siêu nhẹ 59g, cảm biến quang học Focus Pro 30K DPI, switch quang học thế hệ 3 siêu bền.', 1690000.00, 25, 'active', '2026-12-17 02:42:14', '2026-12-17 02:42:14'),
(59, 10, 'Chuột Không Dây Logitech G304 Lightspeed', 'Chuột không dây Logitech G304 công nghệ Lightspeed độ trễ 1ms, cảm biến HERO 12.000 DPI, pin AA dùng tới 250 giờ.', 790000.00, 40, 'active', '2026-12-17 02:42:14', '2026-12-17 02:42:14'),
(60, 10, 'Chuột Gaming Pulsar X2V2 Mini Wireless', 'Chuột không dây đối xứng siêu nhẹ 51g, cảm biến PAW3395 26.000 DPI, phù hợp cầm Claw và Fingertip.', 2290000.00, 15, 'active', '2026-12-17 02:42:14', '2026-12-17 02:42:14'),
(61, 11, 'Tản Nhiệt Khí Thermalright Peerless Assassin 120 SE', 'Tản nhiệt khí tháp đôi 6 ống đồng, 2 quạt 120mm PWM hiệu năng cao, hỗ trợ Intel LGA1700 và AMD AM5.', 890000.00, 30, 'active', '2026-12-17 02:42:14', '2026-12-17 02:42:14'),
(62, 11, 'Tản Nhiệt Nước AIO DeepCool LS520 SE 240mm', 'Tản nhiệt nước AIO 240mm ARGB, bơm thế hệ 4 tốc độ 3100 RPM làm mát hiệu quả cho CPU Core i7 / Ryzen 7.', 2190000.00, 18, 'active', '2026-12-17 02:42:14', '2026-12-17 02:42:14'),
(63, 12, 'Vỏ Case NZXT H5 Flow Matte Black', 'Vỏ case Mid-Tower mặt lưới thoáng khí tối ưu luồng gió GPU, kính cường lực hông, hỗ trợ mainboard ATX.', 2390000.00, 14, 'active', '2026-12-17 02:42:14', '2026-12-17 02:42:14'),
(64, 12, 'Vỏ Case Montech Air 903 Max Black', 'Vỏ case tặng kèm 4 quạt 140mm (3 quạt ARGB trước + 1 quạt sau), hỗ trợ tản nước 360mm và VGA 400mm.', 1750000.00, 20, 'active', '2026-12-17 02:42:14', '2026-12-17 02:42:14'),
(65, 9, 'Bàn Phím Cơ Keychron K2 Pro QMK/VIA Wireless', 'Bàn phím cơ layout 75% hỗ trợ Bluetooth 5.1 và có dây USB-C, Hotswap, keycap PBT Double-shot.', 2490000.00, 21, 'active', '2026-12-17 02:42:14', '2026-12-24 06:10:09'),
(66, 6, 'Nguồn Máy Tính Corsair RM750e 750W 80 Plus Gold', 'Nguồn Full Modular chuẩn ATX 3.0 / PCIe 5.0 công suất thực 750W, hiệu suất 80 Plus Gold, quạt 120mm êm ái.', 2690000.00, 16, 'active', '2026-12-17 02:42:14', '2026-12-17 02:42:14'),
(67, 7, 'Giá đỡ VGA Cooler Master ELV8 ARGB', 'Giá đỡ VGA chống xệ card màn hình, tích hợp LED ARGB đồng bộ mainboard, chất liệu thép chắc chắn.', 490000.00, 20, 'active', '2026-12-17 02:43:36', '2026-12-17 02:43:36'),
(68, 7, 'Giá đỡ VGA ASUS ROG Herculx Graphics Card Holder', 'Giá đỡ VGA cao cấp ASUS ROG Herculx điều chỉnh độ cao 72-128mm không cần vít, tích hợp thước thủy cân bằng.', 890000.00, 12, 'active', '2026-12-17 02:43:36', '2026-12-17 02:43:36'),
(69, 6, 'Nguồn PSU MSI MAG A650BN 650W 80 Plus Bronze', 'Nguồn PSU công suất thực 650W chuẩn 80 Plus Bronze, ổn định cho cấu hình gaming tầm trung.', 1390000.00, 19, 'active', '2026-12-17 02:45:09', '2026-12-24 08:04:35'),
(70, 5, 'Ổ cứng SSD Samsung 980 PRO 1TB NVMe PCIe 4.0', 'Ổ cứng SSD NVMe tốc độ đọc 7000MB/s, phù hợp dựng phim và chơi game.', 2590000.00, 24, 'active', '2026-12-17 02:45:09', '2026-12-24 08:08:40'),
(71, 5, 'Ổ cứng HDD Seagate Barracuda 2TB 3.5 inch 7200RPM', 'Ổ cứng HDD dung lượng lớn 2TB lưu trữ dữ liệu, phim ảnh và game.', 1590000.00, 30, 'active', '2026-12-17 02:45:09', '2026-12-17 02:45:09'),
(72, 5, 'Thiết bị lưu trữ mạng NAS Synology DS223j 2-Bay', 'Thiết bị NAS lưu trữ đám mây cá nhân 2 khay ổ cứng, sao lưu dữ liệu tự động.', 5290000.00, 0, 'active', '2026-12-17 02:45:09', '2026-12-24 09:33:16'),
(73, 11, 'Quạt Fan Case Thermalright TL-C12C-S ARGB (3 Pack)', 'Bộ 3 quạt Fan Case 120mm LED ARGB êm ái, lưu lượng gió lớn.', 450000.00, 33, 'active', '2026-12-17 02:45:09', '2026-12-24 08:08:40'),
(74, 7, 'Pad Chuột Gaming Logitech G640 Large Cloth', 'Bàn di chuột Pad cỡ lớn bề mặt vải mịn tối ưu cho cảm biến chuột gaming.', 690000.00, 40, 'active', '2026-12-17 02:45:09', '2026-12-17 02:45:09'),
(75, 7, 'Arm Giá Treo Màn Hình Human Motion T6 Pro', 'Arm giá treo màn hình trợ lực piston hỗ trợ màn 17-32 inch, xoay 360 độ.', 990000.00, 18, 'active', '2026-12-17 02:45:09', '2026-12-17 02:45:09'),
(76, 7, 'Tai Nghe Gaming HyperX Cloud II + Ốp Tai Nghe Thay Thế', 'Tai nghe gaming âm thanh vòm 7.1, micro khử ồn, tặng kèm ốp tai nghe êm ái.', 1990000.00, 22, 'active', '2026-12-17 02:45:09', '2026-12-25 11:57:32'),
(77, 7, 'USB Bluetooth 5.3 TP-Link UB500 Plus', 'USB Bluetooth 5.3 kết nối tai nghe, tay cầm chơi game, bàn phím không dây ổn định.', 250000.00, 45, 'active', '2026-12-17 02:45:09', '2026-12-25 12:00:26'),
(78, 7, 'Dây Cáp Mạng & Dây Cáp HDMI 2.1 Ugreen 4K/8K 2M', 'Dây cáp kết nối tốc độ cao bọc dù chống nhiễu, truyền tải hình ảnh sắc nét.', 290000.00, 44, 'active', '2026-12-17 02:45:09', '2026-12-25 12:00:26'),
(79, 7, 'Box Ổ Cứng SSD - HDD M.2 NVMe Ugreen USB-C 10Gbps', 'Box đựng ổ cứng SSD M.2 NVMe vỏ nhôm tản nhiệt, tốc độ truyền 10Gbps.', 490000.00, 0, 'active', '2026-12-17 02:45:09', '2026-12-24 09:33:16');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `thanh_toan`
--

CREATE TABLE `thanh_toan` (
  `ma_thanh_toan` int(10) UNSIGNED NOT NULL,
  `ma_don_hang` int(10) UNSIGNED NOT NULL,
  `phuong_thuc_thanh_toan` varchar(50) NOT NULL,
  `so_tien` decimal(12,2) NOT NULL,
  `trang_thai_thanh_toan` varchar(30) NOT NULL DEFAULT 'pending',
  `ma_giao_dich` varchar(100) DEFAULT NULL,
  `ma_thanh_toan_qr` varchar(64) DEFAULT NULL,
  `ngay_thanh_toan` datetime DEFAULT NULL,
  `ngay_het_han` datetime DEFAULT NULL,
  `du_lieu_phan_hoi` text DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `thanh_toan`
--

INSERT INTO `thanh_toan` (`ma_thanh_toan`, `ma_don_hang`, `phuong_thuc_thanh_toan`, `so_tien`, `trang_thai_thanh_toan`, `ma_giao_dich`, `ma_thanh_toan_qr`, `ngay_thanh_toan`, `ngay_het_han`, `du_lieu_phan_hoi`, `ngay_tao`) VALUES
(1, 19, 'bank_qr', 3540000.00, 'paid', NULL, 'CSORD19', '2026-12-08 22:27:58', '2026-12-07 10:15:55', NULL, '2026-12-07 09:00:55'),
(2, 20, 'bank_qr', 3290000.00, 'paid', NULL, 'CSORD20', '2026-12-08 22:27:58', '2026-12-07 10:28:14', NULL, '2026-12-07 09:13:14'),
(3, 21, 'bank_qr', 3290000.00, 'paid', 'DEMO-21-1796634957', 'CSORD21', '2026-12-07 16:15:57', '2026-12-07 10:30:47', '{\"source\":\"demo_simulation\",\"order_id\":21,\"amount\":3290000,\"confirmed_by_user_id\":1,\"confirmed_at\":\"2026-12-07T10:15:57+01:00\"}', '2026-12-07 09:15:47'),
(4, 22, 'bank_qr', 220000.00, 'paid', NULL, 'CSORD22', '2026-12-08 22:27:58', '2026-12-07 10:32:23', NULL, '2026-12-07 09:17:23'),
(5, 23, 'bank_qr', 250000.00, 'paid', 'DEMO-23-1796635102', 'CSORD23', '2026-12-07 16:18:22', '2026-12-07 10:33:02', '{\"source\":\"demo_simulation\",\"order_id\":23,\"amount\":250000,\"confirmed_by_user_id\":1,\"confirmed_at\":\"2026-12-07T10:18:22+01:00\"}', '2026-12-07 09:18:02'),
(6, 24, 'bank_qr', 3290000.00, 'paid', 'DEMO-24-1796635313', 'CSQR9CE2C747', '2026-12-07 16:21:53', NULL, '{\"source\":\"demo_simulation\",\"order_id\":24,\"payment_code\":\"CSQR9CE2C747\",\"amount\":3290000,\"confirmed_by_user_id\":1,\"confirmed_at\":\"2026-12-07T10:21:53+01:00\"}', '2026-12-07 09:21:53'),
(7, 25, 'bank_qr', 399000.00, 'paid', 'DEMO-25-1796636020', 'CSQR509F88FF', '2026-12-07 16:33:40', NULL, '{\"source\":\"demo_simulation\",\"order_id\":25,\"payment_code\":\"CSQR509F88FF\",\"amount\":399000,\"confirmed_by_user_id\":1,\"confirmed_at\":\"2026-12-07T10:33:40+01:00\"}', '2026-12-07 09:33:40'),
(8, 26, 'cod', 619000.00, 'paid', NULL, 'CSORD26', '2026-12-08 22:27:58', NULL, NULL, '2026-12-08 11:59:56'),
(9, 27, 'bank_qr', 11259000.00, 'paid', NULL, NULL, '2026-12-07 16:25:35', NULL, NULL, '2026-12-08 15:25:35'),
(10, 28, 'cod', 28280000.00, 'paid', NULL, NULL, '2026-12-06 16:25:35', NULL, NULL, '2026-12-08 15:25:35'),
(11, 29, 'bank_qr', 32170000.00, 'paid', NULL, NULL, '2026-12-05 16:25:35', NULL, NULL, '2026-12-08 15:25:35'),
(12, 30, 'cod', 9280000.00, 'paid', NULL, NULL, '2026-12-04 16:25:35', NULL, NULL, '2026-12-08 15:25:35'),
(13, 31, 'bank_qr', 10870000.00, 'paid', NULL, NULL, '2026-12-03 16:25:35', NULL, NULL, '2026-12-08 15:25:35'),
(14, 32, 'cod', 1590000.00, 'paid', NULL, 'CSORD32', '2026-12-24 15:40:38', NULL, NULL, '2026-12-08 15:39:48'),
(15, 33, 'cod', 2290000.00, 'paid', NULL, 'CSORD33', '2026-12-24 15:40:38', NULL, NULL, '2026-12-10 15:00:07'),
(16, 34, 'cod', 2490000.00, 'pending', NULL, 'CSORD34', NULL, NULL, NULL, '2026-12-24 06:10:09'),
(17, 35, 'cod', 989001.00, 'pending', NULL, 'CSORD35', NULL, NULL, NULL, '2026-12-24 06:45:53'),
(18, 36, 'cod', 27430000.00, 'pending', NULL, 'CSORD36', NULL, NULL, NULL, '2026-12-24 08:02:30'),
(19, 37, 'cod', 290000.00, 'pending', NULL, 'CSORD37', NULL, NULL, NULL, '2026-12-24 08:03:40'),
(20, 38, 'cod', 1640000.00, 'paid', NULL, 'CSORD38', '2026-12-24 15:40:38', NULL, NULL, '2026-12-24 08:04:35'),
(21, 39, 'cod', 3490000.00, 'paid', NULL, 'CSORD39', '2026-12-24 15:40:38', NULL, NULL, '2026-12-24 08:08:40'),
(22, 40, 'cod', 250000.00, 'paid', NULL, 'CSORD40', '2026-12-24 15:40:38', NULL, NULL, '2026-12-24 08:12:03'),
(23, 41, 'cod', 250000.00, 'paid', NULL, 'CSORD41', '2026-12-24 15:40:38', NULL, NULL, '2026-12-24 08:15:28'),
(24, 42, 'cod', 490000.00, 'paid', NULL, 'CSORD42', '2026-12-24 15:40:38', NULL, NULL, '2026-12-24 08:16:53'),
(25, 43, 'cod', 250000.00, 'paid', NULL, 'CSORD43', '2026-12-24 15:40:38', NULL, NULL, '2026-12-24 08:26:33'),
(26, 44, 'bank_qr', 250000.00, 'paid', 'DEMO-44-1798100876', 'CSQR44771AFC', '2026-12-24 15:27:56', NULL, '{\"source\":\"demo_simulation\",\"order_id\":44,\"payment_code\":\"CSQR44771AFC\",\"amount\":250000,\"confirmed_by_user_id\":1,\"confirmed_at\":\"2026-12-24T09:27:56+01:00\"}', '2026-12-24 08:27:56'),
(27, 45, 'cod', 5290000.00, 'paid', NULL, 'CSORD45', '2026-12-24 15:40:38', NULL, NULL, '2026-12-24 08:28:26'),
(28, 46, 'bank_qr', 290000.00, 'paid', 'DEMO-46-1798101135', 'CSQRC421F276', '2026-12-24 15:32:15', NULL, '{\"source\":\"demo_simulation\",\"order_id\":46,\"payment_code\":\"CSQRC421F276\",\"amount\":290000,\"confirmed_by_user_id\":1,\"confirmed_at\":\"2026-12-24T09:32:15+01:00\"}', '2026-12-24 08:32:15'),
(29, 47, 'cod', 5070000.00, 'paid', NULL, NULL, '2026-12-24 15:38:54', NULL, NULL, '2026-12-24 08:36:35'),
(30, 48, 'bank_qr', 15560000.00, 'paid', 'SAMPLETX00048', NULL, '2026-12-21 10:15:00', NULL, NULL, '2026-12-24 08:36:35'),
(31, 49, 'bank_qr', 10469000.00, 'paid', 'SAMPLETX00049', NULL, '2026-12-17 11:15:00', NULL, NULL, '2026-12-24 08:36:35'),
(32, 50, 'cod', 25290000.00, 'paid', 'SAMPLETX00050', NULL, '2026-12-10 12:15:00', NULL, NULL, '2026-12-24 08:36:35'),
(33, 51, 'bank_qr', 5070000.00, 'paid', NULL, NULL, '2026-12-24 15:38:54', NULL, NULL, '2026-12-24 08:36:35'),
(34, 52, 'cod', 3670000.00, 'pending', NULL, NULL, NULL, NULL, NULL, '2026-12-24 08:36:35'),
(35, 53, 'bank_qr', 5880000.00, 'paid', 'SAMPLETX00053', NULL, '2026-12-14 15:15:00', NULL, NULL, '2026-12-24 08:36:35'),
(36, 54, 'cod', 17370000.00, 'pending', NULL, NULL, NULL, NULL, NULL, '2026-12-24 08:36:35'),
(37, 55, 'cod', 16980000.00, 'pending', NULL, NULL, NULL, NULL, NULL, '2026-12-24 08:36:35'),
(38, 56, 'bank_qr', 57850000.00, 'paid', 'SAMPLETX00056', NULL, '2026-12-18 10:15:00', NULL, NULL, '2026-12-24 08:36:35'),
(39, 57, 'cod', 11070000.00, 'paid', 'SAMPLETX00057', NULL, '2026-12-03 11:15:00', NULL, NULL, '2026-12-24 08:36:35'),
(40, 58, 'bank_qr', 9480000.00, 'paid', 'SAMPLETX00058', NULL, '2026-12-16 12:15:00', NULL, NULL, '2026-12-24 08:36:35'),
(41, 59, 'bank_qr', 26239000.00, 'paid', 'SAMPLETX00059', NULL, '2026-11-29 13:15:00', NULL, NULL, '2026-12-24 08:36:35'),
(42, 60, 'cod', 3170000.00, 'paid', NULL, NULL, '2026-12-24 15:38:54', NULL, NULL, '2026-12-24 08:36:35'),
(43, 61, 'bank_qr', 3290000.00, 'pending', NULL, NULL, NULL, NULL, NULL, '2026-12-24 08:36:35'),
(44, 62, 'cod', 48790000.00, 'pending', NULL, 'CSORD62', NULL, NULL, NULL, '2026-12-24 09:33:16');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `thong_bao`
--

CREATE TABLE `thong_bao` (
  `ma_thong_bao` int(10) UNSIGNED NOT NULL,
  `ma_nguoi_dung` int(10) UNSIGNED NOT NULL,
  `ma_don_hang` int(10) UNSIGNED DEFAULT NULL,
  `loai_thong_bao` varchar(50) NOT NULL,
  `tieu_de` varchar(200) NOT NULL,
  `noi_dung` varchar(1000) NOT NULL,
  `duong_dan` varchar(255) DEFAULT NULL,
  `da_doc` tinyint(1) NOT NULL DEFAULT 0,
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `thong_bao`
--

INSERT INTO `thong_bao` (`ma_thong_bao`, `ma_nguoi_dung`, `ma_don_hang`, `loai_thong_bao`, `tieu_de`, `noi_dung`, `duong_dan`, `da_doc`, `ngay_tao`) VALUES
(4, 1, 35, 'order_placed', 'Đặt hàng thành công!', 'Đơn hàng #DH00035 của bạn đã được ghi nhận thành công. Cảm ơn bạn đã mua sắm tại Computer Store!', 'my-orders.php', 1, '2026-12-24 13:45:53'),
(5, 1, 35, 'order_status_cancelled', 'Đơn hàng đã bị hủy', 'Đơn hàng #DH00035 đã bị hủy.', 'my-orders.php', 1, '2026-12-24 14:17:25'),
(6, 1, 36, 'order_placed', 'Đặt hàng thành công!', 'Đơn hàng #DH00036 của bạn đã được ghi nhận thành công. Cảm ơn bạn đã mua sắm tại Computer Store!', 'my-orders.php', 1, '2026-12-24 15:02:30'),
(7, 1, 37, 'order_placed', 'Đặt hàng thành công!', 'Đơn hàng #DH00037 của bạn đã được ghi nhận thành công. Cảm ơn bạn đã mua sắm tại Computer Store!', 'my-orders.php', 1, '2026-12-24 15:03:40'),
(8, 1, 37, 'order_status_cancelled', 'Đơn hàng đã bị hủy', 'Đơn hàng #DH00037 đã bị hủy.', 'my-orders.php', 1, '2026-12-24 15:04:05'),
(9, 1, 36, 'order_status_cancelled', 'Đơn hàng đã bị hủy', 'Đơn hàng #DH00036 đã bị hủy.', 'my-orders.php', 1, '2026-12-24 15:04:07'),
(10, 1, 38, 'order_placed', 'Đặt hàng thành công!', 'Đơn hàng #DH00038 của bạn đã được ghi nhận thành công. Cảm ơn bạn đã mua sắm tại Computer Store!', 'my-orders.php', 1, '2026-12-24 15:04:35'),
(11, 1, 39, 'order_placed', 'Đặt hàng thành công!', 'Đơn hàng #DH00039 của bạn đã được ghi nhận thành công. Cảm ơn bạn đã mua sắm tại Computer Store!', 'my-orders.php', 1, '2026-12-24 15:08:40'),
(12, 1, 40, 'order_placed', 'Đặt hàng thành công!', 'Đơn hàng #DH00040 của bạn đã được ghi nhận thành công. Cảm ơn bạn đã mua sắm tại Computer Store!', 'my-orders.php', 1, '2026-12-24 15:12:03'),
(13, 1, 41, 'order_placed', 'Đặt hàng thành công!', 'Đơn hàng #DH00041 của bạn đã được ghi nhận thành công. Cảm ơn bạn đã mua sắm tại Computer Store!', 'my-orders.php', 1, '2026-12-24 15:15:28'),
(14, 1, 42, 'order_placed', 'Đặt hàng thành công!', 'Đơn hàng #DH00042 của bạn đã được ghi nhận thành công. Cảm ơn bạn đã mua sắm tại Computer Store!', 'my-orders.php', 1, '2026-12-24 15:16:53'),
(15, 1, 43, 'order_placed', 'Đặt hàng thành công!', 'Đơn hàng #DH00043 của bạn đã được ghi nhận thành công. Cảm ơn bạn đã mua sắm tại Computer Store!', 'my-orders.php', 1, '2026-12-24 15:26:33'),
(16, 1, 44, 'order_placed', 'Đặt hàng thành công!', 'Đơn hàng #DH00044 của bạn đã được ghi nhận thành công. Cảm ơn bạn đã mua sắm tại Computer Store!', 'my-orders.php', 1, '2026-12-24 15:27:56'),
(17, 1, 45, 'order_placed', 'Đặt hàng thành công!', 'Đơn hàng #DH00045 của bạn đã được ghi nhận thành công. Cảm ơn bạn đã mua sắm tại Computer Store!', 'my-orders.php', 1, '2026-12-24 15:28:26'),
(18, 1, 46, 'order_placed', 'Đặt hàng thành công!', 'Đơn hàng #DH00046 của bạn đã được ghi nhận thành công. Cảm ơn bạn đã mua sắm tại Computer Store!', 'my-orders.php', 1, '2026-12-24 15:32:15'),
(19, 1, 62, 'order_placed', 'Đặt hàng thành công!', 'Đơn hàng #DH00062 của bạn đã được ghi nhận thành công. Cảm ơn bạn đã mua sắm tại Computer Store!', 'my-orders.php', 1, '2026-12-24 16:33:16');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `thong_so_san_pham`
--

CREATE TABLE `thong_so_san_pham` (
  `ma_thong_so` int(10) UNSIGNED NOT NULL,
  `ma_san_pham` int(10) UNSIGNED NOT NULL,
  `ten_thong_so` varchar(150) NOT NULL,
  `gia_tri_thong_so` text NOT NULL,
  `thu_tu_hien_thi` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `thong_so_san_pham`
--

INSERT INTO `thong_so_san_pham` (`ma_thong_so`, `ma_san_pham`, `ten_thong_so`, `gia_tri_thong_so`, `thu_tu_hien_thi`) VALUES
(1569, 1, 'Hãng sản xuất', 'Intel', 1),
(1570, 1, 'Dòng sản phẩm', 'Core i5 (Thế hệ 12 - Alder Lake)', 2),
(1571, 1, 'Socket', 'LGA 1700', 3),
(1572, 1, 'Số nhân / Số luồng', '6 nhân (6P) / 12 luồng', 4),
(1573, 1, 'Xung nhịp cơ bản', '2.50 GHz', 5),
(1574, 1, 'Xung nhịp tối đa', '4.40 GHz', 6),
(1575, 1, 'Bộ nhớ đệm', '18 MB Intel Smart Cache', 7),
(1576, 1, 'TDP / Công suất cơ bản', '65 W (Max Turbo: 117 W)', 8),
(1577, 1, 'Tiến trình sản xuất', 'Intel 7 (10 nm)', 9),
(1578, 1, 'Hỗ trợ RAM', 'DDR5-4800 / DDR4-3200 (tối đa 128 GB)', 10),
(1579, 1, 'GPU tích hợp', 'Không có (dòng F cần card đồ họa rời)', 11),
(1580, 1, 'Chuẩn PCIe hỗ trợ', 'PCIe 5.0 & 4.0 (20 lanes)', 12),
(1581, 2, 'Hãng sản xuất', 'Kingston', 1),
(1582, 2, 'Dung lượng', '16 GB', 2),
(1583, 2, 'Loại DDR', 'DDR4', 3),
(1584, 2, 'Bus RAM', '3200 MT/s (3200 MHz)', 4),
(1585, 2, 'Số thanh', '1 thanh (1x16 GB)', 5),
(1586, 2, 'Độ trễ CAS', 'CL16', 6),
(1587, 2, 'Điện áp', '1.35 V', 7),
(1588, 2, 'Tản nhiệt', 'Tản nhiệt nhôm low-profile', 8),
(1589, 2, 'Chuẩn tương thích', 'DIMM (Desktop), hỗ trợ Intel XMP 2.0', 9),
(1590, 3, 'Hãng sản xuất', 'ASUS', 1),
(1591, 3, 'GPU', 'NVIDIA GeForce RTX 4060', 2),
(1592, 3, 'Dung lượng VRAM', '8 GB', 3),
(1593, 3, 'Loại bộ nhớ', 'GDDR6', 4),
(1594, 3, 'Bus bộ nhớ', '128-bit', 5),
(1595, 3, 'Xung nhịp', 'Boost: 2490 MHz (OC Mode) / 2460 MHz (Default)', 6),
(1596, 3, 'Chuẩn PCIe', 'PCIe 4.0 x8', 7),
(1597, 3, 'Cổng xuất hình', '1x HDMI 2.1a, 3x DisplayPort 1.4a', 8),
(1598, 3, 'Nguồn khuyến nghị', '550 W', 9),
(1599, 3, 'Đầu nguồn phụ', '1x 8-pin', 10),
(1600, 3, 'Kích thước card', '227.2 x 123.24 x 49.6 mm', 11),
(1601, 4, 'Hãng sản xuất', 'MSI', 1),
(1602, 4, 'Model', 'PRO B760M-A WIFI DDR4', 2),
(1603, 4, 'Socket CPU', 'LGA 1700 (Intel thế hệ 12 / 13 / 14)', 3),
(1604, 4, 'Chipset', 'Intel B760', 4),
(1605, 4, 'Kích thước bo mạch', 'Micro-ATX (243.84 x 243.84 mm)', 5),
(1606, 4, 'Chuẩn RAM', 'DDR4', 6),
(1607, 4, 'Dung lượng RAM tối đa', '128 GB (hỗ trợ đến 5333+ MT/s OC)', 7),
(1608, 4, 'Số khe RAM', '4 khe DIMM', 8),
(1609, 4, 'Khe PCIe', '2x PCIe x16 (1x PCIe 4.0 x16, 1x PCIe 4.0 x4), 1x PCIe 3.0 x1', 9),
(1610, 4, 'Khe M.2', '2x M.2 PCIe 4.0 x4', 10),
(1611, 4, 'Cổng SATA', '4x SATA 6 Gb/s', 11),
(1612, 4, 'Kết nối mạng LAN', 'Realtek 2.5 Gbps LAN', 12),
(1613, 4, 'Wi-Fi & Bluetooth', 'Wi-Fi 6E & Bluetooth 5.3', 13),
(1614, 5, 'Hãng sản xuất', 'Samsung', 1),
(1615, 5, 'Loại ổ cứng', 'SSD', 2),
(1616, 5, 'Dung lượng', '1 TB', 3),
(1617, 5, 'Chuẩn giao tiếp', 'PCIe 4.0 x4 / PCIe 5.0 x2 NVMe 2.0', 4),
(1618, 5, 'Form factor', 'M.2 2280', 5),
(1619, 5, 'Tốc độ đọc', 'Tối đa 5,000 MB/s', 6),
(1620, 5, 'Tốc độ ghi', 'Tối đa 4,200 MB/s', 7),
(1621, 5, 'Loại NAND', 'Samsung V-NAND TLC', 8),
(1622, 5, 'TBW', '600 TBW', 9),
(1623, 6, 'Hãng sản xuất', 'Corsair', 1),
(1624, 6, 'Công suất', '650 W', 2),
(1625, 6, 'Chứng nhận hiệu suất', '80 Plus Bronze', 3),
(1626, 6, 'Chuẩn ATX', 'ATX 12V v2.4', 4),
(1627, 6, 'Thiết kế dây', 'Dây liền (Non-Modular)', 5),
(1628, 6, 'Quạt làm mát', '120 mm Low-Noise', 6),
(1629, 6, 'Kích thước', '150 x 86 x 125 mm', 7),
(1630, 6, 'Cơ chế bảo vệ', 'OVP, UVP, SCP, OTP, OPP', 8),
(1631, 7, 'Hãng sản xuất', 'Logitech G', 1),
(1632, 7, 'Loại sản phẩm', 'Chuột gaming có dây', 2),
(1633, 7, 'Kiểu kết nối', 'Có dây USB', 3),
(1634, 7, 'Cảm biến', 'Cảm biến quang học chơi game (200 – 8,000 DPI)', 4),
(1635, 7, 'DPI', '200 – 8,000 DPI', 5),
(1636, 7, 'Số nút', '6 nút lập trình', 6),
(1637, 7, 'Polling rate', '1000 Hz (1 ms)', 7),
(1638, 7, 'Trọng lượng', '85 g (chỉ chuột)', 8),
(1639, 7, 'Đèn nền', 'LIGHTSYNC RGB', 9),
(1640, 17, 'Hãng sản xuất', 'AMD', 1),
(1641, 17, 'Dòng sản phẩm', 'Ryzen 5 5000 Series (Vermeer - Zen 3)', 2),
(1642, 17, 'Socket', 'AM4', 3),
(1643, 17, 'Số nhân / Số luồng', '6 nhân / 12 luồng', 4),
(1644, 17, 'Xung nhịp cơ bản', '3.50 GHz', 5),
(1645, 17, 'Xung nhịp tối đa', '4.40 GHz', 6),
(1646, 17, 'Bộ nhớ đệm', '32 MB L3 (3 MB L2)', 7),
(1647, 17, 'TDP / Công suất cơ bản', '65 W', 8),
(1648, 17, 'Tiến trình sản xuất', 'TSMC 7 nm FinFET', 9),
(1649, 17, 'Hỗ trợ RAM', 'DDR4-3200 (Dual Channel)', 10),
(1650, 17, 'GPU tích hợp', 'Không có (cần card đồ họa rời)', 11),
(1651, 17, 'Chuẩn PCIe hỗ trợ', 'PCIe 4.0', 12),
(1652, 18, 'Hãng sản xuất', 'Intel', 1),
(1653, 18, 'Dòng sản phẩm', 'Core i7 (Thế hệ 12 - Alder Lake)', 2),
(1654, 18, 'Socket', 'LGA 1700', 3),
(1655, 18, 'Số nhân / Số luồng', '12 nhân (8P + 4E) / 20 luồng', 4),
(1656, 18, 'Xung nhịp cơ bản', '2.10 GHz (P-core) / 1.60 GHz (E-core)', 5),
(1657, 18, 'Xung nhịp tối đa', '4.90 GHz (P-core) / 3.60 GHz (E-core)', 6),
(1658, 18, 'Bộ nhớ đệm', '25 MB Intel Smart Cache', 7),
(1659, 18, 'TDP / Công suất cơ bản', '65 W (Max Turbo: 180 W)', 8),
(1660, 18, 'Tiến trình sản xuất', 'Intel 7 (10 nm)', 9),
(1661, 18, 'Hỗ trợ RAM', 'DDR5-4800 / DDR4-3200 (tối đa 128 GB)', 10),
(1662, 18, 'GPU tích hợp', 'Không có (dòng F cần card đồ họa rời)', 11),
(1663, 18, 'Chuẩn PCIe hỗ trợ', 'PCIe 5.0 & 4.0 (20 lanes)', 12),
(1664, 19, 'Hãng sản xuất', 'Corsair', 1),
(1665, 19, 'Dung lượng', '16 GB', 2),
(1666, 19, 'Loại DDR', 'DDR4', 3),
(1667, 19, 'Bus RAM', '3200 MT/s (3200 MHz)', 4),
(1668, 19, 'Số thanh', '1 thanh (1x16 GB)', 5),
(1669, 19, 'Độ trễ CAS', 'CL16', 6),
(1670, 19, 'Điện áp', '1.35 V', 7),
(1671, 19, 'Tản nhiệt', 'Tản nhiệt nhôm Anodized low-profile', 8),
(1672, 19, 'Chuẩn tương thích', 'DIMM (Desktop), hỗ trợ Intel XMP 2.0', 9),
(1673, 20, 'Hãng sản xuất', 'Kingston', 1),
(1674, 20, 'Dung lượng', '32 GB', 2),
(1675, 20, 'Loại DDR', 'DDR5', 3),
(1676, 20, 'Bus RAM', '5600 MT/s (5600 MHz)', 4),
(1677, 20, 'Số thanh', '2 thanh (2x16 GB)', 5),
(1678, 20, 'Độ trễ CAS', 'CL40', 6),
(1679, 20, 'Điện áp', '1.25 V', 7),
(1680, 20, 'Tản nhiệt', 'Tản nhiệt nhôm low-profile', 8),
(1681, 20, 'Chuẩn tương thích', 'DIMM (Desktop), hỗ trợ Intel XMP 3.0', 9),
(1682, 21, 'Hãng sản xuất', 'Gigabyte', 1),
(1683, 21, 'GPU', 'NVIDIA GeForce RTX 3060', 2),
(1684, 21, 'Dung lượng VRAM', '12 GB', 3),
(1685, 21, 'Loại bộ nhớ', 'GDDR6', 4),
(1686, 21, 'Bus bộ nhớ', '192-bit', 5),
(1687, 21, 'Xung nhịp', 'Boost: 1777 MHz (tham chiếu NVIDIA)', 6),
(1688, 21, 'Chuẩn PCIe', 'PCIe 4.0 x16', 7),
(1689, 21, 'Cổng xuất hình', '2x HDMI 2.1, 2x DisplayPort 1.4a', 8),
(1690, 21, 'Công suất tiêu thụ', '170 W', 9),
(1691, 21, 'Nguồn khuyến nghị', '550 W', 10),
(1692, 21, 'Đầu nguồn phụ', '1x 8-pin', 11),
(1693, 22, 'Hãng sản xuất', 'MSI', 1),
(1694, 22, 'GPU', 'NVIDIA GeForce RTX 4060', 2),
(1695, 22, 'Dung lượng VRAM', '8 GB', 3),
(1696, 22, 'Loại bộ nhớ', 'GDDR6', 4),
(1697, 22, 'Bus bộ nhớ', '128-bit', 5),
(1698, 22, 'Xung nhịp', 'Boost: 2490 MHz (OC) / 2460 MHz (Default)', 6),
(1699, 22, 'Chuẩn PCIe', 'PCIe 4.0 x8', 7),
(1700, 22, 'Cổng xuất hình', '3x DisplayPort 1.4a, 1x HDMI 2.1a', 8),
(1701, 22, 'Công suất tiêu thụ', '115 W', 9),
(1702, 22, 'Nguồn khuyến nghị', '550 W', 10),
(1703, 22, 'Kích thước card', '199 x 120 x 41 mm', 11),
(1704, 23, 'Hãng sản xuất', 'ASUS', 1),
(1705, 23, 'Model', 'PRIME B760M-A WIFI D4', 2),
(1706, 23, 'Socket CPU', 'LGA 1700 (Intel thế hệ 12 / 13 / 14)', 3),
(1707, 23, 'Chipset', 'Intel B760', 4),
(1708, 23, 'Kích thước bo mạch', 'Micro-ATX (244 x 244 mm)', 5),
(1709, 23, 'Chuẩn RAM', 'DDR4', 6),
(1710, 23, 'Dung lượng RAM tối đa', '128 GB (hỗ trợ đến 5333 MT/s OC)', 7),
(1711, 23, 'Số khe RAM', '4 khe DIMM', 8),
(1712, 23, 'Khe PCIe', '3x PCIe 4.0 x16 (x16, x4, x1 mode)', 9),
(1713, 23, 'Khe M.2', '2x M.2 PCIe 4.0 x4', 10),
(1714, 23, 'Cổng SATA', '4x SATA 6 Gb/s', 11),
(1715, 23, 'Kết nối mạng LAN', 'Realtek 2.5 Gbps Ethernet', 12),
(1716, 23, 'Wi-Fi & Bluetooth', 'Wi-Fi 6 & Bluetooth 5.2', 13),
(1717, 24, 'Hãng sản xuất', 'Gigabyte', 1),
(1718, 24, 'Model', 'B550M DS3H', 2),
(1719, 24, 'Socket CPU', 'AM4 (AMD Ryzen 3000 / 4000 G / 5000 Series)', 3),
(1720, 24, 'Chipset', 'AMD B550', 4),
(1721, 24, 'Kích thước bo mạch', 'Micro-ATX (244 x 244 mm)', 5),
(1722, 24, 'Chuẩn RAM', 'DDR4', 6),
(1723, 24, 'Dung lượng RAM tối đa', '128 GB', 7),
(1724, 24, 'Số khe RAM', '4 khe DIMM', 8),
(1725, 24, 'Khe PCIe', '1x PCIe 4.0 x16, 1x PCIe 3.0 x16 (x4), 1x PCIe 3.0 x1', 9),
(1726, 24, 'Khe M.2', '2x M.2 (1x PCIe 4.0 x4, 1x PCIe 3.0 x2)', 10),
(1727, 24, 'Cổng SATA', '4x SATA 6 Gb/s', 11),
(1728, 24, 'Kết nối mạng LAN', 'Realtek Gigabit LAN', 12),
(1729, 24, 'Wi-Fi & Bluetooth', 'Không tích hợp', 13),
(1730, 25, 'Hãng sản xuất', 'Western Digital (WD)', 1),
(1731, 25, 'Loại ổ cứng', 'SSD', 2),
(1732, 25, 'Dung lượng', '1 TB', 3),
(1733, 25, 'Chuẩn giao tiếp', 'PCIe Gen4 x4 NVMe', 4),
(1734, 25, 'Form factor', 'M.2 2280', 5),
(1735, 25, 'Tốc độ đọc', 'Tối đa 4,150 MB/s', 6),
(1736, 25, 'Tốc độ ghi', 'Tối đa 4,150 MB/s', 7),
(1737, 25, 'TBW', '600 TBW', 8),
(1738, 26, 'Hãng sản xuất', 'Seagate', 1),
(1739, 26, 'Loại ổ cứng', 'HDD', 2),
(1740, 26, 'Model tham chiếu', 'ST2000DM008', 3),
(1741, 26, 'Dung lượng', '2 TB', 4),
(1742, 26, 'Chuẩn giao tiếp', 'SATA III (6 Gb/s)', 5),
(1743, 26, 'Form factor', '3.5 inch', 6),
(1744, 26, 'Tốc độ vòng quay', '7200 RPM', 7),
(1745, 26, 'Cache', '256 MB', 8),
(1746, 27, 'Hãng sản xuất', 'Cooler Master', 1),
(1747, 27, 'Công suất', '650 W', 2),
(1748, 27, 'Chứng nhận hiệu suất', '80 Plus Bronze', 3),
(1749, 27, 'Chuẩn ATX', 'ATX 12V v2.52', 4),
(1750, 27, 'Thiết kế dây', 'Dây liền (Non-Modular)', 5),
(1751, 27, 'Quạt làm mát', '120 mm HDB', 6),
(1752, 27, 'Kích thước', '140 x 150 x 86 mm', 7),
(1753, 27, 'Cơ chế bảo vệ', 'OVP, OPP, OTP, SCP, UVP', 8),
(1754, 28, 'Hãng sản xuất', 'Logitech G', 1),
(1755, 28, 'Loại sản phẩm', 'Bàn phím gaming màng (Membrane)', 2),
(1756, 28, 'Layout', 'Full-size (có cụm phím số)', 3),
(1757, 28, 'Loại switch', 'Mech-Dome (giả cơ)', 4),
(1758, 28, 'Kiểu kết nối', 'Có dây USB', 5),
(1759, 28, 'Đèn nền', 'LIGHTSYNC RGB (5 vùng)', 6),
(1760, 28, 'Kích thước', '452 x 218 x 33 mm', 7),
(1761, 28, 'Trọng lượng', '1000 g', 8),
(1762, 28, 'Tính năng đặc biệt', 'Chống nước tràn (tested 60 ml), đệm kê tay tích hợp', 9),
(1763, 29, 'Hãng sản xuất', 'HyperX', 1),
(1764, 29, 'Kiểu tai nghe', 'Over-ear (Chụp tai)', 2),
(1765, 29, 'Kiểu kết nối', 'Có dây 3.5 mm (4-pole TRRS)', 3),
(1766, 29, 'Kích thước driver', '50 mm Dynamic (Neodymium)', 4),
(1767, 29, 'Dải tần đáp ứng', '10 Hz – 28,000 Hz', 5),
(1768, 29, 'Trở kháng', '32 Ω', 6),
(1769, 29, 'Microphone', 'Microphone xoay tắt tiếng (Bi-directional, khử ồn)', 7),
(1770, 29, 'Trọng lượng', '275 g', 8),
(1771, 29, 'Khả năng tương thích', 'PC, Console, thiết bị có cổng 3.5 mm', 9),
(1772, 30, 'Hãng sản xuất', 'Kingston', 1),
(1773, 30, 'Loại sản phẩm', 'USB Flash Drive', 2),
(1774, 30, 'Dung lượng', '128 GB', 3),
(1775, 30, 'Chuẩn kết nối', 'USB 3.2 Gen 1', 4),
(1776, 30, 'Kích thước', '67.3 x 21.04 x 10.14 mm', 5),
(1777, 30, 'Trọng lượng', '11 g', 6),
(1778, 30, 'Tính năng', 'Thiết kế nắp bảo vệ & vòng móc chìa khóa', 7),
(1779, 31, 'Hãng sản xuất', 'Logitech', 1),
(1780, 31, 'Loại sản phẩm', 'Bàn phím văn phòng có dây', 2),
(1781, 31, 'Layout', 'Full-size (có cụm phím số)', 3),
(1782, 31, 'Loại switch', 'Phím màng tiêu chuẩn (Deep-profile)', 4),
(1783, 31, 'Kiểu kết nối', 'Có dây USB', 5),
(1784, 31, 'Kích thước', '450 x 155 x 23.5 mm', 6),
(1785, 31, 'Trọng lượng', '550 g', 7),
(1786, 31, 'Tính năng đặc biệt', 'Chống nước tràn (spill-resistant), chân nâng nghiêng', 8),
(1787, 32, 'Hãng sản xuất', 'LG', 1),
(1788, 32, 'Kích thước', '23.8 inch', 2),
(1789, 32, 'Độ phân giải', 'Full HD (1920 x 1080)', 3),
(1790, 32, 'Tấm nền', 'IPS', 4),
(1791, 32, 'Tần số quét', '144 Hz', 5),
(1792, 32, 'Thời gian phản hồi', '1 ms (GtG)', 6),
(1793, 32, 'Độ sáng', '300 cd/m²', 7),
(1794, 32, 'Độ tương phản', '1000:1', 8),
(1795, 32, 'Độ phủ màu', 'sRGB 99% (Typ.)', 9),
(1796, 32, 'Cổng kết nối', '1x HDMI, 1x DisplayPort, 1x Headphone Out', 10),
(1797, 32, 'Hỗ trợ đồng bộ hình ảnh', 'AMD FreeSync Premium', 11),
(1798, 33, 'Hãng sản xuất', 'ASUS', 1),
(1799, 33, 'Kích thước', '27 inch', 2),
(1800, 33, 'Độ phân giải', 'WQHD / 2K (2560 x 1440)', 3),
(1801, 33, 'Tấm nền', 'IPS', 4),
(1802, 33, 'Tần số quét', '165 Hz (OC)', 5),
(1803, 33, 'Thời gian phản hồi', '1 ms (MPRT)', 6),
(1804, 33, 'Độ sáng', '350 cd/m²', 7),
(1805, 33, 'Độ tương phản', '1000:1', 8),
(1806, 33, 'Độ phủ màu', 'sRGB 99%', 9),
(1807, 33, 'Cổng kết nối', '2x HDMI 2.0, 1x DisplayPort 1.2, 1x Audio Out', 10),
(1808, 33, 'Hỗ trợ đồng bộ hình ảnh', 'G-SYNC Compatible, Adaptive-Sync, ELMB Sync', 11),
(1809, 34, 'Hãng sản xuất', 'Dell', 1),
(1810, 34, 'Kích thước', '23.8 inch', 2),
(1811, 34, 'Độ phân giải', 'Full HD (1920 x 1080)', 3),
(1812, 34, 'Tấm nền', 'IPS', 4),
(1813, 34, 'Tần số quét', '60 Hz', 5),
(1814, 34, 'Thời gian phản hồi', '5 ms (Fast) / 8 ms (Normal)', 6),
(1815, 34, 'Độ sáng', '250 cd/m²', 7),
(1816, 34, 'Độ tương phản', '1000:1', 8),
(1817, 34, 'Độ phủ màu', '100% sRGB, 100% Rec.709, 85% DCI-P3', 9),
(1818, 34, 'Cổng kết nối', '1x HDMI 1.4, 1x DP 1.4, 1x DP Out, USB-C / USB-A Hub', 10),
(1819, 35, 'Hãng sản xuất', 'Samsung', 1),
(1820, 35, 'Kích thước', '27 inch (Màn cong 1000R)', 2),
(1821, 35, 'Độ phân giải', 'QHD / 2K (2560 x 1440)', 3),
(1822, 35, 'Tấm nền', 'VA', 4),
(1823, 35, 'Tần số quét', '144 Hz', 5),
(1824, 35, 'Thời gian phản hồi', '1 ms (MPRT)', 6),
(1825, 35, 'Độ sáng', '250 cd/m² (Typical)', 7),
(1826, 35, 'Độ tương phản', '2500:1', 8),
(1827, 35, 'Cổng kết nối', '1x HDMI 2.0, 1x DisplayPort 1.2, 1x Headphone', 9),
(1828, 35, 'Hỗ trợ đồng bộ hình ảnh', 'AMD FreeSync Premium', 10),
(1829, 36, 'Hãng sản xuất', 'AMD', 1),
(1830, 36, 'Dòng sản phẩm', 'Ryzen 7 7000X3D Series (Raphael - Zen 4)', 2),
(1831, 36, 'Socket', 'AM5', 3),
(1832, 36, 'Số nhân / Số luồng', '8 nhân / 16 luồng', 4),
(1833, 36, 'Xung nhịp cơ bản', '4.20 GHz', 5),
(1834, 36, 'Xung nhịp tối đa', '5.00 GHz', 6),
(1835, 36, 'Bộ nhớ đệm', '96 MB L3 (3D V-Cache) + 8 MB L2', 7),
(1836, 36, 'TDP / Công suất cơ bản', '120 W', 8),
(1837, 36, 'Tiến trình sản xuất', 'TSMC 5 nm FinFET (CCD) / 6 nm (IOD)', 9),
(1838, 36, 'Hỗ trợ RAM', 'DDR5-5200 (Dual Channel, tối đa 128 GB)', 10),
(1839, 36, 'GPU tích hợp', 'AMD Radeon Graphics (2 CU, 2.2 GHz)', 11),
(1840, 36, 'Chuẩn PCIe hỗ trợ', 'PCIe 5.0', 12),
(1841, 37, 'Hãng sản xuất', 'Intel', 1),
(1842, 37, 'Dòng sản phẩm', 'Core i5 (Thế hệ 14 - Raptor Lake Refresh)', 2),
(1843, 37, 'Socket', 'LGA 1700', 3),
(1844, 37, 'Số nhân / Số luồng', '10 nhân (6P + 4E) / 16 luồng', 4),
(1845, 37, 'Xung nhịp cơ bản', '2.50 GHz (P-core) / 1.80 GHz (E-core)', 5),
(1846, 37, 'Xung nhịp tối đa', '4.70 GHz (P-core) / 3.50 GHz (E-core)', 6),
(1847, 37, 'Bộ nhớ đệm', '20 MB Intel Smart Cache', 7),
(1848, 37, 'TDP / Công suất cơ bản', '65 W (Max Turbo: 148 W)', 8),
(1849, 37, 'Tiến trình sản xuất', 'Intel 7 (10 nm)', 9),
(1850, 37, 'Hỗ trợ RAM', 'DDR5-4800 / DDR4-3200 (tối đa 192 GB)', 10),
(1851, 37, 'GPU tích hợp', 'Không có (dòng F cần card đồ họa rời)', 11),
(1852, 37, 'Chuẩn PCIe hỗ trợ', 'PCIe 5.0 & 4.0 (20 lanes)', 12),
(1853, 38, 'Hãng sản xuất', 'Gigabyte', 1),
(1854, 38, 'GPU', 'NVIDIA GeForce RTX 4070', 2),
(1855, 38, 'Dung lượng VRAM', '12 GB', 3),
(1856, 38, 'Loại bộ nhớ', 'GDDR6X', 4),
(1857, 38, 'Bus bộ nhớ', '192-bit', 5),
(1858, 38, 'Xung nhịp', 'Boost: 2490 MHz (Reference: 2475 MHz)', 6),
(1859, 38, 'Chuẩn PCIe', 'PCIe 4.0 x16', 7),
(1860, 38, 'Cổng xuất hình', '3x DisplayPort 1.4a, 1x HDMI 2.1a', 8),
(1861, 38, 'Công suất tiêu thụ', '200 W', 9),
(1862, 38, 'Nguồn khuyến nghị', '650 W', 10),
(1863, 38, 'Đầu nguồn phụ', '1x 8-pin', 11),
(1864, 38, 'Kích thước card', '261 x 126 x 50 mm', 12),
(1865, 39, 'Hãng sản xuất', 'MSI', 1),
(1866, 39, 'GPU', 'AMD Radeon RX 7600', 2),
(1867, 39, 'Dung lượng VRAM', '8 GB', 3),
(1868, 39, 'Loại bộ nhớ', 'GDDR6', 4),
(1869, 39, 'Bus bộ nhớ', '128-bit', 5),
(1870, 39, 'Xung nhịp', 'Boost: tối đa 2655 MHz / Game: 2250 MHz', 6),
(1871, 39, 'Chuẩn PCIe', 'PCIe 4.0 x8', 7),
(1872, 39, 'Cổng xuất hình', '3x DisplayPort 1.4a, 1x HDMI 2.1', 8),
(1873, 39, 'Công suất tiêu thụ', '165 W', 9),
(1874, 39, 'Nguồn khuyến nghị', '550 W', 10),
(1875, 39, 'Đầu nguồn phụ', '1x 8-pin', 11),
(1876, 39, 'Kích thước card', '235 x 125 x 47 mm', 12),
(1877, 40, 'Hãng sản xuất', 'ASUS', 1),
(1878, 40, 'GPU', 'NVIDIA GeForce RTX 4070 Ti SUPER', 2),
(1879, 40, 'Dung lượng VRAM', '16 GB', 3),
(1880, 40, 'Loại bộ nhớ', 'GDDR6X', 4),
(1881, 40, 'Bus bộ nhớ', '256-bit', 5),
(1882, 40, 'Xung nhịp', 'Boost: 2640 MHz (OC Mode) / 2610 MHz (Default)', 6),
(1883, 40, 'Chuẩn PCIe', 'PCIe 4.0 x16', 7),
(1884, 40, 'Cổng xuất hình', '2x HDMI 2.1a, 3x DisplayPort 1.4a', 8),
(1885, 40, 'Công suất tiêu thụ', '285 W', 9),
(1886, 40, 'Nguồn khuyến nghị', '750 W', 10),
(1887, 40, 'Đầu nguồn phụ', '1x 16-pin (12VHPWR)', 11),
(1888, 40, 'Kích thước card', '336 x 150 x 63 mm', 12),
(1889, 41, 'Hãng sản xuất', 'G.Skill', 1),
(1890, 41, 'Dung lượng', '32 GB', 2),
(1891, 41, 'Loại DDR', 'DDR5', 3),
(1892, 41, 'Bus RAM', '6000 MT/s (6000 MHz)', 4),
(1893, 41, 'Số thanh', '2 thanh (2x16 GB)', 5),
(1894, 41, 'Độ trễ CAS', 'CL36', 6),
(1895, 41, 'Điện áp', '1.35 V', 7),
(1896, 41, 'Tản nhiệt', 'Tản nhiệt nhôm RGB (Trident Z5)', 8),
(1897, 41, 'Chuẩn tương thích', 'DIMM (Desktop), hỗ trợ Intel XMP 3.0', 9),
(1898, 42, 'Hãng sản xuất', 'TeamGroup', 1),
(1899, 42, 'Dung lượng', '16 GB', 2),
(1900, 42, 'Loại DDR', 'DDR4', 3),
(1901, 42, 'Bus RAM', '3600 MT/s (3600 MHz)', 4),
(1902, 42, 'Số thanh', '2 thanh (2x8 GB)', 5),
(1903, 42, 'Độ trễ CAS', 'CL18', 6),
(1904, 42, 'Điện áp', '1.35 V', 7),
(1905, 42, 'Tản nhiệt', 'Tản nhiệt nhôm RGB góc rộng 120°', 8),
(1906, 42, 'Chuẩn tương thích', 'DIMM (Desktop), hỗ trợ Intel XMP 2.0', 9),
(1907, 43, 'Hãng sản xuất', 'Gigabyte', 1),
(1908, 43, 'Model', 'B650M AORUS ELITE AX', 2),
(1909, 43, 'Socket CPU', 'AM5 (AMD Ryzen 7000 / 8000 / 9000 Series)', 3),
(1910, 43, 'Chipset', 'AMD B650', 4),
(1911, 43, 'Kích thước bo mạch', 'Micro-ATX (244 x 244 mm)', 5),
(1912, 43, 'Chuẩn RAM', 'DDR5', 6),
(1913, 43, 'Dung lượng RAM tối đa', '192 GB (hỗ trợ EXPO / XMP)', 7),
(1914, 43, 'Số khe RAM', '4 khe DIMM', 8),
(1915, 43, 'Khe PCIe', '1x PCIe 4.0 x16, 1x PCIe 4.0 x16 (chạy x4)', 9),
(1916, 43, 'Khe M.2', '2x M.2 (1x PCIe 5.0 x4, 1x PCIe 4.0 x4)', 10),
(1917, 43, 'Cổng SATA', '4x SATA 6 Gb/s', 11),
(1918, 43, 'Kết nối mạng LAN', 'Realtek 2.5 Gbps LAN', 12),
(1919, 43, 'Wi-Fi & Bluetooth', 'Wi-Fi 6E & Bluetooth 5.2 / 5.3', 13),
(1920, 44, 'Hãng sản xuất', 'ASUS', 1),
(1921, 44, 'Model', 'TUF GAMING Z790-PLUS WIFI', 2),
(1922, 44, 'Socket CPU', 'LGA 1700 (Intel thế hệ 12 / 13 / 14)', 3),
(1923, 44, 'Chipset', 'Intel Z790', 4),
(1924, 44, 'Kích thước bo mạch', 'ATX (305 x 244 mm)', 5),
(1925, 44, 'Chuẩn RAM', 'DDR5', 6),
(1926, 44, 'Dung lượng RAM tối đa', '192 GB (hỗ trợ đến 7200+ MT/s OC)', 7),
(1927, 44, 'Số khe RAM', '4 khe DIMM', 8),
(1928, 44, 'Khe PCIe', '1x PCIe 5.0 x16, 1x PCIe 4.0 x16 (x4), 1x PCIe 4.0 x4, 2x PCIe 3.0 x1', 9),
(1929, 44, 'Khe M.2', '4x M.2 PCIe 4.0 x4', 10),
(1930, 44, 'Cổng SATA', '4x SATA 6 Gb/s', 11),
(1931, 44, 'Kết nối mạng LAN', 'Intel 2.5 Gbps Ethernet', 12),
(1932, 44, 'Wi-Fi & Bluetooth', 'Wi-Fi 6E & Bluetooth 5.3', 13),
(1933, 45, 'Hãng sản xuất', 'Western Digital (WD)', 1),
(1934, 45, 'Loại ổ cứng', 'SSD', 2),
(1935, 45, 'Dung lượng', '1 TB', 3),
(1936, 45, 'Chuẩn giao tiếp', 'PCIe Gen4 x4 NVMe', 4),
(1937, 45, 'Form factor', 'M.2 2280', 5),
(1938, 45, 'Tốc độ đọc', 'Tối đa 7,300 MB/s', 6),
(1939, 45, 'Tốc độ ghi', 'Tối đa 6,300 MB/s', 7),
(1940, 45, 'TBW', '600 TBW', 8),
(1941, 46, 'Hãng sản xuất', 'Kingston', 1),
(1942, 46, 'Loại ổ cứng', 'SSD', 2),
(1943, 46, 'Dung lượng', '500 GB', 3),
(1944, 46, 'Chuẩn giao tiếp', 'PCIe Gen4 x4 NVMe', 4),
(1945, 46, 'Form factor', 'M.2 2280', 5),
(1946, 46, 'Tốc độ đọc', 'Tối đa 3,500 MB/s', 6),
(1947, 46, 'Tốc độ ghi', 'Tối đa 2,100 MB/s', 7),
(1948, 46, 'TBW', '160 TBW', 8),
(1949, 47, 'Hãng sản xuất', 'Cooler Master', 1),
(1950, 47, 'Công suất', '750 W', 2),
(1951, 47, 'Chứng nhận hiệu suất', '80 Plus Bronze', 3),
(1952, 47, 'Chuẩn ATX', 'ATX 12V v2.52', 4),
(1953, 47, 'Thiết kế dây', 'Dây liền (Non-Modular)', 5),
(1954, 47, 'Quạt làm mát', '120 mm HDB', 6),
(1955, 47, 'Kích thước', '140 x 150 x 86 mm', 7),
(1956, 47, 'Cơ chế bảo vệ', 'OVP, OPP, OTP, SCP, UVP', 8),
(1957, 48, 'Hãng sản xuất', 'Seasonic', 1),
(1958, 48, 'Công suất', '850 W', 2),
(1959, 48, 'Chứng nhận hiệu suất', '80 Plus Gold', 3),
(1960, 48, 'Chuẩn ATX', 'ATX 12V', 4),
(1961, 48, 'Thiết kế dây', 'Full Modular', 5),
(1962, 48, 'Quạt làm mát', '120 mm Fluid Dynamic Bearing (FDB)', 6),
(1963, 48, 'Kích thước', '140 x 150 x 86 mm', 7),
(1964, 48, 'Cơ chế bảo vệ', 'OPP, OVP, UVP, OCP, OTP, SCP', 8),
(1965, 49, 'Hãng sản xuất', 'Keychron', 1),
(1966, 49, 'Layout', '75% Compact (84 phím)', 2),
(1967, 49, 'Loại switch', 'Gateron Brown Switch (Hot-swappable)', 3),
(1968, 49, 'Số phím', '84 phím', 4),
(1969, 49, 'Kiểu kết nối', 'Bluetooth 5.1 & Có dây USB-C', 5),
(1970, 49, 'Đèn nền', 'RGB', 6),
(1971, 49, 'Kích thước', '317 x 129 x 38.5 mm', 7),
(1972, 49, 'Tính năng đặc biệt', 'Khung nhôm, hỗ trợ macOS / Windows, pin 4000 mAh', 8),
(1973, 50, 'Hãng sản xuất', 'Akko', 1),
(1974, 50, 'Layout', 'Tenkeyless (TKL - 87 phím)', 2),
(1975, 50, 'Loại switch', 'Akko CS Switch', 3),
(1976, 50, 'Số phím', '87 phím', 4),
(1977, 50, 'Kiểu kết nối', 'Có dây USB-C tháo rời', 5),
(1978, 50, 'Đèn nền', 'RGB', 6),
(1979, 50, 'Chất liệu keycap', 'PBT Dye-Sub (OEM Profile)', 7),
(1980, 50, 'Tính năng đặc biệt', 'Hot-swappable, N-Key Rollover', 8),
(1981, 51, 'Hãng sản xuất', 'Razer', 1),
(1982, 51, 'Layout', 'Tenkeyless (TKL - 87 phím)', 2),
(1983, 51, 'Loại switch', 'Razer Green Mechanical Switch (Clicky)', 3),
(1984, 51, 'Số phím', '87 phím', 4),
(1985, 51, 'Kiểu kết nối', 'Có dây USB', 5),
(1986, 51, 'Đèn nền', 'Razer Chroma RGB', 6),
(1987, 51, 'Chất liệu keycap', 'ABS', 7),
(1988, 51, 'Tính năng đặc biệt', 'Khung nhôm trên cùng, rãnh đi dây dưới đáy', 8),
(1989, 52, 'Hãng sản xuất', 'Logitech G', 1),
(1990, 52, 'Kiểu kết nối', 'Không dây LIGHTSPEED 2.4 GHz / Có dây USB', 2),
(1991, 52, 'Cảm biến', 'HERO 25K', 3),
(1992, 52, 'DPI', '100 – 25,600 DPI', 4),
(1993, 52, 'Số nút', '5 nút', 5),
(1994, 52, 'Polling rate', '1000 Hz (1 ms)', 6),
(1995, 52, 'Trọng lượng', '< 63 g', 7),
(1996, 52, 'Pin', 'Tối đa ~70 giờ sử dụng liên tục', 8),
(1997, 53, 'Hãng sản xuất', 'Razer', 1),
(1998, 53, 'Kiểu kết nối', 'Không dây Razer HyperSpeed 2.4 GHz / Có dây USB-C', 2),
(1999, 53, 'Cảm biến', 'Razer Focus Pro 30K Optical', 3),
(2000, 53, 'DPI', 'Lên đến 30,000 DPI', 4),
(2001, 53, 'Số nút', '5 nút lập trình', 5),
(2002, 53, 'Polling rate', '1000 Hz (lên đến 4000 Hz với dongle riêng)', 6),
(2003, 53, 'Trọng lượng', '63 g', 7),
(2004, 53, 'Loại switch', 'Razer Optical Mouse Switches Gen-3', 8),
(2005, 53, 'Pin', 'Tối đa ~90 giờ (ở 1000 Hz)', 9),
(2006, 54, 'Hãng sản xuất', 'DeepCool', 1),
(2007, 54, 'Loại tản nhiệt', 'Tản nhiệt khí tháp đơn (màn hình hiển thị nhiệt độ)', 2),
(2008, 54, 'Socket hỗ trợ', 'Intel LGA 1700/1200/115x; AMD AM5/AM4', 3),
(2009, 54, 'Kích thước heatsink', '126 x 97 x 156 mm', 4),
(2010, 54, 'Tốc độ quạt', '500 – 1850 RPM ±10%', 5),
(2011, 54, 'Độ ồn', '≤ 28 dB(A)', 6),
(2012, 54, 'Lưu lượng gió', '68.99 CFM', 7),
(2013, 54, 'Công suất tản nhiệt (TDP)', '220 W', 8),
(2014, 55, 'Hãng sản xuất', 'NZXT', 1),
(2015, 55, 'Loại tản nhiệt', 'Tản nhiệt nước AIO 240 mm (màn hình LCD 1.54\")', 2),
(2016, 55, 'Socket hỗ trợ', 'Intel LGA 1700/1200/115x; AMD AM5/AM4/TR4', 3),
(2017, 55, 'Kích thước radiator', '123 x 275 x 30 mm', 4),
(2018, 55, 'Tốc độ quạt', '500 – 1800 RPM ±300 RPM', 5),
(2019, 55, 'Độ ồn', '33.88 dB(A)', 6),
(2020, 55, 'Lưu lượng gió', '78.86 CFM', 7),
(2021, 56, 'Hãng sản xuất', 'NZXT', 1),
(2022, 56, 'Kích thước case', '464 x 227 x 446 mm (Mid-Tower)', 2),
(2023, 56, 'Form factor mainboard hỗ trợ', 'ATX, Micro-ATX, Mini-ITX', 3),
(2024, 56, 'Kích thước VGA tối đa', '365 mm', 4),
(2025, 56, 'Chiều cao tản CPU tối đa', '165 mm', 5),
(2026, 56, 'Hỗ trợ radiator', 'Trước: tối đa 280 mm; Trên: tối đa 240 mm', 6),
(2027, 56, 'Vị trí quạt', 'Trước: 2x 120/140 mm; Trên: 2x 120 mm; Sau: 1x 120 mm; Đáy: 1x 120 mm', 7),
(2028, 56, 'Cổng kết nối mặt trước', '1x USB 3.2 Gen 1 Type-A, 1x USB 3.2 Gen 2 Type-C, 1x Headset Audio Jack', 8),
(2029, 57, 'Hãng sản xuất', 'Montech', 1),
(2030, 57, 'Kích thước case', '478 x 230 x 493 mm (Mid-Tower)', 2),
(2031, 57, 'Form factor mainboard hỗ trợ', 'E-ATX, ATX, Micro-ATX, Mini-ITX', 3),
(2032, 57, 'Kích thước VGA tối đa', '400 mm', 4),
(2033, 57, 'Chiều cao tản CPU tối đa', '180 mm', 5),
(2034, 57, 'Hỗ trợ radiator', 'Trước / Trên: tối đa 360 mm', 6),
(2035, 57, 'Quạt đi kèm', '4x quạt 140 mm (3x trước ARGB + 1x sau)', 7),
(2036, 57, 'Cổng kết nối mặt trước', '2x USB 3.0, 1x USB Type-C, Audio / Mic', 8),
(2037, 58, 'Hãng sản xuất', 'Razer', 1),
(2038, 58, 'Kiểu kết nối', 'Có dây (Razer Speedflex Cable)', 2),
(2039, 58, 'Cảm biến', 'Razer Focus Pro 30K Optical', 3),
(2040, 58, 'DPI', 'Lên đến 30,000 DPI', 4),
(2041, 58, 'Số nút', '6 nút lập trình', 5),
(2042, 58, 'Polling rate', 'Lên đến 8000 Hz (HyperPolling)', 6),
(2043, 58, 'Trọng lượng', '59 g (không tính dây)', 7),
(2044, 58, 'Loại switch', 'Razer Optical Mouse Switches Gen-3', 8),
(2045, 59, 'Hãng sản xuất', 'Logitech G', 1),
(2046, 59, 'Kiểu kết nối', 'Không dây LIGHTSPEED 2.4 GHz', 2),
(2047, 59, 'Cảm biến', 'HERO', 3),
(2048, 59, 'DPI', '200 – 12,000 DPI', 4),
(2049, 59, 'Số nút', '6 nút lập trình', 5),
(2050, 59, 'Polling rate', '1000 Hz (1 ms)', 6),
(2051, 59, 'Trọng lượng', '99 g', 7),
(2052, 59, 'Pin', '1x pin AA (tối đa ~250 giờ)', 8),
(2053, 60, 'Hãng sản xuất', 'Pulsar', 1),
(2054, 60, 'Kiểu kết nối', 'Không dây 2.4 GHz / Có dây USB-C', 2),
(2055, 60, 'Cảm biến', 'PixArt PAW3395', 3),
(2056, 60, 'DPI', 'Lên đến 26,000 DPI', 4),
(2057, 60, 'Số nút', '5 nút', 5),
(2058, 60, 'Polling rate', '1000 Hz (hỗ trợ 4K với dongle riêng)', 6),
(2059, 60, 'Trọng lượng', '51 g', 7),
(2060, 60, 'Loại switch', 'Optical Switch', 8),
(2061, 61, 'Hãng sản xuất', 'Thermalright', 1),
(2062, 61, 'Loại tản nhiệt', 'Tản nhiệt khí tháp đôi (6 ống đồng 6 mm)', 2),
(2063, 61, 'Socket hỗ trợ', 'Intel LGA 115x/1200/1700/1851; AMD AM4/AM5', 3),
(2064, 61, 'Kích thước heatsink', '125 x 110 x 155 mm', 4),
(2065, 61, 'Tốc độ quạt', '1550 RPM ±10% (2x TL-C12C)', 5),
(2066, 61, 'Độ ồn', '25.6 dB(A)', 6),
(2067, 61, 'Lưu lượng gió', '66.17 CFM (mỗi quạt)', 7),
(2068, 62, 'Hãng sản xuất', 'DeepCool', 1),
(2069, 62, 'Loại tản nhiệt', 'Tản nhiệt nước AIO 240 mm ARGB', 2),
(2070, 62, 'Socket hỗ trợ', 'Intel LGA 2066/2011-v3/2011/1700/1200/115x; AMD AM5/AM4', 3),
(2071, 62, 'Kích thước radiator', '282 x 120 x 27 mm', 4),
(2072, 62, 'Tốc độ quạt', '500 – 2250 RPM ±10%', 5),
(2073, 62, 'Độ ồn', '≤ 32.9 dB(A)', 6),
(2074, 62, 'Lưu lượng gió', '85.85 CFM', 7),
(2075, 63, 'Hãng sản xuất', 'NZXT', 1),
(2076, 63, 'Kích thước case', '464 x 227 x 446 mm (Mid-Tower)', 2),
(2077, 63, 'Form factor mainboard hỗ trợ', 'ATX, Micro-ATX, Mini-ITX', 3),
(2078, 63, 'Kích thước VGA tối đa', '365 mm', 4),
(2079, 63, 'Chiều cao tản CPU tối đa', '165 mm', 5),
(2080, 63, 'Hỗ trợ radiator', 'Trước: tối đa 280 mm; Trên: tối đa 240 mm', 6),
(2081, 63, 'Vị trí quạt', 'Trước: 2x 120/140 mm; Trên: 2x 120 mm; Sau: 1x 120 mm; Đáy: 1x 120 mm', 7),
(2082, 63, 'Cổng kết nối mặt trước', '1x USB 3.2 Gen 1 Type-A, 1x USB 3.2 Gen 2 Type-C, 1x Headset Audio Jack', 8),
(2083, 64, 'Hãng sản xuất', 'Montech', 1),
(2084, 64, 'Kích thước case', '478 x 230 x 493 mm (Mid-Tower)', 2),
(2085, 64, 'Form factor mainboard hỗ trợ', 'E-ATX, ATX, Micro-ATX, Mini-ITX', 3),
(2086, 64, 'Kích thước VGA tối đa', '400 mm', 4),
(2087, 64, 'Chiều cao tản CPU tối đa', '180 mm', 5),
(2088, 64, 'Hỗ trợ radiator', 'Trước / Trên: tối đa 360 mm', 6),
(2089, 64, 'Quạt đi kèm', '4x quạt 140 mm (3x trước ARGB + 1x sau)', 7),
(2090, 64, 'Cổng kết nối mặt trước', '2x USB 3.0, 1x USB Type-C, Audio / Mic', 8),
(2091, 65, 'Hãng sản xuất', 'Keychron', 1),
(2092, 65, 'Layout', '75% Compact (84 phím)', 2),
(2093, 65, 'Loại switch', 'Keychron K Pro Mechanical Switch (Hot-swappable)', 3),
(2094, 65, 'Số phím', '84 phím', 4),
(2095, 65, 'Kiểu kết nối', 'Bluetooth 5.1 & Có dây USB-C', 5),
(2096, 65, 'Đèn nền', 'RGB (South-facing)', 6),
(2097, 65, 'Chất liệu keycap', 'Double-shot PBT (OSA Profile)', 7),
(2098, 65, 'Tính năng đặc biệt', 'Hỗ trợ QMK/VIA, pin 4000 mAh, macOS & Windows', 8),
(2099, 66, 'Hãng sản xuất', 'Corsair', 1),
(2100, 66, 'Công suất', '750 W', 2),
(2101, 66, 'Chứng nhận hiệu suất', '80 Plus Gold', 3),
(2102, 66, 'Chuẩn ATX', 'ATX 3.0', 4),
(2103, 66, 'Chuẩn PCIe', 'PCIe 5.0 (hỗ trợ cáp 12VHPWR)', 5),
(2104, 66, 'Thiết kế dây', 'Full Modular', 6),
(2105, 66, 'Quạt làm mát', '120 mm Rifle Bearing (Zero RPM Mode)', 7),
(2106, 66, 'Kích thước', '140 x 150 x 86 mm', 8),
(2107, 66, 'Cơ chế bảo vệ', 'OVP, UVP, SCP, OTP, OPP', 9),
(2108, 67, 'Hãng sản xuất', 'Cooler Master', 1),
(2109, 67, 'Loại sản phẩm', 'Giá đỡ card đồ họa (VGA Holder)', 2),
(2110, 67, 'Đèn LED', 'Addressable RGB (3-pin 5V ARGB)', 3),
(2111, 67, 'Kích thước', '305 x 52 x 6 mm', 4),
(2112, 67, 'Chất liệu', 'Thép & Nhựa ABS', 5),
(2113, 67, 'Tương thích', 'Hầu hết các loại VGA & case ATX', 6),
(2114, 68, 'Hãng sản xuất', 'ASUS (ROG)', 1),
(2115, 68, 'Loại sản phẩm', 'Giá đỡ card đồ họa (VGA Holder)', 2),
(2116, 68, 'Chiều cao điều chỉnh', '72 – 128 mm', 3),
(2117, 68, 'Đèn LED', 'ARGB (Aura Sync, 3-pin 5V)', 4),
(2118, 68, 'Kích thước', '208 x 71 x 46 mm', 5),
(2119, 68, 'Chất liệu', 'Hợp kim kẽm & Nhựa', 6),
(2120, 68, 'Tính năng', 'Kèm thước thủy cân bằng từ tính, không chiếm khe PCIe', 7),
(2121, 69, 'Hãng sản xuất', 'MSI', 1),
(2122, 69, 'Công suất', '650 W', 2),
(2123, 69, 'Chứng nhận hiệu suất', '80 Plus Bronze', 3),
(2124, 69, 'Chuẩn ATX', 'ATX 12V', 4),
(2125, 69, 'Thiết kế dây', 'Dây liền (Non-Modular)', 5),
(2126, 69, 'Quạt làm mát', '120 mm Low-Noise Sleeve Bearing', 6),
(2127, 69, 'Kích thước', '140 x 150 x 86 mm', 7),
(2128, 69, 'Cơ chế bảo vệ', 'OCP, OVP, OPP, OTP, SCP', 8),
(2129, 70, 'Hãng sản xuất', 'Samsung', 1),
(2130, 70, 'Loại ổ cứng', 'SSD', 2),
(2131, 70, 'Dung lượng', '1 TB', 3),
(2132, 70, 'Chuẩn giao tiếp', 'PCIe Gen4 x4 NVMe 1.3c', 4),
(2133, 70, 'Form factor', 'M.2 2280', 5),
(2134, 70, 'Tốc độ đọc', 'Tối đa 7,000 MB/s', 6),
(2135, 70, 'Tốc độ ghi', 'Tối đa 5,000 MB/s', 7),
(2136, 70, 'Loại NAND', 'Samsung V-NAND 3-bit MLC (TLC)', 8),
(2137, 70, 'Cache / DRAM', '1 GB LPDDR4', 9),
(2138, 70, 'TBW', '600 TBW', 10),
(2139, 71, 'Hãng sản xuất', 'Seagate', 1),
(2140, 71, 'Loại ổ cứng', 'HDD', 2),
(2141, 71, 'Model', 'ST2000DM008', 3),
(2142, 71, 'Dung lượng', '2 TB', 4),
(2143, 71, 'Chuẩn giao tiếp', 'SATA III (6 Gb/s)', 5),
(2144, 71, 'Form factor', '3.5 inch', 6),
(2145, 71, 'Tốc độ vòng quay', '7200 RPM', 7),
(2146, 71, 'Cache', '256 MB', 8),
(2147, 71, 'Tốc độ truyền dữ liệu tối đa', '220 MB/s', 9),
(2148, 72, 'Hãng sản xuất', 'Synology', 1),
(2149, 72, 'Loại thiết bị', 'Thiết bị lưu trữ mạng (NAS)', 2),
(2150, 72, 'Số khay ổ cứng', '2-Bay (hỗ trợ HDD/SSD 3.5\" & 2.5\" SATA)', 3),
(2151, 72, 'CPU', 'Realtek RTD1619B (4 nhân, 1.7 GHz)', 4),
(2152, 72, 'RAM', '1 GB DDR4', 5),
(2153, 72, 'Cổng mạng LAN', '1x RJ-45 1GbE LAN', 6),
(2154, 72, 'Cổng kết nối', '2x USB 3.2 Gen 1', 7),
(2155, 72, 'Kích thước', '165 x 100 x 225.5 mm', 8),
(2156, 72, 'Lưu ý', 'Chưa bao gồm ổ cứng', 9),
(2157, 73, 'Hãng sản xuất', 'Thermalright', 1),
(2158, 73, 'Loại sản phẩm', 'Quạt tản nhiệt case ARGB (Pack 3 quạt)', 2),
(2159, 73, 'Kích thước quạt', '120 x 120 x 25 mm', 3),
(2160, 73, 'Tốc độ quạt', '1550 RPM ±10%', 4),
(2161, 73, 'Độ ồn', '25.6 dB(A)', 5),
(2162, 73, 'Lưu lượng gió', '66.17 CFM (mỗi quạt)', 6),
(2163, 73, 'Đầu nối', '4-pin PWM & 3-pin 5V ARGB', 7),
(2164, 74, 'Hãng sản xuất', 'Logitech G', 1),
(2165, 74, 'Loại sản phẩm', 'Lót chuột (Mouse Pad) vải cỡ lớn', 2),
(2166, 74, 'Kích thước', '460 x 400 x 3 mm', 3),
(2167, 74, 'Bề mặt', 'Vải ma sát trung bình (kiểm soát chính xác)', 4),
(2168, 74, 'Đế', 'Cao su chống trượt', 5),
(2169, 75, 'Hãng sản xuất', 'Human Motion', 1),
(2170, 75, 'Loại sản phẩm', 'Arm giá treo màn hình đơn', 2),
(2171, 75, 'Kích thước màn hình hỗ trợ', '17 – 32 inch', 3),
(2172, 75, 'Tải trọng hỗ trợ', '2 – 9 kg', 4),
(2173, 75, 'Chuẩn VESA', '75 x 75 mm / 100 x 100 mm', 5),
(2174, 75, 'Cơ chế nâng hạ', 'Lò xo trợ lực', 6),
(2175, 75, 'Kiểu lắp đặt', 'Kẹp bàn hoặc khoan lỗ bàn', 7),
(2176, 76, 'Hãng sản xuất', 'HyperX', 1),
(2177, 76, 'Kiểu tai nghe', 'Over-ear (Chụp tai)', 2),
(2178, 76, 'Kiểu kết nối', 'Có dây 3.5 mm / USB Sound Card 7.1', 3),
(2179, 76, 'Kích thước driver', '53 mm Dynamic (Neodymium)', 4),
(2180, 76, 'Dải tần đáp ứng', '15 Hz – 25,000 Hz', 5),
(2181, 76, 'Trở kháng', '60 Ω', 6),
(2182, 76, 'Microphone', 'Microphone tháo rời (khử ồn)', 7),
(2183, 76, 'Trọng lượng', '320 g (kèm micro và dây)', 8),
(2184, 76, 'Phụ kiện kèm theo', 'Ốp tai nghe thay thế (Velour / Giả da)', 9),
(2185, 77, 'Hãng sản xuất', 'TP-Link', 1),
(2186, 77, 'Loại sản phẩm', 'USB Bluetooth Adapter', 2),
(2187, 77, 'Chuẩn Bluetooth', 'Bluetooth 5.3', 3),
(2188, 77, 'Giao tiếp', 'USB Type-A', 4),
(2189, 77, 'Ăng-ten', 'Ăng-ten ngoài xoay đa hướng (tăng phạm vi phủ sóng)', 5),
(2190, 77, 'Hệ điều hành hỗ trợ', 'Windows 11 / 10 / 8.1 / 7', 6),
(2191, 78, 'Hãng sản xuất', 'Ugreen', 1),
(2192, 78, 'Loại sản phẩm', 'Dây cáp HDMI 2.1', 2),
(2193, 78, 'Chiều dài', '2 m', 3),
(2194, 78, 'Độ phân giải hỗ trợ', 'Tối đa 8K @ 60Hz / 4K @ 120Hz', 4),
(2195, 78, 'Băng thông', '48 Gbps', 5),
(2196, 78, 'Tính năng', 'Hỗ trợ HDR, eARC, VRR, ALLM', 6),
(2197, 79, 'Hãng sản xuất', 'Ugreen', 1),
(2198, 79, 'Loại sản phẩm', 'Box ổ cứng SSD M.2', 2),
(2199, 79, 'Giao tiếp ngoài', 'USB-C 3.2 Gen 2 (10 Gbps)', 3),
(2200, 79, 'Chuẩn SSD hỗ trợ', 'M.2 NVMe PCIe (2230 / 2242 / 2260 / 2280)', 4),
(2201, 79, 'Chất liệu', 'Vỏ nhôm tản nhiệt', 5),
(2202, 79, 'Hệ điều hành hỗ trợ', 'Windows / macOS / Linux / Android', 6);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tin_nhan_ho_tro`
--

CREATE TABLE `tin_nhan_ho_tro` (
  `ma_tin_nhan` int(10) UNSIGNED NOT NULL,
  `ma_cuoc_tro_chuyen` int(10) UNSIGNED NOT NULL,
  `loai_nguoi_gui` enum('customer','staff') NOT NULL,
  `ma_nguoi_gui` int(10) UNSIGNED DEFAULT NULL,
  `ten_nguoi_gui` varchar(120) NOT NULL,
  `noi_dung_tin_nhan` text NOT NULL,
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `tin_nhan_ho_tro`
--

INSERT INTO `tin_nhan_ho_tro` (`ma_tin_nhan`, `ma_cuoc_tro_chuyen`, `loai_nguoi_gui`, `ma_nguoi_gui`, `ten_nguoi_gui`, `noi_dung_tin_nhan`, `ngay_tao`) VALUES
(3, 2, 'customer', 1, 'Thị Thu Lan Trần', 'đơn này khi nào thì mới được giao', '2026-12-09 22:14:32'),
(4, 2, 'staff', 2, 'Administrator (ADMIN)', 'còn lâu mới giao', '2026-12-09 22:29:13'),
(5, 2, 'customer', 1, 'Thị Thu Lan Trần', 'oki', '2026-12-09 22:40:04'),
(6, 2, 'customer', 1, 'Thị Thu Lan Trần', 'ừ', '2026-12-09 22:48:32'),
(7, 3, 'customer', 40, 'Trần Thị Thu Lan', 'cái sản phảm cpu có đang giảm giá ko', '2026-12-24 13:04:40'),
(8, 2, 'customer', 1, 'Thị Thu Lan Trần', 'Tôi muốn hỏi về tình trạng đơn hàng #22.', '2026-12-24 13:12:49'),
(9, 2, 'customer', 1, 'Trần Thị Thu Lan', 'Xin chào, tôi muốn được tư vấn về sản phẩm phù hợp với nhu cầu của mình.', '2026-12-24 15:45:23'),
(10, 2, 'staff', 2, 'Administrator (ADMIN)', 'chị cần tư vấn gì ạ', '2026-12-24 16:03:49'),
(11, 2, 'customer', 1, 'Trần Thị Thu Lan', 'Tôi muốn hỏi về tình trạng đơn hàng #45.', '2026-12-24 16:08:28'),
(12, 2, 'customer', 1, 'Trần Thị Thu Lan', 'Tôi muốn hỏi về tình trạng đơn hàng #44.', '2026-12-24 16:08:33'),
(13, 2, 'customer', 1, 'Trần Thị Thu Lan', 'Tôi muốn hỏi về tình trạng đơn hàng #44.', '2026-12-24 16:08:41'),
(14, 2, 'customer', 1, 'Trần Thị Thu Lan', 'Tôi muốn hỏi về tình trạng đơn hàng #44.', '2026-12-24 16:10:16'),
(15, 2, 'customer', 1, 'Trần Thị Thu Lan', 'Tôi muốn hỏi về tình trạng đơn hàng #43.', '2026-12-24 16:10:53'),
(16, 2, 'customer', 1, 'Trần Thị Thu Lan', 'Tôi muốn hỏi về tình trạng đơn hàng #44.', '2026-12-24 16:11:26'),
(17, 2, 'customer', 1, 'Trần Thị Thu Lan', 'Tôi muốn hỏi về tình trạng đơn hàng #41.', '2026-12-24 16:11:29'),
(18, 2, 'customer', 1, 'Trần Thị Thu Lan', 'Tôi muốn hỏi về tình trạng đơn hàng #42.', '2026-12-24 16:11:32'),
(19, 2, 'customer', 1, 'Trần Thị Thu Lan', 'Tôi muốn hỏi về tình trạng đơn hàng #46.', '2026-12-24 16:11:37'),
(20, 2, 'customer', 1, 'Trần Thị Thu Lan', 'QA test scroll check', '2026-12-24 16:26:19');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `banner`
--
ALTER TABLE `banner`
  ADD PRIMARY KEY (`ma_banner`);

--
-- Chỉ mục cho bảng `cai_dat_he_thong`
--
ALTER TABLE `cai_dat_he_thong`
  ADD PRIMARY KEY (`khoa_cai_dat`);

--
-- Chỉ mục cho bảng `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  ADD PRIMARY KEY (`ma_chi_tiet_don_hang`),
  ADD KEY `idx_order_details_order` (`ma_don_hang`),
  ADD KEY `idx_order_details_product` (`ma_san_pham`);

--
-- Chỉ mục cho bảng `chi_tiet_gio_hang`
--
ALTER TABLE `chi_tiet_gio_hang`
  ADD PRIMARY KEY (`ma_chi_tiet_gio_hang`),
  ADD UNIQUE KEY `uq_cart_items_cart_product` (`ma_gio_hang`,`ma_san_pham`),
  ADD KEY `idx_cart_items_product` (`ma_san_pham`);

--
-- Chỉ mục cho bảng `chi_tiet_khuyen_mai`
--
ALTER TABLE `chi_tiet_khuyen_mai`
  ADD PRIMARY KEY (`ma_chi_tiet`),
  ADD UNIQUE KEY `uq_ctkm_san_pham` (`ma_chuong_trinh`,`ma_san_pham`),
  ADD KEY `idx_ctkm_sp` (`ma_san_pham`);

--
-- Chỉ mục cho bảng `chuong_trinh_khuyen_mai`
--
ALTER TABLE `chuong_trinh_khuyen_mai`
  ADD PRIMARY KEY (`ma_chuong_trinh`),
  ADD KEY `idx_ctkm_type_status` (`loai_chuong_trinh`,`trang_thai`),
  ADD KEY `idx_ctkm_dates` (`ngay_bat_dau`,`ngay_ket_thuc`),
  ADD KEY `fk_ctkm_nguoi_tao` (`ma_nguoi_tao`);

--
-- Chỉ mục cho bảng `cuoc_tro_chuyen_ho_tro`
--
ALTER TABLE `cuoc_tro_chuyen_ho_tro`
  ADD PRIMARY KEY (`ma_cuoc_tro_chuyen`),
  ADD KEY `idx_status` (`trang_thai`),
  ADD KEY `idx_last_msg` (`tin_nhan_cuoi_luc`),
  ADD KEY `idx_user` (`ma_nguoi_dung`),
  ADD KEY `idx_guest` (`ma_khach_vang_lai`);

--
-- Chỉ mục cho bảng `danh_gia_san_pham`
--
ALTER TABLE `danh_gia_san_pham`
  ADD PRIMARY KEY (`ma_danh_gia`),
  ADD UNIQUE KEY `uq_product_reviews_order_detail` (`ma_chi_tiet_don_hang`),
  ADD KEY `idx_product_reviews_status_created` (`trang_thai`,`ngay_tao`);

--
-- Chỉ mục cho bảng `danh_muc`
--
ALTER TABLE `danh_muc`
  ADD PRIMARY KEY (`ma_danh_muc`);

--
-- Chỉ mục cho bảng `dia_chi`
--
ALTER TABLE `dia_chi`
  ADD PRIMARY KEY (`ma_dia_chi`),
  ADD KEY `fk_addresses_user` (`ma_nguoi_dung`);

--
-- Chỉ mục cho bảng `don_hang`
--
ALTER TABLE `don_hang`
  ADD PRIMARY KEY (`ma_don_hang`),
  ADD KEY `idx_orders_user` (`ma_nguoi_dung`),
  ADD KEY `idx_orders_status` (`trang_thai`);

--
-- Chỉ mục cho bảng `gio_hang`
--
ALTER TABLE `gio_hang`
  ADD PRIMARY KEY (`ma_gio_hang`),
  ADD KEY `idx_carts_user` (`ma_nguoi_dung`);

--
-- Chỉ mục cho bảng `hinh_anh_san_pham`
--
ALTER TABLE `hinh_anh_san_pham`
  ADD PRIMARY KEY (`ma_hinh_anh`),
  ADD KEY `idx_product_images_product` (`ma_san_pham`);

--
-- Chỉ mục cho bảng `khuyen_mai`
--
ALTER TABLE `khuyen_mai`
  ADD PRIMARY KEY (`ma_khuyen_mai`),
  ADD KEY `idx_km_product_time` (`ma_san_pham`,`trang_thai`,`ngay_bat_dau`,`ngay_ket_thuc`),
  ADD KEY `idx_km_status` (`trang_thai`),
  ADD KEY `fk_khuyen_mai_nguoi_tao` (`ma_nguoi_tao`),
  ADD KEY `idx_km_type` (`loai_chuong_trinh`);

--
-- Chỉ mục cho bảng `ma_dat_lai_mat_khau`
--
ALTER TABLE `ma_dat_lai_mat_khau`
  ADD PRIMARY KEY (`ma_dat_lai`),
  ADD UNIQUE KEY `uq_ma_bam_token` (`ma_bam_token`),
  ADD KEY `idx_ma_nguoi_dung` (`ma_nguoi_dung`),
  ADD KEY `idx_ngay_het_han` (`ngay_het_han`);

--
-- Chỉ mục cho bảng `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  ADD PRIMARY KEY (`ma_nguoi_dung`),
  ADD UNIQUE KEY `username` (`ten_dang_nhap`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `uq_users_google_id` (`ma_google`);

--
-- Chỉ mục cho bảng `nhat_ky_he_thong`
--
ALTER TABLE `nhat_ky_he_thong`
  ADD PRIMARY KEY (`ma_nhat_ky`),
  ADD KEY `idx_logs_user` (`ma_nguoi_dung`),
  ADD KEY `idx_logs_created_at` (`ngay_tao`),
  ADD KEY `idx_logs_role` (`vai_tro`),
  ADD KEY `idx_logs_action` (`hanh_dong`),
  ADD KEY `idx_logs_entity` (`doi_tuong`,`ma_doi_tuong`);

--
-- Chỉ mục cho bảng `san_pham`
--
ALTER TABLE `san_pham`
  ADD PRIMARY KEY (`ma_san_pham`),
  ADD KEY `idx_products_category` (`ma_danh_muc`);

--
-- Chỉ mục cho bảng `thanh_toan`
--
ALTER TABLE `thanh_toan`
  ADD PRIMARY KEY (`ma_thanh_toan`),
  ADD UNIQUE KEY `uq_payments_transaction_code` (`ma_giao_dich`),
  ADD KEY `idx_payments_order` (`ma_don_hang`),
  ADD KEY `idx_payments_status` (`trang_thai_thanh_toan`);

--
-- Chỉ mục cho bảng `thong_bao`
--
ALTER TABLE `thong_bao`
  ADD PRIMARY KEY (`ma_thong_bao`),
  ADD UNIQUE KEY `uq_thong_bao_don_loai` (`ma_don_hang`,`loai_thong_bao`),
  ADD KEY `idx_thong_bao_user_read` (`ma_nguoi_dung`,`da_doc`,`ngay_tao`);

--
-- Chỉ mục cho bảng `thong_so_san_pham`
--
ALTER TABLE `thong_so_san_pham`
  ADD PRIMARY KEY (`ma_thong_so`),
  ADD KEY `idx_product_specs_product` (`ma_san_pham`);

--
-- Chỉ mục cho bảng `tin_nhan_ho_tro`
--
ALTER TABLE `tin_nhan_ho_tro`
  ADD PRIMARY KEY (`ma_tin_nhan`),
  ADD KEY `idx_conv` (`ma_cuoc_tro_chuyen`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `banner`
--
ALTER TABLE `banner`
  MODIFY `ma_banner` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  MODIFY `ma_chi_tiet_don_hang` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=110;

--
-- AUTO_INCREMENT cho bảng `chi_tiet_gio_hang`
--
ALTER TABLE `chi_tiet_gio_hang`
  MODIFY `ma_chi_tiet_gio_hang` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT cho bảng `chi_tiet_khuyen_mai`
--
ALTER TABLE `chi_tiet_khuyen_mai`
  MODIFY `ma_chi_tiet` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `chuong_trinh_khuyen_mai`
--
ALTER TABLE `chuong_trinh_khuyen_mai`
  MODIFY `ma_chuong_trinh` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `cuoc_tro_chuyen_ho_tro`
--
ALTER TABLE `cuoc_tro_chuyen_ho_tro`
  MODIFY `ma_cuoc_tro_chuyen` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `danh_gia_san_pham`
--
ALTER TABLE `danh_gia_san_pham`
  MODIFY `ma_danh_gia` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=95;

--
-- AUTO_INCREMENT cho bảng `danh_muc`
--
ALTER TABLE `danh_muc`
  MODIFY `ma_danh_muc` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT cho bảng `dia_chi`
--
ALTER TABLE `dia_chi`
  MODIFY `ma_dia_chi` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `don_hang`
--
ALTER TABLE `don_hang`
  MODIFY `ma_don_hang` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT cho bảng `gio_hang`
--
ALTER TABLE `gio_hang`
  MODIFY `ma_gio_hang` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT cho bảng `hinh_anh_san_pham`
--
ALTER TABLE `hinh_anh_san_pham`
  MODIFY `ma_hinh_anh` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT cho bảng `khuyen_mai`
--
ALTER TABLE `khuyen_mai`
  MODIFY `ma_khuyen_mai` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `ma_dat_lai_mat_khau`
--
ALTER TABLE `ma_dat_lai_mat_khau`
  MODIFY `ma_dat_lai` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  MODIFY `ma_nguoi_dung` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT cho bảng `nhat_ky_he_thong`
--
ALTER TABLE `nhat_ky_he_thong`
  MODIFY `ma_nhat_ky` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT cho bảng `san_pham`
--
ALTER TABLE `san_pham`
  MODIFY `ma_san_pham` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT cho bảng `thanh_toan`
--
ALTER TABLE `thanh_toan`
  MODIFY `ma_thanh_toan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT cho bảng `thong_bao`
--
ALTER TABLE `thong_bao`
  MODIFY `ma_thong_bao` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT cho bảng `thong_so_san_pham`
--
ALTER TABLE `thong_so_san_pham`
  MODIFY `ma_thong_so` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2203;

--
-- AUTO_INCREMENT cho bảng `tin_nhan_ho_tro`
--
ALTER TABLE `tin_nhan_ho_tro`
  MODIFY `ma_tin_nhan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  ADD CONSTRAINT `fk_chi_tiet_don_hang_ma_don_hang` FOREIGN KEY (`ma_don_hang`) REFERENCES `don_hang` (`ma_don_hang`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_chi_tiet_don_hang_ma_san_pham` FOREIGN KEY (`ma_san_pham`) REFERENCES `san_pham` (`ma_san_pham`) ON DELETE NO ACTION ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `chi_tiet_gio_hang`
--
ALTER TABLE `chi_tiet_gio_hang`
  ADD CONSTRAINT `fk_chi_tiet_gio_hang_ma_gio_hang` FOREIGN KEY (`ma_gio_hang`) REFERENCES `gio_hang` (`ma_gio_hang`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_chi_tiet_gio_hang_ma_san_pham` FOREIGN KEY (`ma_san_pham`) REFERENCES `san_pham` (`ma_san_pham`) ON DELETE NO ACTION ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `chi_tiet_khuyen_mai`
--
ALTER TABLE `chi_tiet_khuyen_mai`
  ADD CONSTRAINT `fk_ctkm_ct_chuong_trinh` FOREIGN KEY (`ma_chuong_trinh`) REFERENCES `chuong_trinh_khuyen_mai` (`ma_chuong_trinh`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ctkm_ct_san_pham` FOREIGN KEY (`ma_san_pham`) REFERENCES `san_pham` (`ma_san_pham`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `chuong_trinh_khuyen_mai`
--
ALTER TABLE `chuong_trinh_khuyen_mai`
  ADD CONSTRAINT `fk_ctkm_nguoi_tao` FOREIGN KEY (`ma_nguoi_tao`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `danh_gia_san_pham`
--
ALTER TABLE `danh_gia_san_pham`
  ADD CONSTRAINT `fk_danh_gia_san_pham_ma_chi_tiet_don_hang` FOREIGN KEY (`ma_chi_tiet_don_hang`) REFERENCES `chi_tiet_don_hang` (`ma_chi_tiet_don_hang`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `dia_chi`
--
ALTER TABLE `dia_chi`
  ADD CONSTRAINT `fk_dia_chi_ma_nguoi_dung` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `don_hang`
--
ALTER TABLE `don_hang`
  ADD CONSTRAINT `fk_don_hang_ma_nguoi_dung` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE NO ACTION ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `gio_hang`
--
ALTER TABLE `gio_hang`
  ADD CONSTRAINT `fk_gio_hang_ma_nguoi_dung` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `hinh_anh_san_pham`
--
ALTER TABLE `hinh_anh_san_pham`
  ADD CONSTRAINT `fk_hinh_anh_san_pham_ma_san_pham` FOREIGN KEY (`ma_san_pham`) REFERENCES `san_pham` (`ma_san_pham`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `khuyen_mai`
--
ALTER TABLE `khuyen_mai`
  ADD CONSTRAINT `fk_khuyen_mai_nguoi_tao` FOREIGN KEY (`ma_nguoi_tao`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_khuyen_mai_san_pham` FOREIGN KEY (`ma_san_pham`) REFERENCES `san_pham` (`ma_san_pham`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `ma_dat_lai_mat_khau`
--
ALTER TABLE `ma_dat_lai_mat_khau`
  ADD CONSTRAINT `fk_reset_user` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `nhat_ky_he_thong`
--
ALTER TABLE `nhat_ky_he_thong`
  ADD CONSTRAINT `fk_nhat_ky_he_thong_ma_nguoi_dung` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `san_pham`
--
ALTER TABLE `san_pham`
  ADD CONSTRAINT `fk_san_pham_ma_danh_muc` FOREIGN KEY (`ma_danh_muc`) REFERENCES `danh_muc` (`ma_danh_muc`) ON DELETE NO ACTION ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `thanh_toan`
--
ALTER TABLE `thanh_toan`
  ADD CONSTRAINT `fk_thanh_toan_ma_don_hang` FOREIGN KEY (`ma_don_hang`) REFERENCES `don_hang` (`ma_don_hang`) ON DELETE NO ACTION ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `thong_bao`
--
ALTER TABLE `thong_bao`
  ADD CONSTRAINT `fk_thong_bao_don_hang` FOREIGN KEY (`ma_don_hang`) REFERENCES `don_hang` (`ma_don_hang`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_thong_bao_nguoi_dung` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `thong_so_san_pham`
--
ALTER TABLE `thong_so_san_pham`
  ADD CONSTRAINT `fk_thong_so_san_pham_ma_san_pham` FOREIGN KEY (`ma_san_pham`) REFERENCES `san_pham` (`ma_san_pham`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `tin_nhan_ho_tro`
--
ALTER TABLE `tin_nhan_ho_tro`
  ADD CONSTRAINT `fk_tin_nhan_ho_tro_ma_cuoc_tro_chuyen` FOREIGN KEY (`ma_cuoc_tro_chuyen`) REFERENCES `cuoc_tro_chuyen_ho_tro` (`ma_cuoc_tro_chuyen`) ON DELETE CASCADE ON UPDATE NO ACTION;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
