<?php
require_once '../includes/admin-session-check.php';

$stmt = $pdo->query('SELECT COUNT(*) FROM students WHERE status = "active"'); 
$totalStudents = (int)$stmt->fetchColumn();

$stmt = $pdo->query('SELECT COUNT(*) FROM courses WHERE status = "active"'); 
$totalCourses = (int)$stmt->fetchColumn();

$stmt = $pdo->query('SELECT COUNT(*) FROM assignment_submissions'); 
$totalSubmissions = (int)$stmt->fetchColumn();

$stmt = $pdo->query('SELECT COUNT(*) FROM live_lectures WHERE status IN ("live", "upcoming")'); 
$liveLectures = (int)$stmt->fetchColumn();

$stmt = $pdo->query('SELECT COUNT(*) FROM quizzes WHERE status = "active"'); 
$activeQuizzes = (int)$stmt->fetchColumn();

$stmt = $pdo->query('SELECT COUNT(*) FROM recorded_lectures'); 
$totalRecorded = (int)$stmt->fetchColumn();

// Recent students
$stmt = $pdo->query('SELECT s.name, s.email, s.student_id, s.created_at FROM students s ORDER BY s.created_at DESC LIMIT 5');
$recentStudents = $stmt->fetchAll();

// Recent live lectures
$stmtLive = $pdo->query('SELECT l.*, c.course_code FROM live_lectures l JOIN courses c ON l.course_id = c.id ORDER BY l.scheduled_at DESC LIMIT 4');
$recentLive = $stmtLive->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard - EduLearn</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <script src="../assets/js/theme.js"></script>
  <style>
    .pulse-live {
      display: inline-block;
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background: #dc2626;
      box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.7);
      animation: pulse-red 1.5s infinite;
      margin-right: 6px;
    }
    @keyframes pulse-red {
      0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.7); }
      70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(220, 38, 38, 0); }
      100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
    }
  </style>
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<?php require_once '../includes/admin-sidebar.php'; ?>

<div class="main-content">
  <div class="top-navbar">
    <div class="d-flex align-items-center gap-3">
      <button class="sidebar-toggle" id="sidebarToggle"><i class="bi bi-list"></i></button>
      <span class="page-title"><i class="bi bi-shield-check text-primary me-2"></i>Executive Administration Dashboard</span>
    </div>
    <div class="navbar-actions">
      <button type="button" class="navbar-icon-btn theme-toggle-btn" id="themeToggleBtn" aria-label="Toggle theme" title="Switch to Dark Mode" onclick="toggleAppTheme()">
        <i class="bi bi-moon-stars-fill theme-icon-moon"></i>
        <i class="bi bi-sun-fill theme-icon-sun d-none"></i>
      </button>
      <a href="profile.php" class="navbar-icon-btn"><i class="bi bi-person font-weight-bold"></i></a>
    </div>
  </div>

  <div class="page-content">
    <!-- Stat cards -->
    <div class="row g-4 mb-4">
      <div class="col-sm-6 col-lg-3">
        <a href="manage-students.php" class="text-decoration-none">
          <div class="stat-card blue">
            <div class="stat-icon blue"><i class="bi bi-people-fill"></i></div>
            <div class="stat-value"><?= $totalStudents ?></div>
            <div class="stat-label">Total Active Students</div>
          </div>
        </a>
      </div>
      <div class="col-sm-6 col-lg-3">
        <a href="live-lectures.php" class="text-decoration-none">
          <div class="stat-card red">
            <div class="stat-icon red"><i class="bi bi-broadcast"></i></div>
            <div class="stat-value"><?= $liveLectures ?></div>
            <div class="stat-label">Live / Scheduled Classes</div>
          </div>
        </a>
      </div>
      <div class="col-sm-6 col-lg-3">
        <a href="recorded-lectures.php" class="text-decoration-none">
          <div class="stat-card purple">
            <div class="stat-icon purple"><i class="bi bi-camera-reels-fill"></i></div>
            <div class="stat-value"><?= $totalRecorded ?></div>
            <div class="stat-label">Recorded Lectures</div>
          </div>
        </a>
      </div>
      <div class="col-sm-6 col-lg-3">
        <a href="create-quiz.php" class="text-decoration-none">
          <div class="stat-card orange">
            <div class="stat-icon orange"><i class="bi bi-patch-question-fill"></i></div>
            <div class="stat-value"><?= $activeQuizzes ?></div>
            <div class="stat-label">Active Examinations</div>
          </div>
        </a>
      </div>
    </div>

    <!-- Quick Action Hub -->
    <div class="row g-4 mb-4">
      <div class="col-md-3">
        <div class="glass-card text-center p-3 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="stat-icon red mx-auto mb-2"><i class="bi bi-broadcast"></i></div>
            <h6 class="fw-bold mb-1">Live Class Setup</h6>
            <p class="text-secondary small mb-3">Schedule Google Meet or Zoom lectures.</p>
          </div>
          <a href="live-lectures.php" class="btn btn-sm btn-outline-danger">Schedule Live</a>
        </div>
      </div>
      <div class="col-md-3">
        <div class="glass-card text-center p-3 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="stat-icon purple mx-auto mb-2"><i class="bi bi-camera-reels"></i></div>
            <h6 class="fw-bold mb-1">Recorded Lectures</h6>
            <p class="text-secondary small mb-3">Add lecture videos and track student watch logs.</p>
          </div>
          <a href="recorded-lectures.php" class="btn btn-sm btn-outline-primary">Video Library</a>
        </div>
      </div>
      <div class="col-md-3">
        <div class="glass-card text-center p-3 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="stat-icon blue mx-auto mb-2"><i class="bi bi-cloud-upload"></i></div>
            <h6 class="fw-bold mb-1">Upload Material</h6>
            <p class="text-secondary small mb-3">Share study notes and textbooks.</p>
          </div>
          <a href="upload-material.php" class="btn btn-sm btn-outline-primary">Upload Resource</a>
        </div>
      </div>
      <div class="col-md-3">
        <div class="glass-card text-center p-3 h-100 d-flex flex-column justify-content-between">
          <div>
            <div class="stat-icon green mx-auto mb-2"><i class="bi bi-patch-question"></i></div>
            <h6 class="fw-bold mb-1">Quiz Builder</h6>
            <p class="text-secondary small mb-3">Create timed MCQs and review scores.</p>
          </div>
          <a href="create-quiz.php" class="btn btn-sm btn-outline-success">Manage Quizzes</a>
        </div>
      </div>
    </div>

    <!-- Live Lectures & Recent Students -->
    <div class="row g-4 mb-4">
      <div class="col-lg-6">
        <div class="glass-card h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="section-title mb-0"><i class="bi bi-broadcast text-danger"></i> Recent & Ongoing Live Classes</h5>
            <a href="live-lectures.php" class="btn btn-sm btn-outline-danger">All Lectures</a>
          </div>
          <div class="d-flex flex-column gap-2">
            <?php foreach ($recentLive as $rl): ?>
              <div class="p-3 rounded-glass border d-flex justify-content-between align-items-center" style="background:#f8fafc;">
                <div>
                  <div class="fw-bold" style="color: #1e1b4b;"><?= sanitize($rl['topic']) ?></div>
                  <small class="text-secondary"><?= $rl['course_code'] ?> | <?= sanitize($rl['faculty_name']) ?> | <?= formatDateTime($rl['scheduled_at']) ?></small>
                </div>
                <div>
                  <?php if ($rl['status'] == 'live'): ?>
                    <span class="badge badge-glass badge-red"><span class="pulse-live"></span> LIVE</span>
                  <?php elseif ($rl['status'] == 'upcoming'): ?>
                    <span class="badge badge-glass badge-orange">Upcoming</span>
                  <?php else: ?>
                    <span class="badge badge-glass badge-purple">Completed</span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="glass-card h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="section-title mb-0"><i class="bi bi-people text-accent"></i> Recently Registered Students</h5>
            <a href="manage-students.php" class="btn btn-sm btn-outline-primary">View Directory</a>
          </div>
          <div class="table-responsive">
            <table class="glass-table">
              <thead>
                <tr>
                  <th>Student Code</th>
                  <th>Name & Email</th>
                  <th>Joined Date</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recentStudents as $s): ?>
                  <tr>
                    <td><span class="badge badge-glass badge-blue"><?= $s['student_id'] ?></span></td>
                    <td>
                      <div class="fw-bold"><?= sanitize($s['name']) ?></div>
                      <small class="text-secondary"><?= sanitize($s['email']) ?></small>
                    </td>
                    <td><?= formatDate($s['created_at']) ?></td>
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
