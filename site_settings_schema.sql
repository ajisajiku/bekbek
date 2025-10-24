CREATE TABLE `site_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_name` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_name` (`setting_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Masukkan beberapa nilai default agar tidak kosong
INSERT INTO `site_settings` (`setting_name`, `setting_value`) VALUES
('logo_path', NULL),
('hero_background_url', NULL);
