<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['student_id'])) header('Location: student/dashboard.php');
if (isset($_SESSION['admin_id'])) header('Location: admin/dashboard.php');

// Fetch live platform counts safely from database
$statStudents = 0;
$statCourses = 0;
$statQuizzes = 0;
$statResources = 0;

try {
    require_once __DIR__ . '/config/db.php';
    $statStudents  = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status = 'active'")->fetchColumn();
    $statCourses   = (int)$pdo->query("SELECT COUNT(*) FROM courses WHERE status = 'active'")->fetchColumn();
    $statQuizzes   = (int)$pdo->query("SELECT COUNT(*) FROM quizzes WHERE status = 'active'")->fetchColumn();
    $statMaterials = (int)$pdo->query("SELECT COUNT(*) FROM materials")->fetchColumn();
    $statRecorded  = (int)$pdo->query("SELECT COUNT(*) FROM recorded_lectures")->fetchColumn();
    $statLive      = (int)$pdo->query("SELECT COUNT(*) FROM live_lectures")->fetchColumn();
    $statResources = $statMaterials + $statRecorded + $statLive;
} catch (Throwable $e) {
    // Keep zero fallbacks silently if DB is unavailable
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>EduLearn - Student Learning Management System</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
  <link rel="stylesheet" href="assets/css/theme.css?v=<?= filemtime(__DIR__ . '/assets/css/theme.css') ?>">
  <script src="assets/js/theme.js?v=<?= filemtime(__DIR__ . '/assets/js/theme.js') ?>"></script>
</head>
<body>

<!-- Subtle Ambient Background Accents -->
<div style="position:fixed;top:-120px;left:-120px;width:520px;height:520px;border-radius:50%;background:rgba(37,99,235,0.05);pointer-events:none;z-index:-1;"></div>
<div style="position:fixed;bottom:-160px;right:-120px;width:620px;height:620px;border-radius:50%;background:rgba(124,58,237,0.05);pointer-events:none;z-index:-1;"></div>

<!-- NAVIGATION BAR (Logo left + 6 links right) -->
<nav class="landing-navbar navbar navbar-expand-lg">
  <div class="container">
    <a href="index.php" class="auth-logo text-decoration-none d-inline-flex align-items-center gap-2" style="font-size:22px;margin-bottom:0;">
      <i class="bi bi-mortarboard-fill gradient-text"></i>
      <span class="gradient-text fw-extrabold">EduLearn</span>
    </a>
    <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#landingNavMenu" aria-controls="landingNavMenu" aria-expanded="false" aria-label="Toggle navigation">
      <i class="bi bi-list fs-3" style="color: var(--color-heading);"></i>
    </button>
    <div class="collapse navbar-collapse justify-content-end" id="landingNavMenu">
      <ul class="navbar-nav align-items-lg-center gap-1 gap-xl-2 mt-3 mt-lg-0">
        <li class="nav-item">
          <a href="index.php#features" class="landing-nav-link" data-section="features">Features</a>
        </li>
        <li class="nav-item">
          <a href="index.php#about" class="landing-nav-link" data-section="about">About</a>
        </li>
        <li class="nav-item">
          <a href="index.php#how-it-works" class="landing-nav-link" data-section="how-it-works">How It Works</a>
        </li>
        <li class="nav-item">
          <a href="auth/student-login.php" class="landing-nav-link">Student Login</a>
        </li>
        <li class="nav-item">
          <a href="auth/student-register.php" class="landing-nav-link">Register</a>
        </li>
        <!-- <li class="nav-item">
          <a href="auth/admin-login.php" class="landing-nav-link">Admin Login</a>
        </li> -->
        <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
          <button type="button" class="navbar-icon-btn theme-toggle-btn" id="themeToggleBtn" aria-label="Switch to Dark Mode" title="Switch to Dark Mode" onclick="toggleAppTheme()">
            <i class="bi bi-moon-stars-fill theme-icon-moon"></i>
            <i class="bi bi-sun-fill theme-icon-sun d-none"></i>
          </button>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- HERO -->
<section class="hero-section" style="padding-top:110px;">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6 animate-fade-in">
        <div class="badge-glass badge-blue mb-3 d-inline-flex align-items-center gap-2">
          <i class="bi bi-stars"></i> Next-Gen Student Learning Management System
        </div>
        <h1 class="hero-title">
          Learn Without <span class="gradient-text">Limits</span>
        </h1>
        <p class="hero-desc">EduLearn is a comprehensive student learning management system that brings courses, live &amp; recorded lectures, assignments, online quizzes, and progress tracking together in one powerful platform.</p>
        <div class="d-flex gap-3 flex-wrap">
          <a href="auth/student-register.php" class="btn-primary-glow" style="padding:14px 32px;font-size:15px;">
            <i class="bi bi-person-plus-fill"></i> Get Started Free
          </a>
          <a href="auth/student-login.php" class="btn-glass" style="padding:14px 28px;font-size:15px;">
            <i class="bi bi-box-arrow-in-right"></i> Student Login
          </a>
        </div>
        <div class="d-flex flex-wrap gap-4 mt-4" style="color:var(--color-muted);font-size:13px;font-weight:500;">
          <span><i class="bi bi-check-circle-fill text-accent me-1"></i> Free Registration</span>
          <span><i class="bi bi-check-circle-fill text-accent me-1"></i> Live &amp; Recorded Lectures</span>
          <span><i class="bi bi-check-circle-fill text-accent me-1"></i> Instant Quiz Results</span>
        </div>
      </div>
      <div class="col-lg-6 animate-fade-in animate-delay-2 d-none d-lg-block">
        <div style="position:relative;padding:20px;">
          <div class="glass-card" style="border-radius:20px;">
            <div class="d-flex align-items-center gap-3 mb-4">
              <div class="stat-icon blue mb-0"><i class="bi bi-book-fill"></i></div>
              <div>
                <div class="stat-value" style="font-size:24px;color:var(--color-heading);"><?= $statCourses ?: 5 ?>+</div>
                <div class="stat-label">Structured Courses</div>
              </div>
            </div>
            <div class="mb-3">
              <div class="d-flex justify-content-between mb-1" style="font-size:13px;color:var(--color-muted);"><span>Web Development</span><span class="text-accent fw-bold">80%</span></div>
              <div class="progress-glass"><div class="progress-fill" style="width:80%;"></div></div>
            </div>
            <div class="mb-3">
              <div class="d-flex justify-content-between mb-1" style="font-size:13px;color:var(--color-muted);"><span>Database Management</span><span class="text-accent fw-bold">65%</span></div>
              <div class="progress-glass"><div class="progress-fill" style="width:65%;"></div></div>
            </div>
            <div>
              <div class="d-flex justify-content-between mb-1" style="font-size:13px;color:var(--color-muted);"><span>Python Programming</span><span class="text-accent fw-bold">55%</span></div>
              <div class="progress-glass"><div class="progress-fill" style="width:55%;"></div></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- FEATURES (10 Detailed Cards) -->
<section id="features" class="landing-section">
  <div class="container">
    <div class="text-center mb-5 animate-fade-in">
      <div class="badge-glass badge-purple mb-3 d-inline-block"><i class="bi bi-grid-1x2-fill me-1"></i> Platform Features</div>
      <h2 style="font-size:clamp(28px, 4vw, 38px);font-weight:800;">Everything You Need to <span class="gradient-text">Succeed</span></h2>
      <p style="color:var(--color-muted);max-width:600px;margin:12px auto 0;">A complete digital learning ecosystem built to streamline teaching, assessments, and student academic growth.</p>
    </div>

    <div class="features-grid">
      <?php
      $features = [
        [
          'bi-book-fill', 'blue', 'Course Management',
          'Browse available courses, enroll seamlessly, access structured learning materials, and track your completion progress.',
          ['Browse & enroll in available courses', 'View course details & study materials', 'Track course completion progress']
        ],
        [
          'bi-broadcast', 'red', 'Live Lectures',
          'Stay connected with faculty through scheduled interactive live classes with automatic attendance logging.',
          ['Access scheduled live lectures', 'View lecture timings & platform details', 'Join live learning sessions in one click']
        ],
        [
          'bi-play-btn-fill', 'purple', 'Recorded Lectures',
          'Revisit concepts anytime with organized video lecture recordings and personal watch-history tracking.',
          ['Access uploaded lecture recordings', 'Watch lessons on your own schedule', 'Maintain continuous learning progress']
        ],
        [
          'bi-patch-question-fill', 'orange', 'Online Quizzes & Exams',
          'Attempt timed MCQ examinations with question navigation, automatic grading, and instant answer review.',
          ['Attempt online MCQ-based quizzes', 'Automatic score & percentage calculation', 'View detailed quiz results & answers']
        ],
        [
          'bi-clipboard-check-fill', 'green', 'Assignment Management',
          'Stay on top of coursework with clear deadlines, file uploads (PDF, DOC, DOCX, ZIP), and faculty feedback.',
          ['View assignments & download briefs', 'Upload completed assignment files', 'Track submission status & grades']
        ],
        [
          'bi-calendar-check-fill', 'blue', 'Attendance Management',
          'Monitor daily classroom presence and live lecture join records across every enrolled subject.',
          ['View daily & live lecture attendance', 'Track overall attendance percentage', 'Check course-wise attendance breakdown']
        ],
        [
          'bi-graph-up-arrow', 'purple', 'Progress Reports',
          'Analyze academic growth through a unified gradebook combining quizzes, assignments, and term exams.',
          ['View comprehensive academic performance', 'Monitor quiz scores & assignment grades', 'Track overall learning progress']
        ],
        [
          'bi-bell-fill', 'orange', 'Notifications & Announcements',
          'Never miss an academic update with real-time alerts for new coursework, lectures, and published results.',
          ['Receive important faculty announcements', 'Stay updated on assignments & quizzes', 'Manage read & unread academic alerts']
        ],
        [
          'bi-speedometer2', 'green', 'Student Dashboard',
          'A personalized academic hub bringing your schedule, tasks, courses, and recent activity into one view.',
          ['Personalized student overview', 'Quick access to courses & quizzes', 'View key academic stats in one place']
        ],
        [
          'bi-shield-lock-fill', 'blue', 'Admin Management',
          'Dedicated administrative portal for educators to publish content, grade submissions, and monitor outcomes.',
          ['Manage students & academic activities', 'Create courses, lectures, tasks & quizzes', 'Monitor student performance & attendance']
        ],
      ];
      foreach ($features as [$icon, $color, $title, $summary, $bullets]):
      ?>
      <div class="features-grid-item">
        <div class="feature-card-landing w-100 h-100 d-flex flex-column">
          <div class="stat-icon <?= $color ?>" style="width:52px;height:52px;font-size:22px;">
            <i class="bi <?= $icon ?>"></i>
          </div>
          <h5 class="fw-bold mb-2" style="font-size:17px;color:var(--color-heading);"><?= $title ?></h5>
          <p style="color:var(--color-muted);font-size:13.5px;line-height:1.65;margin-bottom:14px;"><?= $summary ?></p>
          <ul class="list-unstyled mt-auto mb-0 d-flex flex-column gap-2" style="font-size:13px;color:var(--color-body);">
            <?php foreach ($bullets as $b): ?>
              <li class="d-flex align-items-start gap-2">
                <i class="bi bi-check2-circle text-accent mt-1 flex-shrink-0"></i>
                <span><?= $b ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ABOUT US -->
<section id="about" class="landing-section about-section-surface">
  <div class="container">
    <div class="row align-items-center g-5 mb-5">
      <div class="col-lg-6">
        <div class="badge-glass badge-blue mb-3 d-inline-block"><i class="bi bi-info-circle-fill me-1"></i> About EduLearn</div>
        <h2 style="font-size:clamp(28px, 4vw, 38px);font-weight:800;margin-bottom:10px;">About <span class="gradient-text">EduLearn</span></h2>
        <h5 class="fw-bold mb-3" style="color:var(--color-section);">Empowering Students Through Smart Digital Learning</h5>
        <p style="color:var(--color-muted);font-size:15px;line-height:1.8;">
          EduLearn is a modern Student Learning Management System (SLMS) designed to simplify and enhance the educational experience for both students and administrators.
        </p>
        <p style="color:var(--color-muted);font-size:15px;line-height:1.8;">
          Our platform provides a centralized environment where students can access courses, attend live lectures, watch recorded sessions, complete assignments, attempt online quizzes, and monitor their academic performance.
        </p>
        <p style="color:var(--color-muted);font-size:15px;line-height:1.8;margin-bottom:0;">
          EduLearn aims to make learning more organized, accessible, interactive, and efficient through technology.
        </p>
      </div>

      <div class="col-lg-6">
        <div class="row g-4">
          <div class="col-12">
            <div class="feature-card-landing">
              <div class="d-flex align-items-center gap-3 mb-2">
                <div class="stat-icon blue mb-0" style="width:46px;height:46px;font-size:20px;"><i class="bi bi-bullseye"></i></div>
                <h5 class="fw-bold mb-0" style="color:var(--color-heading);">Our Mission</h5>
              </div>
              <p class="mb-0" style="color:var(--color-muted);font-size:14px;line-height:1.7;">
                To provide a simple, accessible, and effective digital learning environment that helps students learn, grow, and achieve their academic goals.
              </p>
            </div>
          </div>
          <div class="col-12">
            <div class="feature-card-landing">
              <div class="d-flex align-items-center gap-3 mb-2">
                <div class="stat-icon purple mb-0" style="width:46px;height:46px;font-size:20px;"><i class="bi bi-eye-fill"></i></div>
                <h5 class="fw-bold mb-0" style="color:var(--color-heading);">Our Vision</h5>
              </div>
              <p class="mb-0" style="color:var(--color-muted);font-size:14px;line-height:1.7;">
                To create a connected learning ecosystem where students and educators can interact, collaborate, and manage educational activities efficiently.
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Why Choose EduLearn -->
    <div class="glass-card" style="border-radius:20px;">
      <div class="text-center mb-4">
        <h4 class="fw-bold mb-1" style="color:var(--color-heading);">Why Choose EduLearn?</h4>
        <p class="mb-0" style="color:var(--color-muted);font-size:14px;">Designed around clarity, reliability, and everyday academic workflows.</p>
      </div>
      <div class="row g-3">
        <?php
        $whyItems = [
          ['bi-layout-text-window-reverse', 'Easy-to-use interface'],
          ['bi-layers-fill', 'Centralized learning platform'],
          ['bi-camera-video-fill', 'Live and recorded learning resources'],
          ['bi-ui-checks-grid', 'Online assessments and assignments'],
          ['bi-bar-chart-line-fill', 'Transparent academic progress tracking'],
          ['bi-people-fill', 'Dedicated student and admin dashboards'],
        ];
        foreach ($whyItems as [$wIcon, $wText]):
        ?>
        <div class="col-md-6 col-lg-4">
          <div class="d-flex align-items-center gap-3 p-3 rounded-3 h-100 why-choose-item">
            <div class="stat-icon blue mb-0 flex-shrink-0" style="width:40px;height:40px;font-size:18px;border-radius:10px;">
              <i class="bi <?= $wIcon ?>"></i>
            </div>
            <span class="fw-semibold" style="font-size:14px;color:var(--color-heading);"><?= $wText ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section id="how-it-works" class="landing-section">
  <div class="container">
    <div class="glass-card p-4 p-md-5" style="border-radius:20px;">
      <div class="text-center mb-5">
        <div class="badge-glass badge-green mb-3 d-inline-block"><i class="bi bi-signpost-split-fill me-1"></i> How It Works</div>
        <h2 style="font-size:clamp(28px, 4vw, 36px);font-weight:800;">Start Learning in <span class="gradient-text">4 Simple Steps</span></h2>
        <p style="color:var(--color-muted);max-width:560px;margin:12px auto 0;">From registration to tracking your semester results, every step is clear and streamlined.</p>
      </div>

      <div class="row g-4 how-steps-row">
        <?php
        $steps = [
          ['01', 'bi-person-plus-fill', 'blue', 'Register & Login', 'Students create an account and access their personal dashboard.'],
          ['02', 'bi-compass-fill', 'purple', 'Explore Courses', 'Students browse available courses and access learning materials.'],
          ['03', 'bi-laptop-fill', 'orange', 'Learn & Participate', 'Students attend lectures, watch recordings, submit assignments, and attempt quizzes.'],
          ['04', 'bi-award-fill', 'green', 'Track Your Progress', 'Students monitor attendance, grades, quiz results, and overall academic progress.'],
        ];
        foreach ($steps as [$num, $sIcon, $sColor, $sTitle, $sDesc]):
        ?>
        <div class="col-md-6 col-lg-3 how-steps-col">
          <div class="how-step-card h-100 text-center d-flex flex-column align-items-center">
            <div class="step-number-badge mb-3"><?= $num ?></div>
            <div class="stat-icon <?= $sColor ?> mb-3" style="width:48px;height:48px;font-size:20px;">
              <i class="bi <?= $sIcon ?>"></i>
            </div>
            <h5 class="fw-bold mb-2" style="font-size:17px;color:var(--color-heading);"><?= $sTitle ?></h5>
            <p class="mb-0" style="color:var(--color-muted);font-size:14px;line-height:1.65;"><?= $sDesc ?></p>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- LIVE PLATFORM STATISTICS -->
<section id="stats" class="landing-section" style="padding-top:30px;">
  <div class="container">
    <div class="glass-card" style="border-radius:24px;">
      <div class="text-center mb-4">
        <span class="badge-glass badge-blue mb-2 d-inline-block"><i class="bi bi-database-check me-1"></i> Live Platform Overview</span>
        <h4 class="fw-bold mb-0" style="color:var(--color-heading);">Real-Time EduLearn Academic Metrics</h4>
      </div>
      <div class="row g-4 text-center">
        <?php
        $stats = [
          [$statStudents, 'Registered Students', 'bi-people-fill', 'blue'],
          [$statCourses, 'Active Courses', 'bi-book-fill', 'purple'],
          [$statQuizzes, 'Online Quizzes', 'bi-patch-question-fill', 'green'],
          [$statResources, 'Lectures & Materials', 'bi-collection-play-fill', 'orange'],
        ];
        foreach ($stats as [$val, $label, $icon, $color]):
        ?>
        <div class="col-6 col-md-3">
          <div class="stat-icon <?= $color ?>" style="margin:0 auto 12px;"><i class="bi <?= $icon ?>"></i></div>
          <div class="stat-value" style="font-size:30px;color:var(--color-heading);"><?= number_format((int)$val) ?></div>
          <div class="stat-label"><?= $label ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer class="landing-footer">
  <div class="container">
    <div class="row align-items-center gy-3">
      <div class="col-md-6 text-center text-md-start">
        <div class="auth-logo d-inline-flex align-items-center gap-2" style="font-size:20px;margin:0;">
          <i class="bi bi-mortarboard-fill gradient-text"></i>
          <span class="gradient-text fw-extrabold">EduLearn</span>
        </div>
        <p class="mt-2 mb-0" style="color:var(--color-muted);font-size:13px;">Smart Student Learning Management System</p>
      </div>
      <div class="col-md-6 text-center text-md-end">
        <p style="color:var(--color-subtle);font-size:13px;margin:0;">&copy; <?= date('Y') ?> EduLearn SLMS. All rights reserved.</p>
      </div>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js?v=<?= filemtime(__DIR__ . '/assets/js/main.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const navMenu = document.getElementById('landingNavMenu');
  const sectionLinks = document.querySelectorAll('.landing-nav-link[data-section]');

  // Close mobile navbar after clicking any link
  document.querySelectorAll('.landing-navbar .landing-nav-link').forEach(link => {
    link.addEventListener('click', function () {
      const targetSection = this.getAttribute('data-section');
      if (targetSection) {
        sectionLinks.forEach(l => l.classList.remove('active'));
        this.classList.add('active');
      }
      if (navMenu && navMenu.classList.contains('show') && typeof bootstrap !== 'undefined') {
        bootstrap.Collapse.getOrCreateInstance(navMenu).hide();
      }
    });
  });

  // Subtle active-section highlight on scroll
  const sections = ['features', 'about', 'how-it-works']
    .map(id => document.getElementById(id))
    .filter(Boolean);

  if (sections.length && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const id = entry.target.id;
          sectionLinks.forEach(l => {
            l.classList.toggle('active', l.getAttribute('data-section') === id);
          });
        }
      });
    }, { rootMargin: '-25% 0px -60% 0px' });
    sections.forEach(sec => observer.observe(sec));
  }
});
</script>
</body>
</html>
