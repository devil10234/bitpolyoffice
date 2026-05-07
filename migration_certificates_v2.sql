-- Migration: Smart Certificate Management System
-- Audit trail for certificate access and downloads

USE bitpolyoffice_db;

CREATE TABLE IF NOT EXISTS certificate_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    app_id INT NOT NULL,
    app_type ENUM('bonafide','tc','exam') NOT NULL,
    student_id INT,
    issued_by INT,
    issued_name VARCHAR(255),
    issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_accessed TIMESTAMP NULL,
    access_count INT DEFAULT 0,
    downloaded_count INT DEFAULT 0,
    ip_address VARCHAR(45),
    user_agent TEXT,
    
    INDEX (app_id),
    INDEX (app_type),
    INDEX (student_id),
    INDEX (issued_at)
);
