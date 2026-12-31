-- Pertahankan nama tampilan kegiatan lama. Kegiatan baru dimiliki akun yang telah masuk.
SET @rename_organizer = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'activities' AND COLUMN_NAME = 'penyelenggara')
    AND NOT EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'activities' AND COLUMN_NAME = 'organizer'),
    'ALTER TABLE activities RENAME COLUMN penyelenggara TO organizer', 'SELECT 1'
);
PREPARE organizer_migration FROM @rename_organizer;
EXECUTE organizer_migration;
DEALLOCATE PREPARE organizer_migration;

SET @add_organizer_owner = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'activities' AND COLUMN_NAME = 'organizer_id'),
    'SELECT 1',
    'ALTER TABLE activities ADD COLUMN organizer_id INT UNSIGNED NULL AFTER organizer, ADD CONSTRAINT fk_activity_organizer FOREIGN KEY (organizer_id) REFERENCES users(id)'
);
PREPARE organizer_migration FROM @add_organizer_owner;
EXECUTE organizer_migration;
DEALLOCATE PREPARE organizer_migration;

SET @add_creation_token = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'activities' AND COLUMN_NAME = 'creation_token'),
    'SELECT 1',
    'ALTER TABLE activities ADD COLUMN creation_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL, ADD UNIQUE KEY uq_activity_creation (organizer_id, creation_token)'
);
PREPARE organizer_migration FROM @add_creation_token;
EXECUTE organizer_migration;
DEALLOCATE PREPARE organizer_migration;
