-- Approved AICS intake form snapshots. Run after 023_aics_transportation_assistance_module.sql.
CREATE TABLE IF NOT EXISTS aics_official_intake_forms (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    intake_reference VARCHAR(60) NOT NULL UNIQUE,
    verification_token CHAR(64) NOT NULL UNIQUE,
    snapshot_json LONGTEXT NOT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    generated_by INT UNSIGNED NULL,
    revoked_at DATETIME NULL,
    FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE RESTRICT,
    FOREIGN KEY(generated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_intake_token(verification_token)
);
