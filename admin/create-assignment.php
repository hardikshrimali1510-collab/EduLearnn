<?php
require_once '../includes/admin-session-check.php';

$successMsg = '';
$errorMsg = '';

// Grade submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_submission'])) {
    $subId = (int)$_POST['sub_id'];
    $marks = (int)$_POST['marks'];
    $feedback = sanitize($_POST['feedback']);

    $stmt = $pdo->prepare('UPDATE assignment_submissions SET marks_obtained = ?, feedback = ?, status = "graded" WHERE id = ?');
    $stmt->execute([$marks, $feedback, $subId]);

    // Send notification to the student
    $stmtSt = $pdo->prepare('SELECT s.student_id, a.title, a.max_marks FROM assignment_submissions s JOIN assignments a ON s.assignment_id = a.id WHERE s.id = ?');
    $stmtSt->execute([$subId]);
    $subInfo = $stmtSt->fetch();

    if ($subInfo) {
        $notifTitle = "📝 Assignment Graded: " . $subInfo['title'];
        $notifMsg = "Your submission has been evaluated! Marks: {$marks}/{$subInfo['max_marks']}. Feedback: {$feedback}";
        $stmtN = $pdo->prepare('INSERT INTO notifications (student_id, title, message, type) VALUES (?, ?, ?, "success")');
        $stmtN->execute([$subInfo['student_id'], $notifTitle, $notifMsg]);
    }

    $successMsg = 'Submission graded and student notified!';
}

// Create assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_assignment'])) {
    $courseId = (int)$_POST['course_id'];
    $title = sanitize($_POST['title']);
    $desc = sanitize($_POST['description']);
    $dueDate = $_POST['due_date'];
    $maxMarks = (int)$_POST['max_marks'];

    $stmt = $pdo->prepare('INSERT INTO assignments (course_id, title, description, due_date, max_marks) VALUES (?,?,?,?,?)');
    $stmt->execute([$courseId, $title, $desc, $dueDate, $maxMarks]);
    $newAssignId = (int)$pdo->lastInsertId();

    try {
        $stmtDlAll = $pdo->prepare('
            INSERT IGNORE INTO student_assignment_deadlines (student_id, assignment_id, due_date)
            SELECT id, ?, GREATEST(?, DATE_ADD(created_at, INTERVAL 48 HOUR))
            FROM students
        ');
        $stmtDlAll->execute([$newAssignId, $dueDate]);
    } catch (PDOException $dlEx) {
        error_log('EduLearn - New Assignment Deadline Seed Error: ' . $dlEx->getMessage());
    }

    // Broadcast notification
    $stmtC = $pdo->prepare('SELECT title, course_code FROM courses WHERE id = ?');
    $stmtC->execute([$courseId]);
    $c = $stmtC->fetch();

    $notifTitle = "📋 New Assignment: " . $title;
    $notifMsg = "New assignment posted for {$c['title']} ({$c['course_code']}). Deadline: " . date('d M Y, h:i A', strtotime($dueDate)) . ". Maximum Marks: {$maxMarks}.";
    $stmtN = $pdo->prepare('INSERT INTO notifications (student_id, title, message, type) VALUES (NULL, ?, ?, "warning")');
    $stmtN->execute([$notifTitle, $notifMsg]);

    $successMsg = 'Assignment published and students notified!';
}

// Delete assignment
if (isset($_GET['delete']) && isset($_GET['aid'])) {
    $aid = (int)$_GET['aid'];
    $stmtDel = $pdo->prepare('DELETE FROM assignments WHERE id = ?');
    $stmtDel->execute([$aid]);
    redirect(BASE_URL . '/admin/create-assignment.php');
}

$courses = $pdo->query('SELECT id, title FROM courses WHERE status = "active"')->fetchAll();
$assignments = $pdo->query('SELECT a.*, c.title as course_title, (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id = a.id) as sub_count FROM assignments a JOIN courses c ON a.course_id = c.id ORDER BY a.created_at DESC')->fetchAll();

// Submissions view
$viewSubmissions = null;
$selectedAssignment = null;
if (isset($_GET['view_subs'])) {
    $aid = (int)$_GET['view_subs'];
    $stmtA = $pdo->prepare('SELECT a.*, c.title as course_title, c.course_code FROM assignments a JOIN courses c ON a.course_id = c.id WHERE a.id = ?');
    $stmtA->execute([$aid]);
    $selectedAssignment = $stmtA->fetch();

    $stmt = $pdo->prepare('SELECT s.*, st.name as student_name, st.student_id as st_code, st.email as student_email 
                           FROM assignment_submissions s 
                           JOIN students st ON s.student_id = st.id 
                           WHERE s.assignment_id = ? 
                           ORDER BY s.submitted_at DESC');
    $stmt->execute([$aid]);
    $viewSubmissions = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Assignments - EduLearn Admin</title>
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
      <span class="page-title">Assignment Management</span>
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

    <div class="row g-4 mb-4">
      <!-- Create assignment form -->
      <div class="col-lg-5">
        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-plus-circle text-accent"></i> Create Assignment</h5>
          <form method="POST" action="">
            <div class="mb-3">
              <label class="form-label-glass">Course *</label>
              <select name="course_id" class="form-select form-select-glass" required>
                <?php foreach ($courses as $c): ?>
                  <option value="<?= $c['id'] ?>"><?= sanitize($c['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Assignment Title *</label>
              <input type="text" name="title" class="form-control form-control-glass" placeholder="Project Report 1" required>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Due Date *</label>
              <input type="datetime-local" name="due_date" class="form-control form-control-glass" required>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Maximum Marks</label>
              <input type="number" name="max_marks" class="form-control form-control-glass" value="100">
            </div>
            <div class="mb-4">
              <label class="form-label-glass">Instructions</label>
              <textarea name="description" class="form-control form-control-glass" rows="3"></textarea>
            </div>
            <button type="submit" name="create_assignment" class="btn-primary-glow w-100 justify-content-center">
              Publish Assignment
            </button>
          </form>
        </div>
      </div>

      <!-- Assignment List -->
      <div class="col-lg-7">
        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-journal-text text-accent"></i> Published Assignments</h5>
          <div class="table-responsive">
            <table class="glass-table">
              <thead>
                <tr>
                  <th>Title</th>
                  <th>Course</th>
                  <th>Due Date</th>
                  <th>Submissions</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($assignments as $a): ?>
                  <tr>
                    <td class="fw-bold"><?= sanitize($a['title']) ?></td>
                    <td><?= sanitize($a['course_title']) ?></td>
                    <td><?= formatDate($a['due_date']) ?></td>
                    <td><span class="badge badge-glass badge-green"><?= $a['sub_count'] ?></span></td>
                    <td>
                      <a href="create-assignment.php?view_subs=<?= $a['id'] ?>" class="btn-glass btn-sm">Submissions</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- View Submissions Section -->
    <?php if ($viewSubmissions !== null): ?>
      <div class="glass-card mb-4" id="submissionsList">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
          <h5 class="section-title mb-0">
            <i class="bi bi-inbox-fill text-accent me-2"></i> 
            Submissions for: <?= sanitize($selectedAssignment['title'] ?? 'Assignment') ?> 
            <span class="badge badge-glass badge-purple ms-2"><?= sanitize($selectedAssignment['course_code'] ?? '') ?></span>
          </h5>
          <span class="badge badge-glass badge-green"><?= count($viewSubmissions) ?> Total Submissions</span>
        </div>

        <div class="table-responsive">
          <table class="glass-table">
            <thead>
              <tr>
                <th>Student</th>
                <th>Submission Date & Status</th>
                <th>Uploaded File</th>
                <th>Text Answer / Notes</th>
                <th>Grade</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($viewSubmissions)): ?>
                <tr><td colspan="6" class="text-center py-4 text-secondary">No students have submitted this assignment yet.</td></tr>
              <?php else: ?>
                <?php foreach ($viewSubmissions as $s): ?>
                  <tr>
                    <td>
                      <div class="fw-bold"><?= sanitize($s['student_name']) ?></div>
                      <small class="text-secondary"><?= $s['st_code'] ?> &bull; <?= sanitize($s['student_email']) ?></small>
                    </td>
                    <td>
                      <div><?= formatDateTime($s['submitted_at']) ?></div>
                      <span class="badge badge-glass <?= $s['status'] === 'late' ? 'badge-orange' : 'badge-green' ?> mt-1" style="font-size: 11px;">
                        <?= ucfirst($s['status']) ?>
                      </span>
                    </td>
                    <td>
                      <?php if ($s['file_name'] || $s['original_filename']): 
                        $dispName = $s['original_filename'] ?: $s['file_name'];
                        $dispExt = strtolower(pathinfo($dispName, PATHINFO_EXTENSION));
                        $fIcon = 'bi-file-earmark-text';
                        if ($dispExt === 'pdf') $fIcon = 'bi-file-earmark-pdf-fill text-danger';
                        elseif (in_array($dispExt, ['doc','docx'])) $fIcon = 'bi-file-earmark-word-fill text-primary';
                        elseif ($dispExt === 'zip') $fIcon = 'bi-file-earmark-zip-fill text-warning';
                      ?>
                        <div class="d-flex align-items-center gap-2 mb-1">
                          <i class="bi <?= $fIcon ?> fs-4"></i>
                          <div class="text-truncate" style="max-width: 170px;" title="<?= sanitize($dispName) ?>">
                            <div class="small fw-semibold text-truncate"><?= sanitize($dispName) ?></div>
                            <div class="text-secondary" style="font-size: 11px;"><?= $s['file_size'] ? formatFileSize($s['file_size']) : 'Attached File' ?></div>
                          </div>
                        </div>
                        <div class="d-flex gap-1">
                          <?php if ($dispExt === 'pdf'): ?>
                            <a href="download-submission.php?id=<?= $s['id'] ?>&view=1" target="_blank" class="btn-glass btn-sm py-0 px-2" style="font-size: 11px;" title="View in browser">
                              <i class="bi bi-eye"></i> View
                            </a>
                          <?php endif; ?>
                          <a href="download-submission.php?id=<?= $s['id'] ?>" class="btn-glass btn-sm py-0 px-2" style="font-size: 11px;" title="Download original file">
                            <i class="bi bi-download"></i> Download
                          </a>
                        </div>
                      <?php else: ?>
                        <span class="text-secondary small"><i class="bi bi-dash-circle me-1"></i>No file</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if (!empty($s['text_answer'])): ?>
                        <div class="p-2 rounded-2 text-light" style="max-width: 240px; max-height: 75px; overflow-y: auto; font-size: 12px; background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); white-space: pre-wrap;"><?= sanitize($s['text_answer']) ?></div>
                      <?php else: ?>
                        <span class="text-secondary small">—</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($s['marks_obtained'] !== null): ?>
                        <span class="badge badge-glass badge-green mb-1"><?= $s['marks_obtained'] ?> / <?= $selectedAssignment['max_marks'] ?? 100 ?> Marks</span>
                        <?php if ($s['feedback']): ?>
                          <div class="small text-secondary text-truncate" style="max-width: 150px;" title="<?= sanitize($s['feedback']) ?>">
                            <i class="bi bi-chat-dots me-1"></i><?= sanitize($s['feedback']) ?>
                          </div>
                        <?php endif; ?>
                      <?php else: ?>
                        <span class="badge badge-glass badge-orange">Pending</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <button class="btn-glass btn-sm" data-bs-toggle="modal" data-bs-target="#gradeModal<?= $s['id'] ?>">
                        <i class="bi bi-pencil-square me-1"></i> Grade
                      </button>
                    </td>
                  </tr>

                  <!-- Grade Modal -->
                  <div class="modal fade modal-glass" id="gradeModal<?= $s['id'] ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                      <div class="modal-content">
                        <div class="modal-header">
                          <h5 class="modal-title">Grade Submission - <?= sanitize($s['student_name']) ?></h5>
                          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form method="POST" action="">
                          <div class="modal-body">
                            <input type="hidden" name="sub_id" value="<?= $s['id'] ?>">
                            <div class="mb-3">
                              <label class="form-label-glass">Marks Obtained (Max: <?= $selectedAssignment['max_marks'] ?? 100 ?>) *</label>
                              <input type="number" name="marks" class="form-control form-control-glass" min="0" max="<?= $selectedAssignment['max_marks'] ?? 100 ?>" value="<?= $s['marks_obtained'] ?? 0 ?>" required>
                            </div>
                            <div class="mb-3">
                              <label class="form-label-glass">Feedback / Teacher Remarks</label>
                              <textarea name="feedback" class="form-control form-control-glass" rows="3" placeholder="Great analysis, thorough documentation..."><?= htmlspecialchars($s['feedback'] ?? '') ?></textarea>
                            </div>
                          </div>
                          <div class="modal-footer">
                            <button type="button" class="btn-glass" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="grade_submission" class="btn-primary-glow">
                              <i class="bi bi-check-lg me-1"></i> Save Grade & Notify Student
                            </button>
                          </div>
                        </form>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
