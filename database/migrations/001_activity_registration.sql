-- Penambahan skema untuk basis data Volunova yang sudah memiliki tabel users.
CREATE TABLE IF NOT EXISTS activities (
  id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul                 VARCHAR(180) NOT NULL,
  ringkas               VARCHAR(300) NOT NULL,
  deskripsi             TEXT NOT NULL,
  penyelenggara         VARCHAR(150) NOT NULL,
  lokasi                VARCHAR(255) NOT NULL,
  mulai_at              DATETIME NOT NULL,
  selesai_at            DATETIME NULL,
  batas_pendaftaran_at  DATETIME NULL,
  kuota                 INT UNSIGNED NOT NULL,
  status                ENUM('draft', 'active', 'completed') NOT NULL DEFAULT 'draft',
  created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_activity_status_start (status, mulai_at),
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
  UNIQUE KEY uq_activity_user (activity_id, user_id),
  KEY idx_registration_user (user_id),
  KEY idx_registration_activity_status (activity_id, status),
  CONSTRAINT fk_registration_activity FOREIGN KEY (activity_id) REFERENCES activities(id),
  CONSTRAINT fk_registration_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
