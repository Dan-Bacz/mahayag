-- MSWD Mahayag: CICL/CAR Educational Reintegration (non-monetary).
-- Run after 036_cicl_car_counseling.sql.
INSERT IGNORE INTO category_service_types(category_id,name,service_kind,status)
SELECT id,'Educational Reintegration','nonmonetary','active' FROM beneficiary_categories WHERE name='CICL/CAR' AND status='active';
SET @cicl_car_er_service_id=(SELECT s.id FROM category_service_types s JOIN beneficiary_categories c ON c.id=s.category_id WHERE c.name='CICL/CAR' AND s.name='Educational Reintegration' LIMIT 1);
INSERT IGNORE INTO category_service_requirements(service_type_id,name,is_required,status)
SELECT @cicl_car_er_service_id,r.name,0,'active' FROM (
 SELECT 'Child Birth Certificate' name UNION ALL SELECT 'Parent or Guardian Valid ID' UNION ALL SELECT 'Proof of Guardianship' UNION ALL
 SELECT 'Previous School ID' UNION ALL SELECT 'School Report Card (SF9)' UNION ALL SELECT 'Permanent Academic Record (SF10)' UNION ALL
 SELECT 'Certificate of Enrollment' UNION ALL SELECT 'School Transfer Documents' UNION ALL SELECT 'ALS Learning Records' UNION ALL
 SELECT 'School Referral Letter' UNION ALL SELECT 'Barangay Referral Letter' UNION ALL SELECT 'Social Welfare Referral Letter' UNION ALL
 SELECT 'Other Relevant Educational Document'
) r WHERE @cicl_car_er_service_id IS NOT NULL;
CREATE TABLE IF NOT EXISTS cicl_car_educational_reintegration(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL UNIQUE,
 application_for VARCHAR(120) NOT NULL, applicant_name VARCHAR(220) NULL, applicant_relationship VARCHAR(120) NULL,
 applicant_contact VARCHAR(100) NULL, applicant_email VARCHAR(180) NULL, applicant_address TEXT NULL, applicant_barangay VARCHAR(120) NULL,
 safe_contact_method VARCHAR(120) NULL, safe_to_contact VARCHAR(40) NULL, existing_case VARCHAR(40) NULL, existing_case_reference VARCHAR(120) NULL,
 previous_officer VARCHAR(180) NULL, previous_intervention TEXT NULL, child_name VARCHAR(220) NOT NULL, child_preferred_name VARCHAR(160) NULL,
 child_date_of_birth DATE NULL, child_sex VARCHAR(40) NULL, child_address TEXT NULL, child_barangay VARCHAR(120) NULL,
 child_municipality VARCHAR(120) NULL, child_province VARCHAR(120) NULL, living_arrangement VARCHAR(160) NULL, primary_caregiver VARCHAR(220) NULL,
 safe_contact_number VARCHAR(100) NULL, guardian_name VARCHAR(220) NULL, guardian_relationship VARCHAR(120) NULL, guardian_contact VARCHAR(100) NULL,
 guardian_address TEXT NULL, guardian_occupation VARCHAR(160) NULL, guardian_support_availability VARCHAR(120) NULL, guardian_school_coordination VARCHAR(120) NULL,
 guardian_safe_to_contact VARCHAR(40) NULL, educational_status VARCHAR(140) NOT NULL, highest_level VARCHAR(140) NULL, last_grade_completed VARCHAR(100) NULL,
 current_grade_level VARCHAR(100) NULL, previous_school_name VARCHAR(220) NULL, previous_school_address TEXT NULL, previous_school_type VARCHAR(120) NULL,
 last_school_year VARCHAR(40) NULL, date_last_attended DATE NULL, learner_reference_no VARCHAR(100) NULL, academic_performance VARCHAR(120) NULL,
 senior_high_strand VARCHAR(160) NULL, records_available VARCHAR(80) NULL, interruption_reasons TEXT NULL, stopped_schooling_when VARCHAR(100) NULL,
 interruption_explanation TEXT NULL, return_attempt VARCHAR(80) NULL, return_attempt_details TEXT NULL, interested_in_education VARCHAR(100) NULL,
 educational_concerns TEXT NULL, reintegration_requests TEXT NOT NULL, request_other TEXT NULL, preferred_pathway VARCHAR(160) NULL,
 preferred_institution VARCHAR(220) NULL, preferred_location VARCHAR(220) NULL, preferred_level VARCHAR(140) NULL, preferred_school_year VARCHAR(40) NULL,
 preferred_enrollment_date DATE NULL, preferred_schedule VARCHAR(100) NULL, preferred_arrangement VARCHAR(140) NULL, preferred_strand VARCHAR(160) NULL,
 interested_skills TEXT NULL, educational_preferences TEXT NULL, support_needs TEXT NULL, learning_material_access VARCHAR(80) NULL,
 suitable_learning_environment VARCHAR(80) NULL, accessibility_needed VARCHAR(80) NULL, accessibility_requirements TEXT NULL, parent_support VARCHAR(80) NULL,
 expected_mswd_support TEXT NULL, additional_support TEXT NULL, previous_educational_assistance VARCHAR(80) NULL, previous_assistance_details TEXT NULL,
 previous_als VARCHAR(80) NULL, als_details TEXT NULL, existing_intervention VARCHAR(100) NULL, intervention_details TEXT NULL,
 documents_assistance_needed TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE, INDEX idx_cicl_er_child(child_name,child_date_of_birth)
);
CREATE TABLE IF NOT EXISTS cicl_car_educational_assessments(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL UNIQUE, assessment_reference VARCHAR(100) NOT NULL UNIQUE,
 assessed_by INT UNSIGNED NULL, assessment_date DATE NULL, assessment_method VARCHAR(120) NULL, educational_background TEXT NULL,
 interruption_duration VARCHAR(120) NULL, identified_barriers TEXT NULL, available_records TEXT NULL, missing_requirements TEXT NULL,
 child_interests TEXT NULL, strengths_abilities TEXT NULL, family_support TEXT NULL, school_readiness_needs TEXT NULL, psychosocial_needs TEXT NULL,
 accessibility_requirements TEXT NULL, recommended_pathway VARCHAR(180) NULL, recommended_institution VARCHAR(220) NULL, recommended_services TEXT NULL,
 proposed_enrollment_schedule VARCHAR(180) NULL, additional_referral TINYINT(1) NOT NULL DEFAULT 0, referral_details TEXT NULL, monitoring_requirements TEXT NULL,
 priority ENUM('Routine','High Priority','Urgent Professional Review') NOT NULL DEFAULT 'Routine', recommendation VARCHAR(180) NULL, confidential_notes TEXT NULL, officer_remarks TEXT NULL,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE, FOREIGN KEY(assessed_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS cicl_car_educational_reintegration_plans(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL UNIQUE, plan_reference VARCHAR(100) NOT NULL UNIQUE,
 assigned_officer INT UNSIGNED NULL, pathway VARCHAR(180) NULL, objectives TEXT NULL, services TEXT NULL, school_coordination TEXT NULL,
 enrollment_requirements TEXT NULL, target_enrollment_date DATE NULL, review_date DATE NULL, responsible_persons TEXT NULL, expected_outcomes TEXT NULL,
 status VARCHAR(80) NOT NULL DEFAULT 'Draft', confidential_remarks TEXT NULL, FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE, FOREIGN KEY(assigned_officer) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS cicl_car_educational_school_coordination(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL, plan_id BIGINT UNSIGNED NULL, coordination_reference VARCHAR(100) NOT NULL UNIQUE,
 coordination_date DATE NULL, institution VARCHAR(220) NULL, contact_person VARCHAR(180) NULL, purpose TEXT NULL, authorized_information TEXT NULL,
 outcome TEXT NULL, next_action TEXT NULL, follow_up_date DATE NULL, recorded_by INT UNSIGNED NULL, FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE, FOREIGN KEY(plan_id) REFERENCES cicl_car_educational_reintegration_plans(id) ON DELETE SET NULL, FOREIGN KEY(recorded_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS cicl_car_educational_referrals(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL, referral_reference VARCHAR(100) NOT NULL UNIQUE, referral_date DATE NULL,
 referring_officer INT UNSIGNED NULL, receiving_institution VARCHAR(220) NULL, requested_service VARCHAR(180) NULL, authorized_summary TEXT NULL,
 status VARCHAR(100) NOT NULL DEFAULT 'For Coordination', outcome TEXT NULL, follow_up_date DATE NULL, confidential_remarks TEXT NULL,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE, FOREIGN KEY(referring_officer) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS cicl_car_educational_enrollment_records(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL, plan_id BIGINT UNSIGNED NULL, institution VARCHAR(220) NULL,
 enrollment_date DATE NULL, educational_level VARCHAR(140) NULL, grade_or_program VARCHAR(160) NULL, school_year VARCHAR(40) NULL,
 enrollment_status VARCHAR(100) NOT NULL DEFAULT 'For Coordination', confirmation_reference VARCHAR(120) NULL, remarks TEXT NULL,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE, FOREIGN KEY(plan_id) REFERENCES cicl_car_educational_reintegration_plans(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS cicl_car_educational_progress(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL, plan_id BIGINT UNSIGNED NULL, monitoring_date DATE NULL,
 institution VARCHAR(220) NULL, attendance_status VARCHAR(120) NULL, attendance_notes TEXT NULL, academic_progress TEXT NULL, adjustment_progress TEXT NULL,
 continuing_needs TEXT NULL, next_action TEXT NULL, next_review_date DATE NULL, recorded_by INT UNSIGNED NULL,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE, FOREIGN KEY(plan_id) REFERENCES cicl_car_educational_reintegration_plans(id) ON DELETE SET NULL, FOREIGN KEY(recorded_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS cicl_car_educational_evaluations(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL, evaluation_date DATE NULL, educational_progress TEXT NULL,
 attendance_progress TEXT NULL, adjustment_progress TEXT NULL, child_feedback TEXT NULL, caregiver_feedback TEXT NULL, remaining_needs TEXT NULL,
 next_intervention TEXT NULL, outcome VARCHAR(160) NULL, confidential_notes TEXT NULL, recorded_by INT UNSIGNED NULL,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE, FOREIGN KEY(recorded_by) REFERENCES users(id) ON DELETE SET NULL
);
ALTER TABLE assistance_applications MODIFY status ENUM('Draft','Pending Approval','For Revision','Approved','Rejected','Scheduled for Release','Released or Service Delivered','Completed','Cancelled','Pending Review','Under Review','Additional Requirements Needed','For Assessment','For Approval','Returned for Reassessment','Disapproved','Awaiting Stock','For Allocation','Partially Allocated','Allocated','For Preparation','Ready for Distribution','Scheduled for Distribution','Partially Distributed','Distributed','Referred to Another Program','For Release','Partially Released','Released','Pending Officer Review','Officer Approved - Pending Admin','Officer Rejected','Admin Approved','Admin Rejected','Pending Confidential Review','Under Confidential Assessment','Additional Information Needed','For Service Approval','For Appointment Scheduling','Appointment Scheduled','Service In Progress','Follow-Up Required','For Follow-up','Referred','Service Completed','Case Closed','Submitted','Pending Administrator Approval','Returned to Officer','Scheduled','Materials Released','Service Ongoing','Urgent Review Required','Intervention Ongoing','Home Visitation Scheduled','For Evaluation','Closed','Referral Letter Generated','Referral Letter Released','Referred to Healthcare Facility','Awaiting Facility Confirmation','Consultation Completed','Further Referral Required','Officer Assigned','Protective Response Initiated','Intervention Planning','Protective Services Ongoing','Referred to Authorized Agency','Under Monitoring','For Reassessment','For Supervisory Review','Intervention Completed','Reopened','Urgent Shelter Review Required','Emergency Coordination Initiated','Shelter Referral Prepared','Accepted for Admission','Admitted','Under Temporary Care','Extension Under Review','Discharge Planning','Approved for Transition','Discharged','Transferred','Post-Discharge Monitoring','Shelter Service Completed','Monitoring Plan Prepared','Monitoring Scheduled','Under Active Monitoring','For Periodic Evaluation','Monitoring Completed','Under Aftercare','Urgent Professional Review','Counselor Assigned','Counseling Plan Prepared','Counseling Ongoing','Additional Sessions Approved','Counseling Completed','Service Closed','Educational Reintegration Submitted','Educational Assessment','School Coordination','Educational Referral','Enrollment Assistance','Enrollment Confirmed','Attendance Monitoring','Academic Progress Review','Reintegration Evaluation','Educational Service Completed','Aftercare Monitoring') NOT NULL DEFAULT 'Draft';
