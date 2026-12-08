<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
<nav class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <i class="bi bi-shield-lock-fill"></i>
    <span>EduLearn Admin</span>
  </div>
  <div class="sidebar-user">
    <img src="<?= getAvatarUrl($currentAdmin['avatar'] ?? null) ?>" 
         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($currentAdmin['name']) ?>&background=b388ff&color=fff'" 
         class="sidebar-avatar" alt="Avatar">
    <div>
      <div class="sidebar-username"><?= sanitize($currentAdmin['name']) ?></div>
      <div class="sidebar-role" style="color: var(--primary);">Administrator</div>
    </div>
  </div>
  <ul class="sidebar-nav">
    <li class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/admin/dashboard.php"><i class="bi bi-grid-fill"></i> Dashboard</a>
    </li>
    <li class="<?= $currentPage == 'manage-students.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/admin/manage-students.php"><i class="bi bi-people-fill"></i> Manage Students</a>
    </li>
    <li class="<?= $currentPage == 'manage-courses.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/admin/manage-courses.php"><i class="bi bi-journal-bookmark-fill"></i> Course Management</a>
    </li>
    <li class="<?= $currentPage == 'live-lectures.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/admin/live-lectures.php"><i class="bi bi-broadcast text-danger"></i> Live Class Setup</a>
    </li>
    <li class="<?= $currentPage == 'recorded-lectures.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/admin/recorded-lectures.php"><i class="bi bi-camera-reels-fill text-primary"></i> Recorded Lectures</a>
    </li>
    <li class="<?= $currentPage == 'upload-material.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/admin/upload-material.php"><i class="bi bi-cloud-upload-fill"></i> Upload Material</a>
    </li>
    <li class="<?= $currentPage == 'create-assignment.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/admin/create-assignment.php"><i class="bi bi-file-earmark-plus-fill"></i> Assignments</a>
    </li>
    <li class="<?= $currentPage == 'create-quiz.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/admin/create-quiz.php"><i class="bi bi-puzzle-fill"></i> Quiz Builder</a>
    </li>
    <li class="<?= $currentPage == 'attendance.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/admin/attendance.php"><i class="bi bi-calendar-check-fill"></i> Attendance</a>
    </li>
    <li class="<?= $currentPage == 'results.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/admin/results.php"><i class="bi bi-award-fill"></i> Results Management</a>
    </li>
    <li class="<?= $currentPage == 'notifications.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/admin/notifications.php"><i class="bi bi-whatsapp text-success"></i> WhatsApp & Alerts</a>
    </li>
    <li class="<?= $currentPage == 'profile.php' ? 'active' : '' ?>">
      <a href="<?= BASE_URL ?>/admin/profile.php"><i class="bi bi-person-badge-fill"></i> Admin Profile</a>
    </li>
  </ul>
  <div class="sidebar-footer">
    <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn">
      <i class="bi bi-box-arrow-left"></i> Logout
    </a>
  </div>
</nav>
