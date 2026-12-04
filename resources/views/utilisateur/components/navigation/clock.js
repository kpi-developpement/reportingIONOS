// Horloge : mise à jour à chaque changement de minute (pas de timer à la seconde).
export function initClock(root = document) {
    const el = root.querySelector('[data-u-clock]');
    if (!el) return;
    const time = el.querySelector('[data-u-clock-time]');
    const date = el.querySelector('[data-u-clock-date]');
    const fmtDate = new Intl.DateTimeFormat('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' });

    const render = () => {
        const now = new Date();
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        time.innerHTML = `${hh}<span class="u-clock__sep">:</span>${mm}`;
        date.textContent = fmtDate.format(now).replace(/\./g, '');
        setTimeout(render, 60000 - (now.getSeconds() * 1000 + now.getMilliseconds()) + 50);
    };
    render();
}
