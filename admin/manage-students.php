<?php
require_once '../includes/admin-session-check.php';

// Handle toggle status
if (isset($_GET['toggle']) && isset($_GET['sid'])) {
    $stmt = $pdo->prepare('UPDATE students SET status = IF(status="active","inactive","active") WHERE id = ?');
    $stmt->execute([(int)$_GET['sid']]);
    redirect(BASE_URL . '/admin/manage-students.php');
}

// Handle delete student
if (isset($_GET['delete']) && isset($_GET['sid'])) {
    $stmt = $pdo->prepare('DELETE FROM students WHERE id = ?');
    $stmt->execute([(int)$_GET['sid']]);
    redirect(BASE_URL . '/admin/manage-students.php');
}

$search = isset($_GET['search']) ? '%' . $_GET['search'] . '%' : '%';
$stmt = $pdo->prepare('
    SELECT s.*,
      (SELECT COUNT(DISTINCT e.course_id)
       FROM enrollments e
       JOIN courses c ON e.course_id = c.id
       WHERE e.student_id = s.id AND e.status = "enrolled" AND c.status = "active") as enrolled_count
    FROM students s
    WHERE s.name LIKE ? OR s.email LIKE ? OR s.student_id LIKE ?
    ORDER BY s.created_at DESC
');
$stmt->execute([$search, $search, $search]);
$students = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Students - EduLearn Admin</title>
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
      <span class="page-title">Manage Students</span>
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
    <div class="glass-card mb-4">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <h5 class="section-title mb-0"><i class="bi bi-people-fill text-accent"></i> All Registered Students</h5>
        <form method="GET" action="" class="d-flex gap-2">
          <input type="text" name="search" class="form-control form-control-glass" placeholder="Search ID, name, email..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
          <button type="submit" class="btn-primary-glow"><i class="bi bi-search"></i></button>
        </form>
      </div>
    </div>

    <div class="glass-card">
      <div class="table-responsive">
        <table class="glass-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Student</th>
              <th>Contact</th>
              <th>Enrolled</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($students)): ?>
              <tr><td colspan="6" class="text-center py-4 text-secondary">No student records found.</td></tr>
            <?php else: ?>
              <?php foreach ($students as $s): ?>
                <tr>
                  <td><span class="badge badge-glass badge-blue"><?= $s['student_id'] ?></span></td>
                  <td>
                    <div class="fw-bold"><?= sanitize($s['name']) ?></div>
                    <small class="text-secondary"><?= sanitize($s['gender'] ?? 'N/A') ?></small>
                  </td>
                  <td>
                    <div><?= sanitize($s['email']) ?></div>
                    <small class="text-secondary"><?= sanitize($s['phone'] ?? 'N/A') ?></small>
                  </td>
                  <td><span class="badge badge-glass badge-purple"><?= $s['enrolled_count'] ?> Courses</span></td>
                  <td>
                    <?php if ($s['status'] === 'active'): ?>
                      <span class="badge badge-glass badge-green">Active</span>
                    <?php else: ?>
                      <span class="badge badge-glass badge-red">Inactive</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="d-flex gap-2">
                      <a href="manage-students.php?toggle=1&sid=<?= $s['id'] ?>" class="btn-glass btn-sm" title="Toggle Status">
                        <i class="bi bi-power"></i>
                      </a>
                      <a href="javascript:void(0)" onclick="confirmDelete('manage-students.php?delete=1&sid=<?= $s['id'] ?>', 'Delete student <?= sanitize($s['name']) ?>?')" class="btn-glass btn-sm text-danger" title="Delete Student">
                        <i class="bi bi-trash"></i>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
