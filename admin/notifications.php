<?php
require_once '../includes/admin-session-check.php';

$successMsg = '';
$errorMsg = '';
$csrfToken = getCsrfToken();

$allowedTypes = ['announcement', 'assignment', 'quiz', 'lecture', 'alert', 'info', 'success', 'warning', 'danger'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Security check failed: Invalid CSRF token. Please try again.';
    } elseif (isset($_POST['send_notification'])) {
        $title = sanitize($_POST['title'] ?? '');
        $message = sanitize($_POST['message'] ?? '');
        $type = strtolower(trim($_POST['type'] ?? 'announcement'));
        if (!in_array($type, $allowedTypes, true)) $type = 'announcement';

        $targetType = $_POST['target_type'] ?? 'all';
        if (!in_array($targetType, ['all', 'student', 'course'], true)) $targetType = 'all';

        $targetStudent = ($targetType === 'student' && !empty($_POST['student_id'])) ? (int)$_POST['student_id'] : null;
        $targetCourse  = ($targetType === 'course' && !empty($_POST['course_id']))  ? (int)$_POST['course_id']  : null;

        if ($targetType === 'student' && !$targetStudent) {
            $errorMsg = 'Please select a target student.';
        } elseif ($targetType === 'course' && !$targetCourse) {
            $errorMsg = 'Please select a target course.';
        } elseif (empty($title) || empty($message)) {
            $errorMsg = 'Notification title and message are required.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO notifications (student_id, target_type, course_id, title, message, type) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$targetStudent, $targetType, $targetCourse, $title, $message, $type]);
            $successMsg = 'Notification published successfully!';
        }
    } elseif (isset($_POST['edit_notification'])) {
        $nid = (int)($_POST['nid'] ?? 0);
        $title = sanitize($_POST['title'] ?? '');
        $message = sanitize($_POST['message'] ?? '');
        $type = strtolower(trim($_POST['type'] ?? 'announcement'));
        if (!in_array($type, $allowedTypes, true)) $type = 'announcement';

        $targetType = $_POST['target_type'] ?? 'all';
        if (!in_array($targetType, ['all', 'student', 'course'], true)) $targetType = 'all';

        $targetStudent = ($targetType === 'student' && !empty($_POST['student_id'])) ? (int)$_POST['student_id'] : null;
        $targetCourse  = ($targetType === 'course' && !empty($_POST['course_id']))  ? (int)$_POST['course_id']  : null;

        if ($nid <= 0 || empty($title) || empty($message)) {
            $errorMsg = 'Notification title and message cannot be empty.';
        } elseif ($targetType === 'student' && !$targetStudent) {
            $errorMsg = 'Please select a target student.';
        } elseif ($targetType === 'course' && !$targetCourse) {
            $errorMsg = 'Please select a target course.';
        } else {
            // Preserve existing notification_reads rows while updating notification content/target
            $stmt = $pdo->prepare('UPDATE notifications SET student_id = ?, target_type = ?, course_id = ?, title = ?, message = ?, type = ? WHERE id = ?');
            $stmt->execute([$targetStudent, $targetType, $targetCourse, $title, $message, $type, $nid]);
            $successMsg = 'Notification updated successfully (existing read states preserved)!';
        }
    } elseif (isset($_POST['delete_notification'])) {
        $nid = (int)($_POST['nid'] ?? 0);
        if ($nid > 0) {
            $stmt = $pdo->prepare('DELETE FROM notifications WHERE id = ?');
            $stmt->execute([$nid]);
            $successMsg = 'Notification deleted globally for all recipients.';
        }
    }
}

$students = $pdo->query('SELECT id, name, student_id, phone FROM students WHERE status = "active" ORDER BY name')->fetchAll();
$courses  = $pdo->query('SELECT id, course_code, title FROM courses WHERE status = "active" ORDER BY title')->fetchAll();
$notifications = $pdo->query('
    SELECT n.*, s.name AS student_name, s.student_id AS student_code, c.course_code, c.title AS course_title,
           (SELECT COUNT(*) FROM notification_reads nr WHERE nr.notification_id = n.id) AS read_count
    FROM notifications n
    LEFT JOIN students s ON n.student_id = s.id
    LEFT JOIN courses c ON n.course_id = c.id
    ORDER BY n.created_at DESC, n.id DESC
')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Notification Management - EduLearn Admin</title>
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
      <span class="page-title"><i class="bi bi-bell-fill text-primary me-2"></i>Notification Management &amp; Broadcasts</span>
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
    <?php if ($successMsg): ?><div class="alert-glass success mb-4 auto-hide"><i class="bi bi-check-circle-fill me-2"></i> <?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
    <?php if ($errorMsg): ?><div class="alert-glass error mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

    <div class="glass-card mb-4" style="background: linear-gradient(135deg, #eff6ff 0%, #f5f3ff 100%); border: 1px solid #bfdbfe;">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
          <h4 class="fw-bold mb-1" style="color: #1e3a8a;"><i class="bi bi-megaphone-fill text-primary me-2"></i> Academic Notification Center</h4>
          <p class="mb-0 text-secondary">Publish, edit, or remove targeted announcements for all students, specific students, or enrolled courses.</p>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <!-- CREATE NOTIFICATION -->
      <div class="col-lg-5">
        <div class="glass-card mb-4">
          <h5 class="section-title mb-4"><i class="bi bi-send-fill text-accent"></i> Create Notification</h5>
          <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

            <div class="mb-3">
              <label class="form-label-glass">Target Audience *</label>
              <select name="target_type" id="createTargetType" class="form-select form-select-glass" onchange="toggleTargetSelectors('create')">
                <option value="all">All Active Students (Broadcast)</option>
                <option value="student">Specific Student</option>
                <option value="course">Students Enrolled in a Course</option>
              </select>
            </div>

            <div class="mb-3 d-none" id="createStudentGroup">
              <label class="form-label-glass">Select Student *</label>
              <select name="student_id" class="form-select form-select-glass">
                <option value="">-- Choose Student --</option>
                <?php foreach ($students as $s): ?>
                  <option value="<?= $s['id'] ?>"><?= sanitize($s['name']) ?> (<?= sanitize($s['student_id']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="mb-3 d-none" id="createCourseGroup">
              <label class="form-label-glass">Select Course *</label>
              <select name="course_id" class="form-select form-select-glass">
                <option value="">-- Choose Course --</option>
                <?php foreach ($courses as $c): ?>
                  <option value="<?= $c['id'] ?>"><?= sanitize($c['course_code']) ?> - <?= sanitize($c['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="mb-3">
              <label class="form-label-glass">Notification Type *</label>
              <select name="type" class="form-select form-select-glass">
                <option value="announcement">Announcement</option>
                <option value="assignment">Assignment</option>
                <option value="quiz">Quiz</option>
                <option value="lecture">Lecture</option>
                <option value="alert">General Alert</option>
              </select>
            </div>

            <div class="mb-3">
              <label class="form-label-glass">Title *</label>
              <input type="text" name="title" id="alertTitle" class="form-control form-control-glass" placeholder="e.g., Live Class Starting / New Assignment" required>
            </div>

            <div class="mb-4">
              <label class="form-label-glass">Description / Message *</label>
              <textarea name="message" id="alertMsg" class="form-control form-control-glass" rows="4" placeholder="Enter detailed notification message..." required></textarea>
            </div>

            <button type="submit" name="send_notification" class="btn-primary-glow w-100 justify-content-center mb-2">
              <i class="bi bi-bell-fill me-1"></i> Publish Notification
            </button>
          </form>
        </div>

        <div class="glass-card">
          <h5 class="section-title mb-3"><i class="bi bi-whatsapp text-success me-2"></i> WhatsApp Student Directory</h5>
          <div class="table-responsive" style="max-height: 280px; overflow-y: auto;">
            <table class="glass-table">
              <thead>
                <tr>
                  <th>Student</th>
                  <th>WhatsApp</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($students as $s): ?>
                  <?php 
                    $phone = !empty($s['phone']) ? preg_replace('/[^0-9]/', '', $s['phone']) : '';
                    if (strlen($phone) == 10) $phone = '91' . $phone;
                    $waText = urlencode("Hello " . $s['name'] . ", Important update from EduLearn LMS: Please check your portal for live lectures and upcoming quizzes!");
                  ?>
                  <tr>
                    <td>
                      <div class="fw-bold small"><?= sanitize($s['name']) ?></div>
                      <small class="text-secondary"><?= sanitize($s['student_id']) ?></small>
                    </td>
                    <td>
                      <?php if (!empty($phone)): ?>
                        <a href="https://api.whatsapp.com/send?phone=<?= $phone ?>&text=<?= $waText ?>" target="_blank" class="btn btn-sm btn-success rounded-pill px-2 py-1" style="font-size:11px;">
                          <i class="bi bi-whatsapp me-1"></i> Send
                        </a>
                      <?php else: ?>
                        <span class="badge badge-glass badge-orange" style="font-size:10px;">No Phone</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- MANAGE SENT NOTIFICATIONS -->
      <div class="col-lg-7">
        <div class="glass-card">
          <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h5 class="section-title mb-0"><i class="bi bi-clock-history text-accent"></i> Manage Notifications (<?= count($notifications) ?>)</h5>
            <input type="text" id="adminNotifSearch" onkeyup="filterTable('adminNotifSearch', 'adminNotifTable')" class="form-control form-control-glass" style="max-width:240px;" placeholder="Search notifications...">
          </div>
          <div class="table-responsive">
            <table class="glass-table" id="adminNotifTable">
              <thead>
                <tr>
                  <th>Audience &amp; Type</th>
                  <th>Title &amp; Message</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($notifications)): ?>
                  <tr><td colspan="3" class="text-center py-4 text-secondary">No notifications created yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($notifications as $n): ?>
                    <?php
                      $meta = getNotificationMeta($n['type'] ?? 'info');
                      $tType = $n['target_type'] ?? ($n['student_id'] ? 'student' : 'all');
                      $waMsg = urlencode("*EduLearn Alert: " . $n['title'] . "*\n" . $n['message']);
                    ?>
                    <tr>
                      <td style="min-width: 150px;">
                        <?php if ($tType === 'student' && $n['student_name']): ?>
                          <span class="badge badge-glass badge-purple mb-1"><i class="bi bi-person me-1"></i><?= sanitize($n['student_name']) ?></span>
                        <?php elseif ($tType === 'course' && $n['course_code']): ?>
                          <span class="badge badge-glass badge-orange mb-1"><i class="bi bi-book me-1"></i><?= sanitize($n['course_code']) ?></span>
                        <?php else: ?>
                          <span class="badge badge-glass badge-blue mb-1"><i class="bi bi-people me-1"></i>All Students</span>
                        <?php endif; ?>
                        <div>
                          <span class="badge badge-glass <?= $meta['badge'] ?>" style="font-size: 10px;">
                            <i class="bi <?= $meta['icon'] ?> me-1"></i><?= $meta['label'] ?>
                          </span>
                        </div>
                        <small class="text-secondary d-block mt-1" style="font-size: 11px;">
                          Reads: <?= (int)$n['read_count'] ?> &bull; <?= formatDate($n['created_at']) ?>
                        </small>
                      </td>
                      <td>
                        <div class="fw-bold"><?= sanitize($n['title']) ?></div>
                        <small class="text-secondary d-block"><?= sanitize($n['message']) ?></small>
                      </td>
                      <td style="min-width: 120px;">
                        <div class="d-flex gap-1 flex-wrap">
                          <button type="button"
                                  class="btn-glass btn-sm text-primary"
                                  title="Edit Notification"
                                  onclick='openEditNotifModal(<?= json_encode([
                                    "id" => (int)$n["id"],
                                    "title" => $n["title"],
                                    "message" => $n["message"],
                                    "type" => $n["type"],
                                    "target_type" => $tType,
                                    "student_id" => $n["student_id"] ? (int)$n["student_id"] : "",
                                    "course_id" => $n["course_id"] ? (int)$n["course_id"] : ""
                                  ]) ?>)'>
                            <i class="bi bi-pencil-square"></i>
                          </button>
                          <button type="button"
                                  class="btn-glass btn-sm text-danger"
                                  title="Delete Notification"
                                  onclick="openDeleteAdminNotifModal(<?= (int)$n['id'] ?>)">
                            <i class="bi bi-trash"></i>
                          </button>
                          <a href="https://api.whatsapp.com/send?text=<?= $waMsg ?>" target="_blank" class="btn-glass btn-sm text-success" title="Share on WhatsApp">
                            <i class="bi bi-whatsapp"></i>
                          </a>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Edit Notification Modal -->
<div class="modal fade modal-glass" id="editNotificationModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Notification</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="">
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <input type="hidden" name="nid" id="editNotifId">

          <div class="mb-3">
            <label class="form-label-glass">Target Audience *</label>
            <select name="target_type" id="editTargetType" class="form-select form-select-glass" onchange="toggleTargetSelectors('edit')">
              <option value="all">All Active Students (Broadcast)</option>
              <option value="student">Specific Student</option>
              <option value="course">Students Enrolled in a Course</option>
            </select>
          </div>

          <div class="mb-3 d-none" id="editStudentGroup">
            <label class="form-label-glass">Select Student *</label>
            <select name="student_id" id="editStudentId" class="form-select form-select-glass">
              <option value="">-- Choose Student --</option>
              <?php foreach ($students as $s): ?>
                <option value="<?= $s['id'] ?>"><?= sanitize($s['name']) ?> (<?= sanitize($s['student_id']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3 d-none" id="editCourseGroup">
            <label class="form-label-glass">Select Course *</label>
            <select name="course_id" id="editCourseId" class="form-select form-select-glass">
              <option value="">-- Choose Course --</option>
              <?php foreach ($courses as $c): ?>
                <option value="<?= $c['id'] ?>"><?= sanitize($c['course_code']) ?> - <?= sanitize($c['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label-glass">Notification Type *</label>
            <select name="type" id="editNotifType" class="form-select form-select-glass">
              <option value="announcement">Announcement</option>
              <option value="assignment">Assignment</option>
              <option value="quiz">Quiz</option>
              <option value="lecture">Lecture</option>
              <option value="alert">General Alert</option>
              <option value="info">Info</option>
              <option value="success">Success</option>
              <option value="warning">Warning</option>
              <option value="danger">Urgent</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label-glass">Title *</label>
            <input type="text" name="title" id="editNotifTitle" class="form-control form-control-glass" required>
          </div>

          <div class="mb-2">
            <label class="form-label-glass">Message *</label>
            <textarea name="message" id="editNotifMessage" class="form-control form-control-glass" rows="4" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-glass" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="edit_notification" class="btn-primary-glow">
            <i class="bi bi-save me-1"></i> Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Delete Admin Notification Modal -->
<div class="modal fade modal-glass" id="deleteAdminNotifModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold"><i class="bi bi-trash3-fill text-danger me-2"></i>Delete Notification</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="">
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <input type="hidden" name="nid" id="deleteAdminNotifId">
          <p class="small mb-0">Are you sure you want to delete this notification globally for all recipients?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-glass btn-sm" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="delete_notification" class="btn btn-danger btn-sm px-3">
            <i class="bi bi-trash3 me-1"></i> Delete Globally
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
<script>
function toggleTargetSelectors(prefix) {
  const typeEl = document.getElementById(prefix + 'TargetType');
  const stuGroup = document.getElementById(prefix + 'StudentGroup');
  const crsGroup = document.getElementById(prefix + 'CourseGroup');
  if (!typeEl || !stuGroup || !crsGroup) return;

  const val = typeEl.value;
  stuGroup.classList.toggle('d-none', val !== 'student');
  crsGroup.classList.toggle('d-none', val !== 'course');
}

function openEditNotifModal(n) {
  document.getElementById('editNotifId').value = n.id;
  document.getElementById('editNotifTitle').value = n.title;
  document.getElementById('editNotifMessage').value = n.message;
  document.getElementById('editNotifType').value = n.type || 'announcement';
  document.getElementById('editTargetType').value = n.target_type || 'all';
  document.getElementById('editStudentId').value = n.student_id || '';
  document.getElementById('editCourseId').value = n.course_id || '';
  toggleTargetSelectors('edit');

  const modalEl = document.getElementById('editNotificationModal');
  if (modalEl && typeof bootstrap !== 'undefined') {
    if (modalEl.parentElement !== document.body) document.body.appendChild(modalEl);
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  }
}

function openDeleteAdminNotifModal(id) {
  document.getElementById('deleteAdminNotifId').value = id;
  const modalEl = document.getElementById('deleteAdminNotifModal');
  if (modalEl && typeof bootstrap !== 'undefined') {
    if (modalEl.parentElement !== document.body) document.body.appendChild(modalEl);
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  }
}
</script>
</body>
</html>
