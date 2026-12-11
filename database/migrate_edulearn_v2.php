<?php
require_once dirname(__DIR__) . '/config/db.php';

echo "=== Running EduLearn Migration v2 ===\n";

$steps = [
    "Add enrollments.status" => function(PDO $pdo) {
        $cols = $pdo->query("DESCRIBE enrollments")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('status', $cols)) {
            $pdo->exec("ALTER TABLE enrollments ADD COLUMN status ENUM('enrolled','pending','cancelled','rejected') NOT NULL DEFAULT 'enrolled' AFTER progress");
        }
        try {
            $pdo->exec("CREATE INDEX idx_enroll_course_status ON enrollments (course_id, status)");
        } catch (PDOException $e) {
            // Index already exists
        }
    },
    "Create student_assignment_deadlines" => function(PDO $pdo) {
        $pdo->exec("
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    },
    "Upgrade notifications table" => function(PDO $pdo) {
        $pdo->exec("ALTER TABLE notifications MODIFY COLUMN type VARCHAR(30) NOT NULL DEFAULT 'info'");
        $cols = $pdo->query("DESCRIBE notifications")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('target_type', $cols)) {
            $pdo->exec("ALTER TABLE notifications ADD COLUMN target_type ENUM('all','student','course') NOT NULL DEFAULT 'all' AFTER student_id");
        }
        if (!in_array('course_id', $cols)) {
            $pdo->exec("ALTER TABLE notifications ADD COLUMN course_id INT DEFAULT NULL AFTER target_type");
            try {
                $pdo->exec("ALTER TABLE notifications ADD CONSTRAINT fk_notif_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE");
            } catch (PDOException $e) {
                // Ignore if FK already exists
            }
        }
        $pdo->exec("UPDATE notifications SET target_type = 'student' WHERE student_id IS NOT NULL");
    },
    "Create notification_reads" => function(PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS notification_reads (
                student_id      INT NOT NULL,
                notification_id INT NOT NULL,
                read_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY     (student_id, notification_id),
                CONSTRAINT      nr_stu_fk FOREIGN KEY (student_id)      REFERENCES students(id)      ON DELETE CASCADE,
                CONSTRAINT      nr_not_fk FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        // Migrate existing personal/read rows to notification_reads where student_id IS NOT NULL and is_read = 1
        $pdo->exec("INSERT IGNORE INTO notification_reads (student_id, notification_id) SELECT student_id, id FROM notifications WHERE student_id IS NOT NULL AND is_read = 1");
    },
    "Create notification_dismissals" => function(PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS notification_dismissals (
                student_id      INT NOT NULL,
                notification_id INT NOT NULL,
                dismissed_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY     (student_id, notification_id),
                CONSTRAINT      nd_stu_fk FOREIGN KEY (student_id)      REFERENCES students(id)      ON DELETE CASCADE,
                CONSTRAINT      nd_not_fk FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
];

foreach ($steps as $label => $fn) {
    $fn($pdo);
    echo "✅ $label\n";
}
echo "Migration v2 complete!\n";
