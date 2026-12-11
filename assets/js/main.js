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

  // ========== PASSWORD SHOW/HIDE EYE TOGGLE ==========
  document.querySelectorAll('.password-toggle-btn').forEach(btn => {
    btn.addEventListener('click', function () {
      const wrap = this.closest('.password-input-wrap') || this.parentElement;
      const input = wrap ? wrap.querySelector('input') : null;
      const icon = this.querySelector('i');
      if (!input) return;

      const isHidden = input.getAttribute('type') === 'password';
      input.setAttribute('type', isHidden ? 'text' : 'password');
      if (icon) {
        icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
      }
      this.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
      this.setAttribute('title', isHidden ? 'Hide password' : 'Show password');
    });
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

  // ========== GLOBAL SEARCH CLEAR (×) BUTTON ==========
  const searchSelector = 'input[type="search"], input[name="search"], input[id*="search" i], input[placeholder*="search" i]';
  document.querySelectorAll(searchSelector).forEach(input => {
    const type = (input.getAttribute('type') || 'text').toLowerCase();
    if (['password', 'email', 'hidden', 'checkbox', 'radio', 'file', 'submit', 'button'].includes(type)) return;
    if (input.dataset.clearAttached === '1') return;
    input.dataset.clearAttached = '1';

    const wrap = document.createElement('div');
    wrap.className = 'search-input-wrap';
    if (input.style.maxWidth) {
      wrap.style.maxWidth = input.style.maxWidth;
      input.style.maxWidth = '100%';
    }
    if (input.classList.contains('flex-grow-1')) {
      wrap.classList.add('flex-grow-1');
    }

    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    const clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.className = 'search-clear-btn';
    clearBtn.setAttribute('aria-label', 'Clear search');
    clearBtn.setAttribute('title', 'Clear search');
    clearBtn.innerHTML = '&times;';
    wrap.appendChild(clearBtn);

    const syncClearBtn = () => {
      clearBtn.classList.toggle('visible', input.value.length > 0);
    };

    syncClearBtn();
    input.addEventListener('input', syncClearBtn);

    clearBtn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      input.value = '';
      syncClearBtn();

      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.dispatchEvent(new Event('keyup', { bubbles: true }));

      const form = input.closest('form');
      if (form && (!form.method || form.method.toUpperCase() === 'GET')) {
        const paramName = input.getAttribute('name');
        if (paramName) {
          const urlParams = new URLSearchParams(window.location.search);
          if (urlParams.get(paramName)) {
            form.submit();
            return;
          }
        }
      }

      input.focus();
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

// ========== LIVE ASSIGNMENT DEADLINE COUNTDOWN ==========
function formatCountdownDuration(totalSec) {
  const abs = Math.abs(Math.floor(totalSec));
  const d = Math.floor(abs / 86400);
  const h = Math.floor((abs % 86400) / 3600);
  const m = Math.floor((abs % 3600) / 60);
  const parts = [];
  if (d > 0) parts.push(d + 'd');
  if (h > 0 || d > 0) parts.push(h + 'hr');
  parts.push(Math.max(1, m) + 'min');
  return parts.join(' ');
}

function updateAllAssignmentCountdowns() {
  const now = Date.now();
  document.querySelectorAll('.deadline-countdown[data-due-iso]').forEach(el => {
    if (el.dataset.submitted === '1') return;
    const dueMs = Date.parse(el.dataset.dueIso);
    if (!Number.isFinite(dueMs)) return;

    const diffSec = Math.floor((dueMs - now) / 1000);
    const textEl = el.querySelector('.countdown-text');
    const iconEl = el.querySelector('i');
    const id = el.dataset.assignmentId;

    if (diffSec >= 0) {
      el.classList.remove('badge-red');
      el.classList.add('badge-blue');
      if (iconEl) iconEl.className = 'bi bi-hourglass-split me-1';
      if (textEl) textEl.textContent = formatCountdownDuration(diffSec) + ' remaining';
    } else {
      el.classList.remove('badge-blue');
      el.classList.add('badge-red');
      if (iconEl) iconEl.className = 'bi bi-exclamation-triangle-fill me-1';
      if (textEl) textEl.textContent = 'Overdue by ' + formatCountdownDuration(diffSec);

      const badgeContainer = id ? document.getElementById('badge_status_' + id) : null;
      if (badgeContainer && badgeContainer.textContent.trim() === 'Pending') {
        badgeContainer.innerHTML = '<span class="badge badge-glass badge-red"><i class="bi bi-exclamation-octagon me-1"></i>Overdue</span>';
      }
    }
  });
}

document.addEventListener('DOMContentLoaded', function () {
  if (document.querySelector('.deadline-countdown[data-due-iso]')) {
    updateAllAssignmentCountdowns();
    setInterval(updateAllAssignmentCountdowns, 1000);
  }
});
