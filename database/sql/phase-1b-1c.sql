-- Pagezo Build, Phase 1B + 1C: SQL equivalent of the migration and seeders.
-- Run AFTER phase-1a.sql. Use this file OR `php artisan migrate --seed`, never both.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE `settings` (
  `key` varchar(120),
  `value` longtext DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `features` (
  `id` char(36),
  `key` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `pause_message` varchar(500) DEFAULT NULL,
  `resume_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `features_key_unique` (`key`),
  KEY `features_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `plans` (
  `id` char(36),
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `badge` varchar(60) DEFAULT NULL,
  `description` varchar(500) DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_free` tinyint(1) NOT NULL DEFAULT 0,
  `monthly_price_cents` int unsigned NOT NULL DEFAULT 0,
  `yearly_price_cents` int unsigned DEFAULT NULL,
  `yearly_discount_percent` smallint unsigned NOT NULL DEFAULT 20,
  `trial_days` smallint unsigned NOT NULL DEFAULT 0,
  `limits` json DEFAULT NULL,
  `bachs_monthly_product_id` varchar(255) DEFAULT NULL,
  `bachs_monthly_trial_product_id` varchar(255) DEFAULT NULL,
  `bachs_yearly_product_id` varchar(255) DEFAULT NULL,
  `bachs_yearly_trial_product_id` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plans_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `plan_features` (
  `plan_id` char(36) NOT NULL,
  `feature_id` char(36) NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `limit_value` bigint DEFAULT NULL,
  PRIMARY KEY (`plan_id`,`feature_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `feature_overrides` (
  `id` char(36),
  `user_id` char(36) NOT NULL,
  `kind` varchar(20) NOT NULL,
  `key` varchar(255) NOT NULL,
  `enabled` tinyint(1) DEFAULT NULL,
  `limit_value` bigint DEFAULT NULL,
  `reason` varchar(500) NOT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `admin_id` char(36) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `feature_overrides_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subscriptions` (
  `id` char(36),
  `user_id` char(36) NOT NULL,
  `plan_id` char(36) NOT NULL,
  `interval` varchar(10) NOT NULL DEFAULT 'month',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `source` varchar(20) NOT NULL DEFAULT 'bachs',
  `bachs_checkout_id` varchar(255) DEFAULT NULL,
  `bachs_subscription_id` varchar(255) DEFAULT NULL,
  `bachs_customer_id` varchar(255) DEFAULT NULL,
  `bachs_product_id` varchar(255) DEFAULT NULL,
  `coupon_id` char(36) DEFAULT NULL,
  `coupon_cycles_remaining` smallint unsigned DEFAULT NULL,
  `amount_cents` int unsigned NOT NULL DEFAULT 0,
  `currency` varchar(3) NOT NULL DEFAULT 'USD',
  `trial_ends_at` timestamp NULL DEFAULT NULL,
  `current_period_start` timestamp NULL DEFAULT NULL,
  `current_period_end` timestamp NULL DEFAULT NULL,
  `next_billed_at` timestamp NULL DEFAULT NULL,
  `cancel_at_period_end` tinyint(1) NOT NULL DEFAULT 0,
  `canceled_at` timestamp NULL DEFAULT NULL,
  `cancel_reason` varchar(255) DEFAULT NULL,
  `ended_at` timestamp NULL DEFAULT NULL,
  `past_due_since` timestamp NULL DEFAULT NULL,
  `admin_ends_at` timestamp NULL DEFAULT NULL,
  `last_event_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscriptions_user_id_index` (`user_id`),
  KEY `subscriptions_plan_id_index` (`plan_id`),
  KEY `subscriptions_status_index` (`status`),
  KEY `subscriptions_bachs_checkout_id_index` (`bachs_checkout_id`),
  UNIQUE KEY `subscriptions_bachs_subscription_id_unique` (`bachs_subscription_id`),
  KEY `subscriptions_user_id_status_index` (`user_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subscription_events` (
  `id` char(36),
  `subscription_id` char(36) NOT NULL,
  `type` varchar(60) NOT NULL,
  `from_status` varchar(20) DEFAULT NULL,
  `to_status` varchar(20) DEFAULT NULL,
  `data` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscription_events_subscription_id_index` (`subscription_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `invoices` (
  `id` char(36),
  `user_id` char(36) NOT NULL,
  `subscription_id` char(36) DEFAULT NULL,
  `bachs_invoice_id` varchar(255) NOT NULL,
  `bachs_charge_id` varchar(255) DEFAULT NULL,
  `number` varchar(40) DEFAULT NULL,
  `status` varchar(20) NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'USD',
  `subtotal_cents` int unsigned NOT NULL DEFAULT 0,
  `total_cents` int unsigned NOT NULL DEFAULT 0,
  `amount_paid_cents` int unsigned NOT NULL DEFAULT 0,
  `refunded_cents` int unsigned NOT NULL DEFAULT 0,
  `period_start` timestamp NULL DEFAULT NULL,
  `period_end` timestamp NULL DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `invoices_user_id_index` (`user_id`),
  KEY `invoices_subscription_id_index` (`subscription_id`),
  UNIQUE KEY `invoices_bachs_invoice_id_unique` (`bachs_invoice_id`),
  KEY `invoices_bachs_charge_id_index` (`bachs_charge_id`),
  UNIQUE KEY `invoices_number_unique` (`number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `coupons` (
  `id` char(36),
  `code` varchar(40) NOT NULL,
  `name` varchar(120) NOT NULL,
  `percent_off` smallint unsigned DEFAULT NULL,
  `amount_off_cents` int unsigned DEFAULT NULL,
  `duration` varchar(20) NOT NULL DEFAULT 'once',
  `duration_cycles` smallint unsigned DEFAULT NULL,
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `max_redemptions` int unsigned DEFAULT NULL,
  `times_redeemed` int unsigned NOT NULL DEFAULT 0,
  `plan_ids` json DEFAULT NULL,
  `stackable` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupons_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `coupon_prices` (
  `id` char(36),
  `coupon_id` char(36) NOT NULL,
  `plan_id` char(36) NOT NULL,
  `interval` varchar(10) NOT NULL,
  `bachs_product_id` varchar(255) DEFAULT NULL,
  `bachs_trial_product_id` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `coupon_prices_coupon_id_index` (`coupon_id`),
  UNIQUE KEY `coupon_prices_coupon_id_plan_id_interval_unique` (`coupon_id`,`plan_id`,`interval`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `coupon_redemptions` (
  `id` char(36),
  `coupon_id` char(36) NOT NULL,
  `user_id` char(36) NOT NULL,
  `subscription_id` char(36) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `coupon_redemptions_coupon_id_index` (`coupon_id`),
  KEY `coupon_redemptions_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `exchange_rates` (
  `currency` varchar(3),
  `rate` varchar(40) NOT NULL,
  `fetched_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`currency`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `webhook_events` (
  `id` char(36),
  `provider` varchar(30) NOT NULL,
  `event_id` varchar(100) NOT NULL,
  `type` varchar(100) NOT NULL,
  `payload` json NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'received',
  `attempts` smallint unsigned NOT NULL DEFAULT 0,
  `error` text DEFAULT NULL,
  `event_created_at` timestamp NULL DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `webhook_events_provider_index` (`provider`),
  KEY `webhook_events_type_index` (`type`),
  KEY `webhook_events_status_index` (`status`),
  UNIQUE KEY `webhook_events_provider_event_id_unique` (`provider`,`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subscription_reminders` (
  `id` char(36),
  `subscription_id` char(36) NOT NULL,
  `kind` varchar(30) NOT NULL,
  `period_ref` varchar(40) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscription_reminders_subscription_id_index` (`subscription_id`),
  UNIQUE KEY `subscription_reminders_subscription_id_kind_period_ref_unique` (`subscription_id`,`kind`,`period_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `legal_documents` (
  `id` char(36),
  `slug` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `current_version_id` char(36) DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `legal_documents_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `legal_document_versions` (
  `id` char(36),
  `document_id` char(36) NOT NULL,
  `version` int unsigned NOT NULL,
  `body` longtext NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'published',
  `published_at` timestamp NULL DEFAULT NULL,
  `created_by` char(36) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `legal_document_versions_document_id_index` (`document_id`),
  UNIQUE KEY `legal_document_versions_document_id_version_unique` (`document_id`,`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `legal_acceptances` (
  `id` char(36),
  `user_id` char(36) NOT NULL,
  `version_id` char(36) NOT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `accepted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `legal_acceptances_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cookie_consents` (
  `id` char(36),
  `visitor_id` varchar(64) NOT NULL,
  `analytics` tinyint(1) NOT NULL DEFAULT 0,
  `marketing` tinyint(1) NOT NULL DEFAULT 0,
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cookie_consents_visitor_id_index` (`visitor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tracking_events` (
  `id` char(36),
  `user_id` char(36) DEFAULT NULL,
  `internal_event` varchar(60) NOT NULL,
  `platform` varchar(20) NOT NULL,
  `event_id` varchar(64) NOT NULL,
  `payload_hash` varchar(64) DEFAULT NULL,
  `payload` json DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `attempts` smallint unsigned NOT NULL DEFAULT 0,
  `sent_at` timestamp NULL DEFAULT NULL,
  `error` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tracking_events_user_id_index` (`user_id`),
  KEY `tracking_events_internal_event_index` (`internal_event`),
  KEY `tracking_events_platform_index` (`platform`),
  KEY `tracking_events_event_id_index` (`event_id`),
  KEY `tracking_events_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `media_assets` (
  `id` char(36),
  `slot` varchar(120) NOT NULL,
  `r2_key` varchar(500) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `size_bytes` int unsigned NOT NULL,
  `alt` varchar(255) DEFAULT NULL,
  `kind` varchar(20) NOT NULL DEFAULT 'image',
  `poster_key` varchar(500) DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 0,
  `version` int unsigned NOT NULL DEFAULT 1,
  `uploaded_by` char(36) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `media_assets_slot_index` (`slot`),
  KEY `media_assets_is_current_index` (`is_current`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blog_posts` (
  `id` char(36),
  `slug` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `excerpt` varchar(500) DEFAULT NULL,
  `body` longtext NOT NULL,
  `cover_key` varchar(500) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `published_at` timestamp NULL DEFAULT NULL,
  `seo_title` varchar(255) DEFAULT NULL,
  `seo_description` varchar(300) DEFAULT NULL,
  `author` varchar(120) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blog_posts_slug_unique` (`slug`),
  KEY `blog_posts_status_index` (`status`),
  KEY `blog_posts_published_at_index` (`published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `careers` (
  `id` char(36),
  `slug` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `department` varchar(120) DEFAULT NULL,
  `location` varchar(120) DEFAULT NULL,
  `employment_type` varchar(60) DEFAULT NULL,
  `description` longtext NOT NULL,
  `requirements` longtext DEFAULT NULL,
  `how_to_apply` longtext DEFAULT NULL,
  `is_open` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `careers_slug_unique` (`slug`),
  KEY `careers_is_open_index` (`is_open`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `help_articles` (
  `id` char(36),
  `slug` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `category` varchar(80) NOT NULL,
  `body` longtext NOT NULL,
  `sort_order` int NOT NULL DEFAULT 0,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `help_articles_slug_unique` (`slug`),
  KEY `help_articles_is_published_index` (`is_published`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `contact_messages` (
  `id` char(36),
  `name` varchar(120) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject` varchar(190) DEFAULT NULL,
  `message` text NOT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `handled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `users`
  ADD COLUMN `trial_used_at` timestamp NULL DEFAULT NULL,
  ADD COLUMN `bachs_customer_id` varchar(255) DEFAULT NULL,
  ADD COLUMN `sites_offline_at` timestamp NULL DEFAULT NULL,
  ADD COLUMN `tracking_consent` tinyint(1) NOT NULL DEFAULT 0,
  ADD COLUMN `tracking_ids` json DEFAULT NULL;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_15_000001_create_billing_and_site_tables', 2);

-- Features
INSERT INTO `features` (`id`,`key`,`name`,`description`,`status`,`created_at`,`updated_at`) VALUES
('429ba73f-21ae-54e4-a31e-f0e5b8856dad','store','Online store','Sell physical and digital products.','active',NOW(),NOW()),
('3d725e02-0bfb-5862-a974-e1b6801682a8','bookings','Bookings','Take paid or free bookings.','active',NOW(),NOW()),
('b4214065-5630-5b25-ba79-aa0ce269960b','courses','Courses','Sell courses with student sign-in.','active',NOW(),NOW()),
('2794ee44-e741-5df3-9f66-5c290a1aa6b0','digital_products','Digital products','Deliver downloads after payment.','active',NOW(),NOW()),
('fce27106-df01-5d89-baf1-6c861cb7f95b','donations','Donations','Accept one-time and monthly gifts.','active',NOW(),NOW()),
('7497eb06-ae25-5399-a11a-8ffcab83bdc3','ai_site_generation','AI site builder','Build a whole site from a chat.','active',NOW(),NOW()),
('620fead0-aa6a-5a5b-b507-a90035bbbe3f','ai_editor','AI editor','Change a site by chatting with the AI.','active',NOW(),NOW()),
('ff3495b8-7d63-55cd-8da7-ad3f287efd6c','custom_domains','Custom domains','Use your own domain name.','active',NOW(),NOW()),
('585be905-7655-5f5e-af76-488392cb705f','forms','Forms','Contact forms and email sign-up.','active',NOW(),NOW()),
('9497fe99-ada7-538c-835b-1cb8a7c6e15e','remove_branding','Remove Pagezo branding','Hide the Pagezo badge on published sites.','active',NOW(),NOW()),
('91c081e8-ef9f-5c77-ad21-e3481b58f8c8','support_widget','Support chat','Chat with the support team.','active',NOW(),NOW());

-- Plans
INSERT INTO `plans` (`id`,`name`,`slug`,`badge`,`description`,`sort_order`,`is_active`,`is_free`,`monthly_price_cents`,`yearly_price_cents`,`yearly_discount_percent`,`trial_days`,`limits`,`created_at`,`updated_at`) VALUES
('78638086-0949-5a9a-b3ed-83393b10c21a','Free','free',NULL,'Try Pagezo with one small site.',1,1,1,0,NULL,20,0,'{"storage_mb": 1024, "max_file_mb": 10, "websites": 1, "pages_per_site": 5, "custom_domains": 0, "ai_credits_month": 0, "products": 5, "courses": 1, "booking_services": 1, "email_subscribers": 100}',NOW(),NOW()),
('2aff76e4-6818-5fe2-b9e8-0cc7e3200c41','Starter','starter',NULL,'For a real business: your own domain, no Pagezo badge.',2,1,0,1200,NULL,20,7,'{"storage_mb": 10240, "max_file_mb": 100, "websites": 3, "pages_per_site": 20, "custom_domains": 1, "ai_credits_month": 0, "products": 100, "courses": 5, "booking_services": 5, "email_subscribers": 2000}',NOW(),NOW()),
('fab71b9a-0219-5eda-a798-a94c8d944361','Pro','pro',NULL,'More room, plus the AI builder and AI editor.',3,1,0,2900,NULL,20,7,'{"storage_mb": 51200, "max_file_mb": 200, "websites": 10, "pages_per_site": 50, "custom_domains": 5, "ai_credits_month": 300, "products": 1000, "courses": 50, "booking_services": 25, "email_subscribers": 20000}',NOW(),NOW());

UPDATE `plans` SET `badge`='Most popular' WHERE `slug`='pro';

INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`) VALUES
('78638086-0949-5a9a-b3ed-83393b10c21a','429ba73f-21ae-54e4-a31e-f0e5b8856dad',1),
('78638086-0949-5a9a-b3ed-83393b10c21a','3d725e02-0bfb-5862-a974-e1b6801682a8',1),
('78638086-0949-5a9a-b3ed-83393b10c21a','b4214065-5630-5b25-ba79-aa0ce269960b',1),
('78638086-0949-5a9a-b3ed-83393b10c21a','2794ee44-e741-5df3-9f66-5c290a1aa6b0',1),
('78638086-0949-5a9a-b3ed-83393b10c21a','fce27106-df01-5d89-baf1-6c861cb7f95b',1),
('78638086-0949-5a9a-b3ed-83393b10c21a','7497eb06-ae25-5399-a11a-8ffcab83bdc3',0),
('78638086-0949-5a9a-b3ed-83393b10c21a','620fead0-aa6a-5a5b-b507-a90035bbbe3f',0),
('78638086-0949-5a9a-b3ed-83393b10c21a','ff3495b8-7d63-55cd-8da7-ad3f287efd6c',0),
('78638086-0949-5a9a-b3ed-83393b10c21a','585be905-7655-5f5e-af76-488392cb705f',1),
('78638086-0949-5a9a-b3ed-83393b10c21a','9497fe99-ada7-538c-835b-1cb8a7c6e15e',0),
('78638086-0949-5a9a-b3ed-83393b10c21a','91c081e8-ef9f-5c77-ad21-e3481b58f8c8',1),
('2aff76e4-6818-5fe2-b9e8-0cc7e3200c41','429ba73f-21ae-54e4-a31e-f0e5b8856dad',1),
('2aff76e4-6818-5fe2-b9e8-0cc7e3200c41','3d725e02-0bfb-5862-a974-e1b6801682a8',1),
('2aff76e4-6818-5fe2-b9e8-0cc7e3200c41','b4214065-5630-5b25-ba79-aa0ce269960b',1),
('2aff76e4-6818-5fe2-b9e8-0cc7e3200c41','2794ee44-e741-5df3-9f66-5c290a1aa6b0',1),
('2aff76e4-6818-5fe2-b9e8-0cc7e3200c41','fce27106-df01-5d89-baf1-6c861cb7f95b',1),
('2aff76e4-6818-5fe2-b9e8-0cc7e3200c41','7497eb06-ae25-5399-a11a-8ffcab83bdc3',0),
('2aff76e4-6818-5fe2-b9e8-0cc7e3200c41','620fead0-aa6a-5a5b-b507-a90035bbbe3f',0),
('2aff76e4-6818-5fe2-b9e8-0cc7e3200c41','ff3495b8-7d63-55cd-8da7-ad3f287efd6c',1),
('2aff76e4-6818-5fe2-b9e8-0cc7e3200c41','585be905-7655-5f5e-af76-488392cb705f',1),
('2aff76e4-6818-5fe2-b9e8-0cc7e3200c41','9497fe99-ada7-538c-835b-1cb8a7c6e15e',1),
('2aff76e4-6818-5fe2-b9e8-0cc7e3200c41','91c081e8-ef9f-5c77-ad21-e3481b58f8c8',1),
('fab71b9a-0219-5eda-a798-a94c8d944361','429ba73f-21ae-54e4-a31e-f0e5b8856dad',1),
('fab71b9a-0219-5eda-a798-a94c8d944361','3d725e02-0bfb-5862-a974-e1b6801682a8',1),
('fab71b9a-0219-5eda-a798-a94c8d944361','b4214065-5630-5b25-ba79-aa0ce269960b',1),
('fab71b9a-0219-5eda-a798-a94c8d944361','2794ee44-e741-5df3-9f66-5c290a1aa6b0',1),
('fab71b9a-0219-5eda-a798-a94c8d944361','fce27106-df01-5d89-baf1-6c861cb7f95b',1),
('fab71b9a-0219-5eda-a798-a94c8d944361','7497eb06-ae25-5399-a11a-8ffcab83bdc3',1),
('fab71b9a-0219-5eda-a798-a94c8d944361','620fead0-aa6a-5a5b-b507-a90035bbbe3f',1),
('fab71b9a-0219-5eda-a798-a94c8d944361','ff3495b8-7d63-55cd-8da7-ad3f287efd6c',1),
('fab71b9a-0219-5eda-a798-a94c8d944361','585be905-7655-5f5e-af76-488392cb705f',1),
('fab71b9a-0219-5eda-a798-a94c8d944361','9497fe99-ada7-538c-835b-1cb8a7c6e15e',1),
('fab71b9a-0219-5eda-a798-a94c8d944361','91c081e8-ef9f-5c77-ad21-e3481b58f8c8',1);

-- Legal documents
INSERT INTO `legal_documents` (`id`,`slug`,`title`,`current_version_id`,`sort_order`,`created_at`,`updated_at`) VALUES ('e70ab2ed-5dff-573b-8b40-6519cca02cef','terms-of-service','Terms of Service','e754ab47-acd6-50c6-aeda-1ae4ccf952cb',1,NOW(),NOW());
INSERT INTO `legal_document_versions` (`id`,`document_id`,`version`,`body`,`status`,`published_at`,`note`,`created_at`,`updated_at`) VALUES ('e754ab47-acd6-50c6-aeda-1ae4ccf952cb','e70ab2ed-5dff-573b-8b40-6519cca02cef',1,'<p><em>Effective {{effective_date}}. Please read this with our other policies.</em></p><h2>1. Who we are</h2>
<p>{{site_name}} is run by {{company_name}} ("we", "us"). Our address is {{company_address}}. You can reach us at {{contact_email}}. By creating an account or using {{site_name}} you agree to these terms.</p>
<h2>2. What {{site_name}} is</h2>
<p>{{site_name}} lets you build and publish websites, including stores, booking pages and course sites. You choose and connect your own payment, email and shipping providers. Money from your customers goes straight to your own payment account. We never hold your customers'' money and we do not deliver goods or run logistics.</p>
<h2>3. Your account</h2>
<p>You must give true details and keep your password safe. You are responsible for what happens under your account. You must be old enough to make a binding contract where you live. Tell us quickly if you think someone else has got into your account.</p>
<h2>4. Plans, trials and payment</h2>
<p>Paid plans are billed in advance, monthly or yearly, in US dollars. Prices shown in another currency are an estimate from a daily exchange rate. The card is charged in US dollars, so your bank may apply its own rate and fees. A free trial, where offered, needs a card and turns into a paid plan unless you cancel before it ends. A trial is available once per account. We may change prices; a change applies to new subscribers and to existing subscribers only after we tell you.</p>
<h2>5. Cancelling</h2>
<p>You can cancel any time from the Billing page. Cancelling stops the next payment, and you keep your plan until the end of the period you already paid for. See our Refund and Cancellation Policy.</p>
<h2>6. If a payment fails</h2>
<p>If a renewal fails we try again for several days and email you. If it still fails, your plan ends and your websites go offline. We do not delete your data. Your websites return when a payment goes through.</p>
<h2>7. Your content and your websites</h2>
<p>You own what you publish. You give us permission to store, process and show it so we can run your websites. You promise you have the right to use everything you upload, and that your websites follow the Acceptable Use Policy and the law. You are responsible for your own customers, orders, refunds, taxes, and the legal pages and terms on your sites.</p>
<h2>8. Third-party services</h2>
<p>Payment, email, shipping and domain services are provided by other companies under their own terms. We are not responsible for their outages, fees or decisions.</p>
<h2>9. Suspension</h2>
<p>We may suspend an account or a website that breaks these terms, puts others at risk, or is used for fraud. We will tell you why. We do not delete your data when we suspend.</p>
<h2>10. Availability</h2>
<p>We work to keep {{site_name}} running, but we cannot promise it will never be interrupted or error free.</p>
<h2>11. Our responsibility</h2>
<p>To the extent the law allows, we are not liable for lost profits, lost data or indirect losses. Our total liability for any claim is limited to what you paid us in the 12 months before it. Nothing here limits liability that cannot be limited by law.</p>
<h2>12. Changes</h2>
<p>We may update these terms. If a change matters, we will email you before it starts. Using {{site_name}} after that means you accept it.</p>
<h2>13. Law</h2>
<p>These terms are governed by {{governing_law}}.</p>
<p><em>These documents are a starting point and are not legal advice.</em></p>','published',NOW(),'First version',NOW(),NOW());
INSERT INTO `legal_documents` (`id`,`slug`,`title`,`current_version_id`,`sort_order`,`created_at`,`updated_at`) VALUES ('5c26c679-bbb6-5800-abb0-df16db14dab9','privacy-policy','Privacy Policy','bd00e87a-cc41-5051-84a3-76b5a330f192',2,NOW(),NOW());
INSERT INTO `legal_document_versions` (`id`,`document_id`,`version`,`body`,`status`,`published_at`,`note`,`created_at`,`updated_at`) VALUES ('bd00e87a-cc41-5051-84a3-76b5a330f192','5c26c679-bbb6-5800-abb0-df16db14dab9',1,'<p><em>Effective {{effective_date}}. Please read this with our other policies.</em></p><h2>Who is responsible</h2>
<p>{{company_name}} ("we") runs {{site_name}}. Contact: {{contact_email}}, {{company_address}}.</p>
<h2>What we collect</h2>
<ul>
<li><strong>Account details:</strong> name, email, password (stored hashed), country, time zone, display currency.</li>
<li><strong>Billing:</strong> your plan, invoices and payment status. Card details are entered on our payment provider''s page and never reach our servers.</li>
<li><strong>Use of the service:</strong> the websites and content you create, files you upload, support messages, and technical logs such as IP address and browser.</li>
<li><strong>Cookies and similar tools:</strong> see the Cookie Policy. Analytics and advertising tools only run if you accept them.</li>
</ul>
<h2>Why we use it</h2>
<p>To provide and secure your account, take payments, send receipts and service messages, give support, prevent fraud, meet legal duties, and, if you agree, measure and improve our advertising. We send newsletters only if you have not switched them off.</p>
<h2>Who we share it with</h2>
<p>Only companies that help us run the service: Bachs (payments), Brevo (email), Cloudflare (network, security and file storage), Google (if you sign in with Google), and, only with your consent, Meta, TikTok and X (advertising measurement). They may only use the data to provide their service to us. We do not sell your data.</p>
<h2>Your customers'' data</h2>
<p>If you collect data from visitors to your own website, you are responsible for it and for your own privacy policy. We process it for you to run your website.</p>
<h2>Where it is stored</h2>
<p>Our providers may process data outside your country. We choose providers that protect it with appropriate safeguards.</p>
<h2>How long we keep it</h2>
<p>While your account is open, and afterwards only as long as needed for legal, tax and security reasons.</p>
<h2>Your rights</h2>
<p>You can ask to see, correct, export or delete your data, object to some uses, and withdraw consent at any time. Email {{contact_email}}. You can also complain to your data protection authority.</p>
<h2>Children</h2>
<p>{{site_name}} is not for children under 16.</p>
<h2>Security</h2>
<p>We use encryption in transit, hashed passwords, access controls, and an audit log of sensitive actions. No system is perfectly secure.</p>
<h2>Changes</h2>
<p>If we change this policy in a way that matters, we will tell you before it applies.</p>
<p><em>These documents are a starting point and are not legal advice.</em></p>','published',NOW(),'First version',NOW(),NOW());
INSERT INTO `legal_documents` (`id`,`slug`,`title`,`current_version_id`,`sort_order`,`created_at`,`updated_at`) VALUES ('e5b65870-e080-5006-af9f-6d66c31fe2d5','cookie-policy','Cookie Policy','15b41fb9-9987-5ec6-8cd2-fa6284f734c6',3,NOW(),NOW());
INSERT INTO `legal_document_versions` (`id`,`document_id`,`version`,`body`,`status`,`published_at`,`note`,`created_at`,`updated_at`) VALUES ('15b41fb9-9987-5ec6-8cd2-fa6284f734c6','e5b65870-e080-5006-af9f-6d66c31fe2d5',1,'<p><em>Effective {{effective_date}}. Please read this with our other policies.</em></p><h2>What cookies are</h2>
<p>Cookies are small files a website saves in your browser. Some are needed for the site to work. Others help us measure and advertise, and these only run if you accept them.</p>
<h2>The cookies we use</h2>
<table>
<thead><tr><th>Cookie</th><th>Purpose</th><th>Type</th><th>Lasts</th></tr></thead>
<tbody>
<tr><td>pagezo_session</td><td>Keeps you logged in</td><td>Necessary</td><td>Session or 2 hours</td></tr>
<tr><td>XSRF-TOKEN</td><td>Protects forms from forgery</td><td>Necessary</td><td>2 hours</td></tr>
<tr><td>pz_consent, pz_vid</td><td>Remember your cookie choice</td><td>Necessary</td><td>1 year</td></tr>
<tr><td>_fbp, _fbc</td><td>Meta advertising measurement</td><td>Marketing</td><td>Up to 90 days</td></tr>
<tr><td>_ttp, pz_ttclid</td><td>TikTok advertising measurement</td><td>Marketing</td><td>Up to 13 months</td></tr>
<tr><td>pz_twclid, twclid</td><td>X advertising measurement</td><td>Marketing</td><td>Up to 90 days</td></tr>
</tbody></table>
<h2>Your choice</h2>
<p>When you first visit, you can accept or reject non-essential cookies. You can change your mind any time with the "Cookie settings" link in the footer. We keep a record of your choice.</p>
<h2>Blocking cookies</h2>
<p>You can also block cookies in your browser settings. The site''s necessary features may stop working.</p>
<p><em>These documents are a starting point and are not legal advice.</em></p>','published',NOW(),'First version',NOW(),NOW());
INSERT INTO `legal_documents` (`id`,`slug`,`title`,`current_version_id`,`sort_order`,`created_at`,`updated_at`) VALUES ('04fadd83-aa8d-5675-bee1-33d96ced74da','refund-and-cancellation-policy','Refund and Cancellation Policy','7ba7d503-e8f2-513a-92a3-44beccdd7d44',4,NOW(),NOW());
INSERT INTO `legal_document_versions` (`id`,`document_id`,`version`,`body`,`status`,`published_at`,`note`,`created_at`,`updated_at`) VALUES ('7ba7d503-e8f2-513a-92a3-44beccdd7d44','04fadd83-aa8d-5675-bee1-33d96ced74da',1,'<p><em>Effective {{effective_date}}. Please read this with our other policies.</em></p><h2>Cancelling</h2>
<p>You can cancel from the Billing page at any time. You will not be charged again, and you keep your plan until the end of the period you have already paid for. After that you move to the Free plan and nothing is deleted.</p>
<h2>Free trials</h2>
<p>If you cancel before a free trial ends, you are not charged. If you do not cancel, the card you saved is charged when the trial ends.</p>
<h2>Refunds</h2>
<p>Payments for a period that has started are generally not refundable. We will review and may refund:</p>
<ul>
<li>a payment taken by mistake, or twice;</li>
<li>a renewal you tell us about within 7 days of the payment, if you have not used the service since;</li>
<li>anything the law says we must refund.</li>
</ul>
<p>To ask, write to {{contact_email}} with the invoice number. Approved refunds go back to the original card and can take several days to show.</p>
<h2>Currency</h2>
<p>You are charged in US dollars. If your bank converts the amount, the bank sets its own rate and fees, and we cannot refund the difference.</p>
<h2>Your own customers</h2>
<p>This policy is about your {{site_name}} subscription. Refunds to your own customers are your responsibility under your own policy.</p>
<p><em>These documents are a starting point and are not legal advice.</em></p>','published',NOW(),'First version',NOW(),NOW());
INSERT INTO `legal_documents` (`id`,`slug`,`title`,`current_version_id`,`sort_order`,`created_at`,`updated_at`) VALUES ('8173d072-ba34-558a-9954-3f0e0673a4e8','acceptable-use-policy','Acceptable Use Policy','309c64ba-1f80-50db-a27f-7e21597de0b8',5,NOW(),NOW());
INSERT INTO `legal_document_versions` (`id`,`document_id`,`version`,`body`,`status`,`published_at`,`note`,`created_at`,`updated_at`) VALUES ('309c64ba-1f80-50db-a27f-7e21597de0b8','8173d072-ba34-558a-9954-3f0e0673a4e8',1,'<p><em>Effective {{effective_date}}. Please read this with our other policies.</em></p><h2>The short version</h2>
<p>Use {{site_name}} to run honest businesses. Do not use it to hurt people or break the law.</p>
<h2>You must not publish or sell</h2>
<ul>
<li>anything illegal where you operate or where your customers are;</li>
<li>scams, phishing, fake stores, pyramid schemes or misleading offers;</li>
<li>counterfeit goods, or content that infringes someone''s copyright, trademark or privacy;</li>
<li>weapons, drugs, adult sexual content, or anything that exploits or endangers children;</li>
<li>hate, harassment, threats or content that promotes violence;</li>
<li>malware, or anything that tries to break into other systems.</li>
</ul>
<h2>You must not</h2>
<ul>
<li>send spam, or email people who have not agreed to hear from you;</li>
<li>try to bypass plan limits, security, or the way we measure usage;</li>
<li>use the AI features to create deceptive or harmful content, or to invent reviews, testimonials or statistics;</li>
<li>resell {{site_name}} access without our written permission.</li>
</ul>
<h2>What we do about it</h2>
<p>If we find a breach, we may remove content, suspend a website or an account, and report it where the law requires. We will tell you why. To report abuse, write to {{contact_email}}.</p>
<p><em>These documents are a starting point and are not legal advice.</em></p>','published',NOW(),'First version',NOW(),NOW());

-- Help articles
INSERT INTO `help_articles` (`id`,`slug`,`title`,`category`,`body`,`sort_order`,`is_published`,`created_at`,`updated_at`) VALUES
('ef2932fd-2af8-5cf1-a4e1-dbf0a5118579','create-your-first-website','Create your first website','Getting started','<p>Pick what you want to do, choose a template, then change it until it looks right.</p>
<ol>
<li>Log in and press <strong>Create website</strong>.</li>
<li>Say what you are building: courses, bookings, a store, or something else. Add your business name, country and contact email.</li>
<li>Choose a template. You can preview each one on desktop and phone.</li>
<li>Edit the text and pictures. Changes save by themselves.</li>
<li>Press <strong>Publish</strong>. Your site goes live on a free address like <code>yourname.pagezo.app</code>.</li>
</ol>',1,1,NOW(),NOW()),
('9d6b1664-0b04-5472-ab44-6e114524de58','change-your-template','Change your template','Getting started','<p>You can start again from another template at any time. Your text and pictures stay in your media library.</p>
<ol><li>Open your website and go to <strong>Templates</strong>.</li><li>Pick a new one and choose <strong>Use this template</strong>.</li><li>Copy over any text you want to keep, then publish.</li></ol>
<p>Every change is saved in version history, so you can go back with one click.</p>',2,1,NOW(),NOW()),
('c6439e24-684a-5056-bedb-b8a96f81bd55','upload-your-logo','Upload your logo','Design','<p>Use a wide logo with a transparent background, 40 to 80 pixels high. PNG, WebP or SVG all work.</p>
<ol><li>Open the editor and select the logo in the header.</li><li>Choose <strong>Replace image</strong> and pick your file from the media library, or upload a new one.</li><li>Add a short description of the logo in the alt text box.</li></ol>
<p>Files go straight to your storage. The limit for one file depends on your plan.</p>',3,1,NOW(),NOW()),
('428ef37a-f48f-5021-8d07-f7f5e76796ff','connect-bachs','Connect Bachs to take payments','Payments','<p>Your customers pay you directly. {{site_name}} never holds your money.</p>
<ol>
<li>Create your own Bachs account.</li>
<li>In Bachs, create an API key and copy it.</li>
<li>In {{site_name}}, open <strong>Payments</strong> in your store, booking or course dashboard and choose Bachs.</li>
<li>Paste the key. Copy the webhook address and secret we show you into Bachs.</li>
<li>Press <strong>Test connection</strong>.</li>
</ol>
<p>Until a payment provider is connected, your pages show a setup reminder and cannot take payments.</p>',4,1,NOW(),NOW()),
('73a21b1a-ce80-55c2-9424-3db6d266da5c','add-a-product','Add your first product','Store','<ol><li>Open your store dashboard and go to <strong>Products</strong>.</li><li>Press <strong>Add product</strong>.</li><li>Add a title, description, pictures and price. Choose physical or digital.</li><li>For sizes or colours, add options. Each one can have its own price and stock.</li><li>Set it to <strong>Active</strong> and save.</li></ol>
<p>The number of products you can add depends on your plan.</p>',5,1,NOW(),NOW()),
('a9ba4b8a-e3f4-510f-9512-dfded362fec7','add-a-custom-domain','Use your own domain name','Domains','<p>Custom domains are on paid plans.</p>
<ol>
<li>Open your website, go to <strong>Domains</strong> and type your domain.</li>
<li>We show you the DNS records to add. Copy them into the place where you bought your domain.</li>
<li>Wait. It can take a few minutes or a few hours. The status moves from <em>Pending DNS</em> to <em>Issuing SSL</em> to <em>Active</em>.</li>
</ol>
<p>If it stays on Pending DNS, check the records for typos and that you have no old records for the same name.</p>',6,1,NOW(),NOW()),
('f3f588c8-408e-5bb8-abcf-ed8baac1cd53','publish-your-website','Publish your website','Getting started','<p>Before you publish we check the basics: site name, description, icon, required legal pages, and that no demo text is left.</p>
<ol><li>Open the editor and press <strong>Publish</strong>.</li><li>Fix anything the checklist points out.</li><li>Press <strong>Publish</strong> again. Your site is live in a few seconds.</li></ol>
<p>If your subscription lapses, your published sites show a neutral "temporarily unavailable" page. Nothing is deleted, and they come back when a payment goes through.</p>',7,1,NOW(),NOW()),
('a855408a-be1d-5c54-9cab-e010cad38a04','cancel-your-subscription','Cancel your subscription','Billing','<ol><li>Go to <strong>Billing</strong>.</li><li>Press <strong>Cancel subscription</strong>. You can tell us why, but you do not have to.</li></ol>
<p>You keep your plan until the end of the period you already paid for, then move to the Free plan. Nothing is deleted. You can subscribe again whenever you like.</p>',8,1,NOW(),NOW()),
('626145eb-06cb-5cfa-8a56-df25c2b31db4','invoices-and-receipts','Find your invoices and receipts','Billing','<p>Every payment gets a numbered receipt.</p>
<ol><li>Go to <strong>Billing</strong>.</li><li>Scroll to <strong>Billing history</strong>.</li><li>Press <strong>PDF</strong> next to a payment.</li></ol>
<p>You are charged in US dollars. Prices shown in your own currency are an estimate from a daily exchange rate.</p>',9,1,NOW(),NOW()),
('c962b4a9-920e-5ec9-9aa3-879dcc09eb3d','contact-support','Contact support','Help','<p>If you cannot find the answer here, write to us. Use the <strong>Help</strong> button inside your dashboard, or the contact form on our website.</p>
<p>Tell us what you were trying to do, what happened instead, and which website it was about. A screenshot helps a lot.</p>',10,1,NOW(),NOW()),
('ff81e445-9adc-5cde-8a58-c2326226b1c0','update-your-card','Update your card or fix a failed payment','Billing','<p>If a payment fails, we email you and try again for several days. Your websites stay online while we retry.</p>
<ol><li>Go to <strong>Billing</strong> and press <strong>Update card</strong>.</li><li>Change your card on the secure page that opens.</li></ol>
<p>When a payment goes through, everything goes back to normal.</p>',11,1,NOW(),NOW());

SET FOREIGN_KEY_CHECKS = 1;