-- MSWD Mahayag: configurable AICS Medical Assistance module.
-- Run after 017_normalize_aics_service_catalog.sql.

CREATE TABLE IF NOT EXISTS aics_medical_assistance_types (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(160) NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS aics_medical_document_requirements (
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
    UNIQUE KEY uq_aics_medical_requirement (assistance_type_id, code),
    FOREIGN KEY (assistance_type_id) REFERENCES aics_medical_assistance_types(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS aics_medical_reference_sequences (
    reference_year SMALLINT UNSIGNED PRIMARY KEY,
    next_number INT UNSIGNED NOT NULL DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS aics_medical_assessments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    findings TEXT NULL,
    eligibility ENUM('Pending','Eligible','Not eligible','For reassessment') NOT NULL DEFAULT 'Pending',
    previous_assistance TEXT NULL,
    recommended_amount DECIMAL(12,2) NULL,
    recommendation TEXT NULL,
    interview_scheduled_at DATETIME NULL,
    assessed_by INT UNSIGNED NULL,
    assessed_at DATETIME NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (assessed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS aics_medical_status_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    old_status VARCHAR(80) NULL,
    new_status VARCHAR(80) NOT NULL,
    changed_by INT UNSIGNED NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_aics_medical_history_application (application_id, created_at)
);

CREATE TABLE IF NOT EXISTS aics_medical_releases (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    approved_amount DECIMAL(12,2) NULL,
    actual_released_amount DECIMAL(12,2) NULL,
    source_of_funds VARCHAR(180) NULL,
    mode_of_assistance ENUM('Direct financial assistance','Guarantee letter','Direct payment to provider','Other') NOT NULL,
    release_date DATE NOT NULL,
    release_reference_no VARCHAR(100) NULL,
    received_by VARCHAR(180) NOT NULL,
    service_provider VARCHAR(180) NULL,
    proof_document_id BIGINT UNSIGNED NULL,
    release_remarks TEXT NULL,
    released_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE RESTRICT,
    FOREIGN KEY (proof_document_id) REFERENCES documents(id) ON DELETE SET NULL,
    FOREIGN KEY (released_by) REFERENCES users(id) ON DELETE RESTRICT
);

ALTER TABLE assistance_applications
    MODIFY status ENUM('Draft','Pending Review','Under Review','Additional Requirements Needed','For Assessment','For Approval','Returned for Reassessment','Approved','Disapproved','For Release','Released','Completed','Cancelled','Pending Approval','Pending Officer Review','For Revision','Rejected','Officer Approved - Pending Admin','Officer Rejected','Admin Approved','Admin Rejected','Scheduled for Release','Released or Service Delivered') NOT NULL DEFAULT 'Draft',
    ADD COLUMN IF NOT EXISTS application_step TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER status,
    ADD COLUMN IF NOT EXISTS draft_saved_at DATETIME NULL AFTER application_step,
    ADD COLUMN IF NOT EXISTS patient_is_applicant TINYINT(1) NULL AFTER beneficiary_account_id,
    ADD COLUMN IF NOT EXISTS patient_first_name VARCHAR(100) NULL AFTER patient_is_applicant,
    ADD COLUMN IF NOT EXISTS patient_middle_name VARCHAR(100) NULL AFTER patient_first_name,
    ADD COLUMN IF NOT EXISTS patient_last_name VARCHAR(100) NULL AFTER patient_middle_name,
    ADD COLUMN IF NOT EXISTS patient_date_of_birth DATE NULL AFTER patient_last_name,
    ADD COLUMN IF NOT EXISTS patient_sex VARCHAR(40) NULL AFTER patient_date_of_birth,
    ADD COLUMN IF NOT EXISTS patient_address TEXT NULL AFTER patient_sex,
    ADD COLUMN IF NOT EXISTS patient_relationship VARCHAR(80) NULL AFTER patient_address,
    ADD COLUMN IF NOT EXISTS patient_philhealth_status VARCHAR(80) NULL AFTER patient_relationship,
    ADD COLUMN IF NOT EXISTS medical_assistance_type_id SMALLINT UNSIGNED NULL AFTER service_type_id,
    ADD COLUMN IF NOT EXISTS medical_document_type VARCHAR(180) NULL AFTER medical_assistance_type_id,
    ADD COLUMN IF NOT EXISTS diagnosis TEXT NULL AFTER medical_document_type,
    ADD COLUMN IF NOT EXISTS facility_name VARCHAR(220) NULL AFTER diagnosis,
    ADD COLUMN IF NOT EXISTS attending_physician VARCHAR(180) NULL AFTER facility_name,
    ADD COLUMN IF NOT EXISTS patient_status VARCHAR(60) NULL AFTER attending_physician,
    ADD COLUMN IF NOT EXISTS admission_date DATE NULL AFTER patient_status,
    ADD COLUMN IF NOT EXISTS discharge_date DATE NULL AFTER admission_date,
    ADD COLUMN IF NOT EXISTS required_treatment TEXT NULL AFTER discharge_date,
    ADD COLUMN IF NOT EXISTS medical_reason TEXT NULL AFTER required_treatment,
    ADD COLUMN IF NOT EXISTS total_medical_expenses DECIMAL(12,2) NULL AFTER medical_reason,
    ADD COLUMN IF NOT EXISTS philhealth_deduction DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER total_medical_expenses,
    ADD COLUMN IF NOT EXISTS insurance_deduction DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER philhealth_deduction,
    ADD COLUMN IF NOT EXISTS other_assistance_amount DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER insurance_deduction,
    ADD COLUMN IF NOT EXISTS amount_already_paid DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER other_assistance_amount,
    ADD COLUMN IF NOT EXISTS remaining_balance DECIMAL(12,2) NULL AFTER amount_already_paid,
    ADD COLUMN IF NOT EXISTS approved_amount DECIMAL(12,2) NULL AFTER requested_amount,
    ADD COLUMN IF NOT EXISTS declaration_accepted TINYINT(1) NOT NULL DEFAULT 0 AFTER consent_given,
    ADD COLUMN IF NOT EXISTS privacy_accepted TINYINT(1) NOT NULL DEFAULT 0 AFTER declaration_accepted,
    ADD COLUMN IF NOT EXISTS verification_authorized TINYINT(1) NOT NULL DEFAULT 0 AFTER privacy_accepted,
    ADD COLUMN IF NOT EXISTS additional_requirements TEXT NULL AFTER verification_authorized,
    ADD INDEX IF NOT EXISTS idx_aics_medical_application_type (medical_assistance_type_id),
    ADD INDEX IF NOT EXISTS idx_aics_medical_application_status (status, service_type_id),
    ADD CONSTRAINT fk_aics_medical_application_type FOREIGN KEY (medical_assistance_type_id) REFERENCES aics_medical_assistance_types(id) ON DELETE SET NULL;

ALTER TABLE documents
    ADD COLUMN IF NOT EXISTS aics_medical_requirement_id BIGINT UNSIGNED NULL AFTER assistance_application_id,
    ADD COLUMN IF NOT EXISTS verification_status ENUM('Pending','Verified','Invalid','Incomplete') NOT NULL DEFAULT 'Pending' AFTER file_size,
    ADD COLUMN IF NOT EXISTS verified_by INT UNSIGNED NULL AFTER verification_status,
    ADD COLUMN IF NOT EXISTS verified_at DATETIME NULL AFTER verified_by,
    ADD COLUMN IF NOT EXISTS verification_remarks TEXT NULL AFTER verified_at,
    ADD COLUMN IF NOT EXISTS issued_on DATE NULL AFTER verification_remarks,
    ADD COLUMN IF NOT EXISTS expires_on DATE NULL AFTER issued_on,
    ADD INDEX IF NOT EXISTS idx_aics_medical_document_requirement (aics_medical_requirement_id),
    ADD CONSTRAINT fk_aics_medical_document_requirement FOREIGN KEY (aics_medical_requirement_id) REFERENCES aics_medical_document_requirements(id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_aics_medical_document_verified_by FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL;

INSERT IGNORE INTO aics_medical_assistance_types (code,name,status,sort_order)
VALUES
('HOSPITAL_BILL','Hospital Bill Assistance','active',10),
('MEDICINES','Medicine Assistance','active',20),
('LABORATORY','Laboratory Examination Assistance','active',30),
('DIAGNOSTIC','Diagnostic Procedure Assistance','active',40),
('SURGERY','Surgical Operation Assistance','active',50),
('DIALYSIS','Dialysis Assistance','active',60),
('CHEMO_RADIO','Chemotherapy or Radiotherapy Assistance','active',70),
('DEVICES','Medical Devices and Assistive Equipment','active',80),
('OTHER','Other Medical Assistance','active',90);

INSERT IGNORE INTO aics_medical_document_requirements (assistance_type_id,code,name,is_required,requirement_group,issued_within_days,status)
SELECT t.id,r.code,r.name,r.is_required,r.requirement_group,r.issued_within_days,'active'
FROM aics_medical_assistance_types t
JOIN (
    SELECT 'ALL' type_code,'VALID_ID' code,'Valid identification document' name,1 is_required,NULL requirement_group, NULL issued_within_days UNION ALL
    SELECT 'ALL','MEDICAL_RECORD','Medical certificate, clinical abstract, or accepted equivalent',1,'medical_record',90 UNION ALL
    SELECT 'ALL','INDIGENCY','Certificate of indigency, when required',0,NULL,NULL UNION ALL
    SELECT 'ALL','AUTHORIZATION','Authorization letter, when applicable',0,NULL,NULL UNION ALL
    SELECT 'HOSPITAL_BILL','HOSPITAL_BILL','Hospital bill',1,NULL,NULL UNION ALL
    SELECT 'HOSPITAL_BILL','STATEMENT_ACCOUNT','Statement of account or outstanding balance certification',1,NULL,NULL UNION ALL
    SELECT 'MEDICINES','PRESCRIPTION','Medical prescription',1,NULL,90 UNION ALL
    SELECT 'MEDICINES','MEDICINE_QUOTATION','Medicine price quotation, when required',0,NULL,NULL UNION ALL
    SELECT 'LABORATORY','LAB_REQUEST','Laboratory request or doctor''s order',1,NULL,90 UNION ALL
    SELECT 'LABORATORY','LAB_QUOTATION','Laboratory price quotation',1,NULL,NULL UNION ALL
    SELECT 'DIAGNOSTIC','DIAGNOSTIC_REQUEST','Diagnostic procedure request or doctor''s order',1,NULL,90 UNION ALL
    SELECT 'DIAGNOSTIC','DIAGNOSTIC_QUOTATION','Diagnostic procedure price quotation',1,NULL,NULL UNION ALL
    SELECT 'SURGERY','SURGERY_RECOMMENDATION','Physician''s recommendation',1,NULL,90 UNION ALL
    SELECT 'SURGERY','SURGERY_ESTIMATE','Estimated surgical expenses',1,NULL,NULL UNION ALL
    SELECT 'DIALYSIS','DIALYSIS_PROTOCOL','Dialysis treatment protocol',1,NULL,90 UNION ALL
    SELECT 'DIALYSIS','DIALYSIS_QUOTATION','Dialysis treatment cost quotation',1,NULL,NULL UNION ALL
    SELECT 'CHEMO_RADIO','CHEMO_PROTOCOL','Chemotherapy or radiotherapy treatment protocol',1,NULL,90 UNION ALL
    SELECT 'CHEMO_RADIO','CHEMO_QUOTATION','Medical cost quotation',1,NULL,NULL UNION ALL
    SELECT 'DEVICES','DEVICE_RECOMMENDATION','Physician''s prescription or recommendation',1,NULL,90 UNION ALL
    SELECT 'DEVICES','DEVICE_QUOTATION','Equipment price quotation',1,NULL,NULL UNION ALL
    SELECT 'OTHER','OTHER_MEDICAL_PROOF','Relevant supporting medical documents',1,NULL,NULL
) r ON r.type_code='ALL' OR r.type_code=t.code;
