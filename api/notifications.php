<?php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
require_once '../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Student authentication required.']);
    exit();
}

$studentId = (int)$_SESSION['student_id'];
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$action = $input['action'] ?? '';
$id = isset($input['id']) ? (int)$input['id'] : 0;

if (isset($input['csrf_token']) && !verifyCsrfToken($input['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
    exit();
}

/**
 * Check if the authenticated student is an allowed recipient of notification $nid
 */
function getVisibleNotificationForStudent(PDO $pdo, int $nid, int $studentId) {
    $stmt = $pdo->prepare('
        SELECT n.*
        FROM notifications n
        WHERE n.id = ?
          AND (
            (n.target_type = "all" AND n.student_id IS NULL)
            OR (n.target_type = "student" AND n.student_id = ?)
            OR (n.student_id = ?)
            OR (n.target_type = "course" AND n.course_id IN (
                SELECT course_id FROM enrollments WHERE student_id = ? AND status = "enrolled"
            ))
          )
        LIMIT 1
    ');
    $stmt->execute([$nid, $studentId, $studentId, $studentId]);
    return $stmt->fetch();
}

if ($action === 'mark_read' && $id > 0) {
    $notif = getVisibleNotificationForStudent($pdo, $id, $studentId);
    if (!$notif) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Notification not found or access denied.']);
        exit();
    }

    $stmtIns = $pdo->prepare('INSERT IGNORE INTO notification_reads (student_id, notification_id) VALUES (?, ?)');
    $stmtIns->execute([$studentId, $id]);

    // Also update legacy column only if this row belongs exclusively to this student
    if ($notif['student_id'] !== null && (int)$notif['student_id'] === $studentId) {
        $stmtUp = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND student_id = ?');
        $stmtUp->execute([$id, $studentId]);
    }

    $unread = countStudentUnreadNotifications($pdo, $studentId);
    echo json_encode(['success' => true, 'id' => $id, 'unread_count' => $unread]);
    exit();
}

if ($action === 'mark_all') {
    $visible = fetchStudentNotifications($pdo, $studentId);
    $stmtIns = $pdo->prepare('INSERT IGNORE INTO notification_reads (student_id, notification_id) VALUES (?, ?)');
    foreach ($visible as $v) {
        if (empty($v['is_read'])) {
            $stmtIns->execute([$studentId, (int)$v['id']]);
        }
    }
    $stmtUp = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE student_id = ?');
    $stmtUp->execute([$studentId]);

    echo json_encode(['success' => true, 'unread_count' => 0]);
    exit();
}

if ($action === 'delete' && $id > 0) {
    $notif = getVisibleNotificationForStudent($pdo, $id, $studentId);
    if (!$notif) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Forbidden: Notification not found or access denied.']);
        exit();
    }

    if ($notif['student_id'] !== null && (int)$notif['student_id'] === $studentId && ($notif['target_type'] ?? 'student') === 'student') {
        $stmtDel = $pdo->prepare('DELETE FROM notifications WHERE id = ? AND student_id = ?');
        $stmtDel->execute([$id, $studentId]);
    } else {
        // Shared broadcast or course notification: dismiss only for this student
        $stmtDis = $pdo->prepare('INSERT IGNORE INTO notification_dismissals (student_id, notification_id) VALUES (?, ?)');
        $stmtDis->execute([$studentId, $id]);
    }

    $unread = countStudentUnreadNotifications($pdo, $studentId);
    echo json_encode(['success' => true, 'id' => $id, 'unread_count' => $unread]);
    exit();
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid action or missing notification ID.']);
