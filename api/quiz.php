<?php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (isset($input['action']) && $input['action'] === 'get_quiz') {
    $stmt = $pdo->prepare('SELECT * FROM quizzes WHERE id = ? AND status = "active"');
    $stmt->execute([(int)$input['id']]);
    echo json_encode(['success' => true, 'data' => $stmt->fetch()]);
    exit();
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
