-- Move only the development beneficiary to Disaster-Affected Families/Individuals.
-- Non-destructive: preserves all beneficiary, registration, and assistance records.
-- Run after 041_cicl_car_psychosocial_support.sql.
START TRANSACTION;

INSERT IGNORE INTO beneficiary_categories (name, status)
VALUES ('Disaster-Affected Families/Individuals', 'active');

SET @target_category_id = (
    SELECT id FROM beneficiary_categories
    WHERE name = 'Disaster-Affected Families/Individuals'
    LIMIT 1
);
SET @account_id = (
    SELECT id FROM beneficiary_accounts
    WHERE LOWER(email) = LOWER('lanzaderasjezamae@gmail.com')
    LIMIT 1
);
SET @beneficiary_id = (
    SELECT beneficiary_id FROM beneficiary_accounts
    WHERE id = @account_id
    LIMIT 1
);

UPDATE beneficiaries
SET category_id = @target_category_id,
    updated_at = CURRENT_TIMESTAMP
WHERE id = @beneficiary_id
  AND @beneficiary_id IS NOT NULL
  AND @target_category_id IS NOT NULL;

UPDATE beneficiary_registration_requests
SET category_id = @target_category_id
WHERE applicant_account_id = @account_id
  AND @account_id IS NOT NULL
  AND @target_category_id IS NOT NULL;

UPDATE assistance_applications
SET category_id = @target_category_id
WHERE (beneficiary_account_id = @account_id OR beneficiary_id = @beneficiary_id)
  AND (@account_id IS NOT NULL OR @beneficiary_id IS NOT NULL)
  AND @target_category_id IS NOT NULL;

COMMIT;
