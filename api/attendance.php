<?php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
require_once '../config/db.php';

if (!isLoggedIn() && !isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit();
}

// Validate YYYY-MM-DD date helper
function parseValidDate(?string $raw): ?string {
    if ($raw === null || $raw === '') return date('Y-m-d');
    $dt = DateTime::createFromFormat('Y-m-d', $raw);
    if (!$dt || $dt->format('Y-m-d') !== $raw) return null;
    return $raw;
}

// ADMIN ENDPOINT: view any date's attendance across courses + roster for marking
if (($_GET['scope'] ?? '') !== 'student') {
    if (!isAdminLoggedIn()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Admin authentication required for global attendance view.']);
        exit();
    }
    $date = parseValidDate($_GET['date'] ?? date('Y-m-d'));
    if ($date === null) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid date format. Expected YYYY-MM-DD.']);
        exit();
    }

    $courseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

    // 1. Date-wise attendance history records
    $sql = '
        SELECT a.id, a.student_id, a.course_id, a.date, a.status,
               s.name AS student_name, s.student_id AS student_code, s.email AS student_email,
               c.course_code, c.title AS course_title
        FROM attendance a
        JOIN students s ON a.student_id = s.id
        JOIN courses c ON a.course_id = c.id
        WHERE a.date = ?
    ';
    $params = [$date];
    if ($courseId > 0) {
        $sql .= ' AND a.course_id = ?';
        $params[] = $courseId;
    }
    $sql .= ' ORDER BY c.course_code ASC, s.name ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $records = $stmt->fetchAll();

    $present = 0;
    $absent = 0;
    $late = 0;
    $uniqueStudents = [];
    foreach ($records as &$r) {
        $r['formatted_date'] = formatDate($r['date']);
        $uniqueStudents[$r['student_id']] = true;
        if ($r['status'] === 'present') $present++;
        elseif ($r['status'] === 'absent') $absent++;
        elseif ($r['status'] === 'late') $late++;
    }
    unset($r);

    $total = count($records);
    $pct = $total > 0 ? round(($present / $total) * 100, 1) : 0;

    // 2. Mark Attendance roster for selected course + date (if course_id > 0)
    $roster = [];
    if ($courseId > 0) {
        $stmtR = $pdo->prepare('
            SELECT s.id, s.name, s.student_id, a.status AS current_status
            FROM students s
            JOIN enrollments e ON s.id = e.student_id
            LEFT JOIN attendance a ON s.id = a.student_id AND a.course_id = ? AND a.date = ?
            WHERE e.course_id = ? AND e.status = "enrolled" AND s.status = "active"
            ORDER BY s.name ASC
        ');
        $stmtR->execute([$courseId, $date, $courseId]);
        $roster = $stmtR->fetchAll();
    }

    echo json_encode([
        'success' => true,
        'date' => $date,
        'formatted_date' => formatDate($date),
        'course_id' => $courseId,
        'stats' => [
            'total_records' => $total,
            'total_students' => count($uniqueStudents),
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'percentage' => $pct,
        ],
        'records' => $records,
        'roster' => $roster,
    ]);
    exit();
}

// STUDENT ENDPOINT: strictly read-only, scoped exclusively to authenticated student_id
if (!isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Student authentication required.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Students cannot modify attendance records.']);
    exit();
}

$studentId = (int)$_SESSION['student_id'];
$mode = $_GET['mode'] ?? 'date';
$dateParam = $_GET['date'] ?? '';
$courseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

// Overall attendance stats for this student
$stmtSum = $pdo->prepare('
    SELECT COUNT(*) AS total,
           SUM(CASE WHEN status = "present" THEN 1 ELSE 0 END) AS present,
           SUM(CASE WHEN status = "absent"  THEN 1 ELSE 0 END) AS absent,
           SUM(CASE WHEN status = "late"    THEN 1 ELSE 0 END) AS late
    FROM attendance
    WHERE student_id = ?
');
$stmtSum->execute([$studentId]);
$sumRow = $stmtSum->fetch();
$overallTotal = (int)($sumRow['total'] ?? 0);
$overallPresent = (int)($sumRow['present'] ?? 0);
$overallPct = $overallTotal > 0 ? round(($overallPresent / $overallTotal) * 100, 1) : 0;

// Per-course overall rate map for this student
$courseRateMap = [];
$stmtCR = $pdo->prepare('
    SELECT course_id,
           COUNT(*) AS total,
           SUM(CASE WHEN status = "present" THEN 1 ELSE 0 END) AS present
    FROM attendance
    WHERE student_id = ?
    GROUP BY course_id
');
$stmtCR->execute([$studentId]);
foreach ($stmtCR->fetchAll() as $cr) {
    $courseRateMap[(int)$cr['course_id']] = $cr['total'] > 0
        ? round(($cr['present'] / $cr['total']) * 100, 1)
        : 0;
}

if ($mode === 'all' || $dateParam === '') {
    // Return recent 2 months of attendance for this student
    $sql = '
        SELECT a.id, a.course_id, a.date, a.status, c.course_code, c.title AS course_title
        FROM attendance a
        JOIN courses c ON a.course_id = c.id
        WHERE a.student_id = ? AND a.date >= DATE_SUB(CURDATE(), INTERVAL 65 DAY)
    ';
    $params = [$studentId];
    if ($courseId > 0) {
        $sql .= ' AND a.course_id = ?';
        $params[] = $courseId;
    }
    $sql .= ' ORDER BY a.date DESC, c.course_code ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $records = $stmt->fetchAll();
    $selectedDate = null;
} else {
    $date = parseValidDate($dateParam);
    if ($date === null) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid date format. Expected YYYY-MM-DD.']);
        exit();
    }
    $sql = '
        SELECT a.id, a.course_id, a.date, a.status, c.course_code, c.title AS course_title
        FROM attendance a
        JOIN courses c ON a.course_id = c.id
        WHERE a.student_id = ? AND a.date = ?
    ';
    $params = [$studentId, $date];
    if ($courseId > 0) {
        $sql .= ' AND a.course_id = ?';
        $params[] = $courseId;
    }
    $sql .= ' ORDER BY c.course_code ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $records = $stmt->fetchAll();
    $selectedDate = $date;
}

$selPresent = 0;
$selAbsent = 0;
$selLate = 0;
foreach ($records as &$r) {
    $r['formatted_date'] = formatDate($r['date']);
    $r['course_percentage'] = $courseRateMap[(int)$r['course_id']] ?? 0;
    if ($r['status'] === 'present') $selPresent++;
    elseif ($r['status'] === 'absent') $selAbsent++;
    elseif ($r['status'] === 'late') $selLate++;
}
unset($r);

$selTotal = count($records);
$selPct = $selTotal > 0 ? round(($selPresent / $selTotal) * 100, 1) : 0;

echo json_encode([
    'success' => true,
    'mode' => ($selectedDate === null ? 'all' : 'date'),
    'date' => $selectedDate,
    'formatted_date' => $selectedDate ? formatDate($selectedDate) : 'Last 2 Months',
    'overall' => [
        'total' => $overallTotal,
        'present' => $overallPresent,
        'absent' => (int)($sumRow['absent'] ?? 0),
        'late' => (int)($sumRow['late'] ?? 0),
        'percentage' => $overallPct,
    ],
    'selected_stats' => [
        'total' => $selTotal,
        'present' => $selPresent,
        'absent' => $selAbsent,
        'late' => $selLate,
        'percentage' => $selPct,
    ],
    'records' => $records,
]);
