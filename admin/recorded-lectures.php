<?php
require_once '../includes/admin-session-check.php';

$successMsg = '';
$errorMsg = '';

// Add Recorded Lecture
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_recorded'])) {
    $courseId = (int)$_POST['course_id'];
    $title = sanitize($_POST['title']);
    $desc = sanitize($_POST['description']);
    $faculty = sanitize($_POST['faculty_name']);
    $videoUrl = sanitize($_POST['video_url']);
    $duration = sanitize($_POST['duration']);

    // Convert YouTube watch link to embed link automatically
    if (strpos($videoUrl, 'watch?v=') !== false) {
        $videoUrl = str_replace('watch?v=', 'embed/', $videoUrl);
    } elseif (strpos($videoUrl, 'youtu.be/') !== false) {
        $videoUrl = str_replace('youtu.be/', 'www.youtube.com/embed/', $videoUrl);
    }

    $stmt = $pdo->prepare('INSERT INTO recorded_lectures (course_id, title, description, faculty_name, video_url, duration) VALUES (?,?,?,?,?,?)');
    $stmt->execute([$courseId, $title, $desc, $faculty, $videoUrl, $duration]);

    // Send broadcast notification
    $stmtC = $pdo->prepare('SELECT title FROM courses WHERE id = ?');
    $stmtC->execute([$courseId]);
    $courseTitle = $stmtC->fetchColumn();

    $notifTitle = "📹 New Video Lecture: {$title}";
    $notifMsg = "{$faculty} uploaded a new recorded lecture for {$courseTitle}. Duration: {$duration}. Watch anytime in your video library!";
    $stmtNotif = $pdo->prepare('INSERT INTO notifications (student_id, title, message, type) VALUES (NULL, ?, ?, "info")');
    $stmtNotif->execute([$notifTitle, $notifMsg]);

    $successMsg = 'Recorded lecture published and students notified!';
}

// Edit Recorded Lecture
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_recorded'])) {
    $recId = (int)$_POST['recorded_id'];
    $courseId = (int)$_POST['course_id'];
    $title = sanitize($_POST['title']);
    $desc = sanitize($_POST['description']);
    $faculty = sanitize($_POST['faculty_name']);
    $videoUrl = sanitize($_POST['video_url']);
    $duration = sanitize($_POST['duration']);

    if (strpos($videoUrl, 'watch?v=') !== false) {
        $videoUrl = str_replace('watch?v=', 'embed/', $videoUrl);
    } elseif (strpos($videoUrl, 'youtu.be/') !== false) {
        $videoUrl = str_replace('youtu.be/', 'www.youtube.com/embed/', $videoUrl);
    }

    $stmt = $pdo->prepare('UPDATE recorded_lectures SET course_id=?, title=?, description=?, faculty_name=?, video_url=?, duration=? WHERE id=?');
    $stmt->execute([$courseId, $title, $desc, $faculty, $videoUrl, $duration, $recId]);
    $successMsg = 'Recorded lecture updated successfully!';
}

// Delete
if (isset($_GET['delete']) && isset($_GET['rid'])) {
    $stmt = $pdo->prepare('DELETE FROM recorded_lectures WHERE id = ?');
    $stmt->execute([(int)$_GET['rid']]);
    redirect(BASE_URL . '/admin/recorded-lectures.php');
}

$courses = $pdo->query('SELECT id, title, course_code FROM courses WHERE status = "active" ORDER BY title')->fetchAll();

// Fetch recorded lectures with student watch statistics
$recordedLectures = $pdo->query('SELECT r.*, c.title as course_title, c.course_code,
  (SELECT COUNT(*) FROM lecture_watch_history WHERE lecture_id = r.id) as watch_count
  FROM recorded_lectures r 
  JOIN courses c ON r.course_id = c.id 
  ORDER BY r.created_at DESC')->fetchAll();

// Specific lecture watch audit
$viewWatchers = [];
$viewLectureTitle = '';
if (isset($_GET['view_watch']) && (int)$_GET['view_watch'] > 0) {
    $watchLid = (int)$_GET['view_watch'];
    $stmtT = $pdo->prepare('SELECT title FROM recorded_lectures WHERE id = ?');
    $stmtT->execute([$watchLid]);
    $viewLectureTitle = $stmtT->fetchColumn();

    $stmtW = $pdo->prepare('SELECT lwh.*, s.name as student_name, s.student_id as student_code, s.email 
      FROM lecture_watch_history lwh 
      JOIN students s ON lwh.student_id = s.id 
      WHERE lwh.lecture_id = ? 
      ORDER BY lwh.watched_at DESC');
    $stmtW->execute([$watchLid]);
    $viewWatchers = $stmtW->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recorded Lectures - EduLearn Admin</title>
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
      <span class="page-title"><i class="bi bi-camera-reels-fill text-primary me-2"></i>Recorded Lecture Management</span>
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

    <!-- Watchers list view -->
    <?php if (isset($_GET['view_watch'])): ?>
      <div class="glass-card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="fw-bold mb-0 text-primary">
            <i class="bi bi-eye-fill me-2"></i> Viewers History: <?= sanitize($viewLectureTitle) ?>
          </h5>
          <a href="recorded-lectures.php" class="btn-glass btn-sm"><i class="bi bi-x-circle me-1"></i> Close</a>
        </div>
        <div class="table-responsive">
          <table class="glass-table">
            <thead>
              <tr>
                <th>Student Code</th>
                <th>Student Name</th>
                <th>Email</th>
                <th>Last Watched</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($viewWatchers)): ?>
                <tr><td colspan="5" class="text-center py-4 text-secondary">No students have viewed this recorded lecture yet.</td></tr>
              <?php else: ?>
                <?php foreach ($viewWatchers as $vw): ?>
                  <tr>
                    <td><span class="badge badge-glass badge-blue"><?= $vw['student_code'] ?></span></td>
                    <td class="fw-bold"><?= sanitize($vw['student_name']) ?></td>
                    <td><?= sanitize($vw['email']) ?></td>
                    <td><i class="bi bi-clock me-1 text-accent"></i> <?= formatDateTime($vw['watched_at']) ?></td>
                    <td><span class="badge badge-glass badge-green"><i class="bi bi-check-circle-fill me-1"></i> Completed</span></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
      <div class="col-lg-5">
        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-cloud-arrow-up-fill text-accent"></i> Upload Recorded Lecture</h5>
          <form method="POST" action="">
            <div class="mb-3">
              <label class="form-label-glass">Subject / Course *</label>
              <select name="course_id" class="form-select form-select-glass" required>
                <?php foreach ($courses as $c): ?>
                  <option value="<?= $c['id'] ?>"><?= $c['course_code'] ?> - <?= sanitize($c['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Lecture Title *</label>
              <input type="text" name="title" class="form-control form-control-glass" placeholder="e.g. Chapter 4: CSS Grid Mastery" required>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Faculty Name *</label>
              <input type="text" name="faculty_name" class="form-control form-control-glass" placeholder="e.g. Prof. Alex Johnson" required>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Video URL (YouTube Embed or MP4 Link) *</label>
              <input type="url" name="video_url" class="form-control form-control-glass" placeholder="https://www.youtube.com/watch?v=..." required>
              <small class="text-secondary">Direct YouTube links will be converted to responsive embeds automatically.</small>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Estimated Duration</label>
              <input type="text" name="duration" class="form-control form-control-glass" value="45 mins">
            </div>
            <div class="mb-4">
              <label class="form-label-glass">Description & Learning Outcomes</label>
              <textarea name="description" class="form-control form-control-glass" rows="3" placeholder="Summary of topics covered..."></textarea>
            </div>
            <button type="submit" name="add_recorded" class="btn-primary-glow w-100 justify-content-center">
              <i class="bi bi-upload me-1"></i> Publish Recorded Lecture
            </button>
          </form>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-film text-accent"></i> Video Library Catalog</h5>
          <div class="table-responsive">
            <table class="glass-table">
              <thead>
                <tr>
                  <th>Title & Course</th>
                  <th>Faculty</th>
                  <th>Duration</th>
                  <th>Views</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recordedLectures as $rec): ?>
                  <tr>
                    <td>
                      <div class="fw-bold" style="color:#1e1b4b;"><?= sanitize($rec['title']) ?></div>
                      <small class="text-secondary"><?= $rec['course_code'] ?> - <?= sanitize($rec['course_title']) ?></small>
                    </td>
                    <td><?= sanitize($rec['faculty_name']) ?></td>
                    <td><span class="badge bg-light text-secondary border"><?= sanitize($rec['duration']) ?></span></td>
                    <td>
                      <a href="recorded-lectures.php?view_watch=<?= $rec['id'] ?>" class="badge badge-glass badge-blue text-decoration-none">
                        <i class="bi bi-eye me-1"></i> <?= $rec['watch_count'] ?> Watched
                      </a>
                    </td>
                    <td>
                      <div class="d-flex gap-1">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editRecModal<?= $rec['id'] ?>"><i class="bi bi-pencil"></i></button>
                        <a href="javascript:void(0)" onclick="confirmDelete('recorded-lectures.php?delete=1&rid=<?= $rec['id'] ?>', 'Delete this lecture from library?')" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></a>
                      </div>
                    </td>
                  </tr>

                  <!-- Edit Recorded Lecture Modal -->
                  <div class="modal fade modal-glass" id="editRecModal<?= $rec['id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                      <div class="modal-content">
                        <div class="modal-header">
                          <h5 class="modal-title fw-bold">Edit Recorded Lecture</h5>
                          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form method="POST" action="">
                          <input type="hidden" name="recorded_id" value="<?= $rec['id'] ?>">
                          <div class="modal-body">
                            <div class="mb-3">
                              <label class="form-label-glass">Subject / Course</label>
                              <select name="course_id" class="form-select form-select-glass" required>
                                <?php foreach ($courses as $c): ?>
                                  <option value="<?= $c['id'] ?>" <?= $rec['course_id'] == $c['id'] ? 'selected' : '' ?>><?= $c['course_code'] ?> - <?= sanitize($c['title']) ?></option>
                                <?php endforeach; ?>
                              </select>
                            </div>
                            <div class="mb-3">
                              <label class="form-label-glass">Lecture Title</label>
                              <input type="text" name="title" class="form-control form-control-glass" value="<?= htmlspecialchars($rec['title']) ?>" required>
                            </div>
                            <div class="mb-3">
                              <label class="form-label-glass">Faculty Name</label>
                              <input type="text" name="faculty_name" class="form-control form-control-glass" value="<?= htmlspecialchars($rec['faculty_name']) ?>" required>
                            </div>
                            <div class="mb-3">
                              <label class="form-label-glass">Video URL</label>
                              <input type="url" name="video_url" class="form-control form-control-glass" value="<?= htmlspecialchars($rec['video_url']) ?>" required>
                            </div>
                            <div class="mb-3">
                              <label class="form-label-glass">Duration</label>
                              <input type="text" name="duration" class="form-control form-control-glass" value="<?= htmlspecialchars($rec['duration']) ?>">
                            </div>
                            <div class="mb-3">
                              <label class="form-label-glass">Description</label>
                              <textarea name="description" class="form-control form-control-glass" rows="3"><?= htmlspecialchars($rec['description']) ?></textarea>
                            </div>
                          </div>
                          <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="edit_recorded" class="btn btn-primary btn-sm">Save Changes</button>
                          </div>
                        </form>
                      </div>
                    </div>
                  </div>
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
