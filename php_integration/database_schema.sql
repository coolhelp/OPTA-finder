-- Database Schema for Access Control System
-- movesbook.net Platform
-- Created: 2025

-- Members table (assuming it already exists in your system)
-- This is just for reference, modify according to your existing schema
CREATE TABLE IF NOT EXISTS `members` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(50),
  `qr_code` VARCHAR(100) UNIQUE,
  `rfid_badge` VARCHAR(100) UNIQUE,
  `badge_number` VARCHAR(50) UNIQUE,
  `active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_qr_code` (`qr_code`),
  INDEX `idx_rfid_badge` (`rfid_badge`),
  INDEX `idx_badge_number` (`badge_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Member subscriptions
CREATE TABLE IF NOT EXISTS `member_subscriptions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` INT UNSIGNED NOT NULL,
  `subscription_type` VARCHAR(100) NOT NULL,
  `status` ENUM('active', 'expired', 'suspended', 'cancelled') DEFAULT 'active',
  `start_date` DATE NOT NULL,
  `expiry_date` DATE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE CASCADE,
  INDEX `idx_member_expiry` (`member_id`, `expiry_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('paid', 'pending', 'overdue', 'cancelled') DEFAULT 'pending',
  `due_date` DATE NOT NULL,
  `paid_date` DATE,
  `payment_method` VARCHAR(50),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE CASCADE,
  INDEX `idx_member_status` (`member_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Gate/Door definitions
CREATE TABLE IF NOT EXISTS `gates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `gate_id` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(255) NOT NULL,
  `location` VARCHAR(255),
  `description` TEXT,
  `active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_gate_id` (`gate_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Gate to Relay mapping
CREATE TABLE IF NOT EXISTS `gate_relay_mapping` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `gate_id` VARCHAR(50) NOT NULL,
  `relay_id` VARCHAR(50) NOT NULL,
  `relay_number` INT NOT NULL,
  `active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_gate_relay` (`gate_id`),
  FOREIGN KEY (`gate_id`) REFERENCES `gates`(`gate_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Gate permissions (who can access which gate)
CREATE TABLE IF NOT EXISTS `gate_permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` INT UNSIGNED NOT NULL,
  `gate_id` VARCHAR(50) NOT NULL,
  `active` TINYINT(1) DEFAULT 1,
  `granted_by` INT UNSIGNED,
  `granted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `expires_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`gate_id`) REFERENCES `gates`(`gate_id`) ON DELETE CASCADE,
  INDEX `idx_member_gate` (`member_id`, `gate_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Access schedules (time-based access control)
CREATE TABLE IF NOT EXISTS `access_schedules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` INT UNSIGNED NULL COMMENT 'NULL means applies to all members',
  `gate_id` VARCHAR(50) NULL COMMENT 'NULL means applies to all gates',
  `day_of_week` TINYINT NOT NULL COMMENT '0=Sunday, 6=Saturday',
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`gate_id`) REFERENCES `gates`(`gate_id`) ON DELETE CASCADE,
  INDEX `idx_schedule` (`day_of_week`, `start_time`, `end_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Blacklist
CREATE TABLE IF NOT EXISTS `blacklist` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` INT UNSIGNED NOT NULL,
  `reason` TEXT NOT NULL,
  `active` TINYINT(1) DEFAULT 1,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `expiry_date` DATE NULL COMMENT 'NULL means permanent',
  PRIMARY KEY (`id`),
  FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE CASCADE,
  INDEX `idx_member_active` (`member_id`, `active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Access logs (important for auditing)
CREATE TABLE IF NOT EXISTS `access_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` INT UNSIGNED NULL,
  `identifier` VARCHAR(100) NOT NULL COMMENT 'QR/RFID/Badge that was scanned',
  `gate_id` VARCHAR(50) NOT NULL,
  `relay_id` VARCHAR(50),
  `success` TINYINT(1) NOT NULL,
  `message` VARCHAR(500),
  `duration_ms` DECIMAL(10,2) COMMENT 'Processing time in milliseconds',
  `ip_address` VARCHAR(45),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`member_id`) REFERENCES `members`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`gate_id`) REFERENCES `gates`(`gate_id`) ON DELETE CASCADE,
  INDEX `idx_created_at` (`created_at`),
  INDEX `idx_member_id` (`member_id`),
  INDEX `idx_success` (`success`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample data for testing
INSERT INTO `gates` (`gate_id`, `name`, `location`, `description`) VALUES
('gate_1', 'Main Entrance', 'Front Building', 'Main entrance door'),
('gate_2', 'Side Door', 'East Wing', 'Side entrance for members'),
('gate_3', 'Gym Area', 'Gym Floor', 'Access to gym area'),
('gate_4', 'Locker Room', 'Ground Floor', 'Locker room access');

INSERT INTO `gate_relay_mapping` (`gate_id`, `relay_id`, `relay_number`) VALUES
('gate_1', 'relay_1', 1),
('gate_2', 'relay_2', 2),
('gate_3', 'relay_3', 1),
('gate_4', 'relay_4', 1);

-- Sample member (for testing only - remove in production)
INSERT INTO `members` (`name`, `email`, `qr_code`, `rfid_badge`, `badge_number`, `active`) VALUES
('Test Member', 'test@movesbook.net', 'QR123456', 'RFID001', 'BADGE001', 1);

-- Sample active subscription
INSERT INTO `member_subscriptions` (`member_id`, `subscription_type`, `status`, `start_date`, `expiry_date`) VALUES
(LAST_INSERT_ID(), 'Monthly Premium', 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY));

-- Maintenance queries
-- Delete old logs (run periodically)
-- DELETE FROM access_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY);

-- Analytics queries
-- Most used gates
-- SELECT gate_id, COUNT(*) as access_count FROM access_logs WHERE success = 1 GROUP BY gate_id ORDER BY access_count DESC;

-- Failed access attempts
-- SELECT identifier, gate_id, message, COUNT(*) as failed_attempts 
-- FROM access_logs 
-- WHERE success = 0 AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
-- GROUP BY identifier, gate_id, message
-- ORDER BY failed_attempts DESC;

