<?php
require_once '../includes/session-check.php';

$studentId = (int)$_SESSION['student_id'];
ensureStudentAssignmentDeadlines($pdo, $studentId);

// 1. Enrolled courses count
$stmt = $pdo->prepare('SELECT COUNT(DISTINCT e.course_id) FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE e.student_id = ? AND e.status = "enrolled" AND c.status = "active"');
$stmt->execute([$studentId]);
$enrolledCount = (int)$stmt->fetchColumn();

// 2. Pending assignments count (using personal student deadline when present)
$stmt = $pdo->prepare('SELECT COUNT(*) FROM assignments a 
  JOIN enrollments e ON a.course_id = e.course_id 
  LEFT JOIN student_assignment_deadlines sad ON sad.assignment_id = a.id AND sad.student_id = ?
  WHERE e.student_id = ? AND e.status = "enrolled" AND COALESCE(sad.due_date, a.due_date) > NOW() 
  AND a.id NOT IN (SELECT assignment_id FROM assignment_submissions WHERE student_id = ?)');
$stmt->execute([$studentId, $studentId, $studentId]);
$pendingAssignments = (int)$stmt->fetchColumn();

// 3. Live lectures active / upcoming count
$stmt = $pdo->prepare('SELECT COUNT(*) FROM live_lectures l 
  JOIN enrollments e ON l.course_id = e.course_id 
  WHERE e.student_id = ? AND e.status = "enrolled" AND l.status IN ("live", "upcoming")');
$stmt->execute([$studentId]);
$liveLecturesCount = (int)$stmt->fetchColumn();

// 4. Available active quizzes count
$stmt = $pdo->prepare('SELECT COUNT(*) FROM quizzes q 
  JOIN enrollments e ON q.course_id = e.course_id 
  WHERE e.student_id = ? AND e.status = "enrolled" AND q.status = "active"');
$stmt->execute([$studentId]);
$availableQuizzesCount = (int)$stmt->fetchColumn();

// 5. Enrolled courses with progress
$stmt = $pdo->prepare('SELECT c.*, e.progress FROM courses c 
  JOIN enrollments e ON c.id = e.course_id 
  WHERE e.student_id = ? AND e.status = "enrolled" AND c.status = "active" LIMIT 6');
$stmt->execute([$studentId]);
$enrolledCourses = $stmt->fetchAll();

// 6. Upcoming live lectures list
$stmt = $pdo->prepare('SELECT l.*, c.title as course_title, c.course_code 
  FROM live_lectures l 
  JOIN courses c ON l.course_id = c.id 
  JOIN enrollments e ON l.course_id = e.course_id 
  WHERE e.student_id = ? AND e.status = "enrolled" AND l.status IN ("live", "upcoming") 
  ORDER BY CASE WHEN l.status = "live" THEN 1 ELSE 2 END, l.scheduled_at ASC LIMIT 2');
$stmt->execute([$studentId]);
$upcomingLive = $stmt->fetchAll();

// 7. Recent recorded lectures
$stmt = $pdo->prepare('SELECT r.*, c.title as course_title, c.course_code 
  FROM recorded_lectures r 
  JOIN courses c ON r.course_id = c.id 
  JOIN enrollments e ON c.id = e.course_id 
  WHERE e.student_id = ? AND e.status = "enrolled" 
  ORDER BY r.created_at DESC LIMIT 3');
$stmt->execute([$studentId]);
$recentRecorded = $stmt->fetchAll();

// 8. Recent study materials
$stmt = $pdo->prepare('SELECT m.*, c.title as course_title, c.course_code 
  FROM materials m 
  JOIN courses c ON m.course_id = c.id 
  JOIN enrollments e ON c.id = e.course_id 
  WHERE e.student_id = ? AND e.status = "enrolled" 
  ORDER BY m.created_at DESC LIMIT 3');
$stmt->execute([$studentId]);
$recentMaterials = $stmt->fetchAll();

// 9. Upcoming assignment deadlines (excluding already submitted, using personal deadline)
$stmt = $pdo->prepare('SELECT a.*, COALESCE(sad.due_date, a.due_date) AS due_date, c.title as course_title, c.course_code 
  FROM assignments a 
  JOIN courses c ON a.course_id = c.id 
  JOIN enrollments e ON a.course_id = e.course_id 
  LEFT JOIN student_assignment_deadlines sad ON sad.assignment_id = a.id AND sad.student_id = ?
  WHERE e.student_id = ? AND e.status = "enrolled" AND COALESCE(sad.due_date, a.due_date) > NOW() 
  AND a.id NOT IN (SELECT assignment_id FROM assignment_submissions WHERE student_id = ?)
  ORDER BY COALESCE(sad.due_date, a.due_date) ASC LIMIT 4');
$stmt->execute([$studentId, $studentId, $studentId]);
$upcomingAssignments = $stmt->fetchAll();

// 10. Recent Notifications (independent per-student read status & dismissed excluded)
$recentNotifications = fetchStudentNotifications($pdo, (int)$studentId, 8);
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
      flex-shrink: 0;
    }
    @keyframes pulse-red {
      0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.7); }
      70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(220, 38, 38, 0); }
      100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
    }
    .welcome-header-card {
      background: linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%);
      border: 1px solid #bfdbfe;
      padding: 24px 28px;
    }
    .welcome-actions {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
    }
    .live-classes-pill {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      padding: 9px 14px;
      border-radius: 999px;
      text-decoration: none;
      font-weight: 700;
      font-size: 14px;
      line-height: 1.2;
      transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
      white-space: nowrap;
    }
    .live-classes-pill.is-live {
      background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 100%);
      border: 1px solid #fecdd3;
      color: #9f1239 !important;
      box-shadow: 0 4px 12px rgba(220, 38, 38, 0.12);
    }
    .live-classes-pill.is-live:hover {
      transform: translateY(-2px);
      background: linear-gradient(135deg, #ffe4e6 0%, #fecdd3 100%);
      box-shadow: 0 8px 18px rgba(220, 38, 38, 0.2);
      color: #881337 !important;
    }
    .live-classes-pill.is-live .live-classes-icon {
      color: #dc2626 !important;
      font-size: 16px;
    }
    .live-classes-pill.is-live .live-count-badge {
      background: #dc2626;
      color: #ffffff !important;
      font-size: 12px;
      font-weight: 800;
      padding: 3px 9px;
      border-radius: 999px;
      min-width: 28px;
      text-align: center;
      box-shadow: 0 2px 6px rgba(220, 38, 38, 0.3);
    }
    .live-classes-pill.is-idle {
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      color: #475569 !important;
    }
    .live-classes-pill.is-idle:hover {
      transform: translateY(-2px);
      background: #f1f5f9;
      color: #1e293b !important;
    }
    .live-classes-pill.is-idle .live-count-badge {
      background: #e2e8f0;
      color: #334155 !important;
      font-size: 12px;
      font-weight: 700;
      padding: 3px 9px;
      border-radius: 999px;
    }
    [data-theme="dark"] .live-classes-pill.is-live {
      background: linear-gradient(135deg, rgba(220, 38, 38, 0.22) 0%, rgba(153, 27, 27, 0.28) 100%) !important;
      border-color: rgba(248, 113, 113, 0.45) !important;
      color: #fecaca !important;
    }
    [data-theme="dark"] .live-classes-pill.is-live .live-classes-label {
      color: #fecaca !important;
    }
    [data-theme="dark"] .live-classes-pill.is-idle {
      background: rgba(30, 41, 59, 0.8) !important;
      border-color: #475569 !important;
      color: #cbd5e1 !important;
    }
    @media (max-width: 575.98px) {
      .welcome-header-card {
        padding: 18px 18px;
      }
      .welcome-actions {
        width: 100%;
      }
      .welcome-actions > a {
        flex: 1 1 auto;
        justify-content: center;
      }
    }

    /* Dashboard Notifications Panel */
    .dash-notif-list {
      display: flex;
      flex-direction: column;
      gap: 10px;
      max-height: 430px;
      overflow-y: auto;
      padding-right: 4px;
    }
    .dash-notif-item {
      padding: 12px 14px;
      border-radius: 12px;
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-left: 3px solid #94a3b8;
      transition: all 0.2s ease;
    }
    .dash-notif-item.unread {
      background: #eff6ff;
      border-color: #bfdbfe;
      border-left: 4px solid #2563eb;
    }
    .dash-notif-item.read {
      opacity: 0.86;
    }
    .dash-notif-item:hover {
      box-shadow: 0 4px 12px rgba(30, 27, 75, 0.08);
    }
    .dash-notif-title {
      font-weight: 700;
      font-size: 13.5px;
      color: #1e1b4b;
      line-height: 1.35;
    }
    .dash-notif-desc {
      font-size: 12px;
      color: #475569;
      line-height: 1.45;
      margin-top: 4px;
    }
    .dash-notif-time {
      font-size: 11px;
      color: #64748b;
    }
    .btn-notif-read {
      border: 1px solid rgba(37, 99, 235, 0.3);
      background: rgba(37, 99, 235, 0.08);
      color: #2563eb;
      font-size: 11px;
      font-weight: 600;
      padding: 3px 9px;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.18s ease;
    }
    .btn-notif-read:hover {
      background: #2563eb;
      color: #ffffff;
    }
    .btn-notif-delete {
      border: 1px solid rgba(220, 38, 38, 0.22);
      background: rgba(220, 38, 38, 0.06);
      color: #dc2626;
      width: 28px;
      height: 28px;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      cursor: pointer;
      flex-shrink: 0;
      transition: all 0.18s ease;
    }
    .btn-notif-delete:hover {
      background: #dc2626;
      color: #ffffff;
    }
    [data-theme="dark"] .dash-notif-item {
      background: #111827 !important;
      border-color: #374151 !important;
      border-left-color: #4b5563 !important;
    }
    [data-theme="dark"] .dash-notif-item.unread {
      background: rgba(37, 99, 235, 0.14) !important;
      border-color: rgba(96, 165, 250, 0.35) !important;
      border-left: 4px solid #3b82f6 !important;
    }
    [data-theme="dark"] .dash-notif-title {
      color: #f3f4f6 !important;
    }
    [data-theme="dark"] .dash-notif-desc {
      color: #9ca3af !important;
    }
    [data-theme="dark"] .dash-notif-time {
      color: #6b7280 !important;
    }
    [data-theme="dark"] .btn-notif-read {
      background: rgba(59, 130, 246, 0.18);
      border-color: rgba(96, 165, 250, 0.4);
      color: #93c5fd;
    }
    [data-theme="dark"] .btn-notif-read:hover {
      background: #2563eb;
      color: #ffffff;
    }
    [data-theme="dark"] .btn-notif-delete {
      background: rgba(239, 68, 68, 0.14);
      border-color: rgba(248, 113, 113, 0.35);
      color: #fca5a5;
    }
    [data-theme="dark"] .btn-notif-delete:hover {
      background: #dc2626;
      color: #ffffff;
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
    <div class="glass-card welcome-header-card mb-4" style="background: linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%); border: 1px solid #bfdbfe;">
      <div class="d-flex flex-column flex-lg-row align-items-start align-items-lg-center justify-content-between gap-3">
        <div>
          <h3 class="fw-extrabold mb-2" style="color: #1e3a8a; font-weight: 800;">Welcome back, <?= sanitize($currentStudent['name']) ?>!</h3>
          <p class="mb-0 d-flex flex-wrap align-items-center gap-2" style="color: #475569; font-weight: 500;">
            <span>Student ID: <span class="badge badge-glass badge-blue"><?= sanitize($currentStudent['student_id']) ?></span></span>
            <span class="d-none d-sm-inline text-secondary">|</span>
            <span>Academic Portal is synchronized and up-to-date.</span>
          </p>
        </div>
        <div class="welcome-actions flex-shrink-0">
          <?php if ($liveLecturesCount > 0): ?>
            <a href="live-lectures.php" class="live-classes-pill is-live" title="View active and upcoming live classes">
              <span class="pulse-live"></span>
              <i class="bi bi-broadcast live-classes-icon"></i>
              <span class="live-classes-label">Live Classes</span>
              <span class="live-count-badge"><?= str_pad((string)$liveLecturesCount, 2, '0', STR_PAD_LEFT) ?></span>
            </a>
          <?php else: ?>
            <a href="live-lectures.php" class="live-classes-pill is-idle" title="No active live classes right now">
              <i class="bi bi-camera-video"></i>
              <span class="live-classes-label">No Live Classes</span>
              <span class="live-count-badge">00</span>
            </a>
          <?php endif; ?>
          <a href="courses.php" class="btn-primary-glow" style="padding: 10px 20px; font-size: 14px; border-radius: 999px;">
            <i class="bi bi-compass"></i> My Courses
          </a>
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

    <div class="row g-4 align-items-start">
      <!-- LEFT COLUMN (65-70%): My Enrolled Courses + Recently Added Video Lectures -->
      <div class="col-lg-8">
        <div class="glass-card mb-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="section-title mb-0"><i class="bi bi-book text-accent"></i> My Enrolled Courses</h5>
            <a href="courses.php" class="btn btn-sm btn-outline-primary">View All</a>
          </div>
          <div class="row g-3">
            <?php if (empty($enrolledCourses)): ?>
              <div class="col-12 text-center py-4 text-secondary">You are not enrolled in any courses yet.</div>
            <?php else: ?>
              <?php foreach ($enrolledCourses as $course): ?>
                <div class="col-md-6">
                  <div class="p-3 rounded-glass h-100" style="background:#f8fafc; border:1px solid #e2e8f0;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <span class="badge badge-glass badge-blue"><?= sanitize($course['course_code']) ?></span>
                      <span class="small fw-bold text-primary"><?= (int)$course['progress'] ?>% Progress</span>
                    </div>
                    <h6 class="fw-bold mb-1" style="color: #1e1b4b;"><?= sanitize($course['title']) ?></h6>
                    <small class="text-secondary d-block mb-2"><i class="bi bi-person me-1"></i><?= sanitize($course['instructor']) ?></small>
                    <div class="progress-glass">
                      <div class="progress-fill" style="width: <?= (int)$course['progress'] ?>%;"></div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <!-- RECENT RECORDED LECTURES -->
        <div class="glass-card">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="section-title mb-0"><i class="bi bi-camera-reels text-accent"></i> Recently Added Video Lectures</h5>
            <a href="recorded-lectures.php" class="btn btn-sm btn-outline-primary">Watch All</a>
          </div>
          <div class="row g-3">
            <?php if (empty($recentRecorded)): ?>
              <div class="col-12 text-center py-4 text-secondary">No recorded lectures available yet.</div>
            <?php else: ?>
              <?php foreach ($recentRecorded as $rr): ?>
                <div class="col-sm-6 col-xl-4">
                  <div class="p-3 rounded-glass h-100 d-flex flex-column justify-content-between" style="background:#f8fafc; border:1px solid #e2e8f0;">
                    <div>
                      <span class="badge badge-glass badge-purple mb-2"><?= sanitize($rr['course_code']) ?></span>
                      <h6 class="fw-bold mb-1" style="font-size:14px; color:#1e1b4b;"><?= sanitize($rr['title']) ?></h6>
                      <small class="text-secondary d-block mb-2"><?= sanitize($rr['faculty_name']) ?></small>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                      <small class="text-secondary"><i class="bi bi-clock me-1"></i><?= sanitize($rr['duration']) ?></small>
                      <a href="recorded-lectures.php" class="btn btn-sm btn-outline-primary py-0 px-2"><i class="bi bi-play-fill"></i> Play</a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <!-- PREVIOUS ATTENDANCE HISTORY -->
        <div class="glass-card mt-4" id="studentDashAttendanceCard">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
              <h5 class="section-title mb-0"><i class="bi bi-calendar2-check-fill text-accent"></i> Previous Attendance History</h5>
              <small class="text-secondary">Select any date to view your course-wise attendance record</small>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="badge badge-glass badge-blue" id="stuDashAttOverallBadge">Overall: --%</span>
              <a href="attendance.php" class="small text-primary text-decoration-none fw-semibold">Full Report &rarr;</a>
            </div>
          </div>

          <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <button type="button" class="btn-glass btn-sm px-2" id="stuDashPrevDayBtn" title="Previous Day"><i class="bi bi-chevron-left"></i> Prev</button>
            <input type="date" id="stuDashAttDate" class="form-control form-control-glass form-control-sm" style="width:auto; min-width:165px;" value="<?= date('Y-m-d', strtotime('-1 day')) ?>" max="<?= date('Y-m-d') ?>" aria-label="Select attendance date">
            <button type="button" class="btn-glass btn-sm px-2" id="stuDashNextDayBtn" title="Next Day">Next <i class="bi bi-chevron-right"></i></button>
            <button type="button" class="btn-glass btn-sm px-3" id="stuDashAll2MonthsBtn">Last 2 Months</button>
            <span class="small fw-semibold text-primary ms-auto" id="stuDashAttDateBadge"><?= date('D, d M Y', strtotime('-1 day')) ?></span>
          </div>

          <div class="table-responsive">
            <table class="glass-table mb-0">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Course Name</th>
                  <th>Attendance Status</th>
                  <th>Course Attendance %</th>
                </tr>
              </thead>
              <tbody id="stuDashAttBody">
                <tr>
                  <td colspan="4" class="text-center py-4 text-secondary">Loading attendance history...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- RIGHT COLUMN (30-35%): Upcoming Deadlines -> Notifications -> Study Resources -->
      <div class="col-lg-4">
        <!-- 1. UPCOMING DEADLINES -->
        <div class="glass-card mb-4">
          <h5 class="section-title mb-3"><i class="bi bi-clock-history text-orange"></i> Upcoming Deadlines</h5>
          <?php if (empty($upcomingAssignments)): ?>
            <p class="text-secondary small mb-0">No upcoming deadlines.</p>
          <?php else: ?>
            <div class="d-flex flex-column gap-2">
              <?php foreach ($upcomingAssignments as $ua): ?>
                <div class="p-2 rounded-glass" style="background:#f8fafc; border:1px solid #e2e8f0;">
                  <div class="fw-bold small" style="color: #1e1b4b;"><?= sanitize($ua['title']) ?></div>
                  <div class="d-flex justify-content-between align-items-center mt-1 flex-wrap gap-1">
                    <span class="badge badge-glass badge-purple" style="font-size:10px;"><?= sanitize($ua['course_code']) ?></span>
                    <small class="text-secondary fw-semibold" style="font-size:11px;"><i class="bi bi-calendar-event me-1"></i><?= formatDateTime($ua['due_date']) ?></small>
                  </div>
                  <div class="mt-1">
                    <span class="badge badge-glass badge-blue deadline-countdown" style="font-size:10px;" data-due-iso="<?= date('c', strtotime($ua['due_date'])) ?>" data-submitted="0">
                      <i class="bi bi-hourglass-split me-1"></i>
                      <span class="countdown-text">Calculating...</span>
                    </span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- 2. NOTIFICATIONS (Directly below Upcoming Deadlines) -->
        <div class="glass-card mb-4" id="dashboardNotificationsCard">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex align-items-center gap-2">
              <h5 class="section-title mb-0" style="font-size:16px;"><i class="bi bi-bell text-accent"></i> Notifications</h5>
              <span class="badge badge-glass <?= $unreadCount > 0 ? 'badge-blue' : 'badge-green' ?>" id="dashNotifUnreadBadge" style="font-size:11px;">
                <?= $unreadCount ?> Unread
              </span>
            </div>
            <a href="notifications.php" class="small text-primary text-decoration-none fw-semibold">View All</a>
          </div>

          <div class="dash-notif-list" id="dashNotifList">
            <?php if (empty($recentNotifications)): ?>
              <div class="text-center py-4 text-secondary small" id="dashNotifEmpty">
                <i class="bi bi-bell-slash d-block fs-4 mb-1"></i>
                No notifications available.
              </div>
            <?php else: ?>
              <?php foreach ($recentNotifications as $rn): ?>
                <?php $isUnread = empty($rn['is_read']); ?>
                <div class="dash-notif-item <?= $isUnread ? 'unread' : 'read' ?>" id="dashNotif_<?= $rn['id'] ?>" data-notif-id="<?= $rn['id'] ?>">
                  <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="flex-grow-1 min-w-0">
                      <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="dash-notif-title"><?= sanitize($rn['title']) ?></span>
                        <?php if ($isUnread): ?>
                          <span class="badge badge-glass badge-blue notif-status-badge" style="font-size:10px;">Unread</span>
                        <?php else: ?>
                          <span class="badge badge-glass badge-green notif-status-badge" style="font-size:10px;">Read</span>
                        <?php endif; ?>
                      </div>
                      <div class="dash-notif-desc"><?= sanitize($rn['message']) ?></div>
                    </div>
                    <button type="button"
                            class="btn-notif-delete"
                            title="Delete notification"
                            aria-label="Delete notification"
                            onclick="event.stopPropagation(); openDeleteNotifModal(<?= (int)$rn['id'] ?>);">
                      <i class="bi bi-trash3"></i>
                    </button>
                  </div>
                  <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top border-secondary border-opacity-10 gap-2">
                    <span class="dash-notif-time"><i class="bi bi-clock me-1"></i><?= formatDateTime($rn['created_at']) ?></span>
                    <div class="notif-action-slot">
                      <?php if ($isUnread): ?>
                        <button type="button"
                                class="btn-notif-read"
                                onclick="event.stopPropagation(); markNotificationRead(<?= (int)$rn['id'] ?>, this);">
                          <i class="bi bi-check2 me-1"></i>Mark as Read
                        </button>
                      <?php else: ?>
                        <span class="small text-success fw-semibold" style="font-size:11px;"><i class="bi bi-check2-all me-1"></i>Read</span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <!-- 3. STUDY RESOURCES (Directly below Notifications) -->
        <div class="glass-card">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="section-title mb-0" style="font-size:16px;"><i class="bi bi-file-earmark-text text-accent"></i> Study Resources</h5>
            <a href="materials.php" class="small text-primary text-decoration-none fw-semibold">View All</a>
          </div>
          <?php if (empty($recentMaterials)): ?>
            <p class="text-secondary small mb-0">No study resources uploaded yet.</p>
          <?php else: ?>
            <div class="d-flex flex-column gap-2">
              <?php foreach ($recentMaterials as $rm): ?>
                <div class="p-2 rounded-glass d-flex justify-content-between align-items-center" style="background:#f8fafc; border:1px solid #e2e8f0;">
                  <div style="max-width: 75%;">
                    <div class="fw-bold small text-truncate" style="color: #1e1b4b;"><?= sanitize($rm['title']) ?></div>
                    <small class="text-secondary"><?= sanitize($rm['course_code']) ?></small>
                  </div>
                  <a href="../assets/uploads/materials/<?= htmlspecialchars($rm['file_name']) ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" title="View"><i class="bi bi-eye"></i></a>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

  </div>
</div>

<!-- Delete Notification Confirmation Modal (Root level outside .main-content) -->
<div class="modal fade modal-glass" id="deleteNotifModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold"><i class="bi bi-trash3-fill text-danger me-2"></i>Delete Notification</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="small mb-0">Are you sure you want to permanently remove this notification?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-glass btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger btn-sm px-3" id="confirmDeleteNotifBtn" onclick="executeDeleteNotification()">
          <i class="bi bi-trash3 me-1"></i> Delete
        </button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
<script>
const DASH_NOTIF_CSRF = <?= json_encode(getCsrfToken()) ?>;
let pendingDeleteNotifId = null;

function setUnreadCounter(nextCount) {
  const badge = document.getElementById('dashNotifUnreadBadge');
  if (!badge) return;
  const next = Math.max(0, Number(nextCount) || 0);
  badge.textContent = next + ' Unread';
  badge.className = 'badge badge-glass ' + (next > 0 ? 'badge-blue' : 'badge-green');
  if (next === 0) {
    document.querySelectorAll('.notification-dot').forEach(dot => dot.remove());
  }
}

async function markNotificationRead(id, btn) {
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
  }
  try {
    const res = await fetch('../api/notifications.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'mark_read', id, csrf_token: DASH_NOTIF_CSRF })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.message || 'Failed to mark as read');

    const card = document.getElementById('dashNotif_' + id);
    if (card) {
      card.classList.remove('unread');
      card.classList.add('read');
      const statusBadge = card.querySelector('.notif-status-badge');
      if (statusBadge) {
        statusBadge.className = 'badge badge-glass badge-green notif-status-badge';
        statusBadge.textContent = 'Read';
      }
      const slot = card.querySelector('.notif-action-slot');
      if (slot) {
        slot.innerHTML = '<span class="small text-success fw-semibold" style="font-size:11px;"><i class="bi bi-check2-all me-1"></i>Read</span>';
      }
    }
    if (typeof data.unread_count === 'number') setUnreadCounter(data.unread_count);
  } catch (err) {
    console.error('Mark read failed:', err);
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Mark as Read';
    }
  }
}

function openDeleteNotifModal(id) {
  pendingDeleteNotifId = id;
  const modalEl = document.getElementById('deleteNotifModal');
  if (modalEl && typeof bootstrap !== 'undefined') {
    if (modalEl.parentElement !== document.body) {
      document.body.appendChild(modalEl);
    }
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  }
}

async function executeDeleteNotification() {
  if (!pendingDeleteNotifId) return;
  const id = pendingDeleteNotifId;
  const btn = document.getElementById('confirmDeleteNotifBtn');
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Deleting...';
  }

  try {
    const res = await fetch('../api/notifications.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'delete', id, csrf_token: DASH_NOTIF_CSRF })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.message || 'Delete failed');

    const card = document.getElementById('dashNotif_' + id);
    if (card) card.remove();
    if (typeof data.unread_count === 'number') setUnreadCounter(data.unread_count);

    const list = document.getElementById('dashNotifList');
    if (list && list.querySelectorAll('.dash-notif-item').length === 0) {
      list.innerHTML = '<div class="text-center py-4 text-secondary small" id="dashNotifEmpty"><i class="bi bi-bell-slash d-block fs-4 mb-1"></i>No notifications available.</div>';
    }

    const modalEl = document.getElementById('deleteNotifModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
      bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    }
  } catch (err) {
    console.error('Delete notification failed:', err);
  } finally {
    pendingDeleteNotifId = null;
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-trash3 me-1"></i> Delete';
    }
  }
}

(function () {
  const dateInput = document.getElementById('stuDashAttDate');
  const prevBtn = document.getElementById('stuDashPrevDayBtn');
  const nextBtn = document.getElementById('stuDashNextDayBtn');
  const allBtn = document.getElementById('stuDashAll2MonthsBtn');
  const dateBadge = document.getElementById('stuDashAttDateBadge');
  const overallBadge = document.getElementById('stuDashAttOverallBadge');
  const tbody = document.getElementById('stuDashAttBody');

  if (!dateInput || !tbody) return;

  let activeMode = 'date';
  let seq = 0;

  function escHtml(v) {
    return String(v ?? '').replace(/[&<>"']/g, ch => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));
  }

  function shiftIsoDate(iso, deltaDays) {
    const base = /^\d{4}-\d{2}-\d{2}$/.test(iso) ? iso : new Date().toISOString().slice(0, 10);
    const dt = new Date(base + 'T12:00:00Z');
    dt.setUTCDate(dt.getUTCDate() + deltaDays);
    return dt.toISOString().slice(0, 10);
  }

  function statusBadgeHtml(st) {
    const val = String(st || '').toLowerCase();
    if (val === 'present') {
      return '<span class="badge badge-glass badge-green"><i class="bi bi-check-circle-fill me-1"></i>Present</span>';
    }
    if (val === 'absent') {
      return '<span class="badge badge-glass badge-red"><i class="bi bi-x-circle-fill me-1"></i>Absent</span>';
    }
    return '<span class="badge badge-glass badge-orange"><i class="bi bi-clock-fill me-1"></i>Late</span>';
  }

  async function loadStudentDashboardAttendance(mode) {
    activeMode = mode === 'all' ? 'all' : 'date';
    const curSeq = ++seq;
    const dateVal = dateInput.value;

    if (allBtn) {
      allBtn.classList.toggle('btn-primary-glow', activeMode === 'all');
      allBtn.classList.toggle('btn-glass', activeMode !== 'all');
    }

    tbody.innerHTML = '<tr><td colspan="4" class="text-center py-4 text-secondary"><span class="spinner-border spinner-border-sm me-2"></span>Loading attendance...</td></tr>';

    try {
      const url = activeMode === 'all'
        ? '../api/attendance.php?scope=student&mode=all'
        : `../api/attendance.php?scope=student&mode=date&date=${encodeURIComponent(dateVal)}`;

      const res = await fetch(url, { credentials: 'same-origin' });
      const data = await res.json();
      if (curSeq !== seq) return;
      if (!data.success) throw new Error(data.message || 'Unable to fetch attendance.');

      const overallPct = Number(data.overall?.percentage ?? 0).toFixed(1);
      if (overallBadge) {
        overallBadge.textContent = `Overall: ${overallPct}%`;
        overallBadge.className = 'badge badge-glass ' + (Number(overallPct) >= 75 ? 'badge-green' : 'badge-orange');
      }
      if (dateBadge) {
        dateBadge.textContent = activeMode === 'all' ? 'Last 2 Months' : (data.formatted_date || dateVal);
      }

      const records = Array.isArray(data.records) ? data.records : [];
      if (records.length === 0) {
        const emptyTitle = activeMode === 'all'
          ? 'No attendance records found in the past 2 months.'
          : `Attendance has not been recorded for ${escHtml(data.formatted_date || dateVal)}.`;
        tbody.innerHTML = `
          <tr>
            <td colspan="4" class="text-center py-4">
              <div class="d-inline-flex flex-column align-items-center gap-1 text-secondary">
                <i class="bi bi-calendar-x fs-4 text-primary opacity-75"></i>
                <div class="fw-semibold small">${emptyTitle}</div>
                <small>Try selecting another date or click "Last 2 Months".</small>
              </div>
            </td>
          </tr>`;
        return;
      }

      tbody.innerHTML = records.map(r => {
        const pct = Number(r.course_percentage ?? 0).toFixed(1);
        const pctClass = Number(pct) >= 75 ? 'text-success' : 'text-danger';
        return `
          <tr>
            <td class="fw-semibold small">${escHtml(r.formatted_date || r.date)}</td>
            <td>
              <span class="badge badge-glass badge-blue me-1">${escHtml(r.course_code)}</span>
              <span class="small fw-semibold">${escHtml(r.course_title)}</span>
            </td>
            <td>${statusBadgeHtml(r.status)}</td>
            <td><span class="fw-bold small ${pctClass}">${pct}%</span></td>
          </tr>`;
      }).join('');
    } catch (err) {
      if (curSeq !== seq) return;
      console.error('Student attendance history error:', err);
      tbody.innerHTML = '<tr><td colspan="4" class="text-center py-4 text-danger small">Could not load attendance history. Please refresh and try again.</td></tr>';
    }
  }

  dateInput.addEventListener('change', () => loadStudentDashboardAttendance('date'));
  if (prevBtn) {
    prevBtn.addEventListener('click', () => {
      dateInput.value = shiftIsoDate(dateInput.value, -1);
      loadStudentDashboardAttendance('date');
    });
  }
  if (nextBtn) {
    nextBtn.addEventListener('click', () => {
      const nextIso = shiftIsoDate(dateInput.value, 1);
      const maxIso = dateInput.max || new Date().toISOString().slice(0, 10);
      if (nextIso <= maxIso) {
        dateInput.value = nextIso;
        loadStudentDashboardAttendance('date');
      }
    });
  }
  if (allBtn) {
    allBtn.addEventListener('click', () => loadStudentDashboardAttendance('all'));
  }

  loadStudentDashboardAttendance('date');
})();
</script>
</body>
</html>
