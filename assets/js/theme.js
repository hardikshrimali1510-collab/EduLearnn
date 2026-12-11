/**
 * EduLearn SLMS - Global Theme Manager
 * Supports Light & Dark Mode with persistence in localStorage and server session/DB
 */

// 1. Anti-Flicker & Page Refresh Redirect
(function() {
  try {
    const savedTheme = localStorage.getItem('edulearn_theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);
  } catch (e) {
    console.warn('EduLearn Theme: LocalStorage not accessible', e);
  }

  // Redirect to role dashboard on actual browser Refresh (reload), without logging out or interrupting normal navigation
  try {
    const navEntries = performance.getEntriesByType ? performance.getEntriesByType('navigation') : [];
    const isReload = (navEntries.length > 0 && navEntries[0].type === 'reload') ||
                     (performance.navigation && performance.navigation.type === 1);

    if (isReload) {
      const path = window.location.pathname.toLowerCase();
      if (path.includes('/student/') && !path.endsWith('/student/dashboard.php')) {
        window.location.replace('dashboard.php');
        return;
      }
      if (path.includes('/admin/') && !path.endsWith('/admin/dashboard.php')) {
        window.location.replace('dashboard.php');
        return;
      }
    }
  } catch (e) {
    console.warn('EduLearn Navigation Check:', e);
  }
})();

function getAppTheme() {
  return document.documentElement.getAttribute('data-theme') || localStorage.getItem('edulearn_theme') || 'light';
}

function applyAppTheme(theme, save = true) {
  const currentTheme = theme === 'dark' ? 'dark' : 'light';
  document.documentElement.setAttribute('data-theme', currentTheme);
  if (document.body) {
    document.body.setAttribute('data-theme', currentTheme);
  }

  // Update all theme toggle buttons on the page
  document.querySelectorAll('.theme-toggle-btn').forEach(btn => {
    const moonIcon = btn.querySelector('.theme-icon-moon');
    const sunIcon = btn.querySelector('.theme-icon-sun');

    if (currentTheme === 'dark') {
      if (moonIcon) moonIcon.classList.add('d-none');
      if (sunIcon) sunIcon.classList.remove('d-none');
      btn.setAttribute('title', 'Switch to Light Mode');
      btn.setAttribute('aria-label', 'Switch to Light Mode');
    } else {
      if (sunIcon) sunIcon.classList.add('d-none');
      if (moonIcon) moonIcon.classList.remove('d-none');
      btn.setAttribute('title', 'Switch to Dark Mode');
      btn.setAttribute('aria-label', 'Switch to Dark Mode');
    }
  });

  if (save) {
    try {
      localStorage.setItem('edulearn_theme', currentTheme);
    } catch (e) {}

    // Async persist to server
    try {
      // Determine api path relative to current URL
      const apiPath = window.location.pathname.includes('/admin/') || window.location.pathname.includes('/student/')
        ? '../api/theme.php'
        : 'api/theme.php';

      fetch(apiPath, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ theme: currentTheme })
      }).catch(() => {});
    } catch (e) {}
  }
}

function toggleAppTheme() {
  const currentTheme = getAppTheme();
  const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';
  applyAppTheme(nextTheme, true);
}

// 2. DOM Initialization
document.addEventListener('DOMContentLoaded', function() {
  // Ensure every .navbar-actions header has the toggle button in the required position:
  // [ Light/Dark Toggle ] [ Notification ] [ Profile ]
  document.querySelectorAll('.navbar-actions').forEach(actions => {
    if (!actions.querySelector('.theme-toggle-btn')) {
      const toggleBtn = document.createElement('button');
      toggleBtn.type = 'button';
      toggleBtn.className = 'navbar-icon-btn theme-toggle-btn';
      toggleBtn.id = 'themeToggleBtn';
      toggleBtn.setAttribute('title', 'Switch to Dark Mode');
      toggleBtn.setAttribute('aria-label', 'Switch to Dark Mode');
      toggleBtn.setAttribute('onclick', 'toggleAppTheme()');
      toggleBtn.innerHTML = `
        <i class="bi bi-moon-stars-fill theme-icon-moon"></i>
        <i class="bi bi-sun-fill theme-icon-sun d-none"></i>
      `;

      // Insert as first child so it appears BEFORE notifications and profile
      actions.insertBefore(toggleBtn, actions.firstChild);
    }
  });

  // Sync state with current theme
  applyAppTheme(getAppTheme(), false);
});
