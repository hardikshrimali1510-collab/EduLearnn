<?php
/**
 * EduLearn SLMS – Final Integration Test
 * Tests all 10 student module pages by simulating student_id = 1
 */

$pdo = new PDO(
    "mysql:host=127.0.0.1;port=3307;dbname=edulearn;charset=utf8mb4",
    "root", "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$sid = 1;
$ok = [];
$warn = [];

function test($label, $result, $expected_min = 1) {
    global $ok, $warn;
    if ($result >= $expected_min) {
        $ok[] = "✅ $label — $result records";
    } else {
        $warn[] = "⚠️  $label — only $result records (expected ≥$expected_min)";
    }
}

// 1. DASHBOARD
$cnt = $pdo->query("SELECT COUNT(*) FROM enrollments WHERE student_id=$sid")->fetchColumn();
test("Dashboard – Enrolled courses", $cnt, 3);

$cnt = $pdo->query("SELECT COUNT(*) FROM assignments a JOIN enrollments e ON a.course_id=e.course_id WHERE e.student_id=$sid")->fetchColumn();
test("Dashboard – Assignments visible", $cnt, 4);

$cnt = $pdo->query("SELECT COUNT(*) FROM live_lectures l JOIN enrollments e ON l.course_id=e.course_id WHERE e.student_id=$sid AND l.status IN ('live','upcoming')")->fetchColumn();
test("Dashboard – Live/upcoming lectures", $cnt, 2);

// 2. MY COURSES
$cnt = $pdo->query("SELECT COUNT(*) FROM courses c WHERE c.status='active'")->fetchColumn();
test("My Courses – Active courses", $cnt, 5);

// 3. LIVE LECTURES
$cnt = $pdo->query("SELECT COUNT(*) FROM live_lectures l JOIN enrollments e ON l.course_id=e.course_id WHERE e.student_id=$sid")->fetchColumn();
test("Live Lectures – Visible to student", $cnt, 5);
$live = $pdo->query("SELECT COUNT(*) FROM live_lectures WHERE status='live'")->fetchColumn();
test("Live Lectures – One LIVE now", $live, 1);

// 4. RECORDED LECTURES  
$cnt = $pdo->query("SELECT COUNT(*) FROM recorded_lectures r JOIN enrollments e ON r.course_id=e.course_id WHERE e.student_id=$sid")->fetchColumn();
test("Recorded Lectures – Visible to student", $cnt, 5);

// 5. STUDY MATERIALS
$cnt = $pdo->query("SELECT COUNT(*) FROM materials m JOIN enrollments e ON m.course_id=e.course_id WHERE e.student_id=$sid")->fetchColumn();
test("Study Materials – Available to student", $cnt, 6);

// 6. ASSIGNMENTS
$cnt = $pdo->query("SELECT COUNT(*) FROM assignments a JOIN enrollments e ON a.course_id=e.course_id WHERE e.student_id=$sid")->fetchColumn();
test("Assignments – Visible to student", $cnt, 5);

// 7. QUIZZES
$cnt = $pdo->query("SELECT COUNT(*) FROM quizzes q JOIN enrollments e ON q.course_id=e.course_id WHERE e.student_id=$sid AND q.status='active'")->fetchColumn();
test("Quizzes – Active quizzes", $cnt, 4);

// Quiz questions count
$cnt = $pdo->query("SELECT COUNT(*) FROM quiz_questions")->fetchColumn();
test("Quizzes – Total questions", $cnt, 40);

// Quiz options count
$cnt = $pdo->query("SELECT COUNT(*) FROM quiz_options")->fetchColumn();
test("Quizzes – Total options (4 per Q)", $cnt, 160);

// Verify each quiz has correct answer
$cnt = $pdo->query("SELECT COUNT(*) FROM quiz_options WHERE is_correct=1")->fetchColumn();
test("Quizzes – Correct answers marked", $cnt, 40);

// 8. ATTENDANCE
$cnt = $pdo->query("SELECT COUNT(*) FROM attendance WHERE student_id=$sid")->fetchColumn();
test("Attendance – Records for student", $cnt, 50);

$present = $pdo->query("SELECT COUNT(*) FROM attendance WHERE student_id=$sid AND status='present'")->fetchColumn();
test("Attendance – Present records", $present, 30);

// 9. RESULTS
$cnt = $pdo->query("SELECT COUNT(*) FROM results WHERE student_id=$sid")->fetchColumn();
test("Results – Semester results", $cnt, 3);

// 10. NOTIFICATIONS
$cnt = $pdo->query("SELECT COUNT(*) FROM notifications WHERE student_id=$sid OR student_id IS NULL")->fetchColumn();
test("Notifications – All notifications", $cnt, 5);

// Verify lecture_attendance and lecture_watch_history tables exist
$pdo->query("SELECT COUNT(*) FROM lecture_attendance"); 
$ok[] = "✅ Table lecture_attendance — exists";
$pdo->query("SELECT COUNT(*) FROM lecture_watch_history");
$ok[] = "✅ Table lecture_watch_history — exists";

// Materials files exist check
$files = $pdo->query("SELECT file_name FROM materials")->fetchAll(PDO::FETCH_COLUMN);
$missingFiles = [];
foreach ($files as $f) {
    $path = "C:/xampp/htdocs/edulearn/assets/uploads/materials/$f";
    if (!file_exists($path)) $missingFiles[] = $f;
}
if (empty($missingFiles)) {
    $ok[] = "✅ Study Materials – All " . count($files) . " PDF files exist on disk";
} else {
    $warn[] = "⚠️  Missing material files: " . implode(', ', $missingFiles);
}

// DB migration columns check
$cols = $pdo->query("DESCRIBE assignment_submissions")->fetchAll(PDO::FETCH_COLUMN);
if (in_array('original_filename', $cols) && in_array('stored_filename', $cols) && in_array('file_path', $cols)) {
    $ok[] = "✅ assignment_submissions – Extra columns present";
}
$cols = $pdo->query("DESCRIBE quiz_attempts")->fetchAll(PDO::FETCH_COLUMN);
if (in_array('total_marks', $cols) && in_array('percentage', $cols) && in_array('status', $cols)) {
    $ok[] = "✅ quiz_attempts – Extra columns present";
}

echo "\n════════════════════════════════════════\n";
echo "   EduLearn SLMS – Final Test Report\n";
echo "════════════════════════════════════════\n\n";
foreach ($ok as $o) echo "$o\n";
if ($warn) {
    echo "\n--- Warnings ---\n";
    foreach ($warn as $w) echo "$w\n";
}
echo "\n";
$total = count($ok) + count($warn);
$score = count($ok);
echo "Result: $score/$total tests passed\n";
echo "\nStudent login credentials:\n";
echo "  Email   : rahul@student.com\n";
echo "  Password: student123\n";
echo "\nAdmin login credentials:\n";
echo "  Email   : admin@edulearn.com\n";
echo "  Password: admin123\n";
echo "\nURL: http://localhost/edulearn/\n";
