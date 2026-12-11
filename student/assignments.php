<?php
require_once '../includes/session-check.php';

$successMsg = '';
$errorMsg = '';
$studentId = (int)$_SESSION['student_id'];

// Traditional fallback POST handler (if JS disabled)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_assignment'])) {
    $assignmentId = (int)$_POST['assignment_id'];
    $textAnswer = isset($_POST['text_answer']) ? trim(sanitize($_POST['text_answer'])) : '';
    $hasFile = isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] === UPLOAD_ERR_OK;

    $stmtPrev = $pdo->prepare('SELECT * FROM assignment_submissions WHERE assignment_id = ? AND student_id = ?');
    $stmtPrev->execute([$assignmentId, $studentId]);
    $prevSub = $stmtPrev->fetch();

    if (!$hasFile && empty($textAnswer) && (!$prevSub || empty($prevSub['file_name']))) {
        $errorMsg = 'Please choose a file or enter a text answer before submitting.';
    } else {
        $stmtChk = $pdo->prepare('SELECT a.*, COALESCE(sad.due_date, a.due_date) AS effective_due_date, c.title as course_title, e.id as enrollment_id 
                                  FROM assignments a 
                                  JOIN courses c ON a.course_id = c.id
                                  JOIN enrollments e ON a.course_id = e.course_id 
                                  LEFT JOIN student_assignment_deadlines sad ON sad.assignment_id = a.id AND sad.student_id = ?
                                  WHERE a.id = ? AND e.student_id = ? AND e.status = "enrolled"');
        $stmtChk->execute([$studentId, $assignmentId, $studentId]);
        $assignData = $stmtChk->fetch();

        if (!$assignData) {
            $errorMsg = 'Invalid assignment or you are not enrolled in this course.';
        } else {
            $isOverdue = (strtotime($assignData['effective_due_date']) < time());
            $status = $isOverdue ? 'late' : 'submitted';

            $storedFilename = $prevSub ? ($prevSub['stored_filename'] ?: $prevSub['file_name']) : null;
            $originalFilename = $prevSub ? ($prevSub['original_filename'] ?: $storedFilename) : null;
            $relativePath = $prevSub ? $prevSub['file_path'] : ($storedFilename ? 'assignments/' . $storedFilename : null);
            $fileSize = $prevSub ? (int)$prevSub['file_size'] : null;

            $fileUploadSuccess = true;

            if ($hasFile) {
                $file = $_FILES['submission_file'];
                $rawName = basename($file['name']);
                $ext = strtolower(pathinfo($rawName, PATHINFO_EXTENSION));
                $allowedExts = ['pdf', 'doc', 'docx', 'zip'];
                $maxBytes = 10 * 1024 * 1024; // 10 MB

                if (!in_array($ext, $allowedExts)) {
                    $errorMsg = 'Unsupported file format (.' . htmlspecialchars($ext) . '). Allowed: PDF, DOC, DOCX, ZIP.';
                    $fileUploadSuccess = false;
                } elseif ($file['size'] > $maxBytes) {
                    $errorMsg = 'File size exceeds maximum allowed limit of 10 MB.';
                    $fileUploadSuccess = false;
                } else {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_file($finfo, $file['tmp_name']);
                    finfo_close($finfo);

                    $allowedMimes = [
                        'application/pdf', 'application/x-pdf', 'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/zip', 'application/x-zip-compressed', 'multipart/x-zip',
                        'application/octet-stream', 'application/x-download'
                    ];

                    if (!in_array($mime, $allowedMimes)) {
                        $errorMsg = 'Security validation failed: Invalid file type (' . htmlspecialchars($mime) . ').';
                        $fileUploadSuccess = false;
                    } else {
                        $studentDir = UPLOAD_PATH . 'assignments/' . $studentId . '/';
                        if (!is_dir($studentDir)) {
                            mkdir($studentDir, 0777, true);
                        }

                        if ($prevSub && !empty($prevSub['file_path'])) {
                            $oldPath = UPLOAD_PATH . ltrim($prevSub['file_path'], '/\\');
                            if (file_exists($oldPath) && is_file($oldPath)) {
                                @unlink($oldPath);
                            }
                        }

                        $safeOriginalName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $rawName);
                        $uniqueName = 'assign_' . $assignmentId . '_st_' . $studentId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                        $targetFile = $studentDir . $uniqueName;

                        if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                            $originalFilename = $safeOriginalName;
                            $storedFilename = $uniqueName;
                            $relativePath = 'assignments/' . $studentId . '/' . $uniqueName;
                            $fileSize = (int)$file['size'];
                        } else {
                            $errorMsg = 'Failed to move uploaded file to destination directory.';
                            $fileUploadSuccess = false;
                        }
                    }
                }
            }

            if ($fileUploadSuccess) {
                try {
                    if ($prevSub) {
                        $stmtUp = $pdo->prepare('UPDATE assignment_submissions 
                            SET file_name = ?, original_filename = ?, stored_filename = ?, file_path = ?, file_size = ?, text_answer = ?, submitted_at = NOW(), status = ? 
                            WHERE id = ?');
                        $stmtUp->execute([
                            $storedFilename,
                            $originalFilename,
                            $storedFilename,
                            $relativePath,
                            $fileSize,
                            $textAnswer,
                            $status,
                            $prevSub['id']
                        ]);
                        $successMsg = 'Assignment resubmitted successfully!';
                    } else {
                        $stmtIns = $pdo->prepare('INSERT INTO assignment_submissions 
                            (assignment_id, student_id, file_name, original_filename, stored_filename, file_path, file_size, text_answer, submitted_at, status) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)');
                        $stmtIns->execute([
                            $assignmentId,
                            $studentId,
                            $storedFilename,
                            $originalFilename,
                            $storedFilename,
                            $relativePath,
                            $fileSize,
                            $textAnswer,
                            $status
                        ]);
                        $successMsg = 'Assignment submitted successfully!';
                    }

                    $notifTitle = "✅ Assignment Submitted: " . $assignData['title'];
                    $fileNote = $originalFilename ? " with attachment '{$originalFilename}'" : "";
                    $notifMsg = "Your submission for {$assignData['course_title']}{$fileNote} was received on " . date('d M Y, h:i A') . ". Status: " . ucfirst($status) . ".";
                    $stmtN = $pdo->prepare('INSERT INTO notifications (student_id, title, message, type) VALUES (?, ?, ?, "success")');
                    $stmtN->execute([$studentId, $notifTitle, $notifMsg]);

                } catch (PDOException $e) {
                    $errorMsg = 'Error saving submission: ' . $e->getMessage();
                }
            }
        }
    }
}

// Ensure any missing per-student deadlines are initialized (>= account creation + 48 hours) without resetting existing ones
ensureStudentAssignmentDeadlines($pdo, $studentId);

// Fetch all assignments for enrolled courses with complete submission status and per-student deadline
$stmt = $pdo->prepare('SELECT a.*, COALESCE(sad.due_date, a.due_date) AS due_date, c.title as course_title, c.course_code,
  s.id as submission_id, s.submitted_at, s.marks_obtained, s.feedback, s.status as sub_status,
  s.file_name, s.original_filename, s.stored_filename, s.file_path, s.file_size, s.text_answer
  FROM assignments a 
  JOIN courses c ON a.course_id = c.id 
  JOIN enrollments e ON a.course_id = e.course_id 
  LEFT JOIN student_assignment_deadlines sad ON sad.assignment_id = a.id AND sad.student_id = ?
  LEFT JOIN assignment_submissions s ON a.id = s.assignment_id AND s.student_id = ? 
  WHERE e.student_id = ? AND e.status = "enrolled"
  ORDER BY COALESCE(sad.due_date, a.due_date) ASC');
$stmt->execute([$studentId, $studentId, $studentId]);
$assignments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Assignments - EduLearn</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <script src="../assets/js/theme.js"></script>
  <style>
    .submit-assignment-btn,
    .submit-assignment-btn:hover,
    .submit-assignment-btn:focus,
    .submit-assignment-btn:active,
    .submit-assignment-btn span {
      color: #FFFFFF !important;
      font-weight: 700 !important;
      text-decoration: none !important;
    }
    .submit-assignment-btn i,
    .submit-assignment-btn svg {
      color: #FFFFFF !important;
      fill: currentColor !important;
    }
    .upload-zone {
      border: 2px dashed rgba(255, 255, 255, 0.18);
      background: rgba(255, 255, 255, 0.03);
      border-radius: 12px;
      padding: 24px;
      text-align: center;
      transition: all 0.25s ease;
      cursor: pointer;
    }
    .upload-zone:hover, .upload-zone.dragover {
      border-color: #6366f1;
      background: rgba(99, 102, 241, 0.08);
    }
    .file-preview-card {
      background: rgba(255, 255, 255, 0.06);
      border: 1px solid rgba(255, 255, 255, 0.15);
      border-radius: 10px;
      padding: 12px 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    /* Modal Stacking Context & Backdrop Hierarchy */
    .modal {
      z-index: 1060 !important;
    }
    .modal-backdrop {
      z-index: 1050 !important;
    }
    .modal-dialog {
      z-index: 1061 !important;
      pointer-events: none;
    }
    .modal-content {
      pointer-events: auto !important;
    }
    body:not(.modal-open) {
      overflow-y: auto !important;
      padding-right: 0 !important;
    }
  </style>
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<?php require_once '../includes/student-sidebar.php'; ?>

<div class="main-content">
  <div class="top-navbar">
    <div class="d-flex align-items-center gap-3">
      <button class="sidebar-toggle" id="sidebarToggle"><i class="bi bi-list"></i></button>
      <span class="page-title">Assignments</span>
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
    <!-- Dynamic / Server Alerts -->
    <div id="pageAlertContainer">
      <?php if ($successMsg): ?><div class="alert-glass success mb-4 auto-hide"><i class="bi bi-check-circle-fill me-2"></i> <?= $successMsg ?></div><?php endif; ?>
      <?php if ($errorMsg): ?><div class="alert-glass error mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $errorMsg ?></div><?php endif; ?>
    </div>

    <h5 class="section-title mb-4"><i class="bi bi-clipboard-fill text-accent"></i> My Course Assignments</h5>

    <div class="row g-4" id="assignmentsList">
      <?php if (empty($assignments)): ?>
        <div class="col-12 text-center py-5">
          <p class="text-secondary">No assignments published for your courses yet.</p>
        </div>
      <?php else: ?>
        <?php foreach ($assignments as $a): ?>
          <div class="col-md-6" id="assignmentCol_<?= $a['id'] ?>">
            <div class="glass-card h-100 d-flex flex-column justify-content-between" id="card_<?= $a['id'] ?>">
              <div>
                <div class="d-flex justify-content-between align-items-start mb-2">
                  <span class="badge badge-glass badge-purple"><?= sanitize($a['course_title']) ?></span>
                  <span id="badge_status_<?= $a['id'] ?>">
                    <?php if ($a['submission_id']): ?>
                      <?php if ($a['sub_status'] === 'graded' || $a['marks_obtained'] !== null): ?>
                        <span class="badge badge-glass badge-green"><i class="bi bi-patch-check-fill me-1"></i>Reviewed</span>
                      <?php elseif ($a['sub_status'] === 'late'): ?>
                        <span class="badge badge-glass badge-orange"><i class="bi bi-clock-history me-1"></i>Submitted Late</span>
                      <?php else: ?>
                        <span class="badge badge-glass badge-green"><i class="bi bi-check-circle-fill me-1"></i>Submitted</span>
                      <?php endif; ?>
                    <?php elseif (strtotime($a['due_date']) < time()): ?>
                      <span class="badge badge-glass badge-red"><i class="bi bi-exclamation-octagon me-1"></i>Overdue</span>
                    <?php else: ?>
                      <span class="badge badge-glass badge-orange"><i class="bi bi-hourglass-split me-1"></i>Pending</span>
                    <?php endif; ?>
                  </span>
                </div>

                <h6 class="fw-bold mb-2"><?= sanitize($a['title']) ?></h6>
                <p class="text-secondary small mb-3"><?= nl2br(sanitize($a['description'])) ?></p>

                <div class="d-flex flex-wrap gap-3 mb-2 small text-secondary">
                  <span><i class="bi bi-calendar-event me-1"></i>Due: <?= formatDateTime($a['due_date']) ?></span>
                  <span><i class="bi bi-award me-1"></i>Max Marks: <?= $a['max_marks'] ?></span>
                </div>

                <?php if (!$a['submission_id']): ?>
                  <?php
                    $diffSec = strtotime($a['due_date']) - time();
                    $absSec = abs($diffSec);
                    $d = intdiv($absSec, 86400);
                    $h = intdiv($absSec % 86400, 3600);
                    $m = intdiv($absSec % 3600, 60);
                    $parts = [];
                    if ($d > 0) $parts[] = "{$d}d";
                    if ($h > 0 || $d > 0) $parts[] = "{$h}hr";
                    $parts[] = max(1, $m) . "min";
                    $initialText = $diffSec >= 0
                      ? implode(' ', $parts) . ' remaining'
                      : 'Overdue by ' . implode(' ', $parts);
                  ?>
                  <div class="mb-3">
                    <span id="countdown_<?= $a['id'] ?>"
                          class="badge badge-glass <?= $diffSec >= 0 ? 'badge-blue' : 'badge-red' ?> deadline-countdown"
                          data-assignment-id="<?= $a['id'] ?>"
                          data-due-iso="<?= date('c', strtotime($a['due_date'])) ?>"
                          data-submitted="0">
                      <i class="bi <?= $diffSec >= 0 ? 'bi-hourglass-split' : 'bi-exclamation-triangle-fill' ?> me-1"></i>
                      <span class="countdown-text"><?= $initialText ?></span>
                    </span>
                  </div>
                <?php else: ?>
                  <div class="mb-3 d-none" id="countdownWrap_<?= $a['id'] ?>">
                    <span id="countdown_<?= $a['id'] ?>" data-submitted="1"></span>
                  </div>
                <?php endif; ?>

                <!-- Submission Details Container -->
                <div id="subDetails_<?= $a['id'] ?>" class="<?= $a['submission_id'] ? '' : 'd-none' ?>">
                  <div class="p-3 rounded-3 mb-3" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08);">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                      <span class="small text-secondary" id="subDate_<?= $a['id'] ?>">
                        <i class="bi bi-calendar-check me-1 text-accent"></i>Submitted: <?= $a['submitted_at'] ? formatDateTime($a['submitted_at']) : '' ?>
                      </span>
                      <span id="gradeBadge_<?= $a['id'] ?>">
                        <?php if ($a['marks_obtained'] !== null): ?>
                          <span class="badge badge-glass badge-green">Grade: <?= $a['marks_obtained'] ?> / <?= $a['max_marks'] ?></span>
                        <?php else: ?>
                          <span class="badge badge-glass badge-orange">Awaiting Evaluation</span>
                        <?php endif; ?>
                      </span>
                    </div>

                    <!-- File Pill -->
                    <div id="subFilePill_<?= $a['id'] ?>">
                      <?php if ($a['file_name'] || $a['original_filename']): 
                        $dispName = $a['original_filename'] ?: $a['file_name'];
                        $dispExt = strtolower(pathinfo($dispName, PATHINFO_EXTENSION));
                        $fIcon = 'bi-file-earmark-text';
                        if ($dispExt === 'pdf') $fIcon = 'bi-file-earmark-pdf-fill text-danger';
                        elseif (in_array($dispExt, ['doc','docx'])) $fIcon = 'bi-file-earmark-word-fill text-primary';
                        elseif ($dispExt === 'zip') $fIcon = 'bi-file-earmark-zip-fill text-warning';
                      ?>
                        <div class="d-flex align-items-center justify-content-between p-2 rounded-2 mt-2" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.12);">
                          <div class="d-flex align-items-center gap-2 overflow-hidden me-2">
                            <i class="bi <?= $fIcon ?> fs-4"></i>
                            <div class="text-truncate">
                              <div class="small fw-semibold text-truncate"><?= sanitize($dispName) ?></div>
                              <div class="text-secondary" style="font-size: 11px;"><?= $a['file_size'] ? formatFileSize($a['file_size']) : 'Uploaded File' ?></div>
                            </div>
                          </div>
                          <div class="d-flex gap-1 flex-shrink-0">
                            <?php if ($dispExt === 'pdf'): ?>
                              <a href="download-submission.php?id=<?= $a['submission_id'] ?>&view=1" target="_blank" class="btn-glass btn-sm py-1 px-2" title="View PDF"><i class="bi bi-eye"></i> View</a>
                            <?php endif; ?>
                            <a href="download-submission.php?id=<?= $a['submission_id'] ?>" class="btn-glass btn-sm py-1 px-2" title="Download File"><i class="bi bi-download"></i> Download</a>
                          </div>
                        </div>
                      <?php endif; ?>
                    </div>

                    <!-- Text Notes Display -->
                    <div id="subTextDisplay_<?= $a['id'] ?>" class="<?= !empty($a['text_answer']) ? '' : 'd-none' ?>">
                      <div class="mt-2 pt-2 border-top border-secondary border-opacity-25" style="font-size: 12px;">
                        <span class="text-secondary fw-semibold d-block mb-1"><i class="bi bi-chat-left-quote me-1"></i>Your Answer / Notes:</span>
                        <div class="text-light" id="subTextContent_<?= $a['id'] ?>" style="max-height: 60px; overflow-y: auto; white-space: pre-wrap;"><?= nl2br(sanitize($a['text_answer'] ?? '')) ?></div>
                      </div>
                    </div>

                    <?php if ($a['marks_obtained'] !== null && $a['feedback']): ?>
                      <div class="alert-glass success p-2 mt-2 mb-0" style="font-size:12px;">
                        <strong>Feedback:</strong> <?= sanitize($a['feedback']) ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <div class="pt-3 border-top border-secondary border-opacity-25 text-end">
                <button class="btn-primary-glow btn-sm submit-assignment-btn" id="actionBtn_<?= $a['id'] ?>" data-bs-toggle="modal" data-bs-target="#submitModal<?= $a['id'] ?>">
                  <i class="bi <?= $a['submission_id'] ? 'bi-arrow-repeat' : 'bi-upload' ?> me-1"></i> 
                  <span id="actionBtnText_<?= $a['id'] ?>"><?= $a['submission_id'] ? 'Resubmit Assignment' : 'Submit Assignment' ?></span>
                </button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ================= SUBMISSION MODALS (Root level to prevent stacking context overlap) ================= -->
<?php if (!empty($assignments)): ?>
  <?php foreach ($assignments as $a): ?>
    <div class="modal fade modal-glass" id="submitModal<?= $a['id'] ?>" tabindex="-1" aria-hidden="true" data-bs-backdrop="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalTitle_<?= $a['id'] ?>">
              <i class="bi <?= $a['submission_id'] ? 'bi-arrow-repeat' : 'bi-cloud-upload' ?> text-accent me-2"></i>
              <?= $a['submission_id'] ? 'Resubmit' : 'Submit' ?>: <?= sanitize($a['title']) ?>
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="forceCleanupBackdrops()"></button>
          </div>
          <form id="submitForm_<?= $a['id'] ?>" onsubmit="return handleAssignmentSubmit(event, <?= $a['id'] ?>)">
            <div class="modal-body">
              <input type="hidden" name="assignment_id" value="<?= $a['id'] ?>">
              <input type="hidden" id="hasPrevFile_<?= $a['id'] ?>" value="<?= (!empty($a['file_name']) || !empty($a['original_filename'])) ? '1' : '0' ?>">

              <!-- File Upload Section -->
              <div class="mb-4">
                <label class="form-label-glass fw-semibold mb-2">Upload File (PDF, DOC, DOCX, ZIP)</label>
                <div class="upload-zone position-relative" id="dropzone_<?= $a['id'] ?>" onclick="triggerFileInput(<?= $a['id'] ?>)">
                  <input type="file" name="submission_file" id="fileInput_<?= $a['id'] ?>" class="d-none" accept=".pdf,.doc,.docx,.zip" onchange="handleFileSelect(this, <?= $a['id'] ?>)">
                  
                  <div id="uploadPrompt_<?= $a['id'] ?>">
                    <div class="mb-2"><i class="bi bi-cloud-arrow-up-fill text-accent" style="font-size: 2.2rem;"></i></div>
                    <div class="fw-medium text-light mb-1">Click to browse or drop file here</div>
                    <div class="small text-secondary mb-3">Supported: PDF, DOC, DOCX, ZIP &bull; Max 10 MB</div>
                    <button type="button" class="btn-glass btn-sm px-3" onclick="event.stopPropagation(); triggerFileInput(<?= $a['id'] ?>)">
                      <i class="bi bi-folder2-open me-1"></i> Choose File
                    </button>
                  </div>

                  <div id="filePreview_<?= $a['id'] ?>" class="file-preview-card d-none text-start" onclick="event.stopPropagation()">
                    <div class="d-flex align-items-center gap-2 overflow-hidden me-2">
                      <i class="bi bi-file-earmark-check-fill text-accent fs-3" id="fileIcon_<?= $a['id'] ?>"></i>
                      <div class="text-truncate">
                        <div class="fw-semibold text-light text-truncate" id="fileName_<?= $a['id'] ?>"></div>
                        <div class="small text-secondary" id="fileSize_<?= $a['id'] ?>"></div>
                      </div>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                      <button type="button" class="btn-glass btn-sm py-1 px-2" onclick="triggerFileInput(<?= $a['id'] ?>)" title="Change File">
                        <i class="bi bi-arrow-repeat"></i> Change
                      </button>
                      <button type="button" class="btn-glass btn-sm py-1 px-2 text-danger" onclick="removeSelectedFile(<?= $a['id'] ?>)" title="Remove File">
                        <i class="bi bi-x-lg"></i>
                      </button>
                    </div>
                  </div>
                </div>

                <div id="fileError_<?= $a['id'] ?>" class="text-danger small mt-2 d-none"></div>

                <div id="currentFileNote_<?= $a['id'] ?>" class="<?= ($a['submission_id'] && ($a['original_filename'] || $a['file_name'])) ? '' : 'd-none' ?> small text-secondary mt-2">
                  <i class="bi bi-paperclip me-1 text-accent"></i>Current file: <strong id="currentFileText_<?= $a['id'] ?>"><?= sanitize($a['original_filename'] ?: $a['file_name'] ?: '') ?></strong> (leave empty to keep this file)
                </div>
              </div>

              <!-- Text Answer Section -->
              <div class="mb-3">
                <label class="form-label-glass fw-semibold mb-2">Text Answer / Submission Notes (Optional if file uploaded)</label>
                <textarea name="text_answer" id="textAnswer_<?= $a['id'] ?>" class="form-control form-control-glass" rows="4" placeholder="Type your text answer, code snippet, or notes here..."><?= htmlspecialchars($a['text_answer'] ?? '') ?></textarea>
              </div>

              <div id="formAlert_<?= $a['id'] ?>" class="alert-glass error p-2 small mb-0 d-none"></div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn-glass" data-bs-dismiss="modal" onclick="forceCleanupBackdrops()">Cancel</button>
              <button type="submit" id="submitBtn_<?= $a['id'] ?>" class="btn-primary-glow submit-assignment-btn">
                <i class="bi bi-send-fill me-1"></i> Submit Now
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/main.js"></script>
<script>
// ========== BACKDROP & MODAL SAFETY CONTROLLER ==========
function forceCleanupBackdrops() {
  // Check if any modal is currently visible
  const openModals = document.querySelectorAll('.modal.show');
  if (openModals.length === 0) {
    document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('overflow');
    document.body.style.removeProperty('padding-right');
  }
}

function safelyCloseModal(modalEl) {
  if (!modalEl) return;
  try {
    const modalInstance = bootstrap.Modal.getInstance(modalEl) || bootstrap.Modal.getOrCreateInstance(modalEl);
    if (modalInstance) {
      modalInstance.hide();
    }
  } catch (err) {
    console.warn('Modal hide error:', err);
  }
  // Fail-safe cleanup
  setTimeout(forceCleanupBackdrops, 300);
}

// Bind cleanup listeners to all modals and ensure top-level body placement
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.modal').forEach(m => {
    if (m.parentElement !== document.body) {
      document.body.appendChild(m);
    }
    m.addEventListener('hidden.bs.modal', function () {
      forceCleanupBackdrops();
    });
    m.addEventListener('hide.bs.modal', function () {
      setTimeout(forceCleanupBackdrops, 300);
    });
  });
});

// ========== FILE PICKER & PREVIEW ==========
function triggerFileInput(id) {
  const input = document.getElementById('fileInput_' + id);
  if (input) input.click();
}

function formatBytes(bytes) {
  if (!bytes || bytes <= 0) return '0 B';
  const k = 1024;
  const sizes = ['B', 'KB', 'MB', 'GB'];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}

function handleFileSelect(input, id) {
  const fileError = document.getElementById('fileError_' + id);
  const prompt = document.getElementById('uploadPrompt_' + id);
  const preview = document.getElementById('filePreview_' + id);
  const nameEl = document.getElementById('fileName_' + id);
  const sizeEl = document.getElementById('fileSize_' + id);
  const iconEl = document.getElementById('fileIcon_' + id);
  const alertEl = document.getElementById('formAlert_' + id);

  if (fileError) fileError.classList.add('d-none');
  if (alertEl) alertEl.classList.add('d-none');

  if (!input.files || input.files.length === 0) return;

  const file = input.files[0];
  const maxBytes = 10 * 1024 * 1024; // 10 MB
  const ext = file.name.split('.').pop().toLowerCase();
  const allowed = ['pdf', 'doc', 'docx', 'zip'];

  if (!allowed.includes(ext)) {
    if (fileError) {
      fileError.textContent = 'Unsupported file format (.' + ext + '). Only PDF, DOC, DOCX, and ZIP files are allowed.';
      fileError.classList.remove('d-none');
    }
    input.value = '';
    return;
  }

  if (file.size > maxBytes) {
    if (fileError) {
      fileError.textContent = 'File is too large (' + formatBytes(file.size) + '). Maximum allowed size is 10 MB.';
      fileError.classList.remove('d-none');
    }
    input.value = '';
    return;
  }

  nameEl.textContent = file.name;
  sizeEl.textContent = formatBytes(file.size);

  iconEl.className = 'bi fs-3';
  if (ext === 'pdf') {
    iconEl.classList.add('bi-file-earmark-pdf-fill', 'text-danger');
  } else if (ext === 'doc' || ext === 'docx') {
    iconEl.classList.add('bi-file-earmark-word-fill', 'text-primary');
  } else if (ext === 'zip') {
    iconEl.classList.add('bi-file-earmark-zip-fill', 'text-warning');
  } else {
    iconEl.classList.add('bi-file-earmark-text-fill', 'text-info');
  }

  prompt.classList.add('d-none');
  preview.classList.remove('d-none');
}

function removeSelectedFile(id) {
  const input = document.getElementById('fileInput_' + id);
  if (input) input.value = '';

  const prompt = document.getElementById('uploadPrompt_' + id);
  const preview = document.getElementById('filePreview_' + id);
  const fileError = document.getElementById('fileError_' + id);

  if (preview) preview.classList.add('d-none');
  if (prompt) prompt.classList.remove('d-none');
  if (fileError) fileError.classList.add('d-none');
}

// ========== ASYNCHRONOUS SUBMIT HANDLER ==========
async function handleAssignmentSubmit(e, id) {
  e.preventDefault();

  const form = document.getElementById('submitForm_' + id);
  const input = document.getElementById('fileInput_' + id);
  const textAnswer = document.getElementById('textAnswer_' + id);
  const hasPrev = document.getElementById('hasPrevFile_' + id);
  const alertEl = document.getElementById('formAlert_' + id);
  const submitBtn = document.getElementById('submitBtn_' + id);
  const modalEl = document.getElementById('submitModal' + id);

  const hasSelectedFile = input && input.files && input.files.length > 0;
  const hasText = textAnswer && textAnswer.value.trim().length > 0;
  const hasExistingFile = hasPrev && hasPrev.value === '1';

  if (!hasSelectedFile && !hasText && !hasExistingFile) {
    if (alertEl) {
      alertEl.textContent = 'Please choose a file or enter a text answer before submitting.';
      alertEl.classList.remove('d-none');
    }
    return false;
  }

  if (alertEl) alertEl.classList.add('d-none');

  // Loading state
  const originalBtnHtml = submitBtn ? submitBtn.innerHTML : 'Submit Now';
  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Submitting...';
  }

  try {
    const formData = new FormData(form);

    const response = await fetch('../api/assignment.php', {
      method: 'POST',
      body: formData
    });

    if (!response.ok) {
      const errorData = await response.json().catch(() => null);
      throw new Error((errorData && errorData.message) ? errorData.message : 'Server returned status ' + response.status);
    }

    const result = await response.json();

    if (!result.success) {
      if (alertEl) {
        alertEl.textContent = result.message || 'Error processing assignment submission.';
        alertEl.classList.remove('d-none');
      }
      return false;
    }

    // 1. Close modal cleanly and remove backdrops
    safelyCloseModal(modalEl);

    // 2. Update card in place
    updateCardUI(result.data);

    // 3. Show top alert
    showTopAlert(result.message, 'success');

    // 4. Update modal state for future submissions
    if (hasPrev) hasPrev.value = '1';
    const noteEl = document.getElementById('currentFileNote_' + id);
    const textEl = document.getElementById('currentFileText_' + id);
    if (noteEl && textEl && result.data.original_filename) {
      textEl.textContent = result.data.original_filename;
      noteEl.classList.remove('d-none');
    }

    // Reset file picker
    removeSelectedFile(id);

  } catch (err) {
    console.error('Submission failed:', err);
    if (alertEl) {
      alertEl.textContent = err.message || 'An unexpected network error occurred. Please try again.';
      alertEl.classList.remove('d-none');
    }
  } finally {
    // ALWAYS re-enable button and reset state
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.innerHTML = originalBtnHtml;
    }
    forceCleanupBackdrops();
  }

  return false;
}

// ========== DYNAMIC CARD UPDATER ==========
function updateCardUI(data) {
  const id = data.assignment_id;

  // 1. Update status badge & stop deadline countdown
  const badgeContainer = document.getElementById('badge_status_' + id);
  if (badgeContainer) {
    const isLate = (data.status === 'late');
    badgeContainer.innerHTML = `<span class="badge badge-glass ${isLate ? 'badge-orange' : 'badge-green'}">
      <i class="bi ${isLate ? 'bi-clock-history' : 'bi-check-circle-fill'} me-1"></i>${data.status_label}
    </span>`;
  }
  const cdEl = document.getElementById('countdown_' + id);
  if (cdEl) {
    cdEl.dataset.submitted = '1';
    cdEl.classList.add('d-none');
  }

  // 2. Show and update submission details
  const detailsBox = document.getElementById('subDetails_' + id);
  const subDate = document.getElementById('subDate_' + id);
  if (detailsBox) detailsBox.classList.remove('d-none');
  if (subDate) {
    subDate.innerHTML = `<i class="bi bi-calendar-check me-1 text-accent"></i>Submitted: ${data.submitted_at}`;
  }

  // 3. Update file pill
  const pillBox = document.getElementById('subFilePill_' + id);
  if (pillBox && data.original_filename) {
    let fIcon = 'bi-file-earmark-text';
    if (data.is_pdf) fIcon = 'bi-file-earmark-pdf-fill text-danger';
    else if (data.is_doc) fIcon = 'bi-file-earmark-word-fill text-primary';
    else if (data.is_zip) fIcon = 'bi-file-earmark-zip-fill text-warning';

    const viewBtn = data.is_pdf 
      ? `<a href="download-submission.php?id=${data.submission_id}&view=1" target="_blank" class="btn-glass btn-sm py-1 px-2" title="View PDF"><i class="bi bi-eye"></i> View</a>` 
      : '';

    pillBox.innerHTML = `
      <div class="d-flex align-items-center justify-content-between p-2 rounded-2 mt-2" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.12);">
        <div class="d-flex align-items-center gap-2 overflow-hidden me-2">
          <i class="bi ${fIcon} fs-4"></i>
          <div class="text-truncate">
            <div class="small fw-semibold text-truncate">${escapeHtml(data.original_filename)}</div>
            <div class="text-secondary" style="font-size: 11px;">${data.formatted_size || 'Attached File'}</div>
          </div>
        </div>
        <div class="d-flex gap-1 flex-shrink-0">
          ${viewBtn}
          <a href="download-submission.php?id=${data.submission_id}" class="btn-glass btn-sm py-1 px-2" title="Download File"><i class="bi bi-download"></i> Download</a>
        </div>
      </div>
    `;
  }

  // 4. Update text display
  const textDisplay = document.getElementById('subTextDisplay_' + id);
  const textContent = document.getElementById('subTextContent_' + id);
  if (textDisplay && textContent) {
    if (data.text_answer && data.text_answer.trim().length > 0) {
      textContent.innerHTML = escapeHtml(data.text_answer).replace(/\n/g, '<br>');
      textDisplay.classList.remove('d-none');
    }
  }

  // 5. Update Card Button & Modal Title to "Resubmit"
  const actionBtn = document.getElementById('actionBtn_' + id);
  const actionBtnText = document.getElementById('actionBtnText_' + id);
  if (actionBtn) {
    actionBtn.querySelector('i').className = 'bi bi-arrow-repeat me-1';
  }
  if (actionBtnText) {
    actionBtnText.textContent = 'Resubmit Assignment';
  }
  const modalTitle = document.getElementById('modalTitle_' + id);
  if (modalTitle) {
    const icon = modalTitle.querySelector('i');
    if (icon) icon.className = 'bi bi-arrow-repeat text-accent me-2';
  }
}

function showTopAlert(msg, type) {
  const container = document.getElementById('pageAlertContainer');
  if (!container) return;
  const alert = document.createElement('div');
  alert.className = `alert-glass ${type} mb-4 auto-hide`;
  alert.innerHTML = `<i class="bi bi-check-circle-fill me-2"></i> ${escapeHtml(msg)}`;
  container.prepend(alert);

  setTimeout(() => {
    alert.style.opacity = '0';
    alert.style.transform = 'translateY(-10px)';
    alert.style.transition = 'all 0.5s ease';
    setTimeout(() => alert.remove(), 500);
  }, 4000);
}

function escapeHtml(text) {
  if (!text) return '';
  const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
  return text.toString().replace(/[&<>"']/g, m => map[m]);
}

// Drag & drop support
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.upload-zone').forEach(zone => {
    ['dragenter', 'dragover'].forEach(eventName => {
      zone.addEventListener(eventName, (e) => {
        e.preventDefault();
        e.stopPropagation();
        zone.classList.add('dragover');
      });
    });

    ['dragleave', 'drop'].forEach(eventName => {
      zone.addEventListener(eventName, (e) => {
        e.preventDefault();
        e.stopPropagation();
        zone.classList.remove('dragover');
      });
    });

    zone.addEventListener('drop', (e) => {
      const dt = e.dataTransfer;
      const files = dt.files;
      const idMatch = zone.id.match(/dropzone_(\d+)/);
      if (idMatch && files.length > 0) {
        const id = idMatch[1];
        const input = document.getElementById('fileInput_' + id);
        if (input) {
          input.files = files;
          handleFileSelect(input, id);
        }
      }
    });
  });
});
</script>
</body>
</html>