<?php
$files = [
    'C:/xampp/htdocs/edulearn/student/live-lectures.php',
    'C:/xampp/htdocs/edulearn/student/recorded-lectures.php',
    'C:/xampp/htdocs/edulearn/student/assignments.php',
    'C:/xampp/htdocs/edulearn/student/quizzes.php',
    'C:/xampp/htdocs/edulearn/student/attendance.php',
    'C:/xampp/htdocs/edulearn/api/join_lecture.php',
    'C:/xampp/htdocs/edulearn/api/track_watch.php',
    'C:/xampp/htdocs/edulearn/api/assignment.php',
    'C:/xampp/htdocs/edulearn/admin/live-lectures.php',
    'C:/xampp/htdocs/edulearn/admin/recorded-lectures.php',
];

echo "=== PHP Syntax Check ===\n";
foreach ($files as $f) {
    $output = shell_exec("\"C:/xampp/php/php.exe\" -l \"$f\" 2>&1");
    $base = basename($f);
    echo str_pad($base, 30) . ": " . trim($output) . "\n";
}

echo "\n=== DB Query Validation ===\n";
$pdo = new PDO(
    "mysql:host=127.0.0.1;port=3307;dbname=edulearn;charset=utf8mb4",
    "root", "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$tests = [
    // Test 1: live-lectures.php subquery on lecture_attendance
    'live-lectures (lecture_attendance subquery)' => [
        "SELECT l.*, c.title as course_title,
          (SELECT COUNT(*) FROM lecture_attendance WHERE lecture_id = l.id AND student_id = 1) as has_joined,
          (SELECT COUNT(*) FROM lecture_attendance WHERE lecture_id = l.id) as total_attendees
         FROM live_lectures l JOIN courses c ON l.course_id = c.id LIMIT 1",
        []
    ],
    // Test 2: recorded-lectures.php subquery on lecture_watch_history
    'recorded-lectures (watch_history subquery)' => [
        "SELECT r.*, c.title as course_title,
          (SELECT COUNT(*) FROM lecture_watch_history WHERE lecture_id = r.id AND student_id = 1) as has_watched
         FROM recorded_lectures r JOIN courses c ON r.course_id = c.id LIMIT 1",
        []
    ],
    // Test 3: assignments.php - original_filename column
    'assignments (original_filename column)' => [
        "SELECT s.id, s.file_name, s.original_filename, s.stored_filename, s.file_path, s.file_size
         FROM assignment_submissions s LIMIT 1",
        []
    ],
    // Test 4: quizzes.php - fixed ambiguous status
    'quizzes (status alias fix)' => [
        "SELECT q.id, q.title, q.status as quiz_status,
          (SELECT qa_s.status FROM quiz_attempts qa_s WHERE qa_s.quiz_id = q.id AND qa_s.student_id = 1 ORDER BY qa_s.attempted_at DESC LIMIT 1) as last_status
         FROM quizzes q LIMIT 1",
        []
    ],
    // Test 5: attendance.php - lecture_attendance JOIN
    'attendance (lecture_attendance join)' => [
        "SELECT la.id, la.joined_at, la.platform, l.topic as lecture_topic, l.faculty_name, l.duration_mins, c.title as course_title
         FROM lecture_attendance la
         JOIN live_lectures l ON la.lecture_id = l.id
         JOIN courses c ON l.course_id = c.id
         WHERE la.student_id = 1 ORDER BY la.joined_at DESC",
        []
    ],
    // Test 6: quiz_attempts - new columns
    'quiz_attempts (total_marks, percentage, status)' => [
        "SELECT id, score, total_marks, percentage, status FROM quiz_attempts LIMIT 1",
        []
    ],
];

foreach ($tests as $label => [$sql, $params]) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        echo "✅ $label — OK (" . count($rows) . " rows)\n";
    } catch (PDOException $e) {
        echo "❌ $label — " . $e->getMessage() . "\n";
    }
}

echo "\nAll tests complete.\n";
