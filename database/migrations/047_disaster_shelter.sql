-- Apply after 046. No default funds or staff authorizations.
INSERT IGNORE INTO category_service_types(category_id,name,service_kind,status)
SELECT id,'Shelter Assistance','monetary','active' FROM beneficiary_categories
WHERE name='Disaster-Affected Families/Individuals';
UPDATE category_service_types s JOIN beneficiary_categories c ON c.id=s.category_id
SET s.service_kind='monetary' WHERE c.name='Disaster-Affected Families/Individuals' AND s.name='Shelter Assistance';
INSERT IGNORE INTO category_service_requirements(service_type_id,name,is_required,status)
SELECT s.id,r.label,0,'active' FROM category_service_types s JOIN beneficiary_categories c ON c.id=s.category_id
CROSS JOIN (SELECT 'Beneficiary Valid ID' label
 UNION ALL SELECT 'Barangay Certificate of Residency' label
 UNION ALL SELECT 'Barangay Certificate of Indigency (When Required)' label
 UNION ALL SELECT 'Barangay Certification of Disaster Impact' label
 UNION ALL SELECT 'Disaster Assistance Family Access Card (DAFAC)' label
 UNION ALL SELECT 'Certificate of Displacement' label
 UNION ALL SELECT 'Evacuation Center Registration Record' label
 UNION ALL SELECT 'House Damage Assessment Report' label
 UNION ALL SELECT 'Barangay Certification of Damaged Residence' label
 UNION ALL SELECT 'Fire Incident Certification (If Applicable)' label
 UNION ALL SELECT 'Available Photographs of Damaged Residence' label
 UNION ALL SELECT 'Proof of Residency or Occupancy' label
 UNION ALL SELECT 'Property Ownership Document (When Applicable)' label
 UNION ALL SELECT 'Rental Agreement (When Applicable)' label
 UNION ALL SELECT 'Estimated Repair Expenses or Quotation (If Available)' label
 UNION ALL SELECT 'Authorized Technical Assessment Report (If Available)' label
 UNION ALL SELECT 'Authorization Letter for Representative' label
 UNION ALL SELECT 'Representative Valid ID' label
 UNION ALL SELECT 'Other Relevant Supporting Documents' label) r
WHERE c.name='Disaster-Affected Families/Individuals' AND s.name='Shelter Assistance';

CREATE TABLE IF NOT EXISTS disaster_shelter_funds (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, reference_no VARCHAR(80) UNIQUE NOT NULL,
 source_name VARCHAR(150) NOT NULL, fiscal_year SMALLINT UNSIGNED NOT NULL,
 allocation DECIMAL(15,2) NOT NULL, reserved DECIMAL(15,2) NOT NULL DEFAULT 0,
 spent DECIMAL(15,2) NOT NULL DEFAULT 0, award_limit DECIMAL(12,2),
 installments BOOLEAN NOT NULL DEFAULT 0, active BOOLEAN DEFAULT 1,
 created_by INT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(created_by) REFERENCES users(id),
 CHECK(reserved>=0 AND spent>=0 AND reserved+spent<=allocation)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS disaster_shelter_applications (
 application_id BIGINT UNSIGNED PRIMARY KEY, submission_key CHAR(32) NOT NULL UNIQUE,
 officer_id INT UNSIGNED NOT NULL, household_id INT UNSIGNED, incident_id BIGINT UNSIGNED,
 property_ref VARCHAR(100), barangay VARCHAR(150), incident VARCHAR(220), displaced VARCHAR(40),
 answers LONGTEXT NOT NULL, damage_estimate DECIMAL(15,2), expenses DECIMAL(15,2), covered DECIMAL(15,2),
 financial_need DECIMAL(15,2), classification VARCHAR(120), verified_cost DECIMAL(15,2),
 housing_status VARCHAR(80) DEFAULT 'Pending Assessment', approval VARCHAR(60) DEFAULT 'Pending',
 fund_id INT UNSIGNED, reservation DECIMAL(12,2) NOT NULL DEFAULT 0,
 payout_status VARCHAR(60) DEFAULT 'Pending', recovery VARCHAR(100), approved_type VARCHAR(160),
 version_no INT UNSIGNED NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id),
 FOREIGN KEY(officer_id) REFERENCES users(id), FOREIGN KEY(household_id) REFERENCES households(id),
 FOREIGN KEY(incident_id) REFERENCES disaster_relief_incidents(id),
 FOREIGN KEY(fund_id) REFERENCES disaster_shelter_funds(id),
 INDEX(property_ref), INDEX(incident,barangay), CHECK(reservation>=0)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS disaster_shelter_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, reference_no VARCHAR(60) UNIQUE NOT NULL,
 application_id BIGINT UNSIGNED NOT NULL, actor INT UNSIGNED NOT NULL,
 action_name VARCHAR(80) NOT NULL, details LONGTEXT NOT NULL, amount DECIMAL(15,2),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(application_id) REFERENCES disaster_shelter_applications(application_id),
 FOREIGN KEY(actor) REFERENCES users(id), INDEX(application_id,action_name,created_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS disaster_shelter_schedules (
 payroll_id BIGINT UNSIGNED PRIMARY KEY, fund_id INT UNSIGNED NOT NULL,
 disburser INT UNSIGNED, payout_time TIME, returned DECIMAL(15,2), remarks TEXT,
 FOREIGN KEY(payroll_id) REFERENCES disaster_emergency_relief_payroll_batches(id),
 FOREIGN KEY(fund_id) REFERENCES disaster_shelter_funds(id), FOREIGN KEY(disburser) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS disaster_shelter_receipt_views (
 payout_id BIGINT UNSIGNED PRIMARY KEY, copies INT UNSIGNED NOT NULL DEFAULT 1,
 last_view TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(payout_id) REFERENCES disaster_emergency_relief_payouts(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS disaster_shelter_reversals (
 payout_id BIGINT UNSIGNED PRIMARY KEY, reference_no VARCHAR(60) UNIQUE NOT NULL,
 amount DECIMAL(15,2) NOT NULL, reason TEXT NOT NULL, authorized_by INT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(payout_id) REFERENCES disaster_emergency_relief_payouts(id),
 FOREIGN KEY(authorized_by) REFERENCES users(id)
) ENGINE=InnoDB;
