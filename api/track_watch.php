<?php
require_once dirname(__DIR__) . '/includes/session-check.php';

$lectureId = isset($_POST['lecture_id']) ? (int)$_POST['lecture_id'] : (isset($_GET['lecture_id']) ? (int)$_GET['lecture_id'] : 0);

if ($lectureId > 0 && isset($_SESSION['student_id'])) {
    try {
        $stmt = $pdo->prepare('INSERT INTO lecture_watch_history (lecture_id, student_id, watched_at, completed) VALUES (?, ?, NOW(), 1) ON DUPLICATE KEY UPDATE watched_at = NOW(), completed = 1');
        $stmt->execute([$lectureId, $_SESSION['student_id']]);
        echo json_encode(['success' => true]);
        exit();
    } catch (PDOException $e) {
        error_log('EduLearn - Track Watch Error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit();
    }
}
echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
exit();
?>
