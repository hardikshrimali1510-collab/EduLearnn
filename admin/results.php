<?php
require_once '../includes/admin-session-check.php';

$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_result'])) {
    $studentId = (int)$_POST['student_id'];
    $courseId = (int)$_POST['course_id'];
    $examType = sanitize($_POST['exam_type']);
    $marks = (float)$_POST['marks_obtained'];
    $total = (float)$_POST['total_marks'];
    $remarks = sanitize($_POST['remarks']);

    $pct = ($marks / $total) * 100;
    $grade = 'F';
    if ($pct >= 90) $grade = 'A+';
    elseif ($pct >= 80) $grade = 'A';
    elseif ($pct >= 70) $grade = 'B+';
    elseif ($pct >= 60) $grade = 'B';
    elseif ($pct >= 50) $grade = 'C';
    elseif ($pct >= 40) $grade = 'D';

    $stmt = $pdo->prepare('INSERT INTO results (student_id, course_id, exam_type, marks_obtained, total_marks, grade, remarks, result_date) VALUES (?,?,?,?,?,?,?,CURDATE())');
    $stmt->execute([$studentId, $courseId, $examType, $marks, $total, $grade, $remarks]);

    // Send notification to student
    $notifTitle = "🏆 New Exam Result Published: {$examType}";
    $notifMsg = "Your {$examType} marks have been recorded: {$marks}/{$total} (Grade: {$grade}). Check your Results tab!";
    $stmtN = $pdo->prepare('INSERT INTO notifications (student_id, title, message, type) VALUES (?, ?, ?, "success")');
    $stmtN->execute([$studentId, $notifTitle, $notifMsg]);

    $successMsg = 'Exam result published and student notified!';
}

$students = $pdo->query('SELECT id, name, student_id FROM students WHERE status = "active" ORDER BY name')->fetchAll();
$courses = $pdo->query('SELECT id, title, course_code FROM courses WHERE status = "active" ORDER BY title')->fetchAll();

// 1. Semester Exam Results
$results = $pdo->query('SELECT r.*, s.name as student_name, s.student_id as st_code, c.title as course_title, c.course_code FROM results r JOIN students s ON r.student_id = s.id JOIN courses c ON r.course_id = c.id ORDER BY r.result_date DESC')->fetchAll();

// 2. Quiz Attempts Results
$quizAttempts = $pdo->query('SELECT qa.*, s.name as student_name, s.student_id as st_code, q.title as quiz_title, c.course_code 
  FROM quiz_attempts qa 
  JOIN students s ON qa.student_id = s.id 
  JOIN quizzes q ON qa.quiz_id = q.id 
  JOIN courses c ON q.course_id = c.id 
  ORDER BY qa.attempted_at DESC')->fetchAll();

// 3. Evaluated Assignment Submissions
$assignmentGrades = $pdo->query('SELECT sub.*, s.name as student_name, s.student_id as st_code, a.title as assignment_title, a.max_marks, c.course_code 
  FROM assignment_submissions sub 
  JOIN students s ON sub.student_id = s.id 
  JOIN assignments a ON sub.assignment_id = a.id 
  JOIN courses c ON a.course_id = c.id 
  WHERE sub.marks_obtained IS NOT NULL 
  ORDER BY sub.submitted_at DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Result Management - EduLearn Admin</title>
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
      <span class="page-title"><i class="bi bi-award-fill text-accent me-2"></i>Results & Grades Management</span>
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

    <!-- SECTION 1: QUIZ ATTEMPTS -->
    <div class="glass-card mb-4">
      <h5 class="section-title mb-3"><i class="bi bi-patch-question-fill text-accent"></i> Online Quiz Examination Submissions</h5>
      <div class="table-responsive">
        <table class="glass-table">
          <thead>
            <tr>
              <th>Student</th>
              <th>Quiz Title</th>
              <th>Course</th>
              <th>Score Scored</th>
              <th>Percentage</th>
              <th>Status</th>
              <th>Attempt Date</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($quizAttempts)): ?>
              <tr><td colspan="7" class="text-center py-4 text-secondary">No quiz examination attempts recorded yet.</td></tr>
            <?php else: ?>
              <?php foreach ($quizAttempts as $qa): ?>
                <tr>
                  <td>
                    <div class="fw-bold"><?= sanitize($qa['student_name']) ?></div>
                    <small class="text-secondary"><?= $qa['st_code'] ?></small>
                  </td>
                  <td class="fw-bold" style="color: #1e1b4b;"><?= sanitize($qa['quiz_title']) ?></td>
                  <td><span class="badge badge-glass badge-blue"><?= $qa['course_code'] ?></span></td>
                  <td class="fw-bold text-primary"><?= $qa['score'] ?> / <?= $qa['total_marks'] ?: ($qa['total_questions'] * 5) ?></td>
                  <td class="fw-bold <?= $qa['status'] == 'passed' ? 'text-green' : 'text-danger' ?>"><?= $qa['percentage'] ?>%</td>
                  <td>
                    <span class="badge badge-glass <?= $qa['status'] == 'passed' ? 'badge-green' : 'badge-red' ?>">
                      <?= strtoupper($qa['status']) ?>
                    </span>
                  </td>
                  <td><i class="bi bi-clock me-1 text-accent"></i> <?= formatDateTime($qa['attempted_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- SECTION 2: EVALUATED ASSIGNMENT MARKS -->
    <div class="glass-card mb-4">
      <h5 class="section-title mb-3"><i class="bi bi-file-earmark-check-fill text-accent"></i> Evaluated Assignment Submissions</h5>
      <div class="table-responsive">
        <table class="glass-table">
          <thead>
            <tr>
              <th>Student</th>
              <th>Assignment Title</th>
              <th>Course</th>
              <th>Marks Awarded</th>
              <th>Percentage</th>
              <th>Faculty Feedback</th>
              <th>Evaluated Date</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($assignmentGrades)): ?>
              <tr><td colspan="7" class="text-center py-4 text-secondary">No evaluated assignments found.</td></tr>
            <?php else: ?>
              <?php foreach ($assignmentGrades as $ag): ?>
                <?php $pct = round(($ag['marks_obtained'] / max(1, $ag['max_marks'])) * 100, 1); ?>
                <tr>
                  <td>
                    <div class="fw-bold"><?= sanitize($ag['student_name']) ?></div>
                    <small class="text-secondary"><?= $ag['st_code'] ?></small>
                  </td>
                  <td class="fw-bold" style="color: #1e1b4b;"><?= sanitize($ag['assignment_title']) ?></td>
                  <td><span class="badge badge-glass badge-purple"><?= $ag['course_code'] ?></span></td>
                  <td class="fw-bold text-primary"><?= $ag['marks_obtained'] ?> / <?= $ag['max_marks'] ?></td>
                  <td class="fw-bold text-green"><?= $pct ?>%</td>
                  <td><small class="text-secondary"><?= sanitize($ag['feedback']) ?></small></td>
                  <td><?= formatDateTime($ag['submitted_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- SECTION 3: PUBLISH & VIEW SEMESTER RESULTS -->
    <div class="row g-4">
      <!-- Publish form -->
      <div class="col-lg-4">
        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-plus-circle text-accent"></i> Publish Semester Result</h5>
          <form method="POST" action="">
            <div class="mb-3">
              <label class="form-label-glass">Student *</label>
              <select name="student_id" class="form-select form-select-glass" required>
                <?php foreach ($students as $s): ?>
                  <option value="<?= $s['id'] ?>"><?= sanitize($s['name']) ?> (<?= $s['student_id'] ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Course *</label>
              <select name="course_id" class="form-select form-select-glass" required>
                <?php foreach ($courses as $c): ?>
                  <option value="<?= $c['id'] ?>"><?= $c['course_code'] ?> - <?= sanitize($c['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Exam Type</label>
              <input type="text" name="exam_type" class="form-control form-control-glass" value="Final Semester Examination">
            </div>
            <div class="row g-3 mb-3">
              <div class="col-6">
                <label class="form-label-glass">Marks Scored</label>
                <input type="number" step="0.01" name="marks_obtained" class="form-control form-control-glass" required>
              </div>
              <div class="col-6">
                <label class="form-label-glass">Total Marks</label>
                <input type="number" step="0.01" name="total_marks" class="form-control form-control-glass" value="100" required>
              </div>
            </div>
            <div class="mb-4">
              <label class="form-label-glass">Remarks</label>
              <input type="text" name="remarks" class="form-control form-control-glass" placeholder="Passed with Distinction">
            </div>
            <button type="submit" name="add_result" class="btn-primary-glow w-100 justify-content-center">
              <i class="bi bi-award"></i> Publish Semester Grade
            </button>
          </form>
        </div>
      </div>

      <!-- Results list -->
      <div class="col-lg-8">
        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-trophy-fill text-accent"></i> Published Semester Grades</h5>
          <div class="table-responsive">
            <table class="glass-table">
              <thead>
                <tr>
                  <th>Student</th>
                  <th>Course</th>
                  <th>Marks</th>
                  <th>Grade</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($results as $r): ?>
                  <tr>
                    <td>
                      <div class="fw-bold"><?= sanitize($r['student_name']) ?></div>
                      <small class="text-secondary"><?= $r['st_code'] ?></small>
                    </td>
                    <td><?= $r['course_code'] ?> - <?= sanitize($r['course_title']) ?></td>
                    <td><strong class="text-primary"><?= $r['marks_obtained'] ?> / <?= $r['total_marks'] ?></strong></td>
                    <td><span class="badge badge-glass badge-green"><?= $r['grade'] ?></span></td>
                    <td><?= formatDate($r['result_date']) ?></td>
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
