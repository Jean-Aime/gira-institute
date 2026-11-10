-- Modern lessons live in course_lessons, while user_progress.lesson_id has a
-- foreign key to the legacy lessons table. Track modern lesson completion in
-- user_section_progress, which only needs its section_type enum extended.
ALTER TABLE `user_section_progress`
  MODIFY COLUMN `section_type` enum('chapter','subheader','lesson') NOT NULL;
