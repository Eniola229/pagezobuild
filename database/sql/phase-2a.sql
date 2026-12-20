-- Pagezo Build - Phase 2a (Batch A: Phases 2 and 3)
-- Creates every Batch A table and its seed data. Run it in phpMyAdmin ONLY if you
-- cannot use `php artisan migrate --seed`. If you can, prefer artisan and skip this file.
-- Existing Phase 1 data is never touched: the feature and plan rows below only add new keys.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `sites` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `user_id` CHAR(36) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(60) NOT NULL,
  `site_type` VARCHAR(30) NOT NULL DEFAULT 'business',
  `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
  `admin_status` VARCHAR(20) NOT NULL DEFAULT 'active',
  `theme` JSON NULL,
  `settings` JSON NULL,
  `published_at` TIMESTAMP NULL DEFAULT NULL,
  `published_version` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `sites_user_id_index` (`user_id`), KEY `sites_status_index` (`status`), KEY `sites_admin_status_index` (`admin_status`),
  UNIQUE KEY `sites_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_pages` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `blocks` JSON NULL,
  `content_html` LONGTEXT NULL,
  `content_css` TEXT NULL,
  `locked_blocks` JSON NULL,
  `seo_title` VARCHAR(200) NULL,
  `seo_description` VARCHAR(300) NULL,
  `custom_head` TEXT NULL,
  `custom_body_end` TEXT NULL,
  `is_home` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `site_pages_site_id_index` (`site_id`), KEY `site_pages_status_index` (`status`),
  UNIQUE KEY `site_pages_site_id_slug_unique` (`site_id`, `slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_domains` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `host` VARCHAR(255) NOT NULL,
  `driver` VARCHAR(30) NOT NULL DEFAULT 'cloudflare_for_saas',
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `ssl_state` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `verify_token` VARCHAR(64) NOT NULL,
  `meta` JSON NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `verified_at` TIMESTAMP NULL DEFAULT NULL,
  `last_check_at` TIMESTAMP NULL DEFAULT NULL,
  `last_error` VARCHAR(500) NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `site_domains_site_id_index` (`site_id`), KEY `site_domains_status_index` (`status`),
  UNIQUE KEY `site_domains_host_unique` (`host`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_media` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `user_id` CHAR(36) NOT NULL,
  `r2_key` VARCHAR(500) NOT NULL,
  `mime` VARCHAR(100) NOT NULL,
  `size_bytes` INT UNSIGNED NOT NULL,
  `width` INT UNSIGNED NULL, `height` INT UNSIGNED NULL,
  `alt` VARCHAR(255) NULL,
  `kind` VARCHAR(20) NOT NULL DEFAULT 'image',
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `site_media_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_templates` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `key` VARCHAR(255) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `category` VARCHAR(40) NOT NULL,
  `description` VARCHAR(300) NULL,
  `theme` JSON NULL,
  `pages` JSON NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `site_templates_category_index` (`category`),
  UNIQUE KEY `site_templates_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_models` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `label` VARCHAR(120) NOT NULL,
  `provider` VARCHAR(30) NOT NULL,
  `model_id` VARCHAR(120) NOT NULL,
  `kind` VARCHAR(10) NOT NULL DEFAULT 'chat',
  `input_cost_micro_usd_per_1k` INT UNSIGNED NOT NULL DEFAULT 0,
  `output_cost_micro_usd_per_1k` INT UNSIGNED NOT NULL DEFAULT 0,
  `cost_micro_usd_per_call` INT UNSIGNED NOT NULL DEFAULT 0,
  `credit_cost` INT UNSIGNED NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_custom` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `ai_models_provider_index` (`provider`), KEY `ai_models_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_role_assignments` (
  `role` VARCHAR(40) NOT NULL PRIMARY KEY,
  `primary_model_id` CHAR(36) NULL,
  `fallback_model_id` CHAR(36) NULL,
  KEY `ai_role_assignments_primary_model_id_index` (`primary_model_id`),
  KEY `ai_role_assignments_fallback_model_id_index` (`fallback_model_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_usage` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `user_id` CHAR(36) NOT NULL,
  `site_id` CHAR(36) NULL,
  `role` VARCHAR(40) NOT NULL,
  `model_id` CHAR(36) NULL,
  `provider` VARCHAR(30) NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'reserved',
  `credits_reserved` INT UNSIGNED NOT NULL DEFAULT 0,
  `credits_spent` INT UNSIGNED NOT NULL DEFAULT 0,
  `tokens_in` INT UNSIGNED NOT NULL DEFAULT 0,
  `tokens_out` INT UNSIGNED NOT NULL DEFAULT 0,
  `usd_micro_cost` INT UNSIGNED NOT NULL DEFAULT 0,
  `summary` VARCHAR(190) NULL,
  `month_key` VARCHAR(7) NULL,
  `error` TEXT NULL,
  `started_at` TIMESTAMP NULL DEFAULT NULL,
  `finished_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `ai_usage_user_id_index` (`user_id`), KEY `ai_usage_site_id_index` (`site_id`),
  KEY `ai_usage_role_index` (`role`), KEY `ai_usage_status_index` (`status`), KEY `ai_usage_month_key_index` (`month_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- New feature keys (idempotent: existing rows keep their edited names and status).
INSERT INTO `features` (`id`,`key`,`name`,`description`,`status`,`pause_message`,`resume_at`,`created_at`,`updated_at`) SELECT '84bf168a-cb2b-581a-ba3e-75e266579351', 'whatsapp_checkout', 'WhatsApp orders', 'Let buyers check out online or order through WhatsApp.', 'active', NULL, NULL, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `features` WHERE `key`='whatsapp_checkout');
INSERT INTO `features` (`id`,`key`,`name`,`description`,`status`,`pause_message`,`resume_at`,`created_at`,`updated_at`) SELECT 'be0c63ca-db47-5667-8a92-3aec9d238804', 'catalog_importer', 'Catalog importer', 'Paste social links or upload product photos and the AI builds the catalog.', 'active', NULL, NULL, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `features` WHERE `key`='catalog_importer');
INSERT INTO `features` (`id`,`key`,`name`,`description`,`status`,`pause_message`,`resume_at`,`created_at`,`updated_at`) SELECT '6bc769d6-013c-5a6c-8d91-0bb6895f1775', 'sales_funnels', 'One-prompt sales funnels', 'Sales page, checkout and thank-you page from one prompt.', 'active', NULL, NULL, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `features` WHERE `key`='sales_funnels');
INSERT INTO `features` (`id`,`key`,`name`,`description`,`status`,`pause_message`,`resume_at`,`created_at`,`updated_at`) SELECT 'a45b9ae2-621a-5a7c-9ba0-c79ba04a7f58', 'protected_delivery', 'Protected digital delivery', 'Watermarked PDFs, expiring links and download limits.', 'active', NULL, NULL, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `features` WHERE `key`='protected_delivery');
INSERT INTO `features` (`id`,`key`,`name`,`description`,`status`,`pause_message`,`resume_at`,`created_at`,`updated_at`) SELECT '89af0c93-f237-58c0-b466-94b0670a19d4', 'booking_deposits', 'Smart booking deposits', 'Take deposits and no-show fees on bookings.', 'active', NULL, NULL, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `features` WHERE `key`='booking_deposits');
INSERT INTO `features` (`id`,`key`,`name`,`description`,`status`,`pause_message`,`resume_at`,`created_at`,`updated_at`) SELECT 'b8983e25-918e-5793-aa84-a8dc39351fa6', 'link_in_bio', 'Link-in-Bio', 'A fast mini-storefront for Instagram and TikTok bios.', 'active', NULL, NULL, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `features` WHERE `key`='link_in_bio');
INSERT INTO `features` (`id`,`key`,`name`,`description`,`status`,`pause_message`,`resume_at`,`created_at`,`updated_at`) SELECT '9348ff8f-d964-58c7-90ff-c9541e857d3a', 'custom_tracking_code', 'Custom tracking code', 'Paste Meta, TikTok and Google tags into your site.', 'active', NULL, NULL, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `features` WHERE `key`='custom_tracking_code');
INSERT INTO `features` (`id`,`key`,`name`,`description`,`status`,`pause_message`,`resume_at`,`created_at`,`updated_at`) SELECT '7af1db97-ed97-5a27-9653-d480bf1f1588', 'ai_video_creator', 'AI promo videos', 'Product-to-Reel and course teaser videos.', 'active', NULL, NULL, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `features` WHERE `key`='ai_video_creator');
INSERT INTO `features` (`id`,`key`,`name`,`description`,`status`,`pause_message`,`resume_at`,`created_at`,`updated_at`) SELECT '47da93bf-0632-5953-835f-bbb8f35c6459', 'ai_flyer_generator', 'AI flyers', 'WhatsApp Status and Instagram flyers from your brand.', 'active', NULL, NULL, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `features` WHERE `key`='ai_flyer_generator');
INSERT INTO `features` (`id`,`key`,`name`,`description`,`status`,`pause_message`,`resume_at`,`created_at`,`updated_at`) SELECT '9534acae-e22b-59a5-b49e-32b6d1e3785b', 'ai_copywriter', 'AI ad copywriter', 'Captions, hooks and ad copy for every product.', 'active', NULL, NULL, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `features` WHERE `key`='ai_copywriter');
INSERT INTO `features` (`id`,`key`,`name`,`description`,`status`,`pause_message`,`resume_at`,`created_at`,`updated_at`) SELECT 'aec5931c-727e-5d5e-b11b-9aef924d093f', 'smart_invoices', 'Smart invoices', 'Branded PDF invoices and instant payment links.', 'active', NULL, NULL, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `features` WHERE `key`='smart_invoices');
INSERT INTO `features` (`id`,`key`,`name`,`description`,`status`,`pause_message`,`resume_at`,`created_at`,`updated_at`) SELECT '3d74e6a1-902e-5a33-806d-1e605bc9c7b2', 'storefront_ai_chat', 'AI storefront assistant', 'A chat widget that answers buyer questions on your site.', 'active', NULL, NULL, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `features` WHERE `key`='storefront_ai_chat');

-- Tick the new features on the starting plans (only the ones not on a plan yet).
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT '2aff76e4-6818-5fe2-b9e8-0cc7e3200c41', 'b8983e25-918e-5793-aa84-a8dc39351fa6', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='2aff76e4-6818-5fe2-b9e8-0cc7e3200c41' AND pf.`feature_id`='b8983e25-918e-5793-aa84-a8dc39351fa6');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT '2aff76e4-6818-5fe2-b9e8-0cc7e3200c41', '9348ff8f-d964-58c7-90ff-c9541e857d3a', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='2aff76e4-6818-5fe2-b9e8-0cc7e3200c41' AND pf.`feature_id`='9348ff8f-d964-58c7-90ff-c9541e857d3a');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT '2aff76e4-6818-5fe2-b9e8-0cc7e3200c41', '84bf168a-cb2b-581a-ba3e-75e266579351', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='2aff76e4-6818-5fe2-b9e8-0cc7e3200c41' AND pf.`feature_id`='84bf168a-cb2b-581a-ba3e-75e266579351');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT '2aff76e4-6818-5fe2-b9e8-0cc7e3200c41', '89af0c93-f237-58c0-b466-94b0670a19d4', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='2aff76e4-6818-5fe2-b9e8-0cc7e3200c41' AND pf.`feature_id`='89af0c93-f237-58c0-b466-94b0670a19d4');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT '2aff76e4-6818-5fe2-b9e8-0cc7e3200c41', 'aec5931c-727e-5d5e-b11b-9aef924d093f', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='2aff76e4-6818-5fe2-b9e8-0cc7e3200c41' AND pf.`feature_id`='aec5931c-727e-5d5e-b11b-9aef924d093f');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT 'fab71b9a-0219-5eda-a798-a94c8d944361', 'b8983e25-918e-5793-aa84-a8dc39351fa6', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='fab71b9a-0219-5eda-a798-a94c8d944361' AND pf.`feature_id`='b8983e25-918e-5793-aa84-a8dc39351fa6');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT 'fab71b9a-0219-5eda-a798-a94c8d944361', '9348ff8f-d964-58c7-90ff-c9541e857d3a', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='fab71b9a-0219-5eda-a798-a94c8d944361' AND pf.`feature_id`='9348ff8f-d964-58c7-90ff-c9541e857d3a');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT 'fab71b9a-0219-5eda-a798-a94c8d944361', '84bf168a-cb2b-581a-ba3e-75e266579351', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='fab71b9a-0219-5eda-a798-a94c8d944361' AND pf.`feature_id`='84bf168a-cb2b-581a-ba3e-75e266579351');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT 'fab71b9a-0219-5eda-a798-a94c8d944361', '89af0c93-f237-58c0-b466-94b0670a19d4', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='fab71b9a-0219-5eda-a798-a94c8d944361' AND pf.`feature_id`='89af0c93-f237-58c0-b466-94b0670a19d4');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT 'fab71b9a-0219-5eda-a798-a94c8d944361', 'aec5931c-727e-5d5e-b11b-9aef924d093f', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='fab71b9a-0219-5eda-a798-a94c8d944361' AND pf.`feature_id`='aec5931c-727e-5d5e-b11b-9aef924d093f');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT 'fab71b9a-0219-5eda-a798-a94c8d944361', 'be0c63ca-db47-5667-8a92-3aec9d238804', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='fab71b9a-0219-5eda-a798-a94c8d944361' AND pf.`feature_id`='be0c63ca-db47-5667-8a92-3aec9d238804');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT 'fab71b9a-0219-5eda-a798-a94c8d944361', '6bc769d6-013c-5a6c-8d91-0bb6895f1775', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='fab71b9a-0219-5eda-a798-a94c8d944361' AND pf.`feature_id`='6bc769d6-013c-5a6c-8d91-0bb6895f1775');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT 'fab71b9a-0219-5eda-a798-a94c8d944361', 'a45b9ae2-621a-5a7c-9ba0-c79ba04a7f58', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='fab71b9a-0219-5eda-a798-a94c8d944361' AND pf.`feature_id`='a45b9ae2-621a-5a7c-9ba0-c79ba04a7f58');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT 'fab71b9a-0219-5eda-a798-a94c8d944361', '7af1db97-ed97-5a27-9653-d480bf1f1588', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='fab71b9a-0219-5eda-a798-a94c8d944361' AND pf.`feature_id`='7af1db97-ed97-5a27-9653-d480bf1f1588');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT 'fab71b9a-0219-5eda-a798-a94c8d944361', '47da93bf-0632-5953-835f-bbb8f35c6459', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='fab71b9a-0219-5eda-a798-a94c8d944361' AND pf.`feature_id`='47da93bf-0632-5953-835f-bbb8f35c6459');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT 'fab71b9a-0219-5eda-a798-a94c8d944361', '9534acae-e22b-59a5-b49e-32b6d1e3785b', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='fab71b9a-0219-5eda-a798-a94c8d944361' AND pf.`feature_id`='9534acae-e22b-59a5-b49e-32b6d1e3785b');
INSERT INTO `plan_features` (`plan_id`,`feature_id`,`enabled`,`limit_value`) SELECT 'fab71b9a-0219-5eda-a798-a94c8d944361', '3d74e6a1-902e-5a33-806d-1e605bc9c7b2', 1, NULL WHERE NOT EXISTS (SELECT 1 FROM `plan_features` pf WHERE pf.`plan_id`='fab71b9a-0219-5eda-a798-a94c8d944361' AND pf.`feature_id`='3d74e6a1-902e-5a33-806d-1e605bc9c7b2');

-- Add the new limit keys to plans.limits without overwriting values the owner set.
UPDATE `plans` SET `limits` = JSON_MERGE_PATCH(COALESCE(`limits`, JSON_OBJECT()), CAST('{"promo_videos_month":0,"flyers_month":0,"storefront_chat_messages_month":0}' AS JSON)) WHERE `slug`='free';
UPDATE `plans` SET `limits` = JSON_MERGE_PATCH(COALESCE(`limits`, JSON_OBJECT()), CAST('{"promo_videos_month":0,"flyers_month":0,"storefront_chat_messages_month":0}' AS JSON)) WHERE `slug`='starter';
UPDATE `plans` SET `limits` = JSON_MERGE_PATCH(COALESCE(`limits`, JSON_OBJECT()), CAST('{"promo_videos_month":3,"flyers_month":10,"storefront_chat_messages_month":200}' AS JSON)) WHERE `slug`='pro';

-- Recommended cheap models for every role (idempotent on provider+model_id).
INSERT INTO `ai_models` (`id`,`label`,`provider`,`model_id`,`kind`,`input_cost_micro_usd_per_1k`,`output_cost_micro_usd_per_1k`,`cost_micro_usd_per_call`,`credit_cost`,`is_active`,`is_custom`,`created_at`,`updated_at`) SELECT 'b470bd02-9d1e-532b-9b9c-cf2165562472', 'DeepSeek Chat (cheap, strong)', 'deepseek', 'deepseek-chat', 'chat', 270, 1100, 0, 1, 1, 0, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `ai_models` WHERE `provider`='deepseek' AND `model_id`='deepseek-chat');
INSERT INTO `ai_models` (`id`,`label`,`provider`,`model_id`,`kind`,`input_cost_micro_usd_per_1k`,`output_cost_micro_usd_per_1k`,`cost_micro_usd_per_call`,`credit_cost`,`is_active`,`is_custom`,`created_at`,`updated_at`) SELECT '239bbe1e-adb8-5ec3-ac4f-8cdeb1ccb4dc', 'Gemini Flash (cheap, fast, vision)', 'google', 'gemini-2.0-flash', 'chat', 100, 400, 0, 1, 1, 0, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `ai_models` WHERE `provider`='google' AND `model_id`='gemini-2.0-flash');
INSERT INTO `ai_models` (`id`,`label`,`provider`,`model_id`,`kind`,`input_cost_micro_usd_per_1k`,`output_cost_micro_usd_per_1k`,`cost_micro_usd_per_call`,`credit_cost`,`is_active`,`is_custom`,`created_at`,`updated_at`) SELECT '46f98580-a790-5344-a7bc-bb17b86e2ee5', 'GPT-4o-mini (reliable default)', 'openai', 'gpt-4o-mini', 'chat', 150, 600, 0, 1, 1, 0, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `ai_models` WHERE `provider`='openai' AND `model_id`='gpt-4o-mini');
INSERT INTO `ai_models` (`id`,`label`,`provider`,`model_id`,`kind`,`input_cost_micro_usd_per_1k`,`output_cost_micro_usd_per_1k`,`cost_micro_usd_per_call`,`credit_cost`,`is_active`,`is_custom`,`created_at`,`updated_at`) SELECT 'ef0fe5b1-d68b-5fbc-b379-56d4a2ea17cf', 'Llama 3.3 70B on Groq (fast)', 'groq', 'llama-3.3-70b-versatile', 'chat', 590, 790, 0, 1, 1, 0, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `ai_models` WHERE `provider`='groq' AND `model_id`='llama-3.3-70b-versatile');
INSERT INTO `ai_models` (`id`,`label`,`provider`,`model_id`,`kind`,`input_cost_micro_usd_per_1k`,`output_cost_micro_usd_per_1k`,`cost_micro_usd_per_call`,`credit_cost`,`is_active`,`is_custom`,`created_at`,`updated_at`) SELECT '3cae084d-24c5-523e-ad1d-56b8fb811fe4', 'FLUX Schnell (cheap flyer image)', 'together', 'black-forest-labs/FLUX.1-schnell', 'image', 0, 0, 3000, 1, 1, 0, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `ai_models` WHERE `provider`='together' AND `model_id`='black-forest-labs/FLUX.1-schnell');
INSERT INTO `ai_models` (`id`,`label`,`provider`,`model_id`,`kind`,`input_cost_micro_usd_per_1k`,`output_cost_micro_usd_per_1k`,`cost_micro_usd_per_call`,`credit_cost`,`is_active`,`is_custom`,`created_at`,`updated_at`) SELECT 'eaa95412-81d9-5e03-b7c2-86f4fed6e372', 'GPT Image 1 (quality fallback)', 'openai', 'gpt-image-1', 'image', 0, 0, 40000, 4, 1, 0, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `ai_models` WHERE `provider`='openai' AND `model_id`='gpt-image-1');
INSERT INTO `ai_models` (`id`,`label`,`provider`,`model_id`,`kind`,`input_cost_micro_usd_per_1k`,`output_cost_micro_usd_per_1k`,`cost_micro_usd_per_call`,`credit_cost`,`is_active`,`is_custom`,`created_at`,`updated_at`) SELECT '73381542-683f-5dfd-89fa-ffea211665db', 'Kling 1.6 Standard (promo video)', 'replicate', 'kwaivgi/kling-v1.6-standard', 'video', 0, 0, 250000, 5, 1, 0, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `ai_models` WHERE `provider`='replicate' AND `model_id`='kwaivgi/kling-v1.6-standard');
INSERT INTO `ai_models` (`id`,`label`,`provider`,`model_id`,`kind`,`input_cost_micro_usd_per_1k`,`output_cost_micro_usd_per_1k`,`cost_micro_usd_per_call`,`credit_cost`,`is_active`,`is_custom`,`created_at`,`updated_at`) SELECT 'a6c90fa9-4983-5de4-9609-62910f7f2b24', 'Hailuo/MiniMax video (fallback)', 'replicate', 'minimax/video-01', 'video', 0, 0, 180000, 4, 1, 0, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `ai_models` WHERE `provider`='replicate' AND `model_id`='minimax/video-01');
INSERT INTO `ai_models` (`id`,`label`,`provider`,`model_id`,`kind`,`input_cost_micro_usd_per_1k`,`output_cost_micro_usd_per_1k`,`cost_micro_usd_per_call`,`credit_cost`,`is_active`,`is_custom`,`created_at`,`updated_at`) SELECT 'bca32027-1d3e-5b77-a101-cb1fb9abdd4f', 'OpenAI speech (cheap voiceover)', 'openai', 'gpt-4o-mini-tts', 'audio', 0, 0, 15000, 1, 1, 0, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `ai_models` WHERE `provider`='openai' AND `model_id`='gpt-4o-mini-tts');
INSERT INTO `ai_models` (`id`,`label`,`provider`,`model_id`,`kind`,`input_cost_micro_usd_per_1k`,`output_cost_micro_usd_per_1k`,`cost_micro_usd_per_call`,`credit_cost`,`is_active`,`is_custom`,`created_at`,`updated_at`) SELECT '341ba97a-ec7e-596d-b70a-dc8b52518738', 'ElevenLabs Flash (voiceover alt)', 'elevenlabs', 'eleven_flash_v2_5', 'audio', 0, 0, 30000, 2, 1, 0, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `ai_models` WHERE `provider`='elevenlabs' AND `model_id`='eleven_flash_v2_5');

-- Role assignments, only where the role has none yet.
INSERT INTO `ai_role_assignments` (`role`,`primary_model_id`,`fallback_model_id`) SELECT 'site_builder', 'b470bd02-9d1e-532b-9b9c-cf2165562472', '46f98580-a790-5344-a7bc-bb17b86e2ee5' WHERE NOT EXISTS (SELECT 1 FROM `ai_role_assignments` WHERE `role`='site_builder');
INSERT INTO `ai_role_assignments` (`role`,`primary_model_id`,`fallback_model_id`) SELECT 'block_editor', '239bbe1e-adb8-5ec3-ac4f-8cdeb1ccb4dc', '46f98580-a790-5344-a7bc-bb17b86e2ee5' WHERE NOT EXISTS (SELECT 1 FROM `ai_role_assignments` WHERE `role`='block_editor');
INSERT INTO `ai_role_assignments` (`role`,`primary_model_id`,`fallback_model_id`) SELECT 'catalog_importer', '239bbe1e-adb8-5ec3-ac4f-8cdeb1ccb4dc', '46f98580-a790-5344-a7bc-bb17b86e2ee5' WHERE NOT EXISTS (SELECT 1 FROM `ai_role_assignments` WHERE `role`='catalog_importer');
INSERT INTO `ai_role_assignments` (`role`,`primary_model_id`,`fallback_model_id`) SELECT 'marketing_copy', '46f98580-a790-5344-a7bc-bb17b86e2ee5', '239bbe1e-adb8-5ec3-ac4f-8cdeb1ccb4dc' WHERE NOT EXISTS (SELECT 1 FROM `ai_role_assignments` WHERE `role`='marketing_copy');
INSERT INTO `ai_role_assignments` (`role`,`primary_model_id`,`fallback_model_id`) SELECT 'flyer_generator', '3cae084d-24c5-523e-ad1d-56b8fb811fe4', 'eaa95412-81d9-5e03-b7c2-86f4fed6e372' WHERE NOT EXISTS (SELECT 1 FROM `ai_role_assignments` WHERE `role`='flyer_generator');
INSERT INTO `ai_role_assignments` (`role`,`primary_model_id`,`fallback_model_id`) SELECT 'video_promo', '73381542-683f-5dfd-89fa-ffea211665db', 'a6c90fa9-4983-5de4-9609-62910f7f2b24' WHERE NOT EXISTS (SELECT 1 FROM `ai_role_assignments` WHERE `role`='video_promo');
INSERT INTO `ai_role_assignments` (`role`,`primary_model_id`,`fallback_model_id`) SELECT 'storefront_assistant', '46f98580-a790-5344-a7bc-bb17b86e2ee5', '239bbe1e-adb8-5ec3-ac4f-8cdeb1ccb4dc' WHERE NOT EXISTS (SELECT 1 FROM `ai_role_assignments` WHERE `role`='storefront_assistant');
INSERT INTO `ai_role_assignments` (`role`,`primary_model_id`,`fallback_model_id`) SELECT 'voiceover', 'bca32027-1d3e-5b77-a101-cb1fb9abdd4f', '341ba97a-ec7e-596d-b70a-dc8b52518738' WHERE NOT EXISTS (SELECT 1 FROM `ai_role_assignments` WHERE `role`='voiceover');

