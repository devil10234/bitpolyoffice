-- ============================================================
-- BitPolyOffice — Migration v2
-- Run this SQL in phpMyAdmin → select bitpolyoffice_db → SQL tab
-- ============================================================

USE bitpolyoffice_db;

-- Exam Applications table
CREATE TABLE IF NOT EXISTS exam_applications (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    serial_number    VARCHAR(30)   NOT NULL UNIQUE,
    student_id       INT           NOT NULL,
    student_name     VARCHAR(100)  NOT NULL,
    roll_number      VARCHAR(20)   NOT NULL,
    branch           VARCHAR(100)  NOT NULL,
    year             TINYINT       NOT NULL,
    exam_type        ENUM('Regular','Back') NOT NULL,
    exam_form_file   VARCHAR(255)  NOT NULL,
    fee_receipt_file VARCHAR(255)  NOT NULL,
    status           ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
    processed_by     INT           NULL,
    processed_at     DATETIME      NULL,
    clerk_remark     TEXT          NULL,
    created_at       DATETIME      DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
);
