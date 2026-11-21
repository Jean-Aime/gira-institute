-- Intelligent course builder, document import, flexible quiz placement and
-- learning progress. Every change is additive; existing rows keep working.

-- Courses: publishing lifecycle and content versioning.
ALTER TABLE `courses`
  ADD COLUMN IF NOT EXISTS `publish_status` enum('draft','in_progress','review','published','unpublished','archived') NOT NULL DEFAULT 'published' AFTER `is_active`,
  ADD COLUMN IF NOT EXISTS `content_version` int(11) NOT NULL DEFAULT 1 AFTER `publish_status`,
  ADD COLUMN IF NOT EXISTS `published_at` timestamp NULL DEFAULT NULL AFTER `content_version`;

UPDATE `courses` SET `publish_status` = 'unpublished' WHERE `is_active` = 0 AND `publish_status` = 'published';

-- Imported chapters can be long; TEXT (64 KB) is too small for a full
-- chapter of a professional programme.
ALTER TABLE `course_chapters`
  MODIFY COLUMN `content` mediumtext DEFAULT NULL;

ALTER TABLE `course_lessons`
  MODIFY COLUMN `content` mediumtext DEFAULT NULL;

ALTER TABLE `course_subheaders`
  MODIFY COLUMN `content` mediumtext DEFAULT NULL;

-- Chapters: objectives and source-document provenance.
ALTER TABLE `course_chapters`
  ADD COLUMN IF NOT EXISTS `learning_objectives` text DEFAULT NULL AFTER `content`,
  ADD COLUMN IF NOT EXISTS `source_document_id` int(11) DEFAULT NULL AFTER `learning_objectives`,
  ADD COLUMN IF NOT EXISTS `is_published` tinyint(1) NOT NULL DEFAULT 1 AFTER `is_active`;

-- Lessons: explicit ordering, required flag, publication and objectives.
ALTER TABLE `course_lessons`
  ADD COLUMN IF NOT EXISTS `display_order` int(11) NOT NULL DEFAULT 0 AFTER `duration`,
  ADD COLUMN IF NOT EXISTS `is_required` tinyint(1) NOT NULL DEFAULT 1 AFTER `display_order`,
  ADD COLUMN IF NOT EXISTS `is_published` tinyint(1) NOT NULL DEFAULT 1 AFTER `is_required`,
  ADD COLUMN IF NOT EXISTS `learning_objectives` text DEFAULT NULL AFTER `is_published`;

UPDATE `course_lessons` SET `display_order` = `id` WHERE `display_order` = 0;

-- Quizzes: course/chapter placement, completion rules, behaviour settings.
ALTER TABLE `quizzes`
  ADD COLUMN IF NOT EXISTS `course_id` int(11) DEFAULT NULL AFTER `course_lesson_id`,
  ADD COLUMN IF NOT EXISTS `chapter_id` int(11) DEFAULT NULL AFTER `course_id`,
  ADD COLUMN IF NOT EXISTS `kind` enum('chapter','final') NOT NULL DEFAULT 'chapter' AFTER `chapter_id`,
  ADD COLUMN IF NOT EXISTS `requirement` enum('optional','chapter','gate','course') NOT NULL DEFAULT 'optional' AFTER `kind`,
  ADD COLUMN IF NOT EXISTS `display_order` int(11) NOT NULL DEFAULT 0 AFTER `requirement`,
  ADD COLUMN IF NOT EXISTS `instructions` text DEFAULT NULL AFTER `description`,
  ADD COLUMN IF NOT EXISTS `randomize_questions` tinyint(1) NOT NULL DEFAULT 0 AFTER `passing_score`,
  ADD COLUMN IF NOT EXISTS `randomize_answers` tinyint(1) NOT NULL DEFAULT 0 AFTER `randomize_questions`,
  ADD COLUMN IF NOT EXISTS `show_results` tinyint(1) NOT NULL DEFAULT 1 AFTER `randomize_answers`,
  ADD COLUMN IF NOT EXISTS `is_published` tinyint(1) NOT NULL DEFAULT 1 AFTER `is_active`,
  ADD KEY IF NOT EXISTS `idx_quizzes_course` (`course_id`),
  ADD KEY IF NOT EXISTS `idx_quizzes_chapter` (`chapter_id`);

UPDATE `quizzes` q
  JOIN `course_lessons` cl ON cl.id = q.course_lesson_id
  JOIN `course_chapters` cc ON cc.id = cl.chapter_id
  SET q.course_id = cc.course_id
  WHERE q.course_id IS NULL;

UPDATE `quizzes` q
  JOIN `lessons` l ON l.id = q.lesson_id
  JOIN `chapters` ch ON ch.id = l.chapter_id
  SET q.course_id = ch.course_id
  WHERE q.course_id IS NULL;

ALTER TABLE `quizzes`
  DROP FOREIGN KEY IF EXISTS `fk_quizzes_chapter`;

ALTER TABLE `quizzes`
  ADD CONSTRAINT `fk_quizzes_chapter`
  FOREIGN KEY (`chapter_id`) REFERENCES `course_chapters` (`id`) ON DELETE CASCADE;

-- Attempts: authoritative course/chapter context, submitted answers, review state.
ALTER TABLE `user_quiz_attempts`
  ADD COLUMN IF NOT EXISTS `course_id` int(11) DEFAULT NULL AFTER `quiz_id`,
  ADD COLUMN IF NOT EXISTS `chapter_id` int(11) DEFAULT NULL AFTER `course_id`,
  ADD COLUMN IF NOT EXISTS `percentage` decimal(5,2) DEFAULT 0.00 AFTER `max_score`,
  ADD COLUMN IF NOT EXISTS `answers` longtext DEFAULT NULL AFTER `percentage`,
  ADD COLUMN IF NOT EXISTS `status` enum('graded','pending_review') NOT NULL DEFAULT 'graded' AFTER `passed`,
  ADD COLUMN IF NOT EXISTS `feedback` text DEFAULT NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `reviewed_by` int(11) DEFAULT NULL AFTER `feedback`,
  ADD COLUMN IF NOT EXISTS `reviewed_at` timestamp NULL DEFAULT NULL AFTER `reviewed_by`,
  ADD KEY IF NOT EXISTS `idx_attempts_course_user` (`course_id`, `user_id`);

UPDATE `user_quiz_attempts` a
  JOIN `quizzes` q ON q.id = a.quiz_id
  SET a.course_id = q.course_id,
      a.percentage = CASE WHEN a.max_score > 0 THEN ROUND((a.score / a.max_score) * 100, 2) ELSE 0 END
  WHERE a.course_id IS NULL;

-- Enrollments: resume position and last activity.
ALTER TABLE `enrollments`
  ADD COLUMN IF NOT EXISTS `last_lesson_id` int(11) DEFAULT NULL AFTER `current_lesson_id`,
  ADD COLUMN IF NOT EXISTS `last_section_type` enum('lesson','chapter','quiz') DEFAULT NULL AFTER `last_lesson_id`,
  ADD COLUMN IF NOT EXISTS `last_section_id` int(11) DEFAULT NULL AFTER `last_section_type`,
  ADD COLUMN IF NOT EXISTS `last_activity_at` timestamp NULL DEFAULT NULL AFTER `last_section_id`;

-- Source documents kept with the course. Extraction is staged here until an
-- administrator confirms the generated structure.
CREATE TABLE IF NOT EXISTS `course_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `chapter_id` int(11) DEFAULT NULL,
  `uploaded_file_id` int(11) DEFAULT NULL,
  `original_name` varchar(255) NOT NULL,
  `format` varchar(16) NOT NULL DEFAULT 'pdf',
  `file_size` bigint(20) unsigned NOT NULL DEFAULT 0,
  `status` enum('processing','processed','confirmed','failed','discarded') NOT NULL DEFAULT 'processing',
  `import_mode` enum('whole','chapter') NOT NULL DEFAULT 'chapter',
  `extracted_json` longtext DEFAULT NULL,
  `warnings_json` text DEFAULT NULL,
  `detected_chapters` int(11) NOT NULL DEFAULT 0,
  `imported_chapter_ids` text DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_course_documents_course` (`course_id`, `status`),
  CONSTRAINT `fk_course_documents_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_course_documents_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `course_chapters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_course_documents_file` FOREIGN KEY (`uploaded_file_id`) REFERENCES `uploaded_files` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_course_documents_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Learning materials attached to a course, chapter or lesson.
CREATE TABLE IF NOT EXISTS `course_resources` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `chapter_id` int(11) DEFAULT NULL,
  `lesson_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `resource_type` enum('document','video','link') NOT NULL DEFAULT 'document',
  `file_id` int(11) DEFAULT NULL,
  `external_url` varchar(500) DEFAULT NULL,
  `is_downloadable` tinyint(1) NOT NULL DEFAULT 1,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_course_resources_course` (`course_id`),
  KEY `idx_course_resources_lesson` (`lesson_id`),
  CONSTRAINT `fk_course_resources_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_course_resources_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `course_chapters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_course_resources_lesson` FOREIGN KEY (`lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_course_resources_file` FOREIGN KEY (`file_id`) REFERENCES `uploaded_files` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_course_resources_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Chapter completion is derived from required lessons and required quizzes; the
-- row records when the requirement was satisfied.
CREATE TABLE IF NOT EXISTS `user_chapter_progress` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `chapter_id` int(11) NOT NULL,
  `is_completed` tinyint(1) NOT NULL DEFAULT 0,
  `completed_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_chapter_progress` (`user_id`, `chapter_id`),
  KEY `idx_user_chapter_course` (`course_id`, `user_id`),
  CONSTRAINT `fk_user_chapter_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_user_chapter_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
