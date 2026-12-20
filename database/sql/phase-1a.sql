-- Pagezo Build, Phase 1A: SQL equivalent of the migrations and seeders.
-- Use this file OR run `php artisan migrate --seed`. Never both.
-- Tested layout: MySQL 8 / MariaDB 10.6+, utf8mb4.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 0001_01_01_000000_create_users_table
CREATE TABLE `users` (
  `id` char(36) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `avatar_key` varchar(255) DEFAULT NULL,
  `country` varchar(2) DEFAULT NULL,
  `display_currency` varchar(3) NOT NULL DEFAULT 'USD',
  `timezone` varchar(64) NOT NULL DEFAULT 'UTC',
  `theme` varchar(10) NOT NULL DEFAULT 'system',
  `marketing_opt_in` tinyint(1) NOT NULL DEFAULT 1,
  `terms_accepted_at` timestamp NULL DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `suspended_at` timestamp NULL DEFAULT NULL,
  `suspension_reason` varchar(500) DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_google_id_unique` (`google_id`),
  KEY `users_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` varchar(36) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `payload` longtext NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 0001_01_01_000001_create_cache_table
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 0001_01_01_000002_create_jobs_table
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2026_12_14_000001_create_admin_tables
CREATE TABLE `roles` (
  `id` char(36) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `is_protected` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `id` char(36) NOT NULL,
  `key` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `label` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permission_role` (
  `role_id` char(36) NOT NULL,
  `permission_id` char(36) NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_role_permission_id_foreign` (`permission_id`),
  CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admins` (
  `id` char(36) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role_id` char(36) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `suspended_at` timestamp NULL DEFAULT NULL,
  `suspension_reason` varchar(500) DEFAULT NULL,
  `two_factor_secret` text,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `two_factor_recovery_codes` text,
  `failed_attempts` smallint unsigned NOT NULL DEFAULT 0,
  `locked_until` timestamp NULL DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admins_email_unique` (`email`),
  KEY `admins_role_id_index` (`role_id`),
  KEY `admins_status_index` (`status`),
  CONSTRAINT `admins_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admin_invitations` (
  `id` char(36) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `role_id` char(36) NOT NULL,
  `token_hash` varchar(64) NOT NULL,
  `invited_by` char(36) DEFAULT NULL,
  `expires_at` timestamp NOT NULL,
  `accepted_at` timestamp NULL DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admin_invitations_token_hash_unique` (`token_hash`),
  KEY `admin_invitations_email_index` (`email`),
  KEY `admin_invitations_role_id_foreign` (`role_id`),
  CONSTRAINT `admin_invitations_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admin_password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_logs` (
  `id` char(36) NOT NULL,
  `actor_type` varchar(20) NOT NULL,
  `actor_id` varchar(36) DEFAULT NULL,
  `actor_label` varchar(255) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `subject_type` varchar(255) DEFAULT NULL,
  `subject_id` varchar(36) DEFAULT NULL,
  `subject_label` varchar(255) DEFAULT NULL,
  `before` json DEFAULT NULL,
  `after` json DEFAULT NULL,
  `note` varchar(500) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_actor_type_index` (`actor_type`),
  KEY `audit_logs_actor_id_index` (`actor_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`),
  KEY `audit_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO `migrations` (`migration`, `batch`) VALUES
('0001_01_01_000000_create_users_table', 1),
('0001_01_01_000001_create_cache_table', 1),
('0001_01_01_000002_create_jobs_table', 1),
('2026_12_14_000001_create_admin_tables', 1);

-- Seeder: permissions

INSERT INTO `permissions` (`id`,`key`,`group`,`label`,`created_at`,`updated_at`) VALUES
('f11e9738-d8b7-5c80-b70f-e157aad2d73f', 'customers.view', 'Customers', 'View customers', NOW(), NOW()),
('242f1e23-0290-5200-9b96-e594f8a9f533', 'customers.suspend', 'Customers', 'Suspend and reactivate customers', NOW(), NOW()),
('2ba4364b-0ec0-502e-8950-81c7c03a468f', 'customers.impersonate', 'Customers', 'Sign in as a customer', NOW(), NOW()),
('5feb8886-f52b-55a9-8ee7-bd3034a1aa1e', 'customers.edit_plan', 'Customers', 'Change a customer plan', NOW(), NOW()),
('d33b207d-123c-5512-a60f-36f197ddbcf2', 'customers.delete', 'Customers', 'Delete customers', NOW(), NOW()),
('7afdb84e-9c99-598c-b2ff-1f750cbf7489', 'websites.view', 'Websites', 'View websites', NOW(), NOW()),
('58e1a99b-ff16-52a0-9962-6d42b91466ad', 'websites.suspend', 'Websites', 'Suspend websites', NOW(), NOW()),
('3ae9e661-e9bb-5880-8271-bb0f2d68c15b', 'websites.delete', 'Websites', 'Delete websites', NOW(), NOW()),
('f09030a7-0d9d-5a22-ba79-076a48563bcf', 'payments.view', 'Payments and subscriptions', 'View payments', NOW(), NOW()),
('cc04f0a6-6a99-5ef4-beb4-614c2bf9f541', 'payments.refund', 'Payments and subscriptions', 'Refund payments', NOW(), NOW()),
('d4640020-38a1-57b0-8417-c0bc60949b09', 'subscriptions.manage', 'Payments and subscriptions', 'Manage subscriptions', NOW(), NOW()),
('9329a11b-41e5-55d4-b2d3-5a76354568e5', 'plans.view', 'Payments and subscriptions', 'View plans', NOW(), NOW()),
('6d5af39f-1833-5501-8c56-92ef04b7c6ee', 'plans.edit', 'Payments and subscriptions', 'Edit plans and prices', NOW(), NOW()),
('92a7ee4f-a9ee-5cd0-afa7-1a2156d04486', 'coupons.manage', 'Payments and subscriptions', 'Manage coupons', NOW(), NOW()),
('c1796e1d-4c74-5b77-ba3a-10353174af6b', 'features.manage', 'Features', 'Manage the Feature Manager', NOW(), NOW()),
('5f4f494a-e1cb-550f-8054-0663c180c82a', 'templates.view', 'Templates and legal', 'View templates', NOW(), NOW()),
('3598824b-cc46-5bb7-9591-999fbb0fedf9', 'templates.create', 'Templates and legal', 'Create templates', NOW(), NOW()),
('418b7869-82b4-5ee6-9e9e-b7f25acfaea9', 'templates.edit', 'Templates and legal', 'Edit templates', NOW(), NOW()),
('4f39b107-1b3a-58dc-aadc-fb6487f43b2b', 'templates.publish', 'Templates and legal', 'Publish templates', NOW(), NOW()),
('62da3140-a7fa-5868-91d6-8599ce97b919', 'legal.view', 'Templates and legal', 'View legal documents', NOW(), NOW()),
('022ddf34-ed73-577b-8dfd-95487e3630db', 'legal.edit', 'Templates and legal', 'Edit legal documents', NOW(), NOW()),
('8b5a7be8-cbef-53db-8ecb-e4ca0af62e5c', 'legal.publish', 'Templates and legal', 'Publish legal documents', NOW(), NOW()),
('fe55b7db-2648-5682-8ee9-31a457757a83', 'support.view', 'Support', 'View support chats', NOW(), NOW()),
('82211316-3d21-57a4-a10b-91af59f3da47', 'support.reply', 'Support', 'Reply to support chats', NOW(), NOW()),
('d08c1498-23b2-5150-9d72-f4bcfa8c90dc', 'support.assign', 'Support', 'Assign support chats', NOW(), NOW()),
('72409276-04b3-5e2a-ab7f-ef1f7e85c3b6', 'support.close', 'Support', 'Close support chats', NOW(), NOW()),
('4a61cd98-193a-52b7-80ec-dce7f8669a5a', 'support.reviews.view', 'Support', 'View support ratings', NOW(), NOW()),
('13680f26-f9d9-5383-9ba0-27d80bf48dbc', 'tracking.manage', 'Tracking', 'Manage tracking and ad platforms', NOW(), NOW()),
('91c0bcab-320a-539f-a5b0-149de2ea309d', 'newsletters.view', 'Newsletters, blog and careers', 'View newsletters', NOW(), NOW()),
('cd9461f7-00cf-55ce-b046-8698fba22bb0', 'newsletters.send', 'Newsletters, blog and careers', 'Send newsletters', NOW(), NOW()),
('deb2d44f-b1ef-58d0-bf8a-8a49f3fccd8f', 'blog.manage', 'Newsletters, blog and careers', 'Manage the blog', NOW(), NOW()),
('8703115f-d076-5e34-b734-3931ee7edbe1', 'careers.manage', 'Newsletters, blog and careers', 'Manage careers', NOW(), NOW()),
('689334bd-b265-52fa-aba8-e0c416ef1a92', 'ai.manage', 'AI', 'Manage AI settings', NOW(), NOW()),
('67321d9c-89d3-5111-953e-fc6e947297f8', 'ai.view_logs', 'AI', 'View AI logs', NOW(), NOW()),
('03b819f1-a30b-5b23-9423-abdd64b6f9ee', 'branding.manage', 'Branding', 'Manage logo, favicon and marketing media', NOW(), NOW()),
('6d0aed7d-ed50-56ec-b0b8-c89e790469c3', 'admins.view', 'Admin team', 'View admins', NOW(), NOW()),
('26e66fcd-4687-5e18-9499-e2ddb8f2e07d', 'admins.invite', 'Admin team', 'Invite admins', NOW(), NOW()),
('0ab5f247-a95b-51fc-a212-9349889be502', 'admins.suspend', 'Admin team', 'Suspend admins', NOW(), NOW()),
('e7032526-3484-52ea-bedd-9e3cca8bb938', 'roles.manage', 'Admin team', 'Manage roles and permissions', NOW(), NOW()),
('898411c3-7ac3-52b9-97af-3859fc31d939', 'settings.view', 'Settings and logs', 'View settings', NOW(), NOW()),
('52720e27-057f-508c-805a-ee0a0d5597e6', 'settings.edit', 'Settings and logs', 'Edit settings', NOW(), NOW()),
('e964114a-ad8f-5361-a4b6-d4d2acfe20a9', 'webhooks.view', 'Settings and logs', 'View webhook log', NOW(), NOW()),
('4cd8e414-94e4-5ac2-adcc-ba6f9699cd5d', 'webhooks.retry', 'Settings and logs', 'Retry webhooks', NOW(), NOW()),
('ffd66163-f1ef-5d66-87b6-0022b5525a57', 'audit.view', 'Settings and logs', 'View audit log', NOW(), NOW()),
('1fac662d-a9e7-5126-9c2f-edca82a47504', 'reports.view', 'Settings and logs', 'View reports', NOW(), NOW()),
('a30ec2cb-0bc8-50ea-9194-068a390f8d25', 'reports.export', 'Settings and logs', 'Export reports', NOW(), NOW());

-- Seeder: roles
INSERT INTO `roles` (`id`,`name`,`slug`,`description`,`is_protected`,`created_at`,`updated_at`) VALUES
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'Super Admin', 'super-admin', 'Everything. This role is protected.', 1, NOW(), NOW()),
('3bc259d9-480b-58cd-aebb-995c36832f00', 'Finance', 'finance', 'Payments, refunds, subscriptions, plans, coupons and reports.', 0, NOW(), NOW()),
('37858ac8-c529-5ddb-942c-454b0a1d42e2', 'Support', 'support', 'Support inbox, customers, websites and help articles.', 0, NOW(), NOW()),
('5b3a7962-4bb5-5a3a-94b7-35297923b68e', 'Marketing', 'marketing', 'Newsletters, blog, tracking, coupons and branding.', 0, NOW(), NOW()),
('f770c47f-170f-54ec-873c-46e9c548da6d', 'Content / Templates', 'content', 'Templates, legal documents, help articles, blog posts and careers.', 0, NOW(), NOW());

-- Seeder: role permissions
INSERT INTO `permission_role` (`role_id`,`permission_id`) VALUES
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'f11e9738-d8b7-5c80-b70f-e157aad2d73f'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '242f1e23-0290-5200-9b96-e594f8a9f533'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '2ba4364b-0ec0-502e-8950-81c7c03a468f'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '5feb8886-f52b-55a9-8ee7-bd3034a1aa1e'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'd33b207d-123c-5512-a60f-36f197ddbcf2'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '7afdb84e-9c99-598c-b2ff-1f750cbf7489'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '58e1a99b-ff16-52a0-9962-6d42b91466ad'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '3ae9e661-e9bb-5880-8271-bb0f2d68c15b'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'f09030a7-0d9d-5a22-ba79-076a48563bcf'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'cc04f0a6-6a99-5ef4-beb4-614c2bf9f541'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'd4640020-38a1-57b0-8417-c0bc60949b09'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '9329a11b-41e5-55d4-b2d3-5a76354568e5'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '6d5af39f-1833-5501-8c56-92ef04b7c6ee'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '92a7ee4f-a9ee-5cd0-afa7-1a2156d04486'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'c1796e1d-4c74-5b77-ba3a-10353174af6b'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '5f4f494a-e1cb-550f-8054-0663c180c82a'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '3598824b-cc46-5bb7-9591-999fbb0fedf9'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '418b7869-82b4-5ee6-9e9e-b7f25acfaea9'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '4f39b107-1b3a-58dc-aadc-fb6487f43b2b'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '62da3140-a7fa-5868-91d6-8599ce97b919'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '022ddf34-ed73-577b-8dfd-95487e3630db'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '8b5a7be8-cbef-53db-8ecb-e4ca0af62e5c'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'fe55b7db-2648-5682-8ee9-31a457757a83'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '82211316-3d21-57a4-a10b-91af59f3da47'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'd08c1498-23b2-5150-9d72-f4bcfa8c90dc'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '72409276-04b3-5e2a-ab7f-ef1f7e85c3b6'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '4a61cd98-193a-52b7-80ec-dce7f8669a5a'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '13680f26-f9d9-5383-9ba0-27d80bf48dbc'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '91c0bcab-320a-539f-a5b0-149de2ea309d'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'cd9461f7-00cf-55ce-b046-8698fba22bb0'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'deb2d44f-b1ef-58d0-bf8a-8a49f3fccd8f'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '8703115f-d076-5e34-b734-3931ee7edbe1'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '689334bd-b265-52fa-aba8-e0c416ef1a92'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '67321d9c-89d3-5111-953e-fc6e947297f8'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '03b819f1-a30b-5b23-9423-abdd64b6f9ee'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '6d0aed7d-ed50-56ec-b0b8-c89e790469c3'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '26e66fcd-4687-5e18-9499-e2ddb8f2e07d'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '0ab5f247-a95b-51fc-a212-9349889be502'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'e7032526-3484-52ea-bedd-9e3cca8bb938'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '898411c3-7ac3-52b9-97af-3859fc31d939'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '52720e27-057f-508c-805a-ee0a0d5597e6'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'e964114a-ad8f-5361-a4b6-d4d2acfe20a9'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '4cd8e414-94e4-5ac2-adcc-ba6f9699cd5d'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'ffd66163-f1ef-5d66-87b6-0022b5525a57'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', '1fac662d-a9e7-5126-9c2f-edca82a47504'),
('dc4f29dd-d955-555b-81c5-11b8b0859758', 'a30ec2cb-0bc8-50ea-9194-068a390f8d25'),
('3bc259d9-480b-58cd-aebb-995c36832f00', 'f11e9738-d8b7-5c80-b70f-e157aad2d73f'),
('3bc259d9-480b-58cd-aebb-995c36832f00', '7afdb84e-9c99-598c-b2ff-1f750cbf7489'),
('3bc259d9-480b-58cd-aebb-995c36832f00', 'f09030a7-0d9d-5a22-ba79-076a48563bcf'),
('3bc259d9-480b-58cd-aebb-995c36832f00', 'cc04f0a6-6a99-5ef4-beb4-614c2bf9f541'),
('3bc259d9-480b-58cd-aebb-995c36832f00', 'd4640020-38a1-57b0-8417-c0bc60949b09'),
('3bc259d9-480b-58cd-aebb-995c36832f00', '9329a11b-41e5-55d4-b2d3-5a76354568e5'),
('3bc259d9-480b-58cd-aebb-995c36832f00', '6d5af39f-1833-5501-8c56-92ef04b7c6ee'),
('3bc259d9-480b-58cd-aebb-995c36832f00', '92a7ee4f-a9ee-5cd0-afa7-1a2156d04486'),
('3bc259d9-480b-58cd-aebb-995c36832f00', '1fac662d-a9e7-5126-9c2f-edca82a47504'),
('3bc259d9-480b-58cd-aebb-995c36832f00', 'a30ec2cb-0bc8-50ea-9194-068a390f8d25'),
('3bc259d9-480b-58cd-aebb-995c36832f00', 'e964114a-ad8f-5361-a4b6-d4d2acfe20a9'),
('37858ac8-c529-5ddb-942c-454b0a1d42e2', 'f11e9738-d8b7-5c80-b70f-e157aad2d73f'),
('37858ac8-c529-5ddb-942c-454b0a1d42e2', '242f1e23-0290-5200-9b96-e594f8a9f533'),
('37858ac8-c529-5ddb-942c-454b0a1d42e2', '7afdb84e-9c99-598c-b2ff-1f750cbf7489'),
('37858ac8-c529-5ddb-942c-454b0a1d42e2', '58e1a99b-ff16-52a0-9962-6d42b91466ad'),
('37858ac8-c529-5ddb-942c-454b0a1d42e2', 'fe55b7db-2648-5682-8ee9-31a457757a83'),
('37858ac8-c529-5ddb-942c-454b0a1d42e2', '82211316-3d21-57a4-a10b-91af59f3da47'),
('37858ac8-c529-5ddb-942c-454b0a1d42e2', 'd08c1498-23b2-5150-9d72-f4bcfa8c90dc'),
('37858ac8-c529-5ddb-942c-454b0a1d42e2', '72409276-04b3-5e2a-ab7f-ef1f7e85c3b6'),
('37858ac8-c529-5ddb-942c-454b0a1d42e2', '4a61cd98-193a-52b7-80ec-dce7f8669a5a'),
('5b3a7962-4bb5-5a3a-94b7-35297923b68e', '91c0bcab-320a-539f-a5b0-149de2ea309d'),
('5b3a7962-4bb5-5a3a-94b7-35297923b68e', 'cd9461f7-00cf-55ce-b046-8698fba22bb0'),
('5b3a7962-4bb5-5a3a-94b7-35297923b68e', 'deb2d44f-b1ef-58d0-bf8a-8a49f3fccd8f'),
('5b3a7962-4bb5-5a3a-94b7-35297923b68e', '13680f26-f9d9-5383-9ba0-27d80bf48dbc'),
('5b3a7962-4bb5-5a3a-94b7-35297923b68e', '92a7ee4f-a9ee-5cd0-afa7-1a2156d04486'),
('5b3a7962-4bb5-5a3a-94b7-35297923b68e', '5f4f494a-e1cb-550f-8054-0663c180c82a'),
('5b3a7962-4bb5-5a3a-94b7-35297923b68e', '1fac662d-a9e7-5126-9c2f-edca82a47504'),
('5b3a7962-4bb5-5a3a-94b7-35297923b68e', '03b819f1-a30b-5b23-9423-abdd64b6f9ee'),
('f770c47f-170f-54ec-873c-46e9c548da6d', '5f4f494a-e1cb-550f-8054-0663c180c82a'),
('f770c47f-170f-54ec-873c-46e9c548da6d', '3598824b-cc46-5bb7-9591-999fbb0fedf9'),
('f770c47f-170f-54ec-873c-46e9c548da6d', '418b7869-82b4-5ee6-9e9e-b7f25acfaea9'),
('f770c47f-170f-54ec-873c-46e9c548da6d', '4f39b107-1b3a-58dc-aadc-fb6487f43b2b'),
('f770c47f-170f-54ec-873c-46e9c548da6d', '62da3140-a7fa-5868-91d6-8599ce97b919'),
('f770c47f-170f-54ec-873c-46e9c548da6d', '022ddf34-ed73-577b-8dfd-95487e3630db'),
('f770c47f-170f-54ec-873c-46e9c548da6d', '8b5a7be8-cbef-53db-8ecb-e4ca0af62e5c'),
('f770c47f-170f-54ec-873c-46e9c548da6d', 'deb2d44f-b1ef-58d0-bf8a-8a49f3fccd8f'),
('f770c47f-170f-54ec-873c-46e9c548da6d', '8703115f-d076-5e34-b734-3931ee7edbe1');

-- First Super Admin (use instead of `php artisan pagezo:make-super-admin`).
-- 1. Make up a long random token (60+ letters and numbers). Put it in BOTH places below.
-- 2. Change the name and email. 3. Run these lines. 4. Open https://YOUR-ADMIN-HOST/invite/THE-TOKEN
-- The link works once and expires after 72 hours.
-- INSERT INTO `admin_invitations` (`id`,`name`,`email`,`role_id`,`token_hash`,`expires_at`,`created_at`,`updated_at`)
-- VALUES (UUID(), 'Your Name', 'you@example.com', 'dc4f29dd-d955-555b-81c5-11b8b0859758', SHA2('PUT-YOUR-LONG-TOKEN-HERE', 256), DATE_ADD(NOW(), INTERVAL 72 HOUR), NOW(), NOW());
