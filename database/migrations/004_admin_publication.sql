-- Tambahkan pilihan peran yang dapat disimpan tanpa mengubah pilihan akun lama.
ALTER TABLE users MODIFY COLUMN role ENUM('volunteer', 'organizer', 'admin') NULL DEFAULT NULL;

SET @publication_was_missing = NOT EXISTS(
    SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'activities' AND COLUMN_NAME = 'publication_status'
);
SET @add_publication = IF(
    @publication_was_missing,
    'ALTER TABLE activities
      ADD COLUMN publication_status ENUM(''draft'', ''pending'', ''approved'', ''rejected'') NOT NULL DEFAULT ''draft'',
      ADD COLUMN publication_version INT UNSIGNED NOT NULL DEFAULT 0,
      ADD COLUMN submitted_at DATETIME NULL,
      ADD COLUMN reviewed_at DATETIME NULL,
      ADD COLUMN reviewed_by INT UNSIGNED NULL,
      ADD COLUMN rejection_reason VARCHAR(1000) NULL,
      ADD KEY idx_publication_queue (publication_status, submitted_at),
      ADD CONSTRAINT fk_publication_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id)',
    'SELECT 1'
);
PREPARE publication_migration FROM @add_publication;
EXECUTE publication_migration;
DEALLOCATE PREPARE publication_migration;

-- Pertahankan publikasi kegiatan umum atau demo lama. Biarkan peninjau dan tanggal peninjauan kosong jika tidak tercatat.
UPDATE activities SET publication_status = 'approved'
WHERE @publication_was_missing AND status IN ('active', 'completed') AND publication_status = 'draft' AND publication_version = 0;
