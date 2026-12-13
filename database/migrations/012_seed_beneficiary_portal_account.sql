-- Creates the development-only Beneficiary Portal account requested for AICS testing.
-- Run once in the production database after migrations 005 through 011.
START TRANSACTION;

SET @category_id = (SELECT id FROM beneficiary_categories WHERE name IN ('AICS', 'Assistance to Individuals in Crisis Situation (AICS)') ORDER BY id LIMIT 1);
SET @dev_ref = 'BEN-DEV-AICS-001';

INSERT INTO beneficiaries SET
    reference_no = @dev_ref,
    first_name = 'Lanzaderasjezamae',
    last_name = 'Development Beneficiary',
    place_of_birth = 'Mahayag, Zamboanga del Sur',
    nationality = 'Filipino',
    sex = 'Prefer not to say',
    civil_status = 'Single',
    contact_no = '',
    barangay = 'Poblacion',
    purok = '',
    address = 'Mahayag, Zamboanga del Sur',
    occupation = 'Development testing account',
    employment_status = 'Not specified',
    category_id = @category_id,
    registration_date = CURRENT_DATE,
    status = 'active',
    created_by = NULL
ON DUPLICATE KEY UPDATE
    id = LAST_INSERT_ID(id),
    category_id = VALUES(category_id),
    status = 'active',
    updated_at = CURRENT_TIMESTAMP;

SET @beneficiary_id = LAST_INSERT_ID();
SET @beneficiary_id = IF(@beneficiary_id = 0, (SELECT id FROM beneficiaries WHERE reference_no = @dev_ref LIMIT 1), @beneficiary_id);

INSERT INTO beneficiary_accounts (beneficiary_id, email, password_hash, status)
VALUES (@beneficiary_id, 'lanzaderasjezamae@gmail.com', '$2y$10$6nWOage7qEk8EHuKcC0/BOjWE4TvacBPMAftfVcQWBftTfeE9jJo.', 'active')
ON DUPLICATE KEY UPDATE
    id = LAST_INSERT_ID(id),
    beneficiary_id = VALUES(beneficiary_id),
    password_hash = VALUES(password_hash),
    status = 'active';

SET @account_id = LAST_INSERT_ID();
SET @account_id = IF(@account_id = 0, (SELECT id FROM beneficiary_accounts WHERE email = 'lanzaderasjezamae@gmail.com' LIMIT 1), @account_id);
SET @assigned_officer_id = (SELECT oa.user_id FROM officer_category_assignments oa JOIN users u ON u.id = oa.user_id WHERE oa.category_id = @category_id AND oa.unassigned_at IS NULL AND u.status = 'active' ORDER BY oa.is_primary DESC, oa.assigned_at ASC LIMIT 1);
SET @request_id = (SELECT id FROM beneficiary_registration_requests WHERE applicant_account_id = @account_id ORDER BY id DESC LIMIT 1);

INSERT INTO beneficiary_registration_requests (
    beneficiary_id, category_id, submitted_by, applicant_account_id,
    assigned_officer_id, status, submitted_at, reviewed_by, reviewed_at,
    remarks, officer_reviewed_by, officer_reviewed_at, officer_remarks,
    admin_reviewed_by, admin_reviewed_at, admin_remarks
)
SELECT @beneficiary_id, @category_id, NULL, @account_id, @assigned_officer_id,
       'Admin Approved', CURRENT_TIMESTAMP, NULL, CURRENT_TIMESTAMP,
       'Development portal account approved for AICS testing.', @assigned_officer_id,
       CURRENT_TIMESTAMP, 'Development portal fixture approved for testing.', NULL,
       CURRENT_TIMESTAMP, 'Development portal fixture approved for testing.'
WHERE @request_id IS NULL;

SET @request_id = IF(@request_id IS NULL, LAST_INSERT_ID(), @request_id);
UPDATE beneficiary_registration_requests
SET beneficiary_id = @beneficiary_id,
    category_id = @category_id,
    applicant_account_id = @account_id,
    assigned_officer_id = @assigned_officer_id,
    status = 'Admin Approved',
    reviewed_at = CURRENT_TIMESTAMP,
    remarks = 'Development portal account approved for AICS testing.',
    officer_reviewed_by = @assigned_officer_id,
    officer_reviewed_at = CURRENT_TIMESTAMP,
    officer_remarks = 'Development portal fixture approved for testing.',
    admin_reviewed_at = CURRENT_TIMESTAMP,
    admin_remarks = 'Development portal fixture approved for testing.'
WHERE id = @request_id;

COMMIT;
