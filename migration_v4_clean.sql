-- ============================================================
-- BitPolyOffice v4 Clean Migration
-- Adds TC/Bonafide certificate fields + Email notification
-- NO HOD, Principal, or Attendance modules
-- ============================================================

USE bitpolyoffice_db;

-- Add TC/Bonafide required fields to students table
ALTER TABLE students 
    ADD COLUMN IF NOT EXISTS father_name VARCHAR(100) NULL AFTER year,
    ADD COLUMN IF NOT EXISTS mother_name VARCHAR(100) NULL AFTER father_name,
    ADD COLUMN IF NOT EXISTS nationality VARCHAR(50) DEFAULT 'INDIAN' AFTER mother_name,
    ADD COLUMN IF NOT EXISTS caste VARCHAR(50) NULL AFTER nationality,
    ADD COLUMN IF NOT EXISTS religion VARCHAR(50) NULL AFTER caste,
    ADD COLUMN IF NOT EXISTS dob DATE NULL AFTER religion,
    ADD COLUMN IF NOT EXISTS dob_in_words VARCHAR(200) NULL AFTER dob,
    ADD COLUMN IF NOT EXISTS enrollment_no VARCHAR(50) NULL AFTER dob_in_words,
    ADD COLUMN IF NOT EXISTS admission_reg_no VARCHAR(50) NULL AFTER enrollment_no,
    ADD COLUMN IF NOT EXISTS place_of_birth VARCHAR(100) NULL AFTER admission_reg_no,
    ADD COLUMN IF NOT EXISTS tahsil VARCHAR(100) NULL AFTER place_of_birth,
    ADD COLUMN IF NOT EXISTS district VARCHAR(100) NULL AFTER tahsil,
    ADD COLUMN IF NOT EXISTS admission_date DATE NULL AFTER district;

-- Add notice date and email tracking to notices table
ALTER TABLE notices 
    ADD COLUMN IF NOT EXISTS notice_date DATE NOT NULL DEFAULT (CURDATE()) AFTER content,
    ADD COLUMN IF NOT EXISTS email_sent TINYINT(1) DEFAULT 0 AFTER notice_date,
    ADD COLUMN IF NOT EXISTS sent_by INT NULL AFTER email_sent,
    ADD FOREIGN KEY IF NOT EXISTS (sent_by) REFERENCES users(id) ON DELETE SET NULL;

-- Ensure notices table exists
CREATE TABLE IF NOT EXISTS notices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    notice_date DATE NOT NULL DEFAULT (CURDATE()),
    email_sent TINYINT(1) DEFAULT 0,
    sent_by INT NULL,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (sent_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Add indexes for better performance
CREATE INDEX IF NOT EXISTS idx_students_branch ON students(branch);
CREATE INDEX IF NOT EXISTS idx_students_year ON students(year);
CREATE INDEX IF NOT EXISTS idx_students_enrollment ON students(enrollment_no);

-- Update email settings if needed
INSERT INTO settings (setting_key, setting_val) VALUES
('smtp_host', 'smtp.gmail.com'),
('smtp_port', '587'),
('smtp_username', ''),
('smtp_password', ''),
('smtp_from_email', 'noreply@bitedu.co.in'),
('smtp_from_name', 'BIT Polytechnic'),
('email_notifications_enabled', '1'),
('auto_email_notices', '1')
ON DUPLICATE KEY UPDATE setting_key=setting_key;

-- Add audit_logs table if missing
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ref_id INT NULL,
    ref_type VARCHAR(50) NULL,
    action TEXT NOT NULL,
    performed_by INT NULL,
    performed_name VARCHAR(100) NULL,
    performed_role VARCHAR(20) NULL,
    remarks TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (performed_by) REFERENCES users(id) ON DELETE SET NULL
);

COMMIT;

-- ============================================================
-- Migration Complete!
-- ============================================================
-- What's new:
-- ✅ TC fields: father_name, mother_name, DOB, caste, religion, etc.
-- ✅ Bonafide session auto-fetch from active sessions
-- ✅ Email notifications for notices
-- ✅ Enhanced student profile fields
-- ============================================================
