-- ============================================================
-- BitPolyOffice — Migration v3
-- Run this in phpMyAdmin → select bitpolyoffice_db → SQL tab
-- ============================================================
USE bitpolyoffice_db;

-- 1. Extend students table with all profile fields
ALTER TABLE students
  ADD COLUMN IF NOT EXISTS father_name      VARCHAR(100) NULL AFTER year,
  ADD COLUMN IF NOT EXISTS mother_name      VARCHAR(100) NULL AFTER father_name,
  ADD COLUMN IF NOT EXISTS caste            VARCHAR(80)  NULL AFTER mother_name,
  ADD COLUMN IF NOT EXISTS religion         VARCHAR(80)  NULL AFTER caste,
  ADD COLUMN IF NOT EXISTS nationality      VARCHAR(80)  DEFAULT 'INDIAN' AFTER religion,
  ADD COLUMN IF NOT EXISTS enrollment_no    VARCHAR(50)  NULL AFTER nationality,
  ADD COLUMN IF NOT EXISTS date_of_birth    DATE         NULL AFTER enrollment_no,
  ADD COLUMN IF NOT EXISTS dob_in_words     VARCHAR(200) NULL AFTER date_of_birth,
  ADD COLUMN IF NOT EXISTS place_of_birth   VARCHAR(100) NULL AFTER dob_in_words,
  ADD COLUMN IF NOT EXISTS tahsil           VARCHAR(100) NULL AFTER place_of_birth,
  ADD COLUMN IF NOT EXISTS district         VARCHAR(100) NULL AFTER tahsil,
  ADD COLUMN IF NOT EXISTS admission_reg_no VARCHAR(50)  NULL AFTER district,
  ADD COLUMN IF NOT EXISTS discharge_no     VARCHAR(50)  NULL AFTER admission_reg_no,
  ADD COLUMN IF NOT EXISTS leaving_reason   TEXT         NULL AFTER discharge_no,
  ADD COLUMN IF NOT EXISTS held_in          VARCHAR(100) NULL AFTER leaving_reason,
  ADD COLUMN IF NOT EXISTS fee_status       VARCHAR(100) NULL AFTER held_in,
  ADD COLUMN IF NOT EXISTS class_from       VARCHAR(50)  NULL AFTER fee_status,
  ADD COLUMN IF NOT EXISTS class_till       VARCHAR(50)  NULL AFTER class_from;

-- 2. Exam applications — add semester field, drop unique year constraint on pending
ALTER TABLE exam_applications
  ADD COLUMN IF NOT EXISTS semester VARCHAR(20) NULL AFTER exam_type;

-- 3. Fix department name in existing students data
UPDATE students SET branch = 'Mining' WHERE branch = 'Information Technology';

-- 4. Exam applications table (create if not exists)
CREATE TABLE IF NOT EXISTS exam_applications (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    serial_number    VARCHAR(30)   NOT NULL UNIQUE,
    student_id       INT           NOT NULL,
    student_name     VARCHAR(100)  NOT NULL,
    roll_number      VARCHAR(20)   NOT NULL,
    branch           VARCHAR(100)  NOT NULL,
    year             TINYINT       NOT NULL,
    exam_type        ENUM('Regular','Back') NOT NULL,
    semester         VARCHAR(20)   NULL,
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

SELECT 'Migration v3 complete!' AS status;
