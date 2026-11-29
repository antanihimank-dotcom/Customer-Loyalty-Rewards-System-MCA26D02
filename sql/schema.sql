-- =====================================================
-- Customer Loyalty Rewards System - MySQL / MariaDB Schema
-- =====================================================

CREATE DATABASE IF NOT EXISTS loyalty
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE loyalty;

-- 1. Customers
CREATE TABLE IF NOT EXISTS users (
    user_id       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(120) NOT NULL,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Factory Owners / Admins
CREATE TABLE IF NOT EXISTS admins (
    admin_id      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(120) NOT NULL,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Product Code Batches
CREATE TABLE IF NOT EXISTS batches (
    batch_id        BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_name      VARCHAR(120) NOT NULL,
    points_per_code INT UNSIGNED NOT NULL DEFAULT 10,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    expires_at      DATETIME NULL DEFAULT NULL,
    created_by      BIGINT UNSIGNED NOT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_batch_admin FOREIGN KEY (created_by) REFERENCES admins(admin_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 4. Individual Box Codes
CREATE TABLE IF NOT EXISTS box_codes (
    code_id     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_id    BIGINT UNSIGNED NOT NULL,
    code        CHAR(12) NOT NULL UNIQUE,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_box_codes_batch (batch_id),
    CONSTRAINT fk_code_batch FOREIGN KEY (batch_id) REFERENCES batches(batch_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. One-to-One Box Code Redemptions (prevents reuse)
CREATE TABLE IF NOT EXISTS code_redemptions (
    code_id     BIGINT UNSIGNED PRIMARY KEY,
    user_id     BIGINT UNSIGNED NOT NULL,
    redeemed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_code_redemptions_user (user_id),
    CONSTRAINT fk_code_red_code FOREIGN KEY (code_id) REFERENCES box_codes(code_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_code_red_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 6. Rewards Catalog (NULL stock_qty = unlimited)
CREATE TABLE IF NOT EXISTS rewards (
    reward_id   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150) NOT NULL,
    description TEXT,
    points_cost INT UNSIGNED NOT NULL,
    stock_qty   INT UNSIGNED NULL DEFAULT NULL,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 7. Reward Redemptions
CREATE TABLE IF NOT EXISTS redemptions (
    redemption_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       BIGINT UNSIGNED NOT NULL,
    reward_id     BIGINT UNSIGNED NOT NULL,
    points_spent  INT UNSIGNED NOT NULL,
    ip_address    VARCHAR(45) NOT NULL,
    user_agent    VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_redemptions_user (user_id),
    INDEX idx_redemptions_reward (reward_id),
    CONSTRAINT fk_redemption_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_redemption_reward FOREIGN KEY (reward_id) REFERENCES rewards(reward_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 8. Immutable Points Ledger
CREATE TABLE IF NOT EXISTS points_ledger (
    ledger_id     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       BIGINT UNSIGNED NOT NULL,
    points_change INT NOT NULL,
    reason        ENUM('purchase', 'redemption', 'adjustment') NOT NULL,
    reference_id  BIGINT UNSIGNED NULL,
    ip_address    VARCHAR(45) NOT NULL,
    user_agent    VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ledger_user (user_id),
    CONSTRAINT fk_ledger_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 9. Anti-Fraud & Rate-Limiting Attempt Log
CREATE TABLE IF NOT EXISTS code_attempts (
    attempt_id     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        BIGINT UNSIGNED NULL,
    code_attempted VARCHAR(32) NOT NULL,
    attempt_status ENUM('success', 'invalid', 'used', 'inactive', 'expired', 'rate_limited') NOT NULL,
    ip_address     VARCHAR(45) NOT NULL,
    user_agent     VARCHAR(255) NOT NULL,
    attempt_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_attempts_ip_time (ip_address, attempt_at),
    INDEX idx_attempts_status (attempt_status)
) ENGINE=InnoDB;
