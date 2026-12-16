-- Disaster Emergency Relief Assistance: monetary, payroll-based cash payout.
-- Run after 044_remove_clothing_hygiene_kit_service.sql.

INSERT IGNORE INTO beneficiary_categories(name,status)
VALUES ('Disaster-Affected Families/Individuals','active');

INSERT IGNORE INTO category_service_types(category_id,name,service_kind,status)
SELECT id,'Emergency Relief Assistance','monetary','active'
FROM beneficiary_categories
WHERE name='Disaster-Affected Families/Individuals' AND status='active';

SET @era_service_id=(SELECT id FROM category_service_types
    WHERE name='Emergency Relief Assistance'
      AND category_id=(SELECT id FROM beneficiary_categories WHERE name='Disaster-Affected Families/Individuals' LIMIT 1)
    LIMIT 1);

INSERT IGNORE INTO category_service_requirements(service_type_id,name,is_required,status)
SELECT @era_service_id,r.name,r.is_required,'active'
FROM (
    SELECT 'Beneficiary Valid ID' name,1 is_required UNION ALL
    SELECT 'Barangay Certification of Disaster Impact',0 UNION ALL
    SELECT 'Certificate of Indigency, when required',0 UNION ALL
    SELECT 'DAFAC or Disaster Master List Reference, when available',0 UNION ALL
    SELECT 'Proof of Property or Livelihood Damage, when available',0 UNION ALL
    SELECT 'Authorization Letter for Representative, when applicable',0 UNION ALL
    SELECT 'Representative Valid ID, when applicable',0 UNION ALL
    SELECT 'Other Emergency Relief Supporting Document',0
) r
WHERE @era_service_id IS NOT NULL;

CREATE TABLE IF NOT EXISTS disaster_emergency_relief_applications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    application_coverage VARCHAR(80) NULL,
    disaster_type VARCHAR(120) NULL,
    incident_id BIGINT UNSIGNED NULL,
    incident_name VARCHAR(220) NULL,
    disaster_date DATE NULL,
    disaster_time TIME NULL,
    disaster_province VARCHAR(120) NULL,
    disaster_municipality VARCHAR(120) NULL,
    disaster_barangay VARCHAR(120) NULL,
    disaster_purok VARCHAR(120) NULL,
    disaster_location TEXT NULL,
    impact_description TEXT NULL,
    master_list_status VARCHAR(40) NULL,
    residence_condition VARCHAR(100) NULL,
    affected_assets TEXT NULL,
    estimated_property_damage DECIMAL(15,2) NULL,
    estimated_belongings_loss DECIMAL(15,2) NULL,
    estimated_livelihood_loss DECIMAL(15,2) NULL,
    income_affected VARCHAR(40) NULL,
    basic_needs_condition VARCHAR(120) NULL,
    displacement_status VARCHAR(80) NULL,
    current_living_arrangement VARCHAR(140) NULL,
    evacuation_center VARCHAR(220) NULL,
    temporary_address TEXT NULL,
    evacuation_date DATE NULL,
    displaced_members SMALLINT UNSIGNED NULL,
    income_before DECIMAL(15,2) NULL,
    income_after DECIMAL(15,2) NULL,
    income_reduction DECIMAL(15,2) NULL,
    previous_assistance_received VARCHAR(40) NULL,
    previous_assistance_details TEXT NULL,
    payout_location VARCHAR(180) NULL,
    personally_claims VARCHAR(40) NULL,
    representative_required VARCHAR(40) NULL,
    representative_name VARCHAR(220) NULL,
    representative_relationship VARCHAR(120) NULL,
    representative_contact VARCHAR(100) NULL,
    representative_address TEXT NULL,
    representative_reason TEXT NULL,
    payroll_method VARCHAR(80) NOT NULL DEFAULT 'Payroll-Based Cash Payout',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY(incident_id) REFERENCES disaster_relief_incidents(id) ON DELETE SET NULL,
    INDEX idx_disaster_era_incident(disaster_date,disaster_barangay),
    INDEX idx_disaster_era_displacement(displacement_status)
);

CREATE TABLE IF NOT EXISTS disaster_emergency_relief_payroll_batches (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payroll_reference VARCHAR(100) NOT NULL UNIQUE,
    payout_date DATE NULL,
    payout_location VARCHAR(220) NULL,
    funding_source VARCHAR(180) NULL,
    status ENUM('Draft','For Review','Approved','Scheduled','Payout Ongoing','For Reconciliation','Reconciled','Closed','Cancelled') NOT NULL DEFAULT 'Draft',
    created_by INT UNSIGNED NOT NULL,
    approved_by INT UNSIGNED NULL,
    approved_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY(approved_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS disaster_emergency_relief_payroll_entries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payroll_id BIGINT UNSIGNED NOT NULL,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    approved_amount DECIMAL(15,2) NOT NULL,
    released_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('Included','Partially Paid','Paid','Unclaimed','Removed') NOT NULL DEFAULT 'Included',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(payroll_id) REFERENCES disaster_emergency_relief_payroll_batches(id) ON DELETE CASCADE,
    FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE RESTRICT,
    INDEX idx_disaster_era_payroll(payroll_id,status)
);

CREATE TABLE IF NOT EXISTS disaster_emergency_relief_payouts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payroll_entry_id BIGINT UNSIGNED NOT NULL,
    transaction_reference VARCHAR(100) NOT NULL UNIQUE,
    amount DECIMAL(15,2) NOT NULL,
    payout_date DATE NOT NULL,
    payout_location VARCHAR(220) NOT NULL,
    receiving_person VARCHAR(220) NOT NULL,
    relationship_to_beneficiary VARCHAR(120) NULL,
    identity_verification_status VARCHAR(60) NOT NULL DEFAULT 'Verified',
    representative_verification_status VARCHAR(60) NULL,
    released_by INT UNSIGNED NOT NULL,
    verified_by INT UNSIGNED NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(payroll_entry_id) REFERENCES disaster_emergency_relief_payroll_entries(id) ON DELETE RESTRICT,
    FOREIGN KEY(released_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY(verified_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_disaster_era_payout_date(payout_date)
);

CREATE TABLE IF NOT EXISTS disaster_emergency_relief_receipts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payout_id BIGINT UNSIGNED NOT NULL UNIQUE,
    receipt_reference VARCHAR(100) NOT NULL UNIQUE,
    generated_by INT UNSIGNED NOT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(payout_id) REFERENCES disaster_emergency_relief_payouts(id) ON DELETE RESTRICT,
    FOREIGN KEY(generated_by) REFERENCES users(id) ON DELETE RESTRICT
);
