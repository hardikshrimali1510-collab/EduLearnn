<?php
date_default_timezone_set('Asia/Kolkata');

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'edulearn');
define('BASE_URL', 'http://localhost/edulearn');
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    $pdo->exec("SET time_zone = '+05:30'");
} catch (PDOException $e) {
    die("Database Connection Error: " . $e->getMessage());
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function redirect($url) {
    header('Location: ' . $url);
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['student_id']);
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function formatDate($date) {
    return date('d M Y', strtotime($date));
}

function formatDateTime($datetime) {
    return date('d M Y, h:i A', strtotime($datetime));
}

function getGradeColor($grade) {
    $colors = [
        'A+' => '#69f0ae', 'A' => '#69f0ae', 'A-' => '#b9f6ca',
        'B+' => '#4fc3f7', 'B' => '#4fc3f7', 'B-' => '#b3e5fc',
        'C+' => '#ffcc02', 'C' => '#ffcc02', 'C-' => '#fff9c4',
        'D' => '#ff9800', 'F' => '#ff5252'
    ];
    return $colors[$grade] ?? '#e0e0e0';
}

function formatFileSize($bytes) {
    if (!$bytes || $bytes <= 0) return '0 B';
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = (int)floor(log($bytes, 1024));
    return round($bytes / pow(1024, $i), 1) . ' ' . $units[$i];
}

function getAvatarUrl($avatar) {
    if (!empty($avatar) && $avatar !== 'default.png') {
        $filePath = UPLOAD_PATH . 'avatars/' . $avatar;
        if (file_exists($filePath)) {
            return BASE_URL . '/assets/uploads/avatars/' . $avatar;
        }
    }
    return BASE_URL . '/assets/uploads/avatars/default.png';
}

function getCsrfToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

function getNotificationMeta($type) {
    $t = strtolower(trim((string)$type));
    $map = [
        'announcement' => ['label' => 'Announcement',  'icon' => 'bi-megaphone-fill',      'badge' => 'badge-blue',   'iconClass' => 'text-blue bg-blue'],
        'assignment'   => ['label' => 'Assignment',    'icon' => 'bi-clipboard-check-fill','badge' => 'badge-orange', 'iconClass' => 'text-orange bg-orange'],
        'quiz'         => ['label' => 'Quiz',          'icon' => 'bi-patch-question-fill', 'badge' => 'badge-purple', 'iconClass' => 'text-blue bg-blue'],
        'lecture'      => ['label' => 'Lecture',       'icon' => 'bi-broadcast',           'badge' => 'badge-green',  'iconClass' => 'text-green bg-green'],
        'alert'        => ['label' => 'General Alert', 'icon' => 'bi-exclamation-triangle','badge' => 'badge-red',    'iconClass' => 'text-red bg-red'],
        'success'      => ['label' => 'Success',       'icon' => 'bi-check-circle-fill',   'badge' => 'badge-green',  'iconClass' => 'text-green bg-green'],
        'warning'      => ['label' => 'Warning',       'icon' => 'bi-exclamation-triangle','badge' => 'badge-orange', 'iconClass' => 'text-orange bg-orange'],
        'danger'       => ['label' => 'Urgent',        'icon' => 'bi-x-circle-fill',       'badge' => 'badge-red',    'iconClass' => 'text-red bg-red'],
        'info'         => ['label' => 'Info',          'icon' => 'bi-info-circle-fill',    'badge' => 'badge-blue',   'iconClass' => 'text-blue bg-blue'],
    ];
    return $map[$t] ?? $map['info'];
}

function fetchStudentNotifications(PDO $pdo, int $studentId, int $limit = 0): array {
    $sql = '
        SELECT n.*,
               c.course_code,
               c.title AS course_title,
               CASE WHEN nr.student_id IS NOT NULL THEN 1 ELSE 0 END AS student_is_read
        FROM notifications n
        LEFT JOIN courses c ON n.course_id = c.id
        LEFT JOIN notification_reads nr ON nr.notification_id = n.id AND nr.student_id = ?
        WHERE (
            (n.target_type = "all" AND n.student_id IS NULL)
            OR (n.target_type = "student" AND n.student_id = ?)
            OR (n.student_id = ?)
            OR (n.target_type = "course" AND n.course_id IN (
                SELECT course_id FROM enrollments WHERE student_id = ? AND status = "enrolled"
            ))
        )
        AND NOT EXISTS (
            SELECT 1 FROM notification_dismissals nd
            WHERE nd.notification_id = n.id AND nd.student_id = ?
        )
        ORDER BY n.created_at DESC, n.id DESC
    ';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . (int)$limit;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$studentId, $studentId, $studentId, $studentId, $studentId]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['is_read'] = (int)$r['student_is_read'];
    }
    unset($r);
    return $rows;
}

function countStudentUnreadNotifications(PDO $pdo, int $studentId): int {
    $stmt = $pdo->prepare('
        SELECT COUNT(*)
        FROM notifications n
        LEFT JOIN notification_reads nr ON nr.notification_id = n.id AND nr.student_id = ?
        WHERE nr.student_id IS NULL
          AND (
            (n.target_type = "all" AND n.student_id IS NULL)
            OR (n.target_type = "student" AND n.student_id = ?)
            OR (n.student_id = ?)
            OR (n.target_type = "course" AND n.course_id IN (
                SELECT course_id FROM enrollments WHERE student_id = ? AND status = "enrolled"
            ))
          )
          AND NOT EXISTS (
            SELECT 1 FROM notification_dismissals nd
            WHERE nd.notification_id = n.id AND nd.student_id = ?
          )
    ');
    $stmt->execute([$studentId, $studentId, $studentId, $studentId, $studentId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Persist per-student assignment deadlines once (never resets existing deadlines).
 * Ensures every assignment deadline is at least 48 hours after student's account creation.
 */
function ensureStudentAssignmentDeadlines(PDO $pdo, int $studentId): void {
    $stmt = $pdo->prepare('
        INSERT IGNORE INTO student_assignment_deadlines (student_id, assignment_id, due_date)
        SELECT s.id, a.id,
               GREATEST(a.due_date, DATE_ADD(s.created_at, INTERVAL 48 HOUR))
        FROM students s
        CROSS JOIN assignments a
        WHERE s.id = ?
    ');
    $stmt->execute([$studentId]);
}
?>
