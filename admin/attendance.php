<?php
require_once '../includes/admin-session-check.php';

$successMsg = '';

// Handle marking attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_attendance'])) {
    $courseId = (int)$_POST['course_id'];
    $date = $_POST['attendance_date'];
    $attendanceData = $_POST['attendance'] ?? [];

    foreach ($attendanceData as $studentId => $status) {
        $stmt = $pdo->prepare('INSERT INTO attendance (student_id, course_id, date, status, marked_by) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status), marked_by=VALUES(marked_by)');
        $stmt->execute([(int)$studentId, $courseId, $date, $status, $_SESSION['admin_id']]);
    }
    $successMsg = 'Attendance updated successfully!';
}

$courses = $pdo->query('SELECT id, title FROM courses WHERE status = "active"')->fetchAll();

$selectedCourse = (int)($_POST['course_id'] ?? $_GET['course_id'] ?? ($courses[0]['id'] ?? 0));
$selectedDate = $_POST['attendance_date'] ?? $_GET['attendance_date'] ?? date('Y-m-d');

$students = [];
if ($selectedCourse > 0) {
    $stmt = $pdo->prepare('SELECT s.id, s.name, s.student_id, a.status as current_status FROM students s JOIN enrollments e ON s.id = e.student_id LEFT JOIN attendance a ON s.id = a.student_id AND a.course_id = ? AND a.date = ? WHERE e.course_id = ? ORDER BY s.name');
    $stmt->execute([$selectedCourse, $selectedDate, $selectedCourse]);
    $students = $stmt->fetchAll();
}

// Fetch Live Lecture Join Events
$stmtLiveAtt = $pdo->query('SELECT la.*, s.name as student_name, s.student_id as student_code, l.topic as lecture_topic, c.course_code, c.title as course_title 
  FROM lecture_attendance la 
  JOIN students s ON la.student_id = s.id 
  JOIN live_lectures l ON la.lecture_id = l.id 
  JOIN courses c ON l.course_id = c.id 
  ORDER BY la.joined_at DESC LIMIT 20');
$liveJoinLogs = $stmtLiveAtt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mark Attendance - EduLearn Admin</title>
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
      <span class="page-title">Attendance Management</span>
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

    <div class="glass-card mb-4">
      <form method="GET" action="" class="row g-3">
        <div class="col-md-5">
          <label class="form-label-glass">Course</label>
          <select name="course_id" class="form-select form-select-glass" onchange="this.form.submit()">
            <?php foreach ($courses as $c): ?>
              <option value="<?= $c['id'] ?>" <?= $selectedCourse == $c['id'] ? 'selected' : '' ?>><?= sanitize($c['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label-glass">Date</label>
          <input type="date" name="attendance_date" class="form-control form-control-glass" value="<?= $selectedDate ?>" onchange="this.form.submit()">
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button type="submit" class="btn-primary-glow w-100"><i class="bi bi-filter"></i> Load</button>
        </div>
      </form>
    </div>

    <div class="glass-card">
      <h5 class="section-title mb-4"><i class="bi bi-calendar-check-fill text-accent"></i> Mark Attendance</h5>
      <form method="POST" action="">
        <input type="hidden" name="course_id" value="<?= $selectedCourse ?>">
        <input type="hidden" name="attendance_date" value="<?= $selectedDate ?>">

        <div class="table-responsive mb-4">
          <table class="glass-table">
            <thead>
              <tr>
                <th>Student ID</th>
                <th>Name</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($students)): ?>
                <tr><td colspan="3" class="text-center py-4 text-secondary">No enrolled students found for this course.</td></tr>
              <?php else: ?>
                <?php foreach ($students as $s): ?>
                  <?php $st = $s['current_status'] ?? 'present'; ?>
                  <tr>
                    <td><span class="badge badge-glass badge-blue"><?= $s['student_id'] ?></span></td>
                    <td class="fw-bold"><?= sanitize($s['name']) ?></td>
                    <td>
                      <div class="btn-group" role="group">
                        <input type="radio" class="btn-check" name="attendance[<?= $s['id'] ?>]" id="p_<?= $s['id'] ?>" value="present" <?= $st == 'present' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-success btn-sm" for="p_<?= $s['id'] ?>">Present</label>

                        <input type="radio" class="btn-check" name="attendance[<?= $s['id'] ?>]" id="a_<?= $s['id'] ?>" value="absent" <?= $st == 'absent' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-danger btn-sm" for="a_<?= $s['id'] ?>">Absent</label>

                        <input type="radio" class="btn-check" name="attendance[<?= $s['id'] ?>]" id="l_<?= $s['id'] ?>" value="late" <?= $st == 'late' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-warning btn-sm" for="l_<?= $s['id'] ?>">Late</label>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if (!empty($students)): ?>
          <button type="submit" name="mark_attendance" class="btn-primary-glow"><i class="bi bi-save"></i> Save Attendance</button>
        <?php endif; ?>
      </form>
    </div>

    <!-- Live Lecture Digital Join Audit -->
    <div class="glass-card mt-4">
      <h5 class="section-title mb-3"><i class="bi bi-broadcast text-danger me-2"></i> Live Lecture Digital Join Logs</h5>
      <div class="table-responsive">
        <table class="glass-table">
          <thead>
            <tr>
              <th>Student</th>
              <th>Lecture Topic</th>
              <th>Course</th>
              <th>Join Timestamp</th>
              <th>Platform</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($liveJoinLogs)): ?>
              <tr><td colspan="6" class="text-center py-4 text-secondary">No live lecture join events recorded yet.</td></tr>
            <?php else: ?>
              <?php foreach ($liveJoinLogs as $lj): ?>
                <tr>
                  <td>
                    <div class="fw-bold"><?= sanitize($lj['student_name']) ?></div>
                    <small class="text-secondary"><?= $lj['student_code'] ?></small>
                  </td>
                  <td class="fw-bold" style="color: #1e1b4b;"><?= sanitize($lj['lecture_topic']) ?></td>
                  <td><span class="badge badge-glass badge-blue"><?= $lj['course_code'] ?></span> <?= sanitize($lj['course_title']) ?></td>
                  <td><i class="bi bi-clock me-1 text-accent"></i> <?= formatDateTime($lj['joined_at']) ?></td>
                  <td><span class="badge bg-light text-secondary border"><?= sanitize($lj['platform']) ?></span></td>
                  <td><span class="badge badge-glass badge-green"><i class="bi bi-check-circle-fill me-1"></i> Join Verified</span></td>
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
