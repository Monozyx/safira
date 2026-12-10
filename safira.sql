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

CREATE TABLE IF NOT EXISTS notification_preferences (
    user_id INT UNSIGNED NOT NULL PRIMARY KEY,
    report_received TINYINT(1) NOT NULL DEFAULT 1,
    responder_responding TINYINT(1) NOT NULL DEFAULT 1,
    report_resolved TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_notification_preferences_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE emergency_alerts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(50) NOT NULL DEFAULT 'Earthquake',
    message TEXT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ended_at TIMESTAMP NULL DEFAULT NULL,

    INDEX idx_emergency_alerts_active (is_active),

    CONSTRAINT fk_emergency_alerts_creator
        FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE emergency_checkins (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    alert_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    checked_in_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_checkin_per_user_alert (alert_id, user_id),
    INDEX idx_checkins_user (user_id),

    CONSTRAINT fk_checkins_alert
        FOREIGN KEY (alert_id) REFERENCES emergency_alerts(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_checkins_user
        FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE announcements (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL DEFAULT NULL,

    INDEX idx_announcements_created (created_at),
    INDEX idx_announcements_expires (expires_at),

    CONSTRAINT fk_announcements_creator
        FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
