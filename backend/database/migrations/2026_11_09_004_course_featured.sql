-- Homepage curation: the institution schema had no featured flag for courses
-- (publications already had one). Additive column only.
ALTER TABLE `courses`
  ADD COLUMN IF NOT EXISTS `is_featured` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_active`,
  ADD KEY IF NOT EXISTS `idx_courses_featured` (`is_featured`);

UPDATE `courses` SET `is_featured` = 1 WHERE `id` IN (
  SELECT `id` FROM (
    SELECT `id` FROM `courses` WHERE `is_active` = 1 ORDER BY `created_at` DESC LIMIT 6
  ) AS featured_candidates
);
