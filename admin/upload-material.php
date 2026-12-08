<?php
require_once '../includes/admin-session-check.php';

$successMsg = '';
$errorMsg = '';

// Handle upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_material'])) {
    $courseId = (int)$_POST['course_id'];
    $title = sanitize($_POST['title']);
    $desc = sanitize($_POST['description']);

    if (isset($_FILES['material_file']) && $_FILES['material_file']['error'] === 0) {
        $allowedTypes = ['pdf','doc','docx','ppt','pptx','mp4','avi','zip','rar','txt'];
        $ext = strtolower(pathinfo($_FILES['material_file']['name'], PATHINFO_EXTENSION));
        $size = $_FILES['material_file']['size'];

        if (in_array($ext, $allowedTypes)) {
            $fileName = 'mat_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['material_file']['tmp_name'], UPLOAD_PATH . 'materials/' . $fileName)) {
                $stmt = $pdo->prepare('INSERT INTO materials (course_id, title, description, file_name, file_type, file_size, uploaded_by) VALUES (?,?,?,?,?,?,?)');
                $stmt->execute([$courseId, $title, $desc, $fileName, $ext, $size, $_SESSION['admin_id']]);

                // Broadcast notification
                $cStmt = $pdo->prepare('SELECT title, course_code FROM courses WHERE id = ?');
                $cStmt->execute([$courseId]);
                $c = $cStmt->fetch();

                $notifTitle = "📚 New Study Resource: " . $title;
                $notifMsg = "New {$ext} resource added to {$c['title']} ({$c['course_code']}). Available now in Study Materials!";
                $stmtN = $pdo->prepare('INSERT INTO notifications (student_id, title, message, type) VALUES (NULL, ?, ?, "info")');
                $stmtN->execute([$notifTitle, $notifMsg]);

                $successMsg = 'Material uploaded and students notified successfully!';
            } else {
                $errorMsg = 'Failed to save uploaded file.';
            }
        } else {
            $errorMsg = 'Invalid file type.';
        }
    } else {
        $errorMsg = 'Please select a file to upload.';
    }
}

// Handle delete
if (isset($_GET['delete']) && isset($_GET['mid'])) {
    $stmt = $pdo->prepare('DELETE FROM materials WHERE id = ?');
    $stmt->execute([(int)$_GET['mid']]);
    redirect(BASE_URL . '/admin/upload-material.php');
}

$courses = $pdo->query('SELECT id, title FROM courses WHERE status = "active"')->fetchAll();
$materials = $pdo->query('SELECT m.*, c.title as course_title FROM materials m JOIN courses c ON m.course_id = c.id ORDER BY m.created_at DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Upload Materials - EduLearn Admin</title>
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
      <span class="page-title">Study Material Upload</span>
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

    <div class="row g-4">
      <div class="col-lg-5">
        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-cloud-arrow-up-fill text-accent"></i> Upload Study Material</h5>
          <form method="POST" action="" enctype="multipart/form-data">
            <div class="mb-3">
              <label class="form-label-glass">Select Course *</label>
              <select name="course_id" class="form-select form-select-glass" required>
                <?php foreach ($courses as $c): ?>
                  <option value="<?= $c['id'] ?>"><?= sanitize($c['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Document Title *</label>
              <input type="text" name="title" class="form-control form-control-glass" placeholder="Lecture 1 Notes - PDF" required>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Description</label>
              <textarea name="description" class="form-control form-control-glass" rows="3" placeholder="Brief summary..."></textarea>
            </div>
            <div class="mb-4">
              <label class="form-label-glass">File *</label>
              <input type="file" name="material_file" class="form-control form-control-glass" required>
            </div>
            <button type="submit" name="upload_material" class="btn-primary-glow w-100 justify-content-center">
              <i class="bi bi-upload"></i> Upload File Now
            </button>
          </form>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="glass-card">
          <h5 class="section-title mb-4"><i class="bi bi-files text-accent"></i> Uploaded Documents</h5>
          <div class="table-responsive">
            <table class="glass-table">
              <thead>
                <tr>
                  <th>Title</th>
                  <th>Course</th>
                  <th>Type</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($materials as $m): ?>
                  <tr>
                    <td class="fw-bold"><?= sanitize($m['title']) ?></td>
                    <td><?= sanitize($m['course_title']) ?></td>
                    <td><span class="badge badge-glass badge-blue"><?= strtoupper($m['file_type']) ?></span></td>
                    <td>
                      <a href="javascript:void(0)" onclick="confirmDelete('upload-material.php?delete=1&mid=<?= $m['id'] ?>', 'Delete this file?')" class="btn-glass btn-sm text-danger">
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
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
