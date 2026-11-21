INSERT INTO `platform_settings` (`setting_key`, `setting_value`) VALUES
  ('social_youtube', 'https://www.youtube.com/@globalinstitute250'),
  ('social_linkedin', 'https://www.linkedin.com/in/gira-institute-4bb9513ba/'),
  ('social_x', 'https://x.com/Girainstitute1'),
  ('social_instagram', 'https://www.instagram.com/global_institute__/'),
  ('social_facebook', 'https://www.facebook.com/girasporttv/')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);
