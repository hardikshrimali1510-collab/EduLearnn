<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__DIR__) . '/config/db.php';

// Strict Role-Based Access Control:
// If a student attempts to access admin pages, redirect to student dashboard
if (isLoggedIn() && !isAdminLoggedIn()) {
    redirect(BASE_URL . '/student/dashboard.php');
}

// Redirect if not logged in as admin
if (!isAdminLoggedIn()) {
    redirect(BASE_URL . '/auth/admin-login.php');
}

// Verify valid admin account from database
try {
    $stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['admin_id']]);
    $currentAdmin = $stmt->fetch();

    if (!$currentAdmin) {
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email'], $_SESSION['role']);
        redirect(BASE_URL . '/auth/admin-login.php');
    }

    if (!empty($currentAdmin['theme'])) {
        $_SESSION['theme'] = $currentAdmin['theme'];
    }
} catch (PDOException $e) {
    error_log('EduLearn - Admin Session Validation Error: ' . $e->getMessage());
}
?>
