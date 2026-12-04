// Met à jour --mx / --my (halo data-u-spotlight, remplissage data-u-fill) et incline la carte si data-u-tilt.
// Les écritures sont regroupées dans un rAF : au plus une mise à jour par frame et par carte.
import { prefersReducedMotion } from '../animation/motion.js';

export function initSpotlight(root = document) {
    const reduced = prefersReducedMotion();
    root.querySelectorAll('[data-u-spotlight], [data-u-fill], [data-u-tilt]').forEach((card) => {
        const tilt = card.hasAttribute('data-u-tilt') && !reduced;
        const glare = card.querySelector(':scope > .u-glare, :scope > * > .u-glare');
        let rect = null;
        let pending = null;

        const apply = () => {
            const { x, y } = pending;
            pending = null;
            card.style.setProperty('--mx', `${x}px`);
            card.style.setProperty('--my', `${y}px`);
            if (tilt) {
                const rx = ((y / rect.height) - 0.5) * -7;
                const ry = ((x / rect.width) - 0.5) * 7;
                card.style.transform = `perspective(1000px) rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg) translate3d(0, -6px, 0)`;
            }
            if (glare) glare.style.transform = `translate3d(${x - rect.width}px, ${y - rect.height}px, 0)`;
        };

        card.addEventListener('pointerenter', () => { rect = card.getBoundingClientRect(); });
        card.addEventListener('pointermove', (e) => {
            rect ??= card.getBoundingClientRect();
            const first = pending === null;
            pending = { x: e.clientX - rect.left, y: e.clientY - rect.top };
            if (first) requestAnimationFrame(apply);
        });
        card.addEventListener('pointerleave', () => {
            rect = null;
            if (tilt) card.style.transform = '';
        });
    });
}
