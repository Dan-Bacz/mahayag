-- MSWD Mahayag: keep only the official CNSP Counseling Assistance service card.
-- This is non-destructive; the legacy duplicate remains available in historical
-- records but is hidden from active beneficiary service choices.
-- Run after 026_cnsp_counseling_assistance_module.sql.

UPDATE category_service_types s
JOIN beneficiary_categories c ON c.id = s.category_id
SET s.status = 'inactive'
WHERE c.name = 'Children in Need of Special Protection'
  AND s.name = 'Counseling';
