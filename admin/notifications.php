<?php
require_once '../includes/admin-session-check.php';

$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_notification'])) {
    $title = sanitize($_POST['title']);
    $message = sanitize($_POST['message']);
    $type = sanitize($_POST['type']);
    $targetStudent = !empty($_POST['student_id']) ? (int)$_POST['student_id'] : null;

    $stmt = $pdo->prepare('INSERT INTO notifications (student_id, title, message, type) VALUES (?,?,?,?)');
    $stmt->execute([$targetStudent, $title, $message, $type]);
    $successMsg = 'Broadcast notification created!';
}

// Delete notification
if (isset($_GET['delete']) && isset($_GET['nid'])) {
    $stmt = $pdo->prepare('DELETE FROM notifications WHERE id = ?');
    $stmt->execute([(int)$_GET['nid']]);
    redirect(BASE_URL . '/admin/notifications.php');
}

$students = $pdo->query('SELECT id, name, student_id, phone FROM students WHERE status = "active" ORDER BY name')->fetchAll();
$notifications = $pdo->query('SELECT n.*, s.name as student_name, s.phone as student_phone FROM notifications n LEFT JOIN students s ON n.student_id = s.id ORDER BY n.created_at DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Send Notifications & WhatsApp Alert - EduLearn Admin</title>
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
      <span class="page-title"><i class="bi bi-whatsapp text-success me-2"></i>Notifications & WhatsApp Broadcast</span>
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

    <div class="glass-card mb-4" style="background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 1px solid #bbf7d0;">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
          <h4 class="fw-bold mb-1" style="color: #166534;"><i class="bi bi-whatsapp text-success me-2"></i> WhatsApp Instant Alert System</h4>
          <p class="mb-0 text-secondary">Send announcements, live class links, and quiz notifications directly to student WhatsApp numbers!</p>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-5">
        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-send-fill text-accent"></i> Create Notification Alert</h5>
          <form method="POST" action="">
            <div class="mb-3">
              <label class="form-label-glass">Target Audience</label>
              <select name="student_id" class="form-select form-select-glass">
                <option value="">All Active Students (Broadcast)</option>
                <?php foreach ($students as $s): ?>
                  <option value="<?= $s['id'] ?>"><?= sanitize($s['name']) ?> (<?= $s['student_id'] ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Alert Title *</label>
              <input type="text" name="title" id="alertTitle" class="form-control form-control-glass" placeholder="Live Class Starting Now / Quiz Alert" required>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Type</label>
              <select name="type" class="form-select form-select-glass">
                <option value="info">Info (Blue)</option>
                <option value="success">Success (Green)</option>
                <option value="warning">Warning (Yellow)</option>
                <option value="danger">Danger (Red)</option>
              </select>
            </div>
            <div class="mb-4">
              <label class="form-label-glass">Message Body *</label>
              <textarea name="message" id="alertMsg" class="form-control form-control-glass" rows="4" placeholder="Enter message details..." required></textarea>
            </div>
            <button type="submit" name="send_notification" class="btn-primary-glow w-100 justify-content-center mb-2">
              <i class="bi bi-bell-fill me-1"></i> Send System Notification
            </button>
          </form>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="glass-card mb-4">
          <h5 class="section-title mb-4"><i class="bi bi-whatsapp text-success me-2"></i> WhatsApp Student Directory</h5>
          <div class="table-responsive">
            <table class="glass-table">
              <thead>
                <tr>
                  <th>Student Name</th>
                  <th>Phone Number</th>
                  <th>WhatsApp Quick Alert</th>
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
                    <td class="fw-bold"><?= sanitize($s['name']) ?> (<?= $s['student_id'] ?>)</td>
                    <td><?= sanitize($s['phone'] ?? 'N/A') ?></td>
                    <td>
                      <?php if (!empty($phone)): ?>
                        <a href="https://api.whatsapp.com/send?phone=<?= $phone ?>&text=<?= $waText ?>" target="_blank" class="btn btn-sm btn-success rounded-pill px-3">
                          <i class="bi bi-whatsapp me-1"></i> Send WhatsApp
                        </a>
                      <?php else: ?>
                        <span class="badge badge-glass badge-orange">No Phone</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-clock-history text-accent"></i> Sent Alerts History</h5>
          <div class="table-responsive">
            <table class="glass-table">
              <thead>
                <tr>
                  <th>Target</th>
                  <th>Title & Message</th>
                  <th>WhatsApp Broadcast</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($notifications as $n): ?>
                  <?php 
                    $waMsg = urlencode("*EduLearn Alert: " . $n['title'] . "*\n" . $n['message']);
                  ?>
                  <tr>
                    <td><?= $n['student_name'] ? sanitize($n['student_name']) : '<span class="badge badge-glass badge-blue">All Students</span>' ?></td>
                    <td>
                      <div class="fw-bold"><?= sanitize($n['title']) ?></div>
                      <small class="text-secondary"><?= sanitize($n['message']) ?></small>
                    </td>
                    <td>
                      <a href="https://api.whatsapp.com/send?text=<?= $waMsg ?>" target="_blank" class="btn-glass btn-sm text-success" title="Broadcast on WhatsApp">
                        <i class="bi bi-whatsapp me-1"></i> Share
                      </a>
                    </td>
                    <td>
                      <a href="javascript:void(0)" onclick="confirmDelete('notifications.php?delete=1&nid=<?= $n['id'] ?>', 'Delete notification?')" class="btn-glass btn-sm text-danger"><i class="bi bi-trash"></i></a>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
