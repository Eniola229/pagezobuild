-- Pagezo Build - Phase 2c (Batch C: reviews, support tickets, newsletters)
-- Run in phpMyAdmin ONLY if you cannot use `php artisan migrate --force`. Never touches existing rows.

SET NAMES utf8mb4;

ALTER TABLE `store_orders` ADD COLUMN `review_token` VARCHAR(64) NULL AFTER `notes`;
ALTER TABLE `store_orders` ADD INDEX `store_orders_review_token_index` (`review_token`);

CREATE TABLE IF NOT EXISTS `product_reviews` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `product_id` CHAR(36) NOT NULL,
  `order_id` CHAR(36) NULL,
  `site_customer_id` CHAR(36) NULL,
  `author_name` VARCHAR(190) NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `body` TEXT NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `product_reviews_site_id_index` (`site_id`),
  KEY `product_reviews_product_id_index` (`product_id`),
  KEY `product_reviews_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `support_tickets` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `name` VARCHAR(190) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(40) NULL,
  `subject` VARCHAR(190) NOT NULL,
  `body` TEXT NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'open',
  `assigned_admin_id` CHAR(36) NULL,
  `last_reply_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `support_tickets_site_id_index` (`site_id`),
  KEY `support_tickets_status_index` (`status`),
  KEY `support_tickets_assigned_admin_id_index` (`assigned_admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `support_replies` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `ticket_id` CHAR(36) NOT NULL,
  `author_name` VARCHAR(190) NOT NULL,
  `by_seller` TINYINT(1) NOT NULL DEFAULT 1,
  `body` TEXT NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `support_replies_ticket_id_index` (`ticket_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
  UNIQUE KEY `newsletter_subscribers_site_email_unique` (`site_id`, `email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `newsletter_campaigns` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `user_id` CHAR(36) NOT NULL,
  `subject` VARCHAR(190) NOT NULL,
  `body` TEXT NOT NULL,
  `recipients` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` VARCHAR(20) NOT NULL DEFAULT 'sent',
  `error` TEXT NULL,
  `sent_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `newsletter_campaigns_site_id_index` (`site_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

