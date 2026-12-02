-- HolidayKart sample content (run AFTER holidaykart_full_schema.sql)
-- Import in phpMyAdmin to populate homepage destinations, packages, settings

INSERT INTO `settings` (`key`, `value`, `created_at`, `updated_at`) VALUES
('site_name', 'HolidayKart', NOW(), NOW()),
('contact_email', 'info@holidaykart.com', NOW(), NOW()),
('contact_phone', '+91 98765 43210', NOW(), NOW()),
('contact_address', 'Jaipur, Rajasthan, India', NOW(), NOW()),
('facebook_url', 'https://facebook.com/holidaykart', NOW(), NOW()),
('twitter_url', 'https://twitter.com/holidaykart', NOW(), NOW()),
('instagram_url', 'https://instagram.com/holidaykart', NOW(), NOW()),
('youtube_url', 'https://youtube.com/holidaykart', NOW(), NOW()),
('about_us', 'HolidayKart is your premier partner in exploring the world.', NOW(), NOW())
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `updated_at` = NOW();

INSERT INTO `destinations` (`name`, `slug`, `description`, `country`, `featured_image`, `gallery`, `status`, `created_at`, `updated_at`) VALUES
('Bali', 'bali', 'Bali is a tropical paradise renowned for its beaches and coral reefs.', 'Indonesia', 'assets/img/home1/destination-img1.jpg', '[]', 'published', NOW(), NOW()),
('Maldives', 'maldives', 'The Maldives is famous for overwater bungalows and luxury resorts.', 'Maldives', 'assets/img/home1/destination-img2.jpg', '[]', 'published', NOW(), NOW()),
('Paris', 'paris', 'Paris is a global center for art, fashion, and culture.', 'France', 'assets/img/home1/destination-img3.jpg', '[]', 'published', NOW(), NOW())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `updated_at` = NOW();

INSERT INTO `travel_packages` (`title`, `slug`, `short_description`, `description`, `price`, `discount_price`, `duration`, `location`, `country`, `featured_image`, `status`, `featured`, `created_at`, `updated_at`) VALUES
('Beautiful Bali Getaway', 'beautiful-bali-getaway', 'Discover temples, beaches, and culture of Bali over 5 days.', 'Comprehensive Bali package with resort stay and guided tours.', 799.00, 599.00, '5 Days / 4 Nights', 'Bali', 'Indonesia', 'assets/img/home1/tour-package-img1.jpg', 'published', 1, NOW(), NOW()),
('Luxurious Maldives Escape', 'luxurious-maldives-escape', 'Luxury overwater bungalow retreat in the Maldives.', '4-day all-inclusive Maldives vacation with seaplane transfers.', 1599.00, 1299.00, '4 Days / 3 Nights', 'Rangali Island', 'Maldives', 'assets/img/home1/tour-package-img2.jpg', 'published', 1, NOW(), NOW()),
('Romantic Paris Getaway', 'romantic-paris-getaway', 'Experience Paris with Eiffel Tower tours and Seine cruises.', 'Discover the city of love with palace hotel and museum tours.', 1499.00, NULL, '6 Days / 5 Nights', 'Paris', 'France', 'assets/img/home1/tour-package-img3.jpg', 'published', 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `updated_at` = NOW();
