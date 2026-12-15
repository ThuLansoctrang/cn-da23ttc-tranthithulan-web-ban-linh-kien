ALTER TABLE `addresses`
    ADD COLUMN `province` VARCHAR(100) NOT NULL DEFAULT '' AFTER `phone`,
    ADD COLUMN `district` VARCHAR(100) NOT NULL DEFAULT '' AFTER `province`,
    ADD COLUMN `ward` VARCHAR(100) NOT NULL DEFAULT '' AFTER `district`,
    ADD COLUMN `address_type` ENUM('home', 'office', 'other') NOT NULL DEFAULT 'home' AFTER `address_detail`;
