import { iconSvg } from '../../vendor/icons.js';

function syncThemeIcon() {
  const iconEl = document.getElementById('themeIcon');
  if (!iconEl) return;
  const isDark = document.documentElement.classList.contains('dark');
  iconEl.innerHTML = iconSvg(isDark ? 'sun' : 'moon', 18);
  iconEl.dataset.iconReady = '1';

  const metaTheme = document.querySelector('meta[name="theme-color"]');
  if (metaTheme) {
    metaTheme.setAttribute('content', isDark ? '#0A0A0B' : '#FAFAFA');
  }
}

export function toggleTheme() {
  const isDark = document.documentElement.classList.toggle('dark');
  try {
    localStorage.setItem('kasku_theme', isDark ? 'dark' : 'light');
  } catch {
    // Ignore storage error
  }
  syncThemeIcon();
}

export function initThemeAndSidebar() {
  syncThemeIcon();

  const themeBtn = document.getElementById('themeToggleBtn');
  if (themeBtn) {
    themeBtn.addEventListener('click', toggleTheme);
  }

  const sidebar = document.getElementById('desktopSidebar');
  const toggleBtn = document.getElementById('sidebarToggleBtn');
  if (sidebar && toggleBtn) {
    if (document.documentElement.dataset.sidebarCollapsed === '1') {
      sidebar.classList.add('is-collapsed');
      toggleBtn.setAttribute('aria-expanded', 'false');
    }

    toggleBtn.addEventListener('click', () => {
      const collapsed = sidebar.classList.toggle('is-collapsed');
      toggleBtn.setAttribute('aria-expanded', String(!collapsed));
      try {
        localStorage.setItem('kasku_sidebar_collapsed', collapsed ? '1' : '0');
      } catch {
        // Ignore storage error
      }
    });
  }
}
