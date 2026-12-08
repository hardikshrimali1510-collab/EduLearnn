<?php
require_once '../includes/session-check.php';

$subId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$view = isset($_GET['view']) && $_GET['view'] == '1';

if ($subId <= 0) {
    http_response_code(400);
    die('Invalid submission ID.');
}

$stmt = $pdo->prepare('SELECT * FROM assignment_submissions WHERE id = ? AND student_id = ?');
$stmt->execute([$subId, $_SESSION['student_id']]);
$sub = $stmt->fetch();

if (!$sub) {
    http_response_code(403);
    die('Submission not found or access denied.');
}

$stored = $sub['stored_filename'] ?: $sub['file_name'];
$orig = $sub['original_filename'] ?: ($stored ?: 'assignment_submission');
$filePath = null;

$candidates = [];
if (!empty($sub['file_path'])) {
    $candidates[] = UPLOAD_PATH . ltrim($sub['file_path'], '/\\');
}
if (!empty($stored)) {
    $candidates[] = UPLOAD_PATH . 'assignments/' . $_SESSION['student_id'] . '/' . $stored;
    $candidates[] = UPLOAD_PATH . 'assignments/' . $stored;
}

foreach ($candidates as $cand) {
    if (file_exists($cand) && is_file($cand)) {
        $filePath = $cand;
        break;
    }
}

if (!$filePath) {
    http_response_code(404);
    die('The requested assignment file was not found on the server.');
}

$baseUploadDir = realpath(UPLOAD_PATH . 'assignments');
$realFile = realpath($filePath);
if ($realFile === false || ($baseUploadDir !== false && strpos($realFile, $baseUploadDir) !== 0)) {
    http_response_code(403);
    die('Access denied: Invalid file path.');
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $realFile) ?: 'application/octet-stream';
finfo_close($finfo);

$ext = strtolower(pathinfo($realFile, PATHINFO_EXTENSION));
$disposition = ($view && $ext === 'pdf') ? 'inline' : 'attachment';

if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Description: File Transfer');
header('Content-Type: ' . $mimeType);
header('Content-Disposition: ' . $disposition . '; filename="' . rawurlencode($orig) . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0, private');
header('Pragma: public');
header('Content-Length: ' . filesize($realFile));

readfile($realFile);
exit;