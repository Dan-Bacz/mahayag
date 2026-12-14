-- MSWD Mahayag: configurable AICS Cash Relief Assistance module.
-- Run after 019_aics_funeral_assistance_module.sql.

CREATE TABLE IF NOT EXISTS aics_cash_relief_categories (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(180) NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS aics_cash_relief_document_requirements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id SMALLINT UNSIGNED NOT NULL,
    code VARCHAR(70) NOT NULL,
    name VARCHAR(220) NOT NULL,
    is_required TINYINT(1) NOT NULL DEFAULT 0,
    alternative_group VARCHAR(80) NULL,
    max_file_size_mb DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    issued_within_days SMALLINT UNSIGNED NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_aics_cash_requirement (category_id, code),
    FOREIGN KEY (category_id) REFERENCES aics_cash_relief_categories(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS aics_cash_relief_reference_sequences (
    reference_year SMALLINT UNSIGNED PRIMARY KEY,
    next_number INT UNSIGNED NOT NULL DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS aics_cash_relief_applications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    category_id SMALLINT UNSIGNED NOT NULL,
    applicant_contact_no VARCHAR(60) NULL,
    applicant_email VARCHAR(180) NULL,
    applying_for_other TINYINT(1) NOT NULL DEFAULT 0,
    other_beneficiary_name VARCHAR(220) NULL,
    other_beneficiary_relationship VARCHAR(100) NULL,
    household_members SMALLINT UNSIGNED NULL,
    household_dependents SMALLINT UNSIGNED NULL,
    employed_members SMALLINT UNSIGNED NULL,
    school_age_dependents SMALLINT UNSIGNED NULL,
    senior_dependents SMALLINT UNSIGNED NULL,
    additional_support_dependents SMALLINT UNSIGNED NULL,
    estimated_monthly_income DECIMAL(12,2) NULL,
    essential_expenses DECIMAL(12,2) NULL,
    employment_status VARCHAR(80) NULL,
    income_source VARCHAR(100) NULL,
    income_irregular TINYINT(1) NOT NULL DEFAULT 0,
    housing_situation VARCHAR(180) NULL,
    other_financial_support TEXT NULL,
    incident_date DATE NULL,
    incident_location VARCHAR(220) NULL,
    affected_barangay VARCHAR(150) NULL,
    affected_household_members SMALLINT UNSIGNED NULL,
    crisis_description TEXT NOT NULL,
    household_impact TEXT NOT NULL,
    immediate_needs TEXT NOT NULL,
    current_living_situation TEXT NULL,
    previous_same_incident_assistance TEXT NULL,
    assistance_reason TEXT NOT NULL,
    previous_occupation VARCHAR(180) NULL,
    previous_employer VARCHAR(180) NULL,
    employment_end_date DATE NULL,
    previous_monthly_income DECIMAL(12,2) NULL,
    calamity_type VARCHAR(120) NULL,
    displacement_status VARCHAR(100) NULL,
    evacuation_center VARCHAR(220) NULL,
    ofw_country VARCHAR(120) NULL,
    ofw_return_date DATE NULL,
    agency_referral VARCHAR(180) NULL,
    available_resources DECIMAL(12,2) NOT NULL DEFAULT 0,
    assistance_received_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_estimated_expenses DECIMAL(12,2) NOT NULL DEFAULT 0,
    estimated_unmet_needs DECIMAL(12,2) NOT NULL DEFAULT 0,
    requested_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    referral_program VARCHAR(180) NULL,
    referral_reason TEXT NULL,
    duplicate_flag TINYINT(1) NOT NULL DEFAULT 0,
    duplicate_notes TEXT NULL,
    confidential_referral TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES aics_cash_relief_categories(id) ON DELETE RESTRICT,
    INDEX idx_aics_cash_category (category_id),
    INDEX idx_aics_cash_barangay (affected_barangay),
    INDEX idx_aics_cash_incident (incident_date, affected_barangay)
);

CREATE TABLE IF NOT EXISTS aics_cash_relief_expenses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    expense_category VARCHAR(100) NOT NULL,
    description VARCHAR(240) NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    INDEX idx_aics_cash_expenses_application (application_id)
);

CREATE TABLE IF NOT EXISTS aics_cash_relief_assessments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    assessment_date DATE NULL,
    interview_method VARCHAR(80) NULL,
    verified_household_circumstances TEXT NULL,
    verified_income_source TEXT NULL,
    verified_crisis_impact TEXT NULL,
    available_resources TEXT NULL,
    previous_assistance TEXT NULL,
    immediate_needs TEXT NULL,
    findings TEXT NULL,
    urgency ENUM('Immediate','High Priority','Standard Priority') NOT NULL DEFAULT 'Standard Priority',
    eligibility_recommendation VARCHAR(80) NULL,
    recommended_amount DECIMAL(12,2) NULL,
    referrals TEXT NULL,
    remarks TEXT NULL,
    assessment_document_id BIGINT UNSIGNED NULL,
    assessed_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (assessment_document_id) REFERENCES documents(id) ON DELETE SET NULL,
    FOREIGN KEY (assessed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS aics_cash_relief_releases (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    approved_amount DECIMAL(12,2) NULL,
    actual_released_amount DECIMAL(12,2) NULL,
    source_of_funds VARCHAR(180) NULL,
    release_method ENUM('Direct Cash Assistance','Authorized Payout','Other Approved Disbursement Methods') NOT NULL,
    scheduled_release_date DATE NULL,
    actual_release_date DATE NOT NULL,
    release_reference_no VARCHAR(100) NULL,
    received_by VARCHAR(180) NOT NULL,
    authorized_representative VARCHAR(180) NULL,
    proof_document_id BIGINT UNSIGNED NULL,
    release_remarks TEXT NULL,
    released_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE RESTRICT,
    FOREIGN KEY (proof_document_id) REFERENCES documents(id) ON DELETE SET NULL,
    FOREIGN KEY (released_by) REFERENCES users(id) ON DELETE RESTRICT
);

ALTER TABLE assistance_applications
    MODIFY status ENUM('Draft','Pending Review','Under Review','Additional Requirements Needed','For Assessment','For Approval','Returned for Reassessment','Approved','Disapproved','For Release','Released','Completed','Cancelled','Referred to Another Program','Pending Approval','Pending Officer Review','For Revision','Rejected','Officer Approved - Pending Admin','Officer Rejected','Admin Approved','Admin Rejected','Scheduled for Release','Released or Service Delivered') NOT NULL DEFAULT 'Draft',
    ADD COLUMN IF NOT EXISTS cash_relief_category_id SMALLINT UNSIGNED NULL AFTER funeral_assistance_type_id,
    ADD INDEX IF NOT EXISTS idx_aics_cash_application_category (cash_relief_category_id),
    ADD CONSTRAINT fk_aics_cash_application_category FOREIGN KEY (cash_relief_category_id) REFERENCES aics_cash_relief_categories(id) ON DELETE SET NULL;

ALTER TABLE documents
    ADD COLUMN IF NOT EXISTS aics_cash_relief_requirement_id BIGINT UNSIGNED NULL AFTER aics_funeral_requirement_id,
    ADD INDEX IF NOT EXISTS idx_aics_cash_document_requirement (aics_cash_relief_requirement_id),
    ADD CONSTRAINT fk_aics_cash_document_requirement FOREIGN KEY (aics_cash_relief_requirement_id) REFERENCES aics_cash_relief_document_requirements(id) ON DELETE SET NULL;

INSERT IGNORE INTO aics_cash_relief_categories (code,name,status,sort_order)
VALUES
('LOSS_INCOME','Loss of Employment or Source of Income','active',10),
('FIRE','Fire-Related Crisis','active',20),
('CALAMITY','Natural Disaster or Calamity','active',30),
('DISPLACEMENT','Family Displacement','active',40),
('OFW','Distressed or Repatriated Overseas Filipino Worker','active',50),
('LSI','Locally Stranded Individual','active',60),
('FAMILY_CRISIS','Emergency Family Financial Crisis','active',70),
('OTHER','Other Crisis Situations','active',80);

INSERT IGNORE INTO aics_cash_relief_document_requirements (category_id,code,name,is_required,alternative_group,status)
SELECT c.id,r.code,r.name,r.is_required,r.alternative_group,'active'
FROM aics_cash_relief_categories c JOIN (
    SELECT 'ALL' type_code,'VALID_ID' code,'Valid identification document or authorized alternative' name,1 is_required,'identity' alternative_group UNION ALL
    SELECT 'ALL','CRISIS_PROOF','Relevant proof of crisis situation',0,'crisis' UNION ALL
    SELECT 'ALL','BARANGAY_CERT','Barangay certification, when applicable',0,'crisis' UNION ALL
    SELECT 'ALL','AUTHORIZATION','Authorization letter, when applicable',0,'authorization' UNION ALL
    SELECT 'LOSS_INCOME','EMPLOYMENT_PROOF','Certificate of employment or separation, when available',0,'income' UNION ALL
    SELECT 'LOSS_INCOME','DISPLACEMENT_NOTICE','Termination or displacement notice, when applicable',0,'income' UNION ALL
    SELECT 'FIRE','FIRE_REPORT','Bureau of Fire Protection incident report or certification',1,'fire' UNION ALL
    SELECT 'FIRE','POLICE_REPORT','Police incident report, when applicable',0,'fire' UNION ALL
    SELECT 'FIRE','FIRE_BARANGAY','Barangay certification, when applicable',0,'fire' UNION ALL
    SELECT 'CALAMITY','LDRRMO_CERT','Local Disaster Risk Reduction and Management Office certification',1,'disaster' UNION ALL
    SELECT 'CALAMITY','DAFAC','Disaster Assistance Family Access Card, when applicable',0,'disaster' UNION ALL
    SELECT 'CALAMITY','LGU_CERT','Barangay or LGU incident certification',0,'disaster' UNION ALL
    SELECT 'OFW','TRAVEL_DOCUMENT','Passport or relevant travel document',1,'ofw' UNION ALL
    SELECT 'OFW','OWWA_CERT','OWWA, DMW, or authorized agency certification',1,'ofw' UNION ALL
    SELECT 'OFW','REPATRIATION_PROOF','Proof of repatriation, when applicable',0,'ofw' UNION ALL
    SELECT 'LSI','IDENTITY_ALTERNATIVE','Accepted identity or alternative identity documentation',1,'identity' UNION ALL
    SELECT 'LSI','LSI_REFERRAL','Relevant certification or referral, when applicable',0,'referral' UNION ALL
    SELECT 'FAMILY_CRISIS','BARANGAY_NEED','Barangay certificate of residency, indigency, or need',0,'crisis' UNION ALL
    SELECT 'FAMILY_CRISIS','INCIDENT_REPORT','Official incident report',0,'crisis' UNION ALL
    SELECT 'OTHER','OTHER_REFERRAL','Referral letter, endorsement, or relevant supporting document',0,'other'
) r ON r.type_code='ALL' OR r.type_code=c.code;
