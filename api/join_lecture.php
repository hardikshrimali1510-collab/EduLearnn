<?php
require_once dirname(__DIR__) . '/includes/session-check.php';

$lectureId = isset($_GET['lecture_id']) ? (int)$_GET['lecture_id'] : 0;

if ($lectureId <= 0) {
    redirect(BASE_URL . '/student/live-lectures.php');
}

// Fetch lecture
$stmt = $pdo->prepare('SELECT * FROM live_lectures WHERE id = ?');
$stmt->execute([$lectureId]);
$lecture = $stmt->fetch();

if (!$lecture) {
    redirect(BASE_URL . '/student/live-lectures.php');
}

// Record attendance join event (avoid duplicate via INSERT IGNORE / ON DUPLICATE KEY)
try {
    $stmtAtt = $pdo->prepare('INSERT INTO lecture_attendance (lecture_id, student_id, joined_at, platform) VALUES (?, ?, NOW(), ?) ON DUPLICATE KEY UPDATE joined_at = VALUES(joined_at)');
    $stmtAtt->execute([$lectureId, $_SESSION['student_id'], $lecture['platform']]);
} catch (PDOException $e) {
    error_log('EduLearn - Live Lecture Join Tracking Error: ' . $e->getMessage());
}

// Redirect student directly to the meeting URL
header('Location: ' . $lecture['meeting_link']);
exit();
?>
