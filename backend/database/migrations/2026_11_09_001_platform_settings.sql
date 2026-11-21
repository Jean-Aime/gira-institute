-- Platform settings: editable institutional configuration used by the public
-- site, invoices, certificates and portal. Additive change; no existing table
-- is modified.
CREATE TABLE IF NOT EXISTS `platform_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` longtext DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_platform_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `platform_settings` (`setting_key`, `setting_value`) VALUES
  ('institution_name', 'GLOBAL Institute'),
  ('institution_full_name', 'Global Institute of Research & Advisory'),
  ('tagline', 'Research, advisory, and professional education for institutions that need evidence they can act on.'),
  ('contact_email', 'info@gira-institute.rw'),
  ('contact_phone', '+250 000 000 000'),
  ('contact_address', 'Kigali, Rwanda'),
  ('currency', 'RWF'),
  ('mobile_money_details', 'MTN MoMo Pay or Airtel Money. Use your invoice number as the payment reference and send proof to the institute finance office.'),
  ('bank_details', 'Bank of Kigali (BK) — Account details are issued with each invoice. Always quote the invoice number.'),
  ('payment_instructions_note', 'Payments are confirmed manually by institute staff, usually within one working day.'),
  ('certificate_prefix', 'GIRA-CERT'),
  ('certificate_signatory', 'Founder & Managing Director'),
  ('about_mission', 'To advance evidence-informed decision making through rigorous research, practical advisory services and professional education.'),
  ('about_vision', 'To be a leading regional institute for research, advisory and professional learning.'),
  ('about_values', 'Integrity, Rigour, Relevance, Partnership, Excellence'),
  ('social_linkedin', ''),
  ('social_facebook', ''),
  ('social_instagram', ''),
  ('social_x', ''),
  ('analytics_enabled', '1')
ON DUPLICATE KEY UPDATE `setting_key` = VALUES(`setting_key`);
