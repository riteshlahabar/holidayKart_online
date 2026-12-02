-- HolidayKart — Transfer module tables
-- Run in phpMyAdmin (select your database first) or MySQL CLI
-- Safe order: spots & vehicles first, then bookings

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `transfer_bookings`;
DROP TABLE IF EXISTS `transfer_vehicles`;
DROP TABLE IF EXISTS `transfer_spots`;

SET FOREIGN_KEY_CHECKS = 1;

-- Pickup / drop-off predefined spots
CREATE TABLE `transfer_spots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'other',
  `city` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vehicles: type, passenger capacity, luggage, price
CREATE TABLE `transfer_vehicles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `vehicle_type` varchar(255) NOT NULL DEFAULT 'sedan',
  `capacity` smallint unsigned NOT NULL,
  `luggage_capacity` smallint unsigned DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Customer transfer requests (air ticket upload path stored in air_ticket)
CREATE TABLE `transfer_bookings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_ref` varchar(255) NOT NULL,
  `pickup_spot_id` bigint unsigned DEFAULT NULL,
  `dropoff_spot_id` bigint unsigned DEFAULT NULL,
  `pickup_custom` varchar(255) DEFAULT NULL,
  `dropoff_custom` varchar(255) DEFAULT NULL,
  `travel_date` date NOT NULL,
  `pickup_time` varchar(255) DEFAULT NULL,
  `flight_number` varchar(255) DEFAULT NULL,
  `passengers` smallint unsigned NOT NULL DEFAULT 1,
  `vehicle_id` bigint unsigned DEFAULT NULL,
  `vehicle_selection` json DEFAULT NULL,
  `air_ticket` varchar(255) DEFAULT NULL,
  `customer_name` varchar(255) NOT NULL,
  `customer_email` varchar(255) NOT NULL,
  `customer_phone` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transfer_bookings_booking_ref_unique` (`booking_ref`),
  KEY `transfer_bookings_pickup_spot_id_foreign` (`pickup_spot_id`),
  KEY `transfer_bookings_dropoff_spot_id_foreign` (`dropoff_spot_id`),
  KEY `transfer_bookings_vehicle_id_foreign` (`vehicle_id`),
  CONSTRAINT `transfer_bookings_pickup_spot_id_foreign` FOREIGN KEY (`pickup_spot_id`) REFERENCES `transfer_spots` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transfer_bookings_dropoff_spot_id_foreign` FOREIGN KEY (`dropoff_spot_id`) REFERENCES `transfer_spots` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transfer_bookings_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `transfer_vehicles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Optional: mark Laravel migrations as done (skip if you use php artisan migrate instead)
INSERT IGNORE INTO `migrations` (`migration`, `batch`) VALUES
('2026_05_20_120000_create_transfer_tables', 1),
('2026_05_20_130000_add_vehicle_type_to_transfer_vehicles', 1),
('2026_05_20_140000_add_vehicle_selection_to_transfer_bookings', 1);

-- Transfer routes (listing page paths & prices): see database/transfer_routes.sql

-- Optional sample data
INSERT INTO `transfer_spots` (`name`, `type`, `city`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
('Suvarnabhumi Airport (BKK)', 'airport', 'Bangkok', 1, 1, NOW(), NOW()),
('Don Mueang Airport (DMK)', 'airport', 'Bangkok', 2, 1, NOW(), NOW()),
('Pattaya City Center', 'landmark', 'Pattaya', 3, 1, NOW(), NOW()),
('Phuket International Airport', 'airport', 'Phuket', 4, 1, NOW(), NOW());

INSERT INTO `transfer_vehicles` (`name`, `vehicle_type`, `capacity`, `luggage_capacity`, `price`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
('Toyota Etios', 'sedan', 3, 2, 1200.00, 1, 1, NOW(), NOW()),
('Toyota Innova Crysta', 'muv', 6, 4, 1800.00, 2, 1, NOW(), NOW()),
('Toyota Commuter Van', 'van', 12, 8, 3500.00, 3, 1, NOW(), NOW());
