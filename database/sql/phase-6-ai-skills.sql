CREATE TABLE IF NOT EXISTS `ai_skills` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(60) DEFAULT NULL,
  `role` varchar(40) NOT NULL,
  `name` varchar(120) NOT NULL,
  `instructions` longtext NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ai_skills_key_unique` (`key`),
  KEY `ai_skills_role_index` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_23_000001_create_ai_skills_table', IFNULL(MAX(`batch`), 0) + 1 FROM `migrations`
HAVING NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_23_000001_create_ai_skills_table');
