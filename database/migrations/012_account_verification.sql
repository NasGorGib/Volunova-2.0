-- Profil lama tidak menjadi bukti bahwa akun pernah diverifikasi.
SET @verification_missing = NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
    AND TABLE_NAME='users' AND COLUMN_NAME='verification_status'
);
SET @verification_sql = IF(@verification_missing,
    'ALTER TABLE users ADD COLUMN verification_status ENUM(''unverified'',''verified'') NOT NULL DEFAULT ''unverified'',
     ADD COLUMN verified_at DATETIME NULL, ADD COLUMN verified_by INT UNSIGNED NULL,
     ADD CONSTRAINT fk_user_verifier FOREIGN KEY (verified_by) REFERENCES users(id)', 'SELECT 1');
PREPARE verification_migration FROM @verification_sql;
EXECUTE verification_migration;
DEALLOCATE PREPARE verification_migration;

CREATE TABLE IF NOT EXISTS account_verification_changes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    action ENUM('verify','unverify','profile_changed') NOT NULL,
    before_status ENUM('unverified','verified') NOT NULL,
    after_status ENUM('unverified','verified') NOT NULL,
    resulting_version INT UNSIGNED NOT NULL,
    reason VARCHAR(1000) NULL,
    operation_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    request_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_account_verification_operation (actor_id,operation_token),
    KEY idx_account_verification_history (user_id,id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (actor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
