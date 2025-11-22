CREATE DATABASE IF NOT EXISTS malvar_cafe
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE malvar_cafe;

CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference_code VARCHAR(12) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    student_id VARCHAR(64) NOT NULL,
    contact_email VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    purpose ENUM('Study', 'Function') NOT NULL,
    persons INT NOT NULL,
    reservation_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    hours INT NOT NULL,
    projector TINYINT(1) DEFAULT 0,
    speaker TINYINT(1) DEFAULT 0,
    base_cost DECIMAL(10,2) NOT NULL,
    equipment_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
    minimum_fee_applied TINYINT(1) NOT NULL DEFAULT 0,
    total_cost DECIMAL(10,2) NOT NULL,
    downpayment_amount DECIMAL(10,2) NOT NULL,
    payment_status ENUM('unpaid','pending','verified','refunded','forfeited') NOT NULL DEFAULT 'unpaid',
    payment_proof VARCHAR(255) DEFAULT NULL,
    status ENUM('pending','approved','rejected','cancelled','no-show') NOT NULL DEFAULT 'pending',
    notes TEXT NULL,
    cancel_reason VARCHAR(255) NULL,
    cancelled_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO admin (username, password_hash)
VALUES ('admin', SHA2('admin123', 256))
ON DUPLICATE KEY UPDATE username = VALUES(username);

