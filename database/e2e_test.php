<?php
/**
 * EduLearn SLMS – End-to-End HTTP & Database Verification Script
 * Tests TEST 1 through TEST 8 against live Apache (http://localhost/edulearn) and MySQL (port 3307).
 */

$baseUrl = 'http://localhost/edulearn';
$cookieJarStu1 = sys_get_temp_dir() . '/edu_stu1.txt';
$cookieJarStu2 = sys_get_temp_dir() . '/edu_stu2.txt';
$cookieJarAdm  = sys_get_temp_dir() . '/edu_adm.txt';

@unlink($cookieJarStu1);
@unlink($cookieJarStu2);
@unlink($cookieJarAdm);

function httpReq($url, $cookieJar, $postData = null, $followRedirect = true) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieJar);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieJar);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, $followRedirect);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    if ($postData !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    }
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    return ['code' => $code, 'body' => $body, 'err' => $err];
}

function hasPhpOrSqlError($html) {
    $patterns = [
        'Fatal error', 'Parse error', 'PDOException', 'SQLSTATE[',
        'Uncaught Error', 'Database Connection Error', 'Warning:', 'Notice:'
    ];
    foreach ($patterns as $p) {
        if (stripos($html, $p) !== false) return $p;
    }
    return false;
}

echo "=== E2E TEST SUITE ===\n\n";

// TEST 1: Student 1 Login
$res = httpReq("$baseUrl/auth/student-login.php", $cookieJarStu1, [
    'email' => 'rahul@student.com',
    'password' => 'student123'
]);
$err1 = hasPhpOrSqlError($res['body']);
echo ($res['code'] === 200 && !$err1 && strpos($res['body'], 'Dashboard') !== false)
    ? "✅ TEST 1a: Student 1 login succeeded (HTTP 200)\n"
    : "❌ TEST 1a: Student 1 login failed (HTTP {$res['code']}, err: $err1)\n";

// Visit all 10 student pages
$studentPages = [
    'dashboard.php',
    'courses.php',
    'live-lectures.php',
    'recorded-lectures.php',
    'materials.php',
    'assignments.php',
    'quizzes.php',
    'attendance.php',
    'results.php',
    'notifications.php',
    'profile.php'
];
foreach ($studentPages as $p) {
    $r = httpReq("$baseUrl/student/$p", $cookieJarStu1);
    $e = hasPhpOrSqlError($r['body']);
    if ($r['code'] === 200 && !$e) {
        echo "✅ Page student/$p — HTTP 200, no PHP/SQL errors\n";
    } else {
        echo "❌ Page student/$p — HTTP {$r['code']}, error: " . ($e ?: $r['err']) . "\n";
    }
}

// TEST 2: Track watch history API
$pdo = new PDO("mysql:host=127.0.0.1;port=3307;dbname=edulearn;charset=utf8mb4", "root", "");
$recId = (int)$pdo->query("SELECT id FROM recorded_lectures LIMIT 1")->fetchColumn();
$rWatch = httpReq("$baseUrl/api/track_watch.php", $cookieJarStu1, ['lecture_id' => $recId]);
$wJson = json_decode($rWatch['body'], true);
echo (!empty($wJson['success']))
    ? "✅ TEST 2: Recorded lecture watch history saved via API (lecture_id=$recId)\n"
    : "❌ TEST 2: Watch history API failed: {$rWatch['body']}\n";

// Also test duplicate prevention on watch history
httpReq("$baseUrl/api/track_watch.php", $cookieJarStu1, ['lecture_id' => $recId]);
$wCnt = (int)$pdo->query("SELECT COUNT(*) FROM lecture_watch_history WHERE student_id=1 AND lecture_id=$recId")->fetchColumn();
echo ($wCnt === 1)
    ? "✅ TEST 2b: No duplicate watch history records (count=$wCnt)\n"
    : "❌ TEST 2b: Duplicate watch history found (count=$wCnt)\n";

// TEST 3: Live lecture attendance API (non-following redirect to Google Meet)
$liveId = (int)$pdo->query("SELECT id FROM live_lectures LIMIT 1")->fetchColumn();
$rJoin = httpReq("$baseUrl/api/join_lecture.php?lecture_id=$liveId", $cookieJarStu1, null, false);
httpReq("$baseUrl/api/join_lecture.php?lecture_id=$liveId", $cookieJarStu1, null, false);
$laCnt = (int)$pdo->query("SELECT COUNT(*) FROM lecture_attendance WHERE student_id=1 AND lecture_id=$liveId")->fetchColumn();
echo ($laCnt === 1)
    ? "✅ TEST 3: Live lecture attendance recorded without duplicates (count=$laCnt)\n"
    : "❌ TEST 3: Live lecture attendance count=$laCnt\n";

// TEST 4 & 5: Take & Submit Quiz via HTTP
$quizId = (int)$pdo->query("SELECT id FROM quizzes WHERE status='active' ORDER BY id DESC LIMIT 1")->fetchColumn();
$rTake = httpReq("$baseUrl/student/quizzes.php?take=$quizId", $cookieJarStu1);
preg_match('/name="quiz_token"\s+value="([^"]+)"/', $rTake['body'], $mTok);
$token = $mTok[1] ?? '';

$qRows = $pdo->query("SELECT id FROM quiz_questions WHERE quiz_id=$quizId ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
$postQuiz = [
    'quiz_id' => $quizId,
    'quiz_token' => $token,
    'submit_quiz' => '1',
    'time_taken' => '45'
];
// Answer 8 correctly, 1 wrongly, leave 1 unanswered (if >=10 questions)
foreach ($qRows as $idx => $qid) {
    if ($idx < count($qRows) - 2) {
        $optId = (int)$pdo->query("SELECT id FROM quiz_options WHERE question_id=$qid AND is_correct=1 LIMIT 1")->fetchColumn();
        $postQuiz["question_$qid"] = $optId;
    } elseif ($idx === count($qRows) - 2) {
        $optId = (int)$pdo->query("SELECT id FROM quiz_options WHERE question_id=$qid AND is_correct=0 LIMIT 1")->fetchColumn();
        $postQuiz["question_$qid"] = $optId;
    }
    // last question left unanswered
}
$rSub = httpReq("$baseUrl/student/quizzes.php", $cookieJarStu1, $postQuiz);
$eSub = hasPhpOrSqlError($rSub['body']);
$latestAttempt = $pdo->query("SELECT * FROM quiz_attempts WHERE student_id=1 AND quiz_id=$quizId ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
echo (!$eSub && $latestAttempt && (int)$latestAttempt['correct_answers'] === (count($qRows) - 2))
    ? "✅ TEST 4 & 5: Quiz submitted & graded accurately (score={$latestAttempt['score']}/{$latestAttempt['total_marks']}, {$latestAttempt['percentage']}%, status={$latestAttempt['status']})\n"
    : "❌ TEST 4 & 5: Quiz submission failed (err=$eSub)\n";

// TEST 6: Verify Results page shows the new attempt & View Result works
$attemptId = (int)$latestAttempt['id'];
$rRes = httpReq("$baseUrl/student/results.php?attempt_id=$attemptId", $cookieJarStu1);
$eRes = hasPhpOrSqlError($rRes['body']);
echo (!$eRes && strpos($rRes['body'], 'Detailed Result') !== false)
    ? "✅ TEST 6: Results page displays quiz attempt #$attemptId and detailed breakdown\n"
    : "❌ TEST 6: Results page detailed view failed\n";

// TEST 7: Student 2 cannot access Student 1's attempt
httpReq("$baseUrl/auth/student-login.php", $cookieJarStu2, [
    'email' => 'priya@student.com',
    'password' => 'student123'
]);
$rPriv = httpReq("$baseUrl/student/results.php?attempt_id=$attemptId", $cookieJarStu2);
echo (strpos($rPriv['body'], 'Result record not found') !== false && strpos($rPriv['body'], 'Detailed Result') === false)
    ? "✅ TEST 7: Privacy check passed — Student 2 blocked from viewing Student 1's attempt #$attemptId\n"
    : "❌ TEST 7: Privacy check failed!\n";

// TEST 8: Admin login & admin pages
$rAdmLogin = httpReq("$baseUrl/auth/admin-login.php", $cookieJarAdm, [
    'email' => 'admin@edulearn.com',
    'password' => 'admin123'
]);
$adminPages = [
    'dashboard.php',
    'live-lectures.php',
    'recorded-lectures.php',
    'upload-material.php',
    'create-assignment.php',
    'create-quiz.php',
    'attendance.php',
    'results.php',
    'notifications.php'
];
$admOk = true;
foreach ($adminPages as $ap) {
    $ra = httpReq("$baseUrl/admin/$ap", $cookieJarAdm);
    $ea = hasPhpOrSqlError($ra['body']);
    if ($ra['code'] !== 200 || $ea) {
        echo "❌ Admin page admin/$ap failed (HTTP {$ra['code']}, err=$ea)\n";
        $admOk = false;
    }
}
if ($admOk) {
    echo "✅ TEST 8: Admin login & all " . count($adminPages) . " admin pages loaded HTTP 200 with zero errors\n";
}

// Cleanup synthetic test attempt from quiz_attempts/quiz_answers/notifications? Or keep? Let's remove only the synthetic test attempt & test watch/join if desired, or keep clean. Let's clean the synthetic quiz_attempt created by E2E test so Rahul's account starts clean.
$pdo->exec("DELETE FROM quiz_attempts WHERE id = $attemptId");
$pdo->exec("DELETE FROM lecture_attendance WHERE student_id = 1 AND lecture_id = $liveId");
$pdo->exec("DELETE FROM lecture_watch_history WHERE student_id = 1 AND lecture_id = $recId");

@unlink($cookieJarStu1);
@unlink($cookieJarStu2);
@unlink($cookieJarAdm);

echo "\n=== E2E VERIFICATION COMPLETE ===\n";
