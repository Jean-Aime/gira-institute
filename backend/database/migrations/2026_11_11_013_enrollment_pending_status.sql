-- Enrolment lifecycle. A new enrolment is deliberately created in a 'pending'
-- state until staff confirm the payment, but the enum never contained that
-- value: MySQL stored '' instead, so students and staff saw an unknown status.
-- Additive: existing values are preserved; invalid/empty rows become 'pending'.
UPDATE `enrollments` SET `status` = 'pending' WHERE `status` IS NULL OR `status` = '';
ALTER TABLE `enrollments`
  MODIFY COLUMN `status` enum('pending','active','completed','cancelled','paused') DEFAULT 'pending';
