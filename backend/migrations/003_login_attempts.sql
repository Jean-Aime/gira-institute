-- Migration 003 — login attempt tracking for the brute-force throttle
--
-- backend/includes/login-throttle.php records failed logins here and refuses
-- further attempts from the same email or IP once a threshold is crossed in
-- a 15-minute window. The throttle degrades gracefully if this table is
-- missing, so applying it is a hardening step, not a hard requirement.
--
-- Apply once per environment:
--   mysql gira_elearning < 003_login_attempts.sql

CREATE TABLE IF NOT EXISTS login_attempts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email        VARCHAR(255) NOT NULL,
  ip_address   VARCHAR(45)  NOT NULL,
  attempted_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  success      TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_email_time (email, attempted_at),
  KEY idx_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
