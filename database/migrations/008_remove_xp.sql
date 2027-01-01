-- XP dihapus sesuai keputusan pengguna. ID sertifikat, salinan data saat terbit, status, dan audit kehadiran tetap disimpan.
DROP TABLE IF EXISTS xp_transactions;

SET @drop_award_xp_check = IF(
    EXISTS(SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'participation_awards' AND CONSTRAINT_NAME = 'chk_award_xp' AND CONSTRAINT_TYPE = 'CHECK'),
    'ALTER TABLE participation_awards DROP CHECK chk_award_xp', 'SELECT 1'
);
PREPARE remove_xp_check FROM @drop_award_xp_check;
EXECUTE remove_xp_check;
DEALLOCATE PREPARE remove_xp_check;

SET @drop_award_xp_column = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'participation_awards' AND COLUMN_NAME = 'xp_amount'),
    'ALTER TABLE participation_awards DROP COLUMN xp_amount', 'SELECT 1'
);
PREPARE remove_xp_column FROM @drop_award_xp_column;
EXECUTE remove_xp_column;
DEALLOCATE PREPARE remove_xp_column;
