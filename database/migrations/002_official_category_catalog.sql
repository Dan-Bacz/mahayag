-- MSWD Mahayag: keep only the eight official office categories active.
-- This migration is intentionally non-destructive: historical records that
-- reference older categories are preserved, while those categories become
-- inactive and no longer appear in active assignment/registration lists.

UPDATE beneficiary_categories
SET name = 'CICL/CAR'
WHERE name LIKE 'CICL/CAR%';

INSERT IGNORE INTO beneficiary_categories (name, status) VALUES
('Assistance to Individuals in Crisis Situation (AICS)', 'active'),
('CICL/CAR', 'active'),
('Children in Need of Special Protection', 'active'),
('Disaster-Affected Families/Individuals', 'active'),
('Senior Citizens', 'active'),
('Solo Parents', 'active'),
('VAWC Victims', 'active'),
('Women Especially in Difficult Circumstances', 'active');

UPDATE beneficiary_categories
SET status = CASE
    WHEN name IN (
        'Assistance to Individuals in Crisis Situation (AICS)',
        'CICL/CAR',
        'Children in Need of Special Protection',
        'Disaster-Affected Families/Individuals',
        'Senior Citizens',
        'Solo Parents',
        'VAWC Victims',
        'Women Especially in Difficult Circumstances'
    ) THEN 'active'
    ELSE 'inactive'
END;
