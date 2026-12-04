// Sélecteur de période : ouverture / fermeture (clic extérieur, Échap) et émission de `u:period-change`.
export function initPeriodPicker(root = document) {
    const picker = root.querySelector('[data-u-period]');
    if (!picker) return;

    const toggle = picker.querySelector('[data-u-period-toggle]');
    const menu = picker.querySelector('[data-u-period-menu]');
    const current = picker.querySelector('[data-u-period-current]');
    const options = picker.querySelectorAll('.u-period__option');

    const setOpen = (open) => {
        menu.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) (picker.querySelector('.u-period__option.is-active') || options[0])?.focus();
    };

    toggle.addEventListener('click', () => setOpen(menu.hidden));
    document.addEventListener('click', (e) => { if (!picker.contains(e.target)) setOpen(false); });
    picker.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !menu.hidden) { setOpen(false); toggle.focus(); }
    });

    const select = (btn, { focus = true } = {}) => {
        if (!btn) return;
        options.forEach((b) => { b.classList.remove('is-active'); b.setAttribute('aria-checked', 'false'); });
        btn.classList.add('is-active');
        btn.setAttribute('aria-checked', 'true');
        current.textContent = btn.textContent.trim();
        setOpen(false);
        if (focus) toggle.focus({ preventScroll: true });
        document.dispatchEvent(new CustomEvent('u:period-change', {
            detail: { key: btn.dataset.key, label: btn.textContent.trim() },
        }));
    };

    options.forEach((btn) => btn.addEventListener('click', () => select(btn)));

    // Sélection depuis un autre composant (barres des mois, carte de chaleur…) : `u:period-select` { key }.
    document.addEventListener('u:period-select', (e) => {
        const btn = [...options].find((b) => b.dataset.key === e.detail.key);
        if (btn && !btn.classList.contains('is-active')) select(btn, { focus: false });
    });
}
