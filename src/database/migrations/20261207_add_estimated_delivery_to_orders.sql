ALTER TABLE `orders`
    ADD COLUMN `estimated_delivery_start` DATE NULL DEFAULT NULL AFTER `note`,
    ADD COLUMN `estimated_delivery_end` DATE NULL DEFAULT NULL AFTER `estimated_delivery_start`;
