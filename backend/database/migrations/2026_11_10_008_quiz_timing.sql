-- Timed assessment sessions. A session is opened when the student starts an
-- attempt and closed on submission, so the server can enforce the quiz's time
-- limit without trusting a browser timer.

CREATE TABLE IF NOT EXISTS `user_quiz_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `attempt_number` int(11) NOT NULL DEFAULT 1,
  `started_at` datetime NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_quiz_sessions_open` (`user_id`,`quiz_id`,`submitted_at`),
  KEY `idx_quiz_sessions_course` (`course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
