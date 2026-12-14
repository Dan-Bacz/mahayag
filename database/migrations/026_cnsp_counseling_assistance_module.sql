-- MSWD Mahayag: CNSP Counseling Assistance (service support, non-monetary).
-- Run after 025_change_lanzaderasjezamae_category.sql.
-- No cash, inventory, payroll, bank, or electronic-wallet fields are used.

START TRANSACTION;

INSERT IGNORE INTO category_service_types (category_id, name, service_kind, status)
SELECT c.id, 'Counseling Assistance', 'nonmonetary', 'active'
FROM beneficiary_categories c
WHERE c.name = 'Children in Need of Special Protection';

SET @cnsp_service_id = (
    SELECT s.id
    FROM category_service_types s
    JOIN beneficiary_categories c ON c.id = s.category_id
    WHERE c.name = 'Children in Need of Special Protection'
      AND s.name = 'Counseling Assistance'
    LIMIT 1
);

INSERT IGNORE INTO category_service_requirements (service_type_id, name, is_required, status)
SELECT @cnsp_service_id, r.name, r.is_required, 'active'
FROM (
    SELECT 'Applicant identification document, when safe and available' name, 0 is_required UNION ALL
    SELECT 'Child birth certificate or accepted alternative', 0 UNION ALL
    SELECT 'Parent or guardian identification, when appropriate', 0 UNION ALL
    SELECT 'Proof of guardianship, when applicable', 0 UNION ALL
    SELECT 'School referral or authorized agency endorsement, when applicable', 0
) r
WHERE @cnsp_service_id IS NOT NULL;

ALTER TABLE assistance_applications
    MODIFY status ENUM(
        'Draft','Pending Approval','Pending Officer Review','For Revision','Approved','Rejected',
        'Officer Approved - Pending Admin','Officer Rejected','Admin Approved','Admin Rejected',
        'Scheduled for Release','Released or Service Delivered','Completed','Cancelled',
        'Pending Review','Under Review','Additional Requirements Needed','For Assessment','For Approval',
        'Returned for Reassessment','Disapproved','Awaiting Stock','For Allocation','Partially Allocated',
        'Allocated','For Preparation','Ready for Distribution','Scheduled for Distribution',
        'Partially Distributed','Distributed','Referred to Another Program','For Release',
        'Partially Released','Released',
        'Submitted','Pending Confidential Review','Under Confidential Assessment',
        'Additional Information Needed','For Service Approval','For Appointment Scheduling',
        'Appointment Scheduled','Service In Progress','Follow-Up Required','Referred',
        'Service Completed','Case Closed'
    ) NOT NULL DEFAULT 'Draft';

CREATE TABLE IF NOT EXISTS cnsp_counseling_applications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    requester_role VARCHAR(80) NOT NULL,
    child_full_name VARCHAR(220) NOT NULL,
    child_date_of_birth DATE NULL,
    child_age SMALLINT UNSIGNED NULL,
    child_sex VARCHAR(40) NULL,
    child_barangay VARCHAR(120) NULL,
    child_municipality VARCHAR(120) DEFAULT 'Mahayag',
    child_province VARCHAR(160) DEFAULT 'Zamboanga del Sur',
    child_address TEXT NULL,
    child_living_arrangement VARCHAR(120) NULL,
    educational_status VARCHAR(120) NULL,
    school_name VARCHAR(180) NULL,
    grade_level VARCHAR(80) NULL,
    preferred_language VARCHAR(80) NULL,
    accessibility_needs TEXT NULL,
    guardian_name VARCHAR(220) NULL,
    guardian_relationship VARCHAR(100) NULL,
    guardian_contact VARCHAR(80) NULL,
    guardian_address TEXT NULL,
    guardian_occupation VARCHAR(160) NULL,
    guardianship_status VARCHAR(120) NULL,
    preferred_contact_method VARCHAR(80) NULL,
    contact_availability VARCHAR(160) NULL,
    safe_to_contact_guardian VARCHAR(80) NULL,
    presenting_concerns TEXT NOT NULL,
    primary_reason TEXT NOT NULL,
    additional_information TEXT NULL,
    concern_started_on DATE NULL,
    daily_activity_effect TEXT NULL,
    school_effect TEXT NULL,
    previous_support TEXT NULL,
    preferred_support VARCHAR(180) NULL,
    safety_feeling VARCHAR(80) NULL,
    immediate_assistance VARCHAR(80) NULL,
    trusted_adult_available VARCHAR(80) NULL,
    safe_to_contact_applicant VARCHAR(80) NULL,
    safest_contact_method VARCHAR(120) NULL,
    safe_contact_time VARCHAR(120) NULL,
    confidential_priority TINYINT(1) NOT NULL DEFAULT 0,
    preferred_service VARCHAR(160) NULL,
    preferred_appointment_date DATE NULL,
    preferred_appointment_time TIME NULL,
    preferred_location VARCHAR(180) NULL,
    preferred_counselor VARCHAR(180) NULL,
    trusted_accompanying_person VARCHAR(160) NULL,
    appointment_remarks TEXT NULL,
    consent_summary TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    INDEX idx_cnsp_child(child_full_name, child_date_of_birth),
    INDEX idx_cnsp_safety(confidential_priority, safety_feeling)
);

CREATE TABLE IF NOT EXISTS cnsp_counseling_assessments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    assessment_reference VARCHAR(70) NOT NULL UNIQUE,
    assessment_date DATE NULL,
    assessed_by INT UNSIGNED NULL,
    interview_method VARCHAR(100) NULL,
    persons_present TEXT NULL,
    presenting_concerns TEXT NULL,
    verified_circumstances TEXT NULL,
    safety_assessment TEXT NULL,
    family_environment TEXT NULL,
    educational_social_context TEXT NULL,
    support_systems TEXT NULL,
    identified_needs TEXT NULL,
    findings TEXT NULL,
    recommended_service VARCHAR(180) NULL,
    recommended_intervention TEXT NULL,
    recommended_referral TEXT NULL,
    follow_up_requirements TEXT NULL,
    priority VARCHAR(80) NULL,
    confidential_remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (assessed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_cnsp_assessment_officer(assessed_by, assessment_date)
);

CREATE TABLE IF NOT EXISTS cnsp_intervention_plans (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    plan_reference VARCHAR(70) NOT NULL UNIQUE,
    assigned_social_worker INT UNSIGNED NULL,
    assigned_counselor INT UNSIGNED NULL,
    support_needs TEXT NULL,
    objectives TEXT NULL,
    recommended_interventions TEXT NULL,
    expected_outcomes TEXT NULL,
    proposed_sessions SMALLINT UNSIGNED NULL,
    session_frequency VARCHAR(100) NULL,
    target_review_date DATE NULL,
    referral_requirements TEXT NULL,
    status VARCHAR(60) NOT NULL DEFAULT 'Draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_social_worker) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_counselor) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS cnsp_intervention_plan_versions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plan_id BIGINT UNSIGNED NOT NULL,
    version_no INT UNSIGNED NOT NULL,
    snapshot_json LONGTEXT NOT NULL,
    changed_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (plan_id) REFERENCES cnsp_intervention_plans(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uq_cnsp_plan_version(plan_id, version_no)
);

CREATE TABLE IF NOT EXISTS cnsp_counseling_appointments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    appointment_reference VARCHAR(70) NOT NULL UNIQUE,
    assigned_counselor INT UNSIGNED NULL,
    assigned_social_worker INT UNSIGNED NULL,
    service_type VARCHAR(180) NULL,
    appointment_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NULL,
    location VARCHAR(180) NULL,
    delivery_method VARCHAR(120) NULL,
    status ENUM('Pending Scheduling','Scheduled','Confirmed','Rescheduled','Attended','Not Attended','Cancelled','Completed') NOT NULL DEFAULT 'Scheduled',
    safe_notification_method VARCHAR(120) NULL,
    remarks TEXT NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_counselor) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_social_worker) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_cnsp_appointments_schedule(appointment_date, start_time, status)
);

CREATE TABLE IF NOT EXISTS cnsp_counseling_sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    appointment_id BIGINT UNSIGNED NULL,
    session_reference VARCHAR(70) NOT NULL UNIQUE,
    session_number SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    session_date DATE NOT NULL,
    start_time TIME NULL,
    end_time TIME NULL,
    counselor_id INT UNSIGNED NULL,
    service_type VARCHAR(180) NULL,
    objectives TEXT NULL,
    support_provided TEXT NULL,
    professional_observations TEXT NULL,
    progress_assessment TEXT NULL,
    follow_up_recommendations TEXT NULL,
    next_appointment_date DATE NULL,
    completion_status VARCHAR(60) NOT NULL DEFAULT 'Completed',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES cnsp_counseling_appointments(id) ON DELETE SET NULL,
    FOREIGN KEY (counselor_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS cnsp_confidential_session_notes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_id BIGINT UNSIGNED NOT NULL UNIQUE,
    confidential_notes TEXT NOT NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES cnsp_counseling_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS cnsp_counseling_referrals (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    referral_reference VARCHAR(70) NOT NULL UNIQUE,
    referral_date DATE NOT NULL,
    referring_officer INT UNSIGNED NULL,
    receiving_agency VARCHAR(180) NOT NULL,
    receiving_professional VARCHAR(180) NULL,
    purpose TEXT NULL,
    urgency VARCHAR(80) NULL,
    status ENUM('Pending Referral','Referred','Accepted','Appointment Scheduled','Service Received','Follow-Up Required','Completed') NOT NULL DEFAULT 'Pending Referral',
    appointment_details TEXT NULL,
    follow_up_date DATE NULL,
    outcome TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (referring_officer) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS cnsp_follow_up_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    follow_up_date DATE NOT NULL,
    recorded_by INT UNSIGNED NULL,
    progress_assessment TEXT NULL,
    continuing_needs TEXT NULL,
    next_intervention TEXT NULL,
    case_review_date DATE NULL,
    case_status VARCHAR(60) NULL,
    closure_recommendation TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS cnsp_case_status_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    previous_status VARCHAR(80) NULL,
    new_status VARCHAR(80) NOT NULL,
    updated_by INT UNSIGNED NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS cnsp_service_intake_forms (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL UNIQUE,
    intake_reference VARCHAR(70) NOT NULL UNIQUE,
    snapshot_json LONGTEXT NOT NULL,
    verification_token CHAR(64) NOT NULL UNIQUE,
    generated_by INT UNSIGNED NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    revoked_at DATETIME NULL,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE RESTRICT,
    FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS cnsp_service_completion_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    session_id BIGINT UNSIGNED NULL,
    completion_reference VARCHAR(70) NOT NULL UNIQUE,
    service_date DATE NOT NULL,
    service_type VARCHAR(180) NULL,
    counselor_id INT UNSIGNED NULL,
    social_worker_id INT UNSIGNED NULL,
    attendance_status VARCHAR(60) NULL,
    session_duration_minutes SMALLINT UNSIGNED NULL,
    general_outcome TEXT NULL,
    follow_up_required TINYINT(1) NOT NULL DEFAULT 0,
    next_appointment_date DATE NULL,
    confirmed_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (session_id) REFERENCES cnsp_counseling_sessions(id) ON DELETE SET NULL,
    FOREIGN KEY (counselor_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (social_worker_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (confirmed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS cnsp_consent_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    consent_type VARCHAR(80) NOT NULL,
    consent_value VARCHAR(80) NOT NULL,
    recorded_by INT UNSIGNED NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_cnsp_consent(application_id, consent_type)
);

CREATE TABLE IF NOT EXISTS cnsp_access_audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL,
    record_type VARCHAR(80) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45) NULL,
    FOREIGN KEY (application_id) REFERENCES assistance_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_cnsp_access(application_id, created_at)
);

COMMIT;
