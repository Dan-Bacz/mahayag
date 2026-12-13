-- Add beneficiary birth and related personal details.
-- Run once after 008_expand_beneficiary_details.sql.
ALTER TABLE beneficiaries
    ADD COLUMN place_of_birth VARCHAR(255) NULL AFTER date_of_birth,
    ADD COLUMN nationality VARCHAR(80) NULL AFTER place_of_birth,
    ADD COLUMN religion VARCHAR(120) NULL AFTER nationality;
