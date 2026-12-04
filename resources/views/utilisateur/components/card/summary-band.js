// Bloc montants : compteur, tendance, brut / écart / taux, anneau et pastilles suivent la période.
import { formatMoney } from '../../ui/text/format.js';
import { setOdometer } from '../../ui/animation/odometer.js';
import { previousPeriod, periodValue, renderTrend } from '../../ui/text/trend.js';
import { updateDonut } from '../chart/donut.js';

const pctFmt = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });

// Longueur de « 1 234 567,89 » (chiffres + espaces de milliers + virgule + 2 décimales).
const amountLength = (n) => {
    const int = String(Math.trunc(Math.abs(n))).length;
    return int + Math.floor((int - 1) / 3) + 3 + (n < 0 ? 1 : 0);
};

export function initSummaryBand(root = document, data = {}) {
    const band = root.querySelector('[data-u-summary]');
    if (!band) return;
    const types = data.types || [];
    const periods = data.periods || {};
    const donut = band.querySelector('[data-u-donut]');
    const legend = band.querySelector('.u-kpi__legend');
    const amount = band.querySelector('.u-kpi__amount');

    const apply = ({ key, label }, animateNumbers) => {
        const values = periods[key] || {};
        const nets = Object.fromEntries(types.map((t) => [t, (values[t] || {}).net || 0]));
        const net = Object.values(nets).reduce((a, b) => a + b, 0);
        const brut = types.reduce((s, t) => s + ((values[t] || {}).brut || 0), 0);

        if (animateNumbers) {
            setOdometer(band.querySelector('[data-u-summary-net]'), net);
            amount.style.setProperty('--n', amountLength(net));
        }
        band.querySelector('[data-u-summary-period]').textContent = label;
        band.querySelector('[data-u-summary-brut] [data-u-money]').textContent = formatMoney(brut);
        band.querySelector('[data-u-summary-gap] [data-u-money]').textContent = formatMoney(brut - net);
        band.querySelector('[data-u-summary-rate]').textContent = `${pctFmt.format(brut > 0 ? (net / brut) * 100 : 0)} %`;

        const prev = previousPeriod(key);
        renderTrend(band.querySelector('[data-u-summary-trend]'), net, prev ? periodValue(periods, prev.key, types) : null, prev?.label);

        updateDonut(donut, nets);
        types.forEach((t) => {
            const pct = net > 0 ? (nets[t] / net) * 100 : 0;
            const p = band.querySelector(`[data-u-summary-pct="${t}"]`);
            if (p) p.textContent = `${pctFmt.format(pct)} %`;
            band.querySelector(`[data-u-summary-row="${t}"]`)?.style.setProperty('--w', (pct / 100).toFixed(4));
        });
    };

    // Survol croisé : anneau ↔ légende
    band.addEventListener('u:donut-hover', (e) => {
        const t = e.detail.type;
        legend.classList.toggle('is-dimmed', !!t);
        legend.querySelectorAll('[data-u-summary-row]').forEach((r) => r.classList.toggle('is-hover', r.dataset.uSummaryRow === t));
    });
    legend.querySelectorAll('[data-u-summary-row]').forEach((row) => {
        const seg = donut?.querySelector(`[data-u-donut-seg="${row.dataset.uSummaryRow}"]`);
        const on = () => { donut?.classList.add('is-focus'); seg?.classList.add('is-hover'); };
        const off = () => { donut?.classList.remove('is-focus'); seg?.classList.remove('is-hover'); };
        row.addEventListener('pointerenter', on);
        row.addEventListener('pointerleave', off);
        row.addEventListener('focus', on);
        row.addEventListener('blur', off);
    });

    if (data.initialPeriod) apply(data.initialPeriod, false);
    document.addEventListener('u:period-change', (e) => apply(e.detail, true));
}
