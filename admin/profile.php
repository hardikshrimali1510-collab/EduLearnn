<?php
require_once '../includes/admin-session-check.php';

$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);

    $avatar = $currentAdmin['avatar'];
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif'])) {
            $avatar = 'adm_' . $_SESSION['admin_id'] . '_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['avatar']['tmp_name'], UPLOAD_PATH . 'avatars/' . $avatar);
        }
    }

    $stmt = $pdo->prepare('UPDATE admins SET name=?, email=?, avatar=? WHERE id=?');
    if ($stmt->execute([$name, $email, $avatar, $_SESSION['admin_id']])) {
        $_SESSION['admin_name'] = $name;
        $successMsg = 'Admin profile updated!';
        
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ?');
        $stmt->execute([$_SESSION['admin_id']]);
        $currentAdmin = $stmt->fetch();
    } else {
        $errorMsg = 'Error updating profile.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Profile - EduLearn</title>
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
      <span class="page-title">Admin Profile Settings</span>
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

    <div class="row g-4 align-items-stretch">
      <div class="col-lg-6">
        <div class="glass-card p-4 h-100 d-flex flex-column justify-content-between text-center">
          <div class="pt-2">
            <img src="<?= getAvatarUrl($currentAdmin['avatar'] ?? null) ?>" 
                 onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($currentAdmin['name']) ?>&background=b388ff&color=fff'" 
                 class="rounded-circle border border-2 border-primary mb-3" style="width:120px;height:120px;object-fit:cover;">

            <h5 class="fw-bold mb-1"><?= sanitize($currentAdmin['name']) ?></h5>
            <span class="badge badge-glass badge-purple mb-3">System Administrator</span>
            <p class="text-secondary small mb-0"><i class="bi bi-envelope me-1"></i><?= sanitize($currentAdmin['email']) ?></p>
          </div>

          <div class="row g-2 text-start mt-4 pt-3 border-top border-secondary border-opacity-25">
            <div class="col-6">
              <div class="p-2 rounded-glass" style="background: rgba(99,102,241,0.06); border: 1px solid rgba(99,102,241,0.15);">
                <small class="text-secondary d-block" style="font-size:11px;">Role</small>
                <span class="fw-semibold small">Administrator</span>
              </div>
            </div>
            <div class="col-6">
              <div class="p-2 rounded-glass" style="background: rgba(99,102,241,0.06); border: 1px solid rgba(99,102,241,0.15);">
                <small class="text-secondary d-block" style="font-size:11px;">Account ID</small>
                <span class="fw-semibold small">#ADM-<?= str_pad((string)$currentAdmin['id'], 3, '0', STR_PAD_LEFT) ?></span>
              </div>
            </div>
            <div class="col-6">
              <div class="p-2 rounded-glass" style="background: rgba(99,102,241,0.06); border: 1px solid rgba(99,102,241,0.15);">
                <small class="text-secondary d-block" style="font-size:11px;">Member Since</small>
                <span class="fw-semibold small"><?= formatDate($currentAdmin['created_at']) ?></span>
              </div>
            </div>
            <div class="col-6">
              <div class="p-2 rounded-glass" style="background: rgba(16,185,129,0.08); border: 1px solid rgba(16,185,129,0.2);">
                <small class="text-secondary d-block" style="font-size:11px;">Portal Status</small>
                <span class="fw-semibold small text-success">Active</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="glass-card p-4 h-100 d-flex flex-column justify-content-between">
          <h5 class="section-title mb-4"><i class="bi bi-gear-fill text-accent"></i> System Account Info</h5>
          <form method="POST" action="" enctype="multipart/form-data">
            <div class="mb-3">
              <label class="form-label-glass">Administrator Name</label>
              <input type="text" name="name" class="form-control form-control-glass" value="<?= htmlspecialchars($currentAdmin['name']) ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label-glass">Email Address</label>
              <input type="email" name="email" class="form-control form-control-glass" value="<?= htmlspecialchars($currentAdmin['email']) ?>" required>
            </div>
            <div class="mb-4">
              <label class="form-label-glass">Avatar Picture</label>
              <input type="file" name="avatar" class="form-control form-control-glass">
            </div>
            <button type="submit" name="update_profile" class="btn-primary-glow"><i class="bi bi-save me-1"></i> Save Administrator Profile</button>
          </form>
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
