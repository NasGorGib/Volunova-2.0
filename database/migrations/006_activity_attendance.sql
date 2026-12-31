-- Kehadiran dicatat terpisah dari keputusan penerimaan dan tidak mengubah kuota yang dicadangkan.
SET @add_activity_attendance = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'activity_registrations' AND COLUMN_NAME = 'attendance_status'),
    'SELECT 1',
    'ALTER TABLE activity_registrations
      ADD COLUMN attendance_status ENUM(''unmarked'', ''present'', ''absent'') NOT NULL DEFAULT ''unmarked'',
      ADD COLUMN attendance_version INT UNSIGNED NOT NULL DEFAULT 0,
      ADD COLUMN attendance_recorded_at DATETIME NULL,
      ADD COLUMN attendance_recorded_by INT UNSIGNED NULL,
      ADD CONSTRAINT fk_attendance_recorder FOREIGN KEY (attendance_recorded_by) REFERENCES users(id)'
);
PREPARE activity_attendance_migration FROM @add_activity_attendance;
EXECUTE activity_attendance_migration;
DEALLOCATE PREPARE activity_attendance_migration;

CREATE TABLE IF NOT EXISTS activity_attendance_changes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registration_id INT UNSIGNED NOT NULL,
    version INT UNSIGNED NOT NULL,
    from_status ENUM('unmarked', 'present', 'absent') NOT NULL,
    to_status ENUM('present', 'absent') NOT NULL,
    recorded_at DATETIME NOT NULL,
    recorded_by INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_attendance_version (registration_id, version),
    CONSTRAINT fk_attendance_change_registration FOREIGN KEY (registration_id) REFERENCES activity_registrations(id),
    CONSTRAINT fk_attendance_change_recorder FOREIGN KEY (recorded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
