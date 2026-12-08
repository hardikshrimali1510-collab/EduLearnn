<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true) ?: $_POST;
    $theme = isset($data['theme']) ? strtolower(trim($data['theme'])) : 'light';
    if (!in_array($theme, ['light', 'dark'])) {
        $theme = 'light';
    }

    $_SESSION['theme'] = $theme;

    try {
        if (isLoggedIn() && isset($_SESSION['student_id'])) {
            $stmt = $pdo->prepare("UPDATE students SET theme = ? WHERE id = ?");
            $stmt->execute([$theme, (int)$_SESSION['student_id']]);
        } elseif (isAdminLoggedIn() && isset($_SESSION['admin_id'])) {
            $stmt = $pdo->prepare("UPDATE admins SET theme = ? WHERE id = ?");
            $stmt->execute([$theme, (int)$_SESSION['admin_id']]);
        }
        echo json_encode(['success' => true, 'theme' => $theme]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage(), 'theme' => $theme]);
    }
    exit();
}

$currentTheme = $_SESSION['theme'] ?? 'light';
echo json_encode(['theme' => $currentTheme]);
exit();
