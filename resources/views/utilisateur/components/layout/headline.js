// Phrase résumé du bandeau : « Sur l'année 2026, Kyntus totalise 1 059 514,99 € nets, +16,7 % vs 2025. »
// Réécrite à chaque changement de période.
import { formatMoney } from '../../ui/text/format.js';
import { previousPeriod, periodValue } from '../../ui/text/trend.js';

const pct = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1, signDisplay: 'always' });

export function periodPhrase(key, label) {
    const m = /^M-(\d+)-(\d+)$/.exec(key);
    if (m) return `En ${label} ${m[1]}`;
    return `Sur l'${label.charAt(0).toLowerCase()}${label.slice(1)}`;
}

export function initHeadline(root = document, data = {}) {
    const el = root.querySelector('[data-u-headline]');
    if (!el) return;
    const types = data.types || [];
    const periods = data.periods || {};
    const who = data.societeLabel || 'La société';

    const render = ({ key, label }) => {
        const net = periodValue(periods, key, types) || 0;
        const prev = previousPeriod(key);
        const before = prev ? periodValue(periods, prev.key, types) : null;

        el.replaceChildren();
        const b = (text, cls = '') => { const n = document.createElement('b'); n.textContent = text; if (cls) n.className = cls; return n; };
        el.append(`${periodPhrase(key, label)}, ${who} totalise `, b(`${formatMoney(net)} €`, 'u-num'), ' nets');
        if (before) {
            const change = ((net - before) / Math.abs(before)) * 100;
            el.append(', ', b(`${pct.format(change)} %`, `u-num ${change >= 0 ? 'is-up' : 'is-down'}`), ` vs ${prev.label}.`);
        } else if (net === 0) {
            el.append(' : aucun montant importé pour cette période.');
        } else {
            el.append(` sur ${types.length} types d'export.`);
        }
    };

    if (data.initialPeriod) render(data.initialPeriod);
    document.addEventListener('u:period-change', (e) => render(e.detail));
}
