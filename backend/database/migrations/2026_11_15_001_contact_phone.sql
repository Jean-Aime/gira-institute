INSERT INTO `platform_settings` (`setting_key`, `setting_value`) VALUES
  ('contact_phone', '+250 788 663 754')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);
