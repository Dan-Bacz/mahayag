-- MSWD Mahayag: AICS general intake, proof documents, payment details, and requirements.
-- Run after 014_normalize_aics_beneficiary_category.sql.

ALTER TABLE assistance_applications
    ADD COLUMN IF NOT EXISTS crisis_type VARCHAR(120) NULL AFTER service_type_id,
    ADD COLUMN IF NOT EXISTS problem_presented TEXT NULL AFTER purpose,
    ADD COLUMN IF NOT EXISTS household_size SMALLINT UNSIGNED NULL AFTER needs_assessment,
    ADD COLUMN IF NOT EXISTS monthly_household_income DECIMAL(12,2) NULL AFTER household_size,
    ADD COLUMN IF NOT EXISTS source_of_income VARCHAR(180) NULL AFTER monthly_household_income,
    ADD COLUMN IF NOT EXISTS representative_name VARCHAR(180) NULL AFTER source_of_income,
    ADD COLUMN IF NOT EXISTS representative_relationship VARCHAR(120) NULL AFTER representative_name,
    ADD COLUMN IF NOT EXISTS representative_contact VARCHAR(60) NULL AFTER representative_relationship,
    ADD COLUMN IF NOT EXISTS payment_method ENUM('None','GCash','Bank transfer') NOT NULL DEFAULT 'None' AFTER requested_amount,
    ADD COLUMN IF NOT EXISTS gcash_number VARCHAR(30) NULL AFTER payment_method,
    ADD COLUMN IF NOT EXISTS bank_name VARCHAR(120) NULL AFTER gcash_number,
    ADD COLUMN IF NOT EXISTS bank_account_name VARCHAR(180) NULL AFTER bank_name,
    ADD COLUMN IF NOT EXISTS bank_account_number VARCHAR(80) NULL AFTER bank_account_name,
    ADD COLUMN IF NOT EXISTS consent_given TINYINT(1) NOT NULL DEFAULT 0 AFTER bank_account_number,
    ADD INDEX IF NOT EXISTS idx_assistance_application_beneficiary (beneficiary_id);

ALTER TABLE documents
    ADD COLUMN IF NOT EXISTS assistance_application_id BIGINT UNSIGNED NULL AFTER beneficiary_id,
    ADD INDEX IF NOT EXISTS idx_documents_assistance_application (assistance_application_id),
    ADD CONSTRAINT fk_documents_assistance_application FOREIGN KEY (assistance_application_id)
        REFERENCES assistance_applications(id) ON DELETE CASCADE;

INSERT IGNORE INTO category_service_requirements (service_type_id, name, is_required, status)
SELECT s.id, r.name, r.is_required, 'active'
FROM category_service_types s
JOIN beneficiary_categories c ON c.id=s.category_id
JOIN (
    SELECT 'Medical Assistance' service_name, 'Valid government-issued ID' name, 1 is_required UNION ALL
    SELECT 'Medical Assistance', 'Medical certificate, clinical abstract, or discharge summary', 1 UNION ALL
    SELECT 'Medical Assistance', 'Hospital statement of account or billing document', 1 UNION ALL
    SELECT 'Burial Assistance', 'Valid government-issued ID', 1 UNION ALL
    SELECT 'Burial Assistance', 'Death certificate or certification of death', 1 UNION ALL
    SELECT 'Burial Assistance', 'Funeral service quotation, billing, or agreement', 1 UNION ALL
    SELECT 'Educational Assistance', 'Valid government-issued ID', 1 UNION ALL
    SELECT 'Educational Assistance', 'Certificate of enrollment, assessment, or TOR', 1 UNION ALL
    SELECT 'Educational Assistance', 'School ID or other school-issued proof', 1 UNION ALL
    SELECT 'Transportation Assistance', 'Valid government-issued ID', 1 UNION ALL
    SELECT 'Transportation Assistance', 'Supporting proof of the transport-related crisis', 1 UNION ALL
    SELECT 'Food Assistance', 'Valid government-issued ID', 1 UNION ALL
    SELECT 'Food Assistance', 'Barangay certificate of indigency or need', 1 UNION ALL
    SELECT 'Financial Assistance', 'Valid government-issued ID', 1 UNION ALL
    SELECT 'Financial Assistance', 'Barangay certificate of indigency or proof of crisis', 1 UNION ALL
    SELECT 'Emergency Assistance', 'Valid government-issued ID', 1 UNION ALL
    SELECT 'Emergency Assistance', 'Barangay, disaster, or crisis certification', 1
) r ON r.service_name=s.name
WHERE c.name='Assistance to Individuals in Crisis Situation (AICS)';
