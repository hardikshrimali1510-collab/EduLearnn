<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../config/db.php';

if (isLoggedIn()) redirect(BASE_URL . '/student/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = sanitize($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = sanitize($_POST['phone'] ?? '');
    $gender   = sanitize($_POST['gender'] ?? 'Male');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid email address.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        try {
            // Case-insensitive check for duplicate email using prepared statement
            $stmt = $pdo->prepare('SELECT id FROM students WHERE LOWER(email) = LOWER(?) LIMIT 1');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Email address is already registered.';
            } else {
                // Generate next unique Student ID
                $stmt = $pdo->query('SELECT MAX(id) FROM students');
                $maxId = (int)$stmt->fetchColumn() + 1;
                $studentId = 'STU' . str_pad($maxId, 3, '0', STR_PAD_LEFT);

                // Record explicit account creation timestamp and set assignment deadlines (>= +48 hours)
                $createdAt = date('Y-m-d H:i:s');

                // Use PASSWORD_DEFAULT for hashing
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO students (student_id, name, email, phone, gender, password, status, created_at) VALUES (?, ?, ?, ?, ?, ?, "active", ?)');
                if ($stmt->execute([$studentId, $name, $email, $phone, $gender, $hash, $createdAt])) {
                    $newStudentDbId = (int)$pdo->lastInsertId();
                    try {
                        ensureStudentAssignmentDeadlines($pdo, $newStudentDbId);
                    } catch (PDOException $dlEx) {
                        error_log('EduLearn - Initial Deadline Seed Error: ' . $dlEx->getMessage());
                    }
                    redirect(BASE_URL . '/auth/student-login.php?registered=1');
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        } catch (PDOException $e) {
            error_log('EduLearn - Student Registration Database Error: ' . $e->getMessage());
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
  <title>Student Registration - EduLearn</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-wrapper py-5">
  <div class="auth-card" style="max-width: 500px;">
    <div class="auth-logo">
      <i class="bi bi-mortarboard-fill text-primary"></i>
      <span>EduLearn</span>
    </div>
    <div class="auth-subtitle">Create Your Student Account</div>

    <?php if ($error): ?>
      <div class="alert-glass error mb-4">
        <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="" class="needs-validation">
      <div class="mb-3">
        <label class="form-label-glass">Full Name *</label>
        <input type="text" name="name" class="form-control form-control-glass" placeholder="John Doe" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label-glass">Email Address *</label>
          <input type="email" name="email" class="form-control form-control-glass" placeholder="student@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label-glass">Phone Number</label>
          <input type="text" name="phone" class="form-control form-control-glass" placeholder="9876543210" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label-glass">Gender</label>
        <select name="gender" class="form-select form-select-glass">
          <option value="Male" <?= (($_POST['gender'] ?? '') === 'Male') ? 'selected' : '' ?>>Male</option>
          <option value="Female" <?= (($_POST['gender'] ?? '') === 'Female') ? 'selected' : '' ?>>Female</option>
          <option value="Other" <?= (($_POST['gender'] ?? '') === 'Other') ? 'selected' : '' ?>>Other</option>
        </select>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="form-label-glass">Password *</label>
          <input type="password" id="password" name="password" class="form-control form-control-glass" placeholder="••••••••" required>
        </div>
        <div class="col-md-6">
          <label class="form-label-glass">Confirm Password *</label>
          <input type="password" name="confirm_password" class="form-control form-control-glass" placeholder="••••••••" required>
        </div>
      </div>

      <div class="progress-glass mb-4" style="height:6px;">
        <div id="passwordStrength" class="progress-fill" style="width:0%;"></div>
      </div>

      <button type="submit" class="btn-primary-glow w-100 justify-content-center py-3 mb-3">
        <i class="bi bi-person-plus-fill me-2"></i> Register Account
      </button>

      <div class="text-center" style="font-size:14px;color:var(--text-secondary);">
        Already registered? <a href="student-login.php" class="text-accent text-decoration-none font-weight-bold">Sign In</a>
      </div>
    </form>
  </div>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
