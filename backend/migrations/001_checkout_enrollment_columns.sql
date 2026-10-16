-- Migration 001 — checkout/enrollment schema columns
--
-- Background: backend/checkout.php previously ran this ALTER TABLE on every page
-- load ("ADD COLUMN IF NOT EXISTS"). That runtime DDL was removed; checkout now
-- verifies these columns exist (SHOW COLUMNS) and logs an actionable error if not.
--
-- Apply once per environment (phpMyAdmin or: mysql gira_elearning < this file).
-- Impact: additive columns only; no data rewritten. Rollback: DROP the three columns.

ALTER TABLE enrollments
  ADD COLUMN IF NOT EXISTS service_id INT NULL,
  ADD COLUMN IF NOT EXISTS order_id INT NULL,
  ADD COLUMN IF NOT EXISTS enrollment_type ENUM('course', 'service') DEFAULT 'course';
