CREATE DATABASE IF NOT EXISTS safira
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE safira;

CREATE TABLE IF NOT EXISTS reports (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(100) NOT NULL,
    department VARCHAR(100) NOT NULL,
    room VARCHAR(100) NOT NULL,
    details TEXT NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'Reported',
    created_at BIGINT NOT NULL,
    updated_at BIGINT NOT NULL,
    reporter_id INT UNSIGNED NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS status_log (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    report_id INT UNSIGNED NOT NULL,
    status VARCHAR(50) NOT NULL,
    at BIGINT NOT NULL,
    INDEX idx_status_log_report_id (report_id),
    CONSTRAINT fk_status_log_report
        FOREIGN KEY (report_id) REFERENCES reports(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(191) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NULL,
    middle_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NULL,
    role VARCHAR(50) NOT NULL,
    department VARCHAR(100) NULL
) ENGINE=InnoDB;