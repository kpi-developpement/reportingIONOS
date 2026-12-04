// Éléments « aimantés » : ils suivent légèrement le curseur. Usage : data-u-magnetic="0.3" (force).
import { prefersReducedMotion } from '../animation/motion.js';

export function initMagnetic(root = document) {
    if (prefersReducedMotion() || !window.matchMedia('(pointer: fine)').matches) return;
    root.querySelectorAll('[data-u-magnetic]').forEach((el) => {
        const strength = parseFloat(el.dataset.uMagnetic || '0.3');
        el.style.transition = 'translate 0.35s cubic-bezier(0.22, 1, 0.36, 1)';
        el.addEventListener('pointermove', (e) => {
            const r = el.getBoundingClientRect();
            const x = (e.clientX - r.left - r.width / 2) * strength;
            const y = (e.clientY - r.top - r.height / 2) * strength;
            el.style.translate = `${x}px ${y}px`;
        });
        el.addEventListener('pointerleave', () => { el.style.translate = '0 0'; });
    });
}
