-- Beneficiary profile fields and current Mahayag barangay catalog.
-- Run once in production after 005_beneficiary_accounts.sql.
ALTER TABLE beneficiaries
    ADD COLUMN father_name VARCHAR(150) NULL AFTER last_name,
    ADD COLUMN mother_name VARCHAR(150) NULL AFTER father_name,
    ADD COLUMN spouse_name VARCHAR(150) NULL AFTER mother_name;

UPDATE barangays SET name='Lower Salug Daku' WHERE name='Lower Landing';
UPDATE barangays SET name='Upper Salug Daku' WHERE name='Upper Landing';

INSERT INTO barangays(name,status) VALUES
    ('Bag-ong Balamban','active'),('Bag-ong Dalaguete','active'),('Boniao','active'),
    ('Delusom','active'),('Diwan','active'),('Guripan','active'),('Kaangayan','active'),
    ('Kabuhi','active'),('Lourmah','active'),('Lower Santo Niño','active'),('Malubo','active'),
    ('Manguiles','active'),('Marabanan','active'),('Panagaan','active'),('Paraiso','active'),
    ('Pedagan','active'),('Poblacion','active'),('Pugwan','active'),('San Isidro','active'),
    ('San Jose','active'),('San Vicente','active'),('Santa Cruz','active'),('Sicpao','active'),
    ('Tuboran','active'),('Tulan','active'),('Tumapic','active'),('Upper Santo Niño','active')
ON DUPLICATE KEY UPDATE status='active';
