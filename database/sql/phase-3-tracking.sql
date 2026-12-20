-- Tracking and label columns on store_orders. Run once in phpMyAdmin if you cannot run migrations.
ALTER TABLE `store_orders`
  ADD COLUMN `shipping_city` VARCHAR(120) NULL,
  ADD COLUMN `shipping_postcode` VARCHAR(20) NULL,
  ADD COLUMN `tracking_number` VARCHAR(80) NULL,
  ADD COLUMN `tracking_carrier` VARCHAR(20) NULL,
  ADD COLUMN `tracking_status` VARCHAR(190) NULL,
  ADD COLUMN `tracking_checked_at` TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN `label_key` VARCHAR(300) NULL;
INSERT IGNORE INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_18_000003_add_tracking_to_store_orders', 99);
