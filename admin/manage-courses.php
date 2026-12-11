<?php
require_once '../includes/admin-session-check.php';

$successMsg = '';
$errorMsg = '';

// Handle add / edit course
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_course'])) {
        $code = sanitize($_POST['course_code']);
        $title = sanitize($_POST['title']);
        $desc = sanitize($_POST['description']);
        $instructor = sanitize($_POST['instructor']);
        $credits = (int)$_POST['credits'];
        $duration = sanitize($_POST['duration']);

        try {
            $stmt = $pdo->prepare('INSERT INTO courses (course_code, title, description, instructor, credits, duration) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$code, $title, $desc, $instructor, $credits, $duration]);
            $successMsg = 'Course created successfully!';
        } catch (PDOException $e) {
            $errorMsg = 'Failed to create course. Code might be duplicate.';
        }
    }
}

// Handle delete course
if (isset($_GET['delete']) && isset($_GET['cid'])) {
    $stmt = $pdo->prepare('DELETE FROM courses WHERE id = ?');
    $stmt->execute([(int)$_GET['cid']]);
    redirect(BASE_URL . '/admin/manage-courses.php');
}

$stmt = $pdo->query('
    SELECT c.*,
      (SELECT COUNT(DISTINCT e2.student_id)
       FROM enrollments e2
       JOIN students s2 ON e2.student_id = s2.id
       WHERE e2.course_id = c.id AND s2.status = "active" AND e2.status = "enrolled") as enrolled_count
    FROM courses c
    ORDER BY c.created_at DESC
');
$courses = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Courses - EduLearn Admin</title>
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
      <span class="page-title">Course Management</span>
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
    <?php if ($errorMsg): ?><div class="alert-glass error mb-4"><i class="bi bi-exclamation-triangle-fill"></i> <?= $errorMsg ?></div><?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
      <h5 class="section-title mb-0"><i class="bi bi-journal-bookmark-fill text-accent"></i> Course Directory</h5>
      <button class="btn-primary-glow" data-bs-toggle="modal" data-bs-target="#addCourseModal">
        <i class="bi bi-plus-circle"></i> Add New Course
      </button>
    </div>

    <div class="glass-card">
      <div class="table-responsive">
        <table class="glass-table">
          <thead>
            <tr>
              <th>Code</th>
              <th>Course Title</th>
              <th>Instructor</th>
              <th>Credits</th>
              <th>Duration</th>
              <th>Enrolled</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($courses as $c): ?>
              <tr>
                <td><span class="badge badge-glass badge-blue"><?= $c['course_code'] ?></span></td>
                <td class="fw-bold"><?= sanitize($c['title']) ?></td>
                <td><?= sanitize($c['instructor']) ?></td>
                <td><?= $c['credits'] ?></td>
                <td><?= sanitize($c['duration']) ?></td>
                <td><span class="badge badge-glass badge-green"><?= (int)$c['enrolled_count'] ?> <?= ((int)$c['enrolled_count'] === 1) ? 'Student' : 'Students' ?></span></td>
                <td>
                  <a href="javascript:void(0)" onclick="confirmDelete('manage-courses.php?delete=1&cid=<?= $c['id'] ?>', 'Delete course <?= sanitize($c['title']) ?>?')" class="btn-glass btn-sm text-danger">
                    <i class="bi bi-trash"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Add Course Modal -->
<div class="modal fade modal-glass" id="addCourseModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Create New Course</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="">
        <div class="modal-body">
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label-glass">Course Code *</label>
              <input type="text" name="course_code" class="form-control form-control-glass" placeholder="CS101" required>
            </div>
            <div class="col-md-6">
              <label class="form-label-glass">Credits</label>
              <input type="number" name="credits" class="form-control form-control-glass" value="3">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label-glass">Course Title *</label>
            <input type="text" name="title" class="form-control form-control-glass" placeholder="Introduction to Computer Science" required>
          </div>
          <div class="mb-3">
            <label class="form-label-glass">Instructor Name</label>
            <input type="text" name="instructor" class="form-control form-control-glass" placeholder="Dr. John Smith">
          </div>
          <div class="mb-3">
            <label class="form-label-glass">Duration</label>
            <input type="text" name="duration" class="form-control form-control-glass" placeholder="16 Weeks">
          </div>
          <div class="mb-3">
            <label class="form-label-glass">Description</label>
            <textarea name="description" class="form-control form-control-glass" rows="3"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-glass" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="add_course" class="btn-primary-glow">Save Course</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
