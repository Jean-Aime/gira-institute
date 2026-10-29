-- Migration 008 — point quizzes.lesson_id at the table the application uses
--
-- `quizzes.lesson_id` was created with a foreign key to the legacy `lessons`
-- table, but every reader and writer of quizzes in this codebase works with
-- `course_lessons`:
--
--   * backend/api/admin/quizzes.php      stores the course_lessons id
--   * backend/api/student/quiz.php       JOIN course_lessons cl ON q.lesson_id = cl.id
--
-- The result was that a quiz could not be attached to content created in the
-- React course builder (the legacy `lessons` table is empty), and inserting the
-- correct id was refused by the constraint.
--
-- Safe on the shipped data (no quiz rows reference the legacy table). Idempotent:
-- the old key is dropped only if present, and the new one added only if absent.

SET @old_fk := (
    SELECT CONSTRAINT_NAME
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'quizzes'
      AND COLUMN_NAME = 'lesson_id'
      AND REFERENCED_TABLE_NAME = 'lessons'
    LIMIT 1
);
SET @sql := IF(@old_fk IS NULL, 'DO 0', CONCAT('ALTER TABLE `quizzes` DROP FOREIGN KEY `', @old_fk, '`'));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @new_fk := (
    SELECT CONSTRAINT_NAME
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'quizzes'
      AND COLUMN_NAME = 'lesson_id'
      AND REFERENCED_TABLE_NAME = 'course_lessons'
    LIMIT 1
);
SET @sql := IF(@new_fk IS NOT NULL, 'DO 0',
    'ALTER TABLE `quizzes` ADD CONSTRAINT `quizzes_lesson_fk` FOREIGN KEY (`lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE CASCADE');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
