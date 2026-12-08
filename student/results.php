<?php
require_once '../includes/session-check.php';

$studentId = (int)$_SESSION['student_id'];
$detailAttempt = null;
$detailAnswers = [];
$detailError = '';

// Detailed Quiz Attempt View (strictly scoped to logged-in student_id)
if (isset($_GET['attempt_id'])) {
    $attemptId = (int)$_GET['attempt_id'];
    $stmtDet = $pdo->prepare('
        SELECT qa.*, q.title AS quiz_title, q.passing_marks, c.title AS course_title, c.course_code
        FROM quiz_attempts qa
        JOIN quizzes q ON qa.quiz_id = q.id
        JOIN courses c ON q.course_id = c.id
        WHERE qa.id = ? AND qa.student_id = ?
        LIMIT 1
    ');
    $stmtDet->execute([$attemptId, $studentId]);
    $detailAttempt = $stmtDet->fetch();

    if (!$detailAttempt) {
        $detailError = 'Result record not found or you do not have permission to view it.';
    } else {
        $stmtAns = $pdo->prepare('
            SELECT qq.id AS question_id, qq.question, qq.marks,
                   ans.selected_option_id, ans.is_correct,
                   sel_opt.option_text AS selected_text,
                   (SELECT option_text FROM quiz_options WHERE question_id = qq.id AND is_correct = 1 LIMIT 1) AS correct_text
            FROM quiz_questions qq
            LEFT JOIN quiz_answers ans ON ans.question_id = qq.id AND ans.attempt_id = ?
            LEFT JOIN quiz_options sel_opt ON sel_opt.id = ans.selected_option_id
            WHERE qq.quiz_id = ?
            ORDER BY qq.id ASC
        ');
        $stmtAns->execute([$attemptId, $detailAttempt['quiz_id']]);
        $detailAnswers = $stmtAns->fetchAll();

        $unanswered = 0;
        $incorrect = 0;
        $correct = 0;
        foreach ($detailAnswers as $da) {
            if ($da['selected_option_id'] === null) {
                $unanswered++;
            } elseif ((int)$da['is_correct'] === 1) {
                $correct++;
            } else {
                $incorrect++;
            }
        }
        $detailAttempt['calc_correct'] = $correct ?: (int)$detailAttempt['correct_answers'];
        $detailAttempt['calc_unanswered'] = $unanswered;
        $detailAttempt['calc_incorrect'] = $incorrect;
    }
}

// 1. Fetch Quiz Results
$stmtQuizzes = $pdo->prepare('SELECT qa.*, q.title as quiz_title, q.passing_marks, c.title as course_title, c.course_code 
  FROM quiz_attempts qa 
  JOIN quizzes q ON qa.quiz_id = q.id 
  JOIN courses c ON q.course_id = c.id 
  WHERE qa.student_id = ? 
  ORDER BY qa.attempted_at DESC');
$stmtQuizzes->execute([$studentId]);
$quizResults = $stmtQuizzes->fetchAll();

// 2. Fetch Evaluated Assignments
$stmtAssign = $pdo->prepare('SELECT s.*, a.title as assignment_title, a.max_marks, c.title as course_title, c.course_code 
  FROM assignment_submissions s 
  JOIN assignments a ON s.assignment_id = a.id 
  JOIN courses c ON a.course_id = c.id 
  WHERE s.student_id = ? AND s.marks_obtained IS NOT NULL 
  ORDER BY s.submitted_at DESC');
$stmtAssign->execute([$studentId]);
$assignmentResults = $stmtAssign->fetchAll();

// 3. Fetch Semester Exam Results
$stmtSemester = $pdo->prepare('SELECT r.*, c.title as course_title, c.course_code 
  FROM results r 
  JOIN courses c ON r.course_id = c.id 
  WHERE r.student_id = ? 
  ORDER BY r.result_date DESC');
$stmtSemester->execute([$studentId]);
$semesterResults = $stmtSemester->fetchAll();

// Calculate Summary Statistics
$totalQuizzesAttempted = count($quizResults);
$avgQuizPct = 0;
if ($totalQuizzesAttempted > 0) {
    $sumPct = 0;
    foreach ($quizResults as $qr) {
        $maxM = $qr['total_marks'] > 0 ? $qr['total_marks'] : ($qr['total_questions'] ?: 1);
        $pct = $qr['percentage'] > 0 ? $qr['percentage'] : round(($qr['score'] / max(1, $maxM)) * 100, 2);
        $sumPct += $pct;
    }
    $avgQuizPct = round($sumPct / $totalQuizzesAttempted, 1);
}

$totalGradedAssign = count($assignmentResults);
$avgAssignPct = 0;
if ($totalGradedAssign > 0) {
    $sumAssignPct = 0;
    foreach ($assignmentResults as $ar) {
        $pct = round(($ar['marks_obtained'] / max(1, $ar['max_marks'])) * 100, 2);
        $sumAssignPct += $pct;
    }
    $avgAssignPct = round($sumAssignPct / $totalGradedAssign, 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Results &amp; Grades - EduLearn</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <script src="../assets/js/theme.js"></script>
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<?php require_once '../includes/student-sidebar.php'; ?>

<div class="main-content">
  <div class="top-navbar">
    <div class="d-flex align-items-center gap-3">
      <button class="sidebar-toggle" id="sidebarToggle"><i class="bi bi-list"></i></button>
      <span class="page-title"><i class="bi bi-trophy-fill text-accent me-2"></i>Academic Results &amp; Progress</span>
    </div>
    <div class="navbar-actions">
      <button type="button" class="navbar-icon-btn theme-toggle-btn" id="themeToggleBtn" aria-label="Toggle theme" title="Switch to Dark Mode" onclick="toggleAppTheme()">
        <i class="bi bi-moon-stars-fill theme-icon-moon"></i>
        <i class="bi bi-sun-fill theme-icon-sun d-none"></i>
      </button>
      <a href="notifications.php" class="navbar-icon-btn"><i class="bi bi-bell"></i></a>
      <a href="profile.php" class="navbar-icon-btn"><i class="bi bi-person"></i></a>
    </div>
  </div>

  <div class="page-content">
    <?php if ($detailError): ?>
      <div class="alert-glass error mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($detailError) ?></div>
    <?php endif; ?>

    <?php if ($detailAttempt): ?>
      <!-- DETAILED QUIZ ATTEMPT RESULT VIEW -->
      <?php
        $maxM = $detailAttempt['total_marks'] > 0 ? $detailAttempt['total_marks'] : ($detailAttempt['total_questions'] ?: 1);
        $pct = $detailAttempt['percentage'] > 0 ? $detailAttempt['percentage'] : round(($detailAttempt['score'] / max(1, $maxM)) * 100, 2);
        $passStatus = $detailAttempt['status'] ?: (($detailAttempt['score'] >= $detailAttempt['passing_marks']) ? 'passed' : 'failed');
      ?>
      <div class="glass-card mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-3 border-bottom border-light">
          <div>
            <span class="badge badge-glass badge-blue mb-1"><?= sanitize($detailAttempt['course_code']) ?> - <?= sanitize($detailAttempt['course_title']) ?></span>
            <h4 class="fw-bold mb-1"><?= sanitize($detailAttempt['quiz_title']) ?> — Detailed Result</h4>
            <small class="text-secondary"><i class="bi bi-calendar3 me-1"></i>Attempted on <?= formatDateTime($detailAttempt['attempted_at']) ?></small>
          </div>
          <a href="results.php" class="btn-glass btn-sm"><i class="bi bi-arrow-left me-1"></i> All Results</a>
        </div>

        <div class="row g-3 my-3 text-center">
          <div class="col-6 col-md-2">
            <div class="p-3 rounded-glass" style="background: rgba(99,102,241,0.06); border: 1px solid rgba(99,102,241,0.15);">
              <div class="small text-secondary">Total Qs</div>
              <div class="fs-4 fw-bold"><?= (int)$detailAttempt['total_questions'] ?></div>
            </div>
          </div>
          <div class="col-6 col-md-2">
            <div class="p-3 rounded-glass" style="background: rgba(16,185,129,0.08); border: 1px solid rgba(16,185,129,0.2);">
              <div class="small text-secondary">Correct</div>
              <div class="fs-4 fw-bold text-success"><?= (int)$detailAttempt['calc_correct'] ?></div>
            </div>
          </div>
          <div class="col-6 col-md-2">
            <div class="p-3 rounded-glass" style="background: rgba(239,68,68,0.08); border: 1px solid rgba(239,68,68,0.2);">
              <div class="small text-secondary">Incorrect</div>
              <div class="fs-4 fw-bold text-danger"><?= (int)$detailAttempt['calc_incorrect'] ?></div>
            </div>
          </div>
          <div class="col-6 col-md-2">
            <div class="p-3 rounded-glass" style="background: rgba(245,158,11,0.08); border: 1px solid rgba(245,158,11,0.2);">
              <div class="small text-secondary">Unanswered</div>
              <div class="fs-4 fw-bold text-warning"><?= (int)$detailAttempt['calc_unanswered'] ?></div>
            </div>
          </div>
          <div class="col-6 col-md-2">
            <div class="p-3 rounded-glass" style="background: rgba(99,102,241,0.06); border: 1px solid rgba(99,102,241,0.15);">
              <div class="small text-secondary">Marks</div>
              <div class="fs-4 fw-bold text-primary"><?= (int)$detailAttempt['score'] ?> / <?= (int)$maxM ?></div>
            </div>
          </div>
          <div class="col-6 col-md-2">
            <div class="p-3 rounded-glass" style="background: rgba(99,102,241,0.06); border: 1px solid rgba(99,102,241,0.15);">
              <div class="small text-secondary">Status (<?= $pct ?>%)</div>
              <span class="badge badge-glass <?= $passStatus === 'passed' ? 'badge-green' : 'badge-red' ?> px-3 py-1">
                <?= $passStatus === 'passed' ? 'PASS' : 'FAIL' ?>
              </span>
            </div>
          </div>
        </div>

        <h6 class="fw-bold mt-4 mb-3"><i class="bi bi-card-checklist text-accent me-2"></i>Question Breakdown</h6>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($detailAnswers as $idx => $da): ?>
            <?php
              $isCorr = ((int)$da['is_correct'] === 1);
              $wasAns = ($da['selected_option_id'] !== null);
            ?>
            <div class="p-3 rounded-glass" style="background: <?= $isCorr ? 'rgba(16,185,129,0.07)' : 'rgba(239,68,68,0.07)' ?>; border: 1px solid <?= $isCorr ? 'rgba(16,185,129,0.25)' : 'rgba(239,68,68,0.25)' ?>;">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="fw-bold">Q<?= $idx + 1 ?>: <?= sanitize($da['question']) ?></span>
                <span class="badge badge-glass <?= $isCorr ? 'badge-green' : 'badge-red' ?>">
                  <?= $isCorr ? '+' . (int)$da['marks'] . ' Marks' : '0 Marks' ?>
                </span>
              </div>
              <div class="small text-secondary mb-1">
                <strong>Your Answer:</strong>
                <span class="fw-semibold <?= $isCorr ? 'text-success' : ($wasAns ? 'text-danger' : 'text-warning') ?>">
                  <?= $wasAns ? sanitize($da['selected_text']) : 'Not Answered' ?>
                </span>
              </div>
              <?php if (!$isCorr && !empty($da['correct_text'])): ?>
                <div class="small text-success">
                  <strong>Correct Answer:</strong> <?= sanitize($da['correct_text']) ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <!-- Header Banner -->
    <div class="glass-card mb-4" style="background: linear-gradient(135deg, #eff6ff 0%, #ecfdf5 100%); border: 1px solid #bfdbfe;">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
          <h4 class="fw-bold mb-1" style="color: #1e3a8a;"><i class="bi bi-award me-2 text-primary"></i> Comprehensive Gradebook</h4>
          <p class="mb-0 text-secondary">Real-time performance reports automatically compiled from your MCQ examinations, evaluated assignments, and term assessments.</p>
        </div>
      </div>
    </div>

    <!-- STAT SUMMARY CARDS -->
    <div class="row g-4 mb-4">
      <div class="col-sm-6 col-lg-3">
        <div class="stat-card blue">
          <div class="stat-icon blue"><i class="bi bi-patch-question-fill"></i></div>
          <div class="stat-value"><?= $totalQuizzesAttempted ?></div>
          <div class="stat-label">Quizzes Completed</div>
        </div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="stat-card purple">
          <div class="stat-icon purple"><i class="bi bi-percent"></i></div>
          <div class="stat-value"><?= $avgQuizPct ?>%</div>
          <div class="stat-label">Average Quiz Score</div>
        </div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="stat-card green">
          <div class="stat-icon green"><i class="bi bi-clipboard-check-fill"></i></div>
          <div class="stat-value"><?= $totalGradedAssign ?></div>
          <div class="stat-label">Graded Assignments</div>
        </div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="stat-card orange">
          <div class="stat-icon orange"><i class="bi bi-award-fill"></i></div>
          <div class="stat-value"><?= $avgAssignPct ?>%</div>
          <div class="stat-label">Average Assignment Mark</div>
        </div>
      </div>
    </div>

    <!-- SECTION 1: QUIZ EXAMINATION RESULTS -->
    <div class="glass-card mb-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="section-title mb-0"><i class="bi bi-patch-question text-accent me-2"></i> Online Quiz Examination Results</h5>
        <a href="quizzes.php" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square me-1"></i> Take More Quizzes</a>
      </div>
      <div class="table-responsive">
        <table class="glass-table">
          <thead>
            <tr>
              <th>Quiz Title</th>
              <th>Subject</th>
              <th>Attempt Date</th>
              <th>Marks Obtained</th>
              <th>Total Marks</th>
              <th>Percentage</th>
              <th>Pass / Fail</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($quizResults)): ?>
              <tr><td colspan="8" class="text-center py-4 text-secondary">No quiz attempts recorded yet. Head over to Online Quizzes to test your skills!</td></tr>
            <?php else: ?>
              <?php foreach ($quizResults as $qr): ?>
                <?php 
                  $maxM = $qr['total_marks'] > 0 ? $qr['total_marks'] : ($qr['total_questions'] ?: 1);
                  $pct = $qr['percentage'] > 0 ? $qr['percentage'] : round(($qr['score'] / max(1, $maxM)) * 100, 2);
                  $passStatus = $qr['status'] ?: (($qr['score'] >= $qr['passing_marks']) ? 'passed' : 'failed');
                ?>
                <tr>
                  <td class="fw-bold"><?= sanitize($qr['quiz_title']) ?></td>
                  <td><span class="badge badge-glass badge-blue"><?= sanitize($qr['course_code']) ?></span> <?= sanitize($qr['course_title']) ?></td>
                  <td><?= formatDateTime($qr['attempted_at']) ?></td>
                  <td class="fw-extrabold text-primary"><?= (int)$qr['score'] ?></td>
                  <td><?= (int)$maxM ?></td>
                  <td class="fw-bold <?= $passStatus == 'passed' ? 'text-green' : 'text-danger' ?>">
                    <?= $pct ?>%
                  </td>
                  <td>
                    <span class="badge badge-glass <?= $passStatus == 'passed' ? 'badge-green' : 'badge-red' ?>">
                      <?= $passStatus == 'passed' ? 'PASS' : 'FAIL' ?>
                    </span>
                  </td>
                  <td>
                    <a href="results.php?attempt_id=<?= $qr['id'] ?>" class="btn-glass btn-sm">
                      <i class="bi bi-eye me-1"></i> View Result
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- SECTION 2: ASSIGNMENT EVALUATIONS & FEEDBACK -->
    <div class="glass-card mb-4">
      <h5 class="section-title mb-3"><i class="bi bi-clipboard-check text-accent me-2"></i> Evaluated Course Assignments</h5>
      <div class="table-responsive">
        <table class="glass-table">
          <thead>
            <tr>
              <th>Assignment</th>
              <th>Subject</th>
              <th>Submitted At</th>
              <th>Marks Scored</th>
              <th>Percentage</th>
              <th>Faculty Feedback</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($assignmentResults)): ?>
              <tr><td colspan="6" class="text-center py-4 text-secondary">No graded assignments yet. Submissions are evaluated by course faculties.</td></tr>
            <?php else: ?>
              <?php foreach ($assignmentResults as $ar): ?>
                <?php $pct = round(($ar['marks_obtained'] / max(1, $ar['max_marks'])) * 100, 1); ?>
                <tr>
                  <td class="fw-bold"><?= sanitize($ar['assignment_title']) ?></td>
                  <td><span class="badge badge-glass badge-purple"><?= sanitize($ar['course_code']) ?></span> <?= sanitize($ar['course_title']) ?></td>
                  <td><?= formatDateTime($ar['submitted_at']) ?></td>
                  <td class="fw-extrabold text-primary"><?= $ar['marks_obtained'] ?> / <?= $ar['max_marks'] ?></td>
                  <td class="fw-bold text-green"><?= $pct ?>%</td>
                  <td>
                    <div class="p-2 rounded-glass small" style="background: rgba(99,102,241,0.05); border: 1px solid rgba(99,102,241,0.15);">
                      <i class="bi bi-chat-left-quote me-1 text-primary"></i> <?= sanitize($ar['feedback'] ?: 'Satisfactory completion.') ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- SECTION 3: SEMESTER EXAM RECORD -->
    <div class="glass-card">
      <h5 class="section-title mb-3"><i class="bi bi-mortarboard-fill text-accent me-2"></i> Semester Examination Grades</h5>
      <div class="table-responsive">
        <table class="glass-table">
          <thead>
            <tr>
              <th>Course Code &amp; Title</th>
              <th>Exam Type</th>
              <th>Marks Obtained</th>
              <th>Total Marks</th>
              <th>Grade</th>
              <th>Published Date</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($semesterResults)): ?>
              <tr><td colspan="6" class="text-center py-4 text-secondary">No semester grades published yet.</td></tr>
            <?php else: ?>
              <?php foreach ($semesterResults as $sr): ?>
                <tr>
                  <td class="fw-bold"><?= sanitize($sr['course_code']) ?> - <?= sanitize($sr['course_title']) ?></td>
                  <td><?= sanitize($sr['exam_type']) ?></td>
                  <td class="text-accent fw-bold"><?= $sr['marks_obtained'] ?></td>
                  <td><?= $sr['total_marks'] ?></td>
                  <td><span class="badge badge-glass badge-green px-3 py-1"><?= sanitize($sr['grade']) ?></span></td>
                  <td><?= formatDate($sr['result_date']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
