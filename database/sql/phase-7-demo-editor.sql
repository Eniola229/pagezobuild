-- Use ONLY if you cannot run: php artisan migrate
ALTER TABLE studio_items
  ADD COLUMN duration_seconds SMALLINT UNSIGNED NULL,
  ADD COLUMN size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN segments JSON NULL;
INSERT INTO migrations (migration, batch)
  SELECT '2026_12_24_000001_add_video_fields_to_studio_items', COALESCE(MAX(batch),0)+1 FROM migrations;
