ALTER TABLE `payments`
    ADD COLUMN `payment_code` VARCHAR(64) NULL DEFAULT NULL AFTER `transaction_code`,
    ADD COLUMN `expires_at` DATETIME NULL DEFAULT NULL AFTER `paid_at`,
    ADD COLUMN `provider_payload` TEXT NULL DEFAULT NULL AFTER `expires_at`,
    ADD UNIQUE KEY `uq_payments_transaction_code` (`transaction_code`);
