-- Public course addresses use the course name instead of the numeric id, e.g.
-- /courses/academic-scientific-writing. The slug is stored so the address is
-- stable even if the title is later edited, and is resolved in one indexed
-- lookup. Additive: no existing column is changed.
ALTER TABLE `courses` ADD COLUMN `slug` varchar(255) DEFAULT NULL AFTER `title`;

-- Backfill from the current titles (lowercase, non-alphanumerics collapsed to
-- a single dash, no leading/trailing dashes).
UPDATE `courses`
   SET `slug` = TRIM(BOTH '-' FROM LOWER(REGEXP_REPLACE(`title`, '[^A-Za-z0-9]+', '-')));

UPDATE `courses` SET `slug` = CONCAT('course-', `id`) WHERE `slug` IS NULL OR `slug` = '';

-- Titles that slugify identically get a numeric suffix so the address stays unique.
UPDATE `courses` c
  JOIN (SELECT `slug` FROM `courses` GROUP BY `slug` HAVING COUNT(*) > 1) d
    ON d.`slug` = c.`slug`
   SET c.`slug` = CONCAT(c.`slug`, '-', c.`id`);

CREATE UNIQUE INDEX `uq_courses_slug` ON `courses` (`slug`);
