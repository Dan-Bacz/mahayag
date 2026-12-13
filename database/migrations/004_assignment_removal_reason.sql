-- Records why an administrator ended an officer's category assignment.
-- Existing beneficiary, case, assistance, and document ownership is intentionally unchanged.
ALTER TABLE officer_category_assignments
    ADD COLUMN unassignment_reason TEXT NULL AFTER unassigned_at;
