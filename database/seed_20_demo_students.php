<?php
/**
 * EduLearn SLMS – 20 Realistic Demo Students & 2-Month Attendance Seeder
 * Safe & idempotent: preserves all existing students, admins, courses, and records.
 */

require_once dirname(__DIR__) . '/config/db.php';

// Add helpful index for date-wise attendance lookups
try {
    $pdo->exec("CREATE INDEX idx_att_date_course ON attendance (date, course_id)");
} catch (PDOException $e) {
    // Ignore if index already exists
}

// Fetch active courses keyed by course_code
$courseMap = [];
foreach ($pdo->query("SELECT id, course_code, title FROM courses WHERE status = 'active' ORDER BY id") as $c) {
    $courseMap[$c['course_code']] = (int)$c['id'];
}

// 20 brand-new realistic demo students (firstname@edulearn.com / firstname)
// Each has: [name, username, phone, gender, course_codes (1..4), present_rate, late_rate]
$demoStudentsSpec = [
    ['Aarav Mehta',      'aarav',    '9876501001', 'Male',   ['CS101', 'WEB301', 'DBMS201'],          0.92, 0.04],
    ['Ananya Iyer',      'ananya',   '9876501002', 'Female', ['DBMS201', 'PY301', 'SE401', 'CN302'],  0.88, 0.05],
    ['Rohan Kulkarni',   'rohan',    '9876501003', 'Male',   ['WEB301', 'PY301'],                     0.76, 0.07],
    ['Sneha Deshmukh',   'sneha',    '9876501004', 'Female', ['CS101', 'MATH201', 'PHY101', 'ENG101'],0.94, 0.03],
    ['Kabir Malhotra',   'kabir',    '9876501005', 'Male',   ['OS202'],                               0.54, 0.08],
    ['Ishita Nair',      'ishita',   '9876501006', 'Female', ['DBMS201', 'SE401', 'OS202'],           0.83, 0.06],
    ['Devansh Joshi',    'devansh',  '9876501007', 'Male',   ['PY301', 'CN302'],                      0.68, 0.09],
    ['Meera Krishnan',   'meera',    '9876501008', 'Female', ['WEB301', 'DBMS201', 'PY301', 'OS202'], 0.90, 0.04],
    ['Yashwant Verma',   'yashwant', '9876501009', 'Male',   ['CS101', 'CN302', 'SE401'],             0.61, 0.08],
    ['Kavya Reddy',      'kavya',    '9876501010', 'Female', ['MATH201', 'ENG101'],                   0.86, 0.05],
    ['Nikhil Chauhan',   'nikhil',   '9876501011', 'Male',   ['DBMS201'],                             0.48, 0.10],
    ['Pooja Bansal',     'pooja',    '9876501012', 'Female', ['CS101', 'WEB301', 'PY301'],            0.79, 0.07],
    ['Siddharth Rao',    'siddharth','9876501013', 'Male',   ['PHY101', 'MATH201', 'SE401'],          0.73, 0.06],
    ['Tanvi Gupta',      'tanvi',    '9876501014', 'Female', ['CN302', 'OS202', 'DBMS201', 'PY301'],  0.91, 0.04],
    ['Harshvardhan Roy', 'harsh',    '9876501015', 'Male',   ['WEB301', 'SE401'],                     0.57, 0.09],
    ['Nandini Kapoor',   'nandini',  '9876501016', 'Female', ['CS101', 'ENG101', 'MATH201'],          0.84, 0.05],
    ['Pranav Saxena',    'pranav',   '9876501017', 'Male',   ['PY301', 'OS202', 'CN302'],             0.65, 0.08],
    ['Riya Chatterjee',  'riya',     '9876501018', 'Female', ['DBMS201', 'WEB301'],                   0.89, 0.05],
    ['Kunal Deshpande',  'kunal',    '9876501019', 'Male',   ['SE401', 'CN302', 'PHY101', 'CS101'],   0.52, 0.07],
    ['Aditi Bhatia',     'aditi',    '9876501020', 'Female', ['PY301', 'ENG101', 'WEB301'],           0.81, 0.06],
];

$createdCount = 0;
$existingCount = 0;
$seededStudents = [];

// Determine next numeric suffix for STUxxx safely
$maxNum = 0;
foreach ($pdo->query("SELECT student_id FROM students") as $sidStr) {
    if (preg_match('/(\d+)$/', $sidStr['student_id'], $m)) {
        $maxNum = max($maxNum, (int)$m[1]);
    }
}

$stmtFind = $pdo->prepare("SELECT id, student_id, created_at FROM students WHERE LOWER(email) = LOWER(?) LIMIT 1");
$stmtInsertStu = $pdo->prepare("INSERT INTO students (student_id, name, email, phone, gender, password, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'active', ?)");
$stmtEnroll = $pdo->prepare("INSERT IGNORE INTO enrollments (student_id, course_id, progress, status) VALUES (?, ?, ?, 'enrolled')");

// Set student account created_at to ~65 days ago so their 2-month attendance aligns realistically,
// while still allowing registration tests to use current timestamps.
$demoCreatedAt = date('Y-m-d H:i:s', strtotime('-65 days'));

foreach ($demoStudentsSpec as $idx => $spec) {
    [$name, $user, $phone, $gender, $codes, $pRate, $lRate] = $spec;
    $email = $user . '@edulearn.com';
    $plainPass = $user;

    $stmtFind->execute([$email]);
    $existing = $stmtFind->fetch();

    if ($existing) {
        $stuDbId = (int)$existing['id'];
        $stuCode = $existing['student_id'];
        $existingCount++;
    } else {
        $maxNum++;
        $stuCode = 'STU' . str_pad((string)$maxNum, 3, '0', STR_PAD_LEFT);
        $hash = password_hash($plainPass, PASSWORD_DEFAULT);
        $stmtInsertStu->execute([$stuCode, $name, $email, $phone, $gender, $hash, $demoCreatedAt]);
        $stuDbId = (int)$pdo->lastInsertId();
        $createdCount++;
    }

    // Enroll student in their 1..4 courses
    $enrolledCourseIds = [];
    foreach ($codes as $cIdx => $code) {
        if (!isset($courseMap[$code])) continue;
        $cid = $courseMap[$code];
        $progress = (int)min(95, max(25, round($pRate * 100) - ($cIdx * 5)));
        $stmtEnroll->execute([$stuDbId, $cid, $progress]);
        $enrolledCourseIds[] = ['id' => $cid, 'code' => $code];
    }

    // Seed assignment deadlines cleanly (no-op if already present)
    ensureStudentAssignmentDeadlines($pdo, $stuDbId);

    $seededStudents[] = [
        'db_id' => $stuDbId,
        'student_id' => $stuCode,
        'name' => $name,
        'email' => $email,
        'password' => $plainPass,
        'courses' => $enrolledCourseIds,
        'p_rate' => $pRate,
        'l_rate' => $lRate,
    ];
}

// Generate 2 months of attendance history (from -60 days up to yesterday)
$endDate = new DateTime('yesterday');
$startDate = (clone $endDate)->modify('-60 days');

// Also include existing @edulearn.com accounts (Dharmik, Hamza, Abhay) if missing 2-month attendance
$attendanceTargets = $seededStudents;
foreach ($pdo->query("SELECT id, student_id, name, email FROM students WHERE email IN ('dharmik@edulearn.com','hamza@edulearn.com','abhay@edulearn.com')") as $exStu) {
    $cStmt = $pdo->prepare("SELECT c.id, c.course_code FROM enrollments e JOIN courses c ON e.course_id=c.id WHERE e.student_id=? AND e.status='enrolled'");
    $cStmt->execute([$exStu['id']]);
    $attendanceTargets[] = [
        'db_id' => (int)$exStu['id'],
        'student_id' => $exStu['student_id'],
        'name' => $exStu['name'],
        'email' => $exStu['email'],
        'courses' => $cStmt->fetchAll(),
        'p_rate' => 0.80,
        'l_rate' => 0.06,
    ];
}

$stmtAtt = $pdo->prepare("INSERT IGNORE INTO attendance (student_id, course_id, date, status, marked_by) VALUES (?, ?, ?, ?, 1)");
$attInserted = 0;

$pdo->beginTransaction();
$period = new DatePeriod($startDate, new DateInterval('P1D'), (clone $endDate)->modify('+1 day'));
foreach ($period as $dt) {
    $dow = (int)$dt->format('N'); // 1=Mon .. 7=Sun
    if ($dow === 7) continue; // Skip Sundays
    $dateStr = $dt->format('Y-m-d');

    foreach ($attendanceTargets as $st) {
        foreach ($st['courses'] as $c) {
            // Deterministic hash roll 0..999 so attendance is repeatable and varied per student/course/day
            $roll = abs(crc32($st['db_id'] . '|' . $c['id'] . '|' . $dateStr)) % 1000;
            $pCut = (int)round($st['p_rate'] * 1000);
            $lCut = $pCut + (int)round($st['l_rate'] * 1000);

            if ($roll < $pCut) {
                $status = 'present';
            } elseif ($roll < $lCut) {
                $status = 'late';
            } else {
                $status = 'absent';
            }

            $stmtAtt->execute([$st['db_id'], (int)$c['id'], $dateStr, $status]);
            $attInserted += $stmtAtt->rowCount();
        }
    }
}
$pdo->commit();

echo "=== 20 Demo Students & Attendance Seeding Complete ===\n";
echo "New accounts created: $createdCount (already existing: $existingCount)\n";
echo "Date range: " . $startDate->format('Y-m-d') . " to " . $endDate->format('Y-m-d') . "\n";
echo "New attendance rows inserted: $attInserted\n";
echo "Total active students in DB: " . $pdo->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn() . "\n";
echo "Total attendance rows in DB: " . $pdo->query("SELECT COUNT(*) FROM attendance")->fetchColumn() . "\n\n";

echo "Summary per Demo Student:\n";
$stmtStat = $pdo->prepare("SELECT COUNT(*) total, SUM(status='present') p, SUM(status='absent') a, SUM(status='late') l FROM attendance WHERE student_id = ?");
foreach ($seededStudents as $st) {
    $stmtStat->execute([$st['db_id']]);
    $s = $stmtStat->fetch();
    $pct = $s['total'] > 0 ? round(($s['p'] / $s['total']) * 100, 1) : 0;
    $cList = implode(', ', array_map(fn($x) => $x['code'], $st['courses']));
    echo sprintf("%-10s | %-18s | %-24s | %-10s | %-26s | P:%d A:%d L:%d (%.1f%%)\n",
        $st['student_id'], $st['name'], $st['email'], $st['password'], $cList, $s['p'], $s['a'], $s['l'], $pct);
}
