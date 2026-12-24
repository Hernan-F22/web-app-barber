-- Migration tambahan untuk database lokal yang sudah terlanjur dibuat sebelum v2
USE `pangkas_ikiw`;

-- Pastikan tabel baru ada
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(60) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
  `id` VARCHAR(128) NOT NULL,
  `data` MEDIUMTEXT NOT NULL,
  `expires_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sessions_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address` VARCHAR(64) NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `attempted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_ip_time` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED DEFAULT NULL,
  `admin_username` VARCHAR(60) NOT NULL,
  `action` VARCHAR(80) NOT NULL,
  `detail` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gallery` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(100) NOT NULL,
  `category` VARCHAR(50) NOT NULL DEFAULT 'Fade',
  `description` VARCHAR(220) DEFAULT NULL,
  `image_url` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gallery_active_sort` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `testimonials` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_name` VARCHAR(80) NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `service_type` VARCHAR(40) NOT NULL DEFAULT 'Pangkas Studio',
  `comment` VARCHAR(280) NOT NULL,
  `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_testimonials_approved` (`is_approved`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default settings
INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('store_open', '1'),
  ('closed_note', 'Maaf, saat ini toko sedang tutup sementara atau jadwal penuh. Silakan chat WhatsApp untuk info buka kembali.'),
  ('open_time', '09:00'),
  ('close_time', '21:00'),
  ('slot_interval', '30');

-- Seed default gallery items (jika kosong)
INSERT INTO `gallery` (`title`, `category`, `description`, `image_url`, `is_active`, `sort_order`)
SELECT `title`, `category`, `description`, `image_url`, `is_active`, `sort_order` FROM (
  SELECT 'Mid Skin Fade Rapi' AS `title`, 'Fade' AS `category`, 'Gradasi halus dari samping menuju atas yang natural & maskulin.' AS `description`, NULL AS `image_url`, 1 AS `is_active`, 10 AS `sort_order` UNION ALL
  SELECT 'Classic Taper Cut', 'Taper', 'Potongan bersih untuk kerja & kuliah, rapi di bagian pelipis dan tengkuk.', NULL, 1, 20 UNION ALL
  SELECT 'Crew Cut Modern', 'Short', 'Pendek, sejuk, dan mudah dirawat setiap hari tanpa styling ribet.', NULL, 1, 30 UNION ALL
  SELECT 'Textured Crop / Comma', 'Trendy', 'Gaya anak muda bertekstur dengan pinggiran rapi dan tajam.', NULL, 1, 40
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `gallery` LIMIT 1);

-- Seed default testimonials (jika kosong)
INSERT INTO `testimonials` (`customer_name`, `rating`, `service_type`, `comment`, `is_approved`)
SELECT `customer_name`, `rating`, `service_type`, `comment`, `is_approved` FROM (
  SELECT 'Rizky P.' AS `customer_name`, 5 AS `rating`, 'Pangkas Studio' AS `service_type`, 'Fade-nya rapi banget dan detail. Tempat nyaman, harga juga bersahabat!' AS `comment`, 1 AS `is_approved` UNION ALL
  SELECT 'Budi S.' AS `customer_name`, 5, 'Siap Panggilan', 'Praktis banget bisa panggil ke rumah, datang tepat waktu dan hasil tetap maksimal.', 1 UNION ALL
  SELECT 'Siti A.' AS `customer_name`, 5, 'PPOB', 'Beli token PLN di sini cepat banget masuknya, respon WA ramah dan jelas.', 1
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `testimonials` LIMIT 1);
