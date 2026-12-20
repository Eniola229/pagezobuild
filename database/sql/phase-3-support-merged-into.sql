-- Adds the missing support_chats.merged_into_id column (and the other chat columns older tables lack).
-- Same as the migration 2026_12_19_000001_add_merged_into_id_to_support_chats.
-- MySQL 8 does not support "ADD COLUMN IF NOT EXISTS", so this checks information_schema first.
-- Safe to run more than once.

DROP PROCEDURE IF EXISTS pz_add_support_chat_columns;
DELIMITER //
CREATE PROCEDURE pz_add_support_chat_columns()
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'support_chats' AND COLUMN_NAME = 'merged_into_id') THEN
    ALTER TABLE `support_chats` ADD COLUMN `merged_into_id` CHAR(36) NULL, ADD KEY `support_chats_merged_into_id_index` (`merged_into_id`);
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'support_chats' AND COLUMN_NAME = 'reopened_at') THEN
    ALTER TABLE `support_chats` ADD COLUMN `reopened_at` TIMESTAMP NULL DEFAULT NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'support_chats' AND COLUMN_NAME = 'agent_present_id') THEN
    ALTER TABLE `support_chats` ADD COLUMN `agent_present_id` CHAR(36) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'support_chats' AND COLUMN_NAME = 'agent_present_at') THEN
    ALTER TABLE `support_chats` ADD COLUMN `agent_present_at` TIMESTAMP NULL DEFAULT NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'support_chats' AND COLUMN_NAME = 'user_polled_at') THEN
    ALTER TABLE `support_chats` ADD COLUMN `user_polled_at` TIMESTAMP NULL DEFAULT NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'support_chats' AND COLUMN_NAME = 'last_emailed_at') THEN
    ALTER TABLE `support_chats` ADD COLUMN `last_emailed_at` TIMESTAMP NULL DEFAULT NULL;
  END IF;
END//
DELIMITER ;
CALL pz_add_support_chat_columns();
DROP PROCEDURE pz_add_support_chat_columns;
