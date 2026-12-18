-- Existing accounts remain active. The session generation revokes earlier sessions permanently.
SET @activation_missing = NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
    AND TABLE_NAME='users' AND COLUMN_NAME='account_status'
);
SET @activation_sql = IF(@activation_missing,
    'ALTER TABLE users ADD COLUMN account_status ENUM(''active'',''inactive'') NOT NULL DEFAULT ''active'',
     ADD COLUMN session_generation INT UNSIGNED NOT NULL DEFAULT 0,
     ADD COLUMN account_version INT UNSIGNED NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE activation_migration FROM @activation_sql;
EXECUTE activation_migration;
DEALLOCATE PREPARE activation_migration;

CREATE TABLE IF NOT EXISTS account_status_changes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    action ENUM('activate','deactivate') NOT NULL,
    before_status ENUM('active','inactive') NOT NULL,
    after_status ENUM('active','inactive') NOT NULL,
    resulting_version INT UNSIGNED NOT NULL,
    reason VARCHAR(1000) NULL,
    operation_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    request_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_account_status_operation (actor_id,operation_token),
    KEY idx_account_status_history (user_id,id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (actor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
