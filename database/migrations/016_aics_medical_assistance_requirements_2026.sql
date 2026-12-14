-- MSWD Mahayag: 2026 AICS medical-assistance intake and conditional proofs.
-- Run after 015_aics_assistance_intake_requirements.sql.

ALTER TABLE assistance_applications
    ADD COLUMN IF NOT EXISTS medical_need_type VARCHAR(80) NULL AFTER crisis_type,
    ADD COLUMN IF NOT EXISTS medical_document_date DATE NULL AFTER medical_need_type,
    ADD COLUMN IF NOT EXISTS doctor_name VARCHAR(180) NULL AFTER medical_document_date,
    ADD COLUMN IF NOT EXISTS doctor_license_no VARCHAR(80) NULL AFTER doctor_name,
    ADD COLUMN IF NOT EXISTS provider_name VARCHAR(180) NULL AFTER doctor_license_no,
    ADD COLUMN IF NOT EXISTS philhealth_used ENUM('Yes','No','Not applicable') NULL AFTER provider_name,
    ADD COLUMN IF NOT EXISTS last_assistance_date DATE NULL AFTER philhealth_used;

UPDATE category_service_requirements r
JOIN category_service_types s ON s.id=r.service_type_id
JOIN beneficiary_categories c ON c.id=s.category_id
SET r.is_required=0
WHERE c.name='Assistance to Individuals in Crisis Situation (AICS)'
  AND s.name='Medical Assistance'
  AND r.name='Hospital statement of account or billing document';

INSERT IGNORE INTO category_service_requirements (service_type_id, name, is_required, status)
SELECT s.id, r.name, 0, 'active'
FROM category_service_types s
JOIN beneficiary_categories c ON c.id=s.category_id
JOIN (
    SELECT 'Hospital bill or confinement' service_need, 'Temporary/final hospital bill or signed statement of account' name UNION ALL
    SELECT 'Hospital bill or confinement', 'Certificate of balance or promissory note, if discharged with balance' UNION ALL
    SELECT 'Medicines' , 'Prescription or treatment protocol' UNION ALL
    SELECT 'Medicines' , 'Pharmacy price quotation, when applicable' UNION ALL
    SELECT 'Laboratory or diagnostic tests', 'Laboratory request or doctor''s order' UNION ALL
    SELECT 'Laboratory or diagnostic tests', 'Official laboratory price quotation' UNION ALL
    SELECT 'Implant or assistive device', 'Prescription for implant or assistive device' UNION ALL
    SELECT 'Implant or assistive device', 'Supplier price quotation' UNION ALL
    SELECT 'Dialysis, chemotherapy, therapy, or other special treatment', 'Treatment protocol, prescription, or doctor''s order' UNION ALL
    SELECT 'Dialysis, chemotherapy, therapy, or other special treatment', 'Quotation or PhilHealth certification that coverage was used' UNION ALL
    SELECT 'Dialysis, chemotherapy, therapy, or other special treatment', 'Psychiatrist or psychologist certification, when applicable' UNION ALL
    SELECT 'All medical requests', 'Social Case Study Report or Case Summary for requests of ₱10,000 or more'
) r ON r.service_need IS NOT NULL
WHERE c.name='Assistance to Individuals in Crisis Situation (AICS)'
  AND s.name='Medical Assistance';
