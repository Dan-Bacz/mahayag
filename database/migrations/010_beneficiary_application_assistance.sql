-- Record who completed or assisted with a beneficiary membership application.
-- Run once after 009_beneficiary_birth_details.sql.
ALTER TABLE beneficiaries
    ADD COLUMN application_filled_by VARCHAR(80) NULL AFTER religion,
    ADD COLUMN assister_name VARCHAR(200) NULL AFTER application_filled_by,
    ADD COLUMN assister_relationship VARCHAR(120) NULL AFTER assister_name,
    ADD COLUMN assister_contact VARCHAR(60) NULL AFTER assister_relationship,
    ADD COLUMN assistance_notes TEXT NULL AFTER assister_contact;
