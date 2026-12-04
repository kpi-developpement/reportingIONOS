// Menu utilisateur : ouverture au clic, fermeture au clic extérieur / Échap.
export function initUserMenu(root = document) {
    const menu = root.querySelector('[data-u-user]');
    if (!menu) return;
    const toggle = menu.querySelector('[data-u-user-toggle]');
    const panel = menu.querySelector('[data-u-user-panel]');

    const setOpen = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
    };
    toggle.addEventListener('click', () => setOpen(panel.hidden));
    document.addEventListener('click', (e) => { if (!menu.contains(e.target)) setOpen(false); });
    menu.addEventListener('keydown', (e) => { if (e.key === 'Escape') { setOpen(false); toggle.focus(); } });
}
