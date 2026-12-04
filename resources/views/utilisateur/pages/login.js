// Page de connexion : afficher / masquer le mot de passe + avertissement « Verr. Maj ».
export function initLogin(root = document) {
    const form = root.querySelector('[data-u-login]');
    if (!form) return;
    const input = form.querySelector('#password');
    const toggle = form.querySelector('#toggle-pass');
    const caps = form.querySelector('[data-u-caps]');

    toggle?.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(show));
        toggle.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        toggle.querySelector('i').className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
        input.focus({ preventScroll: true });
    });

    const checkCaps = (e) => { if (caps && e.getModifierState) caps.hidden = !e.getModifierState('CapsLock'); };
    input?.addEventListener('keydown', checkCaps);
    input?.addEventListener('keyup', checkCaps);
    input?.addEventListener('blur', () => { if (caps) caps.hidden = true; });
}
