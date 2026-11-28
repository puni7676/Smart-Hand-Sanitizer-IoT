CREATE DATABASE IF NOT EXISTS smart_sanitizer_tb
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_sanitizer_tb;

-- Tabel baru memakai prefix sanitizer_ agar tidak menimpa tabel lama.
CREATE TABLE IF NOT EXISTS sanitizer_devices (
  device_id VARCHAR(80) NOT NULL PRIMARY KEY,
  boot_id VARCHAR(80) NOT NULL,
  last_seen DATETIME NOT NULL,
  empty_ml DECIMAL(10,2) NULL,
  distance_cm DECIMAL(10,2) NULL,
  remaining_ml DECIMAL(10,2) NULL,
  level_pct TINYINT UNSIGNED NULL,
  level_status VARCHAR(32) NOT NULL DEFAULT 'SENSOR_ERROR',
  hand_detected TINYINT(1) NOT NULL DEFAULT 0,
  pump_on TINYINT(1) NOT NULL DEFAULT 0,
  usage_count INT UNSIGNED NOT NULL DEFAULT 0,
  rssi SMALLINT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sanitizer_telemetry (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  device_id VARCHAR(80) NOT NULL,
  boot_id VARCHAR(80) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  empty_ml DECIMAL(10,2) NULL,
  distance_cm DECIMAL(10,2) NULL,
  remaining_ml DECIMAL(10,2) NULL,
  level_pct TINYINT UNSIGNED NULL,
  level_status VARCHAR(32) NOT NULL DEFAULT 'SENSOR_ERROR',
  hand_detected TINYINT(1) NOT NULL DEFAULT 0,
  pump_on TINYINT(1) NOT NULL DEFAULT 0,
  usage_count INT UNSIGNED NOT NULL DEFAULT 0,
  rssi SMALLINT NULL,
  INDEX idx_sanitizer_telemetry_device_time (device_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sanitizer_usage_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  device_id VARCHAR(80) NOT NULL,
  boot_id VARCHAR(80) NOT NULL,
  event_seq INT UNSIGNED NOT NULL,
  source VARCHAR(16) NOT NULL DEFAULT 'IR',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sanitizer_event (device_id, boot_id, event_seq),
  INDEX idx_sanitizer_events_device_time (device_id, created_at)
) ENGINE=InnoDB;
