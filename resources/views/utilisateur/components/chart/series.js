// Couleurs des séries, lues depuis les tokens CSS (tokens.css) pour rester synchronisées.
const css = (name, fallback) =>
    getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;

const hexToRgba = (hex, alpha) => {
    const h = hex.replace('#', '');
    const n = parseInt(h.length === 3 ? h.split('').map((c) => c + c).join('') : h, 16);
    return `rgba(${(n >> 16) & 255}, ${(n >> 8) & 255}, ${n & 255}, ${alpha})`;
};

export function seriesColors() {
    return {
        RACC: css('--u-racc', '#3b82f6'),
        SAV: css('--u-sav', '#f59e0b'),
        PRESTA: css('--u-presta', '#14b8a6'),
    };
}

export function seriesStyle(type) {
    const color = seriesColors()[type] || '#60a5fa';
    return {
        key: type,
        color,
        glow: hexToRgba(color, 0.55),
        fillTop: hexToRgba(color, 0.26),
        fillBottom: hexToRgba(color, 0),
    };
}

export const MONTHS_SHORT = ['M01', 'M02', 'M03', 'M04', 'M05', 'M06', 'M07', 'M08', 'M09', 'M10', 'M11', 'M12'];
export const MONTHS_FULL = [
    'Mois 1 · Janvier', 'Mois 2 · Février', 'Mois 3 · Mars', 'Mois 4 · Avril',
    'Mois 5 · Mai', 'Mois 6 · Juin', 'Mois 7 · Juillet', 'Mois 8 · Août',
    'Mois 9 · Septembre', 'Mois 10 · Octobre', 'Mois 11 · Novembre', 'Mois 12 · Décembre',
];
