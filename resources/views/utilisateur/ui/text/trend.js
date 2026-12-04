// Calcul et affichage d'une tendance vs la période précédente.
const pct = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1, signDisplay: 'always' });

/** Clé + libellé de la période précédente : M-2026-3 → M-2026-2 (M02) ; Y-2026 → Y-2025 (Année 2025). */
export function previousPeriod(key) {
    let m = /^M-(\d+)-(\d+)$/.exec(key);
    if (m) {
        let y = +m[1];
        let mo = +m[2] - 1;
        if (mo < 1) { mo = 12; y -= 1; }
        return { key: `M-${y}-${mo}`, label: `M${String(mo).padStart(2, '0')}${y !== +m[1] ? ` ${y}` : ''}` };
    }
    m = /^Y-(\d+)$/.exec(key);
    if (m) return { key: `Y-${+m[1] - 1}`, label: `Année ${+m[1] - 1}` };
    return null;
}

/** Somme des montants nets d'une période, pour un type ou tous. */
export function periodValue(periods, key, types, type = null) {
    const p = periods[key];
    if (!p) return null;
    return (type ? [type] : types).reduce((s, t) => s + ((p[t] || {}).net || 0), 0);
}

/** Met à jour une pastille [data-u-trend] ; la cache si aucune comparaison n'est possible. */
export function renderTrend(el, current, previous, refLabel) {
    if (!el) return;
    if (previous === null || previous === undefined || previous === 0 || current === null) { el.hidden = true; return; }
    const change = ((current - previous) / Math.abs(previous)) * 100;
    el.classList.remove('is-up', 'is-down', 'is-flat');
    el.classList.add(Math.abs(change) < 0.05 ? 'is-flat' : change > 0 ? 'is-up' : 'is-down');
    el.querySelector('[data-u-trend-value]').textContent = `${pct.format(change)} %`;
    el.querySelector('[data-u-trend-ref]').textContent = `vs ${refLabel}`;
    el.hidden = false;
    el.style.animation = 'none'; void el.offsetWidth; el.style.animation = '';
}
