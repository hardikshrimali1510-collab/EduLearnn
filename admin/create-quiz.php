<?php
require_once '../includes/admin-session-check.php';

$successMsg = '';
$errorMsg = '';

// Create Quiz
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_quiz'])) {
    $courseId = (int)$_POST['course_id'];
    $title = sanitize($_POST['title']);
    $desc = sanitize($_POST['description']);
    $timeLimit = (int)$_POST['time_limit'];
    $totalMarks = (int)$_POST['total_marks'];
    $passingMarks = (int)($_POST['passing_marks'] ?? round($totalMarks * 0.4));
    $status = sanitize($_POST['status'] ?? 'active');

    $stmt = $pdo->prepare('INSERT INTO quizzes (course_id, title, description, time_limit, total_marks, passing_marks, status) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([$courseId, $title, $desc, $timeLimit, $totalMarks, $passingMarks, $status]);
    $quizId = $pdo->lastInsertId();

    // Broadcast notification if active
    if ($status == 'active') {
        $cStmt = $pdo->prepare('SELECT title FROM courses WHERE id = ?');
        $cStmt->execute([$courseId]);
        $cTitle = $cStmt->fetchColumn();

        $notifTitle = "📝 New Examination Published: {$title}";
        $notifMsg = "A new online assessment has been scheduled for {$cTitle}. Duration: {$timeLimit} Mins. Open for all enrolled students!";
        $stmtNotif = $pdo->prepare('INSERT INTO notifications (student_id, title, message, type) VALUES (NULL, ?, ?, "info")');
        $stmtNotif->execute([$notifTitle, $notifMsg]);
    }

    $successMsg = "Quiz '{$title}' created successfully! Now add questions below.";
    redirect(BASE_URL . "/admin/create-quiz.php?add_q={$quizId}");
}

// Add Question to Quiz
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
    $quizId = (int)$_POST['quiz_id'];
    $question = sanitize($_POST['question']);
    $marks = (int)$_POST['marks'];
    $options = $_POST['options'] ?? [];
    $correctIndex = (int)($_POST['correct_option'] ?? 0);

    $stmt = $pdo->prepare('INSERT INTO quiz_questions (quiz_id, question, marks) VALUES (?,?,?)');
    $stmt->execute([$quizId, $question, $marks]);
    $qId = $pdo->lastInsertId();

    foreach ($options as $idx => $optText) {
        $isCorrect = ($idx == $correctIndex) ? 1 : 0;
        $stmtOpt = $pdo->prepare('INSERT INTO quiz_options (question_id, option_text, is_correct) VALUES (?,?,?)');
        $stmtOpt->execute([$qId, sanitize($optText), $isCorrect]);
    }
    $successMsg = 'Question and 4 options added successfully!';
}

// Toggle Quiz Status (Publish / Unpublish)
if (isset($_GET['toggle_status']) && isset($_GET['qid'])) {
    $qid = (int)$_GET['qid'];
    $stmtCurr = $pdo->prepare('SELECT status FROM quizzes WHERE id = ?');
    $stmtCurr->execute([$qid]);
    $currentStatus = $stmtCurr->fetchColumn();
    $newStatus = ($currentStatus == 'active') ? 'inactive' : 'active';

    $stmtUpdate = $pdo->prepare('UPDATE quizzes SET status = ? WHERE id = ?');
    $stmtUpdate->execute([$newStatus, $qid]);
    redirect(BASE_URL . '/admin/create-quiz.php');
}

// Delete Quiz
if (isset($_GET['delete']) && isset($_GET['qid'])) {
    $stmtDel = $pdo->prepare('DELETE FROM quizzes WHERE id = ?');
    $stmtDel->execute([(int)$_GET['qid']]);
    redirect(BASE_URL . '/admin/create-quiz.php');
}

$courses = $pdo->query('SELECT id, title, course_code FROM courses WHERE status = "active" ORDER BY title')->fetchAll();

// Fetch Quizzes with counts and attempts
$quizzes = $pdo->query('SELECT q.*, c.title as course_title, c.course_code, 
  (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.id) as q_count,
  (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.id) as attempt_count
  FROM quizzes q 
  JOIN courses c ON q.course_id = c.id 
  ORDER BY q.created_at DESC')->fetchAll();

// Specific Quiz Attempts View
$viewAttempts = [];
$viewQuizTitle = '';
if (isset($_GET['view_attempts']) && (int)$_GET['view_attempts'] > 0) {
    $aqId = (int)$_GET['view_attempts'];
    $stmtQT = $pdo->prepare('SELECT title FROM quizzes WHERE id = ?');
    $stmtQT->execute([$aqId]);
    $viewQuizTitle = $stmtQT->fetchColumn();

    $stmtAttList = $pdo->prepare('SELECT qa.*, s.name as student_name, s.student_id as student_code, s.email 
      FROM quiz_attempts qa 
      JOIN students s ON qa.student_id = s.id 
      WHERE qa.quiz_id = ? 
      ORDER BY qa.attempted_at DESC');
    $stmtAttList->execute([$aqId]);
    $viewAttempts = $stmtAttList->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quiz Builder - EduLearn Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <script src="../assets/js/theme.js"></script>
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<?php require_once '../includes/admin-sidebar.php'; ?>

<div class="main-content">
  <div class="top-navbar">
    <div class="d-flex align-items-center gap-3">
      <button class="sidebar-toggle" id="sidebarToggle"><i class="bi bi-list"></i></button>
      <span class="page-title"><i class="bi bi-patch-question-fill text-primary me-2"></i>Quiz & MCQ Examination Builder</span>
    </div>
    <div class="navbar-actions">
      <button type="button" class="navbar-icon-btn theme-toggle-btn" id="themeToggleBtn" aria-label="Toggle theme" title="Switch to Dark Mode" onclick="toggleAppTheme()">
        <i class="bi bi-moon-stars-fill theme-icon-moon"></i>
        <i class="bi bi-sun-fill theme-icon-sun d-none"></i>
      </button>
      <a href="profile.php" class="navbar-icon-btn"><i class="bi bi-person"></i></a>
    </div>
  </div>

  <div class="page-content">
    <?php if ($successMsg): ?><div class="alert-glass success mb-4"><i class="bi bi-check-circle-fill"></i> <?= $successMsg ?></div><?php endif; ?>

    <!-- View Student Attempts Section -->
    <?php if (isset($_GET['view_attempts'])): ?>
      <div class="glass-card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="fw-bold mb-0 text-primary">
            <i class="bi bi-trophy-fill me-2"></i> Student Attempts Log: <?= sanitize($viewQuizTitle) ?>
          </h5>
          <a href="create-quiz.php" class="btn-glass btn-sm"><i class="bi bi-x-circle me-1"></i> Close</a>
        </div>
        <div class="table-responsive">
          <table class="glass-table">
            <thead>
              <tr>
                <th>Student Code</th>
                <th>Student Name</th>
                <th>Email</th>
                <th>Score</th>
                <th>Percentage</th>
                <th>Status</th>
                <th>Attempt Date</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($viewAttempts)): ?>
                <tr><td colspan="7" class="text-center py-4 text-secondary">No students have taken this examination yet.</td></tr>
              <?php else: ?>
                <?php foreach ($viewAttempts as $va): ?>
                  <tr>
                    <td><span class="badge badge-glass badge-blue"><?= $va['student_code'] ?></span></td>
                    <td class="fw-bold"><?= sanitize($va['student_name']) ?></td>
                    <td><?= sanitize($va['email']) ?></td>
                    <td class="fw-bold text-primary"><?= $va['score'] ?> / <?= $va['total_marks'] ?: ($va['total_questions'] * 5) ?></td>
                    <td class="fw-bold <?= $va['status'] == 'passed' ? 'text-green' : 'text-danger' ?>"><?= $va['percentage'] ?>%</td>
                    <td>
                      <span class="badge badge-glass <?= $va['status'] == 'passed' ? 'badge-green' : 'badge-red' ?>">
                        <?= strtoupper($va['status']) ?>
                      </span>
                    </td>
                    <td><?= formatDateTime($va['attempted_at']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

    <!-- Add Question Section if requested -->
    <?php if (isset($_GET['add_q'])): ?>
      <?php 
        $targetQid = (int)$_GET['add_q'];
        $stmtTgt = $pdo->prepare('SELECT title, course_id FROM quizzes WHERE id = ?');
        $stmtTgt->execute([$targetQid]);
        $targetQuiz = $stmtTgt->fetch();
      ?>
      <div class="glass-card mb-4 border-2 border-primary" style="background: #f8fafc;">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="fw-bold mb-0 text-primary">
            <i class="bi bi-plus-circle-fill me-2"></i> Add MCQ Question to: <?= sanitize($targetQuiz['title'] ?? "Quiz #$targetQid") ?>
          </h5>
          <a href="create-quiz.php" class="btn-glass btn-sm"><i class="bi bi-check2"></i> Finished Adding</a>
        </div>
        <form method="POST" action="">
          <input type="hidden" name="quiz_id" value="<?= $targetQid ?>">
          <div class="mb-3">
            <label class="form-label-glass">Question Text *</label>
            <textarea name="question" class="form-control form-control-glass" rows="2" placeholder="e.g. What is the average time complexity of Quicksort algorithm?" required></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label-glass">Marks for this Question</label>
            <input type="number" name="marks" class="form-control form-control-glass" value="5" min="1">
          </div>
          
          <label class="form-label-glass mb-2">Options (Select radio for the correct option):</label>
          <?php for ($i = 0; $i < 4; $i++): ?>
            <div class="input-group mb-2">
              <span class="input-group-text bg-white border">
                <input type="radio" name="correct_option" value="<?= $i ?>" <?= $i == 0 ? 'checked' : '' ?> title="Mark as correct answer">
              </span>
              <input type="text" name="options[]" class="form-control form-control-glass" placeholder="Option <?= $i + 1 ?>" required>
            </div>
          <?php endfor; ?>

          <div class="d-flex gap-2 mt-3">
            <button type="submit" name="add_question" class="btn-primary-glow px-4">
              <i class="bi bi-plus-lg me-1"></i> Save Question & Add Another
            </button>
            <a href="create-quiz.php" class="btn-glass">Done</a>
          </div>
        </form>
      </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
      <!-- Create Quiz Form -->
      <div class="col-lg-5">
        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-patch-question-fill text-accent"></i> Create New Examination</h5>
          <form method="POST" action="">
            <div class="mb-3">
              <label class="form-label-glass">Select Course *</label>
              <select name="course_id" class="form-select form-select-glass" required>
                <?php foreach ($courses as $c): ?>
                  <option value="<?= $c['id'] ?>"><?= $c['course_code'] ?> - <?= sanitize($c['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Quiz Title *</label>
              <input type="text" name="title" class="form-control form-control-glass" placeholder="e.g. Midterm Comprehensive MCQ Assessment" required>
            </div>
            <div class="row g-3 mb-3">
              <div class="col-6">
                <label class="form-label-glass">Time Limit (Mins)</label>
                <input type="number" name="time_limit" class="form-control form-control-glass" value="30">
              </div>
              <div class="col-6">
                <label class="form-label-glass">Total Marks</label>
                <input type="number" name="total_marks" class="form-control form-control-glass" value="50">
              </div>
            </div>
            <div class="row g-3 mb-3">
              <div class="col-6">
                <label class="form-label-glass">Passing Marks</label>
                <input type="number" name="passing_marks" class="form-control form-control-glass" value="20">
              </div>
              <div class="col-6">
                <label class="form-label-glass">Publish Status</label>
                <select name="status" class="form-select form-select-glass">
                  <option value="active">Published (Active)</option>
                  <option value="inactive">Draft (Inactive)</option>
                </select>
              </div>
            </div>
            <div class="mb-4">
              <label class="form-label-glass">Instructions & Topic Coverage</label>
              <textarea name="description" class="form-control form-control-glass" rows="2" placeholder="e.g. 10 MCQs testing Chapter 1-5 learning content."></textarea>
            </div>
            <button type="submit" name="create_quiz" class="btn-primary-glow w-100 justify-content-center">
              <i class="bi bi-plus-circle me-1"></i> Create Quiz & Add Questions
            </button>
          </form>
        </div>
      </div>

      <!-- Existing Quizzes -->
      <div class="col-lg-7">
        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-list-task text-accent"></i> Quiz Directory</h5>
          <div class="table-responsive">
            <table class="glass-table">
              <thead>
                <tr>
                  <th>Title & Course</th>
                  <th>Questions</th>
                  <th>Attempts</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($quizzes as $q): ?>
                  <tr>
                    <td>
                      <div class="fw-bold" style="color:#1e1b4b;"><?= sanitize($q['title']) ?></div>
                      <small class="text-secondary"><?= $q['course_code'] ?> - <?= sanitize($q['course_title']) ?></small>
                      <div class="small text-secondary"><i class="bi bi-stopwatch me-1"></i><?= $q['time_limit'] ?>m | Max: <?= $q['total_marks'] ?> pts | Pass: <?= $q['passing_marks'] ?> pts</div>
                    </td>
                    <td><span class="badge badge-glass badge-blue"><?= $q['q_count'] ?> Qs</span></td>
                    <td>
                      <a href="create-quiz.php?view_attempts=<?= $q['id'] ?>" class="badge badge-glass badge-purple text-decoration-none">
                        <i class="bi bi-people me-1"></i> <?= $q['attempt_count'] ?> Attempts
                      </a>
                    </td>
                    <td>
                      <?php if ($q['status'] == 'active'): ?>
                        <span class="badge badge-glass badge-green">Active</span>
                      <?php else: ?>
                        <span class="badge badge-glass badge-orange">Draft</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div class="d-flex gap-1 flex-wrap">
                        <a href="create-quiz.php?add_q=<?= $q['id'] ?>" class="btn btn-sm btn-outline-primary" title="Add Question"><i class="bi bi-plus-lg"></i></a>
                        <a href="create-quiz.php?toggle_status=1&qid=<?= $q['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Toggle Publish">
                          <i class="bi <?= $q['status'] == 'active' ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
                        </a>
                        <a href="javascript:void(0)" onclick="confirmDelete('create-quiz.php?delete=1&qid=<?= $q['id'] ?>', 'Delete this quiz and all its questions?')" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></a>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
