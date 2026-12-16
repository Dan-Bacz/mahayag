-- Hide the disaster clothing/hygiene service from beneficiary assistance choices.
-- Historical applications and their detail records are intentionally preserved.
UPDATE category_service_types
SET status='active'
WHERE name='Clothing and Hygiene Kit';

UPDATE category_service_types
SET status='inactive'
WHERE name='Clothing and Hygiene Kits';
