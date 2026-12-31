-- Migrasi ini hanya menyiapkan skema. Data kehadiran lama tidak otomatis menghasilkan sertifikat.
CREATE TABLE IF NOT EXISTS participation_awards (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registration_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    certificate_number CHAR(41) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    status ENUM('active', 'revoked') NOT NULL,
    xp_amount INT UNSIGNED NOT NULL,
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
    CONSTRAINT fk_award_issuer FOREIGN KEY (issued_by) REFERENCES users(id),
    CONSTRAINT chk_award_xp CHECK (xp_amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS xp_transactions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    award_id INT UNSIGNED NOT NULL,
    attendance_version INT UNSIGNED NOT NULL,
    kind ENUM('award', 'revoke', 'restore') NOT NULL,
    delta INT NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_xp_award_version (award_id, attendance_version),
    CONSTRAINT fk_xp_award FOREIGN KEY (award_id) REFERENCES participation_awards(id),
    CONSTRAINT chk_xp_delta CHECK ((kind = 'revoke' AND delta < 0) OR (kind IN ('award', 'restore') AND delta > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
