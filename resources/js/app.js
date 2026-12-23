import L from 'leaflet';

window.L = L;

/**
 * Top-right fade-in / fade-out toast notification helper.
 */
window.ulinToast = (message, duration = 4000) => {
    const container = document.getElementById('ulin-toast-container');
    if (!container || !message) return;

    const toast = document.createElement('div');
    toast.setAttribute('role', 'status');
    toast.className =
        'pointer-events-auto flex items-center gap-3 rounded-2xl border border-ulin-amber/40 bg-[#FAF6F0] dark:bg-[#221813] text-[#2E1E16] dark:text-[#F5EDE4] px-4 py-3 shadow-xl transition-all duration-300 opacity-0 translate-y-2 max-w-sm';

    toast.innerHTML = `
        <span class="w-2.5 h-2.5 rounded-full bg-ulin-amber shrink-0"></span>
        <span class="text-xs sm:text-sm font-medium flex-1"></span>
        <button type="button" class="text-xs opacity-60 hover:opacity-100 px-1 cursor-pointer" aria-label="Tutup notifikasi">✕</button>
    `;
    toast.querySelector('span:nth-child(2)').textContent = message;

    const dismiss = () => {
        toast.classList.add('opacity-0', '-translate-y-2');
        toast.classList.remove('opacity-100', 'translate-y-0');
        setTimeout(() => toast.remove(), 300);
    };

    toast.querySelector('button').addEventListener('click', dismiss);
    container.appendChild(toast);

    requestAnimationFrame(() => {
        toast.classList.remove('opacity-0', 'translate-y-2');
        toast.classList.add('opacity-100', 'translate-y-0');
    });

    setTimeout(dismiss, duration);
};

/**
 * Apply & toggle light / dark theme.
 */
const syncThemeIcons = (isDark) => {
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        const sun = btn.querySelector('[data-theme-sun]');
        const moon = btn.querySelector('[data-theme-moon]');
        if (sun && moon) {
            sun.classList.toggle('hidden', !isDark);
            moon.classList.toggle('hidden', isDark);
        }
    });
};

document.addEventListener('DOMContentLoaded', () => {
    // 1. Theme toggle
    syncThemeIcons(document.documentElement.classList.contains('dark'));

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('ulin-theme', isDark ? 'dark' : 'light');
            syncThemeIcons(isDark);
        });
    });

    // 2. Password visibility toggles (eye open / eye closed)
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-password-toggle');
            const input = document.getElementById(targetId);
            if (!input) return;

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';

            const eyeOpen = button.querySelector('[data-eye-open]');
            const eyeClosed = button.querySelector('[data-eye-closed]');

            if (eyeOpen && eyeClosed) {
                eyeOpen.classList.toggle('hidden', isHidden);
                eyeClosed.classList.toggle('hidden', !isHidden);
            }
            button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        });
    });

    // 3. Flash toast from server session
    const flashEl = document.getElementById('ulin-flash-message');
    if (flashEl && flashEl.dataset.message) {
        window.ulinToast(flashEl.dataset.message);
    }

    // 4. Desktop sidebar collapse toggle
    const sidebar = document.getElementById('panel-sidebar');
    const collapseBtn = document.getElementById('desktop-sidebar-toggle');
    if (sidebar && collapseBtn) {
        if (localStorage.getItem('ulin-sidebar-collapsed') === 'true') {
            sidebar.classList.add('is-collapsed');
        }

        collapseBtn.addEventListener('click', () => {
            const collapsed = sidebar.classList.toggle('is-collapsed');
            localStorage.setItem('ulin-sidebar-collapsed', collapsed ? 'true' : 'false');
            setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 220);
        });
    }
});
