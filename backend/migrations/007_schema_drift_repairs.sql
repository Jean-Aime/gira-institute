-- Migration 007 — schema drift repairs found by backend/tools/schema-check.php
--
-- Two migrated endpoints were written against the canonical shape while the
-- live database still had the earlier one:
--
--   * api/admin/students.php and api/manager/orders.php insert notifications as
--     (user_id, type, title, body, link), and the event types they use
--     ('welcome', 'order_approved', 'enrollment_active') are not members of the
--     legacy ENUM. Every such insert failed on a live install.
--
--   * api/student/zoom-classes.php reads and writes zoom_class_students.status
--     for accept/decline, which did not exist, so the screen fataled.
--
-- Additive and idempotent: safe to re-run. No rows are rewritten except the
-- ENUM widening, which keeps every existing value.

ALTER TABLE `notifications`
  ADD COLUMN IF NOT EXISTS `body` VARCHAR(500) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `link` VARCHAR(255) NOT NULL DEFAULT '',
  MODIFY COLUMN `type` VARCHAR(50) NOT NULL DEFAULT 'system';

ALTER TABLE `zoom_class_students`
  ADD COLUMN IF NOT EXISTS `status` ENUM('invited', 'accepted', 'declined') NOT NULL DEFAULT 'invited';

-- Existing participation rows are invitations that were never answered.
UPDATE `zoom_class_students` SET `status` = 'invited' WHERE `status` = '';

-- Migration 002 was written but never applied on this database: the live enum
-- still lacked `pending`, and api/courses/enroll.php inserts exactly that, so
-- the React checkout's enrolment row was truncated to 'active' (or refused on
-- strict mode). Re-stated here so 007 alone brings an install up to date.
ALTER TABLE `enrollments`
  MODIFY COLUMN `status` ENUM('pending', 'active', 'completed', 'cancelled', 'paused') DEFAULT 'active';
