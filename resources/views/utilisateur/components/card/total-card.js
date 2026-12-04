// Cartes KPI colorées : retournement 3D (net ↔ brut) et mise à jour à chaque changement de période.
import { formatMoney } from '../../ui/text/format.js';
import { setOdometer } from '../../ui/animation/odometer.js';
import { previousPeriod, periodValue, renderTrend } from '../../ui/text/trend.js';

const pctFmt = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });

export function initTotalCards(root = document, data = {}) {
    const cards = root.querySelectorAll('[data-u-total-card]');
    if (!cards.length) return;
    const types = data.types || [];
    const periods = data.periods || {};

    cards.forEach((card) => {
        const front = card.querySelector('.u-total__face--front');
        const back = card.querySelector('.u-total__face--back');
        card.querySelectorAll('[data-u-flip]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const flipped = card.classList.toggle('is-flipped');
                front.setAttribute('aria-hidden', String(flipped));
                back.setAttribute('aria-hidden', String(!flipped));
                front.querySelector('[data-u-flip]').tabIndex = flipped ? -1 : 0;
                back.querySelector('[data-u-flip]').tabIndex = flipped ? 0 : -1;
                (flipped ? back : front).querySelector('[data-u-flip]').focus({ preventScroll: true });
            });
        });
    });

    const apply = ({ key, label }, animate) => {
        const values = periods[key] || {};
        const all = types.reduce((s, t) => s + ((values[t] || {}).net || 0), 0);
        const prev = previousPeriod(key);

        cards.forEach((card) => {
            const t = card.dataset.type;
            const { net = 0, brut = 0 } = values[t] || {};
            if (animate) {
                setOdometer(card.querySelector('[data-u-total-net]'), net);
                setOdometer(card.querySelector('[data-u-total-brut]'), brut);
            }
            card.querySelectorAll('[data-u-total-period]').forEach((el) => { el.textContent = label; });
            card.querySelector('[data-u-total-share]').textContent = `${pctFmt.format(all > 0 ? (net / all) * 100 : 0)} %`;
            card.querySelector('[data-u-total-net-plain] [data-u-money]').textContent = formatMoney(net);
            card.querySelector('[data-u-total-gap] [data-u-money]').textContent = formatMoney(brut - net);
            const ratio = brut > 0 ? net / brut : 0;
            card.querySelector('[data-u-total-ratio]').textContent = `${pctFmt.format(ratio * 100)} %`;
            card.querySelector('[data-u-total-ratio-bar]').style.setProperty('--p', ratio.toFixed(4));
            renderTrend(card.querySelector('[data-u-total-trend]'), net, prev ? periodValue(periods, prev.key, types, t) : null, prev?.label);
        });
    };

    if (data.initialPeriod) apply(data.initialPeriod, false);
    document.addEventListener('u:period-change', (e) => apply(e.detail, true));
}
