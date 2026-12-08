<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['student_id'])) header('Location: student/dashboard.php');
if (isset($_SESSION['admin_id'])) header('Location: admin/dashboard.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>EduLearn - Student Learning Management System</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Floating BG circles -->
<div style="position:fixed;top:-100px;left:-100px;width:500px;height:500px;border-radius:50%;background:rgba(79,195,247,0.04);pointer-events:none;"></div>
<div style="position:fixed;bottom:-150px;right:-100px;width:600px;height:600px;border-radius:50%;background:rgba(179,136,255,0.04);pointer-events:none;"></div>

<!-- NAVBAR -->
<nav class="landing-navbar">
  <div class="container d-flex align-items-center justify-content-between">
    <a href="index.php" class="auth-logo text-decoration-none" style="font-size:22px;margin-bottom:0;">
      <i class="bi bi-mortarboard-fill"></i>
      <span style="background:linear-gradient(135deg,#4fc3f7,#b388ff);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">EduLearn</span>
    </a>
    <div class="d-flex align-items-center gap-3">
      <a href="#features" class="text-decoration-none" style="color:var(--text-secondary);font-size:14px;font-weight:500;">Features</a>
      <a href="#stats" class="text-decoration-none" style="color:var(--text-secondary);font-size:14px;font-weight:500;">About</a>
      <a href="auth/student-login.php" class="btn-glass">Student Login</a>
      <a href="auth/admin-login.php" class="btn-primary-glow">Admin Login</a>
    </div>
  </div>
</nav>

<!-- HERO -->
<section class="hero-section" style="padding-top:120px;">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6 animate-fade-in">
        <div class="badge-glass badge-blue mb-3 d-inline-flex align-items-center gap-2">
          <i class="bi bi-stars"></i> Next-Gen Learning Platform
        </div>
        <h1 class="hero-title">
          Learn Without <span class="gradient-text">Limits</span>
        </h1>
        <p class="hero-desc">EduLearn is a comprehensive student learning management system that brings courses, assignments, quizzes, and progress tracking all in one powerful platform.</p>
        <div class="d-flex gap-3 flex-wrap">
          <a href="auth/student-register.php" class="btn-primary-glow" style="padding:14px 32px;font-size:15px;">
            <i class="bi bi-person-plus-fill"></i> Get Started Free
          </a>
          <a href="auth/student-login.php" class="btn-glass" style="padding:14px 28px;font-size:15px;">
            <i class="bi bi-box-arrow-in-right"></i> Student Login
          </a>
        </div>
        <div class="d-flex gap-4 mt-4" style="color:var(--text-secondary);font-size:13px;">
          <span><i class="bi bi-check-circle-fill text-accent me-1"></i> Free Registration</span>
          <span><i class="bi bi-check-circle-fill text-accent me-1"></i> All Courses Included</span>
          <span><i class="bi bi-check-circle-fill text-accent me-1"></i> Track Progress</span>
        </div>
      </div>
      <div class="col-lg-6 animate-fade-in animate-delay-2 d-none d-lg-block">
        <div style="position:relative;padding:20px;">
          <!-- Dashboard preview mockup -->
          <div class="glass-card" style="border-radius:20px;">
            <div class="d-flex align-items-center gap-3 mb-4">
              <div class="stat-icon blue"><i class="bi bi-book-fill"></i></div>
              <div>
                <div class="stat-value" style="font-size:24px;">5</div>
                <div class="stat-label">Enrolled Courses</div>
              </div>
            </div>
            <div class="mb-3">
              <div class="d-flex justify-content-between mb-1" style="font-size:13px;color:var(--text-secondary);"><span>Web Development</span><span class="text-accent">80%</span></div>
              <div class="progress-glass"><div class="progress-fill" style="width:80%;"></div></div>
            </div>
            <div class="mb-3">
              <div class="d-flex justify-content-between mb-1" style="font-size:13px;color:var(--text-secondary);"><span>Computer Science</span><span class="text-accent">65%</span></div>
              <div class="progress-glass"><div class="progress-fill" style="width:65%;"></div></div>
            </div>
            <div>
              <div class="d-flex justify-content-between mb-1" style="font-size:13px;color:var(--text-secondary);"><span>Mathematics</span><span class="text-accent">45%</span></div>
              <div class="progress-glass"><div class="progress-fill" style="width:45%;"></div></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- FEATURES -->
<section id="features" style="padding:80px 0;">
  <div class="container">
    <div class="text-center mb-5 animate-fade-in">
      <div class="badge-glass badge-purple mb-3 d-inline-block">✨ Features</div>
      <h2 style="font-size:36px;font-weight:800;">Everything You Need to <span class="gradient-text">Succeed</span></h2>
      <p style="color:var(--text-secondary);max-width:500px;margin:12px auto 0;">A complete learning ecosystem designed for students and educators.</p>
    </div>
    <div class="row g-4">
      <?php
      $features = [
        ['bi-book-fill','blue','Course Management','Browse and enroll in courses. Track your progress with visual progress bars.'],
        ['bi-patch-question-fill','purple','Quiz & Exams','Attempt timed MCQ quizzes. Get instant scores and detailed results.'],
        ['bi-clipboard-fill','green','Assignments','Submit assignments with file uploads. View deadlines and grades.'],
        ['bi-calendar-check-fill','orange','Attendance','Track your attendance per course. View percentage and calendar.'],
        ['bi-trophy-fill','blue','Progress Reports','View your grades, GPA, and performance charts course-wise.'],
        ['bi-bell-fill','purple','Notifications','Stay updated with course announcements and important alerts.'],
      ];
      foreach ($features as [$icon, $color, $title, $desc]):
      ?>
      <div class="col-md-6 col-lg-4 animate-fade-in">
        <div class="glass-card h-100" style="cursor:default;">
          <div class="stat-icon <?= $color ?>" style="width:56px;height:56px;font-size:24px;">
            <i class="bi <?= $icon ?>"></i>
          </div>
          <h5 style="font-size:17px;font-weight:700;margin-bottom:10px;"><?= $title ?></h5>
          <p style="color:var(--text-secondary);font-size:14px;line-height:1.7;margin:0;"><?= $desc ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- STATS -->
<section id="stats" style="padding:60px 0;">
  <div class="container">
    <div class="glass-card" style="border-radius:24px;">
      <div class="row g-4 text-center">
        <?php
        $stats = [['500+','Students Enrolled','bi-people-fill','blue'],['50+','Active Courses','bi-book-fill','purple'],['98%','Pass Rate','bi-trophy-fill','green'],['24/7','Support Available','bi-headset','orange']];
        foreach ($stats as [$val, $label, $icon, $color]):
        ?>
        <div class="col-6 col-md-3">
          <div class="stat-icon <?= $color ?>" style="margin:0 auto 12px;"><i class="bi <?= $icon ?>"></i></div>
          <div class="stat-value" style="font-size:28px;"><?= $val ?></div>
          <div class="stat-label"><?= $label ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer style="padding:40px 0;border-top:1px solid var(--glass-border);">
  <div class="container d-flex align-items-center justify-content-between flex-wrap gap-3">
    <div class="auth-logo" style="font-size:18px;margin:0;">
      <i class="bi bi-mortarboard-fill" style="background:linear-gradient(135deg,#4fc3f7,#b388ff);-webkit-background-clip:text;-webkit-text-fill-color:transparent;"></i>
      <span style="background:linear-gradient(135deg,#4fc3f7,#b388ff);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">EduLearn</span>
    </div>
    <p style="color:var(--text-secondary);font-size:13px;margin:0;">© <?= date('Y') ?> EduLearn. All rights reserved.</p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>
