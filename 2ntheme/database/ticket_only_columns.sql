-- Ticket-only booking columns for travel_packages
-- Run in phpMyAdmin on your LIVE server if ticket option is missing after code upload.
-- Safe to run only if columns do not exist yet.

ALTER TABLE `travel_packages`
    ADD COLUMN `offers_ticket_only` TINYINT(1) NOT NULL DEFAULT 0 AFTER `activity_mode`;

ALTER TABLE `travel_packages`
    ADD COLUMN `ticket_price` DECIMAL(12,2) NULL AFTER `offers_ticket_only`;

ALTER TABLE `travel_packages`
    ADD COLUMN `ticket_apply_tax` TINYINT(1) NOT NULL DEFAULT 1 AFTER `ticket_price`;

-- Mark migrations as done (replace 31 with MAX(batch)+1 from your migrations table)
INSERT INTO `migrations` (`migration`, `batch`) VALUES
('2026_06_24_140000_add_ticket_fields_to_travel_packages_table', 31),
('2026_06_24_150000_add_ticket_apply_tax_to_travel_packages_table', 31);
