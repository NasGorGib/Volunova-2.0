-- Pertahankan seluruh data kegiatan dan keputusan lama. Penghapusan hanya menandai kegiatan.
SET @management_missing = NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'activities' AND COLUMN_NAME = 'content_version'
);
SET @management_sql = IF(@management_missing,
    'ALTER TABLE activities
      ADD COLUMN content_version INT UNSIGNED NOT NULL DEFAULT 0,
      ADD COLUMN deleted_at DATETIME NULL,
      ADD COLUMN deleted_by INT UNSIGNED NULL,
      ADD CONSTRAINT fk_activity_deleter FOREIGN KEY (deleted_by) REFERENCES users(id)',
    'SELECT 1');
PREPARE management_migration FROM @management_sql;
EXECUTE management_migration;
DEALLOCATE PREPARE management_migration;

CREATE TABLE IF NOT EXISTS activity_management_changes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    activity_id INT UNSIGNED NOT NULL,
    recorded_by INT UNSIGNED NOT NULL,
    operation_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    request_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    action ENUM('edit', 'delete') NOT NULL,
    source_version INT UNSIGNED NOT NULL,
    result_version INT UNSIGNED NOT NULL,
    before_snapshot JSON NOT NULL,
    after_snapshot JSON NOT NULL,
    recorded_at DATETIME NOT NULL,
    UNIQUE KEY uq_management_operation (activity_id, operation_token),
    UNIQUE KEY uq_management_version (activity_id, result_version),
    CONSTRAINT fk_management_activity FOREIGN KEY (activity_id) REFERENCES activities(id),
    CONSTRAINT fk_management_actor FOREIGN KEY (recorded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
