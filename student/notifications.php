<?php
require_once '../includes/session-check.php';

$studentId = (int)$_SESSION['student_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all'])) {
    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE student_id = ? OR student_id IS NULL');
    $stmt->execute([$studentId]);
    redirect(BASE_URL . '/student/notifications.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_one'])) {
    $notifId = (int)$_POST['mark_one'];
    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND (student_id = ? OR student_id IS NULL)');
    $stmt->execute([$notifId, $studentId]);
    redirect(BASE_URL . '/student/notifications.php');
}

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE (student_id = ? OR student_id IS NULL) ORDER BY created_at DESC');
$stmt->execute([$studentId]);
$notifications = $stmt->fetchAll();

$unreadNotifs = 0;
foreach ($notifications as $n) {
    if (!$n['is_read']) $unreadNotifs++;
}

function timeAgo($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff/60) . ' min ago';
    if ($diff < 86400) return floor($diff/3600) . ' hr ago';
    return floor($diff/86400) . ' days ago';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Notifications - EduLearn</title>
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
      <span class="page-title"><i class="bi bi-bell-fill text-primary me-2"></i>Notifications</span>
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
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
      <div class="d-flex align-items-center gap-2">
        <h5 class="section-title mb-0"><i class="bi bi-bell-fill text-accent"></i> System Alerts &amp; Updates</h5>
        <span class="badge badge-glass <?= $unreadNotifs > 0 ? 'badge-red' : 'badge-green' ?>">
          <?= $unreadNotifs ?> Unread / <?= count($notifications) ?> Total
        </span>
      </div>
      <?php if ($unreadNotifs > 0): ?>
        <form method="POST" action="">
          <button type="submit" name="mark_all" class="btn-glass btn-sm"><i class="bi bi-check-all me-1"></i> Mark All as Read</button>
        </form>
      <?php endif; ?>
    </div>

    <div class="d-flex flex-column gap-3">
      <?php if (empty($notifications)): ?>
        <div class="glass-card text-center py-5">
          <i class="bi bi-bell-slash text-secondary" style="font-size: 40px;"></i>
          <p class="text-secondary mt-2 mb-0">No notifications found.</p>
        </div>
      <?php else: ?>
        <?php foreach ($notifications as $n): ?>
          <div class="notification-item <?= !$n['is_read'] ? 'unread' : '' ?>" data-mark-read="<?= $n['id'] ?>">
            <div class="notification-icon bg-opacity-10 
              <?= $n['type'] == 'success' ? 'text-green bg-green' : ($n['type'] == 'warning' ? 'text-orange bg-orange' : ($n['type'] == 'danger' ? 'text-red bg-red' : 'text-blue bg-blue')) ?>">
              <i class="bi <?= $n['type'] == 'success' ? 'bi-check-circle' : ($n['type'] == 'warning' ? 'bi-exclamation-triangle' : ($n['type'] == 'danger' ? 'bi-x-circle' : 'bi-info-circle')) ?>"></i>
            </div>
            <div class="flex-grow-1">
              <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                <h6 class="fw-bold mb-0" style="font-size:15px;">
                  <?= sanitize($n['title']) ?>
                  <?php if (!$n['is_read']): ?>
                    <span class="badge badge-glass badge-blue ms-1" style="font-size: 10px;">NEW</span>
                  <?php endif; ?>
                </h6>
                <small class="text-secondary">
                  <i class="bi bi-clock me-1"></i><?= formatDateTime($n['created_at']) ?> (<?= timeAgo($n['created_at']) ?>)
                </small>
              </div>
              <div class="d-flex justify-content-between align-items-end flex-wrap gap-2">
                <p class="text-secondary small mb-0"><?= sanitize($n['message']) ?></p>
                <?php if (!$n['is_read']): ?>
                  <form method="POST" action="" class="m-0">
                    <input type="hidden" name="mark_one" value="<?= $n['id'] ?>">
                    <button type="submit" class="btn-glass btn-sm py-0 px-2" style="font-size: 11px;">
                      <i class="bi bi-check2 me-1"></i>Mark Read
                    </button>
                  </form>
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
