<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
require_once '../config/db.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in again.']);
    exit();
}

$studentId = (int)$_SESSION['student_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit();
}

$assignmentId = isset($_POST['assignment_id']) ? (int)$_POST['assignment_id'] : 0;
$textAnswer = isset($_POST['text_answer']) ? trim(sanitize($_POST['text_answer'])) : '';
$hasFile = isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] === UPLOAD_ERR_OK;

if ($assignmentId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid assignment ID.']);
    exit();
}

// Fetch existing submission if resubmitting
$stmtPrev = $pdo->prepare('SELECT * FROM assignment_submissions WHERE assignment_id = ? AND student_id = ?');
$stmtPrev->execute([$assignmentId, $studentId]);
$prevSub = $stmtPrev->fetch();

// Validation: At least one of file or text answer must be provided (or existing file retained)
if (!$hasFile && empty($textAnswer) && (!$prevSub || empty($prevSub['file_name']))) {
    echo json_encode(['success' => false, 'message' => 'Please choose a file or enter a text answer before submitting.']);
    exit();
}

// Verify student enrollment in the course of this assignment and fetch effective per-student deadline
$stmtChk = $pdo->prepare('SELECT a.*, COALESCE(sad.due_date, a.due_date) AS effective_due_date, c.title as course_title, c.course_code 
                          FROM assignments a 
                          JOIN courses c ON a.course_id = c.id
                          JOIN enrollments e ON a.course_id = e.course_id 
                          LEFT JOIN student_assignment_deadlines sad ON sad.assignment_id = a.id AND sad.student_id = ?
                          WHERE a.id = ? AND e.student_id = ? AND e.status = "enrolled"');
$stmtChk->execute([$studentId, $assignmentId, $studentId]);
$assignData = $stmtChk->fetch();

if (!$assignData) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'You are not enrolled in the course for this assignment.']);
    exit();
}

$isOverdue = (strtotime($assignData['effective_due_date']) < time());
$status = $isOverdue ? 'late' : 'submitted';

$storedFilename = $prevSub ? ($prevSub['stored_filename'] ?: $prevSub['file_name']) : null;
$originalFilename = $prevSub ? ($prevSub['original_filename'] ?: $storedFilename) : null;
$relativePath = $prevSub ? $prevSub['file_path'] : ($storedFilename ? 'assignments/' . $storedFilename : null);
$fileSize = $prevSub ? (int)$prevSub['file_size'] : null;

if ($hasFile) {
    $file = $_FILES['submission_file'];
    $rawName = basename($file['name']);
    $ext = strtolower(pathinfo($rawName, PATHINFO_EXTENSION));
    $allowedExts = ['pdf', 'doc', 'docx', 'zip'];
    $maxBytes = 10 * 1024 * 1024; // 10 MB

    if (!in_array($ext, $allowedExts)) {
        echo json_encode(['success' => false, 'message' => 'Unsupported file format (.' . htmlspecialchars($ext) . '). Allowed: PDF, DOC, DOCX, ZIP.']);
        exit();
    }

    if ($file['size'] > $maxBytes) {
        echo json_encode(['success' => false, 'message' => 'File size exceeds maximum allowed limit of 10 MB.']);
        exit();
    }

    // MIME type verification
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMimes = [
        'application/pdf',
        'application/x-pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip',
        'application/x-zip-compressed',
        'multipart/x-zip',
        'application/octet-stream',
        'application/x-download'
    ];

    if (!in_array($mime, $allowedMimes)) {
        echo json_encode(['success' => false, 'message' => 'Security check failed: Unsupported MIME type (' . htmlspecialchars($mime) . ').']);
        exit();
    }

    // Organize directory: assets/uploads/assignments/{student_id}/
    $studentDir = UPLOAD_PATH . 'assignments/' . $studentId . '/';
    if (!is_dir($studentDir)) {
        mkdir($studentDir, 0777, true);
    }

    // Clean up old file if replacing
    if ($prevSub && !empty($prevSub['file_path'])) {
        $oldPath = UPLOAD_PATH . ltrim($prevSub['file_path'], '/\\');
        if (file_exists($oldPath) && is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    $safeOriginalName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $rawName);
    $uniqueName = 'assign_' . $assignmentId . '_st_' . $studentId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetFile = $studentDir . $uniqueName;

    if (!move_uploaded_file($file['tmp_name'], $targetFile)) {
        echo json_encode(['success' => false, 'message' => 'Server failed to save the uploaded file. Please check directory permissions.']);
        exit();
    }

    $originalFilename = $safeOriginalName;
    $storedFilename = $uniqueName;
    $relativePath = 'assignments/' . $studentId . '/' . $uniqueName;
    $fileSize = (int)$file['size'];
}

try {
    $submissionId = 0;
    if ($prevSub) {
        $stmtUp = $pdo->prepare('UPDATE assignment_submissions 
            SET file_name = ?, original_filename = ?, stored_filename = ?, file_path = ?, file_size = ?, text_answer = ?, submitted_at = NOW(), status = ? 
            WHERE id = ?');
        $stmtUp->execute([
            $storedFilename,
            $originalFilename,
            $storedFilename,
            $relativePath,
            $fileSize,
            $textAnswer,
            $status,
            $prevSub['id']
        ]);
        $submissionId = (int)$prevSub['id'];
        $message = 'Assignment resubmitted successfully!';
    } else {
        $stmtIns = $pdo->prepare('INSERT INTO assignment_submissions 
            (assignment_id, student_id, file_name, original_filename, stored_filename, file_path, file_size, text_answer, submitted_at, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)');
        $stmtIns->execute([
            $assignmentId,
            $studentId,
            $storedFilename,
            $originalFilename,
            $storedFilename,
            $relativePath,
            $fileSize,
            $textAnswer,
            $status
        ]);
        $submissionId = (int)$pdo->lastInsertId();
        $message = 'Assignment submitted successfully!';
    }

    // Trigger in-app notification
    $notifTitle = "✅ Assignment Submitted: " . $assignData['title'];
    $fileNote = $originalFilename ? " with attachment '{$originalFilename}'" : "";
    $notifMsg = "Your submission for {$assignData['course_title']}{$fileNote} was received on " . date('d M Y, h:i A') . ". Status: " . ucfirst($status) . ".";
    $stmtN = $pdo->prepare('INSERT INTO notifications (student_id, title, message, type) VALUES (?, ?, ?, "success")');
    $stmtN->execute([$studentId, $notifTitle, $notifMsg]);

    $extDisp = strtolower(pathinfo($originalFilename ?: '', PATHINFO_EXTENSION));

    echo json_encode([
        'success' => true,
        'message' => $message,
        'data' => [
            'assignment_id' => $assignmentId,
            'submission_id' => $submissionId,
            'status' => $status,
            'status_label' => ($status === 'late' ? 'Submitted Late' : 'Submitted'),
            'submitted_at' => date('d M Y, h:i A'),
            'original_filename' => $originalFilename,
            'file_size' => $fileSize,
            'formatted_size' => formatFileSize($fileSize),
            'text_answer' => $textAnswer,
            'is_pdf' => ($extDisp === 'pdf'),
            'is_doc' => in_array($extDisp, ['doc', 'docx']),
            'is_zip' => ($extDisp === 'zip'),
            'is_resubmit' => ($prevSub !== false)
        ]
    ]);
    exit();

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit();
}