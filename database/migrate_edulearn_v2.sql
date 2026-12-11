-- ============================================================
-- EduLearn SLMS – Migration v2:
--   1. Course Enrollment Status & Clean Counts
--   2. Per-Student Assignment Deadlines (+48h on registration)
--   3. Complete Notification Management (Targets, Independent Reads, Dismissals)
-- ============================================================

-- 1. Enrollments: add status column (existing rows default to 'enrolled')
ALTER TABLE enrollments
    ADD COLUMN IF NOT EXISTS status ENUM('enrolled','pending','cancelled','rejected') NOT NULL DEFAULT 'enrolled' AFTER progress;

CREATE INDEX IF NOT EXISTS idx_enroll_course_status ON enrollments (course_id, status);

-- 2. Per-Student Assignment Deadlines
CREATE TABLE IF NOT EXISTS student_assignment_deadlines (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    student_id    INT NOT NULL,
    assignment_id INT NOT NULL,
    due_date      DATETIME NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY    uniq_stu_assign (student_id, assignment_id),
    KEY           idx_sad_due (due_date),
    CONSTRAINT    sad_stu_fk FOREIGN KEY (student_id)    REFERENCES students(id)    ON DELETE CASCADE,
    CONSTRAINT    sad_asg_fk FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Notifications: support flexible types, target_type, and course_id
ALTER TABLE notifications
    MODIFY COLUMN type VARCHAR(30) NOT NULL DEFAULT 'info',
    ADD COLUMN IF NOT EXISTS target_type ENUM('all','student','course') NOT NULL DEFAULT 'all' AFTER student_id,
    ADD COLUMN IF NOT EXISTS course_id   INT DEFAULT NULL AFTER target_type;

UPDATE notifications SET target_type = 'student' WHERE student_id IS NOT NULL AND target_type = 'all';

-- 4. Independent per-student notification read tracking
CREATE TABLE IF NOT EXISTS notification_reads (
    student_id      INT NOT NULL,
    notification_id INT NOT NULL,
    read_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY     (student_id, notification_id),
    CONSTRAINT      nr_stu_fk FOREIGN KEY (student_id)      REFERENCES students(id)      ON DELETE CASCADE,
    CONSTRAINT      nr_not_fk FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Independent per-student notification dismissal (soft-delete for shared notifications)
CREATE TABLE IF NOT EXISTS notification_dismissals (
    student_id      INT NOT NULL,
    notification_id INT NOT NULL,
    dismissed_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY     (student_id, notification_id),
    CONSTRAINT      nd_stu_fk FOREIGN KEY (student_id)      REFERENCES students(id)      ON DELETE CASCADE,
    CONSTRAINT      nd_not_fk FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
