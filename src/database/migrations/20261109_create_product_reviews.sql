CREATE TABLE IF NOT EXISTS `product_reviews` (
  `review_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_detail_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comment` varchar(1000) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'visible',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`review_id`),
  UNIQUE KEY `uq_product_reviews_order_detail` (`order_detail_id`),
  KEY `idx_product_reviews_status_created` (`status`, `created_at`),
  CONSTRAINT `fk_product_reviews_order_detail`
    FOREIGN KEY (`order_detail_id`) REFERENCES `order_details` (`order_detail_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
