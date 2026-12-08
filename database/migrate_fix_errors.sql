-- ============================================================
-- EduLearn SLMS – Migration: Fix Five Student Page Errors
-- Run this once against the 'edulearn' database on port 3307
-- ============================================================

-- ----------------------------------------------------------------
-- FIX 1 & 5: Create lecture_attendance
--   Resolves: live-lectures.php & attendance.php "Table doesn't exist"
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS lecture_attendance (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    lecture_id  INT NOT NULL,
    student_id  INT NOT NULL,
    joined_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    platform    VARCHAR(100) DEFAULT NULL,
    UNIQUE KEY  uniq_lecture_student (lecture_id, student_id),
    KEY         idx_student (student_id),
    CONSTRAINT  la_lec_fk  FOREIGN KEY (lecture_id)  REFERENCES live_lectures(id)  ON DELETE CASCADE,
    CONSTRAINT  la_stu_fk  FOREIGN KEY (student_id)  REFERENCES students(id)        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- FIX 2: Create lecture_watch_history
--   Resolves: recorded-lectures.php "Table doesn't exist"
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS lecture_watch_history (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    lecture_id  INT NOT NULL,
    student_id  INT NOT NULL,
    watched_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed   TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY  uniq_watch (lecture_id, student_id),
    KEY         idx_student (student_id),
    CONSTRAINT  lwh_lec_fk FOREIGN KEY (lecture_id)  REFERENCES recorded_lectures(id) ON DELETE CASCADE,
    CONSTRAINT  lwh_stu_fk FOREIGN KEY (student_id)  REFERENCES students(id)           ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- FIX 3: Add missing columns to assignment_submissions
--   Resolves: assignments.php "Unknown column 'original_filename'"
-- ----------------------------------------------------------------
ALTER TABLE assignment_submissions
    ADD COLUMN IF NOT EXISTS original_filename VARCHAR(255) DEFAULT NULL AFTER file_name,
    ADD COLUMN IF NOT EXISTS stored_filename   VARCHAR(255) DEFAULT NULL AFTER original_filename,
    ADD COLUMN IF NOT EXISTS file_path         VARCHAR(500) DEFAULT NULL AFTER stored_filename,
    ADD COLUMN IF NOT EXISTS file_size         INT          DEFAULT NULL AFTER file_path;

-- ----------------------------------------------------------------
-- FIX 4: Add missing columns to quiz_attempts
--   Resolves: quizzes.php ambiguous 'status' and missing columns
--   (The PHP query now aliases quiz_attempts.status as qa_s.status)
-- ----------------------------------------------------------------
ALTER TABLE quiz_attempts
    ADD COLUMN IF NOT EXISTS total_marks INT            DEFAULT 0    AFTER correct_answers,
    ADD COLUMN IF NOT EXISTS percentage  DECIMAL(5,2)   DEFAULT 0.00 AFTER total_marks,
    ADD COLUMN IF NOT EXISTS status      ENUM('passed','failed') DEFAULT 'failed' AFTER percentage;

-- ----------------------------------------------------------------
-- Ensure quiz_answers exists for storing individual quiz responses
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS quiz_answers (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    attempt_id         INT NOT NULL,
    question_id        INT NOT NULL,
    selected_option_id INT DEFAULT NULL,
    is_correct         TINYINT(1) DEFAULT 0,
    CONSTRAINT qa_att_fk FOREIGN KEY (attempt_id)         REFERENCES quiz_attempts(id)  ON DELETE CASCADE,
    CONSTRAINT qa_q_fk   FOREIGN KEY (question_id)        REFERENCES quiz_questions(id) ON DELETE CASCADE,
    CONSTRAINT qa_opt_fk FOREIGN KEY (selected_option_id) REFERENCES quiz_options(id)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
