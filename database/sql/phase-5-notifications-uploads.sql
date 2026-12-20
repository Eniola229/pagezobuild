-- Same changes as database/migrations/2026_12_21_000001_notifications_uploads_and_media.php
-- for people who import SQL by hand instead of running php artisan migrate.
CREATE TABLE app_notifications (
  id CHAR(36) NOT NULL PRIMARY KEY, user_id CHAR(36) NOT NULL, site_id CHAR(36) NULL,
  type VARCHAR(40) NOT NULL, source VARCHAR(12) NOT NULL DEFAULT 'system', ref VARCHAR(120) NULL,
  title VARCHAR(190) NOT NULL, body TEXT NOT NULL, url VARCHAR(500) NULL, icon VARCHAR(40) NULL,
  read_at TIMESTAMP NULL, emailed_at TIMESTAMP NULL, pushed_at TIMESTAMP NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  INDEX (user_id), INDEX (type), INDEX (user_id, read_at), INDEX (user_id, created_at)
);
CREATE TABLE push_subscriptions (
  id CHAR(36) NOT NULL PRIMARY KEY, user_id CHAR(36) NOT NULL, endpoint_hash CHAR(64) NOT NULL UNIQUE,
  endpoint TEXT NOT NULL, p256dh VARCHAR(255) NOT NULL, auth VARCHAR(255) NOT NULL, user_agent VARCHAR(255) NULL,
  last_used_at TIMESTAMP NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, INDEX (user_id)
);
ALTER TABLE users ADD COLUMN notify_email TINYINT(1) NOT NULL DEFAULT 1, ADD COLUMN notify_browser TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN notify_last_at TIMESTAMP NULL, ADD COLUMN notify_last_email_at TIMESTAMP NULL;
CREATE TABLE site_files (
  id CHAR(36) NOT NULL PRIMARY KEY, user_id CHAR(36) NOT NULL, r2_key VARCHAR(500) NOT NULL, name VARCHAR(255) NOT NULL,
  mime VARCHAR(100) NULL, size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, INDEX (user_id)
);
ALTER TABLE store_products ADD COLUMN videos JSON NULL;
ALTER TABLE courses ADD COLUMN videos JSON NULL;

-- Studio: the size/shape picked for ads videos and flyers
ALTER TABLE `studio_items` ADD COLUMN `size` VARCHAR(30) NULL;
