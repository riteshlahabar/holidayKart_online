    -- HolidayKart — Raw SQL for migrations from 2026_06_03_140000 through 2026_07_01_104008
    -- Generated via `php artisan tinker` using DB::pretend() against each migration's up() method.
    -- Run this in phpMyAdmin (or mysql client) on your server database if you cannot use `php artisan migrate`.
    -- IMPORTANT: Run statements in the exact order shown (top to bottom) — later ALTERs depend on earlier ones.

    -- ==== 2026_06_03_140000_add_allowed_vehicle_ids_to_transfer_routes_table.php ====
    alter table `transfer_routes` add `allowed_vehicle_ids` text null after `description`;

    -- ==== 2026_06_03_150000_add_cancel_policies_to_transfer_vehicles_table.php ====
    alter table `transfer_vehicles` add `cancel_policy_1` varchar(255) null after `description`;
    alter table `transfer_vehicles` add `cancel_policy_2` varchar(255) null after `cancel_policy_1`;

    -- ==== 2026_06_08_160000_create_smtp_settings_table.php ====
    create table `smtp_settings` (`id` bigint unsigned not null auto_increment primary key, `host` varchar(255) not null, `port` int not null, `username` varchar(255) null, `password` text null, `encryption` varchar(255) not null default 'none', `from_email` varchar(255) not null, `from_name` varchar(255) not null, `status` tinyint(1) not null default '0', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';

    -- ==== 2026_06_09_102702_add_type_to_travel_packages_table.php ====
    alter table `travel_packages` add `type` varchar(255) not null default 'package' after `featured`;

    -- ==== 2026_06_15_112648_add_line_number_to_vendors_table.php ====
    alter table `vendors` add `line_number` varchar(255) null after `whatsapp_number`;

    -- ==== 2026_06_15_120000_create_vendors_and_update_transfer_tables.php ====
    create table `vendors` (`id` bigint unsigned not null auto_increment primary key, `name` varchar(255) not null, `email` varchar(255) not null, `password` varchar(255) not null, `phone` varchar(255) null, `whatsapp_number` varchar(255) null, `is_active` tinyint(1) not null default '1', `remember_token` varchar(100) null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
    alter table `vendors` add unique `vendors_email_unique`(`email`);
    alter table `transfer_vehicles` add `vendor_id` bigint unsigned null;
    alter table `transfer_vehicles` add constraint `transfer_vehicles_vendor_id_foreign` foreign key (`vendor_id`) references `vendors` (`id`) on delete set null;
    alter table `transfer_bookings` add `vendor_id` bigint unsigned null;
    alter table `transfer_bookings` add constraint `transfer_bookings_vendor_id_foreign` foreign key (`vendor_id`) references `vendors` (`id`) on delete set null;
    alter table `transfer_bookings` add `driver_name` varchar(255) null;
    alter table `transfer_bookings` add `driver_phone` varchar(255) null;
    alter table `transfer_bookings` add `vehicle_number` varchar(255) null;
    alter table `transfer_bookings` add `vehicle_details` varchar(255) null;
    alter table `transfer_bookings` add `driver_details_sent` tinyint(1) not null default '0';

    -- ==== 2026_06_15_130000_add_vendor_type_and_package_relations.php ====
    alter table `vendors` add `vendor_type` varchar(255) not null default 'transfer';
    alter table `travel_packages` add `vendor_id` bigint unsigned null;
    alter table `travel_packages` add constraint `travel_packages_vendor_id_foreign` foreign key (`vendor_id`) references `vendors` (`id`) on delete set null;
    alter table `bookings` add `vendor_id` bigint unsigned null;
    alter table `bookings` add constraint `bookings_vendor_id_foreign` foreign key (`vendor_id`) references `vendors` (`id`) on delete set null;

    -- ==== 2026_06_15_140000_add_financial_fields_to_packages_and_bookings.php ====
    alter table `travel_packages` add `base_price` decimal(12, 2) not null default '0';
    alter table `travel_packages` add `admin_commission` decimal(12, 2) not null default '0';
    alter table `travel_packages` add `discount` decimal(12, 2) not null default '0';
    alter table `bookings` add `base_price` decimal(12, 2) not null default '0';
    alter table `bookings` add `admin_commission` decimal(12, 2) not null default '0';
    alter table `bookings` add `discount` decimal(12, 2) not null default '0';

    -- ==== 2026_06_15_150000_add_financial_fields_to_transfers.php ====
    alter table `transfer_routes` add `base_price` decimal(12, 2) not null default '0';
    alter table `transfer_routes` add `admin_commission` decimal(12, 2) not null default '0';
    alter table `transfer_routes` add `discount` decimal(12, 2) not null default '0';
    alter table `transfer_bookings` add `base_price` decimal(12, 2) not null default '0';
    alter table `transfer_bookings` add `admin_commission` decimal(12, 2) not null default '0';
    alter table `transfer_bookings` add `discount` decimal(12, 2) not null default '0';

    -- ==== 2026_06_16_123536_add_permissions_to_users_table.php ====
    alter table `users` add `permissions` json null after `role`;

    -- ==== 2026_06_22_100000_create_trading_countries_table.php ====
    create table `trading_countries` (`id` bigint unsigned not null auto_increment primary key, `name` varchar(255) not null, `code` varchar(10) null, `currency_code` varchar(10) not null, `currency_symbol` varchar(10) not null, `is_active` tinyint(1) not null default '1', `sort_order` smallint unsigned not null default '0', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';

    -- ==== 2026_06_22_100001_add_trading_country_and_activity_fields_to_travel_packages.php ====
    alter table `travel_packages` add `trading_country_id` bigint unsigned null after `country`;
    alter table `travel_packages` add constraint `travel_packages_trading_country_id_foreign` foreign key (`trading_country_id`) references `trading_countries` (`id`) on delete set null;
    alter table `travel_packages` add `activity_mode` varchar(10) null comment 'sic or pvt for activities' after `type`;
    alter table `travel_packages` add `pvt_routes` json null after `activity_mode`;

    -- ==== 2026_06_22_100002_add_activity_meta_to_bookings_table.php ====
    alter table `bookings` add `activity_meta` json null after `notes`;

    -- ==== 2026_06_22_120000_allow_both_activity_modes.php ====
    update `travel_packages` set `activity_mode` = 'sic' where `type` = 'activity' and `activity_mode` is null;

    -- ==== 2026_06_22_150000_add_sic_routes_to_travel_packages.php ====
    alter table `travel_packages` add `sic_routes` json null after `activity_mode`;
    -- NOTE: the original migration also backfills `sic_routes` from `pvt_routes` for existing
    -- activity packages (row-by-row PHP logic, not representable as a single static SQL query).
    -- If you have existing activity packages with `pvt_routes` set, review them manually after
    -- adding this column, or just run `php artisan migrate` once the columns above exist.

    -- ==== 2026_06_24_120000_create_taxes_table.php ====
    create table `taxes` (`id` bigint unsigned not null auto_increment primary key, `name` varchar(255) not null, `percentage` decimal(5, 2) not null, `is_active` tinyint(1) not null default '1', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';

    -- ==== 2026_06_24_120001_create_tax_travel_package_table.php ====
    create table `tax_travel_package` (`id` bigint unsigned not null auto_increment primary key, `tax_id` bigint unsigned not null, `travel_package_id` bigint unsigned not null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
    alter table `tax_travel_package` add constraint `tax_travel_package_tax_id_foreign` foreign key (`tax_id`) references `taxes` (`id`) on delete cascade;
    alter table `tax_travel_package` add constraint `tax_travel_package_travel_package_id_foreign` foreign key (`travel_package_id`) references `travel_packages` (`id`) on delete cascade;
    alter table `tax_travel_package` add unique `tax_travel_package_tax_id_travel_package_id_unique`(`tax_id`, `travel_package_id`);

    -- ==== 2026_06_24_120002_add_tax_fields_to_bookings_table.php ====
    alter table `bookings` add `subtotal_amount` decimal(12, 2) not null default '0' after `total_amount`;
    alter table `bookings` add `tax_amount` decimal(12, 2) not null default '0' after `subtotal_amount`;
    alter table `bookings` add `tax_breakdown` json null after `tax_amount`;

    -- ==== 2026_06_24_140000_add_ticket_fields_to_travel_packages_table.php ====
    alter table `travel_packages` add `offers_ticket_only` tinyint(1) not null default '0' after `activity_mode`;
    alter table `travel_packages` add `ticket_price` decimal(12, 2) null after `offers_ticket_only`;

    -- ==== 2026_06_24_150000_add_ticket_apply_tax_to_travel_packages_table.php ====
    alter table `travel_packages` add `ticket_apply_tax` tinyint(1) not null default '1' after `ticket_price`;

    -- ==== 2026_07_01_104008_add_vehicle_prices_to_transfer_routes_table.php ====
    alter table `transfer_routes` add `vehicle_prices` text null after `allowed_vehicle_ids`;

    -- --------------------------------------------------------
    -- OPTIONAL: mark these as "already run" in Laravel's own migrations table so that
    -- `php artisan migrate` does not try to run them again later (which would error with
    -- "column/table already exists"). First run `SELECT MAX(batch) FROM migrations;` and
    -- replace {NEXT_BATCH} below with that value + 1.
    -- --------------------------------------------------------

    INSERT INTO `migrations` (`migration`, `batch`) VALUES
    ('2026_06_03_140000_add_allowed_vehicle_ids_to_transfer_routes_table', {NEXT_BATCH}),
    ('2026_06_03_150000_add_cancel_policies_to_transfer_vehicles_table', {NEXT_BATCH}),
    ('2026_06_08_160000_create_smtp_settings_table', {NEXT_BATCH}),
    ('2026_06_09_102702_add_type_to_travel_packages_table', {NEXT_BATCH}),
    ('2026_06_15_112648_add_line_number_to_vendors_table', {NEXT_BATCH}),
    ('2026_06_15_120000_create_vendors_and_update_transfer_tables', {NEXT_BATCH}),
    ('2026_06_15_130000_add_vendor_type_and_package_relations', {NEXT_BATCH}),
    ('2026_06_15_140000_add_financial_fields_to_packages_and_bookings', {NEXT_BATCH}),
    ('2026_06_15_150000_add_financial_fields_to_transfers', {NEXT_BATCH}),
    ('2026_06_16_123536_add_permissions_to_users_table', {NEXT_BATCH}),
    ('2026_06_22_100000_create_trading_countries_table', {NEXT_BATCH}),
    ('2026_06_22_100001_add_trading_country_and_activity_fields_to_travel_packages', {NEXT_BATCH}),
    ('2026_06_22_100002_add_activity_meta_to_bookings_table', {NEXT_BATCH}),
    ('2026_06_22_120000_allow_both_activity_modes', {NEXT_BATCH}),
    ('2026_06_22_150000_add_sic_routes_to_travel_packages', {NEXT_BATCH}),
    ('2026_06_24_120000_create_taxes_table', {NEXT_BATCH}),
    ('2026_06_24_120001_create_tax_travel_package_table', {NEXT_BATCH}),
    ('2026_06_24_120002_add_tax_fields_to_bookings_table', {NEXT_BATCH}),
    ('2026_06_24_140000_add_ticket_fields_to_travel_packages_table', {NEXT_BATCH}),
    ('2026_06_24_150000_add_ticket_apply_tax_to_travel_packages_table', {NEXT_BATCH}),
    ('2026_07_01_104008_add_vehicle_prices_to_transfer_routes_table', {NEXT_BATCH});

