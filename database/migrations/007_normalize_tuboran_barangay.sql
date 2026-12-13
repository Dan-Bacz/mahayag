-- Normalize the duplicate spelling: Tuboran and Tuburan refer to one barangay.
-- Run once after 006_beneficiary_profile_and_barangays.sql.
UPDATE beneficiaries SET barangay='Tuboran' WHERE barangay='Tuburan';
DELETE FROM barangays WHERE name='Tuburan';
INSERT INTO barangays(name,status) VALUES ('Tuboran','active') ON DUPLICATE KEY UPDATE status='active';
