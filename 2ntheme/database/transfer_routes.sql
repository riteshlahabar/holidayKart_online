-- HolidayKart — Transfer routes (listing paths & admin prices)
-- Prerequisites: transfer_spots and transfer_bookings must already exist (run transfer_tables.sql first)
-- Run in phpMyAdmin: select your database, then paste and execute

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------------
-- 1) New table: transfer_routes
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `transfer_routes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `duration` varchar(255) DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `image` varchar(255) DEFAULT NULL,
  `pickup_spot_id` bigint unsigned DEFAULT NULL,
  `dropoff_spot_id` bigint unsigned DEFAULT NULL,
  `pickup_label` varchar(255) DEFAULT NULL,
  `dropoff_label` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transfer_routes_slug_unique` (`slug`),
  KEY `transfer_routes_pickup_spot_id_foreign` (`pickup_spot_id`),
  KEY `transfer_routes_dropoff_spot_id_foreign` (`dropoff_spot_id`),
  CONSTRAINT `transfer_routes_pickup_spot_id_foreign` FOREIGN KEY (`pickup_spot_id`) REFERENCES `transfer_spots` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transfer_routes_dropoff_spot_id_foreign` FOREIGN KEY (`dropoff_spot_id`) REFERENCES `transfer_spots` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2) Add columns to transfer_bookings (skip any line that errors "Duplicate column")
-- ---------------------------------------------------------------------------
ALTER TABLE `transfer_bookings`
  ADD COLUMN `transfer_route_id` bigint unsigned DEFAULT NULL AFTER `booking_ref`;

ALTER TABLE `transfer_bookings`
  ADD COLUMN `quoted_price` decimal(12,2) DEFAULT NULL AFTER `transfer_route_id`;

ALTER TABLE `transfer_bookings`
  ADD KEY `transfer_bookings_transfer_route_id_foreign` (`transfer_route_id`);

ALTER TABLE `transfer_bookings`
  ADD CONSTRAINT `transfer_bookings_transfer_route_id_foreign`
  FOREIGN KEY (`transfer_route_id`) REFERENCES `transfer_routes` (`id`) ON DELETE SET NULL;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------------
-- 3) Optional sample routes (delete or edit in Admin → Transfer → Routes)
-- ---------------------------------------------------------------------------
INSERT INTO `transfer_routes` (`title`, `slug`, `duration`, `price`, `image`, `pickup_label`, `dropoff_label`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
('Pattaya hotel to Bangkok Hotel transfer', 'pattaya-hotel-bangkok-hotel', '3 HOURS', 1380.00, 'assets/img/home1/tour-package-img1.jpg', 'Pattaya Hotel', 'Bangkok Hotel', 1, 1, NOW(), NOW()),
('Pattaya Hotel to Suvarnabhumi airport transfer', 'pattaya-suvarnabhumi', '3 HOURS', 1150.00, 'assets/img/home1/tour-package-img2.jpg', 'Pattaya Hotel', 'Suvarnabhumi Airport', 2, 1, NOW(), NOW()),
('Suvarnabhumi Airport to Pattaya Hotel Transfer', 'suvarnabhumi-pattaya', '3 HOURS', 1150.00, 'assets/img/home1/tour-package-img3.jpg', 'Suvarnabhumi Airport', 'Pattaya Hotel', 3, 1, NOW(), NOW());

-- Link sample routes to spots if they exist (safe to run; updates 0 rows if spots missing)
UPDATE `transfer_routes` r
INNER JOIN `transfer_spots` p ON p.name LIKE '%Pattaya%'
INNER JOIN `transfer_spots` b ON b.name LIKE '%Suvarnabhumi%'
SET r.pickup_spot_id = p.id, r.dropoff_spot_id = b.id
WHERE r.slug = 'pattaya-suvarnabhumi';

UPDATE `transfer_routes` r
INNER JOIN `transfer_spots` b ON b.name LIKE '%Suvarnabhumi%'
INNER JOIN `transfer_spots` p ON p.name LIKE '%Pattaya%'
SET r.pickup_spot_id = b.id, r.dropoff_spot_id = p.id
WHERE r.slug = 'suvarnabhumi-pattaya';

-- Optional: mark Laravel migration as done
INSERT IGNORE INTO `migrations` (`migration`, `batch`) VALUES
('2026_05_21_100000_create_transfer_routes_table', 1);
