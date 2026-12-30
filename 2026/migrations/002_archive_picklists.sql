SET @archived_at_exists = (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'scouting2026_picklists'
    AND COLUMN_NAME = 'archived_at'
);

SET @archive_column_migration = IF(
  @archived_at_exists = 0,
  'ALTER TABLE scouting2026_picklists ADD COLUMN archived_at DATETIME NULL AFTER is_locked',
  'SELECT 1'
);

PREPARE archive_column_statement FROM @archive_column_migration;
EXECUTE archive_column_statement;
DEALLOCATE PREPARE archive_column_statement;
