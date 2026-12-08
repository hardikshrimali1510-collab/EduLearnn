<?php
require_once '../includes/session-check.php';

// Get enrolled courses for dropdown filter
$stmt = $pdo->prepare('SELECT c.id, c.title FROM courses c JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = ? ORDER BY c.title');
$stmt->execute([$_SESSION['student_id']]);
$myCourses = $stmt->fetchAll();

$courseFilter = isset($_GET['course']) ? (int)$_GET['course'] : 0;
$search = isset($_GET['search']) ? '%' . trim($_GET['search']) . '%' : '%';

$query = 'SELECT m.*, c.title as course_title, c.course_code 
  FROM materials m 
  JOIN courses c ON m.course_id = c.id 
  JOIN enrollments e ON c.id = e.course_id 
  WHERE e.student_id = ? AND (m.title LIKE ? OR m.description LIKE ?)';
$params = [$_SESSION['student_id'], $search, $search];

if ($courseFilter > 0) {
    $query .= ' AND m.course_id = ?';
    $params[] = $courseFilter;
}

$query .= ' ORDER BY m.created_at DESC';

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$materials = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Study Materials - EduLearn</title>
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
      <span class="page-title"><i class="bi bi-file-earmark-text-fill text-primary me-2"></i>Study Materials & Resources</span>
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
    <div class="glass-card mb-4" style="background: linear-gradient(135deg, #eff6ff 0%, #f5f3ff 100%); border: 1px solid #bfdbfe;">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
          <h4 class="fw-bold mb-1" style="color: #1e1b4b;"><i class="bi bi-journal-bookmark-fill text-primary me-2"></i> Digital Course Library</h4>
          <p class="mb-0 text-secondary">Access verified textbooks, lecture slide decks, cheatsheets, and academic handouts for all your enrolled courses.</p>
        </div>
      </div>
    </div>

    <!-- Filter bar -->
    <div class="glass-card mb-4">
      <form method="GET" action="" class="row g-3">
        <div class="col-md-5">
          <label class="form-label-glass">Filter by Subject</label>
          <select name="course" class="form-select form-select-glass" onchange="this.form.submit()">
            <option value="0">All Enrolled Courses</option>
            <?php foreach ($myCourses as $mc): ?>
              <option value="<?= $mc['id'] ?>" <?= $courseFilter == $mc['id'] ? 'selected' : '' ?>><?= sanitize($mc['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label-glass">Search Material</label>
          <input type="text" name="search" class="form-control form-control-glass" placeholder="Search by document title or keywords..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button type="submit" class="btn-primary-glow w-100 justify-content-center"><i class="bi bi-search me-1"></i> Search</button>
        </div>
      </form>
    </div>

    <!-- Material List -->
    <div class="row g-4">
      <?php if (empty($materials)): ?>
        <div class="col-12 text-center py-5 glass-card">
          <i class="bi bi-folder-x text-secondary" style="font-size: 48px;"></i>
          <p class="text-secondary mt-3">No study materials match your selected filter.</p>
        </div>
      <?php else: ?>
        <?php foreach ($materials as $m): ?>
          <?php 
            $filePath = '../assets/uploads/materials/' . $m['file_name'];
            $fileExt = strtolower($m['file_type'] ?: 'pdf');
            $icon = 'bi-file-earmark-pdf';
            if (in_array($fileExt, ['doc','docx'])) $icon = 'bi-file-earmark-word';
            elseif (in_array($fileExt, ['ppt','pptx'])) $icon = 'bi-file-earmark-slides';
            elseif (in_array($fileExt, ['zip','rar'])) $icon = 'bi-file-earmark-zip';
          ?>
          <div class="col-md-6 col-lg-4">
            <div class="glass-card h-100 d-flex flex-column justify-content-between">
              <div>
                <div class="d-flex justify-content-between align-items-start mb-3">
                  <span class="badge badge-glass badge-blue"><i class="bi <?= $icon ?> me-1"></i><?= strtoupper($fileExt) ?></span>
                  <small class="text-secondary"><?= formatDate($m['created_at']) ?></small>
                </div>
                <h6 class="fw-bold mb-2" style="color: #1e1b4b; font-size:16px;"><?= sanitize($m['title']) ?></h6>
                <div class="badge badge-glass badge-purple mb-2"><?= $m['course_code'] ?> - <?= sanitize($m['course_title']) ?></div>
                <p class="text-secondary small mb-3"><?= sanitize($m['description']) ?></p>
              </div>
              <div class="pt-3 border-top border-light d-flex justify-content-between align-items-center gap-2">
                <small class="text-secondary"><i class="bi bi-hdd me-1"></i><?= round($m['file_size'] / 1024) ?> KB</small>
                <div class="d-flex gap-1">
                  <a href="<?= $filePath ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> View</a>
                  <a href="<?= $filePath ?>" download class="btn btn-sm btn-primary"><i class="bi bi-download"></i> Download</a>
                </div>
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
