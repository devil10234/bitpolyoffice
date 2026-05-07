-- ============================================================
-- BitPolyOffice — BIT Polytechnic College Office System
-- ============================================================

CREATE DATABASE IF NOT EXISTS bitpolyoffice_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bitpolyoffice_db;

CREATE TABLE users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    email      VARCHAR(100) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('student','clerk','admin') NOT NULL,
    is_active  TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE students (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT         NOT NULL UNIQUE,
    roll_number VARCHAR(20) NOT NULL UNIQUE,
    branch      VARCHAR(100) NOT NULL,
    year        TINYINT NOT NULL COMMENT '1,2,3,100=PassedOut',
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE applications (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    serial_number    VARCHAR(30)  NOT NULL UNIQUE,
    student_id       INT          NOT NULL,
    student_name     VARCHAR(100) NOT NULL,
    roll_number      VARCHAR(20)  NOT NULL,
    branch           VARCHAR(100) NOT NULL,
    year             TINYINT      NOT NULL,
    purpose          ENUM('Bank Loan','Scholarship','Passport','Bus Pass','Other') NOT NULL,
    other_purpose    VARCHAR(200) NULL,
    status           ENUM('Pending','Approved','Printed') DEFAULT 'Pending',
    processed_by     INT NULL,
    approved_at      DATETIME NULL,
    printed_at       DATETIME NULL,
    certificate_file VARCHAR(255) NULL,
    created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE tc_applications (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    serial_number    VARCHAR(30)  NOT NULL UNIQUE,
    student_id       INT          NOT NULL,
    student_name     VARCHAR(100) NOT NULL,
    roll_number      VARCHAR(20)  NOT NULL,
    branch           VARCHAR(100) NOT NULL,
    reason           TEXT NULL,
    clearance_file   VARCHAR(255) NOT NULL,
    status           ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
    processed_by     INT NULL,
    approved_at      DATETIME NULL,
    remarks          TEXT NULL,
    certificate_file VARCHAR(255) NULL,
    print_count      INT DEFAULT 0,
    created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT  NOT NULL,
    message    TEXT NOT NULL,
    type       ENUM('info','success','warning','error') DEFAULT 'info',
    ref_id     INT NULL,
    ref_type   VARCHAR(20) NULL,
    is_read    TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE audit_logs (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    ref_id         INT          NOT NULL,
    ref_type       VARCHAR(20)  NOT NULL,
    action         VARCHAR(100) NOT NULL,
    performed_by   INT          NOT NULL,
    performed_name VARCHAR(100) NOT NULL,
    performed_role VARCHAR(20)  NOT NULL,
    remarks        TEXT NULL,
    created_at     DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE settings (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_val TEXT NULL,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE notices (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(200) NOT NULL,
    content    TEXT         NOT NULL,
    created_by INT          NOT NULL,
    is_active  TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE documents (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(200) NOT NULL,
    filename    VARCHAR(255) NOT NULL,
    file_type   VARCHAR(50)  NOT NULL,
    uploaded_by INT          NOT NULL,
    is_active   TINYINT(1) DEFAULT 1,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Default Settings
INSERT INTO settings (setting_key, setting_val) VALUES
('college_name',         'BIT College Polytechnic Institute'),
('college_address',      'College Road, Your City, State - 416001'),
('college_phone',        '+91-XXXXXXXXXX'),
('college_email',        'info@bitcollege.edu'),
('principal_name',       'Principal Name'),
('principal_salutation', 'Dr.'),
('principal_signature',  ''),
('college_logo',         ''),
('app_name',             'BitPolyOffice'),
('support_email',        'devendrathawari4444@gmail.com'),
('footer_text',          '&copy; Copyright Devendra Thawari');

-- Run fix_passwords.php after importing to set correct passwords
INSERT INTO users (name, username, email, password, role) VALUES
('System Administrator','admin', 'admin@bitcollege.edu', 'FIX_NEEDED','admin'),
('Rajesh Kumar',        'clerk1','clerk1@bitcollege.edu','FIX_NEEDED','clerk'),
('Priya Sharma',        'clerk2','clerk2@bitcollege.edu','FIX_NEEDED','clerk'),
('Amit Patel',          'ce001', 'amit@student.bc.edu',  'FIX_NEEDED','student'),
('Sneha Desai',         'ce002', 'sneha@student.bc.edu', 'FIX_NEEDED','student'),
('Ravi Mehta',          'me001', 'ravi@student.bc.edu',  'FIX_NEEDED','student'),
('Pooja Joshi',         'it001', 'pooja@student.bc.edu', 'FIX_NEEDED','student');

INSERT INTO students (user_id,roll_number,branch,year)
SELECT id,'CE001','Computer Engineering',1     FROM users WHERE username='ce001';
INSERT INTO students (user_id,roll_number,branch,year)
SELECT id,'CE002','Computer Engineering',2     FROM users WHERE username='ce002';
INSERT INTO students (user_id,roll_number,branch,year)
SELECT id,'ME001','Mechanical Engineering',3   FROM users WHERE username='me001';
INSERT INTO students (user_id,roll_number,branch,year)
SELECT id,'IT001','Mining',100 FROM users WHERE username='it001';
