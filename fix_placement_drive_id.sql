-- Run this in phpMyAdmin after selecting department_management.
-- This migration preserves existing placement drive records.

ALTER TABLE placement_drives ADD COLUMN IF NOT EXISTS drive_id INT NULL;

-- The affected legacy schema uses `id` as its AUTO_INCREMENT primary key.
-- Mirror it into drive_id so the current placement pages can use a consistent key.
UPDATE placement_drives
SET drive_id = id
WHERE drive_id IS NULL OR drive_id = 0;

-- Create a unique index only if one does not already exist.
SET @has_drive_id_index = (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'placement_drives'
      AND column_name = 'drive_id'
);
SET @sql = IF(
    @has_drive_id_index = 0,
    'ALTER TABLE placement_drives ADD UNIQUE KEY uq_placement_drives_drive_id (drive_id)',
    'SELECT ''drive_id index already exists'''
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
