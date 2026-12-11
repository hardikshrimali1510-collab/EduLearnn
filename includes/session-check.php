<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__DIR__) . '/config/db.php';

// Strict Role-Based Access Control:
// If an admin attempts to access student pages, redirect to admin dashboard
if (isAdminLoggedIn() && !isLoggedIn()) {
    redirect(BASE_URL . '/admin/dashboard.php');
}

// Redirect if not logged in as student
if (!isLoggedIn()) {
    redirect(BASE_URL . '/auth/student-login.php');
}

// Verify active student account from database
try {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE id = ? AND status = "active" LIMIT 1');
    $stmt->execute([$_SESSION['student_id']]);
    $currentStudent = $stmt->fetch();

    if (!$currentStudent) {
        unset($_SESSION['student_id'], $_SESSION['student_name'], $_SESSION['student_email'], $_SESSION['role']);
        redirect(BASE_URL . '/auth/student-login.php');
    }

    if (!empty($currentStudent['theme'])) {
        $_SESSION['theme'] = $currentStudent['theme'];
    }

    // Unread notifications count (independent per-student reads + excluding dismissed notifications)
    try {
        $unreadCount = countStudentUnreadNotifications($pdo, (int)$_SESSION['student_id']);
    } catch (PDOException $innerEx) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE (student_id = ? OR student_id IS NULL) AND is_read = 0');
        $stmt->execute([$_SESSION['student_id']]);
        $unreadCount = (int)$stmt->fetchColumn();
    }
} catch (PDOException $e) {
    error_log('EduLearn - Student Session Validation Error: ' . $e->getMessage());
    $unreadCount = 0;
}
?>
