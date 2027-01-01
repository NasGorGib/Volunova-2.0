-- Akun lama tetap belum memilih peran. Peran Organizer tidak diberikan secara otomatis.
SET @volunova_role_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'
);
SET @volunova_role_migration = IF(
    @volunova_role_exists = 0,
    'ALTER TABLE users ADD COLUMN role ENUM(''volunteer'', ''organizer'') NULL DEFAULT NULL AFTER password',
    'SELECT 1'
);
PREPARE volunova_role_statement FROM @volunova_role_migration;
EXECUTE volunova_role_statement;
DEALLOCATE PREPARE volunova_role_statement;
