-- Shared AI conversation for each website (details page + editor). Same as migration 2026_12_20_000002.
CREATE TABLE IF NOT EXISTS `site_ai_messages` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `site_id` CHAR(36) NOT NULL,
  `user_id` CHAR(36) NOT NULL,
  `page_id` CHAR(36) NULL,
  `role` VARCHAR(8) NOT NULL,
  `kind` VARCHAR(10) NOT NULL DEFAULT 'chat',
  `source` VARCHAR(10) NOT NULL DEFAULT 'site',
  `status` VARCHAR(10) NOT NULL DEFAULT 'done',
  `body` TEXT NOT NULL,
  `meta` JSON NULL,
  `snapshot` LONGTEXT NULL,
  `undone_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL, `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `site_ai_messages_site_id_index` (`site_id`),
  KEY `site_ai_messages_user_id_index` (`user_id`),
  KEY `site_ai_messages_site_id_created_at_index` (`site_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
