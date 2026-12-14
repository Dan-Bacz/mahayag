-- MSWD Mahayag: AICS Food Assistance (strictly non-monetary).
-- Run after 020_aics_cash_relief_module.sql. This migration never adds cash fields.

CREATE TABLE IF NOT EXISTS aics_food_assistance_types (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(60) NOT NULL UNIQUE,
    name VARCHAR(180) NOT NULL,
    description TEXT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS aics_food_crisis_categories (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(60) NOT NULL UNIQUE,
    name VARCHAR(180) NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS aics_food_document_requirements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    food_type_id SMALLINT UNSIGNED NOT NULL,
    code VARCHAR(70) NOT NULL,
    name VARCHAR(220) NOT NULL,
    is_required TINYINT(1) NOT NULL DEFAULT 0,
    alternative_group VARCHAR(80) NULL,
    max_file_size_mb DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_aics_food_requirement (food_type_id, code),
    FOREIGN KEY (food_type_id) REFERENCES aics_food_assistance_types(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS aics_food_reference_sequences (
    reference_year SMALLINT UNSIGNED PRIMARY KEY,
    next_number INT UNSIGNED NOT NULL DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS aics_food_applications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    food_type_id SMALLINT UNSIGNED NOT NULL,
    crisis_category_id SMALLINT UNSIGNED NULL,
    applicant_contact_no VARCHAR(60) NULL,
    applicant_email VARCHAR(180) NULL,
    household_members SMALLINT UNSIGNED NULL,
    adults SMALLINT UNSIGNED NULL,
    children SMALLINT UNSIGNED NULL,
    senior_citizens SMALLINT UNSIGNED NULL,
    household_dependents SMALLINT UNSIGNED NULL,
    employed_members SMALLINT UNSIGNED NULL,
    additional_support_members SMALLINT UNSIGNED NULL,
    current_living_situation VARCHAR(100) NULL,
    food_availability VARCHAR(120) NULL,
    income_source VARCHAR(120) NULL,
    incident_date DATE NULL,
    affected_barangay VARCHAR(150) NULL,
    incident_location VARCHAR(220) NULL,
    affected_household_members SMALLINT UNSIGNED NULL,
    crisis_description TEXT NOT NULL,
    household_food_impact TEXT NOT NULL,
    previous_food_assistance TEXT NULL,
    assistance_reason TEXT NOT NULL,
    requested_quantity DECIMAL(12,2) NOT NULL DEFAULT 1,
    intended_recipients TEXT NULL,
    dietary_restrictions TEXT NULL,
    distribution_method VARCHAR(100) NOT NULL,
    additional_remarks TEXT NULL,
    duplicate_flag TINYINT(1) NOT NULL DEFAULT 0,
    duplicate_notes TEXT NULL,
    referral_program VARCHAR(180) NULL,
    referral_reason TEXT NULL,
    confidential_referral TINYINT(1) NOT NULL DEFAULT 0,
    approved_quantity DECIMAL(12,2) NULL,
    distributed_quantity DECIMAL(12,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (food_type_id) REFERENCES aics_food_assistance_types(id) ON DELETE RESTRICT,
    FOREIGN KEY (crisis_category_id) REFERENCES aics_food_crisis_categories(id) ON DELETE SET NULL,
    INDEX idx_aics_food_crisis (crisis_category_id, incident_date, affected_barangay),
    INDEX idx_aics_food_type (food_type_id)
);

CREATE TABLE IF NOT EXISTS aics_food_assessments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    assessment_date DATE NULL,
    interview_method VARCHAR(80) NULL,
    verified_household_size SMALLINT UNSIGNED NULL,
    verified_household_circumstances TEXT NULL,
    verified_food_availability TEXT NULL,
    immediate_food_needs TEXT NULL,
    previous_assistance TEXT NULL,
    findings TEXT NULL,
    urgency ENUM('Immediate','High Priority','Standard Priority') NOT NULL DEFAULT 'Standard Priority',
    eligibility_recommendation VARCHAR(100) NULL,
    recommended_food_type_id SMALLINT UNSIGNED NULL,
    recommended_quantity DECIMAL(12,2) NULL,
    recommended_distribution_method VARCHAR(100) NULL,
    referrals TEXT NULL,
    remarks TEXT NULL,
    assessed_by INT UNSIGNED NULL,
    assessed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (recommended_food_type_id) REFERENCES aics_food_assistance_types(id) ON DELETE SET NULL,
    FOREIGN KEY (assessed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS food_inventory_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_code VARCHAR(60) NOT NULL UNIQUE,
    item_name VARCHAR(180) NOT NULL,
    food_category VARCHAR(100) NULL,
    unit_of_measure VARCHAR(30) NOT NULL,
    minimum_stock DECIMAL(12,2) NOT NULL DEFAULT 0,
    storage_location VARCHAR(180) NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS food_inventory_batches (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id BIGINT UNSIGNED NOT NULL,
    batch_no VARCHAR(100) NULL,
    quantity_received DECIMAL(12,2) NOT NULL DEFAULT 0,
    available_quantity DECIMAL(12,2) NOT NULL DEFAULT 0,
    reserved_quantity DECIMAL(12,2) NOT NULL DEFAULT 0,
    distributed_quantity DECIMAL(12,2) NOT NULL DEFAULT 0,
    damaged_quantity DECIMAL(12,2) NOT NULL DEFAULT 0,
    expired_quantity DECIMAL(12,2) NOT NULL DEFAULT 0,
    date_received DATE NULL,
    expiration_date DATE NULL,
    source_of_supplies VARCHAR(180) NULL,
    storage_location VARCHAR(180) NULL,
    status ENUM('active','depleted','expired','recalled','damaged') NOT NULL DEFAULT 'active',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES food_inventory_items(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_food_fefo (item_id, status, expiration_date)
);

CREATE TABLE IF NOT EXISTS food_inventory_transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_id BIGINT UNSIGNED NOT NULL,
    transaction_type ENUM('stock_in','reserve','release_reservation','distribution','damage','expiry','adjustment') NOT NULL,
    quantity DECIMAL(12,2) NOT NULL,
    application_id BIGINT UNSIGNED NULL,
    reference_no VARCHAR(100) NULL,
    remarks TEXT NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (batch_id) REFERENCES food_inventory_batches(id) ON DELETE RESTRICT,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_food_inventory_tx (batch_id, transaction_type, created_at)
);

CREATE TABLE IF NOT EXISTS food_pack_templates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    food_type_id SMALLINT UNSIGNED NULL,
    pack_code VARCHAR(70) NOT NULL UNIQUE,
    pack_name VARCHAR(180) NOT NULL,
    description TEXT NULL,
    intended_recipient_category VARCHAR(180) NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (food_type_id) REFERENCES aics_food_assistance_types(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS food_pack_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    template_id BIGINT UNSIGNED NOT NULL,
    item_id BIGINT UNSIGNED NOT NULL,
    quantity_per_pack DECIMAL(12,2) NOT NULL,
    unit_of_measure VARCHAR(30) NOT NULL,
    FOREIGN KEY (template_id) REFERENCES food_pack_templates(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES food_inventory_items(id) ON DELETE RESTRICT,
    UNIQUE KEY uq_food_pack_item (template_id, item_id)
);

CREATE TABLE IF NOT EXISTS food_allocations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    food_type_id SMALLINT UNSIGNED NOT NULL,
    requested_quantity DECIMAL(12,2) NOT NULL DEFAULT 0,
    approved_quantity DECIMAL(12,2) NOT NULL DEFAULT 0,
    allocated_quantity DECIMAL(12,2) NOT NULL DEFAULT 0,
    status ENUM('Pending','Insufficient Stock','Allocated','Partially Allocated','Cancelled') NOT NULL DEFAULT 'Pending',
    allocated_by INT UNSIGNED NULL,
    allocated_at DATETIME NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (food_type_id) REFERENCES aics_food_assistance_types(id) ON DELETE RESTRICT,
    FOREIGN KEY (allocated_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS food_allocation_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    allocation_id BIGINT UNSIGNED NOT NULL,
    batch_id BIGINT UNSIGNED NOT NULL,
    item_id BIGINT UNSIGNED NOT NULL,
    quantity_reserved DECIMAL(12,2) NOT NULL DEFAULT 0,
    quantity_distributed DECIMAL(12,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (allocation_id) REFERENCES food_allocations(id) ON DELETE CASCADE,
    FOREIGN KEY (batch_id) REFERENCES food_inventory_batches(id) ON DELETE RESTRICT,
    FOREIGN KEY (item_id) REFERENCES food_inventory_items(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS food_distribution_schedules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    allocation_id BIGINT UNSIGNED NOT NULL,
    application_id BIGINT UNSIGNED NOT NULL,
    distribution_reference VARCHAR(100) NOT NULL UNIQUE,
    distribution_date DATE NOT NULL,
    distribution_time TIME NULL,
    location VARCHAR(220) NOT NULL,
    method VARCHAR(100) NOT NULL,
    instructions TEXT NULL,
    status ENUM('Scheduled','Ready','Completed','Cancelled') NOT NULL DEFAULT 'Scheduled',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (allocation_id) REFERENCES food_allocations(id) ON DELETE RESTRICT,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS food_distributions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    schedule_id BIGINT UNSIGNED NOT NULL,
    application_id BIGINT UNSIGNED NOT NULL,
    distribution_reference VARCHAR(100) NOT NULL UNIQUE,
    distributed_quantity DECIMAL(12,2) NOT NULL,
    receiving_beneficiary VARCHAR(220) NOT NULL,
    authorized_representative VARCHAR(220) NULL,
    proof_document_id BIGINT UNSIGNED NULL,
    distributed_by INT UNSIGNED NOT NULL,
    distribution_date DATE NOT NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (schedule_id) REFERENCES food_distribution_schedules(id) ON DELETE RESTRICT,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE RESTRICT,
    FOREIGN KEY (proof_document_id) REFERENCES documents(id) ON DELETE SET NULL,
    FOREIGN KEY (distributed_by) REFERENCES users(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS food_distribution_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    distribution_id BIGINT UNSIGNED NOT NULL,
    batch_id BIGINT UNSIGNED NOT NULL,
    item_id BIGINT UNSIGNED NOT NULL,
    quantity DECIMAL(12,2) NOT NULL,
    unit_of_measure VARCHAR(30) NOT NULL,
    FOREIGN KEY (distribution_id) REFERENCES food_distributions(id) ON DELETE CASCADE,
    FOREIGN KEY (batch_id) REFERENCES food_inventory_batches(id) ON DELETE RESTRICT,
    FOREIGN KEY (item_id) REFERENCES food_inventory_items(id) ON DELETE RESTRICT
);

ALTER TABLE assistance_applications
    MODIFY status ENUM('Draft','Pending Review','Under Review','Additional Requirements Needed','For Assessment','For Approval','Returned for Reassessment','Approved','Disapproved','Awaiting Stock','For Allocation','Allocated','For Preparation','Ready for Distribution','Scheduled for Distribution','Partially Distributed','Distributed','Completed','Cancelled','Referred to Another Program','For Release','Released','Pending Approval','Pending Officer Review','For Revision','Rejected','Officer Approved - Pending Admin','Officer Rejected','Admin Approved','Admin Rejected','Scheduled for Release','Released or Service Delivered') NOT NULL DEFAULT 'Draft',
    ADD COLUMN IF NOT EXISTS food_assistance_type_id SMALLINT UNSIGNED NULL AFTER cash_relief_category_id,
    ADD INDEX IF NOT EXISTS idx_aics_food_application_type (food_assistance_type_id),
    ADD CONSTRAINT fk_aics_food_application_type FOREIGN KEY (food_assistance_type_id) REFERENCES aics_food_assistance_types(id) ON DELETE SET NULL;

ALTER TABLE documents
    ADD COLUMN IF NOT EXISTS aics_food_requirement_id BIGINT UNSIGNED NULL AFTER aics_cash_relief_requirement_id,
    ADD INDEX IF NOT EXISTS idx_aics_food_document_requirement (aics_food_requirement_id),
    ADD CONSTRAINT fk_aics_food_document_requirement FOREIGN KEY (aics_food_requirement_id) REFERENCES aics_food_document_requirements(id) ON DELETE SET NULL;

INSERT IGNORE INTO aics_food_assistance_types (code,name,description,status,sort_order) VALUES
('FAMILY_FOOD_PACK','Family Food Pack','Configurable household food pack for approved beneficiaries.','active',10),
('EMERGENCY_FOOD_PACK','Emergency Food Pack','Immediate food supplies for an assessed emergency.','active',20),
('RICE_ASSISTANCE','Rice Assistance','Rice supply assistance subject to assessment and stock.','active',30),
('ESSENTIAL_GROCERY_PACK','Essential Grocery Pack','Approved essential grocery supplies.','active',40),
('INDIVIDUAL_FOOD_PACK','Individual Food Pack','Food pack intended for an individual recipient.','active',50),
('TEMPORARY_FOOD_ASSISTANCE','Temporary Food Assistance','Time-limited food assistance as approved by MSWD.','active',60),
('OTHER_AUTHORIZED_FOOD','Other Authorized Food Supplies','Other authorized in-kind food supplies.','active',70);

INSERT IGNORE INTO aics_food_crisis_categories (code,name,status,sort_order) VALUES
('LOSS_INCOME','Loss of Employment or Source of Income','active',10),('FINANCIAL_HARDSHIP','Financial Hardship','active',20),('CALAMITY','Natural Disaster or Calamity','active',30),('FIRE','Fire-Related Crisis','active',40),('DISPLACEMENT','Family Displacement','active',50),('FOOD_INSECURITY','Temporary Food Insecurity','active',60),('FAMILY_CRISIS','Emergency Household Crisis','active',70),('OTHER','Other Crisis Situations','active',80);

INSERT IGNORE INTO aics_food_document_requirements (food_type_id,code,name,is_required,alternative_group,status)
SELECT t.id,r.code,r.name,r.is_required,r.alternative_group,'active'
FROM aics_food_assistance_types t JOIN (
SELECT 'ALL' type_code,'VALID_ID' code,'Valid identification document or accepted alternative' name,1 is_required,'identity' alternative_group
UNION ALL SELECT 'ALL','BARANGAY_CERT','Barangay certification, when required',0,'need'
UNION ALL SELECT 'ALL','INDIGENCY_CERT','Certificate of indigency, when required',0,'need'
UNION ALL SELECT 'ALL','CRISIS_PROOF','Relevant proof of crisis situation, when applicable',0,'crisis'
UNION ALL SELECT 'ALL','AUTHORIZATION','Authorization letter, when applicable',0,'authorization'
UNION ALL SELECT 'CALAMITY','LDRRMO_CERT','LDRRMO or LGU disaster certification, when applicable',0,'disaster'
UNION ALL SELECT 'CALAMITY','DAFAC','Disaster Assistance Family Access Card, when applicable',0,'disaster'
UNION ALL SELECT 'FIRE','FIRE_REPORT','Bureau of Fire Protection incident certification, when applicable',0,'fire'
UNION ALL SELECT 'FIRE','FIRE_BARANGAY','Barangay fire certification, when applicable',0,'fire'
) r ON r.type_code='ALL' OR r.type_code=(SELECT code FROM aics_food_crisis_categories WHERE code=r.type_code LIMIT 1);

INSERT IGNORE INTO food_inventory_items(item_code,item_name,food_category,unit_of_measure,minimum_stock,status) VALUES
('RICE','Rice','Staple food','Kilogram',0,'active'),('SARDINES','Canned Sardines','Canned goods','Can',0,'active'),('CANNED_MEAT','Canned Meat','Canned goods','Can',0,'active'),('NOODLES','Instant Noodles','Dry goods','Pack',0,'active'),('BISCUITS','Biscuits','Dry goods','Pack',0,'active'),('WATER','Drinking Water','Beverage','Bottle',0,'active');

INSERT IGNORE INTO food_pack_templates(food_type_id,pack_code,pack_name,description,status)
SELECT id,'STANDARD_FAMILY_PACK','Standard Family Food Pack','Demonstration template; composition remains configurable by authorized personnel.','active' FROM aics_food_assistance_types WHERE code='FAMILY_FOOD_PACK';
INSERT IGNORE INTO food_pack_items(template_id,item_id,quantity_per_pack,unit_of_measure)
SELECT p.id,i.id,x.qty,x.unit FROM food_pack_templates p JOIN (SELECT 'RICE' code,5 qty,'Kilogram' unit UNION ALL SELECT 'SARDINES',4,'Can' UNION ALL SELECT 'CANNED_MEAT',2,'Can' UNION ALL SELECT 'NOODLES',6,'Pack' UNION ALL SELECT 'BISCUITS',2,'Pack') x JOIN food_inventory_items i ON i.item_code=x.code WHERE p.pack_code='STANDARD_FAMILY_PACK';
