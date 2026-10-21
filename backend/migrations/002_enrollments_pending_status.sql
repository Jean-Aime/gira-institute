-- Migration 002 — allow `pending` on enrollments.status
--
-- The React checkout (backend/api/courses/enroll.php) inserts an enrolment
-- with status='pending' so the course player stays gated until a manager
-- confirms the manual payment (backend/api/manager/orders.php then flips it
-- to 'active'). The legacy enum only knew active/completed/cancelled/paused,
-- so this member must exist before that flow can work.
--
-- Additive: existing rows keep their values. Rollback: re-run with the
-- original column definition (the extra member simply stays unused if the
-- code is reverted).
--
-- Apply once per environment:
--   mysql gira_elearning < 002_enrollments_pending_status.sql

ALTER TABLE enrollments
  MODIFY COLUMN status ENUM('pending','active','completed','cancelled','paused') DEFAULT 'active';
