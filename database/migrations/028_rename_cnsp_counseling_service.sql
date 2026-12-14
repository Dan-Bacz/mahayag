-- MSWD Mahayag: rename the active CNSP service to Counseling.
-- The old inactive duplicate is renamed only to keep the service-name unique
-- without deleting historical references.
-- Run after 027_remove_cnsp_duplicate_counseling.sql.

START TRANSACTION;

UPDATE category_service_types s
JOIN beneficiary_categories c ON c.id = s.category_id
SET s.name = 'Counseling (legacy)'
WHERE c.name = 'Children in Need of Special Protection'
  AND s.name = 'Counseling'
  AND s.status = 'inactive';

UPDATE category_service_types s
JOIN beneficiary_categories c ON c.id = s.category_id
SET s.name = 'Counseling',
    s.status = 'active'
WHERE c.name = 'Children in Need of Special Protection'
  AND s.name = 'Counseling Assistance';

COMMIT;
