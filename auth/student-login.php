<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../config/db.php';

// Redirect if already logged in as student
if (isLoggedIn()) {
    redirect(BASE_URL . '/student/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        try {
            // Find student by email (case-insensitive) and active status using prepared statement
            $stmt = $pdo->prepare('SELECT * FROM students WHERE LOWER(email) = LOWER(?) AND status = "active" LIMIT 1');
            $stmt->execute([$email]);
            $student = $stmt->fetch();

            $authenticated = false;
            $needsRehash = false;

            if ($student && !empty($student['password'])) {
                $storedPassword = $student['password'];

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
                        $updateStmt = $pdo->prepare('UPDATE students SET password = ? WHERE id = ?');
                        $updateStmt->execute([$newHash, $student['id']]);
                    } catch (PDOException $e) {
                        error_log('EduLearn - Failed to rehash student password: ' . $e->getMessage());
                    }
                }

                // Prevent session fixation and ensure clean role-segregated session
                session_regenerate_id(true);
                unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email']);
                $_SESSION['student_id'] = $student['id'];
                $_SESSION['student_name'] = $student['name'];
                $_SESSION['student_email'] = $student['email'];
                $_SESSION['role'] = 'student';

                redirect(BASE_URL . '/student/dashboard.php');
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            error_log('EduLearn - Student Login Database Error: ' . $e->getMessage());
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
  <title>Student Login - EduLearn</title>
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
      <i class="bi bi-mortarboard-fill text-primary"></i>
      <span>EduLearn</span>
    </div>
    <div class="auth-subtitle">Student Portal Sign In</div>

    <?php if ($error): ?>
      <div class="alert-glass error mb-4">
        <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['registered'])): ?>
      <div class="alert-glass success mb-4">
        <i class="bi bi-check-circle-fill"></i> Account created! Please log in below.
      </div>
    <?php endif; ?>

    <form method="POST" action="" class="needs-validation">
      <div class="mb-3">
        <label class="form-label-glass">Email Address</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-envelope"></i></span>
          <input type="email" name="email" class="form-control form-control-glass" placeholder="student@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label-glass">Password</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-lock"></i></span>
          <div class="password-input-wrap">
            <input type="password" name="password" class="form-control form-control-glass" placeholder="••••••••" autocomplete="current-password" required>
            <button type="button" class="password-toggle-btn" aria-label="Show password" title="Show password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>
      </div>

      <button type="submit" class="btn-primary-glow w-100 py-3 mb-3">
        <i class="bi bi-box-arrow-in-right me-2"></i> Sign In
      </button>

      <div class="text-center text-secondary" style="font-size:14px;">
        Don't have an account? <a href="student-register.php" class="text-accent text-decoration-none fw-bold">Register Now</a>
      </div>

      <div class="text-center mt-3 pt-3 border-top border-secondary border-opacity-25" style="font-size:13px;">
        <a href="admin-login.php" class="text-purple text-decoration-none fw-bold"><i class="bi bi-shield-lock me-1"></i> Admin Portal Login</a>
      </div>
    </form>
  </div>
</div>
<script src="../assets/js/main.js?v=<?= filemtime(dirname(__DIR__) . '/assets/js/main.js') ?>"></script>
</body>
</html>
