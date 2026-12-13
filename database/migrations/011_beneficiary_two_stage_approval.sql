-- Adds the two-stage beneficiary membership approval workflow.
ALTER TABLE beneficiary_registration_requests
    MODIFY status ENUM('Draft','Pending Approval','For Revision','Approved','Rejected','Archived','Officer Approved - Pending Admin','Officer Rejected','Admin Approved','Admin Rejected') NOT NULL DEFAULT 'Pending Approval',
    ADD COLUMN officer_reviewed_by INT UNSIGNED NULL AFTER reviewed_at,
    ADD COLUMN officer_reviewed_at DATETIME NULL AFTER officer_reviewed_by,
    ADD COLUMN officer_remarks TEXT NULL AFTER officer_reviewed_at,
    ADD COLUMN admin_reviewed_by INT UNSIGNED NULL AFTER officer_remarks,
    ADD COLUMN admin_reviewed_at DATETIME NULL AFTER admin_reviewed_by,
    ADD COLUMN admin_remarks TEXT NULL AFTER admin_reviewed_at,
    ADD CONSTRAINT fk_beneficiary_request_officer_reviewer FOREIGN KEY (officer_reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_beneficiary_request_admin_reviewer FOREIGN KEY (admin_reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    ADD INDEX idx_beneficiary_request_admin_review (status, admin_reviewed_at);
