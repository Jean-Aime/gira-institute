-- Columns the application reads/writes but the pre-existing institution schema
-- never had. Additive only: no existing column is dropped or renamed.
--
-- notifications.link  : Notification Centre target route (Notify::user).
-- notifications.body  : short body kept for history (Notify::user).
-- notifications.type  : the enum only allowed order/payment/course/system, so
--                       notifications typed 'general', 'assessment', 'zoom'
--                       or 'support_ticket' failed silently in strict mode.
-- zoom_class_students.status : per-student RSVP state ('invited' until answered).
ALTER TABLE `notifications`
  ADD COLUMN `body` text DEFAULT NULL AFTER `message`,
  ADD COLUMN `link` varchar(500) DEFAULT NULL AFTER `type`;
UPDATE `notifications` SET `type` = 'system' WHERE `type` IS NULL;
ALTER TABLE `notifications`
  MODIFY COLUMN `type` varchar(50) NOT NULL DEFAULT 'system';
ALTER TABLE `zoom_class_students`
  ADD COLUMN `status` enum('invited','accepted','declined') NOT NULL DEFAULT 'invited';
