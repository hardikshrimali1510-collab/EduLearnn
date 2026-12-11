<?php
require_once '../includes/session-check.php';

$successMsg = '';
$errorMsg = '';
$studentId = (int)$_SESSION['student_id'];

// Handle Enrollment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll_course_id'])) {
    $courseId = (int)$_POST['enroll_course_id'];
    try {
        $stmt = $pdo->prepare('INSERT INTO enrollments (student_id, course_id, progress, status) VALUES (?, ?, 0, "enrolled") ON DUPLICATE KEY UPDATE status = "enrolled"');
        $stmt->execute([$studentId, $courseId]);
        $successMsg = 'Successfully enrolled in course!';
    } catch (PDOException $e) {
        $errorMsg = 'Could not enroll. Please try again.';
    }
}

// Fetch all active courses with enrollment status, progress, and lecture/material/assignment counts
$stmt = $pdo->prepare('
    SELECT c.*,
      (SELECT COUNT(DISTINCT e2.student_id)
       FROM enrollments e2
       JOIN students s2 ON e2.student_id = s2.id
       WHERE e2.course_id = c.id AND s2.status = "active" AND e2.status = "enrolled") AS student_count,
      e.id AS enrolled_id,
      COALESCE(e.progress, 0) AS progress,
      e.enrolled_at,
      ((SELECT COUNT(*) FROM live_lectures WHERE course_id = c.id) +
       (SELECT COUNT(*) FROM recorded_lectures WHERE course_id = c.id)) AS total_lectures,
      (SELECT COUNT(*) FROM recorded_lectures WHERE course_id = c.id) AS recorded_count,
      (SELECT COUNT(*) FROM live_lectures WHERE course_id = c.id) AS live_count,
      (SELECT COUNT(*) FROM materials WHERE course_id = c.id) AS material_count,
      (SELECT COUNT(*) FROM assignments WHERE course_id = c.id) AS assignment_count,
      (SELECT COUNT(*) FROM quizzes WHERE course_id = c.id AND status = "active") AS quiz_count
    FROM courses c
    LEFT JOIN enrollments e ON e.course_id = c.id AND e.student_id = ? AND e.status = "enrolled"
    WHERE c.status = "active"
    ORDER BY (e.id IS NOT NULL) DESC, c.created_at DESC
');
$stmt->execute([$studentId]);
$courses = $stmt->fetchAll();

// Map icons per course code prefix
function getCourseIcon($code) {
    $code = strtoupper($code);
    if (strpos($code, 'WEB') !== false || strpos($code, 'CS') !== false) return 'bi-code-slash';
    if (strpos($code, 'DBMS') !== false) return 'bi-database-fill';
    if (strpos($code, 'PY') !== false) return 'bi-terminal-fill';
    if (strpos($code, 'SE') !== false) return 'bi-diagram-3-fill';
    if (strpos($code, 'CN') !== false) return 'bi-router-fill';
    if (strpos($code, 'OS') !== false) return 'bi-cpu-fill';
    if (strpos($code, 'MATH') !== false) return 'bi-calculator-fill';
    if (strpos($code, 'PHY') !== false) return 'bi-lightning-charge-fill';
    if (strpos($code, 'ENG') !== false) return 'bi-journal-text';
    return 'bi-mortarboard-fill';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Courses - EduLearn</title>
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
      <span class="page-title"><i class="bi bi-book-fill text-primary me-2"></i>My Courses & Catalog</span>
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
    <?php if ($successMsg): ?>
      <div class="alert-glass success mb-4 auto-hide"><i class="bi bi-check-circle-fill me-2"></i> <?= $successMsg ?></div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
      <div class="alert-glass error mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $errorMsg ?></div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
      <h5 class="section-title mb-0"><i class="bi bi-book-fill text-accent"></i> Enrolled & Available Courses</h5>
      <input type="text" id="courseSearch" onkeyup="filterCourses()" class="form-control form-control-glass" style="max-width:300px;" placeholder="Search courses...">
    </div>

    <div class="row g-4" id="courseGrid">
      <?php foreach ($courses as $c): ?>
        <?php $icon = getCourseIcon($c['course_code']); ?>
        <div class="col-md-6 col-lg-4 course-card-wrapper">
          <div class="course-card h-100 d-flex flex-column">
            <div class="course-card-header" style="cursor:pointer;" data-bs-toggle="modal" data-bs-target="#courseDetailModal<?= $c['id'] ?>">
              <i class="bi <?= $icon ?> text-white opacity-75"></i>
            </div>
            <div class="course-card-body d-flex flex-column flex-grow-1 justify-content-between">
              <div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="badge badge-glass badge-blue"><?= sanitize($c['course_code']) ?></span>
                  <small class="text-secondary"><i class="bi bi-clock me-1"></i><?= sanitize($c['duration']) ?></small>
                </div>
                <h5 class="course-card-title" style="cursor:pointer;" data-bs-toggle="modal" data-bs-target="#courseDetailModal<?= $c['id'] ?>">
                  <?= sanitize($c['title']) ?>
                </h5>
                <div class="course-card-instructor"><i class="bi bi-person-fill me-1"></i><?= sanitize($c['instructor']) ?></div>
                <p class="text-secondary small mb-3" style="min-height: 40px;"><?= sanitize($c['description']) ?></p>

                <div class="d-flex flex-wrap gap-2 mb-3 small text-secondary">
                  <span><i class="bi bi-camera-video me-1 text-accent"></i><?= (int)$c['total_lectures'] ?> Lectures</span>
                  <span><i class="bi bi-file-earmark-pdf me-1 text-accent"></i><?= (int)$c['material_count'] ?> Materials</span>
                  <span><i class="bi bi-people me-1 text-accent"></i><?= (int)$c['student_count'] ?> <?= ((int)$c['student_count'] === 1) ? 'Student' : 'Students' ?></span>
                </div>

                <?php if ($c['enrolled_id']): ?>
                  <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                      <span class="text-secondary">Course Progress</span>
                      <span class="fw-bold text-primary"><?= (int)$c['progress'] ?>%</span>
                    </div>
                    <div class="progress-glass">
                      <div class="progress-fill" style="width: <?= (int)$c['progress'] ?>%;"></div>
                    </div>
                  </div>
                <?php endif; ?>
              </div>

              <div class="d-flex justify-content-between align-items-center pt-3 border-top border-secondary border-opacity-25 gap-2">
                <button type="button" class="btn-glass btn-sm" data-bs-toggle="modal" data-bs-target="#courseDetailModal<?= $c['id'] ?>">
                  <i class="bi bi-info-circle me-1"></i> Details
                </button>
                <?php if ($c['enrolled_id']): ?>
                  <span class="badge badge-glass badge-green py-2 px-3"><i class="bi bi-check-circle-fill me-1"></i> Enrolled</span>
                <?php else: ?>
                  <form method="POST" action="" class="m-0">
                    <input type="hidden" name="enroll_course_id" value="<?= $c['id'] ?>">
                    <button type="submit" class="btn-primary-glow btn-sm"><i class="bi bi-plus-circle"></i> Enroll Now</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Course Detail Modals -->
<?php foreach ($courses as $c): ?>
  <?php $icon = getCourseIcon($c['course_code']); ?>
  <div class="modal fade modal-glass" id="courseDetailModal<?= $c['id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title fw-bold">
            <i class="bi <?= $icon ?> text-accent me-2"></i>
            <?= sanitize($c['course_code']) ?> — <?= sanitize($c['title']) ?>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge badge-glass badge-blue"><i class="bi bi-person-fill me-1"></i>Instructor: <?= sanitize($c['instructor']) ?></span>
            <span class="badge badge-glass badge-purple"><i class="bi bi-clock me-1"></i>Duration: <?= sanitize($c['duration']) ?></span>
            <span class="badge badge-glass badge-orange"><i class="bi bi-award me-1"></i>Credits: <?= (int)$c['credits'] ?></span>
            <?php if ($c['enrolled_id']): ?>
              <span class="badge badge-glass badge-green"><i class="bi bi-check-circle-fill me-1"></i>Enrolled</span>
            <?php endif; ?>
          </div>

          <p class="text-secondary mb-4"><?= sanitize($c['description']) ?></p>

          <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
              <div class="p-3 rounded-glass text-center" style="background: rgba(99,102,241,0.08); border: 1px solid rgba(99,102,241,0.2);">
                <div class="fs-4 fw-bold text-primary"><?= (int)$c['live_count'] ?></div>
                <div class="small text-secondary">Live Lectures</div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="p-3 rounded-glass text-center" style="background: rgba(99,102,241,0.08); border: 1px solid rgba(99,102,241,0.2);">
                <div class="fs-4 fw-bold text-primary"><?= (int)$c['recorded_count'] ?></div>
                <div class="small text-secondary">Recorded Videos</div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="p-3 rounded-glass text-center" style="background: rgba(99,102,241,0.08); border: 1px solid rgba(99,102,241,0.2);">
                <div class="fs-4 fw-bold text-primary"><?= (int)$c['material_count'] ?></div>
                <div class="small text-secondary">Study Materials</div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="p-3 rounded-glass text-center" style="background: rgba(99,102,241,0.08); border: 1px solid rgba(99,102,241,0.2);">
                <div class="fs-4 fw-bold text-primary"><?= (int)$c['assignment_count'] + (int)$c['quiz_count'] ?></div>
                <div class="small text-secondary">Tasks & Quizzes</div>
              </div>
            </div>
          </div>

          <?php if ($c['enrolled_id']): ?>
            <div class="mb-3">
              <div class="d-flex justify-content-between small mb-1">
                <span class="fw-semibold">Your Course Progress</span>
                <span class="fw-bold text-primary"><?= (int)$c['progress'] ?>%</span>
              </div>
              <div class="progress-glass">
                <div class="progress-fill" style="width: <?= (int)$c['progress'] ?>%;"></div>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <a href="live-lectures.php?course=<?= $c['id'] ?>" class="btn-glass btn-sm"><i class="bi bi-broadcast text-danger me-1"></i>Live Lectures</a>
              <a href="recorded-lectures.php?course=<?= $c['id'] ?>" class="btn-glass btn-sm"><i class="bi bi-play-btn text-primary me-1"></i>Recorded Videos</a>
              <a href="materials.php?course=<?= $c['id'] ?>" class="btn-glass btn-sm"><i class="bi bi-file-earmark-pdf text-accent me-1"></i>Study Materials</a>
              <a href="assignments.php" class="btn-glass btn-sm"><i class="bi bi-clipboard-check me-1"></i>Assignments</a>
              <a href="quizzes.php" class="btn-glass btn-sm"><i class="bi bi-patch-question me-1"></i>Quizzes</a>
            </div>
          <?php else: ?>
            <form method="POST" action="">
              <input type="hidden" name="enroll_course_id" value="<?= $c['id'] ?>">
              <button type="submit" class="btn-primary-glow"><i class="bi bi-plus-circle me-1"></i> Enroll in This Course</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<script>
function filterCourses() {
  const query = document.getElementById('courseSearch').value.toLowerCase();
  document.querySelectorAll('.course-card-wrapper').forEach(card => {
    card.style.display = card.textContent.toLowerCase().includes(query) ? '' : 'none';
  });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
