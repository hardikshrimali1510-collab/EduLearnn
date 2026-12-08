<?php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (isset($input['action']) && $input['action'] === 'mark_read') {
    $id = (int)$input['id'];
    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ?');
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit();
}

if (isset($input['action']) && $input['action'] === 'mark_all') {
    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE student_id = ? OR student_id IS NULL');
    $stmt->execute([$_SESSION['student_id']]);
    echo json_encode(['success' => true]);
    exit();
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
