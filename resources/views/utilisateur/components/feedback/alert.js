export function initAlerts(root = document) {
    root.querySelectorAll('[data-u-alert-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alert = btn.closest('[data-u-alert]');
            alert.classList.add('is-leaving');
            alert.addEventListener('animationend', () => alert.remove(), { once: true });
        });
    });
}
