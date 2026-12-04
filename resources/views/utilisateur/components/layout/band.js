// Projecteur du bandeau : un halo qui suit la souris et révèle une grille plus vive.
// Même technique que le fond : la fenêtre se déplace (transform) et sa petite grille intérieure est
// décalée modulo la taille d'une case, pour rester alignée sur la grille du bandeau.
// Boucle rAF arrêtée au repos.
import { prefersReducedMotion } from '../../ui/animation/motion.js';

export function initBand(root = document) {
    const band = root.querySelector('[data-u-band]');
    if (!band || prefersReducedMotion() || !matchMedia('(pointer: fine)').matches) return;
    const spot = band.querySelector('[data-u-band-spot]');
    const grid = band.querySelector('[data-u-band-spot-grid]');
    if (!spot || !grid) return;

    const r = (parseFloat(getComputedStyle(spot).width) || 380) / 2;
    const cell = parseFloat(getComputedStyle(grid).backgroundSize) || 44;
    const target = { x: 0, y: 0 };
    const pos = { x: 0, y: 0 };
    let running = false;
    let rect = band.getBoundingClientRect();

    new ResizeObserver(() => { rect = band.getBoundingClientRect(); }).observe(band);
    const mod = (v) => ((v % cell) + cell) % cell - cell;

    const loop = () => {
        pos.x += (target.x - pos.x) * 0.2;
        pos.y += (target.y - pos.y) * 0.2;
        spot.style.transform = `translate3d(${pos.x - r}px, ${pos.y - r}px, 0)`;
        grid.style.transform = `translate3d(${mod(r - pos.x)}px, ${mod(r - pos.y)}px, 0)`;
        if (Math.abs(target.x - pos.x) > 0.3 || Math.abs(target.y - pos.y) > 0.3) requestAnimationFrame(loop);
        else running = false;
    };

    band.addEventListener('pointerenter', (e) => {
        rect = band.getBoundingClientRect();
        pos.x = target.x = e.clientX - rect.left;
        pos.y = target.y = e.clientY - rect.top;
        band.classList.add('is-lit');
        if (!running) { running = true; requestAnimationFrame(loop); }
    });
    band.addEventListener('pointermove', (e) => {
        target.x = e.clientX - rect.left;
        target.y = e.clientY - rect.top;
        if (!running) { running = true; requestAnimationFrame(loop); }
    }, { passive: true });
    band.addEventListener('pointerleave', () => band.classList.remove('is-lit'));
    addEventListener('scroll', () => { rect = band.getBoundingClientRect(); }, { passive: true });
}
