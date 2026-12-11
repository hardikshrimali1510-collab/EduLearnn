<?php
require_once '../includes/admin-session-check.php';

$successMsg = '';

// Handle marking attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_attendance'])) {
    $courseId = (int)$_POST['course_id'];
    $date = $_POST['attendance_date'];
    $attendanceData = $_POST['attendance'] ?? [];

    foreach ($attendanceData as $studentId => $status) {
        $stmt = $pdo->prepare('INSERT INTO attendance (student_id, course_id, date, status, marked_by) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status), marked_by=VALUES(marked_by)');
        $stmt->execute([(int)$studentId, $courseId, $date, $status, $_SESSION['admin_id']]);
    }
    $successMsg = 'Attendance updated successfully!';
}

$courses = $pdo->query('SELECT id, title FROM courses WHERE status = "active"')->fetchAll();

$selectedCourse = (int)($_POST['course_id'] ?? $_GET['course_id'] ?? ($courses[0]['id'] ?? 0));
$selectedDate = $_POST['attendance_date'] ?? $_GET['attendance_date'] ?? date('Y-m-d');

$students = [];
if ($selectedCourse > 0) {
    $stmt = $pdo->prepare('SELECT s.id, s.name, s.student_id, a.status as current_status FROM students s JOIN enrollments e ON s.id = e.student_id LEFT JOIN attendance a ON s.id = a.student_id AND a.course_id = ? AND a.date = ? WHERE e.course_id = ? AND e.status = "enrolled" AND s.status = "active" ORDER BY s.name');
    $stmt->execute([$selectedCourse, $selectedDate, $selectedCourse]);
    $students = $stmt->fetchAll();
}

// Fetch Live Lecture Join Events
$stmtLiveAtt = $pdo->query('SELECT la.*, s.name as student_name, s.student_id as student_code, l.topic as lecture_topic, c.course_code, c.title as course_title 
  FROM lecture_attendance la 
  JOIN students s ON la.student_id = s.id 
  JOIN live_lectures l ON la.lecture_id = l.id 
  JOIN courses c ON l.course_id = c.id 
  ORDER BY la.joined_at DESC LIMIT 20');
$liveJoinLogs = $stmtLiveAtt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mark Attendance - EduLearn Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <script src="../assets/js/theme.js"></script>
  <style>
    .attendance-status-group {
      display: inline-flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 8px;
    }
    .att-radio {
      position: absolute;
      opacity: 0;
      pointer-events: none;
    }
    .att-status-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      height: 34px;
      min-width: 92px;
      padding: 0 14px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      border: 1.5px solid transparent;
      cursor: pointer;
      user-select: none;
      transition: transform 0.16s ease, background-color 0.16s ease, border-color 0.16s ease, color 0.16s ease, box-shadow 0.16s ease;
    }
    .att-status-btn:hover {
      transform: translateY(-1px);
    }
    /* Present = Green */
    .att-present {
      background: #ecfdf5;
      border-color: #a7f3d0;
      color: #047857;
    }
    .att-present:hover {
      background: #d1fae5;
      border-color: #34d399;
    }
    .att-radio:checked + .att-present {
      background: #059669;
      border-color: #059669;
      color: #ffffff !important;
      box-shadow: 0 4px 12px rgba(5, 150, 105, 0.28);
    }
    /* Absent = Red */
    .att-absent {
      background: #fef2f2;
      border-color: #fecaca;
      color: #b91c1c;
    }
    .att-absent:hover {
      background: #fee2e2;
      border-color: #f87171;
    }
    .att-radio:checked + .att-absent {
      background: #dc2626;
      border-color: #dc2626;
      color: #ffffff !important;
      box-shadow: 0 4px 12px rgba(220, 38, 38, 0.28);
    }
    /* Late = Orange */
    .att-late {
      background: #fff7ed;
      border-color: #fed7aa;
      color: #c2410c;
    }
    .att-late:hover {
      background: #ffedd5;
      border-color: #fb923c;
    }
    .att-radio:checked + .att-late {
      background: #ea580c;
      border-color: #ea580c;
      color: #ffffff !important;
      box-shadow: 0 4px 12px rgba(234, 88, 12, 0.28);
    }
    /* Dark Mode Overrides */
    [data-theme="dark"] .att-present {
      background: rgba(16, 185, 129, 0.12);
      border-color: rgba(52, 211, 153, 0.35);
      color: #6ee7b7;
    }
    [data-theme="dark"] .att-absent {
      background: rgba(239, 68, 68, 0.12);
      border-color: rgba(248, 113, 113, 0.35);
      color: #fca5a5;
    }
    [data-theme="dark"] .att-late {
      background: rgba(234, 88, 12, 0.12);
      border-color: rgba(251, 146, 60, 0.35);
      color: #fdba74;
    }
    [data-theme="dark"] .att-radio:checked + .att-present {
      background: #059669;
      border-color: #10b981;
      color: #ffffff !important;
    }
    [data-theme="dark"] .att-radio:checked + .att-absent {
      background: #dc2626;
      border-color: #ef4444;
      color: #ffffff !important;
    }
    [data-theme="dark"] .att-radio:checked + .att-late {
      background: #ea580c;
      border-color: #f97316;
      color: #ffffff !important;
    }
    .att-date-highlight-pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 14px;
      border-radius: 999px;
      font-size: 13px;
      font-weight: 600;
      background: rgba(79, 70, 229, 0.12);
      color: #4338ca;
      border: 1px solid rgba(79, 70, 229, 0.35);
    }
    [data-theme="dark"] .att-date-highlight-pill {
      background: rgba(99, 102, 241, 0.2);
      color: #c7d2fe;
      border-color: rgba(129, 140, 248, 0.45);
    }
    .att-date-input-active {
      border-color: #6366f1 !important;
      box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.18) !important;
      font-weight: 600;
    }
    .att-history-stat-card {
      padding: 16px 18px;
      height: 100%;
    }
  </style>
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<?php require_once '../includes/admin-sidebar.php'; ?>

<div class="main-content">
  <div class="top-navbar">
    <div class="d-flex align-items-center gap-3">
      <button class="sidebar-toggle" id="sidebarToggle"><i class="bi bi-list"></i></button>
      <span class="page-title">Attendance Management</span>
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

    <?php $initHistoryCourse = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0; ?>
    <div class="glass-card mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="section-title mb-0"><i class="bi bi-calendar3 text-accent"></i> Attendance Date &amp; Course Explorer</h5>
        <span class="att-date-highlight-pill" id="selectedDateHighlight">
          <i class="bi bi-calendar-event-fill"></i>
          <span>Selected Date: <strong id="selectedDateLabel"><?= date('D, d M Y', strtotime($selectedDate)) ?></strong></span>
        </span>
      </div>
      <form id="attendanceFilterForm" method="GET" action="" class="row g-3 align-items-end" onsubmit="event.preventDefault(); fetchAdminAttendance();">
        <div class="col-md-4">
          <label class="form-label-glass" for="historyCourseFilter">Course Filter</label>
          <select id="historyCourseFilter" name="course_id" class="form-select form-select-glass">
            <option value="0" <?= $initHistoryCourse === 0 ? 'selected' : '' ?>>All Enrolled Courses</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?= $c['id'] ?>" <?= $initHistoryCourse == $c['id'] ? 'selected' : '' ?>><?= sanitize($c['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label-glass" for="historyDateInput">Select Any Date</label>
          <input type="date" id="historyDateInput" name="attendance_date" class="form-control form-control-glass att-date-input-active" value="<?= htmlspecialchars($selectedDate) ?>">
        </div>
        <div class="col-md-4 d-flex flex-wrap gap-2">
          <button type="button" class="btn-glass btn-sm px-3" id="prevDateBtn" title="Previous Day"><i class="bi bi-chevron-left"></i> Prev</button>
          <button type="button" class="btn-glass btn-sm px-3" id="nextDateBtn" title="Next Day">Next <i class="bi bi-chevron-right"></i></button>
          <button type="button" class="btn-glass btn-sm px-3" id="todayDateBtn" title="Jump to Today">Today</button>
          <button type="submit" class="btn-primary-glow btn-sm px-3 ms-auto" id="loadHistoryBtn"><i class="bi bi-arrow-repeat"></i> Refresh</button>
        </div>
      </form>
    </div>

    <!-- DATE SUMMARY STATISTICS -->
    <div class="row g-3 mb-4" id="adminDateStatsRow">
      <div class="col-6 col-xl-3">
        <div class="glass-card att-history-stat-card">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="text-secondary small fw-semibold">Total Students</div>
              <div class="fs-3 fw-bold mt-1" id="statTotalStudents">--</div>
            </div>
            <div class="stat-icon-box" style="background:rgba(79,70,229,0.12); color:#4f46e5;"><i class="bi bi-people-fill"></i></div>
          </div>
          <small class="text-secondary" id="statRecordsNote">Records on selected date</small>
        </div>
      </div>
      <div class="col-6 col-xl-3">
        <div class="glass-card att-history-stat-card">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="text-secondary small fw-semibold">Present Students</div>
              <div class="fs-3 fw-bold mt-1 text-success" id="statPresentStudents">--</div>
            </div>
            <div class="stat-icon-box" style="background:rgba(16,185,129,0.12); color:#10b981;"><i class="bi bi-check-circle-fill"></i></div>
          </div>
          <small class="text-secondary" id="statLateNote">Late: 0</small>
        </div>
      </div>
      <div class="col-6 col-xl-3">
        <div class="glass-card att-history-stat-card">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="text-secondary small fw-semibold">Absent Students</div>
              <div class="fs-3 fw-bold mt-1 text-danger" id="statAbsentStudents">--</div>
            </div>
            <div class="stat-icon-box" style="background:rgba(239,68,68,0.12); color:#ef4444;"><i class="bi bi-x-circle-fill"></i></div>
          </div>
          <small class="text-secondary">Marked absent on date</small>
        </div>
      </div>
      <div class="col-6 col-xl-3">
        <div class="glass-card att-history-stat-card">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="text-secondary small fw-semibold">Attendance Rate</div>
              <div class="fs-3 fw-bold mt-1 text-primary" id="statAttendancePct">--%</div>
            </div>
            <div class="stat-icon-box" style="background:rgba(59,130,246,0.12); color:#3b82f6;"><i class="bi bi-graph-up-arrow"></i></div>
          </div>
          <small class="text-secondary">Present / Total</small>
        </div>
      </div>
    </div>

    <!-- DATE-WISE ATTENDANCE HISTORY -->
    <div class="glass-card mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="section-title mb-0"><i class="bi bi-clock-history text-accent"></i> Date-wise Attendance Records</h5>
        <div class="d-flex align-items-center gap-2">
          <span id="historyLoadingIndicator" class="spinner-border spinner-border-sm text-primary d-none" role="status" aria-label="Loading attendance"></span>
          <span class="badge badge-glass badge-blue" id="historyCountBadge">Loading...</span>
        </div>
      </div>
      <div class="table-responsive">
        <table class="glass-table" id="adminHistoryTable">
          <thead>
            <tr>
              <th>Student Name</th>
              <th>Student ID &amp; Email</th>
              <th>Enrolled Course</th>
              <th>Attendance Status</th>
              <th>Attendance Date</th>
            </tr>
          </thead>
          <tbody id="historyTableBody">
            <tr>
              <td colspan="5" class="text-center py-4 text-secondary">Loading attendance records...</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="glass-card">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h5 class="section-title mb-0"><i class="bi bi-calendar-check-fill text-accent"></i> Mark / Update Attendance</h5>
        <span class="small text-secondary" id="markContextHint">Course: <strong><?= sanitize($courses[0]['title'] ?? 'Course') ?></strong> &bull; Date: <strong><?= htmlspecialchars($selectedDate) ?></strong></span>
      </div>
      <form method="POST" action="" id="markAttendanceForm">
        <input type="hidden" name="course_id" id="markCourseInput" value="<?= $selectedCourse ?>">
        <input type="hidden" name="attendance_date" id="markDateInput" value="<?= htmlspecialchars($selectedDate) ?>">

        <div class="table-responsive mb-4">
          <table class="glass-table">
            <thead>
              <tr>
                <th>Student ID</th>
                <th>Name</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($students)): ?>
                <tr><td colspan="3" class="text-center py-4 text-secondary">No enrolled students found for this course.</td></tr>
              <?php else: ?>
                <?php foreach ($students as $s): ?>
                  <?php $st = $s['current_status'] ?? 'present'; ?>
                  <tr>
                    <td><span class="badge badge-glass badge-blue"><?= $s['student_id'] ?></span></td>
                    <td class="fw-bold"><?= sanitize($s['name']) ?></td>
                    <td>
                      <div class="attendance-status-group" role="group" aria-label="Attendance status for <?= sanitize($s['name']) ?>">
                        <input type="radio" class="att-radio" name="attendance[<?= $s['id'] ?>]" id="p_<?= $s['id'] ?>" value="present" <?= $st == 'present' ? 'checked' : '' ?>>
                        <label class="att-status-btn att-present" for="p_<?= $s['id'] ?>"><i class="bi bi-check-circle-fill"></i>Present</label>

                        <input type="radio" class="att-radio" name="attendance[<?= $s['id'] ?>]" id="a_<?= $s['id'] ?>" value="absent" <?= $st == 'absent' ? 'checked' : '' ?>>
                        <label class="att-status-btn att-absent" for="a_<?= $s['id'] ?>"><i class="bi bi-x-circle-fill"></i>Absent</label>

                        <input type="radio" class="att-radio" name="attendance[<?= $s['id'] ?>]" id="l_<?= $s['id'] ?>" value="late" <?= $st == 'late' ? 'checked' : '' ?>>
                        <label class="att-status-btn att-late" for="l_<?= $s['id'] ?>"><i class="bi bi-clock-fill"></i>Late</label>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if (!empty($students)): ?>
          <button type="submit" name="mark_attendance" class="btn-primary-glow"><i class="bi bi-save"></i> Save Attendance</button>
        <?php endif; ?>
      </form>
    </div>

    <!-- Live Lecture Digital Join Audit -->
    <div class="glass-card mt-4">
      <h5 class="section-title mb-3"><i class="bi bi-broadcast text-danger me-2"></i> Live Lecture Digital Join Logs</h5>
      <div class="table-responsive">
        <table class="glass-table">
          <thead>
            <tr>
              <th>Student</th>
              <th>Lecture Topic</th>
              <th>Course</th>
              <th>Join Timestamp</th>
              <th>Platform</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($liveJoinLogs)): ?>
              <tr><td colspan="6" class="text-center py-4 text-secondary">No live lecture join events recorded yet.</td></tr>
            <?php else: ?>
              <?php foreach ($liveJoinLogs as $lj): ?>
                <tr>
                  <td>
                    <div class="fw-bold"><?= sanitize($lj['student_name']) ?></div>
                    <small class="text-secondary"><?= $lj['student_code'] ?></small>
                  </td>
                  <td class="fw-bold" style="color: #1e1b4b;"><?= sanitize($lj['lecture_topic']) ?></td>
                  <td><span class="badge badge-glass badge-blue"><?= $lj['course_code'] ?></span> <?= sanitize($lj['course_title']) ?></td>
                  <td><i class="bi bi-clock me-1 text-accent"></i> <?= formatDateTime($lj['joined_at']) ?></td>
                  <td><span class="badge bg-light text-secondary border"><?= sanitize($lj['platform']) ?></span></td>
                  <td><span class="badge badge-glass badge-green"><i class="bi bi-check-circle-fill me-1"></i> Join Verified</span></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
<script>
(function () {
  const courseSelect = document.getElementById('historyCourseFilter');
  const dateInput = document.getElementById('historyDateInput');
  const prevBtn = document.getElementById('prevDateBtn');
  const nextBtn = document.getElementById('nextDateBtn');
  const todayBtn = document.getElementById('todayDateBtn');
  const selectedDateLabel = document.getElementById('selectedDateLabel');
  const loadingEl = document.getElementById('historyLoadingIndicator');
  const countBadge = document.getElementById('historyCountBadge');
  const tbody = document.getElementById('historyTableBody');

  const statTotal = document.getElementById('statTotalStudents');
  const statPresent = document.getElementById('statPresentStudents');
  const statAbsent = document.getElementById('statAbsentStudents');
  const statPct = document.getElementById('statAttendancePct');
  const statLateNote = document.getElementById('statLateNote');
  const statRecordsNote = document.getElementById('statRecordsNote');

  const markForm = document.getElementById('markAttendanceForm');
  const markCourseInput = document.getElementById('markCourseInput');
  const markDateInput = document.getElementById('markDateInput');
  const markContextHint = document.getElementById('markContextHint');

  function escHtml(v) {
    return String(v ?? '').replace(/[&<>"']/g, ch => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));
  }

  function shiftIsoDate(iso, deltaDays) {
    const base = /^\d{4}-\d{2}-\d{2}$/.test(iso) ? iso : new Date().toISOString().slice(0, 10);
    const dt = new Date(base + 'T12:00:00Z');
    dt.setUTCDate(dt.getUTCDate() + deltaDays);
    return dt.toISOString().slice(0, 10);
  }

  function formatDisplayDate(iso) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(iso)) return iso;
    const dt = new Date(iso + 'T12:00:00Z');
    return dt.toLocaleDateString('en-GB', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric', timeZone: 'UTC' });
  }

  function statusBadgeHtml(status) {
    const st = String(status || '').toLowerCase();
    if (st === 'present') {
      return '<span class="badge badge-glass badge-green"><i class="bi bi-check-circle-fill me-1"></i>Present</span>';
    }
    if (st === 'absent') {
      return '<span class="badge badge-glass badge-red"><i class="bi bi-x-circle-fill me-1"></i>Absent</span>';
    }
    return '<span class="badge badge-glass badge-orange"><i class="bi bi-clock-fill me-1"></i>Late</span>';
  }

  function renderMarkRoster(roster, courseId, dateVal) {
    if (!markForm) return;
    if (markCourseInput) markCourseInput.value = String(courseId);
    if (markDateInput) markDateInput.value = dateVal;
    const selectedOpt = courseSelect ? Array.from(courseSelect.options).find(o => Number(o.value) === Number(courseId)) : null;
    if (markContextHint) {
      markContextHint.innerHTML = 'Course: <strong>' + escHtml(selectedOpt ? selectedOpt.text : ('Course #' + courseId)) + '</strong> &bull; Date: <strong>' + escHtml(dateVal) + '</strong>';
    }
    const markTbody = markForm.querySelector('tbody');
    if (!markTbody || !Array.isArray(roster)) return;
    if (roster.length === 0) {
      markTbody.innerHTML = '<tr><td colspan="3" class="text-center py-4 text-secondary">No enrolled students found for this course.</td></tr>';
      return;
    }
    markTbody.innerHTML = roster.map(s => {
      const st = s.current_status || 'present';
      const sid = Number(s.id);
      return `
        <tr>
          <td><span class="badge badge-glass badge-blue">${escHtml(s.student_id)}</span></td>
          <td class="fw-bold">${escHtml(s.name)}</td>
          <td>
            <div class="attendance-status-group" role="group" aria-label="Attendance status for ${escHtml(s.name)}">
              <input type="radio" class="att-radio" name="attendance[${sid}]" id="p_${sid}" value="present" ${st === 'present' ? 'checked' : ''}>
              <label class="att-status-btn att-present" for="p_${sid}"><i class="bi bi-check-circle-fill"></i>Present</label>
              <input type="radio" class="att-radio" name="attendance[${sid}]" id="a_${sid}" value="absent" ${st === 'absent' ? 'checked' : ''}>
              <label class="att-status-btn att-absent" for="a_${sid}"><i class="bi bi-x-circle-fill"></i>Absent</label>
              <input type="radio" class="att-radio" name="attendance[${sid}]" id="l_${sid}" value="late" ${st === 'late' ? 'checked' : ''}>
              <label class="att-status-btn att-late" for="l_${sid}"><i class="bi bi-clock-fill"></i>Late</label>
            </div>
          </td>
        </tr>`;
    }).join('');
  }

  let fetchSeq = 0;
  window.fetchAdminAttendance = async function () {
    const dateVal = (dateInput && dateInput.value) ? dateInput.value : new Date().toISOString().slice(0, 10);
    const courseId = courseSelect ? Number(courseSelect.value || 0) : 0;
    const seq = ++fetchSeq;

    if (selectedDateLabel) selectedDateLabel.textContent = formatDisplayDate(dateVal);
    if (loadingEl) loadingEl.classList.remove('d-none');

    try {
      const res = await fetch(`../api/attendance.php?date=${encodeURIComponent(dateVal)}&course_id=${encodeURIComponent(courseId)}`, {
        credentials: 'same-origin'
      });
      const data = await res.json();
      if (seq !== fetchSeq) return;
      if (!data.success) throw new Error(data.message || 'Unable to load attendance.');

      const stats = data.stats || {};
      const records = Array.isArray(data.records) ? data.records : [];

      if (selectedDateLabel) selectedDateLabel.textContent = data.formatted_date || formatDisplayDate(dateVal);
      if (statTotal) statTotal.textContent = String(stats.total_students ?? 0);
      if (statPresent) statPresent.textContent = String(stats.present ?? 0);
      if (statAbsent) statAbsent.textContent = String(stats.absent ?? 0);
      if (statPct) statPct.textContent = (Number(stats.percentage ?? 0)).toFixed(1) + '%';
      if (statLateNote) statLateNote.textContent = 'Late: ' + (stats.late ?? 0);
      if (statRecordsNote) statRecordsNote.textContent = (stats.total_records ?? records.length) + ' attendance entry(s)';

      if (countBadge) {
        countBadge.textContent = records.length + ' Record' + (records.length === 1 ? '' : 's');
      }

      if (records.length === 0) {
        tbody.innerHTML = `
          <tr>
            <td colspan="5" class="text-center py-5">
              <div class="d-inline-flex flex-column align-items-center gap-2 text-secondary">
                <i class="bi bi-calendar-x fs-2 text-primary opacity-75"></i>
                <div class="fw-semibold">No attendance records found for ${escHtml(data.formatted_date || dateVal)}.</div>
                <small>Select another date from the calendar above or mark attendance for this date below.</small>
              </div>
            </td>
          </tr>`;
      } else {
        tbody.innerHTML = records.map(r => `
          <tr>
            <td class="fw-bold">${escHtml(r.student_name)}</td>
            <td>
              <div class="d-flex flex-column">
                <span><span class="badge badge-glass badge-blue">${escHtml(r.student_code)}</span></span>
                <small class="text-secondary mt-1">${escHtml(r.student_email)}</small>
              </div>
            </td>
            <td>
              <span class="badge badge-glass badge-purple me-1">${escHtml(r.course_code)}</span>
              <span>${escHtml(r.course_title)}</span>
            </td>
            <td>${statusBadgeHtml(r.status)}</td>
            <td><span class="small fw-semibold">${escHtml(r.formatted_date || r.date)}</span></td>
          </tr>`).join('');
      }

      if (courseId > 0 && Array.isArray(data.roster)) {
        renderMarkRoster(data.roster, courseId, dateVal);
      } else if (markCourseInput && Number(markCourseInput.value) > 0) {
        if (markDateInput) markDateInput.value = dateVal;
        const activeMarkCourse = Number(markCourseInput.value);
        fetch(`../api/attendance.php?date=${encodeURIComponent(dateVal)}&course_id=${encodeURIComponent(activeMarkCourse)}`, {
          credentials: 'same-origin'
        }).then(r => r.json()).then(rData => {
          if (seq === fetchSeq && rData && rData.success && Array.isArray(rData.roster)) {
            renderMarkRoster(rData.roster, activeMarkCourse, dateVal);
          }
        }).catch(() => {});
      }
    } catch (err) {
      if (seq !== fetchSeq) return;
      console.error('Attendance load failed:', err);
      if (tbody) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-danger">Failed to load attendance records. Please try again.</td></tr>';
      }
    } finally {
      if (seq === fetchSeq && loadingEl) {
        loadingEl.classList.add('d-none');
      }
    }
  };

  if (dateInput) {
    dateInput.addEventListener('change', () => window.fetchAdminAttendance());
  }
  if (courseSelect) {
    courseSelect.addEventListener('change', () => window.fetchAdminAttendance());
  }
  if (prevBtn && dateInput) {
    prevBtn.addEventListener('click', () => {
      dateInput.value = shiftIsoDate(dateInput.value, -1);
      window.fetchAdminAttendance();
    });
  }
  if (nextBtn && dateInput) {
    nextBtn.addEventListener('click', () => {
      dateInput.value = shiftIsoDate(dateInput.value, 1);
      window.fetchAdminAttendance();
    });
  }
  if (todayBtn && dateInput) {
    todayBtn.addEventListener('click', () => {
      const now = new Date();
      const y = now.getFullYear();
      const m = String(now.getMonth() + 1).padStart(2, '0');
      const d = String(now.getDate()).padStart(2, '0');
      dateInput.value = `${y}-${m}-${d}`;
      window.fetchAdminAttendance();
    });
  }

  window.fetchAdminAttendance();
})();
</script>
</body>
</html>
