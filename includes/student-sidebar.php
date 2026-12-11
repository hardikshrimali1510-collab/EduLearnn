<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$hasActualLiveLecture = false;
if (isset($pdo) && isset($_SESSION['student_id'])) {
    try {
        $stmtSidebarLive = $pdo->prepare('
            SELECT COUNT(*) FROM live_lectures l
            JOIN enrollments e ON l.course_id = e.course_id
            WHERE e.student_id = ? AND e.status = "enrolled" AND l.status = "live"
        ');
        $stmtSidebarLive->execute([(int)$_SESSION['student_id']]);
        $hasActualLiveLecture = ((int)$stmtSidebarLive->fetchColumn() > 0);
    } catch (PDOException $e) {
        $hasActualLiveLecture = false;
    }
}
?>
<nav class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <i class="bi bi-mortarboard-fill"></i>
    <span>EduLearn</span>
  </div>
  <div class="sidebar-user">
    <img src="<?= getAvatarUrl($currentStudent['avatar'] ?? null) ?>" 
         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($currentStudent['name']) ?>&background=4fc3f7&color=fff'" 
         class="sidebar-avatar" alt="Avatar">
    <div>
      <div class="sidebar-username"><?= sanitize($currentStudent['name']) ?></div>
      <div class="sidebar-role">Student</div>
    </div>
  </div>
  <ul class="sidebar-nav">
    <li class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/student/dashboard.php"><i class="bi bi-grid-fill"></i> Dashboard</a>
    </li>
    <li class="<?= $currentPage == 'courses.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/student/courses.php"><i class="bi bi-book-fill"></i> My Courses</a>
    </li>
    <li class="<?= $currentPage == 'live-lectures.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/student/live-lectures.php">
        <i class="bi bi-broadcast text-danger"></i> Live Lectures 
        <?php if ($hasActualLiveLecture): ?>
          <span class="badge bg-danger ms-auto" style="font-size:9px;">LIVE</span>
        <?php endif; ?>
      </a>
    </li>
    <li class="<?= $currentPage == 'recorded-lectures.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/student/recorded-lectures.php"><i class="bi bi-play-btn-fill text-primary"></i> Recorded Lectures</a>
    </li>
    <li class="<?= $currentPage == 'materials.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/student/materials.php"><i class="bi bi-file-earmark-text-fill"></i> Study Materials</a>
    </li>
    <li class="<?= $currentPage == 'assignments.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/student/assignments.php"><i class="bi bi-clipboard-fill"></i> Assignments</a>
    </li>
    <li class="<?= $currentPage == 'quizzes.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/student/quizzes.php"><i class="bi bi-patch-question-fill"></i> Online Quizzes</a>
    </li>
    <li class="<?= $currentPage == 'attendance.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/student/attendance.php"><i class="bi bi-calendar-check-fill"></i> Attendance</a>
    </li>
    <li class="<?= $currentPage == 'results.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/student/results.php"><i class="bi bi-trophy-fill"></i> Results</a>
    </li>
    <li class="<?= $currentPage == 'profile.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/student/profile.php"><i class="bi bi-person-fill"></i> My Profile</a>
    </li>
  </ul>
  <div class="sidebar-footer">
    <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn">
      <i class="bi bi-box-arrow-left"></i> Logout
    </a>
  </div>
</nav>
