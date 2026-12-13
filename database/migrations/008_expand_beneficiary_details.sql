-- Expand beneficiary profile fields for longer civil, occupation, and address details.
-- Run once after 007_normalize_tuboran_barangay.sql.
ALTER TABLE beneficiaries
    MODIFY first_name VARCHAR(150) NOT NULL,
    MODIFY middle_name VARCHAR(150) NULL,
    MODIFY last_name VARCHAR(150) NOT NULL,
    MODIFY father_name VARCHAR(200) NULL,
    MODIFY mother_name VARCHAR(200) NULL,
    MODIFY spouse_name VARCHAR(200) NULL,
    MODIFY suffix VARCHAR(40) NULL,
    MODIFY contact_no VARCHAR(60) NULL,
    MODIFY barangay VARCHAR(150) NULL,
    MODIFY purok VARCHAR(200) NULL,
    MODIFY occupation VARCHAR(255) NULL,
    MODIFY educational_attainment VARCHAR(255) NULL,
    ADD COLUMN employer_business VARCHAR(255) NULL AFTER occupation,
    ADD COLUMN employment_status VARCHAR(80) NULL AFTER employer_business,
    ADD COLUMN occupation_details TEXT NULL AFTER employment_status,
    ADD COLUMN monthly_income DECIMAL(12,2) NULL AFTER occupation_details;
