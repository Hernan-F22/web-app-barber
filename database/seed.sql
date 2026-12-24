-- Seed Data: PANGKAS RAMBUT IKIW & PPOB
USE `pangkas_ikiw`;

-- Admin default: username `admin`, password `ikiwadmin123`
-- (WAJIB diganti saat produksi / deploy!)
INSERT INTO `admins` (`username`, `password_hash`, `display_name`)
VALUES ('admin', '$2y$12$vuJjFp0IAAFcQQgWn.amRegw/YYQQOpDLxYYIwGUe7RXJouxTcrlG', 'Admin Ikiw')
ON DUPLICATE KEY UPDATE `password_hash` = VALUES(`password_hash`), `display_name` = VALUES(`display_name`);

-- Reset hanya untuk seed awal jika tabel masih kosong (aman dijalankan ulang)
INSERT INTO `services` (`group_type`, `category`, `service_mode`, `name`, `description`, `price`, `duration_minutes`, `badge`, `is_active`, `sort_order`)
SELECT `group_type`, `category`, `service_mode`, `name`, `description`, `price`, `duration_minutes`, `badge`, `is_active`, `sort_order` FROM (
  -- Paket Pangkas Studio & Home Service
  SELECT 'barber' AS `group_type`, 'Pangkas Studio' AS `category`, 'studio' AS `service_mode`, 'Pangkas Reguler' AS `name`, 'Potong rambut rapi, keramas opsional, tonik & styling ringan.' AS `description`, 20000 AS `price`, 30 AS `duration_minutes`, 'Favorit' AS `badge`, 1 AS `is_active`, 10 AS `sort_order` UNION ALL
  SELECT 'barber', 'Pangkas Studio', 'studio', 'Fade / Skin Fade Premium', 'Gradasi fade presisi dengan clipper & razor detailing.', 30000, 40, 'Terlaris', 1, 20 UNION ALL
  SELECT 'barber', 'Pangkas Studio', 'studio', 'Pangkas + Cukur Jenggot', 'Paket lengkap potong rambut rapi plus trim kumis & jenggot.', 35000, 45, 'Hemat', 1, 30 UNION ALL
  SELECT 'barber', 'Pangkas Anak', 'both', 'Pangkas Anak Ceria', 'Potong rambut ramah anak, sabar, cepat, dan rapi.', 18000, 25, NULL, 1, 40 UNION ALL
  SELECT 'barber', 'Home Service', 'home_service', 'Siap Panggilan Reguler', 'Tukang cukur datang ke rumah/kos (area sekitar gratis ongkir < 2 km).', 35000, 45, 'Praktis', 1, 50 UNION ALL
  SELECT 'barber', 'Home Service', 'home_service', 'Siap Panggilan Paket Lengkap', 'Home service potong fade + rapikan jenggot + pijat bahu singkat.', 50000, 60, 'VIP', 1, 60 UNION ALL

  -- Katalog PPOB
  SELECT 'ppob', 'Pulsa', 'digital', 'Pulsa All Operator 10K', 'Telkomsel, Indosat, XL, Axis, Tri, Smartfren (nominal 10.000).', 12000, NULL, 'Cepat', 1, 110 UNION ALL
  SELECT 'ppob', 'Pulsa', 'digital', 'Pulsa All Operator 25K', 'Isi ulang pulsa cepat semua operator (nominal 25.000).', 27000, NULL, 'Populer', 1, 120 UNION ALL
  SELECT 'ppob', 'Pulsa', 'digital', 'Pulsa All Operator 50K', 'Isi ulang pulsa hemat semua operator (nominal 50.000).', 52000, NULL, NULL, 1, 130 UNION ALL
  SELECT 'ppob', 'Token Listrik', 'digital', 'Token PLN 20.000', 'Kode token listrik prabayar PLN langsung kirim via WA.', 22500, NULL, 'Instan', 1, 210 UNION ALL
  SELECT 'ppob', 'Token Listrik', 'digital', 'Token PLN 50.000', 'Kode token listrik prabayar PLN nominal 50.000.', 52500, NULL, 'Favorit', 1, 220 UNION ALL
  SELECT 'ppob', 'Token Listrik', 'digital', 'Token PLN 100.000', 'Kode token listrik prabayar PLN nominal 100.000.', 102500, NULL, NULL, 1, 230 UNION ALL
  SELECT 'ppob', 'Voucher', 'digital', 'Top Up E-Wallet (DANA / OVO / GoPay)', 'Layanan top up saldo e-wallet mulai 20.000 (biaya admin ringan).', 22000, NULL, 'Praktis', 1, 310 UNION ALL
  SELECT 'ppob', 'Voucher', 'digital', 'Voucher Game (ML / FF / PUBG)', 'Top up diamond/UC cepat cukup masukkan ID + Server game.', 25000, NULL, 'Gamer', 1, 320 UNION ALL
  SELECT 'ppob', 'Tagihan', 'digital', 'Bayar PDAM / BPJS / WiFi', 'Pembayaran tagihan bulanan dengan bukti struk resmi.', 3000, NULL, 'Admin Rp3K', 1, 410 UNION ALL
  SELECT 'ppob', 'Paket Data', 'digital', 'Paket Data Harian / Bulanan', 'Kuota internet all operator menyesuaikan promo terbaru.', 35000, NULL, 'Hemat', 1, 510
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `services` LIMIT 1);

-- Contoh Antrean Booking (hanya jika kosong)
INSERT INTO `bookings` (`booking_code`, `service_id`, `service_name`, `estimated_price`, `customer_name`, `customer_wa`, `service_type`, `address`, `distance_note`, `booking_date`, `booking_time`, `notes`, `status`)
SELECT `booking_code`, `service_id`, `service_name`, `estimated_price`, `customer_name`, `customer_wa`, `service_type`, `address`, `distance_note`, `booking_date`, `booking_time`, `notes`, `status` FROM (
  SELECT 'BK-IKIW-101' AS `booking_code`, 2 AS `service_id`, 'Fade / Skin Fade Premium' AS `service_name`, 30000 AS `estimated_price`, 'Rizky Pratama' AS `customer_name`, '6281234567890' AS `customer_wa`, 'studio' AS `service_type`, NULL AS `address`, NULL AS `distance_note`, CURDATE() AS `booking_date`, '10:30' AS `booking_time`, 'Mid fade rapi, atas jangan terlalu pendek' AS `notes`, 'selesai' AS `status` UNION ALL
  SELECT 'BK-IKIW-102', 5, 'Siap Panggilan Reguler', 35000, 'Budi Santoso', '6281398765432', 'home_service', 'Perumahan Asri Blok B No. 7', '± 1.5 km dari studio', CURDATE(), '14:00', 'Pagar warna hitam', 'dikonfirmasi' UNION ALL
  SELECT 'BK-IKIW-103', 1, 'Pangkas Reguler', 20000, 'Fajar Hidayat', '6285712345678', 'studio', NULL, NULL, CURDATE(), '16:30', 'Potong pendek rapi kerja', 'menunggu'
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `bookings` LIMIT 1);

-- Contoh Riwayat PPOB (hanya jika kosong)
INSERT INTO `ppob_orders` (`order_code`, `service_id`, `category`, `product_name`, `customer_name`, `customer_wa`, `target_number`, `amount`, `admin_fee`, `total_amount`, `notes`, `status`)
SELECT `order_code`, `service_id`, `category`, `product_name`, `customer_name`, `customer_wa`, `target_number`, `amount`, `admin_fee`, `total_amount`, `notes`, `status` FROM (
  SELECT 'PP-IKIW-201' AS `order_code`, 11 AS `service_id`, 'Token Listrik' AS `category`, 'Token PLN 50.000' AS `product_name`, 'Siti Aminah' AS `customer_name`, '6282199887766' AS `customer_wa`, '32145678901' AS `target_number`, 50000 AS `amount`, 2500 AS `admin_fee`, 52500 AS `total_amount`, 'Token dikirim via WA' AS `notes`, 'sukses' AS `status` UNION ALL
  SELECT 'PP-IKIW-202', 8, 'Pulsa', 'Pulsa All Operator 25K', 'Andi Wijaya', '6285233445566', '085233445566', 25000, 2000, 27000, 'Telkomsel', 'diproses' UNION ALL
  SELECT 'PP-IKIW-203', 14, 'Voucher', 'Voucher Game (ML / FF / PUBG)', 'Dimas Putra', '6287711223344', '12345678 (2045)', 23000, 2000, 25000, 'Diamond MLBB', 'menunggu'
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `ppob_orders` LIMIT 1);
