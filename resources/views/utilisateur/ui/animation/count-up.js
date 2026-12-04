// Compteur animé : <span data-u-count="1234.5">0,00</span>
// Démarre quand le parent .u-reveal devient visible (ou immédiatement sinon).
import { tween } from './motion.js';
import { formatMoney } from '../text/format.js';

export function countUp(el, target, duration = 950) {
    el.dataset.uCounted = '1';
    tween(duration, (p) => { el.textContent = formatMoney(target * p); });
}

export function initCountUp(root = document) {
    root.querySelectorAll('[data-u-count]').forEach((el) => {
        const target = parseFloat(el.dataset.uCount || '0');
        const host = el.closest('.u-reveal');
        const run = () => { if (!el.dataset.uCounted) countUp(el, target); };
        if (host && !host.classList.contains('is-visible')) host.addEventListener('u:revealed', run, { once: true });
        else run();
    });
}
