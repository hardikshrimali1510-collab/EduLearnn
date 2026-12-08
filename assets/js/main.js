/**
 * EduLearn LMS - Main JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {

  // ========== SIDEBAR TOGGLE (mobile) ==========
  const sidebar = document.getElementById('sidebar');
  const sidebarOverlay = document.getElementById('sidebarOverlay');
  const sidebarToggle = document.getElementById('sidebarToggle');

  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', () => {
      sidebar.classList.toggle('show');
      if (sidebarOverlay) sidebarOverlay.classList.toggle('show');
    });
  }

  if (sidebarOverlay) {
    sidebarOverlay.addEventListener('click', () => {
      sidebar.classList.remove('show');
      sidebarOverlay.classList.remove('show');
    });
  }

  // ========== AUTO-HIDE ALERTS ==========
  document.querySelectorAll('.alert-glass.auto-hide').forEach(alert => {
    setTimeout(() => {
      alert.style.opacity = '0';
      alert.style.transform = 'translateY(-10px)';
      alert.style.transition = 'all 0.5s ease';
      setTimeout(() => alert.remove(), 500);
    }, 4000);
  });

  // ========== PASSWORD STRENGTH ==========
  const passwordInput = document.getElementById('password');
  const strengthBar = document.getElementById('passwordStrength');
  if (passwordInput && strengthBar) {
    passwordInput.addEventListener('input', function () {
      const val = this.value;
      let strength = 0;
      if (val.length >= 8) strength++;
      if (/[A-Z]/.test(val)) strength++;
      if (/[0-9]/.test(val)) strength++;
      if (/[^A-Za-z0-9]/.test(val)) strength++;
      const colors = ['#ff5252', '#ffcc02', '#4fc3f7', '#69f0ae'];
      const widths = ['25%', '50%', '75%', '100%'];
      strengthBar.style.width = widths[strength - 1] || '0%';
      strengthBar.style.background = colors[strength - 1] || 'transparent';
    });
  }

  // ========== GLOBAL MODAL STACKING FIX ==========
  // Ensure all Bootstrap modals live directly under <body> so container stacking contexts never trap them behind .modal-backdrop
  document.querySelectorAll('.modal').forEach(modalEl => {
    if (modalEl.parentElement !== document.body) {
      document.body.appendChild(modalEl);
    }
  });

  // ========== QUIZ TIMER (Legacy data-seconds attribute only) ==========
  const timerEl = document.getElementById('quizTimer');
  if (timerEl && timerEl.hasAttribute('data-seconds')) {
    let seconds = parseInt(timerEl.getAttribute('data-seconds'), 10);
    if (Number.isFinite(seconds) && seconds > 0) {
      const quizForm = document.getElementById('quizForm');
      const timer = setInterval(() => {
        seconds--;
        if (seconds <= 0) {
          clearInterval(timer);
          if (quizForm) quizForm.submit();
          return;
        }
        const m = Math.floor(seconds / 60).toString().padStart(2, '0');
        const s = (seconds % 60).toString().padStart(2, '0');
        timerEl.textContent = m + ':' + s;
        if (seconds <= 60) timerEl.style.color = '#ff5252';
      }, 1000);
    }
  }

  // ========== QUIZ OPTION SELECTION ==========
  document.querySelectorAll('.quiz-option').forEach(option => {
    option.addEventListener('click', function () {
      const group = this.closest('.question-group');
      if (!group) return;
      group.querySelectorAll('.quiz-option').forEach(o => o.classList.remove('selected'));
      this.classList.add('selected');
      const radio = this.querySelector('input[type="radio"]');
      if (radio) radio.checked = true;
    });
  });

  // ========== AJAX NOTIFICATION MARK READ ==========
  document.querySelectorAll('[data-mark-read]').forEach(el => {
    el.addEventListener('click', function () {
      const id = this.getAttribute('data-mark-read');
      fetch('../api/notifications.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'mark_read', id })
      })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            this.closest('.notification-item')?.classList.remove('unread');
          }
        });
    });
  });
});

// ========== SEARCH FILTER ==========
function filterTable(inputId, tableId) {
  const input = document.getElementById(inputId);
  const filter = input.value.toLowerCase();
  const rows = document.querySelectorAll(`#${tableId} tbody tr`);
  rows.forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(filter) ? '' : 'none';
  });
}

// ========== CONFIRM DELETE ==========
function confirmDelete(url, message) {
  if (confirm(message || 'Are you sure you want to delete this?')) {
    window.location.href = url;
  }
}
