// Curseur : point immédiat + anneau qui suit avec retard ; grossit sur les éléments interactifs,
// passe en clair sur les surfaces sombres / colorées. Boucle rAF arrêtée au repos.
import { prefersReducedMotion } from '../animation/motion.js';

const INTERACTIVE = 'a, button, select, input, label, [role="button"], [data-u-legend], [data-u-flip]';
const DARK = '.u-card--dark, .u-total-card, [data-u-dark]';

export function initCursor(root = document) {
    const cursor = root.querySelector('[data-u-cursor]');
    if (!cursor || prefersReducedMotion() || !matchMedia('(pointer: fine)').matches) return;

    const dot = cursor.querySelector('.u-cursor__dot');
    const ring = cursor.querySelector('.u-cursor__ring');
    const target = { x: -100, y: -100 };
    const pos = { x: -100, y: -100 };
    let running = false;
    let lastTarget = null;

    const loop = () => {
        pos.x += (target.x - pos.x) * 0.22;
        pos.y += (target.y - pos.y) * 0.22;
        ring.style.transform = `translate3d(${pos.x}px, ${pos.y}px, 0)`;
        if (Math.abs(target.x - pos.x) > 0.2 || Math.abs(target.y - pos.y) > 0.2) requestAnimationFrame(loop);
        else running = false;
    };

    addEventListener('pointermove', (e) => {
        target.x = e.clientX;
        target.y = e.clientY;
        dot.style.transform = `translate3d(${e.clientX}px, ${e.clientY}px, 0)`;
        if (e.target !== lastTarget) {
            lastTarget = e.target;
            cursor.classList.toggle('is-hover', !!e.target.closest?.(INTERACTIVE));
            cursor.classList.toggle('is-dark', !!e.target.closest?.(DARK));
        }
        cursor.classList.add('is-on');
        if (!running) { running = true; requestAnimationFrame(loop); }
    }, { passive: true });
    document.documentElement.addEventListener('pointerleave', () => cursor.classList.remove('is-on'));
    addEventListener('pointerdown', () => cursor.classList.add('is-down'));
    addEventListener('pointerup', () => cursor.classList.remove('is-down'));
}
