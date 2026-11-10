-- The current curriculum uses course_chapters/course_lessons, while the legacy
-- quiz table referenced `lessons`. Add an additive link so quizzes can be
-- attached to either lesson model without altering existing rows.
ALTER TABLE `quizzes`
  MODIFY COLUMN `lesson_id` int(11) DEFAULT NULL;

ALTER TABLE `quizzes`
  ADD COLUMN IF NOT EXISTS `course_lesson_id` int(11) DEFAULT NULL AFTER `lesson_id`,
  ADD KEY IF NOT EXISTS `idx_quizzes_course_lesson` (`course_lesson_id`);

ALTER TABLE `quizzes`
  DROP FOREIGN KEY IF EXISTS `fk_quizzes_course_lesson`;

ALTER TABLE `quizzes`
  ADD CONSTRAINT `fk_quizzes_course_lesson`
  FOREIGN KEY (`course_lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE CASCADE;
