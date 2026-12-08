<?php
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
?>
