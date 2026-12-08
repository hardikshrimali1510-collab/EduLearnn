<?php
require_once '../includes/session-check.php';

$studentId = $_SESSION['student_id'];

// 1. Overall course attendance summary
$stmt = $pdo->prepare('SELECT COUNT(*) as total, 
  SUM(CASE WHEN status="present" THEN 1 ELSE 0 END) as present, 
  SUM(CASE WHEN status="absent" THEN 1 ELSE 0 END) as absent, 
  SUM(CASE WHEN status="late" THEN 1 ELSE 0 END) as late 
  FROM attendance WHERE student_id = ?');
$stmt->execute([$studentId]);
$summary = $stmt->fetch();

$totalClasses = $summary['total'] ?: 0;
$present = $summary['present'] ?: 0;
$absent = $summary['absent'] ?: 0;
$late = $summary['late'] ?: 0;
$rate = $totalClasses > 0 ? round(($present / $totalClasses) * 100) : 0;

// 2. Attendance per course breakdown
$stmt = $pdo->prepare('SELECT c.title, c.course_code, COUNT(a.id) as total, 
  SUM(CASE WHEN a.status="present" THEN 1 ELSE 0 END) as present,
  SUM(CASE WHEN a.status="absent" THEN 1 ELSE 0 END) as absent,
  SUM(CASE WHEN a.status="late" THEN 1 ELSE 0 END) as late
  FROM attendance a 
  JOIN courses c ON a.course_id = c.id 
  WHERE a.student_id = ? 
  GROUP BY a.course_id, c.title, c.course_code');
$stmt->execute([$studentId]);
$courseAttendance = $stmt->fetchAll();

// 3. Live Lecture Join Attendance Events
$stmtLiveAtt = $pdo->prepare('SELECT la.*, l.topic as lecture_topic, l.faculty_name, l.duration_mins, c.title as course_title, c.course_code 
  FROM lecture_attendance la 
  JOIN live_lectures l ON la.lecture_id = l.id 
  JOIN courses c ON l.course_id = c.id 
  WHERE la.student_id = ? 
  ORDER BY la.joined_at DESC');
$stmtLiveAtt->execute([$studentId]);
$liveAttendanceRecords = $stmtLiveAtt->fetchAll();
$liveJoinCount = count($liveAttendanceRecords);

// 4. Daily attendance log
$stmt = $pdo->prepare('SELECT a.*, c.title as course_title, c.course_code FROM attendance a JOIN courses c ON a.course_id = c.id WHERE a.student_id = ? ORDER BY a.date DESC LIMIT 20');
$stmt->execute([$studentId]);
$recentLog = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Attendance Tracker - EduLearn</title>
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
      <span class="page-title"><i class="bi bi-calendar-check-fill text-accent me-2"></i>Attendance Tracker & Lecture Logs</span>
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
    <!-- STAT CARDS -->
    <div class="row g-4 mb-4">
      <div class="col-sm-6 col-lg-3">
        <div class="stat-card blue">
          <div class="stat-icon blue"><i class="bi bi-percent"></i></div>
          <div class="stat-value"><?= $rate ?>%</div>
          <div class="stat-label">Course Attendance Rate</div>
        </div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="stat-card green">
          <div class="stat-icon green"><i class="bi bi-check-circle"></i></div>
          <div class="stat-value"><?= $present ?></div>
          <div class="stat-label">Days Present</div>
        </div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="stat-card purple">
          <div class="stat-icon purple"><i class="bi bi-broadcast"></i></div>
          <div class="stat-value"><?= $liveJoinCount ?></div>
          <div class="stat-label">Live Lectures Joined</div>
        </div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="stat-card red">
          <div class="stat-icon red"><i class="bi bi-x-circle"></i></div>
          <div class="stat-value"><?= $absent ?></div>
          <div class="stat-label">Days Absent</div>
        </div>
      </div>
    </div>

    <!-- SECTION 1: LIVE LECTURE JOIN EVENTS -->
    <div class="glass-card mb-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h5 class="section-title mb-1"><i class="bi bi-broadcast text-danger me-2"></i> Live Lecture Digital Join Attendance</h5>
          <small class="text-secondary">Logged automatically whenever you launch a live lecture link through the portal.</small>
        </div>
        <a href="live-lectures.php" class="btn btn-sm btn-outline-danger"><i class="bi bi-play-circle me-1"></i> Check Live Schedule</a>
      </div>

      <div class="table-responsive">
        <table class="glass-table">
          <thead>
            <tr>
              <th>Lecture Topic</th>
              <th>Course</th>
              <th>Faculty</th>
              <th>Join Timestamp</th>
              <th>Platform</th>
              <th>Attendance Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($liveAttendanceRecords)): ?>
              <tr><td colspan="6" class="text-center py-4 text-secondary">No live lecture join records found yet. Join an ongoing session via Live Lectures!</td></tr>
            <?php else: ?>
              <?php foreach ($liveAttendanceRecords as $lar): ?>
                <tr>
                  <td class="fw-bold" style="color: #1e1b4b;"><?= sanitize($lar['lecture_topic']) ?></td>
                  <td><span class="badge badge-glass badge-blue"><?= $lar['course_code'] ?></span> <?= sanitize($lar['course_title']) ?></td>
                  <td><?= sanitize($lar['faculty_name']) ?></td>
                  <td><i class="bi bi-clock me-1 text-accent"></i> <?= formatDateTime($lar['joined_at']) ?></td>
                  <td><span class="badge bg-light text-secondary border"><?= sanitize($lar['platform']) ?></span></td>
                  <td><span class="badge badge-glass badge-green"><i class="bi bi-check-circle-fill me-1"></i> Digital Join Logged</span></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- SECTION 2: COURSE ATTENDANCE BREAKDOWN -->
    <div class="row g-4 mb-4">
      <div class="col-lg-12">
        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-bar-chart-line text-accent"></i> Subject-Wise Attendance Breakdown</h5>
          <div class="row g-3">
            <?php if (empty($courseAttendance)): ?>
              <div class="col-12 text-secondary py-3 text-center">No subject attendance records found.</div>
            <?php else: ?>
              <?php foreach ($courseAttendance as $ca): ?>
                <?php $courseRate = $ca['total'] > 0 ? round(($ca['present'] / $ca['total']) * 100) : 0; ?>
                <div class="col-md-6 col-lg-4">
                  <div class="p-3 rounded-glass" style="background:#f8fafc; border:1px solid #e2e8f0;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <span class="fw-bold text-dark"><?= $ca['course_code'] ?> - <?= sanitize($ca['title']) ?></span>
                      <span class="fw-bold text-primary"><?= $courseRate ?>%</span>
                    </div>
                    <div class="progress-glass mb-2">
                      <div class="progress-fill" style="width: <?= $courseRate ?>%;"></div>
                    </div>
                    <div class="d-flex justify-content-between small text-secondary">
                      <span>Present: <?= $ca['present'] ?></span>
                      <span>Absent: <?= $ca['absent'] ?></span>
                      <span>Total Sessions: <?= $ca['total'] ?></span>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- SECTION 3: RECENT ATTENDANCE LOG -->
    <div class="glass-card">
      <h5 class="section-title mb-4"><i class="bi bi-list-check text-accent"></i> Daily Class Log History</h5>
      <div class="table-responsive">
        <table class="glass-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Course</th>
              <th>Status</th>
              <th>Verification Mode</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentLog)): ?>
              <tr><td colspan="4" class="text-center py-4 text-secondary">No daily attendance logged yet.</td></tr>
            <?php else: ?>
              <?php foreach ($recentLog as $log): ?>
                <tr>
                  <td><i class="bi bi-calendar3 me-1 text-accent"></i> <?= formatDate($log['date']) ?></td>
                  <td class="fw-bold"><?= $log['course_code'] ?> - <?= sanitize($log['course_title']) ?></td>
                  <td>
                    <?php if ($log['status'] == 'present'): ?>
                      <span class="badge badge-glass badge-green">Present</span>
                    <?php elseif ($log['status'] == 'late'): ?>
                      <span class="badge badge-glass badge-orange">Late</span>
                    <?php else: ?>
                      <span class="badge badge-glass badge-red">Absent</span>
                    <?php endif; ?>
                  </td>
                  <td><span class="text-secondary small">Faculty Academic Register</span></td>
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
