-- A staged import proposal can be several megabytes. MariaDB's
-- max_allowed_packet is often smaller than that single longtext write, which
-- failed with "Got a packet bigger than 'max_allowed_packet' bytes". The
-- proposal is now written to private storage and only its path is kept here;
-- extracted_json remains for rows staged before this change.

ALTER TABLE `course_documents`
  ADD COLUMN IF NOT EXISTS `storage_path` varchar(255) DEFAULT NULL AFTER `extracted_json`;
