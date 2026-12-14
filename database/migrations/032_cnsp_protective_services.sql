-- MSWD Mahayag: CNSP Protective Services (confidential, non-monetary).
-- Run after 031_cnsp_medical_referral.sql.

INSERT IGNORE INTO category_service_types(category_id,name,service_kind,status)
SELECT id,'Protective Services','nonmonetary','active'
FROM beneficiary_categories
WHERE name='Children in Need of Special Protection' AND status='active';
SET @cnsp_protective_service_id=(SELECT s.id FROM category_service_types s JOIN beneficiary_categories c ON c.id=s.category_id WHERE c.name='Children in Need of Special Protection' AND s.name='Protective Services' LIMIT 1);
INSERT IGNORE INTO category_service_requirements(service_type_id,name,is_required,status)
SELECT @cnsp_protective_service_id,r.name,0,'active' FROM (
 SELECT 'Child Birth Certificate' name UNION ALL SELECT 'Parent or Guardian Valid ID' UNION ALL
 SELECT 'Proof of Guardianship' UNION ALL SELECT 'Barangay Referral Letter' UNION ALL
 SELECT 'School Referral Letter' UNION ALL SELECT 'Social Welfare Referral Letter' UNION ALL
 SELECT 'Existing Child Protection Referral' UNION ALL SELECT 'Medical Referral Document' UNION ALL
 SELECT 'Other Authorized Supporting Document'
) r WHERE @cnsp_protective_service_id IS NOT NULL;

CREATE TABLE IF NOT EXISTS cnsp_protective_services(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL UNIQUE,
 report_type VARCHAR(80) NOT NULL, applicant_name VARCHAR(220) NULL, applicant_relationship VARCHAR(100) NULL,
 applicant_contact VARCHAR(100) NULL, applicant_email VARCHAR(180) NULL, applicant_address TEXT NULL,
 applicant_barangay VARCHAR(120) NULL, safe_contact_method VARCHAR(120) NULL, safe_contact_schedule VARCHAR(180) NULL,
 safe_to_contact VARCHAR(40) NULL, safe_to_leave_message VARCHAR(40) NULL, private_identity TINYINT(1) NOT NULL DEFAULT 0,
 child_name VARCHAR(220) NULL, child_preferred_name VARCHAR(160) NULL, child_date_of_birth DATE NULL, estimated_age VARCHAR(40) NULL,
 child_sex VARCHAR(40) NULL, child_address TEXT NULL, child_barangay VARCHAR(120) NULL, child_municipality VARCHAR(120) NULL,
 child_province VARCHAR(120) NULL, living_arrangement VARCHAR(160) NULL, educational_status VARCHAR(120) NULL,
 school_name VARCHAR(220) NULL, caregiver_name VARCHAR(220) NULL, safe_child_contact VARCHAR(100) NULL,
 guardian_name VARCHAR(220) NULL, guardian_relationship VARCHAR(100) NULL, guardian_contact VARCHAR(100) NULL,
 guardian_address TEXT NULL, guardian_primary_caregiver VARCHAR(40) NULL, guardian_living_with_child VARCHAR(40) NULL,
 guardian_available_support VARCHAR(40) NULL, guardian_safe_to_contact VARCHAR(40) NULL,
 concerns TEXT NOT NULL, concern_description TEXT NULL, concern_started VARCHAR(100) NULL, concern_ongoing VARCHAR(80) NULL,
 concern_location VARCHAR(120) NULL, previously_reported VARCHAR(40) NULL, previous_agency VARCHAR(220) NULL,
 previous_report_date DATE NULL, previous_reference VARCHAR(120) NULL, previous_assistance TEXT NULL,
 immediate_protection VARCHAR(80) NULL, child_safe_place VARCHAR(80) NULL, immediate_medical_attention VARCHAR(80) NULL,
 trusted_adult VARCHAR(80) NULL, safe_for_mswd_contact VARCHAR(80) NULL, safe_assistance_method VARCHAR(150) NULL,
 requested_services TEXT NOT NULL, reason_for_request TEXT NULL, expected_assistance TEXT NULL, preferred_date DATE NULL,
 preferred_time TIME NULL, accessibility_requirements TEXT NULL, previous_services VARCHAR(80) NULL, previous_service_details TEXT NULL,
 other_agency_support VARCHAR(80) NULL, other_agency_name VARCHAR(220) NULL, other_agency_type VARCHAR(180) NULL,
 other_agency_status VARCHAR(120) NULL, urgent TINYINT(1) NOT NULL DEFAULT 0, confidential_priority TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
 INDEX idx_cnsp_protective_child(child_name,child_date_of_birth), INDEX idx_cnsp_protective_urgent(urgent)
);
CREATE TABLE IF NOT EXISTS cnsp_protection_assessments(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL UNIQUE,
 case_reference VARCHAR(90) NOT NULL UNIQUE, received_at DATETIME NULL, acknowledged_at DATETIME NULL, assessment_date DATE NULL,
 assessed_by INT UNSIGNED NULL, assessment_method VARCHAR(120) NULL, reported_concern TEXT NULL, welfare_assessment TEXT NULL,
 safety_assessment TEXT NULL, family_situation TEXT NULL, caregiver_capacity TEXT NULL, risk_factors TEXT NULL,
 protective_factors TEXT NULL, support_system TEXT NULL, immediate_needs TEXT NULL, recommended_intervention TEXT NULL,
 referral_agency VARCHAR(220) NULL, medical_referral_required TINYINT(1) NOT NULL DEFAULT 0, psychological_referral_required TINYINT(1) NOT NULL DEFAULT 0,
 legal_referral_required TINYINT(1) NOT NULL DEFAULT 0, alternative_care_required TINYINT(1) NOT NULL DEFAULT 0, follow_up_required TINYINT(1) NOT NULL DEFAULT 0,
 priority ENUM('Routine Review','Priority Review','High Priority','Urgent Protective Response') NOT NULL DEFAULT 'Routine Review',
 recommendation VARCHAR(180) NULL, confidential_notes TEXT NULL, officer_remarks TEXT NULL,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE, FOREIGN KEY(assessed_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS cnsp_protection_intervention_plans(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL UNIQUE, plan_reference VARCHAR(90) NOT NULL UNIQUE,
 prepared_by INT UNSIGNED NULL, prepared_date DATE NULL, start_date DATE NULL, target_review_date DATE NULL, identified_needs TEXT NULL,
 objectives TEXT NULL, immediate_support TEXT NULL, short_term_goals TEXT NULL, long_term_goals TEXT NULL, recommended_services TEXT NULL,
 responsible_personnel TEXT NULL, coordinating_agencies TEXT NULL, monitoring_schedule TEXT NULL, expected_outcomes TEXT NULL,
 confidential_notes TEXT NULL, status VARCHAR(80) NOT NULL DEFAULT 'Draft', FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
 FOREIGN KEY(prepared_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS cnsp_protection_interventions(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL, intervention_reference VARCHAR(90) NOT NULL UNIQUE,
 intervention_date DATE NULL, intervention_type VARCHAR(140) NULL, assigned_officer INT UNSIGNED NULL, service_provided TEXT NULL,
 objective TEXT NULL, outcome TEXT NULL, additional_needs TEXT NULL, referral_required TINYINT(1) NOT NULL DEFAULT 0,
 follow_up_required TINYINT(1) NOT NULL DEFAULT 0, next_review_date DATE NULL, confidential_notes TEXT NULL, status VARCHAR(80) NOT NULL DEFAULT 'Planned',
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE, FOREIGN KEY(assigned_officer) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS cnsp_protection_referrals(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL, referral_reference VARCHAR(90) NOT NULL UNIQUE,
 referral_date DATE NULL, referring_officer INT UNSIGNED NULL, receiving_agency VARCHAR(220) NULL, referral_type VARCHAR(140) NULL,
 purpose TEXT NULL, authorized_summary TEXT NULL, information_sharing_authorized TINYINT(1) NOT NULL DEFAULT 0,
 status VARCHAR(100) NOT NULL DEFAULT 'For Coordination', acknowledged_date DATE NULL, outcome TEXT NULL, follow_up_date DATE NULL,
 confidential_remarks TEXT NULL, FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
 FOREIGN KEY(referring_officer) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS cnsp_protection_monitoring(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL, follow_up_date DATE NOT NULL,
 responsible_officer INT UNSIGNED NULL, method VARCHAR(100) NULL, child_progress TEXT NULL, current_needs TEXT NULL,
 goal_progress TEXT NULL, services_received TEXT NULL, remaining_concerns TEXT NULL, additional_intervention TINYINT(1) NOT NULL DEFAULT 0,
 additional_referral TINYINT(1) NOT NULL DEFAULT 0, professional_evaluation TEXT NULL, next_action TEXT NULL, next_monitoring_date DATE NULL,
 progress_indicator VARCHAR(120) NULL, confidential_notes TEXT NULL, FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
 FOREIGN KEY(responsible_officer) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS cnsp_protection_case_closures(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL UNIQUE, completion_date DATE NULL,
 services_rendered TEXT NULL, final_assessment TEXT NULL, remaining_needs TEXT NULL, referral_status TEXT NULL, officer_recommendation TEXT NULL,
 reason_for_closure TEXT NULL, supervisory_review TEXT NULL, closing_officer INT UNSIGNED NULL, closure_date DATE NULL,
 outcome VARCHAR(180) NULL, reopening_justification TEXT NULL, FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
 FOREIGN KEY(closing_officer) REFERENCES users(id) ON DELETE SET NULL
);

ALTER TABLE assistance_applications MODIFY status ENUM('Draft','Pending Approval','For Revision','Approved','Rejected','Scheduled for Release','Released or Service Delivered','Completed','Cancelled','Pending Review','Under Review','Additional Requirements Needed','For Assessment','For Approval','Returned for Reassessment','Disapproved','Awaiting Stock','For Allocation','Partially Allocated','Allocated','For Preparation','Ready for Distribution','Scheduled for Distribution','Partially Distributed','Distributed','Referred to Another Program','For Release','Partially Released','Released','Pending Officer Review','Officer Approved - Pending Admin','Officer Rejected','Admin Approved','Admin Rejected','Pending Confidential Review','Under Confidential Assessment','Additional Information Needed','For Service Approval','For Appointment Scheduling','Appointment Scheduled','Service In Progress','Follow-Up Required','For Follow-up','Referred','Service Completed','Case Closed','Submitted','Pending Administrator Approval','Returned to Officer','Scheduled','Materials Released','Service Ongoing','Urgent Review Required','Intervention Ongoing','Home Visitation Scheduled','For Evaluation','Closed','Referral Letter Generated','Referral Letter Released','Referred to Healthcare Facility','Awaiting Facility Confirmation','Consultation Completed','Further Referral Required','Officer Assigned','Protective Response Initiated','Intervention Planning','Protective Services Ongoing','Referred to Authorized Agency','Under Monitoring','For Reassessment','For Supervisory Review','Intervention Completed','Reopened') NOT NULL DEFAULT 'Draft';
