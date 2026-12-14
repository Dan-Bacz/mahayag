-- Normalizes the development beneficiary and any related workflow records to
-- the official category record used by the Programs and Services module.
START TRANSACTION;

SET @canonical_category_id = (SELECT id FROM beneficiary_categories WHERE name = 'Assistance to Individuals in Crisis Situation (AICS)' LIMIT 1);
SET @legacy_category_id = (SELECT id FROM beneficiary_categories WHERE name = 'AICS' LIMIT 1);
SET @account_id = (SELECT id FROM beneficiary_accounts WHERE email = 'lanzaderasjezamae@gmail.com' LIMIT 1);

UPDATE beneficiaries b
JOIN beneficiary_accounts ba ON ba.beneficiary_id = b.id
SET b.category_id = @canonical_category_id
WHERE ba.id = @account_id;

UPDATE beneficiary_registration_requests
SET category_id = @canonical_category_id
WHERE applicant_account_id = @account_id;

UPDATE assistance_applications
SET category_id = @canonical_category_id
WHERE beneficiary_account_id = @account_id;

INSERT INTO category_service_types (category_id, name, service_kind, status, created_by)
SELECT @canonical_category_id, legacy_service.name, legacy_service.service_kind, legacy_service.status, legacy_service.created_by
FROM category_service_types legacy_service
WHERE legacy_service.category_id = @legacy_category_id
  AND NOT EXISTS (
      SELECT 1 FROM category_service_types current_service
      WHERE current_service.category_id = @canonical_category_id
        AND current_service.name = legacy_service.name
  );

INSERT INTO officer_category_assignments (user_id, category_id, is_primary, assigned_by, assigned_at)
SELECT user_id, @canonical_category_id, is_primary, assigned_by, assigned_at
FROM officer_category_assignments
WHERE category_id = @legacy_category_id
  AND unassigned_at IS NULL
  AND NOT EXISTS (
      SELECT 1 FROM officer_category_assignments current_assignment
      WHERE current_assignment.user_id = officer_category_assignments.user_id
        AND current_assignment.category_id = @canonical_category_id
        AND current_assignment.unassigned_at IS NULL
  );

UPDATE officer_category_assignments
SET unassigned_at = CURRENT_TIMESTAMP,
    unassignment_reason = 'Replaced by the official AICS category record.'
WHERE category_id = @legacy_category_id
  AND unassigned_at IS NULL;

UPDATE beneficiary_categories
SET status = 'inactive'
WHERE id = @legacy_category_id;

COMMIT;
