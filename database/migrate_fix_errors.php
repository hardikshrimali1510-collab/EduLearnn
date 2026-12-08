<?php
/**
 * EduLearn SLMS - Database Migration Script
 * Fixes all five missing tables / columns without touching existing data.
 */

$pdo = new PDO(
    "mysql:host=127.0.0.1;port=3307;dbname=edulearn;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$fixes = [];
$errors = [];

function run($pdo, $label, $sql) {
    global $fixes, $errors;
    try {
        $pdo->exec($sql);
        $fixes[] = "✅ $label";
    } catch (PDOException $e) {
        $errors[] = "❌ $label — " . $e->getMessage();
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// FIX 1 & 5: Create lecture_attendance table (used by live-lectures.php,
//             attendance.php, join_lecture.php API)
// ─────────────────────────────────────────────────────────────────────────────
run($pdo, "Create lecture_attendance", "
    CREATE TABLE IF NOT EXISTS lecture_attendance (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        lecture_id  INT NOT NULL,
        student_id  INT NOT NULL,
        joined_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        platform    VARCHAR(100) DEFAULT NULL,
        UNIQUE KEY  uniq_lecture_student (lecture_id, student_id),
        KEY         idx_student (student_id),
        CONSTRAINT  la_lec_fk  FOREIGN KEY (lecture_id)  REFERENCES live_lectures(id) ON DELETE CASCADE,
        CONSTRAINT  la_stu_fk  FOREIGN KEY (student_id)  REFERENCES students(id)      ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ─────────────────────────────────────────────────────────────────────────────
// FIX 2: Create lecture_watch_history table (used by recorded-lectures.php,
//         track_watch.php API)
// ─────────────────────────────────────────────────────────────────────────────
run($pdo, "Create lecture_watch_history", "
    CREATE TABLE IF NOT EXISTS lecture_watch_history (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        lecture_id  INT NOT NULL,
        student_id  INT NOT NULL,
        watched_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        completed   TINYINT(1) NOT NULL DEFAULT 0,
        UNIQUE KEY  uniq_watch (lecture_id, student_id),
        KEY         idx_student (student_id),
        CONSTRAINT  lwh_lec_fk FOREIGN KEY (lecture_id)  REFERENCES recorded_lectures(id) ON DELETE CASCADE,
        CONSTRAINT  lwh_stu_fk FOREIGN KEY (student_id)  REFERENCES students(id)          ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ─────────────────────────────────────────────────────────────────────────────
// FIX 3: Add missing columns to assignment_submissions
// ─────────────────────────────────────────────────────────────────────────────
$asCols = $pdo->query("DESCRIBE assignment_submissions")->fetchAll(PDO::FETCH_COLUMN);

if (!in_array('original_filename', $asCols)) {
    run($pdo, "Add assignment_submissions.original_filename",
        "ALTER TABLE assignment_submissions ADD COLUMN original_filename VARCHAR(255) DEFAULT NULL AFTER file_name");
}
if (!in_array('stored_filename', $asCols)) {
    run($pdo, "Add assignment_submissions.stored_filename",
        "ALTER TABLE assignment_submissions ADD COLUMN stored_filename VARCHAR(255) DEFAULT NULL AFTER original_filename");
}
if (!in_array('file_path', $asCols)) {
    run($pdo, "Add assignment_submissions.file_path",
        "ALTER TABLE assignment_submissions ADD COLUMN file_path VARCHAR(500) DEFAULT NULL AFTER stored_filename");
}
if (!in_array('file_size', $asCols)) {
    run($pdo, "Add assignment_submissions.file_size",
        "ALTER TABLE assignment_submissions ADD COLUMN file_size INT DEFAULT NULL AFTER file_path");
}

// ─────────────────────────────────────────────────────────────────────────────
// FIX 4: Add missing columns to quiz_attempts
//   quizzes.php uses: total_marks, percentage, status in quiz_attempts
// ─────────────────────────────────────────────────────────────────────────────
$qaCols = $pdo->query("DESCRIBE quiz_attempts")->fetchAll(PDO::FETCH_COLUMN);

if (!in_array('total_marks', $qaCols)) {
    run($pdo, "Add quiz_attempts.total_marks",
        "ALTER TABLE quiz_attempts ADD COLUMN total_marks INT DEFAULT 0 AFTER correct_answers");
}
if (!in_array('percentage', $qaCols)) {
    run($pdo, "Add quiz_attempts.percentage",
        "ALTER TABLE quiz_attempts ADD COLUMN percentage DECIMAL(5,2) DEFAULT 0.00 AFTER total_marks");
}
if (!in_array('status', $qaCols)) {
    run($pdo, "Add quiz_attempts.status",
        "ALTER TABLE quiz_attempts ADD COLUMN status ENUM('passed','failed') DEFAULT 'failed' AFTER percentage");
}

// ─────────────────────────────────────────────────────────────────────────────
// REPORT
// ─────────────────────────────────────────────────────────────────────────────
echo "\n=== EduLearn DB Migration Results ===\n\n";
foreach ($fixes as $f) echo $f . "\n";
if ($errors) {
    echo "\n--- Errors ---\n";
    foreach ($errors as $e) echo $e . "\n";
}

echo "\n\n=== Final Schema Check ===\n";
echo "\n--- assignment_submissions columns ---\n";
foreach ($pdo->query("DESCRIBE assignment_submissions") as $r) {
    echo "  {$r['Field']} | {$r['Type']}\n";
}
echo "\n--- quiz_attempts columns ---\n";
foreach ($pdo->query("DESCRIBE quiz_attempts") as $r) {
    echo "  {$r['Field']} | {$r['Type']}\n";
}
echo "\n--- lecture_attendance columns ---\n";
foreach ($pdo->query("DESCRIBE lecture_attendance") as $r) {
    echo "  {$r['Field']} | {$r['Type']}\n";
}
echo "\n--- lecture_watch_history columns ---\n";
foreach ($pdo->query("DESCRIBE lecture_watch_history") as $r) {
    echo "  {$r['Field']} | {$r['Type']}\n";
}
echo "\nDone.\n";
