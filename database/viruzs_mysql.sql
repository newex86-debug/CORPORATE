-- Skema Database MySQL / MariaDB (InnoDB UTF8MB4)
-- Aplikasi CRM Pencarian Pelanggan, Aktivasi & Surat Menyurat B2B - PT VIRUZS GLOBAL CONNECTION

CREATE DATABASE IF NOT EXISTS `viruzs_corporate`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `viruzs_corporate`;

CREATE TABLE IF NOT EXISTS `company_settings` (
  `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  `company_name` VARCHAR(191) NOT NULL,
  `legal_name` VARCHAR(191) NOT NULL,
  `tagline` VARCHAR(255) NOT NULL DEFAULT '',
  `brand_code` VARCHAR(32) NOT NULL DEFAULT 'ISP',
  `address` TEXT NULL,
  `city` VARCHAR(120) NOT NULL DEFAULT '',
  `phone` VARCHAR(80) NOT NULL DEFAULT '',
  `whatsapp` VARCHAR(80) NOT NULL DEFAULT '',
  `email` VARCHAR(191) NOT NULL DEFAULT '',
  `website` VARCHAR(191) NOT NULL DEFAULT '',
  `npwp` VARCHAR(80) NOT NULL DEFAULT '',
  `nib` VARCHAR(80) NOT NULL DEFAULT '',
  `director_name` VARCHAR(191) NOT NULL DEFAULT '',
  `director_title` VARCHAR(191) NOT NULL DEFAULT '',
  `sales_manager_name` VARCHAR(191) NOT NULL DEFAULT '',
  `sales_manager_title` VARCHAR(191) NOT NULL DEFAULT '',
  `bank_name` VARCHAR(120) NOT NULL DEFAULT '',
  `bank_account_no` VARCHAR(120) NOT NULL DEFAULT '',
  `bank_account_name` VARCHAR(191) NOT NULL DEFAULT '',
  `primary_color` VARCHAR(32) NOT NULL DEFAULT '#1e3a8a',
  `custom_letter_presets` LONGTEXT NULL,
  `sidebar_logo_data` LONGTEXT NULL,
  `sidebar_show_text` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `coverage_areas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `area_code` VARCHAR(64) NOT NULL UNIQUE,
  `area_name` VARCHAR(191) NOT NULL,
  `city` VARCHAR(120) NOT NULL DEFAULT '',
  `district` VARCHAR(120) NOT NULL DEFAULT '',
  `pop_name` VARCHAR(191) NOT NULL DEFAULT '',
  `odp_available` TINYINT(1) NOT NULL DEFAULT 1,
  `max_capacity_gbps` INT NOT NULL DEFAULT 10,
  `media_types` VARCHAR(255) NOT NULL DEFAULT 'Fiber Optic, Metro-E',
  `latitude` DOUBLE NULL DEFAULT NULL,
  `longitude` DOUBLE NULL DEFAULT NULL,
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_packages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(64) NOT NULL UNIQUE,
  `name` VARCHAR(191) NOT NULL,
  `segment` VARCHAR(80) NOT NULL,
  `service_type` VARCHAR(120) NOT NULL DEFAULT 'Dedicated Fiber 1:1',
  `bandwidth_mbps` INT NOT NULL DEFAULT 100,
  `upload_mbps` INT NOT NULL DEFAULT 100,
  `download_mbps` INT NOT NULL DEFAULT 100,
  `ratio` VARCHAR(32) NOT NULL DEFAULT '1:1',
  `sla_percent` DECIMAL(5,2) NOT NULL DEFAULT 99.50,
  `cost_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `mrc_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `otc_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `otc_mode` VARCHAR(32) NOT NULL DEFAULT 'flat',
  `otc_per_meter` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `otc_free_meters` INT NOT NULL DEFAULT 0,
  `otc_default_meters` INT NOT NULL DEFAULT 150,
  `ip_public_count` INT NOT NULL DEFAULT 1,
  `contract_months` INT NOT NULL DEFAULT 12,
  `features` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `lead_code` VARCHAR(64) NOT NULL UNIQUE,
  `company_name` VARCHAR(191) NOT NULL,
  `segment` VARCHAR(80) NOT NULL,
  `sub_segment` VARCHAR(120) NOT NULL DEFAULT '',
  `pic_name` VARCHAR(191) NOT NULL,
  `pic_title` VARCHAR(191) NOT NULL DEFAULT '',
  `pic_phone` VARCHAR(80) NOT NULL,
  `pic_email` VARCHAR(191) NOT NULL DEFAULT '',
  `address` TEXT NULL,
  `city` VARCHAR(120) NOT NULL DEFAULT '',
  `district` VARCHAR(120) NOT NULL DEFAULT '',
  `postal_code` VARCHAR(32) NOT NULL DEFAULT '',
  `latitude` DOUBLE NULL DEFAULT NULL,
  `longitude` DOUBLE NULL DEFAULT NULL,
  `scale_metric_label` VARCHAR(120) NOT NULL DEFAULT '',
  `scale_metric_value` INT NOT NULL DEFAULT 0,
  `current_isp` VARCHAR(191) NOT NULL DEFAULT '',
  `lead_source` VARCHAR(120) NOT NULL DEFAULT 'Cold Hunting',
  `assigned_sales` VARCHAR(191) NOT NULL DEFAULT 'Tim Sales Corporate',
  `assigned_user_id` INT UNSIGNED NULL DEFAULT NULL,
  `stage` VARCHAR(40) NOT NULL DEFAULT 'prospek',
  `coverage_area_id` INT UNSIGNED NULL DEFAULT NULL,
  `package_id` INT UNSIGNED NULL DEFAULT NULL,
  `bandwidth_need_mbps` INT NOT NULL DEFAULT 100,
  `estimated_mrc` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `estimated_otc` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `install_otc_mode` VARCHAR(32) NOT NULL DEFAULT 'flat',
  `install_cable_m` INT NOT NULL DEFAULT 0,
  `install_rate_per_m` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `install_free_m` INT NOT NULL DEFAULT 0,
  `install_base_otc` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `discount_percent` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `contract_months` INT NOT NULL DEFAULT 12,
  `ppn_included` TINYINT(1) NOT NULL DEFAULT 0,
  `priority` VARCHAR(32) NOT NULL DEFAULT 'sedang',
  `next_followup_date` VARCHAR(32) NOT NULL DEFAULT '',
  `survey_date` VARCHAR(32) NOT NULL DEFAULT '',
  `survey_status` VARCHAR(40) NOT NULL DEFAULT 'belum',
  `survey_odp_distance_m` INT NOT NULL DEFAULT 0,
  `survey_notes` TEXT NULL,
  `closing_date` VARCHAR(32) NOT NULL DEFAULT '',
  `po_number` VARCHAR(120) NOT NULL DEFAULT '',
  `activation_date` VARCHAR(32) NOT NULL DEFAULT '',
  `customer_cid` VARCHAR(80) NOT NULL DEFAULT '',
  `ip_address` VARCHAR(80) NOT NULL DEFAULT '',
  `vlan_id` VARCHAR(64) NOT NULL DEFAULT '',
  `router_sn` VARCHAR(120) NOT NULL DEFAULT '',
  `speedtest_down_mbps` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `speedtest_up_mbps` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `latency_ms` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `activation_checklist` TEXT NULL,
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_customers_stage` (`stage`),
  INDEX `idx_customers_assigned_user` (`assigned_user_id`),
  CONSTRAINT `fk_customers_coverage` FOREIGN KEY (`coverage_area_id`) REFERENCES `coverage_areas`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_customers_package` FOREIGN KEY (`package_id`) REFERENCES `service_packages`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(64) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(191) NOT NULL,
  `role` VARCHAR(32) NOT NULL,
  `customer_id` INT UNSIGNED NULL DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_users_role` (`role`),
  CONSTRAINT `fk_users_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT UNSIGNED NOT NULL,
  `activity_type` VARCHAR(64) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT NULL,
  `outcome` VARCHAR(255) NOT NULL DEFAULT '',
  `created_by` VARCHAR(191) NOT NULL DEFAULT 'Sales Corporate',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_activities_customer` (`customer_id`),
  CONSTRAINT `fk_activities_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `letters` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT UNSIGNED NOT NULL,
  `letter_type` VARCHAR(48) NOT NULL,
  `letter_number` VARCHAR(120) NOT NULL UNIQUE,
  `subject` VARCHAR(255) NOT NULL,
  `recipient_name` VARCHAR(191) NOT NULL,
  `recipient_title` VARCHAR(191) NOT NULL DEFAULT '',
  `recipient_company` VARCHAR(191) NOT NULL,
  `letter_date` VARCHAR(32) NOT NULL,
  `valid_until` VARCHAR(32) NOT NULL DEFAULT '',
  `status` VARCHAR(32) NOT NULL DEFAULT 'final',
  `content_html` LONGTEXT NOT NULL,
  `metadata_json` LONGTEXT NULL,
  `created_by` VARCHAR(191) NOT NULL DEFAULT 'Sales Corporate',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_letters_customer` (`customer_id`),
  INDEX `idx_letters_type` (`letter_type`),
  CONSTRAINT `fk_letters_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `prospect_directory` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(191) NOT NULL,
  `segment` VARCHAR(80) NOT NULL,
  `sub_segment` VARCHAR(120) NOT NULL DEFAULT '',
  `city` VARCHAR(120) NOT NULL DEFAULT '',
  `district` VARCHAR(120) NOT NULL DEFAULT '',
  `address` TEXT NULL,
  `est_scale_label` VARCHAR(120) NOT NULL DEFAULT '',
  `est_scale_value` INT NOT NULL DEFAULT 100,
  `est_bandwidth_mbps` INT NOT NULL DEFAULT 100,
  `phone_hint` VARCHAR(80) NOT NULL DEFAULT '',
  `pic_hint` VARCHAR(191) NOT NULL DEFAULT '',
  `coverage_area_id` INT UNSIGNED NULL DEFAULT NULL,
  `latitude` DOUBLE NULL DEFAULT NULL,
  `longitude` DOUBLE NULL DEFAULT NULL,
  `is_imported` TINYINT(1) NOT NULL DEFAULT 0,
  `owner_user_id` INT UNSIGNED NULL DEFAULT NULL,
  INDEX `idx_dir_owner` (`owner_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NULL DEFAULT NULL,
  `username` VARCHAR(64) NOT NULL DEFAULT '',
  `user_role` VARCHAR(32) NOT NULL DEFAULT '',
  `action` VARCHAR(80) NOT NULL,
  `target_type` VARCHAR(64) NOT NULL DEFAULT '',
  `target_id` INT NULL DEFAULT NULL,
  `detail` TEXT NULL,
  `ip_address` VARCHAR(64) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_audit_created` (`created_at`),
  INDEX `idx_audit_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
