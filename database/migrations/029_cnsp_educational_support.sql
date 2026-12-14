-- MSWD Mahayag: CNSP Educational Support (non-monetary / service support).
-- Run after 028_rename_cnsp_counseling_service.sql.
-- Non-destructive: existing applications and service records are preserved.

INSERT IGNORE INTO category_service_types (category_id, name, service_kind, status)
SELECT c.id, 'Educational Support', 'nonmonetary', 'active'
FROM beneficiary_categories c
WHERE c.name='Children in Need of Special Protection' AND c.status='active';

SET @cnsp_educational_service_id=(SELECT s.id FROM category_service_types s JOIN beneficiary_categories c ON c.id=s.category_id WHERE c.name='Children in Need of Special Protection' AND s.name='Educational Support' LIMIT 1);

INSERT IGNORE INTO category_service_requirements(service_type_id,name,is_required,status)
SELECT @cnsp_educational_service_id,r.name,r.is_required,'active' FROM (
 SELECT 'Certificate of Enrollment' name,0 is_required UNION ALL
 SELECT 'School ID',0 UNION ALL SELECT 'School Report Card',0 UNION ALL
 SELECT 'School Referral Letter',0 UNION ALL SELECT 'Birth Certificate',0 UNION ALL
 SELECT 'Parent/Guardian Valid ID',0 UNION ALL SELECT 'Certificate of Indigency',0 UNION ALL
 SELECT 'Other Supporting Documents',0
) r WHERE @cnsp_educational_service_id IS NOT NULL;

CREATE TABLE IF NOT EXISTS cnsp_educational_support (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 application_id BIGINT UNSIGNED NOT NULL UNIQUE,
 application_for ENUM('Self','Child') NOT NULL DEFAULT 'Self',
 child_full_name VARCHAR(220) NOT NULL,
 child_date_of_birth DATE NULL,
 child_sex VARCHAR(40) NULL,
 child_address TEXT NULL,
 child_barangay VARCHAR(120) NULL,
 parent_guardian_name VARCHAR(220) NULL,
 parent_guardian_relationship VARCHAR(100) NULL,
 safe_contact_no VARCHAR(80) NULL,
 safe_contact_method VARCHAR(100) NULL,
 educational_status VARCHAR(100) NOT NULL,
 school_name VARCHAR(220) NULL,
 school_address TEXT NULL,
 school_type VARCHAR(80) NULL,
 educational_level VARCHAR(120) NULL,
 current_grade_level VARCHAR(80) NULL,
 last_grade_completed VARCHAR(80) NULL,
 school_year VARCHAR(30) NULL,
 learner_reference_no VARCHAR(80) NULL,
 date_last_attended DATE NULL,
 interruption_reason TEXT NULL,
 educational_status_other VARCHAR(180) NULL,
 support_types TEXT NOT NULL,
 service_needs TEXT NULL,
 needs_assessment TEXT NOT NULL,
 reason_for_support TEXT NOT NULL,
 specific_needs TEXT NULL,
 previous_assistance VARCHAR(30) NULL,
 previous_assistance_type VARCHAR(180) NULL,
 previous_assistance_agency VARCHAR(180) NULL,
 previous_assistance_date DATE NULL,
 preferred_assistance_date DATE NULL,
 additional_information TEXT NULL,
 requested_by INT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
 FOREIGN KEY(requested_by) REFERENCES users(id) ON DELETE RESTRICT,
 INDEX idx_cnsp_educational_child(child_full_name,child_date_of_birth),
 INDEX idx_cnsp_educational_status(educational_status)
);

CREATE TABLE IF NOT EXISTS cnsp_educational_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 application_id BIGINT UNSIGNED NOT NULL,
 item_name VARCHAR(180) NOT NULL,
 description TEXT NULL,
 quantity_requested DECIMAL(10,2) NOT NULL DEFAULT 1,
 unit VARCHAR(50) NOT NULL,
 size_specification VARCHAR(100) NULL,
 remarks TEXT NULL,
 approved_quantity DECIMAL(10,2) NULL,
 released_quantity DECIMAL(10,2) NOT NULL DEFAULT 0,
 item_status ENUM('Requested','Approved','Partially Released','Released','Disapproved') NOT NULL DEFAULT 'Requested',
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
 INDEX idx_cnsp_educational_items_application(application_id)
);

CREATE TABLE IF NOT EXISTS cnsp_educational_assessments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 application_id BIGINT UNSIGNED NOT NULL UNIQUE,
 assessment_reference VARCHAR(80) NOT NULL UNIQUE,
 assessment_date DATE NULL,
 assessed_by INT UNSIGNED NULL,
 assessment_method VARCHAR(80) NULL,
 educational_needs TEXT NULL,
 identified_barriers TEXT NULL,
 priority ENUM('Low','Moderate','High','Urgent') NOT NULL DEFAULT 'Moderate',
 recommended_support TEXT NULL,
 recommended_intervention TEXT NULL,
 school_coordination TINYINT(1) NOT NULL DEFAULT 0,
 referral_required TINYINT(1) NOT NULL DEFAULT 0,
 referral_agency VARCHAR(180) NULL,
 proposed_schedule VARCHAR(180) NULL,
 follow_up_date DATE NULL,
 officer_remarks TEXT NULL,
 confidential_notes TEXT NULL,
 recommendation ENUM('Recommend Approval','Request Additional Information','Recommend Disapproval') NULL,
 recommendation_reason TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
 FOREIGN KEY(assessed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS cnsp_educational_releases (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 application_id BIGINT UNSIGNED NOT NULL,
 item_id BIGINT UNSIGNED NULL,
 service_provided VARCHAR(220) NULL,
 service_provider VARCHAR(220) NULL,
 service_date DATE NULL,
 service_location VARCHAR(220) NULL,
 referral_agency VARCHAR(220) NULL,
 referral_status VARCHAR(100) NULL,
 intervention_provided TEXT NULL,
 service_outcome TEXT NULL,
 follow_up_required TINYINT(1) NOT NULL DEFAULT 0,
 follow_up_date DATE NULL,
 item_name VARCHAR(180) NULL,
 approved_quantity DECIMAL(10,2) NULL,
 released_quantity DECIMAL(10,2) NULL,
 unit VARCHAR(50) NULL,
 released_by INT UNSIGNED NULL,
 received_by VARCHAR(220) NULL,
 receiver_relationship VARCHAR(100) NULL,
 acknowledgment TEXT NULL,
 remarks TEXT NULL,
 completion_date DATE NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
 FOREIGN KEY(item_id) REFERENCES cnsp_educational_items(id) ON DELETE SET NULL,
 FOREIGN KEY(released_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_cnsp_educational_releases_application(application_id)
);

CREATE TABLE IF NOT EXISTS cnsp_educational_interventions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 application_id BIGINT UNSIGNED NOT NULL,
 service_provided VARCHAR(220) NOT NULL,
 service_provider VARCHAR(220) NULL,
 service_date DATE NULL,
 service_location VARCHAR(220) NULL,
 referral_agency VARCHAR(220) NULL,
 referral_status VARCHAR(100) NULL,
 intervention_provided TEXT NULL,
 service_outcome TEXT NULL,
 follow_up_required TINYINT(1) NOT NULL DEFAULT 0,
 follow_up_date DATE NULL,
 officer_remarks TEXT NULL,
 completed_at DATETIME NULL,
 recorded_by INT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
 FOREIGN KEY(recorded_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS cnsp_educational_followups (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 application_id BIGINT UNSIGNED NOT NULL,
 follow_up_date DATE NOT NULL,
 recorded_by INT UNSIGNED NULL,
 progress_assessment TEXT NULL,
 continuing_needs TEXT NULL,
 next_intervention TEXT NULL,
 case_status VARCHAR(80) NULL,
 remarks TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
 FOREIGN KEY(recorded_by) REFERENCES users(id) ON DELETE SET NULL
);

ALTER TABLE assistance_applications MODIFY status ENUM('Draft','Pending Approval','For Revision','Approved','Rejected','Scheduled for Release','Released or Service Delivered','Completed','Cancelled','Pending Review','Under Review','Additional Requirements Needed','For Assessment','For Approval','Returned for Reassessment','Disapproved','Awaiting Stock','For Allocation','Partially Allocated','Allocated','For Preparation','Ready for Distribution','Scheduled for Distribution','Partially Distributed','Distributed','Referred to Another Program','For Release','Scheduled for Release','Partially Released','Released','Pending Officer Review','Officer Approved - Pending Admin','Officer Rejected','Admin Approved','Admin Rejected','Pending Confidential Review','Under Confidential Assessment','Additional Information Needed','For Service Approval','For Appointment Scheduling','Appointment Scheduled','Service In Progress','Follow-Up Required','For Follow-up','Referred','Service Completed','Case Closed','Submitted','Pending Administrator Approval','Returned to Officer','Scheduled','Materials Released','Service Ongoing') NOT NULL DEFAULT 'Draft';
