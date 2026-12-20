-- Phase 3: platform support (Pagezo customers <-> Pagezo support agents).
-- Run on MySQL 8 if you cannot run `php artisan migrate`. Safe to run twice.

CREATE TABLE IF NOT EXISTS `support_chats` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `user_id` CHAR(36) NOT NULL,
  `site_id` CHAR(36) NULL,
  `subject` VARCHAR(190) NOT NULL,
  `category` VARCHAR(40) NOT NULL DEFAULT 'other',
  `priority` VARCHAR(10) NOT NULL DEFAULT 'normal',
  `status` VARCHAR(20) NOT NULL DEFAULT 'open',
  `assigned_admin_id` CHAR(36) NULL,
  `tags` JSON NULL,
  `last_message_at` TIMESTAMP NULL DEFAULT NULL,
  `last_sender_type` VARCHAR(10) NULL,
  `user_unread` INT UNSIGNED NOT NULL DEFAULT 0,
  `agent_unread` INT UNSIGNED NOT NULL DEFAULT 0,
  `rating` TINYINT UNSIGNED NULL,
  `rating_comment` VARCHAR(1000) NULL,
  `closed_at` TIMESTAMP NULL DEFAULT NULL,
  `reopened_at` TIMESTAMP NULL DEFAULT NULL,
  `merged_into_id` CHAR(36) NULL,
  `agent_present_id` CHAR(36) NULL,
  `agent_present_at` TIMESTAMP NULL DEFAULT NULL,
  `user_polled_at` TIMESTAMP NULL DEFAULT NULL,
  `last_emailed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `support_chats_user_id_index` (`user_id`),
  KEY `support_chats_merged_into_id_index` (`merged_into_id`),
  KEY `support_chats_site_id_index` (`site_id`),
  KEY `support_chats_category_index` (`category`),
  KEY `support_chats_priority_index` (`priority`),
  KEY `support_chats_status_index` (`status`),
  KEY `support_chats_assigned_admin_id_index` (`assigned_admin_id`),
  KEY `support_chats_last_message_at_index` (`last_message_at`),
  KEY `support_chats_user_id_last_message_at_index` (`user_id`, `last_message_at`),
  KEY `support_chats_status_assigned_admin_id_index` (`status`, `assigned_admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `support_chat_messages` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `chat_id` CHAR(36) NOT NULL,
  `sender_type` VARCHAR(10) NOT NULL,
  `user_id` CHAR(36) NULL,
  `admin_id` CHAR(36) NULL,
  `kind` VARCHAR(10) NOT NULL DEFAULT 'message',
  `event` VARCHAR(20) NULL,
  `body` TEXT NOT NULL,
  `delivered_at` TIMESTAMP NULL DEFAULT NULL,
  `read_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `support_chat_messages_chat_id_index` (`chat_id`),
  KEY `support_chat_messages_chat_id_created_at_index` (`chat_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `support_chat_attachments` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `chat_id` CHAR(36) NOT NULL,
  `message_id` CHAR(36) NULL,
  `uploaded_by_type` VARCHAR(10) NOT NULL,
  `uploaded_by_id` CHAR(36) NULL,
  `r2_key` VARCHAR(500) NOT NULL,
  `mime` VARCHAR(100) NOT NULL,
  `original_name` VARCHAR(190) NOT NULL,
  `size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `support_chat_attachments_chat_id_index` (`chat_id`),
  KEY `support_chat_attachments_message_id_index` (`message_id`),
  UNIQUE KEY `support_chat_attachments_r2_key_unique` (`r2_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `support_canned_replies` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `title` VARCHAR(120) NOT NULL,
  `body` TEXT NOT NULL,
  `created_by` CHAR(36) NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Record the migration so `php artisan migrate` does not run it again.
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_18_000001_create_platform_support_tables', 99
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_18_000001_create_platform_support_tables');
