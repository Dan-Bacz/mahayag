-- MSWD Mahayag: category service configuration and documentary requirements.
-- Run after 001_category_approval_foundation.sql and 002_official_category_catalog.sql.

CREATE TABLE IF NOT EXISTS category_service_requirements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    service_type_id INT UNSIGNED NOT NULL,
    name VARCHAR(180) NOT NULL,
    is_required BOOLEAN NOT NULL DEFAULT TRUE,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_service_requirement (service_type_id, name),
    FOREIGN KEY (service_type_id) REFERENCES category_service_types(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

INSERT IGNORE INTO category_service_types (category_id, name, service_kind, status)
SELECT c.id, s.name, s.service_kind, 'active'
FROM beneficiary_categories c
JOIN (
    SELECT 'Assistance to Individuals in Crisis Situation (AICS)' category_name, 'Medical Assistance' name, 'monetary' service_kind UNION ALL
    SELECT 'Assistance to Individuals in Crisis Situation (AICS)', 'Burial Assistance', 'monetary' UNION ALL
    SELECT 'Assistance to Individuals in Crisis Situation (AICS)', 'Educational Assistance', 'monetary' UNION ALL
    SELECT 'Assistance to Individuals in Crisis Situation (AICS)', 'Transportation Assistance', 'monetary' UNION ALL
    SELECT 'Assistance to Individuals in Crisis Situation (AICS)', 'Food Assistance', 'monetary' UNION ALL
    SELECT 'Assistance to Individuals in Crisis Situation (AICS)', 'Financial Assistance', 'monetary' UNION ALL
    SELECT 'Assistance to Individuals in Crisis Situation (AICS)', 'Emergency Assistance', 'monetary' UNION ALL
    SELECT 'CICL/CAR', 'Counseling', 'nonmonetary' UNION ALL
    SELECT 'CICL/CAR', 'Psychosocial Support', 'nonmonetary' UNION ALL
    SELECT 'CICL/CAR', 'Family Intervention', 'nonmonetary' UNION ALL
    SELECT 'CICL/CAR', 'Legal Referral', 'nonmonetary' UNION ALL
    SELECT 'CICL/CAR', 'Educational Reintegration', 'nonmonetary' UNION ALL
    SELECT 'CICL/CAR', 'Case Monitoring', 'nonmonetary' UNION ALL
    SELECT 'Children in Need of Special Protection', 'Protective Services', 'nonmonetary' UNION ALL
    SELECT 'Children in Need of Special Protection', 'Counseling', 'nonmonetary' UNION ALL
    SELECT 'Children in Need of Special Protection', 'Temporary Shelter', 'nonmonetary' UNION ALL
    SELECT 'Children in Need of Special Protection', 'Medical Referral', 'nonmonetary' UNION ALL
    SELECT 'Children in Need of Special Protection', 'Educational Support', 'nonmonetary' UNION ALL
    SELECT 'Children in Need of Special Protection', 'Family Intervention', 'nonmonetary' UNION ALL
    SELECT 'Disaster-Affected Families/Individuals', 'Food Packs', 'nonmonetary' UNION ALL
    SELECT 'Disaster-Affected Families/Individuals', 'Emergency Relief Assistance', 'monetary' UNION ALL
    SELECT 'Disaster-Affected Families/Individuals', 'Temporary Shelter', 'nonmonetary' UNION ALL
    SELECT 'Disaster-Affected Families/Individuals', 'Clothing and Hygiene Kits', 'nonmonetary' UNION ALL
    SELECT 'Disaster-Affected Families/Individuals', 'Shelter Assistance', 'monetary' UNION ALL
    SELECT 'Senior Citizens', 'Social Pension Assessment and Referral', 'nonmonetary' UNION ALL
    SELECT 'Senior Citizens', 'Medical Assistance', 'monetary' UNION ALL
    SELECT 'Senior Citizens', 'Food Assistance', 'monetary' UNION ALL
    SELECT 'Senior Citizens', 'Assistive Devices', 'nonmonetary' UNION ALL
    SELECT 'Senior Citizens', 'Home Visitation', 'nonmonetary' UNION ALL
    SELECT 'Solo Parents', 'Financial Assistance', 'monetary' UNION ALL
    SELECT 'Solo Parents', 'Educational Assistance', 'monetary' UNION ALL
    SELECT 'Solo Parents', 'Livelihood Referral', 'nonmonetary' UNION ALL
    SELECT 'Solo Parents', 'Parenting Support', 'nonmonetary' UNION ALL
    SELECT 'VAWC Victims', 'Protective Services', 'nonmonetary' UNION ALL
    SELECT 'VAWC Victims', 'Counseling', 'nonmonetary' UNION ALL
    SELECT 'VAWC Victims', 'Temporary Shelter', 'nonmonetary' UNION ALL
    SELECT 'VAWC Victims', 'Legal Referral', 'nonmonetary' UNION ALL
    SELECT 'Women Especially in Difficult Circumstances', 'Financial Assistance', 'monetary' UNION ALL
    SELECT 'Women Especially in Difficult Circumstances', 'Counseling', 'nonmonetary' UNION ALL
    SELECT 'Women Especially in Difficult Circumstances', 'Livelihood Support', 'nonmonetary' UNION ALL
    SELECT 'Women Especially in Difficult Circumstances', 'Skills Training Referral', 'nonmonetary' UNION ALL
    SELECT 'Women Especially in Difficult Circumstances', 'Temporary Shelter', 'nonmonetary'
) s ON s.category_name = c.name
WHERE c.status = 'active';
