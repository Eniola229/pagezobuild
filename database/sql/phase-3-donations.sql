-- Donations (giving sites). Run once in phpMyAdmin if you cannot run migrations.
CREATE TABLE IF NOT EXISTS `donation_campaigns` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `title` VARCHAR(190) NOT NULL,
  `description` TEXT NULL,
  `goal_minor` BIGINT UNSIGNED NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `donation_campaigns_site_id_index` (`site_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `donations` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `campaign_id` CHAR(36) NULL,
  `order_id` CHAR(36) NULL,
  `donor_name` VARCHAR(190) NOT NULL,
  `donor_email` VARCHAR(190) NULL,
  `amount_minor` BIGINT UNSIGNED NOT NULL,
  `currency` VARCHAR(3) NOT NULL,
  `frequency` VARCHAR(10) NOT NULL DEFAULT 'once',
  `anonymous` TINYINT(1) NOT NULL DEFAULT 0,
  `message` VARCHAR(500) NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `method` VARCHAR(20) NOT NULL DEFAULT 'online',
  `paid_at` TIMESTAMP NULL DEFAULT NULL,
  `last_reminded_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `donations_site_id_index` (`site_id`),
  KEY `donations_campaign_id_index` (`campaign_id`),
  KEY `donations_order_id_index` (`order_id`),
  KEY `donations_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_18_000002_create_donation_tables', 99);
