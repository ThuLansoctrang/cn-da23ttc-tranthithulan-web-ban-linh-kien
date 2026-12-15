ALTER TABLE `orders`
    ADD COLUMN `tracking_code` VARCHAR(100) NULL DEFAULT NULL AFTER `estimated_delivery_end`,
    ADD COLUMN `shipping_provider` VARCHAR(100) NULL DEFAULT NULL AFTER `tracking_code`,
    ADD COLUMN `tracking_url` VARCHAR(500) NULL DEFAULT NULL AFTER `shipping_provider`;
