<?php
require_once '../includes/session-check.php';

$studentId = $_SESSION['student_id'];

// 1. Enrolled courses count
$stmt = $pdo->prepare('SELECT COUNT(*) FROM enrollments WHERE student_id = ?');
$stmt->execute([$studentId]);
$enrolledCount = (int)$stmt->fetchColumn();

// 2. Pending assignments count
$stmt = $pdo->prepare('SELECT COUNT(*) FROM assignments a 
  JOIN enrollments e ON a.course_id = e.course_id 
  WHERE e.student_id = ? AND a.due_date > NOW() 
  AND a.id NOT IN (SELECT assignment_id FROM assignment_submissions WHERE student_id = ?)');
$stmt->execute([$studentId, $studentId]);
$pendingAssignments = (int)$stmt->fetchColumn();

// 3. Live lectures active / upcoming count
$stmt = $pdo->prepare('SELECT COUNT(*) FROM live_lectures l 
  JOIN enrollments e ON l.course_id = e.course_id 
  WHERE e.student_id = ? AND l.status IN ("live", "upcoming")');
$stmt->execute([$studentId]);
$liveLecturesCount = (int)$stmt->fetchColumn();

// 4. Available active quizzes count
$stmt = $pdo->prepare('SELECT COUNT(*) FROM quizzes q 
  JOIN enrollments e ON q.course_id = e.course_id 
  WHERE e.student_id = ? AND q.status = "active"');
$stmt->execute([$studentId]);
$availableQuizzesCount = (int)$stmt->fetchColumn();

// 5. Enrolled courses with progress
$stmt = $pdo->prepare('SELECT c.*, e.progress FROM courses c 
  JOIN enrollments e ON c.id = e.course_id 
  WHERE e.student_id = ? LIMIT 6');
$stmt->execute([$studentId]);
$enrolledCourses = $stmt->fetchAll();

// 6. Upcoming live lectures list
$stmt = $pdo->prepare('SELECT l.*, c.title as course_title, c.course_code 
  FROM live_lectures l 
  JOIN courses c ON l.course_id = c.id 
  JOIN enrollments e ON l.course_id = e.course_id 
  WHERE e.student_id = ? AND l.status IN ("live", "upcoming") 
  ORDER BY CASE WHEN l.status = "live" THEN 1 ELSE 2 END, l.scheduled_at ASC LIMIT 2');
$stmt->execute([$studentId]);
$upcomingLive = $stmt->fetchAll();

// 7. Recent recorded lectures
$stmt = $pdo->prepare('SELECT r.*, c.title as course_title, c.course_code 
  FROM recorded_lectures r 
  JOIN courses c ON r.course_id = c.id 
  JOIN enrollments e ON c.id = e.course_id 
  WHERE e.student_id = ? 
  ORDER BY r.created_at DESC LIMIT 3');
$stmt->execute([$studentId]);
$recentRecorded = $stmt->fetchAll();

// 8. Recent study materials
$stmt = $pdo->prepare('SELECT m.*, c.title as course_title, c.course_code 
  FROM materials m 
  JOIN courses c ON m.course_id = c.id 
  JOIN enrollments e ON c.id = e.course_id 
  WHERE e.student_id = ? 
  ORDER BY m.created_at DESC LIMIT 3');
$stmt->execute([$studentId]);
$recentMaterials = $stmt->fetchAll();

// 9. Upcoming assignment deadlines
$stmt = $pdo->prepare('SELECT a.*, c.title as course_title, c.course_code 
  FROM assignments a 
  JOIN courses c ON a.course_id = c.id 
  JOIN enrollments e ON a.course_id = e.course_id 
  WHERE e.student_id = ? AND a.due_date > NOW() 
  ORDER BY a.due_date ASC LIMIT 4');
$stmt->execute([$studentId]);
$upcomingAssignments = $stmt->fetchAll();

// 10. Recent Notifications
$stmt = $pdo->prepare('SELECT * FROM notifications 
  WHERE (student_id = ? OR student_id IS NULL) 
  ORDER BY created_at DESC LIMIT 4');
$stmt->execute([$studentId]);
$recentNotifications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Dashboard - EduLearn</title>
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
<?php require_once '../includes/student-sidebar.php'; ?>

<div class="main-content">
  <!-- TOP NAVBAR -->
  <div class="top-navbar">
    <div class="d-flex align-items-center gap-3">
      <button class="sidebar-toggle" id="sidebarToggle"><i class="bi bi-list"></i></button>
      <span class="page-title"><i class="bi bi-grid-fill text-primary me-2"></i>Dashboard</span>
    </div>
    <div class="navbar-actions">
      <button type="button" class="navbar-icon-btn theme-toggle-btn" id="themeToggleBtn" aria-label="Toggle theme" title="Switch to Dark Mode" onclick="toggleAppTheme()">
        <i class="bi bi-moon-stars-fill theme-icon-moon"></i>
        <i class="bi bi-sun-fill theme-icon-sun d-none"></i>
      </button>
      <a href="notifications.php" class="navbar-icon-btn">
        <i class="bi bi-bell"></i>
        <?php if ($unreadCount > 0): ?><span class="notification-dot"></span><?php endif; ?>
      </a>
      <a href="profile.php" class="navbar-icon-btn"><i class="bi bi-person"></i></a>
    </div>
  </div>

  <!-- PAGE CONTENT -->
  <div class="page-content">
    <!-- Welcome Header -->
    <div class="glass-card mb-4" style="background: linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%); border: 1px solid #bfdbfe;">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
          <h3 class="fw-extrabold mb-1" style="color: #1e3a8a; font-weight: 800;">Welcome back, <?= sanitize($currentStudent['name']) ?>! 👋</h3>
          <p class="mb-0" style="color: #475569; font-weight: 500;">
            Student ID: <span class="badge badge-glass badge-blue"><?= $currentStudent['student_id'] ?></span> | Academic Portal is synchronized and up-to-date.
          </p>
        </div>
        <div class="d-flex gap-2">
          <a href="live-lectures.php" class="btn btn-danger btn-sm rounded-pill px-3"><span class="pulse-live"></span> Live Classes (<?= $liveLecturesCount ?>)</a>
          <a href="courses.php" class="btn-primary-glow btn-sm"><i class="bi bi-compass"></i> My Courses</a>
        </div>
      </div>
    </div>

    <!-- 4 CORE STAT CARDS -->
    <div class="row g-4 mb-4">
      <div class="col-sm-6 col-lg-3">
        <a href="courses.php" class="text-decoration-none">
          <div class="stat-card blue">
            <div class="stat-icon blue"><i class="bi bi-journal-bookmark-fill"></i></div>
            <div class="stat-value"><?= $enrolledCount ?></div>
            <div class="stat-label">Enrolled Courses</div>
          </div>
        </a>
      </div>
      <div class="col-sm-6 col-lg-3">
        <a href="live-lectures.php" class="text-decoration-none">
          <div class="stat-card red">
            <div class="stat-icon red"><i class="bi bi-broadcast"></i></div>
            <div class="stat-value"><?= $liveLecturesCount ?></div>
            <div class="stat-label">Live / Scheduled Lectures</div>
          </div>
        </a>
      </div>
      <div class="col-sm-6 col-lg-3">
        <a href="assignments.php" class="text-decoration-none">
          <div class="stat-card orange">
            <div class="stat-icon orange"><i class="bi bi-clock-history"></i></div>
            <div class="stat-value"><?= $pendingAssignments ?></div>
            <div class="stat-label">Pending Assignments</div>
          </div>
        </a>
      </div>
      <div class="col-sm-6 col-lg-3">
        <a href="quizzes.php" class="text-decoration-none">
          <div class="stat-card purple">
            <div class="stat-icon purple"><i class="bi bi-patch-question-fill"></i></div>
            <div class="stat-value"><?= $availableQuizzesCount ?></div>
            <div class="stat-label">Available Quizzes</div>
          </div>
        </a>
      </div>
    </div>

    <!-- LIVE SESSIONS ALERT BANNER (If any live now) -->
    <?php if (!empty($upcomingLive)): ?>
      <div class="glass-card mb-4 border-2 border-danger" style="background: #fff5f5;">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="fw-bold mb-0 text-danger"><span class="pulse-live"></span> Live Class Broadcasts</h5>
          <a href="live-lectures.php" class="btn btn-sm btn-outline-danger">View Full Schedule</a>
        </div>
        <div class="row g-3">
          <?php foreach ($upcomingLive as $ul): ?>
            <div class="col-md-6">
              <div class="p-3 bg-white rounded-glass border d-flex justify-content-between align-items-center">
                <div>
                  <div class="fw-bold" style="color: #1e1b4b;"><?= sanitize($ul['topic']) ?></div>
                  <small class="text-secondary"><?= $ul['course_code'] ?> | <?= sanitize($ul['faculty_name']) ?> | <?= formatDateTime($ul['scheduled_at']) ?></small>
                </div>
                <a href="../api/join_lecture.php?lecture_id=<?= $ul['id'] ?>" target="_blank" class="btn btn-sm btn-danger px-3">
                  <i class="bi bi-box-arrow-up-right me-1"></i> Join
                </a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
      <!-- MY COURSES SECTION -->
      <div class="col-lg-8">
        <div class="glass-card mb-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="section-title mb-0"><i class="bi bi-book text-accent"></i> My Enrolled Courses</h5>
            <a href="courses.php" class="btn btn-sm btn-outline-primary">View All</a>
          </div>
          <div class="row g-3">
            <?php foreach ($enrolledCourses as $course): ?>
              <div class="col-md-6">
                <div class="p-3 rounded-glass" style="background:#f8fafc; border:1px solid #e2e8f0;">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge badge-glass badge-blue"><?= $course['course_code'] ?></span>
                    <span class="small fw-bold text-primary"><?= $course['progress'] ?>% Progress</span>
                  </div>
                  <h6 class="fw-bold mb-1" style="color: #1e1b4b;"><?= sanitize($course['title']) ?></h6>
                  <small class="text-secondary d-block mb-2"><i class="bi bi-person me-1"></i><?= sanitize($course['instructor']) ?></small>
                  <div class="progress-glass">
                    <div class="progress-fill" style="width: <?= $course['progress'] ?>%;"></div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- RECENT RECORDED LECTURES -->
        <div class="glass-card">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="section-title mb-0"><i class="bi bi-camera-reels text-accent"></i> Recently Added Video Lectures</h5>
            <a href="recorded-lectures.php" class="btn btn-sm btn-outline-primary">Watch All</a>
          </div>
          <div class="row g-3">
            <?php foreach ($recentRecorded as $rr): ?>
              <div class="col-md-4">
                <div class="p-3 rounded-glass h-100 d-flex flex-column justify-content-between" style="background:#f8fafc; border:1px solid #e2e8f0;">
                  <div>
                    <span class="badge badge-glass badge-purple mb-2"><?= $rr['course_code'] ?></span>
                    <h6 class="fw-bold mb-1" style="font-size:14px; color:#1e1b4b;"><?= sanitize($rr['title']) ?></h6>
                    <small class="text-secondary d-block mb-2"><?= sanitize($rr['faculty_name']) ?></small>
                  </div>
                  <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                    <small class="text-secondary"><i class="bi bi-clock me-1"></i><?= $rr['duration'] ?></small>
                    <a href="recorded-lectures.php" class="btn btn-sm btn-outline-primary py-0"><i class="bi bi-play-fill"></i> Play</a>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- SIDEBAR NOTIFICATIONS & DEADLINES -->
      <div class="col-lg-4">
        <!-- DEADLINES -->
        <div class="glass-card mb-4">
          <h5 class="section-title mb-3"><i class="bi bi-clock-history text-orange"></i> Upcoming Deadlines</h5>
          <?php if (empty($upcomingAssignments)): ?>
            <p class="text-secondary small mb-0">No upcoming deadlines.</p>
          <?php else: ?>
            <div class="d-flex flex-column gap-2">
              <?php foreach ($upcomingAssignments as $ua): ?>
                <div class="p-2 rounded-glass" style="background:#f8fafc; border:1px solid #e2e8f0;">
                  <div class="fw-bold small" style="color: #1e1b4b;"><?= sanitize($ua['title']) ?></div>
                  <div class="d-flex justify-content-between align-items-center mt-1">
                    <span class="badge badge-glass badge-purple" style="font-size:10px;"><?= $ua['course_code'] ?></span>
                    <small class="text-danger fw-bold"><i class="bi bi-calendar-event me-1"></i><?= formatDate($ua['due_date']) ?></small>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- RECENT STUDY MATERIALS -->
        <div class="glass-card mb-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="section-title mb-0" style="font-size:16px;"><i class="bi bi-file-earmark-text text-accent"></i> Study Resources</h5>
            <a href="materials.php" class="small text-primary text-decoration-none">View All</a>
          </div>
          <div class="d-flex flex-column gap-2">
            <?php foreach ($recentMaterials as $rm): ?>
              <div class="p-2 rounded-glass d-flex justify-content-between align-items-center" style="background:#f8fafc; border:1px solid #e2e8f0;">
                <div style="max-width: 75%;">
                  <div class="fw-bold small text-truncate" style="color: #1e1b4b;"><?= sanitize($rm['title']) ?></div>
                  <small class="text-secondary"><?= $rm['course_code'] ?></small>
                </div>
                <a href="../assets/uploads/materials/<?= $rm['file_name'] ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" title="View"><i class="bi bi-eye"></i></a>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- RECENT NOTIFICATIONS -->
        <div class="glass-card">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="section-title mb-0" style="font-size:16px;"><i class="bi bi-bell text-accent"></i> Notifications</h5>
            <a href="notifications.php" class="small text-primary text-decoration-none">All</a>
          </div>
          <div class="d-flex flex-column gap-2">
            <?php foreach ($recentNotifications as $rn): ?>
              <div class="p-2 rounded-glass" style="background:#f8fafc; border:1px solid #e2e8f0; border-left: 3px solid var(--primary);">
                <div class="fw-bold small" style="color: #1e1b4b;"><?= sanitize($rn['title']) ?></div>
                <small class="text-secondary d-block" style="font-size:11px;"><?= sanitize($rn['message']) ?></small>
              </div>
            <?php endforeach; ?>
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
