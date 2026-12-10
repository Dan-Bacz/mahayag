-- MSWD Mahayag: category and approval foundation
-- Review and test on a database copy before production execution.
-- This migration is additive and does not drop or delete existing data.

INSERT IGNORE INTO beneficiary_categories (name, status) VALUES
('Assistance to Individuals in Crisis Situation (AICS)', 'active'),
('CICL/CAR — Children in Conflict with the Law / Children at Risk', 'active'),
('Children in Need of Special Protection', 'active'),
('Disaster-Affected Families/Individuals', 'active'),
('Senior Citizens', 'active'),
('Solo Parents', 'active'),
('VAWC Victims', 'active'),
('Women Especially in Difficult Circumstances', 'active');

CREATE TABLE IF NOT EXISTS officer_profiles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    employee_id VARCHAR(80) NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NOT NULL,
    suffix VARCHAR(20) NULL,
    position VARCHAR(150) NOT NULL,
    department VARCHAR(180) NOT NULL,
    contact_no VARCHAR(40) NOT NULL,
    employment_document_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS account_approval_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    status ENUM('Pending Approval','Approved','Rejected','Suspended','Deactivated') NOT NULL DEFAULT 'Pending Approval',
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    decision_reason TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_account_approval_status(status)
);

CREATE TABLE IF NOT EXISTS officer_category_assignments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    is_primary BOOLEAN NOT NULL DEFAULT FALSE,
    assigned_by INT UNSIGNED NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    unassigned_at DATETIME NULL,
    UNIQUE KEY uq_active_officer_category (user_id, category_id, unassigned_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES beneficiary_categories(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_assignment_category(category_id)
);

CREATE TABLE IF NOT EXISTS category_service_types (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(180) NOT NULL,
    service_kind ENUM('monetary','nonmonetary') NOT NULL DEFAULT 'nonmonetary',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_category_service (category_id, name),
    FOREIGN KEY (category_id) REFERENCES beneficiary_categories(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS beneficiary_registration_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    beneficiary_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    submitted_by INT UNSIGNED NOT NULL,
    status ENUM('Draft','Pending Approval','For Revision','Approved','Rejected','Archived') NOT NULL DEFAULT 'Pending Approval',
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    remarks TEXT NULL,
    FOREIGN KEY (beneficiary_id) REFERENCES beneficiaries(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES beneficiary_categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (submitted_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_beneficiary_request_status(status)
);

CREATE TABLE IF NOT EXISTS beneficiary_request_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id BIGINT UNSIGNED NOT NULL,
    old_status VARCHAR(40) NULL,
    new_status VARCHAR(40) NOT NULL,
    changed_by INT UNSIGNED NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES beneficiary_registration_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS assistance_applications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference_no VARCHAR(50) NOT NULL UNIQUE,
    beneficiary_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    service_type_id INT UNSIGNED NULL,
    case_id INT UNSIGNED NULL,
    requested_by INT UNSIGNED NOT NULL,
    purpose TEXT NOT NULL,
    needs_assessment TEXT NOT NULL,
    requested_amount DECIMAL(12,2) NULL,
    recommended_amount DECIMAL(12,2) NULL,
    requested_quantity DECIMAL(12,2) NULL,
    priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
    status ENUM('Draft','Pending Approval','For Revision','Approved','Rejected','Scheduled for Release','Released or Service Delivered','Completed','Cancelled') NOT NULL DEFAULT 'Draft',
    approval_reason TEXT NULL,
    submitted_at DATETIME NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (beneficiary_id) REFERENCES beneficiaries(id) ON DELETE RESTRICT,
    FOREIGN KEY (category_id) REFERENCES beneficiary_categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (service_type_id) REFERENCES category_service_types(id) ON DELETE SET NULL,
    FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE SET NULL,
    FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_assistance_application_status(status),
    INDEX idx_assistance_application_category(category_id)
);

CREATE TABLE IF NOT EXISTS assistance_application_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    old_status VARCHAR(60) NULL,
    new_status VARCHAR(60) NOT NULL,
    changed_by INT UNSIGNED NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS assistance_releases (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    actual_amount DECIMAL(12,2) NULL,
    actual_quantity DECIMAL(12,2) NULL,
    released_on DATE NOT NULL,
    received_by VARCHAR(180) NOT NULL,
    acknowledgment_document_id BIGINT UNSIGNED NULL,
    released_by INT UNSIGNED NOT NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_application_release (application_id),
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE RESTRICT,
    FOREIGN KEY (released_by) REFERENCES users(id) ON DELETE RESTRICT
);
