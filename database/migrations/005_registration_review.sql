-- Pertahankan keputusan pendaftaran lama. Biarkan peninjau dan tanggal kosong jika tidak tercatat.
SET @add_registration_review = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'activity_registrations' AND COLUMN_NAME = 'review_version'),
    'SELECT 1',
    'ALTER TABLE activity_registrations
      ADD COLUMN review_version INT UNSIGNED NOT NULL DEFAULT 0,
      ADD COLUMN reviewed_at DATETIME NULL,
      ADD COLUMN reviewed_by INT UNSIGNED NULL,
      ADD COLUMN rejection_reason VARCHAR(1000) NULL,
      ADD CONSTRAINT fk_registration_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id)'
);
PREPARE registration_review_migration FROM @add_registration_review;
EXECUTE registration_review_migration;
DEALLOCATE PREPARE registration_review_migration;
