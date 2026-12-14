-- MSWD Mahayag: align the official AICS service catalog with the beneficiary portal.
-- Run after 016_aics_medical_assistance_requirements_2026.sql.

UPDATE category_service_types old_service
JOIN beneficiary_categories c ON c.id=old_service.category_id
LEFT JOIN category_service_types target_service
    ON target_service.category_id=old_service.category_id
   AND target_service.name=CASE old_service.name
        WHEN 'Burial Assistance' THEN 'Funeral Assistance'
        WHEN 'Emergency Assistance' THEN 'Material Assistance'
        WHEN 'Financial Assistance' THEN 'Cash Relief Assistance'
      END
SET old_service.name=CASE old_service.name
    WHEN 'Burial Assistance' THEN 'Funeral Assistance'
    WHEN 'Emergency Assistance' THEN 'Material Assistance'
    WHEN 'Financial Assistance' THEN 'Cash Relief Assistance'
    ELSE old_service.name END
WHERE c.name='Assistance to Individuals in Crisis Situation (AICS)'
  AND old_service.name IN ('Burial Assistance','Emergency Assistance','Financial Assistance')
  AND target_service.id IS NULL;

INSERT IGNORE INTO category_service_types (category_id, name, service_kind, status)
SELECT c.id, s.name, s.service_kind, 'active'
FROM beneficiary_categories c
JOIN (
    SELECT 'Medical Assistance' name, 'monetary' service_kind UNION ALL
    SELECT 'Funeral Assistance', 'monetary' UNION ALL
    SELECT 'Transportation Assistance', 'monetary' UNION ALL
    SELECT 'Material Assistance', 'nonmonetary' UNION ALL
    SELECT 'Food Assistance', 'nonmonetary' UNION ALL
    SELECT 'Cash Relief Assistance', 'monetary'
) s ON 1=1
WHERE c.name='Assistance to Individuals in Crisis Situation (AICS)';

UPDATE category_service_types s
JOIN beneficiary_categories c ON c.id=s.category_id
SET s.status=CASE WHEN s.name IN ('Burial Assistance','Emergency Assistance','Financial Assistance') THEN 'inactive' ELSE s.status END,
    s.service_kind=CASE s.name
    WHEN 'Food Assistance' THEN 'nonmonetary'
    WHEN 'Material Assistance' THEN 'nonmonetary'
    ELSE s.service_kind END
WHERE c.name='Assistance to Individuals in Crisis Situation (AICS)'
  AND s.name IN ('Burial Assistance','Emergency Assistance','Financial Assistance','Material Assistance','Food Assistance');

UPDATE category_service_types s
JOIN beneficiary_categories c ON c.id=s.category_id
SET s.status='active'
WHERE c.name='Assistance to Individuals in Crisis Situation (AICS)'
  AND s.name IN ('Medical Assistance','Funeral Assistance','Transportation Assistance','Material Assistance','Food Assistance','Cash Relief Assistance');

UPDATE category_service_types s
JOIN beneficiary_categories c ON c.id=s.category_id
SET s.status='inactive'
WHERE c.name='Assistance to Individuals in Crisis Situation (AICS)'
  AND s.name NOT IN ('Medical Assistance','Funeral Assistance','Transportation Assistance','Material Assistance','Food Assistance','Cash Relief Assistance');
