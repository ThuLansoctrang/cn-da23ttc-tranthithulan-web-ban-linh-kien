-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: chuyennganh
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `addresses`
--

DROP TABLE IF EXISTS `addresses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `addresses` (
  `address_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `recipient_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `province` varchar(100) NOT NULL DEFAULT '',
  `district` varchar(100) NOT NULL DEFAULT '',
  `ward` varchar(100) NOT NULL DEFAULT '',
  `address_detail` varchar(255) NOT NULL,
  `address_type` enum('home','office','other') NOT NULL DEFAULT 'home',
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`address_id`),
  KEY `fk_addresses_user` (`user_id`),
  CONSTRAINT `fk_addresses_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `addresses`
--

LOCK TABLES `addresses` WRITE;
/*!40000 ALTER TABLE `addresses` DISABLE KEYS */;
INSERT INTO `addresses` VALUES (1,1,'Thị Thu Lan Trần','0358874187','Tỉnh Phú Thọ','','Xã Lương Sơn','ký túc xá đại hoc trà vinh','home',1,'2026-12-07 09:00:55');
/*!40000 ALTER TABLE `addresses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `banners`
--

DROP TABLE IF EXISTS `banners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `banners` (
  `banner_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL COMMENT 'Tiêu đề hiển thị trên banner',
  `noi_dung` text DEFAULT NULL COMMENT 'Mô tả / nội dung phụ',
  `url` varchar(500) NOT NULL COMMENT 'Đường dẫn hình ảnh',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=hiện, 0=ẩn',
  `sort_order` smallint(5) NOT NULL DEFAULT 0 COMMENT 'Thứ tự hiển thị',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`banner_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `banners`
--

LOCK TABLES `banners` WRITE;
/*!40000 ALTER TABLE `banners` DISABLE KEYS */;
INSERT INTO `banners` VALUES (1,'Giảm đến 30% CPU Intel & AMD','Nâng cấp bộ xử lý ngay hôm nay — hiệu năng vượt trội, giá cực hấp dẫn.','https://images.unsplash.com/photo-1518770660439-4636190af475?w=1400&q=80',1,1,'2026-10-30 09:14:43'),(2,'Card đồ họa RTX Series','Trải nghiệm hình ảnh sắc nét, FPS cao cho gaming và đồ họa chuyên nghiệp.','https://images.unsplash.com/photo-1591488320449-011701bb6704?w=1400&q=80',1,2,'2026-10-30 09:14:43'),(3,'RAM DDR5 & SSD NVMe Gen 4','Tăng tốc máy tính tức thì — giải pháp nâng cấp tiết kiệm nhất hiện nay.','https://images.unsplash.com/photo-1562976540-1502c2145186?w=1400&q=80',1,3,'2026-10-30 09:14:43');
/*!40000 ALTER TABLE `banners` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cart_items`
--

DROP TABLE IF EXISTS `cart_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cart_items` (
  `cart_item_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `cart_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`cart_item_id`),
  UNIQUE KEY `uq_cart_items_cart_product` (`cart_id`,`product_id`),
  KEY `idx_cart_items_product` (`product_id`),
  CONSTRAINT `fk_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`cart_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cart_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cart_items`
--

LOCK TABLES `cart_items` WRITE;
/*!40000 ALTER TABLE `cart_items` DISABLE KEYS */;
INSERT INTO `cart_items` VALUES (3,1,1,1,'2026-11-01 07:46:13'),(8,2,1,2,'2026-11-03 07:56:51'),(9,2,2,1,'2026-11-03 07:56:52'),(10,4,25,1,'2026-12-03 13:26:56'),(11,5,1,1,'2026-12-06 11:39:21'),(13,6,21,1,'2026-12-07 02:25:49'),(14,7,19,12,'2026-12-07 02:31:51'),(15,8,30,1,'2026-12-07 08:21:21'),(16,8,1,1,'2026-12-07 08:35:27'),(17,9,1,1,'2026-12-07 09:12:52'),(18,10,1,1,'2026-12-07 09:15:45'),(19,11,31,1,'2026-12-07 09:17:18'),(20,12,30,1,'2026-12-07 09:17:58'),(21,13,1,1,'2026-12-07 09:21:43'),(22,14,7,1,'2026-12-07 09:32:54'),(23,15,7,1,'2026-12-07 09:34:06'),(24,15,31,1,'2026-12-08 11:51:03');
/*!40000 ALTER TABLE `cart_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `carts`
--

DROP TABLE IF EXISTS `carts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `carts` (
  `cart_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`cart_id`),
  KEY `idx_carts_user` (`user_id`),
  CONSTRAINT `fk_carts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `carts`
--

LOCK TABLES `carts` WRITE;
/*!40000 ALTER TABLE `carts` DISABLE KEYS */;
INSERT INTO `carts` VALUES (1,1,'ordered','2026-10-30 06:38:02','2026-11-02 03:48:46'),(2,1,'ordered','2026-11-02 03:57:03','2026-11-16 07:04:08'),(3,2,'active','2026-11-03 07:04:42','2026-11-03 07:04:42'),(4,3,'active','2026-11-27 07:18:42','2026-11-27 07:18:42'),(5,1,'ordered','2026-12-06 11:37:15','2026-12-06 11:39:45'),(6,1,'ordered','2026-12-06 11:43:44','2026-12-07 02:27:34'),(7,1,'ordered','2026-12-07 02:31:51','2026-12-07 05:51:38'),(8,1,'ordered','2026-12-07 08:21:13','2026-12-07 09:00:55'),(9,1,'ordered','2026-12-07 09:12:52','2026-12-07 09:13:14'),(10,1,'ordered','2026-12-07 09:15:45','2026-12-07 09:15:47'),(11,1,'ordered','2026-12-07 09:17:16','2026-12-07 09:17:23'),(12,1,'ordered','2026-12-07 09:17:54','2026-12-07 09:18:02'),(13,1,'ordered','2026-12-07 09:21:43','2026-12-07 09:21:53'),(14,1,'ordered','2026-12-07 09:32:54','2026-12-07 09:33:40'),(15,1,'ordered','2026-12-07 09:34:06','2026-12-08 11:59:56');
/*!40000 ALTER TABLE `carts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `category_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'CPU','Bo vi xu ly may tinh','active','2026-10-31 04:18:50'),(2,'RAM','Bo nho trong may tinh','active','2026-10-31 04:18:50'),(3,'Card đồ họa','Card man hinh GPU','active','2026-10-31 04:18:50'),(4,'Mainboard','Bo mach chu may tinh','active','2026-10-31 04:18:50'),(5,'Ổ cứng','Thiet bi luu tru SSD va HDD','active','2026-10-31 04:18:50'),(6,'Nguồn','Bo nguon may tinh','active','2026-10-31 04:18:50'),(7,'Phụ kiện','Chuot, ban phim va phu kien may tinh','active','2026-10-31 04:18:50'),(8,'Màn hình','Màn hình máy tính gaming, đồ họa và văn phòng','active','2026-12-08 12:19:33'),(9,'Bàn phím','Bàn phím cơ, bàn phím gaming có dây và không dây','active','2026-12-08 12:19:33'),(10,'Chuột','Chuột gaming, chuột văn phòng không dây','active','2026-12-08 12:19:33'),(11,'Tản nhiệt','Tản nhiệt khí, tản nhiệt nước AIO cho CPU','active','2026-12-08 12:19:33'),(12,'Vỏ máy tính','Case máy tính Mid-Tower, Full-Tower thoáng khí','active','2026-12-08 12:19:33');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `logs`
--

DROP TABLE IF EXISTS `logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `logs` (
  `log_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `idx_logs_user` (`user_id`),
  KEY `idx_logs_created_at` (`created_at`),
  CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logs`
--

LOCK TABLES `logs` WRITE;
/*!40000 ALTER TABLE `logs` DISABLE KEYS */;
INSERT INTO `logs` VALUES (1,NULL,'register','Đăng ký tài khoản lan288005','::1','2026-10-30 06:33:41');
/*!40000 ALTER TABLE `logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_details`
--

DROP TABLE IF EXISTS `order_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_details` (
  `order_detail_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `price` decimal(12,2) NOT NULL,
  PRIMARY KEY (`order_detail_id`),
  KEY `idx_order_details_order` (`order_id`),
  KEY `idx_order_details_product` (`product_id`),
  CONSTRAINT `fk_order_details_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_details_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_details`
--

LOCK TABLES `order_details` WRITE;
/*!40000 ALTER TABLE `order_details` DISABLE KEYS */;
INSERT INTO `order_details` VALUES (13,13,1,1,3290000.00),(14,14,1,2,3290000.00),(15,14,2,1,890000.00),(16,15,1,1,3290000.00),(17,16,21,1,6990000.00),(18,17,19,12,950000.00),(19,19,1,1,3290000.00),(20,19,30,1,250000.00),(21,20,1,1,3290000.00),(22,21,1,1,3290000.00),(23,22,31,1,220000.00),(24,23,30,1,250000.00),(25,25,7,1,399000.00),(26,26,7,1,399000.00),(27,26,31,1,220000.00);
/*!40000 ALTER TABLE `order_details` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `order_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `shipping_name` varchar(100) NOT NULL,
  `shipping_phone` varchar(20) NOT NULL,
  `shipping_address` varchar(255) NOT NULL,
  `note` text DEFAULT NULL,
  `estimated_delivery_start` date DEFAULT NULL,
  `estimated_delivery_end` date DEFAULT NULL,
  `tracking_code` varchar(100) DEFAULT NULL,
  `shipping_provider` varchar(100) DEFAULT NULL,
  `tracking_url` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`order_id`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`status`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (13,1,'2026-11-02 03:48:46',3290000.00,'completed','Thulan','0358874187','ktx','',NULL,NULL,NULL,NULL,NULL),(14,1,'2026-11-16 07:04:08',7470000.00,'pending','Thulan','038874187','ktx','',NULL,NULL,NULL,NULL,NULL),(15,1,'2026-12-06 11:39:45',3290000.00,'pending','Nguyễn Văn QA','0901234567','123 Đường QA, Quận 1, TP.HCM','Đơn test QA Playwright',NULL,NULL,NULL,NULL,NULL),(16,1,'2026-12-07 02:27:34',6990000.00,'completed','Nguyễn Thiên Trân','0358874187','ktx','giao nhanh',NULL,NULL,NULL,NULL,NULL),(17,1,'2026-12-07 05:51:38',11400000.00,'pending','Thị Thu Lan Trần','0358874133','ký túc xá đại hoc trà vinh, Phường Nguyệt Hóa, Tỉnh Vĩnh Long','',NULL,NULL,NULL,NULL,NULL),(19,1,'2026-12-07 09:00:55',3540000.00,'pending','Thị Thu Lan Trần','0358874133','ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ','',NULL,NULL,NULL,NULL,NULL),(20,1,'2026-12-07 09:13:14',3290000.00,'pending','Thị Thu Lan Trần','0358874133','ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ','',NULL,NULL,NULL,NULL,NULL),(21,1,'2026-12-07 09:15:47',3290000.00,'pending','Thị Thu Lan Trần','0358874133','ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ','',NULL,NULL,NULL,NULL,NULL),(22,1,'2026-12-07 09:17:23',220000.00,'pending','Thị Thu Lan Trần','0358874133','ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ','',NULL,NULL,NULL,NULL,NULL),(23,1,'2026-12-07 09:18:02',250000.00,'pending','Thị Thu Lan Trần','0358874133','ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ','',NULL,NULL,NULL,NULL,NULL),(24,1,'2026-12-07 09:21:53',3290000.00,'pending','Thị Thu Lan Trần','0358874133','ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ',NULL,'2026-12-10','2026-12-12',NULL,NULL,NULL),(25,1,'2026-12-07 09:33:40',399000.00,'pending','Thị Thu Lan Trần','0358874133','ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ',NULL,'2026-12-10','2026-12-12',NULL,NULL,NULL),(26,1,'2026-12-08 11:59:56',619000.00,'pending','Thị Thu Lan Trần','0358874187','ký túc xá đại hoc trà vinh, Xã Lương Sơn, Tỉnh Phú Thọ',NULL,'2026-12-11','2026-12-13',NULL,NULL,NULL);
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `payment_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_status` varchar(30) NOT NULL DEFAULT 'pending',
  `transaction_code` varchar(100) DEFAULT NULL,
  `payment_code` varchar(64) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `provider_payload` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `uq_payments_transaction_code` (`transaction_code`),
  KEY `idx_payments_order` (`order_id`),
  KEY `idx_payments_status` (`payment_status`),
  CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,19,'bank_qr',3540000.00,'pending',NULL,'CSORD19',NULL,'2026-12-07 10:15:55',NULL,'2026-12-07 09:00:55'),(2,20,'bank_qr',3290000.00,'pending',NULL,'CSORD20',NULL,'2026-12-07 10:28:14',NULL,'2026-12-07 09:13:14'),(3,21,'bank_qr',3290000.00,'paid','DEMO-21-1796634957','CSORD21','2026-12-07 16:15:57','2026-12-07 10:30:47','{\"source\":\"demo_simulation\",\"order_id\":21,\"amount\":3290000,\"confirmed_by_user_id\":1,\"confirmed_at\":\"2026-12-07T10:15:57+01:00\"}','2026-12-07 09:15:47'),(4,22,'bank_qr',220000.00,'pending',NULL,'CSORD22',NULL,'2026-12-07 10:32:23',NULL,'2026-12-07 09:17:23'),(5,23,'bank_qr',250000.00,'paid','DEMO-23-1796635102','CSORD23','2026-12-07 16:18:22','2026-12-07 10:33:02','{\"source\":\"demo_simulation\",\"order_id\":23,\"amount\":250000,\"confirmed_by_user_id\":1,\"confirmed_at\":\"2026-12-07T10:18:22+01:00\"}','2026-12-07 09:18:02'),(6,24,'bank_qr',3290000.00,'paid','DEMO-24-1796635313','CSQR9CE2C747','2026-12-07 16:21:53',NULL,'{\"source\":\"demo_simulation\",\"order_id\":24,\"payment_code\":\"CSQR9CE2C747\",\"amount\":3290000,\"confirmed_by_user_id\":1,\"confirmed_at\":\"2026-12-07T10:21:53+01:00\"}','2026-12-07 09:21:53'),(7,25,'bank_qr',399000.00,'paid','DEMO-25-1796636020','CSQR509F88FF','2026-12-07 16:33:40',NULL,'{\"source\":\"demo_simulation\",\"order_id\":25,\"payment_code\":\"CSQR509F88FF\",\"amount\":399000,\"confirmed_by_user_id\":1,\"confirmed_at\":\"2026-12-07T10:33:40+01:00\"}','2026-12-07 09:33:40'),(8,26,'cod',619000.00,'pending',NULL,'CSORD26',NULL,NULL,NULL,'2026-12-08 11:59:56');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_images`
--

DROP TABLE IF EXISTS `product_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_images` (
  `image_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int(10) unsigned NOT NULL,
  `image_url` varchar(255) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`image_id`),
  KEY `idx_product_images_product` (`product_id`),
  CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=60 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_images`
--

LOCK TABLES `product_images` WRITE;
/*!40000 ALTER TABLE `product_images` DISABLE KEYS */;
INSERT INTO `product_images` VALUES (1,1,'uploads/products/intel-i5-12400f.jpg',1,'2026-10-31 04:18:50'),(2,2,'uploads/products/kingston-fury-beast-16gb.jpg',1,'2026-10-31 04:18:50'),(3,3,'uploads/products/asus-rtx-4060-8gb.jpg',1,'2026-10-31 04:18:50'),(4,4,'uploads/products/msi-b760m-a-wifi.jpg',1,'2026-10-31 04:18:50'),(5,5,'uploads/products/samsung-990-evo-1tb.jpg',1,'2026-10-31 04:18:50'),(6,6,'uploads/products/corsair-cv650.jpg',1,'2026-10-31 04:18:50'),(7,7,'uploads/products/logitech-g102.jpg',1,'2026-10-31 04:18:50'),(9,6,'uploads/products/prod_6_1793603181.png',0,'2026-11-02 07:06:21'),(19,17,'uploads/products/amd-ryzen-5-5600.jpg',1,'2026-11-10 06:59:50'),(20,18,'uploads/products/intel-core-i7-12700f.jpg',1,'2026-11-10 06:59:50'),(21,19,'uploads/products/corsair-vengeance-lpx-16gb.jpg',1,'2026-11-10 06:59:50'),(22,20,'uploads/products/kingston-fury-beast-32gb-ddr5.jpg',1,'2026-11-10 06:59:50'),(23,21,'uploads/products/gigabyte-rtx-3060-12gb.jpg',1,'2026-11-10 06:59:50'),(24,22,'uploads/products/msi-rtx-4060-ventus-2x.jpg',1,'2026-11-10 06:59:50'),(25,23,'uploads/products/asus-prime-b760m-a-wifi-ddr4.jpg',1,'2026-11-10 06:59:50'),(26,24,'uploads/products/gigabyte-b550m-ds3h.jpg',1,'2026-11-10 06:59:50'),(27,25,'uploads/products/wd-blue-sn580-1tb.jpg',1,'2026-11-10 06:59:50'),(28,26,'uploads/products/seagate-barracuda-2tb.jpg',1,'2026-11-10 06:59:50'),(29,27,'uploads/products/cooler-master-mwe-650-bronze-v2.jpg',1,'2026-11-10 06:59:50'),(30,28,'uploads/products/logitech-g213-prodigy.jpg',1,'2026-11-10 06:59:50'),(31,29,'uploads/products/hyperx-cloud-stinger-2.jpg',1,'2026-11-10 06:59:50'),(32,30,'uploads/products/kingston-datatraveler-exodia-128gb.jpg',1,'2026-11-10 06:59:50'),(33,31,'uploads/products/logitech-k120-usb.jpg',1,'2026-11-10 06:59:50'),(34,32,'uploads/products/lg-24gn65r.jpg',1,'2026-12-08 12:25:09'),(35,33,'uploads/products/prod_33.png',1,'2026-12-08 12:25:09'),(36,34,'uploads/products/prod_34.jpg',1,'2026-12-08 12:25:09'),(37,35,'uploads/products/prod_35.png',1,'2026-12-08 12:25:09'),(38,36,'uploads/products/prod_36.jpg',1,'2026-12-08 12:25:09'),(39,37,'uploads/products/intel-i5-12400f.jpg',1,'2026-12-08 12:25:09'),(40,38,'uploads/products/prod_38.png',1,'2026-12-08 12:25:09'),(41,39,'uploads/products/prod_39.webp',1,'2026-12-08 12:25:09'),(42,40,'uploads/products/prod_40.jpg',1,'2026-12-08 12:25:09'),(43,41,'uploads/products/prod_41.png',1,'2026-12-08 12:25:09'),(44,42,'uploads/products/prod_42.jpg',1,'2026-12-08 12:25:09'),(45,43,'uploads/products/prod_43.png',1,'2026-12-08 12:25:10'),(46,44,'uploads/products/prod_44.png',1,'2026-12-08 12:25:10'),(47,45,'uploads/products/prod_45.png',1,'2026-12-08 12:25:10'),(48,46,'uploads/products/prod_46.jpg',1,'2026-12-08 12:25:10'),(49,47,'uploads/products/prod_47.png',1,'2026-12-08 12:25:10'),(50,48,'uploads/products/prod_48.png',1,'2026-12-08 12:25:10'),(51,49,'uploads/products/prod_49.jpg',1,'2026-12-08 12:25:10'),(52,50,'uploads/products/prod_50.png',1,'2026-12-08 12:25:10'),(53,51,'uploads/products/prod_51.jpg',1,'2026-12-08 12:25:10'),(54,52,'uploads/products/prod_52.png',1,'2026-12-08 12:25:10'),(55,53,'uploads/products/prod_53.webp',1,'2026-12-08 12:25:10'),(56,54,'uploads/products/prod_54.jpg',1,'2026-12-08 12:25:10'),(57,55,'uploads/products/prod_55.jpg',1,'2026-12-08 12:25:10'),(58,56,'uploads/products/prod_56.jpg',1,'2026-12-08 12:25:10'),(59,57,'uploads/products/prod_57.png',1,'2026-12-08 12:25:10');
/*!40000 ALTER TABLE `product_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_reviews`
--

DROP TABLE IF EXISTS `product_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_reviews` (
  `review_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_detail_id` int(10) unsigned NOT NULL,
  `rating` tinyint(3) unsigned NOT NULL,
  `comment` varchar(1000) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'visible',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`review_id`),
  UNIQUE KEY `uq_product_reviews_order_detail` (`order_detail_id`),
  KEY `idx_product_reviews_status_created` (`status`,`created_at`),
  CONSTRAINT `fk_product_reviews_order_detail` FOREIGN KEY (`order_detail_id`) REFERENCES `order_details` (`order_detail_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_reviews`
--

LOCK TABLES `product_reviews` WRITE;
/*!40000 ALTER TABLE `product_reviews` DISABLE KEYS */;
INSERT INTO `product_reviews` VALUES (11,13,5,'giao hàng rất nhanh','visible','2026-11-09 12:08:38','2026-11-09 12:08:38'),(12,17,4,'rất tốt','visible','2026-12-07 02:33:40','2026-12-08 14:50:59');
/*!40000 ALTER TABLE `product_reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_specs`
--

DROP TABLE IF EXISTS `product_specs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_specs` (
  `spec_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int(10) unsigned NOT NULL,
  `spec_name` varchar(150) NOT NULL,
  `spec_value` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`spec_id`),
  KEY `idx_product_specs_product` (`product_id`),
  CONSTRAINT `fk_product_specs_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=135 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_specs`
--

LOCK TABLES `product_specs` WRITE;
/*!40000 ALTER TABLE `product_specs` DISABLE KEYS */;
INSERT INTO `product_specs` VALUES (1,1,'Thương hiệu','Intel',1),(2,1,'Model','Core i5-12400F',2),(3,1,'Socket','LGA 1700',3),(4,1,'Thế hệ','Intel Core thế hệ thứ 12',4),(5,1,'Số nhân','6 nhân',5),(6,1,'Số luồng','12 luồng',6),(7,1,'Xung nhịp cơ bản','2.5 GHz',7),(8,1,'Xung nhịp tối đa','4.4 GHz',8),(9,1,'Bộ nhớ đệm','18 MB Intel Smart Cache',9),(10,1,'Công suất cơ bản','65W',10),(11,1,'Đồ họa tích hợp','Không có (bản F)',11),(12,2,'Thương hiệu','Kingston',1),(13,2,'Dòng sản phẩm','FURY Beast',2),(14,2,'Dung lượng','16GB',3),(15,2,'Loại RAM','DDR4',4),(16,2,'Bus RAM','3200MHz',5),(17,2,'Điện áp','1.35V (XMP)',6),(18,2,'Chuẩn RAM','UDIMM',7),(19,2,'Tản nhiệt','Tản nhiệt nhôm',8),(20,3,'Thương hiệu','ASUS',1),(21,3,'Model','Dual GeForce RTX 4060 8GB',2),(22,3,'Chip đồ họa','NVIDIA GeForce RTX 4060',3),(23,3,'Dung lượng bộ nhớ','8GB GDDR6',4),(24,3,'Giao tiếp bộ nhớ','128-bit',5),(25,3,'Chuẩn giao tiếp','PCI Express 4.0',6),(26,3,'Cổng kết nối','DisplayPort và HDMI',7),(27,3,'Công nghệ','NVIDIA DLSS 3, Ray Tracing',8),(28,4,'Thương hiệu','MSI',1),(29,4,'Model','PRO B760M-A WIFI DDR4',2),(30,4,'Chipset','Intel B760',3),(31,4,'Socket CPU','LGA 1700',4),(32,4,'Chuẩn RAM','DDR4',5),(33,4,'Khe RAM','4 khe DIMM',6),(34,4,'Kích thước','Micro-ATX',7),(35,4,'Kết nối mạng','Wi-Fi và LAN',8),(36,4,'Khe lưu trữ','M.2 và SATA',9),(37,5,'Thương hiệu','Samsung',1),(38,5,'Model','990 EVO',2),(39,5,'Dung lượng','1TB',3),(40,5,'Loại ổ cứng','SSD',4),(41,5,'Chuẩn giao tiếp','PCIe 4.0 x4 / PCIe 5.0 x2',5),(42,5,'Chuẩn kích thước','M.2 2280',6),(43,5,'Giao thức','NVMe',7),(44,5,'Tốc độ đọc tuần tự tối đa','5000 MB/s',8),(45,5,'Tốc độ ghi tuần tự tối đa','4200 MB/s',9),(46,6,'Thương hiệu','Corsair',1),(47,6,'Model','CV650',2),(48,6,'Công suất','650W',3),(49,6,'Chứng nhận hiệu suất','80 PLUS Bronze',4),(50,6,'Chuẩn nguồn','ATX',5),(51,6,'Kiểu dây cáp','Cáp liền',6),(52,6,'Quạt làm mát','120mm',7),(53,6,'Màu sắc','Đen',8),(54,7,'Thương hiệu','Logitech',1),(55,7,'Model','G102 LIGHTSYNC',2),(56,7,'Loại sản phẩm','Chuột Gaming',3),(57,7,'Kết nối','USB có dây',4),(58,7,'Cảm biến','Cảm biến quang học',5),(59,7,'Độ phân giải','200 - 8000 DPI',6),(60,7,'Số nút','6 nút',7),(61,7,'Đèn LED','LIGHTSYNC RGB',8),(62,17,'Socket','AM4',1),(63,17,'Số nhân / Số luồng','6 nhân / 12 luồng',2),(64,17,'Xung nhịp cơ bản / Boost','3.5 GHz / 4.4 GHz',3),(65,17,'Bộ nhớ đệm (Cache)','32MB L3',4),(66,17,'TDP','65W',5),(67,18,'Socket','LGA 1700',1),(68,18,'Số nhân / Số luồng','12 nhân (8P + 4E) / 20 luồng',2),(69,18,'Xung nhịp tối đa','4.9 GHz',3),(70,18,'Bộ nhớ đệm (Cache)','25MB Intel Smart Cache',4),(71,18,'TDP cơ bản / Turbo','65W / 180W',5),(72,19,'Dung lượng','16GB (2 x 8GB)',1),(73,19,'Chuẩn RAM','DDR4',2),(74,19,'Tốc độ Bus','3200 MHz',3),(75,19,'Độ trễ (CAS)','CL16',4),(76,19,'Điện áp','1.35V',5),(77,20,'Dung lượng','32GB (2 x 16GB)',1),(78,20,'Chuẩn RAM','DDR5',2),(79,20,'Tốc độ Bus','5600 MHz',3),(80,20,'Độ trễ (CAS)','CL40',4),(81,20,'Hỗ trợ XMP / EXPO','Intel XMP 3.0',5),(82,21,'Chip đồ họa','NVIDIA GeForce RTX 3060',1),(83,21,'Dung lượng VRAM','12GB GDDR6 (192-bit)',2),(84,21,'Nhân CUDA','3584',3),(85,21,'Cổng xuất hình','2 x HDMI 2.1, 2 x DisplayPort 1.4a',4),(86,21,'Nguồn đề xuất','550W',5),(87,22,'Chip đồ họa','NVIDIA GeForce RTX 4060',1),(88,22,'Dung lượng VRAM','8GB GDDR6 (128-bit)',2),(89,22,'Nhân CUDA','3072',3),(90,22,'Cổng xuất hình','3 x DisplayPort 1.4a, 1 x HDMI 2.1a',4),(91,22,'Nguồn đề xuất','550W',5),(92,23,'Socket / Chipset','LGA 1700 / Intel B760',1),(93,23,'Kích thước','Micro-ATX',2),(94,23,'Hỗ trợ RAM','4 x DDR4 (Tối đa 128GB, 5333MHz OC)',3),(95,23,'Khe cắm M.2','2 x M.2 PCIe 4.0',4),(96,23,'Kết nối không dây','Wi-Fi 6, Bluetooth 5.2',5),(97,24,'Socket / Chipset','AM4 / AMD B550',1),(98,24,'Kích thước','Micro-ATX',2),(99,24,'Hỗ trợ RAM','4 x DDR4 (Tối đa 128GB, 4733MHz OC)',3),(100,24,'Khe cắm M.2','2 x M.2 (1 x PCIe 4.0, 1 x PCIe 3.0)',4),(101,24,'Cổng mạng','Realtek GbE LAN',5),(102,25,'Dung lượng','1TB',1),(103,25,'Chuẩn giao tiếp','M.2 2280 PCIe Gen4 x4 NVMe',2),(104,25,'Tốc độ đọc tuần tự','Lên đến 4.150 MB/s',3),(105,25,'Tốc độ ghi tuần tự','Lên đến 4.150 MB/s',4),(106,25,'Độ bền (TBW)','600 TBW',5),(107,26,'Dung lượng','2TB',1),(108,26,'Kích thước','3.5 inch',2),(109,26,'Chuẩn giao tiếp','SATA III (6Gb/s)',3),(110,26,'Tốc độ vòng quay','7200 RPM',4),(111,26,'Bộ nhớ đệm (Cache)','256MB',5),(112,27,'Công suất danh định','650W',1),(113,27,'Chuẩn hiệu suất','80 Plus Bronze',2),(114,27,'Kích thước quạt','120mm HDB Fan',3),(115,27,'Cáp nguồn','24-pin ATX, 1x 4+4-pin EPS, 4x 6+2-pin PCIe',4),(116,27,'Bảo vệ','OVP, OPP, SCP, UVP, OTP',5),(117,28,'Loại bàn phím','Bàn phím gaming màng cao su (Mech-Dome)',1),(118,28,'Đèn nền','RGB LIGHTSYNC 5 vùng',2),(119,28,'Kết nối','USB 2.0 có dây (1.8m)',3),(120,28,'Chống nước','Chống tràn nước (tối đa 60ml)',4),(121,28,'Tương thích','Windows 7 trở lên',5),(122,29,'Kiểu tai nghe','Over-ear có dây',1),(123,29,'Driver','50mm Neodymium',2),(124,29,'Micro','Xoay để tắt tiếng (Swivel-to-mute)',3),(125,29,'Kết nối','Jack 3.5mm',4),(126,29,'Trọng lượng','275g',5),(127,30,'Dung lượng','128GB',1),(128,30,'Chuẩn giao tiếp','USB 3.2 Gen 1',2),(129,30,'Thiết kế','Nắp bảo vệ tiện lợi, có móc khóa',3),(130,30,'Tương thích','Windows, macOS, Linux, Chrome OS',4),(131,31,'Loại bàn phím','Bàn phím văn phòng Full-size (104 phím)',1),(132,31,'Kết nối','USB có dây (1.5m)',2),(133,31,'Chống nước','Thiết kế chống tràn',3),(134,31,'Độ bền phím','Lên đến 10 triệu lần nhấn',4);
/*!40000 ALTER TABLE `product_specs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `product_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(10) unsigned NOT NULL,
  `product_name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `sale_price` decimal(12,2) DEFAULT NULL COMMENT 'Giá ưu đãi / giảm giá, NULL = không giảm',
  `quantity` int(10) unsigned NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`product_id`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,1,'Intel Core i5-12400F','Bo vi xu ly Intel Core i5-12400F co 6 nhan 12 luong, phu hop cho gaming, hoc tap, lap trinh va lam viec da nhiem. CPU hau to F khong tich hop do hoa, can su dung card man hinh roi.',3290000.00,3090000.00,8,'active','2026-10-31 04:18:50','2026-12-07 09:15:47'),(2,2,'Kingston Fury Beast 16GB DDR4 3200MHz','Bo nho RAM Kingston Fury Beast dung luong 16GB, chuan DDR4, toc do 3200MHz. Phu hop nang cap may tinh hoc tap, van phong, gaming va da nhiem. Can kiem tra bo mach chu va CPU co ho tro DDR4 hay khong.',890000.00,829000.00,23,'active','2026-10-31 04:18:50','2026-11-16 07:04:08'),(3,3,'ASUS Dual GeForce RTX 4060 8GB','Card do hoa ASUS Dual GeForce RTX 4060 voi 8GB bo nho GDDR6, phu hop cho choi game Full HD, hoc tap va cac cong viec xu ly do hoa. Thiet ke hai quat giup tan nhiet trong qua trinh hoat dong.',7890000.00,7590000.00,8,'active','2026-10-31 04:18:50','2026-11-02 06:02:12'),(4,4,'MSI PRO B760M-A WIFI DDR4','Bo mach chu MSI PRO B760M-A WIFI DDR4 su dung chipset Intel B760, socket LGA1700 va kich thuoc Micro-ATX. San pham tich hop Wi-Fi, phu hop xay dung may tinh hoc tap, lam viec va gaming. Kiem tra kha nang tuong thich CPU va RAM truoc khi mua.',3290000.00,3150000.00,10,'active','2026-10-31 04:18:50','2026-11-02 06:02:12'),(5,5,'Samsung 990 EVO 1TB NVMe','O cung SSD Samsung 990 EVO dung luong 1TB, giao tiep NVMe M.2. Phu hop cai dat he dieu hanh, phan mem, luu tru tai lieu va tro choi. Vui long kiem tra khe M.2 va chuan giao tiep duoc bo mach chu ho tro.',2190000.00,2050000.00,18,'active','2026-10-31 04:18:50','2026-11-02 06:02:12'),(6,6,'Corsair CV650 650W 80 Plus Bronze','Bo nguon Corsair CV650 cong suat 650W, chung nhan 80 Plus Bronze. Phu hop voi nhieu cau hinh may tinh pho thong va gaming tam trung. Can tinh toan cong suat tieu thu cua toan bo linh kien de chon nguon phu hop.',1390000.00,1290000.00,12,'active','2026-10-31 04:18:50','2026-11-02 07:05:26'),(7,7,'Logitech G102 LIGHTSYNC','Chuot Logitech G102 LIGHTSYNC ket noi USB co day, thiet ke gon gang phuc vu hoc tap, lam viec va choi game. He thong den LIGHTSYNC RGB va cac nut bam co the tuy chinh bang phan mem ho tro.',399000.00,359000.00,28,'active','2026-10-31 04:18:50','2026-12-08 11:59:56'),(17,1,'AMD Ryzen 5 5600','Bo vi xu ly AMD Ryzen 5 5600, 6 nhan 12 luong, socket AM4, phu hop cho gaming, hoc tap va lam viec.',2390000.00,1280000.00,10,'active','2026-11-10 06:59:50','2026-12-03 13:36:18'),(18,1,'Intel Core i7-12700F','Bo vi xu ly Intel Core i7-12700F, 12 nhan 20 luong, socket LGA1700, phu hop gaming va da nhiem.',6290000.00,NULL,5,'active','2026-11-10 06:59:50','2026-12-07 02:38:34'),(19,2,'Corsair Vengeance LPX 16GB DDR4 3200MHz','Bo nho RAM Corsair Vengeance LPX dung luong 16GB, chuan DDR4, toc do 3200MHz.',950000.00,899000.00,1,'active','2026-11-10 06:59:50','2026-12-08 14:36:14'),(20,2,'Kingston Fury Beast 32GB DDR5 5600MHz','Bo nho RAM Kingston Fury Beast dung luong 32GB, chuan DDR5, toc do 5600MHz.',2590000.00,2490000.00,6,'active','2026-11-10 06:59:50','2026-11-10 06:59:50'),(21,3,'Gigabyte GeForce RTX 3060 12GB','Card do hoa Gigabyte GeForce RTX 3060 voi 12GB GDDR6, phu hop gaming va xu ly do hoa.',6990000.00,6790000.00,3,'active','2026-11-10 06:59:50','2026-12-07 02:27:34'),(22,3,'MSI GeForce RTX 4060 Ventus 2X 8GB','Card do hoa MSI GeForce RTX 4060 Ventus 2X voi 8GB GDDR6, ho tro DLSS 3 va Ray Tracing.',8390000.00,8090000.00,4,'active','2026-11-10 06:59:50','2026-11-10 06:59:50'),(23,4,'ASUS PRIME B760M-A WIFI DDR4','Bo mach chu Intel B760, socket LGA1700, ho tro RAM DDR4 va ket noi Wi-Fi.',3590000.00,3390000.00,5,'active','2026-11-10 06:59:50','2026-11-10 06:59:50'),(24,4,'Gigabyte B550M DS3H','Bo mach chu AMD B550, socket AM4, kich thuoc Micro-ATX, ho tro RAM DDR4.',2290000.00,2190000.00,7,'active','2026-11-10 06:59:50','2026-11-10 06:59:50'),(25,5,'WD Blue SN580 1TB NVMe','O cung SSD WD Blue SN580 dung luong 1TB, giao tiep M.2 NVMe, phu hop cai dat he dieu hanh va luu tru.',1890000.00,1790000.00,9,'active','2026-11-10 06:59:50','2026-11-10 06:59:50'),(26,5,'Seagate Barracuda 2TB','O cung HDD Seagate Barracuda dung luong 2TB, giao tiep SATA, phu hop luu tru du lieu.',1690000.00,1590000.00,8,'active','2026-11-10 06:59:50','2026-11-10 06:59:50'),(27,6,'Cooler Master MWE 650 Bronze V2','Bo nguon Cooler Master cong suat 650W, chung nhan 80 Plus Bronze.',1490000.00,1390000.00,6,'active','2026-11-10 06:59:50','2026-11-10 06:59:50'),(28,7,'Logitech G213 Prodigy','Ban phim Logitech G213 Prodigy co den RGB, phu hop hoc tap, lam viec va gaming.',1090000.00,999000.00,8,'active','2026-11-10 06:59:50','2026-11-10 06:59:50'),(29,7,'HyperX Cloud Stinger 2','Tai nghe gaming HyperX Cloud Stinger 2, micro tich hop va ket noi day.',1290000.00,1190000.00,6,'active','2026-11-10 06:59:50','2026-11-10 06:59:50'),(30,7,'Kingston DataTraveler Exodia 128GB','USB Kingston DataTraveler Exodia dung luong 128GB, dung de luu tru va sao chep du lieu.',250000.00,229000.00,18,'active','2026-11-10 06:59:50','2026-12-07 09:18:02'),(31,7,'Logitech K120 USB','Ban phim Logitech K120 ket noi USB, thiet ke don gian phuc vu hoc tap va van phong.',220000.00,199000.00,13,'active','2026-11-10 06:59:50','2026-12-08 11:59:56'),(32,8,'LG UltraGear 24GN65R-B 24\" IPS 144Hz 1ms','Màn hình gaming LG 24 inch Full HD tấm nền IPS, tần số quét 144Hz, 1ms GtG, hỗ trợ FreeSync Premium.',3990000.00,3590000.00,12,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(33,8,'ASUS TUF Gaming VG27AQ 27\" 2K IPS 165Hz','Màn hình ASUS 27 inch QHD 2560x1440, 165Hz, G-Sync Compatible, HDR10.',7490000.00,6890000.00,6,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(34,8,'Dell UltraSharp U2422H 24\" Full HD IPS','Màn hình văn phòng và đồ họa Dell UltraSharp viền siêu mỏng, chuẩn màu 100% sRGB.',5890000.00,NULL,3,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(35,8,'Samsung Odyssey G5 27\" Cong 2K 144Hz','Màn hình cong 1000R Samsung 27 inch độ phân giải 2K QHD, tần số quét 144Hz.',6490000.00,5990000.00,8,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(36,1,'AMD Ryzen 7 7800X3D (8 nhân 16 luồng)','CPU gaming hàng đầu từ AMD với công nghệ 3D V-Cache, socket AM5, xung nhịp tối đa 5.0GHz.',10490000.00,9890000.00,5,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(37,1,'Intel Core i5-14400F (10 nhân 16 luồng)','CPU Intel thế hệ 14 socket LGA 1700, 10 nhân 16 luồng, hiệu năng tối ưu cho gaming và làm việc.',5290000.00,4990000.00,14,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(38,3,'Gigabyte GeForce RTX 4070 WINDFORCE OC 12GB','Card đồ họa Gigabyte 3 quạt tản nhiệt, 12GB GDDR6X, hỗ trợ DLSS 3 và Ray Tracing.',16490000.00,15690000.00,4,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(39,3,'MSI Radeon RX 7600 MECH 2X CLASSIC 8G','Card đồ họa AMD Radeon RX 7600 từ MSI, 8GB GDDR6, chiến mượt game Full HD.',7290000.00,6790000.00,2,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(40,3,'ASUS ROG Strix GeForce RTX 4070 Ti SUPER 16GB','Card đồ họa cao cấp ASUS ROG Strix, 16GB GDDR6X, thiết kế tản nhiệt hầm hố.',24990000.00,NULL,45,'active','2026-12-08 12:19:33','2026-12-08 14:41:21'),(41,2,'G.Skill Trident Z5 RGB 32GB (2x16GB) DDR5 6000MHz','RAM DDR5 cao cấp G.Skill với LED RGB, bus 6000MHz tối ưu cho Intel Gen 13/14 và AMD AM5.',3490000.00,3190000.00,11,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(42,2,'TeamGroup T-Force Delta RGB 16GB (2x8GB) DDR4 3600MHz','RAM gaming TeamGroup tản nhiệt nhôm kèm LED RGB đồng bộ mainboard.',1290000.00,1150000.00,15,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(43,4,'Gigabyte B650M AORUS ELITE AX (AM5)','Bo mạch chủ Gigabyte socket AM5 hỗ trợ RAM DDR5, tích hợp Wi-Fi 6E và 2 khe M.2 PCIe 4.0.',4890000.00,4590000.00,7,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(44,4,'ASUS TUF GAMING Z790-PLUS WIFI (LGA 1700)','Mainboard ASUS Z790 chuẩn ATX, VRM 16+1 pha, hỗ trợ DDR5 và PCIe 5.0.',6990000.00,NULL,3,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(45,5,'WD Black SN850X 1TB NVMe PCIe Gen4','Ổ cứng SSD NVMe tốc độ đọc lên tới 7300MB/s từ Western Digital cho PC gaming và PS5.',2490000.00,2290000.00,9,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(46,5,'Kingston NV2 500GB M.2 PCIe Gen4 NVMe','SSD Kingston NV2 500GB giá tốt, tốc độ đọc 3500MB/s phù hợp nâng cấp laptop và PC.',990000.00,890000.00,20,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(47,6,'Cooler Master MWE 750 Bronze V2 750W 80 Plus Bronze','Nguồn máy tính Cooler Master công suất 750W, dây đen dẹt, tụ Nhật bền bỉ.',1790000.00,1650000.00,10,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(48,6,'Seasonic Focus GX-850 850W 80 Plus Gold Full Modular','Nguồn cao cấp Seasonic 850W chuẩn 80 Plus Gold, thiết kế Full Modular dễ đi dây.',3490000.00,NULL,0,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(49,9,'Keychron K2 V2 Nhôm RGB Hotswap (Brown Switch)','Bàn phím cơ không dây Keychron K2 layout 75%, khung nhôm, hỗ trợ Mac/Windows.',2190000.00,1990000.00,9,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(50,9,'Akko 3087S RGB World Tour Tokyo (Akko CS Switch)','Bàn phím cơ Akko TKL 87 phím, keycap PBT Dye-Sub, đèn nền RGB.',1590000.00,1390000.00,6,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(51,9,'Razer BlackWidow V3 Tenkeyless (Green Switch)','Bàn phím cơ gaming Razer TKL nhỏ gọn, switch Razer Green phản hồi xúc giác.',2490000.00,2190000.00,3,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(52,10,'Logitech G Pro X Superlight Wireless (Đen)','Chuột gaming không dây siêu nhẹ 63g, cảm biến HERO 25K, pin 70 giờ.',2990000.00,2690000.00,7,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(53,10,'Razer DeathAdder V3 Pro Wireless','Chuột công thái học không dây Razer, cảm biến Focus Pro 30K, trọng lượng 63g.',3390000.00,3090000.00,4,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(54,11,'DeepCool AK400 Digital (Màn hình hiển thị nhiệt độ)','Tản nhiệt khí CPU DeepCool 4 ống đồng, kèm màn hình LED hiển thị nhiệt độ CPU.',890000.00,790000.00,14,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(55,11,'NZXT Kraken 240 RGB (Tản nhiệt nước AIO 240mm)','Tản nhiệt nước AIO NZXT 240mm với màn hình LCD trên block nước và 2 quạt RGB.',3890000.00,3590000.00,5,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(56,12,'NZXT H5 Flow Matte Black (Mid-Tower)','Vỏ case NZXT H5 Flow mặt lưới thoáng khí tối đa, kèm quạt nghiêng làm mát GPU.',2290000.00,2090000.00,8,'active','2026-12-08 12:19:33','2026-12-08 12:19:33'),(57,12,'Montech Air 903 Max Black (4 quạt ARGB)','Case Montech rộng rãi hỗ trợ VGA dài 400mm, gắn sẵn 4 quạt 140mm.',1690000.00,1550000.00,11,'active','2026-12-08 12:19:33','2026-12-08 12:19:33');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_settings`
--

DROP TABLE IF EXISTS `site_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `site_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` varchar(255) NOT NULL DEFAULT '',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_settings`
--

LOCK TABLES `site_settings` WRITE;
/*!40000 ALTER TABLE `site_settings` DISABLE KEYS */;
INSERT INTO `site_settings` VALUES ('flash_sale_enabled','0','2026-12-08 14:52:21'),('flash_sale_end_at','2026-12-09T12:59:00+07:00','2026-12-07 02:39:01');
/*!40000 ALTER TABLE `site_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `user_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'customer',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'lan288005','$2y$10$eHOygTHu/By7rZSJKuKM7..U5rmHqqNbw4Mjf2bmbs6hF/3C/yOrS','Thị Thu Lan Trần','lan288005@gmail.com','0358874133','customer','active','2026-10-30 06:33:41'),(2,'admin','$2y$12$cIb8SyNr9J32lLUoAZNlyetH2FRfRCSm3z7h6Kqs5vgV4lHuVWrKG','Administrator','admin@computerstore.com',NULL,'admin','active','2026-11-02 04:27:04'),(3,'hoaithuong','$2y$10$MuWxfvqoAgsjNfsI9cOKNuJHYrohrG4GPjr7cQvMBTSRB6QDFlT4G','Nguyễn Hoài Thương','hoaithuong@gmail.com','0923855426','manager','active','2026-11-27 07:18:36');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'chuyennganh'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-08 22:04:53
