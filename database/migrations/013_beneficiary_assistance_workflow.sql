-- Adds beneficiary-owned assistance requests and officer-first/admin-final review.
ALTER TABLE assistance_applications
    MODIFY requested_by INT UNSIGNED NULL,
    MODIFY status ENUM('Draft','Pending Approval','Pending Officer Review','For Revision','Approved','Rejected','Officer Approved - Pending Admin','Officer Rejected','Admin Approved','Admin Rejected','Scheduled for Release','Released or Service Delivered','Completed','Cancelled') NOT NULL DEFAULT 'Draft',
    ADD COLUMN beneficiary_account_id BIGINT UNSIGNED NULL AFTER beneficiary_id,
    ADD COLUMN officer_reviewed_by INT UNSIGNED NULL AFTER reviewed_at,
    ADD COLUMN officer_reviewed_at DATETIME NULL AFTER officer_reviewed_by,
    ADD COLUMN officer_remarks TEXT NULL AFTER officer_reviewed_at,
    ADD COLUMN admin_reviewed_by INT UNSIGNED NULL AFTER officer_remarks,
    ADD COLUMN admin_reviewed_at DATETIME NULL AFTER admin_reviewed_by,
    ADD COLUMN admin_remarks TEXT NULL AFTER admin_reviewed_at,
    ADD CONSTRAINT fk_assistance_application_account FOREIGN KEY (beneficiary_account_id) REFERENCES beneficiary_accounts(id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_assistance_application_officer_reviewer FOREIGN KEY (officer_reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_assistance_application_admin_reviewer FOREIGN KEY (admin_reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    ADD INDEX idx_assistance_application_account (beneficiary_account_id),
    ADD INDEX idx_assistance_application_workflow (status, category_id);
