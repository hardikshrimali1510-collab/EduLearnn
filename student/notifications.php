<?php
require_once '../includes/session-check.php';

$studentId = (int)$_SESSION['student_id'];
$csrfToken = getCsrfToken();

// Non-JS POST fallbacks
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    if (isset($_POST['mark_all'])) {
        $visible = fetchStudentNotifications($pdo, $studentId);
        $stmtIns = $pdo->prepare('INSERT IGNORE INTO notification_reads (student_id, notification_id) VALUES (?, ?)');
        foreach ($visible as $v) {
            if (empty($v['is_read'])) {
                $stmtIns->execute([$studentId, (int)$v['id']]);
            }
        }
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE student_id = ?')->execute([$studentId]);
        redirect(BASE_URL . '/student/notifications.php');
    }

    if (isset($_POST['mark_one'])) {
        $notifId = (int)$_POST['mark_one'];
        $pdo->prepare('INSERT IGNORE INTO notification_reads (student_id, notification_id) VALUES (?, ?)')->execute([$studentId, $notifId]);
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND student_id = ?')->execute([$notifId, $studentId]);
        redirect(BASE_URL . '/student/notifications.php');
    }
}

$notifications = fetchStudentNotifications($pdo, $studentId);

$unreadNotifs = 0;
foreach ($notifications as $n) {
    if (empty($n['is_read'])) $unreadNotifs++;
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
  <style>
    .notif-card-unread {
      border-left: 4px solid var(--primary) !important;
      background: #eff6ff !important;
    }
    .notif-card-read {
      opacity: 0.85;
    }
    [data-theme="dark"] .notif-card-unread {
      background: rgba(37, 99, 235, 0.14) !important;
      border-color: rgba(96, 165, 250, 0.35) !important;
      border-left: 4px solid #3b82f6 !important;
    }
    .btn-mark-read-green {
      border: 1px solid rgba(5, 150, 105, 0.35);
      background: rgba(5, 150, 105, 0.1);
      color: #059669;
      font-size: 12px;
      font-weight: 600;
      padding: 4px 10px;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.18s ease;
    }
    .btn-mark-read-green:hover {
      background: #059669;
      color: #ffffff;
    }
    .btn-delete-notif-red {
      border: 1px solid rgba(220, 38, 38, 0.3);
      background: rgba(220, 38, 38, 0.08);
      color: #dc2626;
      font-size: 12px;
      font-weight: 600;
      padding: 4px 9px;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.18s ease;
    }
    .btn-delete-notif-red:hover {
      background: #dc2626;
      color: #ffffff;
    }
    [data-theme="dark"] .btn-mark-read-green {
      color: #6ee7b7;
      border-color: rgba(110, 231, 183, 0.35);
      background: rgba(16, 185, 129, 0.15);
    }
    [data-theme="dark"] .btn-mark-read-green:hover {
      background: #059669;
      color: #ffffff;
    }
    [data-theme="dark"] .btn-delete-notif-red {
      color: #fca5a5;
      border-color: rgba(248, 113, 113, 0.35);
      background: rgba(239, 68, 68, 0.15);
    }
    [data-theme="dark"] .btn-delete-notif-red:hover {
      background: #dc2626;
      color: #ffffff;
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
      <span class="page-title"><i class="bi bi-bell-fill text-primary me-2"></i>Notifications</span>
    </div>
    <div class="navbar-actions">
      <button type="button" class="navbar-icon-btn theme-toggle-btn" id="themeToggleBtn" aria-label="Toggle theme" title="Switch to Dark Mode" onclick="toggleAppTheme()">
        <i class="bi bi-moon-stars-fill theme-icon-moon"></i>
        <i class="bi bi-sun-fill theme-icon-sun d-none"></i>
      </button>
      <a href="notifications.php" class="navbar-icon-btn">
        <i class="bi bi-bell"></i>
        <?php if ($unreadNotifs > 0): ?><span class="notification-dot" id="topNavNotifDot"></span><?php endif; ?>
      </a>
      <a href="profile.php" class="navbar-icon-btn"><i class="bi bi-person"></i></a>
    </div>
  </div>

  <div class="page-content">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <h5 class="section-title mb-0"><i class="bi bi-bell-fill text-accent"></i> System Alerts &amp; Updates</h5>
        <span class="badge badge-glass <?= $unreadNotifs > 0 ? 'badge-red' : 'badge-green' ?>" id="notifSummaryBadge">
          <span id="unreadNum"><?= $unreadNotifs ?></span> Unread / <span id="totalNum"><?= count($notifications) ?></span> Total
        </span>
      </div>
      <div class="d-flex align-items-center gap-2">
        <button type="button"
                id="markAllReadBtn"
                class="btn-primary-glow btn-sm <?= $unreadNotifs === 0 ? 'd-none' : '' ?>"
                onclick="markAllNotificationsRead()">
          <i class="bi bi-check-all me-1"></i> Mark All as Read
        </button>
      </div>
    </div>

    <div id="notifFeedback"></div>

    <div class="d-flex flex-column gap-3" id="notificationsContainer">
      <?php if (empty($notifications)): ?>
        <div class="glass-card text-center py-5" id="emptyNotifState">
          <i class="bi bi-bell-slash text-secondary" style="font-size: 40px;"></i>
          <p class="text-secondary mt-2 mb-0">No notifications found.</p>
        </div>
      <?php else: ?>
        <?php foreach ($notifications as $n): ?>
          <?php
            $meta = getNotificationMeta($n['type'] ?? 'info');
            $isUnread = empty($n['is_read']);
          ?>
          <div class="notification-item <?= $isUnread ? 'unread notif-card-unread' : 'notif-card-read' ?>" id="notifCard_<?= $n['id'] ?>">
            <div class="notification-icon bg-opacity-10 <?= $meta['iconClass'] ?>">
              <i class="bi <?= $meta['icon'] ?>"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
              <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                <div class="d-flex align-items-center flex-wrap gap-2">
                  <h6 class="fw-bold mb-0" style="font-size:15px;"><?= sanitize($n['title']) ?></h6>
                  <span class="badge badge-glass <?= $meta['badge'] ?>" style="font-size: 10px;"><?= $meta['label'] ?></span>
                  <?php if (!empty($n['course_code'])): ?>
                    <span class="badge badge-glass badge-purple" style="font-size: 10px;"><?= sanitize($n['course_code']) ?></span>
                  <?php endif; ?>
                  <?php if ($isUnread): ?>
                    <span class="badge badge-glass badge-blue notif-new-badge" style="font-size: 10px;">Unread</span>
                  <?php endif; ?>
                </div>
                <small class="text-secondary">
                  <i class="bi bi-clock me-1"></i><?= formatDateTime($n['created_at']) ?> (<?= timeAgo($n['created_at']) ?>)
                </small>
              </div>
              <p class="text-secondary small mb-2"><?= sanitize($n['message']) ?></p>
              <div class="d-flex justify-content-end align-items-center gap-2">
                <span class="notif-read-slot">
                  <?php if ($isUnread): ?>
                    <button type="button" class="btn-mark-read-green" onclick="markSingleNotifRead(<?= (int)$n['id'] ?>, this)">
                      <i class="bi bi-check2-circle me-1"></i>Mark as Read
                    </button>
                  <?php else: ?>
                    <span class="small text-success fw-semibold" style="font-size:12px;"><i class="bi bi-check2-all me-1"></i>Read</span>
                  <?php endif; ?>
                </span>
                <button type="button" class="btn-delete-notif-red" onclick="openDeleteModal(<?= (int)$n['id'] ?>)" title="Delete Notification">
                  <i class="bi bi-trash3 me-1"></i>Delete
                </button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade modal-glass" id="deleteStudentNotifModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold"><i class="bi bi-trash3-fill text-danger me-2"></i>Delete Notification</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="small mb-0">Are you sure you want to delete this notification? This only removes it from your panel.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-glass btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger btn-sm px-3" id="confirmStudentDeleteBtn" onclick="confirmDeleteStudentNotif()">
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
const NOTIF_CSRF = <?= json_encode($csrfToken) ?>;
let pendingDeleteId = null;

function syncNotifCounters(unreadCount, totalDelta = 0) {
  const unreadEl = document.getElementById('unreadNum');
  const totalEl = document.getElementById('totalNum');
  const badgeEl = document.getElementById('notifSummaryBadge');
  const markAllBtn = document.getElementById('markAllReadBtn');

  if (unreadEl && typeof unreadCount === 'number') {
    unreadEl.textContent = unreadCount;
  }
  if (totalEl && totalDelta !== 0) {
    totalEl.textContent = Math.max(0, (parseInt(totalEl.textContent, 10) || 0) + totalDelta);
  }
  if (badgeEl && typeof unreadCount === 'number') {
    badgeEl.className = 'badge badge-glass ' + (unreadCount > 0 ? 'badge-red' : 'badge-green');
  }
  if (markAllBtn && typeof unreadCount === 'number') {
    markAllBtn.classList.toggle('d-none', unreadCount <= 0);
  }
  if (unreadCount <= 0) {
    document.querySelectorAll('.notification-dot').forEach(d => d.remove());
  }
}

async function markSingleNotifRead(id, btn) {
  if (btn) btn.disabled = true;
  try {
    const res = await fetch('../api/notifications.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'mark_read', id, csrf_token: NOTIF_CSRF })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.message || 'Failed');

    const card = document.getElementById('notifCard_' + id);
    if (card) {
      card.classList.remove('unread', 'notif-card-unread');
      card.classList.add('notif-card-read');
      card.querySelectorAll('.notif-new-badge').forEach(b => b.remove());
      const slot = card.querySelector('.notif-read-slot');
      if (slot) {
        slot.innerHTML = '<span class="small text-success fw-semibold" style="font-size:12px;"><i class="bi bi-check2-all me-1"></i>Read</span>';
      }
    }
    syncNotifCounters(data.unread_count);
  } catch (err) {
    console.error(err);
    if (btn) btn.disabled = false;
  }
}

async function markAllNotificationsRead() {
  const btn = document.getElementById('markAllReadBtn');
  if (btn) btn.disabled = true;
  try {
    const res = await fetch('../api/notifications.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'mark_all', csrf_token: NOTIF_CSRF })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.message || 'Failed');

    document.querySelectorAll('#notificationsContainer .notification-item').forEach(card => {
      card.classList.remove('unread', 'notif-card-unread');
      card.classList.add('notif-card-read');
      card.querySelectorAll('.notif-new-badge').forEach(b => b.remove());
      const slot = card.querySelector('.notif-read-slot');
      if (slot) {
        slot.innerHTML = '<span class="small text-success fw-semibold" style="font-size:12px;"><i class="bi bi-check2-all me-1"></i>Read</span>';
      }
    });
    syncNotifCounters(0);
  } catch (err) {
    console.error(err);
    if (btn) btn.disabled = false;
  }
}

function openDeleteModal(id) {
  pendingDeleteId = id;
  const modalEl = document.getElementById('deleteStudentNotifModal');
  if (modalEl && typeof bootstrap !== 'undefined') {
    if (modalEl.parentElement !== document.body) document.body.appendChild(modalEl);
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  }
}

async function confirmDeleteStudentNotif() {
  if (!pendingDeleteId) return;
  const id = pendingDeleteId;
  const btn = document.getElementById('confirmStudentDeleteBtn');
  if (btn) btn.disabled = true;
  try {
    const res = await fetch('../api/notifications.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'delete', id, csrf_token: NOTIF_CSRF })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.message || 'Delete failed');

    const card = document.getElementById('notifCard_' + id);
    if (card) card.remove();

    syncNotifCounters(data.unread_count, -1);

    const container = document.getElementById('notificationsContainer');
    if (container && container.querySelectorAll('.notification-item').length === 0) {
      container.innerHTML = '<div class="glass-card text-center py-5" id="emptyNotifState"><i class="bi bi-bell-slash text-secondary" style="font-size: 40px;"></i><p class="text-secondary mt-2 mb-0">No notifications found.</p></div>';
    }

    const modalEl = document.getElementById('deleteStudentNotifModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
      bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    }
  } catch (err) {
    console.error(err);
  } finally {
    pendingDeleteId = null;
    if (btn) btn.disabled = false;
  }
}
</script>
</body>
</html>
