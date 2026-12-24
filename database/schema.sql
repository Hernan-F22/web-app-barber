-- Schema Database: PANGKAS RAMBUT IKIW & PPOB
-- Kompatibel MySQL 8+ / MariaDB (XAMPP) dan TiDB Cloud Serverless

CREATE DATABASE IF NOT EXISTS `pangkas_ikiw`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `pangkas_ikiw`;

-- Tabel Admin (untuk login panel admin)
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `display_name` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Pengaturan Toko (buka/tutup, jam slot, dll)
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(60) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Session PHP (agar stabil di serverless Vercel + TiDB Cloud)
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` VARCHAR(128) NOT NULL,
  `data` MEDIUMTEXT NOT NULL,
  `expires_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sessions_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Rate Limit Login
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address` VARCHAR(64) NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `attempted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_ip_time` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Log Aktivitas Admin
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

-- Tabel Layanan (Paket Pangkas & Katalog PPOB)
CREATE TABLE IF NOT EXISTS `services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_type` ENUM('barber', 'ppob') NOT NULL DEFAULT 'barber',
  `category` VARCHAR(60) NOT NULL,
  `service_mode` ENUM('studio', 'home_service', 'both', 'digital') NOT NULL DEFAULT 'both',
  `name` VARCHAR(120) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `price` INT UNSIGNED NOT NULL DEFAULT 0,
  `duration_minutes` INT UNSIGNED DEFAULT NULL,
  `badge` VARCHAR(40) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_services_group_active` (`group_type`, `is_active`),
  KEY `idx_services_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Galeri Model Rambut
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

-- Tabel Testimoni / Rating Pelanggan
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

-- Tabel Booking Pangkas Rambut
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_code` VARCHAR(32) NOT NULL,
  `service_id` INT UNSIGNED DEFAULT NULL,
  `service_name` VARCHAR(120) NOT NULL,
  `estimated_price` INT UNSIGNED NOT NULL DEFAULT 0,
  `shipping_fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `distance_tier` VARCHAR(32) DEFAULT NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `customer_wa` VARCHAR(25) NOT NULL,
  `service_type` ENUM('studio', 'home_service') NOT NULL DEFAULT 'studio',
  `address` TEXT DEFAULT NULL,
  `distance_note` VARCHAR(160) DEFAULT NULL,
  `booking_date` DATE NOT NULL,
  `booking_time` VARCHAR(10) NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` ENUM('menunggu', 'dikonfirmasi', 'proses', 'selesai', 'batal') NOT NULL DEFAULT 'menunggu',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_booking_code` (`booking_code`),
  KEY `idx_bookings_date_status` (`booking_date`, `status`),
  KEY `idx_bookings_service` (`service_id`),
  CONSTRAINT `fk_bookings_service`
    FOREIGN KEY (`service_id`) REFERENCES `services` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Pesanan PPOB
CREATE TABLE IF NOT EXISTS `ppob_orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_code` VARCHAR(32) NOT NULL,
  `service_id` INT UNSIGNED DEFAULT NULL,
  `category` VARCHAR(60) NOT NULL,
  `product_name` VARCHAR(120) NOT NULL,
  `customer_name` VARCHAR(100) DEFAULT NULL,
  `customer_wa` VARCHAR(25) DEFAULT NULL,
  `target_number` VARCHAR(80) NOT NULL,
  `amount` INT UNSIGNED NOT NULL DEFAULT 0,
  `admin_fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_amount` INT UNSIGNED NOT NULL DEFAULT 0,
  `notes` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('menunggu', 'diproses', 'sukses', 'gagal') NOT NULL DEFAULT 'menunggu',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ppob_order_code` (`order_code`),
  KEY `idx_ppob_status_created` (`status`, `created_at`),
  KEY `idx_ppob_service` (`service_id`),
  CONSTRAINT `fk_ppob_service`
    FOREIGN KEY (`service_id`) REFERENCES `services` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
