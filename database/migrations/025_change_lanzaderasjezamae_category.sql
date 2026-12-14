-- MSWD Mahayag: move the development beneficiary to the official child-protection category.
-- This migration is scoped to the development portal account and preserves all records.
-- Run after 024_aics_official_intake_forms.sql.

START TRANSACTION;

INSERT IGNORE INTO beneficiary_categories (name, status)
VALUES ('Children in Need of Special Protection', 'active');

SET @target_category_id = (
    SELECT id
    FROM beneficiary_categories
    WHERE name = 'Children in Need of Special Protection'
    LIMIT 1
);

SET @account_id = (
    SELECT id
    FROM beneficiary_accounts
    WHERE LOWER(email) = LOWER('lanzaderasjezamae@gmail.com')
    LIMIT 1
);

SET @beneficiary_id = (
    SELECT beneficiary_id
    FROM beneficiary_accounts
    WHERE id = @account_id
    LIMIT 1
);

UPDATE beneficiary_categories
SET status = 'active'
WHERE id = @target_category_id;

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
WHERE beneficiary_account_id = @account_id
  AND @account_id IS NOT NULL
  AND @target_category_id IS NOT NULL;

COMMIT;
