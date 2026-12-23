import L from 'leaflet';

window.L = L;

/**
 * Initialize password visibility toggles (eye open / eye closed).
 */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-password-toggle');
            const input = document.getElementById(targetId);
            if (!input) return;

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';

            const eyeOpen = button.querySelector('[data-eye-open]');
            const eyeClosed = button.querySelector('[data-eye-closed]');
            const label = button.querySelector('[data-toggle-label]');

            if (eyeOpen && eyeClosed) {
                eyeOpen.classList.toggle('hidden', isHidden);
                eyeClosed.classList.toggle('hidden', !isHidden);
            }
            if (label) {
                label.textContent = isHidden ? 'Sembunyikan' : 'Tampilkan';
            }
            button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        });
    });
});
