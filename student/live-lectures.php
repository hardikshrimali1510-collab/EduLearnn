<?php
require_once '../includes/session-check.php';

// Get enrolled courses for filter
$stmt = $pdo->prepare('SELECT c.id, c.title FROM courses c JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = ? ORDER BY c.title');
$stmt->execute([$_SESSION['student_id']]);
$myCourses = $stmt->fetchAll();

$courseFilter = isset($_GET['course']) ? (int)$_GET['course'] : 0;
$query = 'SELECT l.*, c.title as course_title, c.course_code, 
  (SELECT COUNT(*) FROM lecture_attendance WHERE lecture_id = l.id AND student_id = ?) as has_joined,
  (SELECT COUNT(*) FROM lecture_attendance WHERE lecture_id = l.id) as total_attendees
  FROM live_lectures l 
  JOIN courses c ON l.course_id = c.id 
  JOIN enrollments e ON l.course_id = e.course_id 
  WHERE e.student_id = ?';
$params = [$_SESSION['student_id'], $_SESSION['student_id']];

if ($courseFilter > 0) {
    $query .= ' AND l.course_id = ?';
    $params[] = $courseFilter;
}

$query .= ' ORDER BY CASE WHEN l.status = "live" THEN 1 WHEN l.status = "upcoming" THEN 2 ELSE 3 END, l.scheduled_at ASC';

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$lectures = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Live Lectures - EduLearn</title>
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
  <div class="top-navbar">
    <div class="d-flex align-items-center gap-3">
      <button class="sidebar-toggle" id="sidebarToggle"><i class="bi bi-list"></i></button>
      <span class="page-title"><i class="bi bi-broadcast text-danger me-2"></i>Live Online Lectures</span>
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
    <div class="glass-card mb-4" style="background: linear-gradient(135deg, #fef2f2 0%, #eff6ff 100%); border: 1px solid #fecaca;">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
          <h4 class="fw-bold mb-1" style="color: #991b1b;"><span class="pulse-live"></span> Interactive Live Classroom</h4>
          <p class="mb-0 text-secondary">Join live interactive sessions with faculty. Clicking Join automatically marks your digital lecture attendance!</p>
        </div>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="glass-card mb-4">
      <form method="GET" action="" class="row g-3">
        <div class="col-md-6">
          <label class="form-label-glass">Filter by Subject</label>
          <select name="course" class="form-select form-select-glass" onchange="this.form.submit()">
            <option value="0">All Enrolled Courses</option>
            <?php foreach ($myCourses as $mc): ?>
              <option value="<?= $mc['id'] ?>" <?= $courseFilter == $mc['id'] ? 'selected' : '' ?>><?= sanitize($mc['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6 d-flex align-items-end">
          <span class="text-secondary small">Showing <?= count($lectures) ?> lecture(s) for your academic schedule</span>
        </div>
      </form>
    </div>

    <h5 class="section-title mb-4"><i class="bi bi-camera-video-fill text-accent"></i> Scheduled & Ongoing Sessions</h5>

    <div class="row g-4">
      <?php if (empty($lectures)): ?>
        <div class="col-12 text-center py-5 glass-card">
          <i class="bi bi-broadcast-pin text-secondary" style="font-size: 48px;"></i>
          <p class="text-secondary mt-3">No live lectures scheduled for this selection right now. Check back soon!</p>
        </div>
      <?php else: ?>
        <?php foreach ($lectures as $l): ?>
          <div class="col-md-6 col-lg-6">
            <div class="glass-card h-100 d-flex flex-column justify-content-between border-2 <?= $l['status'] == 'live' ? 'border-danger' : 'border-light' ?>">
              <div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <span class="badge badge-glass badge-blue"><?= $l['course_code'] ?> - <?= sanitize($l['course_title']) ?></span>
                  <div>
                    <?php if ($l['has_joined'] > 0): ?>
                      <span class="badge badge-glass badge-green me-1"><i class="bi bi-check2"></i> Attended</span>
                    <?php endif; ?>
                    <?php if ($l['status'] == 'live'): ?>
                      <span class="badge badge-glass badge-red"><span class="pulse-live"></span> LIVE NOW</span>
                    <?php elseif ($l['status'] == 'upcoming'): ?>
                      <span class="badge badge-glass badge-orange"><i class="bi bi-clock me-1"></i> Upcoming</span>
                    <?php elseif ($l['status'] == 'cancelled'): ?>
                      <span class="badge badge-glass badge-red">Cancelled</span>
                    <?php else: ?>
                      <span class="badge badge-glass badge-purple">Completed</span>
                    <?php endif; ?>
                  </div>
                </div>

                <h5 class="fw-bold mb-2" style="color: #1e1b4b;"><?= sanitize($l['topic']) ?></h5>
                <div class="d-flex align-items-center gap-2 mb-3 text-primary font-weight-bold" style="font-size:14px;">
                  <i class="bi bi-person-video3"></i> Faculty: <?= sanitize($l['faculty_name']) ?>
                </div>

                <div class="p-3 rounded-glass mb-3" style="background:#f8fafc; border:1px solid #e2e8f0;">
                  <div class="row g-2 text-secondary small">
                    <div class="col-6"><i class="bi bi-calendar3 text-accent me-1"></i> <?= formatDateTime($l['scheduled_at']) ?></div>
                    <div class="col-6"><i class="bi bi-stopwatch text-accent me-1"></i> <?= $l['duration_mins'] ?> Minutes</div>
                    <div class="col-6"><i class="bi bi-laptop text-accent me-1"></i> <?= sanitize($l['platform']) ?></div>
                    <div class="col-6"><i class="bi bi-people text-accent me-1"></i> <?= $l['total_attendees'] ?> Student(s) Attended</div>
                  </div>
                </div>
              </div>

              <div>
                <?php if ($l['status'] == 'live' || $l['status'] == 'upcoming'): ?>
                  <a href="../api/join_lecture.php?lecture_id=<?= $l['id'] ?>" target="_blank" class="btn-primary-glow w-100 justify-content-center py-2 text-center" style="<?= $l['status'] == 'live' ? 'background: linear-gradient(135deg, #dc2626, #991b1b);' : '' ?>">
                    <i class="bi bi-box-arrow-up-right me-1"></i> <?= $l['status'] == 'live' ? 'JOIN LIVE CLASS NOW' : 'Open Class Meeting' ?>
                  </a>
                <?php elseif ($l['status'] == 'cancelled'): ?>
                  <button class="btn-glass w-100 justify-content-center text-danger" disabled><i class="bi bi-x-circle me-1"></i> Lecture Cancelled</button>
                <?php else: ?>
                  <button class="btn-glass w-100 justify-content-center" disabled><i class="bi bi-check-circle me-1"></i> Session Ended</button>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
