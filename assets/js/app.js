/**
 * LIBRIX — Theme Persistence, Sidebar Drawer/Collapse, Confirm Modals & Toasts
 */

(function initThemeImmediately() {
    const saved = localStorage.getItem('librix_theme') || 'dark';
    document.documentElement.setAttribute('data-theme', saved);
})();

document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize Lucide icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // 2. Sync Theme Toggle Controls
    syncThemeButtons();
    document.querySelectorAll('[data-theme-toggle]').forEach(btn => {
        btn.addEventListener('click', toggleLibrixTheme);
    });

    // 3. Auto-dismiss flash toasts after 5 seconds
    document.querySelectorAll('.toast-alert').forEach(toast => {
        setTimeout(() => dismissToast(toast), 5000);
    });

    // 4. Mobile Navigation Drawer
    const mobileToggleBtn = document.getElementById('sidebar-toggle-btn');
    const sidebar = document.querySelector('.app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');

    function closeMobileSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('active');
    }

    if (mobileToggleBtn && sidebar) {
        mobileToggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            if (backdrop) backdrop.classList.toggle('active', sidebar.classList.contains('open'));
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', closeMobileSidebar);
    }

    // 5. Desktop Collapsible Sidebar (persisted)
    const appWrapper = document.getElementById('app-wrapper');
    const collapseBtn = document.getElementById('sidebar-collapse-btn');
    if (appWrapper && localStorage.getItem('librix_sidebar_collapsed') === '1') {
        appWrapper.classList.add('sidebar-collapsed');
    }
    if (collapseBtn && appWrapper) {
        collapseBtn.addEventListener('click', () => {
            appWrapper.classList.toggle('sidebar-collapsed');
            const isCollapsed = appWrapper.classList.contains('sidebar-collapsed');
            localStorage.setItem('librix_sidebar_collapsed', isCollapsed ? '1' : '0');
        });
    }

    // 6. Close any modal on overlay/ESC
    document.querySelectorAll('.modal-overlay').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal || e.target.closest('.modal-close-trigger')) {
                modal.classList.remove('active');
            }
        });
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeMobileSidebar();
            document.querySelectorAll('.modal-overlay.active').forEach(m => m.classList.remove('active'));
        }
    });
});

function getLibrixTheme() {
    return document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
}

function toggleLibrixTheme() {
    const next = getLibrixTheme() === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('librix_theme', next);
    syncThemeButtons();
    window.dispatchEvent(new CustomEvent('librix:themechange', { detail: { theme: next } }));
}

function syncThemeButtons() {
    const theme = getLibrixTheme();
    const isDark = theme === 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach(btn => {
        const iconSlot = btn.querySelector('[data-theme-icon]');
        const textSlot = btn.querySelector('[data-theme-text]');
        if (iconSlot) {
            iconSlot.setAttribute('data-lucide', isDark ? 'sun' : 'moon');
        }
        if (textSlot) {
            textSlot.textContent = isDark ? 'Light Mode' : 'Dark Mode';
        }
        btn.setAttribute('aria-label', isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode');
        btn.setAttribute('title', isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode');
    });
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

function dismissToast(toast) {
    if (!toast || !toast.parentElement) return;
    toast.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(30px)';
    setTimeout(() => toast.remove(), 350);
}

/**
 * Global safe toast helper (XSS-safe textContent)
 */
function showToast(message, type = 'info') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast-alert toast-${type}`;
    toast.setAttribute('role', 'alert');

    const body = document.createElement('div');
    body.className = 'toast-body';
    body.textContent = String(message ?? '');

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'toast-close';
    closeBtn.innerHTML = '&times;';
    closeBtn.addEventListener('click', () => toast.remove());

    toast.appendChild(body);
    toast.appendChild(closeBtn);
    container.appendChild(toast);

    setTimeout(() => dismissToast(toast), 4500);
}
