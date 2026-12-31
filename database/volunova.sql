-- Jalankan sekali di phpMyAdmin (tab SQL) atau lewat terminal MySQL.
CREATE DATABASE IF NOT EXISTS volunova CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE volunova;

CREATE TABLE IF NOT EXISTS users (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama       VARCHAR(30)  NOT NULL UNIQUE,   -- nama pengguna (6-30 karakter)
  email      VARCHAR(100) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,          -- hash dari password_hash()
  role       ENUM('volunteer', 'organizer', 'admin') NULL DEFAULT NULL,
  account_status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  session_generation INT UNSIGNED NOT NULL DEFAULT 0,
  account_version INT UNSIGNED NOT NULL DEFAULT 0,
  verification_status ENUM('unverified','verified') NOT NULL DEFAULT 'unverified',
  verified_at DATETIME NULL,
  verified_by INT UNSIGNED NULL,
  CONSTRAINT fk_user_verifier FOREIGN KEY (verified_by) REFERENCES users(id),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Data profil pengguna (1 baris per akun)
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

CREATE TABLE IF NOT EXISTS profiles (
  user_id      INT UNSIGNED PRIMARY KEY,
  nama_lengkap VARCHAR(50) NOT NULL,
  nim          VARCHAR(15) NOT NULL UNIQUE,
  universitas  VARCHAR(60) NOT NULL,
  jurusan      VARCHAR(60) NOT NULL,
  telepon      VARCHAR(13) NOT NULL,
  domisili     VARCHAR(50) NOT NULL,
  updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Penambahan skema untuk basis data Volunova yang sudah memiliki tabel users.
CREATE TABLE IF NOT EXISTS activities (
  id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul                 VARCHAR(180) NOT NULL,
  ringkas               VARCHAR(300) NOT NULL,
  deskripsi             TEXT NOT NULL,
  organizer             VARCHAR(150) NOT NULL,
  organizer_id          INT UNSIGNED NULL,
  lokasi                VARCHAR(255) NOT NULL,
  category              ENUM('environment','education','health','humanitarian','community','other') NULL DEFAULT NULL,
  KEY idx_activity_category (category,status,publication_status,mulai_at),
  mulai_at              DATETIME NOT NULL,
  selesai_at            DATETIME NULL,
  batas_pendaftaran_at  DATETIME NULL,
  kuota                 INT UNSIGNED NOT NULL,
  status                ENUM('draft', 'active', 'completed') NOT NULL DEFAULT 'draft',
  created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  creation_token        CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  publication_status    ENUM('draft', 'pending', 'approved', 'rejected') NOT NULL DEFAULT 'draft',
  publication_version   INT UNSIGNED NOT NULL DEFAULT 0,
  submitted_at          DATETIME NULL,
  reviewed_at           DATETIME NULL,
  reviewed_by           INT UNSIGNED NULL,
  rejection_reason      VARCHAR(1000) NULL,
  content_version       INT UNSIGNED NOT NULL DEFAULT 0,
  deleted_at            DATETIME NULL,
  deleted_by            INT UNSIGNED NULL,
  CONSTRAINT fk_activity_deleter FOREIGN KEY (deleted_by) REFERENCES users(id),
  KEY idx_publication_queue (publication_status, submitted_at),
  CONSTRAINT fk_publication_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id),
  UNIQUE KEY uq_activity_creation (organizer_id, creation_token),
  KEY idx_activity_status_start (status, mulai_at),
  CONSTRAINT fk_activity_organizer FOREIGN KEY (organizer_id) REFERENCES users(id),
  CONSTRAINT chk_activity_quota CHECK (kuota > 0),
  CONSTRAINT chk_activity_end CHECK (selesai_at IS NULL OR selesai_at >= mulai_at),
  CONSTRAINT chk_activity_deadline CHECK (batas_pendaftaran_at IS NULL OR batas_pendaftaran_at <= mulai_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_registrations (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  activity_id  INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NOT NULL,
  status       ENUM('pending', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  review_version INT UNSIGNED NOT NULL DEFAULT 0,
  reviewed_at DATETIME NULL,
  reviewed_by INT UNSIGNED NULL,
  rejection_reason VARCHAR(1000) NULL,
  CONSTRAINT fk_registration_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id),
  attendance_status ENUM('unmarked', 'present', 'absent') NOT NULL DEFAULT 'unmarked',
  attendance_version INT UNSIGNED NOT NULL DEFAULT 0,
  attendance_recorded_at DATETIME NULL,
  attendance_recorded_by INT UNSIGNED NULL,
  CONSTRAINT fk_attendance_recorder FOREIGN KEY (attendance_recorded_by) REFERENCES users(id),
  UNIQUE KEY uq_activity_user (activity_id, user_id),
  KEY idx_registration_user (user_id),
  KEY idx_registration_activity_status (activity_id, status),
  CONSTRAINT fk_registration_activity FOREIGN KEY (activity_id) REFERENCES activities(id),
  CONSTRAINT fk_registration_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- Aplikasi menyelaraskan sertifikat keikutsertaan dengan data kehadiran.
CREATE TABLE IF NOT EXISTS participation_awards (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registration_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    certificate_number CHAR(41) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    status ENUM('active', 'revoked') NOT NULL,
    source_attendance_version INT UNSIGNED NOT NULL,
    participant_name VARCHAR(50) NOT NULL,
    activity_title VARCHAR(180) NOT NULL,
    organizer_name VARCHAR(150) NOT NULL,
    activity_started_at DATETIME NOT NULL,
    activity_ended_at DATETIME NULL,
    issued_at DATETIME NOT NULL,
    issued_by INT UNSIGNED NOT NULL,
    updated_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    UNIQUE KEY uq_award_registration (registration_id),
    UNIQUE KEY uq_certificate_number (certificate_number),
    KEY idx_award_user_status (user_id, status),
    CONSTRAINT fk_award_registration FOREIGN KEY (registration_id) REFERENCES activity_registrations(id),
    CONSTRAINT fk_award_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_award_issuer FOREIGN KEY (issued_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    event_key VARCHAR(160) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    title VARCHAR(180) NOT NULL,
    body VARCHAR(2000) NOT NULL,
    destination VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL,
    UNIQUE KEY uq_notification_event (user_id, event_key),
    KEY idx_notification_unread (user_id, read_at, id),
    KEY idx_notification_feed (user_id, id),
    CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_photos (
    user_id INT UNSIGNED PRIMARY KEY,
    image_data MEDIUMBLOB NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_photo_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
