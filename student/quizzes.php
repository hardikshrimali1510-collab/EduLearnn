<?php
require_once '../includes/session-check.php';

$studentId = (int)$_SESSION['student_id'];
$singleQuiz = null;
$quizResult = null;
$errorMsg = '';

// Handle Quiz Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quiz'])) {
    $quizId = (int)($_POST['quiz_id'] ?? 0);
    $submittedToken = $_POST['quiz_token'] ?? '';
    $sessionTokenKey = 'quiz_token_' . $quizId;

    // Prevent duplicate / replay submission of the same attempt
    if (empty($submittedToken) || empty($_SESSION[$sessionTokenKey]) || !hash_equals($_SESSION[$sessionTokenKey], $submittedToken)) {
        $errorMsg = 'This quiz attempt has already been submitted or the session expired.';
    } else {
        // Consume token immediately
        unset($_SESSION[$sessionTokenKey]);

        // Check if quiz exists and is active
        $stmt = $pdo->prepare('SELECT q.*, c.title as course_title, c.course_code FROM quizzes q JOIN courses c ON q.course_id = c.id WHERE q.id = ? AND q.status = "active"');
        $stmt->execute([$quizId]);
        $quiz = $stmt->fetch();

        if (!$quiz) {
            $errorMsg = 'Quiz not found or is currently inactive.';
        } else {
            // Fetch all questions for this quiz
            $stmt = $pdo->prepare('SELECT qq.* FROM quiz_questions qq WHERE qq.quiz_id = ? ORDER BY qq.id ASC');
            $stmt->execute([$quizId]);
            $questions = $stmt->fetchAll();

            $totalQuestions = count($questions);
            $totalMaxMarks = 0;
            $score = 0;
            $correctCount = 0;
            $incorrectCount = 0;
            $unansweredCount = 0;
            $detailedAnswers = [];

            foreach ($questions as $q) {
                $totalMaxMarks += (int)$q['marks'];
                $selectedOptId = isset($_POST['question_' . $q['id']]) && $_POST['question_' . $q['id']] !== ''
                    ? (int)$_POST['question_' . $q['id']]
                    : null;

                // Fetch options for this question
                $stmtOpt = $pdo->prepare('SELECT id, option_text, is_correct FROM quiz_options WHERE question_id = ?');
                $stmtOpt->execute([$q['id']]);
                $opts = $stmtOpt->fetchAll();

                $isCorrect = 0;
                $correctOptionText = '';
                $selectedOptionText = 'Not Answered';
                $wasAnswered = false;

                foreach ($opts as $opt) {
                    if ($opt['is_correct'] == 1) {
                        $correctOptionText = $opt['option_text'];
                    }
                    if ($selectedOptId !== null && (int)$opt['id'] === $selectedOptId) {
                        $wasAnswered = true;
                        $selectedOptionText = $opt['option_text'];
                        if ($opt['is_correct'] == 1) {
                            $isCorrect = 1;
                        }
                    }
                }

                if (!$wasAnswered) {
                    $unansweredCount++;
                } elseif ($isCorrect) {
                    $score += (int)$q['marks'];
                    $correctCount++;
                } else {
                    $incorrectCount++;
                }

                $detailedAnswers[] = [
                    'question_id' => $q['id'],
                    'question' => $q['question'],
                    'marks' => (int)$q['marks'],
                    'selected_opt_id' => $wasAnswered ? $selectedOptId : null,
                    'selected_text' => $selectedOptionText,
                    'correct_text' => $correctOptionText,
                    'was_answered' => $wasAnswered,
                    'is_correct' => $isCorrect
                ];
            }

            $percentage = $totalMaxMarks > 0 ? round(($score / $totalMaxMarks) * 100, 2) : 0;
            $passingMarks = $quiz['passing_marks'] ?: round($totalMaxMarks * 0.4);
            $passStatus = ($score >= $passingMarks) ? 'passed' : 'failed';
            $timeTaken = isset($_POST['time_taken']) ? max(0, (int)$_POST['time_taken']) : null;

            // Transaction for saving attempt and answers
            try {
                $pdo->beginTransaction();

                $stmtSave = $pdo->prepare('INSERT INTO quiz_attempts (quiz_id, student_id, score, total_questions, correct_answers, total_marks, percentage, status, time_taken, attempted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
                $stmtSave->execute([$quizId, $studentId, $score, $totalQuestions, $correctCount, $totalMaxMarks, $percentage, $passStatus, $timeTaken]);
                $attemptId = (int)$pdo->lastInsertId();

                // Save individual answers
                $stmtAns = $pdo->prepare('INSERT INTO quiz_answers (attempt_id, question_id, selected_option_id, is_correct) VALUES (?, ?, ?, ?)');
                foreach ($detailedAnswers as $da) {
                    $stmtAns->execute([$attemptId, $da['question_id'], $da['selected_opt_id'], $da['is_correct']]);
                }

                // Create a notification for the student
                $notifTitle = "Quiz Completed: " . $quiz['title'];
                $notifMsg = "You scored {$score}/{$totalMaxMarks} ({$percentage}%). Status: " . ($passStatus === 'passed' ? 'PASS' : 'FAIL');
                $stmtNotif = $pdo->prepare('INSERT INTO notifications (student_id, title, message, type) VALUES (?, ?, ?, ?)');
                $stmtNotif->execute([$studentId, $notifTitle, $notifMsg, ($passStatus === 'passed' ? 'success' : 'danger')]);

                $pdo->commit();

                $quizResult = [
                    'attempt_id' => $attemptId,
                    'quiz_title' => $quiz['title'],
                    'course_code' => $quiz['course_code'],
                    'course_title' => $quiz['course_title'],
                    'score' => $score,
                    'total_marks' => $totalMaxMarks,
                    'percentage' => $percentage,
                    'correct' => $correctCount,
                    'incorrect' => $incorrectCount,
                    'unanswered' => $unansweredCount,
                    'total_questions' => $totalQuestions,
                    'passing_marks' => $passingMarks,
                    'status' => $passStatus,
                    'detailed' => $detailedAnswers
                ];
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('EduLearn - Quiz Submission Error: ' . $e->getMessage());
                $errorMsg = 'Failed to submit quiz attempt: ' . $e->getMessage();
            }
        }
    }
}

// Single Quiz Mode (Instructions + Taking Quiz)
if (isset($_GET['take']) && !$quizResult) {
    $quizId = (int)$_GET['take'];
    $stmt = $pdo->prepare('
        SELECT q.*, c.title as course_title, c.course_code
        FROM quizzes q
        JOIN courses c ON q.course_id = c.id
        JOIN enrollments e ON q.course_id = e.course_id
        WHERE q.id = ? AND e.student_id = ? AND q.status = "active"
    ');
    $stmt->execute([$quizId, $studentId]);
    $singleQuiz = $stmt->fetch();

    if ($singleQuiz) {
        $stmtQ = $pdo->prepare('SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY id ASC');
        $stmtQ->execute([$quizId]);
        $singleQuiz['questions'] = $stmtQ->fetchAll();

        foreach ($singleQuiz['questions'] as &$q) {
            $stmtO = $pdo->prepare('SELECT id, option_text FROM quiz_options WHERE question_id = ? ORDER BY id ASC');
            $stmtO->execute([$q['id']]);
            $q['options'] = $stmtO->fetchAll();
        }
        unset($q);

        // Generate fresh one-time attempt token
        $quizToken = bin2hex(random_bytes(16));
        $_SESSION['quiz_token_' . $quizId] = $quizToken;
    } else {
        $errorMsg = 'Quiz not found, inactive, or you are not enrolled in this course.';
    }
}

// Fetch Quizzes List
$stmt = $pdo->prepare('SELECT q.id, q.course_id, q.title, q.description, q.time_limit, q.total_marks,
  q.passing_marks, q.status as quiz_status, q.created_at,
  c.title as course_title, c.course_code,
  (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.id) as question_count,
  (SELECT score FROM quiz_attempts WHERE quiz_id = q.id AND student_id = ? ORDER BY attempted_at DESC LIMIT 1) as last_score,
  (SELECT total_marks FROM quiz_attempts WHERE quiz_id = q.id AND student_id = ? ORDER BY attempted_at DESC LIMIT 1) as last_total_marks,
  (SELECT qa_s.status FROM quiz_attempts qa_s WHERE qa_s.quiz_id = q.id AND qa_s.student_id = ? ORDER BY qa_s.attempted_at DESC LIMIT 1) as last_status,
  (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.id AND student_id = ?) as attempt_count
  FROM quizzes q
  JOIN courses c ON q.course_id = c.id
  JOIN enrollments e ON q.course_id = e.course_id
  WHERE e.student_id = ? AND q.status = "active"
  ORDER BY q.created_at DESC');
$stmt->execute([$studentId, $studentId, $studentId, $studentId, $studentId]);
$quizzes = $stmt->fetchAll();

// Fetch Student's Previous Attempts History
$stmtHistory = $pdo->prepare('SELECT qa.*, q.title as quiz_title, c.title as course_title, c.course_code 
  FROM quiz_attempts qa 
  JOIN quizzes q ON qa.quiz_id = q.id 
  JOIN courses c ON q.course_id = c.id 
  WHERE qa.student_id = ? 
  ORDER BY qa.attempted_at DESC LIMIT 10');
$stmtHistory->execute([$studentId]);
$attemptHistory = $stmtHistory->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Online Quizzes - EduLearn</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <script src="../assets/js/theme.js"></script>
  <style>
    .q-nav-btn {
      width: 38px;
      height: 38px;
      border-radius: 10px;
      font-weight: 600;
      font-size: 13px;
      border: 1px solid rgba(99, 102, 241, 0.3);
      background: rgba(255, 255, 255, 0.08);
      color: inherit;
      transition: all 0.2s ease;
    }
    .q-nav-btn.active {
      border-color: #6366f1;
      background: #6366f1;
      color: #fff;
      box-shadow: 0 4px 12px rgba(99, 102, 241, 0.35);
    }
    .q-nav-btn.answered:not(.active) {
      border-color: #10b981;
      background: rgba(16, 185, 129, 0.18);
      color: #059669;
    }
    .quiz-option {
      display: flex;
      align-items: center;
      padding: 12px 16px;
      border-radius: 10px;
      border: 1px solid rgba(148, 163, 184, 0.3);
      transition: all 0.15s ease;
    }
    .quiz-option:hover {
      border-color: #6366f1;
      background: rgba(99, 102, 241, 0.06);
    }
  </style>
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<?php require_once '../includes/student-sidebar.php'; ?>

<div class="main-content">
  <div class="top-navbar">
    <div class="d-flex align-items-center gap-3">
      <button class="sidebar-toggle" id="sidebarToggle"><i class="bi bi-list"></i></button>
      <span class="page-title"><i class="bi bi-patch-question-fill text-primary me-2"></i>Online MCQ Examinations</span>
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

    <?php if ($errorMsg): ?>
      <div class="alert-glass error mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <?php if ($quizResult): ?>
      <!-- QUIZ RESULT SCREEN -->
      <div class="glass-card mb-4" style="max-width: 850px; margin: 0 auto;">
        <div class="text-center py-4 border-bottom border-light">
          <div class="stat-icon <?= $quizResult['status'] == 'passed' ? 'green' : 'red' ?> mx-auto mb-3" style="width:70px;height:70px;font-size:32px;">
            <i class="bi <?= $quizResult['status'] == 'passed' ? 'bi-trophy-fill' : 'bi-x-circle-fill' ?>"></i>
          </div>
          <span class="badge badge-glass badge-blue mb-2"><?= sanitize($quizResult['course_code']) ?> - <?= sanitize($quizResult['course_title']) ?></span>
          <h3 class="fw-bold mb-1"><?= sanitize($quizResult['quiz_title']) ?></h3>
          <p class="text-secondary mb-3">Examination Completed &amp; Saved</p>

          <div class="row g-3 justify-content-center p-3 rounded-glass" style="background: rgba(99,102,241,0.05); border: 1px solid rgba(99,102,241,0.15);">
            <div class="col-6 col-md-2">
              <div class="small text-secondary">Total Qs</div>
              <div class="fw-extrabold fs-4"><?= $quizResult['total_questions'] ?></div>
            </div>
            <div class="col-6 col-md-2">
              <div class="small text-secondary">Correct</div>
              <div class="fw-extrabold fs-4 text-success"><?= $quizResult['correct'] ?></div>
            </div>
            <div class="col-6 col-md-2">
              <div class="small text-secondary">Incorrect</div>
              <div class="fw-extrabold fs-4 text-danger"><?= $quizResult['incorrect'] ?></div>
            </div>
            <div class="col-6 col-md-2">
              <div class="small text-secondary">Unanswered</div>
              <div class="fw-extrabold fs-4 text-warning"><?= $quizResult['unanswered'] ?></div>
            </div>
            <div class="col-6 col-md-2">
              <div class="small text-secondary">Marks</div>
              <div class="fw-extrabold fs-4 text-primary"><?= $quizResult['score'] ?> / <?= $quizResult['total_marks'] ?></div>
            </div>
            <div class="col-6 col-md-2">
              <div class="small text-secondary">Percentage</div>
              <div class="fw-extrabold fs-4 <?= $quizResult['status'] == 'passed' ? 'text-success' : 'text-danger' ?>"><?= $quizResult['percentage'] ?>%</div>
            </div>
          </div>

          <div class="mt-3">
            <span class="badge badge-glass <?= $quizResult['status'] == 'passed' ? 'badge-green' : 'badge-red' ?> px-4 py-2 fs-6">
              STATUS: <?= $quizResult['status'] == 'passed' ? 'PASS' : 'FAIL' ?> (Passing Marks: <?= $quizResult['passing_marks'] ?>)
            </span>
          </div>
        </div>

        <div class="p-4">
          <h5 class="fw-bold mb-3"><i class="bi bi-card-checklist me-2 text-accent"></i>Detailed Question Review</h5>
          <div class="d-flex flex-column gap-3">
            <?php foreach ($quizResult['detailed'] as $idx => $da): ?>
              <div class="p-3 rounded-glass" style="background: <?= $da['is_correct'] ? 'rgba(16,185,129,0.08)' : 'rgba(239,68,68,0.08)' ?>; border: 1px solid <?= $da['is_correct'] ? 'rgba(16,185,129,0.3)' : 'rgba(239,68,68,0.3)' ?>;">
                <div class="d-flex justify-content-between align-items-start mb-2">
                  <span class="fw-bold">Q<?= $idx + 1 ?>: <?= sanitize($da['question']) ?></span>
                  <span class="badge badge-glass <?= $da['is_correct'] ? 'badge-green' : 'badge-red' ?>">
                    <?= $da['is_correct'] ? '+' . $da['marks'] . ' Marks' : '0 Marks' ?>
                  </span>
                </div>
                <div class="small text-secondary mb-1">
                  <strong>Your Answer:</strong>
                  <span class="fw-semibold <?= $da['is_correct'] ? 'text-success' : ($da['was_answered'] ? 'text-danger' : 'text-warning') ?>">
                    <?= sanitize($da['selected_text']) ?>
                  </span>
                </div>
                <?php if (!$da['is_correct']): ?>
                  <div class="small text-success">
                    <strong>Correct Answer:</strong> <?= sanitize($da['correct_text']) ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="mt-4 pt-3 text-center border-top border-light d-flex gap-3 justify-content-center flex-wrap">
            <a href="quizzes.php" class="btn-primary-glow"><i class="bi bi-arrow-left me-1"></i> Back to Quizzes</a>
            <a href="results.php" class="btn-glass"><i class="bi bi-trophy me-1"></i> View My Results</a>
          </div>
        </div>
      </div>

    <?php elseif ($singleQuiz): ?>
      <!-- STEP 1: QUIZ INSTRUCTIONS SCREEN -->
      <div class="glass-card mb-4" id="quizInstructionsCard" style="max-width: 780px; margin: 0 auto;">
        <div class="pb-3 border-bottom border-light mb-3">
          <span class="badge badge-glass badge-blue mb-2"><?= sanitize($singleQuiz['course_code']) ?> - <?= sanitize($singleQuiz['course_title']) ?></span>
          <h3 class="fw-bold mb-1"><?= sanitize($singleQuiz['title']) ?></h3>
          <p class="text-secondary mb-0"><?= sanitize($singleQuiz['description']) ?></p>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-6 col-md-3">
            <div class="p-3 rounded-glass text-center" style="background: rgba(99,102,241,0.07); border: 1px solid rgba(99,102,241,0.2);">
              <div class="fs-4 fw-bold text-primary"><?= count($singleQuiz['questions']) ?></div>
              <div class="small text-secondary">Total Questions</div>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="p-3 rounded-glass text-center" style="background: rgba(99,102,241,0.07); border: 1px solid rgba(99,102,241,0.2);">
              <div class="fs-4 fw-bold text-primary"><?= (int)$singleQuiz['total_marks'] ?></div>
              <div class="small text-secondary">Total Marks</div>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="p-3 rounded-glass text-center" style="background: rgba(99,102,241,0.07); border: 1px solid rgba(99,102,241,0.2);">
              <div class="fs-4 fw-bold text-primary"><?= (int)$singleQuiz['time_limit'] ?> mins</div>
              <div class="small text-secondary">Duration</div>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="p-3 rounded-glass text-center" style="background: rgba(99,102,241,0.07); border: 1px solid rgba(99,102,241,0.2);">
              <div class="fs-4 fw-bold text-primary"><?= (int)$singleQuiz['passing_marks'] ?></div>
              <div class="small text-secondary">Passing Marks</div>
            </div>
          </div>
        </div>

        <div class="p-3 rounded-glass mb-4" style="background: rgba(245,158,11,0.08); border: 1px solid rgba(245,158,11,0.25);">
          <h6 class="fw-bold mb-2"><i class="bi bi-info-circle-fill text-warning me-2"></i>Examination Instructions</h6>
          <ul class="small text-secondary mb-0 ps-3">
            <li>Each question carries multiple choice options; only one option is correct.</li>
            <li>Use <strong>Next</strong>, <strong>Previous</strong>, or the Question Navigator to move between questions.</li>
            <li>The countdown timer starts as soon as you click <strong>Start Quiz</strong>.</li>
            <li>The quiz will be submitted automatically when the timer reaches <code>00:00</code>.</li>
            <li>Do not refresh the page during the examination.</li>
          </ul>
        </div>

        <div class="d-flex justify-content-between align-items-center">
          <a href="quizzes.php" class="btn-glass"><i class="bi bi-arrow-left me-1"></i> Back to Quizzes</a>
          <?php if (empty($singleQuiz['questions'])): ?>
            <button type="button" class="btn-glass" disabled>No questions added yet</button>
          <?php else: ?>
            <button type="button" class="btn-primary-glow px-4 py-2" id="startQuizBtn" onclick="startQuizAttempt()">
              <i class="bi bi-play-fill me-1"></i> Start Quiz
            </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- STEP 2: QUIZ TAKING INTERFACE (Hidden until Start Quiz clicked) -->
      <?php if (!empty($singleQuiz['questions'])): ?>
        <div class="glass-card mb-4 d-none" id="quizTakingCard" style="max-width: 880px; margin: 0 auto;">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pb-3 border-bottom border-light">
            <div>
              <span class="badge badge-glass badge-blue mb-1"><?= sanitize($singleQuiz['course_code']) ?> - <?= sanitize($singleQuiz['course_title']) ?></span>
              <h4 class="fw-bold mb-0"><?= sanitize($singleQuiz['title']) ?></h4>
              <small class="text-secondary">Question <span id="currentQNum">1</span> of <?= count($singleQuiz['questions']) ?> &bull; Answered: <span id="answeredCount">0</span> / <?= count($singleQuiz['questions']) ?></small>
            </div>
            <?php if ($singleQuiz['time_limit'] > 0): ?>
              <div class="quiz-timer" id="quizTimer" style="min-width: 140px;">
                <i class="bi bi-stopwatch text-danger me-1"></i>
                <span id="timerDisplay"><?= str_pad($singleQuiz['time_limit'], 2, '0', STR_PAD_LEFT) ?>:00</span>
              </div>
            <?php endif; ?>
          </div>

          <!-- Question Navigator -->
          <div class="py-3 border-bottom border-light">
            <div class="small text-secondary fw-semibold mb-2">Question Navigator:</div>
            <div class="d-flex flex-wrap gap-2" id="questionNavigator">
              <?php foreach ($singleQuiz['questions'] as $qIdx => $q): ?>
                <button type="button" class="q-nav-btn <?= $qIdx === 0 ? 'active' : '' ?>" data-qindex="<?= $qIdx ?>" onclick="goToQuestion(<?= $qIdx ?>)">
                  <?= $qIdx + 1 ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <form method="POST" action="quizzes.php" id="quizForm" class="p-3">
            <input type="hidden" name="quiz_id" value="<?= $singleQuiz['id'] ?>">
            <input type="hidden" name="quiz_token" value="<?= htmlspecialchars($quizToken) ?>">
            <input type="hidden" name="submit_quiz" value="1">
            <input type="hidden" name="time_taken" id="timeTakenInput" value="0">

            <?php foreach ($singleQuiz['questions'] as $qIdx => $q): ?>
              <div class="question-slide <?= $qIdx === 0 ? '' : 'd-none' ?>" data-qindex="<?= $qIdx ?>" data-qid="<?= $q['id'] ?>">
                <div class="d-flex justify-content-between align-items-start mb-3">
                  <h6 class="fw-bold mb-0" style="font-size: 16px;">
                    <span class="badge badge-glass badge-purple me-2">Q<?= $qIdx + 1 ?></span>
                    <?= sanitize($q['question']) ?>
                  </h6>
                  <span class="badge badge-glass badge-blue"><?= (int)$q['marks'] ?> Mark(s)</span>
                </div>

                <div class="row g-2 mb-4">
                  <?php foreach ($q['options'] as $opt): ?>
                    <div class="col-12">
                      <label class="quiz-option w-100" style="cursor: pointer;">
                        <input type="radio" name="question_<?= $q['id'] ?>" value="<?= $opt['id'] ?>" class="form-check-input me-2 quiz-radio" data-qindex="<?= $qIdx ?>" onchange="markAnswered(<?= $qIdx ?>)">
                        <span><?= sanitize($opt['option_text']) ?></span>
                      </label>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>

            <div class="d-flex justify-content-between align-items-center pt-3 border-top border-light flex-wrap gap-2">
              <div class="d-flex gap-2">
                <button type="button" class="btn-glass" id="prevBtn" onclick="changeQuestion(-1)" disabled>
                  <i class="bi bi-arrow-left me-1"></i> Previous
                </button>
                <button type="button" class="btn-glass" id="nextBtn" onclick="changeQuestion(1)" <?= count($singleQuiz['questions']) <= 1 ? 'disabled' : '' ?>>
                  Next <i class="bi bi-arrow-right ms-1"></i>
                </button>
              </div>
              <button type="button" class="btn-primary-glow px-4 py-2" onclick="openSubmitConfirmModal()">
                <i class="bi bi-check2-circle me-1"></i> Submit Quiz
              </button>
            </div>
          </form>
        </div>

        <script>
          const totalQuestions = <?= count($singleQuiz['questions']) ?>;
          const rawMinutes = Number(<?= json_encode((int)($singleQuiz['time_limit'] ?? 0)) ?>);
          const timeLimitMins = (Number.isFinite(rawMinutes) && rawMinutes > 0) ? Math.floor(rawMinutes) : 0;
          let currentQ = 0;
          let totalSeconds = timeLimitMins * 60;
          let elapsedSeconds = 0;
          let timerInterval = null;
          let isSubmitting = false;

          function formatTimerDisplay(sec) {
            const safeSec = (Number.isFinite(sec) && sec > 0) ? Math.floor(sec) : 0;
            const m = Math.floor(safeSec / 60);
            const s = safeSec % 60;
            return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
          }

          function renderTimer() {
            const timerDisplay = document.getElementById('timerDisplay');
            if (!timerDisplay) return;
            timerDisplay.textContent = formatTimerDisplay(totalSeconds);
            if (totalSeconds <= 60) {
              timerDisplay.style.color = '#dc2626';
            }
          }

          function startQuizAttempt() {
            document.getElementById('quizInstructionsCard').classList.add('d-none');
            document.getElementById('quizTakingCard').classList.remove('d-none');
            if (timeLimitMins > 0) {
              renderTimer();
              if (!timerInterval) {
                timerInterval = setInterval(tickTimer, 1000);
              }
            }
          }

          function tickTimer() {
            if (isSubmitting) return;
            totalSeconds = Math.max(0, totalSeconds - 1);
            elapsedSeconds++;
            const timeTakenEl = document.getElementById('timeTakenInput');
            if (timeTakenEl) timeTakenEl.value = elapsedSeconds;
            renderTimer();
            if (totalSeconds <= 0) {
              clearInterval(timerInterval);
              timerInterval = null;
              submitQuizNow();
            }
          }

          function goToQuestion(idx) {
            if (idx < 0 || idx >= totalQuestions) return;
            document.querySelectorAll('.question-slide').forEach(el => el.classList.add('d-none'));
            const target = document.querySelector(`.question-slide[data-qindex="${idx}"]`);
            if (target) target.classList.remove('d-none');

            document.querySelectorAll('.q-nav-btn').forEach(btn => btn.classList.remove('active'));
            const navBtn = document.querySelector(`.q-nav-btn[data-qindex="${idx}"]`);
            if (navBtn) navBtn.classList.add('active');

            currentQ = idx;
            document.getElementById('currentQNum').textContent = idx + 1;
            document.getElementById('prevBtn').disabled = (idx === 0);
            document.getElementById('nextBtn').disabled = (idx === totalQuestions - 1);
          }

          function changeQuestion(delta) {
            goToQuestion(currentQ + delta);
          }

          function markAnswered(idx) {
            const navBtn = document.querySelector(`.q-nav-btn[data-qindex="${idx}"]`);
            if (navBtn) navBtn.classList.add('answered');
            const answered = getAnsweredCount();
            document.getElementById('answeredCount').textContent = answered;
          }

          function getAnsweredCount() {
            const checkedSlides = new Set();
            document.querySelectorAll('.quiz-radio:checked').forEach(r => {
              checkedSlides.add(r.getAttribute('data-qindex'));
            });
            return checkedSlides.size;
          }

          function openSubmitConfirmModal() {
            const answered = getAnsweredCount();
            document.getElementById('confirmAnswered').textContent = answered;
            document.getElementById('confirmUnanswered').textContent = totalQuestions - answered;
            const modalEl = document.getElementById('confirmSubmitModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
              if (modalEl.parentElement !== document.body) {
                document.body.appendChild(modalEl);
              }
              bootstrap.Modal.getOrCreateInstance(modalEl).show();
            } else {
              submitQuizNow();
            }
          }

          function submitQuizNow() {
            if (isSubmitting) return;
            isSubmitting = true;
            if (timerInterval) {
              clearInterval(timerInterval);
              timerInterval = null;
            }
            const timeTakenEl = document.getElementById('timeTakenInput');
            if (timeTakenEl) timeTakenEl.value = elapsedSeconds;
            const btn = document.getElementById('finalSubmitBtn');
            if (btn) {
              btn.disabled = true;
              btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Submitting...';
            }
            document.getElementById('quizForm').submit();
          }
        </script>
      <?php endif; ?>

    <?php else: ?>
      <!-- QUIZ CATALOG SCREEN -->
      <div class="glass-card mb-4" style="background: linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%); border: 1px solid #bfdbfe;">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
          <div>
            <h4 class="fw-bold mb-1" style="color: #1e3a8a;"><i class="bi bi-award-fill me-2 text-primary"></i> Assessment &amp; Quiz Portal</h4>
            <p class="mb-0 text-secondary">Attempt scheduled MCQs anytime. Results and detailed solutions are graded instantly on submission!</p>
          </div>
        </div>
      </div>

      <h5 class="section-title mb-4"><i class="bi bi-journal-check text-accent"></i> Available Online Quizzes</h5>

      <div class="row g-4 mb-5">
        <?php if (empty($quizzes)): ?>
          <div class="col-12 text-center py-5 glass-card">
            <i class="bi bi-patch-question text-secondary" style="font-size: 48px;"></i>
            <p class="text-secondary mt-3">No active quizzes available for your enrolled courses right now.</p>
          </div>
        <?php else: ?>
          <?php foreach ($quizzes as $q): ?>
            <div class="col-md-6 col-lg-6">
              <div class="glass-card h-100 d-flex flex-column justify-content-between">
                <div>
                  <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="badge badge-glass badge-blue"><?= sanitize($q['course_code']) ?> - <?= sanitize($q['course_title']) ?></span>
                    <?php if ($q['attempt_count'] > 0): ?>
                      <span class="badge badge-glass <?= $q['last_status'] == 'passed' ? 'badge-green' : 'badge-red' ?>">
                        <?= $q['last_status'] == 'passed' ? 'PASS' : 'FAIL' ?> (<?= $q['last_score'] ?> / <?= $q['last_total_marks'] ?>)
                      </span>
                    <?php else: ?>
                      <span class="badge badge-glass badge-orange">Not Attempted</span>
                    <?php endif; ?>
                  </div>

                  <h5 class="fw-bold mb-2"><?= sanitize($q['title']) ?></h5>
                  <p class="text-secondary small mb-3"><?= sanitize($q['description']) ?></p>

                  <div class="p-3 rounded-glass mb-3" style="background: rgba(99,102,241,0.05); border: 1px solid rgba(99,102,241,0.15);">
                    <div class="row g-2 text-secondary small">
                      <div class="col-6"><i class="bi bi-question-circle text-accent me-1"></i> <?= (int)$q['question_count'] ?> Questions</div>
                      <div class="col-6"><i class="bi bi-stopwatch text-accent me-1"></i> <?= (int)$q['time_limit'] ?> Minutes</div>
                      <div class="col-6"><i class="bi bi-award text-accent me-1"></i> Total Marks: <?= (int)$q['total_marks'] ?></div>
                      <div class="col-6"><i class="bi bi-check2-circle text-accent me-1"></i> Passing Marks: <?= (int)$q['passing_marks'] ?></div>
                    </div>
                  </div>
                </div>

                <div class="d-flex gap-2">
                  <a href="quizzes.php?take=<?= $q['id'] ?>" class="btn-primary-glow flex-grow-1 justify-content-center">
                    <i class="bi bi-pencil-square me-1"></i> <?= $q['attempt_count'] > 0 ? 'Retake Examination' : 'Start Examination Now' ?>
                  </a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- RECENT ATTEMPTS TABLE -->
      <div class="glass-card">
        <h5 class="section-title mb-4"><i class="bi bi-clock-history text-accent"></i> My Past Quiz Attempts</h5>
        <div class="table-responsive">
          <table class="glass-table">
            <thead>
              <tr>
                <th>Quiz Name</th>
                <th>Course</th>
                <th>Date &amp; Time</th>
                <th>Score</th>
                <th>Percentage</th>
                <th>Result</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($attemptHistory)): ?>
                <tr><td colspan="7" class="text-center py-4 text-secondary">No previous quiz attempts found. Start a quiz above!</td></tr>
              <?php else: ?>
                <?php foreach ($attemptHistory as $ah): ?>
                  <tr>
                    <td class="fw-bold"><?= sanitize($ah['quiz_title']) ?></td>
                    <td><?= sanitize($ah['course_code']) ?> - <?= sanitize($ah['course_title']) ?></td>
                    <td><?= formatDateTime($ah['attempted_at']) ?></td>
                    <td><strong><?= $ah['score'] ?> / <?= $ah['total_marks'] ?: $ah['total_questions'] ?></strong></td>
                    <td class="fw-bold <?= $ah['status'] == 'passed' ? 'text-green' : 'text-danger' ?>">
                      <?= $ah['percentage'] ?: round(($ah['score'] / max(1, $ah['total_marks'])) * 100) ?>%
                    </td>
                    <td>
                      <span class="badge badge-glass <?= $ah['status'] == 'passed' ? 'badge-green' : 'badge-red' ?>">
                        <?= $ah['status'] == 'passed' ? 'PASS' : 'FAIL' ?>
                      </span>
                    </td>
                    <td>
                      <a href="results.php?attempt_id=<?= $ah['id'] ?>" class="btn-glass btn-sm">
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

    <?php endif; ?>

  </div>
</div>

<?php if ($singleQuiz && !empty($singleQuiz['questions'])): ?>
<!-- Submit Confirmation Modal (Placed at body root level outside .main-content) -->
<div class="modal fade modal-glass" id="confirmSubmitModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="bi bi-question-circle-fill text-accent me-2"></i>Confirm Quiz Submission</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="mb-3">Are you sure you want to submit your examination? Once submitted, you cannot change your answers.</p>
        <div class="p-3 rounded-glass" style="background: rgba(99,102,241,0.06); border: 1px solid rgba(99,102,241,0.2);">
          <div class="d-flex justify-content-between mb-1">
            <span class="text-secondary">Total Questions:</span>
            <strong><?= count($singleQuiz['questions']) ?></strong>
          </div>
          <div class="d-flex justify-content-between mb-1">
            <span class="text-success">Answered:</span>
            <strong class="text-success" id="confirmAnswered">0</strong>
          </div>
          <div class="d-flex justify-content-between">
            <span class="text-warning">Unanswered:</span>
            <strong class="text-warning" id="confirmUnanswered"><?= count($singleQuiz['questions']) ?></strong>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-glass" data-bs-dismiss="modal">Review Answers</button>
        <button type="button" class="btn-primary-glow" id="finalSubmitBtn" onclick="submitQuizNow()">
          <i class="bi bi-send-fill me-1"></i> Yes, Submit Now
        </button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
