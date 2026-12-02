-- Run in phpMyAdmin if pickup/drop-off and vehicles are empty on /transfer page
-- Safe to run multiple times (uses INSERT where tables are empty)

INSERT INTO `transfer_spots` (`name`, `type`, `city`, `sort_order`, `is_active`, `created_at`, `updated_at`)
SELECT * FROM (
  SELECT 'Suvarnabhumi Airport (BKK)' AS name, 'airport' AS type, 'Bangkok' AS city, 1 AS sort_order, 1 AS is_active, NOW() AS created_at, NOW() AS updated_at
  UNION SELECT 'Don Mueang Airport (DMK)', 'airport', 'Bangkok', 2, 1, NOW(), NOW()
  UNION SELECT 'Pattaya City Center', 'landmark', 'Pattaya', 3, 1, NOW(), NOW()
  UNION SELECT 'Phuket International Airport', 'airport', 'Phuket', 4, 1, NOW(), NOW()
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `transfer_spots` LIMIT 1);

INSERT INTO `transfer_vehicles` (`name`, `vehicle_type`, `capacity`, `luggage_capacity`, `price`, `sort_order`, `is_active`, `created_at`, `updated_at`)
SELECT * FROM (
  SELECT 'Toyota Etios' AS name, 'sedan' AS vehicle_type, 3 AS capacity, 2 AS luggage_capacity, 1200.00 AS price, 1 AS sort_order, 1 AS is_active, NOW() AS created_at, NOW() AS updated_at
  UNION SELECT 'Toyota Innova Crysta', 'muv', 6, 4, 1800.00, 2, 1, NOW(), NOW()
  UNION SELECT 'Toyota Commuter Van', 'van', 12, 8, 3500.00, 3, 1, NOW(), NOW()
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `transfer_vehicles` LIMIT 1);
