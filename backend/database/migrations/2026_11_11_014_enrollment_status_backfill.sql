-- Follow-up to 013: the value must be part of the enum BEFORE existing empty
-- rows are rewritten, otherwise MySQL stores the invalid value as '' again.
-- Both statements are idempotent.
ALTER TABLE `enrollments`
  MODIFY COLUMN `status` enum('pending','active','completed','cancelled','paused') DEFAULT 'pending';
UPDATE `enrollments` SET `status` = 'pending' WHERE `status` IS NULL OR `status` = '';
