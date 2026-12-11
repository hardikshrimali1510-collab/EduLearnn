<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../config/db.php';

// Redirect if already logged in as admin
if (isAdminLoggedIn()) {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        try {
            // Find admin by email (case-insensitive) using prepared statement
            $stmt = $pdo->prepare('SELECT * FROM admins WHERE LOWER(email) = LOWER(?) LIMIT 1');
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            $authenticated = false;
            $needsRehash = false;

            if ($admin && !empty($admin['password'])) {
                $storedPassword = $admin['password'];

                // 1. Modern verification for hashed passwords (bcrypt, argon2, etc.)
                if (password_verify($password, $storedPassword)) {
                    $authenticated = true;
                    if (password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
                        $needsRehash = true;
                    }
                } 
                // 2. Controlled legacy fallback: plain-text password match
                // Uses timing-safe string comparison; automatically migrates to secure hash upon match
                elseif (hash_equals($storedPassword, $password)) {
                    $authenticated = true;
                    $needsRehash = true;
                }
            }

            if ($authenticated) {
                // Controlled migration: securely hash and update legacy/outdated password in MySQL
                if ($needsRehash) {
                    try {
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $updateStmt = $pdo->prepare('UPDATE admins SET password = ? WHERE id = ?');
                        $updateStmt->execute([$newHash, $admin['id']]);
                    } catch (PDOException $e) {
                        error_log('EduLearn - Failed to rehash admin password: ' . $e->getMessage());
                    }
                }

                // Prevent session fixation and ensure clean role-segregated session
                session_regenerate_id(true);
                unset($_SESSION['student_id'], $_SESSION['student_name'], $_SESSION['student_email']);
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['role'] = 'admin';

                redirect(BASE_URL . '/admin/dashboard.php');
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            error_log('EduLearn - Admin Login Database Error: ' . $e->getMessage());
            $error = 'A system error occurred. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login - EduLearn</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(dirname(__DIR__) . '/assets/css/style.css') ?>">
  <link rel="stylesheet" href="../assets/css/theme.css?v=<?= filemtime(dirname(__DIR__) . '/assets/css/theme.css') ?>">
  <script src="../assets/js/theme.js?v=<?= filemtime(dirname(__DIR__) . '/assets/js/theme.js') ?>"></script>
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-logo">
      <i class="bi bi-shield-lock-fill text-primary"></i>
      <span>EduLearn Admin</span>
    </div>
    <div class="auth-subtitle">Administrator Portal Access</div>

    <?php if ($error): ?>
      <div class="alert-glass error mb-4">
        <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="mb-3">
        <label class="form-label-glass">Admin Email</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-shield"></i></span>
          <input type="email" name="email" class="form-control form-control-glass" placeholder="admin@edulearn.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label-glass">Password</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-key"></i></span>
          <div class="password-input-wrap">
            <input type="password" name="password" class="form-control form-control-glass" placeholder="••••••••" autocomplete="current-password" required>
            <button type="button" class="password-toggle-btn" aria-label="Show password" title="Show password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>
      </div>

      <button type="submit" class="btn-primary-glow w-100 py-3 mb-3">
        <i class="bi bi-unlock-fill me-2"></i> Admin Sign In
      </button>

      <div class="text-center mt-3 pt-3 border-top border-secondary border-opacity-25" style="font-size:13px;">
        <a href="student-login.php" class="text-accent text-decoration-none fw-bold"><i class="bi bi-mortarboard me-1"></i> Student Portal Login</a>
      </div>
    </form>
  </div>
</div>
<script src="../assets/js/main.js?v=<?= filemtime(dirname(__DIR__) . '/assets/js/main.js') ?>"></script>
</body>
</html>
