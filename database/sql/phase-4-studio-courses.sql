-- Studio without a website + course delivery choice. Same as migration 2026_12_20_000003.
-- Run each line once (MySQL has no "ADD COLUMN IF NOT EXISTS" before 8.0.29 / MariaDB 10.0.2 syntax differs).

ALTER TABLE `studio_items` MODIFY `site_id` CHAR(36) NULL;
ALTER TABLE `studio_items` ADD COLUMN `tool` VARCHAR(20) NULL AFTER `role`;
ALTER TABLE `studio_items` ADD COLUMN `brief` TEXT NULL AFTER `prompt`;
ALTER TABLE `studio_items` ADD COLUMN `input_keys` JSON NULL AFTER `brief`;

ALTER TABLE `courses` ADD COLUMN `images` JSON NULL AFTER `cover_key`;
ALTER TABLE `courses` ADD COLUMN `allow_download` TINYINT(1) NOT NULL DEFAULT 1 AFTER `certificate_enabled`;
