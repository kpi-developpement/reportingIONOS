// Carte de chaleur types × mois : intensité relative au meilleur mois de chaque ligne.
// Suit la courbe (u:chart-change) et se synchronise au survol (u:chart-hover ↔ u:month-hover).
import { formatCompact, formatMoney } from '../../ui/text/format.js';

const METRIC_LABEL = { total: 'Total net', brut: 'Total brut' };

export function initHeatmap(root = document, data = {}) {
    const el = root.querySelector('[data-u-heatmap]');
    if (!el) return;
    const types = data.types || [];
    const chart = data.chart || {};
    const caption = el.querySelector('[data-u-heat-caption]');
    const heads = [...el.querySelectorAll('[data-u-heat-col]')];
    const rows = Object.fromEntries([...el.querySelectorAll('[data-u-heat-row]')].map((r) => [r.dataset.uHeatRow, r]));
    const state = { year: String(data.defaultYear), metric: 'total', visible: types };

    const values = (t) => ((chart[state.year] || {})[t] || {})[state.metric] || new Array(12).fill(0);

    function fillRow(key, vals) {
        const row = rows[key];
        const max = Math.max(...vals, 0);
        row.querySelectorAll('[data-u-heat-cell]').forEach((td) => {
            const i = +td.dataset.uHeatCell;
            const v = vals[i] || 0;
            const a = max > 0 ? 0.08 + 0.92 * (v / max) : 0;
            const cell = td.firstElementChild;
            cell.style.setProperty('--a', a.toFixed(3));
            cell.classList.toggle('is-strong', a > 0.55);
            cell.classList.toggle('is-zero', v === 0);
            cell.classList.toggle('is-peak', v > 0 && v === max);
            cell.firstElementChild.textContent = v > 0 ? formatCompact(v) : '—';
            td.title = `${key === 'TOTAL' ? 'Total' : key} · M${String(i + 1).padStart(2, '0')} : ${formatMoney(v)} €`;
        });
        row.querySelector('[data-u-heat-sum]').textContent = formatCompact(vals.reduce((a, b) => a + b, 0));
    }

    function render() {
        const shown = types.filter((t) => state.visible.includes(t));
        types.forEach((t) => {
            fillRow(t, values(t));
            rows[t].classList.toggle('is-dim', !shown.includes(t));
        });
        const totals = Array.from({ length: 12 }, (_, i) => shown.reduce((s, t) => s + (values(t)[i] || 0), 0));
        fillRow('TOTAL', totals);
        caption.textContent = `${METRIC_LABEL[state.metric]} · ${state.year} — plus la case est foncée, plus le mois est fort.`;
    }

    let col = -1;
    const highlight = (i) => {
        if (i === col) return;
        col = i;
        heads.forEach((th, k) => th.classList.toggle('is-col', k === i));
        el.querySelectorAll('[data-u-heat-cell]').forEach((td) => td.classList.toggle('is-col', +td.dataset.uHeatCell === i));
    };

    el.addEventListener('pointerover', (e) => {
        const td = e.target.closest('[data-u-heat-cell]');
        if (!td) return;
        const i = +td.dataset.uHeatCell;
        highlight(i);
        document.dispatchEvent(new CustomEvent('u:month-hover', { detail: { index: i } }));
    });
    el.addEventListener('pointerleave', () => {
        highlight(-1);
        document.dispatchEvent(new CustomEvent('u:month-hover', { detail: { index: -1 } }));
    });
    document.addEventListener('u:chart-hover', (e) => highlight(e.detail.index));
    document.addEventListener('u:chart-change', (e) => {
        Object.assign(state, { year: String(e.detail.year), metric: e.detail.metric, visible: e.detail.visible });
        render();
    });

    render();
}
