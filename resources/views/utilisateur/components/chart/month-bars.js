// Barres des mois : un clic sélectionne le mois (u:period-select), un second clic revient à l'année.
export function initMonthBars(root = document) {
    root.querySelectorAll('[data-u-mbars]').forEach((el) => {
        const bars = [...el.querySelectorAll('.u-mbars__bar')];

        const setActive = (key) => {
            el.classList.toggle('is-month', key.startsWith('M-'));
            bars.forEach((b) => {
                const on = b.dataset.key === key;
                b.classList.toggle('is-active', on);
                b.setAttribute('aria-pressed', String(on));
            });
        };

        bars.forEach((b) => b.addEventListener('click', () => {
            const key = b.classList.contains('is-active') ? `Y-${el.dataset.year}` : b.dataset.key;
            document.dispatchEvent(new CustomEvent('u:period-select', { detail: { key } }));
        }));
        document.addEventListener('u:period-change', (e) => setActive(e.detail.key));
    });
}
