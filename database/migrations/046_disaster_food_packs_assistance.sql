-- MSWD Mahayag: Disaster Food Packs uses the existing non-monetary AICS Food module.
-- Idempotent catalog repair; this does not create a duplicate Food Packs service.

INSERT IGNORE INTO beneficiary_categories(name,status)
VALUES ('Disaster-Affected Families/Individuals','active');

UPDATE category_service_types st
JOIN beneficiary_categories c ON c.id=st.category_id
SET st.service_kind='nonmonetary',st.status='active'
WHERE c.name='Disaster-Affected Families/Individuals' AND st.name='Food Packs';

INSERT IGNORE INTO category_service_types(category_id,name,service_kind,status)
SELECT c.id,'Food Packs','nonmonetary','active'
FROM beneficiary_categories c
WHERE c.name='Disaster-Affected Families/Individuals' AND c.status='active';

INSERT IGNORE INTO category_service_requirements(service_type_id,name,is_required,status)
SELECT st.id,r.name,r.is_required,'active'
FROM category_service_types st
JOIN beneficiary_categories c ON c.id=st.category_id
JOIN (
    SELECT 'Valid Identification Document' name,1 is_required UNION ALL
    SELECT 'Barangay or Disaster Certification',1 UNION ALL
    SELECT 'Certificate of Indigency',0 UNION ALL
    SELECT 'DAFAC or Disaster Master List Reference, when available',0 UNION ALL
    SELECT 'Proof of Property or Livelihood Damage, when available',0 UNION ALL
    SELECT 'Authorization Letter for Representative, when applicable',0 UNION ALL
    SELECT 'Representative Valid ID, when applicable',0 UNION ALL
    SELECT 'Other Food Packs Supporting Document',0
) r
WHERE c.name='Disaster-Affected Families/Individuals' AND st.name='Food Packs';
