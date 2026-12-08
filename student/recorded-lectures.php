<?php
require_once '../includes/session-check.php';

// Get enrolled courses for filter
$stmt = $pdo->prepare('SELECT c.id, c.title FROM courses c JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = ? ORDER BY c.title');
$stmt->execute([$_SESSION['student_id']]);
$myCourses = $stmt->fetchAll();

$courseFilter = isset($_GET['course']) ? (int)$_GET['course'] : 0;
$search = isset($_GET['search']) ? '%' . trim($_GET['search']) . '%' : '%';

$query = 'SELECT r.*, c.title as course_title, c.course_code,
  (SELECT COUNT(*) FROM lecture_watch_history WHERE lecture_id = r.id AND student_id = ?) as has_watched
  FROM recorded_lectures r 
  JOIN courses c ON r.course_id = c.id 
  JOIN enrollments e ON c.id = e.course_id 
  WHERE e.student_id = ? AND (r.title LIKE ? OR r.description LIKE ? OR r.faculty_name LIKE ?)';
$params = [$_SESSION['student_id'], $_SESSION['student_id'], $search, $search, $search];

if ($courseFilter > 0) {
    $query .= ' AND r.course_id = ?';
    $params[] = $courseFilter;
}

$query .= ' ORDER BY r.created_at DESC';

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$recordedLectures = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recorded Lectures - EduLearn</title>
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
      <span class="page-title"><i class="bi bi-camera-reels-fill text-primary me-2"></i>Recorded Video Library</span>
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
    <div class="glass-card mb-4" style="background: linear-gradient(135deg, #eff6ff 0%, #f5f3ff 100%); border: 1px solid #bfdbfe;">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
          <h4 class="fw-bold mb-1" style="color: #1e1b4b;"><i class="bi bi-play-circle-fill text-primary me-2"></i> 24/7 Educational Video Library</h4>
          <p class="mb-0 text-secondary">Watch and re-watch faculty video lectures at your own schedule. Your study completion status is tracked automatically!</p>
        </div>
      </div>
    </div>

    <!-- Filter bar -->
    <div class="glass-card mb-4">
      <form method="GET" action="" class="row g-3">
        <div class="col-md-5">
          <label class="form-label-glass">Filter by Subject</label>
          <select name="course" class="form-select form-select-glass" onchange="this.form.submit()">
            <option value="0">All Enrolled Subjects</option>
            <?php foreach ($myCourses as $mc): ?>
              <option value="<?= $mc['id'] ?>" <?= $courseFilter == $mc['id'] ? 'selected' : '' ?>><?= sanitize($mc['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label-glass">Search Lecture Topic or Faculty</label>
          <input type="text" name="search" class="form-control form-control-glass" placeholder="Search by topic, faculty..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button type="submit" class="btn-primary-glow w-100 justify-content-center"><i class="bi bi-search me-1"></i> Search</button>
        </div>
      </form>
    </div>

    <!-- Video Grid -->
    <div class="row g-4">
      <?php if (empty($recordedLectures)): ?>
        <div class="col-12 text-center py-5 glass-card">
          <i class="bi bi-film text-secondary" style="font-size: 48px;"></i>
          <p class="text-secondary mt-3">No recorded lectures found for the selected filter.</p>
        </div>
      <?php else: ?>
        <?php foreach ($recordedLectures as $rec): ?>
          <div class="col-md-6 col-lg-4">
            <div class="glass-card h-100 d-flex flex-column justify-content-between p-0 overflow-hidden">
              <div class="position-relative bg-dark d-flex align-items-center justify-content-center" style="height: 190px; background: #0f172a;">
                <?php if (strpos($rec['video_url'], 'youtube.com') !== false || strpos($rec['video_url'], 'youtu.be') !== false): ?>
                  <iframe width="100%" height="190" src="<?= htmlspecialchars($rec['video_url']) ?>" frameborder="0" allowfullscreen loading="lazy"></iframe>
                <?php else: ?>
                  <div class="text-center text-white p-3">
                    <i class="bi bi-play-btn-fill text-primary" style="font-size: 48px;"></i>
                    <div class="small mt-1 text-light"><?= sanitize($rec['duration']) ?></div>
                  </div>
                <?php endif; ?>
              </div>

              <div class="p-3 flex-grow-1">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="badge badge-glass badge-purple"><?= $rec['course_code'] ?> - <?= sanitize($rec['course_title']) ?></span>
                  <?php if ($rec['has_watched'] > 0): ?>
                    <span class="badge badge-glass badge-green"><i class="bi bi-check-circle-fill me-1"></i> Watched</span>
                  <?php endif; ?>
                </div>

                <h6 class="fw-bold mb-2" style="color: #1e1b4b; font-size:16px;"><?= sanitize($rec['title']) ?></h6>
                <p class="text-secondary small mb-2" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?= sanitize($rec['description']) ?></p>
                <div class="text-accent small font-weight-bold mb-2"><i class="bi bi-person-fill me-1"></i>Faculty: <?= sanitize($rec['faculty_name']) ?></div>
              </div>

              <div class="p-3 pt-0 border-top border-light d-flex justify-content-between align-items-center mt-auto">
                <small class="text-secondary"><i class="bi bi-clock me-1"></i><?= $rec['duration'] ?></small>
                <button class="btn-primary-glow btn-sm" onclick="trackAndWatch(<?= $rec['id'] ?>)" data-bs-toggle="modal" data-bs-target="#watchModal<?= $rec['id'] ?>">
                  <i class="bi bi-play-fill"></i> Watch Lecture
                </button>
              </div>
            </div>
          </div>

          <!-- Video Modal -->
          <div class="modal fade modal-glass" id="watchModal<?= $rec['id'] ?>" tabindex="-1">
            <div class="modal-dialog modal-lg">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title fw-bold" style="color: #1e1b4b;"><?= sanitize($rec['title']) ?></h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                  <div class="ratio ratio-16x9">
                    <?php if (strpos($rec['video_url'], 'youtube.com') !== false || strpos($rec['video_url'], 'youtu.be') !== false): ?>
                      <iframe src="<?= htmlspecialchars($rec['video_url']) ?>" allowfullscreen></iframe>
                    <?php else: ?>
                      <video controls class="w-100"><source src="<?= htmlspecialchars($rec['video_url']) ?>" type="video/mp4"></video>
                    <?php endif; ?>
                  </div>
                  <div class="p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <span class="badge badge-glass badge-blue"><?= $rec['course_code'] ?> - <?= sanitize($rec['course_title']) ?></span>
                      <small class="text-secondary"><i class="bi bi-person me-1"></i><?= sanitize($rec['faculty_name']) ?> | Duration: <?= $rec['duration'] ?></small>
                    </div>
                    <h6 class="fw-bold mt-2">Lecture Description & Learning Objectives:</h6>
                    <p class="text-secondary small mb-0"><?= sanitize($rec['description']) ?></p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

  </div>
</div>

<script>
function trackAndWatch(lectureId) {
  fetch('../api/track_watch.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'lecture_id=' + encodeURIComponent(lectureId)
  }).catch(err => console.error(err));
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
