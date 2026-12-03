-- ------------------------------------------------------------
--  Access Page - database schema
--  Import this file in phpMyAdmin (Import tab) after selecting
--  your database. For local use you can uncomment the 2 lines
--  below to create the database automatically.
-- ------------------------------------------------------------

-- CREATE DATABASE IF NOT EXISTS `access_page` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `access_page`;

SET NAMES utf8mb4;

-- Registered visitors
CREATE TABLE IF NOT EXISTS `users` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`              VARCHAR(100) NOT NULL,
  `email`             VARCHAR(190) NOT NULL,
  `mobile`            VARCHAR(20)  NOT NULL,
  `password_hash`     VARCHAR(255) NULL DEFAULT NULL,
  `password_prompted` TINYINT(1)   NOT NULL DEFAULT 0,
  `email_verified_at` DATETIME     NULL DEFAULT NULL,
  `visit_count`       INT UNSIGNED NOT NULL DEFAULT 0,
  `first_visit_at`    DATETIME     NULL DEFAULT NULL,
  `last_visit_at`     DATETIME     NULL DEFAULT NULL,
  `last_ip`           VARCHAR(45)  NULL DEFAULT NULL,
  `failed_logins`     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until`      DATETIME     NULL DEFAULT NULL,
  `created_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email`  (`email`),
  UNIQUE KEY `uq_users_mobile` (`mobile`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One-time passcodes (stored hashed, never in plain text)
CREATE TABLE IF NOT EXISTS `otp_codes` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `code_hash`  VARCHAR(255) NOT NULL,
  `purpose`    ENUM('register','login') NOT NULL DEFAULT 'login',
  `attempts`   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` DATETIME NOT NULL,
  `used_at`    DATETIME NULL DEFAULT NULL,
  `ip`         VARCHAR(45) NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_otp_user_created` (`user_id`, `created_at`),
  CONSTRAINT `fk_otp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every successful entry into the website = one visit
CREATE TABLE IF NOT EXISTS `visits` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `method`     ENUM('otp','password') NOT NULL,
  `ip`         VARCHAR(45)  NULL DEFAULT NULL,
  `user_agent` VARCHAR(255) NULL DEFAULT NULL,
  `visited_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_visits_user` (`user_id`),
  KEY `idx_visits_date` (`visited_at`),
  CONSTRAINT `fk_visits_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
