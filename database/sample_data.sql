USE mswd_mahayag;
INSERT INTO staff(staff_no,full_name,position,unit,employment_status) VALUES ('MSWD-SAMPLE-001','Sample MSWD Staff','Social Welfare Officer','MSWD','active');
INSERT INTO users(staff_id,role_id,username,password_hash,full_name) SELECT s.id,r.id,'admin', '$2y$10$REPLACE_WITH_A_PASSWORD_HASH', 'System Administrator' FROM staff s JOIN roles r ON r.name='Administrator' WHERE s.staff_no='MSWD-SAMPLE-001';
INSERT INTO beneficiaries(reference_no,first_name,last_name,sex,barangay,registration_date,status) VALUES ('BEN-SAMPLE-001','Fictional','Beneficiary','Female','Poblacion',CURRENT_DATE(),'active');
-- The password hash above is intentionally a placeholder. Generate a real hash with scripts/create_admin.php.
