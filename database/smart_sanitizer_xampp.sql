-- Smart Hand Sanitizer IoT: ESP32 + PHP + MySQL/MariaDB (XAMPP)
-- Import via phpMyAdmin. Tidak menghapus database atau data yang sudah ada.
-- Tabel yang sudah ada tidak diubah oleh CREATE TABLE IF NOT EXISTS.
SET NAMES utf8mb4;
SET time_zone = '+07:00';

CREATE DATABASE IF NOT EXISTS `smart_sanitizer_xampp`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `smart_sanitizer_xampp`;

CREATE TABLE IF NOT EXISTS `sanitizer_devices` (
  `device_id` VARCHAR(80) NOT NULL,
  `boot_id` VARCHAR(80) NOT NULL,
  `last_seen` DATETIME NOT NULL,
  `empty_ml` DECIMAL(10,2) DEFAULT NULL,
  `distance_cm` DECIMAL(10,2) DEFAULT NULL,
  `remaining_ml` DECIMAL(10,2) DEFAULT NULL,
  `level_pct` TINYINT UNSIGNED DEFAULT NULL,
  `level_status` VARCHAR(32) NOT NULL DEFAULT 'SENSOR_ERROR',
  `hand_detected` TINYINT(1) NOT NULL DEFAULT 0,
  `pump_on` TINYINT(1) NOT NULL DEFAULT 0,
  `usage_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `rssi` SMALLINT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`device_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sanitizer_telemetry` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `device_id` VARCHAR(80) NOT NULL,
  `boot_id` VARCHAR(80) NOT NULL,
  `empty_ml` DECIMAL(10,2) DEFAULT NULL,
  `distance_cm` DECIMAL(10,2) DEFAULT NULL,
  `remaining_ml` DECIMAL(10,2) DEFAULT NULL,
  `level_pct` TINYINT UNSIGNED DEFAULT NULL,
  `level_status` VARCHAR(32) NOT NULL DEFAULT 'SENSOR_ERROR',
  `hand_detected` TINYINT(1) NOT NULL DEFAULT 0,
  `pump_on` TINYINT(1) NOT NULL DEFAULT 0,
  `usage_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `rssi` SMALLINT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_device_id` (`device_id`, `id`),
  KEY `idx_device_time` (`device_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sanitizer_usage_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `device_id` VARCHAR(80) NOT NULL,
  `boot_id` VARCHAR(80) NOT NULL,
  `event_seq` INT UNSIGNED NOT NULL,
  `source` VARCHAR(16) NOT NULL DEFAULT 'IR',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_event` (`device_id`, `boot_id`, `event_seq`),
  KEY `idx_usage_id` (`device_id`, `id`),
  KEY `idx_usage_time` (`device_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
