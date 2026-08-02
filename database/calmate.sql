-- =====================================================================
-- CalMate - Personal Calendar Management System
-- Database Schema (MySQL 8)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS calmate CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE calmate;

-- ---------------------------------------------------------------------
-- users
-- ---------------------------------------------------------------------
CREATE TABLE users (
    user_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100)        NOT NULL,
    email           VARCHAR(150)        NOT NULL UNIQUE,
    password        VARCHAR(255)        NOT NULL,
    phone           VARCHAR(20)         DEFAULT NULL,
    profile_image   VARCHAR(255)        DEFAULT 'assets/images/default-avatar.png',
    theme           ENUM('light','dark')DEFAULT 'light',
    timezone        VARCHAR(64)         DEFAULT 'UTC',
    role            ENUM('user','admin')DEFAULT 'user',
    status          ENUM('active','blocked') DEFAULT 'active',
    remember_token  VARCHAR(255)        DEFAULT NULL,
    created_at      TIMESTAMP           DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP           DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- password_resets
-- ---------------------------------------------------------------------
CREATE TABLE password_resets (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    token       VARCHAR(255) NOT NULL,
    expires_at  DATETIME NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- login_attempts (basic rate limiting)
-- ---------------------------------------------------------------------
CREATE TABLE login_attempts (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(150) NOT NULL,
    ip_address  VARCHAR(45)  NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    success     TINYINT(1) DEFAULT 0,
    INDEX idx_email_time (email, attempted_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- events
-- ---------------------------------------------------------------------
CREATE TABLE events (
    event_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    title        VARCHAR(150) NOT NULL,
    description  TEXT DEFAULT NULL,
    event_date   DATE NOT NULL,
    start_time   TIME DEFAULT NULL,
    end_time     TIME DEFAULT NULL,
    category     ENUM('Study','Personal','Meeting','Birthday','Holiday','Office','Travel','Others') DEFAULT 'Others',
    priority     ENUM('High','Medium','Low') DEFAULT 'Medium',
    location     VARCHAR(255) DEFAULT NULL,
    color        VARCHAR(20)  DEFAULT '#4361ee',
    repeat_type  ENUM('None','Daily','Weekly','Monthly','Yearly') DEFAULT 'None',
    repeat_until DATE DEFAULT NULL,
    reminder     ENUM('None','10','30','60','360','1440') DEFAULT 'None',
    reminder_sent TINYINT(1) DEFAULT 0,
    status       ENUM('Upcoming','Completed','Cancelled') DEFAULT 'Upcoming',
    is_favorite  TINYINT(1) DEFAULT 0,
    is_pinned    TINYINT(1) DEFAULT 0,
    notes        TEXT DEFAULT NULL,
    attachment   VARCHAR(255) DEFAULT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_date (user_id, event_date),
    INDEX idx_status (status),
    INDEX idx_category (category)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- notifications
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
    notification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    event_id         INT UNSIGNED DEFAULT NULL,
    message          VARCHAR(255) NOT NULL,
    status           ENUM('unread','read') DEFAULT 'unread',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- activity_log (for "Recent Activities" dashboard widget)
-- ---------------------------------------------------------------------
CREATE TABLE activity_log (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    action      VARCHAR(255) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- SAMPLE DATA
-- =====================================================================

-- Password for both accounts below is: Password123!
-- Hash generated with PHP password_hash() using PASSWORD_DEFAULT (bcrypt)
INSERT INTO users (name, email, password, role, theme, timezone) VALUES
('Admin User', 'admin@calmate.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'light', 'UTC'),
('Demo User',  'demo@calmate.test',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',  'light', 'UTC');

INSERT INTO events (user_id, title, description, event_date, start_time, end_time, category, priority, location, color, status) VALUES
(2, 'Team Standup', 'Daily sync with the team', CURDATE(), '09:00:00', '09:30:00', 'Meeting', 'Medium', 'Zoom', '#4361ee', 'Upcoming'),
(2, 'Project Deadline', 'Submit final report', CURDATE(), '17:00:00', '18:00:00', 'Office', 'High', 'Office', '#e63946', 'Upcoming'),
(2, 'Mom Birthday', 'Buy a cake and gift', DATE_ADD(CURDATE(), INTERVAL 3 DAY), NULL, NULL, 'Birthday', 'High', 'Home', '#f4a261', 'Upcoming'),
(2, 'Gym Session', 'Leg day', DATE_SUB(CURDATE(), INTERVAL 1 DAY), '07:00:00', '08:00:00', 'Personal', 'Low', 'Fitness Club', '#2a9d8f', 'Completed');
