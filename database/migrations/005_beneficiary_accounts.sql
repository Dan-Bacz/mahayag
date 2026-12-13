-- Adds beneficiary self-service accounts and routes applications to assigned officers.
CREATE TABLE beneficiary_accounts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    beneficiary_id INT UNSIGNED NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('active','suspended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (beneficiary_id) REFERENCES beneficiaries(id) ON DELETE SET NULL
);

ALTER TABLE beneficiary_registration_requests
    MODIFY submitted_by INT UNSIGNED NULL,
    ADD COLUMN applicant_account_id BIGINT UNSIGNED NULL AFTER submitted_by,
    ADD COLUMN assigned_officer_id INT UNSIGNED NULL AFTER applicant_account_id,
    ADD INDEX idx_beneficiary_request_officer (assigned_officer_id, status),
    ADD CONSTRAINT fk_beneficiary_request_account FOREIGN KEY (applicant_account_id) REFERENCES beneficiary_accounts(id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_beneficiary_request_officer FOREIGN KEY (assigned_officer_id) REFERENCES users(id) ON DELETE SET NULL;
