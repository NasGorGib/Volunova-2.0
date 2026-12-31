-- Foto KTM hanya disimpan selama pengajuan menunggu. Metadata keputusan akhir tetap disimpan.
CREATE TABLE IF NOT EXISTS account_verification_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    status ENUM('pending','approved','rejected','superseded') NOT NULL DEFAULT 'pending',
    image_data MEDIUMBLOB NULL,
    profile_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    submission_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    request_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    reviewed_by INT UNSIGNED NULL,
    reason VARCHAR(1000) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME NULL,
    pending_user_id INT UNSIGNED GENERATED ALWAYS AS (CASE WHEN status='pending' THEN user_id ELSE NULL END) STORED,
    UNIQUE KEY uq_verification_submission (user_id,submission_token),
    UNIQUE KEY uq_verification_pending (pending_user_id),
    KEY idx_verification_owner (user_id,id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS account_verification_policy_resets (
    user_id INT UNSIGNED PRIMARY KEY,
    previous_verified_at DATETIME NULL,
    previous_verified_by INT UNSIGNED NULL,
    resulting_version INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS schema_migrations (
    name VARCHAR(100) PRIMARY KEY,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE account_verification_changes MODIFY action ENUM('verify','unverify','profile_changed','reject_verification') NOT NULL;

-- Sesuai keputusan pengguna, Volunteer dan Organizer yang sudah terverifikasi perlu mengajukan ulang dengan KTM.
-- Penanda migrasi dan pengaturan ulang status disimpan dalam satu transaksi agar migrasi ulang tidak membatalkan persetujuan KTM yang baru.
START TRANSACTION;
INSERT IGNORE INTO schema_migrations(name) VALUES ('014_ktm_verification');
SET @apply_ktm_policy = ROW_COUNT();
INSERT INTO account_verification_policy_resets(user_id,previous_verified_at,previous_verified_by,resulting_version)
SELECT id,verified_at,verified_by,account_version+1 FROM users
WHERE @apply_ktm_policy=1 AND role IN ('volunteer','organizer') AND verification_status='verified';
UPDATE users u JOIN account_verification_policy_resets r ON r.user_id=u.id
SET u.verification_status='unverified',u.verified_at=NULL,u.verified_by=NULL,u.account_version=r.resulting_version
WHERE @apply_ktm_policy=1;
INSERT INTO user_notifications(user_id,event_key,title,body,destination)
SELECT user_id,CONCAT('ktm-policy:',user_id),'Verifikasi ulang dengan KTM',
    'Persyaratan verifikasi diperbarui. Unggah foto KTM melalui Profil untuk mengajukan verifikasi ulang.',
    'volunova-profile.html' FROM account_verification_policy_resets WHERE @apply_ktm_policy=1;
COMMIT;
