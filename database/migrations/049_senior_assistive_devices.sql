-- Apply after 048. No stock, device authorizations or staff grants are assumed.
INSERT IGNORE INTO category_service_types(category_id,name,service_kind,status)
SELECT id,'Assistive Devices','nonmonetary','active' FROM beneficiary_categories WHERE name='Senior Citizens';
UPDATE category_service_types s JOIN beneficiary_categories c ON c.id=s.category_id
SET s.service_kind='nonmonetary' WHERE c.name='Senior Citizens' AND s.name='Assistive Devices';
INSERT IGNORE INTO category_service_requirements(service_type_id,name,is_required,status)
SELECT s.id,d.label,0,'active' FROM category_service_types s JOIN beneficiary_categories c ON c.id=s.category_id
CROSS JOIN (SELECT 'Senior Citizen ID' label
 UNION ALL SELECT 'OSCA ID' label
 UNION ALL SELECT 'Other Valid Government-Issued ID' label
 UNION ALL SELECT 'Barangay Certificate of Residency' label
 UNION ALL SELECT 'Barangay Certificate of Indigency (When Required)' label
 UNION ALL SELECT 'Medical Certificate (If Applicable)' label
 UNION ALL SELECT 'Healthcare Professional Recommendation' label
 UNION ALL SELECT 'Rehabilitation Assessment (If Available)' label
 UNION ALL SELECT 'Device Prescription or Specification (When Applicable)' label
 UNION ALL SELECT 'PWD ID (If Available)' label
 UNION ALL SELECT 'Existing Device Assistance Record' label
 UNION ALL SELECT 'Photograph of Damaged Device (Optional)' label
 UNION ALL SELECT 'Authorization Letter for Representative' label
 UNION ALL SELECT 'Representative Valid ID' label
 UNION ALL SELECT 'Other Relevant Supporting Documents' label) d
WHERE c.name='Senior Citizens' AND s.name='Assistive Devices';

-- Private material class. Excluded from general AICS material selection.
INSERT IGNORE INTO material_categories(code,name,status) VALUES('SC_DEVICE','Senior assistive devices','inactive');

CREATE TABLE IF NOT EXISTS senior_device_catalog (
 item_id BIGINT UNSIGNED PRIMARY KEY, family VARCHAR(60) NOT NULL,
 referral BOOLEAN NOT NULL, professional BOOLEAN NOT NULL, fitting BOOLEAN NOT NULL,
 serialized BOOLEAN NOT NULL, low_stock INT UNSIGNED NOT NULL DEFAULT 1,
 enabled BOOLEAN NOT NULL DEFAULT 1, FOREIGN KEY(item_id) REFERENCES material_inventory_items(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS senior_device_assets (
 batch_id BIGINT UNSIGNED PRIMARY KEY, asset_ref VARCHAR(50) NOT NULL UNIQUE,
 serial_no VARCHAR(100) UNIQUE, model VARCHAR(150) NOT NULL, specification VARCHAR(180) NOT NULL,
 device_size VARCHAR(80), warranty DATE, FOREIGN KEY(batch_id) REFERENCES material_inventory_batches(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS senior_assistive_device_applications (
 application_id BIGINT UNSIGNED PRIMARY KEY, submission_key CHAR(32) NOT NULL UNIQUE,
 officer_id INT UNSIGNED, answers LONGTEXT NOT NULL, version_no INT UNSIGNED NOT NULL DEFAULT 0,
 age_years SMALLINT, barangay VARCHAR(150), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(application_id) REFERENCES assistance_applications(id), FOREIGN KEY(officer_id) REFERENCES users(id),
 INDEX(officer_id), INDEX(barangay)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS senior_assistive_device_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL,
 requested_item BIGINT UNSIGNED NOT NULL, item_id BIGINT UNSIGNED NOT NULL, details LONGTEXT NOT NULL,
 requested INT UNSIGNED NOT NULL, recommended INT UNSIGNED, approved INT UNSIGNED,
 reserved INT UNSIGNED NOT NULL DEFAULT 0, released INT UNSIGNED NOT NULL DEFAULT 0,
 stage VARCHAR(60) NOT NULL DEFAULT 'Pending Officer Review', priority VARCHAR(50),
 professional BOOLEAN NOT NULL, fitting BOOLEAN NOT NULL, cleared BOOLEAN NOT NULL DEFAULT 0,
 fitted BOOLEAN NOT NULL DEFAULT 0, specification VARCHAR(180), device_size VARCHAR(80),
 approver INT UNSIGNED, approved_at DATETIME, distributor INT UNSIGNED, batch_id BIGINT UNSIGNED,
 appointment DATETIME, location VARCHAR(180), method VARCHAR(120), instructions TEXT, waiting_since DATETIME,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE(application_id,requested_item), INDEX(stage,waiting_since),
 FOREIGN KEY(application_id) REFERENCES senior_assistive_device_applications(application_id),
 FOREIGN KEY(requested_item) REFERENCES senior_device_catalog(item_id), FOREIGN KEY(item_id) REFERENCES senior_device_catalog(item_id),
 FOREIGN KEY(approver) REFERENCES users(id), FOREIGN KEY(distributor) REFERENCES users(id),
 FOREIGN KEY(batch_id) REFERENCES senior_device_assets(batch_id),
 CHECK(requested>0 AND (approved IS NULL OR reserved+released<=approved))
) ENGINE=InnoDB;
-- Append-only action snapshots including orientation and handover evidence.
CREATE TABLE IF NOT EXISTS senior_device_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, reference_no VARCHAR(50) UNIQUE NOT NULL,
 request_id BIGINT UNSIGNED NOT NULL, actor INT UNSIGNED NULL, action_name VARCHAR(40) NOT NULL,
 stage VARCHAR(60) NOT NULL, details LONGTEXT NOT NULL, batch_id BIGINT UNSIGNED,
 quantity INT UNSIGNED, issue_id BIGINT UNSIGNED, due_date DATE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(request_id) REFERENCES senior_assistive_device_requests(id),
 FOREIGN KEY(actor) REFERENCES users(id), FOREIGN KEY(batch_id) REFERENCES senior_device_assets(batch_id),
 FOREIGN KEY(issue_id) REFERENCES senior_device_events(id), INDEX(action_name,created_at), INDEX(due_date)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS senior_device_access (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id BIGINT UNSIGNED NOT NULL,
 account_id BIGINT UNSIGNED, staff_id INT UNSIGNED, purpose VARCHAR(60) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(application_id) REFERENCES senior_assistive_device_applications(application_id),
 FOREIGN KEY(account_id) REFERENCES beneficiary_accounts(id), FOREIGN KEY(staff_id) REFERENCES users(id)
) ENGINE=InnoDB;
