-- Pagezo Build - Phase 2b (Batch B: Phases 4-6, commerce)
-- Creates the store, bookings, courses, students, downloads and AI studio tables.
-- Run in phpMyAdmin ONLY if you cannot use `php artisan migrate --force`. Never touches Phase 1 data.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `store_categories` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(130) NOT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `store_categories_site_id_index` (`site_id`),
  UNIQUE KEY `store_categories_site_id_slug_unique` (`site_id`, `slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `store_products` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `category_id` CHAR(36) NULL,
  `name` VARCHAR(190) NOT NULL,
  `slug` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `price_minor` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `compare_at_minor` BIGINT UNSIGNED NULL,
  `stock` INT UNSIGNED NULL,
  `is_digital` TINYINT(1) NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `image_key` VARCHAR(500) NULL,
  `download_media_key` VARCHAR(500) NULL,
  `images` JSON NULL,
  `options` JSON NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `store_products_site_id_index` (`site_id`),
  KEY `store_products_category_id_index` (`category_id`),
  KEY `store_products_active_index` (`active`),
  UNIQUE KEY `store_products_site_id_slug_unique` (`site_id`, `slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `delivery_zones` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `fee_minor` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `delivery_zones_site_id_index` (`site_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `discount_codes` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `code` VARCHAR(60) NOT NULL,
  `kind` VARCHAR(10) NOT NULL DEFAULT 'percent',
  `value` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `max_uses` INT UNSIGNED NULL,
  `uses` INT UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` TIMESTAMP NULL DEFAULT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `discount_codes_site_id_index` (`site_id`),
  UNIQUE KEY `discount_codes_site_id_code_unique` (`site_id`, `code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `store_orders` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `number` INT UNSIGNED NOT NULL,
  `customer_name` VARCHAR(190) NOT NULL,
  `customer_email` VARCHAR(190) NULL,
  `customer_phone` VARCHAR(40) NULL,
  `items` JSON NOT NULL,
  `subtotal_minor` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `discount_minor` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `delivery_minor` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `total_minor` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `currency` VARCHAR(3) NOT NULL DEFAULT 'NGN',
  `zone_name` VARCHAR(120) NULL,
  `discount_code` VARCHAR(60) NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `payment_method` VARCHAR(20) NOT NULL DEFAULT 'online',
  `payment_provider` VARCHAR(20) NULL,
  `payment_ref` VARCHAR(100) NULL,
  `paid_at` TIMESTAMP NULL DEFAULT NULL,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `store_orders_site_id_index` (`site_id`),
  KEY `store_orders_status_index` (`status`),
  KEY `store_orders_payment_ref_index` (`payment_ref`),
  UNIQUE KEY `store_orders_site_id_number_unique` (`site_id`, `number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `booking_services` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `name` VARCHAR(190) NOT NULL,
  `description` TEXT NULL,
  `duration_minutes` INT UNSIGNED NOT NULL DEFAULT 60,
  `buffer_minutes` INT UNSIGNED NOT NULL DEFAULT 0,
  `price_minor` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `deposit_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `booking_services_site_id_index` (`site_id`),
  KEY `booking_services_active_index` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bookings` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `service_id` CHAR(36) NOT NULL,
  `customer_name` VARCHAR(190) NOT NULL,
  `customer_email` VARCHAR(190) NOT NULL,
  `customer_phone` VARCHAR(40) NULL,
  `start_at` TIMESTAMP NOT NULL,
  `end_at` TIMESTAMP NOT NULL,
  `price_minor` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `deposit_minor` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `deposit_paid` TINYINT(1) NOT NULL DEFAULT 0,
  `payment_ref` VARCHAR(100) NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'confirmed',
  `notes` TEXT NULL,
  `reminded_1` TINYINT(1) NOT NULL DEFAULT 0,
  `reminded_2` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `bookings_site_id_index` (`site_id`),
  KEY `bookings_service_id_index` (`service_id`),
  KEY `bookings_start_at_index` (`start_at`),
  KEY `bookings_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_customers` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `name` VARCHAR(190) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `site_customers_site_id_index` (`site_id`),
  UNIQUE KEY `site_customers_site_id_email_unique` (`site_id`, `email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `courses` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `title` VARCHAR(190) NOT NULL,
  `slug` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `price_minor` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `cover_key` VARCHAR(500) NULL,
  `drip_days` INT UNSIGNED NOT NULL DEFAULT 0,
  `certificate_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `published` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `courses_site_id_index` (`site_id`),
  KEY `courses_published_index` (`published`),
  UNIQUE KEY `courses_site_id_slug_unique` (`site_id`, `slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_lessons` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `course_id` CHAR(36) NOT NULL,
  `title` VARCHAR(190) NOT NULL,
  `type` VARCHAR(10) NOT NULL DEFAULT 'text',
  `body` TEXT NULL,
  `video_url` VARCHAR(500) NULL,
  `media_key` VARCHAR(500) NULL,
  `free_preview` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `course_lessons_course_id_index` (`course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_enrollments` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `site_customer_id` CHAR(36) NOT NULL,
  `course_id` CHAR(36) NOT NULL,
  `order_id` CHAR(36) NULL,
  `source` VARCHAR(20) NOT NULL DEFAULT 'purchase',
  `progress` JSON NULL,
  `completed_at` TIMESTAMP NULL DEFAULT NULL,
  `certificate_number` VARCHAR(30) NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `course_enrollments_site_id_index` (`site_id`),
  KEY `course_enrollments_site_customer_id_index` (`site_customer_id`),
  KEY `course_enrollments_course_id_index` (`course_id`),
  UNIQUE KEY `course_enrollments_customer_course_unique` (`site_customer_id`, `course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `protected_downloads` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `site_customer_id` CHAR(36) NULL,
  `order_id` CHAR(36) NULL,
  `product_id` CHAR(36) NULL,
  `lesson_id` CHAR(36) NULL,
  `label` VARCHAR(190) NOT NULL,
  `media_key` VARCHAR(500) NOT NULL,
  `token` VARCHAR(64) NOT NULL,
  `max_downloads` INT UNSIGNED NOT NULL DEFAULT 3,
  `downloads` INT UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` TIMESTAMP NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `protected_downloads_site_id_index` (`site_id`),
  KEY `protected_downloads_site_customer_id_index` (`site_customer_id`),
  UNIQUE KEY `protected_downloads_token_unique` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `studio_items` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `user_id` CHAR(36) NOT NULL,
  `role` VARCHAR(40) NOT NULL,
  `product_id` CHAR(36) NULL,
  `course_id` CHAR(36) NULL,
  `prompt` TEXT NULL,
  `output_kind` VARCHAR(10) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `r2_key` VARCHAR(500) NULL,
  `text` TEXT NULL,
  `ai_usage_id` CHAR(36) NULL,
  `error` VARCHAR(500) NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `studio_items_site_id_index` (`site_id`),
  KEY `studio_items_user_id_index` (`user_id`),
  KEY `studio_items_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

