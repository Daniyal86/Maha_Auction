-- db/migrate_features.sql
-- Migration for Live User Activity settings & Loan Enquiries module

CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_key` VARCHAR(64) PRIMARY KEY,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('live_users_min', '20'),
('live_users_max', '150');

CREATE TABLE IF NOT EXISTS `loan_enquiries` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_name` VARCHAR(120) NOT NULL,
  `mobile_number` VARCHAR(20) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `property_location` VARCHAR(255) NOT NULL,
  `estimated_value` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
  `required_loan_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
  `loan_type` VARCHAR(100) NOT NULL,
  `additional_info` TEXT DEFAULT NULL,
  `status` ENUM('New', 'Contacted', 'In Review', 'Approved', 'Rejected') DEFAULT 'New',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

