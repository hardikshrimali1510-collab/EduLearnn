<?php
require_once '../includes/admin-session-check.php';

$successMsg = '';
$errorMsg = '';

// Create Live Lecture
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_live'])) {
    $courseId = (int)$_POST['course_id'];
    $topic = sanitize($_POST['topic']);
    $faculty = sanitize($_POST['faculty_name']);
    $scheduledAt = $_POST['scheduled_at'];
    $duration = (int)$_POST['duration_mins'];
    $platform = sanitize($_POST['platform']);
    $link = sanitize($_POST['meeting_link']);
    $status = sanitize($_POST['status'] ?? 'upcoming');

    $stmt = $pdo->prepare('INSERT INTO live_lectures (course_id, topic, faculty_name, scheduled_at, duration_mins, platform, meeting_link, status) VALUES (?,?,?,?,?,?,?,?)');
    $stmt->execute([$courseId, $topic, $faculty, $scheduledAt, $duration, $platform, $link, $status]);
    $newId = $pdo->lastInsertId();

    // Broadcast in-app notification to all students enrolled in this course
    $cStmt = $pdo->prepare('SELECT title, course_code FROM courses WHERE id = ?');
    $cStmt->execute([$courseId]);
    $course = $cStmt->fetch();

    $notifTitle = ($status == 'live') ? "🔴 LIVE CLASS NOW: {$topic}" : "📅 New Live Lecture Scheduled: {$topic}";
    $notifMsg = "{$faculty} scheduled a {$platform} session for {$course['title']} ({$course['course_code']}) on " . date('d M Y, h:i A', strtotime($scheduledAt));
    $notifType = ($status == 'live') ? 'danger' : 'info';

    $stmtNotif = $pdo->prepare('INSERT INTO notifications (student_id, title, message, type) VALUES (NULL, ?, ?, ?)');
    $stmtNotif->execute([$notifTitle, $notifMsg, $notifType]);

    $successMsg = 'Live lecture scheduled and notifications broadcast successfully!';
}

// Update Live Lecture
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_live'])) {
    $lectureId = (int)$_POST['lecture_id'];
    $courseId = (int)$_POST['course_id'];
    $topic = sanitize($_POST['topic']);
    $faculty = sanitize($_POST['faculty_name']);
    $scheduledAt = $_POST['scheduled_at'];
    $duration = (int)$_POST['duration_mins'];
    $platform = sanitize($_POST['platform']);
    $link = sanitize($_POST['meeting_link']);
    $status = sanitize($_POST['status']);

    $stmt = $pdo->prepare('UPDATE live_lectures SET course_id=?, topic=?, faculty_name=?, scheduled_at=?, duration_mins=?, platform=?, meeting_link=?, status=? WHERE id=?');
    $stmt->execute([$courseId, $topic, $faculty, $scheduledAt, $duration, $platform, $link, $status, $lectureId]);
    $successMsg = 'Lecture details updated successfully!';
}

// Quick Toggle Status
if (isset($_GET['status']) && isset($_GET['lid'])) {
    $lid = (int)$_GET['lid'];
    $st = sanitize($_GET['status']);
    $allowedStatuses = ['upcoming', 'live', 'completed', 'cancelled'];
    if (in_array($st, $allowedStatuses)) {
        $stmt = $pdo->prepare('UPDATE live_lectures SET status = ? WHERE id = ?');
        $stmt->execute([$st, $lid]);
        redirect(BASE_URL . '/admin/live-lectures.php');
    }
}

// Delete
if (isset($_GET['delete']) && isset($_GET['lid'])) {
    $stmt = $pdo->prepare('DELETE FROM live_lectures WHERE id = ?');
    $stmt->execute([(int)$_GET['lid']]);
    redirect(BASE_URL . '/admin/live-lectures.php');
}

$courses = $pdo->query('SELECT id, title, course_code FROM courses WHERE status = "active" ORDER BY title')->fetchAll();

// Fetch all live lectures with attendee count
$stmtLectures = $pdo->query('SELECT l.*, c.title as course_title, c.course_code, 
  (SELECT COUNT(*) FROM lecture_attendance WHERE lecture_id = l.id) as attendee_count 
  FROM live_lectures l 
  JOIN courses c ON l.course_id = c.id 
  ORDER BY l.scheduled_at DESC');
$lectures = $stmtLectures->fetchAll();

// Specific lecture attendance details modal
$viewAttendees = [];
$viewLectureTitle = '';
if (isset($_GET['view_att']) && (int)$_GET['view_att'] > 0) {
    $attLid = (int)$_GET['view_att'];
    $stmtTitle = $pdo->prepare('SELECT topic FROM live_lectures WHERE id = ?');
    $stmtTitle->execute([$attLid]);
    $viewLectureTitle = $stmtTitle->fetchColumn();

    $stmtAttList = $pdo->prepare('SELECT la.*, s.name as student_name, s.student_id as student_code, s.email as student_email 
      FROM lecture_attendance la 
      JOIN students s ON la.student_id = s.id 
      WHERE la.lecture_id = ? 
      ORDER BY la.joined_at DESC');
    $stmtAttList->execute([$attLid]);
    $viewAttendees = $stmtAttList->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Live Class Setup - EduLearn Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <script src="../assets/js/theme.js"></script>
  <style>
    .lecture-action-group {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      flex-wrap: nowrap;
    }
    .btn-lecture-action {
      width: 34px;
      height: 34px;
      border-radius: 10px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 14px;
      border: 1px solid transparent;
      text-decoration: none;
      cursor: pointer;
      transition: transform 0.18s ease, background-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
    }
    .btn-lecture-action:hover {
      transform: translateY(-1px);
    }
    .btn-lecture-live {
      background: #ecfdf5;
      border-color: #a7f3d0;
      color: #059669;
    }
    .btn-lecture-live:hover {
      background: #059669;
      color: #ffffff;
      box-shadow: 0 4px 10px rgba(5, 150, 105, 0.25);
    }
    .btn-lecture-end {
      background: #fff7ed;
      border-color: #fed7aa;
      color: #ea580c;
    }
    .btn-lecture-end:hover {
      background: #ea580c;
      color: #ffffff;
      box-shadow: 0 4px 10px rgba(234, 88, 12, 0.25);
    }
    .btn-lecture-edit {
      background: #eff6ff;
      border-color: #bfdbfe;
      color: #2563eb;
    }
    .btn-lecture-edit:hover {
      background: #2563eb;
      color: #ffffff;
      box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);
    }
    .btn-lecture-delete {
      background: #fef2f2;
      border-color: #fecaca;
      color: #dc2626;
    }
    .btn-lecture-delete:hover {
      background: #dc2626;
      color: #ffffff;
      box-shadow: 0 4px 10px rgba(220, 38, 38, 0.25);
    }
    [data-theme="dark"] .btn-lecture-live {
      background: rgba(16, 185, 129, 0.16);
      border-color: rgba(52, 211, 153, 0.35);
      color: #6ee7b7;
    }
    [data-theme="dark"] .btn-lecture-end {
      background: rgba(234, 88, 12, 0.16);
      border-color: rgba(251, 146, 60, 0.35);
      color: #fdba74;
    }
    [data-theme="dark"] .btn-lecture-edit {
      background: rgba(59, 130, 246, 0.16);
      border-color: rgba(96, 165, 250, 0.35);
      color: #93c5fd;
    }
    [data-theme="dark"] .btn-lecture-delete {
      background: rgba(239, 68, 68, 0.16);
      border-color: rgba(248, 113, 113, 0.35);
      color: #fca5a5;
    }
    @media (max-width: 1199.98px) {
      .lecture-action-group {
        flex-wrap: wrap;
        max-width: 82px;
      }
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
      <span class="page-title"><i class="bi bi-broadcast text-danger me-2"></i>Live Class Management</span>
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

    <!-- If viewing attendance modal/details -->
    <?php if (isset($_GET['view_att'])): ?>
      <div class="glass-card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="fw-bold mb-0 text-primary">
            <i class="bi bi-people-fill me-2"></i> Attendance Log: <?= sanitize($viewLectureTitle) ?>
          </h5>
          <a href="live-lectures.php" class="btn-glass btn-sm"><i class="bi bi-x-circle me-1"></i> Close</a>
        </div>
        <div class="table-responsive">
          <table class="glass-table">
            <thead>
              <tr>
                <th>Student Code</th>
                <th>Student Name</th>
                <th>Email Address</th>
                <th>Joined At (Timestamp)</th>
                <th>Platform</th>
                <th>Attendance Verified</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($viewAttendees)): ?>
                <tr><td colspan="6" class="text-center py-4 text-secondary">No students have joined this session yet.</td></tr>
              <?php else: ?>
                <?php foreach ($viewAttendees as $va): ?>
                  <tr>
                    <td><span class="badge badge-glass badge-blue"><?= $va['student_code'] ?></span></td>
                    <td class="fw-bold"><?= sanitize($va['student_name']) ?></td>
                    <td><?= sanitize($va['student_email']) ?></td>
                    <td><i class="bi bi-clock me-1 text-accent"></i> <?= formatDateTime($va['joined_at']) ?></td>
                    <td><span class="badge bg-light text-secondary border"><?= sanitize($va['platform']) ?></span></td>
                    <td><span class="badge badge-glass badge-green"><i class="bi bi-check-circle-fill me-1"></i> Recorded Join Event</span></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
      <!-- Form to Create Lecture -->
      <div class="col-lg-5">
        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-plus-circle-fill text-accent"></i> Schedule Live Lecture</h5>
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
              <label class="form-label-glass">Lecture Topic / Title *</label>
              <input type="text" name="topic" class="form-control form-control-glass" placeholder="e.g. Distributed Database Systems & Sharding" required>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Faculty Name *</label>
              <input type="text" name="faculty_name" class="form-control form-control-glass" placeholder="e.g. Dr. John Smith" required>
            </div>
            <div class="row g-3 mb-3">
              <div class="col-6">
                <label class="form-label-glass">Date & Start Time *</label>
                <input type="datetime-local" name="scheduled_at" class="form-control form-control-glass" required>
              </div>
              <div class="col-6">
                <label class="form-label-glass">Duration (Mins)</label>
                <input type="number" name="duration_mins" class="form-control form-control-glass" value="60">
              </div>
            </div>
            <div class="row g-3 mb-3">
              <div class="col-6">
                <label class="form-label-glass">Meeting Platform</label>
                <select name="platform" class="form-select form-select-glass">
                  <option value="Google Meet">Google Meet</option>
                  <option value="Zoom">Zoom</option>
                  <option value="Microsoft Teams">Microsoft Teams</option>
                </select>
              </div>
              <div class="col-6">
                <label class="form-label-glass">Initial Status</label>
                <select name="status" class="form-select form-select-glass">
                  <option value="upcoming">Scheduled (Upcoming)</option>
                  <option value="live">Start as Live Now</option>
                </select>
              </div>
            </div>
            <div class="mb-4">
              <label class="form-label-glass">Class Meeting URL *</label>
              <input type="url" name="meeting_link" class="form-control form-control-glass" placeholder="https://meet.google.com/abc-defg-hij" required>
              <small class="text-secondary">Provide valid Google Meet or Zoom link.</small>
            </div>
            <button type="submit" name="create_live" class="btn-primary-glow w-100 justify-content-center">
              <i class="bi bi-broadcast me-1"></i> Schedule & Broadcast Lecture
            </button>
          </form>
        </div>
      </div>

      <!-- List of Scheduled Lectures -->
      <div class="col-lg-7">
        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-list-stars text-accent"></i> All Scheduled Sessions</h5>
          <div class="table-responsive">
            <table class="glass-table">
              <thead>
                <tr>
                  <th>Topic &amp; Subject</th>
                  <th>Faculty &amp; Time</th>
                  <th>Attendees</th>
                  <th>Status</th>
                  <th class="text-center">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($lectures as $l): ?>
                  <tr>
                    <td>
                      <div class="fw-bold" style="color: #1e1b4b;"><?= sanitize($l['topic']) ?></div>
                      <small class="text-secondary"><?= $l['course_code'] ?> - <?= sanitize($l['course_title']) ?></small>
                      <div class="small mt-1"><a href="<?= htmlspecialchars($l['meeting_link']) ?>" target="_blank" class="text-accent"><i class="bi bi-box-arrow-up-right me-1"></i><?= sanitize($l['platform']) ?></a></div>
                    </td>
                    <td>
                      <div><?= sanitize($l['faculty_name']) ?></div>
                      <small class="text-secondary"><?= formatDateTime($l['scheduled_at']) ?></small>
                    </td>
                    <td>
                      <a href="live-lectures.php?view_att=<?= $l['id'] ?>" class="badge badge-glass badge-blue text-decoration-none" title="Click to view student attendance">
                        <i class="bi bi-people me-1"></i> <?= $l['attendee_count'] ?> Joined
                      </a>
                    </td>
                    <td>
                      <?php if ($l['status'] == 'live'): ?>
                        <span class="badge badge-glass badge-red"><span class="pulse-live"></span> LIVE</span>
                      <?php elseif ($l['status'] == 'upcoming'): ?>
                        <span class="badge badge-glass badge-orange">Upcoming</span>
                      <?php elseif ($l['status'] == 'cancelled'): ?>
                        <span class="badge badge-glass badge-red">Cancelled</span>
                      <?php else: ?>
                        <span class="badge badge-glass badge-purple">Completed</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center align-middle">
                      <div class="lecture-action-group">
                        <?php if ($l['status'] != 'live'): ?>
                          <a href="live-lectures.php?status=live&lid=<?= $l['id'] ?>"
                             class="btn-lecture-action btn-lecture-live"
                             data-bs-toggle="tooltip"
                             title="Start Live Class"
                             aria-label="Start Live Class">
                            <i class="bi bi-play-fill"></i>
                          </a>
                        <?php else: ?>
                          <a href="live-lectures.php?status=completed&lid=<?= $l['id'] ?>"
                             class="btn-lecture-action btn-lecture-end"
                             data-bs-toggle="tooltip"
                             title="End Live Class"
                             aria-label="End Live Class">
                            <i class="bi bi-stop-fill"></i>
                          </a>
                        <?php endif; ?>
                        <button type="button"
                                class="btn-lecture-action btn-lecture-edit"
                                data-bs-toggle="tooltip"
                                title="Edit Lecture"
                                aria-label="Edit Lecture"
                                onclick="openEditLectureModal(<?= $l['id'] ?>)">
                          <i class="bi bi-pencil-fill"></i>
                        </button>
                        <button type="button"
                                class="btn-lecture-action btn-lecture-delete"
                                data-bs-toggle="tooltip"
                                title="Delete Lecture"
                                aria-label="Delete Lecture"
                                onclick="openDeleteLectureModal(<?= $l['id'] ?>, <?= htmlspecialchars(json_encode($l['topic']), ENT_QUOTES) ?>)">
                          <i class="bi bi-trash-fill"></i>
                        </button>
                      </div>
                    </td>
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

<!-- Edit Lecture Modals (Root level outside table & .main-content) -->
<?php foreach ($lectures as $l): ?>
  <div class="modal fade modal-glass" id="editModal<?= $l['id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Lecture</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form method="POST" action="">
          <input type="hidden" name="lecture_id" value="<?= $l['id'] ?>">
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label-glass">Subject / Course</label>
              <select name="course_id" class="form-select form-select-glass" required>
                <?php foreach ($courses as $c): ?>
                  <option value="<?= $c['id'] ?>" <?= $l['course_id'] == $c['id'] ? 'selected' : '' ?>><?= $c['course_code'] ?> - <?= sanitize($c['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Topic</label>
              <input type="text" name="topic" class="form-control form-control-glass" value="<?= htmlspecialchars($l['topic']) ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Faculty Name</label>
              <input type="text" name="faculty_name" class="form-control form-control-glass" value="<?= htmlspecialchars($l['faculty_name']) ?>" required>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label-glass">Date &amp; Time</label>
                <input type="datetime-local" name="scheduled_at" class="form-control form-control-glass" value="<?= date('Y-m-d\TH:i', strtotime($l['scheduled_at'])) ?>" required>
              </div>
              <div class="col-6">
                <label class="form-label-glass">Duration (Mins)</label>
                <input type="number" name="duration_mins" class="form-control form-control-glass" value="<?= $l['duration_mins'] ?>">
              </div>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label-glass">Platform</label>
                <select name="platform" class="form-select form-select-glass">
                  <option value="Google Meet" <?= $l['platform'] == 'Google Meet' ? 'selected' : '' ?>>Google Meet</option>
                  <option value="Zoom" <?= $l['platform'] == 'Zoom' ? 'selected' : '' ?>>Zoom</option>
                  <option value="Microsoft Teams" <?= $l['platform'] == 'Microsoft Teams' ? 'selected' : '' ?>>Microsoft Teams</option>
                </select>
              </div>
              <div class="col-6">
                <label class="form-label-glass">Status</label>
                <select name="status" class="form-select form-select-glass">
                  <option value="upcoming" <?= $l['status'] == 'upcoming' ? 'selected' : '' ?>>Upcoming</option>
                  <option value="live" <?= $l['status'] == 'live' ? 'selected' : '' ?>>Live Now</option>
                  <option value="completed" <?= $l['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                  <option value="cancelled" <?= $l['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Meeting URL</label>
              <input type="url" name="meeting_link" class="form-control form-control-glass" value="<?= htmlspecialchars($l['meeting_link']) ?>" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn-glass btn-sm" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" name="update_live" class="btn-primary-glow btn-sm">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<!-- Delete Lecture Confirmation Modal -->
<div class="modal fade modal-glass" id="deleteLiveLectureModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold"><i class="bi bi-trash3-fill text-danger me-2"></i>Delete Live Lecture</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="small mb-0">Are you sure you want to permanently delete "<strong id="deleteLectureTopic"></strong>"?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-glass btn-sm" data-bs-dismiss="modal">Cancel</button>
        <a href="#" id="confirmDeleteLectureLink" class="btn btn-danger btn-sm px-3">
          <i class="bi bi-trash3 me-1"></i> Delete
        </a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
      bootstrap.Tooltip.getOrCreateInstance(el);
    });
  }
});

function openEditLectureModal(id) {
  const modalEl = document.getElementById('editModal' + id);
  if (modalEl && typeof bootstrap !== 'undefined') {
    if (modalEl.parentElement !== document.body) document.body.appendChild(modalEl);
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  }
}

function openDeleteLectureModal(id, topic) {
  const topicEl = document.getElementById('deleteLectureTopic');
  const linkEl = document.getElementById('confirmDeleteLectureLink');
  if (topicEl) topicEl.textContent = topic || 'this lecture';
  if (linkEl) linkEl.href = 'live-lectures.php?delete=1&lid=' + encodeURIComponent(id);
  const modalEl = document.getElementById('deleteLiveLectureModal');
  if (modalEl && typeof bootstrap !== 'undefined') {
    if (modalEl.parentElement !== document.body) document.body.appendChild(modalEl);
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  }
}
</script>
</body>
</html>
