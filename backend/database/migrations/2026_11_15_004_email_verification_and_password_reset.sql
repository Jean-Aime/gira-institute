SET @email_verified_column_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'email_verified'
);

SET @email_verified_migration_sql = IF(
  @email_verified_column_exists = 0,
  'ALTER TABLE `users` ADD COLUMN `email_verified` TINYINT(1) NOT NULL DEFAULT 1',
  'SELECT 1'
);

PREPARE add_email_verified_column FROM @email_verified_migration_sql;
EXECUTE add_email_verified_column;
DEALLOCATE PREPARE add_email_verified_column;

CREATE TABLE IF NOT EXISTS `auth_email_codes` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `purpose` enum('email_verification','password_reset') NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `consumed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_auth_email_codes_user_purpose` (`user_id`,`purpose`),
  KEY `idx_auth_email_codes_expiry` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `auth_email_code_requests` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `email_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `purpose` enum('email_verification','password_reset') NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_auth_code_requests_email` (`email_hash`,`purpose`,`requested_at`),
  KEY `idx_auth_code_requests_ip` (`ip_address`,`requested_at`),
  KEY `idx_auth_code_requests_time` (`requested_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
