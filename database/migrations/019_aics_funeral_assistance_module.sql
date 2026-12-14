-- MSWD Mahayag: configurable AICS Funeral Assistance module.
-- Run after 018_aics_medical_module.sql.

CREATE TABLE IF NOT EXISTS aics_funeral_assistance_types (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(180) NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS aics_funeral_document_requirements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assistance_type_id SMALLINT UNSIGNED NOT NULL,
    code VARCHAR(70) NOT NULL,
    name VARCHAR(220) NOT NULL,
    is_required TINYINT(1) NOT NULL DEFAULT 1,
    requirement_group VARCHAR(80) NULL,
    max_file_size_mb DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    issued_within_days SMALLINT UNSIGNED NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_aics_funeral_requirement (assistance_type_id, code),
    FOREIGN KEY (assistance_type_id) REFERENCES aics_funeral_assistance_types(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS aics_funeral_reference_sequences (
    reference_year SMALLINT UNSIGNED PRIMARY KEY,
    next_number INT UNSIGNED NOT NULL DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS aics_funeral_applications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    assistance_type_id SMALLINT UNSIGNED NOT NULL,
    applicant_contact_no VARCHAR(60) NULL,
    applicant_monthly_income DECIMAL(12,2) NULL,
    household_size SMALLINT UNSIGNED NULL,
    deceased_full_name VARCHAR(220) NOT NULL,
    deceased_date_of_birth DATE NULL,
    deceased_age_at_death SMALLINT UNSIGNED NULL,
    deceased_sex VARCHAR(40) NULL,
    deceased_civil_status VARCHAR(40) NULL,
    deceased_last_address TEXT NULL,
    deceased_barangay VARCHAR(150) NULL,
    date_of_death DATE NOT NULL,
    place_of_death VARCHAR(220) NULL,
    applicant_relationship VARCHAR(80) NOT NULL,
    deceased_occupation VARCHAR(180) NULL,
    was_income_earner TINYINT(1) NULL,
    provider_name VARCHAR(220) NULL,
    provider_address TEXT NULL,
    provider_contact VARCHAR(80) NULL,
    funeral_contract_no VARCHAR(120) NULL,
    funeral_status VARCHAR(80) NOT NULL,
    burial_date DATE NULL,
    burial_location VARCHAR(220) NULL,
    cremation_facility VARCHAR(220) NULL,
    transport_origin VARCHAR(220) NULL,
    transport_destination VARCHAR(220) NULL,
    funeral_description TEXT NOT NULL,
    assistance_reason TEXT NOT NULL,
    funeral_service_expenses DECIMAL(12,2) NOT NULL DEFAULT 0,
    burial_cremation_expenses DECIMAL(12,2) NOT NULL DEFAULT 0,
    transportation_expenses DECIMAL(12,2) NOT NULL DEFAULT 0,
    other_eligible_expenses DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_expenses DECIMAL(12,2) NOT NULL DEFAULT 0,
    amount_already_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
    discounts_received DECIMAL(12,2) NOT NULL DEFAULT 0,
    other_assistance_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    remaining_balance DECIMAL(12,2) NOT NULL DEFAULT 0,
    requested_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    source_of_income VARCHAR(180) NULL,
    financial_circumstances TEXT NULL,
    duplicate_flag TINYINT(1) NOT NULL DEFAULT 0,
    duplicate_notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (assistance_type_id) REFERENCES aics_funeral_assistance_types(id) ON DELETE RESTRICT,
    INDEX idx_aics_funeral_deceased (deceased_full_name, date_of_death),
    INDEX idx_aics_funeral_barangay (deceased_barangay),
    INDEX idx_aics_funeral_type (assistance_type_id)
);

CREATE TABLE IF NOT EXISTS aics_funeral_expenses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    expense_type ENUM('Funeral service','Burial or cremation','Transportation','Other eligible expense') NOT NULL,
    description VARCHAR(220) NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    INDEX idx_aics_funeral_expenses_application (application_id)
);

CREATE TABLE IF NOT EXISTS aics_funeral_releases (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    approved_amount DECIMAL(12,2) NULL,
    actual_released_amount DECIMAL(12,2) NULL,
    source_of_funds VARCHAR(180) NULL,
    mode_of_assistance ENUM('Direct Financial Assistance','Guarantee Letter','Direct Payment to Funeral Service Provider','Other Authorized Assistance Mode') NOT NULL,
    release_date DATE NOT NULL,
    release_reference_no VARCHAR(100) NULL,
    received_by VARCHAR(180) NOT NULL,
    funeral_service_provider VARCHAR(220) NULL,
    proof_document_id BIGINT UNSIGNED NULL,
    release_remarks TEXT NULL,
    released_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE RESTRICT,
    FOREIGN KEY (proof_document_id) REFERENCES documents(id) ON DELETE SET NULL,
    FOREIGN KEY (released_by) REFERENCES users(id) ON DELETE RESTRICT
);

ALTER TABLE assistance_applications
    ADD COLUMN IF NOT EXISTS funeral_assistance_type_id SMALLINT UNSIGNED NULL AFTER service_type_id,
    ADD INDEX IF NOT EXISTS idx_aics_funeral_application_type (funeral_assistance_type_id),
    ADD CONSTRAINT fk_aics_funeral_application_type FOREIGN KEY (funeral_assistance_type_id) REFERENCES aics_funeral_assistance_types(id) ON DELETE SET NULL;

ALTER TABLE documents
    ADD COLUMN IF NOT EXISTS aics_funeral_requirement_id BIGINT UNSIGNED NULL AFTER aics_medical_requirement_id,
    ADD INDEX IF NOT EXISTS idx_aics_funeral_document_requirement (aics_funeral_requirement_id),
    ADD CONSTRAINT fk_aics_funeral_document_requirement FOREIGN KEY (aics_funeral_requirement_id) REFERENCES aics_funeral_document_requirements(id) ON DELETE SET NULL;

INSERT IGNORE INTO aics_funeral_assistance_types (code,name,status,sort_order)
VALUES
('FUNERAL_SERVICE','Funeral Service Expenses','active',10),
('BURIAL','Burial Expenses','active',20),
('CREMATION','Cremation Expenses','active',30),
('TRANSPORT_REMAINS','Transportation of Human Remains','active',40),
('UNPAID_BALANCE','Unpaid Funeral Service Balance','active',50),
('OTHER_FUNERAL','Other Funeral-Related Expenses','active',60);

INSERT IGNORE INTO aics_funeral_document_requirements (assistance_type_id,code,name,is_required,requirement_group,status)
SELECT t.id,r.code,r.name,r.is_required,r.requirement_group,'active'
FROM aics_funeral_assistance_types t
JOIN (
    SELECT 'ALL' type_code,'VALID_ID' code,'Valid identification document of the applicant' name,1 is_required,NULL requirement_group UNION ALL
    SELECT 'ALL','DEATH_CERTIFICATE','Death certificate or officially accepted equivalent',1,'death_record' UNION ALL
    SELECT 'ALL','FUNERAL_CONTRACT','Funeral contract or service agreement, when applicable',0,'funeral_contract' UNION ALL
    SELECT 'ALL','STATEMENT_ACCOUNT','Funeral statement of account or outstanding balance certification',0,'financial_proof' UNION ALL
    SELECT 'ALL','INDIGENCY','Barangay certificate of indigency, when required',0,'indigency' UNION ALL
    SELECT 'ALL','RELATIONSHIP','Proof of relationship to the deceased, when required',0,'relationship' UNION ALL
    SELECT 'ALL','AUTHORIZATION','Authorization letter, when applicable',0,'authorization' UNION ALL
    SELECT 'FUNERAL_SERVICE','SERVICE_CONTRACT','Funeral service contract',1,'funeral_contract' UNION ALL
    SELECT 'FUNERAL_SERVICE','SERVICE_QUOTATION','Funeral service quotation or statement of account',1,'financial_proof' UNION ALL
    SELECT 'BURIAL','BURIAL_QUOTATION','Burial expense quotation or statement of account',1,'financial_proof' UNION ALL
    SELECT 'BURIAL','CEMETERY_DOCUMENT','Cemetery-related documentation, when required',0,'burial' UNION ALL
    SELECT 'CREMATION','CREMATION_QUOTATION','Cremation service quotation',1,'financial_proof' UNION ALL
    SELECT 'CREMATION','CREMATION_AGREEMENT','Cremation service agreement or billing statement',1,'funeral_contract' UNION ALL
    SELECT 'TRANSPORT_REMAINS','TRANSPORT_QUOTATION','Transportation cost quotation',1,'financial_proof' UNION ALL
    SELECT 'TRANSPORT_REMAINS','TRANSPORT_DOCUMENT','Relevant transportation documentation, when required',0,'transport' UNION ALL
    SELECT 'UNPAID_BALANCE','UPDATED_ACCOUNT','Updated statement of account',1,'financial_proof' UNION ALL
    SELECT 'UNPAID_BALANCE','BALANCE_CERTIFICATION','Certification of outstanding balance, when required',0,'financial_proof' UNION ALL
    SELECT 'OTHER_FUNERAL','OTHER_FUNERAL_PROOF','Relevant funeral-related supporting document',1,'other'
) r ON r.type_code='ALL' OR r.type_code=t.code;
