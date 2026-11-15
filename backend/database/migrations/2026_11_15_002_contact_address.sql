INSERT INTO `platform_settings` (`setting_key`, `setting_value`) VALUES
  ('contact_address', 'KK 554 St, KK 15 Rd, Kigali')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);
