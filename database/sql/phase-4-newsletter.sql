-- Seller newsletter: subscribers (if missing), campaigns and one delivery row per subscriber (queue).
-- Safe to run more than once. Same as migration 2026_12_20_000001_create_site_newsletter_tables.

CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `name` VARCHAR(190) NULL,
  `source` VARCHAR(30) NOT NULL DEFAULT 'site',
  `confirmed` TINYINT(1) NOT NULL DEFAULT 1,
  `unsubscribed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `newsletter_subscribers_site_id_index` (`site_id`),
  UNIQUE KEY `newsletter_subscribers_site_id_email_unique` (`site_id`, `email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_newsletter_campaigns` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `user_id` CHAR(36) NOT NULL,
  `subject` VARCHAR(190) NOT NULL,
  `preheader` VARCHAR(190) NULL,
  `body` LONGTEXT NOT NULL,
  `recipients` INT UNSIGNED NOT NULL DEFAULT 0,
  `sent_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `failed_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` VARCHAR(12) NOT NULL DEFAULT 'queued',
  `error` TEXT NULL,
  `sent_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `site_newsletter_campaigns_site_id_index` (`site_id`),
  KEY `site_newsletter_campaigns_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_newsletter_deliveries` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `campaign_id` CHAR(36) NOT NULL,
  `subscriber_id` CHAR(36) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `status` VARCHAR(10) NOT NULL DEFAULT 'pending',
  `error` VARCHAR(500) NULL,
  `sent_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `site_newsletter_deliveries_campaign_id_index` (`campaign_id`),
  UNIQUE KEY `site_newsletter_deliveries_campaign_subscriber_unique` (`campaign_id`, `subscriber_id`),
  KEY `site_newsletter_deliveries_campaign_status_index` (`campaign_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
